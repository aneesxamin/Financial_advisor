<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';

$user_id = (int)$_SESSION['user_id'];

// Handle language & currency change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['language'])) {
        $_SESSION['language'] = in_array($_POST['language'], ['en', 'ur']) ? $_POST['language'] : 'en';
    }
    if (isset($_POST['currency'])) {
        $_SESSION['currency'] = in_array($_POST['currency'], ['PKR', 'USD']) ? $_POST['currency'] : 'PKR';
    }
    header("Location: languages.php");
    exit();
}

// Default values
$lang = $_SESSION['language'] ?? 'en';
$currency = $_SESSION['currency'] ?? 'PKR';

// Simple translation function
function __($text) {
    global $lang;
    $translations = [
        'en' => [
            'Dashboard' => 'Dashboard',
            'Income & Expense' => 'Income & Expense',
            'Budget Planner' => 'Budget Planner',
            'Goals' => 'Goals',
            'Debts & Loans' => 'Debts & Loans',
            'Investments' => 'Investments',
            'Spending Analysis' => 'Spending Analysis',
            'AI Finance Assistant' => 'AI Finance Assistant',
            'Multi-Language' => 'Multi-Language',
            'Logout' => 'Logout',
            'Total Remaining Debt' => 'Total Remaining Debt',
            'Monthly Payment' => 'Monthly Payment',
            // Add more as needed
        ],
        'ur' => [
            'Dashboard' => 'ڈیش بورڈ',
            'Income & Expense' => 'آمدنی اور خرچ',
            'Budget Planner' => 'بجٹ پلانر',
            'Goals' => 'مقاصد',
            'Debts & Loans' => 'قرضے اور لون',
            'Investments' => 'سرمایہ کاری',
            'Spending Analysis' => 'اخراجات کا تجزیہ',
            'AI Finance Assistant' => 'اے آئی فنانس اسسٹنٹ',
            'Multi-Language' => 'کثیر اللسان',
            'Logout' => 'لاگ آؤٹ',
            'Total Remaining Debt' => 'کل باقی قرض',
            'Monthly Payment' => 'ماہانہ ادائیگی',
        ]
    ];
    return $translations[$lang][$text] ?? $text;
}

// Currency symbol
function getCurrencySymbol() {
    global $currency;
    return $currency === 'USD' ? '$' : 'Rs.';
}

// Format amount
function formatMoney($amount) {
    global $currency;
    $symbol = getCurrencySymbol();
    $formatted = number_format($amount, 2);
    return $currency === 'PKR' ? "$symbol $formatted" : "$symbol$formatted";
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __("Multi-Language"); ?> - MyFinance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .lang-card {
            background: linear-gradient(180deg, var(--panel), var(--panel2));
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 30px;
            margin: 20px 0;
        }
        .flag {
            font-size: 48px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body class="page-transactions">

<!-- Floating Hamburger + Sidebar (same as other pages) -->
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
        <li class="active"><a href="languages.php">🌐 <?php echo __("Multi-Language"); ?></a></li>
    </ul>
    <a href="logout.php" class="logout-btn"><?php echo __("Logout"); ?></a>
</div>
<div class="backdrop" id="backdrop"></div>

<div class="container">
    <div class="form-box active">
        <h2>🌐 <?php echo __("Multi-Language"); ?></h2>
        <p>Choose your preferred language and currency</p>

        <div class="lang-card">
            <h3>Language</h3>
            <form method="POST">
                <select name="language" style="width:100%; padding:12px; margin:10px 0;">
                    <option value="en" <?php echo $lang === 'en' ? 'selected' : ''; ?>>English</option>
                    <option value="ur" <?php echo $lang === 'ur' ? 'selected' : ''; ?>>اردو (Urdu)</option>
                </select>
                <button type="submit">Save Language</button>
            </form>
        </div>

        <div class="lang-card">
            <h3>Currency</h3>
            <form method="POST">
                <select name="currency" style="width:100%; padding:12px; margin:10px 0;">
                    <option value="PKR" <?php echo $currency === 'PKR' ? 'selected' : ''; ?>>PKR - Pakistani Rupee (Rs.)</option>
                    <option value="USD" <?php echo $currency === 'USD' ? 'selected' : ''; ?>>USD - US Dollar ($)</option>
                </select>
                <button type="submit">Save Currency</button>
            </form>
        </div>

        <div style="margin-top:30px; padding:20px; background:rgba(255,255,255,0.05); border-radius:12px;">
            <h4>Current Settings</h4>
            <p><strong>Language:</strong> <?php echo $lang === 'en' ? 'English' : 'اردو'; ?></p>
            <p><strong>Currency:</strong> <?php echo $currency; ?> <?php echo getCurrencySymbol(); ?></p>
        </div>

        <div style="text-align:center; margin-top:40px;">
            <a href="user_page.php">← Back to Dashboard</a>
        </div>
    </div>
</div>

<script>
// Sidebar JS (same as other pages)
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