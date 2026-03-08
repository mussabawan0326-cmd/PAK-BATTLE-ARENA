<?php
session_start();
ob_start();
require_once "../config/config.php";

if(isset($_SESSION['is_staff_logged_in'])){
    header("Location: staff_dashboard.php");
    exit();
}

$error = "";
$success_msg = "";

// Show success message after registration
if(isset($_SESSION['signup_success'])){
    $success_msg = $_SESSION['signup_success'];
    unset($_SESSION['signup_success']);
}

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM staff WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $staff = $result->fetch_assoc();
        
        if (password_verify($password, $staff['password'])) {
            $_SESSION['staff_id'] = $staff['id'];
            $_SESSION['staff_name'] = $staff['username'];
            $_SESSION['is_staff_logged_in'] = true;
            // FIXED: Set role for permission checks
            $_SESSION['role'] = 'staff';

            header("Location: staff_dashboard.php");
            exit();
        } else {
            $error = "Incorrect Password!";
        }
    } else {
        $error = "Staff access denied! Email not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Staff Login | PAK BATTLE ARENA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --staff-accent: #10b981; }
        body { background: #020617; color: white; font-family: sans-serif; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-box { background: #1e293b; padding: 30px; border-radius: 15px; width: 100%; max-width: 400px; border: 1px solid var(--staff-accent); box-shadow: 0 0 15px rgba(16, 185, 129, 0.2); }
        .form-control-glass { background: rgba(0, 0, 0, 0.3) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #fff !important; border-radius: 12px; padding: 14px; transition: 0.3s; }
        .form-control-glass:focus { border-color: var(--staff-accent) !important; box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important; }
        .btn-staff { background: var(--staff-accent); color: #fff; font-weight: bold; width: 100%; border: none; padding: 12px; border-radius: 8px; min-height: 48px; text-transform: uppercase; transition: transform 0.2s ease; }
        .btn-staff:active { transform: scale(0.97); }
        .error { color: #ff4d4d; font-size: 0.9rem; margin-bottom: 15px; text-align: center; border: 1px solid #ff4d4d; padding: 5px; border-radius: 5px; background: rgba(255, 77, 77, 0.1); }
    </style>
</head>
<body>

<div class="login-box">
    <h3 class="text-center mb-4" style="color:var(--staff-accent);">STAFF PANEL</h3>
    <?php if($success_msg): ?>
    <div class="success" style="color: #10b981; font-size: 0.9rem; margin-bottom: 15px; text-align: center; border: 1px solid #10b981; padding: 5px; border-radius: 5px; background: rgba(16, 185, 129, 0.1);"><?php echo $success_msg; ?></div>
    <?php endif; ?>
    <?php if($error): ?> <div class="error"><?php echo $error; ?></div> <?php endif; ?>
    
    <form method="POST">
        <div class="mb-3">
            <label>Staff Email</label>
            <input type="email" name="email" class="form-control form-control-glass" required placeholder="staff@example.com">
        </div>
        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control form-control-glass" required placeholder="••••••••">
        </div>
        <button type="submit" name="login" class="btn-staff">Login</button>
    </form>
</div>

</body>
</html>