<?php
/**
 * PAK BATTLE ARENA - Admin Change Password
 * Secure password change with current password verification
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();

require_once "../config/config.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check - Admin Only
if (!isset($_SESSION['is_admin_logged_in']) || $_SESSION['is_admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'] ?? 0;
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

$error = "";
$success = "";

if (isset($_POST['change_password'])) {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $error = "Security error. Please refresh the page.";
    } else {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Validation
        if (empty($current_password)) {
            $error = "Please enter your current password.";
        } elseif (empty($new_password)) {
            $error = "Please enter a new password.";
        } elseif (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } else {
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM admins WHERE id = ?");
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $admin = $result->fetch_assoc();

                if (password_verify($current_password, $admin['password'])) {
                    // Current password is correct - update to new password
                    $new_hash = password_hash($new_password, PASSWORD_BCRYPT);

                    $update_stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $new_hash, $admin_id);

                    if ($update_stmt->execute()) {
                        $success = "Password changed successfully!";
                        
                        // Log the password change
                        $log_stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, details, ip_address) VALUES (?, 'password_change', 'Admin changed password', ?)");
                        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                        $log_stmt->bind_param("is", $admin_id, $ip);
                        $log_stmt->execute();
                    } else {
                        $error = "Error updating password. Please try again.";
                    }
                } else {
                    $error = "Current password is incorrect.";
                }
            } else {
                $error = "Admin account not found.";
            }
        }
    }
}

// Generate CSRF token
$csrf_token = csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | PAK BATTLE ARENA</title>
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-dark);
            background-image: radial-gradient(circle at 10% 20%, rgba(112, 0, 255, 0.1) 0%, transparent 20%);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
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
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .password-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            border: 1px solid rgba(0, 242, 255, 0.2);
            width: 100%;
            max-width: 450px;
            position: relative;
            overflow: hidden;
        }

        .password-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-neon), var(--secondary-neon));
        }

        .card-title {
            font-family: 'Orbitron', sans-serif;
            color: var(--primary-neon);
            text-align: center;
            font-size: 1.5rem;
            margin-bottom: 10px;
            text-shadow: 0 0 20px rgba(0, 242, 255, 0.5);
        }

        .card-subtitle {
            text-align: center;
            color: #64748b;
            margin-bottom: 30px;
            font-size: 0.9rem;
        }

        .form-label {
            font-size: 0.75rem;
            color: #94a3b8;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: var(--primary-neon);
            box-shadow: 0 0 20px rgba(0, 242, 255, 0.2);
            outline: none;
        }

        .form-control::placeholder {
            color: #475569;
        }

        .password-wrapper {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: var(--primary-neon);
        }

        .btn-change {
            background: linear-gradient(135deg, var(--primary-neon), #0072ff);
            color: #000;
            width: 100%;
            padding: 16px;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            font-family: 'Orbitron', sans-serif;
            text-transform: uppercase;
            letter-spacing: 2px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-change:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 242, 255, 0.4);
        }

        .btn-change:active {
            transform: scale(0.98);
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #64748b;
            text-decoration: none;
            margin-bottom: 20px;
            transition: color 0.3s ease;
        }

        .btn-back:hover {
            color: var(--primary-neon);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #22c55e;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.9rem;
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

        .admin-profile {
            background: rgba(255, 255, 255, 0.05);
            padding: 8px 20px;
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .password-strength {
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
            margin-top: -15px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { width: 33%; background: #ef4444; }
        .strength-medium { width: 66%; background: #eab308; }
        .strength-strong { width: 100%; background: #22c55e; }

        .info-box {
            background: rgba(0, 242, 255, 0.05);
            border: 1px solid rgba(0, 242, 255, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .info-box p {
            color: #94a3b8;
            font-size: 0.85rem;
            margin: 0;
        }

        .info-box i {
            color: var(--primary-neon);
            margin-right: 8px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="mb-5 px-3 text-center">
        <h4 style="font-family: 'Orbitron'; color: var(--primary-neon);">PAK BATTLES</h4>
        <span class="badge bg-primary">Admin Pro</span>
    </div>
    
    <nav>
        <a href="admin_dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
        <a href="tournaments.php" class="nav-link"><i class="fas fa-gamepad"></i> Manage Matches</a>
        <a href="users.php" class="nav-link"><i class="fas fa-users"></i> Users List</a>
        <a href="deposit.php" class="nav-link"><i class="fas fa-wallet"></i> Deposit Requests</a>
        <a href="withdrawals.php" class="nav-link"><i class="fas fa-money-bill-transfer"></i> Withdrawals</a>
        <a href="transactions.php" class="nav-link"><i class="fas fa-receipt"></i> Transactions</a>
        <a href="staff_performance.php" class="nav-link"><i class="fas fa-user-tie"></i> Staff Performance</a>
        <a href="add_staff.php" class="nav-link"><i class="fas fa-user-plus"></i> Add Staff</a>
        <hr style="border-color: rgba(255,255,255,0.1)">
        <a href="change_password.php" class="nav-link active" style="background: rgba(0, 242, 255, 0.1); color: var(--primary-neon);">
            <i class="fas fa-key"></i> Change Password
        </a>
        <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div style="width: 100%; max-width: 800px;">
        <a href="admin_dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>

        <div class="password-card">
            <div class="card-title">
                <i class="fas fa-shield-alt"></i> CHANGE PASSWORD
            </div>
            <div class="card-subtitle">Secure your admin account</div>

            <?php if ($error): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <div class="info-box">
                <p><i class="fas fa-info-circle"></i> Password must be at least 6 characters long. Use a combination of letters and numbers for better security.</p>
            </div>

            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="mb-3">
                    <label class="form-label">Current Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="current_password" id="current_password" class="form-control" placeholder="Enter current password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('current_password')"></i>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Enter new password" required minlength="6" oninput="checkStrength()">
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('new_password')"></i>
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="strength-bar"></div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Confirm New Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm new password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirm_password')"></i>
                    </div>
                </div>

                <button type="submit" name="change_password" class="btn-change">
                    <i class="fas fa-lock me-2"></i> UPDATE PASSWORD
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function togglePassword(inputId) {
    var input = document.getElementById(inputId);
    var icon = input.nextElementSibling;
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

function checkStrength() {
    var password = document.getElementById('new_password').value;
    var strengthBar = document.getElementById('strength-bar');
    
    // Remove all strength classes
    strengthBar.classList.remove('strength-weak', 'strength-medium', 'strength-strong');
    
    if (password.length === 0) {
        strengthBar.style.width = '0';
        return;
    }
    
    if (password.length < 6) {
        strengthBar.classList.add('strength-weak');
    } else if (password.length >= 6 && password.length < 10) {
        strengthBar.classList.add('strength-medium');
    } else {
        // Check for numbers and mixed case
        var hasNumber = /\d/.test(password);
        var hasLetter = /[a-zA-Z]/.test(password);
        
        if (hasNumber && hasLetter) {
            strengthBar.classList.add('strength-strong');
        } else {
            strengthBar.classList.add('strength-medium');
        }
    }
}

// Show success message as SweetAlert
<?php if ($success): ?>
    Swal.fire({
        icon: 'success',
        title: 'Password Changed!',
        text: 'Your password has been updated successfully.',
        background: '#111a2e',
        color: '#fff',
        confirmButtonColor: '#00f2ff',
        confirmButtonText: 'OK'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'admin_dashboard.php';
        }
    });
<?php endif; ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

