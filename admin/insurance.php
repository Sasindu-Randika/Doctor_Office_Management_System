<?php
// admin/insurance.php - Admin Insurance Management
require_once '../config.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_claim') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $insuranceProvider = sanitizeInput($_POST['insurance_provider'] ?? '');
        $policyNumber = sanitizeInput($_POST['policy_number'] ?? '');
        $claimAmount = (float)($_POST['claim_amount'] ?? 0);
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if (empty($patientId) || empty($invoiceId) || empty($insuranceProvider) || empty($policyNumber) || empty($claimAmount)) {
            setMessage('All fields are required.', 'error');
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO insurance_claims (patient_id, invoice_id, insurance_provider, policy_number, claim_amount, notes) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$patientId, $invoiceId, $insuranceProvider, $policyNumber, $claimAmount, $notes]);
                setMessage('Insurance claim submitted successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to submit insurance claim.', 'error');
            }
        }
        redirectTo('admin/insurance.php');
    }
    if ($action === 'update_claim_status') {
        $claimId = (int)($_POST['claim_id'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? '');
        
        if ($claimId > 0 && !empty($status)) {
            try {
                $db->beginTransaction();
                
                // Get claim details
                $stmt = $db->prepare("SELECT invoice_id, claim_amount, status FROM insurance_claims WHERE id = ?");
                $stmt->execute([$claimId]);
                $claim = $stmt->fetch();
                
                if ($claim) {
                    $stmt = $db->prepare("UPDATE insurance_claims SET status = ?, response_date = CURDATE() WHERE id = ?");
                    $stmt->execute([$status, $claimId]);
                    
                    // If newly approved, log payment and update invoice
                    if ($status === 'approved' && $claim['status'] !== 'approved') {
                        $transactionId = 'INS-' . time() . '-' . rand(100, 999);
                        $stmt = $db->prepare("INSERT INTO payments (invoice_id, amount, payment_method, transaction_id) VALUES (?, ?, 'insurance', ?)");
                        $stmt->execute([$claim['invoice_id'], $claim['claim_amount'], $transactionId]);
                        
                        // Mark invoice as paid
                        $stmt = $db->prepare("UPDATE invoices SET status = 'paid' WHERE id = ?");
                        $stmt->execute([$claim['invoice_id']]);
                    }
                    $db->commit();
                    setMessage('Claim status updated successfully!', 'success');
                } else {
                    $db->rollBack();
                    setMessage('Claim not found.', 'error');
                }
            } catch (PDOException $e) {
                $db->rollBack();
                setMessage('Failed to update claim status.', 'error');
            }
        }
        redirectTo('admin/insurance.php');
    }
    
    if ($action === 'edit_claim') {
        $claimId = (int)($_POST['claim_id'] ?? 0);
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $insuranceProvider = sanitizeInput($_POST['insurance_provider'] ?? '');
        $policyNumber = sanitizeInput($_POST['policy_number'] ?? '');
        $claimAmount = (float)($_POST['claim_amount'] ?? 0);
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if ($claimId > 0 && !empty($invoiceId) && !empty($insuranceProvider) && !empty($policyNumber) && !empty($claimAmount)) {
            try {
                $stmt = $db->prepare("UPDATE insurance_claims SET invoice_id = ?, insurance_provider = ?, policy_number = ?, claim_amount = ?, notes = ? WHERE id = ?");
                $stmt->execute([$invoiceId, $insuranceProvider, $policyNumber, $claimAmount, $notes, $claimId]);
                setMessage('Insurance claim updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update insurance claim.', 'error');
            }
        }
        redirectTo('admin/insurance.php');
    }
}

// Get insurance claims with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR ic.insurance_provider LIKE ? OR ic.policy_number LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM insurance_claims ic
    JOIN patients p ON ic.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get insurance claims
$sql = "
    SELECT ic.*, u.full_name as patient_name, u.email as patient_email, i.invoice_number, i.final_amount
    FROM insurance_claims ic
    JOIN patients p ON ic.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN invoices i ON ic.invoice_id = i.id
    $whereClause
    ORDER BY ic.submission_date DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$claims = $stmt->fetchAll();

// Get patients and invoices for dropdowns
$stmt = $db->query("SELECT p.id, u.full_name FROM patients p JOIN users u ON p.user_id = u.id ORDER BY u.full_name");
$patients = $stmt->fetchAll();

$stmt = $db->query("SELECT i.id, i.invoice_number, i.final_amount, u.full_name as patient_name FROM invoices i JOIN patients p ON i.patient_id = p.id JOIN users u ON p.user_id = u.id ORDER BY i.created_at DESC");
$invoices = $stmt->fetchAll();

