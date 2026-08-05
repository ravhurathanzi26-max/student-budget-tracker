<?php
// Login.php (login page)
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Student Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">

<style>
* { box-sizing: border-box; margin:0; padding:0; font-family:'Inter',sans-serif; }

body {
    display:flex; justify-content:center; align-items:center; height:100vh;
    background: linear-gradient(135deg,#6C63FF,#00C6FF);
    background-size:400% 400%; animation: gradientShift 15s ease infinite;
    min-height:100vh;
    background: url('StudentBudget.avif') no-repeat center center fixed;
    background-size: cover;
    color: #333;
    transition: background 0.5s, color 0.5s;
}

@keyframes gradientShift {
    0%{background-position:0% 50%;}
    50%{background-position:100% 50%;}
    100%{background-position:0% 50%;}
}

.auth-container {
    background:#fff; padding:50px 30px; border-radius:20px; width:100%; max-width:400px;
    box-shadow:0 25px 50px rgba(0,0,0,0.2); text-align:center; position:relative;
}

.auth-container .logo {
    width:80px; height:80px; position:absolute; top:-40px; left:50%; transform:translateX(-50%);
    border-radius:50%; background-color:#fff; display:flex; align-items:center; justify-content:center;
    box-shadow:0 5px 15px rgba(108,99,255,0.3); font-weight:700; color:#6C63FF; font-size:24px;
}

h2 { margin-bottom:25px; font-weight:600; color:inherit; }

.input-group { position:relative; margin-bottom:15px; }

.input-group i {
    position:absolute; left:12px; top:50%; transform:translateY(-50%);
    color:#6C63FF; font-size:18px;
}

.input-group input {
    width:100%; padding:14px 15px 14px 40px;
    border-radius:10px;
    border:1px solid #ccc;
    font-size:16px;
    outline:none;
}

button {
    width:100%; padding:14px; margin-top:10px;
    background:#6C63FF;
    border:none;
    border-radius:10px;
    color:#fff;
    font-size:16px;
    font-weight:600;
    cursor:pointer;
}

button:hover {
    background:#5750d3;
}

.role-group {
    display:flex;
    justify-content:space-around;
    margin:15px 0;
}

.role-group label {
    font-weight:600;
    cursor:pointer;
    color:#6C63FF;
}

.alert {
    margin-bottom:15px;
    padding:12px;
    border-radius:8px;
    font-size:14px;
    text-align:center;
    display:none;
}

.alert-error {
    background:#FF6B6B;
    color:#fff;
}

.alert-success {
    background:#4BB543;
    color:#fff;
}

.auth-footer {
    margin-top:20px;
    font-size:14px;
}

.auth-footer a {
    color:#6C63FF;
    text-decoration:none;
    font-weight:600;
}

.forgot-password {
    text-align:right;
    margin-top:-10px;
    margin-bottom:15px;
}

.forgot-password a {
    color:#6C63FF;
    text-decoration:none;
}


/* NEW: Demo notice */
.demo-message {
    background:#e8f4ff;
    color:#333;
    padding:12px;
    border-radius:10px;
    margin-bottom:20px;
    font-size:13px;
}
.back-btn {
    background:#6b7280;
    margin-top:15px;
}

.back-btn:hover {
    background:#4b5563;
}

/* NEW: Demo account box */
.demo-box {
    margin-top:20px;
    padding:15px;
    background:#f5f5f5;
    border-radius:10px;
    text-align:left;
    font-size:13px;
    border-left:5px solid #6C63FF;
}

.demo-box h3 {
    color:#6C63FF;
    margin-bottom:10px;
}

.demo-box p {
    margin-bottom:5px;
}

</style>

</head>

<body>

<div class="auth-container">

    <div class="logo">S_B_T</div>

    <h2>Welcome to Student Budget Tracker</h2>


    <!-- NEW Demo Information -->
    <div class="demo-message">
        🚀 Welcome to the live portfolio demonstration of the Student Budget Tracker. Please sign in using one of the demo accounts below.
    </div>


    <!-- Alerts -->
    <div id="errorAlert" class="alert alert-error"></div>
    <div id="successAlert" class="alert alert-success"></div>


    <form action="auth_login.php" method="POST">

        <div class="input-group">
            <i class="fa-solid fa-envelope"></i>
            <input type="email" name="email" placeholder="Enter Email" required>
        </div>


        <div class="input-group">
            <i class="fa-solid fa-lock"></i>
            <input type="password" name="password" placeholder="Enter Password" required>
        </div>


        <div class="role-group">

            <label>
                <input type="radio" name="role" value="student" required>
                Student
            </label>

            <label>
                <input type="radio" name="role" value="staff">
                Staff
            </label>

            <label>
                <input type="radio" name="role" value="admin">
                Admin
            </label>

        </div>


        <button type="submit" name="login">
            Login
        </button>
        <button type="button" onclick="window.location.href='index.php'" class="back-btn">
    ← Back to Home
</button>

    </form>


    <!-- Demo Accounts -->
<div class="demo-box">

    <h3>🚀 Live Demo Accounts</h3>

    <p>This portfolio uses demonstration accounts. Registration has been disabled.</p>

    <br>

    <strong>🎓 Student Demo</strong><br>
Email: demo.student@sbt.com<br>
Password: DemoStudent@123

<br><br>

<strong>👨‍🏫 Staff Demo</strong><br>
Email: demo.staff@sbt.com<br>
Password: DemoStaff@123

<br><br>

<strong>👨‍💼 Admin Demo</strong><br>
Email: demo.admin@sbt.com<br>
Password: DemoAdmin@123

</div>


    <div class="auth-footer">
    <strong>Portfolio Demonstration</strong><br>
    Registration is disabled for this live demo.
</div>

</div>


<script src="https://kit.fontawesome.com/a81368914c.js" crossorigin="anonymous"></script>


<script>

// Display alerts from URL parameters

document.addEventListener("DOMContentLoaded", function() {

    const urlParams = new URLSearchParams(window.location.search);

    const error = urlParams.get("error");

    const success = urlParams.get("success");


    if(error) {

        const e = document.getElementById("errorAlert");

        e.textContent = error;

        e.style.display="block";

    }


    if(success) {

        const s = document.getElementById("successAlert");

        s.textContent = success;

        s.style.display="block";

    }

});

</script>


</body>
</html>