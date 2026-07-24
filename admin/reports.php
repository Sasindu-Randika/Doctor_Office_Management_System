<?php
// admin/reports.php - Admin Reports Management
require_once '../config.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Date Filtering
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// CSV Export Logic
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="clinic_report_' . $startDate . '_to_' . $endDate . '.csv"');
    $output = fopen('php://output', 'w');
    
    // Summary Stats
    fputcsv($output, ['Report Period:', $startDate, 'to', $endDate]);
    fputcsv($output, []);
    
    // We will do simple queries here for the CSV to keep it clean
    try {
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_appointments,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled
            FROM appointments
            WHERE appointment_date >= ? AND appointment_date <= ?
        ");
        $stmt->execute([$startDate, $endDate]);
        $apptStats = $stmt->fetch();
        
        fputcsv($output, ['Appointments Statistics']);
        fputcsv($output, ['Total', 'Completed', 'Cancelled']);
        fputcsv($output, [$apptStats['total_appointments'], $apptStats['completed'], $apptStats['cancelled']]);
        fputcsv($output, []);
        
        $stmt = $db->prepare("SELECT payment_method, SUM(amount) as total FROM payments WHERE DATE(payment_date) >= ? AND DATE(payment_date) <= ? GROUP BY payment_method");
        $stmt->execute([$startDate, $endDate]);
        
        fputcsv($output, ['Revenue by Payment Method']);
        fputcsv($output, ['Method', 'Total Amount']);
        foreach ($stmt->fetchAll() as $row) {
            fputcsv($output, [ucfirst($row['payment_method']), $row['total']]);
        }
    } catch (Exception $e) {}
    
    fclose($output);
    exit;
}

// Initialize default statistics to prevent undefined variable warnings
$monthlyRevenue = [];
$patientStats = ['total_patients' => 0, 'new_patients_in_range' => 0];
$appointmentStats = ['total_appointments' => 0, 'upcoming_appointments' => 0, 'completed_appointments' => 0, 'cancelled_appointments' => 0];
$doctorPerformance = [];
$paymentMethods = [];
$cancellationHotspots = [];
$demographics = [];

