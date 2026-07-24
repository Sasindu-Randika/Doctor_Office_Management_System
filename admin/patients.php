<?php
// admin/patients.php - Admin Patients Management
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setMessage('Invalid security token. Please try again.', 'error');
        redirectTo('admin/patients.php');
    }
    
    if ($action === 'add_patient') {
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $gender = sanitizeInput($_POST['gender'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $password = $_POST['password'] ?? '';
        $emergencyContact = sanitizeInput($_POST['emergency_contact'] ?? '');
        $emergencyPhone = sanitizeInput($_POST['emergency_phone'] ?? '');
        $insuranceProvider = sanitizeInput($_POST['insurance_provider'] ?? '');
        $insurancePolicy = sanitizeInput($_POST['insurance_policy'] ?? '');
        
        if (empty($fullName) || empty($email) || empty($phone) || empty($gender) || empty($dob) || empty($password)) {
            setMessage('All required fields must be filled.', 'error');
        } else {
            try {
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    setMessage('Email already exists.', 'error');
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("INSERT INTO users (full_name, email, password, phone, gender, date_of_birth, role) VALUES (?, ?, ?, ?, ?, ?, 'patient')");
                    $stmt->execute([$fullName, $email, $hashedPassword, $phone, $gender, $dob]);
                    
                    $userId = $db->lastInsertId();
                    
                    $stmt = $db->prepare("INSERT INTO patients (user_id, emergency_contact, emergency_phone, insurance_provider, insurance_policy_number) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$userId, $emergencyContact, $emergencyPhone, $insuranceProvider, $insurancePolicy]);
                    
                    setMessage('Patient added successfully!', 'success');
                }
            } catch (PDOException $e) {
                setMessage('Failed to add patient.', 'error');
            }
        }
        redirectTo('admin/patients.php');
    }
    
    if ($action === 'edit_patient') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $gender = sanitizeInput($_POST['gender'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $status = sanitizeInput($_POST['status'] ?? 'active');
        $emergencyContact = sanitizeInput($_POST['emergency_contact'] ?? '');
        $emergencyPhone = sanitizeInput($_POST['emergency_phone'] ?? '');
        $insuranceProvider = sanitizeInput($_POST['insurance_provider'] ?? '');
        $insurancePolicy = sanitizeInput($_POST['insurance_policy'] ?? '');
        
        if ($patientId > 0 && !empty($fullName) && !empty($email)) {
            try {
                // Get user_id from patient record
                $stmt = $db->prepare("SELECT user_id FROM patients WHERE id = ?");
                $stmt->execute([$patientId]);
                $patient = $stmt->fetch();
                $userId = $patient['user_id'];
                
                // Update user
                $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, gender = ?, date_of_birth = ?, status = ? WHERE id = ?");
                $stmt->execute([$fullName, $email, $phone, $gender, $dob, $status, $userId]);
                
                // Update patient
                $stmt = $db->prepare("UPDATE patients SET emergency_contact = ?, emergency_phone = ?, insurance_provider = ?, insurance_policy_number = ? WHERE id = ?");
                $stmt->execute([$emergencyContact, $emergencyPhone, $insuranceProvider, $insurancePolicy, $patientId]);
                
                setMessage('Patient updated successfully!', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to update patient.', 'error');
            }
        }
        redirectTo('admin/patients.php');
    }
    
    if ($action === 'delete_patient') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        if ($patientId > 0) {
            try {
                $stmt = $db->prepare("SELECT user_id FROM patients WHERE id = ?");
                $stmt->execute([$patientId]);
                $patient = $stmt->fetch();
                if ($patient) {
                    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$patient['user_id']]);
                    setMessage('Patient deleted successfully!', 'success');
                }
            } catch (PDOException $e) {
                setMessage('Failed to delete patient.', 'error');
            }
        }
        redirectTo('admin/patients.php');
    }
    
    if ($action === 'promote_to_doctor') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $specialization = sanitizeInput($_POST['specialization'] ?? '');
        $licenseNumber = sanitizeInput($_POST['license_number'] ?? '');
        $experienceYears = (int)($_POST['experience_years'] ?? 0);
        $consultationFee = (float)($_POST['consultation_fee'] ?? 0);
        
        if ($userId > 0 && !empty($specialization)) {
            try {
                $db->beginTransaction();
                
                // Update user role to doctor
                $stmt = $db->prepare("UPDATE users SET role = 'doctor' WHERE id = ?");
                $stmt->execute([$userId]);
                
                // Insert into doctors table
                $stmt = $db->prepare("INSERT INTO doctors (user_id, specialization, license_number, experience_years, consultation_fee) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $specialization, $licenseNumber, $experienceYears, $consultationFee]);
                
                $db->commit();
                setMessage('Patient successfully promoted to Doctor!', 'success');
            } catch (PDOException $e) {
                $db->rollBack();
                setMessage('Failed to promote to doctor: ' . $e->getMessage(), 'error');
            }
        } else {
            setMessage('Invalid details for promotion.', 'error');
        }
        redirectTo('admin/patients.php');
    }
    
    if ($action === 'toggle_status') {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $newStatus = sanitizeInput($_POST['new_status'] ?? 'active');
        if ($patientId > 0) {
            try {
                $stmt = $db->prepare("SELECT user_id FROM patients WHERE id = ?");
                $stmt->execute([$patientId]);
                $patient = $stmt->fetch();
                if ($patient) {
                    $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $stmt->execute([$newStatus, $patient['user_id']]);
                    echo json_encode(['success' => true]);
                    exit;
                }
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'error' => 'Database error']);
                exit;
            }
        }
        echo json_encode(['success' => false]);
        exit;
    }
}

