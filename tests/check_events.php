<?php
require_once __DIR__ . '/../app/Models/Database.php';
$db = \App\Models\Database::getConnection();
$rows = $db->query('SELECT id, code, name, category, status FROM events')->fetchAll();
echo "Total rows in events table: " . count($rows) . "\n";
foreach ($rows as $r) {
    echo "{$r['id']}: {$r['code']} - {$r['name']} ({$r['status']})\n";
}
