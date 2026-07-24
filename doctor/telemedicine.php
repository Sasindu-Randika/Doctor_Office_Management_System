<?php
// doctor/telemedicine.php - Doctor Telemedicine Management
require_once '../config.php';
requireRole(['doctor']);

$db = getDBConnection();
$doctorId = $_SESSION['doctor_id'];
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'start_session') {
        $sessionId = (int)($_POST['session_id'] ?? 0);
        
        if ($sessionId > 0) {
            try {
                $stmt = $db->prepare("UPDATE telemedicine_sessions SET status = 'active', actual_start_time = NOW() WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$sessionId, $doctorId]);
                setMessage('Session started successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to start session.', 'error');
            }
        }
        redirectTo('doctor/telemedicine.php');
    }
    
    if ($action === 'end_session') {
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $sessionNotes = sanitizeInput($_POST['session_notes'] ?? '');
        
        if ($sessionId > 0) {
            try {
                $stmt = $db->prepare("UPDATE telemedicine_sessions SET status = 'completed', actual_end_time = NOW(), session_notes = ? WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$sessionNotes, $sessionId, $doctorId]);
                setMessage('Session completed successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to end session.', 'error');
            }
        }
        redirectTo('doctor/telemedicine.php');
    }
    
    if ($action === 'add_telemedicine_session') {
        $patientId = $_POST['patient_id'] ?? '';
        $sessionDate = $_POST['session_date'] ?? '';
        $sessionTime = $_POST['session_time'] ?? '';
        $durationMinutes = (int)($_POST['duration_minutes'] ?? 30);
        $meetingUrl = sanitizeInput($_POST['meeting_url'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if (!empty($patientId) && !empty($sessionDate) && !empty($sessionTime)) {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare("INSERT INTO telemedicine_sessions (patient_id, doctor_id, session_date, session_time, duration_minutes, meeting_url, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                
                if ($patientId === 'all') {
                    $patientsList = $db->query("SELECT id FROM patients")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($patientsList as $pId) {
                        $stmt->execute([$pId, $doctorId, $sessionDate, $sessionTime, $durationMinutes, $meetingUrl, $notes]);
                    }
                    setMessage('Video/Session sent to all patients successfully!', 'success');
                } else {
                    $stmt->execute([(int)$patientId, $doctorId, $sessionDate, $sessionTime, $durationMinutes, $meetingUrl, $notes]);
                    setMessage('Telemedicine session scheduled successfully!', 'success');
                }
                $db->commit();
            } catch (PDOException $e) {
                $db->rollBack();
                setMessage('Failed to schedule telemedicine session.', 'error');
            }
        } else {
            setMessage('All required fields must be filled.', 'error');
        }
        redirectTo('doctor/telemedicine.php');
    }
    
    if ($action === 'edit_session') {
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $meetingUrl = sanitizeInput($_POST['meeting_url'] ?? '');
        
        if ($sessionId > 0) {
            try {
                // Ensure the doctor owns this session
                $stmt = $db->prepare("UPDATE telemedicine_sessions SET meeting_url=? WHERE id=? AND doctor_id=?");
                $stmt->execute([$meetingUrl, $sessionId, $doctorId]);
                setMessage('Video Link updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update session.', 'error');
            }
        }
        redirectTo('doctor/telemedicine.php');
    }
}

// Get doctor's telemedicine sessions with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = "WHERE ts.doctor_id = ?";
$params = [$doctorId];

if (!empty($search)) {
    $whereClause .= " AND u.full_name LIKE ?";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM telemedicine_sessions ts
    JOIN patients p ON ts.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get telemedicine sessions
$sql = "
    SELECT ts.*, u.full_name as patient_name, u.phone as patient_phone
    FROM telemedicine_sessions ts
    JOIN patients p ON ts.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    $whereClause
    ORDER BY ts.session_date DESC, ts.session_time DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll();

// Get today's sessions
$stmt = $db->prepare("
    SELECT ts.*, u.full_name as patient_name
    FROM telemedicine_sessions ts
    JOIN patients p ON ts.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE ts.doctor_id = ? AND ts.session_date = CURDATE()
    ORDER BY ts.session_time
");
$stmt->execute([$doctorId]);
$todaySessions = $stmt->fetchAll();

// Get patients for dropdown
$stmt = $db->prepare("
    SELECT p.id, u.full_name 
    FROM patients p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY u.full_name
");
$stmt->execute();
$patients = $stmt->fetchAll();

// Get session statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM telemedicine_sessions WHERE doctor_id = ? AND status = 'scheduled'");
$stmt->execute([$doctorId]);
$scheduledSessions = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM telemedicine_sessions WHERE doctor_id = ? AND status = 'completed'");
$stmt->execute([$doctorId]);
$completedSessions = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor - Telemedicine | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="d-flex">
        <?php require_once '../includes/doctor_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Telemedicine Sessions</span>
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
                <!-- Session Statistics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-video fa-2x text-primary mb-2"></i>
                                <h6>Scheduled Sessions</h6>
                                <h3 class="fw-bold"><?php echo $scheduledSessions; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-check-circle fa-2x text-success mb-2"></i>
                                <h6>Completed Sessions</h6>
                                <h3 class="fw-bold"><?php echo $completedSessions; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-calendar-day fa-2x text-info mb-2"></i>
                                <h6>Today's Sessions</h6>
                                <h3 class="fw-bold"><?php echo count($todaySessions); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-lg-8">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h5 class="fw-bold d-inline-block me-3">All Sessions</h5>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addSessionModal"><i class="fa fa-plus me-1"></i> Schedule Session</button>
                            </div>
                            <form method="GET" class="d-flex">
                                <input type="text" class="form-control me-2" name="search" placeholder="Search by patient..." value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-outline-primary">Search</button>
                            </form>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Patient</th>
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
                                                    $jsDate = date('M d, Y', strtotime($session['session_date']));
                                                    $jsTime = date('g:i A', strtotime($session['session_time']));
                                                    $jsDateTime = $jsDate . ' at ' . $jsTime;
                                                    $jsDuration = $session['duration_minutes'];
                                                    $jsStatus = ucfirst($session['status']);
                                                    $jsUrl = htmlspecialchars($session['meeting_url'] ?? '', ENT_QUOTES);
                                                    $jsNotes = htmlspecialchars($session['notes'] ?? '', ENT_QUOTES);
                                                    ?>
                                                    <button class="btn btn-sm btn-info" onclick="viewSession('<?php echo $jsPatient; ?>', '<?php echo $jsDateTime; ?>', '<?php echo $jsDuration; ?>', '<?php echo $jsStatus; ?>', '<?php echo $jsUrl; ?>', '<?php echo $jsNotes; ?>')" title="View Session"><i class="fa fa-eye"></i></button>
                                                    <button class="btn btn-sm btn-warning" onclick="editLink(<?php echo $session['id']; ?>, '<?php echo $jsUrl; ?>')" title="Edit Video Link"><i class="fa fa-edit"></i></button>
                                                    
                                                    <?php if ($session['status'] === 'scheduled'): ?>
                                                        <button class="btn btn-sm btn-success" onclick="startSession(<?php echo $session['id']; ?>)"><i class="fa fa-play"></i></button>
                                                    <?php elseif ($session['status'] === 'active'): ?>
                                                        <button class="btn btn-sm btn-danger" onclick="endSession(<?php echo $session['id']; ?>)"><i class="fa fa-stop"></i></button>
                                                    <?php endif; ?>
                                                    <?php if ($session['meeting_url']): ?>
                                                        <button class="btn btn-sm btn-primary" onclick="joinSession('<?php echo htmlspecialchars($session['meeting_url']); ?>')"><i class="fa fa-video"></i></button>
                                                    <?php endif; ?>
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
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Today's Sessions</h6>
                                <?php if (empty($todaySessions)): ?>
                                    <p class="text-muted">No sessions scheduled for today.</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($todaySessions as $session): ?>
                                        <div class="list-group-item px-0">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($session['patient_name']); ?></h6>
                                                <small><?php echo date('g:i A', strtotime($session['session_time'])); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo $session['duration_minutes']; ?> minutes</p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge <?php echo $session['status'] === 'scheduled' ? 'bg-warning text-dark' : ($session['status'] === 'active' ? 'bg-info' : 'bg-success'); ?>">
                                                    <?php echo ucfirst($session['status']); ?>
                                                </span>
                                                <div>
                                                    <button class="btn btn-sm btn-warning me-1" onclick="editLink(<?php echo $session['id']; ?>, '<?php echo htmlspecialchars($session['meeting_url'] ?? '', ENT_QUOTES); ?>')" title="Edit Video Link"><i class="fa fa-edit"></i></button>
                                                    <?php if ($session['meeting_url']): ?>
                                                        <button class="btn btn-sm btn-primary" onclick="joinSession('<?php echo htmlspecialchars($session['meeting_url']); ?>')">
                                                            <i class="fa fa-video"></i> Join
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                            </form>
                        </div>
                    </div>
                </div>
                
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
                                    <div class="mb-3">
                                        <label for="duration_minutes" class="form-label">Duration (minutes)</label>
                                        <select class="form-select" id="duration_minutes" name="duration_minutes">
                                            <option value="15">15 minutes</option>
                                            <option value="30" selected>30 minutes</option>
                                            <option value="45">45 minutes</option>
                                            <option value="60">60 minutes</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="meeting_url" class="form-label">Meeting URL (Optional)</label>
                                        <input type="url" class="form-control" id="meeting_url" name="meeting_url" placeholder="https://meet.example.com/room-id">
                                    </div>
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Notes (Optional)</label>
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

                <!-- End Session Modal -->
                <div class="modal fade" id="endSessionModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">End Session</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="end_session">
                                <input type="hidden" name="session_id" id="end_session_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="session_notes" class="form-label">Session Notes</label>
                                        <textarea class="form-control" id="session_notes" name="session_notes" rows="4" placeholder="Enter notes about the session"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger">End Session</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Edit Link Modal -->
                <div class="modal fade" id="editLinkModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-warning">
                                <h5 class="modal-title">Edit Video Link</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="edit_session">
                                <input type="hidden" name="session_id" id="edit_link_session_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="edit_meeting_url" class="form-label">Video / Meeting URL (e.g. YouTube, Zoom)</label>
                                        <input type="url" class="form-control" id="edit_meeting_url" name="meeting_url" placeholder="https://youtube.com/... or https://meet...">
                                        <small class="text-muted">You can paste a recorded video link here for the patient to watch later.</small>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-warning">Save Link</button>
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
        function viewSession(patient, datetime, duration, status, url, notes) {
            document.getElementById('view_patient').textContent = patient;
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
        
        function editLink(sessionId, url) {
            document.getElementById('edit_link_session_id').value = sessionId;
            document.getElementById('edit_meeting_url').value = url;
            new bootstrap.Modal(document.getElementById('editLinkModal')).show();
        }
        
        function startSession(sessionId) {
            if (confirm('Start this telemedicine session?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="start_session">
                    <input type="hidden" name="session_id" value="${sessionId}">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function endSession(sessionId) {
            document.getElementById('end_session_id').value = sessionId;
            new bootstrap.Modal(document.getElementById('endSessionModal')).show();
        }
        
        function joinSession(meetingUrl) {
            if (meetingUrl) {
                window.open(meetingUrl, '_blank');
            } else {
                alert('No meeting URL available for this session.');
            }
        }
    </script>
</body>
</html>


