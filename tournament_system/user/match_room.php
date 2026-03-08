<?php
require_once "../config/config.php";
require_once "../includes/functions.php";

if(!isLoggedIn()){
    redirect("../auth/login.php");
}

$user_id = $_SESSION['user_id'];
if(!isset($_GET['id'])) { redirect("dashboard.php"); }

$match_id = intval($_GET['id']);

// 1. Verify User is in this Match (Using your correct table name)
$stmt = $conn->prepare("SELECT id FROM participants WHERE tournament_id=? AND user_id=?");
$stmt->bind_param("ii", $match_id, $user_id);
$stmt->execute();
if($stmt->get_result()->num_rows == 0){
    die("<div class='alert alert-danger'>Access Denied: You are not registered for this match.</div>");
}

// 2. Fetch Match & Room Details
$stmt = $conn->prepare("SELECT * FROM tournaments WHERE id=?");
$stmt->bind_param("i", $match_id);
$stmt->execute();
$match = $stmt->get_result()->fetch_assoc();

// If room is not ready
if(!$match || $match['room_status'] == 0){
    echo "<div style='background:#08080c; color:#fff; height:100vh; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:20px;'>
            <i class='fas fa-lock' style='font-size:50px; color:#7000ff; margin-bottom:20px;'></i>
            <h3 style='font-family:Orbitron;'>Room Not Ready!</h3>
            <p style='color:#888;'>Room details are usually released 15 minutes before the match starts.</p>
            <a href='dashboard.php' class='btn btn-primary' style='background:#00f2ff; color:#000; border:none; font-weight:bold; padding:10px 30px; border-radius:50px;'>Go Back</a>
          </div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Room Access | <?php echo $match['title']; ?></title>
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

        .header-section {
            background: linear-gradient(180deg, rgba(112, 0, 255, 0.2) 0%, transparent 100%);
            padding: 40px 20px 20px;
            text-align: center;
        }

        .room-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 242, 255, 0.2);
            border-radius: 25px;
            padding: 25px;
            margin-top: 20px;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .detail-box {
            background: rgba(0, 0, 0, 0.4);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .label { 
            color: var(--primary-neon); 
            font-family: 'Orbitron', sans-serif;
            font-size: 10px; 
            text-transform: uppercase; 
            margin-bottom: 8px;
            display: block;
            letter-spacing: 1px;
        }

        .value { 
            font-family: 'Orbitron', sans-serif;
            font-size: 22px; 
            font-weight: bold; 
            color: #fff; 
            letter-spacing: 3px; 
        }

        .copy-btn { 
            color: var(--primary-neon); 
            background: rgba(0, 242, 255, 0.1);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            cursor: pointer; 
            transition: 0.3s; 
        }

        .copy-btn:active { transform: scale(0.9); background: var(--primary-neon); color: #000; }

        .warning-card {
            background: rgba(255, 77, 77, 0.1);
            border-radius: 15px;
            padding: 15px;
            color: #ff4d4d;
            font-size: 12px;
            text-align: center;
            border: 1px solid rgba(255, 77, 77, 0.2);
        }
    </style>
</head>
<body>

<div class="header-section">
    <h4 style="font-family: 'Orbitron'; color: var(--primary-neon);">MATCH ROOM</h4>
    <p class="text-muted small"><?php echo htmlspecialchars($match['title']); ?></p>
</div>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6">
            <div class="room-card">
                
                <span class="label">Room ID</span>
                <div class="detail-box">
                    <span class="value" id="roomId"><?php echo $match['room_id']; ?></span>
                    <div class="copy-btn" onclick="copyText('roomId')">
                        <i class="fas fa-copy"></i>
                    </div>
                </div>

                <span class="label">Password</span>
                <div class="detail-box">
                    <span class="value" id="roomPass"><?php echo $match['room_password']; ?></span>
                    <div class="copy-btn" onclick="copyText('roomPass')">
                        <i class="fas fa-copy"></i>
                    </div>
                </div>

                <div class="warning-card">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Do not share these credentials. Sharing will lead to a permanent ban.
                </div>

                <a href="dashboard.php" class="btn btn-outline-secondary w-100 mt-4 rounded-pill py-2" style="font-size: 12px; font-family: 'Orbitron';">
                    <i class="fas fa-arrow-left me-2"></i> Exit Room
                </a>
            </div>
        </div>
    </div>
</div>

<?php include "../includes/layout/bottom_nav.php"; ?>

<script>
function copyText(elementId) {
    var text = document.getElementById(elementId).innerText;
    navigator.clipboard.writeText(text).then(function() {
        // Success Toast/Alert
        alert("Copied: " + text);
    });
}
</script>

</body>
</html>