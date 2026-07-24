<?php
// patient/lab_reports.php - Patient Lab Reports View
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Get lab tests with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = "WHERE lt.patient_id = ?";
$params = [$patientId];

if (!empty($search)) {
    $whereClause .= " AND (lt.test_name LIKE ? OR du.full_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM lab_tests lt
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
    SELECT lt.*, du.full_name as doctor_name, d.specialization
    FROM lab_tests lt
    JOIN doctors d ON lt.doctor_id = d.id
    JOIN users du ON d.user_id = du.id
    $whereClause
    ORDER BY lt.test_date DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$labTests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Lab Reports | DocManage</title>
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
                    <span class="navbar-brand fw-bold">My Lab Reports</span>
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
                    <h5 class="fw-bold">Lab Test Reports</h5>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="filterReports('completed')">Completed</button>
                        <button class="btn btn-outline-primary" onclick="filterReports('pending')">Pending</button>
                        <button class="btn btn-outline-primary" onclick="filterReports('all')">All</button>
                    </div>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by test name or doctor..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Lab Test Reports</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadReportModal">
                        <i class="fa fa-upload me-1"></i>Upload Report
                    </button>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Test Name</th>
                                        <th>Doctor</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($labTests as $test): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($test['test_name']); ?></td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($test['doctor_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($test['specialization']); ?></small>
                                            </div>
                                        </td>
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
                                            <?php if ($test['status'] === 'completed' && !empty($test['report_file_path'])): ?>
                                                <a href="../<?php echo htmlspecialchars($test['report_file_path']); ?>" target="_blank" class="btn btn-sm btn-success"><i class="fa fa-file-pdf"></i> Download PDF</a>
                                                <button class="btn btn-sm btn-info" onclick="viewReport(<?php echo $test['id']; ?>)"><i class="fa fa-eye"></i> Summary</button>
                                            <?php elseif ($test['status'] === 'completed' && !empty($test['result'])): ?>
                                                <button class="btn btn-sm btn-info" onclick="viewReport(<?php echo $test['id']; ?>)"><i class="fa fa-eye"></i> Summary</button>
                                            <?php else: ?>
                                                <span class="text-muted">No results yet</span>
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
                
                <!-- Upload Lab Report Modal -->
                <div class="modal fade" id="uploadReportModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Upload Lab Report</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="upload_lab_report">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="test_name" class="form-label">Test Name</label>
                                        <input type="text" class="form-control" id="test_name" name="test_name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="report_file" class="form-label">Report File (PDF, JPG, PNG)</label>
                                        <input type="file" class="form-control" id="report_file" name="report_file" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <small class="text-muted">Max file size: 5MB</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="report_notes" class="form-label">Notes (Optional)</label>
                                        <textarea class="form-control" id="report_notes" name="report_notes" rows="3"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Upload Report</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Lab Report Details Modal -->
                <div class="modal fade" id="reportModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Lab Test Report</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" id="reportDetails">
                                <!-- Report details will be loaded here -->
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-primary" onclick="downloadReport()"><i class="fa fa-download me-1"></i>Download</button>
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
        // Handle lab report upload
        document.querySelector('#uploadReportModal form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'upload_lab_report');
            
            showLoading();
            fetch('../api/patient_actions.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showToast('success', 'Lab report uploaded successfully!');
                        bootstrap.Modal.getInstance(document.getElementById('uploadReportModal')).hide();
                        this.reset();
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast('error', data.message || 'Failed to upload report');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to upload report');
                });
        });
        
        function viewReport(testId) {
            showLoading();
            fetch(`../api/get_lab_test.php?id=${testId}`)
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        document.getElementById('reportDetails').innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Test Information</h6>
                                    <p><strong>Test Name:</strong> ${data.test.test_name}</p>
                                    <p><strong>Date:</strong> ${data.test.test_date}</p>
                                    <p><strong>Status:</strong> <span class="badge bg-success">${data.test.status}</span></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Doctor Information</h6>
                                    <p><strong>Name:</strong> ${data.test.doctor_name}</p>
                                    <p><strong>Specialization:</strong> ${data.test.specialization}</p>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-12">
                                    <h6>Test Results</h6>
                                    <div class="bg-light p-3 rounded">
                                        <pre style="white-space: pre-wrap; font-family: inherit;">${data.test.result}</pre>
                                    </div>
                                </div>
                            </div>
                            ${data.test.lab_notes ? `
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h6>Lab Notes</h6>
                                    <p>${data.test.lab_notes}</p>
                                </div>
                            </div>
                            ` : ''}
                        `;
                        new bootstrap.Modal(document.getElementById('reportModal')).show();
                    } else {
                        showToast('error', 'Failed to load lab test details.');
                    }
                })
                .catch(error => {
                    hideLoading();
                    console.error('Error:', error);
                    showToast('error', 'Failed to load lab test details.');
                });
        }
        
        function downloadReport(testId) {
            if (testId) {
                window.open(`../api/download_lab_report.php?id=${testId}`, '_blank');
            } else {
                window.print();
            }
        }
        
        function filterReports(filter) {
            showLoading();
            fetch('../api/patient_actions.php?action=filter_reports&filter=' + filter + '&search=')
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        const tbody = document.querySelector('table tbody');
                        if (data.tests.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><i class="fa fa-vials fa-2x text-muted mb-2"></i><p class="text-muted mb-0">No lab tests found</p></td></tr>';
                            return;
                        }
                        tbody.innerHTML = data.tests.map(t => {
                            const statusClass = t.status === 'completed' ? 'bg-success' : t.status === 'pending' ? 'bg-warning text-dark' : t.status === 'requires_review' ? 'bg-info text-dark' : 'bg-secondary';
                            const statusText = t.status.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                            let actions = '<span class="text-muted">No results yet</span>';
                            if (t.status === 'completed' && t.result) {
                                actions = `
                                    <button class="btn btn-sm btn-info" onclick="viewReport(${t.id})"><i class="fa fa-eye"></i></button>
                                    <button class="btn btn-sm btn-success" onclick="downloadReport(${t.id})"><i class="fa fa-download"></i></button>`;
                            }
                            return `<tr>
                                <td>${t.test_name}</td>
                                <td><div><strong>${t.doctor_name}</strong><br><small class="text-muted">${t.specialization}</small></div></td>
                                <td>${t.test_date}</td>
                                <td><span class="badge ${statusClass}">${statusText}</span></td>
                                <td>${actions}</td>
                            </tr>`;
                        }).join('');
                    } else {
                        showToast('error', 'Failed to filter reports.');
                    }
                })
                .catch(error => {
                    hideLoading();
                    console.error('Error:', error);
                    showToast('error', 'Failed to filter reports.');
                });
        }
    </script>
</body>
</html>


