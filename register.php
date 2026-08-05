<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - Student Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
* { box-sizing:border-box; margin:0; padding:0; font-family:'Inter', sans-serif; }
body { display:flex; justify-content:center; align-items:center; min-height:100vh; 
       background: linear-gradient(135deg,#6C63FF,#00C6FF); background-size:400% 400%; animation:gradientShift 15s ease infinite; }
@keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
.form-card { background:#fff; padding:50px 30px; border-radius:20px; width:100%; max-width:400px; box-shadow:0 25px 50px rgba(0,0,0,0.2); text-align:center; }
.form-card .logo { width:80px; height:80px; position:absolute; top:-40px; left:50%; transform:translateX(-50%); border-radius:50%; background:#fff; display:flex; align-items:center; justify-content:center; box-shadow:0 5px 15px rgba(108,99,255,0.3); font-weight:700; color:#6C63FF; font-size:24px; }
h2 { margin-bottom:25px; font-weight:600; color:#333; }
.input-group { position:relative; margin-bottom:15px; }
.input-group i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#6C63FF; font-size:18px; }
.input-group input { width:100%; padding:14px 15px 14px 40px; border-radius:10px; border:1px solid #ccc; font-size:16px; outline:none; transition:0.3s; }
.input-group input:focus { border-color:#6C63FF; box-shadow:0 0 8px rgba(108,99,255,0.3); }
button.btn-primary { width:100%; padding:14px; margin-top:10px; border:none; border-radius:10px; background-color:#6C63FF; color:#fff; font-size:16px; font-weight:600; cursor:pointer; box-shadow:0 5px 15px rgba(108,99,255,0.3); transition:0.3s; }
button.btn-primary:hover { background-color:#5750d3; transform:translateY(-2px); box-shadow:0 8px 20px rgba(108,99,255,0.4); }
.role-group { display:flex; justify-content:space-around; margin:15px 0; }
.role-group label { font-weight:600; cursor:pointer; color:#6C63FF; }
p { margin-top:20px; font-size:14px; }
p a { color:#6C63FF; text-decoration:none; font-weight:600; }
.alert { margin-bottom:15px; padding:12px; border-radius:8px; font-size:14px; text-align:center; display:none; }
.alert-error { background:#FF6B6B; color:#fff; }
.alert-success { background:#4BB543; color:#fff; }
</style>
</head>
<body>
<div class="form-card">

    <div class="logo">SB</div>

    <h2>Student Budget Tracker</h2>

    <div class="alert alert-error" style="display:block; margin-bottom:20px;">
        <strong>Demo Mode</strong><br><br>
        Registration is disabled for this live demonstration.
    </div>

    <div style="text-align:left; line-height:1.8;">

        <h3 style="color:#6C63FF; margin-bottom:10px;">
            👨‍🎓 Student Demo
        </h3>

        <p style="margin-top:0;">
            <strong>Email:</strong><br>
            demo.student@sbt.com
        </p>

        <p>
            <strong>Password:</strong><br>
            DemoStudent@123
        </p>

        <hr style="margin:20px 0; border:0; border-top:1px solid #ddd;">

        <h3 style="color:#6C63FF; margin-bottom:10px;">
            👨‍💼 Admin Demo
        </h3>

        <p style="margin-top:0;">
            <strong>Email:</strong><br>
            demo.admin@sbt.com
        </p>

        <p>
            <strong>Password:</strong><br>
            DemoAdmin@123
        </p>

    </div>

    <a href="index.php" style="text-decoration:none;">
        <button class="btn-primary" style="margin-top:25px;">
            Go to Login
        </button>
    </a>

</div>

<script src="https://kit.fontawesome.com/a81368914c.js" crossorigin="anonymous"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    const error = urlParams.get("error");
    const success = urlParams.get("success");
    if(error) { const e = document.getElementById("errorAlert"); e.textContent = error; e.style.display="block"; }
    if(success) { const s = document.getElementById("successAlert"); s.textContent = success; s.style.display="block"; }
});
</script>
</body>
</html>
