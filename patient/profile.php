<?php
// patient/profile.php - Patient Profile Management
require_once '../config.php';
requireRole(['patient']);

$db = getDBConnection();
$userId = $_SESSION['user_id'];
$patientId = $_SESSION['patient_id'];
$message = getMessage();

// Get current user data
$stmt = $db->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userData = $stmt->fetch();

// Get patient data
$stmt = $db->prepare("SELECT emergency_contact, emergency_phone, insurance_provider, insurance_policy_number FROM patients WHERE id = ?");
$stmt->execute([$patientId]);
$patientData = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | DocManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="d-flex">
        <?php require_once '../includes/patient_sidebar.php'; ?>
        <main class="flex-grow-1">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-primary d-md-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu"><i class="fa fa-bars"></i></button>
                    <span class="navbar-brand fw-bold">My Profile</span>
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
                <div class="row">
                    <!-- Personal Information -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px; font-size: 24px;">
                                        <?php echo strtoupper(substr($userData['full_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($userData['full_name']); ?></h5>
                                        <small class="text-muted"><?php echo htmlspecialchars($userData['email']); ?></small>
                                    </div>
                                </div>
                                
                                <form id="profileForm">
                                    <input type="hidden" name="action" value="update_profile">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    
                                    <div class="mb-3">
                                        <label for="full_name" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($userData['full_name']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($userData['email']); ?>" readonly disabled>
                                        <small class="text-muted">Email cannot be changed. Contact admin for email changes.</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>">
                                    </div>
                                    
                                    <hr>
                                    <h6 class="fw-bold mb-3">Change Password</h6>
                                    
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Current Password</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="current_password" name="current_password">
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('current_password')"><i class="fa fa-eye"></i></button>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">New Password</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="new_password" name="new_password">
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password')"><i class="fa fa-eye"></i></button>
                                        </div>
                                        <small class="text-muted">Leave blank to keep current password. Min 8 characters.</small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">Save Changes</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Emergency & Insurance Info -->
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm mb-3">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-ambulance text-danger me-2"></i>Emergency Contact</h6>
                                <p><strong>Contact:</strong> <?php echo htmlspecialchars($patientData['emergency_contact'] ?? 'Not set'); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($patientData['emergency_phone'] ?? 'Not set'); ?></p>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm mb-3">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-shield-alt text-primary me-2"></i>Insurance Information</h6>
                                <p><strong>Provider:</strong> <?php echo htmlspecialchars($patientData['insurance_provider'] ?? 'Not set'); ?></p>
                                <p><strong>Policy Number:</strong> <?php echo htmlspecialchars($patientData['insurance_policy_number'] ?? 'Not set'); ?></p>
                            </div>
                        </div>
                        
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3"><i class="fa fa-info-circle text-info me-2"></i>Account Information</h6>
                                <p><strong>Member Since:</strong> <?php echo formatDate($userData['created_at'] ?? date('Y-m-d')); ?></p>
                                <p><strong>User ID:</strong> #<?php echo $userId; ?></p>
                                <p><strong>Patient ID:</strong> #<?php echo $patientId; ?></p>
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
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const btn = input.nextElementSibling;
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<i class="fa fa-eye-slash"></i>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<i class="fa fa-eye"></i>';
            }
        }
        
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            showLoading();
            fetch('../api/patient_actions.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showToast('success', 'Profile updated successfully!');
                        // Update the displayed name
                        document.querySelector('.rounded-circle').textContent = formData.get('full_name').charAt(0).toUpperCase();
                    } else {
                        showToast('error', data.message || 'Failed to update profile.');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('error', 'Failed to update profile.');
                });
        });
    </script>
</body>
</html>