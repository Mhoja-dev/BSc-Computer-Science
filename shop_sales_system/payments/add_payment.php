<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/check_login.php';
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sale_id = filter_input(INPUT_POST, 'sale_id', FILTER_VALIDATE_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $payment_method = $_POST['payment_method'] ?? '';
    $reference_number = trim($_POST['reference_number'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $allowed_methods = [
        'Cash',
        'M-Pesa',
        'Tigo Pesa',
        'Airtel Money',
        'Bank Transfer'
    ];
    if (
        !$sale_id ||
        $amount === false ||
        $amount === null ||
        $amount <= 0 ||
        !in_array($payment_method, $allowed_methods, true)
    ) {
        $error = 'Please enter a valid sale, amount and payment method.';
    } else {
        $saleQuery = $conn->prepare(
            "SELECT id, total_amount FROM sales WHERE id = ?"
        );
        $saleQuery->bind_param("i", $sale_id);
        $saleQuery->execute();
        $sale = $saleQuery->get_result()->fetch_assoc();
        $saleQuery->close();
        if (!$sale) {
            $error = 'The selected sale was not found.';
        } else {
            $paidQuery = $conn->prepare(
                "SELECT COALESCE(SUM(amount), 0) AS total_paid
                 FROM payments WHERE sale_id = ?"
            );
            $paidQuery->bind_param("i", $sale_id);
            $paidQuery->execute();
            $paid = $paidQuery->get_result()->fetch_assoc();
            $paidQuery->close();
            $total = (float) $sale['total_amount'];
            $alreadyPaid = (float) $paid['total_paid'];
            $balance = $total - $alreadyPaid;
            if ($balance <= 0) {
                $error = 'This sale is already fully paid.';
            } elseif ($amount > $balance + 0.00001) {
                $error = 'Payment exceeds the remaining balance.';
            } else {
                $reference = $reference_number !== ''
                    ? $reference_number
                    : null;
                $noteValue = $notes !== '' ? $notes : null;
                $insert = $conn->prepare(
                    "INSERT INTO payments
                    (sale_id, amount, payment_method, reference_number, notes)
                    VALUES (?, ?, ?, ?, ?)"
                );
                $insert->bind_param(
                    "idsss",
                    $sale_id,
                    $amount,
                    $payment_method,
                    $reference,
                    $noteValue
                );
                if ($insert->execute()) {
                    $message = 'Payment recorded successfully.';
                } else {
                    $error = 'Unable to record payment. Please try again.';
                }
                $insert->close();
            }
        }
    }
}
$salesResult = $conn->query(
    "SELECT
        s.id,
        s.total_amount,
        COALESCE(SUM(p.amount), 0) AS total_paid
     FROM sales s
     LEFT JOIN payments p ON p.sale_id = s.id
     GROUP BY s.id, s.total_amount
     HAVING total_paid < s.total_amount
     ORDER BY s.id DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Payment</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #263238;
        }
        .container {
            max-width: 700px;
            margin: 20px auto;
            padding: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
        }
        h1 { margin-top: 0; }
        label {
            display: block;
            margin: 16px 0 7px;
            font-weight: bold;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 15px;
        }
        button {
            margin-top: 20px;
            padding: 12px 18px;
            border: none;
            border-radius: 7px;
            background: #3aa55fff;
            color: white;
            cursor: pointer;
            font-size: 15px;
        }
        .message, .error {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
        }
        .message { background: #dcfce7; color: #166534; }
        .error { background: #fee2e2; color: #991b1b; }
        a {
            display: inline-block;
            margin: 16px 16px 0 0;
            color: #3b8b54ff;
            text-decoration: none;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>💳 Record Payment</h1>
    <?php if ($message !== ''): ?>
        <div class="message">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <form method="POST">
        <label for="sale_id">Select Sale</label>
        <select name="sale_id" id="sale_id" required>
            <option value="">-- Select unpaid sale --</option>
            <?php if ($salesResult): ?>
                <?php while ($saleOption = $salesResult->fetch_assoc()): ?>
                    <?php
                    $balanceOption =
                        (float) $saleOption['total_amount']
                        - (float) $saleOption['total_paid'];
                    ?>
                    <option value="<?= (int) $saleOption['id'] ?>">
                        Sale #<?= (int) $saleOption['id'] ?>
                        — Balance: TSh <?= number_format($balanceOption, 2) ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>
        <label for="amount">Payment Amount (TSh)</label>
        <input
            type="number"
            name="amount"
            id="amount"
            min="0.01"
            step="0.01"
            required
        >
        <label for="payment_method">Payment Method</label>
        <select name="payment_method" id="payment_method" required>
            <option value="">-- Select method --</option>
            <option value="Cash">Cash</option>
            <option value="M-Pesa">M-Pesa</option>
            <option value="Tigo Pesa">Tigo Pesa</option>
            <option value="Airtel Money">Airtel Money</option>
            <option value="Bank Transfer">Bank Transfer</option>
        </select>
        <label for="reference_number">Reference Number (optional)</label>
        <input
            type="text"
            name="reference_number"
            id="reference_number"
            maxlength="100"
        >
        <label for="notes">Notes (optional)</label>
        <textarea name="notes" id="notes" rows="3" maxlength="255"></textarea>
        <button type="submit">Save Payment</button>
    </form>
    <a href="/shop_sales_system/payments/payments.php">
        View Payments
    </a>
    <a href="/shop_sales_system/index.php">
        Back to Dashboard
    </a>
</div>
</body>
</html>