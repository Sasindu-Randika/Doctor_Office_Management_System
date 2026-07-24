<?php
// doctor/lab_tests.php - Doctor Lab Tests Management
require_once '../config.php';
requireRole(['doctor']);

$db = getDBConnection();
$doctorId = $_SESSION['doctor_id'];
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'order_lab_test') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $testName = sanitizeInput($_POST['test_name'] ?? '');
        $testDate = $_POST['test_date'] ?? '';
        $labNotes = sanitizeInput($_POST['lab_notes'] ?? '');
        
        if (empty($patientId) || empty($testName) || empty($testDate)) {
            setMessage('All fields are required.', 'error');
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO lab_tests (patient_id, doctor_id, test_name, test_date, lab_notes) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$patientId, $doctorId, $testName, $testDate, $labNotes]);
                setMessage('Lab test ordered successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to order lab test.', 'error');
            }
        }
        redirectTo('doctor/lab_tests.php');
    } elseif ($action === 'edit_lab_test') {
        $testId = (int)($_POST['test_id'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? '');
        $testName = sanitizeInput($_POST['test_name'] ?? '');
        $testDate = sanitizeInput($_POST['test_date'] ?? '');
        $labNotes = sanitizeInput($_POST['lab_notes'] ?? '');
        
        if (empty($testId) || empty($testName) || empty($status) || empty($testDate)) {
            setMessage('Required fields are missing.', 'error');
        } else {
            try {
                $stmt = $db->prepare("UPDATE lab_tests SET status = ?, test_name = ?, test_date = ?, lab_notes = ? WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$status, $testName, $testDate, $labNotes, $testId, $doctorId]);
                setMessage('Lab test updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update lab test.', 'error');
            }
        }
        redirectTo('doctor/lab_tests.php');
    }
}

// Get doctor's lab tests with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = "WHERE lt.doctor_id = ?";
$params = [$doctorId];

if (!empty($search)) {
    $whereClause .= " AND (u.full_name LIKE ? OR lt.test_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM lab_tests lt
    JOIN patients p ON lt.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get lab tests
$sql = "
    SELECT lt.*, u.full_name as patient_name, u.phone as patient_phone
    FROM lab_tests lt
    JOIN patients p ON lt.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    $whereClause
    ORDER BY lt.test_date DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$labTests = $stmt->fetchAll();

// Get doctor's patients for dropdown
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
    <title>Doctor - Lab Tests | DocManage</title>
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
                    <span class="navbar-brand fw-bold">Lab Tests</span>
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
                    <h5 class="fw-bold">Lab Test Orders</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#orderTestModal"><i class="fa fa-plus me-1"></i> Order Test</button>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient or test name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Test Name</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($labTests as $test): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($test['patient_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($test['patient_phone']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($test['test_name']); ?></td>
                                        <td><?php echo formatDate($test['test_date']); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($test['status']) {
                                                'completed' => 'bg-success',
                                                'pending' => 'bg-warning text-dark',
                                                'requires_review' => 'bg-info text-dark',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $test['status'])); ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewTest(<?php echo $test['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <?php if ($test['status'] === 'completed' && !empty($test['result'])): ?>
                                                <button class="btn btn-sm btn-success" onclick="viewResult(<?php echo $test['id']; ?>)"><i class="fa fa-file-alt"></i></button>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-warning" onclick="editTest(<?php echo $test['id']; ?>)"><i class="fa fa-edit"></i></button>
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
                
                <!-- Order Test Modal -->
                <div class="modal fade" id="orderTestModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Order Lab Test</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="order_lab_test">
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
                                        <label for="test_name" class="form-label">Test Name</label>
                                        <input type="text" class="form-control" id="test_name" name="test_name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="test_date" class="form-label">Test Date</label>
                                        <input type="date" class="form-control" id="test_date" name="test_date" required min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label for="lab_notes" class="form-label">Lab Notes</label>
                                        <textarea class="form-control" id="lab_notes" name="lab_notes" rows="3" placeholder="Special instructions for the lab"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Order Test</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Edit Lab Test Modal -->
                <div class="modal fade" id="editTestModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Lab Test</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="edit_lab_test">
                                <input type="hidden" name="test_id" id="edit_test_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="edit_test_status" class="form-label">Status</label>
                                        <select class="form-select" id="edit_test_status" name="status" required>
                                            <option value="pending">Pending</option>
                                            <option value="requires_review">Requires Review</option>
                                            <option value="completed">Completed</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_test_name" class="form-label">Test Name</label>
                                        <input type="text" class="form-control" id="edit_test_name" name="test_name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_test_date" class="form-label">Test Date</label>
                                        <input type="date" class="form-control" id="edit_test_date" name="test_date" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_lab_notes" class="form-label">Lab Notes</label>
                                        <textarea class="form-control" id="edit_lab_notes" name="lab_notes" rows="3"></textarea>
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
        function viewTest(testId) {
            const modal = new bootstrap.Modal(document.getElementById('viewDetailsModal'));
            document.getElementById('viewModalTitle').textContent = 'Lab Test Details';
            document.getElementById('viewModalBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';
            modal.show();
            
            fetch(`../api/patient_actions.php?action=view_lab_test&test_id=${testId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const t = data.test;
                        let html = `
                            <table class="table table-borderless table-sm">
                                <tr><th width="30%">Patient:</th><td>${t.patient_name}</td></tr>
                                <tr><th>Test:</th><td>${t.test_name}</td></tr>
                                <tr><th>Date:</th><td>${t.test_date}</td></tr>
                                <tr><th>Status:</th><td><span class="badge bg-${t.status === 'completed' ? 'success' : t.status === 'pending' ? 'warning text-dark' : 'info text-dark'}">${t.status.replace(/_/g, ' ')}</span></td></tr>
                            `;
                        if (t.lab_notes) html += `<tr><th>Notes:</th><td>${t.lab_notes}</td></tr>`;
                        if (t.result) html += `<tr><th>Result:</th><td>${t.result}</td></tr>`;
                        html += `</table>`;
                        document.getElementById('viewModalBody').innerHTML = html;
                    } else {
                        document.getElementById('viewModalBody').innerHTML = '<div class="alert alert-danger">Failed to load test details</div>';
                    }
                })
                .catch(error => {
                    document.getElementById('viewModalBody').innerHTML = '<div class="alert alert-danger">Failed to load test details</div>';
                });
        }
        
        function viewResult(testId) {
            window.open(`../uploads/lab_reports/${testId}`, '_blank');
        }
        
        function editTest(testId) {
            showLoading();
            fetch(`../api/patient_actions.php?action=view_lab_test&test_id=${testId}`)
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        const t = data.test;
                        document.getElementById('edit_test_id').value = t.id;
                        document.getElementById('edit_test_status').value = t.status;
                        document.getElementById('edit_test_name').value = t.test_name;
                        document.getElementById('edit_test_date').value = t.test_date;
                        document.getElementById('edit_lab_notes').value = t.lab_notes || '';
                        new bootstrap.Modal(document.getElementById('editTestModal')).show();
                    } else {
                        showToast('error', 'Failed to load test details');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to load test details');
                });
        }
    </script>
</body>
</html>


