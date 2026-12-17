<?php
session_start();
require_once "../config/database.php";
$message = "";
$messageType = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $product_id = intval($_POST["product_id"]);
    $quantity_sold = intval($_POST["quantity_sold"]);
    $sale_date = $_POST["sale_date"];
    $customer_id = isset($_POST["customer_id"]) && $_POST["customer_id"] !== ""
    ? intval($_POST["customer_id"])
    : null;
    if ($product_id <= 0 || $quantity_sold <= 0 || empty($sale_date)) {
        $message = "Please fill in all fields correctly.";
        $messageType = "error";
    } else {
        // Get product information
        $productQuery = $conn->prepare(
            "SELECT product_name, price, quantity
             FROM products
             WHERE id = ?"
        );
        $productQuery->bind_param("i", $product_id);
        $productQuery->execute();
        $productResult = $productQuery->get_result();
        if ($productResult->num_rows === 0) {
            $message = "Product not found.";
            $messageType = "error";
        } else {
            $product = $productResult->fetch_assoc();
            $productName = $product["product_name"];
            $price = $product["price"];
            $stock = $product["quantity"];
            // Check stock
            if ($quantity_sold > $stock) {
                $message = "Not enough stock available.";
                $messageType = "error";
            } else {
                // Calculate total
                $total_amount = $price * $quantity_sold;
                // Insert sale
                $saleQuery = $conn->prepare(
    "INSERT INTO sales
    (product_id, customer_id, quantity_sold, total_amount, sale_date)
    VALUES (?, ?, ?, ?, ?)"
);
$saleQuery->bind_param(
    "iiids",
    $product_id,
    $customer_id,
    $quantity_sold,
    $total_amount,
    $sale_date
);
                if ($saleQuery->execute()) {
                    // Reduce product stock
                    $newStock = $stock - $quantity_sold;
                    $stockQuery = $conn->prepare(
                        "UPDATE products
                         SET quantity = ?
                         WHERE id = ?"
                    );
                    $stockQuery->bind_param(
                        "ii",
                        $newStock,
                        $product_id
                    );
                    $stockQuery->execute();
                    $message = "Sale recorded successfully!";
                    $messageType = "success";
                } else {
                    $message = "Failed to record sale.";
                    $messageType = "error";
                }
            }
        }
    }
}
// Get products
$products = $conn->query(
    "SELECT id, product_name, price, quantity
     FROM products
     ORDER BY product_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Sale</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .sale-container {
            max-width: 700px;
            margin: 40px auto;
            padding: 25px;
        }
        .sale-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.10);
        }
        .sale-card h1 {
            margin-bottom: 25px;
            color: #168a45;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #168a45;
        }
        .sale-buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            flex-wrap: wrap;
        }
        .save-sale-btn {
            border: none;
            background: #168a45;
            color: white;
            padding: 12px 22px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        .save-sale-btn:hover {
            background: #0f6d36;
        }
        .cancel-sale-btn {
            text-decoration: none;
            background: #777;
            color: white;
            padding: 12px 22px;
            border-radius: 8px;
            font-weight: bold;
        }
        .cancel-sale-btn:hover {
            background: #555;
        }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .success {
            background: #e8f7ee;
            color: #168a45;
        }
        .error {
            background: #ffeaea;
            color: #c62828;
        }
        .stock-info {
            margin-top: 8px;
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
<div class="sale-container">
    <div class="sale-card">
        <h1>🛒 Add Sale</h1>
        <?php if (!empty($message)) { ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>
        <form method="POST">
            <div class="form-group">
                <label for="product_id">
                    Select Product
                </label>
                <select name="product_id" id="product_id" required>
                    <option value="">
                        -- Select Product --
                    </option>
                    <?php while ($product = $products->fetch_assoc()) { ?>
                        <option
    value="<?php echo $product['id']; ?>"
    data-price="<?php echo $product['price']; ?>"
>
    <?php echo htmlspecialchars($product['product_name']); ?>
    - TSh <?php echo number_format($product['price'], 2); ?>
    - Stock: <?php echo $product['quantity']; ?>
</option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-group">
    <label for="customer_id">Select Customer</label>
    <select name="customer_id" id="customer_id">
        <option value="">Walk-in Customer</option>
        <?php
        $customerResult = $conn->query(
            "SELECT id, customer_name FROM customers ORDER BY customer_name ASC"
        );
        if ($customerResult) {
            while ($customer = $customerResult->fetch_assoc()) {
                echo '<option value="' . (int) $customer['id'] . '">'
                    . htmlspecialchars($customer['customer_name'], ENT_QUOTES, 'UTF-8')
                    . '</option>';
            }
        }
        ?>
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
                    value="<?php echo date('Y-m-d'); ?>"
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
            <div class="sale-buttons">
                <button
                    type="submit"
                    class="save-sale-btn"
                >
                    💾 Save Sale
                </button>
                <a
                    href="sales.php"
                    class="cancel-sale-btn"
                >
                    ← Back to Sales
                </a>
            </div>
        </form>
    </div>
</div>
<script>
    const productSelect = document.getElementById("product_id");
    const quantityInput = document.getElementById("quantity_sold");
    const totalAmountInput = document.getElementById("total_amount");
    function calculateTotal() {
        const selectedOption =
            productSelect.options[productSelect.selectedIndex];
        const price = parseFloat(
            selectedOption.getAttribute("data-price")
        ) || 0;
        const quantity =
            parseInt(quantityInput.value) || 0;
        const total = price * quantity;
        totalAmountInput.value =
            "TSh " + total.toLocaleString("en-TZ", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }
    productSelect.addEventListener("change", calculateTotal);
    quantityInput.addEventListener("input", calculateTotal);
</script>
</body>
</html>