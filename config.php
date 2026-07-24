<?php
/**
 * config.php - Database Configuration and Utility Functions
 * Doctor's Office Management System
 * Procedural PHP Implementation
 */

// ============================================================================
// DATABASE CONFIGURATION
// ============================================================================

// Database connection parameters
define('DB_HOST', 'localhost');
define('DB_NAME', 'doctor_office_management');
define('DB_USER', 'root');
define('DB_PASS', '#CaK8011sg*');
define('DB_CHARSET', 'utf8mb4');
define('DB_PORT', 3306);

// Site configuration
define('SITE_URL', 'http://localhost/doctor_office_management');
define('SITE_NAME', 'DocManage');
define('SITE_VERSION', '1.0.0');
define('SITE_DESCRIPTION', 'Modern Doctor\'s Office Management System');

// Security configuration
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour
define('SESSION_LIFETIME', 7200); // 2 hours
define('PASSWORD_MIN_LENGTH', 8);

// File upload configuration
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'txt']);
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Pagination configuration
define('DEFAULT_RECORDS_PER_PAGE', 10);
define('MAX_RECORDS_PER_PAGE', 100);

// Email configuration (for future use)
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('FROM_EMAIL', 'noreply@docmanage.com');
define('FROM_NAME', 'DocManage System');
define('MAIL_ENABLED', false); // Set to true when a mail server is configured

// ============================================================================
// SESSION CONFIGURATION
// ============================================================================

// Secure session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
ini_set('session.cookie_lifetime', SESSION_LIFETIME);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================================
// DATABASE CONNECTION FUNCTIONS
// ============================================================================

/**
 * Get database connection (singleton pattern)
 * @return PDO Database connection object
 */
function get_db_connection() {
    static $connection = null;
    
    if ($connection === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
                PDO::ATTR_TIMEOUT => 30
            ];
            
            $connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }
    
    return $connection;
}

/**
 * Test database connection
 * @return bool True if connection successful, false otherwise
 */
