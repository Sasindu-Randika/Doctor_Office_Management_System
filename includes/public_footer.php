<?php
/**
 * includes/public_footer.php - Shared Premium Public Footer
 * Doctor's Office Management System
 */
?>
    <!-- Footer -->
    <footer class="footer-public text-white mt-5">
        <div class="container py-4">
            <div class="row g-4 mb-4 text-start">
                <div class="col-md-5">
                    <h5 class="d-flex align-items-center text-white">
                        <i class="fa-solid fa-stethoscope text-primary me-2"></i>DocManage
                    </h5>
                    <p class="small text-white-50">A comprehensive, state-of-the-art office management tool designed specifically for modern doctor practices, outpatient clinics, and private medical professionals.</p>
                    <div class="social-links mt-3">
                        <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#"><i class="fa-brands fa-twitter"></i></a>
                        <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
                        <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <h5 class="text-white">Navigation</h5>
                    <ul class="list-unstyled">
                        <li class="mb-1"><a href="<?php echo $basePath ?? ''; ?>index.php" class="text-decoration-none">Home</a></li>
                        <li class="mb-1"><a href="<?php echo $basePath ?? ''; ?>about.php" class="text-decoration-none">About Us</a></li>
                        <li class="mb-1"><a href="<?php echo $basePath ?? ''; ?>contact.php" class="text-decoration-none">Contact Us</a></li>
                        <li class="mb-1"><a href="<?php echo $basePath ?? ''; ?>login.php" class="text-decoration-none">Login</a></li>
                        <li class="mb-1"><a href="<?php echo $basePath ?? ''; ?>register.php" class="text-decoration-none">Register</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-4">
                    <h5 class="text-white">Office Hours</h5>
                    <ul class="list-unstyled small text-white-50">
                        <li class="mb-1">Monday - Friday: 8:00 AM - 6:00 PM</li>
                        <li class="mb-1">Saturday: 9:00 AM - 4:00 PM</li>
                        <li class="mb-1">Sunday: Closed (Emergency line open)</li>
                    </ul>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <div class="row">
                <div class="col-12 text-center text-white-50">
                    <small>&copy; <?php echo date('Y'); ?> DocManage | All Rights Reserved. Doctor's Office Management System</small>
                </div>
            </div>
        </div>
    </footer>
