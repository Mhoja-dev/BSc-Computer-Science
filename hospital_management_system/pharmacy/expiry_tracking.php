<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db_connect.php';
requireLogin();
requireRole(['admin', 'pharmacist']);
$errorMessage = '';
$batches = [];
try {
    $sql = "
        SELECT
            m.medicine_code,
            m.medicine_name,
            mb.batch_number,
            mb.expiry_date,
            mb.quantity_available,
            DATEDIFF(mb.expiry_date, CURDATE()) AS days_remaining
        FROM medicine_batches mb
        INNER JOIN medicines m
            ON mb.medicine_id = m.medicine_id
        WHERE
            m.is_active = 1
            AND mb.quantity_available > 0
            AND mb.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
        ORDER BY mb.expiry_date ASC
    ";
    $stmt = $pdo->query($sql);
    $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $errorMessage = 'Unable to retrieve medicine expiry information.';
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
    <title>Expiry Tracking | HMS</title>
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
            max-width: 1200px;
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
        }
        .subtitle {
            color: #777;
        }
        .back-link {
            background: #673AB7;
            color: white;
            padding: 11px 18px;
            border-radius: 7px;
            text-decoration: none;
        }
        .inventory-box {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            overflow-x: auto;
        }
        .summary {
            background: #EDE7F6;
            color: #512DA8;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }
        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #EDE7F6;
            color: #512DA8;
        }
        tr:hover {
            background: #FAF8FF;
        }
        .expired {
            color: #C62828;
            font-weight: bold;
        }
        .expiring {
            color: #EF6C00;
            font-weight: bold;
        }
        .empty {
            text-align: center;
            padding: 30px;
            color: #2E7D32;
        }
        .message {
            padding: 15px;
            background: #FFEBEE;
            color: #B71C1C;
            border-radius: 7px;
        }
        @media(max-width: 600px) {
            body {
                padding: 12px;
            }
            .inventory-box {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>⏰ Medicine Expiry Tracking</h1>
            <p class="subtitle">
                Monitor expired medicines and medicines approaching expiry.
            </p>
        </div>
        <a href="index.php" class="back-link">
            ← Pharmacy Dashboard
        </a>
    </div>
    <div class="inventory-box">
        <?php if ($errorMessage !== ''): ?>
            <div class="message">
                <?= e($errorMessage) ?>
            </div>
        <?php elseif (empty($batches)): ?>
            <div class="empty">
                <h3>No Expiring Medicines</h3>
                <p>
                    No medicine batches with available stock
                    are due to expire within the next 90 days
                    or have already expired.
                </p>
            </div>
        <?php else: ?>
            <div class="summary">
                Total batches requiring attention:
                <?= count($batches) ?>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Medicine Code</th>
                        <th>Medicine Name</th>
                        <th>Batch Number</th>
                        <th>Expiry Date</th>
                        <th>Available Quantity</th>
                        <th>Days Remaining</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($batches as $batch): ?>
                    <?php
                    $days = (int)$batch['days_remaining'];
                    if ($days < 0) {
                        $status = 'Expired';
                        $statusClass = 'expired';
                        $daysText = abs($days) . ' days overdue';
                    } else {
                        $status = 'Expiring Soon';
                        $statusClass = 'expiring';
                        $daysText = $days . ' days';
                    }
                    ?>
                    <tr>
                        <td><?= e($batch['medicine_code']) ?></td>
                        <td>
                            <strong>
                                <?= e($batch['medicine_name']) ?>
                            </strong>
                        </td>
                        <td><?= e($batch['batch_number']) ?></td>
                        <td><?= e($batch['expiry_date']) ?></td>
                        <td><?= (int)$batch['quantity_available'] ?></td>
                        <td class="<?= $statusClass ?>">
                            <?= e($daysText) ?>
                        </td>
                        <td class="<?= $statusClass ?>">
                            <?= e($status) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>