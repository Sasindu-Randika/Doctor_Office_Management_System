<?php
// admin/dashboard.php - Admin Dashboard
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$pageTitle = 'Admin Dashboard';

$db = getDBConnection();

// Get dashboard statistics
try {
    // Total patients
    $stmt = $db->query("SELECT COUNT(*) as total FROM patients");
    $totalPatients = $stmt->fetch()['total'];
    
    // Total appointments today
    $stmt = $db->query("SELECT COUNT(*) as total FROM appointments WHERE appointment_date = CURDATE()");
    $todayAppointments = $stmt->fetch()['total'];
    
    // Total revenue this month
    $stmt = $db->query("SELECT COALESCE(SUM(final_amount), 0) as total FROM invoices WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status = 'paid'");
    $monthlyRevenue = $stmt->fetch()['total'];
    
    // Total doctors
    $stmt = $db->query("SELECT COUNT(*) as total FROM doctors");
    $totalDoctors = $stmt->fetch()['total'];
    
    // Active Emergencies count
    $stmt = $db->query("SELECT COUNT(*) as total FROM emergency_cases WHERE status = 'active'");
    $activeEmergenciesCount = $stmt->fetch()['total'];
    
    // Low stock items count
    $stmt = $db->query("SELECT COUNT(*) as total FROM inventory_items WHERE status IN ('low_stock', 'out_of_stock')");
    $lowStockCount = $stmt->fetch()['total'];
    
    // Pending feedback count
    $stmt = $db->query("SELECT COUNT(*) as total FROM feedback WHERE status = 'submitted'");
    $pendingFeedbackCount = $stmt->fetch()['total'];
    
    // Active emergencies list for alerts
    $stmt = $db->query("
        SELECT ec.*, u.full_name as patient_name 
        FROM emergency_cases ec 
        JOIN patients p ON ec.patient_id = p.id 
        JOIN users u ON p.user_id = u.id 
        WHERE ec.status = 'active' 
        ORDER BY ec.created_at DESC 
        LIMIT 3
    ");
    $activeEmergenciesList = $stmt->fetchAll();
    
    // Low stock list for alerts
    $stmt = $db->query("
        SELECT item_name, current_stock, minimum_stock 
        FROM inventory_items 
        WHERE status IN ('low_stock', 'out_of_stock') 
        LIMIT 3
    ");
    $lowStockList = $stmt->fetchAll();
    
    // Pending feedback list for alerts
    $stmt = $db->query("
        SELECT f.*, u.full_name as patient_name 
        FROM feedback f 
        JOIN patients p ON f.patient_id = p.id 
        JOIN users u ON p.user_id = u.id 
        WHERE f.status = 'submitted' 
        ORDER BY f.created_at DESC 
        LIMIT 3
    ");
    $pendingFeedbackList = $stmt->fetchAll();
    
    // Recent appointments
    $stmt = $db->query("
        SELECT a.*, u.full_name as patient_name, d.user_id as doctor_user_id, du.full_name as doctor_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        JOIN doctors d ON a.doctor_id = d.id
        JOIN users du ON d.user_id = du.id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT 5
    ");
    $recentAppointments = $stmt->fetchAll();
    
    // System Activity Log (Cross-role integration)
    $stmt = $db->query("
        (SELECT 'New Appointment Booked' as action, a.created_at, u.full_name as user_name, 'Patient' as role 
         FROM appointments a JOIN patients p ON a.patient_id = p.id JOIN users u ON p.user_id = u.id)
        UNION ALL
        (SELECT 'Prescription Added' as action, pr.created_at, u.full_name as user_name, 'Doctor' as role 
         FROM prescriptions pr JOIN doctors d ON pr.doctor_id = d.id JOIN users u ON d.user_id = u.id)
        UNION ALL
        (SELECT 'Feedback Submitted' as action, f.created_at, u.full_name as user_name, 'Patient' as role 
         FROM feedback f JOIN patients p ON f.patient_id = p.id JOIN users u ON p.user_id = u.id)
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $systemActivity = $stmt->fetchAll();
    
    // Get appointment status counts for chart
    $stmt = $db->query("SELECT status, COUNT(*) as count FROM appointments GROUP BY status");
    $appointmentStats = $stmt->fetchAll();
    
    } catch (PDOException $e) {
        error_log("Failed to load admin dashboard data: " . $e->getMessage());
    }

require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Admin Dashboard</span>
                    <span class="navbar-text">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
                </div>
            </nav>
            
            <?php require_once '../includes/alerts.php'; ?>
            
            <div class="container py-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="stat-card" style="border-left-color: var(--primary);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6>Total Patients</h6>
                                    <h3><?php echo $totalPatients; ?></h3>
                                </div>
                                <div class="stat-icon primary">
                                    <i class="fa fa-user-injured"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card" style="border-left-color: var(--info);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6>Total Doctors</h6>
                                    <h3><?php echo $totalDoctors; ?></h3>
                                </div>
                                <div class="stat-icon primary">
                                    <i class="fa fa-user-md"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card" style="border-left-color: var(--warning);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6>Today's Appts</h6>
                                    <h3><?php echo $todayAppointments; ?></h3>
                                </div>
                                <div class="stat-icon warning">
                                    <i class="fa fa-calendar-check"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card" style="border-left-color: var(--success);">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6>Monthly Revenue</h6>
                                    <h3>$<?php echo number_format($monthlyRevenue, 0); ?></h3>
                                </div>
                                <div class="stat-icon success">
                                    <i class="fa fa-dollar-sign"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <a href="emergency.php" class="text-decoration-none">
                            <div class="stat-card" style="border-left-color: var(--danger);">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted">Active Emergencies</h6>
                                        <h3 class="<?php echo $activeEmergenciesCount > 0 ? 'text-danger fw-bold' : ''; ?>"><?php echo $activeEmergenciesCount; ?></h3>
                                    </div>
                                    <div class="stat-icon danger">
                                        <i class="fa fa-ambulance"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="inventory.php" class="text-decoration-none">
                            <div class="stat-card" style="border-left-color: var(--danger);">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted">Low Stock Supplies</h6>
                                        <h3 class="<?php echo $lowStockCount > 0 ? 'text-danger fw-bold' : ''; ?>"><?php echo $lowStockCount; ?></h3>
                                    </div>
                                    <div class="stat-icon danger">
                                        <i class="fa fa-pills"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="feedback.php" class="text-decoration-none">
                            <div class="stat-card" style="border-left-color: var(--warning);">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted">Pending Feedbacks</h6>
                                        <h3 class="<?php echo $pendingFeedbackCount > 0 ? 'text-warning fw-bold' : ''; ?>"><?php echo $pendingFeedbackCount; ?></h3>
                                    </div>
                                    <div class="stat-icon warning">
                                        <i class="fa fa-comment-medical"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <?php if ($activeEmergenciesCount > 0 || $lowStockCount > 0 || $pendingFeedbackCount > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm" style="border-radius: var(--radius-lg); background: #fff;">
                            <div class="card-header bg-danger-bg text-danger d-flex align-items-center fw-bold" style="border-top-left-radius: var(--radius-lg); border-top-right-radius: var(--radius-lg);">
                                <i class="fa fa-exclamation-triangle me-2"></i>System Alerts & Action Items
                            </div>
                            <div class="card-body py-2">
                                <ul class="list-group list-group-flush mb-0">
                                    <?php if ($activeEmergenciesCount > 0): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-2 px-0">
                                        <div>
                                            <span class="badge bg-danger me-2">Critical</span>
                                            <strong>Active emergencies require coordinator assignment:</strong> 
                                            <?php 
                                            $names = array_map(fn($e) => htmlspecialchars($e['patient_name'] . ' ('. $e['emergency_type'] .')'), $activeEmergenciesList);
                                            echo implode(', ', $names); 
                                            ?>
                                        </div>
                                        <a href="emergency.php" class="btn btn-sm btn-outline-danger py-1">Assign Doctor</a>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php if ($lowStockCount > 0): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-2 px-0">
                                        <div>
                                            <span class="badge bg-warning text-dark me-2">Warning</span>
                                            <strong>Low stock inventory alert:</strong> 
                                            <?php 
                                            $items = array_map(fn($i) => htmlspecialchars($i['item_name'] . ' (' . $i['current_stock'] . ' left)'), $lowStockList);
                                            echo implode(', ', $items); 
                                            ?>
                                        </div>
                                        <a href="inventory.php" class="btn btn-sm btn-outline-warning py-1 text-dark">Restock Now</a>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php if ($pendingFeedbackCount > 0): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-2 px-0">
                                        <div>
                                            <span class="badge bg-info me-2">Info</span>
                                            <strong>Pending feedback awaiting review:</strong> 
                                            <?php 
                                            $feed = array_map(fn($f) => htmlspecialchars($f['patient_name'] . ' (' . $f['rating'] . ' stars)'), $pendingFeedbackList);
                                            echo implode(', ', $feed); 
                                            ?>
                                        </div>
                                        <a href="feedback.php" class="btn btn-sm btn-outline-info py-1">Review Feedback</a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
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
                                                <th>Doctor</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentAppointments as $appointment): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                                <td><?php echo formatDate($appointment['appointment_date']); ?></td>
                                                <td>
                                                    <?php
                                                    $statusClass = match($appointment['status']) {
                                                        'completed' => 'bg-success',
                                                        'confirmed' => 'bg-info text-dark',
                                                        'scheduled' => 'bg-warning text-dark',
                                                        'cancelled' => 'bg-danger',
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
                                <h6 class="fw-bold mb-3"><i class="fa fa-chart-pie text-primary me-2"></i>Appointment Overview</h6>
                                <canvas id="appointmentChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="card shadow-sm border-0 mb-3">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-history text-primary me-2"></i>System Activity Log</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Time</th>
                                                <th>Action</th>
                                                <th>User</th>
                                                <th>Role</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($systemActivity)): ?>
                                            <tr><td colspan="4" class="text-center text-muted">No recent activity</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($systemActivity as $log): ?>
                                                <tr>
                                                    <td class="text-muted"><small><i class="fa fa-clock me-1"></i><?php echo date('M d, H:i', strtotime($log['created_at'])); ?></small></td>
                                                    <td><strong><?php echo htmlspecialchars($log['action']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($log['user_name']); ?></td>
                                                    <td>
                                                        <?php
                                                        $roleClass = match(strtolower($log['role'])) {
                                                            'admin' => 'bg-danger',
                                                            'doctor' => 'bg-info text-dark',
                                                            'patient' => 'bg-primary',
                                                            default => 'bg-secondary'
                                                        };
                                                        ?>
                                                        <span class="badge <?php echo $roleClass; ?>">
                                                            <?php echo ucfirst($log['role']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-bolt text-primary me-2"></i>Quick Actions</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="patients.php" class="btn btn-outline-primary"><i class="fa fa-user-plus me-2"></i>Add Patient</a>
                                    <a href="appointments.php" class="btn btn-outline-primary"><i class="fa fa-calendar-plus me-2"></i>Schedule Appointment</a>
                                    <a href="staff.php" class="btn btn-outline-primary"><i class="fa fa-user-md me-2"></i>Manage Staff</a>
                                    <a href="reports.php" class="btn btn-outline-primary"><i class="fa fa-chart-bar me-2"></i>Generate Report</a>
                                    <a href="inventory.php" class="btn btn-outline-primary"><i class="fa fa-pills me-2"></i>Manage Inventory</a>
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
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('appointmentChart').getContext('2d');
        const statuses = <?php echo json_encode(array_column($appointmentStats ?? [], 'status')); ?>;
        const counts = <?php echo json_encode(array_column($appointmentStats ?? [], 'count')); ?>;
        const colors = {
            'scheduled': '#f59e0b',
            'confirmed': '#2563eb',
            'completed': '#059669',
            'cancelled': '#e11d48',
            'no_show': '#64748b'
        };
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: statuses.map(s => s.charAt(0).toUpperCase() + s.slice(1)),
                datasets: [{
                    data: counts,
                    backgroundColor: statuses.map(s => colors[s] || '#6c757d'),
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { padding: 15, usePointStyle: true }
                    }
                }
            }
        });
    });
    </script>
    
<?php require_once '../includes/footer.php'; ?>


