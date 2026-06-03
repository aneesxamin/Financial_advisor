<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';
require_once 'language_helper.php';
$user_id = (int)$_SESSION['user_id'];
$success = '';
$error = '';

// ================= FETCH PROFILE =================
$profile = null;
$stmt = $conn->prepare("SELECT risk_profile, age, investment_amount FROM investments WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $profile = $result->fetch_assoc();
}
$stmt->close();

// ================= HANDLE FORM =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $risk = trim($_POST['risk'] ?? '');
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $investment_amount = !empty($_POST['investment_amount'])
        ? (float)str_replace(',', '', $_POST['investment_amount'])
        : null;

    if (!in_array($risk, ['conservative', 'moderate', 'aggressive'])) {
        $error = "Select a valid risk level.";
    } elseif ($investment_amount !== null && $investment_amount <= 0) {
        $error = "Investment amount must be positive.";
    } else {

        if ($profile) {
            $stmt = $conn->prepare(
                "UPDATE investments 
                 SET risk_profile = ?, age = ?, investment_amount = ? 
                 WHERE user_id = ?"
            );
            $stmt->bind_param("sidi", $risk, $age, $investment_amount, $user_id);
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO investments (user_id, risk_profile, age, investment_amount)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("isid", $user_id, $risk, $age, $investment_amount);
        }

        if ($stmt->execute()) {
            $success = "Profile saved!";
            $profile = [
                'risk_profile' => $risk,
                'age' => $age,
                'investment_amount' => $investment_amount
            ];
        } else {
            $error = "Failed to save profile.";
        }
        $stmt->close();
    }
}

// ================= INVESTMENT SUGGESTIONS =================
$suggestions = '';
$allocation = [];
$expected_return_range = '';
$amount_notes = '';

if ($profile) {

    switch ($profile['risk_profile']) {
        case 'conservative':
            $allocation = ['Stocks' => 20, 'Bonds' => 60, 'Gold' => 15, 'Cash' => 5];
            $suggestions = "Focus on capital preservation. Recommended: Government bonds, fixed deposits, gold ETFs.";
            break;

        case 'moderate':
            $allocation = ['Stocks' => 50, 'Bonds' => 35, 'Gold' => 10, 'Cash' => 5];
            $suggestions = "Balanced growth with moderate risk. Recommended: Diversified mutual funds, index funds.";
            break;

        case 'aggressive':
            $allocation = ['Stocks' => 80, 'Bonds' => 10, 'Gold' => 5, 'Cash' => 5];
            $suggestions = "High growth potential. Recommended: Equity funds, growth stocks.";
            break;
    }

    if ($profile['age'] && $profile['age'] > 50) {
        $suggestions .= " Over 50? Consider increasing bonds for stability.";
    }
    if ($profile['age'] && $profile['age'] < 30) {
        $suggestions .= " Under 30? You can afford higher risk for growth.";
    }

    if (!empty($profile['investment_amount'])) {
        $amount_notes = '<h3 style="margin-top:40px;">Your Approximate Allocation (PKR)</h3>';
        $amount_notes .= '<p>Total: <strong>PKR ' . number_format($profile['investment_amount']) . '</strong></p>';

        foreach ($allocation as $asset => $percent) {
            $amount = round($profile['investment_amount'] * ($percent / 100));
            $amount_notes .= '
            <div style="margin:15px 0;">
                <strong>' . $asset . ':</strong> ' . number_format($amount) . ' PKR (' . $percent . '%)
                <div style="background:#222;height:30px;border-radius:10px;margin-top:8px;overflow:hidden;">
                    <div style="background:#7494ec;height:100%;width:' . $percent . '%;color:#fff;font-weight:bold;text-align:center;line-height:30px;">
                        ' . $percent . '%
                    </div>
                </div>
            </div>';
        }
    }
}

// *****API****
$news = [];
$cache_file = 'news_cache.json';
$cache_time = 3600;

