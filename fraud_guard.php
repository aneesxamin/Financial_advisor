<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';
require_once 'language_helper.php';

$user_id = (int)$_SESSION['user_id'];
$error = '';
$success = '';

// Run Fraud Analysis
$flagged = [];
$total_transactions = 0;
$suspicious_count = 0;

// Fetch all user transactions
$stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC, created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$transactions = [];
$category_stats = [];

while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
    $total_transactions++;

    $cat = $row['category'];
    if (!isset($category_stats[$cat])) {
        $category_stats[$cat] = ['amounts' => [], 'count' => 0, 'total' => 0];
    }
    $category_stats[$cat]['amounts'][] = (float)$row['amount'];
    $category_stats[$cat]['count']++;
    $category_stats[$cat]['total'] += (float)$row['amount'];
}

$stmt->close();

// Fraud Detection Logic
foreach ($transactions as $t) {
    $amount = (float)$t['amount'];
    $cat = $t['category'];
    $is_suspicious = false;
    $reason = [];

    // Get category statistics
    if (isset($category_stats[$cat]) && $category_stats[$cat]['count'] > 1) {
        $avg = $category_stats[$cat]['total'] / $category_stats[$cat]['count'];
        $std_dev = 0;
        foreach ($category_stats[$cat]['amounts'] as $a) {
            $std_dev += pow($a - $avg, 2);
        }
        $std_dev = sqrt($std_dev / $category_stats[$cat]['count']);

        // Rule 1: Unusually high amount (3x average)
        if ($amount > $avg * 3 && $avg > 0) {
            $is_suspicious = true;
            $reason[] = "Unusually high amount (3x average)";
        }

        // Rule 2: Very large transaction
        if ($amount > 50000) {
            $is_suspicious = true;
            $reason[] = "Very large single transaction";
        }
    }

    // Rule 3: High frequency spending (if more than 5 transactions in same category)
    if (isset($category_stats[$cat]) && $category_stats[$cat]['count'] > 5) {
        if ($amount > 1000) {
            $is_suspicious = true;
            $reason[] = "High frequency spending detected";
        }
    }

    if ($is_suspicious) {
        $suspicious_count++;
        $flagged[] = array_merge($t, [
            'reason' => implode(" + ", $reason),
            'risk_level' => $amount > 100000 ? 'High' : 'Medium'
        ]);
    }
}

$risk_level = $suspicious_count > 3 ? 'High' : ($suspicious_count > 1 ? 'Medium' : 'Low');
?>

<!DOCTYPE html>
<html lang="<?php echo $lang ?? 'en'; ?>" dir="<?php echo ($lang ?? 'en') === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __("Fraud Guard"); ?> - MyFinance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .fraud-card {
            background: linear-gradient(180deg, #1a1a2e, #16213e);
            border: 2px solid #ff5c7a;
            border-radius: 16px;
            padding: 25px;
            margin: 20px 0;
        }
        .risk-high { color: #ff5c7a; font-weight: bold; }
        .risk-medium { color: #ffcc66; font-weight: bold; }
        .risk-low { color: #1ec98b; font-weight: bold; }
        
        .flagged-item {
            background: rgba(255,92,122,0.08);
            border-left: 5px solid #ff5c7a;
            padding: 18px;
            margin: 15px 0;
            border-radius: 8px;
        }
        .safe-badge {
            background: rgba(30,201,139,0.15);
            color: #1ec98b;
            padding: 12px 20px;
            border-radius: 12px;
            text-align: center;
            font-size: 18px;
            margin: 30px 0;
        }
    </style>
</head>
<body class="page-transactions">

<!-- Floating Hamburger + Sidebar -->
<div class="fab-hamburger" id="fab-hamburger"><span></span></div>
<div class="sidebar" id="sidebar">
  <div class="sidebar-close" id="sidebar-close">×</div>
  <h2>MyFinance</h2>
  <ul>
    <li><a href="user_page.php">🏠 <?php echo __("Dashboard"); ?></a></li>
    <li><a href="transactions.php">💰 <?php echo __("Income & Expense"); ?></a></li>
    <li><a href="budgets.php">📊 <?php echo __("Budget Planner"); ?></a></li>
    <li><a href="goals.php">🎯 <?php echo __("Goals"); ?></a></li>
    <li><a href="debts.php">💳 <?php echo __("Debts & Loans"); ?></a></li>
    <li><a href="investments.php">📈 <?php echo __("Investments"); ?></a></li>
    <li><a href="spending_analysis.php">📊 <?php echo __("Spending Analysis"); ?></a></li>
    <li class="active"><a href="fraud_guard.php">🛡️ <?php echo __("Fraud Guard"); ?></a></li>
    <li><a href="languages.php">🌐 <?php echo __("Multi-Language"); ?></a></li>
  </ul>
  <a href="logout.php" class="logout-btn"><?php echo __("Logout"); ?></a>
</div>
<div class="backdrop" id="backdrop"></div>

<div class="container">
    <div class="form-box active">
        <h2>🛡️ Fraud Guard</h2>
        <p>AI-powered transaction monitoring &amp; fraud detection system</p>

        <div class="fraud-card">
            <h3>Risk Summary</h3>
            <p><strong>Overall Risk Level:</strong> 
                <span class="risk-<?php echo strtolower($risk_level); ?>"><?php echo $risk_level; ?></span>
            </p>
            <p><strong>Total Transactions Analyzed:</strong> <?php echo $total_transactions; ?></p>
            <p><strong>Suspicious Transactions Detected:</strong> <strong><?php echo $suspicious_count; ?></strong></p>
        </div>

        <?php if ($suspicious_count > 0): ?>
            <h3>🚨 Flagged Transactions</h3>
            <?php foreach ($flagged as $f): ?>
                <div class="flagged-item">
                    <strong><?php echo htmlspecialchars($f['category']); ?></strong> — 
                    Rs. <?php echo number_format($f['amount'], 2); ?> 
                    (<?php echo $f['date']; ?>)
                    <br><br>
                    <small><strong>Reason:</strong> <?php echo htmlspecialchars($f['reason']); ?></small><br>
                    <small><strong>Risk:</strong> <span class="risk-<?php echo strtolower($f['risk_level']); ?>"><?php echo $f['risk_level']; ?></span></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="safe-badge">
                ✅ No suspicious activity detected.<br>
                Your account is currently secure.
            </div>
        <?php endif; ?>

        <div style="text-align:center; margin:35px 0;">
            <button onclick="location.reload()" style="background:#4f8cff; color:white; padding:14px 28px; border:none; border-radius:12px; font-size:16px; cursor:pointer;">
                🔄 Rescan All Transactions
            </button>
        </div>

        <div style="text-align: center; margin-top: 40px;">
            <a href="user_page.php">← <?php echo __("Back to Dashboard"); ?></a>
        </div>
    </div>
</div>

<script>
// Sidebar functionality
const hamburger = document.getElementById('fab-hamburger');
const sidebar = document.getElementById('sidebar');
const backdrop = document.getElementById('backdrop');
const closeBtn = document.getElementById('sidebar-close');

if (hamburger && sidebar && backdrop && closeBtn) {
    hamburger.addEventListener('click', () => {
        sidebar.classList.toggle('active');
        backdrop.classList.toggle('active');
    });
    backdrop.addEventListener('click', () => {
        sidebar.classList.remove('active');
        backdrop.classList.remove('active');
    });
    closeBtn.addEventListener('click', () => {
        sidebar.classList.remove('active');
        backdrop.classList.remove('active');
    });
}
</script>
</body>
</html>