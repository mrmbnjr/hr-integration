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

    header(
        "Location: ../index.php"
    );

    exit;

}


if(
    strtolower($_SESSION['role'] ?? '') !== 'employee'
){

    header(
        "Location: ../index.php"
    );

    exit;

}


require_once "../config/database.php";


/*
=====================================================
EMPLOYEE SESSION
=====================================================
*/

$employee_id =
    $_SESSION['employee_id']
    ?? null;


if(!$employee_id){

    die("Employee session not found.");

}


/*
=====================================================
GET WEEK
=====================================================
*/

$weekStart =
    $_GET['week']
    ??
    date(
        "Y-m-d",
        strtotime("monday this week")
    );


/*
=====================================================
VALIDATE WEEK DATE
=====================================================
*/

$weekDate =
    DateTime::createFromFormat(
        'Y-m-d',
        $weekStart
    );


if(
    !$weekDate ||
    $weekDate->format('Y-m-d') !== $weekStart
){

    $weekDate =
        new DateTime(
            date(
                "Y-m-d",
                strtotime("monday this week")
            )
        );

    $weekStart =
        $weekDate->format('Y-m-d');

}


/*
=====================================================
FORCE MONDAY AS WEEK START
=====================================================
*/

$weekDate->modify(
    'monday this week'
);


$weekStart =
    $weekDate->format('Y-m-d');


$weekEnd =
    $weekDate
    ->modify('+6 days')
    ->format('Y-m-d');


/*
=====================================================
PREVIOUS / NEXT WEEK
=====================================================
*/

$previousWeek =
    date(
        "Y-m-d",
        strtotime(
            $weekStart .
            " -7 days"
        )
    );


$nextWeek =
    date(
        "Y-m-d",
        strtotime(
            $weekStart .
            " +7 days"
        )
    );


/*
=====================================================
DISPLAY WEEK
=====================================================
*/

$displayWeekStart =
    date(
        "M d, Y",
        strtotime($weekStart)
    );


$displayWeekEnd =
    date(
        "M d, Y",
        strtotime($weekEnd)
    );


/*
=====================================================
TIME FORMATTER
=====================================================

Converts:

08:00:00
08:00

to:

8:00 AM

13:00:00

to:

1:00 PM

=====================================================
*/

function formatScheduleTime($time){

    if(
        $time === null ||
        trim((string)$time) === '' ||
        $time === '0000-00-00 00:00:00'
    ){

        return '-';

    }


    $timestamp =
        strtotime($time);


    if($timestamp === false){

        return '-';

    }


    return date(
        "g:i A",
        $timestamp
    );

}


/*
=====================================================
FORMAT BREAK
=====================================================

IMPORTANT:

Uses the EXACT values stored in:

schedules.break_start
schedules.break_end

No break calculation is performed.

=====================================================
*/

function formatBreakTime(
    $breakStart,
    $breakEnd
){

    $start =
        formatScheduleTime(
            $breakStart
        );


    $end =
        formatScheduleTime(
            $breakEnd
        );


    /*
    -------------------------------------------------
    If both are missing.
    -------------------------------------------------
    */

    if(
        $start === '-' &&
        $end === '-'
    ){

        return '-';

    }


    /*
    -------------------------------------------------
    If only break start exists.
    -------------------------------------------------
    */

    if(
        $start !== '-' &&
        $end === '-'
    ){

        return $start;

    }


    /*
    -------------------------------------------------
    If only break end exists.
    -------------------------------------------------
    */

    if(
        $start === '-' &&
        $end !== '-'
    ){

        return $end;

    }


    /*
    -------------------------------------------------
    Both exist.
    -------------------------------------------------
    */

    return
        $start .
        " - " .
        $end;

}


/*
=====================================================
GET SCHEDULE
=====================================================
*/

