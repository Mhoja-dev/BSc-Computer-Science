<?php
require_once '../db_connect.php';
// Get available years
$yearsQuery = $pdo->query("
    SELECT DISTINCT YEAR(bill_date)
    FROM bills
    WHERE bill_date IS NOT NULL
");
$availableYears = $yearsQuery->fetchAll(PDO::FETCH_COLUMN);
// Get selected year
$selectedYear = $_GET['report_year'] ?? 'all';
// Validate selected year
if (
    $selectedYear !== 'all' &&
    (
        !ctype_digit((string)$selectedYear) ||
        !in_array((int)$selectedYear, $availableYears)
    )
) {
    $selectedYear = 'all';
}
// CSV download headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=monthly_billing_report.csv');
$output = fopen('php://output', 'w');
// Excel UTF-8 support
fwrite($output, "\xEF\xBB\xBF");
// CSV headings
fputcsv($output, [
    'Month',
    'Total Bills',
    'Total Billed (TSh)',
    'Total Paid (TSh)',
    'Outstanding Balance (TSh)'
]);
// Monthly report query
$reportQuery = $pdo->prepare("
    SELECT
        DATE_FORMAT(bill_date, '%M %Y') AS report_month,
        COUNT(*) AS total_bills,
        COALESCE(SUM(amount), 0) AS total_billed,
        COALESCE(SUM(paid_amount), 0) AS total_paid,
        COALESCE(SUM(balance), 0) AS outstanding_balance
    FROM bills
    WHERE (:all_years = 1 OR YEAR(bill_date) = :report_year)
    GROUP BY YEAR(bill_date), MONTH(bill_date)
    ORDER BY YEAR(bill_date) DESC, MONTH(bill_date) DESC
");
$reportQuery->execute([
    ':all_years' => ($selectedYear === 'all') ? 1 : 0,
    ':report_year' => ($selectedYear === 'all') ? 0 : (int)$selectedYear
]);
// Export records
while ($report = $reportQuery->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $report['report_month'],
        $report['total_bills'],
        $report['total_billed'],
        $report['total_paid'],
        $report['outstanding_balance']
    ]);
}
fclose($output);
exit;