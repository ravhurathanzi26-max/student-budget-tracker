<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    die("❌ Only admin can perform cleanup.");
}

$chartDir = __DIR__ . "/charts_cache";

// Ensure directory exists
if (!is_dir($chartDir)) {
    die("⚠ No chart cache found.");
}

$files = glob($chartDir . "/*.png");
$count = 0;

foreach ($files as $file) {
    if (is_file($file)) {
        unlink($file);
        $count++;
    }
}

echo "✅ Cleanup complete. Removed $count cached chart(s).";
?>
