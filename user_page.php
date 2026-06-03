<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

require_once 'config.php';
require_once 'language_helper.php';   

$user_name = htmlspecialchars($_SESSION['name'] ?? 'User');
?>

<!DOCTYPE html>
<html lang="<?php echo $lang ?? 'en'; ?>" dir="<?php echo ($lang ?? 'en') === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo __("Dashboard"); ?> - MyFinance</title>

  <style>
    :root{
      --bg0:#0b1220;
      --bg1:#0f1b2d;
      --card: rgba(255,255,255,.06);
      --card2: rgba(255,255,255,.045);
      --line: rgba(255,255,255,.10);

      --text:#eaf0ff;
      --muted:#a9b7d0;

      --primary:#4f8cff;
      --primary2:#6a5cff;
      --success:#1ec98b;
      --warn:#ffcc66;
      --danger:#ff5c7a;

      --shadow: 0 14px 34px rgba(0,0,0,.35);
      --shadow2: 0 10px 22px rgba(0,0,0,.26);

      --r12:12px;
      --r16:16px;
      --r20:20px;
    }

    *{box-sizing:border-box; margin:0; padding:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;}
    body{
      min-height:100vh;
      color: var(--text);
      background:
        radial-gradient(1200px 600px at 15% 10%, rgba(79,140,255,.16), transparent 55%),
        radial-gradient(900px 500px at 80% 30%, rgba(30,201,139,.12), transparent 60%),
        linear-gradient(180deg, var(--bg0), var(--bg1));
    }

    a{color:inherit; text-decoration:none;}
    a:hover{text-decoration:none;}

    .wrap{
      width: min(1150px, 100%);
      margin: 0 auto;
      padding: 22px 16px 60px;
    }

    .topbar{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap: 14px;
      padding: 14px 16px;
      border-radius: var(--r20);
      background: linear-gradient(180deg, var(--card), var(--card2));
      border: 1px solid var(--line);
      box-shadow: var(--shadow2);
    }

    .brand{
      display:flex;
      align-items:center;
      gap: 12px;
      min-width: 220px;
    }
    .logo{
      width: 42px;
      height: 42px;
      border-radius: 14px;
      background: linear-gradient(135deg, var(--primary), var(--primary2));
      box-shadow: 0 10px 24px rgba(79,140,255,.22);
      display:flex;
      align-items:center;
      justify-content:center;
      font-weight: 900;
      color: #081225;
      letter-spacing:.5px;
    }
    .brand h1{
      font-size: 18px;
      line-height: 1.1;
    }
    .brand p{
      font-size: 12px;
      color: var(--muted);
      margin-top: 2px;
    }

    .right-actions{
      display:flex;
      gap: 10px;
      align-items:center;
      flex-wrap: wrap;
      justify-content:flex-end;
    }

    .pill{
      padding: 8px 12px;
      border-radius: 999px;
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.12);
      color: rgba(234,240,255,.92);
      font-size: 13px;
    }

    .btn{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 14px;
      border: 1px solid rgba(255,255,255,.14);
      cursor:pointer;
      font-weight: 700;
      transition: transform .15s ease, filter .15s ease, box-shadow .15s ease;
      user-select:none;
      white-space:nowrap;
    }
    .btn:active{ transform: translateY(0px); }

    .btn-primary{
      color:#06101f;
      background: linear-gradient(135deg, var(--primary), var(--primary2));
      box-shadow: 0 10px 24px rgba(79,140,255,.22);
    }
    .btn-primary:hover{ transform: translateY(-1px); filter: brightness(1.03); box-shadow: 0 14px 30px rgba(79,140,255,.28); }

    .btn-ghost{
      background: rgba(255,255,255,.06);
      color: rgba(234,240,255,.92);
      box-shadow:none;
    }
    .btn-ghost:hover{ transform: translateY(-1px); background: rgba(79,140,255,.10); border-color: rgba(79,140,255,.22); }

    .btn-danger{
      background: rgba(255,92,122,.16);
      border-color: rgba(255,92,122,.24);
      color: #ffd3dc;
    }
    .btn-danger:hover{ transform: translateY(-1px); background: rgba(255,92,122,.22); }

    .hero{
      margin-top: 16px;
      padding: 18px 18px;
      border-radius: var(--r20);
      border: 1px solid var(--line);
      background:
        radial-gradient(900px 300px at 10% 10%, rgba(79,140,255,.20), transparent 55%),
        linear-gradient(180deg, var(--card), var(--card2));
      box-shadow: var(--shadow2);
    }
    .hero h2{
      font-size: 26px;
      margin-bottom: 6px;
      letter-spacing:.2px;
    }
    .hero p{
      color: var(--muted);
      font-size: 14px;
    }

    .stats{
      margin-top: 14px;
      display:grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 12px;
    }
    .stat{
      padding: 14px;
      border-radius: var(--r16);
      border: 1px solid rgba(255,255,255,.10);
      background: rgba(255,255,255,.05);
      box-shadow: var(--shadow2);
    }
    .stat .label{
      font-size: 12px;
      color: var(--muted);
      margin-bottom: 6px;
    }
    .stat .value{
      font-size: 18px;
      font-weight: 900;
      letter-spacing:.2px;
    }
    .chip{
      display:inline-flex;
      align-items:center;
      gap: 8px;
      margin-top: 8px;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 12px;
      border: 1px solid rgba(255,255,255,.10);
      background: rgba(255,255,255,.05);
      color: rgba(234,240,255,.90);
      width: fit-content;
    }

    .section-title{
      margin-top: 18px;
      display:flex;
      align-items:flex-end;
      justify-content:space-between;
      gap: 10px;
    }
    .section-title h3{
      font-size: 16px;
      letter-spacing:.2px;
    }
    .section-title small{
      color: var(--muted);
    }

    .grid{
      margin-top: 12px;
      display:grid;
      grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
      gap: 16px;
    }

    .card{
      border-radius: var(--r20);
      border: 1px solid rgba(255,255,255,.10);
      background: linear-gradient(180deg, var(--card), var(--card2));
      box-shadow: var(--shadow2);
      padding: 20px;
      transition: transform .18s ease, border-color .18s ease;
    }

    .card:hover{
      transform: translateY(-4px);
      border-color: rgba(79,140,255,.35);
    }

    .card .top{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap: 10px;
      margin-bottom: 12px;
    }
    .icon{
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display:flex;
      align-items:center;
      justify-content:center;
      font-size: 26px;
      background: rgba(255,255,255,.08);
    }

    .card h4{
      font-size: 16px;
      margin-bottom: 8px;
    }
    .card p{
      color: var(--muted);
      font-size: 13.5px;
      line-height: 1.5;
    }

    .card .actions{
      margin-top: 16px;
      display:flex;
      gap: 10px;
      flex-wrap: wrap;
    }

    .open{
      padding: 10px 16px;
      border-radius: 12px;
      background: rgba(79,140,255,.18);
      border: 1px solid rgba(79,140,255,.3);
      color: rgba(234,240,255,.95);
      font-weight: 700;
      text-decoration: none;
    }
    .open:hover{
      background: rgba(79,140,255,.3);
    }
  </style>
