<?php
ob_start(); 
require_once "../config/config.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(isset($_SESSION['user_id'])){
    header("Location: ../user/dashboard.php");
    exit();
}

$error = "";
$ref_code = isset($_GET['ref']) ? sanitize($_GET['ref']) : '';
$match_id = isset($_GET['match']) ? (int)$_GET['match'] : 0;

if(!empty($ref_code)) {
    $_SESSION['pending_referral'] = $ref_code;
    $_SESSION['pending_match_id'] = $match_id;
}

if(isset($_POST['signup'])){
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $error = "Security error. Please refresh the page.";
    } else {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $ff_uid = sanitize($_POST['ff_uid']);
        $ff_name = sanitize($_POST['ff_name']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $referral_input = sanitize(trim($_POST['referral']));

        if (strlen($name) < 2) {
            $error = "Name must be at least 2 characters.";
        } elseif (!validate_email($email)) {
            $error = "Please enter a valid email address.";
        } elseif (!validate_phone($phone)) {
            $error = "Phone number must be 11 digits starting with 03.";
        } elseif (!validate_ff_uid($ff_uid)) {
            $error = "Free Fire UID must be 7-10 digits.";
        } elseif (strlen($ff_name) < 2) {
            $error = "Please enter a valid Free Fire name.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $my_referral_code = generateReferralCode(time());

            // Check email - PostgreSQL
            $check_email = $conn->prepare("SELECT id FROM users WHERE email = :email");
            $check_email->execute([':email' => $email]);
            $email_exists = $check_email->rowCount() > 0;

            // Check FF UID - PostgreSQL
            $check_uid = $conn->prepare("SELECT id FROM users WHERE ff_uid = :ff_uid");
            $check_uid->execute([':ff_uid' => $ff_uid]);
            $uid_exists = $check_uid->rowCount() > 0;

            if($email_exists){
                $error = "This email is already registered.";
            } elseif($uid_exists){
                $error = "This Free Fire UID is already registered.";
            } else {
                $referred_by_id = 0;
                if(!empty($referral_input)){
                    $find_ref = $conn->prepare("SELECT id FROM users WHERE referral_code = :referral_code");
                    $find_ref->execute([':referral_code' => $referral_input]);
                    $ref_res = $find_ref->fetch();
                    if($ref_res){
                        $referred_by_id = (int)$ref_res['id'];
                    }
                }

                // Insert new user - PostgreSQL
                $stmt = $conn->prepare("INSERT INTO users (name, email, phone, ff_uid, ff_name, password, referral_code, referred_by, role) VALUES (:name, :email, :phone, :ff_uid, :ff_name, :password, :referral_code, :referred_by, 'user')");
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':ff_uid' => $ff_uid,
                    ':ff_name' => $ff_name,
                    ':password' => $hashed_password,
                    ':referral_code' => $my_referral_code,
                    ':referred_by' => $referred_by_id
                ]);

                if($stmt){
                    $new_user_id = $conn->lastInsertId();
                    
                    $bonus_amount = (float)get_referral_bonus();
                    
                    if($referred_by_id > 0 && $bonus_amount > 0){
                        try {
                            $conn->beginTransaction();
                            
                            $ref_stmt = $conn->prepare("UPDATE users SET deposit_balance = deposit_balance + :bonus WHERE id = :id");
                            $ref_stmt->execute([':bonus' => $bonus_amount, ':id' => $referred_by_id]);
                            
                            logTransaction($referred_by_id, $bonus_amount, 'referral_bonus', 'Referral bonus (NON-WITHDRAWABLE)', 'bonus', $new_user_id);
                            
                            $new_stmt = $conn->prepare("UPDATE users SET deposit_balance = deposit_balance + :bonus WHERE id = :id");
                            $new_stmt->execute([':bonus' => $bonus_amount, ':id' => $new_user_id]);
                            
                            logTransaction($new_user_id, $bonus_amount, 'referral_bonus', 'Welcome bonus (NON-WITHDRAWABLE)', 'bonus', $referred_by_id);
                            
                            $conn->commit();
                        } catch (Exception $e) {
                            $conn->rollBack();
                        }
                    }
                    
                    $_SESSION['user_id'] = $new_user_id;
                    $_SESSION['role'] = 'user';
                    $_SESSION['username'] = $name;

                    ob_clean();
                    header("Location: ../user/dashboard.php?msg=Welcome+Warrior!");
                    exit();
                } else {
                    $error = "System error. Please try again.";
                }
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
    <title>Signup | <?php echo get_site_name(); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #050508; color: #fff; font-family: 'Poppins', sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .signup-card { background: rgba(20, 20, 30, 0.95); border: 1px solid #00f2ff; border-radius: 20px; padding: 30px; width: 100%; max-width: 450px; box-shadow: 0 0 20px rgba(0, 242, 255, 0.2); }
        .title { font-family: 'Orbitron', sans-serif; color: #00f2ff; text-align: center; font-size: 1.5rem; margin-bottom: 20px; }
        .form-control { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #fff; margin-bottom: 15px; padding: 12px; border-radius: 10px; }
        .form-control:focus { background: rgba(255,255,255,0.1); color: #fff; border-color: #00f2ff; box-shadow: 0 0 10px rgba(0, 242, 255, 0.3); }
        .form-label { font-size: 0.75rem; color: #aaa; text-transform: uppercase; font-family: 'Orbitron'; }
        .btn-signup { background: linear-gradient(90deg, #00f2ff, #0072ff); color: #000; width: 100%; padding: 14px; font-weight: bold; border-radius: 10px; border: none; text-transform: uppercase; font-family: 'Orbitron'; transition: transform 0.2s ease; }
        .btn-signup:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(0, 242, 255, 0.4); }
        .btn-signup:active { transform: scale(0.98); }
        .error-msg { color: #ff4d4d; font-size: 0.85rem; text-align: center; margin-bottom: 15px; padding: 10px; background: rgba(255, 77, 77, 0.1); border-radius: 8px; border: 1px solid rgba(255, 77, 77, 0.3); }
    </style>
</head>
<body>

<div class="signup-card">
    <div class="title">JOIN THE ARENA</div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        
        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" placeholder="Enter your full name" required minlength="2">
        </div>
        
        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="your@email.com" required>
        </div>
        
        <div class="mb-3">
            <label class="form-label">WhatsApp Number</label>
            <input type="text" name="phone" class="form-control" placeholder="03XXXXXXXXX" required pattern="03[0-9]{9}">
        </div>
        
        <div class="mb-3">
            <label class="form-label">Free Fire UID</label>
            <input type="text" name="ff_uid" class="form-control" placeholder="Your FF UID (7-10 digits)" required pattern="[0-9]{7,10}">
        </div>
        
        <div class="mb-3">
            <label class="form-label">Free Fire Name</label>
            <input type="text" name="ff_name" class="form-control" placeholder="Your FF In-Game Name" required>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Create Password</label>
            <div class="position-relative">
                <input type="password" name="password" id="password" class="form-control" placeholder="At least 6 characters" required minlength="6">
                <i class="fas fa-eye toggle-password position-absolute" style="right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #888;" onclick="togglePassword('password')"></i>
            </div>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <div class="position-relative">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm your password" required>
                <i class="fas fa-eye toggle-password position-absolute" style="right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #888;" onclick="togglePassword('confirm_password')"></i>
            </div>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Referral Code (Optional)</label>
            <input type="text" name="referral" class="form-control" placeholder="Have a referral code?" value="<?php echo htmlspecialchars($ref_code); ?>">
        </div>
        
        <button type="submit" name="signup" class="btn-signup">Register Now</button>
    </form>
    
    <div class="text-center mt-3 small">
        Already have an account? <a href="login.php" style="color: #00f2ff;">Login here</a>
    </div>
</div>

<script>
function togglePassword(inputId) {
    var passwordInput = document.getElementById(inputId);
    var toggleIcon = passwordInput.nextElementSibling;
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

