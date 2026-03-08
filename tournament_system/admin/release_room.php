<?php
session_start();
require_once "../config/config.php";
require_once "../includes/functions.php";

if (!isset($_SESSION['is_admin_logged_in'])) { 
    header("Location: admin_login.php"); 
    exit(); 
}

$t_id = isset($_GET['t_id']) ? intval($_GET['t_id']) : 0;

if ($t_id <= 0) {
    die("<div style='background:#050b18; color:#ff0055; padding:50px; text-align:center;'><h2>⚠️ ایرر: ٹورنامنٹ آئی ڈی غائب ہے!</h2><a href='tournaments.php' style='color:#00f2ff;'>واپس جائیں</a></div>");
}

$query = $conn->query("SELECT * FROM tournaments WHERE id = $t_id");
$tournament = $query->fetch_assoc();

if (!$tournament) { die("ٹورنامنٹ ڈیٹا بیس میں نہیں ملا!"); }

// Undefined Key سے بچنے کے لیے سیف ویلیوز
$entry_fee = isset($tournament['entry_fee']) ? floatval($tournament['entry_fee']) : 0;
$prize_pool = isset($tournament['prize_pool']) ? floatval($tournament['prize_pool']) : 0;
$winners_count = isset($tournament['winners']) ? intval($tournament['winners']) : 0;
$prize_details_raw = isset($tournament['prize_details']) ? $tournament['prize_details'] : '[]';

// پارٹیسیپنٹس کی تعداد
$joined_res = $conn->query("SELECT COUNT(*) as total FROM participants WHERE tournament_id = $t_id");
$total_joined = ($joined_res) ? $joined_res->fetch_assoc()['total'] : 0;

$total_collection = $total_joined * $entry_fee;
$net_balance = $total_collection - $prize_pool;

if (isset($_POST['submit_result'])) {
    $winner_ids = isset($_POST['winners']) ? $_POST['winners'] : [];
    $manual_prizes = isset($_POST['prizes']) ? $_POST['prizes'] : [];

    $conn->begin_transaction();
    try {
        foreach ($winner_ids as $index => $u_id) {
            if (!empty($u_id)) {
                $u_id = intval($u_id); // Security: Sanitize User ID
                $prize = isset($manual_prizes[$index]) ? floatval($manual_prizes[$index]) : 0;
                $conn->query("UPDATE users SET winning_balance = winning_balance + $prize WHERE id = $u_id");
            }
        }
        $conn->query("UPDATE tournaments SET status = 'completed' WHERE id = $t_id");
        $conn->commit();
        echo "<script>alert('نتیجہ کامیابی سے جاری کر دیا گیا!'); window.location='tournaments.php';</script>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ur" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>Declare Result | Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Urdu:wght@400;700&display=swap');
        body { background: #050b18; color: white; font-family: 'Noto Sans Urdu', sans-serif; }
        .profit-card { background: #111a2e; border: 1px solid #00f2ff; border-radius: 15px; }
        .winner-row { background: #162035; border-radius: 12px; padding: 15px; margin-bottom: 15px; border-right: 4px solid #00f2ff; }
        .form-select, .form-control { background: #1b263b; border: 1px solid #2d3748; color: white; }
    </style>
</head>
<body class="p-4">
<div class="container">
    <h3 class="text-info mb-4 text-center"><i class="fas fa-trophy text-warning"></i> میچ رزلٹ: <?php echo htmlspecialchars($tournament['title']); ?></h3>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="profit-card p-4 shadow">
                <h5 class="text-warning mb-3">فنانشل رپورٹ</h5>
                <div class="d-flex justify-content-between mb-2"><span>کل کھلاڑی:</span> <span><?php echo $total_joined; ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span>کل جمع رقم:</span> <span>Rs. <?php echo number_format($total_collection); ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span>پرائز پول:</span> <span class="text-danger">Rs. <?php echo number_format($prize_pool); ?></span></div>
                <hr>
                <div class="text-center p-2 <?php echo ($net_balance >= 0) ? 'text-info' : 'text-danger'; ?>">
                    <strong><?php echo ($net_balance >= 0) ? "منافع" : "نقصان"; ?>: Rs. <?php echo number_format(abs($net_balance)); ?></strong>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card bg-dark p-4 border-secondary shadow">
                <form method="POST">
                    <h5 class="mb-4 text-info">ونرز منتخب کریں</h5>
                    <?php 
                    $prize_list = json_decode($prize_details_raw, true);
                    for($i=0; $i < $winners_count; $i++): 
                        $default_prize = isset($prize_list[$i]) ? $prize_list[$i] : 0;
                    ?>
                    <div class="winner-row">
                        <div class="row g-3">
                            <div class="col-md-1">#<?php echo $i+1; ?></div>
                            <div class="col-md-6">
                                <select name="winners[]" class="form-select" required>
                                    <option value="">کھلاڑی منتخب کریں</option>
                                    <?php
                                    $players = $conn->query("SELECT u.id, u.name FROM users u JOIN participants tp ON u.id = tp.user_id WHERE tp.tournament_id = $t_id");
                                    while($p = $players->fetch_assoc()){
                                        echo "<option value='{$p['id']}'>".htmlspecialchars($p['name'])." (ID: {$p['id']})</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <input type="number" name="prizes[]" class="form-control" value="<?php echo $default_prize; ?>" required>
                            </div>
                        </div>
                    </div>
                    <?php endfor; ?>
                    <button type="submit" name="submit_result" class="btn btn-info w-100 fw-bold mt-3">رزلٹ جاری کریں</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>