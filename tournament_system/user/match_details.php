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
$tournament_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 1. Tournament Details Fetch Karein
$stmt = $conn->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();

if(!$tournament) {
    die("<div style='color:white; background:red; padding:20px;'>Match Not Found!</div>");
}

// 2. Check Karein ke User ne Join kiya hai ya nahi
$check = $conn->prepare("SELECT * FROM participants WHERE user_id = ? AND tournament_id = ?");
$check->bind_param("ii", $user_id, $tournament_id);
$check->execute();
$registration = $check->get_result()->fetch_assoc();

if(!$registration) {
    echo "<script>alert('You have not joined this match!'); window.location='dashboard.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ROOM DETAILS | PAK BATTLES</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --neon: #00f2ff; --bg: #080c14; --card: #121826; }
        body { background: var(--bg); color: white; font-family: 'Poppins', sans-serif; }
        .header { padding: 20px; border-bottom: 1px solid rgba(0,242,255,0.1); display: flex; align-items: center; }
        .header a { color: var(--neon); text-decoration: none; margin-right: 15px; }
        
        .room-card { background: var(--card); border-radius: 20px; padding: 25px; margin: 20px; border: 1px solid var(--neon); box-shadow: 0 0 20px rgba(0, 242, 255, 0.1); }
        .info-box { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 12px; margin-bottom: 15px; border-left: 4px solid var(--neon); }
        .info-label { font-size: 0.7rem; color: var(--neon); font-family: 'Orbitron'; display: block; }
        .info-value { font-size: 1.2rem; font-weight: bold; letter-spacing: 1px; }
        
        .status-badge { background: rgba(255, 193, 7, 0.1); color: #ffc107; padding: 10px; border-radius: 10px; font-size: 0.8rem; border: 1px solid #ffc107; margin-top: 10px; }
        .btn-home { background: var(--neon); color: black; font-weight: bold; border-radius: 10px; padding: 12px; width: 100%; text-decoration: none; display: block; text-align: center; margin-top: 20px; font-family: 'Orbitron'; }
    </style>
</head>
<body>

<div class="header">
    <a href="dashboard.php"><i class="fas fa-arrow-left"></i></a>
    <span style="font-family: 'Orbitron'; font-size: 0.9rem;">MATCH DETAILS</span>
</div>

<div class="container">
    <div class="room-card">
        <h4 class="mb-4 text-center" style="font-family: 'Orbitron';"><?php echo htmlspecialchars($tournament['title']); ?></h4>
        
        <div class="info-box">
            <span class="info-label">ROOM ID</span>
            <div class="info-value">
                <?php echo !empty($tournament['room_id']) ? $tournament['room_id'] : '--- WAITING ---'; ?>
            </div>
        </div>

        <div class="info-box">
            <span class="info-label">PASSWORD</span>
            <div class="info-value">
                <?php echo !empty($tournament['room_pass']) ? $tournament['room_pass'] : '--- WAITING ---'; ?>
            </div>
        </div>

        <div class="status-badge text-center">
            <i class="fas fa-clock me-1"></i> Details will be visible 15 mins before match starts.
        </div>

        <div class="mt-4 p-3 rounded" style="background: rgba(255,255,255,0.05);">
            <small class="text-muted d-block mb-2">REGISTERED TEAM NAMES:</small>
            <div style="font-size: 0.85rem;">
                1. <?php echo htmlspecialchars($registration['ign1']); ?><br>
                <?php if(!empty($registration['ign2'])) echo "2. ".htmlspecialchars($registration['ign2'])."<br>"; ?>
                <?php if(!empty($registration['ign3'])) echo "3. ".htmlspecialchars($registration['ign3'])."<br>"; ?>
                <?php if(!empty($registration['ign4'])) echo "4. ".htmlspecialchars($registration['ign4'])."<br>"; ?>
            </div>
        </div>

        <a href="dashboard.php" class="btn-home">BACK TO HOME</a>
    </div>
</div>

</body>
</html>