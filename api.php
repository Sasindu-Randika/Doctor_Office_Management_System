<?php
/**
 * api.php - RESTful API Router
 * Doctor's Office Management System
 * 
 * Provides JSON API endpoints for external integrations and AJAX calls.
 * 
 * Endpoints:
 *   GET  /api.php/appointments    - List appointments
 *   GET  /api.php/appointments/1  - Get appointment by ID
 *   POST /api.php/appointments    - Create appointment
 *   PUT  /api.php/appointments/1  - Update appointment
 *   DELETE /api.php/appointments/1 - Delete appointment
 *   GET  /api.php/patients        - List patients
 *   GET  /api.php/doctors         - List doctors
 *   GET  /api.php/stats/dashboard - Dashboard statistics
 */

require_once 'config.php';

// Set JSON content type
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight CORS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Parse the request
$requestUri = $_SERVER['REQUEST_URI'];
$basePath = dirname($_SERVER['SCRIPT_NAME']);
$route = str_replace($basePath, '', parse_url($requestUri, PHP_URL_PATH));
$route = ltrim($route, '/');
$method = $_SERVER['REQUEST_METHOD'];

// Parse route segments
$segments = explode('/', $route);
$resource = $segments[0] ?? '';
$id = $segments[1] ?? null;
$subResource = $segments[2] ?? null;

// Get JSON request body for POST/PUT
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// Require authentication for all API routes except health check
if ($resource !== 'health') {
    require_login();
}

try {
    $db = get_db_connection();
    
    switch ($resource) {
        case 'health':
            echo json_encode(['status' => 'ok', 'version' => SITE_VERSION, 'timestamp' => date('c')]);
            break;
            
        case 'appointments':
            handleAppointments($db, $method, $id, $input, $segments);
            break;
            
        case 'patients':
            handlePatients($db, $method, $id, $input);
            break;
            
        case 'doctors':
            handleDoctors($db, $method, $id, $input);
            break;
            
        case 'stats':
            handleStats($db, $method, $id, $subResource);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Resource not found', 'resource' => $resource]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error', 'message' => $e->getMessage()]);
}

// ============================================================================
// HANDLER FUNCTIONS
// ============================================================================

/**
 * Handle appointments CRUD
 */
function handleAppointments($db, $method, $id, $input, $segments) {
    switch ($method) {
        case 'GET':
            if ($id && isset($segments[2]) && $segments[2] === 'export') {
                // Export appointments as JSON
                $stmt = $db->query("
                    SELECT a.*, u.full_name as patient_name, du.full_name as doctor_name, d.specialization
                    FROM appointments a
                    JOIN patients p ON a.patient_id = p.id
                    JOIN users u ON p.user_id = u.id
                    JOIN doctors d ON a.doctor_id = d.id
                    JOIN users du ON d.user_id = du.id
                    ORDER BY a.appointment_date DESC
                ");
                $appointments = $stmt->fetchAll();
                echo json_encode(['data' => $appointments, 'count' => count($appointments)]);
            } elseif ($id) {
                // Get single appointment
                $stmt = $db->prepare("
                    SELECT a.*, u.full_name as patient_name, du.full_name as doctor_name, d.specialization
                    FROM appointments a
                    JOIN patients p ON a.patient_id = p.id
                    JOIN users u ON p.user_id = u.id
                    JOIN doctors d ON a.doctor_id = d.id
                    JOIN users du ON d.user_id = du.id
                    WHERE a.id = ?
                ");
                $stmt->execute([$id]);
                $appointment = $stmt->fetch();
                if ($appointment) {
                    echo json_encode($appointment);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'Appointment not found']);
                }
            } else {
                // List appointments with optional filters
                $where = '';
                $params = [];
                if (!empty($_GET['status'])) {
                    $where = "WHERE a.status = ?";
                    $params[] = $_GET['status'];
                }
                if (!empty($_GET['doctor_id'])) {
                    $where = $where ? "$where AND a.doctor_id = ?" : "WHERE a.doctor_id = ?";
                    $params[] = (int)$_GET['doctor_id'];
                }
                if (!empty($_GET['date_from'])) {
                    $where = $where ? "$where AND a.appointment_date >= ?" : "WHERE a.appointment_date >= ?";
                    $params[] = $_GET['date_from'];
                }
                
                $stmt = $db->prepare("
                    SELECT a.*, u.full_name as patient_name, du.full_name as doctor_name, d.specialization
                    FROM appointments a
                    JOIN patients p ON a.patient_id = p.id
                    JOIN users u ON p.user_id = u.id
                    JOIN doctors d ON a.doctor_id = d.id
                    JOIN users du ON d.user_id = du.id
                    $where
                    ORDER BY a.appointment_date DESC
                    LIMIT 100
                ");
                $stmt->execute($params);
                echo json_encode($stmt->fetchAll());
            }
            break;
            
        case 'POST':
            $patientId = (int)($input['patient_id'] ?? 0);
            $doctorId = (int)($input['doctor_id'] ?? 0);
            $date = $input['appointment_date'] ?? '';
            $time = $input['appointment_time'] ?? '';
            $reason = sanitize_input($input['reason'] ?? '');
            
            if (!$patientId || !$doctorId || !$date || !$time) {
                http_response_code(400);
                echo json_encode(['error' => 'Missing required fields: patient_id, doctor_id, appointment_date, appointment_time']);
                break;
            }
            
            $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$patientId, $doctorId, $date, $time, $reason]);
            
            $newId = $db->lastInsertId();
            log_activity($_SESSION['user_id'], 'api_create_appointment', "Created appointment #$newId via API");
            
            http_response_code(201);
            echo json_encode(['message' => 'Appointment created', 'id' => $newId]);
            break;
            
        case 'PUT':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Appointment ID required']);
                break;
            }
            $updates = [];
            $params = [];
            foreach (['appointment_date', 'appointment_time', 'status', 'reason', 'notes'] as $field) {
                if (isset($input[$field])) {
                    $updates[] = "$field = ?";
                    $params[] = $input[$field];
                }
            }
            if (empty($updates)) {
                http_response_code(400);
                echo json_encode(['error' => 'No fields to update']);
                break;
            }
            $params[] = $id;
            $sql = "UPDATE appointments SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            
            log_activity($_SESSION['user_id'], 'api_update_appointment', "Updated appointment #$id via API");
            echo json_encode(['message' => 'Appointment updated', 'id' => $id]);
            break;
            
        case 'DELETE':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Appointment ID required']);
                break;
            }
            $stmt = $db->prepare("DELETE FROM appointments WHERE id = ?");
            $stmt->execute([$id]);
            
            log_activity($_SESSION['user_id'], 'api_delete_appointment', "Deleted appointment #$id via API");
            echo json_encode(['message' => 'Appointment deleted']);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
}

