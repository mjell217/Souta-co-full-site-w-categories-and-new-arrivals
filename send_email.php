<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load Composer's autoloader (if using Composer)
// If not using Composer, download PHPMailer and include the files manually
if (file_exists('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    // Manual include if PHPMailer is in the same directory
    require_once 'PHPMailer/src/Exception.php';
    require_once 'PHPMailer/src/PHPMailer.php';
    require_once 'PHPMailer/src/SMTP.php';
}

// Load environment variables from .env file if it exists
function loadEnv($path) {
    if (!file_exists($path)) {
        return;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// Load .env file
loadEnv(__DIR__ . '/.env');

/**
 * Send email using PHPMailer
 * 
 * @param string $to_email Recipient email address
 * @param string $to_name Recipient name
 * @param string $subject Email subject
 * @param string $message Email message (HTML)
 * @return bool True if email sent successfully, false otherwise
 */
function sendEmail($to_email, $to_name, $subject, $message) {
    $mail = new PHPMailer(true);

    try {
        //===================================================================
        // SMTP CONFIGURATION
        //===================================================================
        
        // Get configuration from environment variables or use defaults
        $smtp_host = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
        $smtp_username = getenv('SMTP_USERNAME') ?: 'your-email@gmail.com';
        $smtp_password = getenv('SMTP_PASSWORD') ?: 'your-app-password';
        $smtp_port = getenv('SMTP_PORT') ?: 587;
        $smtp_from_email = getenv('SMTP_FROM_EMAIL') ?: $smtp_username;
        $smtp_from_name = getenv('SMTP_FROM_NAME') ?: 'Souta.co Thrift Shop';
        
        // Server settings
        $mail->isSMTP();
        $mail->Host       = $smtp_host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_username;
        $mail->Password   = $smtp_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtp_port;
        
        // Enable debug output for troubleshooting (set to 0 in production)
        // 0 = off, 1 = client messages, 2 = client and server messages
        $mail->SMTPDebug = 0;
        
        // Recipients
        $mail->setFrom($smtp_from_email, $smtp_from_name);
        $mail->addAddress($to_email, $to_name);
        $mail->addReplyTo($smtp_from_email, 'Souta.co Support');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags($message); // Plain text version
        
        // Character encoding
        $mail->CharSet = 'UTF-8';
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        // Log the error with detailed information
        error_log("Email sending failed to {$to_email}: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Alternative: Send email using PHP's mail() function
 * This is a simpler option but less reliable and might not work on all servers
 * 
 * @param string $to_email Recipient email address
 * @param string $to_name Recipient name
 * @param string $subject Email subject
 * @param string $message Email message (HTML)
 * @return bool True if email sent successfully, false otherwise
 */
function sendEmailSimple($to_email, $to_name, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Souta.co <noreply@souta.co>" . "\r\n";
    $headers .= "Reply-To: support@souta.co" . "\r\n";
    
    return mail($to_email, $subject, $message, $headers);
}
?>