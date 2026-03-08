<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();

require_once "../config/config.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check - Only Admin
if (!isset($_SESSION['is_admin_logged_in']) || $_SESSION['is_admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$success = "";
$error = "";

// Handle Add Staff Form
if(isset($_POST['add_staff'])) {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if(empty($username) || strlen($username) < 3) {
        $error = "Username must be at least 3 characters.";
    } elseif(!validate_email($email)) {
        $error = "Please enter a valid email address.";
    } elseif(!validate_phone($phone)) {
        $error = "Phone number must be 11 digits starting with 03.";
    } elseif(strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists in users
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $check_email->store_result();
        
        // Check if email exists in staff
        $check_staff_email = $conn->prepare("SELECT id FROM staff WHERE email = ?");
        $check_staff_email->bind_param("s", $email);
        $check_staff_email->execute();
        $check_staff_email->store_result();
        
        if($check_email->num_rows > 0 || $check_staff_email->num_rows > 0) {
            $error = "This email is already registered.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert into staff table
            $stmt = $conn->prepare("INSERT INTO staff (username, email, phone, password, status) VALUES (?, ?, ?, ?, 'active')");
            $stmt->bind_param("ssss", $username, $email, $phone, $hashed_password);
            
            if($stmt->execute()) {
                $success = "Staff member added successfully!";
            } else {
                $error = "Error adding staff. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Staff | PAK BATTLES</title>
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
        .form-card {
            background: rgba(30, 41, 59, 0.4);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            max-width: 600px;
        }
        .form-control {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            border-radius: 10px;
            padding: 12px;
        }
        .form-control:focus {
            background: rgba(0, 0, 0, 0.4);
            border-color: var(--primary-neon);
            box-shadow: 0 0 10px rgba(0, 242, 255, 0.2);
            color: white;
        }
        .form-label {
            color: #94a3b8;
            font-size: 0.85rem;
            margin-bottom: 8px;
        }
        .btn-add {
            background: linear-gradient(90deg, var(--primary-neon), #0072ff);
            color: #000;
            padding: 14px 30px;
            font-weight: bold;
            border-radius: 12px;
            border: none;
            text-transform: uppercase;
            font-family: 'Orbitron', sans-serif;
            transition: 0.3s;
        }
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0, 242, 255, 0.4);
        }
        .toggle-password {
            cursor: pointer;
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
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
        <a href="staff_performance.php" class="nav-link"><i class="fas fa-user-tie"></i> Staff Performance</a>
        <a href="add_staff.php" class="nav-link active"><i class="fas fa-user-plus"></i> Add Staff</a>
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
                <i class="fas fa-user-plus"></i> Add New Staff
            </h2>
            <p class="text-muted">Create a new staff member account</p>
        </div>
    </div>

    <?php if($success): ?>
    <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.2); border: 1px solid #10b981; color: #10b981;">
        <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if($error): ?>
    <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #ef4444;">
        <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter username" required minlength="3">
            </div>
            
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="staff@example.com" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" placeholder="03XXXXXXXXX" required pattern="03[0-9]{9}">
            </div>
            
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="position-relative">
                    <input type="password" name="password" id="password" class="form-control" placeholder="At least 6 characters" required minlength="6">
                    <i class="fas fa-eye toggle-password" onclick="togglePassword('password')"></i>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Confirm Password</label>
                <div class="position-relative">
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm password" required>
                    <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                </div>
            </div>
            
            <button type="submit" name="add_staff" class="btn-add w-100">
                <i class="fas fa-plus-circle me-2"></i> Add Staff Member
            </button>
        </form>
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
</script>

</body>
</html>

