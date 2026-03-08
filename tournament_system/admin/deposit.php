<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ob_start();

require_once "../config/config.php"; 
require_once "../includes/functions.php";

if (!isset($_SESSION['is_admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

/* --- APPROVE/REJECT LOGIC --- */
if(isset($_GET['approve'])){
    $id = intval($_GET['approve']);
    $res = $conn->query("SELECT * FROM deposits WHERE id = $id AND status = 'pending'");
    $data = $res->fetch_assoc();
    if($data){
        $uid = $data['user_id'];
        $amt = $data['amount'];
        $conn->begin_transaction();
        try {
            $conn->query("UPDATE users SET deposit_balance = deposit_balance + $amt WHERE id = $uid");
            $conn->query("UPDATE deposits SET status = 'approved' WHERE id = $id");
            $conn->commit();
            $_SESSION['msg'] = "Deposit Approved!";
            $_SESSION['msg_type'] = "success";
        } catch (Exception $e) { $conn->rollback(); }
    }
    header("Location: deposit.php"); exit();
}

if(isset($_GET['reject'])){
    $id = intval($_GET['reject']);
    $conn->query("UPDATE deposits SET status = 'rejected' WHERE id = $id");
    $_SESSION['msg'] = "Deposit Rejected!";
    $_SESSION['msg_type'] = "danger";
    header("Location: deposit.php"); exit();
}

$sql = "SELECT d.*, u.name 
        FROM deposits d 
        JOIN users u ON d.user_id = u.id 
        WHERE d.status = 'pending' 
        ORDER BY d.id DESC";
$res = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Deposits | Admin Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        :root {
            --bg-dark: #0b0e14;
            --card-bg: #151921;
            --accent: #00f2ff;
            --text-gray: #a0aec0;
        }

        body { 
            background-color: var(--bg-dark); 
            color: #ffffff; 
            font-family: 'Poppins', sans-serif;
            padding-top: 30px;
        }

        .admin-header {
            margin-bottom: 40px;
            border-left: 5px solid var(--accent);
            padding-left: 20px;
        }

        .admin-header h2 {
            font-family: 'Orbitron', sans-serif;
            letter-spacing: 2px;
            color: var(--accent);
            text-transform: uppercase;
        }

        .glass-card {
            background: var(--card-bg);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            overflow: hidden;
        }

        .table {
            margin-bottom: 0;
            color: #fff;
        }

        .table thead {
            background: rgba(0, 242, 255, 0.05);
            color: var(--accent);
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        .table th { border: none; padding: 20px; }
        .table td { border-bottom: 1px solid rgba(255, 255, 255, 0.05); padding: 20px; vertical-align: middle; }

        .user-name { font-weight: 600; font-size: 1.05rem; }
        .tid-badge { background: #1b202b; padding: 5px 10px; border-radius: 5px; font-family: monospace; color: var(--text-gray); }
        
        .method-badge {
            background: linear-gradient(45deg, #7000ff, #00f2ff);
            font-size: 0.7rem;
            padding: 5px 12px;
            border-radius: 50px;
            font-weight: bold;
        }

        .screenshot-img {
            width: 60px; height: 60px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid transparent;
            transition: 0.3s;
            cursor: pointer;
        }

        .screenshot-img:hover {
            border-color: var(--accent);
            transform: scale(1.1);
        }

        .btn-action {
            border-radius: 8px;
            font-weight: 600;
            padding: 8px 16px;
            transition: 0.3s;
        }

        .btn-approve { background-color: #00c853; border: none; color: white; }
        .btn-approve:hover { background-color: #00e676; box-shadow: 0 0 15px rgba(0, 200, 83, 0.4); }

        .btn-reject { background-color: #ff1744; border: none; color: white; }
        .btn-reject:hover { background-color: #ff5252; box-shadow: 0 0 15px rgba(255, 23, 68, 0.4); }

        .alert-custom {
            border-radius: 10px;
            background: var(--card-bg);
            border: 1px solid var(--accent);
            color: #fff;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-between align-items-center admin-header">
        <div>
            <h2>Manage Deposits</h2>
            <p class="text-muted mb-0">Verify and approve user balance requests</p>
        </div>
        <a href="admin_dashboard.php" class="btn btn-outline-light btn-sm"><i class="fas fa-arrow-left me-2"></i>Dashboard</a>
    </div>

    <?php if(isset($_SESSION['msg'])): ?>
        <div class="alert alert-<?php echo $_SESSION['msg_type']; ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $_SESSION['msg']; ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php unset($_SESSION['msg']); unset($_SESSION['msg_type']); endif; ?>

    <div class="glass-card mb-5">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Transaction Info</th>
                        <th>Screenshot</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($res && $res->num_rows > 0): ?>
                        <?php while($row = $res->fetch_assoc()): 
                            $image_url = "../assets/uploads/deposits/" . $row['screenshot'];
                        ?>
                        <tr>
                            <td>
                                <div class="user-name"><?php echo htmlspecialchars($row['name']); ?></div>
                                <div class="small text-muted">UID: #<?php echo $row['user_id']; ?></div>
                            </td>
                            <td>
                                <span class="method-badge">
                                    <?php echo strtoupper($row['payment_method'] ?? $row['method'] ?? 'N/A'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-success" style="font-size: 1.1rem;">
                                    Rs. <?php echo number_format($row['amount']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="tid-badge"><?php echo $row['transaction_id']; ?></span>
                                <div class="mt-1" style="font-size: 0.7rem; color: var(--text-gray);">
                                    <i class="far fa-clock me-1"></i><?php echo date('d M, h:i A', strtotime($row['created_at'])); ?>
                                </div>
                            </td>
                            <td>
                                <a href="<?php echo $image_url; ?>" target="_blank">
                                    <img src="<?php echo $image_url; ?>" class="screenshot-img" onerror="this.src='../assets/images/placeholder.png'">
                                </a>
                            </td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <a href="?approve=<?php echo $row['id']; ?>" class="btn btn-approve btn-action me-2" onclick="return confirm('Confirm approval?')">
                                        <i class="fas fa-check me-1"></i> Approve
                                    </a>
                                    <a href="?reject=<?php echo $row['id']; ?>" class="btn btn-reject btn-action" onclick="return confirm('Reject this deposit?')">
                                        <i class="fas fa-times me-1"></i> Reject
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                                <h5 class="text-muted">No pending deposit requests found.</h5>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>