<?php
    session_start();
    if(
        !isset($_SESSION['authenticated']) ||
        strtolower($_SESSION['role'] ?? '') !== 'manager'
    ){
        header("Location: ../login.php");
        exit;
    }
    require_once "../config/database.php";
    $username = $_SESSION['username'] ?? "Manager";
    $role = strtolower($_SESSION['role'] ?? "manager");
    $branch_id = $_SESSION['branch_id'] ?? 0;
?>
<!DOCTYPE html>
    <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport"
            content="width=device-width, initial-scale=1.0">
            <title> RAM-YUM Manager Dashboard </title>
            <link rel="stylesheet" href="../assets/css/shared.css">
            <link rel="stylesheet" href="../assets/css/module.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        </head>
        <body>
            <div class="app">
                <?php include "../shared/sidebar.php"; ?>
                <div class="sidebar-overlay" id="sidebarOverlay"></div>
                <main class="main-content">
                    <?php include "../shared/header.php"; ?>
                    <section class="page-content" id="managerDashboard">
                        <!-- PAGE HEADER -->
                        <div class="page-heading">
                            <div>
                                <span class="page-kicker"> MANAGER PANEL </span>
                                <h1> Dashboard Overview </h1>
                                <p> Monitor your branch employees, attendance, schedules, timesheets, and workforce performance. </p>
                            </div>
                            <div class="page-heading-date">
                                <i class="fa-solid fa-calendar"></i>
                                <span id="dashboardDate"> Loading... </span>
                            </div>
                        </div>
                        <!-- SHARED DASHBOARD -->
                        <?php include "../shared/dashboard.php"; ?>
                    </section>
                    <?php include "../shared/logout-modal.php"; ?>
                    <?php include "../shared/chatbot.php"; ?>
                    <?php include "../shared/footer.php"; ?>
                </main>
            </div>
            <script src="../assets/js/shared.js"></script>
            <script src="../assets/js/dashboard.js"></script>
        </body>
    </html>