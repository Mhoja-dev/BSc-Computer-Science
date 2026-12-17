<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/check_login.php';
$sql = "
    SELECT
        p.id,
        p.sale_id,
        p.amount,
        p.payment_method,
        p.payment_date,
        p.reference_number,
        p.notes
    FROM payments p
    ORDER BY p.payment_date DESC, p.id DESC
";
$result = $conn->query($sql);
if (!$result) {
    die("Unable to load payments.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #263238;
        }
        .container {
            max-width: 1200px;
            margin: auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }
        h1 {
            margin: 0;
            font-size: 28px;
        }
        .button {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 7px;
            text-decoration: none;
            color: white;
            background: #1b8432ff;
        }
        .table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }
        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #3c7f3eff;
        }
        th {
            background: #338d55ff;
        }
        .empty {
            padding: 25px;
            text-align: center;
            color: #64748b;
        }
        .back {
            display: inline-block;
            margin-top: 20px;
            color: #25eba9ff;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💳 Payment Management</h1>
            <a class="button"
               href="/shop_sales_system/payments/add_payment.php">
                + Record Payment
            </a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Sale ID</th>
                        <th>Amount (TSh)</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= (int) $row['id'] ?></td>
                                <td><?= (int) $row['sale_id'] ?></td>
                                <td><?= number_format((float) $row['amount'], 2) ?></td>
                                <td><?= htmlspecialchars($row['payment_method'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['payment_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['reference_number'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty">
                                No payments recorded yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a class="back" href="/shop_sales_system/index.php">
            ← Back to Dashboard
        </a>
    </div>
</body>
</html>