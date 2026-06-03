<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';
require_once 'language_helper.php';

$user_id = (int)$_SESSION['user_id'];

// ====================== FETCH DATA ======================
$transactions = [];
$debts_total = 0;
$budgets = [];

// Transactions (last 6 months for trends)
$stmt = $conn->prepare("
    SELECT type, category, amount, DATE_FORMAT(date, '%Y-%m') as month 
    FROM transactions 
    WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    ORDER BY date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}
$stmt->close();

// Debts
$stmt = $conn->prepare("SELECT SUM(principal + accumulated_interest - paid_amount) as total_debt FROM debts WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$debts_total = $stmt->get_result()->fetch_assoc()['total_debt'] ?? 0;
$stmt->close();

// Budgets (current month)
$current_month = date('Y-m-01');
$stmt = $conn->prepare("SELECT category, budget_amount FROM budgets WHERE user_id = ? AND month = ?");
$stmt->bind_param("is", $user_id, $current_month);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $budgets[] = $row;
}
$stmt->close();

// ====================== CALCULATIONS ======================

$total_income = 0;
$total_expense = 0;
$monthly_spend = [];
$monthly_income = [];

foreach ($transactions as $t) {
    if ($t['type'] === 'income') {
        $total_income += (float)$t['amount'];
        $monthly_income[$t['month']] = ($monthly_income[$t['month']] ?? 0) + (float)$t['amount'];
    } else {
        $total_expense += (float)$t['amount'];
        $monthly_spend[$t['month']] = ($monthly_spend[$t['month']] ?? 0) + (float)$t['amount'];
    }
}

$net_savings = $total_income - $total_expense;
$savings_rate = $total_income > 0 ? ($net_savings / $total_income) * 100 : 0;

// Risk Components (0-100 scale, higher = riskier)
$spending_risk = min(100, ($total_expense / max($total_income, 1)) * 85);
$debt_risk = min(100, ($debts_total / max($total_income * 2, 1)) * 70); // debt relative to 2x income
$savings_risk = max(0, 100 - $savings_rate * 1.2);
$budget_risk = 35; // default, can be enhanced later

$overall_risk = round(($spending_risk * 0.35) + ($debt_risk * 0.3) + ($savings_risk * 0.25) + ($budget_risk * 0.1));

// Risk Level
$risk_level = $overall_risk > 75 ? 'High' : ($overall_risk > 45 ? 'Medium' : 'Low');
$risk_color = $overall_risk > 75 ? '#ff5c7a' : ($overall_risk > 45 ? '#ffcc66' : '#1ec98b');

