<?php
session_start();
include 'db_connect.php';

// Only admin can edit users
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Ensure a user ID is provided
if (!isset($_GET['id'])) {
    header("Location: dashboard.php?error=No user selected");
    exit();
}

$user_id = intval($_GET['id']);

// Prevent admin from editing themselves if you want (optional)
// if ($user_id == $_SESSION['user_id']) {
//     header("Location: dashboard.php?error=You cannot edit your own account");
//     exit();
// }

// Fetch user info
$stmt = $conn->prepare("SELECT UserID, Name, StudentID, Email, Role FROM Users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: dashboard.php?error=User not found");
    exit();
}

// Handle form submission
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $student_id = trim($_POST['student_id'] ?? '');
    $email = trim($_POST['email']);
    $role = trim($_POST['role']);

    // Optional: update password if provided
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE Users SET Name=?, StudentID=?, Email=?, Role=?, Password=? WHERE UserID=?");
        $stmt->bind_param("sssssi", $name, $student_id, $email, $role, $password, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE Users SET Name=?, StudentID=?, Email=?, Role=? WHERE UserID=?");
        $stmt->bind_param("ssssi", $name, $student_id, $email, $role, $user_id);
    }

    if ($stmt->execute()) {
        $message = "✅ User updated successfully!";
        // Refresh the user info
        $stmt = $conn->prepare("SELECT UserID, Name, StudentID, Email, Role FROM Users WHERE UserID=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    } else {
        $message = "❌ Error updating user: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit User | Student Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
body { font-family:'Inter',sans-serif; background:#f4f4f9; margin:0; padding:30px; }
form { background:#fff; padding:20px; border-radius:15px; box-shadow:0 4px 15px rgba(0,0,0,0.1); max-width:400px; margin:auto; }
input, select { width:100%; padding:12px; margin:10px 0; border:1px solid #ccc; border-radius:10px; }
button { padding:12px 20px; border:none; border-radius:10px; background:#6C63FF; color:#fff; font-weight:600; cursor:pointer; transition:0.3s; }
button:hover { background:#5750d3; }
.alert { margin-bottom:20px; font-weight:600; color:#4CAF50; text-align:center; }
a { display:block; text-align:center; margin-top:20px; color:#6C63FF; text-decoration:none; }
a:hover { text-decoration:underline; }
</style>
</head>
<body>

<h2 style="text-align:center;">Edit User</h2>

<?php if($message) echo "<div class='alert'>$message</div>"; ?>

<form method="POST">
    <label>Name</label>
    <input type="text" name="name" value="<?= htmlspecialchars($user['Name']) ?>" required>

    <label>Student ID (if applicable)</label>
    <input type="text" name="student_id" value="<?= htmlspecialchars($user['StudentID']) ?>">

    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($user['Email']) ?>" required>

    <label>Role</label>
    <select name="role" required>
        <option value="student" <?= $user['Role']=='student'?'selected':'' ?>>Student</option>
        <option value="staff" <?= $user['Role']=='staff'?'selected':'' ?>>Staff</option>
        <option value="admin" <?= $user['Role']=='admin'?'selected':'' ?>>Admin</option>
    </select>

    <label>Password (leave blank to keep current)</label>
    <input type="password" name="password" placeholder="New Password">

    <button type="submit">Save Changes</button>
</form>

<a href="dashboard.php">← Back to Dashboard</a>

</body>
</html>
