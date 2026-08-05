<?php
if (!isset($_SESSION)) session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
$role = $_SESSION['role'];
$name = $_SESSION['fullname'];
?>
<style>
/* Sidebar styling */
.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 220px;
    height: 100%;
    background: #6C63FF;
    padding: 30px 15px;
    display: flex;
    flex-direction: column;
    gap: 20px;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    color: #fff;
    font-family: 'Inter', sans-serif;
}
.sidebar h2 {
    font-size: 20px;
    margin-bottom: 20px;
    text-align: center;
}
.sidebar a {
    color: #fff;
    text-decoration: none;
    padding: 12px 15px;
    border-radius: 10px;
    transition: 0.3s;
    font-weight: 600;
}
.sidebar a:hover {
    background: rgba(255,255,255,0.2);
}
.sidebar .user-info {
    margin-bottom: 30px;
    text-align: center;
    font-size: 14px;
}
</style>

<div class="sidebar">
    <h2>Budget Tracker</h2>
    <div class="user-info">
        👤 <?php echo htmlspecialchars($name); ?><br>
        <small><?php echo ucfirst($role); ?></small>
    </div>

    <a href="dashboard.php">🏠 Dashboard</a>

    <?php if($role === 'student'): ?>
        <a href="add_transactions.php">➕ Add Transaction</a>
        <a href="set_budget.php">💰 Budgetlimits</a>
        <a href="view_report.php">📊 Reports</a>
        <a href="settings.php">⚙️ Settings</a>
    <?php endif; ?>

    <?php if($role === 'staff'): ?>
        <a href="add_transactions.php">➕ Add Transaction</a>
        <a href="set_budget.php">💰 Budgetlimits</a>
        <a href="monitor_students_budget.php">StudentBudgets</a>
        <a href="view_report.php">📊 Reports</a>
        <a href="settings.php">⚙️ Settings</a>
        <a href="manage_students.php">🎓 Manage Students</a>
    <?php endif; ?>

    <?php if($role === 'admin'): ?>
        <a href="monitor_staff_budget.php">StaffBudgets</a>
        <a href="monitor_students_budget.php">StudentBudgets</a>
        <a href="manage_staff.php">🧑‍💼 Manage Staff</a>
        <a href="manage_students.php">🎓 Manage Students</a>
        <a href="settings.php">🛠 System Settings</a>
    <?php endif; ?>

    <a href="logout.php" style="margin-top:auto; background:#FF6B6B;">🚪 Logout</a>
</div>
