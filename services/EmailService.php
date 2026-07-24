<?php
/**
 * services/EmailService.php - Email Notification Service
 * Doctor's Office Management System
 * 
 * Handles sending email notifications for:
 * - Appointment reminders
 * - Prescription notifications
 * - Lab result availability
 * - Account registration confirmations
 * 
 * Uses PHP's built-in mail() function as fallback.
 * For production, configure SMTP settings in config.php.
 */

class EmailService {
    
    private $fromEmail;
    private $fromName;
    private $smtpHost;
    private $smtpPort;
    private $smtpUsername;
    private $smtpPassword;
    
    /**
     * Constructor - loads email config from constants
     */
    public function __construct() {
        $this->fromEmail = defined('FROM_EMAIL') ? FROM_EMAIL : 'noreply@docmanage.com';
        $this->fromName = defined('FROM_NAME') ? FROM_NAME : 'DocManage System';
        $this->smtpHost = defined('SMTP_HOST') ? SMTP_HOST : 'localhost';
        $this->smtpPort = defined('SMTP_PORT') ? SMTP_PORT : 587;
        $this->smtpUsername = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
        $this->smtpPassword = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
    }
    
    /**
     * Send an appointment reminder email
     * @param string $patientEmail Patient's email
     * @param string $patientName Patient's name
     * @param string $doctorName Doctor's name
     * @param string $date Appointment date
     * @param string $time Appointment time
     * @return bool Success status
     */
    public function sendAppointmentReminder($patientEmail, $patientName, $doctorName, $date, $time) {
        $subject = 'Appointment Reminder - DocManage';
        $message = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <div style='max-width: 600px; margin: 0 auto; background: #f8f9fa; padding: 20px; border-radius: 8px;'>
                <div style='text-align: center; padding: 20px; background: #0d6efd; color: white; border-radius: 8px 8px 0 0;'>
                    <h2 style='margin: 0;'><i class='fa-solid fa-stethoscope'></i> DocManage</h2>
                </div>
                <div style='background: white; padding: 20px; border-radius: 0 0 8px 8px;'>
                    <h3>Appointment Reminder</h3>
                    <p>Dear {$patientName},</p>
                    <p>This is a friendly reminder of your upcoming appointment:</p>
                    <table style='width: 100%; border-collapse: collapse; margin: 15px 0;'>
                        <tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>Doctor</td><td style='padding: 8px; border: 1px solid #ddd;'>{$doctorName}</td></tr>
                        <tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>Date</td><td style='padding: 8px; border: 1px solid #ddd;'>{$date}</td></tr>
                        <tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>Time</td><td style='padding: 8px; border: 1px solid #ddd;'>{$time}</td></tr>
                    </table>
                    <p><strong>Please arrive 15 minutes early.</strong></p>
                    <p>If you need to reschedule, please contact us.</p>
                    <hr style='border: none; border-top: 1px solid #eee;'>
                    <p style='color: #666; font-size: 12px;'>This is an automated message from DocManage. Please do not reply directly.</p>
                </div>
            </div>
        </body>
        </html>";
        
        return $this->sendEmail($patientEmail, $patientName, $subject, $message);
    }
    
    /**
     * Send lab result notification
     * @param string $patientEmail Patient's email
     * @param string $patientName Patient's name
     * @param string $testName Name of the lab test
     * @param string $status Status of results
     * @return bool Success status
     */
    public function sendLabResultNotification($patientEmail, $patientName, $testName, $status) {
        $subject = 'Lab Results Available - DocManage';
        $statusText = $status === 'completed' ? 'are now available' : 'require review';
        $message = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                <h3>Lab Results Update</h3>
                <p>Dear {$patientName},</p>
                <p>Your lab test results for <strong>{$testName}</strong> {$statusText}.</p>
                <p><a href='" . SITE_URL . "/patient/lab_reports.php' style='background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Results</a></p>
                <hr>
                <p style='color: #666; font-size: 12px;'>DocManage - Doctor's Office Management System</p>
            </div>
        </body>
        </html>";
        
        return $this->sendEmail($patientEmail, $patientName, $subject, $message);
    }
    
    /**
     * Send prescription notification
     * @param string $patientEmail Patient's email
     * @param string $patientName Patient's name
     * @param string $medicines List of prescribed medicines
     * @param string $doctorName Prescribing doctor
     * @return bool Success status
     */
    public function sendPrescriptionNotification($patientEmail, $patientName, $medicines, $doctorName) {
        $subject = 'New Prescription - DocManage';
        $message = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                <h3>New Prescription Available</h3>
                <p>Dear {$patientName},</p>
                <p>Dr. {$doctorName} has issued a new prescription for you:</p>
                <p><strong>Medicines:</strong> {$medicines}</p>
                <p><a href='" . SITE_URL . "/patient/prescriptions.php' style='background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Prescription</a></p>
                <hr>
                <p style='color: #666; font-size: 12px;'>DocManage - Doctor's Office Management System</p>
            </div>
        </body>
        </html>";
        
        return $this->sendEmail($patientEmail, $patientName, $subject, $message);
    }
    
