
<?php
/**
 * PAK BATTLE ARENA - Create Admin Account
 * Run this file ONCE to create admin account
 */

require_once "config/config.php";

// Create admin if not exists
$email = "admin@pakbattles.com";
$password = password_hash("admin123", PASSWORD_DEFAULT);
$username = "Admin";

$stmt = $conn->prepare("INSERT INTO admins (username, email, password, role) VALUES (?, ?, ?, 'super_admin') ON DUPLICATE KEY UPDATE password = ?");
$stmt->bind_param("ssss", $username, $email, $password, $password);

if($stmt->execute()){
    echo "<h1 style='color: green; text-align: center;'>Admin Account Created!</h1>";
    echo "<p style='text-align: center;'>Email: admin@pakbattles.com<br>Password: admin123</p>";
    echo "<p style='text-align: center;'><a href='admin/admin_login.php'>Go to Admin Login</a></p>";
} else {
    echo "<h1 style='color: red;'>Error: " . $conn->error . "</h1>";
}
?>

