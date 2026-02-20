<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');

require_once '../config/database.php';

$db = getDBConnection();

echo "=== DATABASE VERIFICATION ===\n\n";
echo "Connected DB: " . $db->query("SELECT DATABASE()")->fetch_row()[0] . "\n\n";

echo "Students table columns:\n";
$result = $db->query("SHOW COLUMNS FROM students");
while ($row = $result->fetch_assoc()) {
    echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
}

echo "\nTeachers table columns:\n";
$result = $db->query("SHOW COLUMNS FROM teachers");
while ($row = $result->fetch_assoc()) {
    echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
}

echo "\nClasses table columns:\n";
$result = $db->query("SHOW COLUMNS FROM classes");
while ($row = $result->fetch_assoc()) {
    echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
}

echo "\n=== SIMPLE QUERY TEST ===\n";
echo "SELECT COUNT(*) FROM students WHERE status = 'active': ";
$result = $db->query("SELECT COUNT(*) as cnt FROM students WHERE status = 'active'");
if ($result) {
    echo $result->fetch_assoc()['cnt'] . " ✓\n";
} else {
    echo "ERROR: " . $db->error . "\n";
}
