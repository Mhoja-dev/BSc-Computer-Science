<?php
session_start();
require_once "../config/database.php";
// Check sale ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: sales.php");
    exit;
}
$sale_id = intval($_GET['id']);
// Get sale information
$saleQuery = $conn->prepare(
    "SELECT
        sales.id,
        sales.quantity_sold,
        sales.total_amount,
        sales.sale_date,
        sales.created_at,
        products.product_name,
        products.price
     FROM sales
     JOIN products
     ON sales.product_id = products.id
     WHERE sales.id = ?"
);
$saleQuery->bind_param("i", $sale_id);
$saleQuery->execute();
$saleResult = $saleQuery->get_result();
// Check if sale exists
if ($saleResult->num_rows === 0) {
    $saleQuery->close();
    die("Sale not found.");
}
$sale = $saleResult->fetch_assoc();
$saleQuery->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>Sales Receipt</title>
    <style>
        body {
            margin: 0;
            padding: 30px;
            background: #f4f7f5;
            font-family: Arial, sans-serif;
        }
        .receipt {
            width: 380px;
            max-width: 100%;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #999;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .receipt-header h1 {
            margin: 0 0 8px;
            color: #168a45;
            font-size: 24px;
        }
        .receipt-header p {
            margin: 4px 0;
            color: #666;
        }
        .receipt-info {
            margin-bottom: 20px;
        }
        .receipt-info p {
            margin: 7px 0;
        }
        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .receipt-table th,
        .receipt-table td {
            padding: 10px 5px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        .receipt-table th:last-child,
        .receipt-table td:last-child {
            text-align: right;
        }
        .total-row td {
            font-size: 18px;
            font-weight: bold;
            color: #168a45;
            border-bottom: none;
            padding-top: 18px;
        }
        .receipt-footer {
            text-align: center;
            border-top: 2px dashed #999;
            margin-top: 25px;
            padding-top: 18px;
            color: #666;
        }
        .receipt-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 20px auto;
            max-width: 440px;
        }
        .print-btn,
        .back-btn {
            border: none;
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 7px;
            font-weight: bold;
            cursor: pointer;
            color: white;
        }
        .print-btn {
            background: #168a45;
        }
        .back-btn {
            background: #777;
        }
        .print-btn:hover,
        .back-btn:hover {
            opacity: 0.9;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .receipt {
                width: 100%;
                max-width: 380px;
                margin: 0 auto;
                box-shadow: none;
                border-radius: 0;
            }
            .receipt-actions {
                display: none;
            }
        }
    </style>
</head>
<body>
<div class="receipt">
    <div class="receipt-header">
        <h1>SHOP SALES MANAGEMENT SYSTEM</h1>
        <p>Sales Receipt</p>
    </div>
    <div class="receipt-info">
        <p>
            <strong>Receipt No:</strong>
            <?php echo $sale['id']; ?>
        </p>
        <p>
            <strong>Sale Date:</strong>
            <?php echo htmlspecialchars($sale['sale_date']); ?>
        </p>
    </div>
    <table class="receipt-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <?php
                    echo htmlspecialchars(
                        $sale['product_name']
                    );
                    ?>
                </td>
                <td>
                    TSh
                    <?php
                    echo number_format(
                        $sale['price'],
                        2
                    );
                    ?>
                </td>
            </tr>
            <tr>
                <td>
                    Quantity:
                    <?php echo $sale['quantity_sold']; ?>
                </td>
                <td>
                    TSh
                    <?php
                    echo number_format(
                        $sale['total_amount'],
                        2
                    );
                    ?>
                </td>
            </tr>
            <tr class="total-row">
                <td>
                    TOTAL
                </td>
                <td>
                    TSh
                    <?php
                    echo number_format(
                        $sale['total_amount'],
                        2
                    );
                    ?>
                </td>
            </tr>
        </tbody>
    </table>
    <div class="receipt-footer">
        <p>Thank you for your purchase!</p>
        <p>Shop Sales Management System</p>
    </div>
</div>
<div class="receipt-actions">
    <button
        onclick="window.print()"
        class="print-btn"
    >
        🖨️ Print Receipt
    </button>
    <a
        href="sales.php"
        class="back-btn"
    >
        ← Back to Sales
    </a>
</div>
</body>
</html>