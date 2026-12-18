<?php
session_start();
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
requireRole(['admin', 'lab_technician']);
$pendingOrders = 0;
$totalOrders = 0;
$totalTests = 0;
$recentOrders = [];
$errorMessage = '';
try {
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM lab_orders
        WHERE status = 'pending'
    ");
    $pendingOrders = (int) $stmt->fetchColumn();
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM lab_orders
    ");
    $totalOrders = (int) $stmt->fetchColumn();
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM lab_tests
        WHERE is_active = 1
    ");
    $totalTests = (int) $stmt->fetchColumn();
    $stmt = $pdo->query("
        SELECT
            lo.lab_order_id,
            p.full_name,
            d.full_name AS doctor_name,
            lo.request_date,
            lo.status
        FROM lab_orders lo
        INNER JOIN patients p
            ON lo.patient_id = p.patient_id
        INNER JOIN doctors d
            ON lo.doctor_id = d.doctor_id
        ORDER BY lo.request_date DESC
        LIMIT 10
    ");
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $errorMessage = 'Unable to load laboratory dashboard information.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laboratory Dashboard | HMS</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f5fb;
            color: #333;
        }
        .header {
            background: #fff;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        .header h1 {
            margin: 0 0 8px;
            color: #5636a5;
        }
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }
        .card {
            background: #fff;
            padding: 22px;
            border-radius: 10px;
            border-left: 5px solid #6741b5;
        }
        .card h3 {
            margin: 0 0 12px;
            font-size: 15px;
            color: #666;
        }
        .number {
            font-size: 30px;
            font-weight: bold;
            color: #5636a5;
        }
        .section {
            background: #fff;
            padding: 22px;
            border-radius: 10px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        th {
            background: #f5f2fc;
            color: #5636a5;
        }
        .status {
            font-weight: bold;
            text-transform: capitalize;
        }
        .message {
            padding: 12px;
            background: #fff0f0;
            color: #a52222;
            border-radius: 6px;
        }
        @media(max-width: 600px) {
            body {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laboratory Dashboard</h1>
        <div style="margin: 15px 0;">
    <a href="requests.php"
       style="display:inline-block;
              background:#512da8;
              color:white;
              padding:12px 20px;
              text-decoration:none;
              border-radius:6px;
              font-weight:bold;">
        View Laboratory Requests
    </a>
</div>
        <p>Hospital Management System - Laboratory Department</p>
        <p>Welcome, Laboratory Technician</p>
    </div>
    <?php if ($errorMessage): ?>
        <div class="message">
            <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>
    <div class="cards">
        <div class="card">
            <h3>Pending Requests</h3>
            <div class="number">
                <?= $pendingOrders ?>
            </div>
        </div>
        <div class="card">
            <h3>Total Lab Orders</h3>
            <div class="number">
                <?= $totalOrders ?>
            </div>
        </div>
        <div class="card">
            <h3>Available Tests</h3>
            <div class="number">
                <?= $totalTests ?>
            </div>
        </div>
    </div>
    <div class="section">
        <h2>Recent Laboratory Requests</h2>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Patient Name</th>
                    <th>Doctor</th>
                    <th>Request Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentOrders)): ?>
                    <tr>
                        <td colspan="5">
                            No laboratory requests available.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td>
                                <?= (int) $order['lab_order_id'] ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($order['full_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($order['doctor_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($order['request_date']) ?>
                            </td>
                            <td class="status">
                                <?= htmlspecialchars($order['status']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>