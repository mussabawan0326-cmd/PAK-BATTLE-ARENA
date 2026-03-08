<?php
/**
 * PAK BATTLES ARENA - Footer & Navigation
 * FIX: Only show user navigation for players in /user/ directory
 */

// Check if user is logged in as player AND is in the /user/ directory
$isPlayerInUserDir = isset($_SESSION['user_id']) && strpos($_SERVER['REQUEST_URI'], '/user/') !== false;
?>
<style>
    .bottom-nav {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(8, 8, 12, 0.98); /* Dark glass effect */
        backdrop-filter: blur(15px);
        display: flex;
        justify-content: space-around;
        padding: 12px 0;
        padding-bottom: env(safe-area-inset-bottom, 12px); /* Mobile safe area */
        border-top: 1px solid rgba(0, 242, 255, 0.2); /* Neon cyan border */
        z-index: 9999;
        box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.5);
    }

    .bottom-nav a {
        text-decoration: none;
        text-align: center;
        color: #888;
        transition: 0.3s;
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .bottom-nav a i {
        font-size: 1.2rem;
        margin-bottom: 4px;
    }

    .bottom-nav a span {
        font-size: 10px;
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    /* Active State for Current Page */
    .bottom-nav a.active {
        color: #00f2ff; /* Neon Cyan */
        text-shadow: 0 0 15px rgba(0, 242, 255, 0.6);
    }

    .bottom-nav a:hover {
        color: #00f2ff;
    }
</style>

<?php if($isPlayerInUserDir): ?>
<div class="bottom-nav">
    <a href="dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>

    <a href="referral.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'referral.php') ? 'active' : ''; ?>">
        <i class="fas fa-gift"></i>
        <span>Refer</span>
    </a>

    <a href="wallet.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'wallet.php') ? 'active' : ''; ?>">
        <i class="fas fa-wallet"></i>
        <span>Wallet</span>
    </a>

    <a href="history.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'history.php') ? 'active' : ''; ?>">
        <i class="fas fa-history"></i>
        <span>History</span>
    </a>

    <a href="profile.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>">
        <i class="fas fa-user"></i>
        <span>Profile</span>
    </a>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- PWA Service Worker Registration -->
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function() {
    navigator.serviceWorker.register('/tournament_system/sw.js').then(function(registration) {
      console.log('PAK BATTLE ARENA ServiceWorker registration successful with scope: ', registration.scope);
    }, function(err) {
      console.log('ServiceWorker registration failed: ', err);
    });
  });
}
</script>

<script>
/**
 * Payment Details Modal Function
 * Used in history.php to show transaction details
 */
function showPaymentDetails(type, amount, method, date, status, details) {
    // Guard: ensure bootstrap is available
    if (typeof bootstrap === 'undefined') {
        console.error('Bootstrap JS not loaded; cannot show modal.');
        return;
    }

    // Normalize inputs for consistent UI + badge logic
    const safeStatus = (status ?? '').toString().trim().toLowerCase();
    const safeType = (type ?? '').toString();
    const safeAmount = (amount ?? '').toString();
    const safeMethod = (method ?? '').toString();
    const safeDate = (date ?? '').toString();
    const safeDetails = (details ?? '').toString();

    // Fill Modal Data
    const modalType = document.getElementById('modal-type');
    const modalAmount = document.getElementById('modal-amount');
    const modalMethod = document.getElementById('modal-method');
    const modalDate = document.getElementById('modal-date');
    const modalStatus = document.getElementById('modal-status');
    const modalDetails = document.getElementById('modal-details');

    if (modalType) modalType.textContent = safeType;
    if (modalAmount) modalAmount.textContent = 'PKR ' + safeAmount;
    if (modalMethod) modalMethod.textContent = safeMethod;
    if (modalDate) modalDate.textContent = safeDate;

    if (modalStatus) {
        modalStatus.textContent = safeStatus ? safeStatus.toUpperCase() : 'N/A';
        const ok = (safeStatus === 'approved' || safeStatus === 'completed' || safeStatus === 'success');
        const bad = (safeStatus === 'rejected' || safeStatus === 'failed' || safeStatus === 'cancelled' || safeStatus === 'canceled');
        modalStatus.className = 'badge ' + (ok ? 'bg-success' : (bad ? 'bg-danger' : 'bg-warning'));
    }

    if (modalDetails) modalDetails.textContent = safeDetails || 'No additional information';

    // Always reuse existing instance (prevents multi-instances bug on repeated clicks)
    const paymentModalEl = document.getElementById('paymentModal');
    if (paymentModalEl) {
        const myModal = bootstrap.Modal.getOrCreateInstance(paymentModalEl, {
            backdrop: true,
            focus: true,
            keyboard: true
        });
        myModal.show();
    }
}
</script>

</body>
</html>
