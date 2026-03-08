IG<?php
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
$user = getUser($user_id); 

if(!$user){
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

// Get user's joined tournament IDs
$joined_ids = [];
$j_stmt = $conn->prepare("SELECT tournament_id FROM participants WHERE user_id = ?");
$j_stmt->bind_param("i", $user_id);
$j_stmt->execute();
$j_res = $j_stmt->get_result();
while($j_row = $j_res->fetch_assoc()) { 
    $joined_ids[] = $j_row['tournament_id']; 
}

// Fetch All Upcoming Matches (SECURED)
$sql_all = "SELECT * FROM tournaments WHERE status = 'upcoming' ORDER BY match_time ASC";
$res_all = $conn->query($sql_all);
$all_matches = [];
$joined_upcoming_count = 0;

if($res_all){
    while($row = $res_all->fetch_assoc()){
        $row['is_joined'] = in_array($row['id'], $joined_ids);
        if($row['is_joined']) $joined_upcoming_count++;
        // Normalize mode for consistent comparison
        $row['mode_normalized'] = ucfirst(strtolower(trim($row['mode'] ?? 'Solo')));
        $all_matches[] = $row;
    }
}

// Fetch Results (Completed & Joined)
$sql_results = "SELECT t.* FROM tournaments t 
                JOIN participants p ON t.id = p.tournament_id 
                WHERE p.user_id = ? AND t.status = 'completed' 
                ORDER BY t.match_time DESC";
$stmt_results = $conn->prepare($sql_results);
$stmt_results->bind_param("i", $user_id);
$stmt_results->execute();
$res_results = $stmt_results->get_result();
$results_matches = [];

if($res_results){
    while($row = $res_results->fetch_assoc()) { 
        $results_matches[] = $row; 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo get_site_name(); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@500;600;700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        :root { 
            --primary-neon: #00f2ff; 
            --secondary-neon: #7000ff; 
            --bg-dark: #020617; 
            --glass-bg: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.05);
        }
        
        body { 
            background-color: var(--bg-dark); 
            color: #ffffff; 
            font-family: 'Poppins', sans-serif; 
            padding-bottom: 110px;
            background-image: 
                linear-gradient(rgba(0, 242, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 242, 255, 0.03) 1px, transparent 1px);
            background-size: 40px 40px;
        }

        /* Preloader */
        #preloader {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: var(--bg-dark); z-index: 9999;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            transition: opacity 0.5s ease;
        }
        .loader-spin {
            width: 50px; height: 50px; border: 3px solid rgba(0, 242, 255, 0.3);
            border-top: 3px solid var(--primary-neon); border-radius: 50%;
            animation: spin 1s linear infinite; margin-bottom: 15px;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        /* Hero Banner */
        .hero-banner {
            background: linear-gradient(180deg, rgba(0,0,0,0) 0%, var(--bg-dark) 100%);
            padding: 30px 20px; border-bottom: 1px solid var(--glass-border);
            position: relative; overflow: hidden;
        }
        .hero-banner::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(45deg, rgba(112,0,255,0.2), rgba(0,242,255,0.1));
        }
        .app-title { font-family: 'Orbitron'; font-weight: 900; font-size: 1.5rem; color: #fff; text-shadow: 0 0 15px var(--primary-neon); position: relative; z-index: 2; }
        .app-subtitle { font-family: 'Rajdhani'; color: var(--primary-neon); letter-spacing: 2px; font-weight: 600; position: relative; z-index: 2; }

        /* User Info Bar */
        .user-bar {
            background: var(--glass-bg); backdrop-filter: blur(10px);
            margin: -20px 15px 20px; padding: 15px; border-radius: 15px;
            border: 1px solid var(--glass-border); position: relative; z-index: 3;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .u-name { font-family: 'Orbitron'; font-weight: 700; font-size: 1rem; }
        .wallet-badge { background: rgba(0, 242, 255, 0.1); padding: 5px 12px; border-radius: 8px; border: 1px solid rgba(0, 242, 255, 0.2); color: var(--primary-neon); font-family: 'Rajdhani'; font-weight: 700; }

VE SQAL CODE FOR SUP        /* Filters */
        .filter-scroller { display: flex; gap: 10px; padding: 0 15px 20px; overflow-x: auto; scrollbar-width: none; }
        .f-pill { 
            background: var(--glass-bg); border: 1px solid var(--glass-border); color: #aaa; 
            padding: 8px 20px; border-radius: 50px; font-family: 'Orbitron'; font-size: 0.7rem; 
            transition: 0.3s; white-space: nowrap; cursor: pointer;
        }
        .f-pill.active { background: var(--primary-neon); color: #000; font-weight: 800; box-shadow: 0 0 15px rgba(0, 242, 255, 0.4); border-color: var(--primary-neon); }

        /* Match Cards */
        .match-card { 
            background: var(--glass-bg); backdrop-filter: blur(12px);
            border-radius: 20px; margin: 0 15px 25px; overflow: hidden; 
            border: 1px solid var(--glass-border); position: relative;
            transition: transform 0.3s;
        }
        .match-card:active { transform: scale(0.98); }
        
        .banner-box { position: relative; width: 100%; height: 160px; }
        .banner-box img { width: 100%; height: 100%; object-fit: cover; opacity: 0.8; }
        .banner-overlay {
            position: absolute; bottom: 0; left: 0; width: 100%;
            background: linear-gradient(0deg, #020617 0%, transparent 100%);
            padding: 40px 15px 10px;
        }
        
        .match-body { padding: 15px; }
        .m-title { font-family: 'Orbitron'; font-size: 1.1rem; font-weight: 700; margin-bottom: 15px; text-shadow: 0 2px 5px rgba(0,0,0,0.5); }
        
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 15px; }
        .stat-item { background: rgba(0,0,0,0.4); padding: 8px; border-radius: 10px; text-align: center; border: 1px solid rgba(255,255,255,0.05); }
        .stat-label { font-size: 0.6rem; color: #888; display: block; font-family: 'Orbitron'; margin-bottom: 2px; }
        .stat-val { font-size: 0.9rem; color: #fff; font-weight: 700; font-family: 'Rajdhani'; }
        .stat-val.neon { color: var(--primary-neon); }

        .btn-join { 
            background: linear-gradient(90deg, var(--primary-neon), var(--secondary-neon)); 
            color: #fff; border: none; padding: 14px; border-radius: 12px;
            font-family: 'Orbitron'; font-weight: 800; width: 100%;
            text-decoration: none; text-transform: uppercase; letter-spacing: 1px;
            box-shadow: 0 5px 20px rgba(112, 0, 255, 0.3);
            min-height: 48px;
            display: inline-flex;
            align-items: center; justify-content: center;
            transition: transform 0.2s ease;
        }
        .btn-join:active { transform: scale(0.97); }

        /* Tabs */
        .dashboard-tabs { display: flex; gap: 10px; padding: 0 15px 15px; }
        .tab-btn {
            flex: 1; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);
            color: #aaa; padding: 10px; border-radius: 12px; font-family: 'Orbitron'; font-size: 0.75rem;
            transition: 0.3s; position: relative; overflow: hidden; cursor: pointer;
        }
        .tab-btn.active {
            background: rgba(0, 242, 255, 0.1); color: var(--primary-neon); border-color: var(--primary-neon);
            box-shadow: 0 0 15px rgba(0, 242, 255, 0.2);
        }
        .tab-badge { background: rgba(0,0,0,0.5); padding: 2px 6px; border-radius: 4px; font-size: 0.6rem; margin-left: 5px; }
        .d-none { display: none !important; }
    </style>
</head>
<body>

<!-- Preloader -->
<div id="preloader">
    <div class="loader-spin"></div>
    <div style="font-family: 'Orbitron'; letter-spacing: 2px; font-size: 0.8rem; color: #fff;">LOADING ARENA...</div>
</div>

<div class="hero-banner">
    <div class="app-title"><?php echo get_site_name(); ?></div>
    <div class="app-subtitle">RISE TO GLORY</div>
</div>

<div class="user-bar">
    <div>
        <div class="u-name"><?php echo htmlspecialchars($user['name'] ?? 'Soldier'); ?></div>
        <small class="text-muted" style="font-size: 0.7rem;">ID: <?php echo htmlspecialchars($user['ff_uid'] ?? 'N/A'); ?></small>
    </div>
    <div class="wallet-badge">
        Rs. <?php echo number_format(getWalletBalance($user_id)); ?>
    </div>
</div>

<div class="dashboard-tabs">
    <button class="tab-btn active" onclick="switchTab('all', this)">ALL MATCHES <span class="tab-badge"><?php echo count($all_matches); ?></span></button>
    <button class="tab-btn" onclick="switchTab('joined', this)">JOINED <span class="tab-badge"><?php echo $joined_upcoming_count; ?></span></button>
    <button class="tab-btn" onclick="switchTab('results', this)">RESULTS <span class="tab-badge"><?php echo count($results_matches); ?></span></button>
</div>

<div class="filter-scroller" id="mode-filters">
    <button class="f-pill active" onclick="filterMatches('all', this)">ALL</button>
    <button class="f-pill" onclick="filterMatches('Solo', this)">SOLO</button>
    <button class="f-pill" onclick="filterMatches('Duo', this)">DUO</button>
    <button class="f-pill" onclick="filterMatches('Squad', this)">SQUAD</button>
    <button class="f-pill" onclick="filterMatches('FREE', this)" style="background: rgba(34, 197, 94, 0.2); border-color: #22c55e; color: #22c55e;">FREE</button>
</div>

<!-- Upcoming Matches -->
<div id="container-upcoming">
    <?php
    if(count($all_matches) > 0){
        foreach($all_matches as $row){
            $joined = getJoinedPlayersCount($row['id']);
            $max = $row['max_players'] ?? 48; 
            $fill = ($max > 0) ? ($joined / $max) * 100 : 0;
            
            // Banner image - use default if not set
            $banner_path = !empty($row['banner']) ? "../assets/uploads/banners/".$row['banner'] : "../assets/img/default_banner.jpg";
            
            $m_time = date('d M - h:i A', strtotime($row['match_time']));
            $mode = $row['mode_normalized']; // Use normalized mode
    ?>

    <div class="match-card match-item <?php echo $row['is_joined'] ? 'joined-item' : ''; ?>" data-mode="<?php echo $mode; ?>" data-free="<?php echo ($row['entry_fee'] == 0) ? 'true' : 'false'; ?>">
        <div class="banner-box">
            <img src="<?php echo $banner_path; ?>" onerror="this.src='../assets/img/bg-grid.png'">
            <div class="banner-overlay">
                <div class="m-title"><?php echo htmlspecialchars($row['title']); ?></div>
                <span class="badge bg-danger" style="font-family: 'Orbitron'; font-size: 0.6rem;"><?php echo $mode; ?></span>
                <span class="badge bg-dark border border-secondary ms-1" style="font-family: 'Orbitron'; font-size: 0.6rem;"><?php echo $m_time; ?></span>
            </div>
        </div>

        <div class="match-body">
            <div class="stats-grid">
                <div class="stat-item"><span class="stat-label">PRIZE POOL</span><span class="stat-val neon">Rs.<?php echo number_format($row['prize_pool']); ?></span></div>
                <div class="stat-item"><span class="stat-label">ENTRY</span><span class="stat-val"><?php echo ($row['entry_fee'] == 0) ? 'FREE' : 'Rs.'.$row['entry_fee']; ?></span></div>
                <div class="stat-item"><span class="stat-label">SLOTS</span><span class="stat-val"><?php echo $joined; ?>/<?php echo $max; ?></span></div>
            </div>

            <div class="progress mb-3" style="height: 4px; background: rgba(255,255,255,0.1);">
                <div class="progress-bar" style="width: <?php echo $fill; ?>%; background: var(--primary-neon); box-shadow: 0 0 10px var(--primary-neon);"></div>
            </div>

            <?php if($row['is_joined']): ?>
                <a href="match_details.php?id=<?php echo $row['id']; ?>" class="btn-join mt-2" style="background: linear-gradient(90deg, #22c55e, #16a34a);">
                    <i class="fas fa-check-circle me-2"></i> VIEW DETAILS
                </a>
            <?php else: ?>
                <a href="join_match.php?id=<?php echo $row['id']; ?>" class="btn-join mt-2">JOIN BATTLE</a>
            <?php endif; ?>
        </div>
    </div>
    <?php } } else { ?>
        <div class="text-center py-5 text-muted">No upcoming matches found.</div>
    <?php } ?>
</div>

<!-- Results -->
<div id="container-results" style="display: none;">
    <?php
    if(count($results_matches) > 0){
        foreach($results_matches as $row){
            $banner_path = !empty($row['banner']) ? "../assets/uploads/banners/".$row['banner'] : "../assets/img/default_banner.jpg";
            $m_time = date('d M - h:i A', strtotime($row['match_time']));
    ?>
    <div class="match-card">
        <div class="banner-box">
            <img src="<?php echo $banner_path; ?>" onerror="this.src='../assets/img/bg-grid.png'" style="filter: grayscale(100%);">
            <div class="banner-overlay">
                <div class="m-title"><?php echo htmlspecialchars($row['title']); ?></div>
                <span class="badge bg-secondary">COMPLETED</span>
            </div>
        </div>
        <div class="match-body">
            <div class="stats-grid">
                <div class="stat-item"><span class="stat-label">PRIZE POOL</span><span class="stat-val">Rs.<?php echo number_format($row['prize_pool']); ?></span></div>
                <div class="stat-item"><span class="stat-label">ENTRY</span><span class="stat-val">Rs.<?php echo $row['entry_fee']; ?></span></div>
                <div class="stat-item"><span class="stat-label">STATUS</span><span class="stat-val text-success">Ended</span></div>
            </div>
            <a href="#" class="btn-join mt-2" style="background: #333; color: #888; cursor: default;">MATCH ENDED</a>
        </div>
    </div>
    <?php } } else { ?>
        <div class="text-center py-5 text-muted">No completed matches found.</div>
    <?php } ?>
</div>

<script>
function switchTab(tab, btn) {
    // Tabs Styling
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const upcomingContainer = document.getElementById('container-upcoming');
    const resultsContainer = document.getElementById('container-results');
    const modeFilters = document.getElementById('mode-filters');

    if (tab === 'results') {
        upcomingContainer.style.display = 'none';
        resultsContainer.style.display = 'block';
        modeFilters.style.display = 'none';
    } else {
        upcomingContainer.style.display = 'block';
        resultsContainer.style.display = 'none';
        modeFilters.style.display = 'flex';

        const activeModeBtn = document.querySelector('.f-pill.active');
        filterMatches(activeModeBtn ? activeModeBtn.innerText : 'ALL', activeModeBtn || document.querySelector('.f-pill'));
    }
}

function filterMatches(mode, btn) {
    document.querySelectorAll('.f-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    const isJoinedTab = document.querySelector('.tab-btn.active').innerText.includes('JOINED');

    document.querySelectorAll('.match-item').forEach(item => {
        let itemMode = item.getAttribute('data-mode');
        
        // Normalize mode comparison
        let normalizedMode = mode.toLowerCase();
        let itemModeNormalized = itemMode.toLowerCase();
        
        let matchesMode = (normalizedMode === 'all' || itemModeNormalized === normalizedMode);
        let matchesTab = (!isJoinedTab || item.classList.contains('joined-item'));

        if(matchesMode && matchesTab) {
            item.style.display = 'block';
            item.classList.remove('d-none');
        } else {
            item.style.display = 'none';
            item.classList.add('d-none');
        }
    });
}

// Preloader Logic
window.onload = function() {
    setTimeout(function(){
        document.getElementById('preloader').style.opacity = '0';
        setTimeout(function(){ document.getElementById('preloader').style.display = 'none'; }, 500);
    }, 1500);
}

// Auto-refresh functionality - reloads page every 30 seconds to show live updates
let countdown = 30;
const refreshInterval = 30; // seconds

// Create floating refresh indicator
function createRefreshIndicator() {
    if (document.getElementById('refreshIndicator')) return;
    
    const indicator = document.createElement('div');
    indicator.id = 'refreshIndicator';
    indicator.style.cssText = `
        position: fixed;
        top: 70px;
        right: 15px;
        background: rgba(0, 242, 255, 0.9);
        color: #000;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 15px rgba(0, 242, 255, 0.4);
        font-family: 'Orbitron', sans-serif;
    `;
    indicator.innerHTML = '<i class="fas fa-sync-alt fa-spin" style="font-size:10px;"></i> <span id="userCountdown">30</span>s';
    document.body.appendChild(indicator);
}

function updateUserCountdown() {
    countdown--;
    const countdownEl = document.getElementById('userCountdown');
    if (countdownEl) {
        countdownEl.textContent = countdown;
    }
    
    if (countdown <= 0) {
        // Auto refresh the page for live updates
        location.reload();
        countdown = refreshInterval;
    }
}

// Start auto-refresh after page loads
setTimeout(function() {
    createRefreshIndicator();
    setInterval(updateUserCountdown, 1000);
}, 2000);

console.log('Auto-refresh enabled: Page will update every 30 seconds for live data');
</script>

<?php include "../includes/layout/footer.php"; ?>

</body>
</html>
