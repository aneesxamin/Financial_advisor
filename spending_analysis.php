<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';

$user_id = (int)$_SESSION['user_id'];
$error = '';
$success = '';

// =======================
// FIXED LOGIC (ALL DATA)
// =======================
$stmt = $conn->prepare("
    SELECT category, type, amount, date 
    FROM transactions 
    WHERE user_id = ? 
    ORDER BY date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$transactions = [];
$category_spend = [];
$total_spent = 0;
$total_income = 0;

while ($row = $result->fetch_assoc()) {

    $amount = (float)$row['amount'];
    $transactions[] = $row;

    if ($row['type'] === 'expense') {
        $total_spent += $amount;

        $cat = $row['category'];
        if (!isset($category_spend[$cat])) {
            $category_spend[$cat] = 0;
        }
        $category_spend[$cat] += $amount;

    } else {
        $total_income += $amount;
    }
}

$stmt->close();

// Sort categories
arsort($category_spend);

// Top spending
$top_spending = array_slice($category_spend, 0, 5, true);

$insights = [];

if ($total_income > 0) {
    $spend_ratio = ($total_spent / $total_income) * 100;

    if ($spend_ratio > 85) {
        $insights[] = "⚠️ <strong>High spending alert</strong>: You're spending " . round($spend_ratio) . "% of your income.";
    } elseif ($spend_ratio > 60) {
        $insights[] = "📉 You're spending " . round($spend_ratio) . "% of income. Manageable but improve savings.";
    }
}

if (!empty($top_spending)) {
    $top_cat = array_key_first($top_spending);
    $top_amt = $top_spending[$top_cat];

    $insights[] = "🔥 Highest spending: <strong>" . htmlspecialchars($top_cat) . "</strong> (Rs. " . number_format($top_amt) . ")";
}

$insights[] = "💡 Tip: Focus on top 3 categories to improve savings.";

$net_savings = $total_income - $total_spent;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Spending Analysis</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .stat-card { padding: 20px; border-radius: 10px; background: rgba(255,255,255,0.05); margin-bottom: 20px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; color: white; }
        th, td { padding: 12px; border-bottom: 1px solid #333; text-align: left; }
        .perc-bar { background: #333; height: 10px; border-radius: 5px; margin-top: 5px; overflow: hidden; }
        .perc-fill { background: #667eea; height: 100%; }
    </style>
</head>

<body style="background: #0b1220; color: white; font-family: sans-serif;">

<div style="max-width: 1000px; margin: 50px auto; padding: 20px;">

    <h2>Spending Analysis (Overall)</h2>

    <!-- STATS -->
    <div class="stat-card grid">
        <div>
            <p style="color: #888;">Total Income</p>
            <h3 style="color: #4ade80;">Rs. <?php echo number_format($total_income, 2); ?></h3>
        </div>

        <div>
            <p style="color: #888;">Total Spent</p>
            <h3 style="color: #f87171;">Rs. <?php echo number_format($total_spent, 2); ?></h3>
        </div>

        <div>
            <p style="color: #888;">Net Savings</p>
            <h3>Rs. <?php echo number_format($net_savings, 2); ?></h3>
        </div>
    </div>

    <!-- INSIGHTS -->
    <div class="stat-card">
        <h3>Insights</h3>
        <ul>
            <?php foreach ($insights as $i): ?>
                <li><?php echo $i; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- PIE CHART -->
    <div class="stat-card">
        <h3>Spending Pie Chart</h3>
        <canvas id="spendingChart" style="max-width: 450px; margin: auto; display: block;"></canvas>
    </div>

    <!-- CATEGORY BREAKDOWN -->
    <h3>Category Breakdown</h3>

    <table>
        <thead>
            <tr style="color: #888;">
                <th>Category</th>
                <th>Amount</th>
                <th>% of Income</th>
                <th>% of Expenses</th>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($category_spend as $cat => $amt): 
            $perc_income = ($total_income > 0) ? ($amt / $total_income) * 100 : 0;
            $perc_expense = ($total_spent > 0) ? ($amt / $total_spent) * 100 : 0;
        ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($cat); ?></strong></td>
                <td>Rs. <?php echo number_format($amt, 2); ?></td>

                <td style="color:#60a5fa;">
                    <?php echo round($perc_income, 1); ?>%
                    <div class="perc-bar">
                        <div class="perc-fill" style="width: <?php echo $perc_income; ?>%; background:#60a5fa;"></div>
                    </div>
                </td>

                <td style="color:#f87171;">
                    <?php echo round($perc_expense, 1); ?>%
                    <div class="perc-bar">
                        <div class="perc-fill" style="width: <?php echo $perc_expense; ?>%; background:#f87171;"></div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top: 30px;">
        <a href="user_page.php" style="color:#888;">← Back to Dashboard</a>
    </div>

</div>

<!-- CHART SCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const ctx = document.getElementById('spendingChart').getContext('2d');

new Chart(ctx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_keys($category_spend)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_values($category_spend)); ?>,
            backgroundColor: [
                '#667eea',
                '#f87171',
                '#4ade80',
                '#60a5fa',
                '#fbbf24',
                '#a78bfa',
                '#34d399',
                '#fb7185'
            ]
        }]
    },
    options: {
        plugins: {
            legend: {
                labels: {
                    color: 'white'
                }
            }
        }
    }
});
</script>

</body>
</html>