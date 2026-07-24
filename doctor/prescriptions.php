<?php
// doctor/prescriptions.php - Doctor Prescriptions Management
require_once '../config.php';
requireRole(['doctor']);

$db = getDBConnection();
$doctorId = $_SESSION['doctor_id'];
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_prescription') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $medicines = sanitizeInput($_POST['medicines'] ?? '');
        $dosage = sanitizeInput($_POST['dosage'] ?? '');
        $instructions = sanitizeInput($_POST['instructions'] ?? '');
        
        if (empty($patientId) || empty($medicines)) {
            setMessage('Patient and medicines are required.', 'error');
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO prescriptions (patient_id, doctor_id, appointment_id, prescription_date, medicines, dosage, instructions) VALUES (?, ?, ?, CURDATE(), ?, ?, ?)");
                $stmt->execute([$patientId, $doctorId, $appointmentId ?: null, $medicines, $dosage, $instructions]);
                setMessage('Prescription created successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to create prescription.', 'error');
            }
        }
        redirectTo('doctor/prescriptions.php');
    } elseif ($action === 'edit_prescription') {
        $prescriptionId = (int)($_POST['prescription_id'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? '');
        $medicines = sanitizeInput($_POST['medicines'] ?? '');
        $dosage = sanitizeInput($_POST['dosage'] ?? '');
        $instructions = sanitizeInput($_POST['instructions'] ?? '');
        
        if (empty($prescriptionId) || empty($medicines) || empty($status)) {
            setMessage('Required fields are missing.', 'error');
        } else {
            try {
                $stmt = $db->prepare("UPDATE prescriptions SET status = ?, medicines = ?, dosage = ?, instructions = ? WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$status, $medicines, $dosage, $instructions, $prescriptionId, $doctorId]);
                setMessage('Prescription updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update prescription.', 'error');
            }
        }
        redirectTo('doctor/prescriptions.php');
    }
}

// Get prescriptions with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = "WHERE p.doctor_id = ?";
$params = [$doctorId];

if (!empty($search)) {
    $whereClause .= " AND (u.full_name LIKE ? OR p.medicines LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM prescriptions p
    JOIN patients pt ON p.patient_id = pt.id
    JOIN users u ON pt.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get prescriptions
$sql = "
    SELECT p.*, u.full_name as patient_name, u.phone as patient_phone
    FROM prescriptions p
    JOIN patients pt ON p.patient_id = pt.id
    JOIN users u ON pt.user_id = u.id
    $whereClause
    ORDER BY p.prescription_date DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$prescriptions = $stmt->fetchAll();

// Get patients for dropdown
$stmt = $db->prepare("
    SELECT DISTINCT pt.id, u.full_name 
    FROM patients pt
    JOIN users u ON pt.user_id = u.id
    JOIN appointments a ON pt.id = a.patient_id
    WHERE a.doctor_id = ?
    ORDER BY u.full_name
");
$stmt->execute([$doctorId]);
$patients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor - Prescriptions | DocManage</title>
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
                    <span class="navbar-brand fw-bold">Prescriptions</span>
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
                    <h5 class="fw-bold">Prescription List</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPrescriptionModal"><i class="fa fa-plus me-1"></i> Add Prescription</button>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient or medicine..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Medicines</th>
                                        <th>Dosage</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $prescription): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($prescription['patient_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($prescription['patient_phone']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="text-truncate d-inline-block" style="max-width: 200px;" title="<?php echo htmlspecialchars($prescription['medicines']); ?>">
                                                <?php echo htmlspecialchars($prescription['medicines']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-truncate d-inline-block" style="max-width: 150px;" title="<?php echo htmlspecialchars($prescription['dosage']); ?>">
                                                <?php echo htmlspecialchars($prescription['dosage']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($prescription['prescription_date']); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($prescription['status']) {
                                                'active' => 'bg-success',
                                                'completed' => 'bg-info text-dark',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($prescription['status']); ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewPrescription(<?php echo $prescription['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-warning" onclick="editPrescription(<?php echo $prescription['id']; ?>)"><i class="fa fa-edit"></i></button>
                                            <button class="btn btn-sm btn-success" onclick="printPrescription(<?php echo $prescription['id']; ?>)"><i class="fa fa-print"></i></button>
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
                
                <!-- Add Prescription Modal -->
                <div class="modal fade" id="addPrescriptionModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Add Prescription</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_prescription">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="patient_id" class="form-label">Patient</label>
                                                <select class="form-select" id="patient_id" name="patient_id" required>
                                                    <option value="">Select Patient</option>
                                                    <?php foreach ($patients as $patient): ?>
                                                        <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['full_name']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="appointment_id" class="form-label">Appointment (Optional)</label>
                                                <select class="form-select" id="appointment_id" name="appointment_id">
                                                    <option value="">Select Appointment</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="medicines" class="form-label">Medicines</label>
                                        <textarea class="form-control" id="medicines" name="medicines" rows="3" placeholder="List all medicines prescribed" required></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="dosage" class="form-label">Dosage</label>
                                        <textarea class="form-control" id="dosage" name="dosage" rows="2" placeholder="Specify dosage for each medicine"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="instructions" class="form-label">Instructions</label>
                                        <textarea class="form-control" id="instructions" name="instructions" rows="3" placeholder="Special instructions for the patient"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Edit Prescription Modal -->
                <div class="modal fade" id="editPrescriptionModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Prescription</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="edit_prescription">
                                <input type="hidden" name="prescription_id" id="edit_prescription_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="edit_status" class="form-label">Status</label>
                                        <select class="form-select" id="edit_status" name="status" required>
                                            <option value="active">Active</option>
                                            <option value="completed">Completed</option>
                                            <option value="cancelled">Cancelled</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_medicines" class="form-label">Medicines</label>
                                        <textarea class="form-control" id="edit_medicines" name="medicines" rows="3" required></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_dosage" class="form-label">Dosage</label>
                                        <textarea class="form-control" id="edit_dosage" name="dosage" rows="2"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_instructions" class="form-label">Instructions</label>
                                        <textarea class="form-control" id="edit_instructions" name="instructions" rows="3"></textarea>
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

            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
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
        function viewPrescription(prescriptionId) {
            const modal = new bootstrap.Modal(document.getElementById('viewDetailsModal'));
            document.getElementById('viewModalTitle').textContent = 'Prescription Details';
            document.getElementById('viewModalBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
            modal.show();
            
            fetch(`../api/patient_actions.php?action=view_prescription&prescription_id=${prescriptionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const rx = data.prescription;
                        let html = `
                            <table class="table table-borderless table-sm">
                                <tr><th width="30%">Patient:</th><td>${rx.patient_name}</td></tr>
                                <tr><th>Date:</th><td>${rx.prescription_date}</td></tr>
                                <tr><th>Status:</th><td><span class="badge bg-${rx.status === 'active' ? 'success' : rx.status === 'completed' ? 'info text-dark' : 'secondary'}">${rx.status}</span></td></tr>
                                <tr><th>Medicines:</th><td>${rx.medicines}</td></tr>
                            `;
                        if (rx.dosage) html += `<tr><th>Dosage:</th><td>${rx.dosage}</td></tr>`;
                        if (rx.instructions) html += `<tr><th>Instructions:</th><td>${rx.instructions}</td></tr>`;
                        html += `</table>`;
                        document.getElementById('viewModalBody').innerHTML = html;
                    } else {
                        document.getElementById('viewModalBody').innerHTML = '<div class="alert alert-danger">Failed to load prescription</div>';
                    }
                })
                .catch(error => {
                    document.getElementById('viewModalBody').innerHTML = '<div class="alert alert-danger">Failed to load prescription</div>';
                });
        }
        
        function editPrescription(prescriptionId) {
            showLoading();
            fetch(`../api/patient_actions.php?action=view_prescription&prescription_id=${prescriptionId}`)
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        const rx = data.prescription;
                        document.getElementById('edit_prescription_id').value = rx.id;
                        document.getElementById('edit_status').value = rx.status;
                        document.getElementById('edit_medicines').value = rx.medicines;
                        document.getElementById('edit_dosage').value = rx.dosage || '';
                        document.getElementById('edit_instructions').value = rx.instructions || '';
                        new bootstrap.Modal(document.getElementById('editPrescriptionModal')).show();
                    } else {
                        showToast('error', 'Failed to load prescription');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to load prescription');
                });
        }
        
        function printPrescription(prescriptionId) {
            window.open(`../api/print_prescription.php?id=${prescriptionId}`, '_blank');
        }
        
        // Load appointments when patient is selected
        document.getElementById('patient_id').addEventListener('change', function() {
            const patientId = this.value;
            const appointmentSelect = document.getElementById('appointment_id');
            
            if (patientId) {
                fetch(`../api/get_patient_appointments.php?patient_id=${patientId}&doctor_id=<?php echo $doctorId; ?>`)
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


