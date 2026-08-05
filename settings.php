<?php
session_start();
if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}
include 'db_connect.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$name = $_SESSION['fullname'];
$message = "";

// Fetch user info (added NotifyEmail)
$stmt = $conn->prepare("SELECT Name, StudentID, Email, DarkMode, NotifyEmail FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Set session dark mode
$dark_mode = $_SESSION['dark_mode'] ?? $user['DarkMode'] ?? 0;
$notify_email = $user['NotifyEmail'] ?? 1;

// Handle updates
if($_SERVER['REQUEST_METHOD']==='POST'){



    // Update Profile
    if(isset($_POST['update_profile'])){
        $name_input = trim($_POST['fullname']);
        $student_id = ($role==='student' && isset($_POST['student_id'])) ? trim($_POST['student_id']) : NULL;

        if(!empty($name_input) && ($role==='student' ? !empty($student_id) : true)){
            $sql = "UPDATE users SET Name=?".($role==='student'?", StudentID=?":"")." WHERE UserID=?";
            $stmt = $conn->prepare($sql);
            if($role==='student'){
                $stmt->bind_param("ssi", $name_input, $student_id, $user_id);
            } else {
                $stmt->bind_param("si", $name_input, $user_id);
            }
            if($stmt->execute()){
                $_SESSION['fullname'] = $name_input;
                if($role==='student') $_SESSION['student_id'] = $student_id;
                $message = "✅ Profile updated successfully!";
            } else { $message = "❌ Error updating profile."; }
        }
    }

    // Change Password
    if(isset($_POST['change_password'])){
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        $stmt = $conn->prepare("SELECT Password FROM users WHERE UserID=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if(password_verify($current, $result['Password'])){
            if($new === $confirm && strlen($new) >= 6){
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET Password=? WHERE UserID=?");
                $stmt->bind_param("si", $hash, $user_id);
                if($stmt->execute()){ $message="✅ Password changed successfully!"; }
                else { $message="❌ Error changing password."; }
            } else { $message="⚠️ Passwords do not match or too short (min 6 chars)."; }
        } else { $message="❌ Current password incorrect."; }
    }

    // Toggle Dark/Light Mode
    if(isset($_POST['toggle_mode'])){
        $dark_mode = $dark_mode ? 0 : 1;
        $_SESSION['dark_mode'] = $dark_mode;
        $stmt = $conn->prepare("UPDATE users SET DarkMode=? WHERE UserID=?");
        $stmt->bind_param("ii", $dark_mode, $user_id);
        $stmt->execute();
        $message = "✅ Theme updated!";
    }

    // Toggle Email Notifications
    if(isset($_POST['toggle_notify'])){
        $notify_email = $notify_email ? 0 : 1;
        $stmt = $conn->prepare("UPDATE users SET NotifyEmail=? WHERE UserID=?");
        $stmt->bind_param("ii", $notify_email, $user_id);
        if($stmt->execute()){
            $message = $notify_email ? "✅ Email notifications enabled!" : "✅ Email notifications disabled!";
        } else {
            $message = "❌ Failed to update notification settings.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings | Student Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#f5f6fa;--text:#333;--card:#fff;--sidebar:#6C63FF;--link:#fff;--link-hover:rgba(255,255,255,0.2);}
.dark-mode{--bg:#1e1e2f;--text:#f0f0f0;--card:#2c2c3c;--sidebar:#111;--link:#ccc;--link-hover:#333;}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Inter',sans-serif;}
body{display:flex;min-height:100vh;background:var(--bg);color:var(--text);}
body.dark-mode{background:var(--bg);color:var(--text);}
.sidebar{width:220px;background:var(--sidebar);color:var(--link);flex-shrink:0;padding:20px;display:flex;flex-direction:column;}
.sidebar a{color:var(--link);text-decoration:none;margin:8px 0;padding:10px;border-radius:8px;transition:0.3s;}
.sidebar a:hover{background:var(--link-hover);}
.sidebar h2{text-align:center;margin-bottom:20px;font-size:18px;}
.main{flex:1;display:flex;flex-direction:column;min-height:100vh;padding:40px;margin-left:220px;}
.card{background:var(--card);padding:25px;border-radius:18px;box-shadow:0 8px 20px rgba(0,0,0,0.08);margin-bottom:25px;flex-grow:1; display:flex; flex-direction:column;}
h2{margin-bottom:20px;font-size:22px;font-weight:600;}
h3{margin:20px 0 10px;font-size:18px;font-weight:600;color:#6C63FF;}
body.dark-mode h2, body.dark-mode h3{color:#fff;}
label{display:block;margin:10px 0 5px;font-weight:600;}
input{width:100%;padding:12px;border:1px solid #ccc;border-radius:10px;margin-bottom:15px;font-size:15px;}
body.dark-mode input{background:#3a3a4d;color:#f0f0f0;border:1px solid #555;}
input:focus{border-color:#6C63FF;box-shadow:0 0 8px rgba(108,99,255,0.4);}
button{padding:12px 18px;border:none;border-radius:10px;background:#6C63FF;color:#fff;font-size:15px;font-weight:600;cursor:pointer;transition:0.3s;box-shadow:0 4px 12px rgba(108,99,255,0.3);}
button:hover{background:#5750d3;transform:translateY(-2px);}
.alert{text-align:center;margin-bottom:20px;font-weight:600;padding:10px;border-radius:10px;}
.alert-success{background:#4BB543;color:#fff;}
.alert-error{background:#FF6B6B;color:#fff;}
.back-links{text-align:center;margin-top:20px;}
.back-links a{margin:0 10px;text-decoration:none;font-weight:600;color:#6C63FF;}
@media screen and (max-width:768px){.sidebar{transform:translateX(-100%);}.sidebar.active{transform:translateX(0);}.main{margin-left:0;}}
</style>
</head>
<body class="<?= $dark_mode ? 'dark-mode' : '' ?>">

<!-- Sidebar -->
<div class="sidebar">
    <h2>Welcome, <?=htmlspecialchars($name)?></h2>
    <a href="dashboard.php">🏠 Dashboard</a>
    <?php if(in_array($role,['student','staff'])): ?><a href="set_budget.php">💰 Budget Limits</a><?php endif; ?>
    <a href="add_transactions.php">➕ Add Transaction</a>
    <a href="view_report.php">📊 Reports</a>
    <?php if($role==='staff'): ?>
    <a href="set_budget.php">💰 Budget Limits</a>
    <a href="manage_students.php">🎓 Manage Students</a>
    <?php endif; ?>
    <?php if($role==='admin'): ?>
    <a href="manage_staff.php">🧑‍💼 Manage Staff</a>
    <a href="manage_students.php">🎓 Manage Students</a>
    <?php endif; ?>
    <a href="monitor_budget.php">📡 Monitor Budgets</a>
    <a href="messages.php">✉️ Messages</a>
    <a href="notifications.php">🔔 Notifications</a>
    <a href="settings.php">⚙️ Settings</a>
    <a href="logout.php" style="margin-top:auto;background:#FF6B6B;">🚪 Logout</a>
</div>

<!-- Main Content -->
<div class="main">
    <div class="card">
        <h2>⚙️ Account Settings</h2>
        <?php if(!empty($message)) echo "<div class='alert ".(strpos($message,'❌')!==false ? 'alert-error':'alert-success')."'>$message</div>"; ?>

        <!-- Update Profile -->
        <form method="POST">
            <h3>👤 Update Profile</h3>
            <label>Full Name</label>
            <input type="text" name="fullname" value="<?=htmlspecialchars($user['Name'])?>" required>
            <?php if($role==='student'): ?>
            <label>Student ID</label>
            <input type="text" name="student_id" value="<?=htmlspecialchars($user['StudentID'])?>" required>
            <?php else: ?>
            <label>Role</label>
            <input type="text" value="<?=htmlspecialchars($role)?>" disabled>
            <?php endif; ?>
            <button type="submit" name="update_profile">Update Profile</button>
        </form>

        <!-- Change Password -->
        <form method="POST">
            <h3>🔒 Change Password</h3>
            <label>Current Password</label>
            <input type="password" name="current_password" required>
            <label>New Password</label>
            <input type="password" name="new_password" required>
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required>
            <button type="submit" name="change_password">Change Password</button>
        </form>

        <!-- Dark/Light Mode -->
        <form method="POST">
            <h3>🌙 Dark / Light Mode</h3>
            <p>Current Mode: <strong><?= $dark_mode ? 'Dark' : 'Light' ?></strong></p>
            <button type="submit" name="toggle_mode"><?= $dark_mode ? 'Switch to Light Mode' : 'Switch to Dark Mode' ?></button>
        </form>

        <!-- Email Notifications -->
        <form method="POST">
            <h3>✉️ Email Notifications</h3>
            <p>Current Status: <strong><?= $notify_email ? 'Enabled' : 'Disabled' ?></strong></p>
            <button type="submit" name="toggle_notify">
                <?= $notify_email ? 'Disable Email Notifications' : 'Enable Email Notifications' ?>
            </button>
        </form>

        <div class="back-links"><a href="dashboard.php">🏠 Back to Dashboard</a></div>
    </div>
</div>

</body>
</html>