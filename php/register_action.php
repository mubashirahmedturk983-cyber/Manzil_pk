<?php
session_start();
require_once '../includes/db.php';

// Check if form submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../register.php");
    exit();
}

// Get form data
$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$cnic = trim($_POST['cnic'] ?? '');
$role = $_POST['role'] ?? 'buyer';
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// ===== VALIDATION =====
$errors = [];

// Full Name
if (strlen($fullname) < 3) {
    $errors[] = "Full name must be at least 3 characters";
}

// Email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email address";
}

// Check if email already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $errors[] = "Email already registered. Please login.";
}

// Phone
if (!preg_match('/^03[0-9]{2}-[0-9]{7}$/', $phone)) {
    $errors[] = "Invalid phone number format (e.g., 03XX-XXXXXXX)";
}

// CNIC
if (!preg_match('/^[0-9]{5}-[0-9]{7}-[0-9]$/', $cnic)) {
    $errors[] = "Invalid CNIC format (e.g., 12345-1234567-1)";
}

// Check if CNIC already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE cnic = ?");
$stmt->execute([$cnic]);
if ($stmt->fetch()) {
    $errors[] = "CNIC already registered";
}

// Password
if (strlen($password) < 6) {
    $errors[] = "Password must be at least 6 characters";
}

if ($password !== $confirm_password) {
    $errors[] = "Passwords do not match";
}

// Role
$allowed_roles = ['buyer', 'seller'];
if (!in_array($role, $allowed_roles)) {
    $errors[] = "Invalid role selected";
}

// ===== IF ERRORS =====
if (!empty($errors)) {
    $_SESSION['register_errors'] = $errors;
    $_SESSION['register_data'] = [
        'fullname' => $fullname,
        'email' => $email,
        'phone' => $phone,
        'cnic' => $cnic,
        'role' => $role
    ];
    header("Location: ../register.php");
    exit();
}

// ===== HASH PASSWORD =====
$password_hash = password_hash($password, PASSWORD_BCRYPT);

// ===== INSERT USER =====
try {
    $stmt = $pdo->prepare("
        INSERT INTO users (fullname, email, phone, cnic, password_hash, role, status, email_verified, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 'active', FALSE, NOW())
    ");
    
    $stmt->execute([$fullname, $email, $phone, $cnic, $password_hash, $role]);
    $user_id = $pdo->lastInsertId();
    
    // ===== CREATE SESSION =====
    $_SESSION['user_id'] = $user_id;
    $_SESSION['fullname'] = $fullname;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = $role;
    
    // ===== REDIRECT TO DASHBOARD =====
    $_SESSION['success_message'] = "Welcome to Manzil.pk! Your account has been created successfully.";
    
    switch($role) {
        case 'buyer':
            header("Location: ../dashboard/buyer.php");
            break;
        case 'seller':
            header("Location: ../dashboard/seller.php");
            break;
        default:
            header("Location: ../index.php");
    }
    exit();
    
} catch(PDOException $e) {
    // Log error
    error_log("Registration Error: " . $e->getMessage());
    
    $_SESSION['register_errors'] = ["Something went wrong. Please try again."];
    header("Location: ../register.php");
    exit();
}
?>