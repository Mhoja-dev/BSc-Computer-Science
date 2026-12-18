<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db_connect.php';
requireLogin();
requireRole(['admin', 'pharmacist']);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['pharmacy_supplier_csrf'])) {
    $_SESSION['pharmacy_supplier_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';
$supplier_name = '';
$contact_person = '';
$phone = '';
$email = '';
$address = '';
$notes = '';
$editSupplier = null;
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['pharmacy_supplier_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh the page.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $supplier_id = (int)($_POST['supplier_id'] ?? 0);
            $supplier_name = trim($_POST['supplier_name'] ?? '');
            $contact_person = trim($_POST['contact_person'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $notes = trim($_POST['notes'] ?? '');
            if ($supplier_name === '') {
                $error = 'Supplier Name is required.';
            } elseif (
                $email !== '' &&
                !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {
                $error = 'Please enter a valid email address.';
            } else {
                try {
                    if ($supplier_id > 0) {
                        $stmt = $pdo->prepare("
                            UPDATE suppliers
                            SET supplier_name = ?,
                                contact_person = ?,
                                phone = ?,
                                email = ?,
                                address = ?,
                                notes = ?
                            WHERE supplier_id = ?
                        ");
                        $stmt->execute([
                            $supplier_name,
                            $contact_person ?: null,
                            $phone ?: null,
                            $email ?: null,
                            $address ?: null,
                            $notes ?: null,
                            $supplier_id
                        ]);
                        $success = 'Supplier information updated successfully!';
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO suppliers (
                                supplier_name,
                                contact_person,
                                phone,
                                email,
                                address,
                                notes
                            ) VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $supplier_name,
                            $contact_person ?: null,
                            $phone ?: null,
                            $email ?: null,
                            $address ?: null,
                            $notes ?: null
                        ]);
                        $success = 'Supplier registered successfully!';
                    }
                    $_SESSION['pharmacy_supplier_csrf'] =
                        bin2hex(random_bytes(32));
                    $supplier_name = '';
                    $contact_person = '';
                    $phone = '';
                    $email = '';
                    $address = '';
                    $notes = '';
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $error = 'Unable to save supplier information. Please try again.';
                }
            }
        } elseif (
            in_array($action, ['deactivate', 'activate'], true)
        ) {
            $supplier_id = (int)($_POST['supplier_id'] ?? 0);
            if ($supplier_id <= 0) {
                $error = 'Invalid supplier selected.';
            } else {
                try {
                    $newStatus = ($action === 'activate') ? 1 : 0;
                    $stmt = $pdo->prepare("
                        UPDATE suppliers
                        SET is_active = ?
                        WHERE supplier_id = ?
                    ");
                    $stmt->execute([$newStatus, $supplier_id]);
                    $success = ($newStatus === 1)
                        ? 'Supplier activated successfully!'
                        : 'Supplier deactivated successfully!';
                    $_SESSION['pharmacy_supplier_csrf'] =
                        bin2hex(random_bytes(32));
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $error = 'Unable to update supplier status.';
                }
            }
        }
    }
}
/* Load supplier for editing */
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT *
            FROM suppliers
            WHERE supplier_id = ?
        ");
        $stmt->execute([(int)$_GET['edit']]);
        $editSupplier = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($editSupplier) {
            $supplier_name = $editSupplier['supplier_name'];
            $contact_person = $editSupplier['contact_person'] ?? '';
            $phone = $editSupplier['phone'] ?? '';
            $email = $editSupplier['email'] ?? '';
            $address = $editSupplier['address'] ?? '';
            $notes = $editSupplier['notes'] ?? '';
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'Unable to load supplier information.';
    }
}
/* Load all suppliers */
try {
    $stmt = $pdo->query("
        SELECT *
        FROM suppliers
        ORDER BY supplier_id DESC
    ");
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $suppliers = [];
    $error = 'Unable to retrieve suppliers.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Suppliers Management | HMS</title>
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
    max-width: 1200px;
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
    margin: 0 0 8px;
}
.subtitle {
    color: #777;
    margin: 0;
}
.back-link {
    background: #673AB7;
    color: white;
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 7px;
}
.form-box,
.table-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
    margin-bottom: 25px;
}
h2 {
    color: #512DA8;
    margin-top: 0;
}
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.form-group.full {
    grid-column: 1 / -1;
}
label {
    font-weight: bold;
}
input,
textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #D1C4E9;
    border-radius: 7px;
    font-size: 14px;
}
textarea {
    min-height: 85px;
    resize: vertical;
}
.save-btn {
    margin-top: 20px;
    padding: 13px 24px;
    background: #673AB7;
    color: white;
    border: none;
    border-radius: 7px;
    font-weight: bold;
    cursor: pointer;
}
.cancel-link {
    display: inline-block;
    margin-left: 10px;
    color: #673AB7;
    text-decoration: none;
}
.search-box {
    width: 100%;
    max-width: 400px;
    margin-bottom: 20px;
}
.table-wrapper {
    overflow-x: auto;
}
table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
}
th, td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}
th {
    background: #EDE7F6;
    color: #512DA8;
}
tr:hover {
    background: #FAF8FF;
}
.status {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}
.active {
    background: #E8F5E9;
    color: #2E7D32;
}
.inactive {
    background: #FFEBEE;
    color: #C62828;
}
.edit-link {
    color: #673AB7;
    text-decoration: none;
    font-weight: bold;
}
.action-btn {
    padding: 7px 10px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}
