<?php
/**
 * includes/doctor_sidebar.php - Doctor Sidebar Navigation
 * Doctor's Office Management System
 */
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar p-3 vh-100 flex-shrink-0 d-none d-md-block" style="min-width:230px;">
    <a class="navbar-brand fw-bold fs-4 mb-3 d-block text-white" href="<?php echo SITE_URL; ?>/doctor/dashboard.php">
        <i class="fa-solid fa-stethoscope me-2"></i>Doctor
    </a>
    <ul class="nav nav-pills flex-column mb-auto">
        <li><a href="<?php echo SITE_URL; ?>/doctor/dashboard.php" class="nav-link <?php echo $currentFile === 'dashboard.php' ? 'active' : ''; ?>"><i class="fa fa-home me-2"></i>Dashboard</a></li>
        <li><a href="<?php echo SITE_URL; ?>/doctor/patients.php" class="nav-link <?php echo $currentFile === 'patients.php' ? 'active' : ''; ?>"><i class="fa fa-user-injured me-2"></i>Patients</a></li>
        <li><a href="<?php echo SITE_URL; ?>/doctor/appointments.php" class="nav-link <?php echo $currentFile === 'appointments.php' ? 'active' : ''; ?>"><i class="fa fa-calendar-check me-2"></i>Appointments</a></li>
        <li><a href="<?php echo SITE_URL; ?>/doctor/prescriptions.php" class="nav-link <?php echo $currentFile === 'prescriptions.php' ? 'active' : ''; ?>"><i class="fa fa-file-medical me-2"></i>Prescriptions</a></li>
        <li><a href="<?php echo SITE_URL; ?>/doctor/lab_tests.php" class="nav-link <?php echo $currentFile === 'lab_tests.php' ? 'active' : ''; ?>"><i class="fa fa-vials me-2"></i>Lab Tests</a></li>
        <li><a href="<?php echo SITE_URL; ?>/doctor/schedule.php" class="nav-link <?php echo $currentFile === 'schedule.php' ? 'active' : ''; ?>"><i class="fa fa-clock me-2"></i>Schedule</a></li>
        <li><a href="<?php echo SITE_URL; ?>/doctor/telemedicine.php" class="nav-link <?php echo $currentFile === 'telemedicine.php' ? 'active' : ''; ?>"><i class="fa fa-video me-2"></i>Telemedicine</a></li>
        <li><a href="<?php echo SITE_URL; ?>/doctor/feedback.php" class="nav-link <?php echo $currentFile === 'feedback.php' ? 'active' : ''; ?>"><i class="fa fa-comment-medical me-2"></i>Feedback</a></li>
    </ul>
    <hr class="bg-white">
    <a href="<?php echo SITE_URL; ?>/logout.php" class="btn btn-outline-light w-100"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
</nav>
