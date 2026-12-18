<?php
session_start();
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
// Verify the user's current role directly from the database
$accountStmt = $pdo->prepare(
    "SELECT role, is_active
     FROM users
     WHERE user_id = ?
     LIMIT 1"
);
$accountStmt->execute([$_SESSION['user_id']]);
$account = $accountStmt->fetch(PDO::FETCH_ASSOC);
// Check whether the account exists and is active
if (!$account || (int)$account['is_active'] !== 1) {
    http_response_code(403);
    exit("Your account is inactive or unavailable. Contact the administrator.");
}
// Synchronize the session role with the database
$_SESSION['role'] = strtolower(trim($account['role']));
// Allow doctors only
requireRole(['doctor']);
$success = '';
$error = '';
// CSRF token
if (empty($_SESSION['lab_request_csrf'])) {
    $_SESSION['lab_request_csrf'] = bin2hex(random_bytes(32));
}
// Identify the doctor connected to this account
$doctorStmt = $pdo->prepare(
    "SELECT doctor_id, full_name
     FROM doctors
     WHERE user_id = ?
     LIMIT 1"
);
$doctorStmt->execute([$_SESSION['user_id']]);
$doctor = $doctorStmt->fetch(PDO::FETCH_ASSOC);
if (!$doctor) {
    die("Your doctor account is not linked to a doctor profile. Please contact the administrator.");
}
// Fetch patients
$patientsStmt = $pdo->query(
    "SELECT patient_id, full_name
     FROM patients
     ORDER BY full_name ASC"
);
$patients = $patientsStmt->fetchAll(PDO::FETCH_ASSOC);
// Fetch active laboratory tests
$testsStmt = $pdo->query(
    "SELECT lab_test_id, test_code, test_name, category, price
     FROM lab_tests
     WHERE is_active = 1
     ORDER BY test_name ASC"
);
$tests = $testsStmt->fetchAll(PDO::FETCH_ASSOC);
// Process request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (
            empty($_POST['csrf_token']) ||
            !hash_equals(
                $_SESSION['lab_request_csrf'],
                $_POST['csrf_token']
            )
        ) {
            throw new Exception("Invalid form submission. Please refresh the page.");
        }
        $patientId = filter_var(
            $_POST['patient_id'] ?? '',
            FILTER_VALIDATE_INT
        );
        $selectedTests = $_POST['lab_test_ids'] ?? [];
        $clinicalNotes = trim($_POST['clinical_notes'] ?? '');
        if (!$patientId) {
            throw new Exception("Please select a patient.");
        }
        if (!is_array($selectedTests) || empty($selectedTests)) {
            throw new Exception("Please select at least one laboratory test.");
        }
        // Validate patient
        $patientCheck = $pdo->prepare(
            "SELECT patient_id FROM patients WHERE patient_id = ?"
        );
        $patientCheck->execute([$patientId]);
        if (!$patientCheck->fetch()) {
            throw new Exception("Selected patient was not found.");
        }
        // Validate selected test IDs
        $selectedTests = array_unique(
            array_map('intval', $selectedTests)
        );
        if (in_array(0, $selectedTests, true)) {
            throw new Exception("Invalid laboratory test selection.");
        }
        $placeholders = implode(
            ',',
            array_fill(0, count($selectedTests), '?')
        );
        $testCheck = $pdo->prepare(
            "SELECT lab_test_id
             FROM lab_tests
             WHERE is_active = 1
             AND lab_test_id IN ($placeholders)"
        );
        $testCheck->execute($selectedTests);
        $validTests = $testCheck->fetchAll(PDO::FETCH_COLUMN);
        if (count($validTests) !== count($selectedTests)) {
            throw new Exception("One or more selected tests are invalid or inactive.");
        }
        // Save request and test items together
        $pdo->beginTransaction();
        $orderStmt = $pdo->prepare(
            "INSERT INTO lab_orders
             (patient_id, doctor_id, requested_by, clinical_notes, status)
             VALUES (?, ?, ?, ?, 'pending')"
        );
        $orderStmt->execute([
            $patientId,
            $doctor['doctor_id'],
            $_SESSION['user_id'],
            $clinicalNotes
        ]);
        $labOrderId = $pdo->lastInsertId();
        $itemStmt = $pdo->prepare(
            "INSERT INTO lab_order_items
             (lab_order_id, lab_test_id, status)
             VALUES (?, ?, 'pending')"
        );
        foreach ($validTests as $testId) {
            $itemStmt->execute([
                $labOrderId,
                $testId
            ]);
        }
        $pdo->commit();
        $success = "Laboratory request submitted successfully! Order ID: #" . $labOrderId;
        // Refresh CSRF token after successful submission
        $_SESSION['lab_request_csrf'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Laboratory Request</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f4f4fa;
            margin: 0;
            padding: 25px;
        }
        .container {
            max-width: 850px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        h2 {
            color: #512da8;
            margin-top: 0;
        }
        label {
            display: block;
            font-weight: bold;
            margin: 15px 0 7px;
        }
        select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }
        .test-list {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 15px;
            margin-top: 8px;
        }
        .test-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .test-option:last-child {
            border-bottom: none;
        }
        .test-option input {
            width: 18px;
            height: 18px;
        }
        .test-option label {
            margin: 0;
            font-weight: normal;
        }
        button {
            background: #512da8;
            color: white;
            padding: 13px 22px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            margin-top: 20px;
        }
        button:hover {
            background: #311b92;
        }
        .message {
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }
        .success {
            background: #e7f7ec;
            color: #176b32;
        }
        .error {
            background: #fdeaea;
            color: #a32121;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #512da8;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="container">
    <a href="../dashboard.php" class="back-link">
        &larr; Back to Main Dashboard
    </a>
    <h2>Create Laboratory Request</h2>
    <p>
        Doctor:
        <strong><?= htmlspecialchars($doctor['full_name']) ?></strong>
    </p>
    <?php if ($success): ?>
        <div class="message success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['lab_request_csrf']) ?>"
        >
        <label>Select Patient</label>
        <select name="patient_id" required>
            <option value="">-- Choose Patient --</option>
            <?php foreach ($patients as $patient): ?>
                <option value="<?= (int)$patient['patient_id'] ?>">
                    <?= htmlspecialchars($patient['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Select Laboratory Tests</label>
        <div class="test-list">
            <?php if (count($tests) > 0): ?>
                <?php foreach ($tests as $test): ?>
                    <div class="test-option">
                        <input
                            type="checkbox"
                            name="lab_test_ids[]"
                            value="<?= (int)$test['lab_test_id'] ?>"
                            id="test_<?= (int)$test['lab_test_id'] ?>"
                        >
                        <label for="test_<?= (int)$test['lab_test_id'] ?>">
                            <?= htmlspecialchars($test['test_name']) ?>
                            (<?= htmlspecialchars($test['test_code']) ?>)
                        </label>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No active laboratory tests available.</p>
            <?php endif; ?>
        </div>
        <label>Clinical Notes (Optional)</label>
        <textarea
            name="clinical_notes"
            rows="4"
            placeholder="Enter relevant notes for the laboratory..."
        ></textarea>
        <button
            type="submit"
            <?= empty($tests) || empty($patients) ? 'disabled' : '' ?>
        >
            Submit Laboratory Request
        </button>
    </form>
</div>
</body>
</html>