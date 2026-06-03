<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';
require_once 'language_helper.php';

$user_id = (int)$_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['name'] ?? 'User');
?>

<!DOCTYPE html>
<html lang="<?php echo $lang ?? 'en'; ?>" dir="<?php echo ($lang ?? 'en') === 'ur' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Center - MyFinance</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .security-card {
            background: linear-gradient(180deg, var(--card), var(--card2));
            border: 1px solid var(--line);
            border-radius: var(--r20);
            padding: 24px;
            margin-bottom: 20px;
        }
        .status-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        .status-active { background: #1ec98b; }
        .status-warning { background: #ffcc66; }
        .feature-list {
            list-style: none;
            padding: 0;
        }
        .feature-list li {
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,.08);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .feature-list li:last-child { border-bottom: none; }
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
    <li><a href="fraud_guard.php">🛡️ Fraud Guard</a></li>
    <li class="active"><a href="security.php">🔒 Security Center</a></li>
    <li><a href="languages.php">🌐 <?php echo __("Multi-Language"); ?></a></li>
  </ul>
  <a href="logout.php" class="logout-btn"><?php echo __("Logout"); ?></a>
</div>
<div class="backdrop" id="backdrop"></div>

<div class="container">
    <div class="form-box active">
        <h2>🔒 Security Center</h2>
        <p>Protecting your financial data with industry-standard security practices</p>

        <!-- Overview -->
        <div class="security-card" style="text-align:center; background: rgba(30,201,139,0.08); border-color: #1ec98b;">
            <h3>Security Status: <span style="color:#1ec98b;">Strong</span></h3>
            <p>All critical security features are active and up to date.</p>
        </div>

        <!-- Data Encryption -->
        <div class="security-card">
            <h3>🔐 Data Encryption</h3>
            <ul class="feature-list">
                <li>
                    <span class="status-dot status-active"></span>
                    <strong>Password Hashing:</strong> bcrypt (Strong)
                </li>
                <li>
                    <span class="status-dot status-active"></span>
                    <strong>Sensitive Data:</strong> AES-256 Encryption Ready
                </li>
                <li>
                    <span class="status-dot status-active"></span>
                    <strong>Session Management:</strong> Secure & Regenerated
                </li>
            </ul>
            <p style="margin-top:15px; font-size:14px; color:var(--muted);">
                Your passwords are never stored in plain text. Financial data can be encrypted before storage.
            </p>
        </div>

        <!-- Secure Backup -->
        <div class="security-card">
            <h3>💾 Secure Backup</h3>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div>
                    <strong>Automated Backups</strong><br>
                    <small style="color:#1ec98b;">✓ Daily Database Backup Enabled</small>
                </div>
                <div>
                    <strong>Storage</strong><br>
                    <small>Encrypted • Offsite Ready</small>
                </div>
            </div>
            <div style="margin-top:20px;">
                <button onclick="alert('Backup initiated! (Demo)')" 
                        style="background:#4f8cff; color:white; border:none; padding:12px 24px; border-radius:12px; cursor:pointer;">
                    📥 Create Manual Backup Now
                </button>
            </div>
        </div>

        <!-- Access Permissions -->
        <div class="security-card">
            <h3>👤 Access Permission Management</h3>
            <p><strong>Your Current Role:</strong> 
                <span style="background:rgba(79,140,255,0.2); color:#b3d1ff; padding:4px 12px; border-radius:999px;">
                    <?= ucfirst($_SESSION['role'] ?? 'User') ?>
                </span>
            </p>
            <ul class="feature-list">
                <li>✅ Personal Data Access</li>
                <li>✅ View Own Transactions & Reports</li>
                <li>🚫 Admin Panel Access (Restricted)</li>
            </ul>
        </div>

        <!-- Privacy Regulation -->
        <div class="security-card">
            <h3>📜 Privacy & Compliance</h3>
            <ul class="feature-list">
                <li>
                    <strong>Privacy Policy</strong> — 
                    <a href="#" style="color:#4f8cff;">View Policy</a>
                </li>
                <li>
                    <strong>Data Consent:</strong> Given on registration
                </li>
                <li>
                    <strong>Right to be Forgotten</strong>
                </li>
            </ul>
            <div style="margin-top:20px; display:flex; gap:12px; flex-wrap:wrap;">
                <button onclick="alert('Your data export has been prepared (Demo)')" 
                        style="flex:1; padding:12px; background:#333; border:none; border-radius:12px; color:white; cursor:pointer;">
                    📤 Download My Data
                </button>
                <button onclick="if(confirm('Are you sure you want to request account deletion?')) alert('Deletion request submitted (Demo)');" 
                        style="flex:1; padding:12px; background:#ff5c7a; border:none; border-radius:12px; color:white; cursor:pointer;">
                    🗑️ Request Account Deletion
                </button>
            </div>
        </div>

        <div style="text-align: center; margin-top: 40px;">
            <a href="user_page.php" class="btn btn-ghost">← Back to Dashboard</a>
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