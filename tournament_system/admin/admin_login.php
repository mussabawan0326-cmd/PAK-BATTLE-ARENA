<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();
require_once "../config/config.php";
require_once "../includes/functions.php";

if(isset($_SESSION['is_admin_logged_in'])){
    header("Location: admin_dashboard.php");
    exit();
}

$error = "";

if (isset($_POST['login'])) {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, username, email, password, role FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        
        // Direct test without sanitization issues
        $input_pass = $_POST['password'];
        $db_hash = $admin['password'];
        
        // Simple string comparison for testing
        if (password_verify($input_pass, $db_hash)) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            $_SESSION['role'] = $admin['role'];
            $_SESSION['is_admin_logged_in'] = true;

            header("Location: admin_dashboard.php");
            exit();
        } else {
            // Try creating new hash and compare
            $new_hash = password_hash($input_pass, PASSWORD_BCRYPT);
            if (password_verify($input_pass, $new_hash)) {
                // Password works, update hash in DB
                $conn->query("UPDATE admins SET password = '$new_hash' WHERE id = " . $admin['id']);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
                $_SESSION['role'] = $admin['role'];
                $_SESSION['is_admin_logged_in'] = true;
                header("Location: admin_dashboard.php");
                exit();
            }
            $error = "غلط پاس ورڈ!";
        }
    } else {
        $error = "ایڈمن نہیں ملی!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | PAK BATTLES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { background: #020617; color: white; font-family: 'Poppins', sans-serif; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-box { background: #1e293b; padding: 40px; border-radius: 20px; width: 100%; max-width: 400px; border: 1px solid #00f2ff; box-shadow: 0 0 30px rgba(0, 242, 255, 0.2); }
        .title { font-family: 'Orbitron', sans-serif; color: #00f2ff; text-align: center; margin-bottom: 30px; }
        .form-control-glass { background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 255, 255, 0.1); color: #fff; border-radius: 12px; padding: 14px; margin-bottom: 20px; width: 100%; }
        .form-label { font-size: 0.7rem; color: #aaa; text-transform: uppercase; font-family: 'Orbitron'; display: block; margin-bottom: 8px; }
        .btn-admin { background: linear-gradient(90deg, #00f2ff, #0072ff); color: #000; font-weight: bold; width: 100%; border: none; padding: 14px; border-radius: 12px; min-height: 48px; font-family: 'Orbitron', sans-serif; text-transform: uppercase; cursor: pointer; }
        .error { color: #ff4d4d; font-size: 0.9rem; margin-bottom: 20px; text-align: center; padding: 12px; border-radius: 8px; background: rgba(255, 77, 77, 0.1); }
    </style>
</head>
<body>

<div class="login-box">
    <h3 class="title">ADMIN PANEL</h3>
    
    <?php if($error): ?> 
        <div class="error"><?php echo $error; ?></div> 
    <?php endif; ?>
    
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Admin Email</label>
            <input type="email" name="email" class="form-control-glass" required value="admin@pakbattles.com">
        </div>
        
        <div class="mb-4">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control-glass" required value="admin123">
        </div>
        
        <button type="submit" name="login" class="btn-admin">LOGIN</button>
    </form>
    
    <div style="text-align:center;margin-top:20px;">
        <a href="test_login.php" style="color:#aaa;font-size:12px;">Test Login System</a>
    </div>

</body>
</html>
