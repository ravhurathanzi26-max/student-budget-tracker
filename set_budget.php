<?php 
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['student','staff','admin'])) {
    header("Location: index.php");
    exit();
}

include 'db_connect.php';
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$message = "";

// --- Fetch dark mode preference ---
$stmt = $conn->prepare("SELECT DarkMode FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$dark_mode = $stmt->get_result()->fetch_assoc()['DarkMode'] ?? 0;

// --- Handle budget save ---
if (isset($_POST['save_budget'])) {
    $category_id = intval($_POST['category_id']);
    $limit_amount = floatval($_POST['limit_amount']);
    $month = intval($_POST['month']);
    $year = intval($_POST['year']);

    if ($category_id > 0 && $limit_amount > 0 && $month >= 1 && $month <= 12 && $year >= 2000) {
        $stmt = $conn->prepare("SELECT BudgetID FROM budgets WHERE UserID=? AND CategoryID=? AND Month=? AND Year=?");
        $stmt->bind_param("iiii", $user_id, $category_id, $month, $year);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $budget_id = $row['BudgetID'];

            $update = $conn->prepare("UPDATE budgets SET LimitAmount=? WHERE BudgetID=?");
            $update->bind_param("di", $limit_amount, $budget_id);
            $message = $update->execute() ? "✅ Budget updated successfully!" : "❌ Error updating budget: " . $conn->error;
        } else {
            $insert = $conn->prepare("INSERT INTO budgets (UserID, CategoryID, LimitAmount, Month, Year) VALUES (?,?,?,?,?)");
            $insert->bind_param("iidii", $user_id, $category_id, $limit_amount, $month, $year);
            $message = $insert->execute() ? "✅ Budget set successfully!" : "❌ Error saving budget: " . $conn->error;
        }
    } else {
        $message = "⚠️ Please fill in all fields correctly.";
    }
}

// --- Handle spent update ---
if (isset($_POST['update_spent'])) {
    $budget_id = intval($_POST['budget_id']);
    $spent_amount = floatval($_POST['spent_amount']);
    if($budget_id > 0 && $spent_amount >= 0){
        $update = $conn->prepare("UPDATE budgets SET SpentOverride=? WHERE BudgetID=? AND UserID=?");
        $update->bind_param("dii", $spent_amount, $budget_id, $user_id);
        $update->execute();
        $message = "✅ Spent amount updated!";
    }
}

// --- Handle budget delete ---
if (isset($_POST['delete_budget'])) {
    $budget_id = intval($_POST['budget_id']);
    if($budget_id > 0){
        $delete = $conn->prepare("DELETE FROM budgets WHERE BudgetID=? AND UserID=?");
        $delete->bind_param("ii", $budget_id, $user_id);
        $message = $delete->execute() ? "🗑️ Budget deleted successfully!" : "❌ Error deleting budget: " . $conn->error;
    }
}

// Fetch categories
$categories = $conn->query("SELECT CategoryID, Name FROM categories ORDER BY Name ASC");

