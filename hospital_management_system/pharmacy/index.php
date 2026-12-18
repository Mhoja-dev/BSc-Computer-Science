<?php
require_once __DIR__ . '/../auth.php';
requireLogin();
// Allow only authorized Pharmacy users
requireRole(['admin', 'pharmacist', 'doctor']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Dashboard | Hospital Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        body {
            background: #f4f7fb;
            color: #263238;
        }
        .pharmacy-container {
            padding: 30px;
        }
        .page-header {
            background: #ffffff;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .page-header h1 {
            color: #176b57;
            margin-bottom: 8px;
        }
        .page-header p {
            color: #687780;
        }
        .pharmacy-label {
            display: inline-block;
            margin-top: 15px;
            padding: 8px 13px;
            background: #e4f4ef;
            color: #176b57;
            border-radius: 20px;
            font-size: 13px;
        }
        .section-title {
            margin: 25px 0 15px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 20px;
        }
        .stat-card {
    background: #EDE7F6;
    padding: 23px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(103, 58, 183, 0.12);
    border: 1px solid #D1C4E9;
    transition: 0.3s ease;
}
.stat-card {
    display: block;
    text-decoration: none;
    color: inherit;
    cursor: pointer;
}
.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 16px rgba(103, 58, 183, 0.18);
}
.stat-card h2 {
    color: #673AB7;
}
.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 16px rgba(103, 58, 183, 0.18);
}
.stat-card h2 {
    font-size: 28px;
    color: #673AB7;
}
        .stat-icon {
            font-size: 28px;
            margin-bottom: 15px;
        }
        .stat-card p {
            color: #687780;
            margin-bottom: 10px;
        }
        .stat-card h2 {
            font-size: 28px;
            color: #176b57;
        }
        .stat-card small {
            color: #89949b;
        }
        .module-panel {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-top: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .module-panel p {
            color: #687780;
            line-height: 1.7;
            margin-top: 10px;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #176b57;
            text-decoration: none;
            font-weight: bold;
        }
        @media (max-width: 600px) {
            .pharmacy-container {
                padding: 15px;
            }
        }
        .pharmacy-navigation {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin: 25px 0;
}
.pharmacy-link {
    background: #673AB7;
    color: white;
    padding: 14px 22px;
    border-radius: 9px;
    text-decoration: none;
    font-weight: bold;
    transition: 0.3s;
}
.pharmacy-link:hover {
    background: #512DA8;
    transform: translateY(-3px);
}
    </style>
</head>

<body>
<div class="pharmacy-container">
    <header class="page-header">
        <h1>💊 Pharmacy Management</h1>
        <p>
            Hospital Pharmacy Inventory and Management Dashboard
        </p>
        <span class="pharmacy-label">
            Pharmacy Module
        </span>
    </header>
    </header>
<div class="pharmacy-navigation">
    <a href="medicines.php" class="pharmacy-link">
        💊 Medicine Inventory
    </a>
    <a href="add_medicine.php" class="pharmacy-link">
        ➕ Add New Medicine
    </a>
    <a href="categories.php" class="pharmacy-link">
        📂 Medicine Categories
    </a>
    <?php if (in_array(strtolower(trim($_SESSION['role'] ?? '')), ['admin', 'pharmacist'], true)): ?>
        <a href="suppliers.php" class="pharmacy-link">
            🏭 Suppliers Management
    </a>
    <a href="stock_in.php" class="pharmacy-link">
        📥 Stock In
    </a>
    <a href="stock_out.php" class="pharmacy-link">
    📤 Stock Out
</a>
</a>
</div>
    <?php endif; ?>
</div>
<h2 class="section-title">Pharmacy Overview</h2>
    <section class="stats-grid">
    <a href="medicines.php" class="stat-card">
        <div class="stat-icon">💊</div>
        <p>Total Medicines</p>
        <h2>--</h2>
        <small>Registered medicines</small>
    </a>
    <a href="medicines.php?filter=available" class="stat-card">
        <div class="stat-icon">📦</div>
        <p>Available Stock</p>
        <h2>--</h2>
        <small>Medicines in inventory</small>
    </a>
    <a href="low_stock.php" class="stat-card">
        <div class="stat-icon">⚠️</div>
        <p>Low Stock</p>
        <h2>--</h2>
        <small>Medicines requiring attention</small>
    </a>
    <a href="expiry_tracking.php" class="stat-card">
        <div class="stat-icon">⏰</div>
        <p>Expiring Medicines</p>
        <h2>--</h2>
        <small>Medicines approaching expiry</small>
    </a>
</section>
    <section class="module-panel">
        <h2>Welcome to Pharmacy Management</h2>
        <p>
            This module will help authorized hospital staff
            manage medicines, inventory, stock movements,
            suppliers and pharmacy reports.
        </p>
        <p>
            Pharmacy features are being developed step by step.
        </p>
        <a href="../dashboard.php" class="back-link">
            ← Back to Main Dashboard
        </a>
    </section>
</div>
</body>
</html>