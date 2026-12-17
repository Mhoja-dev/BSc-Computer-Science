<?php
include("../config/database.php");
$message = "";
/* Get all products */
$products_sql = "SELECT * FROM products ORDER BY product_name ASC";
$products_result = $conn->query($products_sql);
/* Process Sale */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_id = $_POST["product_id"];
    $quantity_sold = $_POST["quantity_sold"];
    $sale_date = $_POST["sale_date"];
    /* Get selected product */
    $product_sql = "SELECT * FROM products
                    WHERE id = '$product_id'";
    $product_result = $conn->query($product_sql);
    if ($product_result->num_rows > 0) {
        $product = $product_result->fetch_assoc();
        $price = $product["price"];
        $available_quantity = $product["quantity"];
        /* Check quantity */
        if ($quantity_sold <= $available_quantity) {
            /* Calculate total amount */
            $total_amount =
                $price * $quantity_sold;
            /* Insert sale */
            $sale_sql = "INSERT INTO sales
                        (product_id,
                        quantity_sold,
                        total_amount,
                        sale_date)
                        VALUES
                        ('$product_id',
                        '$quantity_sold',
                        '$total_amount',
                        '$sale_date')";
            if ($conn->query($sale_sql) === TRUE) {
                /* Update product quantity */
                $new_quantity =
                    $available_quantity -
                    $quantity_sold;
                $update_sql =
                    "UPDATE products
                    SET quantity =
                    '$new_quantity'
                    WHERE id =
                    '$product_id'";
                $conn->query($update_sql);
                $message =
                    "Sale recorded successfully!";
            } else {
                $message =
                    "Error recording sale.";
            }
        } else {
            $message =
                "Not enough product quantity in stock.";
        }
    } else {
        $message =
            "Product not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width,
                   initial-scale=1.0">
    <title>Record Sale</title>
    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>
<body>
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
            <a href="sales.php">
                Sales
            </a>
        </li>
    </ul>
</nav>
<div class="container">
    <h1>Record New Sale</h1>
    <?php
    if ($message != "") {
        echo "<p class='message'>
                $message
              </p>";
    }
    ?>
    <form method="POST"
          class="product-form">
        <label>Select Product</label>
        <select name="product_id"
                required>
            <option value="">
                -- Select Product --
            </option>
            <?php
            if ($products_result &&
                $products_result->num_rows > 0) {
                while (
                    $product =
                    $products_result->fetch_assoc()
                ) {
                    echo "<option value='" .
                        $product['id'] .
                        "'>";
                    echo htmlspecialchars(
                        $product['product_name']
                    );
                    echo " | Stock: " .
                        $product['quantity'];
                    echo "</option>";
                }
            }
            ?>
        </select>
        <label>Quantity Sold</label>
        <input
            type="number"
            name="quantity_sold"
            placeholder="Enter quantity sold"
            min="1"
            required
        >
        <label>Sale Date</label>
        <input
            type="date"
            name="sale_date"
            required
        >
        <button type="submit">
            Record Sale
        </button>
    </form>
</div>
</body>
</html>