<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start(); 

require_once "../config/config.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to dashboard
if(isset($_SESSION['user_id'])){
    header("Location: ../user/dashboard.php");
    exit();
}

$error = "";

if(isset($_POST['login'])){
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $error = "Security error. Please refresh the page.";
    } else {
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];

        // Validate input
        if (empty($email) || empty($password)) {
            $error = "Please enter both email and password.";
        } else {
            // Use prepared statement
            $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if($result->num_rows > 0){
                $user = $result->fetch_assoc();
                
                // Check if account is banned
                if ($user['status'] === 'banned') {
                    $error = "Your account has been suspended. Contact support.";
                }
                // Verify password
                elseif(password_verify($password, $user['password'])){
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['username'] = $user['name'];
                    $_SESSION['email'] = $user['email'];

                    ob_clean();
                    if($user['role'] == 'admin'){
                        header("Location: ../admin/admin_dashboard.php");
                    } elseif($user['role'] == 'staff'){
                        header("Location: ../staff/staff_dashboard.php");
                    } else {
                        header("Location: ../user/dashboard.php");
                    }
                    exit();
                } else {
                    $error = "Incorrect email or password.";
                }
            } else {
                $error = "No account found with this email.";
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
    <title>Login | <?php echo get_site_name(); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        :root {
            --primary-neon: #00f2ff;
            --secondary-neon: #7000ff;
            --bg-black: #050508;
        }

        body {
            background-color: var(--bg-black);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            overflow: hidden;
        }

        .login-card {
            background: rgba(20, 20, 30, 0.9);
            border: 1px solid var(--primary-neon);
            border-radius: 20px;
            padding: 40px 30px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 0 25px rgba(0, 242, 255, 0.2);
            position: relative;
            z-index: 1;
        }

        .title {
            font-family: 'Orbitron', sans-serif;
            color: var(--primary-neon);
            text-align: center;
            font-size: 1.8rem;
            margin-bottom: 30px;
            letter-spacing: 2px;
            text-shadow: 0 0 10px rgba(0, 242, 255, 0.5);
        }

        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            margin-bottom: 20px;
            padding: 12px 15px;
            border-radius: 10px;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: var(--primary-neon);
            box-shadow: 0 0 10px rgba(0, 242, 255, 0.3);
        }

        .form-label {
            font-size: 0.7rem;
            color: #aaa;
            text-transform: uppercase;
            font-family: 'Orbitron';
        }

        .btn-login {
            background: linear-gradient(45deg, var(--secondary-neon), var(--primary-neon));
            color: #fff;
            width: 100%;
            padding: 14px;
            font-weight: bold;
            border-radius: 10px;
            border: none;
            text-transform: uppercase;
            font-family: 'Orbitron', sans-serif;
            transition: 0.3s;
            box-shadow: 0 5px 15px rgba(112, 0, 255, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 242, 255, 0.4);
            color: #fff;
        }

        .btn-login:active {
            transform: scale(0.98);
        }

        .error-msg {
            background: rgba(255, 77, 77, 0.1);
            border-left: 4px solid #ff4d4d;
            color: #ff4d4d;
            padding: 12px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .footer-link {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #888;
        }

        .footer-link a {
            color: var(--primary-neon);
            text-decoration: none;
            font-weight: 600;
        }

        .bg-glow {
            position: absolute;
            width: 300px;
            height: 300px;
            background: var(--secondary-neon);
            filter: blur(150px);
            border-radius: 50%;
            opacity: 0.2;
            z-index: 0;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
    </style>
</head>
<body>

<div class="bg-glow"></div>

<div class="login-card">
    <div class="title">WARRIOR LOGIN</div>
    
    <?php if($error): ?>
        <div class="error-msg">
            <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        
        <div class="mb-3">
            <label class="form-label">EMAIL ADDRESS</label>
            <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
        </div>
        
        <div class="mb-4">
            <label class="form-label">PASSWORD</label>
            <div class="position-relative">
                <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                <i class="fas fa-eye toggle-password position-absolute" style="right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #888;" onclick="togglePassword()"></i>
            </div>
        </div>
        
        <button type="submit" name="login" class="btn-login">
            ENTER ARENA <i class="fas fa-sign-in-alt ms-2"></i>
        </button>
    </form>
    
    <div class="footer-link">
        New to the Arena? <a href="signup.php">Join Now</a>
    </div>
</div>

<script>
function togglePassword() {
    var passwordInput = document.getElementById('password');
    var toggleIcon = document.querySelector('.toggle-password');
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
    }
}
</script>

</body>
</html>

