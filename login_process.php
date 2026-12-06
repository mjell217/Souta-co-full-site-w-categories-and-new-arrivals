<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['login_error'] = 'All fields are required.';
    header('Location: login.php');
    exit();
}

// Fetch user by email
$stmt = $conn->prepare("SELECT id, email, password, full_name, is_admin FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['login_error'] = 'Invalid email or password.';
    header('Location: login.php');
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Verify password against stored hash — no re-hashing here
if (!password_verify($password, $user['password'])) {
    $_SESSION['login_error'] = 'Invalid email or password.';
    header('Location: login.php');
    exit();
}

if ($user['is_admin'] != 1) {
    $_SESSION['login_error'] = 'Access denied. Admin only.';
    header('Location: login.php');
    exit();
}

// Success
$_SESSION['user_id']    = $user['id'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_name']  = $user['full_name'];
$_SESSION['is_admin']   = $user['is_admin'];

$conn->close();
header('Location: admin/dashboard.php');
exit();
?>
