<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db_connect.php';
requireLogin();
requireRole(['admin', 'pharmacist']);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['pharmacy_csrf'])) {
    $_SESSION['pharmacy_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';
$medicine_code = '';
$medicine_name = '';
$generic_name = '';
$brand_name = '';
$strength = '';
$dosage_form = '';
$description = '';
$reorder_level = '0';
$category_id = '';
try {
    $categoryStmt = $pdo->query(
        "SELECT category_id, category_name
         FROM medicine_categories
         WHERE is_active = 1
         ORDER BY category_name ASC"
    );
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $categories = [];
    $error = 'Imeshindikana kupata medicine categories.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medicine_code = trim($_POST['medicine_code'] ?? '');
    $medicine_name = trim($_POST['medicine_name'] ?? '');
    $generic_name = trim($_POST['generic_name'] ?? '');
    $brand_name = trim($_POST['brand_name'] ?? '');
    $strength = trim($_POST['strength'] ?? '');
    $dosage_form = trim($_POST['dosage_form'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $reorder_level = trim($_POST['reorder_level'] ?? '0');
    $category_id = trim($_POST['category_id'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['pharmacy_csrf'], $csrf)) {
        $error = 'Invalid request. Tafadhali refresh ukurasa.';
    } elseif (
        $medicine_code === '' ||
        $medicine_name === ''
    ) {
        $error = 'Medicine Code na Medicine Name ni lazima.';
    } elseif (
        !ctype_digit($reorder_level) ||
        (int)$reorder_level > 4294967295
    ) {
        $error = 'Reorder Level si sahihi.';
    } elseif (
        $category_id !== '' &&
        !ctype_digit($category_id)
    ) {
        $error = 'Medicine Category si sahihi.';
    } else {
        try {
            $imagePath = null;
if (
    isset($_FILES['medicine_image']) &&
    $_FILES['medicine_image']['error'] !== UPLOAD_ERR_NO_FILE
) {
    $image = $_FILES['medicine_image'];
    if ($image['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Picha haikuweza kupokelewa.');
    }
    if ($image['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Picha isizidi 2MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($image['tmp_name']);
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];
    if (!isset($allowedTypes[$mimeType])) {
        throw new RuntimeException('Ruhusiwa JPG, JPEG, PNG au WEBP pekee.');
    }
    $uploadDirectory = __DIR__ . '/../uploads/medicines/';
    if (!is_dir($uploadDirectory)) {
        throw new RuntimeException('Folder la kuhifadhi picha halipo.');
    }
    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
    if (!move_uploaded_file(
        $image['tmp_name'],
        $uploadDirectory . $fileName
    )) {
        throw new RuntimeException('Imeshindikana kuhifadhi picha.');
    }
    $imagePath = 'uploads/medicines/' . $fileName;
}
            if ($category_id !== '') {
                $checkCategory = $pdo->prepare(
                    "SELECT category_id
                     FROM medicine_categories
                     WHERE category_id = ? AND is_active = 1"
                );
                $checkCategory->execute([$category_id]);
                if (!$checkCategory->fetch()) {
                    throw new RuntimeException('Category iliyochaguliwa haipatikani.');
                }
            }
            $sql = "
                INSERT INTO medicines (
    category_id,
    medicine_code,
    medicine_name,
    generic_name,
    brand_name,
    strength,
    dosage_form,
    description,
    reorder_level,
    image_path
) VALUES (
    :category_id,
    :medicine_code,
    :medicine_name,
    :generic_name,
    :brand_name,
    :strength,
    :dosage_form,
    :description,
    :reorder_level,
    :image_path
)
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':category_id' => $category_id === '' ? null : (int)$category_id,
                ':medicine_code' => $medicine_code,
                ':medicine_name' => $medicine_name,
                ':generic_name' => $generic_name ?: null,
                ':brand_name' => $brand_name ?: null,
                ':strength' => $strength ?: null,
                ':dosage_form' => $dosage_form ?: null,
                ':description' => $description ?: null,
                ':reorder_level' => (int)$reorder_level,
                ':image_path' => $imagePath
            ]);
            $success = 'Medicine has been registered successfully!';
            $medicine_code = '';
            $medicine_name = '';
            $generic_name = '';
            $brand_name = '';
            $strength = '';
            $dosage_form = '';
            $description = '';
            $reorder_level = '0';
            $category_id = '';
            $_SESSION['pharmacy_csrf'] = bin2hex(random_bytes(32));
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $error = 'Medicine Code hii tayari imesajiliwa. Tumia code nyingine.';
            } else {
                $error = 'Imeshindikana kuhifadhi dawa. Tafadhali jaribu tena.';
            }
        }
    }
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
<title>Add New Medicine | HMS</title>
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
    max-width: 950px;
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
.header p {
    color: #777;
    margin: 0;
}
.back-link {
    background: #673AB7;
    color: white;
    text-decoration: none;
    padding: 11px 17px;
    border-radius: 7px;
}
.form-box {
    background: white;
    padding: 28px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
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
    color: #444;
}
input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #D1C4E9;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
}
input:focus, select:focus, textarea:focus {
    border-color: #673AB7;
}
textarea {
    min-height: 100px;
    resize: vertical;
}
.required {
    color: #D32F2F;
}
.save-btn {
    margin-top: 25px;
    padding: 13px 24px;
    border: none;
    border-radius: 7px;
    background: #673AB7;
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}
.save-btn:hover {
    background: #512DA8;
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
    .form-box {
        padding: 18px;
    }
}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>💊 Add New Medicine</h1>
            <p>Register a new medicine in the pharmacy inventory.</p>
        </div>
        <a href="medicines.php" class="back-link">
            ← Medicine Inventory
        </a>
    </div>
    <div class="form-box">
        <?php if ($error !== ''): ?>
            <div class="message error"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="message success"><?= e($success) ?></div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['pharmacy_csrf']) ?>"
            >
            <div class="form-grid">
                <div class="form-group">
                    <label>Medicine Code <span class="required">*</span></label>
                    <input type="text" name="medicine_code"
                           value="<?= e($medicine_code) ?>"
                           placeholder="Example: MED-001" required>
                </div>
                <div class="form-group">
                    <label>Medicine Name <span class="required">*</span></label>
                    <input type="text" name="medicine_name"
                           value="<?= e($medicine_name) ?>"
                           placeholder="Enter medicine name" required>
                </div>
                <div class="form-group">
                    <label>Generic Name</label>
                    <input type="text" name="generic_name"
                           value="<?= e($generic_name) ?>"
                           placeholder="Enter generic name">
                </div>
                <div class="form-group">
                    <label>Brand Name</label>
                    <input type="text" name="brand_name"
                           value="<?= e($brand_name) ?>"
                           placeholder="Enter brand name">
                </div>
                <div class="form-group">
                    <label>Medicine Category</label>
                    <select name="category_id">
                        <option value="">Select Category (Optional)</option>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int)$category['category_id'] ?>"
                                <?= (string)$category_id === (string)$category['category_id'] ? 'selected' : '' ?>>
                                <?= e($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Strength</label>
                    <input type="text" name="strength"
                           value="<?= e($strength) ?>"
                           placeholder="Example: 500mg">
                </div>
                <div class="form-group">
                    <label>Dosage Form</label>
                    <input type="text" name="dosage_form"
                           value="<?= e($dosage_form) ?>"
                           placeholder="Example: Tablet, Capsule, Syrup">
                </div>
                <div class="form-group">
                    <label>Reorder Level</label>
                    <input type="number" name="reorder_level"
                           min="0" step="1"
                           value="<?= e($reorder_level) ?>">
                </div>
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description"
                              placeholder="Enter medicine description..."><?= e($description) ?></textarea>
                </div>
            </div>
            <div class="form-group full">
    <label for="medicine_image">Medicine Image</label>
    <input
        type="file"
        name="medicine_image"
        id="medicine_image"
        accept=".jpg,.jpeg,.png,.webp"
    >
</div>
<button type="submit" class="save-btn">
    Save Medicine
</button>
        </form>
    </div>
</div>
</body>
</html>