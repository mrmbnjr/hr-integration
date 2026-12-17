<?php

$role = strtolower($_SESSION['role'] ?? '');

$isAdmin   = ($role === 'admin');
$isManager = ($role === 'manager');

?>

<!-- =========================================================
     RAM-YUM-WMS SHARED DASHBOARD
========================================================= -->

<section
    class="shared-dashboard"
    data-role="<?= htmlspecialchars($role) ?>"
>

<?php if ($isAdmin): ?>

    <!-- =====================================================
         ADMIN EXECUTIVE DASHBOARD
    ====================================================== -->

    <div class="executive-dashboard">

        <!-- =================================================
             EXECUTIVE KPI CARDS
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">
                <div>
                    <span class="dashboard-eyebrow">
                        WORKFORCE OVERVIEW
                    </span>

                    <h2>
                        Executive Workforce Metrics
                    </h2>

                    <p>
                        Organization-wide workforce, attendance,
                        scheduling, leave and overtime monitoring.
                    </p>
                </div>

                <div class="dashboard-refresh">
                    <i class="fa-solid fa-rotate"></i>
                    <span id="dashboardLastUpdated">
                        Updating...
                    </span>
                </div>
            </div>


            <div class="executive-kpi-grid">

                <!-- TOTAL HEADCOUNT -->

                <a href="employees.php" class="executive-kpi-card">

                    <div class="executive-kpi-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            TOTAL HEADCOUNT
                        </span>

                        <strong id="adminTotalEmployees">
                            0
                        </strong>

                        <small>
                            Active employees
                        </small>

                    </div>

                </a>


                <!-- PRESENT -->

                <a href="attendance.php" class="executive-kpi-card">

                    <div class="executive-kpi-icon">
                        <i class="fa-solid fa-user-check"></i>
                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            PRESENT TODAY
                        </span>

                        <strong id="adminPresentToday">
                            0
                        </strong>

                        <small>
                            Recorded attendance
                        </small>

                    </div>

                </a>


                <!-- ATTENDANCE RATE -->

                <a href="attendance.php" class="executive-kpi-card">

                    <div class="executive-kpi-icon">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            ATTENDANCE RATE
                        </span>

                        <strong id="adminAttendanceRate">
                            0%
                        </strong>

                        <small>
                            Today's workforce
                        </small>

                    </div>

                </a>


                <!-- LATE -->

                <a href="attendance.php" class="executive-kpi-card">

                    <div class="executive-kpi-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            LATE TODAY
                        </span>

                        <strong id="adminLateToday">
                            0
                        </strong>

                        <small>
                            Late attendance
                        </small>

                    </div>

                </a>


                <!-- OT -->

                <a href="timesheet.php" class="executive-kpi-card">

                    <div class="executive-kpi-icon">
                        <i class="fa-solid fa-business-time"></i>
                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            OT HOURS
                        </span>

                        <strong id="adminOTHours">
                            0.00
                        </strong>

                        <small>
                            Recorded overtime
                        </small>

                    </div>

                </a>


                <!-- PENDING LEAVE -->

                <a href="leave.php" class="executive-kpi-card">

                    <div class="executive-kpi-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            PENDING LEAVE
                        </span>

                        <strong id="adminPendingLeave">
                            0
                        </strong>

                        <small>
                            Requires review
                        </small>

                    </div>

                </a>

            </div>

        </section>


        <!-- =================================================
             BRANCH WORKFORCE
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        ORGANIZATION
                    </span>

                    <h2>
                        Workforce by Branch
                    </h2>

                    <p>
                        Current active employee distribution
                        across all branches.
                    </p>

                </div>

            </div>


            <div class="dashboard-chart-grid">

                <!-- BRANCH HEADCOUNT -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                HEADCOUNT
                            </span>

                            <h3>
                                Branch Distribution
                            </h3>

                        </div>

                        <i class="fa-solid fa-building"></i>

                    </div>

                    <div class="dashboard-chart-container medium-chart">

                        <canvas id="adminBranchHeadcountChart"></canvas>

                    </div>

                </div>


                <!-- POSITION DISTRIBUTION -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                WORKFORCE MIX
                            </span>

                            <h3>
                                Position Distribution
                            </h3>

                        </div>

                        <i class="fa-solid fa-user-group"></i>

                    </div>

                    <div class="dashboard-chart-container medium-chart">

                        <canvas id="adminPositionChart"></canvas>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             ATTENDANCE
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        TIMEKEEPING
                    </span>

                    <h2>
                        Attendance Performance
                    </h2>

                    <p>
                        Organization-wide attendance activity.
                    </p>

                </div>

            </div>


            <div class="dashboard-chart-grid">

                <!-- ATTENDANCE TREND -->

                <div class="dashboard-panel dashboard-panel-wide">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                TREND
                            </span>

                            <h3>
                                Attendance Trend
                            </h3>

                        </div>

                        <i class="fa-solid fa-chart-line"></i>

                    </div>

                    <div class="dashboard-chart-container large-chart">

                        <canvas id="adminAttendanceTrendChart"></canvas>

                    </div>

                </div>


                <!-- STATUS -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                TODAY
                            </span>

                            <h3>
                                Attendance Status
                            </h3>

                        </div>

                        <i class="fa-solid fa-circle-check"></i>

                    </div>

                    <div class="dashboard-chart-container medium-chart">

                        <canvas id="adminAttendanceStatusChart"></canvas>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             HOURS / OT
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        WORK HOURS
                    </span>

                    <h2>
                        Hours & Overtime
                    </h2>

                    <p>
                        Rendered working hours and overtime
                        recorded in attendance.
                    </p>

                </div>

            </div>


            <div class="dashboard-chart-grid">

                <div class="dashboard-panel dashboard-panel-wide">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                HOURS
                            </span>

                            <h3>
                                Rendered Hours Trend
                            </h3>

                        </div>

                        <i class="fa-solid fa-hourglass-half"></i>

                    </div>

                    <div class="dashboard-chart-container large-chart">

                        <canvas id="adminHoursTrendChart"></canvas>

                    </div>

                </div>


                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                OVERTIME
                            </span>

                            <h3>
                                OT by Branch
                            </h3>

                        </div>

                        <i class="fa-solid fa-business-time"></i>

                    </div>

                    <div class="dashboard-chart-container medium-chart">

                        <canvas id="adminOTBranchChart"></canvas>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             LEAVE + OB
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        EMPLOYEE ACTIVITY
                    </span>

                    <h2>
                        Leave & Official Business
                    </h2>

                    <p>
                        Monitor employee leave requests and
                        official business activity.
                    </p>

                </div>

            </div>


            <div class="dashboard-chart-grid">

                <!-- LEAVE -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                LEAVE
                            </span>

                            <h3>
                                Leave Requests
                            </h3>

                        </div>

                        <i class="fa-solid fa-calendar-check"></i>

                    </div>

                    <div class="dashboard-chart-container medium-chart">

                        <canvas id="adminLeaveChart"></canvas>

                    </div>

                </div>


                <!-- OB -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                OFFICIAL BUSINESS
                            </span>

                            <h3>
                                OB Reasons
                            </h3>

                        </div>

                        <i class="fa-solid fa-briefcase"></i>

                    </div>

                    <div class="dashboard-chart-container medium-chart">

                        <canvas id="adminOBChart"></canvas>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             SCHEDULE COVERAGE
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        SCHEDULING
                    </span>

                    <h2>
                        Schedule Coverage
                    </h2>

                    <p>
                        Compare scheduled employees with
                        recorded attendance.
                    </p>

                </div>

            </div>


            <div class="dashboard-stat-grid">

                <div class="dashboard-stat-card">

                    <span>
                        SCHEDULED TODAY
                    </span>

                    <strong id="adminScheduledToday">
                        0
                    </strong>

                    <small>
                        Employee schedules
                    </small>

                </div>


                <div class="dashboard-stat-card">

                    <span>
                        WITH ATTENDANCE
                    </span>

                    <strong id="adminAttendanceRecordsToday">
                        0
                    </strong>

                    <small>
                        Attendance records
                    </small>

                </div>


                <div class="dashboard-stat-card">

                    <span>
                        SCHEDULE GAPS
                    </span>

                    <strong id="adminScheduleGaps">
                        0
                    </strong>

                    <small>
                        Scheduled without attendance
                    </small>

                </div>


                <div class="dashboard-stat-card">

                    <span>
                        APPROVED LEAVE TODAY
                    </span>

                    <strong id="adminLeaveToday">
                        0
                    </strong>

                    <small>
                        Employees on leave
                    </small>

                </div>

            </div>

        </section>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        MONITORING
                    </span>

                    <h2>
                        Workforce Alerts
                    </h2>

                    <p>
                        Items requiring administrative attention.
                    </p>

                </div>

            </div>


            <div
                class="dashboard-alert-grid"
                id="adminDashboardAlerts"
            >

                <div class="dashboard-alert empty">

                    <i class="fa-solid fa-circle-check"></i>

                    <div>

                        <strong>
                            Loading alerts...
                        </strong>

                        <span>
                            Checking workforce activity.
                        </span>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             EMPLOYEE WORKFORCE TABLE
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        WORKFORCE
                    </span>

                    <h2>
                        Employee Workforce Overview
                    </h2>

                    <p>
                        Current active employees across the
                        organization.
                    </p>

                </div>

            </div>


            <div class="dashboard-panel">

                <div class="dashboard-table-wrapper">

                    <table class="dashboard-workforce-table">

                        <thead>

                            <tr>

                                <th>
                                    Employee
                                </th>

                                <th>
                                    Branch
                                </th>

                                <th>
                                    Position
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Attendance
                                </th>

                                <th>
                                    OT Hours
                                </th>

                            </tr>

                        </thead>

                        <tbody id="adminEmployeeTableBody">

                            <tr>

                                <td colspan="6" class="dashboard-table-loading">

                                    Loading workforce data...

                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>


        <!-- =================================================
             FUTURE ANALYTICS PLACEHOLDER
        ================================================== -->

        <section class="dashboard-section">

            <div class="future-dashboard-panel">

                <div class="future-dashboard-icon">

                    <i class="fa-solid fa-chart-column"></i>

                </div>

                <div>

                    <span>
                        FUTURE WORKFORCE ANALYTICS
                    </span>

                    <h3>
                        Historical HR Intelligence
                    </h3>

                    <p>
                        Turnover, employee movement history,
                        recruitment aging, hiring cost and
                        employee engagement metrics will be
                        connected after the required HR data
                        structures are added.
                    </p>

                </div>

            </div>

        </section>

    </div>


