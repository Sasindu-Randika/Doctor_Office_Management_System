<?php
/**
 * includes/admin_sidebar.php - Admin Sidebar Navigation
 * Doctor's Office Management System
 */
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<nav class="sidebar p-3 vh-100 flex-shrink-0 d-none d-md-block" style="min-width:230px;">
    <a class="navbar-brand fw-bold fs-4 mb-3 d-block text-white" href="<?php echo SITE_URL; ?>/admin/dashboard.php">
        <i class="fa-solid fa-stethoscope me-2"></i>Admin
    </a>
    <ul class="nav nav-pills flex-column mb-auto">
        <li><a href="<?php echo SITE_URL; ?>/admin/dashboard.php" class="nav-link <?php echo $currentFile === 'dashboard.php' ? 'active' : ''; ?>"><i class="fa fa-home me-2"></i>Dashboard</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/patients.php" class="nav-link <?php echo $currentFile === 'patients.php' ? 'active' : ''; ?>"><i class="fa fa-user-injured me-2"></i>Patients</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/appointments.php" class="nav-link <?php echo $currentFile === 'appointments.php' ? 'active' : ''; ?>"><i class="fa fa-calendar-check me-2"></i>Appointments</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/financials.php" class="nav-link <?php echo $currentFile === 'financials.php' ? 'active' : ''; ?>"><i class="fa fa-dollar-sign me-2"></i>Financials</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/reports.php" class="nav-link <?php echo $currentFile === 'reports.php' ? 'active' : ''; ?>"><i class="fa fa-chart-bar me-2"></i>Reports</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/prescriptions.php" class="nav-link <?php echo $currentFile === 'prescriptions.php' ? 'active' : ''; ?>"><i class="fa fa-file-medical me-2"></i>Prescriptions</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/staff.php" class="nav-link <?php echo $currentFile === 'staff.php' ? 'active' : ''; ?>"><i class="fa fa-user-md me-2"></i>Staff & Roles</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/notifications.php" class="nav-link <?php echo $currentFile === 'notifications.php' ? 'active' : ''; ?>"><i class="fa fa-bell me-2"></i>Notifications</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/inventory.php" class="nav-link <?php echo $currentFile === 'inventory.php' ? 'active' : ''; ?>"><i class="fa fa-pills me-2"></i>Inventory</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/feedback.php" class="nav-link <?php echo $currentFile === 'feedback.php' ? 'active' : ''; ?>"><i class="fa fa-comment-medical me-2"></i>Feedback</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/lab_tests.php" class="nav-link <?php echo $currentFile === 'lab_tests.php' ? 'active' : ''; ?>"><i class="fa fa-vials me-2"></i>Lab Tests</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/booking.php" class="nav-link <?php echo $currentFile === 'booking.php' ? 'active' : ''; ?>"><i class="fa fa-calendar-alt me-2"></i>Bookings</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/emergency.php" class="nav-link <?php echo $currentFile === 'emergency.php' ? 'active' : ''; ?>"><i class="fa fa-ambulance me-2"></i>Emergency</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/insurance.php" class="nav-link <?php echo $currentFile === 'insurance.php' ? 'active' : ''; ?>"><i class="fa fa-shield-alt me-2"></i>Insurance</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/schedule.php" class="nav-link <?php echo $currentFile === 'schedule.php' ? 'active' : ''; ?>"><i class="fa fa-clock me-2"></i>Schedule</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/telemedicine.php" class="nav-link <?php echo $currentFile === 'telemedicine.php' ? 'active' : ''; ?>"><i class="fa fa-video me-2"></i>Telemedicine</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/analytics.php" class="nav-link <?php echo $currentFile === 'analytics.php' ? 'active' : ''; ?>"><i class="fa fa-chart-pie me-2"></i>Analytics</a></li>
    </ul>
    <hr class="bg-white">
    <a href="<?php echo SITE_URL; ?>/logout.php" class="btn btn-outline-light w-100"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
</nav>
