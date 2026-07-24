<?php
/**
 * includes/navbar.php - Public Navbar (for login/register/index pages)
 * Doctor's Office Management System
 */
?>
<nav class="navbar navbar-expand-lg navbar-light navbar-public py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center fw-bold fs-3" href="<?php echo $basePath ?? ''; ?>index.php">
            <i class="fa-solid fa-stethoscope text-primary me-2"></i>
            <span class="gradient-text">DocManage</span>
        </a>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a href="<?php echo $basePath ?? ''; ?>index.php" class="nav-link px-3">Home</a></li>
                <li class="nav-item"><a href="<?php echo $basePath ?? ''; ?>about.php" class="nav-link px-3">About Us</a></li>
                <li class="nav-item"><a href="<?php echo $basePath ?? ''; ?>contact.php" class="nav-link px-3">Contact Us</a></li>
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <span class="nav-link text-muted me-2">
                            <i class="fa-solid fa-circle-user text-primary me-1"></i> Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>
                        </span>
                    </li>
                    <li class="nav-item mt-2 mt-lg-0">
                        <?php 
                        $dashboardUrl = 'index.php';
                        if (isset($_SESSION['user_role'])) {
                            $dashboardUrl = match($_SESSION['user_role']) {
                                'admin' => 'admin/dashboard.php',
                                'doctor' => 'doctor/dashboard.php',
                                'patient' => 'patient/dashboard.php',
                                default => 'index.php'
                            };
                        }
                        ?>
                        <a href="<?php echo ($basePath ?? '') . $dashboardUrl; ?>" class="btn btn-primary btn-sm rounded-pill px-3 py-2 text-white me-2">
                            <i class="fa-solid fa-gauge me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item mt-2 mt-lg-0">
                        <a href="<?php echo $basePath ?? ''; ?>logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-2">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a href="<?php echo $basePath ?? ''; ?>login.php" class="nav-link px-3">Login</a></li>
                    <li class="nav-item mt-2 mt-lg-0"><a href="<?php echo $basePath ?? ''; ?>register.php" class="btn btn-primary btn-sm rounded-pill px-4 py-2 ms-lg-2 text-white shadow-sm">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
