<?php
/**
 * PAK BATTLES ARENA - Process Withdraw
 * Fixed: Now allows withdrawing from winning balance ONLY
 * Referral bonus in deposit balance CANNOT be withdrawn
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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
if(!isset($_SESSION['user_id'])){
    die("Error: User not logged in. <a href='../auth/login.php'>Login here</a>");
}

$user_id = (int)$_SESSION['user_id'];
$amount = (float)$_POST['amount'];
$method = sanitize($_POST['method']);
$account = sanitize($_POST['account_number']);
$name = sanitize($_POST['account_name']);

$min_withdraw = get_min_withdraw();

// Validation
if($amount < $min_withdraw) {
    echo "<script>alert('Minimum withdrawal amount is Rs. $min_withdraw'); window.location='wallet.php';</script>";
    exit();
}

if(!preg_match('/^03[0-9]{9}$/', $account)) {
    echo "<script>alert('Invalid phone number format!'); window.location='wallet.php';</script>";
    exit();
}

if(strlen($name) < 3) {
    echo "<script>alert('Invalid account name!'); window.location='wallet.php';</script>";
    exit();
}

try {
    // Get current balances
    $stmt = $conn->prepare("SELECT deposit_balance, winning_balance FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_data = $stmt->get_result()->fetch_assoc();

    if (!$user_data) {
        throw new Exception("User not found.");
    }

    $current_deposit = (float)$user_data['deposit_balance'];
    $current_winning = (float)$user_data['winning_balance'];

    // SECURITY: Only allow withdrawal from WINNING balance
    // Deposit balance (including referral bonuses) cannot be withdrawn
    if($current_winning < $amount) {
        echo "<script>alert('Insufficient winning balance! You can only withdraw from your Winning Balance (Rs. " . number_format($current_winning) . "). Referral bonus in Deposit Balance cannot be withdrawn.'); window.location='wallet.php';</script>";
        exit();
    }

    $conn->begin_transaction();

    // Deduct from winning balance only
    $update = $conn->prepare("UPDATE users SET winning_balance = winning_balance - ? WHERE id = ?");
    $update->bind_param("di", $amount, $user_id);
    
    if(!$update->execute()) {
        throw new Exception("Failed to update balance.");
    }

    // Record withdrawal request
    $query = "INSERT INTO withdrawals (user_id, amount, method, account_number, account_name, status) VALUES (?, ?, ?, ?, ?, 'pending')";
    $ins = $conn->prepare($query);
    $ins->bind_param("idsss", $user_id, $amount, $method, $account, $name);
    
    if(!$ins->execute()) {
        throw new Exception("Failed to create withdrawal request.");
    }

    // Log transaction
    $withdraw_id = $conn->insert_id;
    $description = "Withdrawal request via $method";
    logTransaction($user_id, $amount, 'withdraw', $description, 'winning', $withdraw_id);

    $conn->commit();
    
    echo "<script>alert('Withdrawal request submitted successfully from your Winning Balance!'); window.location='wallet.php';</script>";
    exit();

} catch (Exception $e) {
    if(isset($conn)) { $conn->rollback(); }
    die("<h4>System Error:</h4> " . $e->getMessage() . "<br><br><a href='wallet.php'>Go Back</a>");
}
?>

