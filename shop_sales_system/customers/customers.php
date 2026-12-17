<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/check_login.php';
$sql = "SELECT id, customer_name, phone, email, address, created_at
        FROM customers
        ORDER BY id DESC";
$result = $conn->query($sql);
if (!$result) {
    die("Failed to load customers: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers | Shop Sales System</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f4f7f6;
            color: #263238;
        }
        .container {
            max-width: 1200px;
            margin: auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }
        h1 {
            margin: 0 0 8px;
            color: #166534;
        }
        .subtitle {
            color: #64748b;
            margin: 0;
        }
        .button {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
            background: #15803d;
            color: white;
        }
        .back {
            background: #475569;
        }
        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06);
            overflow-x: auto;
        }
        .count {
            margin-bottom: 18px;
            color: #475569;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }
        th, td {
            padding: 13px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background: #f0fdf4;
            color: #166534;
        }
        tbody tr:hover {
            background: #f8fafc;
        }
        .empty {
            text-align: center;
            padding: 35px 10px;
            color: #64748b;
        }
        @media (max-width: 600px) {
            body {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>👥 Customers</h1>
            <p class="subtitle">
                Manage and view your registered customers.
            </p>
        </div>
        <div>
            <a class="button back"
               href="/shop_sales_system/index.php">Dashboard</a>
            <a class="button"
               href="/shop_sales_system/customers/add_customer.php">
                + Add Customer
            </a>
        </div>
    </div>
    <div class="card">
        <div class="count">
            Total registered customers:
            <strong><?php echo $result->num_rows; ?></strong>
        </div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Date Registered</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($customer = $result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <?php echo (int) $customer['id']; ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($customer['customer_name']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($customer['phone'] ?? ''); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($customer['email'] ?? ''); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($customer['address'] ?? ''); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($customer['created_at']); ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty">
                            No customers registered yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>