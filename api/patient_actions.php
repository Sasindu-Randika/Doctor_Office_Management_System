<?php
/**
 * api/patient_actions.php - Patient AJAX Actions Handler
 * Doctor's Office Management System
 */
require_once '../config.php';

header('Content-Type: application/json');

// Check if user is logged in
requireLogin();
$userRole = getUserRole();
if (!in_array($userRole, ['patient', 'doctor'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$db = getDBConnection();
$patientId = $_SESSION['patient_id'] ?? 0;
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        // =========== NOTIFICATIONS ===========
        case 'mark_all_read':
            $stmt = $db->prepare("UPDATE notifications SET status = 'read' WHERE user_id = ? AND status = 'sent'");
            $stmt->execute([$patientId]);
            echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
            break;

        case 'clear_all':
            $stmt = $db->prepare("DELETE FROM notifications WHERE user_id = ?");
            $stmt->execute([$patientId]);
            echo json_encode(['success' => true, 'message' => 'All notifications cleared']);
            break;

        case 'get_notification_count':
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND status = 'sent'");
            $stmt->execute([$patientId]);
            $count = $stmt->fetch()['count'];
            echo json_encode(['success' => true, 'count' => $count]);
            break;

        // =========== PRESCRIPTIONS ===========
        case 'filter_prescriptions':
            $filter = $_GET['filter'] ?? 'all';
            $search = $_GET['search'] ?? '';
            
            $whereClause = "WHERE p.patient_id = ?";
            $params = [$patientId];
            
            if ($filter !== 'all') {
                $whereClause .= " AND p.status = ?";
                $params[] = $filter;
            }
            
            if (!empty($search)) {
                $whereClause .= " AND (p.medicines LIKE ? OR du.full_name LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $sql = "
                SELECT p.*, du.full_name as doctor_name, d.specialization
                FROM prescriptions p
                JOIN doctors d ON p.doctor_id = d.id
                JOIN users du ON d.user_id = du.id
                $whereClause
                ORDER BY p.prescription_date DESC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $prescriptions = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'prescriptions' => $prescriptions]);
            break;

        // =========== LAB REPORTS ===========
        case 'filter_reports':
            $filter = $_GET['filter'] ?? 'all';
            $search = $_GET['search'] ?? '';
            
            $whereClause = "WHERE lt.patient_id = ?";
            $params = [$patientId];
            
            if ($filter !== 'all') {
                $whereClause .= " AND lt.status = ?";
                $params[] = $filter;
            }
            
            if (!empty($search)) {
                $whereClause .= " AND (lt.test_name LIKE ? OR du.full_name LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $sql = "
                SELECT lt.*, du.full_name as doctor_name, d.specialization
                FROM lab_tests lt
                JOIN doctors d ON lt.doctor_id = d.id
                JOIN users du ON d.user_id = du.id
                $whereClause
                ORDER BY lt.test_date DESC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $tests = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'tests' => $tests]);
            break;

        // =========== PRESCRIPTIONS ===========
        case 'patient_view_prescription':
            $prescriptionId = (int)($_GET['prescription_id'] ?? 0);
            
            if (empty($prescriptionId)) {
                echo json_encode(['success' => false, 'message' => 'Prescription ID is required']);
                break;
            }
            
            $stmt = $db->prepare("
                SELECT p.*, du.full_name as doctor_name, d.specialization
                FROM prescriptions p
                JOIN doctors d ON p.doctor_id = d.id
                JOIN users du ON d.user_id = du.id
                WHERE p.id = ? AND p.patient_id = ?
            ");
            $stmt->execute([$prescriptionId, $_SESSION['patient_id'] ?? 0]);
            $prescription = $stmt->fetch();
            
            if ($prescription) {
                echo json_encode(['success' => true, 'prescription' => $prescription]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Prescription not found']);
            }
            break;

        case 'view_prescription':
            $prescriptionId = (int)($_GET['prescription_id'] ?? 0);
            
            if (empty($prescriptionId)) {
                echo json_encode(['success' => false, 'message' => 'Prescription ID is required']);
                break;
            }
            
            $stmt = $db->prepare("
                SELECT p.*, u.full_name as patient_name
                FROM prescriptions p
                JOIN patients pt ON p.patient_id = pt.id
                JOIN users u ON pt.user_id = u.id
                WHERE p.id = ? AND p.doctor_id = ?
            ");
            $stmt->execute([$prescriptionId, $_SESSION['doctor_id'] ?? 0]);
            $prescription = $stmt->fetch();
            
            if ($prescription) {
                echo json_encode(['success' => true, 'prescription' => $prescription]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Prescription not found']);
            }
            break;

        case 'view_lab_test':
            $testId = (int)($_GET['test_id'] ?? 0);
            
            if (empty($testId)) {
                echo json_encode(['success' => false, 'message' => 'Test ID is required']);
                break;
            }
            
            $stmt = $db->prepare("
                SELECT lt.*, u.full_name as patient_name
                FROM lab_tests lt
                JOIN patients p ON lt.patient_id = p.id
                JOIN users u ON p.user_id = u.id
                WHERE lt.id = ? AND lt.doctor_id = ?
            ");
            $stmt->execute([$testId, $_SESSION['doctor_id'] ?? 0]);
            $test = $stmt->fetch();
            
            if ($test) {
                echo json_encode(['success' => true, 'test' => $test]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Test not found']);
            }
            break;

        case 'view_feedback':
            $feedbackId = (int)($_GET['feedback_id'] ?? 0);
            
            if (empty($feedbackId)) {
                echo json_encode(['success' => false, 'message' => 'Feedback ID is required']);
                break;
            }
            
            $stmt = $db->prepare("
                SELECT f.*, u.full_name as patient_name, u.email as patient_email
                FROM feedback f
                JOIN patients p ON f.patient_id = p.id
                JOIN users u ON p.user_id = u.id
                LEFT JOIN appointments a ON f.appointment_id = a.id
                WHERE f.id = ? AND (a.doctor_id = ? OR f.doctor_id = ?)
            ");
            $stmt->execute([$feedbackId, $_SESSION['doctor_id'] ?? 0, $_SESSION['doctor_id'] ?? 0]);
            $feedback = $stmt->fetch();
            
            if ($feedback) {
                echo json_encode(['success' => true, 'feedback' => $feedback]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Feedback not found']);
            }
            break;

        // =========== APPOINTMENTS ===========
        case 'view_appointment':
            $appointmentId = (int)($_GET['appointment_id'] ?? 0);
            
            if (empty($appointmentId)) {
                echo json_encode(['success' => false, 'message' => 'Appointment ID is required']);
                break;
            }
            
            $stmt = $db->prepare("
                SELECT a.*, u.full_name as patient_name, u.phone as patient_phone, u.email as patient_email
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN users u ON p.user_id = u.id
                WHERE a.id = ? AND a.doctor_id = ?
            ");
            $stmt->execute([$appointmentId, $_SESSION['doctor_id'] ?? 0]);
            $appointment = $stmt->fetch();
            
            if ($appointment) {
                echo json_encode(['success' => true, 'appointment' => $appointment]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Appointment not found']);
            }
            break;

        case 'view_patient_timeline':
            $patientId = (int)($_GET['patient_id'] ?? 0);
            
            if (empty($patientId)) {
                echo json_encode(['success' => false, 'message' => 'Patient ID is required']);
                break;
            }
            
            $doctorId = $_SESSION['doctor_id'] ?? 0;
            
            // Get unified timeline
            $stmt = $db->prepare("
                SELECT a.appointment_date as date, a.appointment_time as time, a.status, a.reason as description,
                       'appointment' as type, u.full_name as doctor_name, d.specialization
                FROM appointments a
                JOIN doctors d ON a.doctor_id = d.id
                JOIN users u ON d.user_id = u.id
                WHERE a.patient_id = ? AND a.doctor_id = ?
                UNION ALL
                SELECT p.prescription_date as date, NULL as time, p.status, p.medicines as description,
                       'prescription' as type, du.full_name as doctor_name, d.specialization
                FROM prescriptions p
                JOIN doctors d ON p.doctor_id = d.id
                JOIN users du ON d.user_id = du.id
                WHERE p.patient_id = ? AND p.doctor_id = ?
                UNION ALL
                SELECT lt.test_date as date, NULL as time, lt.status, lt.test_name as description,
                       'lab_test' as type, du.full_name as doctor_name, d.specialization
                FROM lab_tests lt
                JOIN doctors d ON lt.doctor_id = d.id
                JOIN users du ON d.user_id = du.id
                WHERE lt.patient_id = ? AND lt.doctor_id = ?
                ORDER BY date DESC, time DESC
                LIMIT 50
            ");
            $stmt->execute([$patientId, $doctorId, $patientId, $doctorId, $patientId, $doctorId]);
            $events = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'timeline' => $events]);
            break;

        case 'view_patient':
            $patientId = (int)($_GET['patient_id'] ?? 0);
            
            if (empty($patientId)) {
                echo json_encode(['success' => false, 'message' => 'Patient ID is required']);
                break;
            }
            
            // Get patient info
            $stmt = $db->prepare("
                SELECT p.*, u.full_name, u.email, u.phone, u.gender, u.date_of_birth
                FROM patients p
                JOIN users u ON p.user_id = u.id
                WHERE p.id = ?
            ");
            $stmt->execute([$patientId]);
            $patient = $stmt->fetch();
            
            if (!$patient) {
                echo json_encode(['success' => false, 'message' => 'Patient not found']);
                break;
            }
            
            // Get patient appointments with this doctor
            $stmt = $db->prepare("
                SELECT a.* FROM appointments a
                WHERE a.patient_id = ? AND a.doctor_id = ?
                ORDER BY a.appointment_date DESC
                LIMIT 10
            ");
            $stmt->execute([$patientId, $_SESSION['doctor_id'] ?? 0]);
            $appointments = $stmt->fetchAll();
            
            // Get patient prescriptions from this doctor
            $stmt = $db->prepare("
                SELECT p.* FROM prescriptions p
                WHERE p.patient_id = ? AND p.doctor_id = ?
                ORDER BY p.prescription_date DESC
                LIMIT 10
            ");
            $stmt->execute([$patientId, $_SESSION['doctor_id'] ?? 0]);
            $prescriptions = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'patient' => $patient,
                'appointments' => $appointments,
                'prescriptions' => $prescriptions
            ]);
            break;

        case 'check_availability':
            $doctorId = (int)($_GET['doctor_id'] ?? 0);
            $date = $_GET['date'] ?? '';
            
            if (empty($doctorId) || empty($date)) {
                echo json_encode(['success' => false, 'message' => 'Doctor and date are required']);
                break;
            }
            
            // Get the day of week for the selected date
            $dayOfWeek = date('l', strtotime($date)); // e.g., "Monday"
            
            // Get doctor's schedules for this day of week
            $stmt = $db->prepare("SELECT start_time, end_time FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1 ORDER BY start_time ASC");
            $stmt->execute([$doctorId, $dayOfWeek]);
            $schedules = $stmt->fetchAll();
            
            // Generate all possible 30-min slots based on doctor's schedules
            $allSlots = [];
            if (count($schedules) > 0) {
                foreach ($schedules as $sched) {
                    $start = strtotime($sched['start_time']);
                    $end = strtotime($sched['end_time']);
                    while ($start < $end) {
                        $allSlots[] = date('H:i', $start);
                        $start = strtotime('+30 minutes', $start);
                    }
                }
            } else {
                // Default slots if no schedule defined (backward compatibility)
                $allSlots = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'];
            }
            
            // Ensure slots are unique (in case blocks slightly overlap, though logic prevents it)
            $allSlots = array_unique($allSlots);
            
            // Get all booked slots for this doctor on this date
            $stmt = $db->prepare("SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status IN ('scheduled', 'confirmed')");
            $stmt->execute([$doctorId, $date]);
            $bookedSlots = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $availableSlots = array_diff($allSlots, $bookedSlots);
            
            echo json_encode([
                'success' => true, 
                'available' => count($availableSlots) > 0,
                'available_slots' => count($availableSlots),
                'booked_slots' => count($bookedSlots),
                'available_slots_list' => array_values($availableSlots),
                'has_schedule' => count($schedules) > 0 ? true : false
            ]);
            break;

        case 'save_clinical_notes':
            $appointmentId = (int)($_POST['appointment_id'] ?? 0);
            $diagnosis = sanitizeInput($_POST['diagnosis'] ?? '');
            $prescription = sanitizeInput($_POST['prescription'] ?? '');
            $notes = sanitizeInput($_POST['notes'] ?? '');
            
            if (empty($appointmentId)) {
                echo json_encode(['success' => false, 'message' => 'Appointment ID is required']);
                break;
            }
            
            $stmt = $db->prepare("UPDATE appointments SET diagnosis = ?, prescription_notes = ?, notes = CONCAT(COALESCE(notes, ''), '\n', ?), status = 'completed' WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$diagnosis, $prescription, $notes, $appointmentId, $_SESSION['doctor_id'] ?? 0]);
            
            echo json_encode(['success' => true, 'message' => 'Clinical notes saved successfully']);
            break;

        case 'cancel_appointment':
            $appointmentId = (int)($_POST['appointment_id'] ?? 0);
            $reason = sanitizeInput($_POST['reason'] ?? '');
            
            if (empty($appointmentId)) {
                echo json_encode(['success' => false, 'message' => 'Appointment ID is required']);
                break;
            }
            
            // Verify the appointment belongs to this patient
            $stmt = $db->prepare("SELECT id, appointment_date FROM appointments WHERE id = ? AND patient_id = ? AND status IN ('scheduled', 'confirmed')");
            $stmt->execute([$appointmentId, $patientId]);
            $appointment = $stmt->fetch();
            
            if (!$appointment) {
                echo json_encode(['success' => false, 'message' => 'Appointment not found or cannot be cancelled']);
                break;
            }
            
            $stmt = $db->prepare("UPDATE appointments SET status = 'cancelled', notes = CONCAT(COALESCE(notes, ''), '\nCancelled by patient: ', ?) WHERE id = ?");
            $stmt->execute([$reason, $appointmentId]);
            
            echo json_encode(['success' => true, 'message' => 'Appointment cancelled successfully']);
            break;

        // =========== INSURANCE ===========
        case 'view_claim':
            $claimId = (int)($_GET['claim_id'] ?? 0);
            
            $stmt = $db->prepare("
                SELECT ic.*, i.invoice_number, i.final_amount, i.created_at as invoice_date
                FROM insurance_claims ic
                JOIN invoices i ON ic.invoice_id = i.id
                WHERE ic.id = ? AND ic.patient_id = ?
            ");
            $stmt->execute([$claimId, $patientId]);
            $claim = $stmt->fetch();
            
            if ($claim) {
                echo json_encode(['success' => true, 'claim' => $claim]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Claim not found']);
            }
            break;

        // =========== TELEMEDICINE ===========
        case 'view_session':
            $sessionId = (int)($_GET['session_id'] ?? 0);
            
            $stmt = $db->prepare("
                SELECT ts.*, du.full_name as doctor_name, d.specialization, d.consultation_fee
                FROM telemedicine_sessions ts
                JOIN doctors d ON ts.doctor_id = d.id
                JOIN users du ON d.user_id = du.id
                WHERE ts.id = ? AND ts.patient_id = ?
            ");
            $stmt->execute([$sessionId, $patientId]);
            $session = $stmt->fetch();
            
            if ($session) {
                echo json_encode(['success' => true, 'session' => $session]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Session not found']);
            }
            break;

        // =========== PRESCRIPTION REFILL ===========
        case 'request_refill':
            $prescriptionId = (int)($_POST['prescription_id'] ?? 0);
            
            if (empty($prescriptionId)) {
                echo json_encode(['success' => false, 'message' => 'Prescription ID is required']);
                break;
            }
            
            $stmt = $db->prepare("SELECT id, status FROM prescriptions WHERE id = ? AND patient_id = ?");
            $stmt->execute([$prescriptionId, $patientId]);
            $prescription = $stmt->fetch();
            
            if (!$prescription) {
                echo json_encode(['success' => false, 'message' => 'Prescription not found']);
                break;
            }
            
            if ($prescription['status'] !== 'active') {
                echo json_encode(['success' => false, 'message' => 'Only active prescriptions can be refilled']);
                break;
            }
            
            // Create a notification for the doctor
            $doctorStmt = $db->prepare("SELECT doctor_id FROM prescriptions WHERE id = ?");
            $doctorStmt->execute([$prescriptionId]);
            $doctorData = $doctorStmt->fetch();
            
            if ($doctorData) {
                $notifStmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, status) VALUES (?, ?, ?, 'system', 'sent')");
                $notifStmt->execute([$doctorData['doctor_id'], 'Prescription Refill Request', 'Patient has requested a refill for prescription #' . $prescriptionId]);
            }
            
            echo json_encode(['success' => true, 'message' => 'Refill request submitted successfully']);
            break;

        // =========== LAB REPORT UPLOAD ===========
        case 'upload_lab_report':
            $testName = sanitizeInput($_POST['test_name'] ?? '');
            $notes = sanitizeInput($_POST['report_notes'] ?? '');
            
            if (empty($testName) || empty($_FILES['report_file'])) {
                echo json_encode(['success' => false, 'message' => 'Test name and file are required']);
                break;
            }
            
            $file = $_FILES['report_file'];
            if ($file['size'] > 5 * 1024 * 1024) {
                echo json_encode(['success' => false, 'message' => 'File size must be less than 5MB']);
                break;
            }
            
            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
            if (!in_array($file['type'], $allowedTypes)) {
                echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PDF, JPG, PNG allowed']);
                break;
            }
            
            // Create upload directory if not exists
            $uploadDir = '../uploads/lab_reports/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'lab_' . time() . '_' . uniqid() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Insert into database
                $stmt = $db->prepare("INSERT INTO lab_tests (patient_id, doctor_id, test_name, result, status, test_date, lab_notes) VALUES (?, ?, ?, ?, 'completed', CURDATE(), ?)");
                // Using doctor_id = 0 as placeholder (patient upload)
                $stmt->execute([$patientId, 0, $testName, $filename, $notes]);
                echo json_encode(['success' => true, 'message' => 'Lab report uploaded successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
            }
            break;

        // =========== PROFILE UPDATE ===========
        case 'update_profile':
            $fullName = sanitizeInput($_POST['full_name'] ?? '');
            $phone = sanitizeInput($_POST['phone'] ?? '');
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            
            if (empty($fullName)) {
                echo json_encode(['success' => false, 'message' => 'Full name is required']);
                break;
            }
            
            // Update basic info
            $stmt = $db->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
            $stmt->execute([$fullName, $phone, $_SESSION['user_id']]);
            
            // Update password if provided
            if (!empty($currentPassword) && !empty($newPassword)) {
                $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
                
                if (!password_verify($currentPassword, $user['password'])) {
                    echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
                    break;
                }
                
                if (strlen($newPassword) < 8) {
                    echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters']);
                    break;
                }
                
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            }
            
            // Update session
            $_SESSION['user_name'] = $fullName;
            
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);
            break;
    }
} catch (Exception $e) {
    error_log("Patient API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}