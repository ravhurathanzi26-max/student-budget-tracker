<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = trim($_POST['role'] ?? '');

    if ($email === '' || $password === '' || $role === '') {
        header("Location: index.php?error=All fields are required.");
        exit();
    }


    $stmt = $conn->prepare("
        SELECT UserID, Name, StudentID, Password, Role, IsDemo
        FROM users
        WHERE Email=? AND Role=?
    ");


    if (!$stmt) {
        die("SQL Prepare Error: " . $conn->error);
    }


    $stmt->bind_param("ss", $email, $role);

    $stmt->execute();

    $result = $stmt->get_result();


    if ($result->num_rows === 0) {

        header("Location: index.php?error=Invalid email or role.");
        exit();

    }


    $user = $result->fetch_assoc();


    if (password_verify($password, $user['Password'])) {


        session_regenerate_id(true);


        $_SESSION['user_id'] = $user['UserID'];
        $_SESSION['fullname'] = $user['Name'];
        $_SESSION['student_id'] = $user['StudentID'];
        $_SESSION['email'] = $email;
        $_SESSION['role'] = $user['Role'];
        $_SESSION['is_demo'] = $user['IsDemo'];


        header("Location: dashboard.php");
        exit();


    } else {

        header("Location: index.php?error=Invalid password.");
        exit();

    }


} else {

    header("Location: index.php");
    exit();

}

?>