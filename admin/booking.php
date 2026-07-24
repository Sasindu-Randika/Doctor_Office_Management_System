<?php
// admin/booking.php - Admin Booking Management
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_booking') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $appointmentDate = $_POST['appointment_date'] ?? '';
        $appointmentTime = $_POST['appointment_time'] ?? '';
        $reason = sanitizeInput($_POST['reason'] ?? '');
        $bookingType = sanitizeInput($_POST['booking_type'] ?? 'regular');
        
        if (empty($patientId) || empty($doctorId) || empty($appointmentDate) || empty($appointmentTime)) {
            setMessage('All fields are required.', 'error');
        } else {
            try {
                // Check if slot is available
                $stmt = $db->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?");
                $stmt->execute([$doctorId, $appointmentDate, $appointmentTime]);
                if ($stmt->fetch()) {
                    setMessage('This time slot is already booked. Please choose another time.', 'error');
                } else {
                    $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$patientId, $doctorId, $appointmentDate, $appointmentTime, $reason]);
                    setMessage('Booking created successfully!', 'success');
                }
            } catch (PDOException $e) {
                setMessage('Failed to create booking.', 'error');
            }
        }
        redirectTo('admin/booking.php');
    }
    
    if ($action === 'edit_booking') {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $appointmentDate = $_POST['appointment_date'] ?? '';
        $appointmentTime = $_POST['appointment_time'] ?? '';
        $status = sanitizeInput($_POST['status'] ?? '');
        $reason = sanitizeInput($_POST['reason'] ?? '');
        
        if ($bookingId > 0 && !empty($doctorId) && !empty($appointmentDate) && !empty($appointmentTime)) {
            try {
                // Check if slot is available (excluding current booking)
                $stmt = $db->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND id != ?");
                $stmt->execute([$doctorId, $appointmentDate, $appointmentTime, $bookingId]);
                if ($stmt->fetch()) {
                    setMessage('This time slot is already booked. Please choose another time.', 'error');
                } else {
                    $stmt = $db->prepare("UPDATE appointments SET doctor_id = ?, appointment_date = ?, appointment_time = ?, status = ?, reason = ? WHERE id = ?");
                    $stmt->execute([$doctorId, $appointmentDate, $appointmentTime, $status, $reason, $bookingId]);
                    setMessage('Booking updated successfully!', 'success');
                }
            } catch (PDOException $e) {
                setMessage('Failed to update booking.', 'error');
            }
        }
        redirectTo('admin/booking.php');
    }
    
    if ($action === 'confirm_booking') {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        
        if ($bookingId > 0) {
            try {
                $stmt = $db->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?");
                $stmt->execute([$bookingId]);
                setMessage('Booking confirmed successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to confirm booking.', 'error');
            }
        }
        redirectTo('admin/booking.php');
    }
}

// Get bookings with pagination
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

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get bookings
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
$bookings = $stmt->fetchAll();

// Get patients and doctors for dropdowns
$stmt = $db->query("SELECT p.id, u.full_name FROM patients p JOIN users u ON p.user_id = u.id ORDER BY u.full_name");
$patients = $stmt->fetchAll();

$stmt = $db->query("SELECT d.id, u.full_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.full_name");
$doctors = $stmt->fetchAll();

