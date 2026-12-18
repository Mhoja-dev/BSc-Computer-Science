<?php
session_start();
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
requireRole(['admin', 'pharmacist']);
$role = strtolower(trim($_SESSION['role'] ?? ''));
// Create CSRF token only when one does not exist
if (empty($_SESSION['prescription_csrf'])) {
    $_SESSION['prescription_csrf'] = bin2hex(random_bytes(32));
}
    // =====================================
// DISPENSE PRESCRIPTION
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'dispense') {
    if ($role !== 'pharmacist') {
        die("Access denied. Pharmacists only.");
    }
    if (!hash_equals(
        $_SESSION['prescription_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Invalid security token.");
    }
    $prescriptionId = filter_input(
        INPUT_POST,
        'prescription_id',
        FILTER_VALIDATE_INT
    );
    if (!$prescriptionId || $prescriptionId <= 0) {
        die("Invalid prescription ID.");
    }
    try {
        $pdo->beginTransaction();
        // Lock prescription
        $stmt = $pdo->prepare("
            SELECT prescription_id, status
            FROM prescriptions
            WHERE prescription_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$prescriptionId]);
        $prescription = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prescription ||
            strtolower($prescription['status']) !== 'confirmed') {
            throw new Exception(
                "Prescription is not available for dispensing."
            );
        }
        // Lock prescription items
        $stmt = $pdo->prepare("
            SELECT
                prescription_item_id,
                medicine_id,
                quantity_prescribed,
                quantity_dispensed,
                status
            FROM prescription_items
            WHERE prescription_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$prescriptionId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$items) {
            throw new Exception("No prescription items found.");
        }
        foreach ($items as $item) {
            if (strtolower($item['status']) !== 'confirmed') {
                throw new Exception(
                    "A prescription item is not confirmed."
                );
            }
            $remaining = (int)$item['quantity_prescribed']
                       - (int)$item['quantity_dispensed'];
            if ($remaining <= 0) {
                throw new Exception(
                    "This prescription item has already been dispensed."
                );
            }
            // Get available, unexpired batches using FEFO
            $stmt = $pdo->prepare("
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
            $stmt->execute([$item['medicine_id']]);
            $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $totalAvailable = 0;
            foreach ($batches as $batch) {
                $totalAvailable += (int)$batch['quantity_available'];
            }
            if ($totalAvailable < $remaining) {
                throw new Exception(
                    "Insufficient unexpired stock for medicine ID "
                    . $item['medicine_id']
                );
            }
            $quantityToDispense = $remaining;
            // Dispense from earliest-expiring batches first
            foreach ($batches as $batch) {
                if ($quantityToDispense <= 0) {
                    break;
                }
                $available = (int)$batch['quantity_available'];
                $take = min($available, $quantityToDispense);
                // Reduce batch stock
                $updateBatch = $pdo->prepare("
                    UPDATE medicine_batches
                    SET quantity_available = quantity_available - ?
                    WHERE batch_id = ?
                      AND quantity_available >= ?
                ");
                $updateBatch->execute([
                    $take,
                    $batch['batch_id'],
                    $take
                ]);
                if ($updateBatch->rowCount() !== 1) {
                    throw new Exception(
                        "Stock update failed. Please try again."
                    );
                }
                // Record stock movement
                $movement = $pdo->prepare("
                    INSERT INTO stock_movements (
                        medicine_id,
                        batch_id,
                        movement_type,
                        quantity,
                        reference_type,
                        reference_id,
                        notes,
                        performed_by,
                        movement_date
                    ) VALUES (
                        ?, ?, 'stock_out', ?,
                        'prescription', ?, ?, ?, NOW()
                    )
                ");
                $movement->execute([
                    $item['medicine_id'],
                    $batch['batch_id'],
                    $take,
                    $prescriptionId,
                    'Prescription dispensing',
                    $_SESSION['user_id']
                ]);
                $quantityToDispense -= $take;
            }
            if ($quantityToDispense !== 0) {
                throw new Exception(
                    "Unable to complete dispensing."
                );
            }
            // Update prescription item
            $updateItem = $pdo->prepare("
                UPDATE prescription_items
                SET quantity_dispensed = quantity_prescribed,
                    status = 'dispensed'
                WHERE prescription_item_id = ?
            ");
            $updateItem->execute([
                $item['prescription_item_id']
            ]);
        }
        // Mark prescription as dispensed
        $updatePrescription = $pdo->prepare("
            UPDATE prescriptions
            SET status = 'dispensed'
            WHERE prescription_id = ?
              AND status = 'confirmed'
        ");
        $updatePrescription->execute([$prescriptionId]);
        if ($updatePrescription->rowCount() !== 1) {
            throw new Exception(
                "Unable to update prescription status."
            );
        }
        $pdo->commit();
        header(
            "Location: prescriptions.php?dispensed=1"
        );
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Prescription dispensing error: " . $e->getMessage());
        $actionMessage = "Dispensing failed. Check stock and database configuration.";
    }
}
    {
    $_SESSION['prescription_csrf'] = bin2hex(random_bytes(32));
}
$actionMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role !== 'pharmacist') {
        die('Access denied. Pharmacist only.');
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['prescription_csrf'], $token)) {
        die('Invalid security token.');
    }
    $prescriptionId = (int)($_POST['prescription_id'] ?? 0);
    if ($prescriptionId <= 0) {
        die('Invalid prescription ID.');
    }
    try {
        $pdo->beginTransaction();
        $check = $pdo->prepare("
            SELECT prescription_id, status
            FROM prescriptions
            WHERE prescription_id = ?
            FOR UPDATE
        ");
        $check->execute([$prescriptionId]);
        $prescription = $check->fetch(PDO::FETCH_ASSOC);
        if (!$prescription || $prescription['status'] !== 'pending') {
            throw new Exception('Prescription is not pending.');
        }
        $update = $pdo->prepare("
            UPDATE prescriptions
            SET status = 'confirmed'
            WHERE prescription_id = ?
              AND status = 'pending'
        ");
        $update->execute([$prescriptionId]);
        $updateItems = $pdo->prepare("
            UPDATE prescription_items
            SET status = 'confirmed'
            WHERE prescription_id = ?
              AND status = 'pending'
        ");
        $updateItems->execute([$prescriptionId]);
        if ($updateItems->rowCount() === 0) {
            throw new Exception('No pending prescription items found.');
        }
        $pdo->commit();
        header("Location: prescriptions.php?confirmed=1");
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        $actionMessage = 'Unable to confirm prescription.';
    }
}
$sql = "
    SELECT
        p.prescription_id,
        p.prescription_date,
        p.status AS prescription_status,
        pt.full_name AS patient_name,
        d.full_name AS doctor_name,
        m.medicine_name,
        pi.dosage,
        pi.frequency,
        pi.duration,
        pi.quantity_prescribed,
        pi.quantity_dispensed,
        pi.instructions,
        pi.status AS item_status
    FROM prescriptions p
    INNER JOIN patients pt
        ON p.patient_id = pt.patient_id
    INNER JOIN doctors d
        ON p.doctor_id = d.doctor_id
    INNER JOIN prescription_items pi
        ON p.prescription_id = pi.prescription_id
    INNER JOIN medicines m
        ON pi.medicine_id = m.medicine_id
    ORDER BY p.prescription_date DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions | HMS Pharmacy</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f3ff;
            margin: 0;
            padding: 25px;
        }
        h2 {
            color: #512da8;
        }
        .container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1100px;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #512da8;
            color: white;
        }
        .status {
            font-weight: bold;
            color: #b7791f;
        }
        .back {
            display: inline-block;
            margin-bottom: 15px;
            color: #512da8;
            text-decoration: none;
            font-weight: bold;
        }
        .empty {
            padding: 20px;
            color: #666;
        }
    </style>
</head>
<body>
<a class="back" href="index.php">← Back to Pharmacy</a>
<h2>Patient Prescriptions</h2>
<?php if (isset($_GET['dispensed'])): ?>
    <p style="color: green;">
        Prescription dispensed successfully!
    </p>
<?php endif; ?>
<?php if (isset($_GET['confirmed'])): ?>
    <p style="color:green;font-weight:bold;">
        Prescription confirmed successfully!
    </p>
<?php endif; ?>
<?php if (!empty($actionMessage)): ?>
    <p style="color:red;font-weight:bold;">
        <?= htmlspecialchars($actionMessage) ?>
    </p>
<?php endif; ?>
<div class="container">
    <?php if (count($prescriptions) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Prescription ID</th>
                    <th>Date</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Medicine</th>
                    <th>Dosage</th>
                    <th>Frequency</th>
                    <th>Duration</th>
                    <th>Quantity</th>
                    <th>Dispensed</th>
                    <th>Instructions</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prescriptions as $row): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars((string)$row['prescription_id']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['prescription_date']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['patient_name']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['doctor_name']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['medicine_name']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['dosage']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['frequency']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['duration']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars((string)$row['quantity_prescribed']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars((string)$row['quantity_dispensed']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['instructions'] ?? '') ?>
                        </td>
                        <td class="status">
                            <?= htmlspecialchars($row['item_status']) ?>
                        </td>
                        <td>
    <?php if (
        $row['prescription_status'] === 'pending'
        && $row['item_status'] === 'pending'
    ): ?>
        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['prescription_csrf']) ?>"
            >
            <input
                type="hidden"
                name="prescription_id"
                value="<?= (int)$row['prescription_id'] ?>"
            >
            <button type="submit"
                style="background:#512da8;color:white;padding:8px 14px;border:0;border-radius:5px;cursor:pointer;">
                Confirm
            </button>
        </form>
    <?php elseif ($row['prescription_status'] === 'confirmed'): ?>
        <span style="color:green;font-weight:bold;">
            Confirmed
        </span>
    <?php else: ?>
        <span><?= htmlspecialchars($row['prescription_status']) ?></span>
    <?php endif; ?>
    <?php if (
    $role === 'pharmacist' &&
    strtolower($row['prescription_status']) === 'confirmed' &&
    strtolower($row['item_status']) === 'confirmed'
): ?>
    <form method="POST"
          action="prescriptions.php"
          onsubmit="return confirm('Confirm that this prescription has been checked and is ready for dispensing?');">
        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['prescription_csrf']) ?>">
        <input type="hidden"
               name="prescription_id"
               value="<?= (int)$row['prescription_id'] ?>">
        <input type="hidden"
               name="action"
               value="dispense">
        <button type="submit">
            Dispense
        </button>
    </form>
<?php elseif (
    strtolower($row['prescription_status']) === 'dispensed'
): ?>
    <span>—</span>
<?php endif; ?>
</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty">
            No prescriptions have been recorded yet.
        </div>
    <?php endif; ?>
</div>
</body>
</html>