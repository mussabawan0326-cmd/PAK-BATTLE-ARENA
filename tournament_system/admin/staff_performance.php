<?php
session_start();
require_once "../config/config.php";
require_once "../includes/functions.php";

if (!isset($_SESSION['is_admin_logged_in'])) { 
    header("Location: admin_login.php"); 
    exit(); 
}

$admin_id = $_SESSION['admin_id'];

// Success/Error Messages
$success = "";
$error = "";

// --- ADMIN OVERRIDE ROOM ID/PASSWORD ---
if(isset($_POST['admin_override_room'])){
    $t_id = intval($_POST['t_id']);
    $rid = mysqli_real_escape_string($conn, $_POST['room_id']);
    $rpass = mysqli_real_escape_string($conn, $_POST['room_pass']);
    
    $conn->query("UPDATE tournaments SET room_id = '$rid', room_pass = '$rpass', room_status = 1 WHERE id = $t_id");
    $success = "Room details overridden by Admin!";
}

// --- GET ALL STAFF WITH THEIR PERFORMANCE ---
// FIXED: Now correctly pulls profit data from match_profits table
$staff_list = $conn->query("
    SELECT 
        s.id,
        s.username,
        s.email,
        s.status,
        s.created_at,
        COUNT(DISTINCT t.id) as total_matches,
        COALESCE(SUM(mp.admin_profit), 0) as total_profit,
        COALESCE(SUM(mp.total_collection), 0) as total_collection
    FROM staff s
    LEFT JOIN tournaments t ON t.created_by = s.id AND t.status = 'completed'
    LEFT JOIN match_profits mp ON mp.tournament_id = t.id
    GROUP BY s.id
    ORDER BY total_profit DESC
");

// --- GET ALL TOURNAMENTS FOR ROOM OVERRIDE ---
$all_tournaments = $conn->query("
    SELECT t.*, s.username as staff_name 
    FROM tournaments t 
    LEFT JOIN staff s ON t.created_by = s.id 
    WHERE t.status = 'upcoming' 
    ORDER BY t.match_time ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Performance | PAK BATTLES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --primary-neon: #00f2ff;
            --secondary-neon: #7000ff;
            --bg-dark: #020617;
        }
        body {
            background-color: var(--bg-dark);
            color: #fff;
            font-family: 'Poppins', sans-serif;
        }
        .sidebar {
            width: 260px;
            height: 100vh;
            background: rgba(2, 6, 23, 0.95);
            position: fixed;
            left: 0;
            top: 0;
            border-right: 1px solid rgba(0, 242, 255, 0.1);
            padding: 20px;
        }
        .main-content {
            margin-left: 260px;
            padding: 30px;
        }
        .nav-link {
            color: #94a3b8;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 5px;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        .nav-link:hover, .nav-link.active {
            background: rgba(0, 242, 255, 0.1);
            color: var(--primary-neon);
        }
        .stat-card {
            background: rgba(30, 41, 59, 0.4);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .staff-card {
            background: #1e293b;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary-neon);
        }
        .profit-badge {
            background: linear-gradient(90deg, #10b981, #059669);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
        }
        .match-card-small {
            background: #0f172a;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="mb-5 px-3 text-center">
        <h4 style="font-family: 'Orbitron'; color: var(--primary-neon);">PAK BATTLES</h4>
        <span class="badge bg-primary">Admin Panel</span>
    </div>
    <nav>
        <a href="admin_dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
        <a href="tournaments.php" class="nav-link"><i class="fas fa-gamepad"></i> Manage Matches</a>
        <a href="staff_performance.php" class="nav-link active"><i class="fas fa-user-tie"></i> Staff Performance</a>
        <a href="users.php" class="nav-link"><i class="fas fa-users"></i> Users List</a>
        <a href="deposit.php" class="nav-link"><i class="fas fa-wallet"></i> Deposits</a>
        <a href="withdrawals.php" class="nav-link"><i class="fas fa-money-bill-transfer"></i> Withdrawals</a>
        <hr style="border-color: rgba(255,255,255,0.1)">
        <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 style="font-family: 'Orbitron'; color: var(--primary-neon);">
                <i class="fas fa-user-tie"></i> Staff Performance
            </h2>
            <p class="text-muted">Track staff match creation and profit generation</p>
        </div>
    </div>

    <?php if($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Staff Performance Cards -->
    <div class="row g-4 mb-5">
        <?php while($staff = $staff_list->fetch_assoc()): ?>
        <div class="col-md-6 col-lg-4">
            <div class="staff-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="mb-0 text-white">
                            <i class="fas fa-user-circle me-2" style="color: var(--primary-neon);"></i>
                            <?php echo htmlspecialchars($staff['username']); ?>
                        </h5>
                        <small class="text-muted"><?php echo htmlspecialchars($staff['email']); ?></small>
                    </div>
                    <span class="badge <?php echo $staff['status'] == 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                        <?php echo ucfirst($staff['status']); ?>
                    </span>
                </div>
                
                <div class="row text-center mb-3">
                    <div class="col-4">
                        <div class="text-muted small">Matches</div>
                        <div class="fw-bold text-white"><?php echo $staff['total_matches']; ?></div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted small">Collection</div>
                        <div class="fw-bold text-warning">Rs. <?php echo number_format($staff['total_collection']); ?></div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted small">Profit</div>
                        <div class="fw-bold text-success">Rs. <?php echo number_format($staff['total_profit']); ?></div>
                    </div>
                </div>
                
                <div class="text-center">
                    <span class="profit-badge">
                        <i class="fas fa-chart-line"></i> Generated Rs. <?php echo number_format($staff['total_profit']); ?> Profit
                    </span>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        
        <?php if($staff_list->num_rows == 0): ?>
        <div class="col-12">
            <div class="alert alert-info">No staff members found.</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Admin Override Room Section -->
    <h4 class="mb-4" style="font-family: 'Orbitron';">
        <i class="fas fa-edit text-warning"></i> Admin Override - Room ID/Password
    </h4>
    <p class="text-muted mb-4">If staff fails to update Room ID/Password, Admin can override here.</p>
    
    <div class="row">
        <?php while($t = $all_tournaments->fetch_assoc()): ?>
        <div class="col-md-6">
            <div class="match-card-small">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="mb-0 text-white"><?php echo htmlspecialchars($t['title']); ?></h6>
                        <small class="text-muted">
                            Created by: <span class="text-info"><?php echo $t['staff_name'] ? $t['staff_name'] : 'Admin'; ?></span>
                        </small>
                    </div>
                    <span class="badge bg-primary"><?php echo $t['mode']; ?></span>
                </div>
                
                <form method="POST" class="row g-2 mt-2">
                    <input type="hidden" name="t_id" value="<?php echo $t['id']; ?>">
                    <div class="col-5">
                        <input type="text" name="room_id" class="form-control form-control-sm" 
                               placeholder="Room ID" value="<?php echo htmlspecialchars($t['room_id'] ?? ''); ?>">
                    </div>
                    <div class="col-5">
                        <input type="text" name="room_pass" class="form-control form-control-sm" 
                               placeholder="Password" value="<?php echo htmlspecialchars($t['room_pass'] ?? ''); ?>">
                    </div>
                    <div class="col-2">
                        <button type="submit" name="admin_override_room" class="btn btn-warning btn-sm w-100">
                            <i class="fas fa-save"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endwhile; ?>
        
        <?php if($all_tournaments->num_rows == 0): ?>
        <div class="col-12">
            <div class="alert alert-info">No upcoming matches to manage.</div>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>

