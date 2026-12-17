<?php

$role = strtolower(
    (string)(
        $_SESSION['role'] ?? ''
    )
);

$isAdmin =
    $role === 'admin';

$isManager =
    $role === 'manager';

?>

<section
    class="shared-timesheet"
    data-role="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>"
    data-biometric="<?= $isManager ? 'true' : 'false' ?>"
>


    <!-- ==================================================
         PAGE HEADER
    ================================================== -->

    <div class="page-heading">

        <div>

            <span class="page-kicker">
                TIME &amp; ATTENDANCE SYSTEM
            </span>

            <h1>
                Timesheet Management
            </h1>

            <p>
                Monitor employee schedules, attendance logs,
                working hours, overtime, and performance.
            </p>

        </div>


        <div
            class="timesheet-actions"
            aria-label="Timesheet week navigation"
        >

            <button
                type="button"
                id="previousWeek"
                aria-label="Previous week"
            >
                <i class="fa-solid fa-chevron-left"></i>
            </button>


            <span id="timesheetWeek">
                Loading Week...
            </span>


            <button
                type="button"
                id="nextWeek"
                aria-label="Next week"
            >
                <i class="fa-solid fa-chevron-right"></i>
            </button>

        </div>

    </div>



    <!-- ==================================================
         MAIN EMPLOYEE TABLE
         ADMIN = VIEW ONLY
         MANAGER = VIEW + SCAN
    ================================================== -->

    <div class="timesheet-container">

        <div class="timesheet-header employee-list-header">

            <div class="employee-list-title">
                <i class="fa-solid fa-users"></i>
                <h2>Employee List</h2>
            </div>

            <div class="employee-list-tools">

                <div class="employee-search-control">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input
                        type="search"
                        id="timesheetEmployeeSearch"
                        placeholder="Search employee name or number..."
                        aria-label="Search employees by name or employee number"
                        autocomplete="off"
                    >
                </div>

                <select
                    id="timesheetPositionFilter"
                    class="employee-filter-select"
                    aria-label="Filter employees by position"
                >
                <option value="">All Positions</option>
            </select>

            <?php if ($isAdmin): ?>
                <select
                    id="timesheetBranchFilter"
                    class="employee-filter-select"
                    aria-label="Filter employees by branch"
                    >
                    <option value="">All Branches</option>
                </select>
            <?php endif; ?>
        </div>
        <div
            class="timesheet-status"
            id="timesheetModeLabel"
            >
            <?= $isAdmin
                ? 'View Only'
                : 'Branch Employee Monitoring'
            ?>
        </div>
    </div>

        <div class="timesheet-table-wrapper">

            <table
                class="timesheet-table employee-list-table"
            >

                <thead>

                    <tr>

                        <th>
                            Employee No
                        </th>

                        <th>
                            Employee Name
                        </th>

                        <th>
                            Position
                        </th>

                        <th>
                            Branch
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody id="employeeListBody">

                    <tr>

                        <td colspan="5">
                            Loading employees...
                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </div>



    <!-- ==================================================
         EMPLOYEE TIMESHEET MODAL
         THIS IS THE SECOND TABLE
    ================================================== -->

    <div
        class="timesheet-modal"
        id="employeeTimesheetModal"
        aria-hidden="true"
    >


        <div
            class="timesheet-modal-backdrop"
            data-close-timesheet-modal
        ></div>



        <div
            class="timesheet-modal-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="selectedEmployeeName"
        >


            <!-- MODAL HEADER -->

            <div class="timesheet-modal-header">


                <div>

                    <span class="modal-kicker">
                        EMPLOYEE TIMESHEET
                    </span>


                    <h2 id="selectedEmployeeName">
                        Employee Name
                    </h2>


                    <div class="profile-details">


                        <span>

                            <i class="fa-solid fa-id-card"></i>

                            <span id="selectedEmployeeID">
                                Employee ID
                            </span>

                        </span>



                        <span>

                            <i class="fa-solid fa-building"></i>

                            <span id="selectedEmployeeBranch">
                                Branch
                            </span>

                        </span>



                        <span>

                            <i class="fa-solid fa-clock"></i>

                            <span id="selectedEmployeeShift">
                                Week
                            </span>

                        </span>


                    </div>

                </div>



                <button
                    type="button"
                    class="timesheet-modal-close"
                    id="closeTimesheetModal"
                    aria-label="Close"
                >

                    <i class="fa-solid fa-xmark"></i>

                </button>


            </div>



            <!-- MODAL WEEK -->

            <div class="timesheet-modal-week">

                <i class="fa-regular fa-calendar"></i>

                <span id="modalTimesheetWeek">
                    Loading Week...
                </span>

            </div>



            <!-- SECOND TABLE -->

            <div
                class="timesheet-table-wrapper modal-table-wrapper"
            >

                <table
                    class="timesheet-table employee-detail-table"
                >

                    <thead>

                        <tr>

                            <th>
                                Date
                            </th>

                            <th>
                                Schedule
                            </th>

                            <th>
                                Time In
                            </th>

                            <th>
                                Break In
                            </th>

                            <th>
                                Break Out
                            </th>

                            <th>
                                Time Out
                            </th>

                            <th>
                                Total Hours
                            </th>

                            <th>
                                OT Hours
                            </th>

                        </tr>

                    </thead>



                    <tbody id="employeeTimesheetBody">

                        <tr>

                            <td colspan="8">
                                Select an employee to view the timesheet.
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>


        </div>

    </div>


</section>