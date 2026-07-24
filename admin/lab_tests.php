<?php
// admin/lab_tests.php - Admin Lab Tests Management
require_once '../config.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    

    
    if ($action === 'update_result') {
        $testId = (int)($_POST['test_id'] ?? 0);
        $result = sanitizeInput($_POST['result'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? '');
        
        $filePath = null;
        if (isset($_FILES['report_file']) && $_FILES['report_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/labs/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileName = time() . '_' . basename($_FILES['report_file']['name']);
            $targetPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['report_file']['tmp_name'], $targetPath)) {
                $filePath = 'uploads/labs/' . $fileName;
            }
        }
        
        if ($testId > 0) {
            try {
                if ($filePath) {
                    $stmt = $db->prepare("UPDATE lab_tests SET result = ?, status = ?, report_file_path = ? WHERE id = ?");
                    $stmt->execute([$result, $status, $filePath, $testId]);
                } else {
                    $stmt = $db->prepare("UPDATE lab_tests SET result = ?, status = ? WHERE id = ?");
                    $stmt->execute([$result, $status, $testId]);
                }
                setMessage('Lab test result updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update lab test result.', 'error');
            }
        }
        redirectTo('admin/lab_tests.php');
    }
}

// Get lab tests with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR du.full_name LIKE ? OR lt.test_name LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM lab_tests lt
    JOIN patients p ON lt.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN doctors d ON lt.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get lab tests
$sql = "
    SELECT lt.*, u.full_name as patient_name, du.full_name as doctor_name, d.specialization
    FROM lab_tests lt
    JOIN patients p ON lt.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN doctors d ON lt.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
    ORDER BY lt.test_date DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$labTests = $stmt->fetchAll();

// Get patients and doctors for dropdowns
$stmt = $db->query("SELECT p.id, u.full_name FROM patients p JOIN users u ON p.user_id = u.id ORDER BY u.full_name");
$patients = $stmt->fetchAll();

$stmt = $db->query("SELECT d.id, u.full_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.full_name");
$doctors = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Lab Tests | DocManage</title>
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
                <li><a href="lab_tests.php" class="nav-link active"><i class="fa fa-vials me-2"></i>Lab Tests</a></li>
                <li><a href="booking.php" class="nav-link"><i class="fa fa-calendar-alt me-2"></i>Bookings</a></li>
                <li><a href="emergency.php" class="nav-link"><i class="fa fa-ambulance me-2"></i>Emergency</a></li>
                <li><a href="insurance.php" class="nav-link"><i class="fa fa-shield-alt me-2"></i>Insurance</a></li>
                <li><a href="schedule.php" class="nav-link"><i class="fa fa-clock me-2"></i>Schedule</a></li>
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
                    <span class="navbar-brand fw-bold">Lab Tests Management</span>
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
                    <h5 class="fw-bold">Lab Tests</h5>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient, doctor, or test name..." value="<?php echo htmlspecialchars($search); ?>">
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
                                        <th>Test Name</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Report PDF</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($labTests as $test): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($test['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($test['doctor_name']); ?></td>
                                        <td><?php echo htmlspecialchars($test['test_name']); ?></td>
                                        <td><?php echo formatDate($test['test_date']); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($test['status']) {
                                                'completed' => 'bg-success',
                                                'pending' => 'bg-warning text-dark',
                                                'requires_review' => 'bg-info',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $test['status'])); ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($test['report_file_path'])): ?>
                                                <a href="../<?php echo htmlspecialchars($test['report_file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa fa-file-pdf"></i> View PDF</a>
                                            <?php else: ?>
                                                <span class="text-muted small">No PDF</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewLabTest(<?php echo $test['id']; ?>)"><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-warning" onclick="editLabTest(<?php echo $test['id']; ?>)"><i class="fa fa-edit"></i></button>
                                            <?php if ($test['status'] === 'pending'): ?>
                                                <button class="btn btn-sm btn-success" onclick="updateResult(<?php echo $test['id']; ?>, '<?php echo htmlspecialchars($test['test_name']); ?>')"><i class="fa fa-upload"></i> Upload</button>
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

                <!-- Update Result Modal -->
                <div class="modal fade" id="updateResultModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Update Lab Test Result</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="update_result">
                                <input type="hidden" name="test_id" id="update_test_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Test</label>
                                        <input type="text" class="form-control" id="update_test_name" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label for="report_file" class="form-label">Upload PDF Report</label>
                                        <input type="file" class="form-control" id="report_file" name="report_file" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="mb-3">
                                        <label for="result" class="form-label">Test Result (Summary)</label>
                                        <textarea class="form-control" id="result" name="result" rows="4" placeholder="Enter brief summary or interpretation"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="completed">Completed</option>
                                            <option value="requires_review">Requires Review</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Update</button>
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
        function viewLabTest(testId) {
            alert('View lab test: ' + testId);
        }
        
        function editLabTest(testId) {
            alert('Edit lab test: ' + testId);
        }
        
        function updateResult(testId, testName) {
            document.getElementById('update_test_id').value = testId;
            document.getElementById('update_test_name').value = testName;
            new bootstrap.Modal(document.getElementById('updateResultModal')).show();
        }
    </script>
</body>
</html>


