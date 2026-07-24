<?php
// admin/appointments.php - Admin Appointments Management
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$pageTitle = 'Appointments Management';

$db = getDBConnection();

// Build search/filter WHERE clause
$whereClause = '';
$params = [];
$search = sanitizeInput($_GET['search'] ?? '');
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$statusFilter = sanitizeInput($_GET['status'] ?? '');

$conditions = [];
if (!empty($search)) {
    $conditions[] = "(u.full_name LIKE ? OR du.full_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
if (!empty($dateFrom)) {
    $conditions[] = "a.appointment_date >= ?";
    $params[] = $dateFrom;
}
if (!empty($dateTo)) {
    $conditions[] = "a.appointment_date <= ?";
    $params[] = $dateTo;
}
if (!empty($statusFilter)) {
    $conditions[] = "a.status = ?";
    $params[] = $statusFilter;
}

if (!empty($conditions)) {
    $whereClause = "WHERE " . implode(" AND ", $conditions);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_appointment') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $appointmentDate = $_POST['appointment_date'] ?? '';
        $appointmentTime = $_POST['appointment_time'] ?? '';
        $reason = sanitizeInput($_POST['reason'] ?? '');
        
        if (empty($patientId) || empty($doctorId) || empty($appointmentDate) || empty($appointmentTime)) {
            setMessage('All fields are required.', 'error');
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$patientId, $doctorId, $appointmentDate, $appointmentTime, $reason]);
                
                // Send confirmation notification
                try {
                    require_once __DIR__ . '/../services/EmailService.php';
                    $emailService = new EmailService();
                    $patientStmt = $db->prepare("
                        SELECT pu.email, pu.full_name, du.full_name as doctor_name 
                        FROM patients p 
                        JOIN users pu ON p.user_id = pu.id 
                        JOIN doctors d ON d.id = ? 
                        JOIN users du ON d.user_id = du.id 
                        WHERE p.id = ?
                    ");
                    $patientStmt->execute([$doctorId, $patientId]);
                    $patientInfo = $patientStmt->fetch();
                    if ($patientInfo) {
                        $emailService->sendAppointmentReminder(
                            $patientInfo['email'], 
                            $patientInfo['full_name'], 
                            $patientInfo['doctor_name'], 
                            formatDate($appointmentDate), 
                            formatTime($appointmentTime)
                        );
                    }
                } catch (Exception $e) {
                    error_log("Failed to send appointment notification: " . $e->getMessage());
                }
                
                setMessage('Appointment scheduled successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to schedule appointment.', 'error');
            }
        }
        redirectTo('admin/appointments.php');
    }
    
    if ($action === 'update_status') {
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? '');
        
        if ($appointmentId > 0 && !empty($status)) {
            try {
                $stmt = $db->prepare("UPDATE appointments SET status = ? WHERE id = ?");
                $stmt->execute([$status, $appointmentId]);
                setMessage('Appointment status updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update appointment status.', 'error');
            }
        }
        redirectTo('admin/appointments.php');
    }
}

// Get total count with filters
$countSql = "
    SELECT COUNT(*) as total 
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$page = (int)($_GET['page'] ?? 1);
$recordsPerPage = 10;
$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get appointments
$sql = "
    SELECT a.*, u.full_name as patient_name, du.full_name as doctor_name, d.specialization
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get patients and doctors for dropdowns
$stmt = $db->query("SELECT p.id, u.full_name FROM patients p JOIN users u ON p.user_id = u.id ORDER BY u.full_name");
$patients = $stmt->fetchAll();

$stmt = $db->query("SELECT d.id, u.full_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.full_name");
$doctors = $stmt->fetchAll();

// Setup advanced search
$searchFields = ['date_from', 'status'];
$statuses = ['scheduled', 'confirmed', 'completed', 'cancelled', 'no_show'];
$searchUrl = 'appointments.php';
$doctorList = $doctors;

