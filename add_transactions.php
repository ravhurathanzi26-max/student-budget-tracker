<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }

include 'db_connect.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$name = $_SESSION['fullname'];
// -------------------------------
// Demo Mode
// -------------------------------
$is_demo = isset($_SESSION['demo']) && $_SESSION['demo'] === true;
$message = "";

// --- Dark Mode ---
$stmt = $conn->prepare("SELECT DarkMode FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$dark_mode = $stmt->get_result()->fetch_assoc()['DarkMode'] ?? 0;

// Fetch categories
$income_categories = $conn->query("SELECT CategoryID, Name FROM categories WHERE CategoryType='income' ORDER BY Name ASC");
$expense_categories = $conn->query("SELECT CategoryID, Name FROM categories WHERE CategoryType='expense' ORDER BY Name ASC");

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $type = $_POST['type'];
    $category = intval($_POST['category']);
    $amount = floatval($_POST['amount']);
    $date = $_POST['date'];
    $desc = trim($_POST['description']);
    $today = date("Y-m-d");

    // --- Server-side validation: future date not allowed
    if (strtotime($date) > strtotime($today)) {
        $message = "⚠️ Transaction date cannot be in the future.";
    } elseif(!$type || !$category || $amount <= 0 || !$date) {
        $message = "⚠️ Please fill all required fields.";
    } else {
        if($is_demo){

    $message = "ℹ️ Demo Mode: Transaction was simulated successfully but was not saved.";

}else{

    $table = $type==='income' ? "income" : "expenses";

    $stmt = $conn->prepare("
        INSERT INTO $table
        (UserID, Amount, CategoryID, Date, Description)
        VALUES (?,?,?,?,?)
    ");

    $stmt->bind_param(
        "idiss",
        $user_id,
        $amount,
        $category,
        $date,
        $desc
    );

    $message = $stmt->execute()
        ? "✅ $type added successfully!"
        : "❌ Failed to add $type.";

}
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Transaction | Student Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Inter',sans-serif;}
body{display:flex;min-height:100vh;background:#f0f2f5;color:#333;transition:0.3s;}
body.dark-mode{background:#181a1b;color:#f5f5f5;}
.sidebar{width:220px;background:#6C63FF;color:#fff;flex-shrink:0;padding:20px;display:flex;flex-direction:column;}
.sidebar a{color:#fff;text-decoration:none;margin:8px 0;padding:10px;border-radius:8px;transition:0.3s;}
.sidebar a:hover{background:rgba(255,255,255,0.2);}
.sidebar h2{text-align:center;margin-bottom:20px;font-size:18px;}
.main{flex:1;padding:30px;display:flex;justify-content:center;align-items:flex-start;}
.card{background:#fff;padding:25px;border-radius:20px;box-shadow:0 10px 25px rgba(0,0,0,0.1);width:100%;max-width:500px;transition:0.3s;}
body.dark-mode .card{background:#242526;color:#fff;}
input, select, textarea{width:100%;padding:12px;margin-bottom:15px;border:1px solid #ddd;border-radius:10px;font-size:16px;transition:0.3s;}
body.dark-mode input, body.dark-mode select, body.dark-mode textarea{background:#3b3b4f;color:#fff;border:1px solid #555;}
button{width:100%;padding:14px;border:none;border-radius:10px;background:#6C63FF;color:#fff;font-weight:600;cursor:pointer;transition:0.3s;}
button:hover{background:#5750d3;}
button:disabled{background:#ccc;cursor:not-allowed;}
.alert{padding:12px;border-radius:8px;margin-bottom:15px;font-size:14px;}
.success{background:#4CAF50;color:#fff;}
.error{background:#FF6B6B;color:#fff;}
.back-link{display:block;margin-top:15px;text-decoration:none;font-weight:600;color:#6C63FF;}
.alert{padding:12px;border-radius:8px;margin-bottom:15px;font-size:14px;}
.success{background:#4CAF50;color:#fff;}
.error{background:#FF6B6B;color:#fff;}
.warning{background:#FFD166;color:#000;}
</style>
</head>
<body class="<?= $dark_mode ? 'dark-mode' : '' ?>">

<div class="sidebar">
<h2>Welcome, <?=htmlspecialchars($name)?></h2>
<a href="dashboard.php">🏠 Dashboard</a>
<?php if($role==='student'): ?>
<a href="set_budget.php">💰 Budget Limits</a>
<a href="add_transactions.php">➕ Add Transaction</a>
<a href="view_report.php">📊 Reports</a>
<?php endif; ?>
<?php if($role==='admin'): ?>
<a href="add_transactions.php">➕ Add Transaction</a>
<a href="view_report.php">📊 Reports</a>
<a href="manage_staff.php">🧑‍💼 Manage Staff</a>
<a href="manage_students.php">🎓 Manage Students</a>
<a href="monitor_budget.php">📡 Monitor Budgets</a>
<?php endif; ?>
<?php if($role==='staff'): ?>
<a href="set_budget.php">💰 Budget Limits</a>
<a href="add_transactions.php">➕ Add Transaction</a>
<a href="view_report.php">📊 Reports</a>
<a href="manage_students.php">🎓 Manage Students</a>
<a href="monitor_budget.php">📡 Monitor Budgets</a>
<?php endif; ?>
<a href="messages.php">✉️ Messages</a>
<a href="notifications.php">🔔 Notifications</a>
<a href="settings.php">⚙️ Settings</a>
<a href="logout.php" style="margin-top:auto;background:#FF6B6B;">🚪 Logout</a>
</div>

<div class="main">
    <div class="card">
        <h2>➕ Add Transaction</h2>
     <?php
if($message){

    $class = "error";

    if(strpos($message,"✅") !== false){
        $class = "success";
    }

    if(strpos($message,"ℹ️") !== false){
        $class = "warning";
    }

    echo "<div class='alert {$class}'>"
        .htmlspecialchars($message).
        "</div>";
}
?>

        <form method="POST">
            <select name="type" id="type" required onchange="updateCategories()">
                <option value="">Select Type</option>
                <option value="income">Income</option>
                <option value="expense">Expense</option>
            </select>
            <select name="category" id="category" required>
                <option value="">Select Category</option>
            </select>
            <input type="number" step="0.01" name="amount" placeholder="Amount (R)" required>
            <input type="date" name="date" id="dateField" max="<?=date('Y-m-d')?>" required>
            <div id="pastWarning" class="alert warning" style="display:none;">⚠️ Recording a past transaction. Make sure the amount is correct.</div>
            <input type="text" name="description" placeholder="Description">
            <button type="submit" id="submitBtn">Add Transaction</button>
        </form>

        <a href="dashboard.php" class="back-link">🏠 Back to Dashboard</a>
    </div>
</div>

<script>
const incomeCategories = <?=json_encode($income_categories->fetch_all(MYSQLI_ASSOC))?>;
const expenseCategories = <?=json_encode($expense_categories->fetch_all(MYSQLI_ASSOC))?>;

function updateCategories(){
    const type = document.getElementById('type').value;
    const catSelect = document.getElementById('category');
    catSelect.innerHTML = '<option value="">Select Category</option>';
    const categories = type==='income'? incomeCategories : expenseCategories;
    categories.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.CategoryID;
        opt.textContent = c.Name;
        catSelect.appendChild(opt);
    });
}

// Client-side check for future and past dates
const dateField = document.getElementById('dateField');
const submitBtn = document.getElementById('submitBtn');
const pastWarning = document.getElementById('pastWarning');
const today = new Date().toISOString().split('T')[0];

function checkDate() {
    const selectedDate = new Date(dateField.value);
    const currentDate = new Date(today);

    if(selectedDate > currentDate) {
        submitBtn.disabled = true;
        submitBtn.textContent = "❌ Future date not allowed";
        pastWarning.style.display = "none";
    } else {
        submitBtn.disabled = false;
        submitBtn.textContent = "Add Transaction";
        pastWarning.style.display = selectedDate < currentDate ? "block" : "none";
    }
}
dateField.addEventListener('input', checkDate);
checkDate();

</script>
</body>
</html>
