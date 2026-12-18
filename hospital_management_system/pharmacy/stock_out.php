<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db_connect.php';
requireLogin();
requireRole(['admin', 'pharmacist']);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['stock_out_csrf'])) {
    $_SESSION['stock_out_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';
$medicine_id = '';
$quantity = '';
$reason = '';
try {
    $stmt = $pdo->query("
        SELECT
            m.medicine_id,
            m.medicine_name,
            m.medicine_code,
            COALESCE(
                SUM(
                    CASE
                        WHEN mb.expiry_date >= CURDATE()
                        THEN mb.quantity_available
                        ELSE 0
                    END
                ), 0
            ) AS available_stock
        FROM medicines m
        LEFT JOIN medicine_batches mb
            ON m.medicine_id = mb.medicine_id
        WHERE m.is_active = 1
        GROUP BY
            m.medicine_id,
            m.medicine_name,
            m.medicine_code
        ORDER BY m.medicine_name ASC
    ");
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $medicines = [];
    $error = 'Unable to load medicines.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medicine_id = trim($_POST['medicine_id'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['stock_out_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh the page.';
    } elseif (
        !ctype_digit($medicine_id) ||
        (int)$medicine_id < 1
    ) {
        $error = 'Please select a valid medicine.';
    } elseif (
        !ctype_digit($quantity) ||
        (int)$quantity < 1
    ) {
        $error = 'Please enter a valid quantity.';
    } elseif (strlen($reason) > 255) {
        $error = 'Reason must not exceed 255 characters.';
    } else {
        try {
            $pdo->beginTransaction();
            // Verify the medicine.
            $medicineStmt = $pdo->prepare("
                SELECT medicine_id
                FROM medicines
                WHERE medicine_id = ?
                AND is_active = 1
                FOR UPDATE
            ");
            $medicineStmt->execute([(int)$medicine_id]);
            if (!$medicineStmt->fetch()) {
                throw new RuntimeException(
                    'Selected medicine is unavailable.'
                );
            }
            // Lock eligible batches in FEFO order.
            $batchStmt = $pdo->prepare("
                SELECT
                    batch_id,
                    quantity_available
                FROM medicine_batches
                WHERE medicine_id = ?
                AND expiry_date >= CURDATE()
                AND quantity_available > 0
                ORDER BY expiry_date ASC, batch_id ASC
                FOR UPDATE
            ");
            $batchStmt->execute([(int)$medicine_id]);
            $batches = $batchStmt->fetchAll(PDO::FETCH_ASSOC);
            $requested = (int)$quantity;
            $totalAvailable = 0;
            foreach ($batches as $batch) {
                $totalAvailable +=
                    (int)$batch['quantity_available'];
            }
            if ($totalAvailable < $requested) {
                throw new RuntimeException(
                    'Insufficient available stock.'
                );
            }
            $remaining = $requested;
            // Deduct stock and record every batch movement.
            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }
                $batchAvailable =
                    (int)$batch['quantity_available'];
                $deduct = min(
                    $remaining,
                    $batchAvailable
                );
                $updateStmt = $pdo->prepare("
                    UPDATE medicine_batches
                    SET quantity_available =
                        quantity_available - :quantity
                    WHERE batch_id = :batch_id
                    AND quantity_available >= :quantity
                ");
                $updateStmt->execute([
                    ':quantity' => $deduct,
                    ':batch_id' => (int)$batch['batch_id']
                ]);
                if ($updateStmt->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Stock changed. Please try again.'
                    );
                }
                // Save stock movement history.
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
                        'stock_out',
                        :quantity,
                        'manual_issue',
                        NULL,
                        :notes,
                        :performed_by
                    )
                ");
                $movementStmt->execute([
                    ':medicine_id' => (int)$medicine_id,
                    ':batch_id' => (int)$batch['batch_id'],
                    ':quantity' => $deduct,
                    ':notes' => $reason !== ''
                        ? $reason
                        : 'Manual stock issue',
                    ':performed_by' =>
                        (int)$_SESSION['user_id']
                ]);
                $remaining -= $deduct;
            }
            $pdo->commit();
            $_SESSION['stock_out_success'] =
                'Stock issued successfully!';
            $_SESSION['stock_out_csrf'] =
                bin2hex(random_bytes(32));
            header('Location: stock_out.php');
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
            $error = 'Unable to issue stock. Please try again.';
        }
    }
}
if (isset($_SESSION['stock_out_success'])) {
    $success = $_SESSION['stock_out_success'];
    unset($_SESSION['stock_out_success']);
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
<title>Stock Out Management | HMS</title>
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
input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #D1C4E9;
    border-radius: 7px;
    font-size: 14px;
    font-family: Arial, sans-serif;
}
input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #673AB7;
}
textarea {
    resize: vertical;
    min-height: 90px;
}
.issue-btn {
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
.issue-btn:hover {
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
.stock-info {
    color: #673AB7;
    font-size: 13px;
    margin-top: 5px;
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
            <h1>Stock Out Management</h1>
            <p class="subtitle">
                Record and manage issued medicine stock.
            </p>
        </div>
        <a href="index.php" class="back-link">
            Pharmacy Dashboard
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
                No active medicines found.
            </div>
        <?php else: ?>
        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['stock_out_csrf']) ?>"
            >
            <div class="form-grid">
                <div class="form-group full">
                    <label for="medicine_id">
                        Select Medicine *
                    </label>
                    <select
                        name="medicine_id"
                        id="medicine_id"
                        required
                    >
                        <option value="">
                            Choose Medicine
                        </option>
                        <?php foreach ($medicines as $medicine): ?>
                            <option
                                value="<?= (int)$medicine['medicine_id'] ?>"
                                <?= (string)$medicine_id ===
                                    (string)$medicine['medicine_id']
                                    ? 'selected' : '' ?>
                            >
                                <?= e($medicine['medicine_name']) ?>
                                (<?= e($medicine['medicine_code']) ?>)
                                - Stock:
                                <?= (int)$medicine['available_stock'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="stock-info">
                        Expired batches are excluded.
                        FEFO batch selection is automatic.
                    </div>
                </div>
                <div class="form-group">
                    <label for="quantity">
                        Quantity to Issue *
                    </label>
                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        min="1"
                        step="1"
                        value="<?= e($quantity) ?>"
                        placeholder="Enter quantity"
                        required
                    >
                </div>
                <div class="form-group full">
                    <label for="reason">
                        Reason / Notes
                    </label>
                    <textarea
                        name="reason"
                        id="reason"
                        maxlength="255"
                        placeholder="Enter reason for stock issue..."
                    ><?= e($reason) ?></textarea>
                </div>
            </div>
            <button type="submit" class="issue-btn">
                Issue Stock
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>