require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Appointments Management</span>
                    <span class="navbar-text"><?php echo $totalRecords; ?> total appointments</span>
                </div>
            </nav>
            
            <?php require_once '../includes/alerts.php'; ?>
            
            <div class="container py-4">
                <?php require_once '../includes/advanced_search.php'; ?>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa fa-calendar-check text-primary me-2"></i>Appointment List</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addApptModal"><i class="fa fa-calendar-plus me-1"></i> Add Appointment</button>
                </div>
                
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($appointments)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No appointments found matching your criteria.</td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php foreach ($appointments as $appointment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                        <td><?php echo formatDate($appointment['appointment_date']); ?></td>
                                        <td><?php echo formatTime($appointment['appointment_time']); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($appointment['status']) {
                                                'completed' => 'bg-success',
                                                'confirmed' => 'bg-info text-dark',
                                                'scheduled' => 'bg-warning text-dark',
                                                'cancelled' => 'bg-danger',
                                                'no_show' => 'bg-dark',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-info" onclick="viewAppointment(<?php echo htmlspecialchars(json_encode([
                                                    'patient_name' => $appointment['patient_name'],
                                                    'doctor_name' => $appointment['doctor_name'],
                                                    'date' => formatDate($appointment['appointment_date']),
                                                    'time' => formatTime($appointment['appointment_time']),
                                                    'status' => ucfirst($appointment['status']),
                                                    'reason' => $appointment['reason']
                                                ]), ENT_QUOTES, 'UTF-8'); ?>)" title="View"><i class="fa fa-eye"></i></button>
                                                <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" title="Change Status">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $appointment['id']; ?>, 'scheduled')">Set Scheduled</a></li>
                                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $appointment['id']; ?>, 'confirmed')">Set Confirmed</a></li>
                                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $appointment['id']; ?>, 'completed')">Set Completed</a></li>
                                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $appointment['id']; ?>, 'cancelled')">Set Cancelled</a></li>
                                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $appointment['id']; ?>, 'no_show')">Set No Show</a></li>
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
                
                <?php if ($pagination['total_pages'] > 1): ?>
                <nav aria-label="Page navigation" class="mt-3">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['has_prev']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                
                <!-- Add Appointment Modal -->
                <div class="modal fade" id="addApptModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Schedule New Appointment</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_appointment">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="patient_id" class="form-label">Patient <span class="text-danger">*</span></label>
                                        <select class="form-select" id="patient_id" name="patient_id" required>
                                            <option value="">Select Patient</option>
                                            <?php foreach ($patients as $patient): ?>
                                                <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="doctor_id" class="form-label">Doctor <span class="text-danger">*</span></label>
                                        <select class="form-select" id="doctor_id" name="doctor_id" required>
                                            <option value="">Select Doctor</option>
                                            <?php foreach ($doctors as $doctor): ?>
                                                <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name'] . ' - ' . $doctor['specialization']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="appointment_date" class="form-label">Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="appointment_date" name="appointment_date" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="appointment_time" class="form-label">Time <span class="text-danger">*</span></label>
                                            <input type="time" class="form-control" id="appointment_time" name="appointment_time" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="reason" class="form-label">Reason for Visit</label>
                                        <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Brief description of the reason for this appointment..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-calendar-check me-1"></i> Schedule</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- View Appointment Modal -->
                <div class="modal fade" id="viewApptModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Appointment Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <table class="table table-sm table-borderless">
                                    <tr><th style="width:130px;" class="text-muted">Patient:</th><td><strong id="view_patient_name"></strong></td></tr>
                                    <tr><th class="text-muted">Doctor:</th><td><strong id="view_doctor_name"></strong></td></tr>
                                    <tr><th class="text-muted">Date:</th><td id="view_date"></td></tr>
                                    <tr><th class="text-muted">Time:</th><td id="view_time"></td></tr>
                                    <tr><th class="text-muted">Status:</th><td><span class="badge bg-secondary" id="view_status"></span></td></tr>
                                    <tr><th class="text-muted">Reason:</th><td id="view_reason"></td></tr>
                                </table>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage | Doctor's Office Management System</small>
            </footer>
        </main>
    </div>
    
    <script>
        function updateStatus(appointmentId, status) {
            if (!confirm('Change appointment status to "' + status.charAt(0).toUpperCase() + status.slice(1) + '"?')) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="appointment_id" value="${appointmentId}">
                <input type="hidden" name="status" value="${status}">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            `;
            document.body.appendChild(form);
            form.submit();
        }
        
        function viewAppointment(data) {
            document.getElementById('view_patient_name').textContent = data.patient_name;
            document.getElementById('view_doctor_name').textContent = data.doctor_name;
            document.getElementById('view_date').textContent = data.date;
            document.getElementById('view_time').textContent = data.time;
            document.getElementById('view_status').textContent = data.status;
            document.getElementById('view_reason').textContent = data.reason || 'No reason provided';
            
            const modalEl = document.getElementById('viewApptModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    </script>
<?php require_once '../includes/footer.php'; ?>