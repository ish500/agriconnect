<?php
$conn = new mysqli("localhost", "root", "", "agri_marketplace");

// Reset password for jean@example.com
$email = 'jean@example.com';
$new_hash = password_hash('password123', PASSWORD_DEFAULT);

$conn->query("UPDATE farmers SET password='$new_hash' WHERE email='$email'");

echo "✅ Password reset!<br>";
echo "Email: jean@example.com<br>";
echo "Password: password123<br>";
echo "<a href='login.php'>Go to Login</a>";
?>