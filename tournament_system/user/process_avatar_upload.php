<?php
/**
 * PAK BATTLES ARENA - Process Avatar Upload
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

// File upload handling
$target_dir = "../assets/uploads/avatars/";
if (!file_exists($target_dir)) { 
    mkdir($target_dir, 0777, true); 
}

$file_ext = strtolower(pathinfo($_FILES["avatar"]["name"], PATHINFO_EXTENSION));
$allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if (!in_array($file_ext, $allowed_exts)) {
    echo "<script>alert('Invalid file type. Only JPG, PNG, GIF allowed'); window.location='profile.php';</script>";
    exit();
}

// Check file size (max 2MB)
if ($_FILES["avatar"]["size"] > 2 * 1024 * 1024) {
    echo "<script>alert('File too large. Max 2MB allowed'); window.location='profile.php';</script>";
    exit();
}

// Get old avatar to delete later
$stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$old_avatar = $stmt->get_result()->fetch_assoc()['avatar'];

// Generate new filename
$file_name = "avatar_" . $user_id . "_" . time() . "." . $file_ext;
$target_file = $target_dir . $file_name;

if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $target_file)) {
    // Update database
    $update = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $update->bind_param("si", $file_name, $user_id);
    
    if ($update->execute()) {
        // Delete old avatar if exists and different
        if (!empty($old_avatar) && $old_avatar !== $file_name && file_exists($target_dir . $old_avatar)) {
            unlink($target_dir . $old_avatar);
        }
        
        echo "<script>alert('Avatar updated successfully!'); window.location='profile.php';</script>";
    } else {
        echo "<script>alert('Error updating avatar'); window.location='profile.php';</script>";
    }
} else {
    echo "<script>alert('Error uploading file'); window.location='profile.php';</script>";
}
?>

