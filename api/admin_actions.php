<?php
require_once '../config.php';

header('Content-Type: application/json');

requireLogin();
$userRole = getUserRole();
if ($userRole !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$db = getDBConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_patient':
            $patientId = (int)($_GET['id'] ?? 0);
            if (empty($patientId)) {
                echo json_encode(['success' => false, 'message' => 'Patient ID required']);
                break;
            }
            $stmt = $db->prepare("SELECT p.*, u.full_name, u.email, u.phone, u.gender, u.date_of_birth, u.status FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
            $stmt->execute([$patientId]);
            $patient = $stmt->fetch();
            echo $patient ? json_encode(['success' => true, 'patient' => $patient]) : json_encode(['success' => false, 'message' => 'Not found']);
            break;
            
        case 'get_doctor':
            $doctorId = (int)($_GET['id'] ?? 0);
            if (empty($doctorId)) {
                echo json_encode(['success' => false, 'message' => 'Doctor ID required']);
                break;
            }
            $stmt = $db->prepare("SELECT d.*, u.full_name, u.email, u.phone, u.gender, u.date_of_birth, u.status FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
            $stmt->execute([$doctorId]);
            $doctor = $stmt->fetch();
            echo $doctor ? json_encode(['success' => true, 'doctor' => $doctor]) : json_encode(['success' => false, 'message' => 'Not found']);
            break;
            
        case 'get_recent_activities':
            $limit = (int)($_GET['limit'] ?? 10);
            $stmt = $db->prepare("SELECT al.*, u.full_name, u.role FROM activity_logs al JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT ?");
            $stmt->execute([$limit]);
            echo json_encode(['success' => true, 'activities' => $stmt->fetchAll()]);
            break;
            
        case 'get_dashboard_stats':
            $stats = [];
            $stmt = $db->query("SELECT COUNT(*) as total FROM patients");
            $stats['total_patients'] = $stmt->fetch()['total'];
            $stmt = $db->query("SELECT COUNT(*) as total FROM doctors");
            $stats['total_doctors'] = $stmt->fetch()['total'];
            $stmt = $db->query("SELECT COUNT(*) as total FROM appointments WHERE appointment_date = CURDATE()");
            $stats['today_appointments'] = $stmt->fetch()['total'];
            $stmt = $db->query("SELECT COALESCE(SUM(final_amount), 0) as total FROM invoices WHERE status = 'paid'");
            $stats['total_revenue'] = $stmt->fetch()['total'];
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}