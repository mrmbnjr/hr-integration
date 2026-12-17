<?php

session_start();

/*
=====================================================
AUTHENTICATION
=====================================================
*/

if(
    !isset($_SESSION['authenticated']) ||
    !$_SESSION['authenticated']
){
    header("Location: ../index.php");
    exit;
}

if(
    strtolower($_SESSION['role'] ?? '') !== 'employee'
){
    header("Location: ../index.php");
    exit;
}

require_once "../config/database.php";

/*
=====================================================
EMPLOYEE SESSION
=====================================================
*/

$employee_id =
$_SESSION['employee_id'] ?? null;

if(!$employee_id){
    die("Employee session not found.");
}

/*
=====================================================
SELECTED MONTH
=====================================================
*/

$selectedMonth =
    $_GET['month'] ?? date('Y-m');

$monthDate =
    DateTime::createFromFormat(
        'Y-m',
        $selectedMonth
    );

if(
    !$monthDate ||
    $monthDate->format('Y-m') !== $selectedMonth
){
    $monthDate =
        new DateTime(
            date('Y-m-01')
        );

    $selectedMonth =
        $monthDate->format('Y-m');
}

/*
=====================================================
MONTH NAVIGATION
=====================================================
*/

$previousMonth =
    (clone $monthDate)
        ->modify('-1 month')
        ->format('Y-m');

$nextMonth =
    (clone $monthDate)
        ->modify('+1 month')
        ->format('Y-m');

$monthStart =
    $monthDate->format('Y-m-01');

$monthEnd =
    (clone $monthDate)
        ->modify('last day of this month')
        ->format('Y-m-d');

$displayMonth =
    $monthDate->format('F Y');

/*
=====================================================
TIME FORMATTER
=====================================================
*/

function formatAttendanceTime($time){

    if(
        empty($time) ||
        $time === '0000-00-00 00:00:00'
    ){
        return '-';
    }

    $timestamp =
        strtotime($time);

    if(!$timestamp){
        return '-';
    }

    return date(
        "g:i A",
        $timestamp
    );
}

/*
=====================================================
TODAY ATTENDANCE
=====================================================
*/

