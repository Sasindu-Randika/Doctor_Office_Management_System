<?php
/**
 * migrate_passwords.php - Password Migration Script
 * 
 * The original database.sql used MD5() for sample passwords, but the login
 * system uses password_verify() which requires PHP's password_hash() format.
 * This script re-hashes all sample passwords to be compatible.
 * 
 * Run this script ONCE after importing database.sql.
 * Usage: php migrate_passwords.php
 */

require_once 'config.php';

echo "=== DocManage Password Migration Tool ===\n\n";

try {
    $db = get_db_connection();
    
    // Get all users with their current passwords
    $stmt = $db->query("SELECT id, email, password, role FROM users");
    $users = $stmt->fetchAll();
    
    $updated = 0;
    $skipped = 0;
    
    foreach ($users as $user) {
        $currentHash = $user['password'];
        
        // Check if password is already in PHP password_hash format
        if (password_get_info($currentHash)['algo'] !== 0) {
            echo "SKIP [ID:{$user['id']}] {$user['email']} - Already using PHP password hash\n";
            $skipped++;
            continue;
        }
        
        // Map known MD5 hashes to their plaintext passwords
        $plaintextPassword = null;
        
        switch ($user['email']) {
            case 'admin@docmanage.com':
                $plaintextPassword = 'admin123';
                break;
            case 'dr.smith@docmanage.com':
                $plaintextPassword = 'doctor123';
                break;
            case 'dr.johnson@docmanage.com':
                $plaintextPassword = 'doctor456';
                break;
            case 'dr.brown@docmanage.com':
                $plaintextPassword = 'doctor789';
                break;
            case 'jane@example.com':
                $plaintextPassword = 'patient123';
                break;
            case 'john@example.com':
                $plaintextPassword = 'patient456';
                break;
            case 'mary@example.com':
                $plaintextPassword = 'patient789';
                break;
            case 'robert@example.com':
                $plaintextPassword = 'patient101';
                break;
            default:
                // For unknown users, generate a random password
                $plaintextPassword = 'changeme123';
                echo "WARN [ID:{$user['id']}] {$user['email']} - Unknown user, setting password to 'changeme123'\n";
                break;
        }
        
        // Re-hash with PHP's password_hash
        $newHash = password_hash($plaintextPassword, PASSWORD_DEFAULT);
        
        $updateStmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $updateStmt->execute([$newHash, $user['id']]);
        
        echo "OK   [ID:{$user['id']}] {$user['email']} ({$user['role']}) - Password re-hashed successfully\n";
        $updated++;
    }
    
    echo "\n=== Migration Complete ===\n";
    echo "Updated: {$updated} users\n";
    echo "Skipped: {$skipped} users\n";
    echo "\nTest Credentials:\n";
    echo "  Admin:  admin@docmanage.com / admin123\n";
    echo "  Doctor: dr.smith@docmanage.com / doctor123\n";
    echo "  Patient: jane@example.com / patient123\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}