<?php elseif ($isManager): ?>

    <!-- =====================================================
         MANAGER BRANCH DASHBOARD
    ====================================================== -->

    <div class="executive-dashboard manager-branch-dashboard">


        <!-- =================================================
             BRANCH KPI
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        BRANCH WORKFORCE
                    </span>

                    <h2>
                        Branch Workforce Metrics
                    </h2>

                    <p>
                        Workforce activity for your assigned
                        branch only.
                    </p>

                </div>

                <div class="dashboard-refresh">

                    <i class="fa-solid fa-rotate"></i>

                    <span id="managerDashboardUpdated">
                        Updating...
                    </span>

                </div>

            </div>


            <div class="executive-kpi-grid">


                <!-- HEADCOUNT -->

                <a
                    href="employees.php"
                    class="executive-kpi-card"
                >

                    <div class="executive-kpi-icon">

                        <i class="fa-solid fa-users"></i>

                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            BRANCH HEADCOUNT
                        </span>

                        <strong id="managerTotalEmployees">
                            0
                        </strong>

                        <small>
                            Active employees
                        </small>

                    </div>

                </a>


                <!-- PRESENT -->

                <a
                    href="attendance.php"
                    class="executive-kpi-card"
                >

                    <div class="executive-kpi-icon">

                        <i class="fa-solid fa-user-check"></i>

                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            PRESENT TODAY
                        </span>

                        <strong id="managerPresentToday">
                            0
                        </strong>

                        <small>
                            Branch attendance
                        </small>

                    </div>

                </a>


                <!-- RATE -->

                <a
                    href="attendance.php"
                    class="executive-kpi-card"
                >

                    <div class="executive-kpi-icon">

                        <i class="fa-solid fa-chart-line"></i>

                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            ATTENDANCE RATE
                        </span>

                        <strong id="managerAttendanceRate">
                            0%
                        </strong>

                        <small>
                            Branch workforce
                        </small>

                    </div>

                </a>


                <!-- LATE -->

                <a
                    href="attendance.php"
                    class="executive-kpi-card"
                >

                    <div class="executive-kpi-icon">

                        <i class="fa-solid fa-clock"></i>

                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            LATE TODAY
                        </span>

                        <strong id="managerLateToday">
                            0
                        </strong>

                        <small>
                            Branch employees
                        </small>

                    </div>

                </a>


                <!-- OT -->

                <a
                    href="timesheet.php"
                    class="executive-kpi-card"
                >

                    <div class="executive-kpi-icon">

                        <i class="fa-solid fa-business-time"></i>

                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            OT HOURS
                        </span>

                        <strong id="managerOTHours">
                            0.00
                        </strong>

                        <small>
                            Branch overtime
                        </small>

                    </div>

                </a>


                <!-- LEAVE -->

                <a
                    href="leave.php"
                    class="executive-kpi-card"
                >

                    <div class="executive-kpi-icon">

                        <i class="fa-solid fa-calendar-check"></i>

                    </div>

                    <div class="executive-kpi-content">

                        <span>
                            PENDING LEAVE
                        </span>

                        <strong id="managerPendingLeave">
                            0
                        </strong>

                        <small>
                            Branch requests
                        </small>

                    </div>

                </a>


            </div>

        </section>


        <!-- =================================================
             POSITION / EMPLOYEE STATUS
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        BRANCH WORKFORCE
                    </span>

                    <h2>
                        Employee Distribution
                    </h2>

                    <p>
                        Current employee composition in your
                        assigned branch.
                    </p>

                </div>

            </div>


            <div class="dashboard-chart-grid">


                <!-- POSITION -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                WORKFORCE MIX
                            </span>

                            <h3>
                                Position Distribution
                            </h3>

                        </div>

                        <i class="fa-solid fa-users"></i>

                    </div>


                    <div class="dashboard-chart-container medium-chart">

                        <canvas
                            id="managerPositionChart"
                        ></canvas>

                    </div>

                </div>


                <!-- STATUS -->

                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                EMPLOYMENT STATUS
                            </span>

                            <h3>
                                Employee Status
                            </h3>

                        </div>

                        <i class="fa-solid fa-user-check"></i>

                    </div>


                    <div class="dashboard-chart-container medium-chart">

                        <canvas
                            id="managerStatusChart"
                        ></canvas>

                    </div>

                </div>


            </div>

        </section>


        <!-- =================================================
             ATTENDANCE
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        TIMEKEEPING
                    </span>

                    <h2>
                        Branch Attendance
                    </h2>

                    <p>
                        Attendance activity from employees
                        assigned to your branch.
                    </p>

                </div>

            </div>


            <div class="dashboard-chart-grid">


                <div class="dashboard-panel dashboard-panel-wide">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                TREND
                            </span>

                            <h3>
                                Attendance Trend
                            </h3>

                        </div>

                        <i class="fa-solid fa-chart-line"></i>

                    </div>


                    <div class="dashboard-chart-container large-chart">

                        <canvas
                            id="managerAttendanceTrendChart"
                        ></canvas>

                    </div>

                </div>


                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                TODAY
                            </span>

                            <h3>
                                Attendance Status
                            </h3>

                        </div>

                        <i class="fa-solid fa-circle-check"></i>

                    </div>


                    <div class="dashboard-chart-container medium-chart">

                        <canvas
                            id="managerAttendanceStatusChart"
                        ></canvas>

                    </div>

                </div>


            </div>

        </section>


        <!-- =================================================
             HOURS / OT
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        WORK HOURS
                    </span>

                    <h2>
                        Hours & Overtime
                    </h2>

                    <p>
                        Working hours and overtime recorded
                        for your branch.
                    </p>

                </div>

            </div>


            <div class="dashboard-chart-grid">


                <div class="dashboard-panel dashboard-panel-wide">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                HOURS
                            </span>

                            <h3>
                                Rendered Hours Trend
                            </h3>

                        </div>

                        <i class="fa-solid fa-hourglass-half"></i>

                    </div>


                    <div class="dashboard-chart-container large-chart">

                        <canvas
                            id="managerHoursTrendChart"
                        ></canvas>

                    </div>

                </div>


                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                OVERTIME
                            </span>

                            <h3>
                                OT by Employee
                            </h3>

                        </div>

                        <i class="fa-solid fa-business-time"></i>

                    </div>


                    <div class="dashboard-chart-container medium-chart">

                        <canvas
                            id="managerOTEmployeeChart"
                        ></canvas>

                    </div>

                </div>


            </div>

        </section>


        <!-- =================================================
             LEAVE / OB
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        EMPLOYEE ACTIVITY
                    </span>

                    <h2>
                        Leave & Official Business
                    </h2>

                    <p>
                        Activity from employees in your
                        assigned branch.
                    </p>

                </div>

            </div>


            <div class="dashboard-chart-grid">


                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                LEAVE
                            </span>

                            <h3>
                                Leave Requests
                            </h3>

                        </div>

                        <i class="fa-solid fa-calendar-check"></i>

                    </div>


                    <div class="dashboard-chart-container medium-chart">

                        <canvas
                            id="managerLeaveChart"
                        ></canvas>

                    </div>

                </div>


                <div class="dashboard-panel">

                    <div class="dashboard-panel-header">

                        <div>

                            <span class="dashboard-panel-label">
                                OFFICIAL BUSINESS
                            </span>

                            <h3>
                                OB Reasons
                            </h3>

                        </div>

                        <i class="fa-solid fa-briefcase"></i>

                    </div>


                    <div class="dashboard-chart-container medium-chart">

                        <canvas
                            id="managerOBChart"
                        ></canvas>

                    </div>

                </div>


            </div>

        </section>


        <!-- =================================================
             SCHEDULE COVERAGE
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        SCHEDULING
                    </span>

                    <h2>
                        Branch Schedule Coverage
                    </h2>

                    <p>
                        Schedule and attendance coverage for
                        your branch.
                    </p>

                </div>

            </div>


            <div class="dashboard-stat-grid">


                <div class="dashboard-stat-card">

                    <span>
                        SCHEDULED TODAY
                    </span>

                    <strong id="managerScheduledToday">
                        0
                    </strong>

                    <small>
                        Branch schedules
                    </small>

                </div>


                <div class="dashboard-stat-card">

                    <span>
                        ATTENDANCE RECORDS
                    </span>

                    <strong id="managerAttendanceRecords">
                        0
                    </strong>

                    <small>
                        Today's records
                    </small>

                </div>


                <div class="dashboard-stat-card">

                    <span>
                        SCHEDULE GAPS
                    </span>

                    <strong id="managerScheduleGaps">
                        0
                    </strong>

                    <small>
                        Missing attendance
                    </small>

                </div>


                <div class="dashboard-stat-card">

                    <span>
                        APPROVED LEAVE TODAY
                    </span>

                    <strong id="managerLeaveToday">
                        0
                    </strong>

                    <small>
                        Branch employees
                    </small>

                </div>


            </div>

        </section>


        <!-- =================================================
             ALERTS
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        MONITORING
                    </span>

                    <h2>
                        Branch Alerts
                    </h2>

                    <p>
                        Items requiring your attention.
                    </p>

                </div>

            </div>


            <div
                class="dashboard-alert-grid"
                id="managerDashboardAlerts"
            >

                <div class="dashboard-alert empty">

                    <i class="fa-solid fa-circle-check"></i>

                    <div>

                        <strong>
                            Loading alerts...
                        </strong>

                        <span>
                            Checking branch activity.
                        </span>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             EMPLOYEE TABLE
        ================================================== -->

        <section class="dashboard-section">

            <div class="dashboard-section-heading">

                <div>

                    <span class="dashboard-eyebrow">
                        BRANCH EMPLOYEES
                    </span>

                    <h2>
                        Employee Overview
                    </h2>

                    <p>
                        Employees assigned to your branch.
                    </p>

                </div>

            </div>


            <div class="dashboard-panel">

                <div class="dashboard-table-wrapper">

                    <table class="dashboard-workforce-table">

                        <thead>

                            <tr>

                                <th>
                                    Employee
                                </th>

                                <th>
                                    Position
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Attendance
                                </th>

                                <th>
                                    OT Hours
                                </th>

                            </tr>

                        </thead>


                        <tbody id="managerEmployeeTableBody">

                            <tr>

                                <td
                                    colspan="5"
                                    class="dashboard-table-loading"
                                >
                                    Loading branch employees...
                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </div>

<?php endif; ?>

</section>