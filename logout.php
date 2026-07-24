<?php
// logout.php - Logout Processing
require_once 'config.php';

// Destroy session
session_destroy();

// Redirect to home page
redirectTo('index.php');
?>


