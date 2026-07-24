<?php
// admin/schedule.php - Admin Schedule Management
require_once '../config.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_schedule') {
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $dayOfWeek = sanitizeInput($_POST['day_of_week'] ?? '');
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        
        if (empty($doctorId) || empty($dayOfWeek) || empty($startTime) || empty($endTime)) {
            setMessage('All fields are required.', 'error');
        } else {
            try {
                // Check for overlapping schedules on the same day
                $stmt = $db->prepare("
                    SELECT id FROM doctor_schedules 
                    WHERE doctor_id = ? AND day_of_week = ? 
                    AND (start_time < ? AND end_time > ?)
                ");
                $stmt->execute([$doctorId, $dayOfWeek, $endTime, $startTime]);
                
                if ($stmt->fetch()) {
                    setMessage('This schedule overlaps with an existing schedule for this doctor on this day.', 'error');
                } else {
                    $stmt = $db->prepare("INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, is_available) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$doctorId, $dayOfWeek, $startTime, $endTime, $isAvailable]);
                    setMessage('Schedule added successfully!', 'success');
                }
            } catch (PDOException $e) {
                setMessage('Failed to add schedule.', 'error');
            }
        }
        redirectTo('admin/schedule.php');
    }
    
    if ($action === 'update_schedule') {
        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        
        if ($scheduleId > 0 && !empty($startTime) && !empty($endTime)) {
            try {
                // First get the doctor_id and day_of_week for this schedule
                $stmt = $db->prepare("SELECT doctor_id, day_of_week FROM doctor_schedules WHERE id = ?");
                $stmt->execute([$scheduleId]);
                $schedInfo = $stmt->fetch();
                
                if ($schedInfo) {
                    // Check for overlapping schedules (excluding self)
                    $stmt = $db->prepare("
                        SELECT id FROM doctor_schedules 
                        WHERE doctor_id = ? AND day_of_week = ? 
                        AND id != ? 
                        AND (start_time < ? AND end_time > ?)
                    ");
                    $stmt->execute([$schedInfo['doctor_id'], $schedInfo['day_of_week'], $scheduleId, $endTime, $startTime]);
                    
                    if ($stmt->fetch()) {
                        setMessage('The updated time overlaps with another schedule block for this doctor.', 'error');
                    } else {
                        $stmt = $db->prepare("UPDATE doctor_schedules SET start_time = ?, end_time = ?, is_available = ? WHERE id = ?");
                        $stmt->execute([$startTime, $endTime, $isAvailable, $scheduleId]);
                        setMessage('Schedule updated successfully!', 'success');
                    }
                }
            } catch (PDOException $e) {
                setMessage('Failed to update schedule.', 'error');
            }
        }
        redirectTo('admin/schedule.php');
    }
    
    if ($action === 'delete_schedule') {
        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        
        if ($scheduleId > 0) {
            try {
                $stmt = $db->prepare("DELETE FROM doctor_schedules WHERE id = ?");
                $stmt->execute([$scheduleId]);
                setMessage('Schedule deleted successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to delete schedule.', 'error');
            }
        }
        redirectTo('admin/schedule.php');
    }
}

// Get schedules with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR ds.day_of_week LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm];
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM doctor_schedules ds
    JOIN doctors d ON ds.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get schedules
$sql = "
    SELECT ds.*, u.full_name as doctor_name, d.specialization
    FROM doctor_schedules ds
    JOIN doctors d ON ds.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    $whereClause
    ORDER BY ds.day_of_week, ds.start_time
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$schedules = $stmt->fetchAll();

// Get doctors for dropdown
$stmt = $db->query("SELECT d.id, u.full_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.full_name");
$doctors = $stmt->fetchAll();

// Get schedule statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM doctor_schedules WHERE is_available = 1");
$availableSchedules = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(DISTINCT doctor_id) as total FROM doctor_schedules");
$doctorsWithSchedules = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM doctor_schedules WHERE is_available = 0");
$unavailableSchedules = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Schedule Management | DocManage</title>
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
                <li><a href="schedule.php" class="nav-link active"><i class="fa fa-clock me-2"></i>Schedule</a></li>
                <li><a href="telemedicine.php" class="nav-link"><i class="fa fa-video me-2"></i>Telemedicine</a></li>
                <li><a href="analytics.php" class="nav-link"><i class="fa fa-chart-pie me-2"></i>Analytics</a></li>
            </ul>
            <hr class="bg-white">
            <a href="../logout.php" class="btn btn-outline-light w-100"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
        </nav>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Schedule Management</span>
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
                <!-- Schedule Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-check-circle fa-2x text-success mb-2"></i>
                                <h6>Available Schedules</h6>
                                <h3 class="fw-bold"><?php echo $availableSchedules; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-user-md fa-2x text-primary mb-2"></i>
                                <h6>Doctors Scheduled</h6>
                                <h3 class="fw-bold"><?php echo $doctorsWithSchedules; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-times-circle fa-2x text-danger mb-2"></i>
                                <h6>Unavailable</h6>
                                <h3 class="fw-bold"><?php echo $unavailableSchedules; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-calendar-alt fa-2x text-info mb-2"></i>
                                <h6>Total Schedules</h6>
                                <h3 class="fw-bold"><?php echo $totalRecords; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Doctor Schedules</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal"><i class="fa fa-plus me-1"></i> Add Schedule</button>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by doctor or day..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Doctor</th>
                                        <th>Day</th>
                                        <th>Start Time</th>
                                        <th>End Time</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($schedules as $schedule): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($schedule['doctor_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($schedule['specialization']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($schedule['day_of_week']); ?></td>
                                        <td><?php echo date('g:i A', strtotime($schedule['start_time'])); ?></td>
                                        <td><?php echo date('g:i A', strtotime($schedule['end_time'])); ?></td>
                                        <td>
                                            <?php if ($schedule['is_available']): ?>
                                                <span class="badge bg-success">Available</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Unavailable</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick='viewSchedule(<?php echo htmlspecialchars(json_encode($schedule), ENT_QUOTES, "UTF-8"); ?>)'><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-warning" onclick="editSchedule(<?php echo $schedule['id']; ?>, '<?php echo $schedule['start_time']; ?>', '<?php echo $schedule['end_time']; ?>', <?php echo $schedule['is_available']; ?>)"><i class="fa fa-edit"></i></button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this schedule?');">
                                                <input type="hidden" name="action" value="delete_schedule">
                                                <input type="hidden" name="schedule_id" value="<?php echo $schedule['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <button type="submit" class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button>
                                            </form>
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
                
                <!-- Add Schedule Modal -->
                <div class="modal fade" id="addScheduleModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Add Doctor Schedule</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_schedule">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="doctor_id" class="form-label">Doctor</label>
                                        <select class="form-select" id="doctor_id" name="doctor_id" required>
                                            <option value="">Select Doctor</option>
                                            <?php foreach ($doctors as $doctor): ?>
                                                <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name'] . ' - ' . $doctor['specialization']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="day_of_week" class="form-label">Day of Week</label>
                                        <select class="form-select" id="day_of_week" name="day_of_week" required>
                                            <option value="">Select Day</option>
                                            <option value="Monday">Monday</option>
                                            <option value="Tuesday">Tuesday</option>
                                            <option value="Wednesday">Wednesday</option>
                                            <option value="Thursday">Thursday</option>
                                            <option value="Friday">Friday</option>
                                            <option value="Saturday">Saturday</option>
                                            <option value="Sunday">Sunday</option>
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="start_time" class="form-label">Start Time</label>
                                                <input type="time" class="form-control" id="start_time" name="start_time" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="end_time" class="form-label">End Time</label>
                                                <input type="time" class="form-control" id="end_time" name="end_time" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="is_available" name="is_available" checked>
                                            <label class="form-check-label" for="is_available">
                                                Available for appointments
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Add Schedule</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Schedule Modal -->
                <div class="modal fade" id="editScheduleModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Schedule</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_schedule">
                                <input type="hidden" name="schedule_id" id="edit_schedule_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_start_time" class="form-label">Start Time</label>
                                                <input type="time" class="form-control" id="edit_start_time" name="start_time" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="edit_end_time" class="form-label">End Time</label>
                                                <input type="time" class="form-control" id="edit_end_time" name="end_time" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="edit_is_available" name="is_available">
                                            <label class="form-check-label" for="edit_is_available">
                                                Available for appointments
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Update Schedule</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <!-- View Schedule Modal -->
                <div class="modal fade" id="viewScheduleModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Schedule Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <table class="table table-bordered mb-0">
                                    <tbody>
                                        <tr><th>Doctor</th><td id="view_doctor_name"></td></tr>
                                        <tr><th>Specialization</th><td id="view_doctor_spec"></td></tr>
                                        <tr><th>Day of Week</th><td id="view_day"></td></tr>
                                        <tr><th>Start Time</th><td id="view_start"></td></tr>
                                        <tr><th>End Time</th><td id="view_end"></td></tr>
                                        <tr><th>Status</th><td id="view_status"></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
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
        function viewSchedule(schedule) {
            document.getElementById('view_doctor_name').textContent = schedule.doctor_name;
            document.getElementById('view_doctor_spec').textContent = schedule.specialization;
            document.getElementById('view_day').textContent = schedule.day_of_week;
            
            // Format times roughly
            const formatTime = (timeString) => {
                const [h, m] = timeString.split(':');
                const d = new Date();
                d.setHours(h, m);
                return d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            };
            
            document.getElementById('view_start').textContent = formatTime(schedule.start_time);
            document.getElementById('view_end').textContent = formatTime(schedule.end_time);
            document.getElementById('view_status').textContent = schedule.is_available ? 'Available' : 'Unavailable';
            
            new bootstrap.Modal(document.getElementById('viewScheduleModal')).show();
        }
        
        function editSchedule(scheduleId, startTime, endTime, isAvailable) {
            document.getElementById('edit_schedule_id').value = scheduleId;
            document.getElementById('edit_start_time').value = startTime;
            document.getElementById('edit_end_time').value = endTime;
            document.getElementById('edit_is_available').checked = isAvailable == 1;
            new bootstrap.Modal(document.getElementById('editScheduleModal')).show();
        }
    </script>
</body>
</html>


