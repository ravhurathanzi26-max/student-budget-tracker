<?php
session_start();
include 'db_connect.php';
if(!isset($_SESSION['user_id'])) exit();
$user_id = $_SESSION['user_id'];
$mode = isset($_POST['darkmode']) ? (int)$_POST['darkmode'] : 0;
$stmt = $conn->prepare("UPDATE users SET DarkMode=? WHERE UserID=?");
$stmt->bind_param("ii",$mode,$user_id);
$stmt->execute();
?>
