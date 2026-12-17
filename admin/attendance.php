<?php

session_start();

if (
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin'
) {

    header("Location: ../login.php");

    exit;
}

require_once "../config/database.php";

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
        RAM-YUM Time & Attendance
    </title>


    <link
        rel="stylesheet"
        href="../assets/css/shared.css"
    >

    <link
        rel="stylesheet"
        href="../assets/css/admin.css"
    >

    <link
        rel="stylesheet"
        href="../assets/css/shared/attendance.css?v=20261016-2"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

</head>


<body data-role="admin">


<div class="app">


    <?php include "../shared/sidebar.php"; ?>


    <main class="main-content">


        <?php include "../shared/header.php"; ?>


        <section
            class="page-content attendance-page"
            data-role="admin"
        >


            <!-- =================================================
                 PAGE HEADER
            ================================================== -->

            <div
                class="attendance-page-header"
            >


                <div
                    class="attendance-page-title"
                >


                    <span class="page-kicker">

                        TIME AND ATTENDANCE SYSTEM

                    </span>


                    <h1>

                        Attendance Monitoring

                    </h1>


                    <p>

                        Monitor employee attendance
                        across all RAM-YUM branches.

                    </p>


                </div>

                <button
                    type="button"
                    id="printAttendanceButton"
                    class="attendance-print-button"
                    title="Print filtered attendance"
                    aria-label="Print filtered attendance"
                >
                    <i class="fa-solid fa-print"></i>
                    <span>Print</span>
                </button>

                <!-- WEEKLY NAVIGATION -->

                <div
                    class="attendance-week-control"
                >


                    <button
                        id="previousAttendanceWeek"
                        type="button"
                        aria-label="Previous week"
                        title="Previous Week"
                    >

                        <i
                            class="fa-solid fa-chevron-left"
                        ></i>

                    </button>


                    <span id="attendanceWeek">

                        Loading Week...

                    </span>


                    <button
                        id="nextAttendanceWeek"
                        type="button"
                        aria-label="Next week"
                        title="Next Week"
                    >

                        <i
                            class="fa-solid fa-chevron-right"
                        ></i>

                    </button>


                </div>


            </div>


            <!-- =================================================
                 SEARCH
            ================================================== -->


<div class="attendance-toolbar">
    <div class="attendance-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input
            type="search"
            id="attendanceEmployeeSearch"
            placeholder="Search Employee ID or Employee Name..."
            autocomplete="off"
        >
    </div>

    <div class="attendance-filter-group">
        <input
            type="date"
            id="attendanceDateFilter"
            class="attendance-filter-control"
            aria-label="Filter by specific date"
            title="Filter by specific date"
        >

        <select
            id="attendancePositionFilter"
            class="attendance-filter-control"
            aria-label="Filter by position"
        >
            <option value="">All Positions</option>
        </select>

        <select
            id="attendanceBranchFilter"
            class="attendance-filter-control"
            aria-label="Filter by branch"
        >
            <option value="">All Branches</option>
        </select>
    </div>
</div>



            <!-- =================================================
                 TABLE
            ================================================== -->

            <div
                class="dashboard-panel attendance-panel"
            >


                <div
                    class="attendance-table-container"
                >


                    <table
                        class="attendance-table"
                    >


                        <thead>

                            <tr>


                                <th>
                                    DATE
                                </th>


                                <th>
                                    EMP ID
                                </th>


                                <th>
                                    EMPLOYEE NAME
                                </th>


                                <th>


                                    BRANCH


                                    <span
                                        class="attendance-branch-filter-wrap"
                                    >


                                        <button
                                            type="button"
                                            id="attendanceBranchFilterButton"
                                            class="attendance-branch-filter-button"
                                            title="Filter Branch"
                                            aria-label="Filter Branch"
                                        >

                                            <i
                                                class="fa-solid fa-filter"
                                            ></i>

                                        </button>


                                        <span
                                            id="attendanceBranchFilterMenu"
                                            class="attendance-branch-filter-menu"
                                        >


                                            <select
                                                id="attendanceBranchFilterPopup"
                                                aria-label="Branch filter"
                                            >

                                                <option value="">

                                                    All Branches

                                                </option>

                                            </select>


                                        </span>


                                    </span>


                                </th>


                                <th>
                                    TIME IN
                                </th>


                                <th>
                                    BREAK IN
                                </th>


                                <th>
                                    BREAK END
                                </th>


                                <th>
                                    TIME OUT
                                </th>


                                <th>
                                    TOTAL HRS
                                </th>


                                <th>
                                    OT HOURS
                                </th>

                                <th>
                                    REMARKS
                                </th>


                                <th>
                                    STATUS
                                </th>


                                <th>
                                    OB
                                </th>


                                <th>
                                    OB REASON
                                </th>


                            </tr>

                        </thead>


                        <tbody
                            id="attendanceBody"
                        >


                            <tr>

                                <td colspan="14">

                                    Loading attendance...

                                </td>

                            </tr>


                        </tbody>


                    </table>


                </div>


            </div>


        </section>


        <?php include "../shared/chatbot.php"; ?>

        <?php include "../shared/logout-modal.php"; ?>

        <?php include "../shared/footer.php"; ?>


    </main>


</div>


<script
    src="../assets/js/shared.js"
></script>


<script
    src="../assets/js/shared/attendance.js"
></script>


</body>

</html>