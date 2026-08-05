<?php
session_start();
if(!isset($_SESSION['user_id'])) exit();

include 'db_connect.php';
$user_id = $_SESSION['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $alerts = $_POST['alerts'] ?? 'enabled';

    // Update name & email
    $stmt = $conn->prepare("UPDATE users SET fullname=?, email=?, alerts=? WHERE id=?");
    $stmt->bind_param("sssi",$fullname,$email,$alerts,$user_id);
    $stmt->execute();

    // Update password if old password matches
    if($old_password && $new_password){
        $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
        $stmt->bind_param("i",$user_id);
        $stmt->execute();
        $hash = $stmt->get_result()->fetch_assoc()['password'];

        if(password_verify($old_password,$hash)){
            $new_hash = password_hash($new_password,PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->bind_param("si",$new_hash,$user_id);
            $stmt->execute();
        } else {
            header("Location: settings.php?toast=Old+password+incorrect&type=error");
            exit();
        }
    }

    $_SESSION['fullname']=$fullname;
    $_SESSION['email']=$email;

    header("Location: settings.php?toast=Profile+updated+successfully&type=success");
    exit();
}
?>

