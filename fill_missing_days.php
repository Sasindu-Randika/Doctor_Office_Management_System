<?php
require 'config.php';
$db = getDBConnection();

$stmt = $db->query('SELECT id FROM doctors');
$doctors = $stmt->fetchAll();
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

$insertStmt = $db->prepare("INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, is_available) VALUES (?, ?, '09:00:00', '17:00:00', 0)");

foreach ($doctors as $doc) {
    $docId = $doc['id'];
    foreach ($days as $day) {
        $checkStmt = $db->prepare("SELECT id FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?");
        $checkStmt->execute([$docId, $day]);
        if (!$checkStmt->fetch()) {
            $insertStmt->execute([$docId, $day]);
            echo "Added $day for doctor $docId<br>";
        }
    }
}
echo "Done";
?>
