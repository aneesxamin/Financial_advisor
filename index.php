<?php
session_start();

/* ---------- Flash Messages ---------- */
$loginError    = $_SESSION['login_error']    ?? '';
$registerError = $_SESSION['register_error'] ?? '';
$activeForm    = $_SESSION['active_form']    ?? 'login';

unset($_SESSION['login_error'], $_SESSION['register_error'], $_SESSION['active_form']);

function showError($msg) {
    return $msg ? '<p class="error-message">' . htmlspecialchars($msg) . '</p>' : '';
}
function active($form, $current) {
    return $form === $current ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFinance - Login & Register</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: var(--text);
            background:
                radial-gradient(1200px 600px at 15% 10%, rgba(79,140,255,.16), transparent 55%),
                radial-gradient(900px 500px at 80% 30%, rgba(30,201,139,.12), transparent 60%),
                linear-gradient(180deg, var(--bg0), var(--bg1));
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 480px;
            border-radius: var(--r20);
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        /* Header */
        .login-header {
            padding: 40px 30px;
            text-align: center;
            background:
                radial-gradient(600px 300px at 50% 0%, rgba(79,140,255,.20), transparent 70%),
                linear-gradient(180deg, var(--card), var(--card2));
            border: 1px solid var(--line);
            border-bottom: none;
        }

        .logo-big{
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
            border-radius: 20px;
            background: linear-gradient(135deg, var(--primary), var(--primary2));
            box-shadow: 0 10px 30px rgba(79,140,255,.30);
            display:flex;
            align-items:center;
            justify-content:center;
            font-weight: 900;
            font-size: 28px;
            color: #081225;
            letter-spacing:.5px;
        }

        .login-header h1 {
            font-size: 32px;
            margin-bottom: 8px;
            letter-spacing:.3px;
        }

        .login-header p {
            font-size: 15px;
            color: var(--muted);
        }

        /* Form Wrapper */
        .form-wrapper {
            padding: 30px;
            background: linear-gradient(180deg, var(--card), var(--card2));
            border: 1px solid var(--line);
            border-top: none;
        }

        /* Toggle Tabs */
        .toggle-tabs {
            display: flex;
            position: relative;
            margin-bottom: 30px;
            background: rgba(255,255,255,.04);
            border-radius: var(--r16);
            padding: 4px;
            border: 1px solid rgba(255,255,255,.08);
        }

        .tab {
            flex: 1;
            text-align: center;
            padding: 12px;
            font-size: 16px;
            font-weight: 700;
            color: var(--muted);
            cursor: pointer;
            z-index: 2;
            transition: color 0.3s;
            border-radius: var(--r12);
        }

        .tab.active {
            color: var(--text);
        }

        /* Slider */
        .slider {
            position: absolute;
            top: 4px;
            left: 4px;
            width: calc(50% - 8px);
            height: calc(100% - 8px);
            background: linear-gradient(135deg, rgba(79,140,255,.20), rgba(106,92,255,.20));
            border: 1px solid rgba(79,140,255,.30);
            border-radius: var(--r12);
            box-shadow: 0 4px 14px rgba(79,140,255,.20);
            transition: left 0.3s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            z-index: 1;
        }

        /* Form Box */
        .form-box {
            display: none;
            animation: fadeIn 0.4s ease;
        }

        .form-box.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Inputs */
        input, select {
            width: 100%;
            padding: 14px 16px;
            margin-bottom: 16px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: var(--r12);
            font-size: 15px;
            background: rgba(255,255,255,.04);
            color: var(--text);
            transition: all 0.3s;
        }

        input::placeholder{
            color: var(--muted);
        }

        input:focus, select:focus {
            border-color: rgba(79,140,255,.40);
            background: rgba(255,255,255,.06);
            box-shadow: 0 0 0 3px rgba(79,140,255,.10);
            outline: none;
        }

        select{
            cursor: pointer;
        }

        select option{
            background: var(--bg1);
            color: var(--text);
        }

        /* Button */
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary), var(--primary2));
            color: #081225;
            border: 1px solid rgba(79,140,255,.30);
            border-radius: var(--r12);
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 8px 20px rgba(79,140,255,.25);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(79,140,255,.35);
            filter: brightness(1.05);
        }

        button:active {
            transform: translateY(0);
        }

        /* Toggle Link */
        .toggle-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: var(--muted);
        }

        .toggle-link a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            transition: color .2s;
        }

        .toggle-link a:hover {
            color: var(--primary2);
            text-decoration: underline;
        }

        /* Error Message */
        .error-message {
            background: rgba(255,92,122,.16);
            color: #ffd3dc;
            padding: 12px 16px;
            border-radius: var(--r12);
            margin-bottom: 16px;
            text-align: center;
            font-weight: 500;
            border: 1px solid rgba(255,92,122,.24);
            font-size: 14px;
        }

        /* Responsive */
        @media (max-width: 500px){
            .login-header h1{ font-size: 28px; }
            .form-wrapper{ padding: 24px; }
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-header">
        <div class="logo-big">MF</div>
        <h1>MyFinance</h1>
        <p>Take control of your money 💰</p>
    </div>

    <div class="form-wrapper">
        <div class="toggle-tabs">
            <div class="slider" id="slider"></div>
            <div class="tab active" onclick="showForm('login-form')">Login</div>
            <div class="tab" onclick="showForm('register-form')">Register</div>
        </div>

        <!-- Login Form -->
        <div class="form-box <?= active('login', $activeForm) ?>" id="login-form">
            <form action="login_register.php" method="post">
                <?= showError($loginError) ?>
                <input type="email" name="email" placeholder="Email Address" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="login">Login</button>
                <div class="toggle-link">
                    Don't have an account? <a href="#" onclick="showForm('register-form')">Register Now</a>
                </div>
            </form>
        </div>

        <!-- Register Form -->
        <div class="form-box <?= active('register', $activeForm) ?>" id="register-form">
            <form action="login_register.php" method="post">
                <?= showError($registerError) ?>
                <input type="text" name="name" placeholder="Full Name" required>
                <input type="email" name="email" placeholder="Email Address" required>
                <input type="password" name="password" placeholder="Create Password" required>
                <select name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit" name="register">Create Account</button>
                <div class="toggle-link">
                    Already have an account? <a href="#" onclick="showForm('login-form')">Login Here</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showForm(formId) {
    // Hide all forms
    document.querySelectorAll('.form-box').forEach(box => {
        box.classList.remove('active');
    });

    // Show selected form
    document.getElementById(formId).classList.add('active');

    // Update tabs
    const tabs = document.querySelectorAll('.tab');
    tabs.forEach(tab => tab.classList.remove('active'));

    if (formId === 'login-form') {
        tabs[0].classList.add('active');
        document.getElementById('slider').style.left = '4px';
    } else {
        tabs[1].classList.add('active');
        document.getElementById('slider').style.left = 'calc(50% + 4px)';
    }
}

// Initialize slider position on page load
window.addEventListener('DOMContentLoaded', () => {
    const activeTab = document.querySelector('.form-box.active');
    if (activeTab && activeTab.id === 'register-form') {
        document.getElementById('slider').style.left = 'calc(50% + 4px)';
        document.querySelectorAll('.tab')[1].classList.add('active');
        document.querySelectorAll('.tab')[0].classList.remove('active');
    }
});
</script>

</body>
</html>
