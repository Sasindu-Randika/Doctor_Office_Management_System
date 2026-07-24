<?php
// admin/analytics.php - Admin Analytics Dashboard
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Default values to prevent undefined variable warnings
$patientDemographics = [];
$monthlyStats = [
    'total_patients' => 0,
    'total_appointments' => 0,
    'total_prescriptions' => 0,
    'total_lab_tests' => 0,
    'total_revenue' => 0
];
$error = null;

// Get analytics data
try {
    // Patient growth over time
    $stmt = $db->query("
        SELECT 
            DATE_FORMAT(u.created_at, '%Y-%m') as month,
            COUNT(*) as new_patients
        FROM patients p
        JOIN users u ON p.user_id = u.id
        WHERE u.created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(u.created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $patientGrowth = $stmt->fetchAll();
    
    // Appointment trends
    $stmt = $db->query("
        SELECT 
            DATE_FORMAT(appointment_date, '%Y-%m') as month,
            COUNT(*) as total_appointments,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_appointments,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_appointments
        FROM appointments 
        WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
        ORDER BY month ASC
    ");
    $appointmentTrends = $stmt->fetchAll();
    
    // Revenue trends
    $stmt = $db->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(final_amount) as revenue,
            COUNT(*) as invoice_count
        FROM invoices 
        WHERE status = 'paid' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $revenueTrends = $stmt->fetchAll();
    
    // Doctor performance
    $stmt = $db->query("
        SELECT 
            u.full_name as doctor_name,
            d.specialization,
            COUNT(a.id) as total_appointments,
            COUNT(CASE WHEN a.status = 'completed' THEN 1 END) as completed_appointments,
            AVG(CASE WHEN f.rating IS NOT NULL THEN f.rating END) as avg_rating,
            COUNT(f.id) as total_feedback
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        LEFT JOIN appointments a ON d.id = a.doctor_id
        LEFT JOIN feedback f ON a.id = f.appointment_id
        GROUP BY d.id, u.full_name, d.specialization
        ORDER BY total_appointments DESC
    ");
    $doctorPerformance = $stmt->fetchAll();
    
    // Patient demographics
    $stmt = $db->query("
        SELECT 
            gender,
            COUNT(*) as count,
            AVG(YEAR(CURDATE()) - YEAR(date_of_birth)) as avg_age
        FROM users 
        WHERE role = 'patient'
        GROUP BY gender
    ");
    $patientDemographics = $stmt->fetchAll();
    
    // Monthly statistics
    $stmt = $db->query("SELECT COUNT(*) as total_patients FROM patients");
    $monthlyStats['total_patients'] = $stmt->fetch()['total_patients'];
    
    $stmt = $db->query("SELECT COUNT(*) as total_appointments FROM appointments");
    $monthlyStats['total_appointments'] = $stmt->fetch()['total_appointments'];
    
    $stmt = $db->query("SELECT COUNT(*) as total_prescriptions FROM prescriptions");
    $monthlyStats['total_prescriptions'] = $stmt->fetch()['total_prescriptions'];
    
    $stmt = $db->query("SELECT COUNT(*) as total_lab_tests FROM lab_tests");
    $monthlyStats['total_lab_tests'] = $stmt->fetch()['total_lab_tests'];
    
    $stmt = $db->query("SELECT COALESCE(SUM(final_amount), 0) as total_revenue FROM invoices WHERE status = 'paid'");
    $monthlyStats['total_revenue'] = $stmt->fetch()['total_revenue'];
    
} catch (PDOException $e) {
    $error = "Failed to load analytics data.";
    $debug_error = "Analytics error: " . $e->getMessage();
}
?>
<?php
$pageTitle = 'Admin - Analytics';
require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Analytics Dashboard</span>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold">System Analytics</h5>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary" onclick="exportAnalytics('pdf')">Export PDF</button>
                        <button class="btn btn-outline-primary" onclick="exportAnalytics('excel')">Export Excel</button>
                    </div>
                </div>
                
                <!-- Key Metrics -->
                <div class="row g-3 mb-4">
                    <div class="col-md-2">
                        <div class="stat-card" style="border-left-color: var(--primary);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted" style="font-size: 0.75rem;">Patients</h6>
                                    <h3><?php echo $monthlyStats['total_patients']; ?></h3>
                                </div>
                                <div class="stat-icon primary" style="width: 32px; height: 32px; font-size: 1rem;">
                                    <i class="fa fa-user-injured"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card" style="border-left-color: var(--warning);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted" style="font-size: 0.75rem;">Appts</h6>
                                    <h3><?php echo $monthlyStats['total_appointments']; ?></h3>
                                </div>
                                <div class="stat-icon warning" style="width: 32px; height: 32px; font-size: 1rem;">
                                    <i class="fa fa-calendar-check"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card" style="border-left-color: var(--info);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted" style="font-size: 0.75rem;">Rx Written</h6>
                                    <h3><?php echo $monthlyStats['total_prescriptions']; ?></h3>
                                </div>
                                <div class="stat-icon primary" style="width: 32px; height: 32px; font-size: 1rem; background: var(--info-bg); color: var(--info);">
                                    <i class="fa fa-file-medical"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card" style="border-left-color: var(--info);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted" style="font-size: 0.75rem;">Lab Tests</h6>
                                    <h3><?php echo $monthlyStats['total_lab_tests']; ?></h3>
                                </div>
                                <div class="stat-icon primary" style="width: 32px; height: 32px; font-size: 1rem; background: var(--info-bg); color: var(--info);">
                                    <i class="fa fa-vials"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card" style="border-left-color: var(--success);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted" style="font-size: 0.75rem;">Revenue</h6>
                                    <h3>$<?php echo number_format($monthlyStats['total_revenue'], 0); ?></h3>
                                </div>
                                <div class="stat-icon success" style="width: 32px; height: 32px; font-size: 1rem;">
                                    <i class="fa fa-dollar-sign"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card" style="border-left-color: var(--success);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted" style="font-size: 0.75rem;">Growth</h6>
                                    <h3 class="text-success">+12%</h3>
                                </div>
                                <div class="stat-icon success" style="width: 32px; height: 32px; font-size: 1rem;">
                                    <i class="fa fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Patient Growth Trend</h6>
                                <canvas id="patientGrowthChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Appointment Trends</h6>
                                <canvas id="appointmentTrendsChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Revenue Trends</h6>
                                <canvas id="revenueTrendsChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Patient Demographics</h6>
                                <canvas id="demographicsChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Doctor Performance Table -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Doctor Performance Analysis</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Doctor</th>
                                                <th>Specialization</th>
                                                <th>Total Appointments</th>
                                                <th>Completed</th>
                                                <th>Completion Rate</th>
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
                                                    <?php 
                                                    $completionRate = $doctor['total_appointments'] > 0 ? ($doctor['completed_appointments'] / $doctor['total_appointments']) * 100 : 0;
                                                    ?>
                                                    <?php echo round($completionRate, 1); ?>%
                                                </td>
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
                                                    $performanceScore = ($completionRate * 0.6) + (($doctor['avg_rating'] ?? 0) * 8);
                                                    $performanceClass = $performanceScore >= 80 ? 'bg-success' : ($performanceScore >= 60 ? 'bg-warning text-dark' : 'bg-danger');
                                                    ?>
                                                    <span class="badge <?php echo $performanceClass; ?>"><?php echo round($performanceScore, 1); ?>%</span>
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
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Chart data
        const patientGrowthData = <?php echo json_encode($patientGrowth); ?>;
        const appointmentTrendsData = <?php echo json_encode($appointmentTrends); ?>;
        const revenueTrendsData = <?php echo json_encode($revenueTrends); ?>;
        const demographicsData = <?php echo json_encode($patientDemographics); ?>;
        
        // Patient Growth Chart
        const patientCtx = document.getElementById('patientGrowthChart').getContext('2d');
        new Chart(patientCtx, {
            type: 'line',
            data: {
                labels: patientGrowthData.map(item => item.month),
                datasets: [{
                    label: 'New Patients',
                    data: patientGrowthData.map(item => item.new_patients),
                    borderColor: 'rgb(13, 110, 253)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // Appointment Trends Chart
        const appointmentCtx = document.getElementById('appointmentTrendsChart').getContext('2d');
        new Chart(appointmentCtx, {
            type: 'bar',
            data: {
                labels: appointmentTrendsData.map(item => item.month),
                datasets: [{
                    label: 'Completed',
                    data: appointmentTrendsData.map(item => item.completed_appointments),
                    backgroundColor: 'rgba(40, 167, 69, 0.8)'
                }, {
                    label: 'Cancelled',
                    data: appointmentTrendsData.map(item => item.cancelled_appointments),
                    backgroundColor: 'rgba(220, 53, 69, 0.8)'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // Revenue Trends Chart
        const revenueCtx = document.getElementById('revenueTrendsChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: revenueTrendsData.map(item => item.month),
                datasets: [{
                    label: 'Revenue ($)',
                    data: revenueTrendsData.map(item => item.revenue),
                    borderColor: 'rgb(255, 193, 7)',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // Demographics Chart
        const demographicsCtx = document.getElementById('demographicsChart').getContext('2d');
        new Chart(demographicsCtx, {
            type: 'doughnut',
            data: {
                labels: demographicsData.map(item => item.gender),
                datasets: [{
                    data: demographicsData.map(item => item.count),
                    backgroundColor: [
                        'rgba(13, 110, 253, 0.8)',
                        'rgba(220, 53, 69, 0.8)',
                        'rgba(40, 167, 69, 0.8)'
                    ]
                }]
            },
            options: {
                responsive: true
            }
        });
        
        function exportAnalytics(format) {
            window.location.href = 'export_report.php?type=monthly&format=' + format;
        }
    </script>
<?php require_once '../includes/footer.php'; ?>


