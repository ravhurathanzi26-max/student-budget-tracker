<?php
session_start();
include 'db_connect.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    header("Location: dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: dashboard.php?error=No user selected");
    exit();
}

$user_id = intval($_GET['id']);

// Prevent admin deleting themselves
if($user_id == $_SESSION['user_id']){
    header("Location: dashboard.php?error=You cannot delete your own account");
    exit();
}

// Delete user
$stmt = $conn->prepare("DELETE FROM Users WHERE UserID=?");
$stmt->bind_param("i",$user_id);
if($stmt->execute()){
    header("Location: dashboard.php?success=User deleted successfully");
} else {
    header("Location: dashboard.php?error=Error deleting user");
}
exit();
?>
