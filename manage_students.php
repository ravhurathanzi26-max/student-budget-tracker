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
$can_manage_students = true;
// Check if current account is demo
$stmt = $conn->prepare("SELECT IsDemo FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($is_demo);
$stmt->fetch();
$stmt->close();


// Disable management actions for demo accounts
if($is_demo == 1){
    $can_manage_students = false;
}

// --- Fetch dark mode preference from DB ---
$stmt = $conn->prepare("SELECT DarkMode FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($dark_mode);
$stmt->fetch();
$stmt->close();

// ---------------- Handle Add Student (Admin only) ----------------
if ($can_manage_students && in_array($role,['admin','staff']) && isset($_POST['add_student'])) {
    $student_name = trim($_POST['name']);
    $email        = trim($_POST['email']);
    $student_id   = trim($_POST['student_id']);
    $password     = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if (!empty($student_name) && !empty($email) && !empty($student_id) && !empty($_POST['password'])) {
        $stmt = $conn->prepare("INSERT INTO users (Name, Email, Password, Role, StudentID) VALUES (?, ?, ?, 'student', ?)");
        $stmt->bind_param("ssss", $student_name, $email, $password, $student_id);
        $message = $stmt->execute() ? "✅ Student added successfully!" : "❌ Error adding student.";
    } else {
        $message = "⚠️ All fields are required.";
    }
}

// ---------------- Handle Edit Student ----------------
if (isset($_POST['edit_student'])) {

    if(!$can_manage_students){
        $message = "⚠️ Demo accounts cannot update students.";
    }
    else {


        $student_uid = intval($_POST['edit_student']);
        $student_name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $student_id = trim($_POST['student_id']);

        if (!empty($student_name) && !empty($email) && !empty($student_id)) {

            $stmt = $conn->prepare("
            UPDATE users 
            SET Name=?, Email=?, StudentID=? 
            WHERE UserID=? AND Role='student'
            ");

            $stmt->bind_param(
                "sssi",
                $student_name,
                $email,
                $student_id,
                $student_uid
            );

            $message = $stmt->execute()
            ? "✅ Student updated successfully!"
            : "not permitted to update student.";
        }
    }
}

// ---------------- Handle Delete Student (Admin only) ----------------
if ($can_manage_students && isset($_GET['delete_student'])) {


    if($is_demo == 1){

        $message = "⚠️ Demo admin cannot delete students.";

    } else {


        $student_uid = intval($_GET['delete_student']);

        $stmt = $conn->prepare("
        DELETE FROM users 
        WHERE UserID=? AND Role='student'
        ");

        $stmt->bind_param("i",$student_uid);

        if($stmt->execute()){

            $message = "✅ Student deleted successfully!";

        }else{

            $message = "Demo accounts are not allowed to delete students.";
        }

    }
}

// ---------------- Handle Delete Transaction ----------------
if (isset($_GET['delete_transaction'])) {
    $txn_id = intval($_GET['delete_transaction']);
    if (in_array($role, ['staff','admin'])) {
        $stmt = $conn->prepare("DELETE FROM income WHERE IncomeID=?");
        $stmt->bind_param("i", $txn_id);
        $stmt->execute();
        $stmt = $conn->prepare("DELETE FROM expenses WHERE ExpenseID=?");
        $stmt->bind_param("i", $txn_id);
        if ($stmt->execute()) {
            $message = "✅ Transaction deleted successfully.";
        } else {
            $message = "❌ Error deleting transaction.";
        }
    } else {
        $message = "❌ You do not have permission.";
    }
}

// ---------------- Fetch Students List ----------------
$students_list = $conn->query("
    SELECT u.UserID, u.Name, u.Email, u.StudentID,
    IFNULL(SUM(i.Amount),0) AS TotalIncome,
    IFNULL(SUM(e.Amount),0) AS TotalExpense
    FROM users u
    LEFT JOIN income i ON u.UserID = i.UserID
    LEFT JOIN expenses e ON u.UserID = e.UserID
    WHERE u.Role='student'
    GROUP BY u.UserID
    ORDER BY u.Name ASC
");

// ---------------- Transaction Filter ----------------
$from_date    = isset($_POST['from_date']) ? $_POST['from_date'] : null;
$to_date      = isset($_POST['to_date']) ? $_POST['to_date'] : null;
$filter_user  = isset($_POST['student_filter']) ? intval($_POST['student_filter']) : null;

if ($from_date && $to_date && $filter_user) {
    $stmt = $conn->prepare("
        SELECT I\incomeID AS ID, Date, Description, Amount, 'income' AS Type 
        FROM income WHERE UserID=? AND Date BETWEEN ? AND ?
        UNION ALL
        SELECT expenseID AS ID, Date, Description, Amount, 'expense' AS Type 
        FROM expenses WHERE UserID=? AND Date BETWEEN ? AND ?
        ORDER BY Date DESC
    ");
    $stmt->bind_param("ississ", $filter_user, $from_date, $to_date, $filter_user, $from_date, $to_date);
} elseif ($from_date && $to_date) {
    $stmt = $conn->prepare("
        SELECT IncomeID AS ID, Date, Description, Amount, 'income' AS Type 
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
        SELECT ExpenseID AS ID, Date, Description, Amount, 'expense' AS Type 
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
<title>Manage Students | Student Budget Tracker</title>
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
        <h2>🎓 Manage Students</h2>
        <?php if($message) echo "<div class='alert ".(strpos($message,'✅')!==false?'success':'error')."'>".htmlspecialchars($message)."</div>"; ?>

        <?php if($can_manage_students && in_array($role,['admin','staff'])): ?>
        <!-- Add Student Form -->
        <form method="POST">
            <h3>Add New Student</h3>
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="student_id" placeholder="Student ID" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="add_student">Add Student</button>
        </form>
        <?php endif; ?>

        <!-- Student Table -->
        <h3 style="margin-top:25px;">All Students</h3>
        <table>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Student ID</th>
                <th>Total Income</th>
                <th>Total Expense</th>
                <th>Balance</th>
                <th>Actions</th>
            </tr>
            <?php $i=1; while($row = $students_list->fetch_assoc()): ?>
            <tr>
                <td><?= $i++; ?></td>
                <td>
                    <form method="POST" style="display:inline-block;">
                        <input type="hidden" name="edit_student" value="<?= $row['UserID'] ?>">
                        <input type="text" name="name" value="<?= htmlspecialchars($row['Name']) ?>" required>
                </td>
                <td><input type="email" name="email" value="<?= htmlspecialchars($row['Email']) ?>" required></td>
                <td><input type="text" name="student_id" value="<?= htmlspecialchars($row['StudentID']) ?>" required></td>
                <td>R <?= number_format($row['TotalIncome'],2) ?></td>
                <td>R <?= number_format($row['TotalExpense'],2) ?></td>
                <td>R <?= number_format($row['TotalIncome'] - $row['TotalExpense'],2) ?></td>
                <td>
                    <?php if($is_demo == 1): ?>

<button type="button" disabled>
🔒 Demo Disabled
</button>

<?php else: ?>

<button type="submit">
Update
</button>

<?php endif; ?>
                    </form>
                    <?php if($is_demo == 1): ?>

<button type="button" disabled>
🔒 Delete Disabled
</button>

<?php else: ?>

<a href="?delete_student=<?= $row['UserID'] ?>" 
class="delete-btn"
onclick="return confirm('Delete this student?')">
Delete
</a>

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
            <label>Student:</label>
            <select name="student_filter">
                <option value="">All Students</option>
                <?php
                $student_options = $conn->query("SELECT UserID, Name FROM users WHERE Role='student' ORDER BY Name ASC");
                while($s = $student_options->fetch_assoc()):
                ?>
                    <option value="<?= $s['UserID'] ?>" <?= ($filter_user==$s['UserID']?'selected':'') ?>>
                        <?= htmlspecialchars($s['Name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit">Filter</button>
        </form>

        <!-- Transactions Table -->
        <h3 style="margin-top:25px;">🗑 Delete Old Transactions</h3>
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