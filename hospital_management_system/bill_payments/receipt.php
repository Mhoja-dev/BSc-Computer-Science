<?php
require_once "../db_connect.php";
if (!isset($_GET['payment_id']) || !is_numeric($_GET['payment_id'])) {
    die("Invalid payment receipt.");
}
$payment_id = (int) $_GET['payment_id'];
$query = $pdo->prepare("
    SELECT
        bp.payment_id,
        bp.amount_paid,
        bp.payment_method,
        bp.payment_date,
        bp.reference_number,
        b.invoice_number,
        p.full_name AS patient_name
    FROM bill_payments bp
    INNER JOIN bills b ON bp.bill_id = b.bill_id
    INNER JOIN patients p ON b.patient_id = p.patient_id
    WHERE bp.payment_id = ?
");
$query->execute([$payment_id]);
$receipt = $query->fetch(PDO::FETCH_ASSOC);
if (!$receipt) {
    die("Payment receipt not found.");
}
function clean($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 30px;
        }
        .receipt {
            background: white;
            max-width: 650px;
            margin: auto;
            padding: 30px;
            border: 1px solid #ddd;
        }
        h2, .center {
            text-align: center;
        }
        h2 {
            color: #5635a5;
        }
        .details {
            margin-top: 25px;
            line-height: 2;
        }
        .amount {
            font-size: 22px;
            font-weight: bold;
            color: #5635a5;
        }
        .print-btn {
            display: block;
            margin: 25px auto 0;
            padding: 12px 25px;
            background: #5635a5;
            color: white;
            border: none;
            cursor: pointer;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .receipt {
                border: none;
            }
            .action-buttons {
                display: none !important;
            }
            .action-buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 25px;
    flex-wrap: wrap;
}
.back-btn {
    display: inline-block;
    padding: 12px 20px;
    background: #198754;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
}
.back-btn:hover {
    background: #146c43;
}
        }
    </style>
</head>
<body>
<div class="receipt">
    <h2>HOSPITAL MANAGEMENT SYSTEM</h2>
    <p class="center">OFFICIAL PAYMENT RECEIPT</p>
    <hr>
    <div class="details">
        <p><strong>Receipt Number:</strong>
            <?php echo clean($receipt['payment_id']); ?>
        </p>
        <p><strong>Invoice Number:</strong>
            <?php echo clean($receipt['invoice_number']); ?>
        </p>
        <p><strong>Patient Name:</strong>
            <?php echo clean($receipt['patient_name']); ?>
        </p>
        <p><strong>Payment Date:</strong>
            <?php echo clean($receipt['payment_date']); ?>
        </p>
        <p><strong>Payment Method:</strong>
            <?php echo clean($receipt['payment_method']); ?>
        </p>
        <p><strong>Reference Number:</strong>
            <?php echo clean($receipt['reference_number'] ?: 'N/A'); ?>
        </p>
        <hr>
        <p>Amount Paid:</p>
        <p class="amount">
            TSh <?php echo number_format((float)$receipt['amount_paid'], 2); ?>
        </p>
    </div>
    <hr>
    <div class="action-buttons">
    <a href="bill_payments.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
        Back to Billing Management
    </a>
    <button class="print-btn" onclick="window.print()">
        <i class="fas fa-print"></i>
        Print Receipt
    </button>
</div>
</div>
</body>
</html>