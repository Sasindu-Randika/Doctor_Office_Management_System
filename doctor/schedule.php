<?php
// doctor/schedule.php - Doctor Schedule Management
require_once '../config.php';
requireRole(['doctor']);

$db = getDBConnection();
$doctorId = $_SESSION['doctor_id'];
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_schedule') {
        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        
        if ($scheduleId > 0 && !empty($startTime) && !empty($endTime)) {
            try {
                // First get the day_of_week for this schedule
                $stmt = $db->prepare("SELECT day_of_week FROM doctor_schedules WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$scheduleId, $doctorId]);
                $schedInfo = $stmt->fetch();
                
                if ($startTime >= $endTime) {
                    setMessage('Start time must be before end time.', 'error');
                } elseif ($schedInfo) {
                    // Check for overlapping schedules (excluding self)
                    $stmt = $db->prepare("
                        SELECT id FROM doctor_schedules 
                        WHERE doctor_id = ? AND day_of_week = ? 
                        AND id != ? 
                        AND (start_time < ? AND end_time > ?)
                    ");
                    $stmt->execute([$doctorId, $schedInfo['day_of_week'], $scheduleId, $endTime, $startTime]);
                    
                    if ($stmt->fetch()) {
                        setMessage('The updated time overlaps with another schedule block.', 'error');
                    } else {
                        $stmt = $db->prepare("UPDATE doctor_schedules SET start_time = ?, end_time = ?, is_available = ? WHERE id = ? AND doctor_id = ?");
                        $stmt->execute([$startTime, $endTime, $isAvailable, $scheduleId, $doctorId]);
                        setMessage('Schedule updated successfully!', 'success');
                    }
                }
            } catch (PDOException $e) {
                setMessage('Failed to update schedule.', 'error');
            }
        }
        redirectTo('doctor/schedule.php');
    }
}

// Get doctor's schedule
$stmt = $db->prepare("
    SELECT * FROM doctor_schedules 
    WHERE doctor_id = ? 
    ORDER BY 
        CASE day_of_week 
            WHEN 'Monday' THEN 1 
            WHEN 'Tuesday' THEN 2 
            WHEN 'Wednesday' THEN 3 
            WHEN 'Thursday' THEN 4 
            WHEN 'Friday' THEN 5 
            WHEN 'Saturday' THEN 6 
            WHEN 'Sunday' THEN 7 
        END,
        start_time
");
$stmt->execute([$doctorId]);
$schedules = $stmt->fetchAll();

// Get today's appointments
$stmt = $db->prepare("
    SELECT a.*, u.full_name as patient_name, u.phone as patient_phone
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE a.doctor_id = ? AND a.appointment_date = CURDATE()
    ORDER BY a.appointment_time
");
$stmt->execute([$doctorId]);
$todayAppointments = $stmt->fetchAll();

// Get upcoming appointments
$stmt = $db->prepare("
    SELECT a.*, u.full_name as patient_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE a.doctor_id = ? AND a.appointment_date > CURDATE()
    ORDER BY a.appointment_date, a.appointment_time
    LIMIT 5
");
$stmt->execute([$doctorId]);
$upcomingAppointments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor - Schedule | DocManage</title>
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
                    <span class="navbar-brand fw-bold">My Schedule</span>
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
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="fw-bold mb-3">Weekly Schedule</h5>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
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
                                                <td><strong><?php echo htmlspecialchars($schedule['day_of_week']); ?></strong></td>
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
                                                    <button class="btn btn-sm btn-warning" onclick="editSchedule(<?php echo $schedule['id']; ?>, '<?php echo $schedule['start_time']; ?>', '<?php echo $schedule['end_time']; ?>', <?php echo $schedule['is_available']; ?>)"><i class="fa fa-edit"></i></button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card shadow-sm mb-3">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Today's Appointments</h6>
                                <?php if (empty($todayAppointments)): ?>
                                    <p class="text-muted">No appointments scheduled for today.</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($todayAppointments as $appointment): ?>
                                        <div class="list-group-item px-0">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($appointment['patient_name']); ?></h6>
                                                <small><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo htmlspecialchars($appointment['reason']); ?></p>
                                            <small class="text-muted"><?php echo htmlspecialchars($appointment['patient_phone']); ?></small>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Upcoming Appointments</h6>
                                <?php if (empty($upcomingAppointments)): ?>
                                    <p class="text-muted">No upcoming appointments.</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($upcomingAppointments as $appointment): ?>
                                        <div class="list-group-item px-0">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($appointment['patient_name']); ?></h6>
                                                <small><?php echo formatDate($appointment['appointment_date']); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></p>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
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


