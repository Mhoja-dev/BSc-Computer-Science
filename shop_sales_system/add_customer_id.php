<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/auth/check_login.php';
// Check whether customer_id already exists.
$check = $conn->query("SHOW COLUMNS FROM sales LIKE 'customer_id'");
if (!$check) {
    die("Unable to check sales table: " . $conn->error);
}
if ($check->num_rows > 0) {
    exit("The customer_id column already exists. No changes were made.");
}
// Add the new column without deleting existing sales.
$sql = "ALTER TABLE sales ADD COLUMN customer_id INT NULL";
if ($conn->query($sql) === TRUE) {
    echo "Success! customer_id has been added to the sales table.";
} else {
    echo "Error: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8');
}
?>