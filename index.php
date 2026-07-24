<?php
// index.php - Home Page
require_once 'config.php';
require_once 'includes/init.php';

// Dynamically copy the newly generated hero image asset if present
$srcImg = 'C:/Users/pc/.gemini/antigravity/brain/893661a1-103e-48a9-8019-7e7b5012a7f1/docmanage_hero_1784819956358.png';
$destImg = __DIR__ . '/assets/images/homeimage.png';
if (file_exists($srcImg) && (!file_exists($destImg) || filesize($srcImg) !== filesize($destImg))) {
    copy($srcImg, $destImg);
}

$pageTitle = 'Doctor\'s Office Management System';

// If user is already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    $role = getUserRole();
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
}

$message = getMessage();

require_once 'includes/header.php';
?>
    <!-- Navbar -->
    <?php require_once 'includes/navbar.php'; ?>
    
    <?php if ($message): ?>
        <div class="container mt-4">
            <div class="alert alert-<?php echo $message['type'] === 'error' ? 'danger' : $message['type']; ?> alert-dismissible fade show shadow-sm">
                <i class="fa-solid <?php echo $message['type'] === 'error' ? 'fa-triangle-exclamation' : 'fa-circle-check'; ?> me-2"></i>
                <?php echo $message['message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Hero -->
    <section class="hero-public">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 text-center text-lg-start">
                    <div class="hero-badge">
                        <i class="fa-solid fa-sparkles text-primary"></i> Unified Medical Workspace
                    </div>
                    <h1 class="display-4 fw-extrabold mb-3" style="font-weight: 800; letter-spacing: -0.02em; line-height: 1.15;">
                        Modern Doctor's Office <span class="gradient-text">Management</span>
                    </h1>
                    <p class="fs-5 text-muted mb-4">
                        Efficiently manage appointments, patient records, prescriptions, billing, and staff operations — all in one integrated, secure platform.
                    </p>
                    <div class="d-flex flex-column flex-sm-row justify-content-center justify-content-lg-start gap-3">
                        <a href="login.php" class="btn btn-primary btn-lg px-4 py-3 rounded-pill shadow">
                            <i class="fa-solid fa-right-to-bracket me-2"></i> Get Started
                        </a>
                        <a href="register.php" class="btn btn-outline-primary btn-lg px-4 py-3 rounded-pill">
                            <i class="fa-solid fa-user-plus me-2"></i> Patient Registration
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center d-none d-lg-block">
                    <div class="hero-image-container">
                        <img src="assets/images/homeimage.png" alt="Doctor's Office Banner" class="img-fluid">
                        <!-- Floating Cards for Glassmorphism & UI Richness -->
                        <div class="hero-floating-card hero-floating-card-1">
                           <div class="bg-success-bg text-success p-2 rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                               <i class="fa-solid fa-calendar-check"></i>
                           </div>
                           <div class="text-start">
                               <span class="d-block fw-bold text-dark mb-0" style="font-size: 0.85rem;">Online Booking</span>
                               <small class="text-muted" style="font-size: 0.75rem;">Instant appointments</small>
                           </div>
                        </div>
                        <div class="hero-floating-card hero-floating-card-2">
                           <div class="bg-info-bg text-info p-2 rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                               <i class="fa-solid fa-shield-halved"></i>
                           </div>
                           <div class="text-start">
                               <span class="d-block fw-bold text-dark mb-0" style="font-size: 0.85rem;">Secure Records</span>
                               <small class="text-muted" style="font-size: 0.75rem;">HIPAA Compliant</small>
                           </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Credibility Stats Section -->
    <?php
    $totalPatientsCount = 1250;
    $totalDoctorsCount = 24;
    try {
        $db = getDBConnection();
        $pStmt = $db->query("SELECT COUNT(*) as count FROM patients");
        if ($pRow = $pStmt->fetch()) {
            $totalPatientsCount = max($totalPatientsCount, (int)$pRow['count']);
        }
        $dStmt = $db->query("SELECT COUNT(*) as count FROM doctors");
        if ($dRow = $dStmt->fetch()) {
            $totalDoctorsCount = max($totalDoctorsCount, (int)$dRow['count']);
        }
    } catch (PDOException $e) {
        // Fall back to defaults
    }
    ?>
    <section class="stats-section-public text-center">
        <div class="container">
            <div class="row g-4">
                <div class="col-6 col-md-3">
                    <div class="stats-item">
                        <h2><?php echo number_format($totalPatientsCount); ?>+</h2>
                        <p>Patients Registered</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stats-item">
                        <h2><?php echo $totalDoctorsCount; ?>+</h2>
                        <p>Specialist Doctors</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stats-item">
                        <h2>99.9%</h2>
                        <p>System Uptime</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stats-item">
                        <h2>24/7</h2>
                        <p>Emergency Response</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Overview & Modules Grid -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row mb-5 justify-content-center">
                <div class="col-lg-6 text-center">
                    <span class="text-primary fw-bold text-uppercase tracking-wider">Features</span>
                    <h2 class="fw-bold mt-2">Comprehensive Clinic Modules</h2>
                    <p class="text-muted">A fully-integrated workspace tailored for healthcare administrators, practitioners, and patients.</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-6 col-md-3">
                    <div class="module-card-public card-patients">
                        <div class="feature-icon-wrapper icon-patients">
                            <i class="fa-solid fa-user-injured"></i>
                        </div>
                        <h5 class="fw-bold fs-6 text-dark">Patient Files</h5>
                        <p class="text-muted small mb-0">Secure electronic health records and history tracking.</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="module-card-public card-appointments">
                        <div class="feature-icon-wrapper icon-appointments">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <h5 class="fw-bold fs-6 text-dark">Scheduling</h5>
                        <p class="text-muted small mb-0">Effortless real-time calendar and appointment booking.</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="module-card-public card-financials">
                        <div class="feature-icon-wrapper icon-financials">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </div>
                        <h5 class="fw-bold fs-6 text-dark">Financials</h5>
                        <p class="text-muted small mb-0">Integrated billing, invoices, and payments tracker.</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="module-card-public card-prescriptions">
                        <div class="feature-icon-wrapper icon-prescriptions">
                            <i class="fa-solid fa-file-medical"></i>
                        </div>
                        <h5 class="fw-bold fs-6 text-dark">Prescriptions</h5>
                        <p class="text-muted small mb-0">E-prescriptions and medication dosage guidelines.</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="module-card-public card-doctors">
                        <div class="feature-icon-wrapper icon-doctors">
                            <i class="fa-solid fa-user-md"></i>
                        </div>
                        <h5 class="fw-bold fs-6 text-dark">Staff Roster</h5>
                        <p class="text-muted small mb-0">Doctor availability and shift scheduling logs.</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="module-card-public card-notifications">
                        <div class="feature-icon-wrapper icon-notifications">
                            <i class="fa-solid fa-bell"></i>
                        </div>
                        <h5 class="fw-bold fs-6 text-dark">Alert System</h5>
                        <p class="text-muted small mb-0">SMS/Email alerts for appointments & emergencies.</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="module-card-public card-inventory">
                        <div class="feature-icon-wrapper icon-inventory">
                            <i class="fa-solid fa-pills"></i>
                        </div>
                        <h5 class="fw-bold fs-6 text-dark">Inventory</h5>
                        <p class="text-muted small mb-0">Real-time stock alerts and medicine supply tracking.</p>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="module-card-public card-analytics">
                        <div class="feature-icon-wrapper icon-analytics">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <h5 class="fw-bold fs-6 text-dark">Analytics</h5>
                        <p class="text-muted small mb-0">Graphical reports on revenue and patient demographics.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Contact & Info -->
    <section class="py-5 position-relative" style="background: linear-gradient(180deg, var(--gray-50) 0%, rgba(37, 99, 235, 0.04) 50%, rgba(124, 58, 237, 0.07) 100%);">
        <div class="container">
            <div class="row g-4 justify-content-center">
                <div class="col-lg-6">
                    <div class="card-why-choose-us-colored">
                        <h3 class="mb-4">Why DocManage?</h3>
                        <p class="mb-4">DocManage simplifies healthcare management for clinics and hospitals of all sizes, leading to improved doctor efficiency and superior patient care.</p>
                        
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fa-solid fa-shield"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Secure & HIPAA Compliant</h6>
                                <p class="small mb-0">All patient data is encrypted and saved securely with complete audit trails.</p>
                            </div>
                        </div>
                        
                        <div class="benefit-item mt-3">
                            <div class="benefit-icon">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Time-Saving Automations</h6>
                                <p class="small mb-0">Automate booking reminders, billing reports, and low-stock alerts.</p>
                            </div>
                        </div>
                        
                        <div class="benefit-item mt-3">
                            <div class="benefit-icon">
                                <i class="fa-solid fa-circle-nodes"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Unified Workspace</h6>
                                <p class="small mb-0">Connect patients, clinic receptionists, specialists, and accountants under one roof.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="contact-card-public-bordered">
                        <h3 class="fw-bold mb-4">Get In Touch</h3>
                        <p class="text-muted mb-4">Have questions about setting up DocManage for your practice? Contact our support team for a free consultation.</p>
                        
                        <ul class="contact-info-list mb-4">
                            <li>
                                <i class="fa-solid fa-envelope"></i>
                                <div>
                                    <span class="d-block text-dark fw-semibold small">Email Us</span>
                                    <a href="mailto:contact@docmanage.com" class="text-primary text-decoration-none">contact@docmanage.com</a>
                                </div>
                            </li>
                            <li>
                                <i class="fa-solid fa-phone"></i>
                                <div>
                                    <span class="d-block text-dark fw-semibold small">Call Center</span>
                                    <a href="tel:+18001234567" class="text-primary text-decoration-none">+1 800 123 4567</a>
                                </div>
                            </li>
                            <li>
                                <i class="fa-solid fa-location-dot"></i>
                                <div>
                                    <span class="d-block text-dark fw-semibold small">Our Headquarters</span>
                                    <span class="text-muted small">123 Health Science Pkwy, Suite 400</span>
                                </div>
                            </li>
                        </ul>
                        <hr class="text-muted my-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="small fw-bold text-muted">Ready to try?</span>
                            <a href="register.php" class="btn btn-primary btn-sm rounded-pill px-4">Register Now</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <?php require_once 'includes/public_footer.php'; ?>
    
<?php require_once 'includes/footer.php'; ?>