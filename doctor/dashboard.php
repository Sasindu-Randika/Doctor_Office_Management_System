<?php
// doctor/dashboard.php - Doctor Dashboard
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['doctor']);

$pageTitle = 'Doctor Dashboard';

$db = getDBConnection();

// Get doctor ID
$doctorId = $_SESSION['doctor_id'];

// Get dashboard statistics
try {
    // My patients count
    $stmt = $db->prepare("SELECT COUNT(DISTINCT patient_id) as total FROM appointments WHERE doctor_id = ?");
    $stmt->execute([$doctorId]);
    $myPatients = $stmt->fetch()['total'];
    
    // Today's appointments
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE()");
    $stmt->execute([$doctorId]);
    $todayAppointments = $stmt->fetch()['total'];
    
    // Pending lab tests
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM lab_tests WHERE doctor_id = ? AND status = 'pending'");
    $stmt->execute([$doctorId]);
    $pendingLabTests = $stmt->fetch()['total'];
    
    // Recent appointments
    $stmt = $db->prepare("
        SELECT a.*, u.full_name as patient_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT 5
    ");
    $stmt->execute([$doctorId]);
    $recentAppointments = $stmt->fetchAll();
    
    // Weekly appointment stats for chart
    $weeklyStats = [];
    for ($i = 6; $i >= 0; $i--) {
        $dayName = date('l', strtotime("-$i days"));
        $weeklyStats[$dayName] = 0;
    }
    
    $stmt = $db->prepare("
        SELECT DAYNAME(appointment_date) as day_name, COUNT(*) as count
        FROM appointments
        WHERE doctor_id = ? AND appointment_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DAYNAME(appointment_date)
    ");
    $stmt->execute([$doctorId]);
    while ($row = $stmt->fetch()) {
        if (isset($weeklyStats[$row['day_name']])) {
            $weeklyStats[$row['day_name']] = (int)$row['count'];
        }
    }
    $weeklyLabels = array_keys($weeklyStats);
    $weeklyData = array_values($weeklyStats);
    
    // Monthly stats
    $monthlyStats = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $monthlyStats[$month] = 0;
    }
    
    $stmt = $db->prepare("
        SELECT DATE_FORMAT(appointment_date, '%Y-%m') as month, COUNT(*) as count
        FROM appointments
        WHERE doctor_id = ? AND appointment_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
        GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
    ");
    $stmt->execute([$doctorId]);
    while ($row = $stmt->fetch()) {
        if (isset($monthlyStats[$row['month']])) {
            $monthlyStats[$row['month']] = (int)$row['count'];
        }
    }
    $monthlyLabels = array_keys($monthlyStats);
    $monthlyData = array_values($monthlyStats);
    
    // Active Emergencies assigned to this doctor
    $stmt = $db->prepare("
        SELECT ec.*, p.user_id as p_user_id, u.full_name as patient_name
        FROM emergency_cases ec
        JOIN patients p ON ec.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE ec.doctor_id = ? AND ec.status = 'active'
        ORDER BY ec.severity = 'critical' DESC, ec.created_at DESC
    ");
    $stmt->execute([$doctorId]);
    $activeEmergencies = $stmt->fetchAll();
    
    } catch (PDOException $e) {
        error_log("Failed to load doctor dashboard data: " . $e->getMessage());
    }

require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/doctor_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Doctor Dashboard</span>
                    <span class="navbar-text">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
                </div>
            </nav>
            
            <?php require_once '../includes/alerts.php'; ?>
            
            <div class="container py-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-user-injured fa-2x text-primary mb-2"></i>
                                <h6 class="text-muted">My Patients</h6>
                                <h3 class="fw-bold"><?php echo $myPatients; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-calendar-check fa-2x text-primary mb-2"></i>
                                <h6 class="text-muted">Today's Appointments</h6>
                                <h3 class="fw-bold"><?php echo $todayAppointments; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-vials fa-2x text-primary mb-2"></i>
                                <h6 class="text-muted">Pending Lab Tests</h6>
                                <h3 class="fw-bold"><?php echo $pendingLabTests; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($activeEmergencies)): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-danger shadow-sm">
                            <div class="card-header bg-danger text-white fw-bold">
                                <i class="fa fa-exclamation-triangle me-2"></i> Active Emergencies Assigned to You
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Patient</th>
                                                <th>Type</th>
                                                <th>Severity</th>
                                                <th>Time Logged</th>
                                                <th>Description</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($activeEmergencies as $case): ?>
                                            <tr class="<?php echo $case['severity'] === 'critical' ? 'table-danger' : ($case['severity'] === 'high' ? 'table-warning' : ''); ?>">
                                                <td><?php echo htmlspecialchars($case['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($case['emergency_type']); ?></td>
                                                <td>
                                                    <?php
                                                    $severityClass = match($case['severity']) {
                                                        'critical' => 'bg-danger',
                                                        'high' => 'bg-warning text-dark',
                                                        'medium' => 'bg-info',
                                                        'low' => 'bg-success',
                                                        default => 'bg-secondary'
                                                    };
                                                    ?>
                                                    <span class="badge <?php echo $severityClass; ?>"><?php echo ucfirst($case['severity']); ?></span>
                                                </td>
                                                <td><?php echo formatDateTime($case['created_at']); ?></td>
                                                <td><?php echo htmlspecialchars(substr($case['description'], 0, 50)) . '...'; ?></td>
                                                <td>
                                                    <form method="POST" action="../admin/emergency.php" class="d-inline" onsubmit="return confirm('Mark this emergency as resolved?');">
                                                        <input type="hidden" name="action" value="resolve_emergency">
                                                        <input type="hidden" name="emergency_id" value="<?php echo $case['id']; ?>">
                                                        <input type="hidden" name="return_url" value="../doctor/dashboard.php">
                                                        <button type="submit" class="btn btn-sm btn-success"><i class="fa fa-check me-1"></i>Resolve</button>
                                                    </form>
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
                <?php endif; ?>
                
                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-chart-bar text-primary me-2"></i>Weekly Appointments</h6>
                                <div style="position: relative; height: 220px; width: 100%;">
                                    <canvas id="weeklyChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-chart-line text-primary me-2"></i>Monthly Trend</h6>
                                <div style="position: relative; height: 220px; width: 100%;">
                                    <canvas id="monthlyChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-lg-7 mb-3">
                        <div class="card shadow-sm h-100 border-0">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-calendar-check text-primary me-2"></i>Recent Appointments</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Patient</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentAppointments as $appointment): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                                <td><?php echo formatDate($appointment['appointment_date']); ?></td>
                                                <td><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></td>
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
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5 mb-3">
                        <div class="card shadow-sm h-100 border-0">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-bolt text-primary me-2"></i>Quick Actions</h6>
                                <div class="d-grid gap-2">
                                    <a href="appointments.php" class="btn btn-outline-primary"><i class="fa fa-calendar-plus me-2"></i>Schedule Appointment</a>
                                    <a href="prescriptions.php" class="btn btn-outline-primary"><i class="fa fa-file-medical me-2"></i>Write Prescription</a>
                                    <a href="lab_tests.php" class="btn btn-outline-primary"><i class="fa fa-vials me-2"></i>Order Lab Test</a>
                                    <a href="patients.php" class="btn btn-outline-primary"><i class="fa fa-user-injured me-2"></i>View Patients</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage | Doctor's Office Management System</small>
            </footer>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    // Weekly Chart
    const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
    const weeklyLabels = <?php echo json_encode($weeklyLabels); ?>;
    const weeklyData = <?php echo json_encode($weeklyData); ?>;
    
    new Chart(weeklyCtx, {
        type: 'bar',
        data: {
            labels: weeklyLabels.length ? weeklyLabels : ['No Data'],
            datasets: [{
                label: 'Appointments',
                data: weeklyData.length ? weeklyData : [0],
                backgroundColor: 'rgba(13, 110, 253, 0.6)',
                borderColor: 'rgba(13, 110, 253, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });
    
    // Monthly Chart
    const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    const monthlyLabels = <?php echo json_encode($monthlyLabels); ?>;
    const monthlyData = <?php echo json_encode($monthlyData); ?>;
    
    new Chart(monthlyCtx, {
        type: 'line',
        data: {
            labels: monthlyLabels.length ? monthlyLabels : ['No Data'],
            datasets: [{
                label: 'Appointments',
                data: monthlyData.length ? monthlyData : [0],
                fill: true,
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                borderColor: 'rgba(13, 110, 253, 1)',
                tension: 0.3,
                pointBackgroundColor: 'rgba(13, 110, 253, 1)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });
    </script>
<?php require_once '../includes/footer.php'; ?>


