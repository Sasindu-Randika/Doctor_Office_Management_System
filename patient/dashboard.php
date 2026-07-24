<?php
// patient/dashboard.php - Patient Dashboard
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['patient']);

$pageTitle = 'Patient Dashboard';

$db = getDBConnection();

// Get patient ID
$patientId = $_SESSION['patient_id'];

// Get dashboard data
try {
    // Get upcoming appointment
    $stmt = $db->prepare("
        SELECT a.*, u.full_name as doctor_name, d.specialization
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.id
        JOIN users u ON d.user_id = u.id
        WHERE a.patient_id = ? AND a.appointment_date >= CURDATE() AND a.status IN ('scheduled', 'confirmed')
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 1
    ");
    $stmt->execute([$patientId]);
    $upcomingAppointment = $stmt->fetch();
    
    // Count active prescriptions
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM prescriptions WHERE patient_id = ? AND status = 'active'");
    $stmt->execute([$patientId]);
    $activePrescriptions = $stmt->fetch()['total'];
    
    // Get recent activity
    $stmt = $db->prepare("
        SELECT 'appointment' as type, appointment_date as date, CONCAT('Visit with Dr. ', u.full_name) as details
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.id
        JOIN users u ON d.user_id = u.id
        WHERE a.patient_id = ? AND a.status = 'completed'
        UNION ALL
        SELECT 'prescription' as type, prescription_date as date, CONCAT('Rx ', medicines) as details
        FROM prescriptions
        WHERE patient_id = ? AND status = 'active'
        ORDER BY date DESC
        LIMIT 5
    ");
    $stmt->execute([$patientId, $patientId]);
    $recentActivity = $stmt->fetchAll();
    
    } catch (PDOException $e) {
        error_log("Failed to load patient dashboard data: " . $e->getMessage());
    }

require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php $currentFile = basename($_SERVER['PHP_SELF']); require_once '../includes/patient_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Patient Dashboard</span>
                    <span class="navbar-text">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
                </div>
            </nav>
            
            <?php require_once '../includes/alerts.php'; ?>
            
            <div class="container py-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-calendar-check fa-2x text-primary mb-2"></i>
                                <h6>Upcoming Appointment</h6>
                                <?php if ($upcomingAppointment): ?>
                                    <h5 class="fw-bold"><?php echo formatDate($upcomingAppointment['appointment_date']); ?></h5>
                                    <small class="text-muted"><?php echo date('g:i A', strtotime($upcomingAppointment['appointment_time'])); ?></small>
                                    <br><small class="text-muted">Dr. <?php echo htmlspecialchars($upcomingAppointment['doctor_name']); ?></small>
                                <?php else: ?>
                                    <h5 class="fw-bold text-muted">No upcoming appointments</h5>
                                    <a href="book_appointment.php" class="btn btn-primary btn-sm mt-2">Book Now</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-file-medical fa-2x text-primary mb-2"></i>
                                <h6>Active Prescriptions</h6>
                                <h3 class="fw-bold"><?php echo $activePrescriptions; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-0">
                            <div class="card-body">
                                <i class="fa fa-shield-alt fa-2x text-primary mb-2"></i>
                                <h6>Insurance Status</h6>
                                <h5 class="fw-bold text-success">Active</h5>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3"><i class="fa fa-history text-primary me-2"></i>Recent Activity</h6>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentActivity as $activity): ?>
                                    <tr>
                                        <td><?php echo formatDate($activity['date']); ?></td>
                                        <td>
                                            <?php if ($activity['type'] === 'appointment'): ?>
                                                <i class="fa fa-calendar-check text-primary"></i> Appointment
                                            <?php elseif ($activity['type'] === 'prescription'): ?>
                                                <i class="fa fa-file-medical text-info"></i> Prescription
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($activity['details']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage | Doctor's Office Management System</small>
            </footer>
        </main>
    </div>
    
<?php require_once '../includes/footer.php'; ?>


