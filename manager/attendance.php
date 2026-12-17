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
        RAM-YUM Manager Time & Attendance
    </title>


    <link
        rel="stylesheet"
        href="../assets/css/shared.css"
    >

    <link
        rel="stylesheet"
        href="../assets/css/shared/attendance.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

</head>


<body data-role="manager">


<div class="app">


    <?php include "../shared/sidebar.php"; ?>


    <main class="main-content">


        <?php include "../shared/header.php"; ?>


        <section
            class="page-content attendance-page"
            data-role="manager"
        >


            <!-- =================================================
                 HEADER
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

                        Monitor employees under
                        your assigned branch.

                    </p>


                </div>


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


                    <span
                        id="attendanceWeek"
                    >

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
                                    REMAKRS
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
                            id="attendanceTable"
                        >


                            <tr>

                                <td colspan="13">

                                    Loading attendance...

                                </td>

                            </tr>


                        </tbody>


                    </table>


                </div>


            </div>


        </section>


        <?php include "../shared/chatbot.php"; ?>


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