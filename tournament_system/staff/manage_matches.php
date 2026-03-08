<?php
require_once "../config/config.php";
require_once "../includes/functions.php";

// Security: Ensure ONLY staff can access
if (!isset($_SESSION['staff_id'])) { 
    header("Location: staff_login.php"); 
    exit(); 
}

require_once "../includes/layout/header.php"; 

$success = ""; $error = "";

// --- FEATURE: DELETE MATCH ---
if(isset($_GET['delete_id'])){
    $id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM tournaments WHERE id = $id");
    echo "<script>window.location='manage_matches.php';</script>";
}

// --- CSRF TOKEN GENERATION ---
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// --- FEATURE: CREATE MATCH (Full Admin Style) WITH PRG & CSRF ---
if(isset($_POST['create'])){
    // CSRF Validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid security token. Please try again.";
    } else {
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $game = $_POST['game_name'];
        $mode = $_POST['mode']; 
        $fee = floatval($_POST['entry_fee']);
        $time = $_POST['match_time'];
        $slots = intval($_POST['max_players']);
        $winners_count = intval($_POST['winners']);
        
        // Prize Calculation
        $prizes = isset($_POST['prize_amounts']) ? $_POST['prize_amounts'] : [0];
        $prizes_json = json_encode($prizes);
        $total_prize = array_sum($prizes);

        // Banner Upload
        $banner = "default.jpg";
        if(!empty($_FILES['banner']['name'])){
            $banner = time() . "_" . $_FILES['banner']['name'];
            move_uploaded_file($_FILES['banner']['tmp_name'], "../assets/uploads/banners/" . $banner);
        }

        // Get current logged in staff ID
        $staff_id = $_SESSION['staff_id'];
        
        // Insert Query (Exactly like Admin but with created_by)
        $sql = "INSERT INTO tournaments (title, game_name, mode, entry_fee, prize_pool, prize_details, match_time, max_players, winners, banner, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'upcoming', ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssddssiisi", $title, $game, $mode, $fee, $total_prize, $prizes_json, $time, $slots, $winners_count, $banner, $staff_id);
        
        if($stmt->execute()) {
            // FIX: PRG Pattern - Redirect after successful insert to prevent duplicate on refresh
            header("Location: manage_matches.php?success=1");
            exit();
        } else {
            $error = "Error: " . $stmt->error;
        }
    }
}

// --- FEATURE: UPDATE ROOM ---
if(isset($_POST['update_room'])){
    // CSRF Validation for room update
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid security token. Please try again.";
    } else {
        $t_id = intval($_POST['t_id']);
        $rid = mysqli_real_escape_string($conn, $_POST['room_id']);
        $rpass = mysqli_real_escape_string($conn, $_POST['room_pass']);
        // Also set room_status = 1 (Ready)
        $conn->query("UPDATE tournaments SET room_id = '$rid', room_pass = '$rpass', room_status = 1 WHERE id = $t_id");
        $success = "Room details updated!";
    }
}

// Check for success message from redirect (PRG pattern)
if(isset($_GET['success']) && $_GET['success'] == 1) {
    $success = "Match Published Successfully!";
}
?>

