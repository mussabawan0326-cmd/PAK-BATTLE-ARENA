<?php
session_start();
ob_start();
require_once "../config/config.php";
require_once "../includes/functions.php";

// 1. Security Check
if (!isset($_SESSION['is_admin_logged_in']) || $_SESSION['is_admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$current_file = basename(__FILE__);

/* --- 2. Update Balance Logic --- */
if(isset($_POST['update_balance'])){
    $u_id = intval($_POST['user_id']);
    $dep = floatval($_POST['deposit_balance']);
    $win = floatval($_POST['winning_balance']);
    
    $stmt = $conn->prepare("UPDATE users SET deposit_balance = ?, winning_balance = ? WHERE id = ?");
    $stmt->bind_param("ddi", $dep, $win, $u_id);
    
    if($stmt->execute()){
        echo "<script>alert('Balance updated successfully!'); window.location='$current_file';</script>";
    }
    $stmt->close();
}

/* --- 3. Delete User Logic --- */
if(isset($_GET['delete_id'])){
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if($stmt->execute()){
        echo "<script>alert('Player removed from system!'); window.location='$current_file';</script>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Players | PAK BATTLES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --primary-neon: #00f2ff;
            --bg-dark: #050b18;
            --card-bg: #111a2e;
        }

        body { 
            background-color: var(--bg-dark); 
            color: #e0e0e0; 
            font-family: 'Poppins', sans-serif; 
            text-align: left; 
        }

        .table-card { 
            background: var(--card-bg); 
            border-radius: 15px; 
            border: 1px solid rgba(255,255,255,0.05); 
            overflow: hidden; 
            margin-top: 20px; 
        }

        .table { color: #fff; margin-bottom: 0; }
        .table thead { background: #1e293b; color: var(--primary-neon); border-bottom: 2px solid rgba(0,242,255,0.2); }
        
        .modal-content { 
            background-color: var(--card-bg); 
            color: white; 
            border: 1px solid var(--primary-neon); 
            border-radius: 20px; 
        }

        .form-control { 
            background-color: rgba(0,0,0,0.3); 
            color: white; 
            border: 1px solid rgba(255,255,255,0.1); 
            border-radius: 10px;
            padding: 12px;
        }

        .form-control:focus {
            background-color: rgba(0,0,0,0.4);
            color: white !important;
            border-color: var(--primary-neon);
            box-shadow: 0 0 10px rgba(0, 242, 255, 0.2);
        }

        .btn-edit { background: var(--primary-neon); color: #000; border: none; font-weight: 600; transition: 0.3s; }
        .btn-edit:hover { background: #00d1dc; transform: translateY(-2px); }
        
        .badge-id { background: rgba(0, 242, 255, 0.1); color: var(--primary-neon); border: 1px solid rgba(0, 242, 255, 0.2); }

        .input-group-text {
            background-color: rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
            color: var(--primary-neon);
            border-right: none;
        }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold"><i class="fas fa-users-cog me-2 text-info"></i> Player Management</h2>
        <a href="admin_dashboard.php" class="btn btn-outline-light btn-sm px-4 rounded-pill">
            <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
        </a>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
                <input type="text" id="userSearch" class="form-control" placeholder="Search by name or email..." onkeyup="searchTable()">
            </div>
        </div>
    </div>

    <div class="table-card shadow-lg">
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center" id="playerTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Player Details</th>
                        <th>Deposit Balance</th>
                        <th>Winning Balance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = $conn->query("SELECT * FROM users ORDER BY id DESC");
                    while($row = $result->fetch_assoc()):
                        $display_name = $row['username'] ?? $row['name'] ?? 'Unknown';
                    ?>
                    <tr>
                        <td><span class="badge badge-id">#<?php echo $row['id']; ?></span></td>
                        <td class="text-start ps-4">
                            <div class="text-info fw-bold"><?php echo htmlspecialchars($display_name); ?></div>
                            <small class="text-muted"><?php echo $row['email']; ?></small>
                        </td>
                        <td>Rs. <?php echo number_format($row['deposit_balance']); ?></td>
                        <td class="text-success fw-bold">Rs. <?php echo number_format($row['winning_balance']); ?></td>
                        <td>
                            <button class="btn btn-edit btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $row['id']; ?>">
                                <i class="fas fa-edit me-1"></i> Edit
                            </button>
                            <a href="?delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger ms-2 rounded-circle" onclick="return confirm('Are you sure you want to remove this player?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>

                    <div class="modal fade" id="editModal<?php echo $row['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content shadow-lg">
                                <form method="POST">
                                    <div class="modal-header border-0">
                                        <h5 class="modal-title">Edit Wallet: <?php echo htmlspecialchars($display_name); ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label small text-muted">Deposit Balance (PKR)</label>
                                            <input type="number" step="0.01" name="deposit_balance" class="form-control" value="<?php echo $row['deposit_balance']; ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small text-success">Winning Balance (PKR)</label>
                                            <input type="number" step="0.01" name="winning_balance" class="form-control" value="<?php echo $row['winning_balance']; ?>">
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0">
                                        <button type="submit" name="update_balance" class="btn btn-edit w-100 py-2">Update Account</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function searchTable() {
    let input = document.getElementById("userSearch").value.toLowerCase();
    let rows = document.querySelectorAll("#playerTable tbody tr");
    
    rows.forEach(row => {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(input) ? "" : "none";
    });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>