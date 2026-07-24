<?php
// patient/payment_options.php - Payment Options after booking
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

$invoiceId = (int)($_GET['invoice_id'] ?? 0);

if (!$invoiceId) {
    redirectTo('patient/book_appointment.php');
}

// Get invoice details
$stmt = $db->prepare("
    SELECT i.*, a.appointment_date, a.appointment_time, u.full_name as doctor_name
    FROM invoices i
    JOIN appointments a ON i.appointment_id = a.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE i.id = ? AND i.patient_id = ?
");
$stmt->execute([$invoiceId, $patientId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    setMessage('Invoice not found.', 'error');
    redirectTo('patient/book_appointment.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'pay_now') {
        try {
            $db->beginTransaction();
            // Simulate successful payment
            $transactionId = 'TXN-' . time() . '-' . rand(100,999);
            $stmt = $db->prepare("INSERT INTO payments (invoice_id, amount, payment_method, transaction_id) VALUES (?, ?, 'online', ?)");
            $stmt->execute([$invoiceId, $invoice['final_amount'], $transactionId]);
            
            // Mark invoice as paid
            $stmt = $db->prepare("UPDATE invoices SET status = 'paid' WHERE id = ?");
            $stmt->execute([$invoiceId]);
            
            $db->commit();
            setMessage('Payment successful! Your appointment is confirmed.', 'success');
            redirectTo('patient/appointment_history.php');
        } catch (PDOException $e) {
            $db->rollBack();
            setMessage('Payment failed. Please try again.', 'error');
        }
    } elseif ($action === 'pay_at_clinic') {
        setMessage('Your appointment is booked. Please pay at the front desk before your consultation.', 'info');
        redirectTo('patient/appointment_history.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Options | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="bg-light">
    <div class="d-flex">
        <?php require_once '../includes/patient_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Payment Options</span>
                </div>
            </nav>
            
            <div class="container py-5">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-6">
                        <div class="card shadow-sm border-0 rounded-4">
                            <div class="card-body p-5">
                                <div class="text-center mb-4">
                                    <i class="fa fa-check-circle text-success fa-4x mb-3"></i>
                                    <h3 class="fw-bold">Appointment Booked!</h3>
                                    <p class="text-muted">Your appointment with Dr. <?php echo htmlspecialchars($invoice['doctor_name']); ?> is scheduled for <?php echo date('M d, Y', strtotime($invoice['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($invoice['appointment_time'])); ?>.</p>
                                </div>
                                
                                <div class="bg-light p-4 rounded-3 mb-4 text-center">
                                    <h5 class="text-muted mb-2">Invoice #<?php echo $invoice['invoice_number']; ?></h5>
                                    <h2 class="fw-bold text-primary mb-0">Rs. <?php echo number_format($invoice['final_amount'], 2); ?></h2>
                                </div>
                                
                                <?php if ($invoice['status'] === 'pending'): ?>
                                    <h5 class="fw-bold text-center mb-4">How would you like to pay?</h5>
                                    
                                    <div class="d-grid gap-3">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="pay_now">
                                            <button type="submit" class="btn btn-primary btn-lg w-100 py-3">
                                                <i class="fa fa-credit-card me-2"></i> Pay Now (Online)
                                            </button>
                                        </form>
                                        
                                        <form method="POST">
                                            <input type="hidden" name="action" value="pay_at_clinic">
                                            <button type="submit" class="btn btn-outline-secondary btn-lg w-100 py-3">
                                                <i class="fa fa-building me-2"></i> Pay at Clinic
                                            </button>
                                        </form>
                                    </div>
                                    <p class="text-muted text-center mt-3 small">If you choose to pay at the clinic, please show Invoice #<?php echo $invoice['invoice_number']; ?> at the front desk upon arrival. The doctor will not begin the consultation until payment is cleared.</p>
                                <?php else: ?>
                                    <div class="alert alert-success text-center">
                                        This invoice has already been paid.
                                    </div>
                                    <div class="text-center">
                                        <a href="appointment_history.php" class="btn btn-primary">Go to My Appointments</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
