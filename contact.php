<?php
// contact.php - Contact Us Page
require_once 'config.php';
require_once 'includes/init.php';

$pageTitle = 'Contact Us';
require_once 'includes/header.php';
?>
    <!-- Navbar -->
    <?php require_once 'includes/navbar.php'; ?>

    <!-- Banner Header -->
    <section class="py-5 text-center bg-light" style="background: linear-gradient(135deg, rgba(37, 99, 235, 0.05) 0%, rgba(124, 58, 237, 0.05) 100%); border-bottom: 1px solid var(--gray-200);">
        <div class="container">
            <span class="text-primary fw-bold text-uppercase tracking-wider">Get In Touch</span>
            <h1 class="display-5 fw-bold mt-2 mb-3"><span class="gradient-text">Contact Our Team</span></h1>
            <p class="text-muted fs-5 max-width-600 mx-auto">Have questions about the clinic management system? Need support? We're here to help.</p>
        </div>
    </section>

    <!-- Content Section -->
    <section class="py-5" style="background: linear-gradient(180deg, var(--gray-50) 0%, rgba(37, 99, 235, 0.02) 100%);">
        <div class="container">


            <div class="row g-5 justify-content-center">
                <!-- Info cards (Left) -->
                <div class="col-lg-5">
                    <h3 class="fw-bold mb-4">Clinic Coordinates</h3>
                    
                    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: var(--radius-xl); background: var(--light); border-left: 4px solid var(--primary) !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-primary-light bg-opacity-10 p-3 rounded-circle text-primary d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(37, 99, 235, 0.08);">
                                <i class="fa-solid fa-envelope fs-5"></i>
                            </div>
                            <div>
                                <span class="d-block text-muted small fw-bold text-uppercase tracking-wider">Email Inquiry</span>
                                <a href="mailto:contact@docmanage.com" class="text-dark fw-bold text-decoration-none">contact@docmanage.com</a>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: var(--radius-xl); background: var(--light); border-left: 4px solid var(--warning) !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-warning-light bg-opacity-10 p-3 rounded-circle text-warning d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(245, 158, 11, 0.08);">
                                <i class="fa-solid fa-phone fs-5"></i>
                            </div>
                            <div>
                                <span class="d-block text-muted small fw-bold text-uppercase tracking-wider">Call Center</span>
                                <a href="tel:+18001234567" class="text-dark fw-bold text-decoration-none">+1 800 123 4567</a>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: var(--radius-xl); background: var(--light); border-left: 4px solid var(--success) !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-success-light bg-opacity-10 p-3 rounded-circle text-success d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(5, 150, 105, 0.08);">
                                <i class="fa-solid fa-location-dot fs-5"></i>
                            </div>
                            <div>
                                <span class="d-block text-muted small fw-bold text-uppercase tracking-wider">Headquarters</span>
                                <span class="text-dark fw-bold">123 Health Science Pkwy, Suite 400</span>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-4" style="border-radius: var(--radius-xl); background: var(--light); border-left: 4px solid #7c3aed !important;">
                        <h6 class="fw-bold mb-3"><i class="fa-solid fa-clock text-primary me-2"></i>Hours of Operation</h6>
                        <ul class="list-unstyled mb-0 text-muted small">
                            <li class="d-flex justify-content-between mb-2"><span>Monday - Friday:</span> <span class="fw-semibold text-dark">8:00 AM - 6:00 PM</span></li>
                            <li class="d-flex justify-content-between mb-2"><span>Saturday:</span> <span class="fw-semibold text-dark">9:00 AM - 4:00 PM</span></li>
                            <li class="d-flex justify-content-between"><span>Sunday:</span> <span class="fw-semibold text-danger">Closed (Emergencies Open)</span></li>
                        </ul>
                    </div>
                </div>

                <!-- Form Card (Right) -->
                <div class="col-lg-6">
                    <div class="contact-card-public-bordered">
                        <h3 class="fw-bold mb-3">Send a Message</h3>
                        <p class="text-muted small mb-4">Complete the form below and an administrator will respond to your request within 24 business hours.</p>
                        
                        <form action="https://formspree.io/f/xaqrpnyo" method="POST">
                            
                            <div class="mb-3">
                                <label for="full_name" class="form-label"><i class="fa-solid fa-user me-1 text-primary"></i> Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="name" placeholder="John Doe" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label"><i class="fa-solid fa-envelope me-1 text-primary"></i> Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="your@email.com" required>
                            </div>

                            <div class="mb-3">
                                <label for="subject" class="form-label"><i class="fa-solid fa-heading me-1 text-primary"></i> Subject</label>
                                <input type="text" class="form-control" id="subject" name="_subject" placeholder="Inquiry about clinic services" required>
                            </div>
                            
                            <div class="mb-4">
                                <label for="message" class="form-label"><i class="fa-solid fa-comment-dots me-1 text-primary"></i> Message</label>
                                <textarea class="form-control" id="message" name="message" rows="5" placeholder="Write your message here..." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill shadow-sm"><i class="fa-solid fa-paper-plane me-2"></i>Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Shared Footer -->
    <?php require_once 'includes/public_footer.php'; ?>
    
<?php require_once 'includes/footer.php'; ?>
