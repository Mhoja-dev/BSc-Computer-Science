<?php
require_once "../config/database.php";
// Get filter values
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
$search = $_GET['search'] ?? '';
// Base query
$sql = "
    SELECT
        sales.id,
        products.product_name,
        products.price,
        sales.quantity_sold,
        sales.total_amount,
        sales.sale_date
    FROM sales
    JOIN products
    ON sales.product_id = products.id
";
$conditions = [];
// Date filter
if ($fromDate !== '' && $toDate !== '') {
    $conditions[] =
        "sales.sale_date BETWEEN '" .
        $conn->real_escape_string($fromDate) .
        "' AND '" .
        $conn->real_escape_string($toDate) .
        "'";
} elseif ($fromDate !== '') {
    $conditions[] =
        "sales.sale_date >= '" .
        $conn->real_escape_string($fromDate) .
        "'";
} elseif ($toDate !== '') {
    $conditions[] =
        "sales.sale_date <= '" .
        $conn->real_escape_string($toDate) .
        "'";
}
// Product search
if ($search !== '') {
    $safeSearch =
        $conn->real_escape_string($search);
    $conditions[] =
        "products.product_name LIKE '%" .
        $safeSearch .
        "%'";
}
// Add WHERE conditions
if (!empty($conditions)) {
    $sql .=
        " WHERE " .
        implode(" AND ", $conditions);
}
// Sort sales
$sql .=
    " ORDER BY sales.sale_date DESC, sales.id DESC";
$result = $conn->query($sql);
// CSV headers
header('Content-Type: text/csv; charset=utf-8');
header(
    'Content-Disposition: attachment; filename="sales_report.csv"'
);
// Open output
$output = fopen('php://output', 'w');
// CSV column headings
fputcsv($output, [
    'Sale ID',
    'Product',
    'Price',
    'Quantity Sold',
    'Total Amount',
    'Sale Date'
]);
// Export sales
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['product_name'],
            $row['price'],
            $row['quantity_sold'],
            $row['total_amount'],
            $row['sale_date']
        ]);
    }
}
fclose($output);
exit;
?>