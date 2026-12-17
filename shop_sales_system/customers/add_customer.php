<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/check_login.php';
$errors = [];
$customer_name = '';
$phone = '';
$email = '';
$address = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    if ($customer_name === '') {
        $errors[] = 'Please enter the customer name.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO customers (customer_name, phone, email, address)
             VALUES (?, ?, ?, ?)"
        );
        if (!$stmt) {
            $errors[] = 'Unable to prepare customer record.';
        } else {
            $stmt->bind_param(
                "ssss",
                $customer_name,
                $phone,
                $email,
                $address
            );
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: /shop_sales_system/customers/customers.php?added=1");
                exit;
            } else {
                $errors[] = 'Could not save customer. Please try again.';
                $stmt->close();
            }
        }
    }
}
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Customer | Shop Sales System</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f0fdf4;
            color: #263238;
        }
        .container {
            max-width: 650px;
            margin: 20px auto;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
        }
        h1 {
            color: #166534;
            margin-top: 0;
            margin-bottom: 8px;
        }
        .subtitle {
            color: #64748b;
            margin-bottom: 25px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }
        input,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 15px;
            font-family: inherit;
        }
        input:focus,
        textarea:focus {
            outline: 2px solid #86efac;
            border-color: #15803d;
        }
        textarea {
            resize: vertical;
            min-height: 90px;
        }
        .buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 25px;
        }
        .button {
            display: inline-block;
            border: none;
            border-radius: 7px;
            padding: 12px 18px;
            font-size: 15px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }
        .save {
            background: #15803d;
            color: white;
        }
        .save:hover {
            background: #166534;
        }
        .back {
            background: #475569;
            color: white;
        }
        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 12px 15px;
            border-radius: 7px;
            margin-bottom: 20px;
        }
        .required {
            color: #dc2626;
        }
        @media (max-width: 500px) {
            .card {
                padding: 20px;
            }
            .button {
                text-align: center;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h1>👥 Add New Customer</h1>
        <p class="subtitle">
            Enter the customer's details to register them in the system.
        </p>
        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <strong>Please correct the following:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="customer_name">
                    Customer Name <span class="required">*</span>
                </label>
                <input
                    type="text"
                    id="customer_name"
                    name="customer_name"
                    value="<?php echo e($customer_name); ?>"
                    maxlength="100"
                    required
                >
            </div>
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?php echo e($phone); ?>"
                    maxlength="20"
                    placeholder="e.g. 07XXXXXXXX"
                >
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo e($email); ?>"
                    maxlength="100"
                    placeholder="e.g. customer@example.com"
                >
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <textarea
                    id="address"
                    name="address"
                    maxlength="255"
                    placeholder="Enter customer's address"
                ><?php echo e($address); ?></textarea>
            </div>
            <div class="buttons">
                <button type="submit" class="button save">
                    💾 Save Customer
                </button>
                <a
                    href="/shop_sales_system/customers/customers.php"
                    class="button back"
                >
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
</body>
</html>