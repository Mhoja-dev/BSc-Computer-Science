<?php
include("../config/database.php");
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
$search = $_GET['search'] ?? '';
$sql = "
    SELECT sales.*, products.product_name
    FROM sales
    JOIN products ON sales.product_id = products.id
";
$conditions = [];
if ($fromDate !== '' && $toDate !== '') {
    $conditions[] = "sales.sale_date BETWEEN '$fromDate' AND '$toDate'";
} elseif ($fromDate !== '') {
    $conditions[] = "sales.sale_date >= '$fromDate'";
} elseif ($toDate !== '') {
    $conditions[] = "sales.sale_date <= '$toDate'";
}
if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $conditions[] = "products.product_name LIKE '%$safeSearch%'";
}
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY sales.sale_date DESC, sales.id DESC";
$result = $conn->query($sql);
$totalSales = 0;
$totalQuantitySold = 0;
$totalRevenue = 0;
$todaySales = 0;
$todayQuantity = 0;
$todayRevenue = 0;
$averageSale = 0;
$today = date("Y-m-d");
$todaySummaryQuery = $conn->prepare(
    "SELECT
        COUNT(*) AS today_sales,
        COALESCE(SUM(quantity_sold), 0) AS today_quantity,
        COALESCE(SUM(total_amount), 0) AS today_revenue
     FROM sales
     WHERE sale_date = ?"
);
$todaySummaryQuery->bind_param(
    "s",
    $today
);
$todaySummaryQuery->execute();
$todaySummaryResult =
    $todaySummaryQuery->get_result();
if ($todaySummaryResult) {
    $todaySummary =
        $todaySummaryResult->fetch_assoc();
    $todaySales =
        $todaySummary["today_sales"];
    $todayQuantity =
        $todaySummary["today_quantity"];
    $todayRevenue =
        $todaySummary["today_revenue"];
    if ($todaySales > 0) {
        $averageSale =
            $todayRevenue / $todaySales;
    }
}
$todaySummaryQuery->close();
$summarySql = "
    SELECT
        COUNT(*) AS total_sales,
        COALESCE(SUM(sales.quantity_sold), 0) AS total_quantity,
        COALESCE(SUM(sales.total_amount), 0) AS total_revenue
    FROM sales
    JOIN products ON sales.product_id = products.id
