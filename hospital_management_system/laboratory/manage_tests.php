<?php
session_start();
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
requireRole(['admin']);
$successMessage = '';
$errorMessage = '';
// Create CSRF token
if (empty($_SESSION['lab_tests_csrf'])) {
    $_SESSION['lab_tests_csrf'] = bin2hex(random_bytes(32));
}
// Register a new laboratory test
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['lab_tests_csrf'], $token)) {
        $errorMessage = 'Invalid request. Please refresh the page.';
    } else {
        $testCode = strtoupper(trim($_POST['test_code'] ?? ''));
        $testName = trim($_POST['test_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = $_POST['price'] ?? '';
        if (
            $testCode === '' ||
            $testName === '' ||
            $price === '' ||
            !is_numeric($price) ||
            (float)$price < 0
        ) {
            $errorMessage = 'Please enter valid test information.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO lab_tests
                    (
                        test_code,
                        test_name,
                        category,
                        description,
                        price
                    )
                    VALUES
                    (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $testCode,
                    $testName,
                    $category !== '' ? $category : null,
                    $description !== '' ? $description : null,
                    $price
                ]);
                header('Location: manage_tests.php?success=1');
                exit;
            } catch (PDOException $e) {
                error_log($e->getMessage());
                if ($e->getCode() === '23000') {
                    $errorMessage = 'This test code already exists.';
                } else {
                    $errorMessage = 'Unable to register laboratory test.';
                }
            }
        }
    }
}
// Success message
if (isset($_GET['success'])) {
    $successMessage = 'Laboratory test registered successfully!';
}
// Fetch laboratory tests
$stmt = $pdo->query("
    SELECT *
    FROM lab_tests
    ORDER BY lab_test_id DESC
");
$tests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Laboratory Tests | HMS</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f5fb;
            color: #333;
        }
        h1 {
            color: #5636a5;
        }
        .container {
            max-width: 1100px;
            margin: auto;
        }
        .panel {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }
        input, select, textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        textarea {
            resize: vertical;
        }
        .full {
            grid-column: 1 / -1;
        }
        button {
            background: #6741b5;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #50318f;
        }
        .message {
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 15px;
        }
        .success {
            background: #e5f7e9;
            color: #176b2c;
        }
        .error {
            background: #ffe8e8;
            color: #a52222;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }
        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        th {
            background: #f5f2fc;
            color: #5636a5;
        }
        @media(max-width: 650px) {
            body {
                padding: 12px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .full {
                grid-column: auto;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Manage Laboratory Tests</h1>
    <p>Register and manage hospital laboratory tests.</p>
    <?php if ($successMessage): ?>
        <div class="message success">
            <?= htmlspecialchars($successMessage) ?>
        </div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
        <div class="message error">
            <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>
    <div class="panel">
        <h2>Register New Laboratory Test</h2>
        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['lab_tests_csrf']) ?>"
            >
            <div class="form-grid">
                <div>
                    <label>Test Code</label>
                    <input
                        type="text"
                        name="test_code"
                        placeholder="Example: LAB001"
                        maxlength="30"
                        required
                    >
                </div>
                <div>
                    <label>Test Name</label>
                    <input
                        type="text"
                        name="test_name"
                        placeholder="Enter test name"
                        maxlength="150"
                        required
                    >
                </div>
                <div>
                    <label>Category</label>
                    <input
                        type="text"
                        name="category"
                        placeholder="Enter test category"
                        maxlength="100"
                    >
                </div>
                <div>
                    <label>Price (TZS)</label>
                    <input
                        type="number"
                        name="price"
                        min="0"
                        step="0.01"
                        placeholder="Enter test price"
                        required
                    >
                </div>
                <div class="full">
                    <label>Description</label>
                    <textarea
                        name="description"
                        rows="3"
                        placeholder="Enter test description"
                    ></textarea>
                </div>
                <div class="full">
                    <button type="submit">
                        Register Laboratory Test
                    </button>
                </div>
            </div>
        </form>
    </div>
    <div class="panel">
        <h2>Registered Laboratory Tests</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Test Code</th>
                        <th>Test Name</th>
                        <th>Category</th>
                        <th>Price (TZS)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tests)): ?>
                        <tr>
                            <td colspan="6">
                                No laboratory tests registered yet.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tests as $test): ?>
                            <tr>
                                <td>
                                    <?= (int)$test['lab_test_id'] ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($test['test_code']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($test['test_name']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($test['category'] ?? '') ?>
                                </td>
                                <td>
                                    <?= number_format((float)$test['price'], 2) ?>
                                </td>
                                <td>
                                    <?= (int)$test['is_active'] === 1
                                        ? 'Active'
                                        : 'Inactive' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>