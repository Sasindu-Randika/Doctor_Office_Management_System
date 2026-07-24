<?php
// patient/appointment_history.php - Patient Appointment History
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Handle appointment cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'cancel_appointment') {
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        
        // Fetch appointment details to verify ownership and check the 6-hour rule
        $stmt = $db->prepare("SELECT appointment_date, appointment_time, status FROM appointments WHERE id = ? AND patient_id = ?");
        $stmt->execute([$appointmentId, $patientId]);
        $appt = $stmt->fetch();
        
        if ($appt && $appt['status'] === 'scheduled') {
            $appointmentDateTime = strtotime($appt['appointment_date'] . ' ' . $appt['appointment_time']);
            $hoursDifference = ($appointmentDateTime - time()) / 3600;
            
            if ($hoursDifference > 6) {
                try {
                    $db->beginTransaction();
                    // Cancel appointment
                    $stmt = $db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
                    $stmt->execute([$appointmentId]);
                    
                    // Cancel associated pending invoice
                    $stmt = $db->prepare("UPDATE invoices SET status = 'cancelled' WHERE appointment_id = ? AND status = 'pending'");
                    $stmt->execute([$appointmentId]);
                    
                    $db->commit();
                    setMessage('Appointment cancelled successfully.', 'success');
                } catch (PDOException $e) {
                    $db->rollBack();
                    setMessage('Failed to cancel appointment.', 'error');
                }
            } else {
                setMessage('Cancellations are not permitted within 6 hours of the scheduled time.', 'error');
            }
        } else {
            setMessage('Invalid appointment or it cannot be cancelled.', 'error');
        }
        redirectTo('patient/appointment_history.php');
    }
}

// Get all appointments with pagination
$page = (int)($_GET['page'] ?? 1);
$recordsPerPage = 10;

// Get total count
$stmt = $db->prepare("SELECT COUNT(*) as total FROM appointments WHERE patient_id = ?");
$stmt->execute([$patientId]);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get appointments
$sql = "
    SELECT a.*, u.full_name as doctor_name, d.specialization, d.consultation_fee
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll();

// Get statistics
$stats = [
    'total' => 0,
    'completed' => 0,
    'cancelled' => 0,
    'no_show' => 0
];

$stmt = $db->prepare("SELECT status, COUNT(*) as count FROM appointments WHERE patient_id = ? GROUP BY status");
$stmt->execute([$patientId]);
foreach ($stmt->fetchAll() as $row) {
    $stats[$row['status']] = $row['count'];
    $stats['total'] += $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment History | DocManage</title>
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
                    <span class="navbar-brand fw-bold">Appointment History</span>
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
                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-calendar fa-2x text-primary mb-2"></i>
                                <h6>Total Appointments</h6>
                                <h3 class="fw-bold"><?php echo $stats['total']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-check-circle fa-2x text-success mb-2"></i>
                                <h6>Completed</h6>
                                <h3 class="fw-bold"><?php echo $stats['completed']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-times-circle fa-2x text-danger mb-2"></i>
                                <h6>Cancelled</h6>
                                <h3 class="fw-bold"><?php echo $stats['cancelled']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-user-times fa-2x text-warning mb-2"></i>
                                <h6>No Show</h6>
                                <h3 class="fw-bold"><?php echo $stats['no_show']; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Appointments List -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold">All Appointments</h5>
                            <button class="btn btn-outline-primary" onclick="exportToCSV()">
                                <i class="fa fa-download me-1"></i>Export CSV
                            </button>
                        </div>
                        
                        <?php if (empty($appointments)): ?>
                            <div class="text-center py-5">
                                <i class="fa fa-calendar-times fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No appointments found.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle" id="appointmentsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Doctor</th>
                                            <th>Specialization</th>
                                            <th>Status</th>
                                            <th>Fee</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($appointments as $appointment): ?>
                                        <tr>
                                            <td><?php echo formatDate($appointment['appointment_date']); ?></td>
                                            <td><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></td>
                                            <td>
                                                <strong>Dr. <?php echo htmlspecialchars($appointment['doctor_name']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($appointment['specialization']); ?></td>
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
                                            <td>$<?php echo number_format($appointment['consultation_fee'] ?? 0, 2); ?></td>
                                            <td>
                                                <?php if ($appointment['status'] === 'scheduled'): ?>
                                                    <?php
                                                    $appointmentDateTime = strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time']);
                                                    $hoursDifference = ($appointmentDateTime - time()) / 3600;
                                                    ?>
                                                    <?php if ($hoursDifference > 6): ?>
                                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this appointment?');">
                                                            <input type="hidden" name="action" value="cancel_appointment">
                                                            <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-times me-1"></i> Cancel</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Cancellations not permitted within 6 hours"><i class="fa fa-times me-1"></i> Cancel</button>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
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
                        <?php endif; ?>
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
        function exportToCSV() {
            const table = document.getElementById('appointmentsTable');
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = [];
                const cols = rows[i].querySelectorAll('td, th');
                
                for (let j = 0; j < cols.length; j++) {
                    row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
                }
                csv.push(row.join(','));
            }
            
            const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
            const downloadLink = document.createElement('a');
            downloadLink.download = 'appointment_history.csv';
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
            
            showToast('success', 'Appointments exported to CSV');
        }
    </script>
</body>
</html>