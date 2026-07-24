<?php
// login.php - Login Processing
require_once 'config.php';
require_once 'includes/init.php';

$pageTitle = 'Sign In';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } else {
        try {
            $db = getDBConnection();
            
            // First, find the user by email to detect their role
            $stmt = $db->prepare("SELECT id, role, password, full_name FROM users WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $role = $user['role'];
                
                // Get user with role-specific information
                $sql = "SELECT u.*";
                if ($role === 'doctor') {
                    $sql .= ", d.id as doctors_table_id, d.specialization, d.license_number ";
                } elseif ($role === 'patient') {
                    $sql .= ", p.id as patients_table_id, p.emergency_contact, p.insurance_provider ";
                }
                $sql .= " FROM users u ";
                
                if ($role === 'doctor') {
                    $sql .= "LEFT JOIN doctors d ON u.id = d.user_id ";
                } elseif ($role === 'patient') {
                    $sql .= "LEFT JOIN patients p ON u.id = p.user_id ";
                }
                
                $sql .= "WHERE u.email = ? AND u.role = ? AND u.status = 'active'";
                
                $stmt = $db->prepare($sql);
                $stmt->execute([$email, $role]);
                $user = $stmt->fetch();
                
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['fingerprint'] = get_session_fingerprint();
                $_SESSION['last_regeneration'] = time();
                
                // Add role-specific data (using actual table IDs, not users.id)
                if ($role === 'doctor') {
                    $_SESSION['doctor_id'] = $user['doctors_table_id'];
                    $_SESSION['specialization'] = $user['specialization'] ?? '';
                } elseif ($role === 'patient') {
                    $_SESSION['patient_id'] = $user['patients_table_id'];
                }
                
                // Log login activity
                $loginIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                log_activity($user['id'], 'login', "User logged in as $role from IP: $loginIp");
                
                // Redirect based on role
                switch ($role) {
                    case 'admin':
                        redirectTo('admin/dashboard.php');
                        break;
                    case 'doctor':
                        redirectTo('doctor/dashboard.php');
                        break;
                    case 'patient':
                        redirectTo('patient/dashboard.php');
                        break;
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>
    <?php require_once 'includes/navbar.php'; ?>
    
    <section class="auth-section py-5 position-relative">
        <!-- Background Blobs -->
        <div class="auth-blob auth-blob-1" style="background: #7c3aed;"></div>
        <div class="auth-blob auth-blob-2" style="background: #6366f1;"></div>
        
        <div class="container">
            <div class="row justify-content-center position-relative" style="z-index: 5;">
                <div class="col-md-6 col-lg-5 col-xl-4">
                    <div class="card auth-card p-4 p-sm-5 border-0">
                        <div class="text-center mb-4">
                            <div class="mb-3 d-inline-block p-3 rounded-circle" style="background: rgba(124, 58, 237, 0.08);">
                                <i class="fa-solid fa-stethoscope fa-2x" style="background: linear-gradient(135deg, #7c3aed 0%, #6366f1 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                            </div>
                            <h3 class="fw-bold mb-1 text-dark">Welcome Back</h3>
                            <small class="text-muted">Sign in to your DocManage workspace</small>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="mb-3">
                                <label for="email" class="form-label"><i class="fa-solid fa-envelope me-1" style="color: #7c3aed;"></i> Email address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="your@email.com" required>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label"><i class="fa-solid fa-lock me-1" style="color: #7c3aed;"></i> Password</label>
                                <div class="position-relative">
                                    <input type="password" class="form-control pe-5" id="password" name="password" placeholder="Enter your password" required>
                                    <button type="button" class="btn btn-link password-toggle position-absolute end-0 top-50 translate-middle-y me-2 px-2 py-0 border-0 text-decoration-none" tabindex="-1" data-target="password" style="z-index: 5;"><i class="fa-solid fa-eye" style="color: var(--gray-500);"></i></button>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary-purple w-100 py-3 rounded-pill shadow-sm mb-3"><i class="fa-solid fa-arrow-right-to-bracket me-2"></i>Sign In</button>
                            
                            <div class="text-center mt-3">
                                <small class="text-muted d-block mb-2">New patient?</small>
                                <a href="register.php" class="btn btn-outline-secondary btn-sm w-100 py-2 rounded-pill small fw-semibold" style="border-color: var(--gray-300); color: var(--gray-600);"><i class="fa-solid fa-user-plus me-1"></i>Create Patient Account</a>
                                
                                <a href="index.php" class="text-muted small text-decoration-none d-inline-block mt-4"><i class="fa-solid fa-arrow-left me-1"></i>Back to Home</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Shared Footer -->
    <?php require_once 'includes/public_footer.php'; ?>
    
<?php require_once 'includes/footer.php'; ?>
    