// Get report statistics
try {
    // Monthly revenue
    $stmt = $db->query("
        SELECT 
            MONTH(created_at) as month,
            YEAR(created_at) as year,
            SUM(final_amount) as revenue,
            COUNT(*) as invoice_count
        FROM invoices 
        WHERE status = 'paid' 
        GROUP BY YEAR(created_at), MONTH(created_at)
        ORDER BY year DESC, month DESC
        LIMIT 12
    ");
    $monthlyRevenue = $stmt->fetchAll();
    
    // Patient statistics
    $stmt = $db->prepare("
        SELECT 
            COUNT(CASE WHEN DATE(u.created_at) <= ? THEN 1 END) as total_patients,
            COUNT(CASE WHEN DATE(u.created_at) >= ? AND DATE(u.created_at) <= ? THEN 1 END) as new_patients_in_range
        FROM patients p
        JOIN users u ON p.user_id = u.id
    ");
    $stmt->execute([$endDate, $startDate, $endDate]);
    $patientStats = $stmt->fetch();
    
    // Appointment statistics
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_appointments,
            COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as upcoming_appointments,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_appointments,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_appointments
        FROM appointments
        WHERE appointment_date >= ? AND appointment_date <= ?
    ");
    $stmt->execute([$startDate, $endDate]);
    $appointmentStats = $stmt->fetch();
    
    // Doctor performance
    $stmt = $db->prepare("
        SELECT 
            u.full_name as doctor_name,
            d.specialization,
            COUNT(a.id) as total_appointments,
            COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_appointments,
            AVG(CASE WHEN f.rating IS NOT NULL THEN f.rating END) as avg_rating
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        LEFT JOIN appointments a ON d.id = a.doctor_id AND a.appointment_date >= ? AND a.appointment_date <= ?
        LEFT JOIN feedback f ON a.id = f.appointment_id
        GROUP BY d.id, u.full_name, d.specialization
        ORDER BY total_appointments DESC
    ");
    $stmt->execute([$startDate, $endDate]);
    $doctorPerformance = $stmt->fetchAll();
    
    // Payment Methods Breakdown
    $stmt = $db->prepare("
        SELECT payment_method, SUM(amount) as total_amount
        FROM payments
        WHERE DATE(payment_date) >= ? AND DATE(payment_date) <= ?
        GROUP BY payment_method
    ");
    $stmt->execute([$startDate, $endDate]);
    $paymentMethods = $stmt->fetchAll();
    
    // Cancellation Hotspots
    $stmt = $db->prepare("
        SELECT 
            u.full_name as doctor_name,
            DAYNAME(a.appointment_date) as day_of_week,
            COUNT(*) as cancel_count
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.id
        JOIN users u ON d.user_id = u.id
        WHERE a.appointment_date >= ? AND a.appointment_date <= ?
          AND a.status IN ('cancelled', 'no_show')
        GROUP BY d.id, u.full_name, DAYNAME(a.appointment_date)
        ORDER BY cancel_count DESC
        LIMIT 5
    ");
    $stmt->execute([$startDate, $endDate]);
    $cancellationHotspots = $stmt->fetchAll();
    
    // Patient Demographics
    $stmt = $db->query("
        SELECT 
            gender,
            SUM(CASE WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 18 THEN 1 ELSE 0 END) as age_under_18,
            SUM(CASE WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 18 AND 35 THEN 1 ELSE 0 END) as age_18_35,
            SUM(CASE WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 36 AND 50 THEN 1 ELSE 0 END) as age_36_50,
            SUM(CASE WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) > 50 THEN 1 ELSE 0 END) as age_above_50
        FROM users 
        WHERE role = 'patient'
        GROUP BY gender
    ");
    $demographics = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Failed to load report data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Reports | DocManage</title>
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
                <li><a href="reports.php" class="nav-link active"><i class="fa fa-chart-bar me-2"></i>Reports</a></li>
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
                    <span class="navbar-brand fw-bold">Reports & Analytics</span>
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
                <div class="card bg-light border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row align-items-end">
                            <div class="col-md-4">
                                <label class="form-label text-muted small fw-bold mb-1">Start Date</label>
                                <input type="date" class="form-control" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted small fw-bold mb-1">End Date</label>
                                <input type="date" class="form-control" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>">
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100"><i class="fa fa-filter me-1"></i> Apply Filter</button>
                                <a href="?start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>&export=csv" class="btn btn-success w-100"><i class="fa fa-download me-1"></i> Export CSV</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <h5 class="fw-bold mb-4">Report: <?php echo date('M d, Y', strtotime($startDate)); ?> to <?php echo date('M d, Y', strtotime($endDate)); ?></h5>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-user-injured fa-2x text-primary mb-2"></i>
                                <h6>Total Patients</h6>
                                <h3 class="fw-bold"><?php echo $patientStats['total_patients']; ?></h3>
                                <small class="text-success">+<?php echo $patientStats['new_patients_in_range']; ?> in range</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-calendar-check fa-2x text-primary mb-2"></i>
                                <h6>Total Appointments</h6>
                                <h3 class="fw-bold"><?php echo $appointmentStats['total_appointments']; ?></h3>
                                <small class="text-info"><?php echo $appointmentStats['upcoming_appointments']; ?> upcoming</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-check-circle fa-2x text-primary mb-2"></i>
                                <h6>Completed</h6>
                                <h3 class="fw-bold"><?php echo $appointmentStats['completed_appointments']; ?></h3>
                                <small class="text-success"><?php echo round(($appointmentStats['completed_appointments'] / max($appointmentStats['total_appointments'], 1)) * 100, 1); ?>% completion rate</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center shadow-sm">
                            <div class="card-body">
                                <i class="fa fa-times-circle fa-2x text-primary mb-2"></i>
                                <h6>Cancelled</h6>
                                <h3 class="fw-bold"><?php echo $appointmentStats['cancelled_appointments']; ?></h3>
                                <small class="text-warning"><?php echo round(($appointmentStats['cancelled_appointments'] / max($appointmentStats['total_appointments'], 1)) * 100, 1); ?>% cancellation rate</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Revenue Charts -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Monthly Revenue Trend (Historical)</h6>
                                <div style="position: relative; height: 250px; width: 100%;">
                                    <canvas id="revenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Revenue by Payment Method</h6>
                                <?php if (empty($paymentMethods)): ?>
                                    <div class="text-center py-5 text-muted">No payments in range</div>
                                <?php else: ?>
                                    <div style="position: relative; height: 250px; width: 100%;">
                                        <canvas id="paymentMethodChart"></canvas>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Demographics & Cancellations -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3 text-danger"><i class="fa fa-exclamation-triangle me-2"></i> Cancellation & No-Show Hotspots</h6>
                                <?php if (empty($cancellationHotspots)): ?>
                                    <div class="text-center py-4 text-muted">No cancellations in range</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Doctor</th>
                                                    <th>Day of Week</th>
                                                    <th>Cancellations</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($cancellationHotspots as $hotspot): ?>
                                                <tr>
                                                    <td>Dr. <?php echo htmlspecialchars($hotspot['doctor_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($hotspot['day_of_week']); ?></td>
                                                    <td><span class="badge bg-danger rounded-pill"><?php echo $hotspot['cancel_count']; ?></span></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-users me-2"></i> Patient Demographics</h6>
                                <?php if (empty($demographics)): ?>
                                    <div class="text-center py-4 text-muted">No demographic data</div>
                                <?php else: ?>
                                    <?php foreach ($demographics as $demo): ?>
                                    <div class="mb-3">
                                        <strong><?php echo ucfirst($demo['gender']); ?></strong>
                                        <div class="d-flex small text-muted mb-1 mt-1 justify-content-between">
                                            <span>&lt;18: <?php echo $demo['age_under_18']; ?></span>
                                            <span>18-35: <?php echo $demo['age_18_35']; ?></span>
                                            <span>36-50: <?php echo $demo['age_36_50']; ?></span>
                                            <span>51+: <?php echo $demo['age_above_50']; ?></span>
                                        </div>
                                        <div class="progress" style="height: 10px;">
                                            <?php 
                                            $total = $demo['age_under_18'] + $demo['age_18_35'] + $demo['age_36_50'] + $demo['age_above_50'];
                                            if ($total > 0):
                                            ?>
                                            <div class="progress-bar bg-info" style="width: <?php echo ($demo['age_under_18']/$total)*100; ?>%"></div>
                                            <div class="progress-bar bg-success" style="width: <?php echo ($demo['age_18_35']/$total)*100; ?>%"></div>
                                            <div class="progress-bar bg-warning" style="width: <?php echo ($demo['age_36_50']/$total)*100; ?>%"></div>
                                            <div class="progress-bar bg-danger" style="width: <?php echo ($demo['age_above_50']/$total)*100; ?>%"></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                    <div class="d-flex justify-content-center gap-3 small text-muted mt-3">
                                        <span><i class="fa fa-circle text-info"></i> &lt;18</span>
                                        <span><i class="fa fa-circle text-success"></i> 18-35</span>
                                        <span><i class="fa fa-circle text-warning"></i> 36-50</span>
                                        <span><i class="fa fa-circle text-danger"></i> 51+</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Doctor Performance -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Doctor Performance</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Doctor</th>
                                                <th>Specialization</th>
                                                <th>Total Appointments</th>
                                                <th>Completed</th>
                                                <th>Avg Rating</th>
                                                <th>Performance</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($doctorPerformance as $doctor): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($doctor['doctor_name']); ?></td>
                                                <td><?php echo htmlspecialchars($doctor['specialization']); ?></td>
                                                <td><?php echo $doctor['total_appointments']; ?></td>
                                                <td><?php echo $doctor['completed_appointments']; ?></td>
                                                <td>
                                                    <?php if ($doctor['avg_rating']): ?>
                                                        <div class="d-flex">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i class="fa fa-star <?php echo $i <= $doctor['avg_rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                            <?php endfor; ?>
                                                            <span class="ms-1"><?php echo number_format($doctor['avg_rating'], 1); ?></span>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted">No ratings</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $completionRate = $doctor['total_appointments'] > 0 ? ($doctor['completed_appointments'] / $doctor['total_appointments']) * 100 : 0;
                                                    $performanceClass = $completionRate >= 80 ? 'bg-success' : ($completionRate >= 60 ? 'bg-warning text-dark' : 'bg-danger');
                                                    ?>
                                                    <span class="badge <?php echo $performanceClass; ?>"><?php echo round($completionRate, 1); ?>%</span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../js/script.js"></script>
    <script>
        // Revenue Chart
        const ctx = document.getElementById('revenueChart').getContext('2d');
        const revenueData = <?php echo json_encode($monthlyRevenue); ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: revenueData.map(item => {
                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    return monthNames[item.month - 1] + ' ' + item.year;
                }),
                datasets: [{
                    label: 'Revenue ($)',
                    data: revenueData.map(item => item.revenue),
                    borderColor: 'rgb(13, 110, 253)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        <?php if (!empty($paymentMethods)): ?>
        const paymentCtx = document.getElementById('paymentMethodChart').getContext('2d');
        const paymentData = <?php echo json_encode($paymentMethods); ?>;
        
        new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: paymentData.map(item => item.payment_method.toUpperCase()),
                datasets: [{
                    data: paymentData.map(item => item.total_amount),
                    backgroundColor: [
                        '#198754', // success (Cash)
                        '#0d6efd', // primary (Online)
                        '#ffc107', // warning
                        '#0dcaf0'  // info
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>


