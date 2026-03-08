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

// 2. Pagination and Filtering Logic
$limit = 25; // Records per page
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$where_clauses = [];
$params = [];
$types = "";

// Filter by User
if (!empty($_GET['user_id'])) {
    $where_clauses[] = "t.user_id = ?";
    $params[] = intval($_GET['user_id']);
    $types .= "i";
}

// Filter by Type
if (!empty($_GET['type'])) {
    $where_clauses[] = "t.type = ?";
    $params[] = $_GET['type'];
    $types .= "s";
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = " WHERE " . implode(" AND ", $where_clauses);
}

// Fetch total records for pagination
$total_sql = "SELECT COUNT(*) as total FROM transactions t" . $where_sql;
$total_stmt = $conn->prepare($total_sql);
if (!empty($params)) {
    $total_stmt->bind_param($types, ...$params);
}
$total_stmt->execute();
$total_result = $total_stmt->get_result()->fetch_assoc();
$total_records = $total_result['total'];
$total_pages = ceil($total_records / $limit);

// Fetch transactions for the current page
$sql = "SELECT t.*, u.name as user_name 
        FROM transactions t 
        JOIN users u ON t.user_id = u.id" . $where_sql . " 
        ORDER BY t.created_at DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$query_params = $params; // Create a copy for the main query
$query_params[] = $limit;
$query_params[] = $offset;
$query_types = $types . "ii";
$stmt->bind_param($query_types, ...$query_params);
$stmt->execute();
$transactions = $stmt->get_result();

// Fetch all users for the filter dropdown
$users_result = $conn->query("SELECT id, name FROM users ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transaction Log | Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary-neon: #00f2ff; --bg-dark: #050b18; --card-bg: #111a2e; }
        body { background-color: var(--bg-dark); color: #e0e0e0; font-family: 'Poppins', sans-serif; }
        .table-card { background: var(--card-bg); border-radius: 15px; border: 1px solid rgba(255,255,255,0.05); overflow: hidden; margin-top: 20px; }
        .table { color: #fff; margin-bottom: 0; }
        .table thead { background: #1e293b; color: var(--primary-neon); }
        .form-control, .form-select { background-color: rgba(0,0,0,0.3); color: white; border: 1px solid rgba(255,255,255,0.1); }
        .form-control:focus, .form-select:focus { background-color: rgba(0,0,0,0.4); color: white !important; border-color: var(--primary-neon); box-shadow: 0 0 10px rgba(0, 242, 255, 0.2); }
        .type-badge { font-size: 0.7rem; padding: 4px 10px; border-radius: 50px; font-weight: 600; text-transform: uppercase; }
        .type-deposit, .type-win_prize, .type-referral_bonus, .type-refund { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .type-withdraw, .type-join_fee { background: rgba(255, 77, 77, 0.1); color: #ff4d4d; }
        .pagination .page-link { background-color: #1e293b; border-color: #334155; color: #fff; }
        .pagination .page-item.active .page-link { background-color: var(--primary-neon); border-color: var(--primary-neon); color: #000; }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold"><i class="fas fa-receipt me-2 text-info"></i> Transaction Log</h2>
        <a href="admin_dashboard.php" class="btn btn-outline-light btn-sm px-4 rounded-pill"><i class="fas fa-arrow-left me-2"></i> Dashboard</a>
    </div>

    <div class="card bg-dark border-secondary p-3 mb-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4"><label for="user_id" class="form-label small">Filter by User</label><select name="user_id" id="user_id" class="form-select"><option value="">All Users</option><?php while($user = $users_result->fetch_assoc()): ?><option value="<?php echo $user['id']; ?>" <?php echo (isset($_GET['user_id']) && $_GET['user_id'] == $user['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($user['name']); ?></option><?php endwhile; ?></select></div>
            <div class="col-md-4"><label for="type" class="form-label small">Filter by Type</label><select name="type" id="type" class="form-select"><option value="">All Types</option><option value="deposit" <?php echo (isset($_GET['type']) && $_GET['type'] == 'deposit') ? 'selected' : ''; ?>>Deposit</option><option value="withdraw" <?php echo (isset($_GET['type']) && $_GET['type'] == 'withdraw') ? 'selected' : ''; ?>>Withdraw</option><option value="join_fee" <?php echo (isset($_GET['type']) && $_GET['type'] == 'join_fee') ? 'selected' : ''; ?>>Join Fee</option><option value="win_prize" <?php echo (isset($_GET['type']) && $_GET['type'] == 'win_prize') ? 'selected' : ''; ?>>Win Prize</option><option value="referral_bonus" <?php echo (isset($_GET['type']) && $_GET['type'] == 'referral_bonus') ? 'selected' : ''; ?>>Referral Bonus</option><option value="refund" <?php echo (isset($_GET['type']) && $_GET['type'] == 'refund') ? 'selected' : ''; ?>>Refund</option></select></div>
            <div class="col-md-2"><button type="submit" class="btn btn-info w-100">Filter</button></div>
            <div class="col-md-2"><a href="transactions.php" class="btn btn-outline-secondary w-100">Reset</a></div>
        </form>
    </div>

    <div class="table-card shadow-lg">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>ID</th><th>User</th><th>Amount</th><th>Type</th><th>Description</th><th>Date</th></tr></thead>
                <tbody>
                    <?php if($transactions->num_rows > 0): ?>
                        <?php while($row = $transactions->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                            <td class="<?php echo ($row['amount'] > 0 && in_array($row['type'], ['deposit', 'win_prize', 'referral_bonus', 'refund'])) ? 'text-success' : 'text-danger'; ?> fw-bold"><?php echo ($row['amount'] > 0 && in_array($row['type'], ['deposit', 'win_prize', 'referral_bonus', 'refund'])) ? '+' : '-'; ?> Rs. <?php echo number_format($row['amount']); ?></td>
                            <td><span class="type-badge type-<?php echo $row['type']; ?>"><?php echo str_replace('_', ' ', $row['type']); ?></span></td>
                            <td><?php echo htmlspecialchars($row['description']); ?></td>
                            <td><?php echo date('d M, Y h:i A', strtotime($row['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted p-5">No transactions found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if($total_pages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>"><a class="page-link" href="?page=<?php echo $i; ?>&user_id=<?php echo ($_GET['user_id'] ?? ''); ?>&type=<?php echo ($_GET['type'] ?? ''); ?>"><?php echo $i; ?></a></li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>