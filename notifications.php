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

// --- Fetch user settings ---
$stmt = $conn->prepare("SELECT DarkMode, NotifyEmail FROM users WHERE UserID=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_settings = $stmt->get_result()->fetch_assoc();
$dark_mode = $user_settings['DarkMode'] ?? 0;
$notify_email = $user_settings['NotifyEmail'] ?? 1;

// --- If notifications are disabled, skip fetching ---
if ($notify_email) {

    // --- Delete notification ---
    if (isset($_GET['delete'])) {
        $notif_id = intval($_GET['delete']);
        $stmt = $conn->prepare("DELETE FROM notifications WHERE NotificationID=? AND UserID=?");
        $stmt->bind_param("ii", $notif_id, $user_id);
        if ($stmt->execute()) {
            $message = "🗑️ Notification deleted successfully!";
        } else {
            $message = "⚠️ Failed to delete notification.";
        }
    }

    // --- Mark as read if clicked ---
    if (isset($_GET['mark_read'])) {
        $notif_id = intval($_GET['mark_read']);
        $stmt = $conn->prepare("UPDATE notifications SET IsRead=1 WHERE NotificationID=? AND UserID=?");
        $stmt->bind_param("ii", $notif_id, $user_id);
        $stmt->execute();
        $message = "✅ Notification marked as read!";
    }

    // --- Fetch notifications ---
    $stmt = $conn->prepare("
        SELECT n.NotificationID, n.SenderID, n.Title, n.Message, n.DateCreated, n.IsRead, u.Name AS SenderName
        FROM notifications n
        LEFT JOIN users u ON n.SenderID = u.UserID
        WHERE n.UserID=?
        ORDER BY n.DateCreated DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $notifications = $stmt->get_result();

    // --- Count unread ---
    $unread_count_stmt = $conn->prepare("SELECT COUNT(*) AS UnreadCount FROM notifications WHERE UserID=? AND IsRead=0");
    $unread_count_stmt->bind_param("i", $user_id);
    $unread_count_stmt->execute();
    $unread_count = $unread_count_stmt->get_result()->fetch_assoc()['UnreadCount'];
} else {
    $notifications = null;
    $unread_count = 0;
    $message = "⚠️ Notifications are disabled in your settings.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications | Budget Tracker</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
:root { --bg:#f0f2f5; --text:#333; --card:#fff; --primary:#6C63FF; --success:#4CAF50; --error:#FF6B6B; --unread-bg:#e7f0ff; }
body.dark-mode { --bg:#181a1b; --text:#f5f5f5; --card:#242526; --primary:#5750d3; --unread-bg:#2a2a3b; }
body { margin:0;font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);display:flex;flex-direction:column;align-items:center;padding:20px; }
h2{margin-bottom:20px;}
.alert{padding:12px;border-radius:8px;font-weight:600;margin-bottom:20px;text-align:center;}
.success{background:var(--success);color:#fff;}
.error{background:var(--error);color:#fff;}
.notifications{display:flex;flex-direction:column;gap:15px;width:100%;max-width:700px;}
.notification-card{background:var(--card);padding:20px;border-radius:15px;box-shadow:0 6px 18px rgba(0,0,0,0.08);transition:0.3s;position:relative;}
.notification-card.unread{background:var(--unread-bg);font-weight:600;}
.notification-card:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(0,0,0,0.12);}
.notification-title{font-size:18px;margin-bottom:8px;color:var(--primary);}
.notification-message{font-size:15px;margin-bottom:8px;line-height:1.4;}
.notification-footer{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:#777;}
.notification-footer a{color:var(--success);text-decoration:none;font-weight:600;}
.notification-footer a:hover{text-decoration:underline;}
.delete-btn {
    color: var(--error);
    text-decoration: none;
    font-weight: 700;
    margin-left: 15px;
}
.delete-btn:hover {
    text-decoration: underline;
}
.back-links{margin-top:20px;}
.back-links a{text-decoration:none;font-weight:600;color:var(--primary);}
.back-links a:hover{text-decoration:underline;}
.unread-badge {
    background: var(--error);
    color: #fff;
    border-radius: 50%;
    padding: 4px 9px;
    font-size: 13px;
    font-weight: 700;
    margin-left: 8px;
}
</style>
</head>
<body class="<?= $dark_mode ? 'dark-mode' : '' ?>">

<h2>📣 Notifications <?= $unread_count > 0 ? "<span class='unread-badge'>$unread_count</span>" : "" ?></h2>

<?php if($message): ?>
<div class="alert <?= strpos($message,'⚠️')!==false ? 'error':'success' ?>"><?= $message ?></div>
<?php endif; ?>

<?php if($notify_email && $notifications && $notifications->num_rows > 0): ?>
<div class="notifications">
<?php while($row = $notifications->fetch_assoc()): ?>
<div class="notification-card <?= $row['IsRead']==0?'unread':'' ?>">
    <div class="notification-title"><?= htmlspecialchars($row['Title']) ?></div>
    <div class="notification-message"><?= htmlspecialchars($row['Message']) ?></div>
    <div class="notification-footer">
        <span>From: <?= htmlspecialchars($row['SenderName'] ?? 'System') ?></span>
        <span>
            <?= date('d M Y H:i', strtotime($row['DateCreated'])) ?>
            <?php if($row['IsRead']==0): ?>
                | <a href="?mark_read=<?= $row['NotificationID'] ?>">Mark as read</a>
            <?php endif; ?>
            | <a class="delete-btn" href="?delete=<?= $row['NotificationID'] ?>" onclick="return confirm('Are you sure you want to delete this notification?')">🗑️ Delete</a>
        </span>
    </div>
</div>
<?php endwhile; ?>
</div>
<?php elseif($notify_email): ?>
<p>No notifications found.</p>
<?php endif; ?>

<div class="back-links"><a href="dashboard.php">🏠 Back to Dashboard</a></div>

</body>
</html>
