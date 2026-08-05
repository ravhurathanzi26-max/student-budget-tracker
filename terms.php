<?php
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: index.php"); exit(); }
include 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Terms of Use | Student Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif;margin:0;padding:0;background:#f0f2f5;}
.navbar{background:linear-gradient(135deg,#6C63FF,#00C6FF);color:#fff;padding:15px 30px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 4px 10px rgba(0,0,0,0.1);}
.navbar a{color:#fff;text-decoration:none;font-weight:600;padding:8px 15px;border-radius:8px;background: rgba(255,255,255,0.2);transition:0.3s;}
.navbar a:hover{background: rgba(255,255,255,0.4);}
.terms-container{max-width:800px;margin:30px auto;padding:25px;background:#fff;border-radius:20px;box-shadow:0 15px 30px rgba(0,0,0,0.1);}
h2{text-align:center;margin-bottom:20px;color:#333;}
ul{margin:15px 0 0 20px;}
li{margin-bottom:10px;font-size:16px;}
.back-links{text-align:center;margin-top:20px;}
.back-links a{margin:0 10px;text-decoration:none;font-weight:600;color:#6C63FF;}
</style>
</head>
<body>

<div class="navbar">
<h1>Terms of Use</h1>
<a href="dashboard.php">Dashboard</a>
</div>

<div class="terms-container">
<h2>📜 Terms of Use</h2>
<p>By using Student Budget Tracker, you agree to:</p>
<ul>
<li>Use the system responsibly for personal financial management.</li>
<li>Not share your login credentials with others.</li>
<li>Respect data privacy policies (POPIA Act).</li>
<li>The university may monitor usage for support and improvement.</li>
<li>Any misuse of the system may result in account suspension.</li>
</ul>
<div class="back-links"><a href="dashboard.php">⬅ Back to Dashboard</a></div>
</div>

</body>
</html>
