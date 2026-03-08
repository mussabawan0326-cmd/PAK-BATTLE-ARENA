<?php
// 1. Error Reporting (Helpful for development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 2. Start Session & Database Connection
require_once "../config/config.php"; 
require_once "../includes/functions.php"; 

// 3. Check if Staff is logged in (Secure the page)
if (!isset($_SESSION['staff_id'])) {
    header("Location: staff_login.php");
    exit();
}

// 4. Correct Paths for Header
require_once "../includes/layout/header.php"; 

// 5. Fetch Statistics
$active_matches = $conn->query("SELECT COUNT(*) as total FROM tournaments WHERE status='upcoming'")->fetch_assoc()['total'] ?? 0;
$pending_results = $conn->query("SELECT COUNT(*) as total FROM tournaments WHERE status='ongoing'")->fetch_assoc()['total'] ?? 0; // Adjust status name if needed
?>

<style>
    :root {
        --card-bg: #1e293b;
        --staff-accent: #10b981;
        --orbitron: 'Orbitron', sans-serif;
    }

    body {
        background-color: #0f172a;
        color: #f8fafc;
    }

    .stat-card {
        background: var(--card-bg);
        border-radius: 15px;
        padding: 25px;
        border-left: 4px solid var(--staff-accent);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-top: 1px solid rgba(255,255,255,0.05);
    }
    .stat-card:hover { 
        transform: translateY(-5px); 
        box-shadow: 0 10px 20px rgba(0,0,0,0.3);
    }
    .stat-value { font-size: 2.5rem; font-weight: 700; font-family: var(--orbitron); color: #fff; }
    .stat-label { color: #94a3b8; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; }
    
    .btn-action {
        background: linear-gradient(90deg, var(--staff-accent), #059669);
        color: #fff;
        border: none;
        border-radius: 12px;
        padding: 20px;
        font-family: var(--orbitron);
        font-size: 1rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: 0.3s;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
    }
    .btn-action:hover {
        box-shadow: 0 0 25px rgba(16, 185, 129, 0.4);
        transform: translateY(-3px);
        color: #fff;
    }
    .btn-orange {
        background: linear-gradient(90deg, #f97316, #ea580c) !important;
    }
    .btn-orange:hover {
        box-shadow: 0 0 25px rgba(249, 115, 22, 0.4) !important;
    }
</style>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 style="font-family: 'Orbitron'; color: var(--staff-accent);">CONTROL CENTER</h2>
            <p class="text-muted">Logged in as: <strong><?php echo htmlspecialchars($_SESSION['staff_username'] ?? 'Staff Member'); ?></strong></p>
        </div>
        <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="stat-card">
                <div class="stat-value"><?php echo $active_matches; ?></div>
                <div class="stat-label">Upcoming Matches</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="stat-card" style="border-left-color: #f97316;">
                <div class="stat-value"><?php echo $pending_results; ?></div>
                <div class="stat-label">Matches Ongoing</div>
            </div>
        </div>
    </div>

    <div class="mt-5">
        <h4 style="font-family: 'Orbitron'; margin-bottom: 20px;">QUICK ACTIONS</h4>
        <div class="row g-4">
            <div class="col-md-6">
                <a href="manage_matches.php" class="btn-action">
                    <i class="fas fa-plus-circle me-3 fa-lg"></i> Create/Manage Matches
                </a>
            </div>
            <div class="col-md-6">
                <a href="manage_matches.php#active-matches" class="btn-action btn-orange">
                    <i class="fas fa-trophy me-3 fa-lg"></i> Update Room ID & Results
                </a>
            </div>
        </div>
    </div>
</div>



<?php 
// 6. Correct Path for Footer
require_once "../includes/layout/footer.php"; 
?>