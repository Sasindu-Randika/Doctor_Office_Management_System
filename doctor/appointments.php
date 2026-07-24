<?php
// doctor/appointments.php - Doctor Appointments Management
require_once '../config.php';
requireRole(['doctor']);

$db = getDBConnection();
$doctorId = $_SESSION['doctor_id'];
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? '');
        
        if ($appointmentId > 0 && !empty($status)) {
            try {
                $stmt = $db->prepare("UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$status, $appointmentId, $doctorId]);
                setMessage('Appointment status updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update appointment status.', 'error');
            }
        }
        redirectTo('doctor/appointments.php');
    }
    
    if ($action === 'order_lab_test') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $testName = sanitizeInput($_POST['test_name'] ?? '');
        $labNotes = sanitizeInput($_POST['lab_notes'] ?? '');
        
        if ($patientId > 0 && !empty($testName)) {
            try {
                $stmt = $db->prepare("INSERT INTO lab_tests (patient_id, doctor_id, test_name, test_date, lab_notes, status) VALUES (?, ?, ?, CURDATE(), ?, 'pending')");
                $stmt->execute([$patientId, $doctorId, $testName, $labNotes]);
                setMessage('Lab test ordered successfully! Status set to Pending.', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to order lab test.', 'error');
            }
        }
        redirectTo('doctor/appointments.php');
    }
}

// Get appointments with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = "WHERE a.doctor_id = ?";
$params = [$doctorId];

$dateFilter = $_GET['date_filter'] ?? '';
if ($dateFilter === 'today') {
    $whereClause .= " AND a.appointment_date = CURDATE()";
} elseif ($dateFilter === 'week') {
    $whereClause .= " AND YEARWEEK(a.appointment_date, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($dateFilter === 'month') {
    $whereClause .= " AND MONTH(a.appointment_date) = MONTH(CURDATE()) AND YEAR(a.appointment_date) = YEAR(CURDATE())";
}

