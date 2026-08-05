<?php
    error_reporting(E_ALL);
ini_set('display_errors', 1);

ob_start();
session_start();
// download_report.php
ob_start();
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once('tcpdf/tcpdf.php');
include 'db_connect.php';

$report_user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : $_SESSION['user_id'];
$report_user_id = isset($_POST['user_id']) 
    ? intval($_POST['user_id']) 
    : $_SESSION['user_id'];


if ($_SESSION['role'] === 'student' && $report_user_id != $_SESSION['user_id']) {
    die("❌ Unauthorized access.");
}

// Fetch user info
$stmt = $conn->prepare("SELECT Name, Email, Role FROM users WHERE UserID=?");
$stmt->bind_param("i", $report_user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) die("User not found.");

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

// Calculate totals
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

// Prepare monthly data
$months = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
$monthly_income = array_fill(0,12,0);
$monthly_expense = array_fill(0,12,0);

$stmt = $conn->prepare("
    SELECT MONTH(Date) AS month, Amount, Type FROM (
        SELECT Amount, Date, 'income' AS Type FROM income WHERE UserID=?
        UNION ALL
        SELECT Amount, Date, 'expense' AS Type FROM expenses WHERE UserID=?
    ) t
");
$stmt->bind_param("ii", $report_user_id, $report_user_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
    $idx = intval($row['month'])-1;
    if($row['Type']=='income') $monthly_income[$idx] += $row['Amount'];
    else $monthly_expense[$idx] += $row['Amount'];
}

// --- TCPDF PDF Generation ---
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Student Budget Tracker');
$pdf->SetTitle('Financial Report');
$pdf->SetMargins(15, 20, 15);
$pdf->AddPage();
$pdf->SetFont('helvetica','B',16);

// Set background to light gray
$pdf->SetFillColor(240,240,240);
$pdf->Rect(0, 0, $pdf->getPageWidth(), $pdf->getPageHeight(), 'F');

// Header
$pdf->Cell(0,10,"Financial Report - {$user['Name']}",0,1,'C');
$pdf->SetFont('helvetica','',12);
$pdf->Ln(5);
$pdf->Cell(0,6,"Email: {$user['Email']} | Role: {$user['Role']}",0,1,'C');
$pdf->Ln(10);

// Summary
$pdf->SetFont('helvetica','B',14);
$pdf->Cell(0,7,"Summary",0,1);
$pdf->SetFont('helvetica','',12);
$pdf->Cell(0,6,"Total income: R ".number_format($total_income,2),0,1);
$pdf->Cell(0,6,"Total expenses: R ".number_format($total_expense,2),0,1);
$pdf->Cell(0,6,"Net Savings: R ".number_format($total_income - $total_expense,2),0,1);
$pdf->Ln(10);

// Legend
$pdf->SetFont('helvetica','B',12);
$pdf->Cell(0,6,"Monthly income vs expenses",0,1);
$pdf->Ln(2);

$legendX = $pdf->GetX();
$legendY = $pdf->GetY();
$legendHeight = 5;
$pdf->SetFillColor(0,102,204); // blue for income
$pdf->Rect($legendX, $legendY, 10, $legendHeight, 'DF');
$pdf->SetXY($legendX + 12, $legendY);
$pdf->Cell(30, $legendHeight, 'income', 0, 0, 'L');

$pdf->SetFillColor(255,0,0); // red for expense
$pdf->Rect($legendX + 50, $legendY, 10, $legendHeight, 'DF');
$pdf->SetXY($legendX + 62, $legendY);
$pdf->Cell(30, $legendHeight, 'expenses', 0, 1, 'L');
$pdf->Ln(2);

// Draw Bar Chart
$chartX = $pdf->GetX();
$chartY = $pdf->GetY();
$chartWidth = 180;
$chartHeight = 60;
$barWidth = 6;
$gap = 10;
$maxValue = max(max($monthly_income), max($monthly_expense), 1);

for($i=0;$i<12;$i++){
    $x = $chartX + $i*($barWidth*2 + $gap);
    // Income bar
    $incomeHeight = ($monthly_income[$i]/$maxValue)*$chartHeight;
    $pdf->SetFillColor(0,102,204);
    $pdf->RoundedRect($x, $chartY + $chartHeight - $incomeHeight, $barWidth, $incomeHeight, 1, '1234', 'DF');
    $pdf->SetXY($x, $chartY + $chartHeight - $incomeHeight - 4);
    $pdf->SetFont('helvetica','',8);
    $pdf->Cell($barWidth, 4, number_format($monthly_income[$i],0),0,0,'C');

    // Expense bar
    $expenseHeight = ($monthly_expense[$i]/$maxValue)*$chartHeight;
    $pdf->SetFillColor(255,0,0);
    $pdf->RoundedRect($x+$barWidth, $chartY + $chartHeight - $expenseHeight, $barWidth, $expenseHeight, 1, '1234', 'DF');
    $pdf->SetXY($x+$barWidth, $chartY + $chartHeight - $expenseHeight - 4);
    $pdf->Cell($barWidth, 4, number_format($monthly_expense[$i],0),0,0,'C');

    // Month label
    $pdf->SetXY($x, $chartY + $chartHeight + 2);
    $pdf->Cell($barWidth*2, 5, $months[$i], 0, 0, 'C');
}

// Transactions Table
$pdf->Ln(70);
$pdf->SetFont('helvetica','B',12);
$pdf->Cell(30,7,'Date',1);
$pdf->Cell(25,7,'Type',1);
$pdf->Cell(40,7,'Category',1);
$pdf->Cell(60,7,'Description',1);
$pdf->Cell(30,7,'Amount (R)',1);
$pdf->Ln();

$pdf->SetFont('helvetica','',11);
while($txn = $transactions->fetch_assoc()){
    $pdf->Cell(30,6,$txn['Date'],1);
    $pdf->Cell(25,6,$txn['Type'],1);
    $pdf->Cell(40,6,$txn['CategoryName'],1);
    $pdf->Cell(60,6,$txn['Description'],1);
    $pdf->Cell(30,6,number_format($txn['Amount'],2),1);
    $pdf->Ln();
}

// Output PDF
ob_end_clean();
$pdf->Output("Financial_Report_{$user['Name']}.pdf",'D');
exit;
?>
