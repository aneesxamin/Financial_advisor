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

// Add Debt
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_debt'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $principal = floatval($_POST['principal'] ?? 0);
    $interest_rate = floatval($_POST['interest_rate'] ?? 0);
    $monthly_payment = floatval($_POST['monthly_payment'] ?? 0);
    $start_date = $_POST['start_date'] ?? date('Y-m-d');

    if ($title && $principal > 0 && $monthly_payment > 0) {
        $stmt = $conn->prepare("
            INSERT INTO debts 
            (user_id, title, description, principal, interest_rate, monthly_payment, start_date, accumulated_interest) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 0.00)
        ");
        $stmt->bind_param("issddds", $user_id, $title, $description, $principal, $interest_rate, $monthly_payment, $start_date);

        if ($stmt->execute()) {
            $success = __("Debt added successfully!");
        } else {
            $error = "Failed to save debt.";
        }
        $stmt->close();
    } else {
        $error = "Please fill required fields correctly.";
    }
}

// Record Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $debt_id = (int)$_POST['debt_id'];
    $payment_amount = floatval($_POST['payment_amount'] ?? 0);

    if ($payment_amount > 0) {
        $stmt = $conn->prepare("SELECT principal, accumulated_interest, interest_rate FROM debts WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $debt_id, $user_id);
        $stmt->execute();
        $debt = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($debt) {
            $current_balance = $debt['principal'] + $debt['accumulated_interest'];
            $monthly_interest_rate = $debt['interest_rate'] / 100 / 12;
            $interest_this_month = $current_balance * $monthly_interest_rate;

            $new_accumulated = $debt['accumulated_interest'] + $interest_this_month;

            $stmt = $conn->prepare("
                UPDATE debts 
                SET paid_amount = paid_amount + ?, 
                    accumulated_interest = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->bind_param("ddii", $payment_amount, $new_accumulated, $debt_id, $user_id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $success = __("Record a Payment") . " " . formatMoney($payment_amount) . " درج ہو گئی!";
            } else {
                $error = "Failed to record payment.";
            }
            $stmt->close();
        } else {
            $error = "Debt not found.";
        }
    } else {
        $error = "Enter a valid payment amount.";
    }
}

// Fetch debts
$stmt = $conn->prepare("SELECT * FROM debts WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$debts = [];
$total_debt = 0;
$total_monthly = 0;
$current_month = date('Y-m');

while ($debt = $result->fetch_assoc()) {
    $total_owed = $debt['principal'] + $debt['accumulated_interest'];
    $remaining = $total_owed - $debt['paid_amount'];
    $paid_progress = $total_owed > 0 ? ($debt['paid_amount'] / $total_owed) * 100 : 0;
    $months_left = $remaining > 0 && $debt['monthly_payment'] > 0 ? ceil($remaining / $debt['monthly_payment']) : 0;

    $schedule = [];
    $next_date = $debt['start_date'];
    for ($i = 1; $i <= $months_left; $i++) {
        $payment_date = date('Y-m-d', strtotime($next_date . " +$i month"));
        $payment_month = date('Y-m', strtotime($payment_date));
        $is_due = ($payment_month === $current_month);
        $schedule[] = [
            'date' => $payment_date,
            'amount' => $debt['monthly_payment'],
            'due' => $is_due,
            'month' => $payment_month
        ];
    }

    $debts[] = array_merge($debt, compact('remaining', 'paid_progress', 'months_left', 'schedule', 'total_owed'));

    $total_debt += $remaining;
    $total_monthly += $debt['monthly_payment'];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang ?? 'en'; ?>" dir="<?php echo ($lang ?? 'en') === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __("Debts & Loans"); ?> - MyFinance</title>
    <link rel="stylesheet" href="style.css">
    <!-- Your existing custom CSS for debts page remains here -->
    <style>
        /* Paste your previous dark theme / table / progress styles here if you have any custom ones */
        body { background: #000000 !important; color: #ffffff !important; margin: 0; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .form-box.active {
            background: radial-gradient(1200px 600px at 15% 10%, rgba(79,140,255,.28), transparent 60%),
                        linear-gradient(180deg, #111111, #1a1a1a);
            padding: 40px 30px; border-radius: 16px; box-shadow: 0 8px 32px rgba(0,0,0,0.6);
        }
        /* ... your other styles for schedule-dropdown, progress bar, etc. ... */
    </style>
</head>
<body>

<!-- Floating Hamburger + Sidebar (same as before) -->
<div class="fab-hamburger" id="fab-hamburger"><span></span></div>
<div class="sidebar" id="sidebar">
  <div class="sidebar-close" id="sidebar-close">×</div>
  <h2>MyFinance</h2>
  <ul>
    <li><a href="user_page.php">🏠 <?php echo __("Dashboard"); ?></a></li>
    <li><a href="transactions.php">💰 <?php echo __("Income & Expense"); ?></a></li>
    <li><a href="budgets.php">📊 <?php echo __("Budget Planner"); ?></a></li>
    <li><a href="goals.php">🎯 <?php echo __("Goals"); ?></a></li>
    <li class="active"><a href="debts.php">💳 <?php echo __("Debts & Loans"); ?></a></li>
    <li><a href="investments.php">📈 <?php echo __("Investments"); ?></a></li>
    <li><a href="spending_analysis.php">📊 <?php echo __("Spending Analysis"); ?></a></li>
    <li><a href="languages.php">🌐 <?php echo __("Multi-Language"); ?></a></li>
  </ul>
  <a href="logout.php" class="logout-btn"><?php echo __("Logout"); ?></a>
</div>
<div class="backdrop" id="backdrop"></div>

<div class="container">
    <div class="form-box active">
        <h2>💳 <?php echo __("Debts & Loans"); ?></h2>

        <?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if ($success): ?><p class="success-message"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>

        <!-- Add Debt Form -->
        <form method="post">
            <input type="hidden" name="add_debt" value="1">
            <input type="text" name="title" placeholder="<?php echo __("Debt Title (e.g., Car Loan)"); ?>" required>
            <input type="text" name="description" placeholder="Description (optional)">
            <input type="number" step="0.01" name="principal" placeholder="<?php echo __("Original Amount"); ?>" required>
            <input type="number" step="0.01" name="interest_rate" placeholder="<?php echo __("Interest Rate"); ?> (%)" value="0">
            <input type="number" step="0.01" name="monthly_payment" placeholder="<?php echo __("Monthly Payment"); ?>" required>
            <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required>
            <button type="submit"><?php echo __("Add Debt"); ?></button>
        </form>

        <!-- Record Payment -->
        <div style="margin: 40px 0; padding: 25px; background: #1a1a1a; border-radius: 12px;">
            <h3><?php echo __("Record a Payment"); ?></h3>
            <form method="post">
                <input type="hidden" name="record_payment" value="1">
                <select name="debt_id" required>
                    <option value="">-- <?php echo __("Select Debt"); ?> --</option>
                    <?php foreach ($debts as $d): ?>
                        <option value="<?php echo $d['id']; ?>">
                            <?php echo htmlspecialchars($d['title']); ?> 
                            (<?php echo __("Remaining"); ?>: <?php echo formatMoney($d['remaining']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" step="0.01" name="payment_amount" placeholder="Amount Paid" required min="0.01">
                <button type="submit"><?php echo __("Record a Payment"); ?></button>
            </form>
        </div>

        <!-- Totals -->
        <div style="margin: 30px 0; padding: 20px; background: #1a1a1a; border-radius: 8px;">
            <h3>Totals</h3>
            <p><strong><?php echo __("Total Remaining Debt"); ?>:</strong> <?php echo formatMoney($total_debt); ?></p>
            <p><strong><?php echo __("Total Monthly Payments"); ?>:</strong> <?php echo formatMoney($total_monthly); ?></p>
        </div>

        <!-- Debt List -->
        <?php if (count($debts) > 0): ?>
            <?php foreach ($debts as $debt): ?>
                <div style="margin: 25px 0; padding: 25px; background: #1a1a1a; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.5);">
                    <h4><?php echo htmlspecialchars($debt['title']); ?></h4>
                    <?php if ($debt['description']): ?>
                        <p style="font-style: italic; color: #aaaaaa;"><?php echo htmlspecialchars($debt['description']); ?></p>
                    <?php endif; ?>

                    <p><strong><?php echo __("Original Amount"); ?>:</strong> <?php echo formatMoney($debt['principal']); ?></p>
                    <p><strong><?php echo __("Interest Rate"); ?>:</strong> <?php echo $debt['interest_rate']; ?>% annual</p>
                    <p><strong><?php echo __("Monthly Payment"); ?>:</strong> <?php echo formatMoney($debt['monthly_payment']); ?></p>
                    <p><strong><?php echo __("Accumulated Interest"); ?>:</strong> <?php echo formatMoney($debt['accumulated_interest']); ?></p>
                    <p><strong><?php echo __("Total Owed"); ?>:</strong> <?php echo formatMoney($debt['principal'] + $debt['accumulated_interest']); ?></p>
                    <p><strong><?php echo __("Remaining"); ?>:</strong> <?php echo formatMoney($debt['remaining']); ?></p>
                    <?php if ($debt['months_left'] > 0): ?>
                        <p><strong><?php echo __("Estimated Payoff"); ?>:</strong> ~<?php echo $debt['months_left']; ?> months</p>
                    <?php endif; ?>

                    <!-- Progress -->
                    <div style="background: #333333; border-radius: 10px; height: 25px; margin: 15px 0;">
                        <div style="background: #7494ec; height: 100%; width: <?php echo min(100, $debt['paid_progress']); ?>%; border-radius: 10px; text-align: center; color: white; font-weight: bold; line-height: 25px;">
                            <?php echo round($debt['paid_progress'], 1); ?>% Paid
                        </div>
                    </div>

                    <!-- Schedule -->
                    <p class="schedule-toggle" onclick="toggleSchedule(<?php echo $debt['id']; ?>)">
                        <?php echo __("View Repayment Schedule"); ?> ▼
                    </p>
                    <div id="schedule-<?php echo $debt['id']; ?>" class="schedule-dropdown" style="display:none;">
                        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                            <thead>
                                <tr style="background: #333333;">
                                    <th style="padding: 10px;">Date</th>
                                    <th style="padding: 10px;">Amount</th>
                                    <th style="padding: 10px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($debt['schedule'] as $payment): ?>
                                    <tr style="<?php echo $payment['due'] ? 'background: #4a0000;' : ''; ?>">
                                        <td style="padding: 10px;"><?php echo date('d M Y', strtotime($payment['date'])); ?></td>
                                        <td style="padding: 10px;"><?php echo formatMoney($payment['amount']); ?></td>
                                        <td style="padding: 10px;">
                                            <?php echo $payment['due'] ? '<span style="color:#ff4444; font-weight:bold;">' . __("Due Now!") . '</span>' : __("Upcoming"); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p><?php echo __("No debts added yet"); ?></p>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 40px;">
            <a href="user_page.php">← <?php echo __("Back to Dashboard"); ?></a>
        </div>
    </div>
</div>

<script>
function toggleSchedule(id) {
    const el = document.getElementById('schedule-' + id);
    el.style.display = (el.style.display === 'block') ? 'none' : 'block';
}

// Sidebar JS (unchanged)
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