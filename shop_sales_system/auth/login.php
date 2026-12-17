<?php
session_start();
include("../config/database.php");
$error = "";
/*
|--------------------------------------------------------------------------
| Create Admin Table Automatically
|--------------------------------------------------------------------------
*/
$create_admin_table = "
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)
";
$conn->query($create_admin_table);
/*
|--------------------------------------------------------------------------
| Create Default Admin
|--------------------------------------------------------------------------
*/
$check_admin = $conn->query(
    "SELECT id FROM admins
     WHERE username = 'admin'
     LIMIT 1"
);
if ($check_admin->num_rows == 0) {
    $username = "admin";
    $password = password_hash(
        "Admin@12345",
        PASSWORD_DEFAULT
    );
    $stmt = $conn->prepare(
        "INSERT INTO admins
        (username, password)
        VALUES (?, ?)"
    );
    $stmt->bind_param(
        "ss",
        $username,
        $password
    );
    $stmt->execute();
    $stmt->close();
}
/*
|--------------------------------------------------------------------------
| Login
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $stmt = $conn->prepare(
        "SELECT id, username, password
         FROM admins
         WHERE username = ?
         LIMIT 1"
    );
    $stmt->bind_param(
        "s",
        $username
    );
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        if (
            password_verify(
                $password,
                $admin["password"]
            )
        ) {
            session_regenerate_id(true);
            $_SESSION["admin_logged_in"] = true;
            $_SESSION["admin_id"] =
                $admin["id"];
            $_SESSION["admin_username"] =
                $admin["username"];
            header(
                "Location: ../index.php"
            );
            exit;
        } else {
            $error =
                "Incorrect password.";
        }
    } else {
        $error =
            "Admin username not found.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width,
        initial-scale=1.0"
    >
    <title>
        Admin Login
    </title>
    <link
        rel="stylesheet"
        href="../assets/css/style.css"
    >
    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }
    body {
        font-family: Arial, Helvetica, sans-serif;
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
        background: linear-gradient(135deg, #064e3b, #16a34a, #86efac);
    }
    .login-container {
        width: 100%;
        max-width: 420px;
        padding: 38px 32px;
        background: #ffffff;
        border-radius: 20px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
    }
    .login-header {
        text-align: center;
        margin-bottom: 28px;
    }
    .login-icon {
        width: 75px;
        height: 75px;
        margin: 0 auto 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #dcfce7;
        border-radius: 50%;
        font-size: 34px;
    }
    .login-header h1 {
        color: #166534;
        font-size: 28px;
        margin-bottom: 10px;
    }
    .login-header p {
        color: #64748b;
        font-size: 14px;
        line-height: 1.6;
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 14px;
        font-weight: bold;
    }
    .form-group input {
        width: 100%;
        padding: 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        outline: none;
        font-size: 15px;
        transition: 0.3s;
    }
    .form-group input:focus {
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
    }
    .login-button {
        width: 100%;
        padding: 15px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, #15803d, #22c55e);
        color: white;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        transition: 0.3s;
    }
    .login-button:hover {
        background: linear-gradient(135deg, #166534, #15803d);
        transform: translateY(-2px);
    }
    .login-footer {
        margin-top: 25px;
        text-align: center;
        color: #64748b;
        font-size: 12px;
    }
    @media (max-width: 480px) {
        .login-container {
            padding: 30px 22px;
        }
        .login-header h1 {
            font-size: 24px;
        }
    }
</style>
</head>
<body class="login-page">
<div class="login-container">
    <div class="login-box">
        <div class="login-icon">
            🔐
        </div>
        <h1>
            Admin Login
        </h1>
        <p>
            Shop Sales Management System
        </p>
        <?php
        if ($error != "") {
            echo "
            <div class='login-error'>
                $error
            </div>
            ";
        }
        ?>
        <form
            method="POST"
        >
            <label>
                Username
            </label>
            <input
                type="text"
                name="username"
                placeholder="Enter username"
                required
            >
            <label>
                Password
            </label>
            <input
                type="password"
                name="password"
                placeholder="Enter password"
                required
            >
            <button
                type="submit"
            >
                Login
            </button>
        </form>
    </div>
</div>
</body>
</html>