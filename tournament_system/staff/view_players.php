<?php
require_once "../config/config.php";
require_once "../includes/functions.php";

// Security: Ensure ONLY staff can access
if (!isset($_SESSION['staff_id'])) { 
    header("Location: staff_login.php"); 
    exit(); 
}

$staff_id = $_SESSION['staff_id'];
$t_id = isset($_GET['t_id']) ? intval($_GET['t_id']) : 0;

// Verify this match belongs to this staff
$verify = $conn->query("SELECT * FROM tournaments WHERE id = $t_id AND created_by = $staff_id");
if($verify->num_rows == 0){
    echo "<script>window.location='manage_matches.php';</script>";
    exit();
}

$tournament = $verify->fetch_assoc();

// Get all participants
$participants = $conn->query("
    SELECT p.*, u.name, u.email, u.ff_uid, u.ff_name 
    FROM participants p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.tournament_id = $t_id 
    ORDER BY p.position ASC, p.joined_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Players | PAK BATTLE ARENA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --staff-accent: #10b981; }
        body { background: #020617; color: white; font-family: 'Poppins', sans-serif; }
        .card { background: #1e293b; border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 15px; }
        .table { color: white; }
        .table-dark { --bs-table-bg: #0f172a; }
        .badge-winner { background: #fbbf24; color: #000; }
        .badge-joined { background: #3b82f6; }
    </style>
</head>
<body class="p-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="manage_matches.php" class="btn btn-outline-light btn-sm mb-2">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <h3><i class="fas fa-users" style="color: var(--staff-accent);"></i> Participants</h3>
                <p class="text-muted"><?php echo htmlspecialchars($tournament['title']); ?> - <?php echo $tournament['mode']; ?></p>
            </div>
            <div class="text-end">
                <div class="badge bg-primary fs-6"><?php echo $participants->num_rows; ?> Players Joined</div>
            </div>
        </div>

        <div class="card p-4">
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Player Name</th>
                            <th>FF UID</th>
                            <th>IGN</th>
                            <th>Position</th>
                            <th>Kills</th>
                            <th>Prize</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $count = 1;
                        while($p = $participants->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo $count++; ?></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo htmlspecialchars($p['ff_uid']); ?></td>
                            <td><?php echo htmlspecialchars($p['ign1']); ?></td>
                            <td>
                                <?php if($p['position']): ?>
                                    <span class="badge bg-warning text-dark">#<?php echo $p['position']; ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $p['kills']; ?></td>
                            <td>
                                <?php if($p['prize_money'] > 0): ?>
                                    <span class="text-success">Rs. <?php echo number_format($p['prize_money']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                if($p['status'] == 'winner') echo '<span class="badge badge-winner">Winner</span>';
                                elseif($p['status'] == 'disqualified') echo '<span class="badge bg-danger">DQ</span>';
                                else echo '<span class="badge badge-joined">Joined</span>';
                                ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if($participants->num_rows == 0): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted p-4">
                                <i class="fas fa-users fa-2x mb-2"></i><br>
                                No players have joined yet.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

