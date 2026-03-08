<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../config/config.php";
require_once "../includes/functions.php";

if(!isLoggedIn()){ 
    redirect("../auth/login.php"); 
}

$user_id = $_SESSION['user_id'];

// Fetch user data (SECURED)
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$user_data = $res->fetch_assoc();

if(!$user_data) {
    session_destroy();
    redirect("../auth/login.php");
}

$display_name = $user_data['name'] ?? "Player";

// Avatar logic - use UI Avatars if no custom avatar
$avatar_url = "https://ui-avatars.com/api/?name=" . urlencode($display_name) . "&background=7000ff&color=fff&size=100";
if (!empty($user_data['avatar']) && file_exists("../assets/uploads/avatars/" . $user_data['avatar'])) {
    $avatar_url = "../assets/uploads/avatars/" . $user_data['avatar'];
}

// Generate referral code if not exists
if (empty($user_data['referral_code'])) {
    $referral_code = generateReferralCode($user_id);
    $upd = $conn->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
    $upd->bind_param("si", $referral_code, $user_id);
    $upd->execute();
    $user_data['referral_code'] = $referral_code;
} else {
    $referral_code = $user_data['referral_code'];
}

// Build referral link
$domain = "http://" . $_SERVER['HTTP_HOST'] . "/tournament_system/";
$refer_link = $domain . "auth/signup.php?ref=" . $referral_code;

// Get referral stats
$count_ref = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE referred_by = ?");
$count_ref->bind_param("i", $user_id);
$count_ref->execute();
$total_referred = $count_ref->get_result()->fetch_assoc()['total'];