// Get today's bookings
$stmt = $db->query("
    SELECT COUNT(*) as total FROM appointments WHERE appointment_date = CURDATE()
");
$todayBookings = $stmt->fetch()['total'];

// Get upcoming bookings
$stmt = $db->query("
    SELECT COUNT(*) as total FROM appointments WHERE appointment_date > CURDATE() AND status IN ('scheduled', 'confirmed')
");
$upcomingBookings = $stmt->fetch()['total'];
?>
<?php
$pageTitle = 'Admin - Booking Management';
require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Booking Management</span>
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
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-calendar-day fa-2x text-primary mb-2"></i>
                                <h6>Today's Bookings</h6>
                                <h3 class="fw-bold"><?php echo $todayBookings; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-calendar-week fa-2x text-primary mb-2"></i>
                                <h6>Upcoming Bookings</h6>
                                <h3 class="fw-bold"><?php echo $upcomingBookings; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-calendar-check fa-2x text-primary mb-2"></i>
                                <h6>Total Bookings</h6>
                                <h3 class="fw-bold"><?php echo $totalRecords; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">All Bookings</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBookingModal"><i class="fa fa-plus me-1"></i> Add Booking</button>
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
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($booking['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['doctor_name']); ?></td>
                                        <td><?php echo formatDate($booking['appointment_date']); ?></td>
                                        <td><?php echo date('g:i A', strtotime($booking['appointment_time'])); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($booking['status']) {
                                                'completed' => 'bg-success',
                                                'scheduled' => 'bg-warning text-dark',
                                                'confirmed' => 'bg-info',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($booking['status']); ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewBooking(this)" 
                                                data-patient="<?php echo htmlspecialchars($booking['patient_name']); ?>"
                                                data-doctor="<?php echo htmlspecialchars($booking['doctor_name']); ?>"
                                                data-date="<?php echo formatDate($booking['appointment_date']); ?>"
                                                data-time="<?php echo date('g:i A', strtotime($booking['appointment_time'])); ?>"
                                                data-status="<?php echo ucfirst($booking['status']); ?>"
                                                data-reason="<?php echo htmlspecialchars($booking['reason']); ?>"
                                                title="View Details"><i class="fa fa-eye"></i></button>
                                                
                                            <button class="btn btn-sm btn-warning" onclick="editBooking(this)"
                                                data-id="<?php echo $booking['id']; ?>"
                                                data-doctor="<?php echo $booking['doctor_id']; ?>"
                                                data-date="<?php echo $booking['appointment_date']; ?>"
                                                data-time="<?php echo $booking['appointment_time']; ?>"
                                                data-status="<?php echo $booking['status']; ?>"
                                                data-reason="<?php echo htmlspecialchars($booking['reason']); ?>"
                                                title="Edit"><i class="fa fa-edit"></i></button>
                                                
                                            <?php if ($booking['status'] !== 'confirmed'): ?>
                                            <button class="btn btn-sm btn-success" onclick="confirmBooking(<?php echo $booking['id']; ?>)" title="Confirm"><i class="fa fa-check"></i></button>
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
                
                <!-- Add Booking Modal -->
                <div class="modal fade" id="addBookingModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Add New Booking</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_booking">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="patient_id" class="form-label">Patient</label>
                                        <select class="form-select" id="patient_id" name="patient_id" required>
                                            <option value="">Select Patient</option>
                                            <?php foreach ($patients as $patient): ?>
                                                <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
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
                                        <label for="appointment_date" class="form-label">Date</label>
                                        <input type="date" class="form-control" id="appointment_date" name="appointment_date" required min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label for="appointment_time" class="form-label">Time</label>
                                        <select class="form-select" id="appointment_time" name="appointment_time" required>
                                            <option value="">Select Time</option>
                                            <option value="09:00">9:00 AM</option>
                                            <option value="09:30">9:30 AM</option>
                                            <option value="10:00">10:00 AM</option>
                                            <option value="10:30">10:30 AM</option>
                                            <option value="11:00">11:00 AM</option>
                                            <option value="11:30">11:30 AM</option>
                                            <option value="14:00">2:00 PM</option>
                                            <option value="14:30">2:30 PM</option>
                                            <option value="15:00">3:00 PM</option>
                                            <option value="15:30">3:30 PM</option>
                                            <option value="16:00">4:00 PM</option>
                                            <option value="16:30">4:30 PM</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="reason" class="form-label">Reason</label>
                                        <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Reason for appointment"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Create Booking</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Edit Booking Modal -->
                <div class="modal fade" id="editBookingModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Booking</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="edit_booking">
                                <input type="hidden" name="booking_id" id="edit_booking_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="edit_doctor_id" class="form-label">Doctor</label>
                                        <select class="form-select" id="edit_doctor_id" name="doctor_id" required>
                                            <option value="">Select Doctor</option>
                                            <?php foreach ($doctors as $doctor): ?>
                                                <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name'] . ' - ' . $doctor['specialization']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="edit_appointment_date" class="form-label">Date</label>
                                            <input type="date" class="form-control" id="edit_appointment_date" name="appointment_date" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="edit_appointment_time" class="form-label">Time</label>
                                            <input type="time" class="form-control" id="edit_appointment_time" name="appointment_time" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_status" class="form-label">Status</label>
                                        <select class="form-select" id="edit_status" name="status" required>
                                            <option value="scheduled">Scheduled</option>
                                            <option value="confirmed">Confirmed</option>
                                            <option value="completed">Completed</option>
                                            <option value="cancelled">Cancelled</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_reason" class="form-label">Reason</label>
                                        <textarea class="form-control" id="edit_reason" name="reason" rows="3"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- View Booking Modal -->
                <div class="modal fade" id="viewBookingModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Booking Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <table class="table table-bordered">
                                    <tbody>
                                        <tr>
                                            <th class="bg-light" style="width: 35%;">Patient</th>
                                            <td id="view_patient"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Doctor</th>
                                            <td id="view_doctor"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Date & Time</th>
                                            <td id="view_datetime"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Status</th>
                                            <td id="view_status"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Reason</th>
                                            <td id="view_reason"></td>
                                        </tr>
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
            
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewBooking(btn) {
            document.getElementById('view_patient').textContent = btn.dataset.patient;
            document.getElementById('view_doctor').textContent = btn.dataset.doctor;
            document.getElementById('view_datetime').textContent = btn.dataset.date + ' at ' + btn.dataset.time;
            document.getElementById('view_status').innerHTML = '<span class="badge bg-secondary">' + btn.dataset.status + '</span>';
            document.getElementById('view_reason').textContent = btn.dataset.reason || 'None provided';
            
            new bootstrap.Modal(document.getElementById('viewBookingModal')).show();
        }
        
        function editBooking(btn) {
            document.getElementById('edit_booking_id').value = btn.dataset.id;
            document.getElementById('edit_doctor_id').value = btn.dataset.doctor;
            document.getElementById('edit_appointment_date').value = btn.dataset.date;
            document.getElementById('edit_appointment_time').value = btn.dataset.time;
            document.getElementById('edit_status').value = btn.dataset.status;
            document.getElementById('edit_reason').value = btn.dataset.reason;
            
            new bootstrap.Modal(document.getElementById('editBookingModal')).show();
        }
        
        function confirmBooking(bookingId) {
            if (confirm('Are you sure you want to confirm this booking?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="confirm_booking">
                    <input type="hidden" name="booking_id" value="${bookingId}">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
<?php require_once '../includes/footer.php'; ?>
