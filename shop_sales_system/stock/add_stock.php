<?php
session_start();
require_once "../config/database.php";
$message = "";
$messageType = "";
// Handle stock addition
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $productId = intval($_POST['product_id'] ?? 0);
    $quantityToAdd = intval($_POST['quantity_to_add'] ?? 0);
    if ($productId <= 0 || $quantityToAdd <= 0) {
        $message = "Please enter valid stock information.";
        $messageType = "error";
    } else {
        $updateQuery = $conn->prepare(
            "UPDATE products
             SET quantity = quantity + ?
             WHERE id = ?"
        );
        $updateQuery->bind_param(
            "ii",
            $quantityToAdd,
            $productId
        );
        if ($updateQuery->execute()) {
            $message = "Stock added successfully.";
            $messageType = "success";
        } else {
            $message = "Failed to add stock.";
            $messageType = "error";
        }
        $updateQuery->close();
    }
}
// Get products
$productsQuery = $conn->query(
    "SELECT
        id,
        product_name,
        price,
        quantity
     FROM products
     ORDER BY product_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>Add Stock</title>
    <style>
        body {
            margin: 0;
            padding: 30px;
            background: #f4f7f5;
            font-family: Arial, sans-serif;
        }
        .stock-form-container {
            max-width: 600px;
            margin: 40px auto;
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
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
            color: #555;
        }
        .form-group select,
        .form-group input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
        }
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #168a45;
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
            display: inline-block;
            margin-left: 8px;
            text-decoration: none;
            background: #777;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: bold;
        }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .product-info {
    background: #f4f7f5;
    border-left: 5px solid #168a45;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}
.product-info div {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 6px 0;
}
.product-info strong {
    color: #555;
}
.product-info span {
    color: #168a45;
    font-weight: bold;
}
        .success {
            background: #dff5e8;
            color: #168a45;
        }
        .error {
            background: #f8d7da;
            color: #842029;
        }
    </style>
</head>
<body>
<div class="stock-form-container">
    <h1>📦 Add Stock</h1>
    <?php if ($message !== ""): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label for="product_id">
                Select Product
            </label>
            <select
                name="product_id"
                id="product_id"
                required
            >
                <option value="">
                    -- Select Product --
                </option>
                <?php while ($product = $productsQuery->fetch_assoc()): ?>
                    <option
    value="<?php echo $product['id']; ?>"
    data-price="<?php echo $product['price']; ?>"
    data-stock="<?php echo $product['quantity']; ?>"
>
    <?php echo htmlspecialchars($product['product_name']); ?>
    —
    Current Stock:
    <?php echo $product['quantity']; ?>
</option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="product-info" id="productInfo">
    <div>
        <strong>💰 Price:</strong>
        <span id="productPrice">-</span>
    </div>
    <div>
        <strong>📦 Current Stock:</strong>
        <span id="currentStock">-</span>
    </div>
</div>
        <div class="form-group">
            <label for="quantity_to_add">
                Quantity to Add
            </label>
            <input
                type="number"
                name="quantity_to_add"
                id="quantity_to_add"
                min="1"
                placeholder="Enter quantity..."
                required
            >
        </div>
        <button
            type="submit"
            class="save-btn"
        >
            ➕ Add Stock
        </button>
        <a
            href="stock.php"
            class="back-btn"
        >
            ← Back to Stock
        </a>
    </form>
    <script>
const productSelect = document.getElementById("product_id");
const productPrice = document.getElementById("productPrice");
const currentStock = document.getElementById("currentStock");
productSelect.addEventListener("change", function () {
    const selectedOption =
        productSelect.options[productSelect.selectedIndex];
    const price =
        selectedOption.getAttribute("data-price");
    const stock =
        selectedOption.getAttribute("data-stock");
    if (price && stock) {
        productPrice.textContent =
            "TSh " + Number(price).toLocaleString("en-TZ");
        currentStock.textContent =
            stock;
    } else {
        productPrice.textContent = "-";
        currentStock.textContent = "-";
    }
});
</script>
</div>
</body>
</html>