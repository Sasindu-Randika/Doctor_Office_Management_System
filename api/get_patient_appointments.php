<?php
// api/get_patient_appointments.php
require_once '../config.php';
require_once '../includes/init.php';

header('Content-Type: application/json');

// Only allow authenticated users
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$db = getDBConnection();
$patientId = (int)($_GET['patient_id'] ?? 0);

if ($patientId > 0) {
    try {
        $stmt = $db->prepare("
            SELECT id, appointment_date, appointment_time, status 
            FROM appointments 
            WHERE patient_id = ? 
            ORDER BY appointment_date DESC, appointment_time DESC
        ");
        $stmt->execute([$patientId]);
        $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format dates and times for frontend
        foreach ($appointments as &$appt) {
            $appt['appointment_date'] = date('M d, Y', strtotime($appt['appointment_date']));
            $appt['appointment_time'] = date('h:i A', strtotime($appt['appointment_time']));
        }
        
        echo json_encode([
            'success' => true,
            'appointments' => $appointments
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid patient ID']);
}