<!-- CSS from Admin Panel for consistency -->
<style>
    .card { background: #1e293b; border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 15px; }
    .form-control, .form-select { 
        background: rgba(0, 0, 0, 0.3); 
        border: 1px solid rgba(255, 255, 255, 0.1); 
        color: white; 
        border-radius: 10px;
        padding: 12px;
    }
    .form-control:focus, .form-select:focus {
        background: rgba(0, 0, 0, 0.4);
        border-color: var(--staff-accent);
        box-shadow: 0 0 10px rgba(16, 185, 129, 0.2);
        color: white;
    }
    .match-card { background: #0f172a; border-left: 4px solid var(--staff-accent); margin-bottom: 20px; transition: 0.3s; }
    .match-card:hover { transform: scale(1.01); }
    .badge-mode { background: #ff4d4d; color: white; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; text-transform: uppercase; }
    
    .btn-publish {
        background: linear-gradient(90deg, var(--staff-accent), #059669);
        color: #fff; border: none; padding: 14px; min-height: 50px;
        border-radius: 12px; font-family: 'Orbitron', sans-serif; font-weight: 800;
        text-transform: uppercase; letter-spacing: 1px;
        box-shadow: 0 5px 20px rgba(16, 185, 129, 0.3);
        transition: transform 0.2s ease;
    }
    .btn-publish:active { transform: scale(0.97); }

    .btn-action-sm {
        font-family: 'Orbitron', sans-serif;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.75rem;
        min-height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease;
        width: 100%;
    }

    /* Auto-refresh indicator */
    .refresh-indicator {
        position: fixed;
        top: 80px;
        right: 20px;
        background: rgba(16, 185, 129, 0.9);
        color: white;
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 12px;
        z-index: 1000;
        display: flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
    }
    .refresh-indicator .spinner {
        width: 12px;
        height: 12px;
        border: 2px solid rgba(255,255,255,0.3);
        border-top-color: white;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
</style>

<!-- Auto-refresh indicator -->
<div class="refresh-indicator" id="refreshIndicator">
    <div class="spinner"></div>
    <span>Live Update: <span id="countdown">30</span>s</span>
</div>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="font-family: 'Orbitron'; color: var(--staff-accent);"><i class="fas fa-gamepad"></i> Match Management</h2>
        <button class="btn btn-sm btn-outline-info" onclick="refreshPage()">
            <i class="fas fa-sync-alt"></i> Refresh Now
        </button>
    </div>

    <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <!-- Create Match Form (Admin Style) -->
    <div class="card p-4 mb-5 shadow-lg">
        <h4 class="mb-4 text-white"><i class="fas fa-plus-circle text-success"></i> Create New Match</h4>
        <form method="POST" enctype="multipart/form-data">
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="row g-3">
                <div class="col-md-4"><label>Match Title</label><input type="text" name="title" class="form-control" placeholder="e.g. Sunday Rush" required></div>
                <div class="col-md-2"><label>Game</label>
                    <select name="game_name" class="form-select">
                        <option value="Free Fire">Free Fire</option>
                        <option value="Free Fire Max">Free Fire Max</option>
                        <option value="BR">Battle Royale (BR)</option>
                        <option value="CS">Classic Search (CS)</option>
                        <option value="Lone Wolf">Lone Wolf</option>
                        <option value="PUBG">PUBG Mobile</option>
                    </select>
                </div>
                <div class="col-md-2"><label>Entry Fee</label><input type="number" name="entry_fee" class="form-control" value="0" required></div>
                <div class="col-md-2"><label>Slots</label><input type="number" name="max_players" class="form-control" value="48"></div>
                <div class="col-md-2"><label>Winners</label>
                    <select name="winners" class="form-select" onchange="makePrizes(this.value)">
                        <?php for($i=1;$i<=10;$i++) echo "<option value='$i'>Top $i</option>"; ?>
                    </select>
                </div>
                <div class="col-md-4"><label>Match Time</label><input type="datetime-local" name="match_time" class="form-control" required></div>
                <div class="col-md-4"><label>Banner</label><input type="file" name="banner" class="form-control"></div>
                <div class="col-md-4"><label>Mode</label>
                    <select name="mode" class="form-select">
                        <option value="Solo">Solo</option>
                        <option value="Duo">Duo</option>
                        <option value="Squad">Squad</option>
                    </select>
                </div>
                
                <div id="prize_area" class="row mt-3">
                    <div class="col-md-4"><label class="text-info small">Winner #1 (Rs)</label><input type="number" name="prize_amounts[]" class="form-control" value="0"></div>
                </div>

                <div class="col-12 mt-4"><button type="submit" name="create" class="btn-publish w-100">PUBLISH MATCH</button></div>
            </div>
        </form>
    </div>

    <hr class="border-secondary my-5">

    <h3 class="text-white mb-4" style="font-family: 'Orbitron';">Active Matches</h3>
    <div class="row" id="matches-container">
        <?php
        // Only show matches created by this staff member
        $staff_id = $_SESSION['staff_id'];
        $res = $conn->query("SELECT * FROM tournaments WHERE created_by = $staff_id AND status = 'upcoming' ORDER BY match_time ASC");
        while($row = $res->fetch_assoc()):
            $t_id = $row['id'];
            // Count joined players
            $joined_count = $conn->query("SELECT COUNT(*) as total FROM participants WHERE tournament_id = $t_id")->fetch_assoc()['total'];
        ?>
        <div class="col-md-6">
            <div class="card match-card p-3 shadow">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="text-white mb-0"><?php echo htmlspecialchars($row['title']); ?> <span class="badge-mode"><?php echo $row['mode']; ?></span></h5>
                        <small class="text-muted">Joined: <b class="text-warning"><?php echo $joined_count; ?></b>/<?php echo $row['max_players']; ?></small>
                    </div>
                    <div>
                        <a href="view_players.php?t_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-info me-2" title="View Players"><i class="fas fa-users"></i></a>
                        <a href="?delete_id=<?php echo $row['id']; ?>" class="text-danger" onclick="return confirm('Delete this match?')"><i class="fas fa-trash"></i></a>
                    </div>
                </div>
                <hr class="my-2 opacity-25">
                
                <!-- Room & Result Actions -->
                <form method="POST" class="row g-2 mt-2">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="t_id" value="<?php echo $row['id']; ?>">
                    <div class="col-6"><input type="text" name="room_id" class="form-control form-control-sm" placeholder="Room ID" value="<?php echo htmlspecialchars($row['room_id']); ?>"></div>
                    <div class="col-6"><input type="text" name="room_pass" class="form-control form-control-sm" placeholder="Password" value="<?php echo htmlspecialchars($row['room_pass']); ?>"></div>                    
                    <div class="col-6"><button type="submit" name="update_room" class="btn btn-primary btn-action-sm">Update Room</button></div>
                    <div class="col-6"><a href="process_staff_result.php?t_id=<?php echo $row['id']; ?>" class="btn btn-warning btn-action-sm">Declare Result</a></div>
                </form>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<script>
function makePrizes(count) {
    let html = "";
    for(let i=1; i<=count; i++) {
        html += `<div class="col-md-4 mb-2"><label class="small text-info">Winner #${i} (Rs)</label><input type="number" name="prize_amounts[]" class="form-control" required value="0"></div>`;
    }
    document.getElementById('prize_area').innerHTML = html;
}

// Auto-refresh functionality - reloads page every 30 seconds
let countdown = 30;
const refreshInterval = 30; // seconds

function refreshPage() {
    location.reload();
}

function updateCountdown() {
    countdown--;
    const countdownEl = document.getElementById('countdown');
    if (countdownEl) {
        countdownEl.textContent = countdown;
    }
    
    if (countdown <= 0) {
        // Auto refresh the page
        fetch(window.location.href, { cache: 'no-store' })
            .then(response => {
                if (response.ok) {
                    location.reload();
                }
            })
            .catch(() => {
                // On error, just reload
                location.reload();
            });
        countdown = refreshInterval;
    }
}

// Start countdown timer
setInterval(updateCountdown, 1000);

// Also check for new data via AJAX every refresh interval (alternative method)
function fetchLatestData() {
    // This function can be extended to fetch only updated data
    // For now, we use page reload as it's more reliable
}

console.log('Auto-refresh enabled: Page will update every 30 seconds');
</script>

<?php require_once "../includes/layout/footer.php"; ?>