$todayStmt =
$conn->prepare("
SELECT
    attendance_date,
    time_in,
    break_in,
    break_end,
    time_out,
    total_hours,
    status,
    ot_hours
FROM attendance
WHERE employee_id = ?
AND attendance_date = CURDATE()
LIMIT 1
");

$todayStmt->bind_param(
    "s",
    $employee_id
);

$todayStmt->execute();

$todayAttendance =
    $todayStmt
        ->get_result()
        ->fetch_assoc();

/*
=====================================================
MONTHLY ATTENDANCE HISTORY
=====================================================
*/

$historyStmt =
$conn->prepare("
SELECT
    attendance_date,
    time_in,
    break_in,
    break_end,
    time_out,
    total_hours,
    status,
    ot_hours
FROM attendance
WHERE employee_id = ?
AND attendance_date BETWEEN ? AND ?
ORDER BY attendance_date DESC
");

$historyStmt->bind_param(
    "sss",
    $employee_id,
    $monthStart,
    $monthEnd
);

$historyStmt->execute();

$historyResult =
    $historyStmt->get_result();

$attendance = [];

while(
    $row =
    $historyResult->fetch_assoc()
){
    $attendance[] =
        $row;
}

/*
=====================================================
MONTHLY SUMMARY
=====================================================
*/

$summaryStmt =
$conn->prepare("
SELECT
    SUM(status='Present') AS present_days,
    SUM(status='Late') AS late_days,
    SUM(status='Absent') AS absent_days,
    SUM(status='Leave') AS leave_days,
    SUM(total_hours) AS total_hours,
    SUM(ot_hours) AS total_ot
FROM attendance
WHERE employee_id = ?
AND attendance_date BETWEEN ? AND ?
");

$summaryStmt->bind_param(
    "sss",
    $employee_id,
    $monthStart,
    $monthEnd
);

$summaryStmt->execute();

$summary =
    $summaryStmt
        ->get_result()
        ->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Employee Attendance</title>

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
   ATTENDANCE CONTAINER
   ===================================================== */

.attendance-container{
    padding:20px;
}


/* =====================================================
   PAGE HEADER
   ===================================================== */

.attendance-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.attendance-header h1{
    margin:0;
    font-size:24px;
}

.attendance-header p{
    margin:5px 0 0;
    color:#6b7280;
}


/* =====================================================
   SUMMARY CARDS
   ===================================================== */

.attendance-grid{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:15px;
    margin-bottom:20px;
}

.attendance-card{
    background:white;
    border:1px solid #e5e7eb;
    border-radius:15px;
    padding:18px;
}

.attendance-card i{
    font-size:22px;
    color:#2563eb;
}

.attendance-card label{
    display:block;
    font-size:12px;
    color:#6b7280;
    margin-top:8px;
}

.attendance-card strong{
    font-size:22px;
}


/* =====================================================
   SECTION CARD
   ===================================================== */

.section-card{
    background:white;
    border:1px solid #e5e7eb;
    border-radius:15px;
    padding:20px;
    margin-bottom:20px;
}


/* =====================================================
   SECTION TITLE
   ===================================================== */

.section-title{
    font-size:18px;
    font-weight:700;
}


/* =====================================================
   TODAY ATTENDANCE
   ===================================================== */

.today-grid{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:15px;
    margin-top:15px;
}

.info-box{
    background:#f9fafb;
    padding:15px;
    border-radius:12px;
}

.info-box label{
    display:block;
    color:#6b7280;
    font-size:12px;
}

.info-box strong{
    display:block;
    margin-top:5px;
    font-size:15px;
}


/* =====================================================
   STATUS
   ===================================================== */

.status{
    display:inline-block;
    padding:6px 12px;
    border-radius:20px;
    background:#dcfce7;
    color:#166534;
    font-size:12px;
}


/* =====================================================
   ATTENDANCE HISTORY HEADER
   ===================================================== */

.attendance-history-header{
    position:relative;

    display:flex;
    align-items:center;

    min-height:58px;

    margin-bottom:15px;
}


/* =====================================================
   MONTH NAVIGATION
   ALWAYS EXACTLY CENTERED
   ===================================================== */

.history-month-navigation{

    position:absolute;

    left:50%;
    top:50%;

    transform:
        translate(-50%, -50%);

    display:flex;

    align-items:center;
    justify-content:center;

    gap:10px;

    white-space:nowrap;

    z-index:2;
}


.history-month-label{

    min-width:145px;

    display:flex;

    align-items:center;
    justify-content:center;

    gap:7px;

    font-size:14px;

    color:#1f2937;
}


.history-month-label i{

    color:#2563eb;

    font-size:14px;
}


.month-nav-btn{

    display:flex;

    align-items:center;
    justify-content:center;

    gap:6px;

    padding:7px 10px;

    border-radius:8px;

    text-decoration:none;

    color:#6b7280;

    font-size:12px;

    font-weight:600;

    transition:
        background .2s ease,
        color .2s ease;
}


.month-nav-btn:hover{

    background:#f3f4f6;

    color:#2563eb;
}


/* =====================================================
   DATE FILTER
   FAR RIGHT
   ===================================================== */

.attendance-date-filter{

    position:absolute;

    right:0;
    top:50%;

    transform:
        translateY(-50%);

    display:flex;

    align-items:center;

    gap:7px;

    height:38px;

    padding:0 8px 0 12px;

    border:1px solid #e5e7eb;

    border-radius:9px;

    background:#fff;

    z-index:3;
}


.attendance-date-filter > i{

    color:#2563eb;

    font-size:14px;
}


.attendance-date-filter input{

    border:0;

    outline:none;

    background:transparent;

    font-family:inherit;

    font-size:13px;

    color:#374151;

    cursor:pointer;
}


.attendance-date-filter input::-webkit-calendar-picker-indicator{

    cursor:pointer;
}


.attendance-date-filter button{

    border:0;

    background:transparent;

    color:#9ca3af;

    cursor:pointer;

    width:28px;

    height:28px;

    border-radius:6px;
}


.attendance-date-filter button:hover{

    background:#f3f4f6;

    color:#ef4444;
}


/* =====================================================
   TABLE
   ===================================================== */

.table-wrapper{
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
}

th{
    background:#f9fafb;
    padding:12px;
    text-align:left;
    font-size:13px;
    color:#374151;
}

td{
    padding:12px;
    border-bottom:1px solid #e5e7eb;
    font-size:13px;
}

.attendance-history-row{
    transition:
        background .15s ease,
        opacity .15s ease;
}


/* =====================================================
   EMPTY
   ===================================================== */

.empty{
    text-align:center;
    padding:30px;
    color:#9ca3af;
}


/* =====================================================
   RESPONSIVE
   ===================================================== */

@media(max-width:1100px){

    .attendance-history-header{

        min-height:110px;

    }

    .history-month-navigation{

        top:35px;

    }

    .attendance-date-filter{

        top:auto;

        bottom:0;

        transform:none;

    }

}


@media(max-width:900px){

    .attendance-grid{

        grid-template-columns:
            repeat(2,1fr);

    }

    .today-grid{

        grid-template-columns:
            repeat(2,1fr);

    }

}


@media(max-width:700px){

    .attendance-container{

        padding:15px;

    }


    .attendance-header h1{

        font-size:21px;

    }


    .attendance-history-header{

        display:flex;

        flex-direction:column;

        align-items:stretch;

        min-height:auto;

        gap:12px;

        padding-bottom:0;

    }


    /*
    ---------------------------------------------
    Mobile month navigation
    ---------------------------------------------
    */

    .history-month-navigation{

        position:static;

        transform:none;

        width:100%;

        order:1;

    }


    /*
    ---------------------------------------------
    Mobile date filter
    ---------------------------------------------
    */

    .attendance-date-filter{

        position:static;

        transform:none;

        width:100%;

        box-sizing:border-box;

        justify-content:flex-start;

        order:2;

    }


    .attendance-date-filter input{

        flex:1;

        width:100%;

    }


    .month-nav-btn span{

        display:none;

    }


    .history-month-label{

        min-width:auto;

        flex:1;

    }

}


@media(max-width:550px){

    .attendance-grid{

        grid-template-columns:1fr;

    }


    .today-grid{

        grid-template-columns:
            1fr 1fr;

    }


    .section-card{

        padding:15px;

    }


    th,
    td{

        padding:10px 8px;

        white-space:nowrap;

    }

}

</style>

</head>


<body>


<?php include "../shared/sidebar.php"; ?>


<main class="main-content">


<?php include "../shared/header.php"; ?>


<div class="attendance-container">


<!-- =================================================
     PAGE HEADER
     ================================================= -->

<div class="attendance-header">

    <div>

        <h1>

            <i class="fa-solid fa-clock"></i>

            Attendance

        </h1>

        <p>
            Attendance monitoring and history
        </p>

    </div>

</div>


<!-- =================================================
     SUMMARY
     ================================================= -->

<div class="attendance-grid">


    <div class="attendance-card">

        <i class="fa-solid fa-user-check"></i>

        <label>
            Present Days
        </label>

        <strong>

            <?=intval(
                $summary['present_days'] ?? 0
            )?>

        </strong>

    </div>


    <div class="attendance-card">

        <i class="fa-solid fa-clock"></i>

        <label>
            Late Days
        </label>

        <strong>

            <?=intval(
                $summary['late_days'] ?? 0
            )?>

        </strong>

    </div>


    <div class="attendance-card">

        <i class="fa-solid fa-calendar-xmark"></i>

        <label>
            Absent Days
        </label>

        <strong>

            <?=intval(
                $summary['absent_days'] ?? 0
            )?>

        </strong>

    </div>


    <div class="attendance-card">

        <i class="fa-solid fa-hourglass-half"></i>

        <label>
            Total Hours
        </label>

        <strong>

            <?=number_format(
                $summary['total_hours'] ?? 0,
                2
            )?>

        </strong>

    </div>


</div>


<!-- =================================================
     TODAY ATTENDANCE
     ================================================= -->

<div class="section-card">


    <div class="section-title">

        Today's Attendance

    </div>


    <?php if($todayAttendance): ?>


        <div class="today-grid">


            <div class="info-box">

                <label>
                    Time In
                </label>

                <strong>

                    <?=formatAttendanceTime(
                        $todayAttendance['time_in']
                    )?>

                </strong>

            </div>


            <div class="info-box">

                <label>
                    Break Out
                </label>

                <strong>

                    <?=formatAttendanceTime(
                        $todayAttendance['break_in']
                    )?>

                </strong>

            </div>


            <div class="info-box">

                <label>
                    Break In
                </label>

                <strong>

                    <?=formatAttendanceTime(
                        $todayAttendance['break_end']
                    )?>

                </strong>

            </div>


            <div class="info-box">

                <label>
                    Time Out
                </label>

                <strong>

                    <?=formatAttendanceTime(
                        $todayAttendance['time_out']
                    )?>

                </strong>

            </div>


        </div>


        <br>


        <span class="status">

            <?=htmlspecialchars(
                $todayAttendance['status'] ?? '-'
            )?>

        </span>


    <?php else: ?>


        <div class="empty">

            No attendance record today.

        </div>


    <?php endif; ?>


</div>


<!-- =================================================
     ATTENDANCE HISTORY
     ================================================= -->

<div class="section-card">


    <div class="attendance-history-header">


        <!-- TITLE -->

        <div class="section-title">

            <i class="fa-solid fa-clock-rotate-left"></i>

            Attendance History

        </div>


        <!-- =================================================
             CENTER MONTH NAVIGATION
             ================================================= -->

        <div class="history-month-navigation">


            <a
                href="?month=<?=htmlspecialchars(
                    $previousMonth
                )?>"
                class="month-nav-btn"
                title="Previous Month"
            >

                <i class="fa-solid fa-chevron-left"></i>

                <span>
                    Previous
                </span>

            </a>


            <div class="history-month-label">

                <i class="fa-regular fa-calendar"></i>

                <strong>

                    <?=htmlspecialchars(
                        $displayMonth
                    )?>

                </strong>

            </div>


            <a
                href="?month=<?=htmlspecialchars(
                    $nextMonth
                )?>"
                class="month-nav-btn"
                title="Next Month"
            >

                <span>
                    Next
                </span>

                <i class="fa-solid fa-chevron-right"></i>

            </a>


        </div>


        <!-- =================================================
             RIGHT DATE FILTER
             ================================================= -->

        <div class="attendance-date-filter">



            <input
                type="date"
                id="attendanceDateFilter"
                title="Filter attendance by date"
                min="<?=htmlspecialchars(
                    $monthStart
                )?>"
                max="<?=htmlspecialchars(
                    $monthEnd
                )?>"
            >


            <button
                type="button"
                id="clearAttendanceDate"
                title="Show entire month"
                aria-label="Clear date filter"
            >

                <i class="fa-solid fa-xmark"></i>

            </button>


        </div>


    </div>


    <!-- =================================================
         ATTENDANCE TABLE
         ================================================= -->

    <div class="table-wrapper">


        <table>


            <thead>

                <tr>

                    <th>
                        Date
                    </th>

                    <th>
                        Status
                    </th>

                    <th>
                        Time In
                    </th>

                    <th>
                        Time Out
                    </th>

                    <th>
                        Total Hours
                    </th>

                    <th>
                        OT
                    </th>

                </tr>

            </thead>


            <tbody>


                <?php if(empty($attendance)): ?>


                    <tr>

                        <td
                            colspan="6"
                            class="empty"
                        >

                            No attendance records found
                            for
                            <?=htmlspecialchars(
                                $displayMonth
                            )?>.

                        </td>

                    </tr>


                <?php else: ?>


                    <?php foreach(
                        $attendance
                        as $row
                    ): ?>


                        <tr
                            class="attendance-history-row"
                            data-date="<?=htmlspecialchars(
                                $row['attendance_date']
                            )?>"
                        >


                            <td>

                                <?=date(
                                    "M d, Y",
                                    strtotime(
                                        $row['attendance_date']
                                    )
                                )?>

                            </td>


                            <td>

                                <span class="status">

                                    <?=htmlspecialchars(
                                        $row['status'] ?? '-'
                                    )?>

                                </span>

                            </td>


                            <td>

                                <?=formatAttendanceTime(
                                    $row['time_in']
                                )?>

                            </td>


                            <td>

                                <?=formatAttendanceTime(
                                    $row['time_out']
                                )?>

                            </td>


                            <td>

                                <?=number_format(
                                    $row['total_hours'] ?? 0,
                                    2
                                )?>

                            </td>


                            <td>

                                <?=number_format(
                                    $row['ot_hours'] ?? 0,
                                    2
                                )?>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php endif; ?>


            </tbody>


        </table>


    </div>


