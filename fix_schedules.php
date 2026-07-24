<?php
require 'config.php';
$db = getDBConnection();
$stmt = $db->query('SELECT id FROM doctors WHERE id NOT IN (SELECT DISTINCT doctor_id FROM doctor_schedules)');
$doctors = $stmt->fetchAll();
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$schedStmt = $db->prepare("INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, is_available) VALUES (?, ?, '09:00:00', '17:00:00', ?)");
foreach ($doctors as $doc) {
    foreach ($days as $day) {
        $isAvailable = in_array($day, ['Saturday', 'Sunday']) ? 0 : 1;
        $schedStmt->execute([$doc['id'], $day, $isAvailable]);
    }
    echo "Added for doctor " . $doc['id'] . "<br>";
}
echo "Done";
?>
