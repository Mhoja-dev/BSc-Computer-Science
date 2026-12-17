<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/auth/check_login.php';
$sql = "CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM(
        'Cash',
        'M-Pesa',
        'Tigo Pesa',
        'Airtel Money',
        'Bank Transfer'
    ) NOT NULL,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reference_number VARCHAR(100) DEFAULT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_payments_sale_id (sale_id),
    CONSTRAINT fk_payments_sale
        FOREIGN KEY (sale_id) REFERENCES sales(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB";
if ($conn->query($sql) === TRUE) {
    echo "Success! Payments table is ready.";
} else {
    echo "Error creating payments table: "
        . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8');
}
?>