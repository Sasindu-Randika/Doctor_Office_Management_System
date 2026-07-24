<?php
// admin/financials.php - Admin Financial Management
require_once '../config.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'mark_paid') {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        
        if ($invoiceId > 0) {
            try {
                $db->beginTransaction();
                
                // Get invoice amount
                $stmt = $db->prepare("SELECT final_amount, status FROM invoices WHERE id = ?");
                $stmt->execute([$invoiceId]);
                $invoice = $stmt->fetch();
                
                if ($invoice && $invoice['status'] !== 'paid') {
                    // Record payment
                    $transactionId = 'CASH-' . time() . '-' . rand(100, 999);
                    $stmt = $db->prepare("INSERT INTO payments (invoice_id, amount, payment_method, transaction_id) VALUES (?, ?, 'cash', ?)");
                    $stmt->execute([$invoiceId, $invoice['final_amount'], $transactionId]);
                    
                    // Update status
                    $stmt = $db->prepare("UPDATE invoices SET status = 'paid' WHERE id = ?");
                    $stmt->execute([$invoiceId]);
                    
                    $db->commit();
                    setMessage('Payment processed successfully. Invoice marked as paid.', 'success');
                } else {
                    $db->rollBack();
                    setMessage('Invoice is already paid or invalid.', 'error');
                }
            } catch (PDOException $e) {
                $db->rollBack();
                setMessage('Failed to process payment.', 'error');
            }
        }
        redirectTo('admin/financials.php');
    }
}

// Get financial statistics
try {
    // Today's revenue
    $stmt = $db->query("SELECT COALESCE(SUM(final_amount), 0) as total FROM invoices WHERE DATE(created_at) = CURDATE() AND status = 'paid'");
    $todayRevenue = $stmt->fetch()['total'];
    
    // Pending invoices count
    $stmt = $db->query("SELECT COUNT(*) as total FROM invoices WHERE status = 'pending'");
    $pendingInvoices = $stmt->fetch()['total'];
    
    // Get invoices with pagination
    $page = (int)($_GET['page'] ?? 1);
    $search = sanitizeInput($_GET['search'] ?? '');
    $recordsPerPage = 10;
    
    $whereClause = '';
    $params = [];
    
    if (!empty($search)) {
        $whereClause = "WHERE u.full_name LIKE ? OR i.invoice_number LIKE ?";
        $searchTerm = "%$search%";
        $params = [$searchTerm, $searchTerm];
    }
    
    // Get total count
    $countSql = "
        SELECT COUNT(*) as total 
        FROM invoices i
        JOIN patients p ON i.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        $whereClause
    ";
    $stmt = $db->prepare($countSql);
    $stmt->execute($params);
    $totalRecords = $stmt->fetch()['total'];
    
    $pagination = getPagination($totalRecords, $recordsPerPage, $page);
    
    // Get invoices
    $sql = "
        SELECT i.*, u.full_name as patient_name, u.email as patient_email
        FROM invoices i
        JOIN patients p ON i.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        $whereClause
        ORDER BY i.created_at DESC
        LIMIT {$pagination['offset']}, $recordsPerPage
    ";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $invoices = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Failed to load financial data.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Financials | DocManage</title>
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
                <li><a href="financials.php" class="nav-link active"><i class="fa fa-dollar-sign me-2"></i>Financials</a></li>
                <li><a href="reports.php" class="nav-link"><i class="fa fa-chart-bar me-2"></i>Reports</a></li>
                <li><a href="prescriptions.php" class="nav-link"><i class="fa fa-file-medical me-2"></i>Prescriptions</a></li>
                <li><a href="staff.php" class="nav-link"><i class="fa fa-user-md me-2"></i>Staff & Roles</a></li>
                <li><a href="notifications.php" class="nav-link"><i class="fa fa-bell me-2"></i>Notifications</a></li>
                <li><a href="inventory.php" class="nav-link"><i class="fa fa-pills me-2"></i>Inventory</a></li>
                <li><a href="feedback.php" class="nav-link"><i class="fa fa-comment-medical me-2"></i>Feedback</a></li>
                <li><a href="lab_tests.php" class="nav-link"><i class="fa fa-vials me-2"></i>Lab Tests</a></li>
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
                    <span class="navbar-brand fw-bold">Financials</span>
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
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm mb-2">
                            <div class="card-body">
                                <i class="fa fa-dollar-sign fa-2x text-primary mb-2"></i>
                                <h6>Today's Revenue</h6>
                                <h3 class="fw-bold">$<?php echo number_format($todayRevenue, 2); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm mb-2">
                            <div class="card-body">
                                <i class="fa fa-file-invoice-dollar fa-2x text-primary mb-2"></i>
                                <h6>Pending Invoices</h6>
                                <h3 class="fw-bold"><?php echo $pendingInvoices; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm mb-2">
                            <div class="card-body">
                                <i class="fa fa-chart-line fa-2x text-primary mb-2"></i>
                                <h6>Monthly Growth</h6>
                                <h3 class="fw-bold text-success">+12%</h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <h5 class="fw-bold">Invoice List</h5>
                </div>
                
                <div class="card bg-light border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3"><i class="fa fa-search text-primary me-2"></i>Quick Invoice Verify</h5>
                        <form method="GET" class="row align-items-end">
                            <div class="col-md-8">
                                <label class="form-label text-muted small mb-1">Enter Invoice Number or Patient Name</label>
                                <input type="text" class="form-control form-control-lg" name="search" placeholder="e.g. INV-20250101-1234 or John Doe" value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary btn-lg w-100"><i class="fa fa-check-circle me-2"></i>Verify Status</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#ID</th>
                                        <th>Patient</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($invoices as $invoice): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                                        <td><?php echo htmlspecialchars($invoice['patient_name']); ?></td>
                                        <td>$<?php echo number_format($invoice['final_amount'], 2); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = match($invoice['status']) {
                                                'paid' => 'bg-success',
                                                'pending' => 'bg-warning text-dark',
                                                'overdue' => 'bg-danger',
                                                'cancelled' => 'bg-secondary',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($invoice['status']); ?></span>
                                        </td>
                                        <td><?php echo formatDate($invoice['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewInvoice(<?php echo $invoice['id']; ?>)" title="View"><i class="fa fa-eye"></i></button>
                                            <?php if ($invoice['status'] !== 'paid'): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Process cash payment and mark as paid?');">
                                                    <input type="hidden" name="action" value="mark_paid">
                                                    <input type="hidden" name="invoice_id" value="<?php echo $invoice['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-success" title="Take Payment"><i class="fa fa-hand-holding-dollar me-1"></i> Take Payment</button>
                                                </form>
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
                

            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
    <script>
        function viewInvoice(invoiceId) {
            alert('View invoice feature coming soon for invoice: ' + invoiceId);
        }
    </script>
</body>
</html>


