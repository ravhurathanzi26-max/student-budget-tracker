<?php
session_start();
include 'db_connect.php';

$message = "";
$token = $_GET['token'] ?? '';

// Validate token existence
if (empty($token)) {
    die("❌ Invalid or missing reset token.");
}

// Check token validity and expiry
$stmt = $conn->prepare("SELECT UserID, Name, reset_expires FROM users WHERE reset_token=?");
$stmt->bind_param("s", $token);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("❌ Invalid reset token.");
}
if (strtotime($user['reset_expires']) < time()) {
    die("❌ Reset token has expired. Please request a new one.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm']);

    if (empty($password) || empty($confirm)) {
        $message = "⚠️ Please fill in both fields.";
    } elseif ($password !== $confirm) {
        $message = "⚠️ Passwords do not match.";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
        $message = "⚠️ Password must be at least 8 characters long and include uppercase, lowercase, and a number.";
    } else {
        // Hash new password
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Update password and clear token
        $stmt = $conn->prepare("UPDATE users SET Password=?, reset_token=NULL, reset_expires=NULL WHERE UserID=?");
        $stmt->bind_param("si", $hashed, $user['UserID']);

        if ($stmt->execute()) {
            $message = "✅ Password has been reset successfully! <a href='index.php'>Login here</a>";
        } else {
            $message = "❌ Error updating password. Please try again.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password - Student Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin:0; padding:0; font-family:'Inter',sans-serif; }

body {
    display:flex; justify-content:center; align-items:center; height:100vh;
    background: url('StudentBudget.avif') no-repeat center center fixed;
    background-size: cover;
    min-height:100vh;
    color: #333;
}

.auth-container {
    background: rgba(255,255,255,0.95);
    padding:50px 30px;
    border-radius:20px;
    width:100%; max-width:400px;
    box-shadow:0 25px 50px rgba(0,0,0,0.2);
    text-align:center;
    position:relative;
}

.auth-container .logo {
    width:80px; height:80px; position:absolute; top:-40px; left:50%; transform:translateX(-50%);
    border-radius:50%; background-color:#fff; display:flex; align-items:center; justify-content:center;
    box-shadow:0 5px 15px rgba(108,99,255,0.3); font-weight:700; color:#6C63FF; font-size:24px;
}

h2 { margin-bottom:25px; font-weight:600; color:inherit; }

.input-group { position:relative; margin-bottom:15px; }
.input-group input {
    width:100%; padding:14px 15px; border-radius:10px; border:1px solid #ccc;
    font-size:16px; outline:none; transition:0.3s;
}
.input-group input:focus { border-color:#6C63FF; box-shadow:0 0 8px rgba(108,99,255,0.3); }

button {
    width:100%; padding:14px; margin-top:10px; background:#6C63FF; border:none; border-radius:10px;
    color:#fff; font-size:16px; font-weight:600; cursor:pointer; box-shadow:0 5px 15px rgba(108,99,255,0.3); transition:0.3s;
}
button:hover { background:#5750d3; transform:translateY(-2px); box-shadow:0 8px 20px rgba(108,99,255,0.4); }

.alert { margin-bottom:15px; padding:12px; border-radius:8px; font-size:14px; text-align:center; display:none; }
.alert-error { background:#FF6B6B; color:#fff; }
.alert-success { background:#4BB543; color:#fff; }

a { color:#6C63FF; text-decoration:none; }
a:hover { text-decoration:underline; }

.back-btn {
    display:block; margin-bottom:20px; padding:10px 20px; font-size:14px;
    background:#FFD700; color:#333; border:none; border-radius:8px;
    cursor:pointer; box-shadow:0 3px 10px rgba(0,0,0,0.3); transition:0.3s;
}
.back-btn:hover { background:#FFC107; transform:translateY(-2px); box-shadow:0 5px 15px rgba(0,0,0,0.4); }
</style>
</head>
<body>

<div class="auth-container">
    <button class="back-btn" onclick="window.location.href='welcome.php'">Return Back</button>

    <div class="logo">S_B_T</div>
    <h2>Reset Password for <?= htmlspecialchars($user['Name']); ?></h2>

    <?php if($message) echo "<div class='alert ".(strpos($message,'✅')!==false?'alert-success':'alert-error')."' style='display:block;'>".$message."</div>"; ?>

    <form method="POST">
        <div class="input-group">
            <input type="password" name="password" placeholder="New Password" required>
        </div>
        <div class="input-group">
            <input type="password" name="confirm" placeholder="Confirm Password" required>
        </div>
        <button type="submit">Reset Password</button>
    </form>
</div>

</body>
</html>
