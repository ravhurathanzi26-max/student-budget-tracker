<?php
$host = getenv("DB_HOST");

echo "Raw value with brackets: [" . $host . "]<br>";
echo "Length: " . strlen($host) . "<br>";
echo "Bytes (hex): " . bin2hex($host) . "<br><br>";

$ip = gethostbyname($host);
if ($ip === $host) {
    echo "DNS resolution FAILED for this host.";
} else {
    echo "DNS resolved to IP: " . $ip;
}
?>