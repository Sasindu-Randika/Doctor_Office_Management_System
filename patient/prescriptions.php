<?php
// patient/prescriptions.php - Patient Prescriptions View
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Get prescriptions with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = "WHERE p.patient_id = ?";
$params = [$patientId];

if (!empty($search)) {
    $whereClause .= " AND (p.medicines LIKE ? OR du.full_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM prescriptions p
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get prescriptions
$sql = "
    SELECT p.*, du.full_name as doctor_name, d.specialization
    FROM prescriptions p
    JOIN doctors d ON p.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
    ORDER BY p.prescription_date DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$prescriptions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Prescriptions | DocManage</title>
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
                    <span class="navbar-brand fw-bold">My Prescriptions</span>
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
                    <h5 class="fw-bold">Prescription History</h5>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="filterPrescriptions('active')">Active</button>
                        <button class="btn btn-outline-primary" onclick="filterPrescriptions('completed')">Completed</button>
                        <button class="btn btn-outline-primary" onclick="filterPrescriptions('all')">All</button>
                    </div>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by medicine or doctor..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Doctor</th>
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
                                                <strong><?php echo htmlspecialchars($prescription['doctor_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($prescription['specialization']); ?></small>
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
                                                'completed' => 'bg-info',
                                                'cancelled' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($prescription['status']); ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewPrescription(<?php echo $prescription['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-success" onclick="printPrescription(<?php echo $prescription['id']; ?>)"><i class="fa fa-print"></i></button>
                                            <?php if ($prescription['status'] === 'active'): ?>
                                                <button class="btn btn-sm btn-warning" onclick="requestRefill(<?php echo $prescription['id']; ?>)"><i class="fa fa-sync-alt"></i></button>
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
                
                <!-- Prescription Details Modal -->
                <div class="modal fade" id="prescriptionModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Prescription Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" id="prescriptionDetails">
                                <!-- Prescription details will be loaded here -->
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-primary" onclick="printPrescription()"><i class="fa fa-print me-1"></i>Print</button>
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
        function viewPrescription(prescriptionId) {
            const modal = new bootstrap.Modal(document.getElementById('prescriptionModal'));
            document.getElementById('prescriptionDetails').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
            modal.show();
            
            fetch(`../api/patient_actions.php?action=patient_view_prescription&prescription_id=${prescriptionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('prescriptionDetails').innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Doctor Information</h6>
                                    <p><strong>Name:</strong> ${data.prescription.doctor_name}</p>
                                    <p><strong>Specialization:</strong> ${data.prescription.specialization}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Prescription Information</h6>
                                    <p><strong>Date:</strong> ${data.prescription.prescription_date}</p>
                                    <p><strong>Status:</strong> <span class="badge bg-success">${data.prescription.status}</span></p>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Medicines</h6>
                                    <p>${data.prescription.medicines}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Dosage</h6>
                                    <p>${data.prescription.dosage}</p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <h6>Instructions</h6>
                                    <p>${data.prescription.instructions || 'No special instructions provided.'}</p>
                                </div>
                            </div>
                        `;
                    } else {
                        document.getElementById('prescriptionDetails').innerHTML = '<div class="alert alert-danger">Failed to load prescription details.</div>';
                    }
                })
                .catch(error => {
                    document.getElementById('prescriptionDetails').innerHTML = '<div class="alert alert-danger">An error occurred while fetching details.</div>';
                });
        }
        
        function printPrescription(prescriptionId) {
            if (prescriptionId) {
                window.open(`../api/print_prescription.php?id=${prescriptionId}`, '_blank');
            } else {
                window.print();
            }
        }
        
        function filterPrescriptions(filter) {
            showLoading();
            fetch('../api/patient_actions.php?action=filter_prescriptions&filter=' + filter + '&search=')
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        const tbody = document.querySelector('table tbody');
                        if (data.prescriptions.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><i class="fa fa-file-medical fa-2x text-muted mb-2"></i><p class="text-muted mb-0">No prescriptions found</p></td></tr>';
                            return;
                        }
                        tbody.innerHTML = data.prescriptions.map(p => {
                            const statusClass = p.status === 'active' ? 'bg-success' : p.status === 'completed' ? 'bg-info' : 'bg-danger';
                            return `<tr>
                                <td><div><strong>${p.doctor_name}</strong><br><small class="text-muted">${p.specialization}</small></div></td>
                                <td><span class="text-truncate d-inline-block" style="max-width:200px">${p.medicines}</span></td>
                                <td><span class="text-truncate d-inline-block" style="max-width:150px">${p.dosage || '-'}</span></td>
                                <td>${p.prescription_date}</td>
                                <td><span class="badge ${statusClass}">${p.status.charAt(0).toUpperCase() + p.status.slice(1)}</span></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="viewPrescription(${p.id})"><i class="fa fa-eye"></i></button>
                                    <button class="btn btn-sm btn-success" onclick="printPrescription(${p.id})"><i class="fa fa-print"></i></button>
                                </td>
                            </tr>`;
                        }).join('');
                    } else {
                        showToast('error', 'Failed to filter prescriptions.');
                    }
                })
                .catch(error => {
                    hideLoading();
                    console.error('Error:', error);
                    showToast('error', 'Failed to filter prescriptions.');
                });
        }
        
        function requestRefill(prescriptionId) {
            if (!confirm('Request a refill for this prescription?')) return;
            
            const formData = new FormData();
            formData.append('action', 'request_refill');
            formData.append('prescription_id', prescriptionId);
            
            showLoading();
            fetch('../api/patient_actions.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showToast('success', 'Refill request submitted successfully!');
                    } else {
                        showToast('error', data.message || 'Failed to request refill.');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to request refill.');
                });
        }
    </script>
</body>
</html>