function test_db_connection() {
    try {
        $db = get_db_connection();
        $stmt = $db->query("SELECT 1");
        return $stmt !== false;
    } catch (PDOException $e) {
        error_log("Database test failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Close database connection
 */
function close_db_connection() {
    $connection = get_db_connection();
    $connection = null;
}

// ============================================================================
// DATABASE UTILITY FUNCTIONS
// ============================================================================

/**
 * Execute a prepared statement
 * @param string $sql SQL query
 * @param array $params Parameters for prepared statement
 * @return PDOStatement Executed statement
 */
function execute_query($sql, $params = []) {
    try {
        $db = get_db_connection();
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query execution failed: " . $e->getMessage() . " SQL: " . $sql);
        throw new Exception("Database query failed.");
    }
}

/**
 * Fetch all records from a query
 * @param string $sql SQL query
 * @param array $params Parameters for prepared statement
 * @return array Array of records
 */
function fetch_all_records($sql, $params = []) {
    $stmt = execute_query($sql, $params);
    return $stmt->fetchAll();
}

/**
 * Fetch single record from a query
 * @param string $sql SQL query
 * @param array $params Parameters for prepared statement
 * @return array|false Single record or false if not found
 */
function fetch_single_record($sql, $params = []) {
    $stmt = execute_query($sql, $params);
    return $stmt->fetch();
}

/**
 * Insert a new record
 * @param string $table Table name
 * @param array $data Data to insert
 * @return int Last insert ID
 */
function insert_record($table, $data) {
    $columns = implode(',', array_keys($data));
    $placeholders = ':' . implode(', :', array_keys($data));
    $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
    
    $stmt = execute_query($sql, $data);
    return get_db_connection()->lastInsertId();
}

/**
 * Update records
 * @param string $table Table name
 * @param array $data Data to update
 * @param string $where WHERE clause
 * @param array $where_params Parameters for WHERE clause
 * @return int Number of affected rows
 */
function update_record($table, $data, $where, $where_params = []) {
    $set_clause = implode(', ', array_map(function($key) {
        return "{$key} = :{$key}";
    }, array_keys($data)));
    
    $sql = "UPDATE {$table} SET {$set_clause} WHERE {$where}";
    $params = array_merge($data, $where_params);
    
    $stmt = execute_query($sql, $params);
    return $stmt->rowCount();
}

/**
 * Delete records
 * @param string $table Table name
 * @param string $where WHERE clause
 * @param array $params Parameters for WHERE clause
 * @return int Number of affected rows
 */
function delete_record($table, $where, $params = []) {
    $sql = "DELETE FROM {$table} WHERE {$where}";
    $stmt = execute_query($sql, $params);
    return $stmt->rowCount();
}

/**
 * Count records in a table
 * @param string $table Table name
 * @param string $where WHERE clause (optional)
 * @param array $params Parameters for WHERE clause
 * @return int Number of records
 */
function count_records($table, $where = '', $params = []) {
    $sql = "SELECT COUNT(*) as count FROM {$table}";
    if (!empty($where)) {
        $sql .= " WHERE {$where}";
    }
    
    $result = fetch_single_record($sql, $params);
    return (int)$result['count'];
}

// ============================================================================
// INPUT VALIDATION AND SANITIZATION FUNCTIONS
// ============================================================================

/**
 * Sanitize input data
 * @param mixed $data Data to sanitize
 * @return mixed Sanitized data
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number
 * @param string $phone Phone number to validate
 * @return bool True if valid, false otherwise
 */
function validate_phone($phone) {
    return preg_match('/^[\+]?[1-9][\d]{0,15}$/', $phone);
}

/**
 * Validate password strength
 * @param string $password Password to validate
 * @return bool True if valid, false otherwise
 */
function validate_password($password) {
    return strlen($password) >= PASSWORD_MIN_LENGTH && 
           preg_match('/[A-Z]/', $password) && 
           preg_match('/[a-z]/', $password) && 
           preg_match('/[0-9]/', $password);
}

/**
 * Validate date format
 * @param string $date Date to validate
 * @param string $format Date format (default: Y-m-d)
 * @return bool True if valid, false otherwise
 */
function validate_date($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Validate time format
 * @param string $time Time to validate
 * @param string $format Time format (default: H:i)
 * @return bool True if valid, false otherwise
 */
function validate_time($time, $format = 'H:i') {
    $d = DateTime::createFromFormat($format, $time);
    return $d && $d->format($format) === $time;
}

// ============================================================================
// AUTHENTICATION AND AUTHORIZATION FUNCTIONS
// ============================================================================

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function is_user_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require user to be logged in
 */
function require_login() {
    if (!is_user_logged_in()) {
        redirect_to('login.php');
    }
}

/**
 * Get current user role
 * @return string|null User role or null if not logged in
 */
function get_user_role() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Require specific user role
 * @param array $allowed_roles Array of allowed roles
 */
function require_role($allowed_roles) {
    require_login();
    if (!in_array(get_user_role(), $allowed_roles)) {
        redirect_to('index.php');
    }
}

/**
 * Check if user has specific role
 * @param string $role Role to check
 * @return bool True if user has role, false otherwise
 */
function has_role($role) {
    return get_user_role() === $role;
}

/**
 * Get current user ID
 * @return int|null User ID or null if not logged in
 */
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current patient ID
 * @return int|null Patient ID or null if not logged in or not patient
 */
function get_current_patient_id() {
    return $_SESSION['patient_id'] ?? null;
}

/**
 * Get current doctor ID
 * @return int|null Doctor ID or null if not logged in or not doctor
 */
function get_current_doctor_id() {
    return $_SESSION['doctor_id'] ?? null;
}

// ============================================================================
// FORMATTING FUNCTIONS
// ============================================================================

/**
 * Format date for display
 * @param string $date Date to format
 * @param string $format Output format (default: M d, Y)
 * @return string Formatted date
 */
function format_date($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Format datetime for display
 * @param string $datetime Datetime to format
 * @param string $format Output format (default: M d, Y g:i A)
 * @return string Formatted datetime
 */
function format_datetime($datetime, $format = 'M d, Y g:i A') {
    return date($format, strtotime($datetime));
}

/**
 * Format time for display
 * @param string $time Time to format
 * @param string $format Output format (default: g:i A)
 * @return string Formatted time
 */
function format_time($time, $format = 'g:i A') {
    return date($format, strtotime($time));
}

/**
 * Format currency
 * @param float $amount Amount to format
 * @param string $currency Currency symbol (default: $)
 * @return string Formatted currency
 */
function format_currency($amount, $currency = '$') {
    return $currency . number_format($amount, 2);
}

/**
 * Format phone number
 * @param string $phone Phone number to format
 * @return string Formatted phone number
 */
function format_phone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) == 10) {
        return '(' . substr($phone, 0, 3) . ') ' . substr($phone, 3, 3) . '-' . substr($phone, 6);
    }
    return $phone;
}

// ============================================================================
// GENERATOR FUNCTIONS
// ============================================================================

/**
 * Generate unique invoice number
 * @return string Generated invoice number
 */
function generate_invoice_number() {
    return 'INV' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Generate unique patient ID
 * @return string Generated patient ID
 */
function generate_patient_id() {
    return 'PAT' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Generate unique appointment ID
 * @return string Generated appointment ID
 */
function generate_appointment_id() {
    return 'APT' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Generate unique prescription ID
 * @return string Generated prescription ID
 */
function generate_prescription_id() {
    return 'PRES' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Generate random password
 * @param int $length Password length (default: 12)
 * @return string Generated password
 */
function generate_random_password($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    return substr(str_shuffle($chars), 0, $length);
}

// ============================================================================
// MESSAGE AND NOTIFICATION FUNCTIONS
// ============================================================================

/**
 * Set flash message
 * @param string $message Message content
 * @param string $type Message type (success, error, warning, info)
 */
function set_message($message, $type = 'info') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

/**
 * Get and clear flash message
 * @return array|null Message array with 'message' and 'type' keys, or null
 */
function get_message() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'] ?? 'info';
        unset($_SESSION['message'], $_SESSION['message_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

/**
 * Display message if exists
 * @return string HTML for message display
 */
function display_message() {
    $message = get_message();
    if ($message) {
        $alert_class = match($message['type']) {
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info',
            default => 'alert-info'
        };
        
        return '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">' .
               htmlspecialchars($message['message']) .
               '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' .
               '</div>';
    }
    return '';
}

// ============================================================================
// PAGINATION FUNCTIONS
// ============================================================================

/**
 * Calculate pagination data
 * @param int $total_records Total number of records
 * @param int $records_per_page Records per page
 * @param int $current_page Current page number
 * @return array Pagination data
 */
function get_pagination($total_records, $records_per_page, $current_page) {
    $total_pages = ceil($total_records / $records_per_page);
    $offset = ($current_page - 1) * $records_per_page;
    
    return [
        'total_pages' => $total_pages,
        'offset' => $offset,
        'current_page' => $current_page,
        'has_prev' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'total_records' => $total_records,
        'records_per_page' => $records_per_page,
        'start_record' => $offset + 1,
        'end_record' => min($offset + $records_per_page, $total_records)
    ];
}

/**
 * Generate pagination HTML
 * @param array $pagination Pagination data
 * @param string $base_url Base URL for pagination links
 * @return string HTML for pagination
 */
function generate_pagination_html($pagination, $base_url = '') {
    if ($pagination['total_pages'] <= 1) {
        return '';
    }
    
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous button
    if ($pagination['has_prev']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($pagination['current_page'] - 1) . '">Previous</a></li>';
    }
    
    // Page numbers
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pagination['current_page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $base_url . '?page=' . $i . '">' . $i . '</a></li>';
    }
    
    // Next button
    if ($pagination['has_next']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($pagination['current_page'] + 1) . '">Next</a></li>';
    }
    
    $html .= '</ul></nav>';
    return $html;
}

// ============================================================================
// CSRF PROTECTION FUNCTIONS
// ============================================================================

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token']) || 
        !isset($_SESSION['csrf_token_time']) || 
        (time() - $_SESSION['csrf_token_time']) > CSRF_TOKEN_LIFETIME) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 * @param string $token Token to validate
 * @return bool True if valid, false otherwise
 */
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && 
           isset($_SESSION['csrf_token_time']) &&
           (time() - $_SESSION['csrf_token_time']) <= CSRF_TOKEN_LIFETIME &&
           hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token input field
 * @return string HTML input field with CSRF token
 */
function csrf_token_field() {
    return '<input type="hidden" name="csrf_token" value="' . generate_csrf_token() . '">';
}

// ============================================================================
// FILE UPLOAD FUNCTIONS
// ============================================================================

/**
 * Upload file with validation
 * @param array $file $_FILES array element
 * @param string $directory Upload directory
 * @param array $allowed_types Allowed file types
 * @return string Uploaded file path
 */
function upload_file($file, $directory = '', $allowed_types = ALLOWED_FILE_TYPES) {
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid parameters.');
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            throw new RuntimeException('No file sent.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new RuntimeException('Exceeded filesize limit.');
        default:
            throw new RuntimeException('Unknown errors.');
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('Exceeded filesize limit.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($file['tmp_name']);
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, $allowed_types)) {
        throw new RuntimeException('Invalid file format.');
    }

    $filename = sprintf('%s.%s', sha1_file($file['tmp_name']), $extension);
    $upload_path = UPLOAD_PATH . $directory . $filename;

    if (!is_dir(UPLOAD_PATH . $directory)) {
        mkdir(UPLOAD_PATH . $directory, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    return $upload_path;
}

/**
 * Delete uploaded file
 * @param string $file_path File path to delete
 * @return bool True if deleted, false otherwise
 */
function delete_uploaded_file($file_path) {
    if (file_exists($file_path)) {
        return unlink($file_path);
    }
    return false;
}

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================

/**
 * Redirect to URL
 * @param string $url URL to redirect to
 */
function redirect_to($url) {
    header("Location: " . SITE_URL . "/" . $url);
    exit();
}

/**
 * Log activity
 * @param int $user_id User ID
 * @param string $action Action performed
 * @param string $details Additional details
 */
function log_activity($user_id, $action, $details = '') {
    try {
        $sql = "INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())";
        execute_query($sql, [$user_id, $action, $details]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

/**
 * Handle errors
 * @param string $message Error message
 * @param int $code HTTP status code
 */
function handle_error($message, $code = 500) {
    http_response_code($code);
    error_log($message);
    die(json_encode(['error' => $message]));
}

/**
 * Get current timestamp
 * @return string Current timestamp in MySQL format
 */
function get_current_timestamp() {
    return date('Y-m-d H:i:s');
}

/**
 * Get current date
 * @return string Current date in MySQL format
 */
function get_current_date() {
    return date('Y-m-d');
}

/**
 * Calculate age from birthdate
 * @param string $birthdate Birthdate in Y-m-d format
 * @return int Age in years
 */
function calculate_age($birthdate) {
    $today = new DateTime();
    $birth = new DateTime($birthdate);
    return $today->diff($birth)->y;
}

/**
 * Check if date is in the past
 * @param string $date Date to check
 * @return bool True if in past, false otherwise
 */
function is_past_date($date) {
    return strtotime($date) < time();
}

/**
 * Check if date is in the future
 * @param string $date Date to check
 * @return bool True if in future, false otherwise
 */
function is_future_date($date) {
    return strtotime($date) > time();
}

// ============================================================================
// DATABASE INITIALIZATION
// ============================================================================

/**
 * Initialize database tables if they don't exist
 */
function initialize_database() {
    $db = get_db_connection();
    
    // Check if tables exist
    $stmt = $db->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        // Tables don't exist, redirect to setup
        redirect_to('setup.php');
    }
}

// Initialize database on include
initialize_database();

// ============================================================================
// BACKWARD COMPATIBILITY FUNCTIONS
// ============================================================================

// Alias functions for backward compatibility
function getDBConnection() { return get_db_connection(); }
function sanitizeInput($data) { return sanitize_input($data); }
function redirectTo($url) { return redirect_to($url); }
function isLoggedIn() { return is_user_logged_in(); }
function requireLogin() { return require_login(); }
function getUserRole() { return get_user_role(); }
function requireRole($roles) { return require_role($roles); }
function formatDate($date) { return format_date($date); }
function formatDateTime($datetime) { return format_datetime($datetime); }
function formatTime($time) { return format_time($time); }
function generateInvoiceNumber() { return generate_invoice_number(); }
function setMessage($message, $type) { return set_message($message, $type); }
function getMessage() { return get_message(); }
function getPagination($total, $per_page, $current) { return get_pagination($total, $per_page, $current); }
function generateCSRFToken() { return generate_csrf_token(); }
function validateCSRFToken($token) { return validate_csrf_token($token); }

/**
 * Translation function for multi-language support
 * @param string $key Translation key
 * @param array $replacements Optional replacements (e.g., [':name' => 'John'])
 * @return string Translated text
 */
function __($key, $replacements = []) {
    static $translations = null;
    
    if ($translations === null) {
        // Load user's preferred language from session or default to English
        $lang = $_SESSION['language'] ?? 'en';
        $langFile = __DIR__ . "/lang/{$lang}.php";
        
        if (file_exists($langFile)) {
            $translations = require $langFile;
        } else {
            $translations = require __DIR__ . "/lang/en.php";
        }
    }
    
    $text = $translations[$key] ?? $key;
    
    // Apply replacements
    if (!empty($replacements)) {
        $text = strtr($text, $replacements);
    }
    
    return $text;
}

/**
 * Get session fingerprint for security
 * @return string Session fingerprint hash
 */
function get_session_fingerprint() {
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $acceptLang = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    return sha1($userAgent . $ip . $acceptLang);
}

/**
 * Verify session fingerprint to prevent session hijacking
 * @return bool True if fingerprint matches
 */
function verify_session_fingerprint() {
    if (!isset($_SESSION['fingerprint'])) {
        $_SESSION['fingerprint'] = get_session_fingerprint();
        return true;
    }
    return $_SESSION['fingerprint'] === get_session_fingerprint();
}

// ============================================================================
// SESSION SECURITY ENHANCEMENT
// ============================================================================

// Regenerate session ID periodically to prevent session fixation
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 300) { // Every 5 minutes
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Verify session fingerprint on every request (skip for login page)
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
if ($currentScript !== 'login.php' && isset($_SESSION['user_id']) && !verify_session_fingerprint()) {
    // Possible session hijacking - destroy session
    session_destroy();
    set_message('Your session appears to be compromised. Please login again.', 'error');
    if (!headers_sent()) {
        header('Location: ' . SITE_URL . '/login.php');
    }
    exit;
}

?>