// Get insurance statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM insurance_claims WHERE status = 'pending'");
$pendingClaims = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM insurance_claims WHERE status = 'approved'");
$approvedClaims = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COALESCE(SUM(claim_amount), 0) as total FROM insurance_claims WHERE status = 'approved'");
$totalApprovedAmount = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COALESCE(SUM(claim_amount), 0) as total FROM insurance_claims WHERE status = 'pending'");
$totalPendingAmount = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Insurance Management | DocManage</title>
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
                <li><a href="lab_tests.php" class="nav-link"><i class="fa fa-vials me-2"></i>Lab Tests</a></li>
                <li><a href="booking.php" class="nav-link"><i class="fa fa-calendar-alt me-2"></i>Bookings</a></li>
                <li><a href="emergency.php" class="nav-link"><i class="fa fa-ambulance me-2"></i>Emergency</a></li>
                <li><a href="insurance.php" class="nav-link active"><i class="fa fa-shield-alt me-2"></i>Insurance</a></li>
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
                    <span class="navbar-brand fw-bold">Insurance Management</span>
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
                <!-- Insurance Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-clock fa-2x text-warning mb-2"></i>
                                <h6>Pending Claims</h6>
                                <h3 class="fw-bold"><?php echo $pendingClaims; ?></h3>
                                <small class="text-muted">$<?php echo number_format($totalPendingAmount, 2); ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-check-circle fa-2x text-success mb-2"></i>
                                <h6>Approved Claims</h6>
                                <h3 class="fw-bold"><?php echo $approvedClaims; ?></h3>
                                <small class="text-muted">$<?php echo number_format($totalApprovedAmount, 2); ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-shield-alt fa-2x text-primary mb-2"></i>
                                <h6>Total Claims</h6>
                                <h3 class="fw-bold"><?php echo $totalRecords; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-percentage fa-2x text-info mb-2"></i>
                                <h6>Approval Rate</h6>
                                <h3 class="fw-bold"><?php echo $totalRecords > 0 ? round(($approvedClaims / $totalRecords) * 100, 1) : 0; ?>%</h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Insurance Claims</h5>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClaimModal"><i class="fa fa-plus me-1"></i> Add Claim</button>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient, provider, or policy..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Provider</th>
                                        <th>Policy Number</th>
                                        <th>Invoice</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($claims as $claim): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($claim['patient_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($claim['patient_email']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($claim['insurance_provider']); ?></td>
                                        <td><?php echo htmlspecialchars($claim['policy_number']); ?></td>
                                        <td><?php echo htmlspecialchars($claim['invoice_number']); ?></td>
                                        <td>$<?php echo number_format($claim['claim_amount'], 2); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($claim['status']) {
                                                'approved' => 'bg-success',
                                                'pending' => 'bg-warning text-dark',
                                                'rejected' => 'bg-danger',
                                                'submitted' => 'bg-info',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($claim['status']); ?></span>
                                        </td>
                                        <td><?php echo formatDate($claim['submission_date']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewClaim(this)"
                                                data-patient="<?php echo htmlspecialchars($claim['patient_name']); ?>"
                                                data-provider="<?php echo htmlspecialchars($claim['insurance_provider']); ?>"
                                                data-policy="<?php echo htmlspecialchars($claim['policy_number']); ?>"
                                                data-invoice="<?php echo htmlspecialchars($claim['invoice_number']); ?>"
                                                data-amount="<?php echo number_format($claim['claim_amount'], 2); ?>"
                                                data-status="<?php echo ucfirst($claim['status']); ?>"
                                                data-submitted="<?php echo formatDate($claim['submission_date']); ?>"
                                                data-notes="<?php echo htmlspecialchars($claim['notes']); ?>"
                                                title="View Details"><i class="fa fa-eye"></i></button>
                                                
                                            <button class="btn btn-sm btn-warning" onclick="editClaim(this)"
                                                data-id="<?php echo $claim['id']; ?>"
                                                data-invoice="<?php echo $claim['invoice_id']; ?>"
                                                data-provider="<?php echo htmlspecialchars($claim['insurance_provider']); ?>"
                                                data-policy="<?php echo htmlspecialchars($claim['policy_number']); ?>"
                                                data-amount="<?php echo $claim['claim_amount']; ?>"
                                                data-notes="<?php echo htmlspecialchars($claim['notes']); ?>"
                                                title="Edit"><i class="fa fa-edit"></i></button>
                                            <?php if ($claim['status'] === 'pending'): ?>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-success dropdown-toggle" data-bs-toggle="dropdown">Status</button>
                                                    <ul class="dropdown-menu">
                                                        <li><a class="dropdown-item" href="#" onclick="updateClaimStatus(<?php echo $claim['id']; ?>, 'approved')">Approve</a></li>
                                                        <li><a class="dropdown-item" href="#" onclick="updateClaimStatus(<?php echo $claim['id']; ?>, 'rejected')">Reject</a></li>
                                                    </ul>
                                                </div>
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
                
                <!-- Add Claim Modal -->
                <div class="modal fade" id="addClaimModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Add Insurance Claim</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_claim">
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
                                                <label for="invoice_id" class="form-label">Invoice</label>
                                                <select class="form-select" id="invoice_id" name="invoice_id" required>
                                                    <option value="">Select Invoice</option>
                                                    <?php foreach ($invoices as $invoice): ?>
                                                        <option value="<?php echo $invoice['id']; ?>"><?php echo htmlspecialchars($invoice['invoice_number'] . ' - ' . $invoice['patient_name'] . ' ($' . number_format($invoice['final_amount'], 2) . ')'); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="insurance_provider" class="form-label">Insurance Provider</label>
                                                <input type="text" class="form-control" id="insurance_provider" name="insurance_provider" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="policy_number" class="form-label">Policy Number</label>
                                                <input type="text" class="form-control" id="policy_number" name="policy_number" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="claim_amount" class="form-label">Claim Amount</label>
                                        <input type="number" class="form-control" id="claim_amount" name="claim_amount" step="0.01" min="0" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Additional notes about the claim"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Submit Claim</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- Edit Claim Modal -->
                <div class="modal fade" id="editClaimModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-warning">
                                <h5 class="modal-title">Edit Insurance Claim</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="edit_claim">
                                <input type="hidden" name="claim_id" id="edit_claim_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="edit_invoice_id" class="form-label">Invoice</label>
                                        <select class="form-select" id="edit_invoice_id" name="invoice_id" required>
                                            <option value="">Select Invoice</option>
                                            <?php foreach ($invoices as $invoice): ?>
                                                <option value="<?php echo $invoice['id']; ?>"><?php echo htmlspecialchars($invoice['invoice_number'] . ' - ' . $invoice['patient_name'] . ' ($' . number_format($invoice['final_amount'], 2) . ')'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_insurance_provider" class="form-label">Insurance Provider</label>
                                        <input type="text" class="form-control" id="edit_insurance_provider" name="insurance_provider" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_policy_number" class="form-label">Policy Number</label>
                                        <input type="text" class="form-control" id="edit_policy_number" name="policy_number" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_claim_amount" class="form-label">Claim Amount</label>
                                        <input type="number" class="form-control" id="edit_claim_amount" name="claim_amount" step="0.01" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="edit_notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="edit_notes" name="notes" rows="3"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-warning">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- View Claim Modal -->
                <div class="modal fade" id="viewClaimModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title">Insurance Claim Details</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <table class="table table-bordered">
                                    <tbody>
                                        <tr>
                                            <th class="bg-light" style="width: 35%;">Patient</th>
                                            <td id="view_patient"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Provider & Policy</th>
                                            <td><span id="view_provider"></span><br><small class="text-muted" id="view_policy"></small></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Invoice</th>
                                            <td id="view_invoice"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Claim Amount</th>
                                            <td id="view_amount"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Status</th>
                                            <td id="view_status"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Submitted Date</th>
                                            <td id="view_submitted"></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Notes</th>
                                            <td id="view_notes"></td>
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
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
    <script>
        function updateClaimStatus(claimId, status) {
            if (confirm(`Are you sure you want to mark this claim as ${status}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_claim_status">
                    <input type="hidden" name="claim_id" value="${claimId}">
                    <input type="hidden" name="status" value="${status}">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function viewClaim(btn) {
            document.getElementById('view_patient').textContent = btn.dataset.patient;
            document.getElementById('view_provider').textContent = btn.dataset.provider;
            document.getElementById('view_policy').textContent = btn.dataset.policy;
            document.getElementById('view_invoice').textContent = btn.dataset.invoice;
            document.getElementById('view_amount').textContent = '$' + btn.dataset.amount;
            document.getElementById('view_status').innerHTML = '<span class="badge bg-secondary">' + btn.dataset.status + '</span>';
            document.getElementById('view_submitted').textContent = btn.dataset.submitted;
            document.getElementById('view_notes').textContent = btn.dataset.notes || 'No notes provided';
            
            new bootstrap.Modal(document.getElementById('viewClaimModal')).show();
        }
        
        function editClaim(btn) {
            document.getElementById('edit_claim_id').value = btn.dataset.id;
            document.getElementById('edit_invoice_id').value = btn.dataset.invoice;
            document.getElementById('edit_insurance_provider').value = btn.dataset.provider;
            document.getElementById('edit_policy_number').value = btn.dataset.policy;
            document.getElementById('edit_claim_amount').value = btn.dataset.amount;
            document.getElementById('edit_notes').value = btn.dataset.notes;
            
            new bootstrap.Modal(document.getElementById('editClaimModal')).show();
        }
        
        // Auto-fill claim amount when invoice is selected
        document.getElementById('invoice_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const amountText = selectedOption.text.split('$')[1];
                if (amountText) {
                    document.getElementById('claim_amount').value = amountText.replace(')', '');
                }
            }
        });
    </script>
</body>
</html>