";
$summaryConditions = [];
if ($fromDate !== '' && $toDate !== '') {
    $summaryConditions[] =
        "sales.sale_date BETWEEN '$fromDate' AND '$toDate'";
} elseif ($fromDate !== '') {
    $summaryConditions[] =
        "sales.sale_date >= '$fromDate'";
} elseif ($toDate !== '') {
    $summaryConditions[] =
        "sales.sale_date <= '$toDate'";
}
if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $summaryConditions[] =
        "products.product_name LIKE '%$safeSearch%'";
}
if (!empty($summaryConditions)) {
    $summarySql .=
        " WHERE " . implode(" AND ", $summaryConditions);
}
$summaryQuery = $conn->query($summarySql);
if ($fromDate !== '' && $toDate !== '') {
    $summarySql .= " WHERE sale_date BETWEEN '$fromDate' AND '$toDate'";
} elseif ($fromDate !== '') {
    $summarySql .= " WHERE sale_date >= '$fromDate'";
} elseif ($toDate !== '') {
    $summarySql .= " WHERE sale_date <= '$toDate'";
}
$summaryQuery = $conn->query($summarySql);
if ($summaryQuery) {
    $summary = $summaryQuery->fetch_assoc();
    $totalSales = $summary["total_sales"];
    $totalQuantitySold = $summary["total_quantity"];
    $totalRevenue = $summary["total_revenue"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales - Shop Sales System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="logo">
        🛒 Shop Sales System
    </div>
    <ul class="nav-links">
        <li><a href="../index.php">Dashboard</a></li>
        <li><a href="/shop_sales_system/product/product.php">Products</a></li>
        <li><a href="sales.php">Sales</a></li>
        <li><a href="/shop_sales_system/reports/reports.php">Reports</a></li>
    </ul>
</nav>
<div class="container">
    <div class="sales-header">
    <h1>Sales History</h1>
    <div class="sales-header-actions">
        <a href="add_sale.php" class="add-product-btn">
            + Add Sale
        </a>
        <a href="export_sales.php?from_date=<?php echo urlencode($_GET['from_date'] ?? ''); ?>&to_date=<?php echo urlencode($_GET['to_date'] ?? ''); ?>&search=<?php echo urlencode($_GET['search'] ?? ''); ?>"
   class="export-sales-btn">
    📥 Export Sales
</a>
    </div>
</div>
<div class="sales-summary">
    <div class="sales-summary-card">
        <h3>🧾 Total Sales</h3>
        <p><?php echo $totalSales; ?></p>
    </div>
    <div class="sales-summary-card">
        <h3>📦 Quantity Sold</h3>
        <p><?php echo $totalQuantitySold; ?></p>
    </div>
    <div class="sales-summary-card">
        <h3>💰 Total Revenue</h3>
        <p>
            TSh <?php echo number_format($totalRevenue, 2); ?>
        </p>
    </div><div class="today-summary">
    <div class="today-summary-card">
        <h3>🧾 Today's Sales</h3>
        <p>
            <?php echo $todaySales; ?>
        </p>
    </div>
    <div class="today-summary-card">
        <h3>📦 Today's Quantity</h3>
        <p>
            <?php echo $todayQuantity; ?>
        </p>
    </div>
    <div class="today-summary-card">
        <h3>💰 Today's Revenue</h3>
        <p>
            TSh <?php echo number_format($todayRevenue, 2); ?>
        </p>
    </div>
    <div class="today-summary-card">
        <h3>📊 Average Sale</h3>
        <p>
            TSh <?php echo number_format($averageSale, 2); ?>
        </p>
    </div>
</div>
</div>
<div class="sales-filter">
    <form method="GET">
        <div class="filter-group">
            <label for="from_date">From Date</label>
            <input
                type="date"
                name="from_date"
                id="from_date"
                value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>"
            >
        </div>
        <div class="filter-group">
            <label for="to_date">To Date</label>
            <input
                type="date"
                name="to_date"
                id="to_date"
                value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>"
            >
        </div>
        <button type="submit" class="filter-btn">
            🔍 Filter Sales
        </button>
        <a href="sales.php" class="clear-filter-btn">
            Clear
        </a>
    </form>
</div>
<div class="sales-search">
    <form method="GET">
        <div class="search-group">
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
        <button type="submit" class="search-btn">
            🔎 Search
        </button>
        <a href="sales.php" class="clear-search-btn">
            Clear
        </a>
    </form>
</div>
    <p class="welcome">
        View all recorded shop sales.
    </p>
    <a href="add_sale.php" class="add-button">
        + Record New Sale
    </a>
    <br><br>
    <table class="product-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Product</th>
                <th>Quantity Sold</th>
                <th>Total Amount (TZS)</th>
                <th>Sale Date</th>
                <th>Payment Status</th>
                <th>Balance (Tsh)</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" .
                    htmlspecialchars($row['product_name']) .
                    "</td>";
                echo "<td>" .
                    $row['quantity_sold'] .
                    "</td>";
                echo "<td>" .
                    number_format($row['total_amount']) .
                    "</td>";
                echo "<td>" .
                    $row['sale_date'] .
                    "</td>";
                    $payment_stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total_paid
     FROM payments
     WHERE sale_id = ?"
);
$payment_stmt->bind_param("i", $row['id']);
$payment_stmt->execute();
$payment_result = $payment_stmt->get_result();
$payment_data = $payment_result->fetch_assoc();
$total_paid = (float) $payment_data['total_paid'];
$total_amount = (float) $row['total_amount'];
$balance = max(0, $total_amount - $total_paid);
if ($total_paid <= 0) {
    $payment_status = "Unpaid";
} elseif ($balance > 0) {
    $payment_status = "Partially Paid";
} else {
    $payment_status = "Fully Paid";
}
echo "<td>" . htmlspecialchars($payment_status) . "</td>";
echo "<td>" . number_format($balance, 2) . "</td>";
$payment_stmt->close();
                    echo "<td>
    <a href='receipt.php?id=".$row['id']."'
       class='receipt-sale-btn'>
       🧾 Receipt
    </a>
    <a href='edit_sale.php?id=".$row['id']."'
       class='edit-sale-btn'>
       ✏️ Edit
    </a>
    <a href='delete_sale.php?id=".$row['id']."'
       class='delete-sale-btn'
       onclick=\"return confirm('Are you sure you want to delete this sale?');\">
       🗑️ Delete
    </a>
</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr>";
            echo "<td colspan='8'>
                    No sales recorded yet.
                  </td>";
            echo "</tr>";
        }
        ?>
        </tbody>
    </table>
</div>
</body>
</html>