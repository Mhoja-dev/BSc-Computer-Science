<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db_connect.php';
requireLogin();
requireRole(['admin', 'pharmacist', 'doctor']);
try {
    $sql = "
        SELECT
            m.medicine_id,
            m.medicine_code,
            m.medicine_name,
            m.generic_name,
            m.brand_name,
            m.strength,
            m.dosage_form,
            m.image_path,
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
            m.brand_name,
            m.strength,
            m.dosage_form,
            m.image_path,
            m.reorder_level,
            c.category_name
        ORDER BY m.medicine_name ASC
    ";
    $stmt = $pdo->query($sql);
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $errorMessage = "Imeshindikana kupata taarifa za dawa. Tafadhali jaribu tena.";
}
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicine Inventory | HMS</title>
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
        .top-bar {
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
            text-decoration: none;
            background: #673AB7;
            color: white;
            padding: 11px 18px;
            border-radius: 7px;
        }
        .inventory-box {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            overflow-x: auto;
        }
        .search-box {
            width: 100%;
            max-width: 400px;
            padding: 12px;
            border: 1px solid #D1C4E9;
            border-radius: 7px;
            margin-bottom: 20px;
            outline: none;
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
        .medicine-image {
    width: 60px;
    height: 60px;
    object-fit: contain;
    border-radius: 8px;
    border: 1px solid #D1C4E9;
    background: #FFFFFF;
    padding: 3px;
}
.no-image {
    display: inline-block;
    width: 60px;
    padding: 8px 3px;
    background: #EDE7F6;
    color: #673AB7;
    border-radius: 7px;
    font-size: 10px;
    text-align: center;
}
        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .available {
            background: #E8F5E9;
            color: #2E7D32;
        }
        .low {
            background: #FFF3E0;
            color: #EF6C00;
        }
        .out {
            background: #FFEBEE;
            color: #C62828;
        }
        .message {
            padding: 15px;
            background: #FFF3E0;
            color: #8D5700;
            border-radius: 7px;
            margin-bottom: 15px;
        }
        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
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
    <div class="top-bar">
        <div>
            <h1>💊 Medicine Inventory</h1>
            <p class="subtitle">
                Manage and monitor hospital medicine stock.
            </p>
        </div>
        <a href="index.php" class="back-link">
            ← Pharmacy Dashboard
        </a>
    </div>
    <div class="inventory-box">
        <input
            type="text"
            id="searchMedicine"
            class="search-box"
            placeholder="Search medicine by name or code..."
        >
        <?php if (isset($errorMessage)): ?>
            <div class="message">
                <?= e($errorMessage) ?>
            </div>
        <?php elseif (empty($medicines)): ?>
            <div class="empty">
                <h3>No medicines registered yet.</h3>
                <p>Medicine records will appear here after registration.</p>
            </div>
        <?php else: ?>
            <table id="medicineTable">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Medicine Code</th>
                        <th>Medicine Name</th>
                        <th>Category</th>
                        <th>Strength</th>
                        <th>Dosage Form</th>
                        <th>Available Stock</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($medicines as $medicine): ?>
                    <?php
                    $stock = (int)$medicine['available_stock'];
                    $reorder = (int)$medicine['reorder_level'];
                    if ($stock <= 0) {
                        $status = 'Out of Stock';
                        $statusClass = 'out';
                    } elseif ($stock <= $reorder) {
                        $status = 'Low Stock';
                        $statusClass = 'low';
                    } else {
                        $status = 'Available';
                        $statusClass = 'available';
                    }
                    ?>
                    <tr>
                        <tr>
    <td>
        <?php if (!empty($medicine['image_path'])): ?>
            <img
                src="../<?= e($medicine['image_path']) ?>"
                alt="<?= e($medicine['medicine_name']) ?>"
                class="medicine-image"
            >
        <?php else: ?>
            <span class="no-image">No Image</span>
        <?php endif; ?>
    </td>
    <td><?= e($medicine['medicine_code']) ?></td>
    <td>
        <strong><?= e($medicine['medicine_name']) ?></strong>
    </td>
                        <td><?= e($medicine['category_name'] ?? 'Uncategorized') ?></td>
                        <td><?= e($medicine['strength']) ?></td>
                        <td><?= e($medicine['dosage_form']) ?></td>
                        <td><?= $stock ?></td>
                        <td>
                            <span class="status <?= $statusClass ?>">
                                <?= e($status) ?>
                            </span>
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
        const rows = document.querySelectorAll('#medicineTable tbody tr');
        rows.forEach(function (row) {
            row.style.display = row.textContent.toLowerCase().includes(search)
                ? ''
                : 'none';
        });
    });
</script>
</body>
</html>