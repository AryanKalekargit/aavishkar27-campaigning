<?php
// Database Configuration supporting local SQLite and production PostgreSQL (Supabase / Vercel)
$databaseUrl = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? ($_SERVER['DATABASE_URL'] ?? ''));
$envDriver = getenv('DB_DRIVER') ?: ($_ENV['DB_DRIVER'] ?? ($_SERVER['DB_DRIVER'] ?? ''));
$driver = $envDriver ?: ($databaseUrl !== '' ? 'pgsql' : 'sqlite');

return [
    'default' => $driver,
    'connections' => [
        'sqlite' => [
            'driver'   => 'sqlite',
            'database' => __DIR__ . '/../database/aavishkar.sqlite',
            'prefix'   => '',
        ],
        'pgsql' => [
            'driver'   => 'pgsql',
            'url'      => $databaseUrl,
            'host'     => getenv('PGHOST') ?: (getenv('DB_HOST') ?: ''),
            'port'     => getenv('PGPORT') ?: (getenv('DB_PORT') ?: '6543'),
            'database' => getenv('PGDATABASE') ?: (getenv('DB_DATABASE') ?: 'postgres'),
            'username' => getenv('PGUSER') ?: (getenv('DB_USERNAME') ?: 'postgres'),
            'password' => getenv('PGPASSWORD') ?: (getenv('DB_PASSWORD') ?: ''),
            'sslmode'  => getenv('DB_SSLMODE') ?: 'require',
        ],
        'mysql' => [
            'driver'   => 'mysql',
            'host'     => '127.0.0.1',
            'port'     => '3306',
            'database' => 'aavishkar27_db',
            'username' => 'root',
            'password' => '',
            'charset'  => 'utf8mb4',
        ],
    ],
];