/**
 * Handle patients listing
 */
function handlePatients($db, $method, $id, $input) {
    if ($method !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }
    
    if ($id) {
        $stmt = $db->prepare("
            SELECT u.*, p.emergency_contact, p.emergency_phone, p.insurance_provider, p.insurance_policy_number, p.medical_history, p.allergies
            FROM users u
            JOIN patients p ON u.id = p.user_id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $patient = $stmt->fetch();
        if ($patient) {
            echo json_encode($patient);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Patient not found']);
        }
    } else {
        $stmt = $db->query("
            SELECT u.id, u.full_name, u.email, u.phone, u.gender, u.date_of_birth, p.insurance_provider
            FROM users u
            JOIN patients p ON u.id = p.user_id
            ORDER BY u.full_name
        ");
        echo json_encode($stmt->fetchAll());
    }
}

/**
 * Handle doctors listing
 */
function handleDoctors($db, $method, $id, $input) {
    if ($method !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }
    
    if ($id) {
        $stmt = $db->prepare("
            SELECT u.*, d.specialization, d.license_number, d.experience_years, d.consultation_fee, d.bio
            FROM users u
            JOIN doctors d ON u.id = d.user_id
            WHERE d.id = ?
        ");
        $stmt->execute([$id]);
        $doctor = $stmt->fetch();
        if ($doctor) {
            echo json_encode($doctor);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Doctor not found']);
        }
    } else {
        $stmt = $db->query("
            SELECT d.id, u.full_name, u.email, d.specialization, d.consultation_fee, d.experience_years
            FROM doctors d
            JOIN users u ON d.user_id = u.id
            ORDER BY u.full_name
        ");
        echo json_encode($stmt->fetchAll());
    }
}

/**
 * Handle statistics endpoints
 */
function handleStats($db, $method, $id, $subResource) {
    if ($method !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }
    
    switch ($subResource) {
        case 'dashboard':
            $stats = [];
            $stmt = $db->query("SELECT COUNT(*) as total FROM patients");
            $stats['total_patients'] = (int)$stmt->fetch()['total'];
            
            $stmt = $db->query("SELECT COUNT(*) as total FROM appointments WHERE appointment_date = CURDATE()");
            $stats['today_appointments'] = (int)$stmt->fetch()['total'];
            
            $stmt = $db->query("SELECT COUNT(*) as total FROM doctors");
            $stats['total_doctors'] = (int)$stmt->fetch()['total'];
            
            $stmt = $db->query("SELECT COALESCE(SUM(final_amount), 0) as total FROM invoices WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status = 'paid'");
            $stats['monthly_revenue'] = (float)$stmt->fetch()['total'];
            
            $stmt = $db->query("SELECT status, COUNT(*) as count FROM appointments GROUP BY status");
            $stats['appointment_statuses'] = $stmt->fetchAll();
            
            echo json_encode($stats);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Statistic not found']);
    }
}
