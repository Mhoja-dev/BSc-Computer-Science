<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fresh Water</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }
        body {
            background: #f4f8f6;
            padding: 30px;
        }
        .container {
            max-width: 1100px;
            margin: auto;
        }
        .top-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 15px;
            flex-wrap: wrap;
        }
        .top-section h1 {
            color: #168a45;
            font-size: 32px;
        }
        .back-btn {
            text-decoration: none;
            background: #168a45;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: bold;
        }
        .back-btn:hover {
            background: #0f6d36;
        }
        .water-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
        }
        .water-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 18px rgba(0, 0, 0, 0.10);
            text-align: center;
            transition: 0.3s;
        }
        .water-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        .water-card img {
            width: 100%;
            height: 300px;
            object-fit: contain;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        .water-card h2 {
            color: #168a45;
            margin-bottom: 8px;
        }
        .water-card p {
            color: #555;
            font-size: 18px;
        }
        .size {
            display: inline-block;
            margin-top: 12px;
            padding: 8px 16px;
            background: #e8f7ee;
            color: #168a45;
            border-radius: 20px;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="top-section">
        <h1>💧 Fresh Water</h1>
        <a href="/shop_sales_system/product/product.php" class="back-btn">
    ← Back to Products
</a>
    </div>
    <div class="water-grid">
        <!-- 500ml -->
        <div class="water-card">
            <img src="../images/products/images (33).jpeg"
                 alt="Fresh Water 500ml">
            <h2>Fresh Water</h2>
            <p>500ml</p>
            <span class="size">
                500ml
            </span>
        </div>
        <!-- 1 Litre -->
        <div class="water-card">
            <img src="../images/products/images (34).jpeg"
                 alt="Fresh Water 1 Litre">
            <h2>Fresh Water</h2>
            <p>1 Litre</p>
            <span class="size">
                1 Litre
            </span>
        </div>
    </div>
</div>
</body>
</html>