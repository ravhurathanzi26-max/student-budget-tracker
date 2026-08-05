<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include 'db_connect.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$name = $_SESSION['fullname'];
$message = "";

// --- Dark mode ---
$stmt = $conn->prepare("SELECT DarkMode FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$dark_mode = $stmt->get_result()->fetch_assoc()['DarkMode'] ?? 0;

// --- Handle deleting a message (Inbox or Sent) ---
if (isset($_GET['delete_msg'])) {
    $msg_id = intval($_GET['delete_msg']);

    // Delete message only if user is the sender or receiver
    $stmt = $conn->prepare("DELETE FROM messages WHERE MessageID=? AND (SenderID=? OR ReceiverID=?)");
    $stmt->bind_param("iii", $msg_id, $user_id, $user_id);
    if ($stmt->execute()) {
        $message = "🗑️ Message deleted successfully!";
    } else {
        $message = "⚠️ Failed to delete message.";
    }
}

// --- Handle sending a message ---
if(isset($_POST['send_message'])){
    $receiver_id = intval($_POST['receiver_id']);
    $msg_text = trim($_POST['message_text']);
    $msg_type = trim($_POST['message_type']);

    if($receiver_id > 0 && !empty($msg_text) && !empty($msg_type)){
        // Combine type and message
        $full_message = "[$msg_type] $msg_text";

        // Insert into Messages table
        $insert = $conn->prepare("INSERT INTO messages (SenderID, ReceiverID, MessageText) VALUES (?,?,?)");
        $insert->bind_param("iis", $user_id, $receiver_id, $full_message);
        $insert->execute();

        // Insert notification
        $title = "✉️ New Message";
        $insert_notif = $conn->prepare("INSERT INTO notifications (UserID, SenderID, Title, Message) VALUES (?,?,?,?)");
        $insert_notif->bind_param("iiss", $receiver_id, $user_id, $title, $full_message);
        $insert_notif->execute();

        $message = "✅ Message sent successfully!";
    } else {
        $message = "⚠️ Please select a recipient, type, and enter a message.";
    }
}

// --- Fetch users available for messaging ---
$user_options = [];

$stmt = $conn->prepare("
    SELECT UserID, Name, Role
    FROM users
    WHERE UserID != ?
    ORDER BY Role, Name
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$res = $stmt->get_result();

while($row = $res->fetch_assoc()){
    $user_options[] = $row;
}

// --- Fetch inbox messages ---
$inbox = $conn->prepare("
    SELECT m.MessageID, u.Name AS SenderName, m.MessageText, m.SentAt, m.IsRead
    FROM messages m
    JOIN users u ON m.SenderID = u.UserID
    WHERE m.ReceiverID = ?
    ORDER BY m.SentAt DESC
");
$stmt = $conn->prepare("
UPDATE messages
SET IsRead = 1
WHERE ReceiverID=? AND IsRead=0
");

$stmt->bind_param("i",$user_id);
$stmt->execute();
$inbox->bind_param("i", $user_id);
$inbox->execute();
$inbox_messages = $inbox->get_result();

// --- Fetch sent messages ---
$sent = $conn->prepare("
    SELECT m.MessageID, u.Name AS ReceiverName, m.MessageText, m.SentAt
    FROM messages m
    JOIN users u ON m.ReceiverID = u.UserID
    WHERE m.SenderID = ?
    ORDER BY m.SentAt DESC
");
$sent->bind_param("i", $user_id);
$sent->execute();
$sent_messages = $sent->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Messages | Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Inter',sans-serif;transition:0.3s;}
body{display:flex;min-height:100vh;background:#f0f2f5;color:#333;transition:0.3s;}
body.dark-mode{background:#181a1b;color:#f5f5f5;}
.sidebar{width:220px;background:#6C63FF;color:#fff;flex-shrink:0;padding:30px 15px;display:flex;flex-direction:column;transition:0.3s;}
body.dark-mode .sidebar{background:#242526;}
.sidebar h2{margin-bottom:30px;font-size:22px;text-align:center;}
.sidebar a{color:#fff;text-decoration:none;margin:8px 0;padding:12px;border-radius:8px;transition:0.3s;font-weight:600;}
.sidebar a:hover{background:rgba(255,255,255,0.2);}
.main{flex:1;padding:30px;transition:0.3s;}
.card{background:#fff;padding:25px;border-radius:20px;box-shadow:0 10px 25px rgba(0,0,0,0.1);margin-bottom:25px;transition:0.3s;}
body.dark-mode .card{background:#242526;color:#fff;}
h2,h3{margin-bottom:15px;}
h2{font-size:26px;color:#333;}
body.dark-mode h2{color:#fff;}
h3{font-size:20px;color:#555;}
body.dark-mode h3{color:#ccc;}
form select, form textarea{width:100%;padding:10px;margin:8px 0;border-radius:8px;border:1px solid #ccc;}
body.dark-mode form select, body.dark-mode form textarea{background:#3a3a4d;color:#fff;border:1px solid #555;}
form button{padding:10px 20px;border:none;border-radius:8px;background:#6C63FF;color:#fff;cursor:pointer;}
form button:hover{background:#5750d3;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{padding:12px;border-bottom:1px solid #ddd;text-align:left;}
body.dark-mode table th, body.dark-mode table td{border-color:#555;}
table th{background:#6C63FF;color:#fff;}
tr:nth-child(even){background:#f7f7f7;}
body.dark-mode tr:nth-child(even){background:#333;color:#fff;}
.unread{font-weight:bold;}
.alert{margin-bottom:20px;padding:10px;border-radius:8px;font-weight:600;}
.success{background:#4CAF50;color:#fff;}
.error{background:#FF6B6B;color:#fff;}
.delete-btn {
    color:#FF6B6B;
    font-weight:700;
    text-decoration:none;
}
.delete-btn:hover {
    text-decoration:underline;
}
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
<h2>Messages</h2>
<?php if($message): ?>
<div class="alert <?= strpos($message,'✅')!==false || strpos($message,'🗑️')!==false ? 'success':'error'; ?>"><?= $message ?></div>
<?php endif; ?>

<!-- Send Message Form -->
<div class="card">
<h3>📨 Send Message</h3>
<form method="POST">
    <label>Recipient</label>
    <select name="receiver_id" required>
    <option value="">-- Select Recipient --</option>

    <?php foreach($user_options as $u): ?>
            <option value="<?= $u['UserID'] ?>"><?= htmlspecialchars($u['Name']) ?> <?= isset($u['Role']) ? "(".$u['Role'].")" : "" ?></option>
        <?php endforeach; ?>
    </select>
    <label>Message Type / Reason</label>
    <select name="message_type" required>
        <option value="">-- Select Type --</option>
        <option value="Expense Alert">Spending progress</option>
        <option value="Income Confirmation">Budget Alert</option>
        <option value="Approval Request">Approval Request</option>
        <option value="Reminder">Reminder</option>
        <option value="General Notification">General Notification</option>
    </select>
    <label>Message</label>
    <textarea name="message_text" rows="4" required></textarea>
    <button type="submit" name="send_message">Send Message</button>
</form>
</div>

<!-- Inbox -->
<div class="card">
<h3>📥 Inbox</h3>
<table>
<tr><th>From</th><th>Type / Reason</th><th>Message</th><th>Date</th><th>Action</th></tr>
<?php while($row = $inbox_messages->fetch_assoc()):
    preg_match('/\[(.*?)\]/', $row['MessageText'], $matches);
    $type = $matches[1] ?? 'General';
    $text = preg_replace('/\[(.*?)\]\s*/', '', $row['MessageText']);
?>
<tr class="<?= $row['IsRead']==0 ? 'unread' : '' ?>">
<td><?= htmlspecialchars($row['SenderName']) ?></td>
<td><?= htmlspecialchars($type) ?></td>
<td><?= htmlspecialchars($text) ?></td>
<td><?= date('d M Y H:i', strtotime($row['SentAt'])) ?></td>
<td><a class="delete-btn" href="?delete_msg=<?= $row['MessageID'] ?>" onclick="return confirm('Delete this message?')">🗑️ Delete</a></td>
</tr>
<?php endwhile; ?>
</table>
</div>

<!-- Sent -->
<div class="card">
<h3>📤 Sent Messages</h3>
<table>
<tr><th>To</th><th>Type / Reason</th><th>Message</th><th>Date</th><th>Action</th></tr>
<?php while($row = $sent_messages->fetch_assoc()):
    preg_match('/\[(.*?)\]/', $row['MessageText'], $matches);
    $type = $matches[1] ?? 'General';
    $text = preg_replace('/\[(.*?)\]\s*/', '', $row['MessageText']);
?>
<tr>
<td><?= htmlspecialchars($row['ReceiverName']) ?></td>
<td><?= htmlspecialchars($type) ?></td>
<td><?= htmlspecialchars($text) ?></td>
<td><?= date('d M Y H:i', strtotime($row['SentAt'])) ?></td>
<td><a class="delete-btn" href="?delete_msg=<?= $row['MessageID'] ?>" onclick="return confirm('Delete this message?')">🗑️ Delete</a></td>
</tr>
<?php endwhile; ?>
</table>
</div>

<div class="back-links"><a href="dashboard.php">🏠 Back to Dashboard</a></div>
</div>
</body>
</html>
