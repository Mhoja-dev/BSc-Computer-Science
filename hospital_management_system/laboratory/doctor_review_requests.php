<?php
session_start();
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
requireRole(['doctor']);
$success = '';
$error = '';
// Identify the logged-in doctor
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
$doctorId = (int)$doctor['doctor_id'];
// CSRF token
if (empty($_SESSION['doctor_lab_review_csrf'])) {
    $_SESSION['doctor_lab_review_csrf'] = bin2hex(random_bytes(32));
}
// Process review
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (
            empty($_POST['csrf_token']) ||
            !hash_equals(
                $_SESSION['doctor_lab_review_csrf'],
                $_POST['csrf_token']
            )
        ) {
            throw new Exception("Invalid submission. Please refresh the page.");
        }
        $requestId = filter_var(
            $_POST['request_id'] ?? '',
            FILTER_VALIDATE_INT
        );
        $action = $_POST['action'] ?? '';
        $doctorNotes = trim($_POST['doctor_notes'] ?? '');
        if (!$requestId) {
            throw new Exception("Invalid request.");
        }
        if (!in_array($action, ['approve', 'decline'], true)) {
            throw new Exception("Invalid review action.");
        }
        if (strlen($doctorNotes) > 5000) {
            throw new Exception("Doctor notes are too long.");
        }
        // Get the pending request and lock it
        $pdo->beginTransaction();
        $requestStmt = $pdo->prepare(
            "SELECT request_id, patient_id, status
             FROM patient_lab_requests
             WHERE request_id = ?
             FOR UPDATE"
        );
        $requestStmt->execute([$requestId]);
        $request = $requestStmt->fetch(PDO::FETCH_ASSOC);
        if (
            !$request ||
            $request['status'] !== 'pending_doctor_review'
        ) {
            throw new Exception("This request is no longer waiting for review.");
        }
        if ($action === 'decline') {
            $updateStmt = $pdo->prepare(
                "UPDATE patient_lab_requests
                 SET status = 'declined',
                     reviewed_by = ?,
                     doctor_notes = ?,
                     reviewed_at = NOW()
                 WHERE request_id = ?"
            );
            $updateStmt->execute([
                $doctorId,
                $doctorNotes,
                $requestId
            ]);
            $pdo->commit();
            $success = "Request declined successfully.";
        } else {
            // Get selected active laboratory tests
            $selectedTests = $_POST['lab_tests'] ?? [];
            if (!is_array($selectedTests) || count($selectedTests) === 0) {
                throw new Exception("Please select at least one laboratory test.");
            }
            $selectedTests = array_values(array_unique(array_filter(
                array_map('intval', $selectedTests),
                fn($id) => $id > 0
            )));
            if (count($selectedTests) === 0) {
                throw new Exception("Please select valid laboratory tests.");
            }
            $placeholders = implode(
                ',',
                array_fill(0, count($selectedTests), '?')
            );
            $testStmt = $pdo->prepare(
                "SELECT lab_test_id
                 FROM lab_tests
                 WHERE is_active = 1
                 AND lab_test_id IN ($placeholders)"
            );
            $testStmt->execute($selectedTests);
            $validTests = $testStmt->fetchAll(PDO::FETCH_COLUMN);
            if (count($validTests) !== count($selectedTests)) {
                throw new Exception("One or more selected tests are unavailable.");
            }
            // Create laboratory order
            $orderStmt = $pdo->prepare(
                "INSERT INTO lab_orders
                 (patient_id, doctor_id, requested_by,
                  clinical_notes, status)
                 VALUES (?, ?, ?, ?, 'pending')"
            );
            $orderStmt->execute([
                $request['patient_id'],
                $doctorId,
                $_SESSION['user_id'],
                $doctorNotes
            ]);
            $labOrderId = (int)$pdo->lastInsertId();
            // Add selected tests to the order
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
            // Mark patient request as converted
            $updateStmt = $pdo->prepare(
                "UPDATE patient_lab_requests
                 SET status = 'converted',
                     reviewed_by = ?,
                     doctor_notes = ?,
                     reviewed_at = NOW(),
                     lab_order_id = ?
                 WHERE request_id = ?"
            );
            $updateStmt->execute([
                $doctorId,
                $doctorNotes,
                $labOrderId,
                $requestId
            ]);
            $pdo->commit();
            $success = "Request approved successfully. Laboratory Order ID: #" . $labOrderId;
        }
        $_SESSION['doctor_lab_review_csrf'] = bin2hex(random_bytes(32));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}
