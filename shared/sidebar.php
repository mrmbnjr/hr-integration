<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$role = strtolower($_SESSION['role'] ?? '');

?>

<aside class="sidebar" id="sidebar">
    <!--=== SIDEBAR BRAND ===-->
    <div class="sidebar-brand">
        <img src="../assets/images/logo.png" class="sidebar-logo" alt="RAM-YUM Logo">
        <div class="sidebar-brand-text">
            <strong> RAM-YUM </strong>
            <span> KOREAN & JAPANESE STORE </span>
            <small> WORKFORCE MANAGEMENT SYSTEM </small>
        </div>
    </div>
    <!--=== SIDEBAR MENU ===-->
    <nav class="sidebar-nav">
        <?php if($role === "admin"): ?>
        <a href="../admin/dashboard.php" class="nav-item <?= $currentPage=="dashboard.php" ? "active" : "" ?>">
            <i class="fa-solid fa-chart-line"></i>
            <span> Dashboard </span>
        </a>
        <a href="../admin/attendance.php" class="nav-item <?= $currentPage=="attendance.php" ? "active" : "" ?>">
            <i class="fa-solid fa-clock"></i>
            <span> Time & Attendance System </span>
        </a>
        <a href="../admin/schedule.php" class="nav-item <?= $currentPage=="schedule.php" ? "active" : "" ?>">
            <i class="fa-solid fa-calendar-days"></i>
            <span> Shift & Schedule Management </span>
        </a>
        <a href="../admin/timesheet.php" class="nav-item <?= $currentPage=="timesheet.php" ? "active" : "" ?>">
            <i class="fa-solid fa-file-lines"></i>
            <span> Timesheet Management </span>
        </a>
        <a href="../admin/leave.php" class="nav-item <?= $currentPage=="leave.php" ? "active" : "" ?>">
            <i class="fa-solid fa-calendar-check"></i>
            <span> Leave Availments </span>
        </a>
        <a href="../admin/workforce.php" class="nav-item <?= $currentPage=="workforce.php" ? "active" : "" ?>">
            <i class="fa-solid fa-chart-column"></i>
            <span> Workforce Analytics </span>
        </a>
        <?php elseif($role === "manager"): ?>
        <a href="../manager/dashboard.php" class="nav-item <?= $currentPage=="dashboard.php" ? "active" : "" ?>">
            <i class="fa-solid fa-chart-line"></i>
            <span> Dashboard </span>
        </a>
        <a href="../manager/attendance.php" class="nav-item <?= $currentPage=="attendance.php" ? "active" : "" ?>">
            <i class="fa-solid fa-clock"></i>
            <span> Time & Attendance System </span>
        </a>
        <a href="../manager/schedule.php" class="nav-item <?= $currentPage=="schedule.php" ? "active" : "" ?>">
            <i class="fa-solid fa-calendar-days"></i>
            <span> Shift & Schedule Management </span>
        </a>
        <a href="../manager/biometric.php" class="nav-item <?= $currentPage=="biometric.php" ? "active" : "" ?>">
            <i class="fa-solid fa-fingerprint"></i>
            <span> Biometric Register </span>
        </a>
        <a href="../manager/timesheet.php" class="nav-item <?= $currentPage=="timesheet.php" ? "active" : "" ?>">
            <i class="fa-solid fa-file-lines"></i>
            <span> Timesheet Management </span>
        </a>
        <a href="../manager/workforce.php" class="nav-item <?= $currentPage=="workforce.php" ? "active" : "" ?>">
            <i class="fa-solid fa-chart-column"></i>
            <span> Workforce Analytics </span>
        </a>
        <?php elseif($role === "employee"): ?>
        <a href="../employee/portal.php" class="nav-item <?= $currentPage=="portal.php" ? "active" : "" ?>">
            <i class="fa-solid fa-house"></i>
            <span> Dashboard </span>
        </a>
        <a href="../employee/attendance.php" class="nav-item <?= $currentPage=="attendance.php" ? "active" : "" ?>">
            <i class="fa-solid fa-clock"></i>
            <span> Time & Attendance System </span>
        </a>
        <a href="../employee/schedule.php" class="nav-item <?= $currentPage=="schedule.php" ? "active" : "" ?>">
            <i class="fa-solid fa-calendar-days"></i>
            <span> Shift & Schedule Management </span>
        </a>
        <a href="../employee/timesheet.php" class="nav-item <?= $currentPage=="timesheet.php" ? "active" : "" ?>">
            <i class="fa-solid fa-file-lines"></i>
            <span> Timesheet Management </span>
        </a>
        <a href="../employee/leave.php" class="nav-item <?= $currentPage=="leave.php" ? "active" : "" ?>">
            <i class="fa-solid fa-calendar-check"></i>
            <span> Leave Request </span>
        </a>
        <a href="../employee/payroll.php" class="nav-item <?= $currentPage=="payroll.php" ? "active" : "" ?>">
            <i class="fa-solid fa-money-bill-wave"></i>
            <span> Payroll </span>
        </a>
        <?php endif; ?>
    </nav>
    <!--=== SIDEBAR BOTTOM ===-->
    <div class="sidebar-bottom">
        <button class="sidebar-action" id="sidebarToggle">
            <i class="fa-solid fa-bars"></i>
            <span> Collapse </span>
        </button>
    </div>
</aside>