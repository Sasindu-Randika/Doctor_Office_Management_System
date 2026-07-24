<?php
require_once 'config.php';

try {
    $db = get_db_connection();

    function addColumn($db, $table, $column, $definition) {
        $stmt = $db->prepare("SELECT * FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([DB_NAME, $table, $column]);
        if ($stmt->rowCount() == 0) {
            $db->exec("ALTER TABLE $table ADD COLUMN $column $definition");
            echo "Added $column to $table.<br>";
        } else {
            echo "$column already exists in $table.<br>";
        }
    }

    addColumn($db, 'lab_tests', 'report_file_path', 'VARCHAR(255) DEFAULT NULL AFTER result');
    addColumn($db, 'feedback', 'doctor_id', 'INT NULL AFTER patient_id');
    addColumn($db, 'feedback', 'appointment_id', 'INT NULL AFTER doctor_id');
    
    // Appointments missing columns
    addColumn($db, 'appointments', 'diagnosis', 'TEXT NULL AFTER reason');
    addColumn($db, 'appointments', 'prescription_notes', 'TEXT NULL AFTER diagnosis');
    
    // Attempt to add foreign keys
    try {
        $db->exec("ALTER TABLE feedback ADD CONSTRAINT fk_feedback_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL");
        $db->exec("ALTER TABLE feedback ADD CONSTRAINT fk_feedback_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL");
        echo "FK added.<br>";
    } catch (PDOException $e) {
        echo "FK constraint note: " . $e->getMessage() . "<br>";
    }

    echo "Database migration complete!<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
