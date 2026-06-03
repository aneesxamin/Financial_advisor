<?php
session_start();

// Check if the user is logged in and has the 'admin' role
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

require_once 'config.php'; // Connect to database

// Fetch all users from the database
$sql = "SELECT name, email, role FROM user";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | MyFinance</title>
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

        .wrap{
            width: min(1150px, 100%);
            margin: 0 auto;
            padding: 22px 16px 60px;
        }

        /* Top Bar */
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
            background: linear-gradient(135deg, var(--danger), #ff8c42);
            box-shadow: 0 10px 24px rgba(255,92,122,.30);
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
            padding: 10px 16px;
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,.14);
            cursor:pointer;
            font-weight: 700;
            transition: transform .15s ease, filter .15s ease, box-shadow .15s ease;
            user-select:none;
            white-space:nowrap;
            font-size: 14px;
        }
        .btn:active{ transform: translateY(0px); }

        .btn-danger{
            background: rgba(255,92,122,.16);
            border-color: rgba(255,92,122,.24);
            color: #ffd3dc;
        }
        .btn-danger:hover{ transform: translateY(-1px); background: rgba(255,92,122,.22); }

        .btn-ghost{
            background: rgba(255,255,255,.06);
            color: rgba(234,240,255,.92);
            box-shadow:none;
        }
        .btn-ghost:hover{ transform: translateY(-1px); background: rgba(79,140,255,.10); border-color: rgba(79,140,255,.22); }

        /* Hero */
        .hero{
            margin-top: 16px;
            padding: 18px 18px;
            border-radius: var(--r20);
            border: 1px solid var(--line);
            background:
                radial-gradient(900px 300px at 10% 10%, rgba(255,92,122,.18), transparent 55%),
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

        /* Modules Card */
        .modules-card{
            margin-top: 14px;
            padding: 18px;
            border-radius: var(--r20);
            border: 1px solid rgba(255,255,255,.10);
            background: linear-gradient(180deg, var(--card), var(--card2));
            box-shadow: var(--shadow2);
        }

        .modules-card h3{
            font-size: 18px;
            margin-bottom: 14px;
            letter-spacing:.2px;
        }

        .module-list{
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .module-list li{
            margin: 10px 0;
        }

        .module-link{
            display:flex;
            align-items:center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: var(--r16);
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            transition: all .18s ease;
            font-size: 15px;
        }

        .module-link:hover{
            transform: translateY(-2px);
            background: rgba(79,140,255,.10);
            border-color: rgba(79,140,255,.22);
        }

        .module-icon{
            font-size: 20px;
        }

        /* Users Table */
        .section-title{
            margin-top: 18px;
            margin-bottom: 12px;
        }
        .section-title h3{
            font-size: 18px;
            letter-spacing:.2px;
            margin-bottom: 4px;
        }
        .section-title p{
            color: var(--muted);
            font-size: 13px;
        }

        .table-card{
            border-radius: var(--r20);
            border: 1px solid rgba(255,255,255,.10);
            background: linear-gradient(180deg, var(--card), var(--card2));
            box-shadow: var(--shadow2);
            overflow: hidden;
        }

        table{
            width: 100%;
            border-collapse: collapse;
        }

        thead{
            background: rgba(255,255,255,.05);
        }

        th{
            padding: 14px 16px;
            text-align: left;
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .5px;
            border-bottom: 1px solid rgba(255,255,255,.10);
        }

        td{
            padding: 14px 16px;
            font-size: 14px;
            border-bottom: 1px solid rgba(255,255,255,.06);
        }

        tbody tr:hover{
            background: rgba(255,255,255,.03);
        }

        tbody tr:last-child td{
            border-bottom: none;
        }

        .role-badge{
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        .role-admin{
            background: rgba(255,92,122,.16);
            color: #ffd3dc;
            border: 1px solid rgba(255,92,122,.24);
        }

        .role-user{
            background: rgba(79,140,255,.16);
            color: #b3d1ff;
            border: 1px solid rgba(79,140,255,.24);
        }

        /* Footer Actions */
        .footer-actions{
            margin-top: 18px;
            display:flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .footer{
            margin-top: 18px;
            display:flex;
            justify-content:center;
            color: var(--muted);
            font-size: 12px;
        }

        /* Empty State */
        .empty-state{
            padding: 40px 20px;
            text-align: center;
            color: var(--muted);
        }

        /* Responsive */
        @media (max-width: 980px){
            .brand{ min-width: unset; }
            table{ font-size: 13px; }
            th, td{ padding: 10px 12px; }
        }
    </style>
</head>
<body>
    <div class="wrap">

        <!-- Top bar -->
        <div class="topbar">
            <div class="brand">
                <div class="logo">⚡</div>
                <div>
                    <h1>MyFinance Admin</h1>
                    <p>Control Panel</p>
                </div>
            </div>

            <div class="right-actions">
                <div class="pill">
                    Admin: <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>
                </div>
                <div class="pill">
                    <?php echo date("F j, Y"); ?>
                </div>
                <a class="btn btn-danger" href="logout.php">Logout</a>
            </div>
        </div>

        <!-- Welcome / hero -->
        <div class="hero">
            <h2>Welcome back, Admin <?php echo htmlspecialchars($_SESSION['name']); ?>! 👋</h2>
            <p>Manage users, monitor transactions, and keep the system running smoothly.</p>
        </div>

        <!-- Admin Modules -->
        <div class="modules-card">
            <h3>🛠️ Admin Modules</h3>
            <ul class="module-list">
                <li>
                    <a href="transactions.php?view=all" class="module-link">
                        <span class="module-icon">📊</span>
                        <span>View All Users' Transactions</span>
                    </a>
                </li>
                <li>
                    <a href="transactions.php" class="module-link">
                        <span class="module-icon">💰</span>
                        <span>View My Own Transactions</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Users Table -->
        <div class="section-title">
            <h3>👥 All Registered Users</h3>
            <p>Complete list of users in the system</p>
        </div>

        <div class="table-card">
            <?php if ($result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo strtolower($row['role']); ?>">
                                        <?php echo ucfirst($row['role']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No users found in the system.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer Actions -->
        <div class="footer-actions">
            <a href="user_page.php" class="btn btn-ghost">← Back to User Dashboard</a>
        </div>

        <div class="footer">
            <p>MyFinance Admin Panel • Manage your platform with ease</p>
        </div>

    </div>
</body>
</html>
