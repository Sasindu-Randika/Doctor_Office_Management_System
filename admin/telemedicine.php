<?php
// admin/telemedicine.php - Admin Telemedicine Management
require_once '../config.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_telemedicine_session') {
        $patientId = $_POST['patient_id'] ?? '';
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $sessionDate = $_POST['session_date'] ?? '';
        $sessionTime = $_POST['session_time'] ?? '';
        $durationMinutes = (int)($_POST['duration_minutes'] ?? 30);
        $meetingUrl = sanitizeInput($_POST['meeting_url'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if (empty($patientId) || empty($doctorId) || empty($sessionDate) || empty($sessionTime)) {
            setMessage('All required fields must be filled.', 'error');
        } else {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare("INSERT INTO telemedicine_sessions (patient_id, doctor_id, appointment_id, session_date, session_time, duration_minutes, meeting_url, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($patientId === 'all') {
                    // Send to all patients
                    $patients = $db->query("SELECT id FROM patients")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($patients as $pId) {
                        $stmt->execute([$pId, $doctorId, null, $sessionDate, $sessionTime, $durationMinutes, $meetingUrl, $notes]);
                    }
                    setMessage('Video/Session sent to all patients successfully!', 'success');
                } else {
                    $stmt->execute([(int)$patientId, $doctorId, $appointmentId ?: null, $sessionDate, $sessionTime, $durationMinutes, $meetingUrl, $notes]);
                    setMessage('Telemedicine session scheduled successfully!', 'success');
                }
                $db->commit();
            } catch (PDOException $e) {
                $db->rollBack();
                setMessage('Failed to schedule telemedicine session.', 'error');
            }
        }
        redirectTo('admin/telemedicine.php');
    }
    
    if ($action === 'update_session_status') {
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? '');
        
        if ($sessionId > 0 && !empty($status)) {
            try {
                $stmt = $db->prepare("UPDATE telemedicine_sessions SET status = ? WHERE id = ?");
                $stmt->execute([$status, $sessionId]);
                setMessage('Session status updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update session status.', 'error');
            }
        }
        redirectTo('admin/telemedicine.php');
    }
    
    if ($action === 'edit_session') {
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $sessionDate = $_POST['session_date'] ?? '';
        $sessionTime = $_POST['session_time'] ?? '';
        $durationMinutes = (int)($_POST['duration_minutes'] ?? 30);
        $meetingUrl = sanitizeInput($_POST['meeting_url'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if ($sessionId > 0 && !empty($sessionDate) && !empty($sessionTime)) {
            try {
                $stmt = $db->prepare("UPDATE telemedicine_sessions SET session_date=?, session_time=?, duration_minutes=?, meeting_url=?, notes=? WHERE id=?");
                $stmt->execute([$sessionDate, $sessionTime, $durationMinutes, $meetingUrl, $notes, $sessionId]);
                setMessage('Session updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update session.', 'error');
            }
        } else {
            setMessage('Required fields missing.', 'error');
        }
        redirectTo('admin/telemedicine.php');
    }
}

// Get telemedicine sessions with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR du.full_name LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm];
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM telemedicine_sessions ts
    JOIN patients p ON ts.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN doctors d ON ts.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get telemedicine sessions
$sql = "
    SELECT ts.*, u.full_name as patient_name, u.phone as patient_phone,
           du.full_name as doctor_name, d.specialization
    FROM telemedicine_sessions ts
    JOIN patients p ON ts.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN doctors d ON ts.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
    ORDER BY ts.session_date DESC, ts.session_time DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll();

// Get patients and doctors for dropdowns
$stmt = $db->query("SELECT p.id, u.full_name FROM patients p JOIN users u ON p.user_id = u.id ORDER BY u.full_name");
$patients = $stmt->fetchAll();

$stmt = $db->query("SELECT d.id, u.full_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.full_name");
$doctors = $stmt->fetchAll();

// Get telemedicine statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM telemedicine_sessions WHERE status = 'scheduled'");
$scheduledSessions = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM telemedicine_sessions WHERE status = 'completed'");
$completedSessions = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM telemedicine_sessions WHERE session_date = CURDATE()");
$todaySessions = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM telemedicine_sessions WHERE session_date > CURDATE()");
$upcomingSessions = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Telemedicine Management | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="d-flex">
        <nav class="sidebar p-3 vh-100 flex-shrink-0 d-none d-md-block" style="min-width:230px;">
            <a class="navbar-brand fw-bold fs-4 mb-3 d-block text-white" href="dashboard.php"><i class="fa-solid fa-stethoscope me-2"></i>Admin</a>
            <ul class="nav nav-pills flex-column mb-auto">
                <li><a href="dashboard.php" class="nav-link"><i class="fa fa-home me-2"></i>Dashboard</a></li>
                <li><a href="patients.php" class="nav-link"><i class="fa fa-user-injured me-2"></i>Patients</a></li>
                <li><a href="appointments.php" class="nav-link"><i class="fa fa-calendar-check me-2"></i>Appointments</a></li>
                <li><a href="financials.php" class="nav-link"><i class="fa fa-dollar-sign me-2"></i>Financials</a></li>
                <li><a href="reports.php" class="nav-link"><i class="fa fa-chart-bar me-2"></i>Reports</a></li>
                <li><a href="prescriptions.php" class="nav-link"><i class="fa fa-file-medical me-2"></i>Prescriptions</a></li>
                <li><a href="staff.php" class="nav-link"><i class="fa fa-user-md me-2"></i>Staff & Roles</a></li>
                <li><a href="notifications.php" class="nav-link"><i class="fa fa-bell me-2"></i>Notifications</a></li>
                <li><a href="inventory.php" class="nav-link"><i class="fa fa-pills me-2"></i>Inventory</a></li>
                <li><a href="feedback.php" class="nav-link"><i class="fa fa-comment-medical me-2"></i>Feedback</a></li>
                <li><a href="lab_tests.php" class="nav-link"><i class="fa fa-vials me-2"></i>Lab Tests</a></li>
                <li><a href="booking.php" class="nav-link"><i class="fa fa-calendar-alt me-2"></i>Bookings</a></li>
                <li><a href="emergency.php" class="nav-link"><i class="fa fa-ambulance me-2"></i>Emergency</a></li>
                <li><a href="insurance.php" class="nav-link"><i class="fa fa-shield-alt me-2"></i>Insurance</a></li>
                <li><a href="schedule.php" class="nav-link"><i class="fa fa-clock me-2"></i>Schedule</a></li>
                <li><a href="telemedicine.php" class="nav-link active"><i class="fa fa-video me-2"></i>Telemedicine</a></li>
                <li><a href="analytics.php" class="nav-link"><i class="fa fa-chart-pie me-2"></i>Analytics</a></li>
            </ul>
            <hr class="bg-white">
            <a href="../logout.php" class="btn btn-outline-light w-100"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
        </nav>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Telemedicine Management</span>
                </div>
            </nav>
            
            <?php if ($message): ?>
                <div class="container mt-3">
                    <div class="alert alert-<?php echo $message['type'] === 'error' ? 'danger' : $message['type']; ?> alert-dismissible fade show">
                        <?php echo $message['message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="container py-4">
                <!-- Telemedicine Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-video fa-2x text-primary mb-2"></i>
                                <h6>Scheduled Sessions</h6>
                                <h3 class="fw-bold"><?php echo $scheduledSessions; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-check-circle fa-2x text-success mb-2"></i>
                                <h6>Completed Sessions</h6>
                                <h3 class="fw-bold"><?php echo $completedSessions; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-calendar-day fa-2x text-info mb-2"></i>
                                <h6>Today's Sessions</h6>
                                <h3 class="fw-bold"><?php echo $todaySessions; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-calendar-week fa-2x text-warning mb-2"></i>
                                <h6>Upcoming Sessions</h6>
                                <h3 class="fw-bold"><?php echo $upcomingSessions; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Telemedicine Sessions</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSessionModal"><i class="fa fa-plus me-1"></i> Schedule Session</button>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient or doctor..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sessions as $session): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($session['patient_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($session['patient_phone']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($session['doctor_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($session['specialization']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo formatDate($session['session_date']); ?></td>
                                        <td><?php echo date('g:i A', strtotime($session['session_time'])); ?></td>
                                        <td><?php echo $session['duration_minutes']; ?> min</td>
                                        <td>
                                            <?php
                                            $statusClass = match($session['status']) {
                                                'scheduled' => 'bg-warning text-dark',
                                                'active' => 'bg-info',
                                                'completed' => 'bg-success',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($session['status']); ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $jsPatient = htmlspecialchars($session['patient_name'], ENT_QUOTES);
                                            $jsDoctor = htmlspecialchars($session['doctor_name'], ENT_QUOTES);
                                            $jsDate = date('M d, Y', strtotime($session['session_date']));
                                            $jsTime = date('g:i A', strtotime($session['session_time']));
                                            $jsDateTime = $jsDate . ' at ' . $jsTime;
                                            $jsDuration = $session['duration_minutes'];
                                            $jsStatus = ucfirst($session['status']);
                                            $jsUrl = htmlspecialchars($session['meeting_url'] ?? '', ENT_QUOTES);
                                            $jsNotes = htmlspecialchars($session['notes'] ?? '', ENT_QUOTES);
                                            ?>
                                            <button class="btn btn-sm btn-info" onclick="viewSession('<?php echo $jsPatient; ?>', '<?php echo $jsDoctor; ?>', '<?php echo $jsDateTime; ?>', '<?php echo $jsDuration; ?>', '<?php echo $jsStatus; ?>', '<?php echo $jsUrl; ?>', '<?php echo $jsNotes; ?>')" title="View Session"><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-warning" onclick="editSession(<?php echo $session['id']; ?>, '<?php echo $session['session_date']; ?>', '<?php echo $session['session_time']; ?>', <?php echo $session['duration_minutes']; ?>, '<?php echo $jsUrl; ?>', '<?php echo $jsNotes; ?>')" title="Edit Session"><i class="fa fa-edit"></i></button>
                                            <?php if ($session['meeting_url']): ?>
                                                <button class="btn btn-sm btn-success" onclick="joinSession('<?php echo htmlspecialchars($session['meeting_url']); ?>')"><i class="fa fa-video"></i></button>
                                            <?php endif; ?>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">Status</button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="#" onclick="updateSessionStatus(<?php echo $session['id']; ?>, 'scheduled')">Scheduled</a></li>
                                                    <li><a class="dropdown-item" href="#" onclick="updateSessionStatus(<?php echo $session['id']; ?>, 'active')">Active</a></li>
                                                    <li><a class="dropdown-item" href="#" onclick="updateSessionStatus(<?php echo $session['id']; ?>, 'completed')">Completed</a></li>
                                                    <li><a class="dropdown-item" href="#" onclick="updateSessionStatus(<?php echo $session['id']; ?>, 'cancelled')">Cancelled</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                <nav aria-label="Page navigation" class="mt-3">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['has_prev']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                
                <!-- Add Session Modal -->
                <div class="modal fade" id="addSessionModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Schedule Telemedicine Session</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_telemedicine_session">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="patient_id" class="form-label">Patient</label>
                                                <select class="form-select" id="patient_id" name="patient_id" required>
                                                    <option value="">Select Patient</option>
                                                    <option value="all" class="fw-bold text-primary">All Patients</option>
                                                    <?php foreach ($patients as $patient): ?>
                                                        <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['full_name']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="doctor_id" class="form-label">Doctor</label>
                                                <select class="form-select" id="doctor_id" name="doctor_id" required>
                                                    <option value="">Select Doctor</option>
                                                    <?php foreach ($doctors as $doctor): ?>
                                                        <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name'] . ' - ' . $doctor['specialization']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="session_date" class="form-label">Session Date</label>
                                                <input type="date" class="form-control" id="session_date" name="session_date" required min="<?php echo date('Y-m-d'); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="session_time" class="form-label">Session Time</label>
                                                <input type="time" class="form-control" id="session_time" name="session_time" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="duration_minutes" class="form-label">Duration (minutes)</label>
                                                <select class="form-select" id="duration_minutes" name="duration_minutes">
                                                    <option value="15">15 minutes</option>
                                                    <option value="30" selected>30 minutes</option>
                                                    <option value="45">45 minutes</option>
                                                    <option value="60">60 minutes</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="appointment_id" class="form-label">Related Appointment (Optional)</label>
                                                <select class="form-select" id="appointment_id" name="appointment_id">
                                                    <option value="">Select Appointment</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="meeting_url" class="form-label">Meeting URL</label>
                                        <input type="url" class="form-control" id="meeting_url" name="meeting_url" placeholder="https://meet.example.com/room-id">
                                    </div>
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Session notes or special instructions"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Schedule Session</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Edit Session Modal -->
                <div class="modal fade" id="editSessionModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-warning">
                                <h5 class="modal-title">Edit Telemedicine Session</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="edit_session">
                                <input type="hidden" name="session_id" id="edit_session_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_session_date" class="form-label">Session Date</label>
                                                <input type="date" class="form-control" id="edit_session_date" name="session_date" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_session_time" class="form-label">Session Time</label>
                                                <input type="time" class="form-control" id="edit_session_time" name="session_time" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_duration_minutes" class="form-label">Duration (minutes)</label>
                                                <select class="form-select" id="edit_duration_minutes" name="duration_minutes">
                                                    <option value="15">15 minutes</option>
                                                    <option value="30">30 minutes</option>
                                                    <option value="45">45 minutes</option>
                                                    <option value="60">60 minutes</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_meeting_url" class="form-label">Video / Meeting URL (e.g. YouTube, Zoom)</label>
                                        <input type="url" class="form-control" id="edit_meeting_url" name="meeting_url" placeholder="https://youtube.com/... or https://meet...">
                                        <small class="text-muted">You can paste a recorded video link here for the patient to watch later.</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="edit_notes" name="notes" rows="3"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-warning">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- View Session Modal -->
                <div class="modal fade" id="viewSessionModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title">Session Details</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p><strong>Patient:</strong> <span id="view_patient"></span></p>
                                <p><strong>Doctor:</strong> <span id="view_doctor"></span></p>
                                <p><strong>Date & Time:</strong> <span id="view_datetime"></span></p>
                                <p><strong>Duration:</strong> <span id="view_duration"></span> mins</p>
                                <p><strong>Status:</strong> <span id="view_status"></span></p>
                                <p><strong>Video/Meeting Link:</strong> <a href="#" id="view_url" target="_blank">Not set</a></p>
                                <hr>
                                <p><strong>Notes:</strong></p>
                                <p id="view_notes" class="bg-light p-2 rounded"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
    <script>
        function viewSession(patient, doctor, datetime, duration, status, url, notes) {
            document.getElementById('view_patient').textContent = patient;
            document.getElementById('view_doctor').textContent = doctor;
            document.getElementById('view_datetime').textContent = datetime;
            document.getElementById('view_duration').textContent = duration;
            document.getElementById('view_status').textContent = status;
            
            const urlEl = document.getElementById('view_url');
            if (url) {
                urlEl.href = url;
                urlEl.textContent = url;
                urlEl.className = "";
            } else {
                urlEl.removeAttribute('href');
                urlEl.textContent = 'Not set';
                urlEl.className = "text-muted text-decoration-none";
            }
            
            document.getElementById('view_notes').textContent = notes || 'No notes provided.';
            new bootstrap.Modal(document.getElementById('viewSessionModal')).show();
        }
        
        function editSession(id, date, time, duration, url, notes) {
            document.getElementById('edit_session_id').value = id;
            document.getElementById('edit_session_date').value = date;
            document.getElementById('edit_session_time').value = time;
            document.getElementById('edit_duration_minutes').value = duration;
            document.getElementById('edit_meeting_url').value = url;
            document.getElementById('edit_notes').value = notes;
            
            new bootstrap.Modal(document.getElementById('editSessionModal')).show();
        }
        
        function joinSession(meetingUrl) {
            if (meetingUrl) {
                window.open(meetingUrl, '_blank');
            } else {
                alert('No meeting URL available for this session.');
            }
        }
        
        function updateSessionStatus(sessionId, status) {
            if (confirm(`Update session status to ${status}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_session_status">
                    <input type="hidden" name="session_id" value="${sessionId}">
                    <input type="hidden" name="status" value="${status}">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Load appointments when patient is selected
        document.getElementById('patient_id').addEventListener('change', function() {
            const patientId = this.value;
            const appointmentSelect = document.getElementById('appointment_id');
            
            if (patientId) {
                fetch(`../api/get_patient_appointments.php?patient_id=${patientId}`)
                    .then(response => response.json())
                    .then(data => {
                        appointmentSelect.innerHTML = '<option value="">Select Appointment</option>';
                        if (data.success) {
                            data.appointments.forEach(appointment => {
                                const option = document.createElement('option');
                                option.value = appointment.id;
                                option.textContent = `${appointment.appointment_date} at ${appointment.appointment_time}`;
                                appointmentSelect.appendChild(option);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            } else {
                appointmentSelect.innerHTML = '<option value="">Select Appointment</option>';
            }
        });
    </script>
</body>
</html>


