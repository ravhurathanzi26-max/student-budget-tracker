<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include 'db_connect.php';

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// --- Fetch dark mode preference ---
$stmt = $conn->prepare("SELECT DarkMode FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$dark_mode = $stmt->get_result()->fetch_assoc()['DarkMode'] ?? 0;

// Determine whose report to view
$report_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : $user_id;

// Permission check
if ($role === 'student' && $report_user_id !== $user_id) {
    die("❌ You are not allowed to view other students' reports.");
}

// Fetch user info
$stmt = $conn->prepare("SELECT UserID, Name, Email, Role FROM users WHERE UserID=?");
$stmt->bind_param("i", $report_user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) die("❌ User not found.");

// Fetch transactions
$stmt = $conn->prepare("
    SELECT Amount, Description, Date, 'income' AS Type, c.Name AS CategoryName 
    FROM income i 
    LEFT JOIN categories c ON i.CategoryID = c.CategoryID 
    WHERE UserID=?
    UNION ALL
    SELECT Amount, Description, Date, 'expense' AS Type, c.Name AS CategoryName 
    FROM expenses e 
    LEFT JOIN categories c ON e.CategoryID = c.CategoryID 
    WHERE UserID=?
    ORDER BY Date ASC
");
$stmt->bind_param("ii", $report_user_id, $report_user_id);
$stmt->execute();
$transactions = $stmt->get_result();

// Calculate total income and total expense
$stmt = $conn->prepare("
    SELECT 
        (SELECT IFNULL(SUM(Amount),0) FROM income WHERE UserID=?) AS total_income,
        (SELECT IFNULL(SUM(Amount),0) FROM expenses WHERE UserID=?) AS total_expense
");
$stmt->bind_param("ii", $report_user_id, $report_user_id);
$stmt->execute();
$totals = $stmt->get_result()->fetch_assoc();
$total_income = $totals['total_income'];
$total_expense = $totals['total_expense'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Report - <?= htmlspecialchars($user['Name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { font-family:'Inter',sans-serif; background:#f4f6f9; margin:0; padding:20px; transition:0.3s; }
body.dark-mode { background:#181a1b; color:#f5f5f5; }
.container { max-width:1000px; margin:auto; background:#fff; padding:20px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); transition:0.3s; }
body.dark-mode .container { background:#242526; color:#f0f0f0; }
h1,h2,h3 { color:#333; margin-bottom:10px; }
body.dark-mode h1,h2,h3 { color:#fff; }
.table { width:100%; border-collapse:collapse; margin-top:20px; }
.table th, .table td { padding:10px; border-bottom:1px solid #ddd; text-align:left; }
body.dark-mode .table th, body.dark-mode .table td { border-color:#555; }
.table th { background:#6C63FF; color:#fff; }
.summary { margin:20px 0; padding:15px; background:#eef; border-radius:8px; transition:0.3s; }
body.dark-mode .summary { background:#333; }
button { padding:10px 15px; background:#6C63FF; color:#fff; border:none; border-radius:8px; cursor:pointer; transition:0.3s; }
button:hover { background:#5548d9; }
a { color:#6C63FF; text-decoration:none; }
body.dark-mode a { color:#9ec1ff; }
</style>
</head>
<body class="<?= $dark_mode ? 'dark-mode' : '' ?>">
<div class="container">
    <h1>Report: <?= htmlspecialchars($user['Name']) ?></h1>
    <p>Email: <?= htmlspecialchars($user['Email']) ?> | Role: <?= htmlspecialchars($user['Role']) ?></p>

    <div class="summary">
        <h3>Summary</h3>
        <p>Total Income: R <?= number_format($total_income,2) ?></p>
        <p>Total Expenses: R <?= number_format($total_expense,2) ?></p>
        <p>Net Savings: R <?= number_format($total_income - $total_expense,2) ?></p>
    </div>

    <h3>📊 Spending Trend</h3>
    <canvas id="trendChart" style="height:350px;"></canvas>

    <?php
    // Prepare chart data
    $trend_labels = [];
    $trend_income = [];
    $trend_expense = [];
    $month_names = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];

    $stmt = $conn->prepare("
        SELECT MONTH(Date) AS month,
               SUM(CASE WHEN Type='income' THEN Amount ELSE 0 END) AS income_total,
               SUM(CASE WHEN Type='expense' THEN Amount ELSE 0 END) AS expense_total
        FROM (
            SELECT Amount, Date, 'income' AS Type FROM income WHERE UserID=?
            UNION ALL
            SELECT Amount, Date, 'expense' AS Type FROM expenses WHERE UserID=?
        ) t
        GROUP BY MONTH(Date)
        ORDER BY month ASC
    ");
    $stmt->bind_param("ii", $report_user_id, $report_user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while($row = $res->fetch_assoc()){
        $month_index = intval($row['month']) - 1;
        $trend_labels[] = $month_names[$month_index];
        $trend_income[] = $row['income_total'];
        $trend_expense[] = $row['expense_total'];
    }
    ?>

    <script>
    const ctx = document.getElementById('trendChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($trend_labels) ?>,
            datasets: [
                {
                    label: 'Income (R)',
                    data: <?= json_encode($trend_income) ?>,
                    backgroundColor: [
                        '#FFD700','#ADFF2F','#00CED1','#8A2BE2','#FF69B4','#FF8C00',
                        '#00FA9A','#FF6347','#7B68EE','#00BFFF','#FF1493','#32CD32'
                    ],
                    borderRadius: 15,
                    barPercentage: 0.7,
                    stack: 'Stack 0'
                },
                {
                    label: 'Expenses (R)',
                    data: <?= json_encode($trend_expense) ?>,
                    backgroundColor: [
                        '#FF6347','#FF4500','#FF1493','#DC143C','#FF7F50','#FF69B4',
                        '#FF00FF','#FF8C00','#FFB6C1','#FF4500','#FF6347','#FF1493'
                    ],
                    borderRadius: 15,
                    barPercentage: 0.7,
                    stack: 'Stack 0'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top', labels: { font: { size: 14 }, color: "<?= $dark_mode ? '#fff':'#000' ?>" } },
                tooltip: { mode: 'index', intersect: false }
            },
            interaction: { mode: 'nearest', axis: 'x', intersect: false },
            scales: {
                y: { 
                    beginAtZero: true, 
                    stacked: true,
                    ticks: { color: "<?= $dark_mode ? '#fff':'#000' ?>", callback: function(value){ return 'R '+value.toLocaleString(); } } 
                },
                x: { stacked: true, ticks: { color: "<?= $dark_mode ? '#fff':'#000' ?>", font: { size: 13 } } }
            }
        }
    });
    </script>

    <h3>Transactions</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Category</th>
                <th>Description</th>
                <th>Amount (R)</th>
            </tr>
        </thead>
        <tbody>

<?php if($transactions->num_rows > 0): ?>

    <?php while($txn = $transactions->fetch_assoc()): ?>

    <tr>
        <td><?= htmlspecialchars($txn['Date']) ?></td>
        <td><?= htmlspecialchars($txn['Type']) ?></td>
        <td><?= htmlspecialchars($txn['CategoryName'] ?? 'N/A') ?></td>
        <td><?= htmlspecialchars($txn['Description']) ?></td>
        <td><?= number_format($txn['Amount'],2) ?></td>
    </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>
        <td colspan="5" style="text-align:center;">
            No transactions found.
        </td>
    </tr>

<?php endif; ?>

</tbody>
    </table>

    <br>
    <form method="POST" action="download_report.php">
        <input type="hidden" name="user_id" value="<?= $report_user_id ?>">
        <button type="submit">Export_PDF</button>
    </form>

    <br><a href="dashboard.php">🏠 Back to Dashboard</a>
</div>
</body>
</html>
