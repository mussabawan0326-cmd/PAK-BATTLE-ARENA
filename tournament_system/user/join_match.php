<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start(); 

require_once "../config/config.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if(!isset($_SESSION['user_id'])){
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$tournament_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get tournament (SECURED)
$stmt = $conn->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();

if(!$tournament) {
    echo "<div style='color:white; background:red; padding:20px; text-align:center;'>Tournament Not Found!</div>";
    exit();
}

// Normalize mode
$db_mode = isset($tournament['mode']) ? trim($tournament['mode']) : 'Solo';
$mode = ucfirst(strtolower($db_mode));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>CONFIRM REGISTRATION | <?php echo get_site_name(); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --neon: #00f2ff; --bg: #080c14; --card: #121826; }
        body { background: var(--bg); color: white; font-family: 'Poppins', sans-serif; padding-bottom: 100px; }
        
        .header-simple { padding: 20px; display: flex; align-items: center; background: rgba(255,255,255,0.02); border-bottom: 1px solid rgba(0,242,255,0.1); }
        .header-simple a { color: var(--neon); margin-right: 15px; text-decoration: none; font-size: 1.2rem; }
        
        .rules-section { background: rgba(255, 193, 7, 0.05); border: 1px dashed #ffc107; border-radius: 15px; padding: 15px; margin: 15px; }
        .rules-title { color: #ffc107; font-family: 'Orbitron'; font-size: 0.8rem; margin-bottom: 10px; display: block; }
        .rules-list { font-size: 0.75rem; color: #ccc; padding-left: 20px; margin: 0; }

        .reg-card { background: var(--card); border-radius: 20px; padding: 25px; margin: 15px; border: 1px solid rgba(0, 242, 255, 0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        
        .input-group-custom { margin-bottom: 20px; }
        .input-group-custom label { display: block; font-size: 0.7rem; color: var(--neon); margin-bottom: 8px; font-weight: 600; text-transform: uppercase; font-family: 'Orbitron'; }
        .input-group-custom input { 
            width: 100%; 
            background: rgba(255, 255, 255, 0.05); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            border-radius: 12px; padding: 14px; color: white; 
            outline: none; transition: 0.3s; 
            backdrop-filter: blur(5px);
        }
        .input-group-custom input:focus { border-color: var(--neon); box-shadow: 0 0 15px rgba(0, 242, 255, 0.3); background: rgba(255, 255, 255, 0.07); }
        
        .btn-confirm { 
            background: linear-gradient(90deg, #00f2ff, #0072ff); 
            color: #fff; 
            border: none; 
            padding: 16px; 
            border-radius: 15px; 
            font-family: 'Orbitron'; font-weight: 900; width: 100%; 
            text-transform: uppercase; margin-top: 20px; 
            box-shadow: 0 5px 15px rgba(0, 242, 255, 0.3); 
            min-height: 52px;
            transition: transform 0.2s ease;
            cursor: pointer;
        }
        .btn-confirm:active { transform: scale(0.97); }
        .match-info-badge { background: rgba(0, 242, 255, 0.1); color: var(--neon); padding: 5px 15px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        
        .user-balance { background: rgba(0, 242, 255, 0.1); border: 1px solid rgba(0, 242, 255, 0.2); border-radius: 10px; padding: 10px; text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="header-simple">
    <a href="dashboard.php"><i class="fas fa-chevron-left"></i></a>
    <span style="font-family: 'Orbitron'; font-size: 0.9rem; letter-spacing: 1px;">MATCH REGISTRATION</span>
</div>

<div class="rules-section">
    <span class="rules-title"><i class="fas fa-gavel"></i> MATCH RULES & INFO</span>
    <ul class="rules-list">
        <li>Room ID & Password will be shared 15 mins before start.</li>
        <li>Hackers/Emulators will be kicked without refund.</li>
        <li>Ensure your IGN matches exactly with the form.</li>
        <li>Entry fee is non-refundable after successful registration.</li>
    </ul>
</div>

<div class="reg-card">
    <div class="text-center mb-4">
        <h4 class="mb-2" style="font-family: 'Orbitron';"><?php echo htmlspecialchars($tournament['title']); ?></h4>
        <div class="d-flex justify-content-center gap-2">
            <span class="match-info-badge">MODE: <?php echo strtoupper($mode); ?></span>
            <span class="match-info-badge" style="color: #00ff88; border-color: #00ff88;">FEE: Rs.<?php echo number_format($tournament['entry_fee']); ?></span>
        </div>
    </div>
    
    <div class="user-balance">
        <small>Your Balance</small>
        <div style="font-family: 'Orbitron'; font-size: 1.2rem; color: var(--neon);">
            Rs. <?php echo number_format(getWalletBalance($user_id)); ?>
        </div>
    </div>

    <form action="process_join.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        <input type="hidden" name="match_id" value="<?php echo $tournament_id; ?>">
        
        <div class="input-group-custom">
            <label>Leader / Player 1 IGN</label>
            <input type="text" name="ign1" placeholder="Enter Exact In-Game Name" required minlength="2">
        </div>

        <?php if($mode == 'Duo'): ?>
            <div class="input-group-custom">
                <label>Teammate 2 IGN</label>
                <input type="text" name="ign2" placeholder="Second Player Name" required minlength="2">
            </div>
        <?php endif; ?>

        <?php if($mode == 'Squad'): ?>
            <div class="input-group-custom">
                <label>Teammate 2 IGN</label>
                <input type="text" name="ign2" placeholder="Second Player Name" required minlength="2">
            </div>
            <div class="input-group-custom">
                <label>Teammate 3 IGN</label>
                <input type="text" name="ign3" placeholder="Third Player Name" required minlength="2">
            </div>
            <div class="input-group-custom">
                <label>Teammate 4 IGN</label>
                <input type="text" name="ign4" placeholder="Fourth Player Name" required minlength="2">
            </div>
        <?php endif; ?>

        <button type="submit" class="btn-confirm">
            <i class="fas fa-check-circle me-2"></i> Confirm & Pay
        </button>
    </form>
</div>

<?php 
include "../includes/layout/bottom_nav.php";
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

