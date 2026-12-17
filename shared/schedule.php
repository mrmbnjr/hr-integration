<?php

$role = strtolower(
    $_SESSION['role'] ?? ''
);

$isAdmin =
    ($role === 'admin');

$isManager =
    ($role === 'manager');

?>


<section
    class="shared-schedule"
    data-role="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>"
>


<!-- ==================================================
HEADER
================================================== -->

<div class="schedule-page-header">

    <div>

        <span class="page-kicker">
            SHIFT &amp; SCHEDULING MANAGEMENT
        </span>

        <h1>
            Workforce Schedule Planner
        </h1>

        <p>
            AI generated employee scheduling and shift management.
        </p>

    </div>


    <!-- ==================================================
    WEEK CONTROL
    ================================================== -->

    <div class="schedule-week-control">

        <button
            id="previousScheduleWeek"
            type="button"
            aria-label="Previous week"
        >
            <i class="fa-solid fa-chevron-left"></i>
        </button>


        <span id="scheduleWeekLabel">
            Loading Week...
        </span>


        <button
            id="nextScheduleWeek"
            type="button"
            aria-label="Next week"
        >
            <i class="fa-solid fa-chevron-right"></i>
        </button>

    </div>

</div>


<!-- ==================================================
ADMIN TOOLBAR
================================================== -->

<div class="schedule-toolbar">


    <?php if ($isAdmin): ?>

        <!-- ==========================================
        BRANCH FILTER
        ========================================== -->

        <div class="branch-filter">

            <label for="scheduleBranchFilter">
                Branch
            </label>

            <select
                id="scheduleBranchFilter"
            >

                <option value="">
                    All Branch
                </option>

            </select>

        </div>


        <!-- ==========================================
        ADMIN ACTIONS
        ========================================== -->

        <div class="schedule-actions">

            <button
                id="generateScheduleBtn"
                class="ai-generate-btn"
                type="button"
            >

                <i class="fa-solid fa-wand-magic-sparkles"></i>

                GENERATE SCHEDULE

            </button>


            <button
                id="saveScheduleBtn"
                class="save-schedule-btn"
                type="button"
                style="display:none;"
            >

                <i class="fa-solid fa-floppy-disk"></i>

                SAVE SCHEDULE

            </button>

        </div>

    <?php endif; ?>


</div>


<!-- ==================================================
SHIFT FILTER
================================================== -->

<div class="shift-filter-container">


    <button
        class="shift-filter active"
        data-shift="all"
        type="button"
    >
        ALL
    </button>


    <button
        class="shift-filter"
        data-shift="AM"
        type="button"
    >
        AM
    </button>


    <button
        class="shift-filter"
        data-shift="NOON"
        type="button"
    >
        NOON
    </button>


    <button
        class="shift-filter"
        data-shift="PM"
        type="button"
    >
        PM
    </button>


</div>


<!-- ==================================================
MAIN SCHEDULE TABLE
================================================== -->

<div class="schedule-table-container">


    <table
        class="schedule-table"
    >


        <thead>

            <tr>


                <th class="employee-column">
                    EMPLOYEE
                </th>


                <th>
                    MON
                    <span id="header-mon">
                        --
                    </span>
                </th>


                <th>
                    TUE
                    <span id="header-tue">
                        --
                    </span>
                </th>


                <th>
                    WED
                    <span id="header-wed">
                        --
                    </span>
                </th>


                <th>
                    THU
                    <span id="header-thu">
                        --
                    </span>
                </th>


                <th>
                    FRI
                    <span id="header-fri">
                        --
                    </span>
                </th>


                <th>
                    SAT
                    <span id="header-sat">
                        --
                    </span>
                </th>


                <th>
                    SUN
                    <span id="header-sun">
                        --
                    </span>
                </th>


            </tr>

        </thead>


        <tbody
            id="scheduleTableBody"
        >

            <tr>

                <td colspan="8">
                    Loading schedule...
                </td>

            </tr>

        </tbody>


    </table>


</div>


<?php if ($isAdmin): ?>


<!-- ==================================================
ADMIN SHIFT SELECTOR
================================================== -->

<div
    class="schedule-popup-panel"
    id="shiftSelector"
    style="display:none;"
>


    <div class="selector-title">
        Select Shift
    </div>


    <button
        type="button"
        data-shift="AM"
    >
        AM
    </button>


    <button
        type="button"
        data-shift="NOON"
    >
        NOON
    </button>


    <button
        type="button"
        data-shift="PM"
    >
        PM
    </button>


</div>


<!-- ==================================================
ADMIN TIME SELECTOR
================================================== -->

<div
    class="schedule-popup-panel time-selector"
    id="timeSelector"
    style="display:none;"
>


    <div class="selector-title">
        Select Time
    </div>


    <button
        type="button"
        data-time-in="08:00"
        data-time-out="17:00"
    >
        08:00 AM - 05:00 PM
    </button>


    <button
        type="button"
        data-time-in="14:00"
        data-time-out="22:00"
    >
        02:00 PM - 10:00 PM
    </button>


    <button
        type="button"
        data-time-in="22:00"
        data-time-out="06:00"
    >
        10:00 PM - 06:00 AM
    </button>


    <button
        type="button"
        id="customTimeBtn"
    >
        Custom Time
    </button>


    <!-- ==============================================
    CUSTOM TIME
    =============================================== -->

    <div
        id="customTimeForm"
        style="display:none;"
    >


        <label for="customTimeIn">
            TIME IN
        </label>


        <input
            type="time"
            id="customTimeIn"
        >


        <label for="customTimeOut">
            TIME OUT
        </label>


        <input
            type="time"
            id="customTimeOut"
        >


        <button
            type="button"
            id="saveCustomTimeBtn"
        >
            SAVE
        </button>


    </div>


</div>


<?php endif; ?>


</section>