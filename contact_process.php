<?php
session_start();
require_once 'config.php';

require_once 'send_email.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validation
if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit();
}

// Insert contact message
$stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $name, $email, $subject, $message);

if ($stmt->execute()) {
    // Send email to admin
    $admin_email = 'souta.co@admin.com'; // Admin email
    $admin_name = 'Souta.co Admin';
    
    $email_subject = "New Contact Message: " . $subject;
    $email_message = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #667eea;'>New Contact Message Received</h2>
            <div style='background: #f7f9fc; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <p><strong>From:</strong> " . htmlspecialchars($name) . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                <p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>
                <hr style='border: none; border-top: 1px solid #e1e8ed; margin: 15px 0;'>
                <p><strong>Message:</strong></p>
                <p>" . nl2br(htmlspecialchars($message)) . "</p>
            </div>
            <p style='color: #666; font-size: 12px;'>Received on: " . date('F j, Y g:i A') . "</p>
            <hr style='border: none; border-top: 1px solid #e1e8ed; margin: 30px 0;'>
            <p style='color: #666; font-size: 12px;'>This message was sent from the Souta.co contact form</p>
        </div>
    </body>
    </html>
    ";
    
    // Try to send email to admin
    $email_sent = sendEmail($admin_email, $admin_name, $email_subject, $email_message);
    
    if ($email_sent) {
        echo json_encode([
            'success' => true,
            'message' => 'Thank you for contacting us! We will get back to you soon.'
        ]);
    } else {
        // Message saved but email failed
        echo json_encode([
            'success' => true,
            'message' => 'Thank you for contacting us! Your message has been saved and we will get back to you soon.'
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send message. Please try again.']);
}

$stmt->close();
$conn->close();
?>