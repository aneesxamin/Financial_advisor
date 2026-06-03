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

// Handle form submission - Add Goal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $target_amount = floatval($_POST['target_amount'] ?? 0);
    $current_amount = floatval($_POST['current_amount'] ?? 0);
    $target_date = $_POST['target_date'] ?? '';
    $objective_type = $_POST['objective_type'] ?? 'short-term';
    $priority = $_POST['priority'] ?? 'medium';
    $reminder_date = $_POST['reminder_date'] ?? null;

    if ($title && $target_amount > 0 && $current_amount >= 0) {
        $stmt = $conn->prepare("
            INSERT INTO goals 
            (user_id, title, description, target_amount, current_amount, target_date, objective_type, priority, reminder_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issddssss", $user_id, $title, $description, $target_amount, $current_amount, $target_date, $objective_type, $priority, $reminder_date);

        if ($stmt->execute()) {
            $success = __("Goal created successfully!") . " - " . htmlspecialchars($title);
        } else {
            $error = __("Failed to save goal.");
        }
        $stmt->close();
    } else {
        $error = __("Please fill required fields correctly.");
    }
}

// Fetch goals
$stmt = $conn->prepare("SELECT * FROM goals WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$goals = [];

$current_date = date('Y-m-d');
$one_week_later = date('Y-m-d', strtotime('+7 days'));

while ($goal = $result->fetch_assoc()) {
    $remaining = $goal['target_amount'] - $goal['current_amount'];
    $progress = ($goal['target_amount'] > 0) ? ($goal['current_amount'] / $goal['target_amount']) * 100 : 0;
    $status = ($progress >= 100) ? __("Achieved") : __("In Progress");

    $bar_color = ($progress >= 100) ? '#28a745' : ($progress >= 50 ? '#ffc107' : '#dc3545');

    $reminder_status = '';
    if ($goal['reminder_date']) {
        if ($goal['reminder_date'] <= $one_week_later && $goal['reminder_date'] >= $current_date) {
            $reminder_status = __("Reminder due soon") . ": " . date('d M Y', strtotime($goal['reminder_date']));
        } elseif ($goal['reminder_date'] < $current_date) {
            $reminder_status = __("Reminder missed!");
        }
    }

    $goals[] = array_merge($goal, [
        'remaining' => $remaining,
        'progress' => $progress,
        'status' => $status,
        'bar_color' => $bar_color,
        'reminder_status' => $reminder_status
    ]);
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang ?? 'en'; ?>" dir="<?php echo ($lang ?? 'en') === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __("Financial Goal Management"); ?> - MyFinance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body.page-transactions { margin:0; overflow-x:hidden; }
        .goal-card {
            margin: 20px 0;
            padding: 22px;
            background: rgba(255,255,255,0.05);
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,0.1);
        }
    </style>
</head>
<body class="page-transactions">

<div class="fab-hamburger" id="fab-hamburger"><span></span></div>

<div class="sidebar" id="sidebar">
    <div class="sidebar-close" id="sidebar-close">×</div>
    <h2>MyFinance</h2>
    <ul>
        <li><a href="user_page.php">🏠 <?php echo __("Dashboard"); ?></a></li>
        <li><a href="transactions.php">💰 <?php echo __("Income & Expense"); ?></a></li>
        <li><a href="budgets.php">📊 <?php echo __("Budget Planner"); ?></a></li>
        <li class="active"><a href="goals.php">🎯 <?php echo __("Goals"); ?></a></li>
        <li><a href="debts.php">💳 <?php echo __("Debts & Loans"); ?></a></li>
        <li><a href="investments.php">📈 <?php echo __("Investments"); ?></a></li>
    </ul>
    <a href="logout.php" class="logout-btn"><?php echo __("Logout"); ?></a>
</div>

<div class="backdrop" id="backdrop"></div>

<div class="container">
    <div class="form-box active">
        <h2>🎯 <?php echo __("Financial Goal Management"); ?></h2>
        <p><?php echo __("Welcome"); ?>, <?php echo htmlspecialchars($_SESSION['name']); ?>!</p>

        <?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if ($success): ?><p class="success-message"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>

        <form method="post">
            <input type="text" name="title" placeholder="<?php echo __("Goal Title (e.g., Buy a Car)"); ?>" required>
            <input type="text" name="description" placeholder="<?php echo __("Description (optional)"); ?>">
            <input type="number" step="0.01" name="target_amount" placeholder="<?php echo __("Target Amount"); ?>" required>
            <input type="number" step="0.01" name="current_amount" placeholder="<?php echo __("Current Saved (optional)"); ?>" value="0">
            <input type="date" name="target_date" placeholder="<?php echo __("Target Date"); ?>">
            
            <select name="objective_type" required>
                <option value="short-term"><?php echo __("Short-term Objective"); ?></option>
                <option value="long-term"><?php echo __("Long-term Objective"); ?></option>
            </select>

            <select name="priority" required>
                <option value="high"><?php echo __("High Priority"); ?></option>
                <option value="medium" selected><?php echo __("Medium Priority"); ?></option>
                <option value="low"><?php echo __("Low Priority"); ?></option>
            </select>

            <input type="date" name="reminder_date">

            <button type="submit"><?php echo __("Add Goal"); ?></button>
        </form>

        <?php if (count($goals) > 0): ?>
            <?php foreach ($goals as $goal): ?>
                <div class="goal-card">
                    <h4><?php echo htmlspecialchars($goal['title']); ?> 
                        <span style="font-size:14px; color:gray;">(<?php echo $goal['status']; ?>)</span>
                    </h4>

                    <?php if ($goal['description']): ?>
                        <p><?php echo htmlspecialchars($goal['description']); ?></p>
                    <?php endif; ?>

                    <p><strong><?php echo __("Target"); ?>:</strong> Rs. <?php echo number_format($goal['target_amount']); ?></p>
                    <p><strong><?php echo __("Saved"); ?>:</strong> Rs. <?php echo number_format($goal['current_amount']); ?></p>
                    <p><strong><?php echo __("Remaining"); ?>:</strong> Rs. <?php echo number_format($goal['remaining']); ?></p>

                    <?php if ($goal['target_date']): ?>
                        <p><strong><?php echo __("Target Date"); ?>:</strong> <?php echo date('d M Y', strtotime($goal['target_date'])); ?></p>
                    <?php endif; ?>

                    <?php if ($goal['reminder_status']): ?>
                        <p style="color:#ffcc66;"><?php echo $goal['reminder_status']; ?></p>
                    <?php endif; ?>

                    <div style="background:#333; border-radius:10px; height:28px; margin:15px 0; overflow:hidden;">
                        <div style="background:<?php echo $goal['bar_color']; ?>; height:100%; width:<?php echo min(100, $goal['progress']); ?>%; text-align:center; color:white; line-height:28px; font-weight:bold;">
                            <?php echo round($goal['progress']); ?>%
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align:center; color:#888; padding:40px 0;"><?php echo __("No goals added yet."); ?></p>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 40px;">
            <a href="user_page.php">← <?php echo __("Dashboard"); ?></a>
        </div>
    </div>
</div>

<script>
// Sidebar JS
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