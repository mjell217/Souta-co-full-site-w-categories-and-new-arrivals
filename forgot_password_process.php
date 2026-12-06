<?php
session_start();
require_once 'config.php';
require_once 'send_email.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$email = trim($_POST['email'] ?? '');

// Validation
if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email is required']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit();
}

// Check if email exists
$stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email = ? AND is_verified = 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Email not found or not verified']);
    exit();
}

$user = $result->fetch_assoc();

// Generate 6-digit reset code
$reset_code = sprintf("%06d", mt_rand(0, 999999));
$reset_token_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

// Update user with reset token
$stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE email = ?");
$stmt->bind_param("sss", $reset_code, $reset_token_expiry, $email);

if ($stmt->execute()) {
    // Send email with reset code
    $subject = "Password Reset Code - Souta.co";
    $message = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #667eea;'>Password Reset Request</h2>
            <p>Hello " . htmlspecialchars($user['full_name']) . ",</p>
            <p>You requested to reset your password. Use the code below to reset your password:</p>
            <div style='background: #f7f9fc; padding: 20px; text-align: center; border-radius: 8px; margin: 20px 0;'>
                <h1 style='color: #667eea; font-size: 36px; letter-spacing: 10px; margin: 0;'>" . $reset_code . "</h1>
            </div>
            <p><strong>This code will expire in 15 minutes.</strong></p>
            <p>If you didn't request this, please ignore this email.</p>
            <hr style='border: none; border-top: 1px solid #e1e8ed; margin: 30px 0;'>
            <p style='color: #666; font-size: 12px;'>This is an automated message from Souta.co</p>
        </div>
    </body>
    </html>
    ";
    
    if (sendEmail($email, $user['full_name'], $subject, $message)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Reset code sent to your email'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to send email. Please try again.'
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to generate reset code. Please try again.']);
}

$stmt->close();
$conn->close();
?>