<?php
session_start();
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
requireRole(['receptionist']);
$success = '';
$error = '';
// Create CSRF token
if (empty($_SESSION['patient_lab_csrf'])) {
    $_SESSION['patient_lab_csrf'] = bin2hex(random_bytes(32));
}
// Fetch registered patients
$patientStmt = $pdo->query(
    "SELECT patient_id, full_name
     FROM patients
     ORDER BY full_name ASC"
);
$patients = $patientStmt->fetchAll(PDO::FETCH_ASSOC);
// Save a new patient request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (
            empty($_POST['csrf_token']) ||
            !hash_equals(
                $_SESSION['patient_lab_csrf'],
                $_POST['csrf_token']
            )
        ) {
            throw new Exception("Invalid submission. Please refresh the page.");
        }
        $patientId = filter_var(
            $_POST['patient_id'] ?? '',
            FILTER_VALIDATE_INT
        );
        $requestReason = trim($_POST['request_reason'] ?? '');
        if (!$patientId) {
            throw new Exception("Please select a patient.");
        }
        if ($requestReason === '') {
            throw new Exception("Please enter the patient's request.");
        }
        if (strlen($requestReason) > 5000) {
            throw new Exception("The request description is too long.");
        }
        // Confirm patient exists
        $checkPatient = $pdo->prepare(
            "SELECT patient_id
             FROM patients
             WHERE patient_id = ?
             LIMIT 1"
        );
        $checkPatient->execute([$patientId]);
        if (!$checkPatient->fetch()) {
            throw new Exception("Selected patient was not found.");
        }
        // Save request for doctor review
        $insertStmt = $pdo->prepare(
            "INSERT INTO patient_lab_requests
             (patient_id, received_by, request_reason, status)
             VALUES (?, ?, ?, 'pending_doctor_review')"
        );
        $insertStmt->execute([
            $patientId,
            $_SESSION['user_id'],
            $requestReason
        ]);
        $requestId = $pdo->lastInsertId();
        $success = "Patient request received successfully. Request ID: #" . $requestId;
        $_SESSION['patient_lab_csrf'] = bin2hex(random_bytes(32));
        // Refresh patient list
        $patientStmt->execute();
        $patients = $patientStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
// Fetch recent requests
$listStmt = $pdo->query(
    "SELECT
        r.request_id,
        r.request_reason,
        r.request_date,
        r.status,
        p.full_name AS patient_name,
        u.username AS receptionist_name
     FROM patient_lab_requests r
     INNER JOIN patients p
        ON r.patient_id = p.patient_id
     INNER JOIN users u
        ON r.received_by = u.user_id
     ORDER BY r.request_date DESC"
);
$requests = $listStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Laboratory Requests</title>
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
            max-width: 1150px;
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
        textarea {
            resize: vertical;
        }
        button {
            background: #512da8;
            color: white;
            padding: 12px 22px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 15px;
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
        .table-wrapper {
            overflow-x: auto;
            margin-top: 25px;
        }
        table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #512da8;
            color: white;
        }
        .status {
            background: #fff0c2;
            color: #805b00;
            padding: 6px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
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
        &larr; Back to Dashboard
    </a>
    <h2>Patient Laboratory Requests</h2>
    <p>Register requests received from patients for doctor review.</p>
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
    <h3>Receive New Patient Request</h3>
    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['patient_lab_csrf']) ?>"
        >
        <label>Select Patient</label>
        <select name="patient_id" required>
            <option value="">-- Select Registered Patient --</option>
            <?php foreach ($patients as $patient): ?>
                <option value="<?= (int)$patient['patient_id'] ?>">
                    <?= htmlspecialchars($patient['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Patient's Request / Reason for Visit</label>
        <textarea
            name="request_reason"
            rows="4"
            maxlength="5000"
            required
            placeholder="Record the patient's request in their own words..."
        ></textarea>
        <button type="submit">
            Submit Patient Request
        </button>
    </form>
    <div class="table-wrapper">
        <h3>Received Patient Requests</h3>
        <table>
            <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Patient Name</th>
                    <th>Request Reason</th>
                    <th>Received By</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($requests) > 0): ?>
                    <?php foreach ($requests as $request): ?>
                        <tr>
                            <td>#<?= (int)$request['request_id'] ?></td>
                            <td>
                                <?= htmlspecialchars($request['patient_name']) ?>
                            </td>
                            <td>
                                <?= nl2br(htmlspecialchars($request['request_reason'])) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($request['receptionist_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($request['request_date']) ?>
                            </td>
                            <td>
                                <span class="status">
                                    <?= htmlspecialchars($request['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">
                            No patient requests received yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>