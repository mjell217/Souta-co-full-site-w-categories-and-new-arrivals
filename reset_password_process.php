<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$email = trim($_POST['email'] ?? '');
$reset_code = trim($_POST['reset_code'] ?? '');
$new_password = $_POST['new_password'] ?? '';

// Validation
if (empty($email) || empty($reset_code) || empty($new_password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// Validate password strength
if (strlen($new_password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit();
}

if (!preg_match('/[A-Z]/', $new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one capital letter']);
    exit();
}

if (!preg_match('/[0-9]/', $new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one number']);
    exit();
}

if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one special character']);
    exit();
}

// Check reset token
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_token_expiry > NOW()");
$stmt->bind_param("ss", $email, $reset_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired reset code']);
    exit();
}

$user = $result->fetch_assoc();

// Hash new password
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Update password and clear reset token
$stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
$stmt->bind_param("si", $hashed_password, $user['id']);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to reset password. Please try again.']);
}

$stmt->close();
$conn->close();
?>