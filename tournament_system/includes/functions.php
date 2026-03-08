<?php
/**
 * PAK BATTLE ARENA - Functions Library
 * PostgreSQL Version (Supabase)
 */

// Start Session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ------------------------------
Redirect Function
--------------------------------*/
function redirect($url){
    header("Location: $url");
    exit();
}

/* ------------------------------
Check Login Status
--------------------------------*/
function isLoggedIn(){
    return isset($_SESSION['user_id']);
}

function isAdmin(){
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
}

function isStaff(){
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'staff');
}

/* ------------------------------
Require Login (Guard)
--------------------------------*/
function requireLogin(){
    if (!isLoggedIn()) {
        redirect('../auth/login.php');
    }
}

function requireAdmin(){
    if (!isAdmin()) {
        redirect('../auth/login.php');
    }
}

function requireStaff(){
    if (!isStaff()) {
        redirect('../auth/login.php');
    }
}

/* ------------------------------
Get User Data (PostgreSQL)
--------------------------------*/
function getUser($id){
    global $conn;
    $id = (int)$id;
    $stmt = $conn->prepare("SELECT id, name, email, phone, ff_uid, ff_name, deposit_balance, winning_balance, referral_code, referred_by, avatar, role, status, created_at FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

function getUserByEmail($email){
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    return $stmt->fetch();
}

/* ------------------------------
Wallet Balance Functions
--------------------------------*/
function getWalletBalance($user_id){
    global $conn;
    $user_id = (int)$user_id;
    $stmt = $conn->prepare("SELECT (deposit_balance + winning_balance) as total FROM users WHERE id = :id");
    $stmt->execute([':id' => $user_id]);
    $res = $stmt->fetch();
    return $res['total'] ?? 0;
}

function getDepositBalance($user_id){
    global $conn;
    $user_id = (int)$user_id;
    $stmt = $conn->prepare("SELECT deposit_balance FROM users WHERE id = :id");
    $stmt->execute([':id' => $user_id]);
    $res = $stmt->fetch();
    return $res['deposit_balance'] ?? 0;
}

function getWinningBalance($user_id){
    global $conn;
    $user_id = (int)$user_id;
    $stmt = $conn->prepare("SELECT winning_balance FROM users WHERE id = :id");
    $stmt->execute([':id' => $user_id]);
    $res = $stmt->fetch();
    return $res['winning_balance'] ?? 0;
}

/* ------------------------------
Tournament Functions
--------------------------------*/
function hasJoinedTournament($user_id, $tournament_id){
    global $conn;
    $stmt = $conn->prepare("SELECT id FROM participants WHERE user_id = :user_id AND tournament_id = :tournament_id");
    $stmt->execute([':user_id' => $user_id, ':tournament_id' => $tournament_id]);
    return $stmt->rowCount() > 0;
}

function getJoinedPlayersCount($tournament_id){
    global $conn;
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM participants WHERE tournament_id = :tournament_id");
    $stmt->execute([':tournament_id' => $tournament_id]);
    $res = $stmt->fetch();
    return $res['total'] ?? 0;
}

function getTournament($id){
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM tournaments WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

/* ------------------------------
Wallet Operations
--------------------------------*/
function deductWallet($user_id, $amount, $balance_type = 'both') {
    global $conn;
    $user_id = (int)$user_id;
    $amount = (float)$amount;
    
    $stmt = $conn->prepare("SELECT deposit_balance, winning_balance FROM users WHERE id = :id");
    $stmt->execute([':id' => $user_id]);
    $balances = $stmt->fetch();
    
    $dep = (float)$balances['deposit_balance'];
    $win = (float)$balances['winning_balance'];
    $total = $dep + $win;

    if ($total < $amount) {
        return false;
    }

    try {
        $conn->beginTransaction();
        
        if ($balance_type === 'deposit' && $dep >= $amount) {
            $upd = $conn->prepare("UPDATE users SET deposit_balance = deposit_balance - :amount WHERE id = :id");
            $upd->execute([':amount' => $amount, ':id' => $user_id]);
        } elseif ($balance_type === 'winning' && $win >= $amount) {
            $upd = $conn->prepare("UPDATE users SET winning_balance = winning_balance - :amount WHERE id = :id");
            $upd->execute([':amount' => $amount, ':id' => $user_id]);
        } elseif ($dep >= $amount) {
            $upd = $conn->prepare("UPDATE users SET deposit_balance = deposit_balance - :amount WHERE id = :id");
            $upd->execute([':amount' => $amount, ':id' => $user_id]);
        } else {
            $remaining = $amount - $dep;
            $upd = $conn->prepare("UPDATE users SET deposit_balance = 0, winning_balance = winning_balance - :remaining WHERE id = :id");
            $upd->execute([':remaining' => $remaining, ':id' => $user_id]);
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollBack();
        return false;
    }
}

function addToDeposit($user_id, $amount){
    global $conn;
    $user_id = (int)$user_id;
    $amount = (float)$amount;
    $stmt = $conn->prepare("UPDATE users SET deposit_balance = deposit_balance + :amount WHERE id = :id");
    return $stmt->execute([':amount' => $amount, ':id' => $user_id]);
}

function addToWinning($user_id, $amount){
    global $conn;
    $user_id = (int)$user_id;
    $amount = (float)$amount;
    $stmt = $conn->prepare("UPDATE users SET winning_balance = winning_balance + :amount WHERE id = :id");
    return $stmt->execute([':amount' => $amount, ':id' => $user_id]);
}

function addToWallet($user_id, $amount, $type = 'deposit'){
    if ($type === 'deposit') {
        return addToDeposit($user_id, $amount);
    } else {
        return addToWinning($user_id, $amount);
    }
}

/* ------------------------------
Transaction Logging
--------------------------------*/
function logTransaction($user_id, $amount, $type, $description, $balance_type = 'deposit', $reference_id = null){
    global $conn;
    $user_id = (int)$user_id;
    $amount = (float)$amount;
    
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, amount, type, balance_type, description, reference_id) VALUES (:user_id, :amount, :type, :balance_type, :description, :reference_id)");
    return $stmt->execute([
        ':user_id' => $user_id,
        ':amount' => $amount,
        ':type' => $type,
        ':balance_type' => $balance_type,
        ':description' => $description,
        ':reference_id' => $reference_id
    ]);
}

/* ------------------------------
Referral System
--------------------------------*/
function generateReferralCode($user_id) {
    return "REF" . strtoupper(substr(md5(uniqid($user_id, true)), 0, 6));
}

function applyReferral($new_user_id, $referral_code){
    global $conn;
    $new_user_id = (int)$new_user_id;
    $referral_code = sanitize_sql($referral_code);
    
    $stmt = $conn->prepare("SELECT id FROM users WHERE referral_code = :referral_code");
    $stmt->execute([':referral_code' => $referral_code]);
    $result = $stmt->fetch();
    
    if($result){
        $referrer_id = $result['id'];
        $update = $conn->prepare("UPDATE users SET referred_by = :referred_by WHERE id = :id");
        return $update->execute([':referred_by' => $referrer_id, ':id' => $new_user_id]);
    }
    return false;
}

function rewardReferrerOnFirstMatch($new_user_id) {
    global $conn;
    $new_user_id = (int)$new_user_id;
    $bonus = (float)get_referral_bonus();

    $stmt = $conn->prepare("SELECT referred_by, referral_reward_claimed FROM users WHERE id = :id");
    $stmt->execute([':id' => $new_user_id]);
    $user_data = $stmt->fetch();

    if ($user_data && $user_data['referred_by'] > 0 && $user_data['referral_reward_claimed'] == 0) {
        $referrer_id = $user_data['referred_by'];
        
        try {
            $conn->beginTransaction();
            
            $stmt1 = $conn->prepare("UPDATE users SET deposit_balance = deposit_balance + :bonus WHERE id = :id");
            $stmt1->execute([':bonus' => $bonus, ':id' => $referrer_id]);
            
            logTransaction($referrer_id, $bonus, 'referral_bonus', 'Referral bonus (NON-WITHDRAWABLE)', 'bonus', null);
            
            $stmt2 = $conn->prepare("UPDATE users SET deposit_balance = deposit_balance + :bonus WHERE id = :id");
            $stmt2->execute([':bonus' => $bonus, ':id' => $new_user_id]);
            
            logTransaction($new_user_id, $bonus, 'referral_bonus', 'Welcome bonus (NON-WITHDRAWABLE)', 'bonus', null);
            
            $stmt3 = $conn->prepare("UPDATE users SET referral_reward_claimed = 1 WHERE id = :id");
            $stmt3->execute([':id' => $new_user_id]);
            
            $conn->commit();
            return true;
            
        } catch (Exception $e) {
            $conn->rollBack();
            return false;
        }
    }
    return false;
}

/* ------------------------------
Match Result Processing
--------------------------------*/
function updateMatchResult($tournament_id, $participants, $prizes){
    global $conn;
    $tournament_id = (int)$tournament_id;
    
    try {
        $conn->beginTransaction();
        
        foreach ($participants as $p) {
            $user_id = (int)$p['user_id'];
            $position = (int)$p['position'];
            $kills = (int)$p['kills'];
            $prize = (float)($prizes[$position] ?? 0);
            $status = ($position == 1) ? 'winner' : 'joined';
            
            $stmt = $conn->prepare("UPDATE participants SET position = :position, kills = :kills, prize_money = :prize, status = :status WHERE user_id = :user_id AND tournament_id = :tournament_id");
            $stmt->execute([
                ':position' => $position,
                ':kills' => $kills,
                ':prize' => $prize,
                ':status' => $status,
                ':user_id' => $user_id,
                ':tournament_id' => $tournament_id
            ]);
            
            if ($prize > 0) {
                addToWinning($user_id, $prize);
                logTransaction($user_id, $prize, 'prize', "Prize for position #$position", 'winning', $tournament_id);
            }
        }
        
        $upd = $conn->prepare("UPDATE tournaments SET status = 'completed' WHERE id = :id");
        $upd->execute([':id' => $tournament_id]);
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollBack();
        return false;
    }
}

/* ------------------------------
Helper Functions
--------------------------------*/
function formatCurrency($amount){
    return "Rs. " . number_format($amount, 0);
}

function timeAgo($datetime){
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return "Just now";
    if ($diff < 3600) return floor($diff / 60) . " minutes ago";
    if ($diff < 86400) return floor($diff / 3600) . " hours ago";
    if ($diff < 604800) return floor($diff / 86400) . " days ago";
    
    return date("d M Y", $timestamp);
}

function getStatusBadge($status){
    $colors = [
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'upcoming' => 'info',
        'ongoing' => 'primary',
        'completed' => 'success',
        'cancelled' => 'secondary'
    ];
    $color = $colors[$status] ?? 'secondary';
    return "<span class='badge bg-$color'>" . ucfirst($status) . "</span>";
}

/* ------------------------------
Profit Functions
--------------------------------*/
function calculate_profit($tournament_id) {
    global $conn;
    $tournament_id = (int)$tournament_id;
    
    $stmt = $conn->prepare("SELECT entry_fee, prize_pool, status FROM tournaments WHERE id = :id");
    $stmt->execute([':id' => $tournament_id]);
    $tournament = $stmt->fetch();
    
    if (!$tournament) {
        return ['error' => 'Tournament not found'];
    }
    
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM participants WHERE tournament_id = :tournament_id AND status != 'disqualified'");
    $count_stmt->execute([':tournament_id' => $tournament_id]);
    $total_players = $count_stmt->fetch()['total'];
    
    $total_collection = $total_players * $tournament['entry_fee'];
    $prize_pool = (float)$tournament['prize_pool'];
    $net_balance = $total_collection - $prize_pool;
    $commission_percent = get_admin_commission();
    $admin_profit = $net_balance;
    
    return [
        'tournament_id' => $tournament_id,
        'total_players' => $total_players,
        'entry_fee' => (float)$tournament['entry_fee'],
        'total_collection' => $total_collection,
        'prize_pool' => $prize_pool,
        'net_balance' => $net_balance,
        'commission_percent' => $commission_percent,
        'admin_profit' => $admin_profit,
        'status' => $tournament['status']
    ];
}

function save_match_profit($tournament_id, $processed_by = 0) {
    global $conn;
    $tournament_id = (int)$tournament_id;
    $processed_by = (int)$processed_by;
    
    $profit_data = calculate_profit($tournament_id);
    
    if (isset($profit_data['error'])) {
        return ['error' => $profit_data['error']];
    }
    
    try {
        $conn->beginTransaction();
        
        $check_stmt = $conn->prepare("SELECT id FROM match_profits WHERE tournament_id = :tournament_id");
        $check_stmt->execute([':tournament_id' => $tournament_id]);
        $exists = $check_stmt->rowCount() > 0;
        
        if ($exists) {
            $stmt = $conn->prepare("UPDATE match_profits SET 
                total_collection = :total_collection, 
                prize_pool_paid = :prize_pool_paid, 
                admin_commission_percent = :commission_percent,
                admin_profit = :admin_profit,
                net_profit = :net_profit,
                is_manual_override = 0,
                notes = 'Auto calculated',
                processed_by = :processed_by
                WHERE tournament_id = :tournament_id");
        } else {
            $stmt = $conn->prepare("INSERT INTO match_profits 
                (tournament_id, total_collection, prize_pool_paid, admin_commission_percent, admin_profit, net_profit, is_manual_override, notes, processed_by) 
                VALUES (:tournament_id, :total_collection, :prize_pool_paid, :commission_percent, :admin_profit, :net_profit, 0, 'Auto calculated', :processed_by)");
        }
        
        $stmt->execute([
            ':tournament_id' => $tournament_id,
            ':total_collection' => $profit_data['total_collection'],
            ':prize_pool_paid' => $profit_data['prize_pool'],
            ':commission_percent' => $profit_data['commission_percent'],
            ':admin_profit' => $profit_data['admin_profit'],
            ':net_profit' => $profit_data['net_balance'],
            ':processed_by' => $processed_by
        ]);
        
        $conn->commit();
        return [
            'success' => true,
            'profit' => $profit_data['admin_profit'],
            'collection' => $profit_data['total_collection'],
            'prize_distributed' => $profit_data['prize_pool']
        ];
        
    } catch (Exception $e) {
        $conn->rollBack();
        return ['error' => $e->getMessage()];
    }
}

function get_match_profit($tournament_id) {
    global $conn;
    $tournament_id = (int)$tournament_id;
    
    $stmt = $conn->prepare("SELECT * FROM match_profits WHERE tournament_id = :tournament_id");
    $stmt->execute([':tournament_id' => $tournament_id]);
    $result = $stmt->fetch();
    
    return $result ?: null;
}

/* ------------------------------
Profit Stats
--------------------------------*/
function get_profit_stats() {
    global $conn;
    
    $all_time = $conn->query("SELECT 
        COALESCE(SUM(admin_profit), 0) as total,
        COALESCE(SUM(total_collection), 0) as collection,
        COALESCE(SUM(prize_pool_paid), 0) as prize_paid,
        COUNT(*) as matches
        FROM match_profits WHERE is_manual_override = 0")->fetch();
    
    $this_month = $conn->query("SELECT 
        COALESCE(SUM(admin_profit), 0) as total,
        COALESCE(SUM(total_collection), 0) as collection,
        COUNT(*) as matches
        FROM match_profits 
        WHERE EXTRACT(MONTH FROM created_at) = EXTRACT(MONTH FROM CURRENT_DATE)
        AND EXTRACT(YEAR FROM created_at) = EXTRACT(YEAR FROM CURRENT_DATE)
        AND is_manual_override = 0")->fetch();
    
    $today = $conn->query("SELECT 
        COALESCE(SUM(admin_profit), 0) as total,
        COUNT(*) as matches
        FROM match_profits 
        WHERE DATE(created_at) = CURRENT_DATE
        AND is_manual_override = 0")->fetch();
    
    return [
        'all_time' => [
            'profit' => $all_time['total'],
            'collection' => $all_time['collection'],
            'prize_paid' => $all_time['prize_paid'],
            'matches' => $all_time['matches']
        ],
        'this_month' => [
            'profit' => $this_month['total'],
            'collection' => $this_month['collection'],
            'matches' => $this_month['matches']
        ],
        'today' => [
            'profit' => $today['total'],
            'matches' => $today['matches']
        ]
    ];
}

/* ------------------------------
Auto Cleanup
--------------------------------*/
function run_cleanup_on_login() {
    global $conn;
    
    $today = date('Y-m-d');
    $check = $conn->query("SELECT COUNT(*) as count FROM cleanup_logs WHERE DATE(created_at) = '$today'");
    $already_ran = $check->fetch()['count'];
    
    if ($already_ran > 0) {
        return ['skipped' => true, 'message' => 'Cleanup already ran today'];
    }
    
    return auto_cleanup_old_data();
}

function auto_cleanup_old_data() {
    global $conn;
    
    $cleanup_result = [
        'success' => false,
        'matches_deleted' => 0,
        'participants_deleted' => 0,
        'errors' => []
    ];
    
    $days_to_keep = 15;
    $cutoff_date = date('Y-m-d H:i:s', strtotime("-$days_to_keep days"));
    
    try {
        $conn->beginTransaction();
        
        $participants_stmt = $conn->prepare("DELETE FROM participants WHERE tournament_id IN (SELECT id FROM tournaments WHERE status IN ('completed', 'cancelled') AND match_time < :cutoff_date)");
        $participants_stmt->execute([':cutoff_date' => $cutoff_date]);
        $cleanup_result['participants_deleted'] = $participants_stmt->rowCount();
        
        $delete_tournaments = $conn->prepare("DELETE FROM tournaments WHERE status IN ('completed', 'cancelled') AND match_time < :cutoff_date");
        $delete_tournaments->execute([':cutoff_date' => $cutoff_date]);
        $cleanup_result['matches_deleted'] = $delete_tournaments->rowCount();
        
        $conn->commit();
        
        $cleanup_result['success'] = true;
        $cleanup_result['message'] = "Cleanup completed! Deleted {$cleanup_result['matches_deleted']} matches.";
        
        return $cleanup_result;
        
    } catch (Exception $e) {
        $conn->rollBack();
        $cleanup_result['errors'][] = "Error: " . $e->getMessage();
        return $cleanup_result;
    }
}

function log_cleanup_activity($result) {
    global $conn;
    
    $message = $result['message'] ?? 'Cleanup completed';
    $matches = $result['matches_deleted'] ?? 0;
    $participants = $result['participants_deleted'] ?? 0;
    
    $stmt = $conn->prepare("INSERT INTO cleanup_logs (matches_deleted, participants_deleted, message) VALUES (:matches, :participants, :message)");
    $stmt->execute([':matches' => $matches, ':participants' => $participants, ':message' => $message]);
}
?>

