<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$email = trim($_POST['email'] ?? '');
$verification_code = trim($_POST['verification_code'] ?? '');

// Validation
if (empty($email) || empty($verification_code)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// Check verification code
$stmt = $conn->prepare("SELECT id, is_verified FROM users WHERE email = ? AND verification_code = ?");
$stmt->bind_param("ss", $email, $verification_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid verification code']);
    exit();
}

$user = $result->fetch_assoc();

if ($user['is_verified'] == 1) {
    echo json_encode(['success' => false, 'message' => 'Account already verified']);
    exit();
}

// Update user as verified
$stmt = $conn->prepare("UPDATE users SET is_verified = 1, verification_code = NULL WHERE id = ?");
$stmt->bind_param("i", $user['id']);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Email verified successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Verification failed. Please try again.']);
}

$stmt->close();
$conn->close();
?>