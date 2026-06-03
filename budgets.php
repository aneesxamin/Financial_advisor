<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';
require_once 'language_helper.php';

$user_id = (int)$_SESSION['user_id'];

// Current month
$current_month = date('Y-m-01');

$error = '';
$success = '';

// Add / Update Budget
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = trim($_POST['category'] ?? '');
    $budget_amount = floatval($_POST['budget_amount'] ?? 0);

    if ($category && $budget_amount > 0) {
        $check = $conn->prepare("SELECT id FROM budgets WHERE user_id = ? AND category = ? AND month = ?");
        $check->bind_param("iss", $user_id, $category, $current_month);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE budgets SET budget_amount = ? WHERE user_id = ? AND category = ? AND month = ?");
            $stmt->bind_param("diss", $budget_amount, $user_id, $category, $current_month);
            $success = "Budget updated successfully!";
        } else {
            $stmt = $conn->prepare("INSERT INTO budgets (user_id, category, budget_amount, month) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isds", $user_id, $category, $budget_amount, $current_month);
            $success = "Budget added successfully!";
        }

        $stmt->execute();
        $stmt->close();
        $check->close();
    } else {
        $error = "Please enter valid category and amount.";
    }
}

// Fetch Budgets + Spending
$stmt = $conn->prepare("SELECT category, budget_amount FROM budgets WHERE user_id = ? AND month = ?");
$stmt->bind_param("is", $user_id, $current_month);
$stmt->execute();
$result = $stmt->get_result();

$budgets = [];

while ($row = $result->fetch_assoc()) {
    $spent_stmt = $conn->prepare("
        SELECT SUM(amount) AS spent 
        FROM transactions 
        WHERE user_id = ? 
        AND type = 'expense' 
        AND category = ?
        AND date >= ? 
        AND date < DATE_ADD(?, INTERVAL 1 MONTH)
    ");
    $spent_stmt->bind_param("isss", $user_id, $row['category'], $current_month, $current_month);
    $spent_stmt->execute();
    $spent = $spent_stmt->get_result()->fetch_assoc()['spent'] ?? 0;
    $spent_stmt->close();

    $percentage = ($row['budget_amount'] > 0) ? ($spent / $row['budget_amount']) * 100 : 0;
    $remaining = $row['budget_amount'] - $spent;

    $bar_color = $percentage > 100 ? 'red' : ($percentage > 80 ? 'orange' : 'green');

    $budgets[] = [
        'category' => $row['category'],
        'budget_amount' => $row['budget_amount'],
        'spent_amount' => $spent,
        'remaining' => $remaining,
        'percentage' => $percentage,
        'bar_color' => $bar_color
    ];
}
$stmt->close();

// Saving Progress
$income_q = $conn->prepare("SELECT SUM(amount) AS income FROM transactions WHERE user_id = ? AND type = 'income'");
$income_q->bind_param("i", $user_id);
$income_q->execute();
$total_income = $income_q->get_result()->fetch_assoc()['income'] ?? 0;
$income_q->close();

$expense_q = $conn->prepare("SELECT SUM(amount) AS expense FROM transactions WHERE user_id = ? AND type = 'expense'");
$expense_q->bind_param("i", $user_id);
$expense_q->execute();
$total_expense = $expense_q->get_result()->fetch_assoc()['expense'] ?? 0;
$expense_q->close();

$savings = $total_income - $total_expense;
$saving_percentage = ($total_income > 0) ? ($savings / $total_income) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="<?php echo $lang ?? 'en'; ?>" dir="<?php echo ($lang ?? 'en') === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __("Budget Planner"); ?> - MyFinance</title>
    <link rel="stylesheet" href="style.css">

    <style>
        body.page-transactions {
            margin: 0;
            overflow-x: hidden;
        }

        /* Sidebar + FAB styles (same as other pages) */
        .fab-hamburger {
            position: fixed;
            right: 18px;
            bottom: 18px;
            width: 56px;
            height: 56px;
            border-radius: 18px;
            background: linear-gradient(135deg, var(--primary), var(--primary2));
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1002;
            border: 1px solid rgba(255,255,255,.12);
        }
        .fab-hamburger span,
        .fab-hamburger:before,
        .fab-hamburger:after {
            content: '';
            width: 22px;
            height: 2px;
            background: #071224;
            display: block;
            border-radius: 2px;
            position: absolute;
        }
        .fab-hamburger:before { transform: translateY(-7px); }
        .fab-hamburger:after { transform: translateY(7px); }

        .sidebar {
            position: fixed;
            top: 0;
            left: -320px;
            width: 300px;
            height: 100vh;
            background: rgba(10,18,32,.92);
            border-right: 1px solid rgba(255,255,255,.10);
            backdrop-filter: blur(10px);
            padding: 18px;
            z-index: 1003;
            transition: left .25s ease;
        }
        .sidebar.active { left: 0; }

        .sidebar h2 { margin: 10px 0 12px; font-size: 20px; }

        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 12px 0;
            display: grid;
            gap: 8px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 14px;
            color: rgba(234,240,255,.92);
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.10);
            text-decoration: none;
        }
        .sidebar a:hover {
            background: rgba(79,140,255,.10);
            border-color: rgba(79,140,255,.22);
        }

        .logout-btn {
            display: block;
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 14px;
            text-align: center;
            background: rgba(255,92,122,.16);
            border: 1px solid rgba(255,92,122,.24);
            color: #ffd3dc;
            font-weight: 800;
            text-decoration: none;
        }

        .sidebar-close {
            position: absolute;
            right: 12px;
            top: 10px;
            width: 36px;
            height: 36px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.12);
            color: #ffffff;
            font-size: 28px;
        }

        .backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.55);
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease;
            z-index: 1001;
        }
        .backdrop.active {
            opacity: 1;
            pointer-events: auto;
        }

        /* Budget specific styles */
        .budget-card {
            margin: 22px 0;
            padding: 18px;
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,.12);
            background: rgba(255,255,255,.05);
            box-shadow: 0 8px 20px rgba(0,0,0,.25);
        }
    </style>
