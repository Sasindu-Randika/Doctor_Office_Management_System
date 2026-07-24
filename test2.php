<?php
require 'config.php';
$db = getDBConnection();
$stmt = $db->query('SELECT * FROM doctor_schedules WHERE doctor_id = 1');
echo "<pre>" . print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true) . "</pre>";
?>
