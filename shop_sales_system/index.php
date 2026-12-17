 <?php
session_start();
if (
    !isset($_SESSION['admin_logged_in']) ||
    $_SESSION['admin_logged_in'] !== true
) {
    header("Location: /shop_sales_system/auth/login.php");
    exit;
}
require_once __DIR__ . '/auth/check_login.php';
?>
 <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Shop Sales Management System</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
        }
        /* =========================
           TOP BAR
        ========================= */
        .topbar {
            height: 60px;
            background-color: #198754;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            position: relative;
        }
        .logo {
            font-size: 20px;
            font-weight: bold;
            margin-left: auto;
            text-align: right
        }
        /* =========================
           HAMBURGER BUTTON
        ========================= */
        .hamburger {
            margin-left: 0;
            width: 45px;
            height: 45px;
            border: none;
            border-radius: 6px;
            background-color: transparent;
            color: white;
            font-size: 30px;
            cursor: pointer;
        }
        .hamburger:hover {
            background-color: rgba(255,255,255,0.15);
        }
        /* =========================
           SIDE MENU
        ========================= */
        .side-menu {
            position: fixed;
            top: 0;
            left: -280px;
            width: 280px;
            height: 100vh;
            background-color: #198754;
            z-index: 9999;
            padding-top: 70px;
            transition: left 0.3s ease;
            box-shadow: -5px 0 15px rgba(0,0,0,0.2);
        }
        /* OPEN MENU */
        .side-menu.open {
            left: 0;
        }
        /* MENU LINKS */
        .side-menu a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 18px 25px;
            font-size: 17px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
        }
        .side-menu a:hover {
            background-color: #146c43;
        }
        /* CLOSE BUTTON */
        .close-menu {
            position: absolute;
            top: 15px;
            left: 18px;
            border: none;
            background: none;
            color: white;
            font-size: 30px;
            cursor: pointer;
        }
        /* =========================
           PAGE CONTENT
        ========================= */
        .container {
            padding: 30px;
            text-align: center;
        }
        .welcome {
            color: #555;
            font-size: 17px;
        }
        #currentDate {
            color: #198754;
            font-weight: bold;
        }
        /* =========================
           DASHBOARD CARDS
        ========================= */
        .cards {
            display: grid;
            grid-template-columns:
            repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .card {
            background-color: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow:
            0 3px 10px
            rgba(0,0,0,0.10);
        }
    </style>
</head>
<body>
    <!-- =========================
         TOP BAR
    ========================= -->
    <div class="topbar">
    <button
        class="hamburger"
        onclick="openMenu()">
        ☰
    </button>
    <div class="logo">
        🛒 Shop Sales System
    </div>
</div>
    <!-- =========================
         SIDE MENU
    ========================= -->
    <div
        id="sideMenu"
        class="side-menu">
        <!-- CLOSE -->
        <button
            class="close-menu"
            onclick="closeMenu()">
            ×
        </button>
        <a href="index.php">
            🏠 Dashboard
        </a>
        <a href="/shop_sales_system/product/product.php">
            📦 Products
        </a>
        <a href="sales/sales.php">
            💰 Sales
        </a>
        <a href="/shop_sales_system/reports/reports.php">
            📊 Reports
        </a>
        <a href="/shop_sales_system/stock/stock.php">
            📦 Stock
        </a>
        <a href="/shop_sales_system/payments/payments.php">
    💳 Payments
</a>
        <a href="/shop_sales_system/customers/customers.php">
            👥 Customers
        </a>
        <a href="auth/logout.php">
            🚪 Logout
        </a>
    </div>
    <!-- =========================
         DASHBOARD
    ========================= -->
    <div class="container">
        <h1>
            Shop Sales Management System
        </h1>
        <p class="welcome">
            Welcome! Manage your shop
            products and sales easily.
        </p>
        <p id="currentDate"></p>
        <div class="cards">
            <div class="card">
                <h2>🛢️ Cooking Oil</h2>
                <p>
                    Manage Cooking Oil sales.
                </p>
            </div>
            <div class="card">
                <h2>💧 Fresh Water</h2>
                <p>
                    Manage Fresh Water sales.
                </p>
            </div>
            <div class="card">
                <h2>🧃 Juice</h2>
                <p>
                    Manage Juice sales.
                </p>
            </div>
            <div class="card">
                <h2>🌾 Unga wa Ngano</h2>
                <p>
                    Manage Unga wa Ngano sales.
                </p>
            </div>
            <!-- Unga wa Mahindi Card -->
<div class="card">
    <h2>🌽 Unga wa Mahindi</h2>
    <p>Manage Unga wa Mahindi sales.</p>
</div>
<!-- Customers Card -->
<div class="card">
    <h2>👥 Customers</h2>
    <p>Manage your shop customers.</p>
    <a href="/shop_sales_system/customers/customers.php">
        View Customers
    </a>
</div>
        </div>
    </div>
    <!-- =========================
         JAVASCRIPT
    ========================= -->
    <script>
        function openMenu() {
            document
            .getElementById("sideMenu")
            .classList
            .add("open");
        }
        function closeMenu() {
            document
            .getElementById("sideMenu")
            .classList
            .remove("open");
        }
        /* CURRENT DATE */
        const today = new Date();
        const options = {
            year: "numeric",
            month: "long",
            day: "numeric"
        };
        document.getElementById("currentDate")
        .textContent =
        "Today: " +
        today.toLocaleDateString(
            "en-US",
            options
        );
    </script>
</body>
</html>