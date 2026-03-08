<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../config/config.php";
require_once "../includes/functions.php";

if(!isset($_SESSION['user_id'])){
    header("Location: ../auth/login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Activity History | PAK BATTLE ARENA</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        :root {
            --primary-neon: #00f2ff;
            --secondary-neon: #7000ff;
            --bg-black: #08080c;
            --card-glass: rgba(255, 255, 255, 0.05);
        }

        body { 
            background-color: var(--bg-black) !important; 
            color: #ffffff !important; 
            font-family: 'Poppins', sans-serif;
            padding-bottom: 90px;
            min-height: 100vh;
        }

        .header-section {
            background: linear-gradient(180deg, rgba(112, 0, 255, 0.15) 0%, transparent 100%);
            padding: 40px 20px 25px;
            text-align: center;
        }

        .page-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.5rem;
            color: var(--primary-neon);
            text-shadow: 0 0 10px rgba(0, 242, 255, 0.3);
        }

        /* Tabs Styling */
        .nav-tabs { 
            border: none; 
            background: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 5px;
            margin: 20px 15px;
        }
        
        .nav-tabs .nav-link { 
            color: #888 !important; 
            border: none !important;
            border-radius: 12px !important;
            padding: 10px;
            font-weight: 600;
        }
        
        .nav-tabs .nav-link.active { 
            background: var(--primary-neon) !important; 
            color: #000 !important; 
        }

        /* Card Styling */
        .history-card {
            background: var(--card-glass);
            backdrop-filter: blur(10px);
            border-radius: 18px;
            padding: 16px;
            margin: 0 15px 12px;
            border: 1px solid rgba(255,255,255,0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: 0.3s;
        }

        .history-card:hover { border-color: var(--primary-neon); }

        .history-status .amount { font-weight: bold; font-size: 1rem; }
        .text-success { color: #00ff88 !important; }
        .text-danger { color: #ff4444 !important; }

        /* Modal Customization */
        .modal-content {
            background: #111;
            border: 1px solid var(--primary-neon);
            border-radius: 20px;
        }
    </style>
</head>
<body>

<div class="header-section">
    <h2 class="page-title">Activity</h2>
    <p class="text-muted small">Track matches and payments</p>
</div>

<ul class="nav nav-tabs nav-fill" id="historyTab" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" id="matches-tab" data-bs-toggle="tab" data-bs-target="#matches" type="button">Matches</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments" type="button">Payments</button>
    </li>
</ul>

<div class="tab-content" id="historyTabContent">
    <div class="tab-pane fade show active" id="matches">
        <?php
        // SQL Injection fix: prepared statement
        $m_sql = "SELECT t.title, t.entry_fee, t.status, p.joined_at
                  FROM participants p
                  JOIN tournaments t ON p.tournament_id = t.id
                  WHERE p.user_id = ?
                  ORDER BY p.joined_at DESC";
        $m_stmt = $conn->prepare($m_sql);
        $m_stmt->bind_param("i", $user_id);
        $m_stmt->execute();
        $m_res = $m_stmt->get_result();
        
        if($m_res && $m_res->num_rows > 0):
            while($match = $m_res->fetch_assoc()): ?>
                <div class="history-card">
                    <div>
                        <h6 class="mb-1"><?php echo htmlspecialchars($match['title']); ?></h6>
                        <small class="text-muted"><?php echo date('d M, Y', strtotime($match['joined_at'])); ?></small>
                    </div>
                    <div class="text-end">
                        <span class="d-block amount text-info">PKR <?php echo number_format($match['entry_fee'], 0); ?></span>
                        <small class="badge bg-secondary"><?php echo ucfirst($match['status']); ?></small>
                    </div>
                </div>
            <?php endwhile; 
        else: echo '<div class="text-center p-5 text-muted">No matches found</div>'; endif; ?>
    </div>

    <div class="tab-pane fade" id="payments">
        <?php
        // SQL Injection fix: prepared statement
        $p_sql = "(SELECT amount, payment_method as method, status, created_at, 'Deposit' as type, transaction_id as details FROM deposits WHERE user_id = ?)
                  UNION ALL
                  (SELECT amount, method, status, created_at, 'Withdraw' as type, account_number as details FROM withdrawals WHERE user_id = ?)
                  UNION ALL
                  (SELECT amount, 'Match Win' as method, 'approved' as status, created_at, 'Prize' as type, reference_id as details FROM transactions WHERE user_id = ? AND type = 'prize')
                  ORDER BY created_at DESC";
        $p_stmt = $conn->prepare($p_sql);
        $p_stmt->bind_param("iii", $user_id, $user_id, $user_id);
        $p_stmt->execute();
        $p_res = $p_stmt->get_result();

        if($p_res && $p_res->num_rows > 0):
            while($pay = $p_res->fetch_assoc()): ?>
                <?php
                    // FIXED: Display proper transaction type labels
                    $displayType = $pay['type'];
                    if ($pay['type'] === 'Prize') {
                        $displayType = 'Winning'; // Show "Winning" instead of "Prize"
                    }
                    
                    // XSS-safe JS string encoding for reliable modal triggering
                    $jsPayType = json_encode((string)$displayType, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
                    $jsPayAmount = json_encode((string)$pay['amount'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
                    $jsPayMethod = json_encode((string)$pay['method'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
                    $jsPayDate = json_encode(date('d M, Y h:i A', strtotime($pay['created_at'])), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
                    $jsPayStatus = json_encode((string)$pay['status'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
                    $jsPayDetails = json_encode((string)$pay['details'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
                ?>
                <div class="history-card" role="button" tabindex="0"
                     onclick="showPaymentDetails(<?php echo $jsPayType; ?>, <?php echo $jsPayAmount; ?>, <?php echo $jsPayMethod; ?>, <?php echo $jsPayDate; ?>, <?php echo $jsPayStatus; ?>, <?php echo $jsPayDetails; ?>)">
                    <div>
                        <h6 class="mb-1"><?php echo htmlspecialchars($displayType); ?> <small>(<?php echo htmlspecialchars($pay['method']); ?>)</small></h6>
                        <small class="text-muted"><?php echo date('d M, h:i A', strtotime($pay['created_at'])); ?></small>
                    </div>
                    <div class="text-end">
                        <?php 
                        // FIXED: Show green for deposits and prizes/winnings (income), red for withdrawals (expense)
                        $isIncome = ($pay['type'] === 'Deposit' || $pay['type'] === 'Prize' || $displayType === 'Winning');
                        ?>
                        <span class="amount <?php echo $isIncome ? 'text-success' : 'text-danger'; ?>">
                            <?php echo $isIncome ? '+' : '-'; ?> PKR <?php echo number_format($pay['amount'], 0); ?>
                        </span>
                        <small class="d-block text-muted" style="font-size: 10px;"><?php echo strtoupper($pay['status']); ?></small>
                    </div>
                </div>
            <?php endwhile; 
        else: echo '<div class="text-center p-5 text-muted">No transactions found</div>'; endif; ?>
    </div>
</div>

<div class="modal fade" id="paymentModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0">
        <h5 class="modal-title text-info">Transaction Receipt</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex justify-content-between mb-2"><span>Type:</span> <span id="modal-type" class="fw-bold"></span></div>
        <div class="d-flex justify-content-between mb-2"><span>Amount:</span> <span id="modal-amount" class="text-warning fw-bold"></span></div>
        <div class="d-flex justify-content-between mb-2"><span>Method:</span> <span id="modal-method"></span></div>
        <div class="d-flex justify-content-between mb-2"><span>Date:</span> <span id="modal-date" class="small"></span></div>
        <div class="d-flex justify-content-between mb-2"><span>Status:</span> <span id="modal-status" class="badge bg-dark"></span></div>
        <hr class="opacity-25">
        <div class="small text-muted">Transaction ID/Details:</div>
        <div id="modal-details" class="text-info font-monospace"></div>
      </div>
    </div>
  </div>
</div>

<?php include_once "../includes/layout/footer.php"; ?>
