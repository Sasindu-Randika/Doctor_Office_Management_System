<?php
// patient/book_appointment.php - Patient Appointment Booking
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'book_appointment') {
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $appointmentDate = $_POST['appointment_date'] ?? '';
        $appointmentTime = $_POST['appointment_time'] ?? '';
        $reason = sanitizeInput($_POST['reason'] ?? '');
        
        if (empty($doctorId) || empty($appointmentDate) || empty($appointmentTime)) {
            setMessage('All fields are required.', 'error');
        } else {
            try {
                // Check if appointment slot is available
                $stmt = $db->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?");
                $stmt->execute([$doctorId, $appointmentDate, $appointmentTime]);
                if ($stmt->fetch()) {
                    setMessage('This time slot is already booked. Please choose another time.', 'error');
                } else {
                    $db->beginTransaction();
                    
                    // Insert appointment
                    $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$patientId, $doctorId, $appointmentDate, $appointmentTime, $reason]);
                    $appointmentId = $db->lastInsertId();
                    
                    // Generate invoice
                    $stmt = $db->prepare("SELECT consultation_fee FROM doctors WHERE id = ?");
                    $stmt->execute([$doctorId]);
                    $doctorFee = (float)$stmt->fetchColumn();
                    $totalFee = $doctorFee + MEDICAL_CENTER_FEE;
                    
                    $invoiceNumber = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
                    $dueDate = date('Y-m-d', strtotime('+2 days')); // Standard due date
                    
                    $stmt = $db->prepare("INSERT INTO invoices (invoice_number, patient_id, appointment_id, total_amount, final_amount, status, due_date) VALUES (?, ?, ?, ?, ?, 'pending', ?)");
                    $stmt->execute([$invoiceNumber, $patientId, $appointmentId, $totalFee, $totalFee, $dueDate]);
                    $invoiceId = $db->lastInsertId();
                    
                    $db->commit();
                    
                    // Redirect to payment options
                    redirectTo('patient/payment_options.php?invoice_id=' . $invoiceId);
                }
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                setMessage('Failed to book appointment: ' . $e->getMessage(), 'error');
            }
        }
        redirectTo('patient/book_appointment.php');
    }
}

// Get available doctors
$stmt = $db->query("SELECT d.id, u.full_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.full_name");
$doctors = $stmt->fetchAll();

