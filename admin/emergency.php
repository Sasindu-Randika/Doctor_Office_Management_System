<?php
// admin/emergency.php - Admin Emergency Management
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_emergency') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $emergencyType = sanitizeInput($_POST['emergency_type'] ?? '');
        $severity = sanitizeInput($_POST['severity'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        
        if (empty($emergencyType) || empty($severity) || empty($description)) {
            setMessage('All fields except Patient and Doctor are required.', 'error');
        } else {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare("INSERT INTO emergency_cases (patient_id, doctor_id, emergency_type, severity, description) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$patientId ?: null, $doctorId ?: null, $emergencyType, $severity, $description]);
                
                $msg = 'Emergency case added successfully!';
                
                // Simulated SMS Notification if Doctor is assigned
                if ($doctorId > 0) {
                    $dStmt = $db->prepare("SELECT user_id FROM doctors WHERE id = ?");
                    $dStmt->execute([$doctorId]);
                    $docUserId = $dStmt->fetchColumn();
                    if ($docUserId) {
                        $notifMsg = "URGENT: A new " . strtoupper($severity) . " emergency case ({$emergencyType}) has been assigned to you. Please head to the ER immediately.";
                        $nStmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, status, sent_at) VALUES (?, 'CRITICAL: Emergency Assignment', ?, 'sms', 'sent', NOW())");
                        $nStmt->execute([$docUserId, $notifMsg]);
                        $msg .= ' Simulated SMS dispatched to Doctor.';
                    }
                }
                
                $db->commit();
                setMessage($msg, 'success');
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                setMessage('Failed to add emergency case.', 'error');
            }
        }
        redirectTo('admin/emergency.php');
    }
    
    if ($action === 'resolve_emergency') {
        $emergencyId = (int)($_POST['emergency_id'] ?? 0);
        $returnUrl = $_POST['return_url'] ?? 'admin/emergency.php';
        
        if ($emergencyId > 0) {
            try {
                $stmt = $db->prepare("UPDATE emergency_cases SET status = 'resolved', resolved_at = NOW() WHERE id = ?");
                $stmt->execute([$emergencyId]);
                setMessage('Emergency case resolved successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to resolve emergency case.', 'error');
            }
        }
        
        if (strpos($returnUrl, 'doctor/') !== false) {
            redirectTo($returnUrl);
        } else {
            redirectTo('admin/emergency.php');
        }
    }
    
    if ($action === 'assign_doctor') {
        $emergencyId = (int)($_POST['emergency_id'] ?? 0);
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        
        if ($emergencyId > 0 && $doctorId > 0) {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare("UPDATE emergency_cases SET doctor_id = ? WHERE id = ?");
                $stmt->execute([$doctorId, $emergencyId]);
                
                // Get Doctor User ID
                $dStmt = $db->prepare("SELECT user_id FROM doctors WHERE id = ?");
                $dStmt->execute([$doctorId]);
                $docUserId = $dStmt->fetchColumn();
                
                if ($docUserId) {
                    $notifMsg = "URGENT: An active emergency case has been assigned to you. Please log in immediately or proceed to the ER.";
                    $nStmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, status, sent_at) VALUES (?, 'CRITICAL: Emergency Assignment', ?, 'sms', 'sent', NOW())");
                    $nStmt->execute([$docUserId, $notifMsg]);
                }
                
                $db->commit();
                setMessage('Doctor assigned & Simulated SMS dispatched successfully!', 'success');
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                setMessage('Failed to assign doctor.', 'error');
            }
        }
        redirectTo('admin/emergency.php');
    }
}

// Get emergency cases with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR ec.emergency_type LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm];
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM emergency_cases ec
    LEFT JOIN patients p ON ec.patient_id = p.id
    LEFT JOIN users u ON p.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get emergency cases
$sql = "
    SELECT ec.*, u.full_name as patient_name, u.phone as patient_phone,
           du.full_name as doctor_name, d.specialization
    FROM emergency_cases ec
    LEFT JOIN patients p ON ec.patient_id = p.id
    LEFT JOIN users u ON p.user_id = u.id
    LEFT JOIN doctors d ON ec.doctor_id = d.id
    LEFT JOIN users du ON d.user_id = du.id
    $whereClause
    ORDER BY ec.created_at DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$emergencyCases = $stmt->fetchAll();

