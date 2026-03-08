<?php
/**
 * PAK BATTLES ARENA - Process Join Match
 * Fixed: Added CSRF protection and proper validation
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start(); 

require_once "../config/config.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// CSRF Protection
if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
    die("<h4>Security Error:</h4> Invalid CSRF token. Please refresh and try again.");
}

// Check Login
if(!isset($_SESSION['user_id'])){
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_SESSION['user_id'];
    $tournament_id = (int)$_POST['match_id'];
    
    // Player Names (IGNs) - Sanitize
    $ign1 = sanitize($_POST['ign1'] ?? '');
    $ign2 = sanitize($_POST['ign2'] ?? '');
    $ign3 = sanitize($_POST['ign3'] ?? '');
    $ign4 = sanitize($_POST['ign4'] ?? '');

    // Validation
    if (empty($ign1) || strlen($ign1) < 2) {
        echo "<script>alert('Please enter a valid IGN'); window.location='dashboard.php';</script>";
        exit();
    }

    // 1. Get Tournament Details (SECURED)
    $stmt = $conn->prepare("SELECT * FROM tournaments WHERE id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $tournament = $stmt->get_result()->fetch_assoc();

    if (!$tournament) {
        echo "<script>alert('Tournament not found!'); window.location='dashboard.php';</script>";
        exit();
    }

    // Check tournament status
    if ($tournament['status'] !== 'upcoming') {
        echo "<script>alert('This match is no longer available for registration!'); window.location='dashboard.php';</script>";
        exit();
    }

    $entry_fee = (float)$tournament['entry_fee'];
    $current_players = getJoinedPlayersCount($tournament_id);
    $max_players = (int)$tournament['max_players'];

    // Check if match is full
    if ($current_players >= $max_players) {
        echo "<script>alert('This match is full!'); window.location='dashboard.php';</script>";
        exit();
    }

    // 2. Fetch User Balances
    $stmt_bal = $conn->prepare("SELECT deposit_balance, winning_balance FROM users WHERE id = ?");
    $stmt_bal->bind_param("i", $user_id);
    $stmt_bal->execute();
    $user_data = $stmt_bal->get_result()->fetch_assoc();

    $dep_bal = (float)$user_data['deposit_balance'];
    $win_bal = (float)$user_data['winning_balance'];
    $total_available = $dep_bal + $win_bal;

    // 3. Balance Check
    if ($total_available < $entry_fee) {
        echo "<script>alert('Insufficient Balance! Please deposit first.'); window.location='wallet.php';</script>";
        exit();
    }

    // 4. Duplicate Check
    $check = $conn->prepare("SELECT id FROM participants WHERE user_id = ? AND tournament_id = ?");
    $check->bind_param("ii", $user_id, $tournament_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo "<script>alert('You have already registered for this match!'); window.location='match_details.php?id=$tournament_id';</script>";
        exit();
    }

    // 5. Registration & Payment Logic
    $conn->begin_transaction();
    try {
        // Insert Registration Entry
        $sql = "INSERT INTO participants (user_id, tournament_id, ign1, ign2, ign3, ign4, status) VALUES (?, ?, ?, ?, ?, ?, 'joined')";
        $ins = $conn->prepare($sql);
        $ins->bind_param("iissss", $user_id, $tournament_id, $ign1, $ign2, $ign3, $ign4);
        $ins->execute();

        // Deduct Wallet
        if (!deductWallet($user_id, $entry_fee)) {
            throw new Exception("Wallet deduction failed.");
        }

        // Transaction Log
        $description = "Fee for joining match: " . $tournament['title'];
        $trans_stmt = $conn->prepare("INSERT INTO transactions (user_id, amount, type, description, reference_id) VALUES (?, ?, 'join_fee', ?, ?)");
        $trans_stmt->bind_param("idsi", $user_id, $entry_fee, $description, $tournament_id);
        $trans_stmt->execute();

        // Referral Reward Logic (only for paid matches)
        if ($entry_fee > 0) {
            rewardReferrerOnFirstMatch($user_id);
        }

        $conn->commit();
        header("Location: match_details.php?id=" . $tournament_id);
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Error: " . $e->getMessage() . "'); window.location='dashboard.php';</script>";
        exit();
    }
} else {
    header("Location: dashboard.php");
    exit();
}
?>