</div>


</div>


<?php include "../shared/logout-modal.php"; ?>

<?php include "../shared/chatbot.php"; ?>

<?php include "../shared/footer.php"; ?>


</main>


<script src="../assets/js/shared.js"></script>


<script>

/* =====================================================
   ATTENDANCE DATE FILTER
   ===================================================== */

document.addEventListener(
    "DOMContentLoaded",
    function(){

        const dateFilter =
            document.getElementById(
                "attendanceDateFilter"
            );

        const clearButton =
            document.getElementById(
                "clearAttendanceDate"
            );

        const rows =
            document.querySelectorAll(
                ".attendance-history-row"
            );


        if(
            !dateFilter ||
            !clearButton
        ){
            return;
        }


        /*
        ================================================
        FILTER BY DATE
        ================================================
        */

        dateFilter.addEventListener(
            "change",
            function(){

                const selectedDate =
                    this.value;


                rows.forEach(
                    function(row){

                        const rowDate =
                            row.dataset.date;


                        if(
                            !selectedDate ||
                            rowDate === selectedDate
                        ){

                            row.style.display =
                                "";

                        }
                        else{

                            row.style.display =
                                "none";

                        }

                    }
                );

            }
        );


        /*
        ================================================
        CLEAR DATE FILTER
        ================================================
        */

        clearButton.addEventListener(
            "click",
            function(){

                dateFilter.value = "";


                rows.forEach(
                    function(row){

                        row.style.display =
                            "";

                    }
                );

            }
        );

    }
);

</script>


</body>

</html>