// Get settings for WhatsApp
$support_whatsapp = get_support_whatsapp();
$site_name = get_site_name();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Profile | <?php echo $site_name; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        :root {
            --primary-neon: #00f2ff;
            --secondary-neon: #7000ff;
            --bg-black: #08080c;
        }

        body { 
            background-color: var(--bg-black); 
            color: #ffffff; 
            font-family: 'Poppins', sans-serif;
            padding-bottom: 100px;
        }

        .profile-header {
            background: linear-gradient(180deg, rgba(112, 0, 255, 0.2) 0%, transparent 100%);
            padding: 50px 20px 30px;
            text-align: center;
        }

        .avatar-img {
            width: 100px; height: 100px;
            border-radius: 50%;
            border: 3px solid var(--primary-neon);
            box-shadow: 0 0 20px rgba(0, 242, 255, 0.3);
            margin-bottom: 15px;
            object-fit: cover;
        }

        .avatar-container {
            position: relative;
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
        }

        .edit-avatar-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 32px;
            height: 32px;
            background: var(--primary-neon);
            color: #000;
            border: 2px solid var(--bg-black);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .edit-avatar-btn:hover { transform: scale(1.1); }

        .referral-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid rgba(0, 242, 255, 0.1);
            margin: 0 15px 20px;
        }

        .stat-box {
            background: rgba(0, 0, 0, 0.4);
            border-radius: 15px;
            padding: 15px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .copy-input-group {
            background: rgba(0,0,0,0.4);
            border-radius: 12px;
            padding: 5px;
            border: 1px solid rgba(0, 242, 255, 0.2);
            display: flex;
            align-items: center;
        }

        .copy-input-group input {
            background: transparent;
            border: none;
            color: #aaa;
            font-size: 0.8rem;
            padding: 10px;
            flex: 1;
        }

        .btn-copy {
            transition: transform 0.2s ease;
            background: var(--primary-neon);
            color: #000;
            font-weight: bold;
            border-radius: 10px;
            padding: 8px 15px;
            border: none;
            font-size: 0.8rem;
            cursor: pointer;
        }
        .btn-copy:active { transform: scale(0.95); }

        .whatsapp-card {
            background: rgba(37, 211, 102, 0.1);
            border: 1px solid rgba(37, 211, 102, 0.2);
            border-radius: 20px;
            padding: 20px;
            margin: 0 15px;
            text-align: center;
        }

        .btn-whatsapp {
            background: #25d366;
            color: white;
            font-weight: bold;
            border-radius: 15px;
            padding: 14px;
            min-height: 48px;
            text-decoration: none;
            font-family: 'Orbitron';
            text-transform: uppercase;
            display: inline-block;
            transition: transform 0.2s ease;
        }
        .btn-whatsapp:active { transform: scale(0.97); }

        .btn-whatsapp-channel {
            background: linear-gradient(90deg, #10b981, #25d366);
            color: white;
            font-weight: bold;
            border-radius: 15px;
            padding: 14px;
            min-height: 48px;
            text-decoration: none;
            font-family: 'Orbitron';
            text-transform: uppercase;
            box-shadow: 0 5px 20px rgba(37, 211, 102, 0.3);
            transition: transform 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-whatsapp-channel:active { transform: scale(0.97); }

        .btn-logout {
            background: linear-gradient(90deg, #dc2626, #ff1744);
            color: white;
            border: none;
            font-weight: bold;
            border-radius: 15px;
            padding: 14px;
            min-height: 48px;
            font-family: 'Orbitron';
            text-transform: uppercase;
            box-shadow: 0 5px 20px rgba(255, 23, 68, 0.3);
            transition: transform 0.2s ease;
            width: 100%;
            cursor: pointer;
        }
        .btn-logout:active { transform: scale(0.97); }

        .password-change-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin: 0 15px;
        }
        
        .password-change-card .form-control {
            background: rgba(0, 0, 0, 0.3) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #fff !important;
            padding: 12px 15px;
            transition: 0.3s;
        }
        
        .password-change-card .form-control:focus {
            border-color: var(--primary-neon);
            box-shadow: 0 0 10px rgba(0, 242, 255, 0.2);
            background: rgba(0, 0, 0, 0.5) !important;
        }
        
        .btn-change-pass {
            background: linear-gradient(90deg, var(--primary-neon), #0072ff);
            color: white;
            border: none;
            font-weight: bold;
            border-radius: 15px;
            padding: 14px;
            min-height: 48px;
            font-family: 'Orbitron';
            text-transform: uppercase;
            box-shadow: 0 5px 20px rgba(0, 114, 255, 0.3);
            transition: transform 0.2s ease;
            width: 100%;
            cursor: pointer;
        }
        .btn-change-pass:active { transform: scale(0.97); }

        .modal-content {
            background-color: #111a2e;
            color: white;
            border: 1px solid var(--primary-neon);
            border-radius: 20px;
        }
        
        .modal-content .form-control {
            background: rgba(0, 0, 0, 0.3) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #fff !important;
        }
    </style>
</head>
<body>

<div class="profile-header">
    <div class="avatar-container">
        <img src="<?php echo $avatar_url; ?>" class="avatar-img">
        <button class="edit-avatar-btn" data-bs-toggle="modal" data-bs-target="#avatarUploadModal">
            <i class="fas fa-camera"></i>
        </button>
    </div>
    <h3 style="font-family: 'Orbitron'; letter-spacing: 1px;"><?php echo htmlspecialchars($display_name); ?></h3>
    <p class="text-muted small"><?php echo htmlspecialchars($user_data['email']); ?></p>
    <p class="text-muted small">FF ID: <?php echo htmlspecialchars($user_data['ff_uid']); ?></p>
</div>

<div class="referral-card text-center">
    <h5 style="font-family: 'Orbitron'; color: var(--primary-neon); font-size: 0.9rem; margin-bottom: 15px;">INVITE FRIENDS</h5>
    
    <div class="copy-input-group mb-4">
        <input type="text" id="refLink" value="<?php echo htmlspecialchars($refer_link); ?>" readonly>
        <button class="btn-copy" onclick="copyLink()">COPY</button>
    </div>

    <div class="row g-2">
        <div class="col-6">
            <div class="stat-box">
                <small class="text-muted d-block" style="font-size: 10px;">TOTAL REFERS</small>
                <span style="font-family: 'Orbitron'; font-size: 1.2rem;"><?php echo $total_referred; ?></span>
            </div>
        </div>
        <div class="col-6">
            <div class="stat-box">
                <small class="text-muted d-block" style="font-size: 10px;">TOTAL EARNED</small>
                <span class="text-success" style="font-family: 'Orbitron'; font-size: 1.2rem;">Rs. <?php echo number_format($total_referred * get_referral_bonus()); ?></span>
            </div>
        </div>
    </div>
</div>

<div class="px-3 mt-3">
    <a href="https://whatsapp.com/channel/0029Vb5t4fEIiRoyyd71aj23" target="_blank" class="btn-whatsapp-channel w-100">
        <i class="fab fa-whatsapp me-2"></i> Join Official Channel
    </a>
</div>

<div class="whatsapp-card mt-3">
    <i class="fab fa-whatsapp mb-2" style="font-size: 2rem; color: #25d366;"></i>
    <h6 style="font-weight: 600;">Direct Support</h6>
    <p class="text-muted small mb-3">Facing issues? Contact our official WhatsApp support.</p>
    <a href="https://wa.me/92<?php echo substr($support_whatsapp, 1); ?>?text=Assalam-o-Alaikum! My Username: <?php echo urlencode($display_name); ?>. I need help." class="btn-whatsapp">
        MESSAGE US
    </a>
</div>

<div class="password-change-card mt-3">
    <h6 style="font-weight: 600; font-family: 'Orbitron'; text-align: center; margin-bottom: 20px;">CHANGE PASSWORD</h6>
    <form action="process_change_password.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        
        <div class="form-group mb-2">
            <input type="password" name="current_password" class="form-control" placeholder="Current Password" required>
        </div>
        <div class="form-group mb-2">
            <input type="password" name="new_password" class="form-control" placeholder="New Password (min 6 chars)" required minlength="6">
        </div>
        <div class="form-group mb-3">
            <input type="password" name="confirm_password" class="form-control" placeholder="Confirm New Password" required>
        </div>
        <button type="submit" name="change_password" class="btn-change-pass w-100">Update Password</button>
    </form>
</div>

<div class="px-3 mt-4">
    <button onclick="confirmLogout()" class="btn-logout w-100">
        <i class="fas fa-sign-out-alt me-2"></i> Logout
    </button>
</div>

<!-- Avatar Upload Modal -->
<div class="modal fade" id="avatarUploadModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="process_avatar_upload.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title" style="font-family: 'Orbitron';">Upload New Avatar</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">For best results, use a square image (JPG, PNG). Max size: 2MB.</p>
                    <input type="file" name="avatar" class="form-control" required accept="image/png, image/jpeg, image/jpg">
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" name="upload_avatar" class="btn-change-pass w-100">Upload & Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include "../includes/layout/bottom_nav.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function copyLink() {
    var copyText = document.getElementById("refLink");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    
    const btn = event.target;
    btn.innerText = "COPIED!";
    btn.style.background = "#fff";
    
    setTimeout(() => {
        btn.innerText = "COPY";
        btn.style.background = "var(--primary-neon)";
    }, 2000);
}

function confirmLogout() {
    if (confirm("Are you sure you want to log out?")) {
        window.location.href = '../logout.php';
    }
}
</script>

</body>
</html>

