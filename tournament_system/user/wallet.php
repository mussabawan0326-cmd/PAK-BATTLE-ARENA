<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../config/config.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if(!isset($_SESSION['user_id'])){
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Balance data fetch (SECURED)
$stmt = $conn->prepare("SELECT deposit_balance, winning_balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$balance_data = $stmt->get_result()->fetch_assoc();

$dep_bal = (float)($balance_data['deposit_balance'] ?? 0);
$win_bal = (float)($balance_data['winning_balance'] ?? 0);
$total_balance = $dep_bal + $win_bal;

// Get settings
$min_deposit = get_min_deposit();
$min_withdraw = get_min_withdraw();
$jazzcash = get_jazzcash_info();
$easypaisa = get_easypaisa_info();

// Withdraw history
$history_res = $conn->prepare("SELECT * FROM withdrawals WHERE user_id = ? ORDER BY id DESC LIMIT 10");
$history_res->bind_param("i", $user_id);
$history_res->execute();
$history = $history_res->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>WALLET | <?php echo get_site_name(); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@500;600;700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary-neon: #00f2ff; --secondary-neon: #7000ff; --bg-black: #080c14; --card-inner: #121826; }
        body { background: var(--bg-black); color: #fff; font-family: 'Poppins', sans-serif; padding-bottom: 110px; }
        
        .header-gradient { background: linear-gradient(180deg, rgba(0, 242, 255, 0.15) 0%, transparent 100%); padding: 40px 20px 60px; text-align: center; }
        .main-balance-card { background: linear-gradient(135deg, var(--secondary-neon), #4a00e0); border-radius: 24px; padding: 25px; margin: -45px 15px 20px; box-shadow: 0 15px 30px rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.15); }
        .tab-container { background: var(--card-inner); padding: 6px; border-radius: 16px; margin: 0 15px 25px; display: flex; border: 1px solid rgba(255,255,255,0.08); }
        .custom-tab { flex: 1; padding: 12px; border: none; background: transparent; color: #fff; font-family: 'Rajdhani'; font-weight: 600; font-size: 0.8rem; border-radius: 10px; transition: 0.3s; }
        .custom-tab.active { background: var(--primary-neon); color: #000; box-shadow: 0 0 15px rgba(0, 242, 255, 0.3); }
        .glass-card { background: var(--card-inner); border-radius: 20px; padding: 25px; margin: 0 15px 20px; border: 1px solid rgba(255,255,255,0.05); }
        .info-row { background: rgba(0,0,0,0.3); padding: 14px; border-radius: 12px; border-left: 3px solid var(--primary-neon); margin-bottom: 12px; }
        label { font-size: 0.6rem; color: #aaa; text-transform: uppercase; font-family: 'Orbitron'; margin-bottom: 8px; display: block; }
        .form-control, .form-select { background: rgba(0,0,0,0.5) !important; border: 1px solid rgba(255,255,255,0.1) !important; color: #fff !important; border-radius: 10px; padding: 12px; margin-bottom: 15px; font-size: 0.9rem; transition: 0.3s; }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-neon) !important;
            box-shadow: 0 0 15px rgba(0, 242, 255, 0.2) !important;
            background: rgba(0,0,0,0.6) !important;
        }
        .btn-prime { width: 100%; padding: 15px; border-radius: 12px; font-family: 'Orbitron'; font-weight: 900; border: none; text-transform: uppercase; transition: transform 0.2s ease; min-height: 50px; }
        .btn-prime:active { transform: scale(0.97); }
        .btn-deposit { background: linear-gradient(90deg, #00f2ff, #0072ff); color: #fff; box-shadow: 0 5px 20px rgba(0, 114, 255, 0.3); }
        .btn-withdraw { background: linear-gradient(90deg, #7000ff, #0072ff); color: #fff; box-shadow: 0 5px 20px rgba(112, 0, 255, 0.3); }
        .history-item { display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2); padding: 15px; border-radius: 15px; margin-bottom: 10px; border: 1px solid rgba(255,255,255,0.03); }
        .bottom-nav { position: fixed; bottom: 0; left: 0; right: 0; background: var(--card-inner); display: flex; justify-content: space-around; padding: 12px 0; border-top: 1px solid rgba(0, 242, 255, 0.1); z-index: 1000; }
        .nav-item { text-decoration: none; color: #666; display: flex; flex-direction: column; align-items: center; font-size: 0.6rem; font-family: 'Orbitron'; font-weight: 700; }
        .nav-item i { font-size: 1.3rem; margin-bottom: 4px; }
        .nav-item.active { color: var(--primary-neon); text-shadow: 0 0 10px rgba(0, 242, 255, 0.4); }
        .balance-info { font-size: 0.7rem; color: #aaa; margin-top: 5px; }
    </style>
</head>
<body>

<div class="header-gradient">
    <h3 style="font-family: 'Orbitron'; font-weight: 900; letter-spacing: 2px; color: var(--primary-neon);">MY WALLET</h3>
</div>

<div class="main-balance-card text-center">
    <small style="font-family: 'Orbitron'; opacity: 0.8; font-size: 0.55rem; letter-spacing: 1px;">TOTAL ASSETS</small>
    <h2 style="font-family: 'Orbitron'; font-weight: 900; font-size: 2.2rem; margin: 10px 0;">Rs. <?php echo number_format($total_balance); ?></h2>
    <div class="d-flex justify-content-between mt-3 px-2 pt-3" style="border-top: 1px solid rgba(255,255,255,0.1);">
        <div class="text-start">
            <small class="d-block opacity-50" style="font-size: 0.55rem; font-family: 'Orbitron';">DEPOSIT</small>
            <span style="font-family: 'Rajdhani'; font-weight: 700; font-size: 1.1rem;">Rs. <?php echo number_format($dep_bal); ?></span>
        </div>
        <div class="text-end">
            <small class="d-block opacity-50" style="font-size: 0.55rem; font-family: 'Orbitron';">WINNINGS</small>
            <span style="font-family: 'Rajdhani'; font-weight: 700; font-size: 1.1rem; color: var(--primary-neon);">Rs. <?php echo number_format($win_bal); ?></span>
        </div>
    </div>
</div>

<div class="tab-container">
    <button class="custom-tab active" id="tab-dep" onclick="toggleWallet('deposit', this)">DEPOSIT</button>
    <button class="custom-tab" id="tab-wit" onclick="toggleWallet('withdraw', this)">WITHDRAW</button>
</div>

<div class="container">
    <!-- Deposit Area -->
    <div id="deposit-area">
        <div class="glass-card">
            <div class="info-row">
                <small>JazzCash</small>
                <strong class="d-block" style="font-family: 'Rajdhani'; font-size: 1.2rem;"><?php echo $jazzcash['number']; ?></strong>
                <small class="text-muted">Name: <?php echo htmlspecialchars($jazzcash['name']); ?></small>
            </div>
            <div class="info-row" style="border-left-color: #f7931a;">
                <small>EasyPaisa</small>
                <strong class="d-block" style="font-family: 'Rajdhani'; font-size: 1.2rem;"><?php echo $easypaisa['number']; ?></strong>
                <small class="text-muted">Name: <?php echo htmlspecialchars($easypaisa['name']); ?></small>
            </div>

            <form action="process_deposit.php" method="POST" enctype="multipart/form-data" class="mt-4">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                
                <label>Payment Method</label>
                <select name="method" class="form-select" required>
                    <option value="JazzCash">JazzCash</option>
                    <option value="EasyPaisa">EasyPaisa</option>
                </select>
                
                <label>Amount (PKR) - Minimum Rs. <?php echo $min_deposit; ?></label>
                <input type="number" name="amount" class="form-control" placeholder="Minimum <?php echo $min_deposit; ?>" min="<?php echo $min_deposit; ?>" required>
                
                <label>Transaction ID</label>
                <input type="text" name="tid" class="form-control" placeholder="Paste TID here" required>
                
                <label>Screenshot</label>
                <input type="file" name="screenshot" class="form-control" required accept="image/*">
                
                <button type="submit" name="submit_deposit" class="btn-prime btn-deposit">Confirm Deposit</button>
            </form>
        </div>
    </div>

    <!-- Withdraw Area -->
    <div id="withdraw-area" style="display:none;">
        <div class="glass-card">
            <div class="balance-info text-center mb-3">
                Available: Rs. <?php echo number_format($total_balance); ?> 
                (Deposit: Rs. <?php echo number_format($dep_bal); ?> + Winning: Rs. <?php echo number_format($win_bal); ?>)
            </div>
            
            <form action="process_withdraw.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                
<label>Method</label>
                <select name="method" class="form-select" required>
                    <option value="EasyPaisa">EasyPaisa</option>
                    <option value="JazzCash">JazzCash</option>
                </select>
                
                <label>Amount to Withdraw - Minimum Rs. <?php echo $min_withdraw; ?></label>
                <input type="number" name="amount" class="form-control" placeholder="Min <?php echo $min_withdraw; ?> PKR" min="<?php echo $min_withdraw; ?>" required>
                
                <label>Account Number</label>
                <input type="text" name="account_number" class="form-control" placeholder="03XXXXXXXXX" required pattern="03[0-9]{9}">
                
                <label>Account Holder Name</label>
                <input type="text" name="account_name" class="form-control" placeholder="Name on app" required>
                
                <button type="submit" name="submit_withdraw" class="btn-prime btn-withdraw">Request Payout</button>
            </form>
        </div>
        
        <!-- Recent Withdrawals -->
        <div class="glass-card">
            <h6 class="mb-3" style="font-family: 'Orbitron'; color: var(--primary-neon);">Recent Withdrawals</h6>
            <?php if($history->num_rows > 0): ?>
                <?php while($row = $history->fetch_assoc()): ?>
                    <div class="history-item">
                        <div>
                            <div style="font-weight: 600;">Rs. <?php echo number_format($row['amount']); ?></div>
                            <small class="text-muted"><?php echo $row['method']; ?> - <?php echo $row['account_number']; ?></small>
                        </div>
                        <?php echo getStatusBadge($row['status']); ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted small text-center">No withdrawal history</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include "../includes/layout/footer.php"; ?>

<script>
    function toggleWallet(mode, btn) {
        document.querySelectorAll('.custom-tab').forEach(t => t.classList.remove('active'));
        btn.classList.add('active');
        
        if(mode === 'deposit') {
            document.getElementById('deposit-area').style.display = 'block';
            document.getElementById('withdraw-area').style.display = 'none';
        } else {
            document.getElementById('deposit-area').style.display = 'none';
            document.getElementById('withdraw-area').style.display = 'block';
        }
    }
</script>
</body>
</html>
