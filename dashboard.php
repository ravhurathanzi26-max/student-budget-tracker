<?php 
    error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
include 'db_connect.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$name = $_SESSION['fullname'];
$is_demo = $_SESSION['is_demo'] ?? 0;
// --- Dark Mode ---
$stmt = $conn->prepare("SELECT DarkMode FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$darkMode = $stmt->get_result()->fetch_assoc()['DarkMode'] ?? 0;

// --- Totals ---
$stmt = $conn->prepare("SELECT IFNULL(SUM(Amount),0) as total FROM income WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$income_total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

$stmt = $conn->prepare("SELECT IFNULL(SUM(Amount),0) as total FROM expenses WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$expense_total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

// --- Unread messages and notifications ---
$unread_messages = $conn->prepare("SELECT COUNT(*) AS cnt FROM messages WHERE ReceiverID=? AND IsRead=0");
$unread_messages->bind_param("i", $user_id);
$unread_messages->execute();
$unread_messages_count = $unread_messages->get_result()->fetch_assoc()['cnt'] ?? 0;

$unread_notifications = $conn->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE UserID=? AND IsRead=0");
$unread_notifications->bind_param("i", $user_id);
$unread_notifications->execute();
$unread_notifications_count = $unread_notifications->get_result()->fetch_assoc()['cnt'] ?? 0;

// --- Budgets ---
$budgets = [];
if (in_array($role, ['student','staff'])) {
    $stmt = $conn->prepare("
        SELECT b.BudgetID, c.Name as CategoryName, b.LimitAmount,
               IFNULL(SUM(e.Amount),0) as Spent,
               IFNULL(b.SpentOverride,0) as SpentOverride
        FROM budgets b
        JOIN categories c ON b.CategoryID = c.CategoryID
        LEFT JOIN expenses e ON b.UserID = e.UserID 
                             AND b.CategoryID = e.CategoryID
                             AND MONTH(e.Date) = b.Month
                             AND YEAR(e.Date) = b.Year
        WHERE b.UserID=? AND b.Month=MONTH(CURDATE()) AND b.Year=YEAR(CURDATE())
        GROUP BY b.BudgetID, c.Name, b.LimitAmount, b.SpentOverride
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $budgets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// --- Handle deletion of transactions ---
if (isset($_POST['delete_transaction']) && in_array($role,['student','staff']) && !$is_demo) {
    $transaction_id = intval($_POST['transaction_id']);
    $transaction_type = $_POST['transaction_type'] === 'income' ? 'income' : 'expenses';

    // Delete only if this transaction belongs to the logged-in user
    $stmt = $conn->prepare("DELETE FROM $transaction_type WHERE ".($transaction_type==='income'?'IncomeID':'ExpenseID')."=? AND UserID=?");
    $stmt->bind_param("ii",$transaction_id,$user_id);
    $stmt->execute();
    header("Location: dashboard.php"); // refresh page
    exit();
}

// --- Recent Transactions ---
$stmt = $conn->prepare("
    SELECT t.ID, t.Type, t.Amount, t.Date, t.Description, c.Name as CategoryName
    FROM (
        SELECT IncomeID as ID, Amount, Date, Description, CategoryID, 'income' as Type, UserID FROM income
        UNION ALL
        SELECT ExpenseID as ID, Amount, Date, Description, CategoryID, 'expense' as Type, UserID FROM expenses
    ) t
    LEFT JOIN categories c ON t.CategoryID = c.CategoryID
    WHERE t.UserID=?
    ORDER BY t.Date DESC
    LIMIT 10
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$transactions = $stmt->get_result();

// --- Spending trend ---
$trend_labels = [];
$trend_income = [];
$trend_expense = [];
if(in_array($role, ['student','staff'])){
    $stmt = $conn->prepare("
        SELECT MONTH(Date) as month,
               SUM(CASE WHEN t.Type='income' THEN t.Amount ELSE 0 END) AS income_total,
               SUM(CASE WHEN t.Type='expense' THEN t.Amount ELSE 0 END) AS expense_total
        FROM (
            SELECT Amount, Date, 'income' AS Type FROM income WHERE UserID=?
            UNION ALL
            SELECT Amount, Date, 'expense' AS Type FROM expenses WHERE UserID=?
        ) t
        GROUP BY MONTH(Date)
        ORDER BY month ASC
    ");
    $stmt->bind_param("ii",$user_id,$user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while($row = $res->fetch_assoc()){
        $trend_labels[] = date("M", mktime(0,0,0,$row['month'],1));
        $trend_income[] = $row['income_total'];
        $trend_expense[] = $row['expense_total'];
    }
}

// --- Admin Overview ---
$admin_overview = [];
if($role==='admin'){
    $res = $conn->query("
        SELECT Name, Role, IFNULL(SUM(CASE WHEN t.Type='income' THEN t.Amount ELSE 0 END),0) as TotalIncome,
                      IFNULL(SUM(CASE WHEN t.Type='expense' THEN t.Amount ELSE 0 END),0) as TotalExpense
        FROM users u
        LEFT JOIN (
            SELECT UserID, Amount, 'income' AS Type FROM income
            UNION ALL
            SELECT UserID, Amount, 'expense' AS Type FROM expenses
        ) t ON u.UserID = t.UserID
        GROUP BY u.UserID
        ORDER BY Role, Name
    ");
    $admin_overview = $res->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en" class="<?= $darkMode ? 'dark' : '' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | Student Budget Tracker</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
/* Existing CSS unchanged */
:root{--bg:#f0f2f5;--text:#333;--card:#fff;--sidebar:#6C63FF;--link:#fff;--link-hover:rgba(255,255,255,0.2);--table-header:#f0f0f0;--border:#ddd;}
.dark{--bg:#181a1b;--text:#f5f5f5;--card:#242526;--sidebar:#111;--link:#ccc;--link-hover:#333;--table-header:#333;--border:#444;}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Inter',sans-serif;}
body{display:flex;min-height:100vh;background:var(--bg);color:var(--text);}
.sidebar{width:220px;background:var(--sidebar);color:var(--link);flex-shrink:0;padding:20px;display:flex;flex-direction:column;}
.sidebar a{color:var(--link);text-decoration:none;margin:8px 0;padding:10px;border-radius:8px;transition:0.3s;}
.sidebar a:hover{background:var(--link-hover);}
.sidebar h2{text-align:center;margin-bottom:20px;font-size:18px;}
.toggle-btn{position:fixed;top:15px;left:15px;padding:8px;border:none;border-radius:8px;background:#444;color:#fff;cursor:pointer;z-index:1100;}
.main{flex:1;display:flex;flex-direction:column;min-height:100vh;}
.main-content{flex:1;display:flex;flex-direction:column;gap:20px;}
.card{background:var(--card);padding:25px;border-radius:20px;box-shadow:0 10px 25px rgba(0,0,0,0.1);}
h2,h3{color:var(--text);margin-bottom:15px;}
.summary{display:flex;flex-wrap:wrap;gap:20px;}
.summary div{flex:1;min-width:150px;background:var(--card);padding:20px;border-radius:15px;text-align:center;}
.summary div h3{margin-bottom:10px;color:var(--text);}
.summary div p{font-size:18px;font-weight:600;}
table{width:100%;border-collapse:collapse;margin-top:10px;}
table th, table td{padding:12px;border-bottom:1px solid var(--border);text-align:left;}
table th{background:var(--table-header);}
tr:nth-child(even){background:#f7f7f7;}
.dark tr:nth-child(even){background:#333;}
.status-over{color:#FF6B6B;font-weight:bold;}
.status-ok{color:#4CAF50;font-weight:bold;}
button.update-btn{padding:4px 8px;border:none;border-radius:6px;background:#6C63FF;color:#fff;cursor:pointer;}
button.update-btn:hover{background:#5750d3;}
button.add-btn{background:#6C63FF;color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:pointer;transition:0.3s;margin-bottom:10px;}
button.add-btn:hover{background:#5750d3;}
@media screen and (max-width:768px){.sidebar{transform:translateX(-100%);}.sidebar.active{transform:translateX(0);}.main{margin-left:0;}}
</style>
</head>
<body class="<?= $darkMode ? 'dark' : '' ?>">
    <?php if($is_demo): ?>

<?php endif; ?>
<button class="toggle-btn" onclick="toggleSidebar()">☰</button>
<div class="sidebar" id="sidebar">
<h2>Budget Tracker</h2>
<div class="user-info">👤 <?=htmlspecialchars($name)?><br><small><?=ucfirst($role)?></small></div>
<a href="dashboard.php">🏠 Dashboard</a>
<?php if(in_array($role,['student','staff'])): ?><a href="set_budget.php">💰 Budget Limits</a><?php endif; ?>
<a href="add_transactions.php">➕ Add Transaction</a>
<a href="view_report.php">📊 Reports</a>
<?php if($role==='admin'): ?>
    <a href="manage_staff.php">🧑‍💼 Manage Staff</a>
    <a href="manage_students.php">🎓 Manage Students</a>
    <a href="monitor_budget.php">📡Monitor Budgets</a>
<?php elseif($role==='staff'): ?>
    <a href="manage_students.php">🎓 Manage Students</a>
    <a href="monitor_budget.php">📡 Monitor Budgets</a>
<?php endif; ?>
<a href="messages.php">✉️ Messages <?= $unread_messages_count>0 ? "({$unread_messages_count})" : "" ?></a>
<a href="notifications.php">🔔 Notifications <?= $unread_notifications_count>0 ? "({$unread_notifications_count})" : "" ?></a>
<a href="settings.php">⚙️ Settings</a>
<a href="logout.php" style="margin-top:auto;background:#FF6B6B;">🚪 Logout</a>
</div>

<div class="main">
  <div class="main-content">

    <div class="summary">
      <div>
        <h3>Total Income</h3>
        <p>R <?=number_format($income_total,2)?></p>
      </div>
      <div>
        <h3>Total Expenses</h3>
        <p>R <?=number_format($expense_total,2)?></p>
      </div>
      <div>
        <h3>Balance</h3>
        <p>R <?=number_format($income_total-$expense_total,2)?></p>
      </div>
    </div>

    <?php if(!empty($budgets)): ?>
    <div class="card">
      <h2>Budget Limits (This Month)</h2>
      <table>
      <tr><th>Category</th><th>Limit (R)</th><th>Spent (R)</th><th>Balance (R)</th><th>Update Spent</th></tr>
      <?php foreach($budgets as $b):
          $spent = $b['SpentOverride']>0?$b['SpentOverride']:$b['Spent'];
          $balance = $b['LimitAmount'] - $spent;
      ?>
      <tr>
      <td><?=htmlspecialchars($b['CategoryName'])?></td>
      <td><?=number_format($b['LimitAmount'],2)?></td>
      <td><?=number_format($spent,2)?></td>
      <td class="<?= $balance<0?'status-over':'status-ok' ?>"><?=number_format($balance,2)?></td>
      <td>
      <form method="POST" style="display:flex;align-items:center;">
      <input type="hidden" name="budget_id" value="<?=$b['BudgetID']?>">
      <input type="number" step="0.01" name="spent_amount" value="<?=$spent?>" class="spent-input" required>
      <?php if(!$is_demo): ?>
<button type="submit" name="update_spent" class="update-btn">
    Update
</button>
<?php else: ?>
<button type="button" class="update-btn" disabled
style="background:#999;cursor:not-allowed;">
    Demo
</button>
<?php endif; ?>
      </form>
      </td>
      </tr>
      <?php endforeach; ?>
      </table>
    </div>
    <?php endif; ?>

    <?php if(in_array($role,['student','staff'])): ?>
    <div class="card">
      <h2>Spending Trend</h2>
      <canvas id="trendChart"></canvas>
    </div>
    <script>
    const ctx = document.getElementById('trendChart');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?=json_encode($trend_labels)?>,
            datasets: [
                {label: 'Income', data: <?=json_encode($trend_income)?>, borderColor:'#6C63FF', fill:false},
                {label: 'Expense', data: <?=json_encode($trend_expense)?>, borderColor:'#FF6B6B', fill:false}
            ]
        },
        options: {responsive:true, plugins:{legend:{position:'top'}}, scales:{y:{beginAtZero:true}}}
    });
    </script>
    <?php endif; ?>

    <?php if($role==='admin' && !empty($admin_overview)): ?>
    <div class="card">
      <h2>Admin Overview (All Users)</h2>
      <table>
      <tr><th>Name</th><th>Role</th><th>Total Income (R)</th><th>Total Expense (R)</th><th>Balance (R)</th></tr>
      <?php foreach($admin_overview as $u): ?>
      <tr>
      <td><?=htmlspecialchars($u['Name'])?></td>
      <td><?=htmlspecialchars($u['Role'])?></td>
      <td><?=number_format($u['TotalIncome'],2)?></td>
      <td><?=number_format($u['TotalExpense'],2)?></td>
      <td><?=number_format($u['TotalIncome'] - $u['TotalExpense'],2)?></td>
      </tr>
      <?php endforeach; ?>
      </table>
    </div>
    <?php endif; ?>

    <div class="card">
      <h2>Recent Transactions</h2>
      <?php if(($role==='student' || $role==='staff') && !$is_demo): ?>
<button class="add-btn" onclick="window.location.href='add_transactions.php'">
    Add Transaction
</button>
<?php endif; ?>
      <table>
      <tr><th>Date</th><th>Category</th><th>Description</th><th>Type</th><th>Amount (R)</th><?php if(in_array($role,['student','staff'])) echo '<th>Action</th>'; ?></tr>
      <?php while($row = $transactions->fetch_assoc()): ?>
      <tr>
      <td><?=htmlspecialchars($row['Date'])?></td>
      <td><?=htmlspecialchars($row['CategoryName'] ?? 'N/A')?></td>
      <td><?=htmlspecialchars($row['Description'])?></td>
      <td><?=ucfirst($row['Type'])?></td>
      <td><?=number_format($row['Amount'],2)?></td>
      <?php if(in_array($role,['student','staff'])): ?>
      <td>
        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this transaction?');">
            <input type="hidden" name="transaction_id" value="<?=$row['ID']?>">
            <input type="hidden" name="transaction_type" value="<?=$row['Type']?>">
            <button type="submit" name="delete_transaction" class="update-btn" style="background:#FF6B6B;">Delete</button>
        </form>
      </td>
      <?php endif; ?>
      </tr>
      <?php endwhile; ?>
      </table>
    </div>

  </div>
</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('active');}
</script>
</body>
</html>
