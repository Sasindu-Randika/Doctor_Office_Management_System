<?php
// admin/staff.php - Admin Staff Management
require_once '../config.php';
require_once '../includes/init.php';
requireRole(['admin']);

$db = getDBConnection();
$message = getMessage();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_doctor') {
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $gender = sanitizeInput($_POST['gender'] ?? '');
        $dob = $_POST['dob'] ?? '';
        $password = $_POST['password'] ?? '';
        $specialization = sanitizeInput($_POST['specialization'] ?? '');
        $licenseNumber = sanitizeInput($_POST['license_number'] ?? '');
        $experienceYears = (int)($_POST['experience_years'] ?? 0);
        $consultationFee = (float)($_POST['consultation_fee'] ?? 0);
        
        if (empty($fullName) || empty($email) || empty($phone) || empty($gender) || empty($dob) || empty($password) || empty($specialization)) {
            setMessage('All required fields must be filled.', 'error');
        } else {
            try {
                // Check if email exists
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    setMessage('Email already exists.', 'error');
                } else {
                    // Insert user
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("INSERT INTO users (full_name, email, password, phone, gender, date_of_birth, role) VALUES (?, ?, ?, ?, ?, ?, 'doctor')");
                    $stmt->execute([$fullName, $email, $hashedPassword, $phone, $gender, $dob]);
                    
                    $userId = $db->lastInsertId();
                    
                    // Insert doctor record
                    $stmt = $db->prepare("INSERT INTO doctors (user_id, specialization, license_number, experience_years, consultation_fee) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$userId, $specialization, $licenseNumber, $experienceYears, $consultationFee]);
                    $doctorId = $db->lastInsertId();
                    
                    // Insert default schedule (Mon-Fri 09:00 - 17:00, Sat-Sun unavailable)
                    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                    $schedStmt = $db->prepare("INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, is_available) VALUES (?, ?, '09:00:00', '17:00:00', ?)");
                    foreach ($days as $day) {
                        $isAvailable = in_array($day, ['Saturday', 'Sunday']) ? 0 : 1;
                        $schedStmt->execute([$doctorId, $day, $isAvailable]);
                    }
                    
                    setMessage('Doctor added successfully!', 'success');
                }
            } catch (PDOException $e) {
                setMessage('Failed to add doctor.', 'error');
            }
        }
        redirectTo('admin/staff.php');
    }
    
    if ($action === 'update_doctor') {
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $specialization = sanitizeInput($_POST['specialization'] ?? '');
        $licenseNumber = sanitizeInput($_POST['license_number'] ?? '');
        $experienceYears = (int)($_POST['experience_years'] ?? 0);
        $consultationFee = (float)($_POST['consultation_fee'] ?? 0);
        
        if ($doctorId > 0 && $userId > 0 && !empty($fullName) && !empty($specialization)) {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
                $stmt->execute([$fullName, $phone, $userId]);
                
                $stmt = $db->prepare("UPDATE doctors SET specialization = ?, license_number = ?, experience_years = ?, consultation_fee = ? WHERE id = ?");
                $stmt->execute([$specialization, $licenseNumber, $experienceYears, $consultationFee, $doctorId]);
                
                $db->commit();
                setMessage('Doctor updated successfully!', 'success');
            } catch (PDOException $e) {
                $db->rollBack();
                setMessage('Failed to update doctor.', 'error');
            }
        }
        redirectTo('admin/staff.php');
    }
    
    if ($action === 'toggle_status') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $currentStatus = sanitizeInput($_POST['current_status'] ?? '');
        $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';
        
        if ($userId > 0) {
            try {
                $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$newStatus, $userId]);
                setMessage("Doctor status changed to {$newStatus}.", 'success');
            } catch (PDOException $e) {
                setMessage('Failed to change status.', 'error');
            }
        }
        redirectTo('admin/staff.php');
    }
    if ($action === 'add_specialization') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $baseFee = (float)($_POST['base_fee'] ?? 0);
        if ($name && $baseFee >= 0) {
            try {
                $stmt = $db->prepare("INSERT INTO specializations (name, base_fee) VALUES (?, ?)");
                $stmt->execute([$name, $baseFee]);
                setMessage('Specialization added successfully', 'success');
            } catch (PDOException $e) {
                setMessage('Failed to add specialization. It may already exist.', 'error');
            }
        } else {
            setMessage('Invalid specialization details', 'error');
        }
        redirectTo('admin/staff.php');
    }
    
    if ($action === 'delete_specialization') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $db->prepare("DELETE FROM specializations WHERE id = ?");
            $stmt->execute([$id]);
            setMessage('Specialization deleted successfully', 'success');
        } catch (PDOException $e) {
            setMessage('Failed to delete specialization.', 'error');
        }
        redirectTo('admin/staff.php');
    }
}

