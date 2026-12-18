<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';
requireLogin();
$role = strtolower(trim($_SESSION['role'] ?? ''));
$userId = (int)($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? 'User';
date_default_timezone_set('Africa/Dar_es_Salaam');
$currentDate = date("l, d F Y");
$doctorName = null;
$todayPatients = 0;
$weekPatients = 0;
$monthPatients = 0;
$totalPatients = 0;
$showStatistics = in_array(
    $role,
    ['admin', 'receptionist'],
    true
);
try {
    // Get the logged-in doctor's name
    if ($role === 'doctor') {
        $doctorQuery = $pdo->prepare("
            SELECT full_name
            FROM doctors
            WHERE user_id = ?
            LIMIT 1
        ");
        $doctorQuery->execute([$userId]);
        $doctorName = $doctorQuery->fetchColumn();
    }
    // General statistics for authorized roles only
    if ($showStatistics) {
        $todayQuery = $pdo->query("
            SELECT COUNT(DISTINCT patient_id)
            FROM appointments
            WHERE appointment_date = CURDATE()
            AND status = 'Completed'
        ");
        $todayPatients = $todayQuery->fetchColumn();
        $weekQuery = $pdo->query("
            SELECT COUNT(DISTINCT patient_id)
            FROM appointments
            WHERE YEARWEEK(appointment_date, 1)
            = YEARWEEK(CURDATE(), 1)
            AND status = 'Completed'
        ");
        $weekPatients = $weekQuery->fetchColumn();
        $monthQuery = $pdo->query("
            SELECT COUNT(DISTINCT patient_id)
            FROM appointments
            WHERE YEAR(appointment_date) = YEAR(CURDATE())
            AND MONTH(appointment_date) = MONTH(CURDATE())
            AND status = 'Completed'
        ");
        $monthPatients = $monthQuery->fetchColumn();
        $totalQuery = $pdo->query("
            SELECT COUNT(*) FROM patients
        ");
        $totalPatients = $totalQuery->fetchColumn();
    }
} catch (PDOException $e) {
    $statsError = true;
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Hospital Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="dashboard-container">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">H</div>
            <div>
                <h2>Hospital MS</h2>
                <small>Management System</small>
            </div>
        </div>
        <div class="sidebar-user">
            <div class="user-avatar">A</div>
            <div>
                <strong>
                    <?= htmlspecialchars($_SESSION['username']) ?>
                </strong>
                <small><?= htmlspecialchars(ucfirst($role)) ?></small>
            </div>
        </div>
        <nav class="sidebar-menu">
            <p class="menu-heading">MAIN MENU</p>
            <a href="dashboard.php" class="menu-link active">
                <span>▦</span> Dashboard
            </a>
            <?php if (in_array($role, ['admin', 'receptionist', 'doctor', 'records_officer'], true)): ?>
            <a href="patients/patients.php" class="menu-link">
    <span>♙</span>
    Patient Management
</a>
<?php endif; ?>
<?php if ($role === 'receptionist'): ?>
    <a href="laboratory/patient_requests.php" class="menu-link">
        <span style="margin-right:10px;">🧪</span>
        Patient Laboratory Requests
    </a>
<?php endif; ?>
<?php if ($role === 'admin'): ?>
            <a href="doctors/doctors.php" class="menu-link">
    <span style="margin-right:10px;">🩺</span>
    Doctor Management
</a>
<?php endif; ?>
<?php if (in_array($role, ['admin', 'receptionist', 'doctor'], true)): ?>
            <a href="appointments/appointments.php" class="menu-link">
    <span style="margin-right:10px;">📅</span>
    Appointment Management
</a>
<?php endif; ?>
<?php if (in_array($role, ['admin', 'doctor', 'records_officer'], true)): ?>
<a href="medical_records/medical_records.php" class="menu-link">
    <span style="margin-right:10px;">📋</span>
    Medical Records
</a>
<?php endif; ?>
<?php if (in_array($role, ['admin', 'cashier'], true)): ?>
            <a href="bill_payments/bill_payments.php" class="menu-link">
    <span style="margin-right:10px;">💳</span>
    Billing Management
</a>
<?php endif; ?>
<?php if (in_array($role, ['admin', 'pharmacist', 'doctor'], true)): ?>
    <a href="pharmacy/index.php" class="menu-link">
        <span>💊</span>
        Pharmacy Management
    </a>
<?php endif; ?>
<?php if ($role === 'doctor'): ?>
    <a href="prescriptions/create_prescription.php" class="menu-link">
        <span style="margin-right:10px;">📋</span>
        Create Prescription
    </a>
<?php endif; ?>
<?php if ($role === 'pharmacist'): ?>
    <a href="pharmacy/prescriptions.php" class="menu-link">
        <span style="margin-right:10px;">💊</span>
        Patient Prescriptions
    </a>
<?php endif; ?>
<?php if ($role === 'doctor'): ?>
    <a href="laboratory/doctor_review_requests.php" class="menu-link">
        <span style="margin-right:10px;">🩺</span>
        Review Laboratory Requests
    </a>
<?php endif; ?>
<a href="laboratory/doctor_review_results.php" class="menu-link">
    <i class="fas fa-file-medical"></i>
    <span>Review Laboratory Results</span>
</a>
<?php if ($role === 'admin'): ?>
            <a href="users/users.php" class="menu-link">
    <i class="fas fa-user-cog"></i>
    <span>Account Management</span>
</a>
<?php endif; ?>
<?php if (in_array($role, ['admin', 'lab_technician'], true)): ?>
    <a href="laboratory/index.php" class="menu-link">
        <i class="fas fa-flask"></i>
        <span>Laboratory Dashboard</span>
    </a>
<?php endif; ?>
<?php if ($role === 'doctor'): ?>
    <a href="laboratory/create_request.php" class="menu-link">
        <span style="margin-right:10px;">🧪</span>
        Laboratory Requests
    </a>
<?php endif; ?>
<?php if (in_array($role, ['admin'], true)): ?>
    <a href="laboratory/manage_tests.php" class="menu-link">
        <span style="margin-right:10px;">🧪</span>
        <span>Manage Laboratory Tests</span>
    </a>
<?php endif; ?>
            <a href="logout.php" class="menu-link logout-link">
                <span>⇥</span> Logout
            </a>
        </nav>
        <div class="sidebar-footer">
            Hospital Management System
            <br>
            Version 1.0
        </div>
    </aside>
    <!-- MAIN CONTENT -->
      <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <main class="main-content">
        <!-- SYSTEM BRANDING -->
<div class="system-brand">
    <h1>HOSPITAL MANAGEMENT SYSTEM</h1>
    <p>Smart Healthcare Management & Administration</p>
    <div class="brand-line"></div>
</div>
        <header class="topbar">
            <button
                type="button"
                class="hamburger"
                id="menuToggle"
                aria-label="Toggle sidebar"
            >
                ☰
            </button>
            <div class="topbar-title">
                <h2> Dashboard</h2>
                <p>Hospital Management Overview</p>
            </div>
            <div class="topbar-date">
                <?= htmlspecialchars($currentDate) ?>
            </div>
        </header>
        <section class="dashboard-content">
            <div class="welcome-section">
                <h1>
    Welcome,
    <?= htmlspecialchars(
        $role === 'doctor'
            ? ($doctorName ?: $username)
            : ucfirst($role)
    ) ?>!
</h1>
                <p>
                    Here is an overview of your hospital activities.
                </p>
            </div>
            <?php if (isset($statsError)): ?>
                <div class="alert-error">
                    Unable to retrieve dashboard statistics.
                    Please check the database tables.
                </div>
            <?php endif; ?>
            <?php if ($showStatistics): ?>
            <!-- STATISTIC CARDS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">♙</div>
                    <p>Patients Today</p>
                    <h2><?= number_format((int)$todayPatients) ?></h2>
                    <small>Patients with completed appointments today</small>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">▦</div>
                    <p>Patients This Week</p>
                    <h2><?= number_format((int)$weekPatients) ?></h2>
                    <small>Patients with completed appointments this week</small>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">▣</div>
                    <p>Patients This Month</p>
                    <h2><?= number_format((int)$monthPatients) ?></h2>
                    <small>Patients with completed appointments this month</small>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">♧</div>
                    <p>Total Patients</p>
                    <h2><?= number_format((int)$totalPatients) ?></h2>
                    <small>All registered patients</small>
                </div>
            </div>
            <?php endif; ?>
            <!-- DASHBOARD INFORMATION -->
            <div class="dashboard-panel">
                <h2>System Overview</h2>
                <p>
                    Welcome to the Hospital Management System.
                    Use the navigation menu to manage hospital
                    activities and information.
                </p>
                <div class="system-status">
                    <span class="status-dot"></span>
                    System Dashboard Active
                </div>
            </div>
        </section>
    </main>
</div>
<!-- SIDEBAR TOGGLE JAVASCRIPT -->
<script>
   const menuToggle = document.getElementById("menuToggle");
const sidebar = document.getElementById("sidebar");
const overlay = document.getElementById("sidebarOverlay");
function openSidebar() {
    sidebar.classList.add("sidebar-open");
    overlay.classList.add("overlay-active");
}
function closeSidebar() {
    sidebar.classList.remove("sidebar-open");
    overlay.classList.remove("overlay-active");
}
menuToggle.addEventListener("click", function () {
    if (sidebar.classList.contains("sidebar-open")) {
        closeSidebar();
    } else {
        openSidebar();
    }
});
overlay.addEventListener("click", closeSidebar);
</script>
</body>
</html>