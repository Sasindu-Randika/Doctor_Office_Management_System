<?php
// patient/insurance.php - Patient Insurance Management
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'submit_claim') {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $insuranceProvider = sanitizeInput($_POST['insurance_provider'] ?? '');
        $policyNumber = sanitizeInput($_POST['policy_number'] ?? '');
        $claimAmount = (float)($_POST['claim_amount'] ?? 0);
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if (empty($invoiceId) || empty($insuranceProvider) || empty($policyNumber) || empty($claimAmount)) {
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
        redirectTo('patient/insurance.php');
    }
}

// Get patient's insurance claims with pagination
$page = (int)($_GET['page'] ?? 1);
$recordsPerPage = 10;

// Get total count
$stmt = $db->prepare("SELECT COUNT(*) as total FROM insurance_claims WHERE patient_id = ?");
$stmt->execute([$patientId]);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get insurance claims
$sql = "
    SELECT ic.*, i.invoice_number, i.final_amount
    FROM insurance_claims ic
    JOIN invoices i ON ic.invoice_id = i.id
    WHERE ic.patient_id = ?
    ORDER BY ic.submission_date DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute([$patientId]);
$claims = $stmt->fetchAll();

// Get patient's invoices for dropdown
$stmt = $db->prepare("
    SELECT i.id, i.invoice_number, i.final_amount, i.created_at
    FROM invoices i
    WHERE i.patient_id = ? AND i.status = 'paid'
    ORDER BY i.created_at DESC
");
$stmt->execute([$patientId]);
$invoices = $stmt->fetchAll();

// Get insurance statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM insurance_claims WHERE patient_id = ? AND status = 'pending'");
$stmt->execute([$patientId]);
$pendingClaims = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM insurance_claims WHERE patient_id = ? AND status = 'approved'");
$stmt->execute([$patientId]);
$approvedClaims = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COALESCE(SUM(claim_amount), 0) as total FROM insurance_claims WHERE patient_id = ? AND status = 'approved'");
$stmt->execute([$patientId]);
$totalApprovedAmount = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Insurance Claims | DocManage</title>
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
                    <span class="navbar-brand fw-bold">My Insurance Claims</span>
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
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-check-circle fa-2x text-success mb-2"></i>
                                <h6>Approved Claims</h6>
                                <h3 class="fw-bold"><?php echo $approvedClaims; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-dollar-sign fa-2x text-primary mb-2"></i>
                                <h6>Total Approved</h6>
                                <h3 class="fw-bold">$<?php echo number_format($totalApprovedAmount, 0); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-shield-alt fa-2x text-info mb-2"></i>
                                <h6>Total Claims</h6>
                                <h3 class="fw-bold"><?php echo $totalRecords; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-lg-8">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold">Insurance Claims</h5>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#submitClaimModal"><i class="fa fa-plus me-1"></i> Submit Claim</button>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Invoice</th>
                                                <th>Provider</th>
                                                <th>Policy Number</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Submitted</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($claims as $claim): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($claim['invoice_number']); ?></td>
                                                <td><?php echo htmlspecialchars($claim['insurance_provider']); ?></td>
                                                <td><?php echo htmlspecialchars($claim['policy_number']); ?></td>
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
                                                    <button class="btn btn-sm btn-info" onclick="viewClaim(<?php echo $claim['id']; ?>)"><i class="fa fa-eye"></i></button>
                                                    <?php if ($claim['status'] === 'approved'): ?>
                                                        <button class="btn btn-sm btn-success" onclick="downloadApproval(<?php echo $claim['id']; ?>)"><i class="fa fa-download"></i></button>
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
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>">Previous</a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($pagination['has_next']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Recent Claims</h6>
                                <?php if (empty($claims)): ?>
                                    <p class="text-muted">No claims submitted yet.</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach (array_slice($claims, 0, 5) as $claim): ?>
                                        <div class="list-group-item px-0">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($claim['invoice_number']); ?></h6>
                                                <small><?php echo formatDate($claim['submission_date']); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo htmlspecialchars($claim['insurance_provider']); ?></p>
                                            <div class="d-flex justify-content-between">
                                                <span>$<?php echo number_format($claim['claim_amount'], 2); ?></span>
                                                <span class="badge <?php echo $claim['status'] === 'approved' ? 'bg-success' : ($claim['status'] === 'pending' ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                                    <?php echo ucfirst($claim['status']); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Submit Claim Modal -->
                <div class="modal fade" id="submitClaimModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Submit Insurance Claim</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="submit_claim">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="invoice_id" class="form-label">Invoice</label>
                                                <select class="form-select" id="invoice_id" name="invoice_id" required>
                                                    <option value="">Select Invoice</option>
                                                    <?php foreach ($invoices as $invoice): ?>
                                                        <option value="<?php echo $invoice['id']; ?>" data-amount="<?php echo $invoice['final_amount']; ?>">
                                                            <?php echo htmlspecialchars($invoice['invoice_number'] . ' - $' . number_format($invoice['final_amount'], 2)); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="insurance_provider" class="form-label">Insurance Provider</label>
                                                <input type="text" class="form-control" id="insurance_provider" name="insurance_provider" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="policy_number" class="form-label">Policy Number</label>
                                                <input type="text" class="form-control" id="policy_number" name="policy_number" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="claim_amount" class="form-label">Claim Amount</label>
                                                <input type="number" class="form-control" id="claim_amount" name="claim_amount" step="0.01" min="0" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Additional information about the claim"></textarea>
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
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
    <script>
        function viewClaim(claimId) {
            showLoading();
            fetch(`../api/patient_actions.php?action=view_claim&claim_id=${claimId}`)
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        const claim = data.claim;
                        showToast('info', 
                            `Invoice: ${claim.invoice_number}\n` +
                            `Provider: ${claim.insurance_provider}\n` +
                            `Policy: ${claim.policy_number}\n` +
                            `Amount: $${parseFloat(claim.claim_amount).toFixed(2)}\n` +
                            `Status: ${claim.status}\n` +
                            `Notes: ${claim.notes || 'N/A'}`
                        );
                    } else {
                        showToast('error', 'Failed to load claim details.');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to load claim details.');
                });
        }
        
        function downloadApproval(claimId) {
            showToast('info', 'Download feature coming soon.');
        }
        
        // Auto-fill claim amount when invoice is selected
        document.getElementById('invoice_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const amount = selectedOption.getAttribute('data-amount');
                document.getElementById('claim_amount').value = amount;
            }
        });
    </script>
</body>
</html>


