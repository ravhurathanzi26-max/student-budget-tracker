<?php
session_start();
include 'db_connect.php';
include 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Include PHPMailer library
require 'phpmailer/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "⚠️ Invalid email address.";
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT UserID, Name FROM users WHERE Email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $message = "⚠️ No account found with that email.";
        } else {
            // Generate reset token & expiry
            $token = bin2hex(random_bytes(16));
            $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

            $stmt = $conn->prepare("UPDATE users SET reset_token=?, reset_expires=? WHERE UserID=?");
            $stmt->bind_param("ssi", $token, $expires, $user['UserID']);
            $stmt->execute();
            $stmt->close();

            // Create reset link
            $reset_link = "http://localhost/Student_budget_Tracker/reset_password.php?token=$token";

            // Send actual email using PHPMailer
            $mail = new PHPMailer(true);
            try {
                // SMTP configuration
               $mail->Host = MAIL_HOST;
$mail->SMTPAuth = true;
$mail->Username = MAIL_USERNAME;
$mail->Password = MAIL_PASSWORD;
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = MAIL_PORT;
                // Sender & recipient
                // Sender & recipient
$mail->setFrom(MAIL_USERNAME, 'Student Budget Tracker');
$mail->addAddress($email, $user['Name']);

                // Email content
                $mail->isHTML(true);
                $mail->Subject = "Password Reset Request";
                $mail->Body    = "
                    <p>Hello <strong>{$user['Name']}</strong>,</p>
                    <p>You requested a password reset. Click below to reset your password:</p>
                    <p><a href='$reset_link'>$reset_link</a></p>
                    <p>This link expires in 1 hour.</p>
                    <br>
                    <p>Regards,<br><strong>Student Budget Tracker</strong></p>
                ";

                $mail->send();
                $message = "✅ Password reset email sent successfully! Please check your inbox.";
            } catch (Exception $e) {
                $message = "❌ Email could not be sent. Error: {$mail->ErrorInfo}";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Password Reset</title>
<style>
body { font-family:Arial,sans-serif;background:#f0f2f5;display:flex;justify-content:center;align-items:center;height:100vh; }
.container { background:#fff;padding:30px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.1);width:360px;text-align:center; }
.alert { padding:10px;margin-bottom:15px;border-radius:5px;font-size:14px; }
.success { background:#4CAF50;color:#fff; }
.error { background:#FF6B6B;color:#fff; }
a { color:#6C63FF; text-decoration:none; }
</style>
</head>
<body>
<div class="container">
    <h2>Forgot Password</h2>
    <?php if($message) echo "<div class='alert ".(strpos($message,'✅')!==false?'success':'error')."'>$message</div>"; ?>
    <a href="forgot_password.php">← Back</a>
</div>
</body>
</html>
