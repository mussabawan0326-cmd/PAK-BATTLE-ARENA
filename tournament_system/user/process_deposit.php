<?php
/**
 * PAK BATTLES ARENA - Process Deposit
 * Fixed: Added CSRF protection and validation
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
    die("<h4>Security Error:</h4> Invalid CSRF token. Please go back and try again.");
}

// Login check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$amount = (float)$_POST['amount'];
$tid = sanitize($_POST['tid']);
$method = sanitize($_POST['method']);

$min_deposit = get_min_deposit();

// Validation
if ($amount < $min_deposit) {
    echo "<script>alert('Minimum deposit amount is Rs. $min_deposit'); window.location='wallet.php';</script>";
    exit();
}

if (empty($tid) || strlen($tid) < 5) {
    echo "<script>alert('Invalid Transaction ID'); window.location='wallet.php';</script>";
    exit();
}

// File upload handling
$target_dir = "../assets/uploads/deposits/";
if (!file_exists($target_dir)) { 
    mkdir($target_dir, 0777, true); 
}

$file_ext = strtolower(pathinfo($_FILES["screenshot"]["name"], PATHINFO_EXTENSION));
$allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if (!in_array($file_ext, $allowed_exts)) {
    echo "<script>alert('Invalid file type. Only JPG, PNG, GIF allowed'); window.location='wallet.php';</script>";
    exit();
}

$file_name = "DEP_" . time() . "_" . $user_id . "." . $file_ext;
$target_file = $target_dir . $file_name;

// Check file size (max 2MB)
if ($_FILES["screenshot"]["size"] > 2 * 1024 * 1024) {
    echo "<script>alert('File too large. Max 2MB allowed'); window.location='wallet.php';</script>";
    exit();
}

if (move_uploaded_file($_FILES["screenshot"]["tmp_name"], $target_file)) {
    // Insert deposit request
    $sql = "INSERT INTO deposits (user_id, amount, payment_method, transaction_id, screenshot, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("idsss", $user_id, $amount, $method, $tid, $file_name);
    
    if($stmt->execute()){
        // Log transaction
        $deposit_id = $conn->insert_id;
        logTransaction($user_id, $amount, 'deposit', "Deposit request via $method", 'deposit', $deposit_id);
        
        echo "<script>alert('Deposit request submitted successfully! Waiting for approval.'); window.location='wallet.php';</script>";
    } else {
        echo "<script>alert('Error: " . $conn->error . "'); window.location='wallet.php';</script>";
    }
} else {
    echo "<script>alert('Error uploading screenshot'); window.location='wallet.php';</script>";
}
?>

