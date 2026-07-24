<?php
/**
 * includes/patient_sidebar.php - Patient Sidebar Navigation
 * Doctor's Office Management System
 */
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar p-3 vh-100 flex-shrink-0 d-none d-md-block" style="min-width:230px;">
    <a class="navbar-brand fw-bold fs-4 mb-3 d-block text-white" href="<?php echo SITE_URL; ?>/patient/dashboard.php">
        <i class="fa-solid fa-user me-2"></i>Patient
    </a>
    <ul class="nav nav-pills flex-column mb-auto">
        <li><a href="<?php echo SITE_URL; ?>/patient/dashboard.php" class="nav-link <?php echo $currentFile === 'dashboard.php' ? 'active' : ''; ?>"><i class="fa fa-home me-2"></i>Dashboard</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/book_appointment.php" class="nav-link <?php echo $currentFile === 'book_appointment.php' ? 'active' : ''; ?>"><i class="fa fa-calendar-plus me-2"></i>Book Appointment</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/prescriptions.php" class="nav-link <?php echo $currentFile === 'prescriptions.php' ? 'active' : ''; ?>"><i class="fa fa-file-medical me-2"></i>Prescriptions</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/lab_reports.php" class="nav-link <?php echo $currentFile === 'lab_reports.php' ? 'active' : ''; ?>"><i class="fa fa-vials me-2"></i>Lab Reports</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/feedback.php" class="nav-link <?php echo $currentFile === 'feedback.php' ? 'active' : ''; ?>"><i class="fa fa-comment-medical me-2"></i>Feedback</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/notifications.php" class="nav-link <?php echo $currentFile === 'notifications.php' ? 'active' : ''; ?>"><i class="fa fa-bell me-2"></i>Notifications</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/telemedicine.php" class="nav-link <?php echo $currentFile === 'telemedicine.php' ? 'active' : ''; ?>"><i class="fa fa-video me-2"></i>Telemedicine</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/insurance.php" class="nav-link <?php echo $currentFile === 'insurance.php' ? 'active' : ''; ?>"><i class="fa fa-shield-alt me-2"></i>Insurance</a></li>
    </ul>
    <hr class="bg-white">
    <ul class="nav nav-pills flex-column mb-auto">
        <li><a href="<?php echo SITE_URL; ?>/patient/appointment_history.php" class="nav-link <?php echo $currentFile === 'appointment_history.php' ? 'active' : ''; ?>"><i class="fa fa-history me-2"></i>History</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/medical_timeline.php" class="nav-link <?php echo $currentFile === 'medical_timeline.php' ? 'active' : ''; ?>"><i class="fa fa-timeline me-2"></i>Medical Timeline</a></li>
        <li><a href="<?php echo SITE_URL; ?>/patient/profile.php" class="nav-link <?php echo $currentFile === 'profile.php' ? 'active' : ''; ?>"><i class="fa fa-user-cog me-2"></i>My Profile</a></li>
    </ul>
    <hr class="bg-white">
    <a href="<?php echo SITE_URL; ?>/logout.php" class="btn btn-outline-light w-100"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
</nav>
