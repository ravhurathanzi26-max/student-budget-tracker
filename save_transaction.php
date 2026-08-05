<?php
session_start();
if(!isset($_SESSION['user_id'])) exit();

include 'db_connect.php';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $user_id = $_SESSION['user_id'];
    $amount = $_POST['amount'];
    $type = $_POST['type'];
    $category = $_POST['category'];
    $date = $_POST['date'];
    $description = $_POST['description'] ?? '';

    $stmt = $conn->prepare("INSERT INTO transactions(user_id,amount,type,category,date,description) VALUES(?,?,?,?,?,?)");
    $stmt->bind_param("idssss",$user_id,$amount,$type,$category,$date,$description);

    if($stmt->execute()){
        header("Location: add_transaction.php?toast=Transaction+added+successfully&type=success");
        exit();
    } else {
        header("Location: add_transaction.php?msg=Error+".$conn->error."&type=error");
        exit();
    }
}
?>