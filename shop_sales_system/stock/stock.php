<?php
session_start();
require_once "../config/database.php";
// Get all products
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$sql = "
    SELECT
        id,
        product_name,
        price,
        quantity
    FROM products
";
$conditions = [];
if ($search !== '') {
    $safeSearch =
        $conn->real_escape_string($search);
    $conditions[] =
        "product_name LIKE '%" .
        $safeSearch .
        "%'";

if ($status === 'in_stock') {
    $conditions[] =
        "quantity > 10";
} elseif ($status === 'low_stock') {
    $conditions[] =
        "quantity BETWEEN 1 AND 10";
} elseif ($status === 'out_of_stock') {
    $conditions[] =
        "quantity <= 0";
}    }
if (!empty($conditions)) {
    $sql .=
        " WHERE " .
        implode(" AND ", $conditions);
}
$sql .= " ORDER BY product_name ASC";
$result = $conn->query($sql);
$totalStockValue = 0;
$stockValueQuery = $conn->query(
    "SELECT
        COALESCE(SUM(price * quantity), 0) AS total_stock_value
     FROM products"
);
if ($stockValueQuery) {
    $stockValueData =
        $stockValueQuery->fetch_assoc();
    $totalStockValue =
        $stockValueData["total_stock_value"];
}
$totalProducts = 0;
$totalStock = 0;
$lowStockProducts = 0;
$outOfStockProducts = 0;
$lowStockQuery = $conn->query(
    "SELECT
        id,
        product_name,
        price,
        quantity
     FROM products
     WHERE quantity BETWEEN 1 AND 10
     ORDER BY quantity ASC"
);
$stockSummaryQuery = $conn->query(
    "SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(quantity), 0) AS total_stock,
        SUM(CASE WHEN quantity BETWEEN 1 AND 10 THEN 1 ELSE 0 END) AS low_stock,
        SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END) AS out_of_stock
     FROM products"
);
if ($stockSummaryQuery) {
    $stockSummary =
        $stockSummaryQuery->fetch_assoc();
    $totalProducts =
        $stockSummary["total_products"];
    $totalStock =
        $stockSummary["total_stock"];
    $lowStockProducts =
        $stockSummary["low_stock"];
    $outOfStockProducts =
        $stockSummary["out_of_stock"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>Stock Management</title>
    <style>
        body {
            margin: 0;
            padding: 30px;
            background: #f4f7f5;
            font-family: Arial, sans-serif;
        }
        .stock-container {
            max-width: 1100px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        h1 {
            margin-top: 0;
            margin-bottom: 25px;
            color: #168a45;
        }
        .stock-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}
.stock-header h1 {
    margin: 0;
}
.add-stock-btn {
    display: inline-block;
    text-decoration: none;
    background: #168a45;
    color: white;
    padding: 11px 18px;
    border-radius: 7px;
    font-weight: bold;
}
.add-stock-btn:hover {
    opacity: 0.9;
}
        .stock-summary {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}
.stock-summary-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 5px 18px rgba(0, 0, 0, 0.08);
}
.stock-summary-card h3 {
    margin: 0 0 10px;
    color: #555;
    font-size: 16px;
}
.stock-summary-card p {
    margin: 0;
    font-size: 26px;
    font-weight: bold;
    color: #168a45;
}
.stock-search {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 5px 18px rgba(0, 0, 0, 0.08);
}
.stock-search form {
    display: flex;
    align-items: end;
    gap: 15px;
    flex-wrap: wrap;
}
.stock-search-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
    flex: 1;
    min-width: 220px;
}
.stock-search-group label {
    font-weight: bold;
    color: #555;
}
.stock-search-group input {
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 7px;
    outline: none;
    font-size: 15px;
}
.stock-search-group input:focus {
    border-color: #168a45;
}
.stock-search-btn {
    border: none;
    background: #168a45;
    color: white;
    padding: 11px 18px;
    border-radius: 7px;
    font-weight: bold;
    cursor: pointer;
}
.stock-search-btn:hover {
    opacity: 0.9;
}
.stock-clear-btn {
    text-decoration: none;
    background: #777;
    color: white;
    padding: 11px 18px;
    border-radius: 7px;
    font-weight: bold;
}
.stock-clear-btn:hover {
    opacity: 0.9;
}
.low-stock-alert {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 5px 18px rgba(0, 0, 0, 0.08);
    border-left: 5px solid #f0ad4e;
}
.low-stock-alert-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 18px;
    flex-wrap: wrap;
}
.low-stock-alert-header h2 {
    margin: 0;
    color: #856404;
    font-size: 20px;
}
.low-stock-alert-header span {
    color: #777;
    font-size: 14px;
}
.low-stock-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.low-stock-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fff8e1;
    padding: 14px 16px;
    border-radius: 8px;
}
.low-stock-item strong {
    color: #555;
}
.low-stock-item p {
    margin: 5px 0 0;
    color: #777;
    font-size: 14px;
}
.low-stock-number {
    background: #f0ad4e;
    color: white;
    padding: 7px 12px;
    border-radius: 6px;
    font-weight: bold;
}
.no-low-stock {
    background: #dff5e8;
    color: #168a45;
    padding: 14px;
    border-radius: 8px;
    font-weight: bold;
}
@media (max-width: 900px) {
    .stock-summary {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 600px) {
    .stock-summary {
        grid-template-columns: 1fr;
    }
}
@media (min-width: 901px) {
    .stock-summary-card:last-child {
        grid-column: span 2;
    }
}
        .stock-table {
            width: 100%;
            border-collapse: collapse;
        }
        .stock-table th,
        .stock-table td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
.stock-table td:nth-child(5) {
    font-weight: bold;
    color: #168a45;
    white-space: nowrap;
}
        .stock-table th {
            background: #168a45;
            color: white;
        }
        .stock-table tr:hover {
            background: #f7f7f7;
        }
        .stock-status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 13px;
        }
        .stock-good {
            background: #dff5e8;
            color: #168a45;
        }
        .stock-low {
            background: #fff3cd;
            color: #856404;
        }
        .stock-out {
            background: #f8d7da;
            color: #842029;
        }
        .back-btn {
            display: inline-block;
            margin-top: 25px;
            text-decoration: none;
            background: #777;
            color: white;
            padding: 11px 18px;
            border-radius: 7px;
            font-weight: bold;
        }
        .back-btn:hover {
            opacity: 0.9;
        }
        @media (max-width: 700px) {
            .stock-container {
                padding: 15px;
            }
            .stock-table {
                font-size: 14px;
            }
            .stock-table th,
            .stock-table td {
                padding: 9px;
            }
        }
    </style>