// Get patient's upcoming appointments
$stmt = $db->prepare("
    SELECT a.*, u.full_name as doctor_name, d.specialization
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE a.patient_id = ? AND a.appointment_date >= CURDATE()
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
");
$stmt->execute([$patientId]);
$upcomingAppointments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="d-flex">
        <?php require_once '../includes/patient_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Book Appointment</span>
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
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="fw-bold mb-3">Book New Appointment</h5>
                                <form method="POST">
                                    <input type="hidden" name="action" value="book_appointment">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    
                                    <div class="mb-3">
                                        <label for="doctor_id" class="form-label">Select Doctor</label>
                                        <select class="form-select" id="doctor_id" name="doctor_id" required>
                                            <option value="">Choose Doctor</option>
                                            <?php foreach ($doctors as $doctor): ?>
                                                <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name'] . ' - ' . $doctor['specialization']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="appointment_date" class="form-label">Appointment Date</label>
                                        <input type="date" class="form-control" id="appointment_date" name="appointment_date" required min="<?php echo date('Y-m-d'); ?>">
                                        <div id="availabilityInfo" class="form-text"></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="appointment_time" class="form-label">Preferred Time</label>
                                        <select class="form-select" id="appointment_time" name="appointment_time" required>
                                            <option value="">Select Time</option>
                                        </select>
                                        <div id="timeSlotInfo" class="form-text"></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="reason" class="form-label">Reason for Visit</label>
                                        <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Briefly describe your symptoms or reason for the appointment"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">Book Appointment</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="fw-bold mb-3">Upcoming Appointments</h5>
                                <?php if (empty($upcomingAppointments)): ?>
                                    <p class="text-muted">No upcoming appointments scheduled.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Doctor</th>
                                                    <th>Date</th>
                                                    <th>Time</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($upcomingAppointments as $appointment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                                    <td><?php echo formatDate($appointment['appointment_date']); ?></td>
                                                    <td><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></td>
                                                <td>
                                                    <?php
                                                    $statusClass = match($appointment['status']) {
                                                        'completed' => 'bg-success',
                                                        'confirmed' => 'bg-info text-dark',
                                                        'scheduled' => 'bg-warning text-dark',
                                                        'cancelled' => 'bg-danger',
                                                        default => 'bg-secondary'
                                                    };
                                                    ?>
                                                    <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                                    <?php if (in_array($appointment['status'], ['scheduled', 'confirmed'])): ?>
                                                        <button class="btn btn-sm btn-danger ms-1" onclick="cancelAppointment(<?php echo $appointment['id']; ?>)"><i class="fa fa-times"></i></button>
                                                    <?php endif; ?>
                                                </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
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
        // Format time helper
        function formatTimeDisplay(time) {
            const [hours, minutes] = time.split(':');
            const h = parseInt(hours);
            const ampm = h >= 12 ? 'PM' : 'AM';
            const hour12 = h % 12 || 12;
            return `${hour12}:${minutes} ${ampm}`;
        }
        
        // Populate time dropdown with available slots
        function populateTimeSlots(availableSlots) {
            const timeSelect = document.getElementById('appointment_time');
            const timeInfo = document.getElementById('timeSlotInfo');
            
            // Clear existing options (keep the default)
            timeSelect.innerHTML = '<option value="">Select Time</option>';
            
            if (availableSlots.length === 0) {
                // All slots booked
                timeSelect.disabled = true;
                timeSelect.innerHTML = '<option value="">All slots booked</option>';
                timeInfo.innerHTML = '<i class="fa fa-times-circle text-danger"></i> All slots are booked for this date. Please choose another date.';
                timeInfo.className = 'form-text text-danger';
                document.getElementById('appointment_date').classList.add('is-invalid');
            } else {
                // Populate with available slots
                timeSelect.disabled = false;
                availableSlots.forEach(function(slot) {
                    const option = document.createElement('option');
                    option.value = slot;
                    option.textContent = formatTimeDisplay(slot);
                    timeSelect.appendChild(option);
                });
                timeInfo.innerHTML = `<i class="fa fa-check-circle text-success"></i> ${availableSlots.length} time slot(s) available`;
                timeInfo.className = 'form-text text-success';
                document.getElementById('appointment_date').classList.remove('is-invalid');
            }
        }
        
        // Check doctor availability when date or doctor changes
        function checkAvailability() {
            const doctorId = document.getElementById('doctor_id').value;
            const date = document.getElementById('appointment_date').value;
            const infoDiv = document.getElementById('availabilityInfo');
            const timeSelect = document.getElementById('appointment_time');
            
            if (!doctorId || !date) {
                infoDiv.innerHTML = '';
                timeSelect.innerHTML = '<option value="">Select Time</option>';
                timeSelect.disabled = false;
                document.getElementById('appointment_date').classList.remove('is-invalid');
                return;
            }
            
            showLoading();
            fetch(`../api/patient_actions.php?action=check_availability&doctor_id=${doctorId}&date=${date}`)
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        if (data.available) {
                            infoDiv.innerHTML = `<i class="fa fa-check-circle text-success"></i> ${data.available_slots} time slots available on this date`;
                            infoDiv.className = 'form-text text-success';
                            document.getElementById('appointment_date').classList.remove('is-invalid');
                        } else {
                            infoDiv.innerHTML = `<i class="fa fa-times-circle text-danger"></i> No available slots on this date`;
                            infoDiv.className = 'form-text text-danger';
                            document.getElementById('appointment_date').classList.add('is-invalid');
                        }
                        // Populate the time dropdown with available slots
                        populateTimeSlots(data.available_slots_list);
                    }
                })
                .catch(error => {
                    hideLoading();
                    infoDiv.innerHTML = '';
                });
        }
        
        // Check availability when date changes
        document.getElementById('appointment_date').addEventListener('change', checkAvailability);
        
        // Check availability when doctor changes
        document.getElementById('doctor_id').addEventListener('change', function() {
            // Reset time dropdown when doctor changes
            document.getElementById('appointment_time').innerHTML = '<option value="">Select Time</option>';
            document.getElementById('appointment_time').disabled = false;
            document.getElementById('timeSlotInfo').innerHTML = '';
            document.getElementById('appointment_date').classList.remove('is-invalid');
            
            const date = document.getElementById('appointment_date').value;
            if (date) {
                checkAvailability();
            }
        });
        
        function cancelAppointment(appointmentId) {
            const reason = prompt('Please provide a reason for cancellation (optional):');
            if (reason === null) return; // User cancelled
            
            const formData = new FormData();
            formData.append('action', 'cancel_appointment');
            formData.append('appointment_id', appointmentId);
            formData.append('reason', reason || 'No reason provided');
            
            showLoading();
            fetch('../api/patient_actions.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showToast('success', 'Appointment cancelled successfully');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast('error', data.message || 'Failed to cancel appointment');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to cancel appointment');
                });
        }
    </script>
</body>
</html>


