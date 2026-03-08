<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start(); 

require_once "../config/config.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check
if (!isset($_SESSION['is_admin_logged_in']) || $_SESSION['is_admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Run auto cleanup on login (once per day)
$cleanup_result = run_cleanup_on_login();

// --- Fetch Stats ---
$total_users = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
$total_tournaments = $conn->query("SELECT COUNT(*) as total FROM tournaments")->fetch_assoc()['total'];
$active_matches = $conn->query("SELECT COUNT(*) as total FROM tournaments WHERE status='upcoming'")->fetch_assoc()['total'];

$d_q = $conn->query("SELECT SUM(amount) as total FROM deposits WHERE status='approved'")->fetch_assoc()['total'];
$total_deposits = $d_q ? $d_q : 0;

$w_q = $conn->query("SELECT SUM(amount) as total FROM withdrawals WHERE status='approved'")->fetch_assoc()['total'];
$total_withdraw = $w_q ? $w_q : 0;

// FIXED: Get actual profit from match_profits table instead of wrong calculation
$profit_stats = get_profit_stats();
$actual_profit = $profit_stats['all_time']['profit'];

// Also get the old calculation for comparison (optional - can be removed)
// $old_profit = $total_deposits - $total_withdraw; // This was WRONG!
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | PAK BATTLES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-neon: #00f2ff;
            --secondary-neon: #7000ff;
            --bg-dark: #020617;
            --card-bg: rgba(30, 41, 59, 0.4);
            --sidebar-width: 260px;
        }

        body {
            background-color: var(--bg-dark);
            background-image: radial-gradient(circle at 10% 20%, rgba(112, 0, 255, 0.1) 0%, transparent 20%);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
        }

        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: rgba(2, 6, 23, 0.95);
            backdrop-filter: blur(10px);
            position: fixed;
            left: 0;
            top: 0;
            border-right: 1px solid rgba(0, 242, 255, 0.1);
            padding: 20px;
            z-index: 1000;
        }

        .main-content {
            margin-left: var(--sidebar-width);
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
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            overflow: hidden;
            height: 100%;
            transition: transform 0.3s ease;
        }

        .stat-card:hover { transform: translateY(-5px); }

        .stat-card::before {
            content: "";
            position: absolute;
            top: 0; left: 0; width: 4px; height: 100%;
            background: var(--primary-neon);
        }

        .icon-box {
            width: 50px;
            height: 50px;
            background: rgba(0, 242, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-neon);
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 1px;
        }

        .stat-value {
            font-size: 1.75rem;
            font-weight: 800;
            font-family: 'Orbitron', sans-serif;
            margin: 5px 0;
        }

        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .admin-profile {
            background: rgba(255, 255, 255, 0.05);
            padding: 8px 20px;
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-control {
            border: none;
            padding: 14px;
            font-weight: 700;
            border-radius: 12px;
            transition: transform 0.2s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-height: 52px;
            font-family: 'Orbitron', sans-serif;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .btn-control:hover { transform: translateY(-3px); opacity: 0.9; }
        .btn-control:active { transform: scale(0.97); }
    </style>
</head>
<body>

<?php if(isset($_SESSION['login_success'])): ?>
<script>
    Swal.fire({
        icon: 'success',
        title: 'Welcome Back!',
        text: 'Login Successful',
        background: '#111a2e',
        color: '#fff',
        confirmButtonColor: '#00f2ff',
        timer: 3000
    });
</script>
<?php unset($_SESSION['login_success']); endif; ?>

<div class="sidebar">
    <div class="mb-5 px-3 text-center">
        <h4 style="font-family: 'Orbitron'; color: var(--primary-neon);">PAK BATTLES</h4>
        <span class="badge bg-primary">Admin Pro</span>
    </div>
    
    <nav>
        <a href="admin_dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a>
        <a href="tournaments.php" class="nav-link"><i class="fas fa-gamepad"></i> Manage Matches</a>
        <a href="users.php" class="nav-link"><i class="fas fa-users"></i> Users List</a>
        <a href="deposit.php" class="nav-link"><i class="fas fa-wallet"></i> Deposit Requests</a>
        <a href="withdrawals.php" class="nav-link"><i class="fas fa-money-bill-transfer"></i> Withdrawals</a>
        <a href="transactions.php" class="nav-link"><i class="fas fa-receipt"></i> Transactions</a>
        <a href="staff_performance.php" class="nav-link"><i class="fas fa-user-tie"></i> Staff Performance</a>
        <a href="add_staff.php" class="nav-link"><i class="fas fa-user-plus"></i> Add Staff</a>
        <hr style="border-color: rgba(255,255,255,0.1)">
        <a href="change_password.php" class="nav-link"><i class="fas fa-key"></i> Change Password</a>
        <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="header-bar">
        <div>
            <h2 class="fw-bold m-0 text-uppercase" style="font-family: 'Orbitron'; letter-spacing: 2px;">System Overview</h2>
            <p class="text-muted small">Welcome back, Chief!</p>
        </div>
        <div class="admin-profile">
            <i class="fas fa-user-shield text-primary"></i>
            <span><?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></span>
        </div>
    </div>

    <div class="row g-4 text-start">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="icon-box"><i class="fas fa-user-group"></i></div>
                <div class="stat-label">TOTAL WARRIORS</div>
                <div class="stat-value"><?php echo number_format($total_users); ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card" style="--primary-neon: var(--secondary-neon);">
                <div class="icon-box" style="color: var(--secondary-neon); background: rgba(112,0,255,0.1);"><i class="fas fa-trophy"></i></div>
                <div class="stat-label">TOTAL MATCHES</div>
                <div class="stat-value"><?php echo $total_tournaments; ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card" style="--primary-neon: #eab308;">
                <div class="icon-box" style="color: #eab308; background: rgba(234,179,8,0.1);"><i class="fas fa-clock"></i></div>
                <div class="stat-label">ACTIVE MISSIONS</div>
                <div class="stat-value"><?php echo $active_matches; ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card" style="--primary-neon: #10b981;">
                <div class="icon-box" style="color: #10b981; background: rgba(16,185,129,0.1);"><i class="fas fa-sack-dollar"></i></div>
                <div class="stat-label">NET PROFIT</div>
                <div class="stat-value text-success">Rs. <?php echo number_format($actual_profit); ?></div>
            </div>
        </div>
    </div>

    <div class="mt-5 text-start">
        <h5 class="fw-bold mb-4" style="letter-spacing: 2px; color: #64748b;">QUICK ACTIONS</h5>
        <div class="row g-3">
            <div class="col-md-3">
                <a href="tournaments.php" class="btn-control btn-primary text-white">
                    <i class="fas fa-folder-plus me-2"></i> NEW MATCH
                </a>
            </div>
            <div class="col-md-3">
                <a href="users.php" class="btn-control btn-warning text-dark">
                    <i class="fas fa-users-gear me-2"></i> USER SETTINGS
                </a>
            </div>
            <div class="col-md-3">
                <a href="deposit.php" class="btn-control btn-success text-white">
                    <i class="fas fa-check-double me-2"></i> PENDING PAYMENTS
                </a>
            </div>
            <div class="col-md-3">
                <a href="withdrawals.php" class="btn-control btn-danger text-white">
                    <i class="fas fa-money-check-dollar me-2"></i> PAYOUTS
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>