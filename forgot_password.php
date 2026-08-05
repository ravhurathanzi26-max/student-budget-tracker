<?php
session_start();
include 'db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Forgot Password</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f4f4f4; display:flex; height:100vh; justify-content:center; align-items:center; }
    .box { background:#fff; padding:25px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); width:320px; }
    input, button { width:100%; padding:10px; margin:10px 0; border-radius:5px; border:1px solid #ccc; }
    button { background:#6C63FF; color:#fff; font-weight:bold; border:none; cursor:pointer; }
    button:hover { background:#5750d3; }
  </style>
</head>
<body>
  <div class="box">
    <h2>Forgot Password</h2>
    <form method="POST" action="forgot_password_process.php">
      <input type="email" name="email" placeholder="Enter your email" required>
      <button type="submit">Send Reset Link</button>
    </form>
  </div>
</body>
</html>