// Get patients with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$statusFilter = sanitizeInput($_GET['status'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

$conditions = [];
if (!empty($search)) {
    $conditions[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}
if (!empty($statusFilter)) {
    $conditions[] = "u.status = ?";
    $params[] = $statusFilter;
}
if (!empty($conditions)) {
    $whereClause = "WHERE " . implode(" AND ", $conditions);
}

// Get total count
$countSql = "SELECT COUNT(*) as total FROM patients p JOIN users u ON p.user_id = u.id $whereClause";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get patients
$sql = "
    SELECT p.id, p.emergency_contact, p.emergency_phone, p.insurance_provider, p.insurance_policy_number,
           u.id as user_id, u.full_name, u.email, u.phone, u.gender, u.date_of_birth, u.status, u.created_at
    FROM patients p
    JOIN users u ON p.user_id = u.id
    $whereClause
    ORDER BY u.created_at DESC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

// Fetch specializations for promotion modal
$stmt = $db->query("SELECT * FROM specializations ORDER BY name ASC");
$dbSpecializations = $stmt->fetchAll();

$pageTitle = 'Admin - Patients';
require_once '../includes/header.php';
?>
    <div class="d-flex">
        <?php require_once '../includes/admin_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">Patients Management</span>
                    <span class="navbar-text">Total: <?php echo $totalRecords; ?> patients</span>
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
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h5 class="fw-bold mb-0">Patient List</h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success" onclick="exportCSV()"><i class="fa fa-download me-1"></i> Export CSV</button>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPatientModal"><i class="fa fa-user-plus me-1"></i> Add Patient</button>
                    </div>
                </div>
                
                <form method="GET" class="row g-2 mb-3">
                    <div class="col-md-5">
                        <input type="text" class="form-control" name="search" placeholder="Search by name, email, or phone..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fa fa-search me-1"></i> Filter</button>
                    </div>
                    <div class="col-md-2">
                        <a href="patients.php" class="btn btn-outline-secondary w-100"><i class="fa fa-undo me-1"></i> Reset</a>
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="patientsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Gender</th>
                                        <th>Phone</th>
                                        <th>Status</th>
                                        <th>Registered</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $counter = $pagination['offset'] + 1; ?>
                                    <?php foreach ($patients as $patient): ?>
                                    <tr id="patient-row-<?php echo $patient['id']; ?>">
                                        <td><?php echo $counter++; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($patient['full_name']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['gender'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($patient['phone'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge <?php echo $patient['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?> status-badge">
                                                <?php echo ucfirst($patient['status']); ?>
                                            </span>
                                        </td>
                                        <td><small><?php echo formatDate($patient['created_at']); ?></small></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-primary" onclick="promoteToDoctor(<?php echo $patient['user_id']; ?>, '<?php echo addslashes(htmlspecialchars($patient['full_name'])); ?>')" title="Promote to Doctor"><i class="fa fa-user-md"></i></button>
                                                <button type="button" class="btn btn-info" onclick="viewPatient(<?php echo $patient['id']; ?>)" title="View"><i class="fa fa-eye"></i></button>
                                                <button type="button" class="btn btn-warning" onclick="editPatient(<?php echo $patient['id']; ?>)" title="Edit"><i class="fa fa-edit"></i></button>
                                                <button type="button" class="btn btn-<?php echo $patient['status'] === 'active' ? 'secondary' : 'success'; ?>" onclick="toggleStatus(<?php echo $patient['id']; ?>, '<?php echo $patient['status'] === 'active' ? 'inactive' : 'active'; ?>')" title="<?php echo $patient['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                                    <i class="fa <?php echo $patient['status'] === 'active' ? 'fa-ban' : 'fa-check'; ?>"></i>
                                                </button>
                                                <button type="button" class="btn btn-danger" onclick="deletePatient(<?php echo $patient['id']; ?>)" title="Delete"><i class="fa fa-trash"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($patients)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">No patients found</td>
                                    </tr>
                                    <?php endif; ?>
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
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                
                <!-- Add Patient Modal -->
                <div class="modal fade" id="addPatientModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="fa fa-user-plus me-2"></i>Add New Patient</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_patient">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="full_name" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                                <input type="email" class="form-control" name="email" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Phone <span class="text-danger">*</span></label>
                                                <input type="tel" class="form-control" name="phone" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Gender <span class="text-danger">*</span></label>
                                                <select class="form-select" name="gender" required>
                                                    <option value="">Select Gender</option>
                                                    <option value="Male">Male</option>
                                                    <option value="Female">Female</option>
                                                    <option value="Other">Other</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                                <input type="date" class="form-control" name="dob" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                                <input type="password" class="form-control" name="password" required minlength="6">
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <h6 class="fw-bold">Additional Information</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Emergency Contact</label>
                                                <input type="text" class="form-control" name="emergency_contact">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Emergency Phone</label>
                                                <input type="tel" class="form-control" name="emergency_phone">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Insurance Provider</label>
                                                <input type="text" class="form-control" name="insurance_provider">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Insurance Policy #</label>
                                                <input type="text" class="form-control" name="insurance_policy">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i> Save Patient</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- View Patient Modal -->
                <div class="modal fade" id="viewPatientModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="fa fa-user me-2"></i>Patient Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" id="viewPatientContent">
                                <div class="text-center py-4">
                                    <div class="spinner-border text-primary" role="status"></div>
                                    <p class="mt-2">Loading patient details...</p>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Patient Modal -->
                <div class="modal fade" id="editPatientModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="fa fa-edit me-2"></i>Edit Patient</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" id="editPatientContent">
                                <div class="text-center py-4">
                                    <div class="spinner-border text-primary" role="status"></div>
                                    <p class="mt-2">Loading patient data...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Promote to Doctor Modal -->
                <div class="modal fade" id="promoteDoctorModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-primary text-white">
                                <h5 class="modal-title"><i class="fa fa-user-md me-2"></i>Promote to Doctor</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="promote_to_doctor">
                                <input type="hidden" name="user_id" id="promote_user_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="alert alert-info">
                                        <i class="fa fa-info-circle me-2"></i> You are promoting <strong id="promote_patient_name"></strong> to a Doctor. They will log in as a Doctor going forward.
                                    </div>
                                    <div class="mb-3">
                                        <label for="specialization" class="form-label">Specialization <span class="text-danger">*</span></label>
                                        <select class="form-select" id="specialization" name="specialization" required onchange="updatePromoteFee()">
                                            <option value="">Select Specialization</option>
                                            <?php foreach ($dbSpecializations as $spec): ?>
                                                <option value="<?php echo htmlspecialchars($spec['name']); ?>" data-fee="<?php echo $spec['base_fee']; ?>"><?php echo htmlspecialchars($spec['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="license_number" class="form-label">License Number</label>
                                        <input type="text" class="form-control" id="license_number" name="license_number">
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="experience_years" class="form-label">Experience (Years)</label>
                                            <input type="number" class="form-control" id="experience_years" name="experience_years" min="0" value="0">
                                        </div>
                                        <div class="col-md-6">
                                            <label for="consultation_fee" class="form-label">Consultation Fee (Rs.)</label>
                                            <input type="number" class="form-control" id="consultation_fee" name="consultation_fee" step="0.01" min="0" value="0.00" oninput="updatePromoteTotal()">
                                            <small class="text-muted d-block mt-1">Total Patient Fee: <strong id="promote_total_fee">Rs. 0.00</strong> (Includes Rs. <?php echo MEDICAL_CENTER_FEE; ?> clinic fee)</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer px-0 pb-0 mx-3 mb-3">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-arrow-up me-1"></i> Promote to Doctor</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <footer class="bg-primary text-white text-center py-3 mt-4">
                <small>&copy; 2025 DocManage | Doctor's Office Management System</small>
            </footer>
        </main>
    </div>
    
    <script>
        const medicalCenterFee = <?php echo MEDICAL_CENTER_FEE; ?>;

        function updatePromoteFee() {
            const select = document.getElementById('specialization');
            const feeInput = document.getElementById('consultation_fee');
            
            if (select.selectedIndex > 0) {
                const fee = select.options[select.selectedIndex].getAttribute('data-fee');
                feeInput.value = fee;
            }
            updatePromoteTotal();
        }
        
        function updatePromoteTotal() {
            const feeInput = document.getElementById('consultation_fee');
            const display = document.getElementById('promote_total_fee');
            
            const doctorFee = parseFloat(feeInput.value) || 0;
            const total = doctorFee + medicalCenterFee;
            display.textContent = 'Rs. ' + total.toFixed(2);
        }

        // Promote to Doctor
        function promoteToDoctor(userId, patientName) {
            document.getElementById('promote_user_id').value = userId;
            document.getElementById('promote_patient_name').innerText = patientName;
            
            // Clear fields
            document.getElementById('specialization').selectedIndex = 0;
            document.getElementById('license_number').value = '';
            document.getElementById('experience_years').value = '0';
            document.getElementById('consultation_fee').value = '0.00';
            updatePromoteTotal();
            
            const modalEl = document.getElementById('promoteDoctorModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }

        // View patient
        function viewPatient(patientId) {
            const modalEl = document.getElementById('viewPatientModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            document.getElementById('viewPatientContent').innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Loading patient details...</p>
                </div>
            `;
            modal.show();
            
            fetch('../api/admin_actions.php?action=get_patient&id=' + patientId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const p = data.patient;
                        document.getElementById('viewPatientContent').innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-sm table-borderless">
                                        <tr><th class="text-muted">Full Name</th><td><strong>${escapeHtml(p.full_name)}</strong></td></tr>
                                        <tr><th class="text-muted">Email</th><td>${escapeHtml(p.email)}</td></tr>
                                        <tr><th class="text-muted">Phone</th><td>${escapeHtml(p.phone || '-')}</td></tr>
                                        <tr><th class="text-muted">Gender</th><td>${escapeHtml(p.gender || '-')}</td></tr>
                                        <tr><th class="text-muted">Date of Birth</th><td>${p.date_of_birth || '-'}</td></tr>
                                        <tr><th class="text-muted">Status</th><td><span class="badge ${p.status === 'active' ? 'bg-success' : 'bg-secondary'}">${ucfirst(p.status)}</span></td></tr>
                                        <tr><th class="text-muted">Registered</th><td>${p.created_at || '-'}</td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-sm table-borderless">
                                        <tr><th class="text-muted">Emergency Contact</th><td>${escapeHtml(p.emergency_contact || '-')}</td></tr>
                                        <tr><th class="text-muted">Emergency Phone</th><td>${escapeHtml(p.emergency_phone || '-')}</td></tr>
                                        <tr><th class="text-muted">Insurance Provider</th><td>${escapeHtml(p.insurance_provider || '-')}</td></tr>
                                        <tr><th class="text-muted">Insurance Policy</th><td>${escapeHtml(p.insurance_policy_number || '-')}</td></tr>
                                    </table>
                                </div>
                            </div>
                        `;
                    } else {
                        document.getElementById('viewPatientContent').innerHTML = `<div class="alert alert-danger">Failed to load patient details.</div>`;
                    }
                })
                .catch(() => {
                    document.getElementById('viewPatientContent').innerHTML = `<div class="alert alert-danger">Error loading patient details.</div>`;
                });
        }
        
        // Edit patient
        function editPatient(patientId) {
            const modalEl = document.getElementById('editPatientModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            document.getElementById('editPatientContent').innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Loading patient data...</p>
                </div>
            `;
            modal.show();
            
            fetch('../api/admin_actions.php?action=get_patient&id=' + patientId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const p = data.patient;
                        document.getElementById('editPatientContent').innerHTML = `
                            <form method="POST" id="editPatientForm">
                                <input type="hidden" name="action" value="edit_patient">
                                <input type="hidden" name="patient_id" value="${p.id}">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="full_name" value="${escapeHtml(p.full_name)}" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Email <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control" name="email" value="${escapeHtml(p.email)}" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                                            <input type="tel" class="form-control" name="phone" value="${escapeHtml(p.phone || '')}" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Gender</label>
                                            <select class="form-select" name="gender">
                                                <option value="Male" ${p.gender === 'Male' ? 'selected' : ''}>Male</option>
                                                <option value="Female" ${p.gender === 'Female' ? 'selected' : ''}>Female</option>
                                                <option value="Other" ${p.gender === 'Other' ? 'selected' : ''}>Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Date of Birth</label>
                                            <input type="date" class="form-control" name="dob" value="${p.date_of_birth || ''}">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select class="form-select" name="status">
                                                <option value="active" ${p.status === 'active' ? 'selected' : ''}>Active</option>
                                                <option value="inactive" ${p.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                                <h6 class="fw-bold">Additional Information</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Emergency Contact</label>
                                            <input type="text" class="form-control" name="emergency_contact" value="${escapeHtml(p.emergency_contact || '')}">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Emergency Phone</label>
                                            <input type="tel" class="form-control" name="emergency_phone" value="${escapeHtml(p.emergency_phone || '')}">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Insurance Provider</label>
                                            <input type="text" class="form-control" name="insurance_provider" value="${escapeHtml(p.insurance_provider || '')}">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Insurance Policy #</label>
                                            <input type="text" class="form-control" name="insurance_policy" value="${escapeHtml(p.insurance_policy_number || '')}">
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer px-0 pb-0">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i> Update Patient</button>
                                </div>
                            </form>
                        `;
                    } else {
                        document.getElementById('editPatientContent').innerHTML = `<div class="alert alert-danger">Failed to load patient data.</div>`;
                    }
                })
                .catch(() => {
                    document.getElementById('editPatientContent').innerHTML = `<div class="alert alert-danger">Error loading patient data.</div>`;
                });
        }
        
        // Delete patient
        function deletePatient(patientId) {
            if (confirm('Are you sure you want to delete this patient? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_patient">
                    <input type="hidden" name="patient_id" value="${patientId}">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Toggle status via AJAX
        function toggleStatus(patientId, newStatus) {
            const action = newStatus === 'active' ? 'activate' : 'deactivate';
            if (confirm('Are you sure you want to ' + action + ' this patient?')) {
                const formData = new FormData();
                formData.append('action', 'toggle_status');
                formData.append('patient_id', patientId);
                formData.append('new_status', newStatus);
                formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
                
                fetch('patients.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Failed to update status.');
                    }
                })
                .catch(() => alert('Error updating status.'));
            }
        }
        
        // Export to CSV
        function exportCSV() {
            const table = document.getElementById('patientsTable');
            let csv = [];
            const rows = table.querySelectorAll('tr');
            for (let i = 0; i < rows.length; i++) {
                const cells = rows[i].querySelectorAll('td, th');
                // Skip the Actions column (last column) and # column
                const row = [];
                for (let j = 0; j < cells.length - 1; j++) {
                    if (i > 0 && j === 0) continue; // Skip # for data rows
                    let text = cells[j].innerText.replace(/"/g, '""');
                    row.push('"' + text + '"');
                }
                if (row.length > 0) csv.push(row.join(','));
            }
            const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'patients_export.csv';
            a.click();
            window.URL.revokeObjectURL(url);
        }
        
        // Helper functions
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function ucfirst(str) {
            return str.charAt(0).toUpperCase() + str.slice(1);
        }
    </script>
<?php require_once '../includes/footer.php'; ?>