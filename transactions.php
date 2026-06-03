<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: logout.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$is_admin = ($_SESSION['role'] === 'admin');
$view_all = isset($_GET['view']) && $_GET['view'] === 'all' && $is_admin;

$error = '';

// Handle add transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$view_all) {
    $type = $_POST['type'] ?? '';
    $category = trim($_POST['category'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $date = $_POST['date'] ?? date('Y-m-d');

    if ($type && $category && $amount > 0 && $date) {
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, category, amount, description, date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdss", $user_id, $type, $category, $amount, $description, $date);

        if ($stmt->execute()) {
            header("Location: transactions.php" . ($view_all ? "?view=all" : ""));
            exit();
        } else {
            $error = "Error saving transaction: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Please fill all required fields.";
    }
}

// Fetch transactions & totals (same as before, just wrapped nicely)
if ($view_all) {
    $result = $conn->query("SELECT t.*, u.name AS user_name FROM transactions t JOIN user u ON t.user_id = u.id ORDER BY t.date DESC");
    $totals_result = $conn->query("SELECT SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS total_income, SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS total_expense FROM transactions");
} else {
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $stmt_totals = $conn->prepare("SELECT SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS total_income, SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS total_expense FROM transactions WHERE user_id = ?");
    $stmt_totals->bind_param("i", $user_id);
    $stmt_totals->execute();
    $totals_result = $stmt_totals->get_result();
}

$totals_row = $totals_result->fetch_assoc() ?? ['total_income' => 0, 'total_expense' => 0];
$income_total = $totals_row['total_income'];
$expense_total = $totals_row['total_expense'];
$balance = $income_total - $expense_total;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Income & Expense - MyFinance</title>
    <link rel="stylesheet" href="style.css">
    <style>

  body.page-transactions{
    margin: 0;
    overflow-x: hidden;
  }

  .main-content{
    width: min(1150px, 100%);
    margin: 0 auto;
    padding: 26px 18px 70px;
  }

  .header{
    margin-bottom: 18px;
    padding: 18px 18px;
    border-radius: var(--r20);
    border: 1px solid var(--line);
    background:
      radial-gradient(900px 320px at 12% 10%, rgba(79,140,255,.22), transparent 55%),
      linear-gradient(180deg, var(--panel), var(--panel2));
    box-shadow: var(--shadow2);
  }

  .header h1{
    margin: 0 0 6px;
    font-size: 28px;
    letter-spacing: .2px;
  }

  .header p{
    margin: 0;
    color: var(--muted);
    font-size: 14px;
  }

  /* Summary cards */
  .cards{
    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));
    gap: 12px;
    margin-bottom: 18px;
  }

  .summary-card{
    border-radius: var(--r20);
    border: 1px solid rgba(255,255,255,.10);
    background: linear-gradient(180deg, var(--panel), var(--panel2));
    box-shadow: var(--shadow2);
    padding: 16px;
    transition: transform .18s ease, border-color .18s ease;
  }
  .summary-card:hover{
    transform: translateY(-2px);
    border-color: rgba(79,140,255,.22);
  }

  .summary-card h3{
    margin: 0 0 10px;
    font-size: 14px;
    color: rgba(234,240,255,.92);
    letter-spacing: .2px;
  }

  .summary-card .amount{
    font-size: 30px;
    font-weight: 900;
    letter-spacing: .2px;
    margin: 0;
    color: rgba(234,240,255,.98);
  }

  .income{ color: var(--success) !important; }
  .expense{ color: var(--danger) !important; }
  .balance{ color: var(--primary) !important; }

  /* Form Card */
  .form-card{
    margin-bottom: 18px;
  }
  .form-card h3{
    margin-top: 0;
  }

  /* Table enhancements */
  .table-card h3{
    margin-top: 0;
  }

  table td:last-child,
  table th:last-child{
    max-width: 360px;
  }

  .muted-center{
    text-align:center;
    padding: 26px 0;
    color: var(--muted);
  }

  /* Row animation (safe) */
  .animate-row{
    opacity: 0;
    transform: translateY(6px);
    animation: fadeInUp .5s ease forwards;
  }
  @keyframes fadeInUp{
    to{ opacity: 1; transform: translateY(0); }
  }

  /* ========= Sidebar + FAB ========= */
  .fab-hamburger{
    position: fixed;
    right: 18px;
    bottom: 18px;
    width: 56px;
    height: 56px;
    border-radius: 18px;
    background: linear-gradient(135deg, var(--primary), var(--primary2));
    box-shadow: var(--shadow);
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    z-index: 1002;
    border: 1px solid rgba(255,255,255,.12);
  }

  .fab-hamburger span,
  .fab-hamburger:before,
  .fab-hamburger:after{
    content:'';
    width: 22px;
    height: 2px;
    background: #071224;
    display:block;
    border-radius: 2px;
    position:absolute;
  }
  .fab-hamburger:before{ transform: translateY(-7px); }
  .fab-hamburger:after{ transform: translateY(7px); }

  .sidebar{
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
  .sidebar.active{ left: 0; }

  .sidebar h2{
    margin: 10px 0 12px;
    font-size: 20px;
  }

  .sidebar ul{
    list-style: none;
    padding: 0;
    margin: 12px 0;
    display: grid;
    gap: 8px;
  }

  .sidebar a{
    display:flex;
    align-items:center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 14px;
    color: rgba(234,240,255,.92);
    background: rgba(255,255,255,.05);
    border: 1px solid rgba(255,255,255,.10);
    text-decoration:none;
  }
  .sidebar a:hover{
    background: rgba(79,140,255,.10);
    border-color: rgba(79,140,255,.22);
  }

  .sidebar ul li.active a{
    background: rgba(79,140,255,.16);
    border-color: rgba(79,140,255,.26);
  }

  .logout-btn{
    display:block;
    margin-top: 14px;
    padding: 10px 12px;
    border-radius: 14px;
    text-align:center;
    background: rgba(255,92,122,.16);
    border: 1px solid rgba(255,92,122,.24);
    color: #ffd3dc;
    font-weight: 800;
    text-decoration:none;
  }
  .logout-btn:hover{
    background: rgba(255,92,122,.22);
    border-color: rgba(255,92,122,.32);
  }

  .sidebar-close{
    position:absolute;
    right: 12px;
    top: 10px;
    width: 36px;
    height: 36px;
    border-radius: 12px;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    background: rgba(255,255,255,.06);
    border: 1px solid rgba(255,255,255,.12);
    user-select:none;
  }

  .backdrop{
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.55);
    opacity: 0;
    pointer-events:none;
    transition: opacity .2s ease;
    z-index: 1001;
  }
  .backdrop.active{
    opacity: 1;
    pointer-events:auto;
  }

  /* responsive */
  @media (max-width: 980px){
    .cards{ grid-template-columns: 1fr; }
    .header h1{ font-size: 24px; }
    .summary-card .amount{ font-size: 26px; }
  }
