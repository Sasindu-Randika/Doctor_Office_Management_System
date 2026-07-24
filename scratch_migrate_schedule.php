<?php
require_once 'config.php';
$db = getDBConnection();
try {
    $db->exec("ALTER TABLE doctor_schedules DROP INDEX doctor_day");
    echo "Successfully dropped index doctor_day.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Can\'t DROP') !== false || strpos($e->getMessage(), 'check that column/key exists') !== false) {
        echo "Index already dropped or doesn't exist.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
