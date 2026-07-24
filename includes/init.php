<?php
/**
 * includes/init.php - Application Initialization
 * Sets up common variables and dependencies for all pages.
 * Include this at the top of every page after config.php.
 */

// Set base path for template includes
// For root-level files (login.php, register.php, index.php): $basePath = ''
// For admin/dashboard.php: $basePath = '../'

$basePath = '';

// Detect if we're in a subdirectory and set base path accordingly
$scriptPath = $_SERVER['SCRIPT_NAME'];

// Simple approach: count directory depth from project root
if (preg_match('#/admin/|/doctor/|/patient/#', $scriptPath)) {
    // We're in a subdirectory, need to go up one level
    $basePath = '../';
} else {
    $basePath = '';
}

// Global Medical Center constants
const MEDICAL_CENTER_FEE = 1500;
?>