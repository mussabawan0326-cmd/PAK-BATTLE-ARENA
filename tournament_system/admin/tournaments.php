<?php
session_start();
require_once "../config/config.php";
require_once "../includes/functions.php";

if (!isset($_SESSION['is_admin_logged_in'])) { header("Location: admin_login.php"); exit(); }

$success = ""; $error = "";

// 1. میچ ڈیلیٹ کرنے کی لاجک
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM tournaments WHERE id = $id");
    $success = "Tournament deleted!";
}

// 2. نیا میچ بنانے کی لاجک (FIXED: Mode included in Query)
if(isset($_POST['create'])){
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $game = $_POST['game_name'];
    $mode = $_POST['mode']; // Solo/Duo/Squad
    $fee = floatval($_POST['entry_fee']);
    $time = $_POST['match_time'];
    $slots = intval($_POST['max_players']);
    $winners_count = intval($_POST['winners']);
    
    $prizes = isset($_POST['prize_amounts']) ? $_POST['prize_amounts'] : [0];
    $prizes_json = json_encode($prizes);
    $total_prize = array_sum($prizes);

    $banner = "default.jpg";
    if(!empty($_FILES['banner']['name'])){
        $banner = time() . "_" . $_FILES['banner']['name'];
        move_uploaded_file($_FILES['banner']['tmp_name'], "../assets/uploads/banners/" . $banner);
    }

    // FIXED: Added 'mode' column in SQL and 's' in bind_param
    $sql = "INSERT INTO tournaments (title, game_name, mode, entry_fee, prize_pool, prize_details, match_time, max_players, winners, banner, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'upcoming')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssddssiis", $title, $game, $mode, $fee, $total_prize, $prizes_json, $time, $slots, $winners_count, $banner);
    
    if($stmt->execute()) $success = "Match Published Successfully with Mode: $mode!";
    else $error = "Error: " . $stmt->error;
}