if (!empty($search)) {
    $whereClause .= " AND u.full_name LIKE ?";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get appointments
$sql = "
    SELECT a.*, u.full_name as patient_name, u.phone as patient_phone, i.status as invoice_status
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    LEFT JOIN invoices i ON a.id = i.appointment_id
    $whereClause
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor - Appointments | DocManage</title>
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
                    <span class="navbar-brand fw-bold">My Appointments</span>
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
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Appointment List</h5>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="filterAppointments('today')">Today</button>
                        <button class="btn btn-outline-primary" onclick="filterAppointments('week')">This Week</button>
                        <button class="btn btn-outline-primary" onclick="filterAppointments('all')">All</button>
                    </div>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Phone</th>
                                        <th>Appt Status</th>
                                        <th>Payment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $appointment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                        <td><?php echo formatDate($appointment['appointment_date']); ?></td>
                                        <td><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['patient_phone']); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($appointment['status']) {
                                                'completed' => 'bg-success',
                                                'scheduled' => 'bg-primary',
                                                'confirmed' => 'bg-info text-dark',
                                                'cancelled' => 'bg-danger',
                                                'no_show' => 'bg-secondary',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $invClass = match($appointment['invoice_status']) {
                                                'paid' => 'bg-success',
                                                'pending' => 'bg-warning text-dark',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $invClass; ?>"><?php echo ucfirst($appointment['invoice_status'] ?? 'N/A'); ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewAppointment(<?php echo $appointment['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-primary" onclick="openOrderLabTest(<?php echo $appointment['patient_id']; ?>, '<?php echo htmlspecialchars($appointment['patient_name'], ENT_QUOTES); ?>')" title="Order Lab Test"><i class="fa fa-vials"></i></button>
                                            <?php if ($appointment['status'] === 'scheduled'): ?>
                                                <?php if ($appointment['invoice_status'] === 'paid'): ?>
                                                    <button class="btn btn-sm btn-success" onclick="openClinicalNotes(<?php echo $appointment['id']; ?>, '<?php echo htmlspecialchars($appointment['patient_name'], ENT_QUOTES); ?>')" title="Complete with clinical notes"><i class="fa fa-notes-medical"></i></button>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-outline-secondary" disabled title="Awaiting Payment - Cannot start consultation"><i class="fa fa-notes-medical"></i></button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">Status</button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $appointment['id']; ?>, 'scheduled')">Scheduled</a></li>
                                                    <?php if ($appointment['invoice_status'] === 'paid'): ?>
                                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $appointment['id']; ?>, 'completed')">Completed</a></li>
                                                    <?php else: ?>
                                                    <li><span class="dropdown-item text-muted" title="Awaiting Payment">Completed (Locked)</span></li>
                                                    <?php endif; ?>
                                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $appointment['id']; ?>, 'cancelled')">Cancelled</a></li>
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
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
        <!-- Clinical Notes Modal -->
        <div class="modal fade" id="clinicalNotesModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Clinical Notes</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="clinical_appointment_id">
                        <div class="mb-3">
                            <label for="patientInfo" class="form-label fw-bold">Patient</label>
                            <p id="patientInfo" class="form-control-plaintext"></p>
                        </div>
                        <div class="mb-3">
                            <label for="diagnosis" class="form-label">Diagnosis</label>
                            <textarea class="form-control" id="diagnosis" rows="2" placeholder="Enter diagnosis"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="clinical_prescription" class="form-label">Prescription</label>
                            <textarea class="form-control" id="clinical_prescription" rows="3" placeholder="Enter medicines prescribed"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="clinical_notes" class="form-label">Additional Notes</label>
                            <textarea class="form-control" id="clinical_notes" rows="3" placeholder="Any additional notes"></textarea>
                        </div>
                    </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-success" onclick="saveClinicalNotes()"><i class="fa fa-save me-1"></i> Save & Complete</button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Lab Test Modal -->
        <div class="modal fade" id="orderLabTestModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Order Lab Test</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="action" value="order_lab_test">
                        <input type="hidden" name="patient_id" id="lab_patient_id">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Patient</label>
                                <p id="labPatientInfo" class="form-control-plaintext"></p>
                            </div>
                            <div class="mb-3">
                                <label for="test_name" class="form-label">Test Name</label>
                                <input type="text" class="form-control" id="test_name" name="test_name" required placeholder="e.g. Complete Blood Count (CBC)">
                            </div>
                            <div class="mb-3">
                                <label for="lab_notes" class="form-label">Instructions for Lab (Optional)</label>
                                <textarea class="form-control" id="lab_notes" name="lab_notes" rows="3" placeholder="Fasting required, urgent, etc."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-vials me-1"></i> Order Test</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- View Details Modal -->
        <div class="modal fade" id="viewDetailsModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="viewModalTitle">Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="viewModalBody">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
        function updateStatus(appointmentId, status) {
            if (!confirm('Are you sure you want to mark this appointment as ' + status + '?')) return;
            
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
        
        function viewAppointment(appointmentId) {
            const modal = new bootstrap.Modal(document.getElementById('viewDetailsModal'));
            document.getElementById('viewModalTitle').textContent = 'Appointment Details';
            document.getElementById('viewModalBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
            modal.show();
            
            fetch(`../api/patient_actions.php?action=view_appointment&appointment_id=${appointmentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const apt = data.appointment;
                        let html = `
                            <table class="table table-borderless table-sm">
                                <tr><th width="30%">Patient:</th><td>${apt.patient_name}</td></tr>
                                <tr><th>Date:</th><td>${apt.appointment_date}</td></tr>
                                <tr><th>Time:</th><td>${apt.appointment_time}</td></tr>
                                <tr><th>Status:</th><td><span class="badge bg-${apt.status === 'completed' ? 'success' : apt.status === 'scheduled' ? 'primary' : apt.status === 'cancelled' ? 'danger' : 'secondary'}">${apt.status}</span></td></tr>
                            `;
                        if (apt.reason) html += `<tr><th>Reason:</th><td>${apt.reason}</td></tr>`;
                        if (apt.diagnosis) html += `<tr><th>Diagnosis:</th><td>${apt.diagnosis}</td></tr>`;
                        if (apt.notes) html += `<tr><th>Notes:</th><td>${apt.notes}</td></tr>`;
                        html += `</table>`;
                        document.getElementById('viewModalBody').innerHTML = html;
                    } else {
                        document.getElementById('viewModalBody').innerHTML = '<div class="alert alert-danger">Failed to load appointment details</div>';
                    }
                })
                .catch(error => {
                    document.getElementById('viewModalBody').innerHTML = '<div class="alert alert-danger">Failed to load appointment details</div>';
                });
        }
        
        function openClinicalNotes(appointmentId, patientName) {
            document.getElementById('clinical_appointment_id').value = appointmentId;
            document.getElementById('patientInfo').textContent = patientName;
            document.getElementById('diagnosis').value = '';
            document.getElementById('clinical_prescription').value = '';
            document.getElementById('clinical_notes').value = '';
            new bootstrap.Modal(document.getElementById('clinicalNotesModal')).show();
        }
        
        function saveClinicalNotes() {
            const appointmentId = document.getElementById('clinical_appointment_id').value;
            const diagnosis = document.getElementById('diagnosis').value;
            const prescription = document.getElementById('clinical_prescription').value;
            const notes = document.getElementById('clinical_notes').value;
            
            if (!diagnosis && !prescription) {
                if (!confirm('No diagnosis or prescription entered. Save anyway?')) return;
            }
            
            showLoading();
            const formData = new FormData();
            formData.append('action', 'save_clinical_notes');
            formData.append('appointment_id', appointmentId);
            formData.append('diagnosis', diagnosis);
            formData.append('prescription', prescription);
            formData.append('notes', notes);
            
            fetch('../api/patient_actions.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showToast('success', 'Clinical notes saved! Appointment marked as completed.');
                        bootstrap.Modal.getInstance(document.getElementById('clinicalNotesModal')).hide();
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast('error', data.message || 'Failed to save notes');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to save clinical notes');
                });
        }
        
        function filterAppointments(filter) {
            const url = new URL(window.location.href);
            if (filter === 'today') {
                url.searchParams.set('date_filter', 'today');
            } else if (filter === 'week') {
                url.searchParams.set('date_filter', 'week');
            } else {
                url.searchParams.delete('date_filter');
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }
        
        function openOrderLabTest(patientId, patientName) {
            document.getElementById('lab_patient_id').value = patientId;
            document.getElementById('labPatientInfo').textContent = patientName;
            document.getElementById('test_name').value = '';
            document.getElementById('lab_notes').value = '';
            new bootstrap.Modal(document.getElementById('orderLabTestModal')).show();
        }
    </script>
</body>
</html>


