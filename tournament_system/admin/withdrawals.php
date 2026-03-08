<?php
session_start();
ob_start();
require_once "../config/config.php";
require_once "../includes/functions.php";

if (!isset($_SESSION['is_admin_logged_in']) || $_SESSION['is_admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$current_file = basename($_SERVER['PHP_SELF']); 

/* --- WITHDRAWAL LOGIC --- */

// APPROVE LOGIC
if(isset($_GET['approve_with'])){
    $with_id = intval($_GET['approve_with']);
    $conn->query("UPDATE withdrawals SET status = 'approved' WHERE id = $with_id");
    $_SESSION['msg'] = "Withdrawal marked as Paid!";
    $_SESSION['msg_type'] = "success";
    header("Location: $current_file");
    exit();
}

// REJECT & REFUND LOGIC
if(isset($_GET['reject_with'])){
    $reject_id = intval($_GET['reject_with']);
    $check = $conn->prepare("SELECT user_id, amount FROM withdrawals WHERE id = ? AND status = 'pending'");
    $check->bind_param("i", $reject_id);
    $check->execute();
    $res = $check->get_result();
    $with_data = $res->fetch_assoc();
    
    if($with_data){
        $u_id = $with_data['user_id'];
        $amount = $with_data['amount'];
        $conn->begin_transaction();
        try {
            // ری فنڈ لاجک: واپس یوزر کے اکاؤنٹ میں پیسے بھیجنا
            $refund = $conn->prepare("UPDATE users SET winning_balance = winning_balance + ? WHERE id = ?");
            $refund->bind_param("di", $amount, $u_id);
            $refund->execute();
            
            $update_status = $conn->prepare("UPDATE withdrawals SET status = 'rejected' WHERE id = ?");
            $update_status->bind_param("i", $reject_id);
            $update_status->execute();
            
            $conn->commit();
            $_SESSION['msg'] = "Rejected & Amount Refunded!";
            $_SESSION['msg_type'] = "warning";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['msg'] = "Error during refund!";
            $_SESSION['msg_type'] = "error";
        }
    }
    header("Location: $current_file");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Withdrawals | Admin Control</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: #050b18; color: #fff; font-family: 'Poppins', sans-serif; }
        .table-card { background: #111a2e; border-radius: 15px; padding: 25px; border: 1px solid rgba(255,255,255,0.05); }
        .acc-box { background: rgba(0, 242, 255, 0.05); padding: 10px; border-radius: 8px; border-left: 3px solid #00f2ff; text-align: left; }
        .user-name { font-weight: 600; color: #00f2ff; font-size: 1rem; display: block; }
        .table { --bs-table-bg: transparent; --bs-table-color: #fff; }
    </style>
</head>
<body>

<?php if(isset($_SESSION['msg'])): ?>
<script>
    Swal.fire({ 
        icon: '<?php echo $_SESSION['msg_type']; ?>', 
        title: '<?php echo $_SESSION['msg']; ?>', 
        background: '#111a2e', color: '#fff' 
    });
</script>
<?php unset($_SESSION['msg']); unset($_SESSION['msg_type']); endif; ?>

<div class="container mt-5">
    <div class="d-flex justify-content-between mb-4">
        <h2><i class="fas fa-wallet text-info me-2"></i> Payout Requests</h2>
        <a href="admin_dashboard.php" class="btn btn-outline-light">Dashboard</a>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center">
                <thead>
                    <tr class="text-secondary">
                        <th>Player Details</th>
                        <th>Amount</th>
                        <th>Payment Account</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // JOIN کیوری کو کالم 'name' کے ساتھ اپ ڈیٹ کر دیا گیا ہے
                    $sql = "SELECT w.*, u.name as player_name 
                            FROM withdrawals w 
                            JOIN users u ON w.user_id = u.id 
                            WHERE w.status = 'pending' 
                            ORDER BY w.id DESC";
                    $res = $conn->query($sql);

                    if($res && $res->num_rows > 0):
                        while($row = $res->fetch_assoc()):
                    ?>
                    <tr>
                        <td>
                            <span class="user-name"><?php echo htmlspecialchars($row['player_name']); ?></span>
                            <small class="text-muted">User ID: #<?php echo $row['user_id']; ?></small>
                        </td>
                        <td class="text-warning fw-bold">Rs. <?php echo number_format($row['amount']); ?></td>
                        <td>
                            <div class="acc-box">
                                <span class="badge bg-info mb-1"><?php echo strtoupper($row['method']); ?></span><br>
                                <small><b>A/C:</b> <?php echo $row['account_number']; ?></small><br>
                                <small><b>Title:</b> <?php echo $row['account_name']; ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="?approve_with=<?php echo $row['id']; ?>" class="btn btn-success btn-sm px-3 me-2" onclick="return confirm('Confirm payment successful?')">Paid</a>
                                <a href="?reject_with=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm px-3" onclick="return confirm('Reject and refund to player?')">Reject</a>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    else: 
                    ?>
                    <tr>
                        <td colspan="4" class="text-muted py-4">No pending requests at the moment.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>