<?php
include("../config/database.php");
/*
----------------------------------------
DEFAULT DATES
Two weeks of September 2026
----------------------------------------
*/
$start_date = "2026-09-01";
$end_date = "2026-09-14";
/*
----------------------------------------
CHANGE DATES FROM FORM
----------------------------------------
*/
if (isset($_GET["start_date"]) &&
    isset($_GET["end_date"])) {
    if ($_GET["start_date"] != "" &&
        $_GET["end_date"] != "") {
        $start_date = $_GET["start_date"];
        $end_date = $_GET["end_date"];
    }
}
/*
----------------------------------------
GET SALES REPORT
----------------------------------------
*/
$sql = "SELECT
        sales.id,
        products.product_name,
        sales.quantity_sold,
        sales.total_amount,
        sales.sale_date
        FROM sales
        JOIN products
        ON sales.product_id = products.id
        WHERE sales.sale_date
        BETWEEN '$start_date'
        AND '$end_date'
        ORDER BY sales.sale_date DESC";
$result = $conn->query($sql);
/*
----------------------------------------
CALCULATE TOTAL SALES
----------------------------------------
*/
$total_sales = 0;
$total_quantity = 0;
if ($result &&
    $result->num_rows > 0) {
    while ($row =
           $result->fetch_assoc()) {
        $total_sales +=
            $row["total_amount"];
        $total_quantity +=
            $row["quantity_sold"];
    }
    /*
    Reset result pointer
    */
    $result->data_seek(0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport"
content="width=device-width,
initial-scale=1.0">
<title>
Sales Reports
</title>
<link
rel="stylesheet"
href="../assets/css/style.css"
>
</head>
<body>
<!-- Navigation -->
<nav class="navbar">
<div class="logo">
🛒 Shop Sales System
</div>
<ul class="nav-links">
<li>
<a href="../index.php">
Dashboard
</a>
</li>
<li>
<a href="../product/product.php">
Products
</a>
</li>
<li>
<a href="../sales/sales.php">
Sales
</a>
</li>
<li>
<a href="reports.php">
Reports
</a>
</li>
</ul>
</nav>
<div class="container">
<h1>
Sales Report
</h1>
<p class="welcome">
View sales performance
for a selected period.
</p>
<!-- REPORT FILTER -->
<form
method="GET"
class="report-form"
>
<label>
Start Date
</label>
<input
type="date"
name="start_date"
value="<?php
echo $start_date;
?>"
required
>
<label>
End Date
</label>
<input
type="date"
name="end_date"
value="<?php
echo $end_date;
?>"
required
>
<button
type="submit"
>
Generate Report
</button>
</form>
<br>
<!-- SUMMARY CARDS -->
<div class="summary-cards">
<div class="summary-card">
<h3>
Total Quantity Sold
</h3>
<p>
<?php
echo
$total_quantity;
?>
</p>
</div>
<div class="summary-card">
<h3>
Total Sales Amount
</h3>
<p>
TZS
<?php
echo
number_format(
$total_sales
);
?>
</p>
</div>
</div>
<br>
<!-- SALES TABLE -->
<table
class="product-table"
>
<thead>
<tr>
<th>
ID
</th>
<th>
Product
</th>
<th>
Quantity Sold
</th>
<th>
Total Amount
</th>
<th>
Sale Date
</th>
</tr>
</thead>
<tbody>
<?php
if ($result &&
    $result->num_rows > 0) {
while ($row =
$result->fetch_assoc()) {
echo "<tr>";
echo "<td>" .
$row["id"] .
"</td>";
echo "<td>" .
htmlspecialchars(
$row["product_name"]
) .
"</td>";
echo "<td>" .
$row["quantity_sold"] .
"</td>";
echo "<td>" .
number_format(
$row["total_amount"]
) .
"</td>";
echo "<td>" .
$row["sale_date"] .
"</td>";
echo "</tr>";
}
} else {
echo "<tr>";
echo
"<td colspan='5'>
No sales found
for this period.
</td>";
echo "</tr>";
}
?>
</tbody>
</table>
</div>
</body>
</html>