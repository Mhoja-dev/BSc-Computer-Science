<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db_connect.php';
requireLogin();
requireRole(['admin', 'pharmacist']);
$errorMessage = '';
$medicines = [];
try {
    $sql = "
        SELECT
            m.medicine_id,
            m.medicine_code,
            m.medicine_name,
            m.generic_name,
            m.strength,
            m.dosage_form,
            m.reorder_level,
            c.category_name,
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
        LEFT JOIN medicine_categories c
            ON m.category_id = c.category_id
        LEFT JOIN medicine_batches mb
            ON m.medicine_id = mb.medicine_id
        WHERE m.is_active = 1
        GROUP BY
            m.medicine_id,
            m.medicine_code,
            m.medicine_name,
            m.generic_name,
            m.strength,
            m.dosage_form,
            m.reorder_level,
            c.category_name
        HAVING available_stock <= m.reorder_level
        ORDER BY available_stock ASC, m.medicine_name ASC
    ";
    $stmt = $pdo->query($sql);
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $errorMessage = 'Unable to retrieve low stock medicines.';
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
    <title>Low Stock Medicines | HMS</title>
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
            margin-bottom: 8px;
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
            background: #FFF3E0;
            color: #E65100;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .search-box {
            width: 100%;
            max-width: 400px;
            padding: 12px;
            border: 1px solid #D1C4E9;
            border-radius: 7px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }
        th, td {
            padding: 13px 12px;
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
        .stock-warning {
            color: #E65100;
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
            margin-bottom: 15px;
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
            <h1>⚠️ Low Stock Medicines</h1>
            <p class="subtitle">
                Monitor medicines that require stock replenishment.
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
        <?php elseif (empty($medicines)): ?>
            <div class="empty">
                <h3>No Low Stock Medicines</h3>
                <p>All registered medicines are currently above their reorder levels.</p>
            </div>
        <?php else: ?>
            <div class="summary">
                Total medicines requiring attention:
                <?= count($medicines) ?>
            </div>
            <input
                type="text"
                id="searchMedicine"
                class="search-box"
                placeholder="Search by medicine name or code..."
            >
            <table id="lowStockTable">
                <thead>
                    <tr>
                        <th>Medicine Code</th>
                        <th>Medicine Name</th>
                        <th>Category</th>
                        <th>Strength</th>
                        <th>Available Stock</th>
                        <th>Reorder Level</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($medicines as $medicine): ?>
                    <?php
                    $stock = (int)$medicine['available_stock'];
                    $reorder = (int)$medicine['reorder_level'];
                    $status = ($stock <= 0)
                        ? 'Out of Stock'
                        : 'Low Stock';
                    ?>
                    <tr>
                        <td><?= e($medicine['medicine_code']) ?></td>
                        <td>
                            <strong><?= e($medicine['medicine_name']) ?></strong>
                        </td>
                        <td>
                            <?= e($medicine['category_name'] ?? 'Uncategorized') ?>
                        </td>
                        <td><?= e($medicine['strength']) ?></td>
                        <td class="stock-warning">
                            <?= $stock ?>
                        </td>
                        <td><?= $reorder ?></td>
                        <td class="stock-warning">
                            <?= e($status) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<script>
document.getElementById('searchMedicine').addEventListener('input', function () {
    const search = this.value.toLowerCase();
    const rows = document.querySelectorAll('#lowStockTable tbody tr');
    rows.forEach(function (row) {
        row.style.display =
            row.textContent.toLowerCase().includes(search)
            ? ''
            : 'none';
    });
});
</script>
</body>
</html>