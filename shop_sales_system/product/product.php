<?php
include("../config/database.php");
/*
|--------------------------------------------------------------------------
| GET PRODUCTS
|--------------------------------------------------------------------------
| Kila product itaonekana mara moja tu.
|--------------------------------------------------------------------------
*/
$result = $conn->query(
    "SELECT p.*
     FROM products p
     INNER JOIN (
         SELECT product_name, MIN(id) AS first_id
         FROM products
         GROUP BY product_name
     ) x
     ON p.id = x.first_id
     ORDER BY p.id ASC"
);
/*
|--------------------------------------------------------------------------
| PRODUCT IMAGES
|--------------------------------------------------------------------------
| Image moja tu kwa kila product.
|--------------------------------------------------------------------------
*/
$productImages = [
    "Cooking Oil" =>
        "images (29).jpeg",
    "Fresh Water" =>
        "images (33).jpeg",
    "Juice" =>
        "images (39).jpeg",
    "Unga wa Ngano" =>
        "images (41).jpeg",
    /*
    |--------------------------------------------------------------
    | Unga wa Mahindi
    |--------------------------------------------------------------
    | Kwa muda tunatumia default image.
    | Baadaye tutaweka filename ya picha yako mpya hapa.
    */
    "Unga wa Mahindi" =>
            "901f2eb08cab0a01b7a932ef4e8d9f9f.jpeg"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>
        Products - Shop Sales System
    </title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            background-color: #f4f6f9;
            font-family: Arial, sans-serif;
        }
        .products-page {
            padding: 30px;
        }
        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .products-header > div {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
        .products-header h1 {
            margin: 0;
            color: #222;
        }
        .add-product-btn {
            background-color: #198754;
            color: white;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 7px;
            font-weight: bold;
        }
        .add-product-btn:hover {
            background-color: #146c43;
        }
        /*
        |--------------------------------------------------------------------------
        | ONE PRODUCT GRID
        |--------------------------------------------------------------------------
        */
        .products-grid {
            display: grid;
            grid-template-columns:
            repeat(auto-fit, minmax(260px, 1fr));
            gap: 25px;
        }
        /*
        |--------------------------------------------------------------------------
        | ONE CARD PER PRODUCT
        |--------------------------------------------------------------------------
        */
        .product-card {
            background-color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow:
            0 4px 15px
            rgba(0, 0, 0, 0.10);
            transition: 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow:
            0 8px 20px
            rgba(0, 0, 0, 0.18);
        }
        /*
        |--------------------------------------------------------------------------
        | ONE IMAGE ONLY
        |--------------------------------------------------------------------------
        */
        .product-image {
            width: 190px;
            height: 190px;
            object-fit: contain;
            display: block;
            margin: 0 auto 18px auto;
            border-radius: 12px;
            background-color: white;
        }
        .product-name {
            font-size: 21px;
            font-weight: bold;
            color: #222;
            margin-bottom: 10px;
        }
        .product-price {
            color: #198754;
            font-size: 19px;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .product-stock {
            color: #555;
            font-size: 15px;
            margin-bottom: 15px;
        }
        /*
        |--------------------------------------------------------------------------
        | SIZES / TYPES
        |--------------------------------------------------------------------------
        */
        .product-sizes {
            margin-top: 12px;
        }
        .product-sizes-title {
            font-size: 14px;
            font-weight: bold;
            color: #555;
            margin-bottom: 8px;
        }
        .size-list {
            display: flex;
            justify-content: center;
            gap: 7px;
            flex-wrap: wrap;
        }
        .size-item {
            background-color: #198754;
            color: white;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
        }
        @media (max-width: 600px) {
            .products-page {
                padding: 15px;
            }
            .products-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
<div class="products-page">
    <div class="products-header">
        <h1>
            📦 Products
        </h1>
        <a
            href="/shop_sales_system/product/add_product.php"
            class="add-product-btn"
        >
            + Add Product
        </a>
        <a
    href="../cooking_oil/cooking_oil.php"
    class="add-product-btn"
>
    🛢️ Cooking Oil
</a>
<a href="../fresh_water/fresh_water.php" class="add-product-btn">
            💧 Fresh Water
        </a>
        <a href="../juices/juices.php" class="add-product-btn">
    🧃 Juices
</a>
<a href="../unga_ngano/unga_ngano.php" class="add-product-btn">
    🌾 Unga wa Ngano
</a>
<a href="../unga_mahindi/unga_mahindi.php" class="add-product-btn">
    🌽 Unga wa Mahindi
</a>
    </div>
    <div class="products-grid">
        <?php
        if (
            $result &&
            $result->num_rows > 0
        ) {
            while (
                $product =
                $result->fetch_assoc()
            ) {
                $productName =
                    $product["product_name"];
                /*
                |--------------------------------------------------------------------------
                | GET ONE IMAGE
                |--------------------------------------------------------------------------
                */
                if (
                    isset(
                        $productImages[$productName]
                    )
                ) {
                    $image =
                        $productImages[$productName];
                } else {
                    $image =
                        "default-product.png";
                }
                ?>
                <div
    class="product-card"
    <?php
    if ($productName == "Fresh Water" || $productName == "Juice" || $productName == "Cooking Oil" || $productName == "Unga wa Ngano" || $productName == "Unga wa Mahindi") {
    ?>
        onclick="<?php
        if ($productName == 'Fresh Water') {
            echo "window.location.href='../fresh_water/fresh_water.php';";
        } elseif ($productName == 'Juice') {
            echo "window.location.href='../juices/juices.php';";
        } elseif ($productName == 'Cooking Oil') {
            echo "window.location.href='../cooking_oil/cooking_oil.php';";
        } elseif ($productName == 'Unga wa Ngano') {
            echo "window.location.href='../unga_ngano/unga_ngano.php';";
        } elseif ($productName == 'Unga wa Mahindi'){
            echo "window.location.href='../unga_mahindi/unga_mahindi.php';";
        }
        ?>"
        style="cursor: pointer;"
    <?php
    }
    ?>
>
                    <!-- PRODUCT NAME -->
                    <div class="product-name">
                        <?php
                        echo htmlspecialchars(
                            $productName
                        );
                        ?>
                    </div>
                    <!-- PRICE -->
                    <div class="product-price">
                        TSh
                        <?php
                        echo number_format(
                            $product["price"],
                            0
                        );
                        ?>
                    </div>
                    <!-- STOCK -->
                    <div class="product-stock">
                        Stock:
                        <?php
                        echo (int)
                            $product["quantity"];
                        ?>
                    </div>
                    <!-- COOKING OIL -->
                    <?php
                    if (
                        $productName ==
                        "Cooking Oil"
                    ) {
                        ?>
                        <div class="product-sizes">
                            <div class="product-sizes-title">
                                Available Sizes
                            </div>
                            <div class="size-list">
                                <span class="size-item">
                                    5L
                                </span>
                                <span class="size-item">
                                    3L
                                </span>
                                <span class="size-item">
                                    2L
                                </span>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                    <!-- FRESH WATER -->
                    <?php
                    if (
                        $productName ==
                        "Fresh Water"
                    ) {
                        ?>
                        <div class="product-sizes">
                            <div class="product-sizes-title">
                                Available Sizes
                            </div>
                            <div class="size-list">
                                <span class="size-item">
                                    500ml
                                </span>
                                <span class="size-item">
                                    1L
                                </span>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                    <!-- JUICE -->
                    <?php
                    if (
                        $productName ==
                        "Juice"
                    ) {
                        ?>
                        <div class="product-sizes">
                            <div class="product-sizes-title">
                                Available Types
                            </div>
                            <div class="size-list">
                                <span class="size-item">
                                    Mango
                                </span>
                                <span class="size-item">
                                    Pineapple
                                </span>
                                <span class="size-item">
                                    Afya
                                </span>
                                <span class="size-item">
                                    Azam Cola
                                </span>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                    <!-- UNGA WA NGANO -->
                    <?php
                    if (
                        $productName ==
                        "Unga wa Ngano"
                    ) {
                        ?>
                        <div class="product-sizes">
                            <div class="product-sizes-title">
                                Available Sizes
                            </div>
                            <div class="size-list">
                                <span class="size-item">
                                    5kg
                                </span>
                                <span class="size-item">
                                    25kg
                                </span>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                    <!-- UNGA WA MAHINDI -->
                    <?php
                    if (
                        $productName ==
                        "Unga wa Mahindi"
                    ) {
                        ?>
                        <div class="product-sizes">
                            <div class="product-sizes-title">
                                Available Sizes
                            </div>
                            <div class="size-list">
                                <span class="size-item">
                                    5kg
                                </span>
                                <span class="size-item">
                                    25kg
                                </span>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                </div>
                <?php
            }
        } else {
            ?>
            <p>
                No products found.
            </p>
            <?php
        }
        ?>
    </div>
</div>
</body>
</html>