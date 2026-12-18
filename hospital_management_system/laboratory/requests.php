<?php
session_start();
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
requireRole(['admin', 'lab_technician']);
// Fetch laboratory requests
$sql = "
    SELECT
        lo.lab_order_id,
        lo.request_date,
        lo.status,
        p.full_name AS patient_name,
        d.full_name AS doctor_name,
        COUNT(oi.lab_order_item_id) AS total_tests
    FROM lab_orders lo
    INNER JOIN patients p
        ON lo.patient_id = p.patient_id
    INNER JOIN doctors d
        ON lo.doctor_id = d.doctor_id
    LEFT JOIN lab_order_items oi
        ON lo.lab_order_id = oi.lab_order_id
    GROUP BY
        lo.lab_order_id,
        lo.request_date,
        lo.status,
        p.full_name,
        d.full_name
    ORDER BY lo.request_date DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laboratory Requests</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f4f4fa;
            margin: 0;
            padding: 25px;
        }
        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        h2 {
            color: #512da8;
            margin-top: 0;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #512da8;
            text-decoration: none;
            font-weight: bold;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }
        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #512da8;
            color: white;
        }
        tr:hover {
            background: #f7f4ff;
        }
        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 15px;
            background: #fff0c2;
            color: #805b00;
            font-size: 12px;
            font-weight: bold;
        }
        .view-btn {
            display: inline-block;
            background: #512da8;
            color: white;
            padding: 9px 14px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
        }
        .view-btn:hover {
            background: #311b92;
        }
        .empty {
            padding: 20px;
            text-align: center;
            color: #666;
        }
    </style>
</head>
<body>
<div class="container">
    <a href="index.php" class="back-link">
        &larr; Back to Laboratory Dashboard
    </a>
    <h2>Laboratory Requests</h2>
    <p>View and manage laboratory test requests approved by doctors.</p>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Patient Name</th>
                    <th>Requested By</th>
                    <th>Total Tests</th>
                    <th>Request Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($requests) > 0): ?>
                    <?php foreach ($requests as $request): ?>
                        <tr>
                            <td>
                                #<?= htmlspecialchars($request['lab_order_id']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($request['patient_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($request['doctor_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($request['total_tests']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($request['request_date']) ?>
                            </td>
                            <td>
                                <span class="status">
                                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $request['status']))) ?>
                                </span>
                            </td>
                            <td>
                                <a
                                    href="order_details.php?id=<;?= (int)$request['lab_order_id'] ?>"
                                    class="view-btn">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty">
                            No laboratory requests found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>