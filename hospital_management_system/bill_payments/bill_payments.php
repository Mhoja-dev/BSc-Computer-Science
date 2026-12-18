<?php
session_start();
require_once "../db_connect.php";
// Get registered patients
$patientQuery = $pdo->query("
    SELECT patient_id, full_name
    FROM patients
    ORDER BY full_name ASC
");
$patients = $patientQuery->fetchAll(PDO::FETCH_ASSOC);
$successMessage = "";
$errorMessage = "";
// Generate and save patient bill
if (isset($_POST['generate_bill'])) {
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $amount = (float)($_POST['total_amount'] ?? 0);
    $description = trim($_POST['bill_description'] ?? '');
    $bill_date = $_POST['bill_date'] ?? '';
    if ($patient_id <= 0 || $amount <= 0 || $description === '' || $bill_date === '') {
        $errorMessage = "Please fill in all required fields correctly.";
    } else {
        try {
            // Generate unique invoice number
            $invoice_number = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            // Insert bill into database
            $insertBill = $pdo->prepare("
                INSERT INTO bills (
                    invoice_number,
                    patient_id,
                    amount,
                    description,
                    bill_date
                ) VALUES (
                    :invoice_number,
                    :patient_id,
                    :amount,
                    :description,
                    :bill_date
                )
            ");
            $insertBill->execute([
                ':invoice_number' => $invoice_number,
                ':patient_id' => $patient_id,
                ':amount' => $amount,
                ':description' => $description,
                ':bill_date' => $bill_date
            ]);
            $successMessage = "Patient bill generated successfully! Invoice: " . $invoice_number;
        } catch (PDOException $e) {
            $errorMessage = "Unable to generate bill. Please check the information and try again.";
        }
    }
}
// Get bills with patient names and payment totals
// Record patient payment
if (isset($_POST['record_payment'])) {
    $bill_id = (int)($_POST['bill_id'] ?? 0);
    $amount_paid = (float)($_POST['amount_paid'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';
    $payment_date = $_POST['payment_date'] ?? '';
    $reference_number = trim($_POST['reference_number'] ?? '');
    $allowedMethods = ['Cash', 'Mobile Money', 'Bank'];
    if (
        $bill_id <= 0 ||
        $amount_paid <= 0 ||
        !in_array($payment_method, $allowedMethods, true) ||
        $payment_date === ''
    ) {
        $errorMessage = "Please enter valid payment information.";
    } else {
        try {
            $pdo->beginTransaction();
            // Get bill information and lock the row
            $checkBill = $pdo->prepare("
                SELECT amount, paid_amount
                FROM bills
                WHERE bill_id = :bill_id
                FOR UPDATE
            ");
            $checkBill->execute([
                ':bill_id' => $bill_id
            ]);
            $bill = $checkBill->fetch(PDO::FETCH_ASSOC);
            if (!$bill) {
                throw new Exception("Selected bill was not found.");
            }
            $totalAmount = (float)$bill['amount'];
            $previousPaid = (float)$bill['paid_amount'];
            $balance = $totalAmount - $previousPaid;
            if ($amount_paid > $balance + 0.001) {
                throw new Exception(
                    "Payment exceeds the remaining bill balance."
                );
            }
            $newPaidAmount = round($previousPaid + $amount_paid, 2);
            $newStatus = ($newPaidAmount >= $totalAmount - 0.001)
                ? 'Paid'
                : 'Partial';
            // Save payment history
            $paymentQuery = $pdo->prepare("
                INSERT INTO bill_payments (
                    bill_id,
                    amount_paid,
                    payment_method,
                    payment_date,
                    reference_number
                ) VALUES (
                    :bill_id,
                    :amount_paid,
                    :payment_method,
                    :payment_date,
                    :reference_number
                )
            ");
            $paymentQuery->execute([
                ':bill_id' => $bill_id,
                ':amount_paid' => $amount_paid,
                ':payment_method' => $payment_method,
                ':payment_date' => $payment_date,
                ':reference_number' => $reference_number !== ''
                    ? $reference_number
                    : null
            ]);
            // Update the main bill
            $updateBill = $pdo->prepare("
                UPDATE bills
                SET
                    paid_amount = :paid_amount,
                    payment_status = :payment_status,
                    payment_method = :payment_method
                WHERE bill_id = :bill_id
            ");
            $updateBill->execute([
                ':paid_amount' => $newPaidAmount,
                ':payment_status' => $newStatus,
                ':payment_method' => $payment_method,
                ':bill_id' => $bill_id
            ]);
            $pdo->commit();
            $successMessage = "Patient payment recorded successfully!";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errorMessage = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errorMessage = "Database error. Payment was not saved.";
        }
    }
}
$billQuery = $pdo->query("
    SELECT
        b.bill_id,
        b.patient_id,
        b.description,
        b.amount,
        b.paid_amount,
        b.balance,
        b.payment_status,
        b.bill_date,
        p.full_name AS patient_name
    FROM bills b
    INNER JOIN patients p
        ON b.patient_id = p.patient_id
    ORDER BY b.bill_id DESC
");
$bills = $billQuery->fetchAll(PDO::FETCH_ASSOC);
// Get patient payment history
// Get patient payment history
$paymentSearch = trim($_GET['payment_search'] ?? '');
$historyQuery = $pdo->prepare("
    SELECT
        bp.payment_id,
        bp.bill_id,
        bp.amount_paid,
        bp.payment_method,
        bp.payment_date,
        bp.reference_number,
        b.invoice_number,
        p.full_name AS patient_name
    FROM bill_payments bp
    INNER JOIN bills b
        ON bp.bill_id = b.bill_id
    INNER JOIN patients p
        ON b.patient_id = p.patient_id
    WHERE
        (:empty_search = ''
        OR p.full_name LIKE :patient_name
        OR b.invoice_number LIKE :invoice_number
        OR CAST(bp.payment_id AS CHAR) LIKE :payment_id)
    ORDER BY bp.payment_id DESC
");
$searchTerm = "%" . $paymentSearch . "%";
$historyQuery->execute([
    ':empty_search' => $paymentSearch,
    ':patient_name' => $searchTerm,
    ':invoice_number' => $searchTerm,
    ':payment_id' => $searchTerm
]);
$paymentHistory = $historyQuery->fetchAll(PDO::FETCH_ASSOC);
// Billing Summary
$summaryQuery = $pdo->query("
    SELECT
        COUNT(*) AS total_bills,
        COALESCE(SUM(amount), 0) AS total_billed,
        COALESCE(SUM(paid_amount), 0) AS total_paid,
        COALESCE(SUM(balance), 0) AS outstanding_balance
    FROM bills
");
$billingSummary = $summaryQuery->fetch(PDO::FETCH_ASSOC);
// Monthly Billing Reports
// Monthly Billing Reports Year Filter
$yearsQuery = $pdo->query("
    SELECT DISTINCT YEAR(bill_date) AS report_year
    FROM bills
    WHERE bill_date IS NOT NULL
    ORDER BY report_year DESC
");
$availableYears = $yearsQuery->fetchAll(PDO::FETCH_COLUMN);
$selectedYear = $_GET['report_year'] ?? 'all';
if (
    $selectedYear !== 'all' &&
    (!ctype_digit((string)$selectedYear) ||
    !in_array((int)$selectedYear, $availableYears))
) {
    $selectedYear = 'all';
}
$monthlyReportQuery = $pdo->prepare("
    SELECT
        DATE_FORMAT(bill_date, '%M %Y') AS report_month,
        YEAR(bill_date) AS report_year,
        MONTH(bill_date) AS report_month_number,
        COUNT(*) AS total_bills,
        COALESCE(SUM(amount), 0) AS total_billed,
        COALESCE(SUM(paid_amount), 0) AS total_paid,
        COALESCE(SUM(balance), 0) AS outstanding_balance
    FROM bills
    WHERE (:all_years = 1 OR YEAR(bill_date) = :report_year)
    GROUP BY YEAR(bill_date), MONTH(bill_date)
    ORDER BY report_year DESC, report_month_number DESC
");
$monthlyReportQuery->execute([
    ':all_years' => ($selectedYear === 'all') ? 1 : 0,
    ':report_year' => ($selectedYear === 'all') ? 0 : (int)$selectedYear
]);
$monthlyReports = $monthlyReportQuery->fetchAll(PDO::FETCH_ASSOC);
// Calculate maximum monthly values
$maxMonthlyPaid = 0;
$maxMonthlyBilled = 0;
$maxMonthlyBalance = 0;
foreach ($monthlyReports as $report) {
    if ($report['total_paid'] > $maxMonthlyPaid) {
        $maxMonthlyPaid = $report['total_paid'];
    }
    if ($report['total_billed'] > $maxMonthlyBilled) {
        $maxMonthlyBilled = $report['total_billed'];
    }
    if ($report['outstanding_balance'] > $maxMonthlyBalance) {
        $maxMonthlyBalance = $report['outstanding_balance'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Payment Management</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f1fa;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: auto;
        }
        .header {
            background: #54258a;
            color: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        .header h2 {
            margin: 0 0 8px;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #54258a;
            text-decoration: none;
            font-weight: bold;
        }
        .section {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .section h3 {
            color: #54258a;
            margin-top: 0;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }
        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }
        input, select, textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }
        textarea {
            resize: vertical;
        }
        button {
            margin-top: 20px;
            padding: 12px 22px;
            background: #54258a;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background: #3f176b;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }
        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        th {
            background: #54258a;
            color: white;
        }
        .empty {
            text-align: center;
            padding: 20px;
            color: #777;
        }
        @media(max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            body {
                padding: 12px;
            }
        }
        /* Professional Payment History Table */
.payment-history-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    background: #ffffff;
    border-radius: 10px;
    overflow: hidden;
    font-size: 14px;
}
.payment-history-table th {
    background: #5635a5;
    color: white;
    padding: 15px 12px;
    text-align: left;
    white-space: nowrap;
}
.payment-history-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #eeeeee;
    color: #333333;
    white-space: nowrap;
}
.payment-history-table tr:nth-child(even) {
    background: #f7f5fc;
}
.payment-history-table tr:hover {
    background: #eee9fa;
}
.receipt-btn {
    display: inline-block;
    background: #5635a5;
    color: white;
    padding: 9px 14px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    transition: 0.3s;
}
.receipt-btn:hover {
    background: #392174;
}
/* Allow horizontal scrolling on small screens */
.payment-history-wrapper {
    width: 100%;
    overflow-x: auto;
    margin-top: 15px;
}
/* BILLING SUMMARY DASHBOARD */
.billing-summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin: 25px 0;
}
.summary-card {
    background: #172554;
    padding: 24px 20px;
    border-radius: 12px;
    border-left: 5px solid #8b5cf6;
    box-shadow: 0 4px 15px rgba(15, 23, 42, 0.20);
    transition: 0.3s ease;
    color: #ffffff;
}
.summary-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.16);
}
.summary-card h4 {
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    margin: 0 0 15px;
}
.summary-card p {
    color: #ffffff;
    font-size: 22px;
    font-weight: bold;
    margin: 0;
    overflow-wrap: anywhere;
}
/* RESPONSIVE DESIGN */
@media (max-width: 1000px) {
    .billing-summary {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 550px) {
    .billing-summary {
        grid-template-columns: 1fr;
    }
}
/* MONTHLY REPORT YEAR FILTER */
.monthly-filter-form {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin: 18px 0;
}
.monthly-filter-form label {
    color: #172554;
    font-weight: 600;
    font-size: 14px;
}
.monthly-filter-form select {
    padding: 11px 15px;
    border: 1px solid #5635a5;
    border-radius: 7px;
    background: #172554;
    color: #ffffff;
    font-size: 14px;
    cursor: pointer;
    min-width: 150px;
}
/* EXPORT MONTHLY REPORT BUTTON */
.report-actions {
    display: flex;
    justify-content: flex-end;
    margin: 15px 0;
}
.export-report-btn {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: #172554;
    color: #ffffff;
    padding: 12px 18px;
    border: 1px solid #8b5cf6;
    border-radius: 7px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: 0.3s ease;
}
.export-report-btn:hover {
    background: #5635a5;
    color: #ffffff;
}
/* MONTHLY PAYMENT ANALYTICS */
.monthly-analytics {
    background: #ffffff;
    padding: 25px;
    margin: 25px 0;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(15, 23, 42, 0.10);
}
.monthly-analytics h3 {
    color: #172554;
    margin-bottom: 25px;
}
.chart-item {
    margin-bottom: 22px;
}
.chart-label {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 9px;
    color: #172554;
    font-size: 14px;
}
.chart-label strong {
    color: #5635a5;
}
.chart-track {
    width: 100%;
    height: 13px;
    background: #e9e7f0;
    border-radius: 20px;
    overflow: hidden;
}
.chart-bar {
    height: 100%;
    background: linear-gradient(
        90deg,
        #5635a5,
        #8b5cf6
    );
    border-radius: 20px;
    transition: width 0.5s ease;
}
/* MONTHLY REVENUE COMPARISON */
.comparison-month {
    background: #f8f9fc;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
}
.comparison-month h4 {
    color: #172554;
    margin-bottom: 18px;
}
.comparison-item {
    margin-bottom: 16px;
}
.comparison-label {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    color: #172554;
    font-size: 13px;
    margin-bottom: 7px;
}
.comparison-label strong {
    color: #172554;
}
.comparison-bar {
    height: 100%;
    border-radius: 20px;
    transition: width 0.5s ease;
}
.billed-bar {
    background: #172554;
}
.paid-bar {
    background: #5635a5;
}
.balance-bar {
    background: #8b5cf6;
}
    </style>
</head>
<body>
<div class="container">
    <a href="../dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>
    <div class="header">
        <h2>Bill Payment Management</h2>
        <p>Manage patient bills and monitor payment balances.</p>
    </div>
    <div class="section">
    <h3>Record Patient Payment</h3>
    <form method="POST" action="">
        <div class="form-grid">
            <div class="form-group">
                <label>Select Invoice</label>
                <select name="bill_id" required>
                    <option value="">Select Invoice</option>
                    <?php foreach ($bills as $bill): ?>
                        <?php
                        $remaining = (float)$bill['balance'];
                        ?>
                        <?php if ($remaining > 0): ?>
                            <option value="<?php echo (int)$bill['bill_id']; ?>">
                                <?php echo htmlspecialchars(
                                    $bill['patient_name'] .
                                    ' - Bill #' . $bill['bill_id'] .
                                    ' - Balance: TSh ' .
                                    number_format($remaining, 2)
                                ); ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Amount Paid (TSh)</label>
                <input
                    type="number"
                    name="amount_paid"
                    min="0.01"
                    step="0.01"
                    placeholder="Enter amount paid"
                    required
                >
            </div>
            <div class="form-group">
                <label>Payment Method</label>
                <select name="payment_method" required>
                    <option value="">Select Payment Method</option>
                    <option value="Cash">Cash</option>
                    <option value="Mobile Money">Mobile Money</option>
                    <option value="Bank">Bank</option>
                </select>
            </div>
            <div class="form-group">
                <label>Payment Date</label>
                <input
                    type="date"
                    name="payment_date"
                    value="<?php echo date('Y-m-d'); ?>"
                    required
                >
            </div>
            <div class="form-group">
                <label>Reference Number (Optional)</label>
                <input
                    type="text"
                    name="reference_number"
                    placeholder="Enter transaction reference"
                >
            </div>
        </div>
        <button type="submit" name="record_payment">
            Record Payment
        </button>
    </form>
</div>
    <div class="section">
        <h3>Generate Patient Bill</h3>
        <?php if ($successMessage !== ""): ?>
    <div style="background:#d4edda; color:#155724; padding:12px; margin-bottom:15px; border-radius:6px;">
        <?php echo htmlspecialchars($successMessage); ?>
    </div>
<?php endif; ?>
<?php if ($errorMessage !== ""): ?>
    <div style="background:#f8d7da; color:#721c24; padding:12px; margin-bottom:15px; border-radius:6px;">
        <?php echo htmlspecialchars($errorMessage); ?>
    </div>
<?php endif; ?>
        <form method="POST" action="">
            <div class="form-grid">
                <div class="form-group">
                    <label>Patient Name</label>
                    <select name="patient_id" required>
                        <option value="">Select Patient</option>
                        <?php foreach ($patients as $patient): ?>
                            <option value="<?php echo (int)$patient['patient_id']; ?>">
                                <?php echo htmlspecialchars($patient['full_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Bill Date</label>
                    <input
                        type="date"
                        name="bill_date"
                        value="<?php echo date('Y-m-d'); ?>"
                        required
                    >
                </div>
                <div class="form-group">
                    <label>Total Amount (TSh)</label>
                    <input
                        type="number"
                        name="total_amount"
                        min="0.01"
                        step="0.01"
                        placeholder="Enter total amount"
                        required
                    >
                </div>
                <div class="form-group">
                    <label>Bill Description</label>
                    <textarea
                        name="bill_description"
                        rows="3"
                        placeholder="Enter bill description"
                        required
                    ></textarea>
                </div>
            </div>
            <button type="submit" name="generate_bill">
                Generate Bill
            </button>
        </form>
    </div>
    <div class="section">
        <!-- Billing Summary Dashboard -->
<div class="billing-summary">
    <div class="summary-card">
        <h4>Total Bills</h4>
        <p>
            <?php echo number_format($billingSummary['total_bills']); ?>
        </p>
    </div>
    <div class="summary-card">
        <h4>Total Billed</h4>
        <p>
            TSh <?php echo number_format($billingSummary['total_billed'], 2); ?>
        </p>
    </div>
    <div class="summary-card">
        <h4>Total Paid</h4>
        <p>
            TSh <?php echo number_format($billingSummary['total_paid'], 2); ?>
        </p>
    </div>
    <div class="summary-card">
        <h4>Outstanding Balance</h4>
        <p>
            TSh <?php echo number_format($billingSummary['outstanding_balance'], 2); ?>
        </p>
    </div>
</div>
        <h3>Patient Bills</h3>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Bill ID</th>
                        <th>Patient Name</th>
                        <th>Description</th>
                        <th>Total Amount (TSh)</th>
                        <th>Amount Paid (TSh)</th>
                        <th>Balance (TSh)</th>
                        <th>Bill Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($bills) > 0): ?>
                        <?php foreach ($bills as $bill): ?>
                            <?php
                            $balance = (float)
                            $bill['balance'];
                            ?>
                            <tr>
                                <td><?php echo (int)$bill['bill_id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($bill['patient_name']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($bill['description']); ?>
                                </td>
                                <td>
                                    <?php echo number_format($bill['amount'], 2); ?>
                                </td>
                                <td>
                                    <?php echo number_format($bill['paid_amount'], 2); ?>
                                </td>
                                <td>
                                    <?php echo number_format($bill['balance'], 2); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($bill['bill_date']); ?>
                                </td>
                                <td>
    <?php echo htmlspecialchars($bill['payment_status']); ?>
</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty">
                                No patient bills found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="section">
        <!-- MONTHLY BILLING REPORTS -->
<h3>Monthly Billing Reports</h3>
<!-- MONTHLY REPORT YEAR FILTER -->
<form method="GET" action="bill_payments.php" class="monthly-filter-form">
    <label for="report_year">Filter Reports by Year:</label>
    <select name="report_year" id="report_year"
            onchange="this.form.submit()">
        <option value="all"
            <?php echo ($selectedYear === 'all') ? 'selected' : ''; ?>>
            All Years
        </option>
        <?php foreach ($availableYears as $year): ?>
            <option value="<?php echo $year; ?>"
                <?php echo ((string)$selectedYear === (string)$year) ? 'selected' : ''; ?>>
                <?php echo $year; ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>
<div class="report-actions">
    <a href="export_monthly_report.php?report_year=<?php echo urlencode($selectedYear); ?>"
   class="export-report-btn">
        <i class="fas fa-file-csv"></i>
        Export Monthly Report
    </a>
</div>
<div class="payment-history-wrapper">
    <table class="payment-history-table">
        <thead>
            <tr>
                <th>Month</th>
                <th>Total Bills</th>
                <th>Total Billed (TSh)</th>
                <th>Total Paid (TSh)</th>
                <th>Outstanding (TSh)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($monthlyReports)): ?>
                <?php foreach ($monthlyReports as $report): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($report['report_month']); ?>
                        </td>
                        <td>
                            <?php echo number_format($report['total_bills']); ?>
                        </td>
                        <td>
                            <?php echo number_format($report['total_billed'], 2); ?>
                        </td>
                        <td>
                            <?php echo number_format($report['total_paid'], 2); ?>
                        </td>
                        <td>
                            <?php echo number_format($report['outstanding_balance'], 2); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;">
                        No monthly billing records available.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- MONTHLY PAYMENT ANALYTICS -->
<div class="monthly-analytics">
    <h3>Monthly Payment Analysis</h3>
    <?php if (!empty($monthlyReports)): ?>
        <?php foreach ($monthlyReports as $report): ?>
            <?php
            $paymentPercentage = ($maxMonthlyPaid > 0)
                ? ($report['total_paid'] / $maxMonthlyPaid) * 100
                : 0;
            ?>
            <div class="chart-item">
                <div class="chart-label">
                    <span>
                        <?php echo htmlspecialchars($report['report_month']); ?>
                    </span>
                    <strong>
                        TSh <?php echo number_format($report['total_paid'], 2); ?>
                    </strong>
                </div>
                <div class="chart-track">
                    <div class="chart-bar"
                         style="width: <?php echo $paymentPercentage; ?>%;">
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No payment records available for this year.</p>
    <?php endif; ?>
</div>
    <h3>Payment History</h3>
    <form method="GET" action="" style="
    display: flex;
    gap: 10px;
    margin: 20px 0;
    flex-wrap: wrap;
">
    <input
    type="text"
    name="payment_search"
    id="payment_search"
    placeholder="Search by Patient Name, Invoice Number or Payment ID..."
    value="<?php echo htmlspecialchars($paymentSearch, ENT_QUOTES, 'UTF-8'); ?>"
    autocomplete="off"
    style="
        flex: 1;
        min-width: 220px;
        padding: 12px;
        border: 1px solid #5635a5;
        border-radius: 6px;
        background: white;
        color: #333;
        cursor: text;
        pointer-events: auto;
        position: relative;
        z-index: 10;
    "
>
    <button type="submit" style="
        background: #5635a5;
        color: white;
        padding: 12px 22px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
    ">
        Search
    </button>
    <a href="bill_payments.php" style="
        background: #6c757d;
        color: white;
        padding: 12px 20px;
        border-radius: 6px;
        text-decoration: none;
    ">
        Clear
    </a>
</form>
    <div class="payment-history-wrapper">
        <table class="payment-history-table">
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Patient Name</th>
                    <th>Invoice Number</th>
                    <th>Amount Paid (TSh)</th>
                    <th>Payment Method</th>
                    <th>Payment Date</th>
                    <th>Reference Number</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($paymentHistory) > 0): ?>
                    <?php foreach ($paymentHistory as $payment): ?>
                        <tr>
                            <td><?php echo (int)$payment['payment_id']; ?></td>
                            <td><?php echo htmlspecialchars($payment['patient_name']); ?></td>
                            <td><?php echo htmlspecialchars($payment['invoice_number']); ?></td>
                            <td><?php echo number_format($payment['amount_paid'], 2); ?></td>
                            <td><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                            <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                            <td><?php echo htmlspecialchars($payment['reference_number'] ?? 'N/A'); ?></td>
                            <td>
    <a href="receipt.php?payment_id=<?php echo $payment['payment_id']; ?>"
       target="_blank"
       style="background:#5635a5; color:white; padding:8px 12px; text-decoration:none; border-radius:5px;">
        View / Print Receipt
    </a>
</td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty">
                            No payment history found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
                </div>
    </div>
</div>
</div>
</body>
</html>