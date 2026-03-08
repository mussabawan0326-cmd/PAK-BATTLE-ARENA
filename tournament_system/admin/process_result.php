<?php
session_start();
require_once "../config/config.php";
require_once "../includes/functions.php";

// 1. لاگ ان چیک
if (!isset($_SESSION['is_admin_logged_in'])) { 
    header("Location: admin_login.php"); 
    exit(); 
}

// 2. آئی ڈی چیک کریں
$t_id = isset($_GET['t_id']) ? intval($_GET['t_id']) : 0;

if ($t_id <= 0) {
    die("<div style='background:#050b18; color:#ff0055; padding:50px; text-align:center; font-family:sans-serif;'>
            <h2>⚠️ ایرر: ٹورنامنٹ آئی ڈی غائب ہے!</h2>
            <p>براہ کرم ٹورنامنٹ لسٹ سے 'Declare Result' پر کلک کریں۔</p>
            <a href='tournaments.php' style='color:#00f2ff; text-decoration:none;'>واپس جائیں</a>
         </div>");
}

// 3. ٹورنامنٹ ڈیٹا حاصل کریں اور کالمز چیک کریں
$query = $conn->query("SELECT * FROM tournaments WHERE id = $t_id");
$tournament = $query->fetch_assoc();

if (!$tournament) { 
    die("ٹورنامنٹ ڈیٹا بیس میں نہیں ملا!"); 
}

// 'Undefined key' سے بچنے کے لیے ڈیفالٹ ویلیوز سیٹ کریں
$entry_fee = isset($tournament['entry_fee']) ? floatval($tournament['entry_fee']) : 0;
$prize_pool = isset($tournament['prize_pool']) ? floatval($tournament['prize_pool']) : 0;
$winners_count = isset($tournament['winners']) ? intval($tournament['winners']) : 0;
$prize_details_raw = isset($tournament['prize_details']) ? $tournament['prize_details'] : '[]';

// 4. جوائننگ اور پرافٹ کیلکولیشن
$joined_res = $conn->query("SELECT COUNT(*) as total FROM participants WHERE tournament_id = $t_id");
$total_joined = ($joined_res) ? $joined_res->fetch_assoc()['total'] : 0;

$total_collection = $total_joined * $entry_fee;
$net_balance = $total_collection - $prize_pool;

// Get existing profit record if any
$existing_profit = get_match_profit($t_id);

// 5. رزلٹ سبمٹ کرنے کی لاجک
if (isset($_POST['submit_result'])) {
    $winner_ids = isset($_POST['winners']) ? $_POST['winners'] : [];
    $manual_prizes = isset($_POST['prizes']) ? $_POST['prizes'] : [];
    
    // Check if manual profit override is enabled
    $manual_override = isset($_POST['manual_override']) && $_POST['manual_override'] == 1;
    $manual_profit_value = isset($_POST['manual_profit']) ? floatval($_POST['manual_profit']) : 0;
    $profit_notes = isset($_POST['profit_notes']) ? sanitize_sql($_POST['profit_notes']) : '';

    $conn->begin_transaction();
    try {
        // Distribute prizes to winners - FIXED: Now uses 'winning' balance type
        foreach ($winner_ids as $index => $u_id) {
            if (!empty($u_id)) {
                $u_id = intval($u_id); // Security: Sanitize User ID
                $prize = isset($manual_prizes[$index]) ? floatval($manual_prizes[$index]) : 0;
                
                if ($prize > 0) {
                    // Add to user's WINNING balance (not deposit)
                    $conn->query("UPDATE users SET winning_balance = winning_balance + $prize WHERE id = $u_id");

                    // --- FIXED TRANSACTION LOG - Using 'winning' balance type ---
                    $description = "Prize for winning match: " . $tournament['title'];
                    $trans_stmt = $conn->prepare("INSERT INTO transactions (user_id, amount, type, balance_type, description, reference_id) VALUES (?, ?, 'prize', 'winning', ?, ?)");
                    $trans_stmt->bind_param("idsi", $u_id, $prize, $description, $t_id);
                    $trans_stmt->execute();
                }
            }
        }
        
        // Calculate actual prize distributed
        $actual_prize_distributed = array_sum(array_map('floatval', $manual_prizes));
        
        // Recalculate net balance with actual prizes
        $actual_net_balance = $total_collection - $actual_prize_distributed;
        
        // Save profit to database - THIS WAS MISSING BEFORE!
        $profit_result = save_match_profit($t_id, $_SESSION['admin_id'] ?? 0);
        
        // If manual override is enabled, update profit
        if ($manual_override && $manual_profit_value !== 0) {
            update_manual_profit($t_id, $manual_profit_value, $profit_notes, $_SESSION['admin_id'] ?? 0);
        }
        
        // ٹورنامنٹ کا اسٹیٹس مکمل کرنا
        $conn->query("UPDATE tournaments SET status = 'completed', total_entry_collected = $total_collection, total_prize_distributed = $actual_prize_distributed, profit_status = 'calculated' WHERE id = $t_id");
        
        $conn->commit();
        
        // Show success message with profit details
        $profit_display = $manual_override ? $manual_profit_value : ($profit_result['profit'] ?? $actual_net_balance);
        echo "<script>
            alert('نتیجہ کامیابی سے جاری کر دیا گیا!\\n\\nکل جمع: Rs. $total_collection\\nانعامات: Rs. $actual_prize_distributed\\nمنافع: Rs. $profit_display');
            window.location='tournaments.php';
        </script>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "Error: " . $e->getMessage();
    }
}

// Handle cancellation
if (isset($_POST['cancel_match'])) {
    $cancel_reason = isset($_POST['cancel_reason']) ? sanitize_sql($_POST['cancel_reason']) : 'No reason provided';
    
    $cancel_result = cancel_match($t_id, $cancel_reason, $_SESSION['admin_id'] ?? 0);
    
    if (isset($cancel_result['success'])) {
        echo "<script>
            alert('میچ کامیابی سے کینسل ہو گیا!\\n\\nریفنڈ شدہ کھلاڑی: " . $cancel_result['refunded_players'] . "\\nکل ریفنڈ: Rs. " . $cancel_result['total_refund'] . "');
            window.location='tournaments.php';
        </script>";
    } else {
        echo "<script>alert('ایرر: " . $cancel_result['error'] . "');</script>";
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
        .status-badge { font-size: 0.9rem; padding: 10px; border-radius: 8px; display: block; text-align: center; font-weight: bold; }
        .loss-bg { background: rgba(255, 0, 85, 0.1); color: #ff0055; border: 1px solid #ff0055; }
        .profit-bg { background: rgba(0, 242, 255, 0.1); color: #00f2ff; border: 1px solid #00f2ff; }
        .form-select, .form-control { 
            background: rgba(0, 0, 0, 0.3); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            color: white; 
            border-radius: 10px;
        }
        .form-select:focus, .form-control:focus {
            background: rgba(0, 0, 0, 0.4);
            border-color: #00f2ff;
            box-shadow: 0 0 10px rgba(0, 242, 255, 0.2);
            color: white;
        }
        .btn-submit-pro {
            padding: 14px;
            min-height: 52px;
            font-family: 'Orbitron', sans-serif;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: transform 0.2s ease;
        }
        .btn-submit-pro:active { transform: scale(0.97); }
        .manual-override-section {
            background: rgba(255, 165, 0, 0.1);
            border: 1px solid orange;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
        }
        .cancel-section {
            background: rgba(255, 0, 85, 0.1);
            border: 1px solid #ff0055;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
        }
    </style>
</head>
<body class="p-4">

<div class="container">
    <h3 class="text-info mb-4 text-center"><i class="fas fa-trophy text-warning"></i> میچ رزلٹ: <?php echo htmlspecialchars($tournament['title']); ?></h3>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="profit-card p-4 shadow">
                <h5 class="text-warning mb-3"><i class="fas fa-chart-line me-2"></i> فنانشل رپورٹ</h5>
                <hr class="bg-secondary">
                <div class="d-flex justify-content-between mb-2 text-muted"><span>کل کھلاڑی:</span> <span><?php echo $total_joined; ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span>کل جمع رقم:</span> <span>Rs. <?php echo number_format($total_collection); ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span>پرائز پول:</span> <span class="text-danger">- Rs. <?php echo number_format($prize_pool); ?></span></div>
                <hr class="bg-secondary">
                
                <?php if($net_balance >= 0): ?>
                    <div class="status-badge profit-bg">منافع: Rs. <?php echo number_format($net_balance); ?></div>
                <?php else: ?>
                    <div class="status-badge loss-bg">نقصان: Rs. <?php echo number_format(abs($net_balance)); ?></div>
                <?php endif; ?>
                
                <?php if($existing_profit): ?>
                    <div class="mt-3 p-2 bg-success bg-opacity-25 rounded">
                        <small><i class="fas fa-check-circle"></i> منافع محفوظ ہوا</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card bg-dark p-4 border-secondary shadow">
                <form method="POST">
                    <h5 class="mb-4 text-info">ونرز اور انعامات کی تقسیم</h5>
                    
                    <?php 
                    $prize_list = json_decode($prize_details_raw, true);
                    for($i=0; $i < $winners_count; $i++): 
                        $default_prize = isset($prize_list[$i]) ? $prize_list[$i] : 0;
                    ?>
                    <div class="winner-row">
                        <div class="row align-items-center g-3">
                            <div class="col-md-1 text-center">
                                <span class="badge bg-info p-2">#<?php echo $i+1; ?></span>
                            </div>
                            <div class="col-md-6">
                                <select name="winners[]" class="form-select" required>
                                    <option value="">slect Player</option>
                                    <?php
                                    $players = $conn->query("SELECT u.id, u.name FROM users u JOIN participants tp ON u.id = tp.user_id WHERE tp.tournament_id = $t_id");
                                    if($players){
                                        while($p = $players->fetch_assoc()){
                                            echo "<option value='{$p['id']}'>".htmlspecialchars($p['name'])." (ID: {$p['id']})</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <input type="number" name="prizes[]" class="form-control" value="<?php echo $default_prize; ?>" required placeholder="رقم">
                            </div>
                        </div>
                    </div>
                    <?php endfor; ?>
                    
                    <!-- Manual Profit Override Section -->
                    <div class="manual-override-section">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="manualOverride" name="manual_override" value="1">
                            <label class="form-check-label text-warning" for="manualOverride">
                                <i class="fas fa-edit"></i> مینوئل منافع درست کریں
                            </label>
                        </div>
                        <div id="manualOverrideFields" style="display: none;">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">منافع کی رقم</label>
                                    <input type="number" name="manual_profit" class="form-control" placeholder="Rs. 0" step="0.01">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"> نوٹس</label>
                                    <input type="text" name="profit_notes" class="form-control" placeholder="وجہ بتائیں">
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="submit_result" class="btn btn-info btn-submit-pro w-100 fw-bold mt-3" onclick="return confirm('کیا آپ کو یقین ہے؟')">
                        <i class="fas fa-check-circle me-2"></i> رزلٹ جاری کریں
                    </button>
                </form>
                
                <!-- Cancel Match Section (Only for upcoming/ongoing matches) -->
                <?php if($tournament['status'] === 'upcoming' || $tournament['status'] === 'ongoing'): ?>
                <hr class="my-4">
                <form method="POST" onsubmit="return confirm('کیا آپ واقعی اس میچ کو کینسل کرنا چاہتے ہیں؟ تمام کھلاڑیوں کو ریفنڈ ہو جائے گا!')">
                    <div class="cancel-section">
                        <h6 class="text-danger mb-3"><i class="fas fa-times-circle"></i> میچ کینسل کریں</h6>
                        <div class="mb-3">
                            <label class="form-label">وجہ (اختیاری)</label>
                            <input type="text" name="cancel_reason" class="form-control" placeholder="میچ کینسل ہونے کی وجہ">
                        </div>
                        <button type="submit" name="cancel_match" class="btn btn-danger w-100">
                            <i class="fas fa-ban me-2"></i> میچ کینسل کریں اور ریفنڈ دیں
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle manual override fields
    document.getElementById('manualOverride').addEventListener('change', function() {
        var fields = document.getElementById('manualOverrideFields');
        fields.style.display = this.checked ? 'block' : 'none';
    });
</script>

</body>
</html>