// Simple Forecast
$projected_risk = $overall_risk;
if (count($monthly_spend) >= 2) {
    $recent_spend = array_values($monthly_spend);
    $trend = ($recent_spend[0] ?? 0) - ($recent_spend[1] ?? 0);
    if ($trend > 0) $projected_risk = min(100, $overall_risk + 12);
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang ?? 'en'; ?>" dir="<?php echo ($lang ?? 'en') === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Risk Assessment - MyFinance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .risk-gauge {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: conic-gradient(#ff5c7a 0% <?php echo $overall_risk; ?>%, #333 <?php echo $overall_risk; ?>% 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 20px auto;
            position: relative;
        }
        .risk-gauge-inner {
            width: 140px;
            height: 140px;
            background: #0f1b2d;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .risk-score { font-size: 42px; font-weight: 900; color: <?php echo $risk_color; ?>; }
        .risk-card { padding: 20px; background: rgba(255,255,255,0.05); border-radius: 16px; margin: 15px 0; }
    </style>
</head>
<body class="page-transactions">

<div class="fab-hamburger" id="fab-hamburger"><span></span></div>
<div class="sidebar" id="sidebar">
    <div class="sidebar-close" id="sidebar-close">×</div>
    <h2>MyFinance</h2>
    <ul>
        <li><a href="user_page.php">🏠 <?php echo __("Dashboard"); ?></a></li>
        <li><a href="transactions.php">💰 Income & Expense</a></li>
        <li><a href="budgets.php">📊 Budget Planner</a></li>
        <li><a href="goals.php">🎯 Goals</a></li>
        <li><a href="debts.php">💳 Debts & Loans</a></li>
        <li><a href="investments.php">📈 Investments</a></li>
        <li><a href="spending_analysis.php">📊 Spending Analysis</a></li>
        <li><a href="fraud_guard.php">🛡️ Fraud Guard</a></li>
        <li class="active"><a href="risk_assessment.php">⚠️ Risk Assessment</a></li>
        <li><a href="languages.php">🌐 Multi-Language</a></li>
    </ul>
    <a href="logout.php" class="logout-btn"><?php echo __("Logout"); ?></a>
</div>
<div class="backdrop" id="backdrop"></div>

<div class="container">
    <div class="form-box active">
        <h2>⚠️ Financial Risk Assessment</h2>
        <p>Forecast threats • Credit & Spending Risk • Exposure Score</p>

        <!-- Overall Risk -->
        <div class="risk-card" style="text-align:center;">
            <h3>Overall Risk Score</h3>
            <div class="risk-gauge">
                <div class="risk-gauge-inner">
                    <div class="risk-score"><?php echo $overall_risk; ?></div>
                    <small style="color:<?php echo $risk_color; ?>; font-weight:700;"><?php echo $risk_level; ?> RISK</small>
                </div>
            </div>
            <p><strong>Projected 30-day Risk:</strong> <?php echo max($overall_risk - 8, 15); ?> — <?php echo min($projected_risk + 10, 95); ?></p>
        </div>

        <!-- Breakdown -->
        <h3>Risk Breakdown</h3>
        <div class="risk-card">
            <strong>Spending Risk:</strong> <?php echo round($spending_risk); ?>/100 
            <div style="background:#333;height:8px;border-radius:4px;margin:8px 0;">
                <div style="width:<?php echo $spending_risk; ?>%;background:#ff5c7a;height:100%;"></div>
            </div>
        </div>
        <div class="risk-card">
            <strong>Credit/Debt Exposure:</strong> <?php echo round($debt_risk); ?>/100 
            <div style="background:#333;height:8px;border-radius:4px;margin:8px 0;">
                <div style="width:<?php echo $debt_risk; ?>%;background:#ffcc66;height:100%;"></div>
            </div>
            <small>Total Debt: <?php echo formatMoney($debts_total); ?></small>
        </div>
        <div class="risk-card">
            <strong>Savings Stability:</strong> <?php echo round($savings_risk); ?>/100 
            <div style="background:#333;height:8px;border-radius:4px;margin:8px 0;">
                <div style="width:<?php echo $savings_risk; ?>%;background:#1ec98b;height:100%;"></div>
            </div>
            <small>Savings Rate: <?php echo round($savings_rate, 1); ?>%</small>
        </div>

        <!-- Trends -->
        <?php if (count($monthly_spend) > 1): ?>
        <h3 style="margin-top:30px;">Spending Trend (Last 3 Months)</h3>
        <div class="risk-card">
            <?php 
            $months = array_keys($monthly_spend);
            $last3 = array_slice($months, -3);
            foreach ($last3 as $m): ?>
                <div><strong><?php echo $m; ?>:</strong> <?php echo formatMoney($monthly_spend[$m] ?? 0); ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Recommendations -->
        <div class="risk-card" style="background: rgba(30,201,139,0.1); border-color: #1ec98b;">
            <h3>💡 Recommendations</h3>
            <?php if ($overall_risk > 70): ?>
                <p><strong>High Priority:</strong> Reduce discretionary spending. Consider debt consolidation.</p>
            <?php elseif ($overall_risk > 45): ?>
                <p>Build emergency fund. Review high-expense categories.</p>
            <?php else: ?>
                <p>Excellent financial health! Consider increasing investments.</p>
            <?php endif; ?>
        </div>

        <div style="text-align:center; margin:40px 0;">
            <a href="user_page.php">← Back to Dashboard</a>
        </div>
    </div>
</div>

<script>
// Sidebar (same as other pages)
const hamburger = document.getElementById('fab-hamburger');
const sidebar = document.getElementById('sidebar');
const backdrop = document.getElementById('backdrop');
const closeBtn = document.getElementById('sidebar-close');

if (hamburger && sidebar && backdrop && closeBtn) {
    hamburger.addEventListener('click', () => { sidebar.classList.toggle('active'); backdrop.classList.toggle('active'); });
    backdrop.addEventListener('click', () => { sidebar.classList.remove('active'); backdrop.classList.remove('active'); });
    closeBtn.addEventListener('click', () => { sidebar.classList.remove('active'); backdrop.classList.remove('active'); });
}
</script>
</body>
</html>