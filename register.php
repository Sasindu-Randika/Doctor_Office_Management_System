<?php
// register.php - Patient Registration
require_once 'config.php';
require_once 'includes/init.php';

$pageTitle = 'Patient Registration';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? '');
    $dob = $_POST['dob'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($fullName) || empty($email) || empty($phone) || empty($gender) || empty($dob) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (!empty($dob) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $error = 'Please enter a valid date of birth in YYYY-MM-DD format.';
    } elseif (!empty($dob) && (int)substr($dob, 0, 4) >= 2008) {
        $error = 'You must be born before 2008 to register.';
    } else {
        try {
            $db = getDBConnection();
            
            // Check if email already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email already exists. Please use a different email.';
            } else {
                // Insert user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (full_name, email, password, phone, gender, date_of_birth, role) VALUES (?, ?, ?, ?, ?, ?, 'patient')");
                $stmt->execute([$fullName, $email, $hashedPassword, $phone, $gender, $dob]);
                
                $userId = $db->lastInsertId();
                
                // Insert patient record
                $stmt = $db->prepare("INSERT INTO patients (user_id) VALUES (?)");
                $stmt->execute([$userId]);
                
                // Send welcome email
                try {
                    require_once __DIR__ . '/services/EmailService.php';
                    $emailService = new EmailService();
                    $emailService->sendWelcomeEmail($email, $fullName);
                } catch (Exception $e) {
                    // Email failure shouldn't break registration
                    error_log("Welcome email failed: " . $e->getMessage());
                }
                
                // Log registration activity
                log_activity($userId, 'patient_registration', "New patient registered: $fullName ($email)");
                
                $success = 'Registration successful! You can now login.';
                
                // Clear form data
                $_POST = [];
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again.';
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
                <div class="col-md-8 col-lg-7">
                    <div class="card auth-card p-4 p-sm-5 border-0">
                        <div class="text-center mb-4">
                            <div class="mb-3 d-inline-block p-3 rounded-circle" style="background: rgba(124, 58, 237, 0.08);">
                                <i class="fa-solid fa-user-plus fa-2x" style="background: linear-gradient(135deg, #7c3aed 0%, #6366f1 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                            </div>
                            <h3 class="fw-bold mb-1 text-dark">Patient Registration</h3>
                            <small class="text-muted">Create a secure profile to manage your healthcare</small>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4">
                                <i class="fa-solid fa-circle-check me-2"></i>
                                <?php echo $success; ?>
                                <br><a href="login.php" class="btn btn-primary-purple btn-sm mt-3 px-4 rounded-pill">Login Now</a>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" onsubmit="return validateForm()">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="full_name" class="form-label"><i class="fa-solid fa-user me-1" style="color: #7c3aed;"></i> Full Name</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required placeholder="John Doe">
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label"><i class="fa-solid fa-envelope me-1" style="color: #7c3aed;"></i> Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required placeholder="your@email.com">
                                </div>
                            </div>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="phone" class="form-label"><i class="fa-solid fa-phone me-1" style="color: #7c3aed;"></i> Phone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required pattern="[0-9]{10,15}" placeholder="555-0201">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><i class="fa-solid fa-venus-mars me-1" style="color: #7c3aed;"></i> Gender</label>
                                    <select class="form-select" id="gender" name="gender" required>
                                        <option value="">Select Gender</option>
                                        <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                                        <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="dob" class="form-label"><i class="fa-solid fa-calendar-days me-1" style="color: #7c3aed;"></i> Date of Birth <small class="text-muted">(Must be born before 2008)</small></label>
                                <input type="date" class="form-control" id="dob" name="dob" value="<?php echo htmlspecialchars($_POST['dob'] ?? ''); ?>" max="2007-12-31" required>
                                <div id="dob-error" class="invalid-feedback"></div>
                            </div>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6 position-relative">
                                    <label for="password" class="form-label"><i class="fa-solid fa-lock me-1" style="color: #7c3aed;"></i> Password</label>
                                    <input type="password" class="form-control pe-5" id="password" name="password" required minlength="6" placeholder="At least 6 characters">
                                    <button type="button" class="btn btn-link password-toggle position-absolute end-0 top-50 translate-middle-y mt-2 me-2 px-2 py-0 border-0 text-decoration-none" tabindex="-1" data-target="password" style="z-index: 5;"><i class="fa-solid fa-eye" style="color: var(--gray-500);"></i></button>
                                </div>
                                <div class="col-md-6 position-relative">
                                    <label for="confirm_password" class="form-label"><i class="fa-solid fa-lock me-1" style="color: #7c3aed;"></i> Confirm Password</label>
                                    <input type="password" class="form-control pe-5" id="confirm_password" name="confirm_password" required minlength="6" placeholder="Repeat password">
                                    <button type="button" class="btn btn-link password-toggle position-absolute end-0 top-50 translate-middle-y mt-2 me-2 px-2 py-0 border-0 text-decoration-none" tabindex="-1" data-target="confirm_password" style="z-index: 5;"><i class="fa-solid fa-eye" style="color: var(--gray-500);"></i></button>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary-purple w-100 py-3 rounded-pill shadow-sm"><i class="fa-solid fa-user-plus me-2"></i>Register Profile</button>
                            
                            <div class="mt-4 text-center">
                                <small class="text-muted">Already have an account? <a href="login.php" class="text-primary fw-semibold text-decoration-none">Login</a></small><br>
                                <a href="index.php" class="text-muted small text-decoration-none d-inline-block mt-3"><i class="fa fa-arrow-left me-1"></i>Back to Home</a>
                            </div>
                        </form>
                        
                        <script>
                        function validateForm() {
                            var dob = document.getElementById('dob').value;
                            var dobError = document.getElementById('dob-error');
                            
                            if (dob) {
                                var year = parseInt(dob.substring(0, 4), 10);
                                if (year >= 2008) {
                                    dobError.textContent = 'You must be born before 2008 to register.';
                                    document.getElementById('dob').classList.add('is-invalid');
                                    return false;
                                } else {
                                    document.getElementById('dob').classList.remove('is-invalid');
                                    document.getElementById('dob').classList.add('is-valid');
                                }
                            }
                            return true;
                        }
                        </script>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Shared Footer -->
    <?php require_once 'includes/public_footer.php'; ?>
    
<?php require_once 'includes/footer.php'; ?>


