<?php
namespace App\Models;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;
    private static string $driver = 'sqlite';

    public static function driver(): string {
        if (self::$instance === null) {
            self::getConnection();
        }
        return self::$driver;
    }

    public static function nowExpr(): string {
        return self::driver() === 'pgsql' ? 'CURRENT_TIMESTAMP' : "datetime('now', 'localtime')";
    }

    public static function groupConcatExpr(string $expr, string $sep = ', '): string {
        $safeSep = str_replace("'", "''", $sep);
        return self::driver() === 'pgsql' ? "STRING_AGG({$expr}, '{$safeSep}')" : "GROUP_CONCAT({$expr}, '{$safeSep}')";
    }

    public static function likeExpr(string $column): string {
        return self::driver() === 'pgsql' ? "{$column} ILIKE ?" : "{$column} LIKE ?";
    }

    public static function insertAndGetId(PDO $db, string $sql, array $params = []): int {
        if (self::driver() === 'pgsql') {
            $trimmed = rtrim($sql, " \t\n\r\0\x0B;");
            if (!preg_match('/\bRETURNING\s+id$/i', $trimmed)) {
                $trimmed .= ' RETURNING id';
            }
            $stmt = $db->prepare($trimmed);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int)$db->lastInsertId();
    }

    public static function upsertSetting(PDO $db, string $key, string $value): void {
        if (self::driver() === 'pgsql') {
            $stmt = $db->prepare("INSERT INTO system_settings (key_name, value_text, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP) ON CONFLICT (key_name) DO UPDATE SET value_text = EXCLUDED.value_text, updated_at = CURRENT_TIMESTAMP");
            $stmt->execute([$key, $value]);
            return;
        }
        $stmt = $db->prepare("INSERT OR REPLACE INTO system_settings (key_name, value_text, updated_at) VALUES (?, ?, datetime('now', 'localtime'))");
        $stmt->execute([$key, $value]);
    }

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../../config/database.php';
            $default = $config['default'];
            self::$driver = $default;
            $connConfig = $config['connections'][$default];

            try {
                if ($default === 'sqlite') {
                    $dbPath = $connConfig['database'];
                    $dbDir = dirname($dbPath);
                    if (!is_dir($dbDir)) {
                        mkdir($dbDir, 0777, true);
                    }
                    self::$instance = new PDO("sqlite:" . $dbPath);
                    self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                    self::$instance->exec("PRAGMA foreign_keys = ON;");
                    self::$instance->exec("PRAGMA journal_mode = WAL;");
                } elseif ($default === 'pgsql') {
                    $host = $connConfig['host'] ?? '';
                    $port = $connConfig['port'] ?? '6543';
                    $dbname = $connConfig['database'] ?? 'postgres';
                    $user = $connConfig['username'] ?? 'postgres';
                    $pass = $connConfig['password'] ?? '';
                    $sslmode = $connConfig['sslmode'] ?? 'require';

                    if (!empty($connConfig['url'])) {
                        $parts = parse_url($connConfig['url']);
                        if ($parts !== false) {
                            $host = $parts['host'] ?? $host;
                            $port = (string)($parts['port'] ?? $port);
                            $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : $dbname;
                            $user = isset($parts['user']) ? rawurldecode($parts['user']) : $user;
                            $pass = isset($parts['pass']) ? rawurldecode($parts['pass']) : $pass;
                            if (!empty($parts['query'])) {
                                parse_str($parts['query'], $qParams);
                                if (!empty($qParams['sslmode'])) {
                                    $sslmode = $qParams['sslmode'];
                                }
                            }
                        }
                    }

                    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";
                    self::$instance = new PDO($dsn, $user, $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => true,
                    ]);
                    self::$instance->exec("SET TIME ZONE 'Asia/Kolkata';");
                } else {
                    $dsn = "mysql:host={$connConfig['host']};port={$connConfig['port']};dbname={$connConfig['database']};charset={$connConfig['charset']}";
                    self::$instance = new PDO($dsn, $connConfig['username'], $connConfig['password'], [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);
                }

                // Ensure tables exist
                self::ensureSchema(self::$instance, $default);
            } catch (PDOException $e) {
                die("Database connection error: " . htmlspecialchars($e->getMessage()));
            }
        }

        return self::$instance;
    }

    private static function ensureSchema(PDO $db, string $driver): void {
        // Check if users table exists
        $tableExists = false;
        try {
            if ($driver === 'sqlite') {
                $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
                $tableExists = ($stmt && $stmt->fetchColumn() !== false);
            } elseif ($driver === 'pgsql') {
                $stmt = $db->query("SELECT to_regclass('public.users') IS NOT NULL");
                $tableExists = (bool)($stmt ? $stmt->fetchColumn() : false);
            } else {
                $stmt = $db->query("SHOW TABLES LIKE 'users'");
                $tableExists = ($stmt && $stmt->fetchColumn() !== false);
            }
        } catch (\Exception $e) {
            $tableExists = false;
        }

        if (!$tableExists) {
            self::migrateAndSeed($db, $driver);
        } else {
            // Apply incremental column migrations if missing
            self::runMigrations($db, $driver);
        }
    }

    private static function runMigrations(PDO $db, string $driver): void {
        if ($driver === 'sqlite') {
            $cols = [
                ['events', 'fee_model', "TEXT NOT NULL DEFAULT 'per_team'"],
                ['submission_events', 'team_size', "INTEGER NOT NULL DEFAULT 1"],
                ['submission_events', 'teammate_names', "TEXT DEFAULT ''"],
                ['event_registrations', 'team_size', "INTEGER NOT NULL DEFAULT 1"],
                ['event_registrations', 'teammate_names', "TEXT DEFAULT ''"],
                ['receipt_items', 'team_size', "INTEGER NOT NULL DEFAULT 1"],
                ['receipt_items', 'teammate_names', "TEXT DEFAULT ''"],
            ];
            foreach ($cols as [$table, $col, $def]) {
                try {
                    $stmt = $db->query("PRAGMA table_info($table)");
                    $tableCols = $stmt->fetchAll();
                    $hasCol = false;
                    foreach ($tableCols as $tc) {
                        if ($tc['name'] === $col) {
                            $hasCol = true;
                            break;
                        }
                    }
                    if (!$hasCol) {
                        $db->exec("ALTER TABLE $table ADD COLUMN $col $def");
                    }
                } catch (\Exception $e) {
                    // Ignore migration check errors
                }
            }

            // Ensure dynamic roles table exists and core system roles are seeded
            $db->exec("
                CREATE TABLE IF NOT EXISTS roles (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    slug TEXT UNIQUE NOT NULL,
                    name TEXT NOT NULL,
                    base_portal TEXT NOT NULL DEFAULT 'campaigner' CHECK(base_portal IN ('admin', 'handler', 'campaigner')),
                    description TEXT DEFAULT '',
                    is_system INTEGER NOT NULL DEFAULT 0,
                    status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'inactive')),
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );
            ");
            self::seedRoles($db);

            // Migrate legacy users table to drop restrictive CHECK(role IN (...)) if present
            try {
                $usersSql = (string)$db->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
                if (preg_match('/CHECK\s*\(\s*role\s+IN/i', $usersSql)) {
                    $db->exec("PRAGMA foreign_keys = OFF;");
                    $db->exec("DROP TABLE IF EXISTS users_migrated;");
                    $db->beginTransaction();
                    $db->exec("
                        CREATE TABLE users_migrated (
                            id INTEGER PRIMARY KEY AUTOINCREMENT,
                            username TEXT UNIQUE NOT NULL,
                            password_hash TEXT NOT NULL,
                            full_name TEXT NOT NULL,
                            email TEXT UNIQUE NOT NULL,
                            role TEXT NOT NULL,
                            phone TEXT,
                            status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'inactive', 'suspended')),
                            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                        );
                    ");
                    $db->exec("INSERT INTO users_migrated (id, username, password_hash, full_name, email, role, phone, status, created_at) SELECT id, username, password_hash, full_name, email, role, phone, status, created_at FROM users;");
                    $db->exec("DROP TABLE users;");
                    $db->exec("ALTER TABLE users_migrated RENAME TO users;");
                    $db->commit();
                    $db->exec("PRAGMA foreign_keys = ON;");
                }
            } catch (\Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $db->exec("PRAGMA foreign_keys = ON;");
                error_log("Users table migration error: " . $e->getMessage());
            }
        }
    }

    public static function migrateAndSeed(PDO $db, string $driver): void {
        if ($driver === 'sqlite') {
            $sql = "
            CREATE TABLE IF NOT EXISTS roles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT UNIQUE NOT NULL,
                name TEXT NOT NULL,
                base_portal TEXT NOT NULL DEFAULT 'campaigner' CHECK(base_portal IN ('admin', 'handler', 'campaigner')),
                description TEXT DEFAULT '',
                is_system INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'inactive')),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL,
                full_name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                role TEXT NOT NULL,
                phone TEXT,
                status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'inactive', 'suspended')),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT UNIQUE NOT NULL,
                name TEXT NOT NULL,
                category TEXT NOT NULL,
                description TEXT NOT NULL,
                rules TEXT,
                fee REAL NOT NULL,
                min_team INTEGER DEFAULT 1,
                max_team INTEGER DEFAULT 1,
                venue TEXT,
                fee_model TEXT NOT NULL DEFAULT 'per_team' CHECK(fee_model IN ('per_person', 'per_team')),
                status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'inactive')),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS participants (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                email TEXT DEFAULT '',
                mobile TEXT NOT NULL,
                institution TEXT NOT NULL,
                department TEXT NOT NULL,
                year_of_study TEXT NOT NULL,
                canonical_hash TEXT UNIQUE NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS submissions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reference_code TEXT UNIQUE NOT NULL,
                participant_id INTEGER NOT NULL,
                route TEXT NOT NULL CHECK(route IN ('online', 'campaigner')),
                total_fee REAL NOT NULL,
                payment_method TEXT NOT NULL DEFAULT 'UPI',
                payment_reference TEXT,
                payment_proof_file TEXT,
                payment_status TEXT NOT NULL DEFAULT 'pending' CHECK(payment_status IN ('pending', 'verified', 'rejected')),
                review_status TEXT NOT NULL DEFAULT 'pending' CHECK(review_status IN ('pending', 'approved', 'rejected', 'correction_needed')),
                duplicate_flag INTEGER NOT NULL DEFAULT 0,
                duplicate_details TEXT,
                rejection_reason TEXT,
                reviewed_by INTEGER,
                reviewed_at DATETIME,
                created_by INTEGER,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE,
                FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS submission_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                submission_id INTEGER NOT NULL,
                event_id INTEGER NOT NULL,
                fee_snapshot REAL NOT NULL,
                team_size INTEGER NOT NULL DEFAULT 1,
                teammate_names TEXT DEFAULT '',
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
                FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT
            );

            CREATE TABLE IF NOT EXISTS payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                transaction_code TEXT UNIQUE NOT NULL,
                submission_id INTEGER,
                participant_id INTEGER NOT NULL,
                amount REAL NOT NULL,
                payment_method TEXT NOT NULL,
                payment_reference TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending', 'verified', 'failed', 'refunded')),
                verified_by INTEGER,
                verified_at DATETIME,
                notes TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE SET NULL,
                FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE,
                FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS receipts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                receipt_number TEXT UNIQUE NOT NULL,
                payment_id INTEGER NOT NULL,
                submission_id INTEGER NOT NULL,
                participant_id INTEGER NOT NULL,
                issued_by INTEGER NOT NULL,
                total_amount REAL NOT NULL,
                status TEXT NOT NULL DEFAULT 'issued' CHECK(status IN ('issued', 'voided', 'provisional')),
                notes TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE RESTRICT,
                FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE RESTRICT,
                FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE RESTRICT
            );

            CREATE TABLE IF NOT EXISTS event_registrations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                registration_code TEXT UNIQUE NOT NULL,
                participant_id INTEGER NOT NULL,
                event_id INTEGER NOT NULL,
                submission_id INTEGER NOT NULL,
                receipt_id INTEGER,
                route TEXT NOT NULL CHECK(route IN ('online', 'campaigner')),
                status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending', 'approved', 'cancelled')),
                fee_snapshot REAL NOT NULL,
                issued_by INTEGER,
                team_size INTEGER NOT NULL DEFAULT 1,
                teammate_names TEXT DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE,
                FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT,
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
                FOREIGN KEY (receipt_id) REFERENCES receipts(id) ON DELETE SET NULL,
                FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS receipt_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                receipt_id INTEGER NOT NULL,
                event_registration_id INTEGER NOT NULL,
                event_id INTEGER NOT NULL,
                amount REAL NOT NULL,
                team_size INTEGER NOT NULL DEFAULT 1,
                teammate_names TEXT DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (receipt_id) REFERENCES receipts(id) ON DELETE CASCADE,
                FOREIGN KEY (event_registration_id) REFERENCES event_registrations(id) ON DELETE CASCADE,
                FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT
            );

            CREATE TABLE IF NOT EXISTS audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                action TEXT NOT NULL,
                entity_type TEXT NOT NULL,
                entity_id TEXT,
                ip_address TEXT,
                details TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS system_settings (
                key_name TEXT PRIMARY KEY,
                value_text TEXT NOT NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE INDEX IF NOT EXISTS idx_reg_code ON event_registrations(registration_code);
            CREATE INDEX IF NOT EXISTS idx_receipt_num ON receipts(receipt_number);
            CREATE INDEX IF NOT EXISTS idx_part_hash ON participants(canonical_hash);
            CREATE INDEX IF NOT EXISTS idx_sub_ref ON submissions(reference_code);
            ";
        $db->exec($sql);
        }

        // Seed built-in roles
        self::seedRoles($db);

        // Seed users (individual role/username-aligned credentials)
        $adminHash = password_hash('Admin@Aav27!', PASSWORD_DEFAULT);

        $users = [
            ['admin', $adminHash, 'Symposium Administrator', 'admin@gcekarad.ac.in', 'admin', '+91 94220 11223'],
            ['campaigning_01', password_hash('Cmp01#Aav27!81', PASSWORD_DEFAULT), 'Tanuja Patil', 'campaigning_01@gcekarad.ac.in', 'campaigner', '+91 98221 00001'],
            ['campaigning_02', password_hash('Cmp02#Aav27!92', PASSWORD_DEFAULT), 'Parth Pawar', 'campaigning_02@gcekarad.ac.in', 'campaigner', '+91 98221 00002'],
            ['campaigning_03', password_hash('Cmp03#Aav27!63', PASSWORD_DEFAULT), 'Aditya Butala', 'campaigning_03@gcekarad.ac.in', 'campaigner', '+91 98221 00003'],
            ['campaigning_04', password_hash('Cmp04#Aav27!47', PASSWORD_DEFAULT), 'Nikhil Patil', 'campaigning_04@gcekarad.ac.in', 'campaigner', '+91 98221 00004'],
            ['campaigning_05', password_hash('Cmp05#Aav27!59', PASSWORD_DEFAULT), 'Aryan Kalekar', 'campaigning_05@gcekarad.ac.in', 'campaigner', '+91 98221 00005'],
        ];

        $userSql = $driver === 'pgsql'
            ? "INSERT INTO users (username, password_hash, full_name, email, role, phone) VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT (username) DO NOTHING"
            : "INSERT OR IGNORE INTO users (username, password_hash, full_name, email, role, phone) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($userSql);
        foreach ($users as $u) {
            $stmt->execute($u);
        }

        // Seed authentic events: Exactly 3 Categories in Fixed Position (No Dhishan/Airawat)
        self::seedEvents($db);

        // Seed settings
        $settings = [
            'registration_open' => '1',
            'upi_id' => 'gcekarad.aavishkar@sbi',
            'bank_account_name' => 'AAVISHKAR GCE KARAD',
            'bank_account_no' => '39820192831',
            'bank_ifsc' => 'SBIN0001968',
            'bank_name' => 'State Bank of India, Karad Treasury Branch',
            'symposium_dates' => 'March 19 - 21, 2027',
            'contact_email' => 'aavishkar27@gcekarad.ac.in',
            'contact_phone' => '+91 2164 272414',
            'manual_payment_verification_required' => '1',
            'allow_campaigner_instant_receipt' => '1'
        ];

        $setSql = $driver === 'pgsql'
            ? "INSERT INTO system_settings (key_name, value_text) VALUES (?, ?) ON CONFLICT (key_name) DO UPDATE SET value_text = EXCLUDED.value_text"
            : "INSERT OR REPLACE INTO system_settings (key_name, value_text) VALUES (?, ?)";
        $setStmt = $db->prepare($setSql);
        foreach ($settings as $k => $v) {
            $setStmt->execute([$k, $v]);
        }
    }

    /**
     * Seed exactly 15 authentic events in strictly fixed position under 3 categories
     */
    public static function seedEvents(\PDO $db): void {
        $events = [
            // Category 1: Aakriti (Technical)
            ['A27-AAK-ELECTRO', 'Electrofest', 'Aakriti (Technical)', 'Electronics & Telecommunication challenge: Brainwave Battle, Circuit craft on Proteus simulator, and ESP32 hardware surprise round.', 'Team of min 2 members. Round 1: Brainwave Battle (20 basic electronics questions in 25 mins + Buzzer Round). Round 2: Circuit Craft on Proteus simulation (30 mins). Round 3: ESP32/ESP8266 Surprise Hardware Round. Bring own laptop.', 100.00, 2, 2, 'ENTC Dept / Proteus Simulation Lab', 'per_team'],
            ['A27-AAK-TECHNOVA', 'Technova', 'Aakriti (Technical)', 'Information Technology showcase: Prompt-Powered Problem Solving with AI, Tech Treasure Trail, and DSA Showdown on HackerRank.', 'Single student entry. Round 1: Prompt-Powered Problem Solving (AI tools permitted). Round 2: Tech Treasure Trail (logic clues). Round 3: DSA Showdown on HackerRank (time-bound coding contest). Bring own laptop.', 50.00, 1, 1, 'IT Building / Computing Centre', 'per_person'],
            ['A27-AAK-URJASETU', 'Urja-Setu', 'Aakriti (Technical)', 'Electrical Engineering symposium challenge: Technical & Aptitude Quiz, Component Blur Challenge, and surprise electrical hardware round.', 'Compulsory pair of 2 members. Round 1: 25 Questions (15 Technical + 10 Aptitude, 20 mins, +5/-1 scoring). Round 2: Blur Challenge (Identify blurred electrical components). Round 3: Surprise hardware round.', 100.00, 2, 2, 'Electrical Dept', 'per_team'],
            ['A27-AAK-MECHAMER', 'Mechamerize', 'Aakriti (Technical)', 'Mechanical Engineering precision contest: Brain Bolt buzzer round, CAD Design Arena, and unforeseen manufacturing challenges.', 'Single student entry. Round 1: Brain Bolt buzzer round (5-second answers). Round 2: Design Arena (CAD model on AutoCAD/SolidWorks/CATIA). Round 3: Out of the Blue surprise round. Bring own laptop with CAD software.', 50.00, 1, 1, 'Mechanical Dept CAD Lab', 'per_person'],
            ['A27-AAK-CIVISTA', 'Civista', 'Aakriti (Technical)', 'Civil Engineering structural tournament: Core engineering quiz, 3-hour seismic building model fabrication, and structural defense.', 'Team of min 2 or max 3 students. ₹50 per head fee. Round 1: 30-min quiz on structural engineering, IS codes, concrete tech. Round 2: 3-hour seismic structure construction using ice cream and bamboo sticks. Round 3: Presentation and Q&A defense.', 50.00, 2, 3, 'Applied Mechanics Hall', 'per_person'],
            ['A27-AAK-TECHTRAIL', 'TechTrail', 'Aakriti (Technical)', 'MCA Department premier competition: Campus-wide QR Hunt, Kahoot mobile quiz, and BlindCode programming challenge.', 'Compulsory pair of 2 players. Round 1: QR Hunt across campus locations. Round 2: Kahoot speed quiz on mobile. Round 3: BlindCode (blindfolded coder typing purely on verbal instructions from navigator).', 100.00, 2, 2, 'MCA Dept Lab', 'per_team'],

            // Category 2: Aarohan (Non-Technical)
            ['A27-AAR-MURDER', 'Murder Mystery', 'Aarohan (Non-Technical)', 'Forensic logical deduction: Surprise aptitude elimination followed by murder case file analysis and suspect identification.', 'Compulsory team of 2 members. Round 1: Surprise round revealed on the spot. Round 2: Combined squad of 4 receives murder case file. Examine forensic clues and deduce the killer.', 50.00, 2, 2, 'Campus Grounds', 'per_team'],
            ['A27-AAR-CINEVIS', 'Cine Vision', 'Aarohan (Non-Technical)', 'Cinematic videography and photography: Capture 3 photographs and 1 reel (max 1 minute, 1080p 60fps) highlighting Aavishkar.', 'Individual entry. Mobile videography and photography only (no mobile accessories). Submit empty pen drive or SD card with 3 pictures and 1 reel (1080p, 60fps). Evaluated on creativity, technical craft, and editing.', 50.00, 1, 1, 'Open Theatre', 'per_person'],
            ['A27-AAR-BOXCRIC', 'Box Cricket', 'Aarohan (Non-Technical)', 'High-intensity 4-over underarm soft tennis ball cricket championship on knockout basis. Girls and boys teams permitted.', 'Compulsory team of 6 members. 4-over match, one bowler allowed max 1 over. Underarm bowling style. Knockout tournament structure.', 200.00, 6, 6, 'College Ground', 'per_team'],
            ['A27-AAR-IPLAUCT', 'IPL Auction', 'Aarohan (Non-Technical)', 'Cricket strategy & valuation simulation: Quiz screening followed by live bidding of 150 players with 120 Crore virtual budget.', 'Individual entry (forms squads of 4 in round 2). 40 qualified players receive 120 Crore budget to bid on 150 players (base price 20L to 2CR). Build playing XI following composition rules.', 50.00, 1, 1, 'Seminar Hall', 'per_person'],
            ['A27-AAR-TREASURE', 'Treasure Hunt', 'Aarohan (Non-Technical)', 'Campus-wide physical expedition: Common puzzle elimination followed by color-coded checkpoint navigation.', 'Individual or pair entry (₹50 per head). Round 1: Common puzzle elimination in 8 sub-rounds. Round 2: Sequential color-coded physical checkpoints across college campus.', 50.00, 1, 2, 'College Campus', 'per_person'],

            // Category 3: Aavinya (Open Events)
            ['A27-AAV-CALLIDEA', 'Call for an Idea', 'Aavinya (Open Events)', 'National startup & idea pitching platform: 3-minute idea presentation followed by 5-minute pitch before expert investor jury.', 'Team of min 1 and max 3 students. ₹150 per person fee. Round 1: 3-minute PPT presentation. Round 2: 5-minute pitch covering Problem, Solution, Market Opportunity, Revenue Model, Execution Plan, and Q&A. Open for all domains.', 150.00, 1, 3, 'Auditorium', 'per_person'],
            ['A27-AAV-HIREME', 'Hire Me', 'Aavinya (Open Events)', 'Mock corporate hiring drill: Resume evaluation, aesthetic presentation, and technical & HR interview rounds with industry panelists.', 'Single student entry. Hard copy resume compulsory. Formal dress code. Evaluated on communication, presentation, technical aptitude, and HR interview rounds.', 50.00, 1, 1, 'Placement Cell', 'per_person'],
            ['A27-AAV-ROBOMAN', 'Robomania', 'Aavinya (Open Events)', 'Flagship autonomous robotics championship: Fast autonomous DC line-follower bots racing over a 50-meter flex obstacle track.', 'Team of min 2 to max 4 students. Strictly ₹200 flat team entry fee. Autonomous line-follower car/bot (no remote control). DC battery pack under 24V. Track length 50m on flex banner with obstacles. 7-minute time window, 3 free touches.', 200.00, 2, 4, 'Open Arena', 'per_team'],
            ['A27-AAV-IDEATHON', 'Ideathon', 'Aavinya (Open Events)', '30-hour national prototyping hackathon across Construction, Defence, Space, Agriculture, Robotics, CleanTech, and Rural Development.', 'Team of min 2 to max 4 students. Strictly ₹400 flat team entry fee. 30-hour offline hackathon to manufacture working prototypes for chosen domain problem statements.', 400.00, 2, 4, 'Incubation Centre / GCE Karad', 'per_team'],
        ];

        $eventSql = self::driver() === 'pgsql'
            ? "INSERT INTO events (code, name, category, description, rules, fee, min_team, max_team, venue, fee_model) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT (code) DO UPDATE SET name = EXCLUDED.name, category = EXCLUDED.category, description = EXCLUDED.description, rules = EXCLUDED.rules, fee = EXCLUDED.fee, min_team = EXCLUDED.min_team, max_team = EXCLUDED.max_team, venue = EXCLUDED.venue, fee_model = EXCLUDED.fee_model"
            : "INSERT OR REPLACE INTO events (code, name, category, description, rules, fee, min_team, max_team, venue, fee_model) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $eventStmt = $db->prepare($eventSql);
        foreach ($events as $ev) {
            $eventStmt->execute($ev);
        }
    }

    public static function seedRoles(\PDO $db): void {
        $roles = [
            ['admin', 'Administrator', 'admin', 'Full institutional oversight across events, roles, staff accounts, financials, audit logs, and portal settings.', 1, 'active'],
            ['handler', 'Event Handler', 'handler', 'Verifies online registration submissions, reviews payment proofs, issues receipts, and monitors event desk.', 1, 'active'],
            ['campaigner', 'Campaigner', 'campaigner', 'Handles on-spot participant outreach, dynamic registration entry, and instant receipt issuance.', 1, 'active'],
        ];
        $roleSql = self::driver() === 'pgsql'
            ? "INSERT INTO roles (slug, name, base_portal, description, is_system, status) VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT (slug) DO NOTHING"
            : "INSERT OR IGNORE INTO roles (slug, name, base_portal, description, is_system, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($roleSql);
        foreach ($roles as $r) {
            $stmt->execute($r);
        }
    }

    /**
     * Clean and completely reset the database with fresh schema and clean accounts
     */
    public static function resetDatabase(): void {
        $db = self::getConnection();
        if (self::driver() === 'pgsql') {
            $db->exec("TRUNCATE TABLE audit_logs, receipt_items, receipts, event_registrations, payments, submission_events, submissions, participants, users, roles, events RESTART IDENTITY CASCADE;");
        } else {
            $db->exec("
                DELETE FROM audit_logs;
                DELETE FROM receipt_items;
                DELETE FROM receipts;
                DELETE FROM event_registrations;
                DELETE FROM payments;
                DELETE FROM submission_events;
                DELETE FROM submissions;
                DELETE FROM participants;
                DELETE FROM users;
                DELETE FROM roles;
                DELETE FROM events;
            ");

            // Reset autoincrement counters if table exists
            try {
                $db->exec("DELETE FROM sqlite_sequence WHERE name IN ('events', 'users', 'roles', 'participants', 'submissions', 'receipts', 'payments', 'event_registrations', 'receipt_items', 'audit_logs')");
            } catch (\PDOException $e) {
                // Sequence table may not exist yet
            }
        }

        // Re-seed roles and events cleanly
        self::seedRoles($db);
        self::seedEvents($db);

        // Seed users fresh (individual role/username-aligned credentials)
        $adminHash = password_hash('Admin@Aav27!', PASSWORD_DEFAULT);

        $users = [
            ['admin', $adminHash, 'Symposium Administrator', 'admin@gcekarad.ac.in', 'admin', '+91 94220 11223'],
            ['campaigning_01', password_hash('Cmp01#Aav27!81', PASSWORD_DEFAULT), 'Tanuja Patil', 'campaigning_01@gcekarad.ac.in', 'campaigner', '+91 98221 00001'],
            ['campaigning_02', password_hash('Cmp02#Aav27!92', PASSWORD_DEFAULT), 'Parth Pawar', 'campaigning_02@gcekarad.ac.in', 'campaigner', '+91 98221 00002'],
            ['campaigning_03', password_hash('Cmp03#Aav27!63', PASSWORD_DEFAULT), 'Aditya Butala', 'campaigning_03@gcekarad.ac.in', 'campaigner', '+91 98221 00003'],
            ['campaigning_04', password_hash('Cmp04#Aav27!47', PASSWORD_DEFAULT), 'Nikhil Patil', 'campaigning_04@gcekarad.ac.in', 'campaigner', '+91 98221 00004'],
            ['campaigning_05', password_hash('Cmp05#Aav27!59', PASSWORD_DEFAULT), 'Aryan Kalekar', 'campaigning_05@gcekarad.ac.in', 'campaigner', '+91 98221 00005'],
        ];

        $stmt = $db->prepare("INSERT INTO users (username, password_hash, full_name, email, role, phone) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($users as $u) {
            $stmt->execute($u);
        }
    }
}
