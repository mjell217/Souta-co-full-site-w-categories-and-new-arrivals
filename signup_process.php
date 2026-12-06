<?php
session_start();
require_once 'config.php';
require_once 'send_email.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$full_name = trim($_POST['full_name'] ?? '');
$contact_number = trim($_POST['contact_number'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validation
if (empty($full_name) || empty($contact_number) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit();
}

// Validate contact number
if (!preg_match('/^[0-9+\s\-()]+$/', $contact_number)) {
    echo json_encode(['success' => false, 'message' => 'Invalid contact number']);
    exit();
}

// Validate password strength
if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit();
}

if (!preg_match('/[A-Z]/', $password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one uppercase letter']);
    exit();
}

if (!preg_match('/[0-9]/', $password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one number']);
    exit();
}

if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one special character']);
    exit();
}

// Check if email already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit();
}

// Generate 6-digit verification code
$verification_code = sprintf("%06d", mt_rand(0, 999999));

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert user
$stmt = $conn->prepare("INSERT INTO users (full_name, contact_number, email, password, verification_code, is_verified) VALUES (?, ?, ?, ?, ?, 0)");
$stmt->bind_param("sssss", $full_name, $contact_number, $email, $hashed_password, $verification_code);

if ($stmt->execute()) {
    // Send verification email
    $subject = "Email Verification - Souta.co";
    $message = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
            <h2 style='color: #667eea;'>Welcome to Souta.co!</h2>
            <p>Hello " . htmlspecialchars($full_name) . ",</p>
            <p>Thank you for signing up! Please verify your email address using the code below:</p>
            <div style='background: #f7f9fc; padding: 20px; text-align: center; border-radius: 8px; margin: 20px 0;'>
                <h1 style='color: #667eea; font-size: 36px; letter-spacing: 10px; margin: 0;'>" . $verification_code . "</h1>
            </div>
            <p>Enter this code on the verification page to complete your registration.</p>
            <p>If you didn't create an account, please ignore this email.</p>
            <hr style='border: none; border-top: 1px solid #e1e8ed; margin: 30px 0;'>
            <p style='color: #666; font-size: 12px;'>This is an automated message from Souta.co Thrift Shop</p>
        </div>
    </body>
    </html>
    ";
    
    if (sendEmail($email, $full_name, $subject, $message)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Account created successfully. Please check your email for verification code.'
        ]);
    } else {
        // Even if email fails, account is created
        error_log("Failed to send verification email to: $email. Code: $verification_code");
        echo json_encode([
            'success' => true, 
            'message' => 'Account created. Verification code: ' . $verification_code . ' (Email sending failed - this is shown for development only)'
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
}

$stmt->close();
$conn->close();
?>