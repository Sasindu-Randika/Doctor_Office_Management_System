<?php
require_once 'config.php';
try {
    $db = get_db_connection();
    $stmt = $db->query("
        SELECT 
            COUNT(DISTINCT p.id) as total_patients,
            COUNT(DISTINCT a.id) as total_appointments,
            COUNT(DISTINCT pr.id) as total_prescriptions,
            COUNT(DISTINCT lt.id) as total_lab_tests,
            SUM(CASE WHEN i.status = 'paid' THEN i.final_amount ELSE 0 END) as total_revenue
        FROM patients p
        LEFT JOIN appointments a ON p.id = a.patient_id
        LEFT JOIN prescriptions pr ON p.id = pr.patient_id
        LEFT JOIN lab_tests lt ON p.id = lt.patient_id
        LEFT JOIN invoices i ON p.id = i.patient_id
    ");
    $monthlyStats = $stmt->fetch();
    print_r($monthlyStats);
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
