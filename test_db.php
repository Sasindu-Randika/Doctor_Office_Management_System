<?php
require 'config.php';
$db = getDBConnection();
$stmt = $db->query('SELECT COUNT(*) as c FROM doctors');
echo "Doctors count: " . $stmt->fetch()['c'] . "<br>";

$stmt = $db->query('SELECT COUNT(*) as c FROM doctor_schedules');
echo "Schedules count: " . $stmt->fetch()['c'] . "<br>";

$stmt = $db->query('SELECT * FROM doctors LIMIT 5');
echo "Doctors: <pre>" . print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true) . "</pre><br>";

$stmt = $db->query('SELECT * FROM doctor_schedules LIMIT 10');
echo "Schedules: <pre>" . print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true) . "</pre><br>";
?>