if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_time) {
    $news = json_decode(file_get_contents($cache_file), true);
} else {

    $api_key = '2098ec60f1e05a8a1a40c889ae643572';

    $url = "https://gnews.io/api/v4/search?" . http_build_query([
        'q' => 'finance OR gold OR bitcoin OR stocks OR market',
        'lang' => 'en',
        'max' => 6,
        'apikey' => $api_key
    ]);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'User-Agent: Mozilla/5.0',
            'Accept: application/json'
        ]
    ]);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        $error .= " cURL Error: $curl_error";
    } else {
        $data = json_decode($response, true);
        if (!empty($data['articles'])) {
            $news = $data['articles'];
            file_put_contents($cache_file, json_encode($news));
        } else {
            $error .= " No financial news available.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Investment Suggestions</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">


    <style>
        body.page-transactions{
            margin: 0;
            overflow-x: hidden;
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
        .fab-hamburger span, .fab-hamburger:before, .fab-hamburger:after{
            content:'';
            width: 22px;
            height: 2px;
            background: #071224;
            display:block;
            border-radius: 2px;
            position:absolute;
        }
        .fab-hamburger:before{
            transform: translateY(-7px);
        }
        .fab-hamburger:after{
            transform: translateY(7px);
        }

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
        .sidebar.active{
            left: 0;
        }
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
    <li><a href="user_page.php">🏠 Dashboard</a></li>
    <li><a href="transactions.php">💰 Income & Expense</a></li>
    <li><a href="budgets.php">📊 Budget Planner</a></li>
    <li><a href="goals.php">🎯 Goals</a></li>
    <li><a href="debts.php">💳 Debts & Loans</a></li>
    <li class="active"><a href="investments.php">📈 Investments</a></li>
  </ul>

  <a href="logout.php" class="logout-btn">Logout</a>
</div>

<!-- Backdrop -->
<div class="backdrop" id="backdrop"></div>


<div class="container">
<div class="form-box active">

<h2>Investment Suggestions</h2>

<?php if ($error): ?>
<p style="color:red;background:#fee;padding:12px;border-radius:8px;"><?php echo $error; ?></p>
<?php endif; ?>

<?php if ($success): ?>
<p style="color:green;text-align:center;"><?php echo $success; ?></p>
<?php endif; ?>

<form method="POST">
    <select name="risk" required>
        <option value="">-- Risk Level --</option>
        <option value="conservative" <?php echo ($profile['risk_profile'] ?? '') === 'conservative' ? 'selected' : ''; ?>>Conservative</option>
        <option value="moderate" <?php echo ($profile['risk_profile'] ?? '') === 'moderate' ? 'selected' : ''; ?>>Moderate</option>
        <option value="aggressive" <?php echo ($profile['risk_profile'] ?? '') === 'aggressive' ? 'selected' : ''; ?>>Aggressive</option>
    </select>

    <input type="number" name="age" placeholder="Age (optional)" value="<?php echo $profile['age'] ?? ''; ?>">
    <input type="text" name="investment_amount" placeholder="Planned Amount in PKR" value="<?php echo !empty($profile['investment_amount']) ? number_format($profile['investment_amount']) : ''; ?>">
    <button type="submit">Get Suggestions</button>
</form>

<?php if ($profile && $allocation): ?>
<h3 style="margin-top:40px;">Your Portfolio Recommendation</h3>
<p><strong>Risk:</strong> <?php echo ucfirst($profile['risk_profile']); ?></p>
<p><?php echo $suggestions; ?></p>

<div style="margin:30px 0;">
<?php foreach ($allocation as $asset => $percent): ?>
<div style="margin:15px 0;">
<strong><?php echo $asset; ?>:</strong> <?php echo $percent; ?>%
<div style="background:#222;height:30px;border-radius:10px;margin-top:8px;overflow:hidden;">
<div style="background:#7494ec;height:100%;width:<?php echo $percent; ?>%;color:white;font-weight:bold;text-align:center;line-height:30px;">
<?php echo $percent; ?>%
</div>
</div>
</div>
<?php endforeach; ?>
</div>

<?php echo $amount_notes; ?>
<?php endif; ?>

<div style="margin:50px 0;padding:30px;background:rgba(255,255,255,0.05);border-radius:16px;">
<h3 style="color:#ffcc00;">Financial News</h3>

<?php if (!empty($news)): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;">
<?php foreach ($news as $item): ?>
<div style="background:rgba(0,0,0,0.4);padding:18px;border-radius:12px;">
<a href="<?php echo htmlspecialchars($item['url']); ?>" target="_blank" style="color:#fff;text-decoration:none;">
<strong><?php echo htmlspecialchars($item['title']); ?></strong>
</a>
<p style="color:#ccc;font-size:0.9rem;margin-top:8px;">
<?php echo date('d M Y', strtotime($item['publishedAt'])); ?>
</p>
</div>
<?php endforeach; ?>
</div>
<?php else: ?>
<p style="color:#aaa;text-align:center;">No news available.</p>
<?php endif; ?>

</div>

<a href="user_page.php" style="display:block;text-align:center;margin-top:40px;color:#667eea;">← Back to Dashboard</a>
<a href="logout.php" style="display:block;text-align:center;margin-top:10px;color:#667eea;">Logout</a>

</div>
</div>

<script>
  // Hamburger & Sidebar JS - exact copy from transactions.php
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