$stmt =
$stmt = $conn->prepare("

    SELECT

        s.schedule_id,
        s.schedule_date,
        s.day_name,
        s.shift_type,
        s.shift_type_id,
        s.start_time,
        s.end_time,
        s.break_start,
        s.break_end,
        s.schedule_status,
        s.notes,

        st.break_minutes

    FROM schedules s

    LEFT JOIN shift_types st
        ON st.shift_type_id = s.shift_type_id

    WHERE s.employee_id = ?

    AND s.schedule_date BETWEEN ? AND ?

    ORDER BY s.schedule_date ASC

");


if(!$stmt){

    die(
        "Unable to load schedule: " .
        htmlspecialchars(
            $conn->error
        )
    );

}


$stmt->bind_param(
    "sss",
    $employee_id,
    $weekStart,
    $weekEnd
);


$stmt->execute();


$result =
    $stmt->get_result();


$schedules = [];


while(
    $row = $result->fetch_assoc()
){

    /*
    =====================================================
    BREAK HANDLING
    =====================================================

    Priority:

    1. Existing break_start / break_end
    2. shift_types.break_minutes as fallback

    =====================================================
    */

    if(
        empty($row['break_start']) ||
        empty($row['break_end'])
    ){

        $breakMinutes =
            (int)($row['break_minutes'] ?? 0);

        if(
            $breakMinutes > 0 &&
            !empty($row['start_time']) &&
            !empty($row['end_time'])
        ){

            $start =
                new DateTime(
                    $row['start_time']
                );

            $end =
                new DateTime(
                    $row['end_time']
                );


            /*
            ---------------------------------------------
            Overnight shift
            Example:
            10:00 PM - 6:00 AM
            ---------------------------------------------
            */

            if($end <= $start){

                $end->modify('+1 day');

            }


            $totalMinutes =
                (
                    $end->getTimestamp()
                    -
                    $start->getTimestamp()
                )
                / 60;


            /*
            ---------------------------------------------
            Put the configured break in the middle
            of the actual shift.
            ---------------------------------------------
            */

            $beforeBreak =
                floor(
                    (
                        $totalMinutes
                        -
                        $breakMinutes
                    ) / 2
                );


            $breakStart =
                clone $start;


            $breakStart->modify(
                "+" .
                (int)$beforeBreak .
                " minutes"
            );


            $breakEnd =
                clone $breakStart;


            $breakEnd->modify(
                "+" .
                $breakMinutes .
                " minutes"
            );


            /*
            ---------------------------------------------
            ONLY FILL MISSING VALUES
            ---------------------------------------------
            */

            if(
                empty($row['break_start'])
            ){

                $row['break_start'] =
                    $breakStart->format(
                        'H:i:s'
                    );

            }


            if(
                empty($row['break_end'])
            ){

                $row['break_end'] =
                    $breakEnd->format(
                        'H:i:s'
                    );

            }

        }

    }


    $schedules[] =
        $row;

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
My Schedule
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
   CONTAINER
===================================================== */

.schedule-container{

    padding:20px;

}


/* =====================================================
   HEADER
===================================================== */

.schedule-header{

    display:flex;

    justify-content:space-between;

    align-items:center;

    margin-bottom:20px;

    position:relative;

}


.schedule-header h1{

    margin:0;

    font-size:24px;

}


.schedule-header p{

    margin:5px 0 0;

    color:#6b7280;

}


/* =====================================================
   WEEK NAVIGATION
===================================================== */

.schedule-navigation{

    position:absolute;

    left:50%;

    transform:translateX(-50%);

    display:flex;

    align-items:center;

    justify-content:center;

    gap:10px;

    white-space:nowrap;

}


/* Previous / Next */

.schedule-navigation a{

    display:flex;

    align-items:center;

    justify-content:center;

    gap:6px;

    padding:7px 10px;

    border-radius:8px;

    background:transparent;

    color:#6b7280;

    text-decoration:none;

    font-size:12px;

    font-weight:600;

    transition:
        background .2s ease,
        color .2s ease;

}


.schedule-navigation a:hover{

    background:#f3f4f6;

    color:#2563eb;

}


/* Center date */

.schedule-week-label{

    min-width:175px;

    display:flex;

    align-items:center;

    justify-content:center;

    gap:7px;

    font-size:14px;

    color:#1f2937;

}


.schedule-week-label i{

    color:#2563eb;

    font-size:14px;

}


/* =====================================================
   WEEK RANGE
===================================================== */

.schedule-week-range{

    display:none;

}


/* =====================================================
   SCHEDULE CARD
===================================================== */

.schedule-card{

    background:white;

    border:1px solid #e5e7eb;

    border-radius:15px;

    padding:20px;

    margin-bottom:15px;

}


/* =====================================================
   DATE
===================================================== */

.schedule-date{

    font-size:18px;

    font-weight:700;

    color:#111827;

}


/* =====================================================
   DETAILS
===================================================== */

.schedule-details{

    display:grid;

    grid-template-columns:
    repeat(4,1fr);

    gap:15px;

    margin-top:15px;

}


/* =====================================================
   BOX
===================================================== */

.schedule-box{

    background:#f9fafb;

    padding:15px;

    border-radius:12px;

}


.schedule-box label{

    display:block;

    color:#6b7280;

    font-size:12px;

}


.schedule-box strong{

    display:block;

    margin-top:5px;

    color:#111827;

    font-size:14px;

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
   EMPTY
===================================================== */

.empty{

    text-align:center;

    padding:40px;

    color:#9ca3af;

}


/* =====================================================
   NOTES
===================================================== */

.schedule-notes{

    margin-top:15px;

    padding-top:12px;

    border-top:1px solid #e5e7eb;

    color:#4b5563;

    font-size:13px;

}


/* =====================================================
   MOBILE
===================================================== */

@media(max-width:900px){

    .schedule-header{

        flex-direction:column;

        align-items:flex-start;

        gap:15px;

        padding-bottom:10px;

    }


    .schedule-navigation{

        position:static;

        transform:none;

        width:100%;

        justify-content:center;

    }


    .schedule-week-label{

        min-width:auto;

        flex:1;

    }


    .schedule-details{

        grid-template-columns:
        repeat(2,1fr);

    }

}


@media(max-width:600px){

    .schedule-navigation{

        gap:5px;

    }


    .schedule-navigation a{

        padding:7px 8px;

    }


    .schedule-navigation a span{

        display:none;

    }


    .schedule-week-label{

        font-size:13px;

    }


    .schedule-details{

        grid-template-columns:1fr;

    }

}


</style>


</head>


<body>


<?php include "../shared/sidebar.php"; ?>


<main class="main-content">


<?php include "../shared/header.php"; ?>


<div class="schedule-container">


<!-- =====================================================
     PAGE HEADER
===================================================== -->

<div class="schedule-header">


<div>

<h1>

<i class="fa-solid fa-calendar-days"></i>

My Schedule

</h1>


<p>

Weekly work schedule

</p>

</div>



<!-- =====================================================
     CENTERED WEEK NAVIGATION
===================================================== -->

<div class="schedule-navigation">


<a
href="?week=<?=htmlspecialchars($previousWeek)?>"
title="Previous Week"
>

<i class="fa-solid fa-chevron-left"></i>

<span>
Previous
</span>

</a>


<div class="schedule-week-label">

<i class="fa-regular fa-calendar"></i>

<strong>

<?=htmlspecialchars(
    $displayWeekStart
)?>

&nbsp;–&nbsp;

<?=htmlspecialchars(
    $displayWeekEnd
)?>

</strong>

</div>


<a
href="?week=<?=htmlspecialchars($nextWeek)?>"
title="Next Week"
>

<span>
Next
</span>

<i class="fa-solid fa-chevron-right"></i>

</a>


</div>


</div>



<!-- =====================================================
     SCHEDULE LIST
===================================================== -->

<?php if(empty($schedules)): ?>


<div class="schedule-card empty">

<i
class="fa-solid fa-calendar-xmark"
style="font-size:28px;"
></i>

<br><br>

No schedule available for this week.

</div>


<?php else: ?>


<?php foreach($schedules as $schedule): ?>


<div class="schedule-card">


<!-- =================================================
     DATE
================================================= -->

<div class="schedule-date">

<?=htmlspecialchars(
    $schedule['day_name'] ?? ''
)?>

&nbsp;–&nbsp;

<?=date(
    "M d, Y",
    strtotime(
        $schedule['schedule_date']
    )
)?>

</div>


<br>


<!-- =================================================
     STATUS
================================================= -->

<span class="status">

<?=htmlspecialchars(
    $schedule['schedule_status'] ?? '-'
)?>

</span>


<!-- =================================================
     DETAILS
================================================= -->

<div class="schedule-details">


<!-- SHIFT -->

<div class="schedule-box">

<label>

<i class="fa-solid fa-business-time"></i>

Shift

</label>

<strong>

<?=htmlspecialchars(
    $schedule['shift_type'] ?? '-'
)?>

</strong>

</div>



<!-- TIME IN -->

<div class="schedule-box">

<label>

<i class="fa-solid fa-right-to-bracket"></i>

Time In

</label>

<strong>

<?=formatScheduleTime(
    $schedule['start_time'] ?? null
)?>

</strong>

</div>



<!-- TIME OUT -->

<div class="schedule-box">

<label>

<i class="fa-solid fa-right-from-bracket"></i>

Time Out

</label>

<strong>

<?=formatScheduleTime(
    $schedule['end_time'] ?? null
)?>

</strong>

</div>



<!-- BREAK -->

<div class="schedule-box">

<label>

<i class="fa-solid fa-mug-hot"></i>

Break

</label>

<strong>

<?=formatBreakTime(
    $schedule['break_start'] ?? null,
    $schedule['break_end'] ?? null
)?>

</strong>

</div>


</div>



<!-- =================================================
     NOTES
================================================= -->

<?php if(
    !empty(
        $schedule['notes']
    )
): ?>

<div class="schedule-notes">

<i class="fa-solid fa-note-sticky"></i>

<?=htmlspecialchars(
    $schedule['notes']
)?>

</div>

<?php endif; ?>


</div>


<?php endforeach; ?>


<?php endif; ?>


</div>


<?php include "../shared/logout-modal.php"; ?>


<?php include "../shared/chatbot.php"; ?>


<?php include "../shared/footer.php"; ?>


</main>


<script
src="../assets/js/shared.js"
></script>


</body>

</html>