// Fetch pending requests
$listStmt = $pdo->query(
    "SELECT
        r.request_id,
        r.request_reason,
        r.request_date,
        p.full_name AS patient_name,
        u.username AS receptionist_name
     FROM patient_lab_requests r
     INNER JOIN patients p
        ON r.patient_id = p.patient_id
     INNER JOIN users u
        ON r.received_by = u.user_id
     WHERE r.status = 'pending_doctor_review'
     ORDER BY r.request_date ASC"
);
$requests = $listStmt->fetchAll(PDO::FETCH_ASSOC);
// Fetch available tests
$testListStmt = $pdo->query(
    "SELECT lab_test_id, test_code, test_name, category
     FROM lab_tests
     WHERE is_active = 1
     ORDER BY test_name ASC"
);
$labTests = $testListStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Doctor Review Laboratory Requests</title>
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
    max-width: 1100px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,.08);
}
h2 {
    color: #512da8;
}
.back-link {
    display: inline-block;
    margin-bottom: 18px;
    color: #512da8;
    text-decoration: none;
    font-weight: bold;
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
.request-card {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    margin-top: 20px;
}
label {
    display: block;
    font-weight: bold;
    margin: 15px 0 8px;
}
textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 6px;
}
.test-option {
    padding: 10px;
    border-bottom: 1px solid #eee;
}
.test-option label {
    display: inline;
    font-weight: normal;
    margin: 0;
}
button {
    padding: 11px 18px;
    border: none;
    border-radius: 6px;
    color: white;
    cursor: pointer;
    margin: 12px 8px 0 0;
}
.approve {
    background: #512da8;
}
.decline {
    background: #b3261e;
}
.empty {
    text-align: center;
    padding: 25px;
    color: #777;
}
</style>
</head>
<body>
<div class="container">
<a href="../dashboard.php" class="back-link">
    &larr; Back to Dashboard
</a>
<h2>Doctor Review Laboratory Requests</h2>
<p>
    Welcome, <?= htmlspecialchars($doctor['full_name']) ?>.
    Review patient requests and select the clinically appropriate tests.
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
<h3>Pending Patient Requests</h3>
<?php if (count($requests) > 0): ?>
    <?php foreach ($requests as $request): ?>
        <div class="request-card">
            <h3>
                Request #<?= (int)$request['request_id'] ?>
            </h3>
            <p>
                <strong>Patient:</strong>
                <?= htmlspecialchars($request['patient_name']) ?>
            </p>
            <p>
                <strong>Received By:</strong>
                <?= htmlspecialchars($request['receptionist_name']) ?>
            </p>
            <p>
                <strong>Request Date:</strong>
                <?= htmlspecialchars($request['request_date']) ?>
            </p>
            <p>
                <strong>Patient's Request:</strong><br>
                <?= nl2br(htmlspecialchars($request['request_reason'])) ?>
            </p>
            <form method="POST">
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['doctor_lab_review_csrf']) ?>">
                <input type="hidden" name="request_id"
                    value="<?= (int)$request['request_id'] ?>">
                <label>Available Laboratory Tests</label>
                <?php if (count($labTests) > 0): ?>
                    <?php foreach ($labTests as $test): ?>
                        <div class="test-option">
                            <input
                                type="checkbox"
                                name="lab_tests[]"
                                value="<?= (int)$test['lab_test_id'] ?>"
                                id="test_<?= (int)$request['request_id'] ?>_<?= (int)$test['lab_test_id'] ?>"
                            >
                            <label for="test_<?= (int)$request['request_id'] ?>_<?= (int)$test['lab_test_id'] ?>">
                                <?= htmlspecialchars($test['test_name']) ?>
                                (<?= htmlspecialchars($test['test_code']) ?>)
                                <?php if (!empty($test['category'])): ?>
                                    - <?= htmlspecialchars($test['category']) ?>
                                <?php endif; ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No active laboratory tests are registered.</p>
                <?php endif; ?>
                <label>Doctor's Review Notes</label>
                <textarea
                    name="doctor_notes"
                    rows="3"
                    maxlength="5000"
                    placeholder="Enter review notes..."
                ></textarea>
                <br>
                <button
                    type="submit"
                    name="action"
                    value="approve"
                    class="approve"
                    onclick="return confirm('Approve this request and create a laboratory order?');"
                    <?= count($labTests) === 0 ? 'disabled' : '' ?>
                >
                    Approve & Create Lab Order
                </button>
                <button
                    type="submit"
                    name="action"
                    value="decline"
                    class="decline"
                    onclick="return confirm('Are you sure you want to decline this request?');"
                >
                    Decline Request
                </button>
            </form>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="empty">
        No pending laboratory requests found.
    </div>
<?php endif; ?>
</div>
</body>
</html>