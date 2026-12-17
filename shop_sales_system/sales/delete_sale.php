<?php
session_start();
require_once "../config/database.php";
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: sales.php");
    exit;
}
$sale_id = intval($_GET['id']);
$saleQuery = $conn->prepare(
    "SELECT product_id, quantity_sold
     FROM sales
     WHERE id = ?"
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
$product_id = intval($sale['product_id']);
$quantity_sold = intval($sale['quantity_sold']);
$saleQuery->close();
$stockQuery = $conn->prepare(
    "UPDATE products
     SET quantity = quantity + ?
     WHERE id = ?"
);
$stockQuery->bind_param(
    "ii",
    $quantity_sold,
    $product_id
);
$stockQuery->execute();
$stockQuery->close();
$deleteQuery = $conn->prepare(
    "DELETE FROM sales
     WHERE id = ?"
);
$deleteQuery->bind_param(
    "i",
    $sale_id
);
$deleteQuery->execute();
$deleteQuery->close();
header("Location: sales.php");
exit;
?>