// Get patients and doctors for dropdowns
$stmt = $db->query("SELECT p.id, u.full_name FROM patients p JOIN users u ON p.user_id = u.id ORDER BY u.full_name");
$patients = $stmt->fetchAll();

$stmt = $db->query("SELECT d.id, u.full_name, d.specialization FROM doctors d JOIN users u ON d.user_id = u.id ORDER BY u.full_name");
$doctors = $stmt->fetchAll();

// Get emergency statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM emergency_cases WHERE status = 'active'");
$activeEmergencies = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM emergency_cases WHERE DATE(created_at) = CURDATE()");
$todayEmergencies = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM emergency_cases WHERE severity = 'critical' AND status = 'active'");
$criticalEmergencies = $stmt->fetch()['total'];
?>
<?php
$pageTitle = 'Admin - Emergency Management';
require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Emergency Management</span>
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
                <!-- Emergency Statistics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-danger">
                            <div class="card-body">
                                <i class="fa fa-exclamation-triangle fa-2x text-danger mb-2"></i>
                                <h6>Active Emergencies</h6>
                                <h3 class="fw-bold text-danger"><?php echo $activeEmergencies; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-warning">
                            <div class="card-body">
                                <i class="fa fa-calendar-day fa-2x text-warning mb-2"></i>
                                <h6>Today's Emergencies</h6>
                                <h3 class="fw-bold text-warning"><?php echo $todayEmergencies; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center shadow-sm border-danger">
                            <div class="card-body">
                                <i class="fa fa-heartbeat fa-2x text-danger mb-2"></i>
                                <h6>Critical Cases</h6>
                                <h3 class="fw-bold text-danger"><?php echo $criticalEmergencies; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Critical Emergency Alert -->
                <?php if ($criticalEmergencies > 0): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-3">
                    <h6 class="alert-heading"><i class="fa fa-exclamation-triangle me-2"></i>Critical Emergency Alert!</h6>
                    <p class="mb-0">There are <?php echo $criticalEmergencies; ?> critical emergency cases requiring immediate attention.</p>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Emergency Cases</h5>
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#addEmergencyModal"><i class="fa fa-plus me-1"></i> Add Emergency</button>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by patient or emergency type..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Patient</th>
                                        <th>Emergency Type</th>
                                        <th>Severity</th>
                                        <th>Doctor</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($emergencyCases as $case): ?>
                                    <tr class="<?php echo $case['severity'] === 'critical' ? 'table-danger' : ($case['severity'] === 'high' ? 'table-warning' : ''); ?>">
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($case['patient_name'] ?? 'Unknown Patient (Walk-in)'); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($case['patient_phone'] ?? 'Unregistered'); ?></small>
                                            </div>
                                        </td>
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
                                        <td>
                                            <?php if ($case['doctor_name']): ?>
                                                <?php echo htmlspecialchars($case['doctor_name']); ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($case['specialization']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">Not assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $statusClass = match($case['status']) {
                                                'active' => 'bg-danger',
                                                'resolved' => 'bg-success',
                                                'transferred' => 'bg-info',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($case['status']); ?></span>
                                        </td>
                                        <td><?php echo formatDateTime($case['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewEmergency(this)"
                                                data-patient="<?php echo htmlspecialchars($case['patient_name'] ?? 'Unknown Patient (Walk-in)'); ?>"
                                                data-phone="<?php echo htmlspecialchars($case['patient_phone'] ?? 'Unregistered'); ?>"
                                                data-type="<?php echo htmlspecialchars($case['emergency_type']); ?>"
                                                data-severity="<?php echo ucfirst($case['severity']); ?>"
                                                data-doctor="<?php echo htmlspecialchars($case['doctor_name'] ?? 'Not assigned'); ?>"
                                                data-status="<?php echo ucfirst($case['status']); ?>"
                                                data-time="<?php echo formatDateTime($case['created_at']); ?>"
                                                data-desc="<?php echo htmlspecialchars($case['description']); ?>"
                                                title="View Details"><i class="fa fa-eye"></i></button>
                                                
                                            <?php if ($case['status'] === 'active'): ?>
                                                <button class="btn btn-sm btn-success" onclick="resolveEmergency(<?php echo $case['id']; ?>)" title="Resolve"><i class="fa fa-check"></i></button>
                                                <button class="btn btn-sm btn-warning" onclick="assignDoctor(this)"
                                                    data-id="<?php echo $case['id']; ?>"
                                                    data-doctor="<?php echo $case['doctor_id']; ?>"
                                                    title="Assign Doctor"><i class="fa fa-user-md"></i></button>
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
                
                <!-- Add Emergency Modal -->
                <div class="modal fade" id="addEmergencyModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title">Add Emergency Case</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_emergency">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="patient_id" class="form-label">Patient (Optional)</label>
                                        <select class="form-select" id="patient_id" name="patient_id">
                                            <option value="">Unknown / Walk-in</option>
                                            <?php foreach ($patients as $patient): ?>
                                                <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="doctor_id" class="form-label">Assign Doctor (Optional)</label>
                                        <select class="form-select" id="doctor_id" name="doctor_id">
                                            <option value="">Select Doctor</option>
                                            <?php foreach ($doctors as $doctor): ?>
                                                <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name'] . ' - ' . $doctor['specialization']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="emergency_type" class="form-label">Emergency Type</label>
                                        <input type="text" class="form-control" id="emergency_type" name="emergency_type" placeholder="e.g., Heart Attack, Accident, etc." required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="severity" class="form-label">Severity</label>
                                        <select class="form-select" id="severity" name="severity" required>
                                            <option value="">Select Severity</option>
                                            <option value="critical">Critical</option>
                                            <option value="high">High</option>
                                            <option value="medium">Medium</option>
                                            <option value="low">Low</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Detailed description of the emergency" required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-danger">Add Emergency</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Assign Doctor Modal -->
                <div class="modal fade" id="assignDoctorModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-warning">
                                <h5 class="modal-title">Assign Doctor to Emergency</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="assign_doctor">
                                <input type="hidden" name="emergency_id" id="assign_emergency_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label for="assign_doctor_id" class="form-label">Select Doctor</label>
                                        <select class="form-select" id="assign_doctor_id" name="doctor_id" required>
                                            <option value="">Choose a Doctor...</option>
                                            <?php foreach ($doctors as $doctor): ?>
                                                <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name'] . ' - ' . $doctor['specialization']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-warning">Assign Doctor</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- View Emergency Modal -->
                <div class="modal fade" id="viewEmergencyModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title">Emergency Case Details</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <h6 class="text-muted border-bottom pb-2">Patient Information</h6>
                                        <p><strong>Name:</strong> <span id="view_patient"></span></p>
                                        <p><strong>Phone:</strong> <span id="view_phone"></span></p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="text-muted border-bottom pb-2">Emergency Details</h6>
                                        <p><strong>Type:</strong> <span id="view_type"></span></p>
                                        <p><strong>Severity:</strong> <span id="view_severity"></span></p>
                                        <p><strong>Time:</strong> <span id="view_time"></span></p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="text-muted border-bottom pb-2">Status & Assignment</h6>
                                        <p><strong>Status:</strong> <span id="view_status"></span></p>
                                        <p><strong>Doctor:</strong> <span id="view_doctor"></span></p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="text-muted border-bottom pb-2">Description</h6>
                                        <p id="view_desc" class="bg-light p-2 rounded"></p>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
    <script>
        function viewEmergency(btn) {
            document.getElementById('view_patient').textContent = btn.dataset.patient;
            document.getElementById('view_phone').textContent = btn.dataset.phone;
            document.getElementById('view_type').textContent = btn.dataset.type;
            document.getElementById('view_severity').innerHTML = '<span class="badge bg-secondary">' + btn.dataset.severity + '</span>';
            document.getElementById('view_doctor').textContent = btn.dataset.doctor;
            document.getElementById('view_status').innerHTML = '<span class="badge bg-secondary">' + btn.dataset.status + '</span>';
            document.getElementById('view_time').textContent = btn.dataset.time;
            document.getElementById('view_desc').textContent = btn.dataset.desc;
            
            new bootstrap.Modal(document.getElementById('viewEmergencyModal')).show();
        }
        
        function resolveEmergency(emergencyId) {
            if (confirm('Are you sure you want to mark this emergency as resolved?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="resolve_emergency">
                    <input type="hidden" name="emergency_id" value="${emergencyId}">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function assignDoctor(btn) {
            document.getElementById('assign_emergency_id').value = btn.dataset.id;
            document.getElementById('assign_doctor_id').value = btn.dataset.doctor || '';
            
            new bootstrap.Modal(document.getElementById('assignDoctorModal')).show();
        }
    </script>
<?php require_once '../includes/footer.php'; ?>
