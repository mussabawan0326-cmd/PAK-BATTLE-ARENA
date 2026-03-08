<style>
    .bottom-nav {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(2, 6, 23, 0.85);
        backdrop-filter: blur(15px);
        display: flex;
        justify-content: space-around;
        padding: 12px 0;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
        z-index: 1000;
        box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.5);
    }

    .nav-item {
        text-decoration: none;
        text-align: center;
        color: #888;
        transition: 0.3s;
        flex: 1;
    }

    .nav-item i {
        font-size: 1.2rem;
        display: block;
        margin-bottom: 4px;
    }

    .nav-item span {
        font-size: 10px;
        text-transform: uppercase;
        font-weight: 600;
        display: block;
    }

    /* Active State Logic */
    .nav-item.active {
        color: #00f2ff;
        text-shadow: 0 0 15px rgba(0, 242, 255, 0.6);
    }

    .nav-item:hover {
        color: #00f2ff;
    }
</style>

<div class="bottom-nav">
    <a href="dashboard.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>

    <a href="referral.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'referral.php') ? 'active' : ''; ?>">
        <i class="fas fa-gift"></i>
        <span>Refer</span>
    </a>

    <a href="wallet.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'wallet.php') ? 'active' : ''; ?>">
        <i class="fas fa-wallet"></i>
        <span>Wallet</span>
    </a>

    <a href="history.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'history.php') ? 'active' : ''; ?>">
        <i class="fas fa-history"></i>
        <span>History</span>
    </a>

    <a href="profile.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>">
        <i class="fas fa-user"></i>
        <span>Profile</span>
    </a>
</div>