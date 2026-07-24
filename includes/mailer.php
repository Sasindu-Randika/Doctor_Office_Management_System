<?php
/**
 * includes/mailer.php - Native PHP SMTP Client
 * Doctor's Office Management System
 */

require_once __DIR__ . '/../config.php';

function send_email($to, $subject, $messageHTML) {
    if (!MAIL_ENABLED) {
        // If mail is disabled in config, simulate success
        error_log("MAIL_ENABLED is false. Simulated email to: $to. Subject: $subject");
        return true;
    }

    try {
        $host = SMTP_HOST;
        $port = SMTP_PORT;
        $username = SMTP_USERNAME;
        $password = SMTP_PASSWORD;
        $from = FROM_EMAIL;
        $fromName = FROM_NAME;

        // Create socket
        $socket = fsockopen($host, $port, $errno, $errstr, 15);
        if (!$socket) {
            throw new Exception("SMTP connection failed: $errno $errstr");
        }

        // Helper to read server response
        $readResponse = function($sock) {
            $data = '';
            while ($str = fgets($sock, 515)) {
                $data .= $str;
                if (substr($str, 3, 1) == ' ') {
                    break;
                }
            }
            return $data;
        };

        // Helper to send command
        $sendCommand = function($sock, $command, $expectedCode) use ($readResponse) {
            fputs($sock, $command . "\r\n");
            $response = $readResponse($sock);
            if (strpos($response, $expectedCode) !== 0) {
                throw new Exception("SMTP Error for command '$command': $response");
            }
            return $response;
        };

        $readResponse($socket); // Initial greeting
        $sendCommand($socket, "EHLO " . $_SERVER['SERVER_NAME'], '250');

        // Start TLS if supported
        if ($port == 587 || $port == 465) {
            $sendCommand($socket, "STARTTLS", '220');
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $sendCommand($socket, "EHLO " . $_SERVER['SERVER_NAME'], '250');
        }

        // Authenticate
        if (!empty($username) && !empty($password)) {
            $sendCommand($socket, "AUTH LOGIN", '334');
            $sendCommand($socket, base64_encode($username), '334');
            $sendCommand($socket, base64_encode($password), '235');
        }

        // Mail From
        $sendCommand($socket, "MAIL FROM:<$from>", '250');
        
        // Rcpt To
        $sendCommand($socket, "RCPT TO:<$to>", '250');

        // Data
        $sendCommand($socket, "DATA", '354');

        // Construct Headers and Body
        $boundary = md5(time());
        
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>\r\n";
        $headers .= "To: <$to>\r\n";
        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        // The email payload
        $payload = $headers . "\r\n" . $messageHTML . "\r\n.\r\n";
        
        fputs($socket, $payload);
        $response = $readResponse($socket);
        if (strpos($response, '250') !== 0) {
            throw new Exception("SMTP Error sending data: $response");
        }

        // Quit
        fputs($socket, "QUIT\r\n");
        fclose($socket);

        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}