</head>

<body class="page-transactions">

<!-- Floating Hamburger -->
<div class="fab-hamburger" id="fab-hamburger">
  <span></span>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-close" id="sidebar-close">×</div>
  <h2>MyFinance</h2>
  <ul>
    <li><a href="user_page.php">🏠 <?php echo __("Dashboard"); ?></a></li>
    <li><a href="transactions.php">💰 <?php echo __("Income & Expense"); ?></a></li>
    <li class="active"><a href="budgets.php">📊 <?php echo __("Budget Planner"); ?></a></li>
    <li><a href="goals.php">🎯 <?php echo __("Goals"); ?></a></li>
    <li><a href="debts.php">💳 <?php echo __("Debts & Loans"); ?></a></li>
    <li><a href="investments.php">📈 <?php echo __("Investments"); ?></a></li>
    <li><a href="spending_analysis.php">📊 <?php echo __("Spending Analysis"); ?></a></li>
    <li><a href="languages.php">🌐 <?php echo __("Multi-Language"); ?></a></li>
  </ul>
  <a href="logout.php" class="logout-btn"><?php echo __("Logout"); ?></a>
</div>

<!-- Backdrop -->
<div class="backdrop" id="backdrop"></div>

<div class="container">
    <div class="form-box active">
        <h2>📊 <?php echo __("Budget Planner"); ?></h2>
        <p>Current Month: <?php echo date('F Y'); ?></p>

        <?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if ($success): ?><p style="color: green; text-align: center;"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>

        <!-- Add/Update Budget Form -->
        <form method="post" class="budget-form">
            <input type="text" name="category" placeholder="Category (e.g., Food, Transport)" required>
            <input type="number" step="0.01" name="budget_amount" placeholder="Budget Amount" required>
            <button type="submit"><?php echo __("Set / Update Budget"); ?></button>
        </form>

        <!-- Budget Cards -->
        <?php if (count($budgets) > 0): ?>
            <?php foreach ($budgets as $b): ?>
                <div class="budget-card">
                    <h4><?php echo htmlspecialchars($b['category']); ?></h4>
                    <p><strong>Budget:</strong> <?php echo formatMoney($b['budget_amount']); ?></p>
                    <p><strong>Spent:</strong> <?php echo formatMoney($b['spent_amount']); ?></p>
                    <p><strong>Remaining:</strong> <?php echo formatMoney($b['remaining']); ?></p>

                    <div class="budget-progress">
                        <span style="width:<?php echo min(100, $b['percentage']); ?>%; background:<?php echo $b['bar_color']; ?>;"></span>
                    </div>
                    <p class="budget-status"><?php echo round($b['percentage'], 1); ?>% used</p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:center; color:#888; padding:30px;">No budgets set for this month yet.</p>
        <?php endif; ?>

        <!-- Saving Progress -->
        <div class="analysis-card" style="margin-top:30px;">
            <h3>Saving Progress</h3>
            <p><strong>Total Income:</strong> <?php echo formatMoney($total_income); ?></p>
            <p><strong>Total Expenses:</strong> <?php echo formatMoney($total_expense); ?></p>
            <p><strong>Total Savings:</strong> <?php echo formatMoney($savings); ?></p>
            <p><strong>Saving Rate:</strong> <?php echo round($saving_percentage, 1); ?>%</p>
        </div>

        <div style="text-align: center; margin: 40px 0;">
            <a href="user_page.php">← <?php echo __("Back to Dashboard"); ?></a>
        </div>
    </div>
</div>

<script>
// Hamburger & Sidebar JS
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