<?php
session_start();

// Optional success message from session (set after reset)
$success_message = $_SESSION['success'] ?? "Your password has been reset successfully!";
unset($_SESSION['success']); // clear it so it doesn’t persist
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Password Reset Successful</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #6C63FF, #4a47a3);
    height: 100vh;
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #333;
}
.container {
    background: #fff;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
    text-align: center;
    width: 400px;
    animation: fadeIn 0.8s ease-in-out;
}
h2 {
    color: #4CAF50;
    margin-bottom: 15px;
}
p {
    font-size: 16px;
    margin-bottom: 25px;
}
button {
    background: #6C63FF;
    color: #fff;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    font-size: 15px;
    transition: all 0.3s ease;
}
button:hover {
    background: #5750d3;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>
<div class="container">
    <h2>✅ Password Reset Successful!</h2>
    <p><?= htmlspecialchars($success_message) ?></p>
    <form action="index.php">
        <button type="submit">Go to Login</button>
    </form>
</div>
</body>
</html>
