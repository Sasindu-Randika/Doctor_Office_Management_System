<?php
// about.php - Simple Professional About Us Page
require_once 'config.php';
require_once 'includes/init.php';

$pageTitle = 'About Us';
require_once 'includes/header.php';
?>
    <!-- Navbar -->
    <?php require_once 'includes/navbar.php'; ?>

    <!-- Header -->
    <section class="py-5 text-center bg-light" style="background: linear-gradient(135deg, rgba(37, 99, 235, 0.04) 0%, rgba(124, 58, 237, 0.04) 100%); border-bottom: 1px solid var(--gray-200);">
        <div class="container">
            <span class="text-primary fw-bold text-uppercase tracking-wider small">Our Mission</span>
            <h1 class="display-6 fw-bold mt-2 mb-3"><span class="gradient-text">About DocManage</span></h1>
            <p class="text-muted fs-6 max-width-600 mx-auto">A modern, secure clinic management system designed to streamline patient care and clinical workflows.</p>
        </div>
    </section>

    <!-- Main Content -->
    <section class="py-5" style="background: var(--light);">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <h2 class="fw-bold mb-3 text-dark">Empowering Modern Practices</h2>
                    <p class="text-muted leading-relaxed mb-0">DocManage bridges the gap between patient experience and clinic operations. By bringing appointment scheduling, electronic health records, billing invoices, and pharmacy prescriptions under a single intuitive interface, we enable medical teams to work efficiently and spend more time caring for patients.</p>
                </div>
            </div>

            <div class="row g-4 justify-content-center">
                <!-- Card 1 -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-4 text-center h-100" style="border-radius: var(--radius-xl); border-top: 3px solid var(--primary) !important;">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(37, 99, 235, 0.08);">
                            <i class="fa-solid fa-shield-halved fs-5"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">Secure Patient Files</h5>
                        <p class="text-muted small mb-0">Your clinical data is protected by industry-standard encryption, maintaining absolute privacy and database integrity.</p>
                    </div>
                </div>
                <!-- Card 2 -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-4 text-center h-100" style="border-radius: var(--radius-xl); border-top: 3px solid var(--warning) !important;">
                        <div class="bg-warning bg-opacity-10 p-3 rounded-circle text-warning mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(245, 158, 11, 0.08);">
                            <i class="fa-solid fa-calendar-check fs-5"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">Flexible Scheduling</h5>
                        <p class="text-muted small mb-0">Manage doctor shifts, schedule check-ups, and trigger patient notifications with real-time status tracking.</p>
                    </div>
                </div>
                <!-- Card 3 -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-4 text-center h-100" style="border-radius: var(--radius-xl); border-top: 3px solid var(--success) !important;">
                        <div class="bg-success bg-opacity-10 p-3 rounded-circle text-success mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(5, 150, 105, 0.08);">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">Simplified Billing</h5>
                        <p class="text-muted small mb-0">Generate medical invoices, track processing statuses, and record patient transaction histories seamlessly.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Shared Footer -->
    <?php require_once 'includes/public_footer.php'; ?>
    
<?php require_once 'includes/footer.php'; ?>