// 3. Admin Override Room ID/Password
if(isset($_POST['update_room'])){
    $t_id = intval($_POST['t_id']);
    $rid = mysqli_real_escape_string($conn, $_POST['room_id']);
    $rpass = mysqli_real_escape_string($conn, $_POST['room_pass']);
    $conn->query("UPDATE tournaments SET room_id = '$rid', room_pass = '$rpass', room_status = 1 WHERE id = $t_id");
    $success = "Room ID & Pass updated by Admin!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin | Tournament Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background: #050b18; color: white; font-family: 'Poppins', sans-serif; }
        .card { background: #111a2e; border: 1px solid rgba(0, 242, 255, 0.1); border-radius: 15px; }
        .form-control, .form-select { 
            background: rgba(0, 0, 0, 0.3); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            color: white; 
            border-radius: 10px;
            padding: 12px;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(0, 0, 0, 0.4);
            border-color: #00f2ff;
            box-shadow: 0 0 10px rgba(0, 242, 255, 0.2);
        }
        .match-card { background: #0f172a; border-left: 4px solid #00f2ff; margin-bottom: 20px; transition: 0.3s; }
        .match-card:hover { transform: scale(1.01); }
        .badge-mode { background: #ff4d4d; color: white; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; text-transform: uppercase; }
        
        .btn-publish {
            background: linear-gradient(90deg, #00f2ff, #0072ff);
            color: #fff; border: none; padding: 14px; min-height: 50px;
            border-radius: 12px; font-family: 'Orbitron', sans-serif; font-weight: 800;
            text-transform: uppercase; letter-spacing: 1px;
            box-shadow: 0 5px 20px rgba(0, 114, 255, 0.3);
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
        .btn-action-sm:active { transform: scale(0.97); }
    </style>
</head>
<body class="p-4">

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-info"><i class="fas fa-plus-circle"></i> Create Tournament</h2>
        <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>

    <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <div class="card p-4 mb-5 shadow-lg">
        <!-- Quick Free Match Buttons -->
        <div class="row g-2 mb-4">
            <div class="col-12">
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-success btn-sm" onclick="setFreeMatch()">
                        <i class="fas fa-gift me-1"></i> Quick Free Match
                    </button>
                    <button type="button" class="btn btn-warning btn-sm" onclick="setEntryFee(50)">
                        <i class="fas fa-coins me-1"></i> Rs. 50 Entry
                    </button>
                    <button type="button" class="btn btn-info btn-sm" onclick="setEntryFee(100)">
                        <i class="fas fa-trophy me-1"></i> Rs. 100 Entry
                    </button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="setEntryFee(200)">
                        <i class="fas fa-crown me-1"></i> Rs. 200 Entry
                    </button>
                </div>
            </div>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-4"><label>Match Title</label><input type="text" name="title" class="form-control" placeholder="Sunday Mega Match" required></div>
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
                <div class="col-md-2">
                    <label>Entry Fee</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark text-info">Rs.</span>
                        <input type="number" name="entry_fee" id="entry_fee_input" class="form-control" value="0" required min="0" step="1">
                    </div>
                    <small class="text-success" id="free_badge" style="display:none;"><i class="fas fa-check-circle"></i> FREE MATCH</small>
                </div>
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

                <div class="col-12 mt-4"><button type="submit" name="create" class="btn-publish w-100">🚀 PUBLISH TOURNAMENT</button></div>
            </div>
        </form>
    </div>

    <hr class="border-secondary my-5">

    <h3 class="text-warning mb-4"><i class="fas fa-bolt"></i> Active Matches</h3>
    <div class="row">
        <?php
        // Join with staff table to show who created each match
        $res = $conn->query("
            SELECT t.*, s.username as staff_name 
            FROM tournaments t 
            LEFT JOIN staff s ON t.created_by = s.id 
            WHERE t.status = 'upcoming' 
            ORDER BY t.match_time ASC
        ");
        while($row = $res->fetch_assoc()):
            // FIXED: Using 'participants' table instead of 'tournament_participants'
            $t_id = $row['id'];
            $joined_count = $conn->query("SELECT COUNT(*) as total FROM participants WHERE tournament_id = $t_id")->fetch_assoc()['total'];
        ?>
        <div class="col-md-6">
            <div class="card match-card p-3 shadow">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="text-info mb-0"><?php echo $row['title']; ?> <span class="badge-mode"><?php echo $row['mode']; ?></span></h5>
                        <small class="text-white">Joined: <b class="text-warning"><?php echo $joined_count; ?></b>/<?php echo $row['max_players']; ?></small>
                        <br>
                        <small class="text-success">
                            <i class="fas fa-user"></i> By: <?php echo $row['staff_name'] ? $row['staff_name'] : 'Admin'; ?>
                        </small>
                    </div>
                    <div>
                        <a href="view_players.php?t_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-light me-2" title="View Players"><i class="fas fa-users"></i></a>
                        <a href="?delete=<?php echo $row['id']; ?>" class="text-danger" onclick="return confirm('Delete this match?')"><i class="fas fa-trash"></i></a>
                    </div>
                </div>
                <hr class="my-2 opacity-25">
                <form method="POST" class="row g-2 mt-2">
                    <input type="hidden" name="t_id" value="<?php echo $row['id']; ?>">
                    <div class="col-6"><input type="text" name="room_id" class="form-control form-control-sm" placeholder="Room ID" value="<?php echo $row['room_id']; ?>"></div>
                    <div class="col-6"><input type="text" name="room_pass" class="form-control form-control-sm" placeholder="Password" value="<?php echo $row['room_pass']; ?>"></div>                    
                    <div class="col-6"><button type="submit" name="update_room" class="btn btn-primary btn-action-sm">Update Room</button></div>
                    <div class="col-6"><a href="process_result.php?t_id=<?php echo $row['id']; ?>" class="btn btn-success btn-action-sm">Declare Result</a></div>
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

function setFreeMatch() {
    document.getElementById('entry_fee_input').value = 0;
    document.getElementById('free_badge').style.display = 'inline';
    // Set default prizes for free match
    makePrizes(3);
}

function setEntryFee(amount) {
    document.getElementById('entry_fee_input').value = amount;
    if(amount === 0) {
        document.getElementById('free_badge').style.display = 'inline';
    } else {
        document.getElementById('free_badge').style.display = 'none';
    }
}

// Show FREE badge on load if value is 0
window.onload = function() {
    var fee = document.getElementById('entry_fee_input').value;
    if(fee == 0) {
        document.getElementById('free_badge').style.display = 'inline';
    }
};
</script>
</body>
</html>