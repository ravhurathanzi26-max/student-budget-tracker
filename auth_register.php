<?php
session_start();
include 'db_connect.php';
// -------------------------------
// Demo Mode
// -------------------------------
$DEMO_MODE = true; // Set to false when accepting real registrations

if (isset($_POST['register'])) {
        // -------------------------------
    // Demo Mode - Disable Registration
    // -------------------------------
    if ($DEMO_MODE) {
        header("Location: register.php?error=Demo Mode: Registration is disabled. Please use one of the demo accounts.");
        exit();
    }
    $fullname    = trim($_POST['fullname']);
    $student_id  = $_POST['student_id'] ?? null;
    $email       = trim($_POST['email']);
    $password    = $_POST['password'];
    $confirm     = $_POST['confirm_password'];
   // Only allow normal user registration
$role = 'student';

    // Basic validation
    if (empty($fullname) || empty($email) || empty($password) || empty($confirm) || empty($role)) {
        header("Location: register.php?error=All required fields must be filled");
        exit();
    }

   if (empty($student_id)) {
    header("Location: register.php?error=Student ID is required");
    exit();
}

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: register.php?error=Invalid email format");
        exit();
    }

    if ($password !== $confirm) {
        header("Location: register.php?error=Passwords do not match");
        exit();
    }

    // Strong password validation
    if (strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[\W]/', $password)) {
        header("Location: register.php?error=Password must be at least 8 characters and include uppercase, lowercase, number, and special character");
        exit();
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT UserID FROM users WHERE Email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        header("Location: register.php?error=Email already registered");
        exit();
    }
    $stmt->close();

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
   $stmt = $conn->prepare(
    "INSERT INTO users (Name, Email, Password, StudentID, Role) 
     VALUES (?, ?, ?, ?, 'student')"
);

$stmt->bind_param(
    "ssss",
    $fullname,
    $email,
    $hashed_password,
    $student_id
);

    if ($stmt->execute()) {
        $_SESSION['user_id'] = $stmt->insert_id;
        $_SESSION['fullname'] = $fullname;
        $_SESSION['email'] = $email;
        $_SESSION['role'] = $role;
        if ($role === 'student') $_SESSION['student_id'] = $student_id;
        header("Location: dashboard.php?success=Welcome $fullname!");
        exit();
    } else {
        header("Location: register.php?error=Registration failed. Try again.");
        exit();
    }
} else {
    header("Location: register.php");
    exit();
}
?>
