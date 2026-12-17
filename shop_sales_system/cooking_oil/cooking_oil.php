<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>
        Cooking Oil - Shop Sales System
    </title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
        }
        .page {
            padding: 30px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            color: #222;
        }
        .back-button {
            text-decoration: none;
            background-color: #198754;
            color: white;
            padding: 11px 18px;
            border-radius: 7px;
            font-weight: bold;
        }
        .back-button:hover {
            background-color: #146c43;
        }
        .oil-grid {
            display: grid;
            grid-template-columns:
            repeat(auto-fit, minmax(260px, 1fr));
            gap: 25px;
        }
        .oil-card {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow:
            0 4px 15px
            rgba(0,0,0,0.10);
            transition: 0.3s;
        }
        .oil-card:hover {
            transform: translateY(-5px);
            box-shadow:
            0 8px 20px
            rgba(0,0,0,0.18);
        }
        .oil-image {
            width: 200px;
            height: 200px;
            object-fit: contain;
            display: block;
            margin: 0 auto 20px auto;
        }
        .oil-name {
            font-size: 22px;
            font-weight: bold;
            color: #222;
            margin-bottom: 10px;
        }
        .oil-size {
            display: inline-block;
            background-color: #198754;
            color: white;
            padding: 7px 13px;
            border-radius: 6px;
            font-weight: bold;
            margin-bottom: 12px;
        }
        .oil-description {
            color: #666;
            font-size: 15px;
            line-height: 1.5;
        }
        @media (max-width: 600px) {
            .page {
                padding: 15px;
            }
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
<div class="page">
    <div class="header">
        <h1>
            🛢️ Cooking Oil
        </h1>
        <a href="/shop_sales_system/product/product.php" class="back-btn">
    ← Back to Products
</a>
    </div>
    <div class="oil-grid">
        <!-- 5 LITRES -->
        <div class="oil-card">
            <img
                src="../images/products/images (29).jpeg"
                alt="Cooking Oil 5L"
                class="oil-image"
            >
            <div class="oil-name">
                Cooking Oil
            </div>
            <div class="oil-size">
                5 Litres
            </div>
            <p class="oil-description">
                Cooking Oil available
                in 5 litre size.
            </p>
        </div>
        <!-- 3 LITRES -->
        <div class="oil-card">
            <img
                src="../images/products/images (30).jpeg"
                alt="Cooking Oil 3L"
                class="oil-image"
            >
            <div class="oil-name">
                Cooking Oil
            </div>
            <div class="oil-size">
                3 Litres
            </div>
            <p class="oil-description">
                Cooking Oil available
                in 3 litre size.
            </p>
        </div>
        <!-- 2 LITRES -->
        <div class="oil-card">
            <img
                src="../images/products/images (31).jpeg"
                alt="Cooking Oil 2L"
                class="oil-image"
            >
            <div class="oil-name">
                Cooking Oil
            </div>
            <div class="oil-size">
                2 Litres
            </div>
            <p class="oil-description">
                Cooking Oil available
                in 2 litre size.
            </p>
        </div>
    </div>
</div>
</body>
</html>