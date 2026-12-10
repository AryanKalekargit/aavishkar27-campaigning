<?php
require_once __DIR__ . '/../app/Models/Database.php';

\App\Models\Database::getConnection();
\App\Models\Database::resetDatabase();

$db = \App\Models\Database::getConnection();
$users = $db->query('SELECT id, username, full_name, role FROM users')->fetchAll();

echo "Database cleaned and reset successfully!\n";
echo "Active Users count: " . count($users) . "\n";
foreach ($users as $u) {
    echo "  - {$u['username']} ({$u['role']}) — {$u['full_name']}\n";
}
echo "Submissions count: " . $db->query('SELECT COUNT(*) FROM submissions')->fetchColumn() . "\n";
echo "Registrations count: " . $db->query('SELECT COUNT(*) FROM event_registrations')->fetchColumn() . "\n";
echo "Receipts count: " . $db->query('SELECT COUNT(*) FROM receipts')->fetchColumn() . "\n";
echo "Participants count: " . $db->query('SELECT COUNT(*) FROM participants')->fetchColumn() . "\n";
