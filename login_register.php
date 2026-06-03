<?php
session_start();
require_once 'config.php';

/* ====================  REGISTER  ==================== */
if (isset($_POST['register'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];               // admin / user

    // ---- check if email already exists (prepared) ----
    $stmt = $conn->prepare("SELECT email FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $_SESSION['register_error'] = "Email is already registered!";
        $_SESSION['active_form']   = "register";
        $stmt->close();
        header("Location: index.php");
        exit();
    }
    $stmt->close();

    // ---- insert new user (prepared) ----
    $stmt = $conn->prepare("INSERT INTO user (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $password, $role);

    if ($stmt->execute()) {
        header("Location: index.php");
    } else {
        $_SESSION['register_error'] = "Registration failed!";
        $_SESSION['active_form']   = "register";
        header("Location: index.php");
    }
    $stmt->close();
    exit();
}

/* ====================  LOGIN  ==================== */
if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // ---- find user (prepared) - INCLUDE id in SELECT ----
    $stmt = $conn->prepare("SELECT id, name, email, password, role FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        // Email does NOT exist
        $_SESSION['login_error']   = "No account found with that email.";
        $_SESSION['active_form']  = "login";
        $stmt->close();
        header("Location: index.php");
        exit();
    }

    // Bind all 5 columns: id, name, email, password, role
    $stmt->bind_result($db_id, $db_name, $db_email, $db_hash, $db_role);
    $stmt->fetch();
    $stmt->close();

    // ---- verify password ----
    if (password_verify($password, $db_hash)) {
        // SUCCESS
        $_SESSION['user_id'] = $db_id;  // Save user_id
        $_SESSION['name']    = $db_name;
        $_SESSION['email']   = $db_email;
        $_SESSION['role']    = $db_role;

        if ($db_role === 'admin') {
            header("Location: admin_page.php");
        } else {
            header("Location: user_page.php");
        }
        exit();
    } else {
        // WRONG password (email existed)
        $_SESSION['login_error']   = "Incorrect password.";
        $_SESSION['active_form']  = "login";
        header("Location: index.php");
        exit();
    }
}