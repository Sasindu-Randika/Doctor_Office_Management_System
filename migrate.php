<?php
require_once 'config.php';
require_once 'includes/init.php';

try {
    $db = getDBConnection();
    
    // Create table
    $db->exec("
        CREATE TABLE IF NOT EXISTS specializations (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) UNIQUE NOT NULL,
            base_fee DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    echo "Table created successfully.\n";
    
    // Migrate data
    $stmt = $db->prepare("INSERT IGNORE INTO specializations (name, base_fee) VALUES (?, ?)");
    foreach (DOCTOR_SPECIALIZATIONS as $name => $fee) {
        $stmt->execute([$name, $fee]);
    }
    
    echo "Data migrated successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