// Fetch budgets with spent
$stmt = $conn->prepare("
    SELECT b.BudgetID, c.Name as CategoryName, b.LimitAmount, b.Month, b.Year,
           IFNULL(SUM(e.Amount),0) AS Spent,
           IFNULL(b.SpentOverride,0) AS SpentOverride
    FROM budgets b
    JOIN categories c ON b.CategoryID = c.CategoryID
    LEFT JOIN expenses e ON b.UserID = e.UserID AND b.CategoryID = e.CategoryID
        AND MONTH(e.Date) = b.Month AND YEAR(e.Date) = b.Year
    WHERE b.UserID=?
    GROUP BY b.BudgetID, c.Name, b.LimitAmount, b.Month, b.Year, b.SpentOverride
    ORDER BY b.Year DESC, b.Month DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$budgets = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Set Budget | Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
:root {
    --bg-color: #f5f5f5;
    --card-bg: #fff;
    --text-color: #333;
    --input-bg: #fff;
    --input-border: #ccc;
    --table-bg: #fff;
    --table-alt: #f9f9f9;
    --button-bg: #6C63FF;
    --button-hover: #5750d3;
    --alert-success: #4CAF50;
    --alert-error: #FF6B6B;
}
body.dark-mode {
    --bg-color: #1e1e2f;
    --card-bg: #2c2c3c;
    --text-color: #f0f0f0;
    --input-bg: #3a3a4d;
    --input-border: #555;
    --table-bg: #2c2c3c;
    --table-alt: #333;
}
* { box-sizing:border-box; margin:0; padding:0; font-family:'Inter',sans-serif; }
body { background: var(--bg-color); color: var(--text-color); padding:30px; }
.container { max-width:900px; margin:auto; }
h2 { margin-bottom:20px; color:var(--text-color); }
form { background: var(--card-bg); padding:20px; border-radius:15px; box-shadow:0 4px 15px rgba(0,0,0,0.1); margin-bottom:30px; }
select, input { width:100%; padding:12px; margin:10px 0; border:1px solid var(--input-border); border-radius:10px; background: var(--input-bg); color: var(--text-color); }
select option { background: var(--input-bg); color: var(--text-color); }
button { padding:10px 16px; border:none; border-radius:8px; background: var(--button-bg); color:#fff; font-weight:600; cursor:pointer; transition:0.3s; margin:2px; }
button:hover { background: var(--button-hover); }
a.dashboard-link { display:inline-block; margin-bottom:20px; color: var(--button-bg); font-weight:600; text-decoration:none; }
a.dashboard-link:hover { text-decoration:underline; }
table { width:100%; border-collapse:collapse; margin-top:20px; background: var(--table-bg); border-radius:10px; overflow:hidden; }
th, td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
th { background: var(--button-bg); color:#fff; }
tr:nth-child(even) { background: var(--table-alt); }
input.spent-input { width:80px; padding:4px; }
button.update-btn { background:#6C63FF; }
button.update-btn:hover { background:#5750d3; }
button.delete-btn { background:#FF6B6B; }
button.delete-btn:hover { background:#e05555; }
.alert { margin-bottom:20px; font-weight:600; padding:10px; border-radius:8px; }
.success { background: var(--alert-success); color:#fff; }
.error { background: var(--alert-error); color:#fff; }
.status-over { color:#FF6B6B; font-weight:bold; }
.status-ok { color:#4CAF50; font-weight:bold; }
</style>
</head>
<body class="<?= $dark_mode ? 'dark-mode' : '' ?>">
<div class="container">
    <h2>📊 Set Monthly Budget</h2>
   

    <?php if($message): ?>
        <div class="alert <?= strpos($message,'✅')!==false || strpos($message,'🗑️')!==false ? 'success' : 'error'; ?>">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <!-- Budget Form -->
    <form method="POST">
        <label>Category</label>
        <select name="category_id" required>
            <option value="">-- Select Category --</option>
            <?php while($row_cat = $categories->fetch_assoc()): ?>
                <option value="<?= $row_cat['CategoryID'] ?>"><?= htmlspecialchars($row_cat['Name']) ?></option>
            <?php endwhile; ?>
        </select>

        <label>Limit Amount (R)</label>
        <input type="number" name="limit_amount" step="0.01" required>

        <label>Month</label>
        <input type="number" name="month" min="1" max="12" value="<?= date('n') ?>" required>

        <label>Year</label>
        <input type="number" name="year" min="2000" max="2100" value="<?= date('Y') ?>" required>

        <button type="submit" name="save_budget">Save Budget</button>
    </form>

    <!-- Budget Table -->
    <h3>📋 Your Budgets</h3>
    <table>
        <tr>
            <th>Category</th>
            <th>Limit (R)</th>
            <th>Spent (R)</th>
            <th>Balance (R)</th>
            <th>Month</th>
            <th>Year</th>
            <th>Actions</th>
        </tr>
        <?php 
        $stmt->execute();
        $budgets = $stmt->get_result();
        while($row = $budgets->fetch_assoc()): 
            $spent = $row['SpentOverride'] > 0 ? $row['SpentOverride'] : $row['Spent'];
            $balance = $row['LimitAmount'] - $spent;
        ?>
        <tr>
            <td><?= htmlspecialchars($row['CategoryName']) ?></td>
            <td><?= number_format($row['LimitAmount'],2) ?></td>
            <td>
                <form method="POST" style="display:flex;align-items:center;gap:4px;">
                    <input type="hidden" name="budget_id" value="<?= $row['BudgetID'] ?>">
                    <input type="number" step="0.01" name="spent_amount" value="<?= $spent ?>" class="spent-input" required>
            </td>
            <td class="<?= $balance < 0 ? 'status-over' : 'status-ok' ?>"><?= number_format($balance,2) ?></td>
            <td><?= $row['Month'] ?></td>
            <td><?= $row['Year'] ?></td>
            <td>
                    <button type="submit" name="update_spent" class="update-btn">Update</button>
                    <button type="submit" name="delete_budget" class="delete-btn" onclick="return confirm('Are you sure you want to delete this budget?');">Delete</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>
</body>
 <a class="dashboard-link" href="dashboard.php">🏠 Back to Dashboard</a>
</html>
