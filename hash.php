<?php

echo "Student password:<br>";
echo password_hash("DemoStudent@123", PASSWORD_DEFAULT);

echo "<br><br>";

echo "Admin password:<br>";
echo password_hash("DemoAdmin@123", PASSWORD_DEFAULT);

echo "<br><br>";

echo "Staff password:<br>";
echo password_hash("DemoStaff@123", PASSWORD_DEFAULT);

?>