<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db_connect.php';
requireLogin();
requireRole(['admin', 'pharmacist']);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['pharmacy_category_csrf'])) {
    $_SESSION['pharmacy_category_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryName = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['pharmacy_category_csrf'], $token)) {
        $error = 'Invalid request. Refresh the page and try again.';
    } elseif ($categoryName === '') {
        $error = 'Category Name is required.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO medicine_categories
                (category_name, description)
                VALUES (:name, :description)"
            );
            $stmt->execute([
                ':name' => $categoryName,
                ':description' => $description ?: null
            ]);
            $success = 'Medicine Category added successfully!';
            $_SESSION['pharmacy_category_csrf'] = bin2hex(random_bytes(32));
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $error = 'This category already exists.';
            } else {
                $error = 'Unable to save category. Please try again.';
            }
        }
    }
}
try {
    $stmt = $pdo->query(
        "SELECT category_id, category_name, description, created_at
         FROM medicine_categories
         WHERE is_active = 1
         ORDER BY category_name ASC"
    );
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $categories = [];
    $error = 'Unable to load medicine categories.';
}
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Medicine Categories | HMS</title>
<style>
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    padding: 25px;
    background: #F8F7FC;
    font-family: Arial, sans-serif;
    color: #333;
}
.container {
    max-width: 1000px;
    margin: auto;
}
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}
h1 {
    color: #512DA8;
}
.back-link {
    background: #673AB7;
    color: white;
    padding: 11px 17px;
    border-radius: 7px;
    text-decoration: none;
}
.panel {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}
label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}
input, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #D1C4E9;
    border-radius: 7px;
    margin-bottom: 18px;
}
textarea {
    min-height: 85px;
}
button {
    background: #673AB7;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
}
button:hover {
    background: #512DA8;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 14px;
    border-bottom: 1px solid #eee;
    text-align: left;
}
th {
    background: #EDE7F6;
    color: #512DA8;
}
.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 18px;
}
.error {
    background: #FFEBEE;
    color: #B71C1C;
}
.success {
    background: #E8F5E9;
    color: #2E7D32;
}
.empty {
    text-align: center;
    color: #777;
    padding: 25px;
}
@media(max-width: 600px) {
    body {
        padding: 12px;
    }
    .panel {
        padding: 15px;
        overflow-x: auto;
    }
}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>📂 Medicine Categories</h1>
            <p>Organize medicines into categories.</p>
        </div>
        <a href="index.php" class="back-link">
            ← Pharmacy Dashboard
        </a>
    </div>
    <div class="panel">
        <h2>Add New Category</h2>
        <?php if ($error): ?>
            <div class="message error"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="message success"><?= e($success) ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['pharmacy_category_csrf']) ?>">
            <label>Category Name *</label>
            <input type="text" name="category_name"
                   placeholder="Example: Antibiotics" required
                   maxlength="100">
            <label>Description</label>
            <textarea name="description"
                      placeholder="Enter category description..."></textarea>
            <button type="submit">Save Category</button>
        </form>
    </div>
    <div class="panel">
        <h2>Registered Categories</h2>
        <?php if (empty($categories)): ?>
            <div class="empty">No categories registered yet.</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Date Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $index => $category): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($category['category_name']) ?></td>
                            <td><?= e($category['description']) ?></td>
                            <td><?= e($category['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>