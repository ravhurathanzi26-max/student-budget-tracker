<?php
session_start();
if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}
?>
<header class="main-header">
  <div class="logo">💰 SBT</div>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="add_transaction.php">Add Transaction</a>
    <a href="reports.php">Reports</a>
    <a href="settings.php">Settings</a>
    <a href="terms.php">Terms</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>
<style>
.main-header {
  background:#6C63FF;
  padding:15px 30px;
  display:flex;
  align-items:center;
  justify-content:space-between;
  color:#fff;
}
.main-header .logo {
  font-size:22px;
  font-weight:700;
}
.main-header nav a {
  color:#fff;
  margin-left:20px;
  text-decoration:none;
  font-weight:500;
  transition:0.3s;
}
.main-header nav a:hover {
  text-decoration:underline;
}
</style>
