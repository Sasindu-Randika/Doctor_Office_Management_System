<?php
require_once 'config.php';
$db = getDBConnection();

try {
    // Make patient_id nullable in emergency_cases
    $db->exec("ALTER TABLE emergency_cases MODIFY patient_id INT NULL");
    echo "Successfully made patient_id nullable in emergency_cases.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
