<?php
include("../config/database.php");
$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_name = trim($_POST["product_name"]);
    $price = $_POST["price"];
    $quantity = $_POST["quantity"];
    if ($product_name != "" && $price != "" && $quantity != "") {
        $stmt = $conn->prepare(
            "INSERT INTO products
            (product_name, price, quantity)
            VALUES (?, ?, ?)"
        );
        $stmt->bind_param(
            "sdi",
            $product_name,
            $price,
            $quantity
        );
        if ($stmt->execute()) {
            $message = "Product added successfully.";
        } else {
            $message = "Failed to add product.";
        }
        $stmt->close();
    } else {
        $message = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Add Product - Shop Sales System</title>
    <link rel="stylesheet"
          href="../assets/css/style.css">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: Arial, sans-serif;
        }
        .add-product-page {
            padding: 30px;
        }
        .product-form {
            max-width: 500px;
            margin: 30px auto;
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow:
            0 4px 15px
            rgba(0, 0, 0, 0.10);
        }
        .product-form h1 {
            text-align: center;
            margin-bottom: 25px;
        }
        .product-form label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
        }
        .product-form input {
            width: 100%;
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
        }
        .product-form button {
            width: 100%;
            padding: 12px;
            background-color: #198754;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        .product-form button:hover {
            background-color: #146c43;
        }
        .message {
            text-align: center;
            margin-bottom: 15px;
            color: #198754;
            font-weight: bold;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #198754;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="add-product-page">
    <div class="product-form">
        <h1>➕ Add Product</h1>
        <?php
        if ($message != "") {
            echo "<div class='message'>";
            echo htmlspecialchars($message);
            echo "</div>";
        }
        ?>
        <form method="POST">
            <label>
                Product Name
            </label>
            <input
                type="text"
                name="product_name"
                placeholder="Enter product name"
                value="Unga wa Mahindi"
                required
            >
            <label>
                Price
            </label>
            <input
                type="number"
                name="price"
                placeholder="Enter price"
                min="0"
                step="0.01"
                required
            >
            <label>
                Quantity
            </label>
            <input
                type="number"
                name="quantity"
                placeholder="Enter stock quantity"
                min="0"
                required
            >
            <button type="submit">
                Add Product
            </button>
        </form>
        <a
            href="/shop_sales_system/product/product.php">
            ← Back to Productsd
        </a>
    </div>
</div>
</body>
</html>