</style>
</head>
<body>

<!-- Floating Hamburger -->
<div class="fab-hamburger" id="fab-hamburger">
  <span></span>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-close" id="sidebar-close">×</div>

  <h2>MyFinance</h2>
  <ul>
    <li><a href="user_page.php">🏠 Dashboard</a></li>
    <li class="active"><a href="transactions.php">💰 Income & Expense</a></li>
    <li><a href="budgets.php">📊 Budget Planner</a></li>
    <li><a href="goals.php">🎯 Goals</a></li>
    <li><a href="debts.php">💳 Debts & Loans</a></li>
    <li><a href="investments.php">📈 Investments</a></li>
  </ul>

  <a href="logout.php" class="logout-btn">Logout</a>
</div>

<!-- Backdrop -->
<div class="backdrop" id="backdrop"></div>


<!-- Backdrop -->
<div class="backdrop" id="backdrop"></div>

<!-- Main Content -->
<div class="main-content">
    <div class="header">
        <h1>Income & Expense Tracking</h1>
        <p>Manage your cash flow • <?php echo date("F Y"); ?></p>
    </div>

    <?php if ($error): ?>
        <div style="background:#fee; color:#c33; padding:15px; border-radius:10px; margin:20px 0; text-align:center;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="cards">
  <div class="summary-card">
    <h3 class="income">Total Income</h3>
    <p class="amount">Rs. <?php echo number_format($income_total); ?></p>
  </div>

  <div class="summary-card">
    <h3 class="expense">Total Expense</h3>
    <p class="amount">Rs. <?php echo number_format($expense_total); ?></p>
  </div>

  <div class="summary-card">
    <h3 class="balance">Current Balance</h3>
    <p class="amount">Rs. <?php echo number_format($balance); ?></p>
  </div>
</div>


    <!-- Add Transaction Form -->
    <?php if (!$view_all): ?>
    <div class="card" style="margin-bottom:40px;">
        <h3>Add New Transaction</h3>
        <form method="POST">
            <select name="type" required>
                <option value="">Type</option>
                <option value="income">Income</option>
                <option value="expense">Expense</option>
            </select>
            <input type="text" name="category" placeholder="Category (e.g., Salary, Food)" required>
            <input type="number" step="0.01" name="amount" placeholder="Amount" required min="0.01">
            <input type="text" name="description" placeholder="Description (optional)">
            <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
            <button type="submit">Add Transaction</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Transaction List -->
    <div class="card">
        <h3><?php echo $view_all ? 'All Transactions' : 'Your Transactions'; ?></h3>

        <?php if ($result && $result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <?php if ($view_all): ?><th>User</th><?php endif; ?>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $delay = 0.1;
                    while ($row = $result->fetch_assoc()): ?>
                        <tr class="animate-row" style="animation-delay: <?php echo $delay; ?>s;">
                            <td><?php echo $row['date']; ?></td>
                            <?php if ($view_all): ?><td><?php echo htmlspecialchars($row['user_name']); ?></td><?php endif; ?>
                            <td style="color: <?php echo $row['type'] == 'income' ? '#28a745' : '#dc3545'; ?>">
                                <?php echo ucfirst($row['type']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['category']); ?></td>
                            <td>Rs. <?php echo number_format($row['amount']); ?></td>
                            <td><?php echo htmlspecialchars($row['description'] ?: '-'); ?></td>
                        </tr>
                        <?php $delay += 0.1; ?>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align:center; padding:40px 0; color:#777;">No transactions yet. Add one above!</p>
        <?php endif; ?>
    </div>

    <a href="<?php echo $is_admin ? 'admin_page.php' : 'user_page.php'; ?>" style="display:block; text-align:center; margin:40px 0; color:#667eea; font-weight:600; text-decoration:none;">
        ← Back to Dashboard
    </a>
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