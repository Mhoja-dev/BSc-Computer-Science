<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db_connect.php';
requireLogin();
requireRole(['admin', 'pharmacist']);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['stock_in_csrf'])) {
    $_SESSION['stock_in_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';
$medicine_id = '';
$supplier_id = '';
$batch_number = '';
$expiry_date = '';
$quantity_received = '';
$purchase_price = '';
$selling_price = '';
try {
    $medicineStmt = $pdo->query("
        SELECT medicine_id, medicine_name, medicine_code
        FROM medicines
        WHERE is_active = 1
        ORDER BY medicine_name ASC
    ");
    $medicines = $medicineStmt->fetchAll(PDO::FETCH_ASSOC);
    $supplierStmt = $pdo->query("
        SELECT supplier_id, supplier_name
        FROM suppliers
        WHERE is_active = 1
        ORDER BY supplier_name ASC
    ");
    $suppliers = $supplierStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $medicines = [];
    $suppliers = [];
    $error = 'Unable to load medicines or suppliers.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medicine_id = trim($_POST['medicine_id'] ?? '');
    $supplier_id = trim($_POST['supplier_id'] ?? '');
    $batch_number = trim($_POST['batch_number'] ?? '');
    $expiry_date = trim($_POST['expiry_date'] ?? '');
    $quantity_received = trim($_POST['quantity_received'] ?? '');
    $purchase_price = trim($_POST['purchase_price'] ?? '');
    $selling_price = trim($_POST['selling_price'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['stock_in_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh the page.';
    } elseif (
        !ctype_digit($medicine_id) ||
        (int)$medicine_id < 1
    ) {
        $error = 'Please select a valid medicine.';
    } elseif (
        $supplier_id !== '' &&
        (!ctype_digit($supplier_id) || (int)$supplier_id < 1)
    ) {
        $error = 'Please select a valid supplier.';
    } elseif (
        $batch_number === '' ||
        strlen($batch_number) > 100
    ) {
        $error = 'Please enter a valid batch number.';
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry_date) ||
        !checkdate(
            (int)substr($expiry_date, 5, 2),
            (int)substr($expiry_date, 8, 2),
            (int)substr($expiry_date, 0, 4)
        ) ||
        $expiry_date < date('Y-m-d')
    ) {
        $error = 'Please enter a valid expiry date that is not in the past.';
    } elseif (
        !ctype_digit($quantity_received) ||
        (int)$quantity_received < 1 ||
        (int)$quantity_received > 4294967295
    ) {
        $error = 'Quantity received must be a positive whole number.';
    } elseif (
        !is_numeric($purchase_price) ||
        (float)$purchase_price < 0 ||
        (float)$purchase_price > 9999999999.99
    ) {
        $error = 'Please enter a valid purchase price.';
    } elseif (
        !is_numeric($selling_price) ||
        (float)$selling_price < 0 ||
        (float)$selling_price > 9999999999.99
    ) {
        $error = 'Please enter a valid selling price.';
    } else {
        try {
            $pdo->beginTransaction();
            // Confirm that the medicine exists and is active.
            $checkMedicine = $pdo->prepare("
                SELECT medicine_id
                FROM medicines
                WHERE medicine_id = ? AND is_active = 1
                FOR UPDATE
            ");
            $checkMedicine->execute([(int)$medicine_id]);
            if (!$checkMedicine->fetch()) {
                throw new RuntimeException(
                    'The selected medicine is not available.'
                );
            }
            // Confirm supplier if one was selected.
            if ($supplier_id !== '') {
                $checkSupplier = $pdo->prepare("
                    SELECT supplier_id
                    FROM suppliers
                    WHERE supplier_id = ? AND is_active = 1
                ");
                $checkSupplier->execute([(int)$supplier_id]);
                if (!$checkSupplier->fetch()) {
                    throw new RuntimeException(
                        'The selected supplier is not available.'
                    );
                }
            }
            // Save the new medicine batch.
            $insert = $pdo->prepare("
                INSERT INTO medicine_batches (
                    medicine_id,
                    supplier_id,
                    batch_number,
                    expiry_date,
                    quantity_received,
                    quantity_available,
                    purchase_price,
                    selling_price
                ) VALUES (
                    :medicine_id,
                    :supplier_id,
                    :batch_number,
                    :expiry_date,
                    :quantity_received,
                    :quantity_available,
                    :purchase_price,
                    :selling_price
                )
            ");
            $insert->execute([
                ':medicine_id' => (int)$medicine_id,
                ':supplier_id' => $supplier_id === ''
                    ? null
                    : (int)$supplier_id,
                ':batch_number' => $batch_number,
                ':expiry_date' => $expiry_date,
                ':quantity_received' => (int)$quantity_received,
                ':quantity_available' => (int)$quantity_received,
                ':purchase_price' => $purchase_price,
                ':selling_price' => $selling_price
            ]);
            // Get the newly created batch ID.
$batchId = (int)$pdo->lastInsertId();
// Record the stock-in movement.
$movementStmt = $pdo->prepare("
    INSERT INTO stock_movements (
        medicine_id,
        batch_id,
        movement_type,
        quantity,
        reference_type,
        reference_id,
        notes,
        performed_by
    ) VALUES (
        :medicine_id,
        :batch_id,
        'stock_in',
        :quantity,
        'medicine_batch',
        :reference_id,
        :notes,
        :performed_by
    )
");
$movementStmt->execute([
    ':medicine_id' => (int)$medicine_id,
    ':batch_id' => $batchId,
    ':quantity' => (int)$quantity_received,
    ':reference_id' => $batchId,
    ':notes' => 'Stock received successfully',
    ':performed_by' => (int)$_SESSION['user_id']
]);
            $pdo->commit();
            $_SESSION['stock_in_success'] =
                'Stock received successfully!';
            $_SESSION['stock_in_csrf'] =
                bin2hex(random_bytes(32));
            header('Location: stock_in.php');
            exit;
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Unable to receive stock. Please try again.';
        }
    }
}
if (isset($_SESSION['stock_in_success'])) {
    $success = $_SESSION['stock_in_success'];
    unset($_SESSION['stock_in_success']);
}
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock In Management | HMS</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 25px;
            background: #F8F7FC;
            font-family: Arial, sans-serif;
            color: #333;
        }
        .container {
            max-width: 950px;
            margin: auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }
        h1 {
            color: #512DA8;
            margin: 0 0 8px;
        }
        .subtitle {
            color: #777;
            margin: 0;
        }
        .back-link {
            background: #673AB7;
            color: white;
            text-decoration: none;
            padding: 11px 17px;
            border-radius: 7px;
        }
        .form-box {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .full {
            grid-column: 1 / -1;
        }
        label {
            font-weight: bold;
            color: #444;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #D1C4E9;
            border-radius: 7px;
            font-size: 14px;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #673AB7;
        }
        .save-btn {
            margin-top: 25px;
            padding: 13px 24px;
            border: none;
            border-radius: 7px;
            background: #673AB7;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }
        .save-btn:hover {
            background: #512DA8;
        }
        .message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }
        .error {
            background: #FFEBEE;
            color: #B71C1C;
        }
        .success {
            background: #E8F5E9;
            color: #2E7D32;
        }
        @media(max-width: 650px) {
            body {
                padding: 12px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .full {
                grid-column: auto;
            }
            .form-box {
                padding: 18px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>📦 Stock In Management</h1>
            <p class="subtitle">
                Record newly received medicine stock.
            </p>
        </div>
        <a href="index.php" class="back-link">
            ← Pharmacy Dashboard
        </a>
    </div>
    <div class="form-box">
        <?php if ($error !== ''): ?>
            <div class="message error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="message success">
                <?= e($success) ?>
            </div>
        <?php endif; ?>
        <?php if (empty($medicines)): ?>
            <div class="message error">
                No active medicines found. Please register a medicine first.
            </div>
        <?php else: ?>
        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['stock_in_csrf']) ?>"
            >
            <div class="form-grid">
                <div class="form-group full">
                    <label for="medicine_id">Select Medicine *</label>
                    <select name="medicine_id" id="medicine_id" required>
                        <option value="">Choose Medicine</option>
                        <?php foreach ($medicines as $medicine): ?>
                            <option
                                value="<?= (int)$medicine['medicine_id'] ?>"
                                <?= (string)$medicine_id ===
                                    (string)$medicine['medicine_id']
                                    ? 'selected' : '' ?>
                            >
                                <?= e($medicine['medicine_name']) ?>
                                (<?= e($medicine['medicine_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label for="supplier_id">Select Supplier</label>
                    <select name="supplier_id" id="supplier_id">
                        <option value="">Select Supplier (Optional)</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option
                                value="<?= (int)$supplier['supplier_id'] ?>"
                                <?= (string)$supplier_id ===
                                    (string)$supplier['supplier_id']
                                    ? 'selected' : '' ?>
                            >
                                <?= e($supplier['supplier_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="batch_number">Batch Number *</label>
                    <input
                        type="text"
                        name="batch_number"
                        id="batch_number"
                        maxlength="100"
                        value="<?= e($batch_number) ?>"
                        placeholder="Enter batch number"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="expiry_date">Expiry Date *</label>
                    <input
                        type="date"
                        name="expiry_date"
                        id="expiry_date"
                        min="<?= date('Y-m-d') ?>"
                        value="<?= e($expiry_date) ?>"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="quantity_received">
                        Quantity Received *
                    </label>
                    <input
                        type="number"
                        name="quantity_received"
                        id="quantity_received"
                        min="1"
                        step="1"
                        value="<?= e($quantity_received) ?>"
                        placeholder="Enter quantity"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="purchase_price">Purchase Price *</label>
                    <input
                        type="number"
                        name="purchase_price"
                        id="purchase_price"
                        min="0"
                        max="9999999999.99"
                        step="0.01"
                        value="<?= e($purchase_price) ?>"
                        placeholder="0.00"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="selling_price">Selling Price *</label>
                    <input
                        type="number"
                        name="selling_price"
                        id="selling_price"
                        min="0"
                        max="9999999999.99"
                        step="0.01"
                        value="<?= e($selling_price) ?>"
                        placeholder="0.00"
                        required
                    >
                </div>
            </div>
            <button type="submit" class="save-btn">
                Receive Stock
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>