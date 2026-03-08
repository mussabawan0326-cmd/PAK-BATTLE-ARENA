<?php
/**
 * PAK BATTLES ARENA - Process Change Password
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/config.php";
require_once "../includes/functions.php";

// CSRF Protection
if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
    die("<h4>Security Error:</h4> Invalid CSRF token.");
}

// Login check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$current_password = $_POST['current_password'];
$new_password = $_POST['new_password'];
$confirm_password = $_POST['confirm_password'];

$error = "";

// Validation
if (strlen($new_password) < 6) {
    $error = "New password must be at least 6 characters.";
} elseif ($new_password !== $confirm_password) {
    $error = "New passwords do not match.";
} else {
    // Get current password from database
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        $error = "Current password is incorrect.";
    } else {
        // Hash new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->bind_param("si", $hashed_password, $user_id);
        
        if ($update->execute()) {
            echo "<script>alert('Password updated successfully!'); window.location='profile.php';</script>";
            exit();
        } else {
            $error = "Failed to update password. Please try again.";
        }
    }
}

// If there was an error
if ($error) {
    echo "<script>alert('$error'); window.location='profile.php';</script>";
    exit();
}
?>