// Get staff with pagination
$page = (int)($_GET['page'] ?? 1);
$search = sanitizeInput($_GET['search'] ?? '');
$recordsPerPage = 10;

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE u.full_name LIKE ? OR u.email LIKE ? OR d.specialization LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Get total count
$countSql = "
    SELECT COUNT(*) as total 
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalRecords = $stmt->fetch()['total'];

$pagination = getPagination($totalRecords, $recordsPerPage, $page);

// Get doctors
$sql = "
    SELECT d.*, u.full_name, u.email, u.phone, u.gender, u.date_of_birth, u.status
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    $whereClause
    ORDER BY u.full_name ASC
    LIMIT {$pagination['offset']}, $recordsPerPage
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll();

// Get Specializations from DB
$stmt = $db->query("SELECT * FROM specializations ORDER BY name ASC");
$dbSpecializations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Staff & Roles | DocManage</title>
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
                <li><a href="reports.php" class="nav-link"><i class="fa fa-chart-bar me-2"></i>Reports</a></li>
                <li><a href="prescriptions.php" class="nav-link"><i class="fa fa-file-medical me-2"></i>Prescriptions</a></li>
                <li><a href="staff.php" class="nav-link active"><i class="fa fa-user-md me-2"></i>Staff & Roles</a></li>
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
                    <span class="navbar-brand fw-bold">Staff & Roles Management</span>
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
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold">Doctor Staff</h5>
                    <div>
                        <button class="btn btn-outline-secondary me-2" data-bs-toggle="modal" data-bs-target="#manageSpecializationsModal"><i class="fa fa-stethoscope me-1"></i> Manage Specializations</button>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDoctorModal"><i class="fa fa-user-plus me-1"></i> Add Doctor</button>
                    </div>
                </div>
                
                <form method="GET" class="row mb-2">
                    <div class="col-md-4 ms-auto">
                        <input type="text" class="form-control" name="search" placeholder="Search by name, email, or specialization..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
                
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Specialization</th>
                                        <th>Experience</th>
                                        <th>Fee</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($doctors as $doctor): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($doctor['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($doctor['email']); ?></td>
                                        <td><?php echo htmlspecialchars($doctor['specialization']); ?></td>
                                        <td><?php echo $doctor['experience_years']; ?> years</td>
                                        <td>$<?php echo number_format($doctor['consultation_fee'], 2); ?></td>
                                        <td>
                                            <span class="badge <?php echo $doctor['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                                <?php echo ucfirst($doctor['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick='viewDoctor(<?php echo htmlspecialchars(json_encode($doctor), ENT_QUOTES, "UTF-8"); ?>)'><i class="fa fa-eye"></i></button>
                                            <button class="btn btn-sm btn-warning" onclick='editDoctor(<?php echo htmlspecialchars(json_encode($doctor), ENT_QUOTES, "UTF-8"); ?>)'><i class="fa fa-edit"></i></button>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?php echo $doctor['user_id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $doctor['status']; ?>">
                                                <button type="submit" class="btn btn-sm <?php echo $doctor['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success'; ?>" onclick="return confirm('<?php echo $doctor['status'] === 'active' ? 'Deactivate' : 'Activate'; ?> this doctor?')">
                                                    <i class="fa <?php echo $doctor['status'] === 'active' ? 'fa-ban' : 'fa-check'; ?> me-1"></i>
                                                    <?php echo $doctor['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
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
                
                <!-- Add Doctor Modal -->
                <div class="modal fade" id="addDoctorModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Add Doctor</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_doctor">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="full_name" class="form-label">Full Name</label>
                                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email</label>
                                                <input type="email" class="form-control" id="email" name="email" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Phone</label>
                                                <input type="tel" class="form-control" id="phone" name="phone" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="gender" class="form-label">Gender</label>
                                                <select class="form-select" id="gender" name="gender" required>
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
                                                <label for="dob" class="form-label">Date of Birth</label>
                                                <input type="date" class="form-control" id="dob" name="dob" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="password" class="form-label">Password</label>
                                                <input type="password" class="form-control" id="password" name="password" required minlength="6">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="specialization" class="form-label">Specialization</label>
                                                <select class="form-select" id="specialization" name="specialization" required onchange="updateFee('add')">
                                                    <option value="">Select Specialization</option>
                                                    <?php foreach ($dbSpecializations as $spec): ?>
                                                        <option value="<?php echo htmlspecialchars($spec['name']); ?>" data-fee="<?php echo $spec['base_fee']; ?>"><?php echo htmlspecialchars($spec['name']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="license_number" class="form-label">License Number</label>
                                                <input type="text" class="form-control" id="license_number" name="license_number">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="experience_years" class="form-label">Experience (Years)</label>
                                                <input type="number" class="form-control" id="experience_years" name="experience_years" min="0">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="consultation_fee" class="form-label">Consultation Fee</label>
                                                <input type="number" class="form-control" id="consultation_fee" name="consultation_fee" min="0" step="0.01" oninput="updateTotal('add')">
                                                <small class="text-muted d-block mt-1">Total Patient Fee: <strong id="total_fee_display_add">Rs. 0.00</strong> (Includes Rs. <?php echo MEDICAL_CENTER_FEE; ?> clinic fee)</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- Edit Doctor Modal -->
                <div class="modal fade" id="editDoctorModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Doctor</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_doctor">
                                <input type="hidden" name="doctor_id" id="edit_doctor_id">
                                <input type="hidden" name="user_id" id="edit_user_id">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Phone</label>
                                            <input type="tel" class="form-control" id="edit_phone" name="phone" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Specialization</label>
                                            <select class="form-select" id="edit_specialization" name="specialization" required onchange="updateFee('edit')">
                                                <option value="">Select Specialization</option>
                                                <?php foreach ($dbSpecializations as $spec): ?>
                                                    <option value="<?php echo htmlspecialchars($spec['name']); ?>" data-fee="<?php echo $spec['base_fee']; ?>"><?php echo htmlspecialchars($spec['name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">License Number</label>
                                            <input type="text" class="form-control" id="edit_license_number" name="license_number">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Experience (Years)</label>
                                            <input type="number" class="form-control" id="edit_experience_years" name="experience_years" min="0">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Consultation Fee</label>
                                            <input type="number" class="form-control" id="edit_consultation_fee" name="consultation_fee" min="0" step="0.01" oninput="updateTotal('edit')">
                                            <small class="text-muted d-block mt-1">Total Patient Fee: <strong id="total_fee_display_edit">Rs. 0.00</strong> (Includes Rs. <?php echo MEDICAL_CENTER_FEE; ?> clinic fee)</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- View Doctor Modal -->
                <div class="modal fade" id="viewDoctorModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Doctor Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <table class="table table-bordered">
                                    <tbody>
                                        <tr><th>Name</th><td id="view_full_name"></td></tr>
                                        <tr><th>Email</th><td id="view_email"></td></tr>
                                        <tr><th>Phone</th><td id="view_phone"></td></tr>
                                        <tr><th>Specialization</th><td id="view_specialization"></td></tr>
                                        <tr><th>License</th><td id="view_license"></td></tr>
                                        <tr><th>Experience</th><td id="view_experience"></td></tr>
                                        <tr><th>Fee</th><td id="view_fee"></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Manage Specializations Modal -->
                <div class="modal fade" id="manageSpecializationsModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Manage Specializations</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <table class="table table-sm table-bordered mb-4">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Specialization</th>
                                            <th>Base Fee (Rs.)</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dbSpecializations as $spec): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($spec['name']); ?></td>
                                            <td>Rs. <?php echo number_format($spec['base_fee'], 2); ?></td>
                                            <td class="text-center">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="delete_specialization">
                                                    <input type="hidden" name="id" value="<?php echo $spec['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this specialization?')"><i class="fa fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <h6 class="fw-bold border-top pt-3">Add New Specialization</h6>
                                <form method="POST">
                                    <input type="hidden" name="action" value="add_specialization">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-6">
                                            <label class="form-label mb-1">Name</label>
                                            <input type="text" class="form-control form-control-sm" name="name" required placeholder="e.g. Surgeon">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label mb-1">Base Fee (Rs.)</label>
                                            <input type="number" class="form-control form-control-sm" name="base_fee" required min="0" step="0.01">
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-sm btn-success w-100"><i class="fa fa-plus"></i></button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
    <script src="../js/script.js"></script>
    <script>
        const medicalCenterFee = <?php echo MEDICAL_CENTER_FEE; ?>;
        
        function updateFee(mode) {
            const prefix = mode === 'edit' ? 'edit_' : '';
            const select = document.getElementById(prefix + 'specialization');
            const feeInput = document.getElementById(prefix + 'consultation_fee');
            
            if (select.selectedIndex > 0) {
                const fee = select.options[select.selectedIndex].getAttribute('data-fee');
                feeInput.value = fee;
            }
            updateTotal(mode);
        }
        
        function updateTotal(mode) {
            const prefix = mode === 'edit' ? 'edit_' : '';
            const feeInput = document.getElementById(prefix + 'consultation_fee');
            const display = document.getElementById('total_fee_display_' + mode);
            
            const doctorFee = parseFloat(feeInput.value) || 0;
            const total = doctorFee + medicalCenterFee;
            display.textContent = 'Rs. ' + total.toFixed(2);
        }
        
        function viewDoctor(doctor) {
            document.getElementById('view_full_name').textContent = doctor.full_name;
            document.getElementById('view_email').textContent = doctor.email;
            document.getElementById('view_phone').textContent = doctor.phone;
            document.getElementById('view_specialization').textContent = doctor.specialization;
            document.getElementById('view_license').textContent = doctor.license_number;
            document.getElementById('view_experience').textContent = doctor.experience_years + ' years';
            document.getElementById('view_fee').textContent = '$' + doctor.consultation_fee;
            const modalEl = document.getElementById('viewDoctorModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
        
        function editDoctor(doctor) {
            document.getElementById('edit_doctor_id').value = doctor.id;
            document.getElementById('edit_user_id').value = doctor.user_id;
            document.getElementById('edit_full_name').value = doctor.full_name;
            document.getElementById('edit_phone').value = doctor.phone;
            
            // Handle specialization option if it doesn't exist
            const specSelect = document.getElementById('edit_specialization');
            let optionExists = Array.from(specSelect.options).some(opt => opt.value === doctor.specialization);
            if (!optionExists && doctor.specialization) {
                const newOpt = new Option(doctor.specialization, doctor.specialization);
                newOpt.setAttribute('data-fee', doctor.consultation_fee);
                specSelect.add(newOpt);
            }
            specSelect.value = doctor.specialization;
            
            document.getElementById('edit_license_number').value = doctor.license_number;
            document.getElementById('edit_experience_years').value = doctor.experience_years;
            document.getElementById('edit_consultation_fee').value = doctor.consultation_fee;
            
            updateTotal('edit');
            
            const modalEl = document.getElementById('editDoctorModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    </script>
</body>
</html>


