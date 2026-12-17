<?php

session_start();

if (
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'manager'
) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$branch_id = (int)($_SESSION['branch_id'] ?? 0);

if ($branch_id <= 0) {
    die("Manager branch is not configured.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Workforce Analytics | RAM-YUM WMS
    </title>

    <!-- MANAGER SYSTEM CSS -->
    <link
        rel="stylesheet"
        href="../assets/css/manager.css"
    >

    <link
        rel="stylesheet"
        href="../assets/css/shared.css"
    >

        <link rel="stylesheet" href="../assets/css/shared/workforce.css">

        <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >    

</head>

<body

data-role="manager"

data-api="../api/manager/workforce.php"

>


<!-- =========================================================
     SIDEBAR
========================================================= -->

<?php include "../shared/sidebar.php"; ?>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->

<div class="main-content">


    <!-- HEADER -->

    <?php include "../shared/header.php"; ?>


    <!-- =====================================================
         WORKFORCE PAGE
    ====================================================== -->

    <div class="page-container workforce-page">


        <!-- =================================================
             PAGE HEADER
        ================================================== -->

        <div class="page-header">

            <div>

                <span class="page-kicker">
                    WORKFORCE ANALYTICS
                </span>

                <h1>
                    Branch Workforce Intelligence
                </h1>

                <p>
                    Employee performance, attendance and recognition
                    for your assigned branch.
                </p>

            </div>


            <!-- AI BRAND -->

            <div class="ai-workforce-brand">

                <div class="ai-workforce-logo">

                    <i class="fa-solid fa-brain"></i>

                </div>

                <div>

                    <h3>
                        RAM-YUM AI Workforce
                    </h3>

                    <span>
                        Branch performance analysis
                    </span>

                </div>

            </div>

        </div>



        <!-- =================================================
     ANALYSIS PERIOD
================================================== -->

<div class="workforce-toolbar">


    <div class="workforce-period">


        <div>

            <label>
                Analysis Period
            </label>


            <div class="workforce-date-range">


                <!-- PREVIOUS MONTH -->

                <button
                    type="button"
                    class="workforce-period-btn"
                    id="workforcePreviousMonth"
                    title="Previous Month"
                >

                    <i class="fa-solid fa-chevron-left"></i>

                </button>


                <!-- START DATE -->

                <input
                    type="date"
                    id="workforceStartDate"
                    aria-label="Workforce analysis start date"
                >


                <span>
                    to
                </span>


                <!-- END DATE -->

                <input
                    type="date"
                    id="workforceEndDate"
                    aria-label="Workforce analysis end date"
                >


                <!-- NEXT MONTH -->

                <button
                    type="button"
                    class="workforce-period-btn"
                    id="workforceNextMonth"
                    title="Next Month"
                >

                    <i class="fa-solid fa-chevron-right"></i>

                </button>


            </div>


            <!-- CURRENT PERIOD LABEL -->

            <div
                class="workforce-period-label"
                id="workforcePeriodLabel"
            >

                Current Month

            </div>


        </div>


    </div>


    <!-- REFRESH -->

    <button
        type="button"
        class="workforce-refresh-btn"
        id="workforceRefreshBtn"
    >

        <i class="fa-solid fa-rotate"></i>

        Refresh Analytics

    </button>


</div>

        <!-- =================================================
             KPI CARDS
        ================================================== -->

        <div class="workforce-kpi-grid">


            <!-- TOTAL EMPLOYEES -->

            <div class="workforce-card">

                <div class="workforce-card-icon">

                    <i class="fa-solid fa-users"></i>

                </div>

                <div>

                    <span>
                        Branch Employees
                    </span>

                    <h2 id="workforceEmployees">
                        0
                    </h2>

                </div>

            </div>



            <!-- PRESENT -->

            <div class="workforce-card">

                <div class="workforce-card-icon">

                    <i class="fa-solid fa-user-check"></i>

                </div>

                <div>

                    <span>
                        Present Today
                    </span>

                    <h2 id="workforcePresent">
                        0
                    </h2>

                </div>

            </div>



            <!-- ATTENDANCE -->

            <div class="workforce-card">

                <div class="workforce-card-icon">

                    <i class="fa-solid fa-calendar-check"></i>

                </div>

                <div>

                    <span>
                        Attendance Rate
                    </span>

                    <h2 id="workforceAttendanceRate">
                        0%
                    </h2>

                </div>

            </div>



            <!-- PUNCTUALITY -->

            <div class="workforce-card">

                <div class="workforce-card-icon">

                    <i class="fa-solid fa-clock"></i>

                </div>

                <div>

                    <span>
                        Punctuality
                    </span>

                    <h2 id="workforcePunctuality">
                        0%
                    </h2>

                </div>

            </div>



            <!-- SCHEDULE ADHERENCE -->

            <div class="workforce-card">

                <div class="workforce-card-icon">

                    <i class="fa-solid fa-calendar-days"></i>

                </div>

                <div>

                    <span>
                        Schedule Adherence
                    </span>

                    <h2 id="workforceAdherence">
                        0%
                    </h2>

                </div>

            </div>



            <!-- PERFORMANCE -->

            <div class="workforce-card">

                <div class="workforce-card-icon">

                    <i class="fa-solid fa-chart-line"></i>

                </div>

                <div>

                    <span>
                        Average Performance
                    </span>

                    <h2 id="workforcePerformance">
                        0%
                    </h2>

                </div>

            </div>



            <!-- OVERTIME -->

            <div class="workforce-card">

                <div class="workforce-card-icon">

                    <i class="fa-solid fa-business-time"></i>

                </div>

                <div>

                    <span>
                        Overtime Hours
                    </span>

                    <h2 id="wfOvertime">
                        0
                    </h2>

                </div>

            </div>



            <!-- AWARD ELIGIBLE -->

            <div class="workforce-card">

                <div class="workforce-card-icon">

                    <i class="fa-solid fa-award"></i>

                </div>

                <div>

                    <span>
                        Award Eligible
                    </span>

                    <h2 id="wfAwardEligible">
                        0
                    </h2>

                </div>

            </div>

        </div>



        <!-- =================================================
             AI INSIGHTS
        ================================================== -->

        <section class="workforce-ai-panel">


            <div class="workforce-ai-header">

                <div class="workforce-ai-title">

                    <div class="workforce-ai-icon">

                        <i class="fa-solid fa-robot"></i>

                    </div>

                    <div>

                        <h2>
                            AI Workforce Insights
                        </h2>

                        <p>
                            Automated interpretation of your branch's
                            workforce metrics
                        </p>

                    </div>

                </div>


                <span class="ai-status">

                    <i class="fa-solid fa-circle"></i>

                    Live Analysis

                </span>

            </div>



            <div class="workforce-ai-content">


                <!-- PERFORMANCE -->

                <div class="ai-insight-box">

                    <div class="ai-insight-icon">

                        <i class="fa-solid fa-chart-simple"></i>

                    </div>

                    <div>

                        <h4>
                            Performance
                        </h4>
                        <p id="aiPerformanceInsight">
                            Analyzing performance data...
                        </p>

                    </div>

                </div>



                <!-- ATTENDANCE -->

                <div class="ai-insight-box">

                    <div class="ai-insight-icon">

                        <i class="fa-solid fa-user-check"></i>

                    </div>

                    <div>

                        <h4>
                            Attendance
                        </h4>

                        <p id="aiAttendanceInsight">
                            Analyzing attendance data...
                        </p>

                    </div>

                </div>



                <!-- PUNCTUALITY -->

                <div class="ai-insight-box">

                    <div class="ai-insight-icon">

                        <i class="fa-solid fa-clock"></i>

                    </div>

                    <div>

                        <h4>
                            Punctuality
                        </h4>

                        <p id="aiPunctualityInsight">
                            Analyzing punctuality data...
                        </p>

                    </div>

                </div>



                <!-- SCHEDULE -->

                <div class="ai-insight-box">

                    <div class="ai-insight-icon">

                        <i class="fa-solid fa-calendar-check"></i>

                    </div>

                    <div>

                        <h4>
                            Schedule Adherence
                        </h4>

                        <p id="aiScheduleInsight">
                            Analyzing schedule adherence...
                        </p>

                    </div>

                </div>

            </div>

        </section>



        <!-- =================================================
             CHARTS
        ================================================== -->

        <div class="workforce-chart-grid">


            <!-- ATTENDANCE TREND -->

            <div class="workforce-chart-card">

                <div class="chart-header">

                    <div>

                        <h3>
                            Attendance Trend
                        </h3>

                        <span>
                            Branch attendance percentage
                        </span>

                    </div>

                    <i class="fa-solid fa-chart-line"></i>

                </div>


                <div class="chart-container">

                    <canvas
                        id="attendanceChart"
                    ></canvas>

                </div>

            </div>



            <!-- PERFORMANCE DISTRIBUTION -->

            <div class="workforce-chart-card">

                <div class="chart-header">

                    <div>

                        <h3>
                            Performance Distribution
                        </h3>

                        <span>
                            Employees grouped by computed score
                        </span>

                    </div>

                    <i class="fa-solid fa-chart-pie"></i>

                </div>


                <div class="chart-container">

                    <canvas
                        id="performanceChart"
                    ></canvas>

                </div>

            </div>



            <!-- EMPLOYEE PERFORMANCE -->

            <div class="workforce-chart-card workforce-chart-wide">

                <div class="chart-header">

                    <div>

                        <h3>
                            Employee Performance
                        </h3>

                        <span>
                            Performance scores within your branch
                        </span>

                    </div>

                    <i class="fa-solid fa-ranking-star"></i>

                </div>


                <div class="chart-container">

                    <canvas
                        id="employeePerformanceChart"
                    ></canvas>

                </div>

            </div>



            <!-- EMPLOYEE STATUS -->

            <div class="workforce-chart-card">

                <div class="chart-header">

                    <div>

                        <h3>
                            Employee Status
                        </h3>

                        <span>
                            Current branch workforce status
                        </span>

                    </div>

                    <i class="fa-solid fa-users-viewfinder"></i>

                </div>


                <div class="chart-container">

                    <canvas
                        id="employeeStatusChart"
                    ></canvas>

                </div>

            </div>



            <!-- POSITION -->

            <div class="workforce-chart-card">

                <div class="chart-header">

                    <div>

                        <h3>
                            Position Distribution
                        </h3>

                        <span>
                            Branch employees by position
                        </span>

                    </div>

                    <i class="fa-solid fa-id-badge"></i>

                </div>


                <div class="chart-container">

                    <canvas
                        id="positionDistributionChart"
                    ></canvas>

                </div>

            </div>



            <!-- WORKING HOURS -->

            <div class="workforce-chart-card workforce-chart-wide">

                <div class="chart-header">

                    <div>

                        <h3>
                            Working Hours & Overtime
                        </h3>

                        <span>
                            Computed branch working hours and OT
                        </span>

                    </div>

                    <i class="fa-solid fa-business-time"></i>

                </div>


                <div class="chart-container">

                    <canvas
                        id="workingHoursChart"
                    ></canvas>

                </div>

            </div>

        </div>



        <!-- =================================================
             PERFORMANCE FORMULA
        ================================================== -->

        <section class="workforce-formula-panel">


            <div class="section-title">

                <div>

                    <h2>
                        Employee Performance Calculation
                    </h2>

                    <p>
                        Performance is calculated using measurable
                        attendance and workforce records.
                    </p>

                </div>

                <i class="fa-solid fa-calculator"></i>

            </div>



            <div class="performance-formula-grid">


                <div class="formula-item">

                    <strong>
                        Attendance
                    </strong>

                    <span>
                        30%
                    </span>

                    <small>
                        Scheduled attendance reliability
                    </small>

                </div>



                <div class="formula-item">

                    <strong>
                        Punctuality
                    </strong>

                    <span>
                        25%
                    </span>

                    <small>
                        On-time arrival rate
                    </small>

                </div>



                <div class="formula-item">

                    <strong>
                        Schedule Adherence
                    </strong>

                    <span>
                        20%
                    </span>

                    <small>
                        Completed scheduled shifts
                    </small>

                </div>



                <div class="formula-item">

                    <strong>
                        Working Hours
                    </strong>

                    <span>
                        15%
                    </span>

                    <small>
                        Actual versus expected hours
                    </small>

                </div>



                <div class="formula-item">

                    <strong>
                        OT Contribution
                    </strong>

                    <span>
                        10%
                    </span>

                    <small>
                        Computed overtime contribution
                    </small>

                </div>

            </div>

        </section>



        <!-- =================================================
             EMPLOYEE PERFORMANCE TABLE
        ================================================== -->

        <section class="workforce-table-section">


            <div class="section-title">

                <div>

                    <h2>
                        Employee Performance
                    </h2>

                    <p>
                        Performance metrics for employees in your branch
                    </p>

                </div>

                <i class="fa-solid fa-users"></i>

            </div>



            <div class="table-wrapper">

                <table class="workforce-table">

                    <thead>

                        <tr>

                            <th>
                                Employee
                            </th>

                            <th>
                                Position
                            </th>

                            <th>
                                Attendance
                            </th>

                            <th>
                                Punctuality
                            </th>

                            <th>
                                Schedule
                            </th>

                            <th>
                                Working Hours
                            </th>

                            <th>
                                OT Hours
                            </th>

                            <th>
                                Performance
                            </th>

                            <th>
                                Awards
                            </th>

                        </tr>

                    </thead>


                    <tbody id="workforcePerformanceBody">

                        <tr>

                            <td
                                colspan="9"
                                class="table-loading"
                            >

                                <i class="fa-solid fa-spinner fa-spin"></i>

                                Loading branch performance data...

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </section>



        <!-- =================================================
             AWARDS / REWARDS
        ================================================== -->

        <section class="workforce-table-section">


            <div class="section-title">

                <div>

                    <h2>
                        Employee Awards & Recognition
                    </h2>

                    <p>
                        Recognition based on measurable performance
                        within your branch
                    </p>

                </div>

                <i class="fa-solid fa-award"></i>

            </div>



            <!-- AWARD SUMMARY -->

            <div class="awards-grid">


                <div class="award-summary-card">

                    <span>
                        Award Eligible Employees
                    </span>

                    <strong id="awardEligibleCount">
                        0
                    </strong>

                </div>



                <div class="award-summary-card">

                    <span>
                        Total Awards
                    </span>

                    <strong id="workforceAwards">
                        0
                    </strong>

                </div>



                <div class="award-summary-card">

                    <span>
                        Average Performance
                    </span>

                    <strong id="awardAveragePerformance">
                        0%
                    </strong>

                </div>

            </div>



            <!-- AWARD TABLE -->

            <div class="table-wrapper">

                <table class="workforce-table">

                    <thead>

                        <tr>

                            <th>
                                Employee
                            </th>

                            <th>
                                Performance
                            </th>

                            <th>
                                Award
                            </th>

                            <th>
                                Basis
                            </th>

                        </tr>

                    </thead>


                    <tbody id="workforceAwardsBody">

                        <tr>

                            <td
                                colspan="4"
                                class="table-loading"
                            >

                                <i class="fa-solid fa-spinner fa-spin"></i>

                                Calculating employee awards...

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </section>



        <!-- =================================================
             MANAGER NOTE
        ================================================== -->

        <section class="workforce-note-panel">

            <i class="fa-solid fa-circle-info"></i>

            <div>

                <strong>
                    Branch Workforce Intelligence
                </strong>

                <p>

                    All employee performance calculations displayed
                    on this page are restricted to your assigned
                    branch. Performance is based on attendance,
                    schedules, working hours and overtime records
                    stored in RAM-YUM WMS.

                </p>

            </div>

        </section>


    </div>

</div>



<!-- =========================================================
     MANAGER WORKFORCE JAVASCRIPT
========================================================= -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="../assets/js/shared.js"></script>

<script src="../assets/js/workforce_manager.js"></script>
</body>

</html>