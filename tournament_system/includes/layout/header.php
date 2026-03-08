<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="description" content="PAK BATTLE ARENA - Mobile Gaming Tournament Platform">
    <meta name="theme-color" content="#00f2ff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PAK BATTLES">
    
    <title>PAK BATTLE ARENA</title>
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="/tournament_system/manifest.json">
    <link rel="apple-touch-icon" href="/tournament_system/assets/uploads/banners/1772847477_logo.png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="/tournament_system/assets/css/style.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600&display=swap');
        body { background-color: #0d0d0d; color: white; font-family: 'Poppins', sans-serif; }
        .navbar { background-color: #1a1a1a; border-bottom: 2px solid #00f2ff; padding: 12px 0; }
        .nav-link { color: #ffffff !important; transition: 0.3s; margin-right: 12px; font-weight: 500; font-size: 0.9rem; }
        .nav-link:hover { color: #00f2ff !important; }
        .brand-text { font-family: 'Orbitron', sans-serif; font-weight: bold; color: #00f2ff !important; letter-spacing: 2px; }
        .user-tag { font-size: 0.7rem; padding: 2px 8px; border-radius: 5px; margin-left: 10px; text-transform: uppercase; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark mb-4 sticky-top shadow">
    <div class="container">
        <a class="navbar-brand brand-text" href="/tournament_system/index.php">PAK BATTLE ARENA</a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <div class="navbar-nav ms-auto align-items-center">
                
                <?php 
                // --- STRICT ROLE CHECKING ---
                
                if(isset($_SESSION['staff_id'])): 
                    // STAFF LOGGED IN: Show ONLY staff features and skip the rest ?>
                    <span class="badge bg-success user-tag">Staff</span>
                    <a class="nav-link" href="/tournament_system/staff/staff_dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
                    <a class="nav-link" href="/tournament_system/staff/manage_matches.php"><i class="fas fa-gamepad"></i> Matches</a>

                <?php elseif(isset($_SESSION['admin_id'])): 
                    // ADMIN LOGGED IN: Only if NOT staff ?>
                    <span class="badge bg-danger user-tag">Admin</span>
                    <a class="nav-link" href="/tournament_system/admin/admin_dashboard.php"><i class="fas fa-chart-line"></i> Stats</a>
                    <a class="nav-link" href="/tournament_system/admin/users.php"><i class="fas fa-users-cog"></i> Users</a>
                    <a class="nav-link" href="/tournament_system/admin/withdrawals.php"><i class="fas fa-money-bill-wave"></i> Payments</a>

                <?php elseif(isset($_SESSION['user_id'])): 
                    // PLAYER LOGGED IN: Only if NOT staff and NOT admin ?>
                    <span class="badge bg-primary user-tag">Player</span>
                    <a class="nav-link" href="/tournament_system/user/matches.php"><i class="fas fa-play"></i> Join Match</a>
                    <a class="nav-link" href="/tournament_system/user/wallet.php"><i class="fas fa-wallet"></i> Wallet</a>
                    <a class="nav-link" href="/tournament_system/user/history.php"><i class="fas fa-history"></i> My History</a>

                <?php else: 
                    // GUEST VIEW ?>
                    <a class="nav-link" href="/tournament_system/auth/login.php">Login</a>
                    <a class="nav-link btn btn-outline-info btn-sm text-info" href="/tournament_system/auth/signup.php">Register</a>
                <?php endif; ?>

                <?php if(isset($_SESSION['user_id']) || isset($_SESSION['staff_id']) || isset($_SESSION['admin_id'])): ?>
                    <a class="nav-link text-danger ms-lg-3" href="/tournament_system/logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>

<div class="container">

