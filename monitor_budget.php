<?php
    error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['staff','admin'])) {
    header("Location: index.php");
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];
$name    = $_SESSION['fullname'];
$message = "";

// --- Dark mode ---
$stmt = $conn->prepare("SELECT DarkMode FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$dark_mode = $stmt->get_result()->fetch_assoc()['DarkMode'] ?? 0;

// --- Send Warning ---
if (isset($_POST['send_warning'])) {
    $receiverID = intval($_POST['user_id']);
    $title = "⚠️ Budget Limit Exceeded";
    $msg   = "You have exceeded your allocated budget. Please review your expenses.";

    $stmt = $conn->prepare("INSERT INTO notifications (UserID, SenderID, Title, Message) VALUES (?,?,?,?)");
    $stmt->bind_param("iiss", $receiverID, $user_id, $title, $msg);
    $stmt->execute();

    $message = "✅ Warning notification sent!";
}

// --- Delete Budgets by Month/Year (admin only) ---
if (isset($_POST['delete_budget']) && $role === 'admin') {
    $targetUserID = intval($_POST['user_id']);
    $month = intval($_POST['month']);
    $year  = intval($_POST['year']);

    $stmt = $conn->prepare("DELETE FROM budgets WHERE UserID=? AND Month=? AND Year=?");
    $stmt->bind_param("iii", $targetUserID, $month, $year);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "🗑️ Budgets for $month/$year deleted successfully.";
    } else {
        $message = "⚠️ No budgets found for that period.";
    }
    $stmt->close();
}

// --- Role-based user filtering ---
$user_filter = $role === 'staff' ? "WHERE u.Role='student'" : "";

// --- Fetch budgets with spent ---
$sql = "
SELECT
    u.UserID,
    u.Name,
    IFNULL(b.TotalBudget,0) AS TotalBudget,
    IFNULL(i.TotalIncome,0) AS TotalIncome,
    IFNULL(e.TotalExpenses,0) AS TotalExpenses,
    IFNULL(s.Spent,0) AS Spent
FROM users u

LEFT JOIN (
    SELECT UserID, SUM(LimitAmount) AS TotalBudget
    FROM budgets
    GROUP BY UserID
) b ON u.UserID = b.UserID

LEFT JOIN (
    SELECT UserID, SUM(Amount) AS TotalIncome
    FROM income
    GROUP BY UserID
) i ON u.UserID = i.UserID

LEFT JOIN (
    SELECT UserID, SUM(Amount) AS TotalExpenses
    FROM expenses
    GROUP BY UserID
) e ON u.UserID = e.UserID

LEFT JOIN (
    SELECT UserID, SUM(Amount) AS Spent
    FROM expenses
    GROUP BY UserID
) s ON u.UserID = s.UserID

$user_filter

ORDER BY u.Name ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("SQL Error: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Monitor Budgets | Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
/* same styles as before */
*{box-sizing:border-box;margin:0;padding:0;font-family:'Inter',sans-serif;transition:0.3s;}
body{display:flex;min-height:100vh;background:#f0f2f5;color:#333;transition:0.3s;}
body.dark-mode{background:#181a1b;color:#f5f5f5;}
.main{flex:1;padding:30px;}
.card{background:#fff;padding:25px;border-radius:20px;box-shadow:0 10px 25px rgba(0,0,0,0.1);margin-bottom:25px;}
body.dark-mode .card{background:#242526;color:#fff;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{padding:12px;border-bottom:1px solid #ddd;text-align:left;}
table th{background:#6C63FF;color:#fff;}
.badge{padding:4px 8px;border-radius:12px;color:#fff;font-weight:600;}
.badge-success{background:#28a745;}
.badge-warning{background:#ffc107;color:#000;}
.badge-danger{background:#dc3545;}
button{padding:6px 12px;border:none;border-radius:5px;cursor:pointer;}
button.warning{background:#dc3545;color:#fff;}
button.warning:hover{background:#c82333;}
button.delete{background:#6c757d;color:#fff;}
button.delete:hover{background:#5a6268;}
select{padding:5px;border-radius:5px;margin-right:5px;}
.message{padding:10px;margin-bottom:15px;border-radius:6px;font-weight:600;background:#d1ecf1;color:#0c5460;border:1px solid #bee5eb;}
</style>
</head>
<body class="<?= $dark_mode ? 'dark-mode' : '' ?>">

<div class="main">
<h2>📊 Monitor Budgets</h2>

<?php if($message): ?>
<div class="message"><?= $message ?></div>
<?php endif; ?>

<div class="card">
<table>
<tr>
<th>Name</th>
<th>Total Budget (R)</th>
<th>Total Income (R)</th>
<th>Total Expenses (R)</th>
<th>Spent (R)</th>
<th>Remaining (R)</th>
<th>Action</th>
</tr>
<?php while($row=$result->fetch_assoc()):
    $remaining = $row['TotalBudget'] - $row['Spent'];
    if($remaining<0) $badge='badge-danger';
    elseif($remaining<$row['TotalBudget']*0.2) $badge='badge-warning';
    else $badge='badge-success';
?>
<tr>
<td><?= htmlspecialchars($row['Name']) ?></td>
<td><?= number_format($row['TotalBudget'],2) ?></td>
<td><?= number_format($row['TotalIncome'],2) ?></td>
<td><?= number_format($row['TotalExpenses'],2) ?></td>
<td><?= number_format($row['Spent'],2) ?></td>
<td><span class="badge <?= $badge ?>"><?= number_format($remaining,2) ?></span></td>
<td style="display:flex;flex-direction:column;gap:5px;">
    <?php if($row['Spent'] > $row['TotalBudget']): ?>
    <form method="POST">
        <input type="hidden" name="user_id" value="<?= $row['UserID'] ?>">
        <button type="submit" class="warning" name="send_warning">Send Warning</button>
    </form>
    <?php endif; ?>

    <?php if($role === 'admin'): ?>
    <form method="POST" onsubmit="return confirm('⚠️ Delete budgets for selected month/year?');">
        <input type="hidden" name="user_id" value="<?= $row['UserID'] ?>">
        <select name="month" required>
            <?php for($m=1;$m<=12;$m++): ?>
            <option value="<?= $m ?>"><?= date('F', mktime(0,0,0,$m,10)) ?></option>
            <?php endfor; ?>
        </select>
        <select name="year" required>
            <?php for($y=date('Y');$y>=date('Y')-5;$y--): ?>
            <option value="<?= $y ?>"><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <button type="submit" class="delete" name="delete_budget">Delete Budgets</button>
    </form>
    <?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>
<div class="back-links"><a href="dashboard.php">🏠 Back to Dashboard</a></div>
</div>
</body>
</html>