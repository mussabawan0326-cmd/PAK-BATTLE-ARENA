<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../config/config.php";
require_once "../includes/functions.php";

if(!isLoggedIn()){ redirect("../auth/login.php"); }

$user_id = $_SESSION['user_id'];
$user = getUser($user_id);

// Generate Referral Code if missing
if(empty($user['referral_code'])){
    $new_code = "REF" . strtoupper(substr(md5($user_id . time()), 0, 6));
    $conn->query("UPDATE users SET referral_code = '$new_code' WHERE id = $user_id");
    $user['referral_code'] = $new_code;
}

// Dynamic Referral Link
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$refer_link = $protocol . "://" . $_SERVER['HTTP_HOST'] . "/tournament_system/auth/signup.php?ref=" . $user['referral_code'];

// Referral Statistics
$ref_count_res = $conn->query("SELECT COUNT(*) as total FROM users WHERE referred_by = $user_id");
$ref_count = $ref_count_res->fetch_assoc()['total'];
$bonus_per_ref = (int)get_referral_bonus(); // Get from settings - default 5 PKR
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Refer & Earn | Battle Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        :root {
            --primary-neon: #00f2ff;
            --secondary-neon: #7000ff;
            --bg-black: #08080c;
        }

        body { 
            background-color: var(--bg-black); 
            color: #ffffff; 
            font-family: 'Poppins', sans-serif;
            padding-bottom: 100px;
        }

        .refer-header {
            background: linear-gradient(180deg, rgba(0, 242, 255, 0.1) 0%, transparent 100%);
            padding: 50px 20px 30px;
            text-align: center;
        }

        .gift-icon {
            font-size: 50px;
            color: var(--primary-neon);
            text-shadow: 0 0 20px rgba(0, 242, 255, 0.5);
            margin-bottom: 15px;
        }

        .referral-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 242, 255, 0.2);
            border-radius: 25px;
            padding: 30px 20px;
            margin: 0 15px;
            text-align: center;
        }

        .link-box {
            background: rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(0, 242, 255, 0.15);
            border-radius: 15px;
            padding: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 20px;
        }

        .link-text {
            font-size: 0.8rem;
            color: #aaa;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            margin-right: 10px;
            padding-left: 10px;
        }

        .copy-btn {
            background: var(--primary-neon);
            color: #000;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: bold;
            font-family: 'Orbitron';
            font-size: 0.7rem;
            cursor: pointer;
            transition: 0.3s;
        }

        .copy-btn:active { transform: scale(0.9); }

        .stats-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 25px 15px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            padding: 20px;
            border-radius: 20px;
            text-align: center;
        }

        .stat-label { font-size: 0.7rem; color: #888; text-transform: uppercase; letter-spacing: 1px; }
        .stat-value { font-family: 'Orbitron'; font-size: 1.4rem; color: var(--primary-neon); display: block; margin-top: 5px; }

        .how-it-works {
            margin: 0 15px;
            background: rgba(112, 0, 255, 0.05);
            border-left: 4px solid var(--secondary-neon);
            padding: 20px;
            border-radius: 10px;
        }

        .step-item {
            font-size: 0.85rem;
            margin-bottom: 10px;
            color: #ccc;
            display: flex;
            align-items: flex-start;
        }

        .step-item i { color: var(--primary-neon); margin-right: 10px; margin-top: 4px; }
    </style>
</head>
<body>

<div class="refer-header">
    <i class="fas fa-gift gift-icon"></i>
    <h3 style="font-family: 'Orbitron';">REFER & EARN</h3>
    <p class="text-muted small">Invite friends and get rewards instantly!</p>
</div>

<div class="referral-card shadow-lg">
    <h6 class="text-white-50 small mb-0">YOUR UNIQUE LINK</h6>
    <div class="link-box">
        <span class="link-text" id="refLinkText"><?php echo $refer_link; ?></span>
        <button class="copy-btn" onclick="copyReferLink()">COPY</button>
    </div>
    <p class="text-info small mt-3 mb-0"><i class="fas fa-share-alt me-1"></i> Share via WhatsApp or Facebook</p>
</div>

<div class="stats-container">
    <div class="stat-card">
        <span class="stat-label">Invited</span>
        <span class="stat-value"><?php echo $ref_count; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Earnings</span>
        <span class="stat-value text-success">Rs. <?php echo $ref_count * $bonus_per_ref; ?></span>
    </div>
</div>

<div class="how-it-works">
    <h6 style="font-family: 'Orbitron'; font-size: 0.8rem; color: var(--secondary-neon);">HOW IT WORKS</h6>
    <div class="step-item">
        <i class="fas fa-link"></i> 
        <span>Copy your link and send it to your gamer friends.</span>
    </div>
    <div class="step-item">
        <i class="fas fa-user-plus"></i> 
        <span>They register using your unique referral code.</span>
    </div>
    <div class="step-item">
        <i class="fas fa-wallet"></i> 
        <span>You get Rs. <?php echo $bonus_per_ref; ?> bonus for every successful referral.</span>
    </div>
</div>

<?php include "../includes/layout/bottom_nav.php"; ?>

<script>
function copyReferLink() {
    const linkText = document.getElementById("refLinkText").innerText;
    const tempInput = document.createElement("input");
    tempInput.value = linkText;
    document.body.appendChild(tempInput);
    tempInput.select();
    document.execCommand("copy");
    document.body.removeChild(tempInput);

    const btn = event.target;
    btn.innerText = "COPIED!";
    btn.style.background = "#fff";
    
    setTimeout(() => {
        btn.innerText = "COPY";
        btn.style.background = "var(--primary-neon)";
    }, 2000);
}
</script>

</body>
</html>