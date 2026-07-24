<?php
require_once 'config.php'; // Include the config file

// Test the database connection
if (test_db_connection()) {
    echo "Database connection successful!";
} else {
    echo "Database connection failed.";
}
?>