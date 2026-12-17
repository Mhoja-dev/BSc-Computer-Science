<?php
session_start();
require_once "../config/database.php";
// Check sale ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: sales.php");
    exit;
}
$sale_id = intval($_GET['id']);
// Get existing sale
$saleQuery = $conn->prepare(
    "SELECT sales.id,
            sales.product_id,
            sales.quantity_sold,
            sales.sale_date,
            products.product_name,
            products.price,
            products.quantity
     FROM sales
     JOIN products ON sales.product_id = products.id
     WHERE sales.id = ?"
);
$saleQuery->bind_param("i", $sale_id);
$saleQuery->execute();
$saleResult = $saleQuery->get_result();
if ($saleResult->num_rows === 0) {
    $saleQuery->close();
    header("Location: sales.php");
    exit;
}
$sale = $saleResult->fetch_assoc();
$saleQuery->close();
// Current sale information
$currentProductId = intval($sale['product_id']);
$currentQuantity = intval($sale['quantity_sold']);
$currentDate = $sale['sale_date'];
// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $newProductId = intval($_POST['product_id'] ?? 0);
    $newQuantity = intval($_POST['quantity_sold'] ?? 0);
    $newDate = $_POST['sale_date'] ?? '';
    if ($newProductId <= 0 || $newQuantity <= 0 || $newDate === '') {
        die("Please enter valid sale information.");
    }
    // Get selected product
    $productQuery = $conn->prepare(
        "SELECT product_name, price, quantity
         FROM products
         WHERE id = ?"
    );
    $productQuery->bind_param("i", $newProductId);
    $productQuery->execute();
    $productResult = $productQuery->get_result();
    if ($productResult->num_rows === 0) {
        $productQuery->close();
        die("Selected product was not found.");
    }
    $newProduct = $productResult->fetch_assoc();
    $productQuery->close();
    /*
     * Return the old sale quantity to stock first.
     */
    $restoreQuery = $conn->prepare(
        "UPDATE products
         SET quantity = quantity + ?
         WHERE id = ?"
    );
    $restoreQuery->bind_param(
        "ii",
        $currentQuantity,
        $currentProductId
    );
    $restoreQuery->execute();
    $restoreQuery->close();
    /*
     * Check stock after restoring old sale.
     */
    $stockQuery = $conn->prepare(
        "SELECT quantity
         FROM products
         WHERE id = ?"
    );
    $stockQuery->bind_param("i", $newProductId);
    $stockQuery->execute();
    $stockResult = $stockQuery->get_result();
    $stockData = $stockResult->fetch_assoc();
    $availableStock = intval($stockData['quantity']);
    $stockQuery->close();
    if ($newQuantity > $availableStock) {
        /*
         * Undo the restoration if stock is not enough.
         */
        $undoQuery = $conn->prepare(
            "UPDATE products
             SET quantity = quantity - ?
             WHERE id = ?"
        );
        $undoQuery->bind_param(
            "ii",
            $currentQuantity,
            $currentProductId
        );
        $undoQuery->execute();
        $undoQuery->close();
        die("Not enough stock available for the new quantity.");
    }
    // Calculate new total
    $newTotal = $newProduct['price'] * $newQuantity;
    // Reduce stock
    $updateStockQuery = $conn->prepare(
        "UPDATE products
         SET quantity = quantity - ?
         WHERE id = ?"
    );
    $updateStockQuery->bind_param(
        "ii",
        $newQuantity,
        $newProductId
    );
    $updateStockQuery->execute();
    $updateStockQuery->close();
    // Update sale
    $updateSaleQuery = $conn->prepare(
        "UPDATE sales
         SET product_id = ?,
             quantity_sold = ?,
             total_amount = ?,
             sale_date = ?
         WHERE id = ?"
    );
    $updateSaleQuery->bind_param(
        "iidsi",
        $newProductId,
        $newQuantity,
        $newTotal,
        $newDate,
        $sale_id
    );
    $updateSaleQuery->execute();
    $updateSaleQuery->close();
    // Return to Sales History
    header("Location: sales.php");
    exit;
}
// Get all products
$productsQuery = $conn->query(
    "SELECT id, product_name, price, quantity
     FROM products
     ORDER BY product_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Edit Sale</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7f5;
            margin: 0;
            padding: 30px;
        }
        .edit-container {
            max-width: 600px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        h1 {
            margin-bottom: 25px;
            color: #168a45;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
            color: #555;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #168a45;
        }
        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }
        .save-btn {
            border: none;
            background: #168a45;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }
        .save-btn:hover {
            opacity: 0.9;
        }
        .back-btn {
            text-decoration: none;
            background: #777;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="edit-container">
    <h1>✏️ Edit Sale</h1>
    <form method="POST">
        <div class="form-group">
            <label for="product_id">
                Product
            </label>
            <select
                name="product_id"
                id="product_id"
                required
            >
                <?php while ($product = $productsQuery->fetch_assoc()): ?>
                    <option
                        value="<?php echo $product['id']; ?>"
                        data-price="<?php echo $product['price']; ?>"
                        <?php
                        if ($product['id'] == $currentProductId) {
                            echo "selected";
                        }
                        ?>
                    >
                        <?php echo htmlspecialchars($product['product_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="quantity_sold">
                Quantity Sold
            </label>
            <input
                type="number"
                name="quantity_sold"
                id="quantity_sold"
                min="1"
                value="<?php echo $currentQuantity; ?>"
                required
            >
        </div>
        <div class="form-group">
            <label for="sale_date">
                Sale Date
            </label>
            <input
                type="date"
                name="sale_date"
                id="sale_date"
                value="<?php echo htmlspecialchars($currentDate); ?>"
                required
            >
        </div>
        <div class="form-group">
            <label for="total_amount">
                Total Amount
            </label>
            <input
                type="text"
                id="total_amount"
                value="TSh 0.00"
                readonly
            >
        </div>
        <div class="button-group">
            <button
                type="submit"
                class="save-btn"
            >
                💾 Update Sale
            </button>
            <a
                href="sales.php"
                class="back-btn"
            >
                ← Back to Sales
            </a>
        </div>
    </form>
</div>
<script>
    const productSelect =
        document.getElementById("product_id");
    const quantityInput =
        document.getElementById("quantity_sold");
    const totalAmountInput =
        document.getElementById("total_amount");
    function calculateTotal() {
        const selectedOption =
            productSelect.options[
                productSelect.selectedIndex
            ];
        const price =
            parseFloat(
                selectedOption.getAttribute("data-price")
            ) || 0;
        const quantity =
            parseInt(quantityInput.value) || 0;
        const total =
            price * quantity;
        totalAmountInput.value =
            "TSh " +
            total.toLocaleString("en-TZ", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }
    productSelect.addEventListener(
        "change",
        calculateTotal
    );
    quantityInput.addEventListener(
        "input",
        calculateTotal
    );
    calculateTotal();
</script>
</body>
</html>