</head>
<body>
<div class="stock-container">
    <div class="stock-header">
    <h1>📦 Stock Management</h1>
    <a
        href="add_stock.php"
        class="add-stock-btn"
    >
        ➕ Add Stock
    </a>
</div>
    <div class="stock-search">
    <form method="GET">
        <div class="stock-search-group">
            <label for="search">
                Search Product
            </label>
            <input
                type="text"
                name="search"
                id="search"
                placeholder="Enter product name..."
                value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
            >
        </div>
        <div class="stock-search-group">
    <label for="status">
        Stock Status
    </label>
    <select
        name="status"
        id="status"
    >
        <option value="">All Products</option>
        <option
            value="in_stock"
            <?php echo (($_GET['status'] ?? '') === 'in_stock') ? 'selected' : ''; ?>
        >
            🟢 In Stock
        </option>
        <option
            value="low_stock"
            <?php echo (($_GET['status'] ?? '') === 'low_stock') ? 'selected' : ''; ?>
        >
            🟡 Low Stock
        </option>
        <option
            value="out_of_stock"
            <?php echo (($_GET['status'] ?? '') === 'out_of_stock') ? 'selected' : ''; ?>
        >
            🔴 Out of Stock
        </option>
    </select>
</div>
        <button
            type="submit"
            class="stock-search-btn"
        >
            🔎 Search
        </button>
        <a
            href="stock.php"
            class="stock-clear-btn"
        >
            Clear
        </a>
    </form>
</div>
<div class="low-stock-alert">
    <div class="low-stock-alert-header">
        <h2>⚠️ Low Stock Alert</h2>
        <span>
            Products with 10 or fewer items
        </span>
    </div>
    <div class="low-stock-list">
        <?php
        if ($lowStockQuery && $lowStockQuery->num_rows > 0) {
            while ($lowStock = $lowStockQuery->fetch_assoc()) {
                echo "<div class='low-stock-item'>";
                echo "<div>";
                echo "<strong>";
                echo htmlspecialchars(
                    $lowStock['product_name']
                );
                echo "</strong>";
                echo "<p>";
                echo "Current Stock: ";
                echo $lowStock['quantity'];
                echo "</p>";
                echo "</div>";
                echo "<span class='low-stock-number'>";
                echo $lowStock['quantity'];
                echo "</span>";
                echo "</div>";
            }
        } else {
            echo "<div class='no-low-stock'>";
            echo "✅ No low stock products.";
            echo "</div>";
        }
        ?>
    </div>
</div>
    <div class="stock-summary">
    <div class="stock-summary-card">
        <h3>📦 Total Products</h3>
        <p><?php echo $totalProducts; ?></p>
    </div>
    <div class="stock-summary-card">
        <h3>📊 Total Stock Units</h3>
        <p><?php echo $totalStock; ?></p>
    </div>
    <div class="stock-summary-card">
        <h3>⚠️ Low Stock</h3>
        <p><?php echo $lowStockProducts; ?></p>
    </div>
    <div class="stock-summary-card">
        <h3>🔴 Out of Stock</h3>
        <p><?php echo $outOfStockProducts; ?></p>
    </div>
    <div class="stock-summary-card">
    <h3>💰 Stock Value</h3>
    <p>
        TSh <?php echo number_format($totalStockValue, 2); ?>
    </p>
    <small>
        Total value of current stock
    </small>
</div>
</div>
    <table class="stock-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Product</th>
                <th>Price</th>
                <th>Current Stock</th>
                <th>Stock Value</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $quantity = intval($row['quantity']);
                if ($quantity <= 0) {
                    $status = "Out of Stock";
                    $statusClass = "stock-out";
                } elseif ($quantity <= 10) {
                    $status = "Low Stock";
                    $statusClass = "stock-low";
                } else {
                    $status = "In Stock";
                    $statusClass = "stock-good";
                }
                echo "<tr>";
                echo "<td>";
                echo $row['id'];
                echo "</td>";
                echo "<td>";
                echo htmlspecialchars(
                    $row['product_name']
                );
                echo "</td>";
                echo "<td>";
                echo "TSh ";
                echo number_format(
                    $row['price'],
                    2
                );
                echo "</td>";
                echo "<td>";
                echo $quantity;
                echo "</td>";
                echo "<td>TSh " .
    number_format(
        $row['price'] * $quantity,
        2
    ) .
    "</td>";
                echo "<td>";
                echo "<span class='stock-status ".$statusClass."'>";
                echo $status;
                echo "</span>";
                echo "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr>";
            echo "<td colspan='5'>";
            echo "No products found.";
            echo "</td>";
            echo "</tr>";
        }
        ?>
        </tbody>
    </table>
    <a
        href="/shop_sales_system/index.php"
        class="back-btn"
    >
        ← Back to Dashboard
    </a>
</div>
</body>
</html>