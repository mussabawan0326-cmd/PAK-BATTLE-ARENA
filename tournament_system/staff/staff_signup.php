<?php
require_once "../config/config.php";
$error = "";
$success = "";
if (isset($_POST['signup'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $stmt_check = $conn->prepare("SELECT id FROM staff WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt_insert = $conn->prepare("INSERT INTO staff (username, email, password) VALUES (?, ?, ?)");
            $stmt_insert->bind_param("sss", $username, $email, $hashed_password);
            if ($stmt_insert->execute()) {
                $_SESSION['signup_success'] = "Registration successful! Please login.";
                header("Location: staff_login.php");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Staff Signup | PAK BATTLE ARENA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --staff-accent: #10b981; }
        body { background: #020617; color: white; font-family: sans-serif; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .signup-box { background: #1e293b; padding: 30px; border-radius: 15px; width: 100%; max-width: 400px; border: 1px solid var(--staff-accent); box-shadow: 0 0 15px rgba(16, 185, 129, 0.2); }
        .form-control-glass { background: rgba(0, 0, 0, 0.3) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #fff !important; border-radius: 12px; padding: 14px; transition: 0.3s; }
        .form-control-glass:focus { border-color: var(--staff-accent) !important; box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important; }
        .btn-staff { background: var(--staff-accent); color: #fff; font-weight: bold; width: 100%; border: none; padding: 12px; border-radius: 8px; min-height: 48px; text-transform: uppercase; transition: transform 0.2s ease; }
        .btn-staff:active { transform: scale(0.97); }
        .error { color: #ff4d4d; font-size: 0.9rem; margin-bottom: 15px; text-align: center; border: 1px solid #ff4d4d; padding: 5px; border-radius: 5px; background: rgba(255, 77, 77, 0.1); }
        .success { color: #10b981; font-size: 0.9rem; margin-bottom: 15px; text-align: center; border: 1px solid #10b981; padding: 5px; border-radius: 5px; background: rgba(16, 185, 129, 0.1); }
        .login-link { text-align: center; margin-top: 15px; font-size: 0.9rem; }
        .login-link a { color: var(--staff-accent); text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<div class="signup-box">
    <h3 class="text-center mb-4" style="color:var(--staff-accent);">STAFF SIGNUP</h3>
    <?php if($error): ?> <div class="error"><?php echo $error; ?></div> <?php endif; ?>
    <?php if($success): ?> <div class="success"><?php echo $success; ?></div> <?php endif; ?>
    <form method="POST">
        <div class="mb-3"><label>Username</label><input type="text" name="username" class="form-control form-control-glass" required></div>
        <div class="mb-3"><label>Staff Email</label><input type="email" name="email" class="form-control form-control-glass" required></div>
        <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control form-control-glass" required></div>
        <div class="mb-3"><label>Confirm Password</label><input type="password" name="confirm_password" class="form-control form-control-glass" required></div>
        <button type="submit" name="signup" class="btn-staff">Register</button>
    </form>
    <div class="login-link">Already have an account? <a href="staff_login.php">Login</a></div>
</div>
</body>
</html>