</head>

<body>
  <div class="wrap">

    <!-- Top bar -->
    <div class="topbar">
      <div class="brand">
        <div class="logo">MF</div>
        <div>
          <h1>MyFinance</h1>
          <p><?php echo __("Your dashboard"); ?></p>
        </div>
      </div>

      <div class="right-actions">
        <div class="pill">
          <?php echo __("Welcome back"); ?>, <strong><?php echo $user_name; ?></strong>
        </div>
        <div class="pill">
          <?php echo date("F j, Y"); ?>
        </div>
        <a class="btn btn-danger" href="logout.php"><?php echo __("Logout"); ?></a>
      </div>
    </div>

    <!-- Welcome -->
    <div class="hero">
      <h2><?php echo __("Welcome back"); ?>, <?php echo $user_name; ?>! 👋</h2>
      <p><?php echo __("Choose a module below to manage your money. Keep it consistent: track → plan → grow."); ?></p>
    </div>

    <!-- Stats -->
    <div class="stats">
      <div class="stat">
        <div class="label">Today</div>
        <div class="value"><?php echo date("l"); ?></div>
        <div class="chip">Tip: Log expenses daily</div>
      </div>
      <div class="stat">
        <div class="label">This Month</div>
        <div class="value"><?php echo date("F"); ?></div>
        <div class="chip">Review budgets weekly</div>
      </div>
      <div class="stat">
        <div class="label">Account</div>
        <div class="value"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
        <div class="chip">Stay consistent</div>
      </div>
    </div>

    <!-- Modules -->
    <div class="section-title">
      <h3><?php echo __("Modules"); ?></h3>
      <small>Everything you need in one place</small>
    </div>

    <div class="grid">

      <div class="card">
        <div class="top">
          <div class="icon">💰</div>
          <span class="pill">Cash Flow</span>
        </div>
        <h4><?php echo __("Income & Expense"); ?></h4>
        <p>Track every rupee in and out. See totals and balance quickly.</p>
        <div class="actions">
          <a class="btn open" href="transactions.php"><?php echo __("Open"); ?> →</a>
        </div>
      </div>

      <div class="card">
        <div class="top">
          <div class="icon">📊</div>
          <span class="pill">Planning</span>
        </div>
        <h4><?php echo __("Budget Planner"); ?></h4>
        <p>Set monthly category budgets and see how much you’ve used.</p>
        <div class="actions">
          <a class="btn open" href="budgets.php"><?php echo __("Open"); ?> →</a>
        </div>
      </div>

      <div class="card">
        <div class="top">
          <div class="icon">🎯</div>
          <span class="pill">Savings</span>
        </div>
        <h4><?php echo __("Goals"); ?></h4>
        <p>Create targets and track progress with a clear progress bar.</p>
        <div class="actions">
          <a class="btn open" href="goals.php"><?php echo __("Open"); ?> →</a>
        </div>
      </div>

      <div class="card">
        <div class="top">
          <div class="icon">💳</div>
          <span class="pill">Loans</span>
        </div>
        <h4><?php echo __("Debts & Loans"); ?></h4>
        <p>Manage your loans, track remaining balance and payoff progress.</p>
        <div class="actions">
          <a class="btn open" href="debts.php"><?php echo __("Open"); ?> →</a>
        </div>
      </div>

      <div class="card">
        <div class="top">
          <div class="icon">📈</div>
          <span class="pill">Growth</span>
        </div>
        <h4><?php echo __("Investments"); ?></h4>
        <p>Find your risk profile and get portfolio allocation suggestions.</p>
        <div class="actions">
          <a class="btn open" href="investments.php"><?php echo __("Open"); ?> →</a>
        </div>
      </div>

      <div class="card">
        <div class="top">
          <div class="icon">📊</div>
          <span class="pill">Analysis</span>
        </div>
        <h4><?php echo __("Spending Analysis"); ?></h4>
        <p>Generates insights • Identifies patterns • Predicts issues</p>
        <div class="actions">
          <a class="btn open" href="spending_analysis.php"><?php echo __("View Analysis"); ?> →</a>
        </div>
      </div>

      <!-- New: Risk Assessment -->
      <div class="card">
        <div class="top">
          <div class="icon">⚠️</div>
          <span class="pill">Risk</span>
        </div>
        <h4>Risk Assessment</h4>
        <p>Evaluate your financial health, spending risk, debt exposure and get personalized recommendations.</p>
        <div class="actions">
          <a class="btn open" href="risk_assessment.php">Open Risk Assessment →</a>
        </div>
      </div>

      <div class="card">
        <div class="top">
          <div class="icon">🛡️</div>
          <span class="pill">Security</span>
        </div>
        <h4>Fraud Guard</h4>
        <p>Monitors transactions for unusual activity • AI-based fraud detection</p>
        <div class="actions">
          <a class="btn open" href="fraud_guard.php">Open Fraud Guard →</a>
        </div>
      </div>

      <div class="card">
        <div class="top">
          <div class="icon">🤖</div>
          <span class="pill">AI Assistant</span>
        </div>
        <h4><?php echo __("AI Finance Assistant"); ?></h4>
        <p>Learns from your behavior • Answers queries • Suggests actions</p>
        <div class="actions">
          <a class="btn open" href="ai_chat.php"><?php echo __("Open Chat"); ?> →</a>
        </div>
      </div>

      <div class="card">
        <div class="top">
          <div class="icon">🌐</div>
          <span class="pill">Settings</span>
        </div>
        <h4><?php echo __("Multi-Language"); ?></h4>
        <p>Switch between English and اردو • Change currency (PKR / USD)</p>
        <div class="actions">
          <a class="btn open" href="languages.php"><?php echo __("Open"); ?> →</a>
        </div>
      </div>

    </div>

    <div class="footer" style="margin-top:30px;text-align:center;color:var(--muted);font-size:13px;">
      MyFinance • Simple, clean, and focused on your money
    </div>

  </div>
</body>
</html>