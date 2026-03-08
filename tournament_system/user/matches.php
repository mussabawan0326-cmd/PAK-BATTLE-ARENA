<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../config/config.php";
require_once "../includes/functions.php";

if(!isLoggedIn()){ redirect("../auth/login.php"); }
$user_id = $_SESSION['user_id'];
$user = getUser($user_id);

// Generate unique referral link for match sharing
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$base_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . "/tournament_system";
$user_referral_code = $user['referral_code'] ?? 'REF' . strtoupper(substr(md5($user_id . time()), 0, 6));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Tournament Arena | PAK BATTLES</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary-neon: #00f2ff; --bg-black: #080c14; --card-inner: #121826; }
        body { background-color: var(--bg-black); color: #fff; font-family: 'Poppins', sans-serif; padding-bottom: 90px; }
        .hero-header { background: linear-gradient(180deg, rgba(0, 242, 255, 0.1) 0%, transparent 100%); padding: 25px 15px; border-bottom: 1px solid rgba(0, 242, 255, 0.1); }
        .filter-scroller { display: flex; gap: 10px; padding: 15px; overflow-x: auto; scrollbar-width: none; }
        .f-pill { background: #1a2436; border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 8px 20px; border-radius: 10px; font-family: 'Orbitron'; font-size: 0.7rem; transition: 0.3s; white-space: nowrap; }
        .f-pill.active { background: var(--primary-neon); color: #000; font-weight: bold; border-color: var(--primary-neon); }
        .match-card { background: var(--card-inner); border-radius: 18px; margin: 0 15px 20px; overflow: hidden; border: 1px solid rgba(255,255,255,0.05); position: relative; }
        .banner-box { position: relative; width: 100%; aspect-ratio: 16/9; }
        .banner-box img { width: 100%; height: 100%; object-fit: cover; }
        .match-body { padding: 15px; }
        .m-title { font-family: 'Orbitron'; font-size: 1rem; font-weight: 700; margin-bottom: 15px; }
        .m-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 15px; }
        .s-box { background: rgba(0,0,0,0.3); padding: 8px 2px; border-radius: 10px; text-align: center; }
        .s-box small { display: block; font-size: 0.5rem; color: #888; text-transform: uppercase; }
        .s-box b { font-size: 0.75rem; color: var(--primary-neon); }
        .btn-join { background: var(--primary-neon); color: #000; font-family: 'Orbitron'; font-weight: 900; border: none; padding: 12px; border-radius: 10px; width: 100%; display: block; text-align: center; text-decoration: none; text-transform: uppercase; }
        .slot-bar { height: 6px; background: #000; border-radius: 10px; margin-top: 5px; }
        .slot-fill { height: 100%; background: var(--primary-neon); border-radius: 10px; }
        
        /* New Custom Badge Style */
        .mode-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #ff4d4d;
            color: white;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: bold;
            font-family: 'Orbitron';
            z-index: 10;
            text-transform: uppercase;
            box-shadow: 0 0 10px rgba(255, 77, 77, 0.5);
        }
    </style>
</head>
<body>

<div class="hero-header text-center">
    <h4 style="font-family: 'Orbitron'; color: var(--primary-neon);">AVAILABLE MISSIONS</h4>
    <p class="small text-muted">Select your mode and join the battle</p>
</div>

<div class="filter-scroller">
    <button class="f-pill active" onclick="filterMatches('all', this)">ALL</button>
    <button class="f-pill" onclick="filterMatches('Solo', this)">SOLO</button>
    <button class="f-pill" onclick="filterMatches('Duo', this)">DUO</button>
    <button class="f-pill" onclick="filterMatches('Squad', this)">SQUAD</button>
</div>

<div id="match-container">
    <?php
    $sql = "SELECT * FROM tournaments WHERE status='upcoming' ORDER BY match_time ASC";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()):
            $joined = getJoinedPlayersCount($row['id']);
            $max = $row['max_players'];
            $fill = ($max > 0) ? ($joined / $max) * 100 : 0;
            $img = !empty($row['banner']) ? "../assets/uploads/banners/".$row['banner'] : "../assets/img/default.jpg";
            
            // Database se 'mode' column uthayen
            $current_mode = !empty($row['mode']) ? strtoupper($row['mode']) : 'SOLO';
    ?>
    <div class="match-card match-item" data-mode="<?php echo $current_mode; ?>">
        <div class="mode-badge"><?php echo $current_mode; ?></div>
        
        <div class="banner-box">
            <img src="<?php echo $img; ?>">
            <!-- Share Button -->
            <button class="btn-share" onclick="shareMatch('<?php echo $row['id']; ?>', '<?php echo htmlspecialchars($row['title']); ?>', '<?php echo $user_referral_code; ?>')" style="position: absolute; top: 10px; left: 10px; background: rgba(0,0,0,0.7); border: none; color: #00f2ff; padding: 8px 12px; border-radius: 8px; font-size: 0.7rem; font-family: 'Orbitron'; z-index: 10; cursor: pointer;">
                <i class="fas fa-share-alt"></i> SHARE
            </button>
        </div>
        <div class="match-body">
            <div class="m-title"><?php echo htmlspecialchars($row['title']); ?></div>
            <div class="m-stats">
                <div class="s-box"><small>Prize</small><b>Rs.<?php echo $row['prize_pool']; ?></b></div>
                <div class="s-box"><small>Entry</small><b>Rs.<?php echo $row['entry_fee']; ?></b></div>
                <div class="s-box"><small>Time</small><b><?php echo date('h:i A', strtotime($row['match_time'])); ?></b></div>
            </div>
            <div class="d-flex justify-content-between small text-muted mb-1" style="font-size: 0.6rem;">
                <span>Slots: <?php echo $joined; ?>/<?php echo $max; ?></span>
                <span><?php echo ($max - $joined); ?> Left</span>
            </div>
            <div class="slot-bar"><div class="slot-fill" style="width: <?php echo $fill; ?>%;"></div></div>
            <a href="join_match.php?id=<?php echo $row['id']; ?>" class="btn-join mt-3">JOIN NOW</a>
        </div>
    </div>
    <?php 
        endwhile; 
    } else {
        echo "<div class='text-center p-5 text-muted'>No upcoming matches found.</div>";
    }
    ?>
</div>

<script>
function filterMatches(mode, btn) {
    document.querySelectorAll('.f-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    document.querySelectorAll('.match-item').forEach(item => {
        let itemMode = item.getAttribute('data-mode').trim().toLowerCase();
        let selectedMode = mode.toLowerCase();

        if(selectedMode === 'all' || itemMode === selectedMode) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

// Share Match Function
function shareMatch(matchId, matchTitle, referralCode) {
    const shareText = `🔥 Join me in "${matchTitle}" on PAK BATTLE ARENA! \n\n🎮 Play Free Fire Tournaments & Win Real Cash!\n\nUse my referral code: ${referralCode}\n\n`;
    const shareUrl = "<?php echo $base_url; ?>/auth/signup.php?ref=" + referralCode + "&match=" + matchId;
    
    const fullShareText = shareText + shareUrl;
    
    // Check if Web Share API is available (mobile)
    if (navigator.share) {
        navigator.share({
            title: 'Join My Match - PAK BATTLE ARENA',
            text: fullShareText,
            url: shareUrl
        }).catch(err => console.log('Share cancelled'));
    } else {
        // Fallback: Copy to clipboard
        copyToClipboard(fullShareText);
    }
}

// Copy to clipboard function
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Link copied! Share with your friends on WhatsApp, Facebook, etc.');
        });
    } else {
        // Fallback for older browsers
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        alert('Link copied! Share with your friends on WhatsApp, Facebook, etc.');
    }
}
</script>

<?php include "../includes/layout/bottom_nav.php"; ?>
</body>
</html>