.deactivate-btn {
    background: #FFEBEE;
    color: #C62828;
}
.activate-btn {
    background: #E8F5E9;
    color: #2E7D32;
}
.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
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
    padding: 25px;
    color: #777;
}
@media(max-width: 650px) {
    body {
        padding: 12px;
    }
    .form-grid {
        grid-template-columns: 1fr;
    }
    .form-group.full {
        grid-column: auto;
    }
    .form-box,
    .table-box {
        padding: 16px;
    }
}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>🏢 Suppliers Management</h1>
            <p class="subtitle">
                Register and manage hospital medicine suppliers.
            </p>
        </div>
        <a href="index.php" class="back-link">
            ← Pharmacy Dashboard
        </a>
    </div>
    <?php if ($error !== ''): ?>
        <div class="message error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="message success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>
    <div class="form-box">
        <h2>
            <?= $editSupplier ? 'Edit Supplier' : 'Register New Supplier' ?>
        </h2>
        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['pharmacy_supplier_csrf']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="supplier_id"
                   value="<?= $editSupplier ? (int)$editSupplier['supplier_id'] : 0 ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label>Supplier Name *</label>
                    <input type="text"
                           name="supplier_name"
                           value="<?= e($supplier_name) ?>"
                           placeholder="Enter supplier name"
                           required>
                </div>
                <div class="form-group">
                    <label>Contact Person</label>
                    <input type="text"
                           name="contact_person"
                           value="<?= e($contact_person) ?>"
                           placeholder="Enter contact person">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text"
                           name="phone"
                           value="<?= e($phone) ?>"
                           placeholder="Enter phone number">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email"
                           name="email"
                           value="<?= e($email) ?>"
                           placeholder="Enter email address">
                </div>
                <div class="form-group full">
                    <label>Address</label>
                    <input type="text"
                           name="address"
                           value="<?= e($address) ?>"
                           placeholder="Enter supplier address">
                </div>
                <div class="form-group full">
                    <label>Notes</label>
                    <textarea name="notes"
                              placeholder="Additional information..."><?= e($notes) ?></textarea>
                </div>
            </div>
            <button type="submit" class="save-btn">
                <?= $editSupplier ? 'Update Supplier' : 'Save Supplier' ?>
            </button>
            <?php if ($editSupplier): ?>
                <a href="suppliers.php" class="cancel-link">
                    Cancel Editing
                </a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-box">
        <h2>Registered Suppliers</h2>
        <input type="text"
               id="supplierSearch"
               class="search-box"
               placeholder="Search suppliers...">
        <div class="table-wrapper">
            <table id="supplierTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Supplier Name</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($suppliers)): ?>
                    <tr>
                        <td colspan="8" class="empty">
                            No suppliers registered yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($suppliers as $supplier): ?>
                        <tr>
                            <td><?= (int)$supplier['supplier_id'] ?></td>
                            <td>
                                <strong><?= e($supplier['supplier_name']) ?></strong>
                            </td>
                            <td><?= e($supplier['contact_person']) ?></td>
                            <td><?= e($supplier['phone']) ?></td>
                            <td><?= e($supplier['email']) ?></td>
                            <td><?= e($supplier['address']) ?></td>
                            <td>
                                <?php if ((int)$supplier['is_active'] === 1): ?>
                                    <span class="status active">Active</span>
                                <?php else: ?>
                                    <span class="status inactive">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="edit-link"
                                   href="suppliers.php?edit=<;?= (int)$supplier['supplier_id'] ?>">
                                    Edit
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e($_SESSION['pharmacy_supplier_csrf']) ?>">
                                    <input type="hidden"
                                           name="supplier_id"
                                           value="<?= (int)$supplier['supplier_id'] ?>">
                                    <?php if ((int)$supplier['is_active'] === 1): ?>
                                        <button type="submit"
                                                name="action"
                                                value="deactivate"
                                                class="action-btn deactivate-btn"
                                                onclick="return confirm('Deactivate this supplier?');">
                                            Deactivate
                                        </button>
                                    <?php else: ?>
                                        <button type="submit"
                                                name="action"
                                                value="activate"
                                                class="action-btn activate-btn">
                                            Activate
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.getElementById('supplierSearch').addEventListener('input', function () {
    const search = this.value.toLowerCase();
    const rows = document.querySelectorAll('#supplierTable tbody tr');
    rows.forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(search)
            ? ''
            : 'none';
    });
});
</script>
</body>
</html>