<?php
session_start();
require_once "../config/config.php";
require_once "../includes/functions.php";

if (!isset($_SESSION['is_admin_logged_in'])) { header("Location: admin_login.php"); exit(); }

$t_id = isset($_GET['t_id']) ? intval($_GET['t_id']) : 0;

// Tournament details fetch karein
$t_res = $conn->query("SELECT title, mode FROM tournaments WHERE id = $t_id");
$tournament = $t_res->fetch_assoc();

if(!$tournament) { die("Tournament not found!"); }

// Joined players fetch karein
// Note: Hum users table se join kar rahe hain taaki asli naam aur phone mil sake
$sql = "SELECT p.*, u.name as real_name, u.phone, u.email 
        FROM participants p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.tournament_id = $t_id";
$players = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Players List | <?php echo $tournament['title']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background: #050b18; color: white; font-family: 'Poppins', sans-serif; padding: 20px; }
        .card { background: #111a2e; border: 1px solid rgba(0, 242, 255, 0.1); border-radius: 15px; }
        .table { color: white; border-color: rgba(255,255,255,0.1); }
        .table thead { background: #1b263b; color: #00f2ff; }
        .ign-badge { background: rgba(0, 242, 255, 0.1); color: #00f2ff; padding: 2px 8px; border-radius: 4px; font-size: 0.8rem; margin-right: 5px; }
    </style>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="tournaments.php" class="btn btn-outline-info btn-sm mb-2"><i class="fas fa-arrow-left"></i> Back</a>
            <h2 class="text-info"><?php echo $tournament['title']; ?></h2>
            <span class="badge bg-danger text-uppercase"><?php echo $tournament['mode']; ?> MODE</span>
        </div>
        <button onclick="window.print()" class="btn btn-success"><i class="fas fa-print"></i> Print List</button>
    </div>

    <div class="card p-4 shadow-lg">
        <h5 class="mb-4"><i class="fas fa-users text-warning"></i> Registered Players (<?php echo $players->num_rows; ?>)</h5>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User Name</th>
                        <th>WhatsApp / Email</th>
                        <th>In-Game Names (IGNs)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $i = 1;
                    if($players->num_rows > 0):
                        while($p = $players->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td>
                            <b><?php echo $p['real_name']; ?></b><br>
                        </td>
                        <td>
                            <small><?php echo $p['phone']; ?></small><br>
                            <small class="text-muted"><?php echo $p['email']; ?></small>
                        </td>
                        <td>
                            <span class="ign-badge">1. <?php echo htmlspecialchars($p['ign1']); ?></span>
                            <?php if(!empty($p['ign2'])): ?><span class="ign-badge">2. <?php echo htmlspecialchars($p['ign2']); ?></span><?php endif; ?>
                            <?php if(!empty($p['ign3'])): ?><span class="ign-badge">3. <?php echo htmlspecialchars($p['ign3']); ?></span><?php endif; ?>
                            <?php if(!empty($p['ign4'])): ?><span class="ign-badge">4. <?php echo htmlspecialchars($p['ign4']); ?></span><?php endif; ?>
                        </td>
                        <td><span class="badge bg-success"><?php echo $p['status']; ?></span></td>
                    </tr>
                    <?php 
                        endwhile; 
                    else:
                    ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted p-5">No players joined yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>