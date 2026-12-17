<?php

session_start();

/*
====================================================
EMPLOYEE AUTHENTICATION
====================================================
*/

if (
    !isset($_SESSION['authenticated']) ||
    !$_SESSION['authenticated']
) {

    header("Location: ../index.php");
    exit;

}


/*
====================================================
DATABASE
====================================================
*/

require_once "../config/database.php";


/*
====================================================
EMPLOYEE SESSION
====================================================
*/

$employee_id =
    $_SESSION['employee_id']
    ?? null;


if(!$employee_id){

    die("Employee session not found.");

}


/*
====================================================
HELPER FUNCTIONS
====================================================
*/

/*
----------------------------------------------------
FORMAT TIME TO 12-HOUR FORMAT
----------------------------------------------------
*/

function formatTime12Hour($time){

    if(
        empty($time) ||
        $time === '0000-00-00 00:00:00'
    ){

        return "--";

    }

    $timestamp = strtotime($time);

    if(!$timestamp){

        return "--";

    }

    return date("g:i A", $timestamp);

}


/*
====================================================
GET EMPLOYEE INFORMATION
====================================================
*/

$employee = null;


$stmt = $conn->prepare("

SELECT

    e.employee_id,
    e.employee_number,
    e.first_name,
    e.middle_name,
    e.last_name,
    e.status,
    e.hire_date,

    b.branch_name,

    p.position_name

FROM employees e

LEFT JOIN branches b
    ON e.branch_id = b.branch_id

LEFT JOIN positions p
    ON e.position_id = p.position_id

WHERE e.employee_id = ?

LIMIT 1

");


$stmt->bind_param(
    "s",
    $employee_id
);


$stmt->execute();


$result =
    $stmt->get_result();


$employee =
    $result->fetch_assoc();


$stmt->close();


if(!$employee){

    die("Employee record not found.");

}


/*
====================================================
TODAY SCHEDULE
====================================================
*/

$today =
    date("Y-m-d");


$schedule = null;


$stmt = $conn->prepare("

SELECT

    s.schedule_date,
    s.day_name,
    s.shift_type,
    s.start_time,
    s.end_time,
    s.break_start,
    s.break_end,
    s.schedule_status

FROM schedules s

WHERE s.employee_id = ?

AND s.schedule_date = ?

LIMIT 1

");


$stmt->bind_param(
    "ss",
    $employee_id,
    $today
);


$stmt->execute();


$schedule =
    $stmt->get_result()
    ->fetch_assoc();


$stmt->close();


/*
====================================================
TODAY ATTENDANCE
====================================================
*/

$attendance = null;


$stmt = $conn->prepare("

SELECT

    time_in,
    break_in,
    break_end,
    time_out,
    total_hours,
    status,
    ot_hours

FROM attendance

WHERE employee_id = ?

AND attendance_date = ?

LIMIT 1

");


$stmt->bind_param(
    "ss",
    $employee_id,
    $today
);


$stmt->execute();


$attendance =
    $stmt->get_result()
    ->fetch_assoc();


$stmt->close();


/*
====================================================
MONTHLY ATTENDANCE SUMMARY
====================================================
*/

$currentMonth =
    date("Y-m");


$summary = [

    "present" => 0,

    "late" => 0,

    "absent" => 0,

    "ot" => 0

];


$stmt = $conn->prepare("

SELECT

    SUM(status='Present') AS present,

    SUM(status='Late') AS late,

    SUM(status='Absent') AS absent,

    SUM(ot_hours) AS overtime

FROM attendance

WHERE employee_id = ?

AND DATE_FORMAT(
    attendance_date,
    '%Y-%m'
) = ?

");


$stmt->bind_param(
    "ss",
    $employee_id,
    $currentMonth
);


$stmt->execute();


$data =
    $stmt->get_result()
    ->fetch_assoc();


$stmt->close();


if($data){

    $summary['present'] =
        $data['present'] ?? 0;


    $summary['late'] =
        $data['late'] ?? 0;


    $summary['absent'] =
        $data['absent'] ?? 0;


    $summary['ot'] =
        $data['overtime'] ?? 0;

}


/*
====================================================
LATEST TIMESHEET
====================================================
*/

$timesheet = null;


$stmt = $conn->prepare("

SELECT

    week_start,
    week_end,
    regular_hours,
    overtime_hours,
    total_hours,
    status

FROM timesheets

WHERE employee_id = ?

ORDER BY week_start DESC

LIMIT 1

");


$stmt->bind_param(
    "s",
    $employee_id
);


$stmt->execute();


$timesheet =
    $stmt->get_result()
    ->fetch_assoc();


$stmt->close();


/*
====================================================
LEAVE REQUESTS
====================================================
*/

$leaveRequests = [];


$stmt = $conn->prepare("

SELECT

    start_date,
    end_date,
    number_of_days,
    status

FROM leave_requests

WHERE employee_id = ?

ORDER BY submitted_at DESC

LIMIT 5

");


$stmt->bind_param(
    "s",
    $employee_id
);


$stmt->execute();


$result =
    $stmt->get_result();


while(
    $row = $result->fetch_assoc()
){

    $leaveRequests[] = $row;

}


$stmt->close();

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
    Employee Portal
</title>


<link
    rel="stylesheet"
    href="../assets/css/shared.css"
>


<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>


<style>

/* =====================================================
   EMPLOYEE PORTAL DESIGN
   RAM-YUM-WMS STYLE
===================================================== */

.employee-container{

    padding:20px;

}


.employee-profile-card{

    background:
        var(--card-bg,#ffffff);

    border:
        1px solid
        var(--border-color,#e5e7eb);

    border-radius:16px;

    padding:22px;

    display:flex;

    justify-content:space-between;

    align-items:center;

    margin-bottom:20px;

    box-shadow:
        0 4px 15px rgba(0,0,0,.05);

}


.employee-profile-left{

    display:flex;

    align-items:center;

    gap:18px;

}


.employee-avatar{

    width:65px;

    height:65px;

    border-radius:50%;

    background:
        var(--primary-color,#2563eb);

    color:white;

    display:flex;

    align-items:center;

    justify-content:center;

    font-size:26px;

    font-weight:700;

}


.employee-profile-card h1{

    margin:0;

    font-size:22px;

    color:
        var(--text-color,#1f2937);

}


.employee-profile-card p{

    margin:5px 0;

    color:
        var(--text-secondary,#6b7280);

}


.employee-branch{

    font-size:13px;

    color:
        var(--text-secondary,#6b7280);

}


.employee-status span{

    background:#dcfce7;

    color:#166534;

    padding:8px 15px;

    border-radius:20px;

    font-size:13px;

    font-weight:600;

}


/* =====================================================
   KPI
===================================================== */

.employee-kpi-grid{

    display:grid;

    grid-template-columns:
        repeat(4,1fr);

    gap:18px;

    margin-bottom:20px;

}


.employee-kpi-card{

    background:white;

    border:
        1px solid
        var(--border-color,#e5e7eb);

    border-radius:14px;

    padding:18px;

    display:flex;

    gap:15px;

    align-items:center;

}


.employee-kpi-icon{

    width:45px;

    height:45px;

    border-radius:12px;

    background:
        var(--primary-light,#eff6ff);

    color:
        var(--primary-color,#2563eb);

    display:flex;

    align-items:center;

    justify-content:center;

}


.employee-kpi-card h4{

    margin:0;

    font-size:13px;

    color:#6b7280;

}


.employee-kpi-card strong{

    font-size:24px;

    color:#111827;

}


/* =====================================================
   GRID
===================================================== */

.employee-grid{

    display:grid;

    grid-template-columns:
        repeat(2,1fr);

    gap:20px;

    margin-bottom:20px;

}


.employee-section-card{

    background:white;

    border:
        1px solid
        var(--border-color,#e5e7eb);

    border-radius:16px;

    padding:20px;

    margin-bottom:20px;

}


.employee-section-header{

    border-bottom:
        1px solid #e5e7eb;

    margin-bottom:15px;

}


.employee-section-header h2{

    font-size:17px;

    margin:
        0 0 12px;

    color:#1f2937;

}


/* =====================================================
   SCHEDULE
===================================================== */

.schedule-display h3{

    margin:0;

    font-size:22px;

}


.schedule-display p{

    color:#6b7280;

}


.status-badge{

    display:inline-block;

    padding:6px 12px;

    border-radius:20px;

    background:#eff6ff;

    color:#2563eb;

    font-size:12px;

    font-weight:600;

}


.break-info{

    margin-top:15px;

    color:#6b7280;

}


/* =====================================================
   ATTENDANCE
===================================================== */

.attendance-grid{

    display:grid;

    grid-template-columns:
        repeat(4,1fr);

    gap:10px;

}


.attendance-grid div{

    background:#f9fafb;

    padding:12px;

    border-radius:10px;

}


.attendance-grid label{

    display:block;

    font-size:12px;

    color:#6b7280;

}


.attendance-grid strong{

    display:block;

    margin-top:5px;

}


.attendance-footer{

    display:flex;

    justify-content:space-between;

    margin-top:15px;

    color:#374151;

    font-size:14px;

}


/* =====================================================
   QUICK ACTION
===================================================== */

.quick-action-grid{

    display:grid;

    grid-template-columns:
        repeat(5,1fr);

    gap:15px;

}


.quick-action-grid a{

    text-decoration:none;

    color:#374151;

    background:#f9fafb;

    border:
        1px solid #e5e7eb;

    border-radius:14px;

    padding:18px;

    display:flex;

    flex-direction:column;

    align-items:center;

    gap:10px;

    transition:.2s;

}


.quick-action-grid a:hover{

    background:
        var(--primary-light,#eff6ff);

    color:
        var(--primary-color,#2563eb);

}


.quick-action-grid i{

    font-size:25px;

}


/* =====================================================
   TIMESHEET
===================================================== */

.timesheet-summary{

    display:grid;

    grid-template-columns:
        repeat(4,1fr);

    gap:15px;

}


.timesheet-summary div{

    background:#f9fafb;

    padding:15px;

    border-radius:12px;

}


.timesheet-summary label{

    display:block;

    color:#6b7280;

    font-size:12px;

}


.timesheet-summary strong{

    display:block;

    margin-top:5px;

}


/* =====================================================
   TABLE
===================================================== */

.table-wrapper{

    overflow-x:auto;

}


.employee-table{

    width:100%;

    border-collapse:collapse;

}


.employee-table th{

    text-align:left;

    padding:12px;

    background:#f9fafb;

    font-size:13px;

}


.employee-table td{

    padding:12px;

    border-bottom:
        1px solid #e5e7eb;

    font-size:14px;

}


.empty-state{

    text-align:center;

    padding:25px;

    color:#9ca3af;

}


/* =====================================================
   RESPONSIVE
===================================================== */

@media(max-width:1000px){

    .employee-kpi-grid{

        grid-template-columns:
            repeat(2,1fr);

    }


    .employee-grid{

        grid-template-columns:1fr;

    }


    .quick-action-grid{

        grid-template-columns:
            repeat(2,1fr);

    }

}


@media(max-width:600px){

    .employee-profile-card{

        flex-direction:column;

        align-items:flex-start;

    }


    .employee-kpi-grid{

        grid-template-columns:1fr;

    }


    .attendance-grid{

        grid-template-columns:
            1fr 1fr;

    }

}

</style>

</head>


<body data-role="employee">


<?php include "../shared/sidebar.php"; ?>


<main class="main-content">


<?php include "../shared/header.php"; ?>


<div class="employee-container">


<!-- =====================================================
     EMPLOYEE PROFILE HEADER
===================================================== -->

<div class="employee-profile-card">


    <div class="employee-profile-left">


        <div class="employee-avatar">

            <?= strtoupper(
                substr(
                    $employee['first_name'],
                    0,
                    1
                )
            ); ?>

        </div>


        <div>

            <h1>

                Welcome,

                <?= htmlspecialchars(
                    $employee['first_name']
                ); ?>

            </h1>


            <p>

                <?= htmlspecialchars(
                    $employee['employee_number']
                ); ?>

                •

                <?= htmlspecialchars(
                    $employee['position_name']
                    ?? 'Employee'
                ); ?>

            </p>


            <span class="employee-branch">

                <i
                    class="fa-solid fa-location-dot"
                ></i>

                <?= htmlspecialchars(
                    $employee['branch_name']
                    ?? 'No Branch'
                ); ?>

            </span>

        </div>


    </div>


    <div class="employee-status">

        <span>

            <?= htmlspecialchars(
                $employee['status']
            ); ?>

        </span>

    </div>


</div>


<!-- =====================================================
     KPI CARDS
===================================================== -->

<div class="employee-kpi-grid">


    <div class="employee-kpi-card">


        <div class="employee-kpi-icon">

            <i
                class="fa-solid fa-calendar-check"
            ></i>

        </div>


        <div>

            <h4>
                Present Days
            </h4>


            <strong>

                <?= $summary['present']; ?>

            </strong>

        </div>


    </div>



    <div class="employee-kpi-card">


        <div class="employee-kpi-icon">

            <i
                class="fa-solid fa-clock"
            ></i>

        </div>


        <div>

            <h4>
                Late Count
            </h4>


            <strong>

                <?= $summary['late']; ?>

            </strong>

        </div>


    </div>



    <div class="employee-kpi-card">


        <div class="employee-kpi-icon">

            <i
                class="fa-solid fa-triangle-exclamation"
            ></i>

        </div>


        <div>

            <h4>
                Absent
            </h4>


            <strong>

                <?= $summary['absent']; ?>

            </strong>

        </div>


    </div>



    <div class="employee-kpi-card">


        <div class="employee-kpi-icon">

            <i
                class="fa-solid fa-business-time"
            ></i>

        </div>


        <div>

            <h4>
                Overtime Hours
            </h4>


            <strong>

                <?= number_format(
                    $summary['ot'],
                    2
                ); ?>

                hrs

            </strong>

        </div>


    </div>


</div>


<!-- =====================================================
     TODAY WORK STATUS
===================================================== -->

<div class="employee-grid">


<!-- =====================================================
     TODAY'S SCHEDULE
===================================================== -->

<div class="employee-section-card">


    <div class="employee-section-header">

        <h2>

            <i
                class="fa-solid fa-calendar-day"
            ></i>

            Today's Schedule

        </h2>

    </div>


    <?php if($schedule): ?>


    <div class="schedule-display">


        <h3>

            <?= htmlspecialchars(
                $schedule['shift_type']
            ); ?>

            Shift

        </h3>


        <p>

            <?= formatTime12Hour(
                $schedule['start_time']
            ); ?>

            -

            <?= formatTime12Hour(
                $schedule['end_time']
            ); ?>

        </p>


        <div class="status-badge">

            <?= htmlspecialchars(
                $schedule['schedule_status']
            ); ?>

        </div>


        <!--
        =================================================
        EXACT BREAK FROM SCHEDULE TABLE
        =================================================

        No calculation is performed here.

        The dashboard displays exactly:
        schedules.break_start
        schedules.break_end
        -->

        <div class="break-info">

            <i
                class="fa-solid fa-mug-hot"
            ></i>

            Break:

            <?= formatTime12Hour(
                $schedule['break_start']
                ?? null
            ); ?>

            -

            <?= formatTime12Hour(
                $schedule['break_end']
                ?? null
            ); ?>

        </div>


    </div>


    <?php else: ?>


    <div class="empty-state">

        No schedule assigned today.

    </div>


    <?php endif; ?>


</div>


<!-- =====================================================
     ATTENDANCE TODAY
===================================================== -->

<div class="employee-section-card">


    <div class="employee-section-header">

        <h2>

            <i
                class="fa-solid fa-fingerprint"
            ></i>

            Attendance Today

        </h2>

    </div>


    <?php if($attendance): ?>


    <div class="attendance-grid">


        <div>

            <label>
                Time In
            </label>

            <strong>

                <?= !empty(
                    $attendance['time_in']
                )

                    ? formatTime12Hour(
                        $attendance['time_in']
                    )

                    : "--";
                ?>

            </strong>

        </div>


        <div>

            <label>
                Break Out
            </label>

            <strong>

                <?= !empty(
                    $attendance['break_in']
                )

                    ? formatTime12Hour(
                        $attendance['break_in']
                    )

                    : "--";
                ?>

            </strong>

        </div>


        <div>

            <label>
                Break In
            </label>

            <strong>

                <?= !empty(
                    $attendance['break_end']
                )

                    ? formatTime12Hour(
                        $attendance['break_end']
                    )

                    : "--";
                ?>

            </strong>

        </div>


        <div>

            <label>
                Time Out
            </label>

            <strong>

                <?= !empty(
                    $attendance['time_out']
                )

                    ? formatTime12Hour(
                        $attendance['time_out']
                    )

                    : "--";
                ?>

            </strong>

        </div>


    </div>


    <div class="attendance-footer">


        <span>

            Status:

            <?= htmlspecialchars(
                $attendance['status']
            ); ?>

        </span>


        <span>

            Hours:

            <?= number_format(
                $attendance['total_hours'],
                2
            ); ?>

        </span>


    </div>


    <?php else: ?>


    <div class="empty-state">

        No attendance record today.

    </div>


    <?php endif; ?>


</div>


</div>


<!-- =====================================================
     QUICK ACTIONS
===================================================== -->

<div class="employee-section-card">


    <div class="employee-section-header">

        <h2>

            <i
                class="fa-solid fa-bolt"
            ></i>

            Quick Actions

        </h2>

    </div>


    <div class="quick-action-grid">


        <a href="schedule.php">

            <i
                class="fa-solid fa-calendar-days"
            ></i>

            <span>
                My Schedule
            </span>

        </a>


        <a href="attendance.php">

            <i
                class="fa-solid fa-clock"
            ></i>

            <span>
                Attendance
            </span>

        </a>


        <a href="timesheet.php">

            <i
                class="fa-solid fa-file-lines"
            ></i>

            <span>
                Timesheet
            </span>

        </a>


        <a href="payroll.php">

            <i
                class="fa-solid fa-money-bill"
            ></i>

            <span>
                Payroll
            </span>

        </a>


        <a href="leave.php">

            <i
                class="fa-solid fa-calendar-check"
            ></i>

            <span>
                Leave Request
            </span>

        </a>


    </div>


</div>


<!-- =====================================================
     TIMESHEET SUMMARY
===================================================== -->

<div class="employee-section-card">


    <div class="employee-section-header">

        <h2>

            <i
                class="fa-solid fa-file-lines"
            ></i>

            Latest Timesheet

        </h2>

    </div>


    <?php if($timesheet): ?>


    <div class="timesheet-summary">


        <div>

            <label>
                Period
            </label>

            <strong>

                <?= htmlspecialchars(
                    $timesheet['week_start']
                ); ?>

                -

                <?= htmlspecialchars(
                    $timesheet['week_end']
                ); ?>

            </strong>

        </div>


        <div>

            <label>
                Regular Hours
            </label>

            <strong>

                <?= htmlspecialchars(
                    $timesheet['regular_hours']
                ); ?>

            </strong>

        </div>


        <div>

            <label>
                Overtime
            </label>

            <strong>

                <?= htmlspecialchars(
                    $timesheet['overtime_hours']
                ); ?>

            </strong>

        </div>


        <div>

            <label>
                Status
            </label>

            <strong>

                <?= htmlspecialchars(
                    $timesheet['status']
                ); ?>

            </strong>

        </div>


    </div>


    <?php else: ?>


    <div class="empty-state">

        No timesheet available.

    </div>


    <?php endif; ?>


</div>


<!-- =====================================================
     LEAVE REQUESTS
===================================================== -->

<div class="employee-section-card">


    <div class="employee-section-header">

        <h2>

            <i
                class="fa-solid fa-plane"
            ></i>

            Leave Requests

        </h2>

    </div>


    <div class="table-wrapper">


        <table class="employee-table">


            <thead>

                <tr>

                    <th>
                        Date
                    </th>

                    <th>
                        Days
                    </th>

                    <th>
                        Status
                    </th>

                </tr>

            </thead>


            <tbody>


                <?php
                foreach(
                    $leaveRequests
                    as $leave
                ):
                ?>

                <tr>


                    <td>

                        <?= htmlspecialchars(
                            $leave['start_date']
                        ); ?>

                        -

                        <?= htmlspecialchars(
                            $leave['end_date']
                        ); ?>

                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $leave['number_of_days']
                        ); ?>

                    </td>


                    <td>

                        <span
                            class="status-badge"
                        >

                            <?= htmlspecialchars(
                                $leave['status']
                            ); ?>

                        </span>

                    </td>


                </tr>


                <?php endforeach; ?>


                <?php
                if(
                    empty($leaveRequests)
                ):
                ?>

                <tr>

                    <td colspan="3">

                        <div class="empty-state">

                            No leave request found.

                        </div>

                    </td>

                </tr>

                <?php endif; ?>


            </tbody>


        </table>


    </div>


</div>


</div>


<?php
include "../shared/logout-modal.php";
?>


<?php
include "../shared/chatbot.php";
?>


<?php
include "../shared/footer.php";
?>


<script>

/* =====================================================
   EMPLOYEE PORTAL SCRIPT
===================================================== */


/*
----------------------------------------------------
LIVE CLOCK
----------------------------------------------------
*/

function updateClock(){

    const now =
        new Date();


    const time =
        now.toLocaleTimeString();


    const date =
        now.toLocaleDateString(
            "en-US",
            {
                weekday:"long",
                year:"numeric",
                month:"long",
                day:"numeric"
            }
        );


    const clock =
        document.getElementById(
            "currentTime"
        );


    const currentDate =
        document.getElementById(
            "currentDate"
        );


    if(clock){

        clock.textContent =
            time;

    }


    if(currentDate){

        currentDate.textContent =
            date;

    }

}


setInterval(
    updateClock,
    1000
);


updateClock();


/*
----------------------------------------------------
SIMPLE STATUS COLOR
----------------------------------------------------
*/

document
    .querySelectorAll(
        ".status-badge"
    )
    .forEach(
        function(item){

            let text =
                item.textContent
                .trim()
                .toLowerCase();


            if(
                text === "approved" ||
                text === "present"
            ){

                item.style.background =
                    "#dcfce7";

                item.style.color =
                    "#166534";

            }


            if(
                text === "pending"
            ){

                item.style.background =
                    "#fef9c3";

                item.style.color =
                    "#854d0e";

            }

        }
    );

</script>


<script
    src="../assets/js/shared.js"
></script>


</main>


</body>

</html>