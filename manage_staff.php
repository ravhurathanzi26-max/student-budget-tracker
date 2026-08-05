<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','staff'])) {
    header("Location: index.php");
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];
$name    = $_SESSION['fullname'];
$message = "";
$is_demo = 0;

// Check if current account is demo
$stmt = $conn->prepare("SELECT IsDemo FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($is_demo);
$stmt->fetch();
$stmt->close();
// --- Dark Mode ---
$stmt = $conn->prepare("SELECT DarkMode FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($dark_mode);
$stmt->fetch();
$stmt->close();

// --- Add Staff (Admin only) ---
if ($role === 'admin' && isset($_POST['add_staff'])) {

    if ($is_demo == 1) {

        $message = "⚠️ Demo admin cannot add staff.";

    } else {

        $staff_name  = trim($_POST['name']);
        $email       = trim($_POST['email']);
        $password    = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);

        if (!empty($staff_name) && !empty($email) && !empty($_POST['password'])) {

            $stmt = $conn->prepare("INSERT INTO Users (Name, Email, Password, Role) VALUES (?, ?, ?, 'staff')");
            $stmt->bind_param("sss", $staff_name, $email, $password);

            $message = $stmt->execute()
                ? "✅ Staff added successfully!"
                : "❌ Error adding staff.";

        } else {

            $message = "⚠️ All fields are required.";

        }
    }
}


// --- Edit Staff ---
if (isset($_POST['edit_staff'])) {

    if ($is_demo == 1) {

        $message = "⚠️ Demo admin cannot update staff.";

    } else {

        $staff_uid  = intval($_POST['edit_staff']);
        $staff_name = trim($_POST['name']);
        $email      = trim($_POST['email']);

        if (!empty($staff_name) && !empty($email)) {

            $stmt = $conn->prepare(
                "UPDATE users 
                 SET Name=?, Email=? 
                 WHERE UserID=? AND Role='staff'"
            );

            $stmt->bind_param("ssi", $staff_name, $email, $staff_uid);

            $message = $stmt->execute()
                ? "✅ Staff updated successfully!"
                : "❌ Error updating staff.";

        } else {

            $message = "⚠️ All fields are required.";

        }
    }
}


// --- Delete Staff (Admin only) ---
if ($role === 'admin' && isset($_GET['delete_staff'])) {

    if ($is_demo == 1) {

        $message = "⚠️ Demo admin cannot delete staff.";

    } else {

        $staff_uid = intval($_GET['delete_staff']);

        $stmt = $conn->prepare(
            "DELETE FROM users 
             WHERE UserID=? AND Role='staff'"
        );

        $stmt->bind_param("i", $staff_uid);

        $message = $stmt->execute()
            ? "✅ Staff deleted successfully!"
            : "❌ Error deleting staff.";

    }
}


// --- Delete Transaction ---
if (isset($_GET['delete_transaction'])) {

    if ($is_demo == 1) {

        $message = "⚠️ Demo admin cannot delete transactions.";

    } else {

        $txn_id = intval($_GET['delete_transaction']);

        if (in_array($role, ['staff','admin'])) {

            $stmt = $conn->prepare(
                "DELETE FROM income WHERE IncomeID=?"
            );
            $stmt->bind_param("i", $txn_id);
            $stmt->execute();


            $stmt = $conn->prepare(
                "DELETE FROM expenses WHERE ExpenseID=?"
            );
            $stmt->bind_param("i", $txn_id);
            $stmt->execute();


            $message = "✅ Transaction deleted successfully.";

        } else {

            $message = "❌ You do not have permission.";

        }
    }
}

// --- Staff List with Balances ---
$staff_list = $conn->query("
   SELECT 
u.UserID,
u.Name,
u.Email,

(
SELECT IFNULL(SUM(Amount),0)
FROM income 
WHERE UserID=u.UserID
) AS TotalIncome,

(
SELECT IFNULL(SUM(Amount),0)
FROM expenses
WHERE UserID=u.UserID
) AS TotalExpense

FROM users u
WHERE u.Role='staff'
ORDER BY u.Name ASC
");

// --- Transaction Filter ---
$from_date    = isset($_POST['from_date']) ? $_POST['from_date'] : null;
$to_date      = isset($_POST['to_date']) ? $_POST['to_date'] : null;
$filter_user  = isset($_POST['staff_filter']) ? intval($_POST['staff_filter']) : null;

if ($from_date && $to_date && $filter_user) {
    $stmt = $conn->prepare("
        SELECT incomeID AS ID, Date, Description, Amount, 'income' AS Type 
        FROM income WHERE UserID=? AND Date BETWEEN ? AND ?
        UNION ALL
        SELECT expenseID AS ID, Date, Description, Amount, 'expense' AS Type 
        FROM expenses WHERE UserID=? AND Date BETWEEN ? AND ?
        ORDER BY Date DESC
    ");
    $stmt->bind_param("ississ", $filter_user, $from_date, $to_date, $filter_user, $from_date, $to_date);
} elseif ($from_date && $to_date) {
    $stmt = $conn->prepare("
        SELECT incomeID AS ID, Date, Description, Amount, 'income' AS Type 
        FROM income WHERE Date BETWEEN ? AND ?
        UNION ALL
        SELECT expenseID AS ID, Date, Description, Amount, 'expense' AS Type 
        FROM expenses WHERE Date BETWEEN ? AND ?
        ORDER BY Date DESC
    ");
    $stmt->bind_param("ssss", $from_date, $to_date, $from_date, $to_date);
} else {
    $stmt = $conn->prepare("
        SELECT IncomeID AS ID, Date, Description, Amount, 'income' AS Type 
        FROM income
        UNION ALL
        SELECT expenseID AS ID, Date, Description, Amount, 'expense' AS Type 
        FROM expenses
        ORDER BY Date DESC
    ");
}
$stmt->execute();
$transactions = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Staff | Student Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Inter',sans-serif;}
body{display:flex;min-height:100vh;background:#f0f2f5;color:#333;transition:0.3s;}
body.dark-mode{background:#181a1b;color:#f5f5f5;}

.sidebar{width:220px;background:#6C63FF;color:#fff;flex-shrink:0;padding:20px;display:flex;flex-direction:column;}
.sidebar a{color:#fff;text-decoration:none;margin:8px 0;padding:10px;border-radius:8px;transition:0.3s;}
.sidebar a:hover{background:rgba(255,255,255,0.2);}
.sidebar h2{text-align:center;margin-bottom:20px;font-size:18px;}

.main{flex:1;padding:30px;}
.card{background:#fff;padding:25px;border-radius:20px;box-shadow:0 10px 25px rgba(0,0,0,0.1);}
body.dark-mode .card{background:#242526;color:#fff;}

input,select{width:100%;padding:10px;margin:8px 0;border:1px solid #ddd;border-radius:8px;}
body.dark-mode input, body.dark-mode select{background:#3b3b4f;color:#fff;border:1px solid #555;}

button{padding:10px 20px;border:none;border-radius:8px;background:#6C63FF;color:#fff;font-weight:600;cursor:pointer;}
button:hover{background:#5750d3;}

table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{padding:12px;border-bottom:1px solid #ddd;text-align:left;}
th{background:#6C63FF;color:#fff;}
tr:nth-child(even){background:#f9f9f9;}
body.dark-mode tr:nth-child(even){background:#333;color:#fff;}
body.dark-mode th{background:#444;color:#fff;}
.delete-btn{background:#FF6B6B;padding:6px 10px;border-radius:6px;color:#fff;text-decoration:none;}
.delete-btn:hover{background:#d34747;}

.alert{padding:12px;border-radius:8px;margin-bottom:15px;font-size:14px;}
.success{background:#4CAF50;color:#fff;}
.error{background:#FF6B6B;color:#fff;}

.back-link{display:block;margin-top:15px;text-decoration:none;font-weight:600;color:#6C63FF;}
</style>
</head>
<body class="<?= $dark_mode ? 'dark-mode' : '' ?>">

<div class="sidebar">
    <h2>Welcome, <?=htmlspecialchars($name);?></h2>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="add_transactions.php">➕ Add Transaction</a>
    <a href="view_report.php">📊 Reports</a>
    <a href="manage_staff.php">🧑‍💼 Manage Staff</a>
    <a href="manage_students.php">🎓 Manage Students</a>
    <a href="monitor_budget.php">📡 Monitor Budgets</a>
    <a href="messages.php">✉️ Messages</a>
    <a href="notifications.php">🔔 Notifications</a>
    <a href="settings.php">⚙️ Settings</a>
    <a href="logout.php" style="margin-top:auto;background:#FF6B6B;">🚪 Logout</a>
</div>

<div class="main">
    <div class="card">
        <h2>🧑‍💼 Manage Staff</h2>
        <?php if($message) echo "<div class='alert ".(strpos($message,'✅')!==false?'success':'error')."'>".htmlspecialchars($message)."</div>"; ?>

        <?php if($role === 'admin'): ?>
        <!-- Add Staff Form -->
        <form method="POST">
            <h3>Add New Staff</h3>
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="add_staff">Add Staff</button>
        </form>
        <?php endif; ?>

        <!-- Staff Table -->
        <h3 style="margin-top:25px;">All Staff</h3>
        <table>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Total Income</th>
                <th>Total Expense</th>
                <th>Balance</th>
                <th>Actions</th>
            </tr>
            <?php $i=1; while($row = $staff_list->fetch_assoc()): ?>
            <tr>
                <td><?= $i++; ?></td>
                <td>
                    <form method="POST" style="display:inline-block;">
                        <input type="hidden" name="edit_staff" value="<?= $row['UserID'] ?>">
                        <input type="text" name="name" value="<?= htmlspecialchars($row['Name']) ?>" required>
                </td>
                <td><input type="email" name="email" value="<?= htmlspecialchars($row['Email']) ?>" required></td>
                <td>R <?= number_format($row['TotalIncome'],2) ?></td>
                <td>R <?= number_format($row['TotalExpense'],2) ?></td>
                <td>R <?= number_format($row['TotalIncome'] - $row['TotalExpense'],2) ?></td>
                <td>
                    <?php if($is_demo == 1): ?>

<button type="button" disabled>
🔒 Update Disabled
</button>

<?php else: ?>
<button type="submit">
Update
</button>
<?php endif; ?>
                    </form>
                    <?php if($role === 'admin'): ?>
                        <?php if($is_demo == 1): ?>

<button type="button" disabled>
🔒 Delete Disabled
</button>

<?php else: ?>

<a href="?delete_staff=<?= $row['UserID'] ?>" 
class="delete-btn"
onclick="return confirm('Delete this staff?')">
Delete
</a>

<?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

        <!-- Transaction Filter -->
        <h3 style="margin-top:25px;">🗂 Filter Transactions</h3>
        <form method="POST">
            <label>From:</label>
            <input type="date" name="from_date" value="<?= htmlspecialchars($from_date ?? '') ?>" required>
            <label>To:</label>
            <input type="date" name="to_date" value="<?= htmlspecialchars($to_date ?? '') ?>" required>
            <label>Staff:</label>
            <select name="staff_filter">
                <option value="">All Staff</option>
                <?php
                $staff_options = $conn->query("SELECT UserID, Name FROM Users WHERE Role='staff' ORDER BY Name ASC");
                while($s = $staff_options->fetch_assoc()):
                ?>
                    <option value="<?= $s['UserID'] ?>" <?= ($filter_user==$s['UserID']?'selected':'') ?>>
                        <?= htmlspecialchars($s['Name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit">Filter</button>
        </form>

        <!-- Transactions Table -->
        <h3 style="margin-top:25px;">🗑 Delete Transactions</h3>
        <table>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th>Amount</th>
                <th>Action</th>
            </tr>
            <?php $j=1; while($txn = $transactions->fetch_assoc()): ?>
            <tr>
                <td><?= $j++; ?></td>
                <td><?= htmlspecialchars($txn['Date']) ?></td>
                <td><?= htmlspecialchars($txn['Type']) ?></td>
                <td><?= htmlspecialchars($txn['Description']) ?></td>
                <td>R <?= number_format($txn['Amount'],2) ?></td>
                <td>
                    <a href="?delete_transaction=<?= $txn['ID'] ?>" class="delete-btn" onclick="return confirm('Delete this transaction?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

        <a href="dashboard.php" class="back-link">🏠 Back to Dashboard</a>
    </div>
</div>
</body>
</html>