    /**
     * Send welcome email to new patients
     * @param string $email New patient's email
     * @param string $name New patient's name
     * @return bool Success status
     */
    public function sendWelcomeEmail($email, $name) {
        $subject = 'Welcome to DocManage!';
        $message = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                <h2 style='color: #0d6efd;'>Welcome to DocManage!</h2>
                <p>Dear {$name},</p>
                <p>Thank you for registering with DocManage Medical Center. Your account has been created successfully.</p>
                <p>You can now:</p>
                <ul>
                    <li>Book appointments online</li>
                    <li>View your prescriptions and lab results</li>
                    <li>Manage your insurance information</li>
                    <li>Provide feedback after visits</li>
                </ul>
                <p><a href='" . SITE_URL . "/login.php' style='background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Login to Your Account</a></p>
                <hr>
                <p style='color: #666; font-size: 12px;'>DocManage - Doctor's Office Management System</p>
            </div>
        </body>
        </html>";
        
        return $this->sendEmail($email, $name, $subject, $message);
    }
    
    /**
     * Core email sending method
     * @param string $to Recipient email
     * @param string $toName Recipient name
     * @param string $subject Email subject
     * @param string $htmlBody HTML message body
     * @return bool Success status
     */
    private function sendEmail($to, $toName, $subject, $htmlBody) {
        // Check if mailing is enabled - prevents errors when no mail server is configured
        if (!defined('MAIL_ENABLED') || !MAIL_ENABLED) {
            // Log as pending so emails will be sent when mail is configured
            $this->logNotification($to, $subject, 'pending');
            return true; // Return true so the application flow continues
        }
        
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$this->fromName} <{$this->fromEmail}>\r\n";
        $headers .= "Reply-To: {$this->fromEmail}\r\n";
        $headers .= "X-Mailer: DocManage/" . SITE_VERSION . "\r\n";
        
        try {
            // Suppress warnings and use error control to handle missing mail server gracefully
            $result = @mail($to, $subject, $htmlBody, $headers);
            
            if (!$result) {
                $error = error_get_last();
                $errorMessage = $error ? $error['message'] : 'Unknown mail error';
                error_log("Email sending failed silently: " . $errorMessage);
                $this->logNotification($to, $subject, 'failed');
                return false;
            }
            
            // Log the notification in database
            $this->logNotification($to, $subject, 'sent');
            return true;
        } catch (Exception $e) {
            error_log("Email sending failed: " . $e->getMessage());
            $this->logNotification($to, $subject, 'failed');
            return false;
        }
    }
    
    /**
     * Log notification to database
     * @param string $recipient Email recipient
     * @param string $subject Email subject
     * @param string $status 'sent' or 'failed'
     */
    private function logNotification($recipient, $subject, $status) {
        try {
            // Find user by email
            $stmt = execute_query("SELECT id FROM users WHERE email = ?", [$recipient]);
            $user = $stmt->fetch();
            
            if ($user) {
                $sql = "INSERT INTO notifications (user_id, title, message, type, status, created_at) 
                        VALUES (?, ?, ?, 'email', ?, NOW())";
                execute_query($sql, [$user['id'], $subject, $subject, $status]);
            }
        } catch (Exception $e) {
            error_log("Failed to log notification: " . $e->getMessage());
        }
    }
    
    /**
     * Send appointment reminder for all tomorrow's appointments
     * @return int Number of reminders sent
     */
    public function sendBatchReminders() {
        $sent = 0;
        try {
            $tomorrow = date('Y-m-d', strtotime('+1 day'));
            $sql = "
                SELECT a.*, 
                       pu.email as patient_email, pu.full_name as patient_name,
                       du.full_name as doctor_name
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN users pu ON p.user_id = pu.id
                JOIN doctors d ON a.doctor_id = d.id
                JOIN users du ON d.user_id = du.id
                WHERE a.appointment_date = ? AND a.status = 'scheduled'
            ";
            $appointments = fetch_all_records($sql, [$tomorrow]);
            
            foreach ($appointments as $apt) {
                $success = $this->sendAppointmentReminder(
                    $apt['patient_email'],
                    $apt['patient_name'],
                    $apt['doctor_name'],
                    formatDate($apt['appointment_date']),
                    formatTime($apt['appointment_time'])
                );
                if ($success) $sent++;
            }
        } catch (Exception $e) {
            error_log("Batch reminder sending failed: " . $e->getMessage());
        }
        return $sent;
    }
}
