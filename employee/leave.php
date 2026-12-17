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
MONTH CONTROL
=====================================================
*/

$selectedMonth =
$_GET['month'] ?? date("Y-m");



$calendarDate =
new DateTime(
    $selectedMonth . "-01"
);



$year =
$calendarDate->format("Y");


$month =
$calendarDate->format("m");




/*
=====================================================
LEAVE CREDIT RULE

3 LEAVE AVAILMENTS PER MONTH

COUNTS:
Pending
Approved

EXCLUDES:
Cancelled

=====================================================
*/


$usageStmt =
$conn->prepare("

SELECT COUNT(*) AS used

FROM leave_requests

WHERE employee_id = ?

AND MONTH(start_date)=?

AND YEAR(start_date)=?

AND status != 'Cancelled'

");



$usageStmt->bind_param(
    "sii",
    $employee_id,
    $month,
    $year
);



$usageStmt->execute();



$usage =
$usageStmt
->get_result()
->fetch_assoc();



$usedLeave =
intval(
    $usage['used'] ?? 0
);



$maximumLeave =
3;



$remainingLeave =
max(
    0,
    $maximumLeave - $usedLeave
);






/*
=====================================================
LOAD LEAVE TYPES
=====================================================
*/


$typeQuery =
$conn->query("

SELECT

leave_type_id,
leave_type_name

FROM leave_types

WHERE status='Active'

ORDER BY leave_type_name

");



$leaveTypes=[];



while(
    $row=$typeQuery->fetch_assoc()
){

    $leaveTypes[]=$row;

}






/*
=====================================================
CALENDAR EXISTING REQUESTS
=====================================================
*/


$calendarStmt =
$conn->prepare("

SELECT

start_date,
end_date,
status

FROM leave_requests


WHERE employee_id=?

AND YEAR(start_date)=?

AND MONTH(start_date)=?

AND status!='Cancelled'


");



$calendarStmt->bind_param(
    "sii",
    $employee_id,
    $year,
    $month
);



$calendarStmt->execute();



$calendarResult =
$calendarStmt
->get_result();



$existingLeaves=[];



while(
    $row=$calendarResult->fetch_assoc()
){

    $existingLeaves[]=$row;

}





/*
=====================================================
SUBMIT LEAVE REQUEST
=====================================================
*/


$errorMessage="";



if(
    $_SERVER['REQUEST_METHOD']=="POST"
){




    if(
        $remainingLeave <= 0
    ){

        $errorMessage =
        "You already consumed your 3 leave availments for this month.";

    }

    else{


        $leaveType =
        $_POST['leave_type_id'] ?? null;



        $startDate =
        $_POST['start_date'] ?? null;



        $endDate =
        $_POST['end_date'] ?? null;



        if(
            !$leaveType ||
            !$startDate ||
            !$endDate
        ){

            $errorMessage =
            "Please complete the leave request.";

        }

        else{


            $start =
            new DateTime($startDate);



            $end =
            new DateTime($endDate);



            $days =
            $start->diff($end)->days + 1;




            $insert =
            $conn->prepare("

            INSERT INTO leave_requests

            (

            employee_id,
            leave_type_id,
            start_date,
            end_date,
            number_of_days,
            status

            )

            VALUES

            (?,?,?,?,?,'Pending')


            ");




            $insert->bind_param(

                "sissd",

                $employee_id,

                $leaveType,

                $startDate,

                $endDate,

                $days

            );




            if(
                $insert->execute()
            ){

                header(
                    "Location: leave.php"
                );

                exit;

            }

            else{

                $errorMessage =
                "Unable to submit leave request.";

            }


        }


    }



}







/*
=====================================================
LEAVE HISTORY
=====================================================
*/


$historyStmt =
$conn->prepare("


SELECT


lt.leave_type_name,


lr.start_date,

lr.end_date,

lr.number_of_days,

lr.status,

lr.submitted_at


FROM leave_requests lr


INNER JOIN leave_types lt

ON lr.leave_type_id =
lt.leave_type_id



WHERE lr.employee_id=?


ORDER BY lr.submitted_at DESC



");



$historyStmt->bind_param(
    "s",
    $employee_id
);



$historyStmt->execute();



$historyResult =
$historyStmt
->get_result();



$leaveHistory=[];



while(
    $row=$historyResult->fetch_assoc()
){

    $leaveHistory[]=$row;

}



?>
<!DOCTYPE html>

<html lang="en">


<head>

<meta charset="UTF-8">


<meta name="viewport" content="width=device-width, initial-scale=1.0">


<title>
Employee Leave
</title>


<link rel="stylesheet" href="../assets/css/shared.css">


<link
rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>



<style>


/* =====================================================
   CONTAINER
===================================================== */


.leave-container{

    padding:20px;

}





/* =====================================================
   HEADER
===================================================== */


.leave-header{

    margin-bottom:25px;

}



.leave-header h1{

    margin:0;

    font-size:24px;

    font-weight:700;

    color:#111827;

}



.leave-header h1 i{

    color:#2563eb;

}



.leave-header p{

    margin-top:8px;

    color:#6b7280;

}







/* =====================================================
   ALERT
===================================================== */


.leave-alert{

    background:#fee2e2;

    color:#991b1b;

    border-radius:12px;

    padding:14px;

    margin-bottom:20px;

}







/* =====================================================
   CREDIT CARD
===================================================== */


.credit-card{

    background:white;

    border:1px solid #e5e7eb;

    border-radius:16px;

    padding:22px;

    margin-bottom:25px;

    box-shadow:
    0 4px 12px rgba(0,0,0,.04);

}



.credit-title{

    font-weight:700;

    color:#374151;

}



.credit-subtitle{

    font-size:13px;

    color:#6b7280;

    margin-top:5px;

}



.credit-dots{

    display:flex;

    gap:12px;

    margin:18px 0;

}



.credit-dot{

    width:26px;

    height:26px;

    border-radius:50%;

    background:#e5e7eb;

}



.credit-dot.used{

    background:#2563eb;

}








/* =====================================================
   MAIN AREA
===================================================== */


.leave-area{

    display:flex;

    justify-content:center;

    gap:20px;

    transition:.3s ease;

}



.leave-area.selected{

    justify-content:space-between;

    align-items:flex-start;

}







/* =====================================================
   CALENDAR
===================================================== */


.calendar-card{

    background:white;

    border:1px solid #e5e7eb;

    border-radius:16px;

    padding:25px;

    width:520px;

    box-shadow:

    0 4px 12px rgba(0,0,0,.04);

}



.calendar-header{

    display:flex;

    justify-content:space-between;

    align-items:center;

    margin-bottom:20px;

}



.calendar-header button{

    width:38px;

    height:38px;

    border:none;

    border-radius:50%;

    background:#f3f4f6;

    cursor:pointer;

}



.calendar-header button:hover{

    background:#eff6ff;

    color:#2563eb;

}



.calendar-title{

    font-size:18px;

    font-weight:700;

}





.weekdays,
.days{

    display:grid;

    grid-template-columns:
    repeat(7,1fr);

    gap:12px;

}



.weekdays div{

    text-align:center;

    font-size:12px;

    font-weight:600;

    color:#6b7280;

}





.calendar-day{


    width:42px;

    height:42px;

    border-radius:50%;

    margin:auto;

    border:2px solid transparent;

    background:white;

    cursor:pointer;

    font-weight:600;

    transition:.2s;

}



.calendar-day:hover{

    background:#eff6ff;

}



.calendar-day.available{

    border-color:#2563eb;

}



.calendar-day.pending{

    border-color:#f59e0b;

}



.calendar-day.approved{

    border-color:#10b981;

}



.calendar-day.selected{

    background:#2563eb;

    color:white;

    border-color:#2563eb;

}









/* =====================================================
   FORM CARD
===================================================== */


.leave-form-card{


    display:none;

    background:white;

    border:1px solid #e5e7eb;

    border-radius:16px;

    padding:25px;

    flex:1;

    max-width:400px;

    box-shadow:

    0 4px 12px rgba(0,0,0,.04);

}



.leave-area.selected 
.leave-form-card{

    display:block;

    animation:

    slide .25s ease;

}





@keyframes slide{

from{

opacity:0;

transform:translateX(20px);

}

to{

opacity:1;

transform:translateX(0);

}

}






/* =====================================================
   FORM HEADER
===================================================== */


.form-header,
.details-header{


    display:flex;

    align-items:center;

    gap:12px;

    border-bottom:

    1px solid #e5e7eb;

    padding-bottom:15px;

    margin-bottom:20px;

}



.form-header i,
.details-header i{


    width:40px;

    height:40px;

    display:flex;

    align-items:center;

    justify-content:center;

    border-radius:12px;

    background:#eff6ff;

    color:#2563eb;

}





.form-header h3,
.details-header h3{

    margin:0;

    font-size:18px;

}







/* =====================================================
   INPUT
===================================================== */


.form-group{

    margin-bottom:18px;

}



.form-group label{

    display:block;

    margin-bottom:7px;

    font-size:13px;

    font-weight:600;

    color:#374151;

}



.form-group input,
.form-group select{


    width:100%;

    height:42px;

    border-radius:10px;

    border:1px solid #d1d5db;

    background:#f9fafb;

    padding:0 12px;

}



.form-group input:focus,
.form-group select:focus{

    outline:none;

    border-color:#2563eb;

    background:white;

}







.days-box{

    display:flex;

    justify-content:space-between;

    background:#eff6ff;

    padding:15px;

    border-radius:12px;

    margin-bottom:18px;

}



.days-box strong{

    color:#2563eb;

}






.submit-btn{


    width:100%;

    height:45px;

    border:none;

    border-radius:12px;

    background:#2563eb;

    color:white;

    font-weight:600;

    cursor:pointer;

}



.submit-btn:hover{

    background:#1d4ed8;

}





.submit-btn:disabled{

    background:#9ca3af;

}






/* =====================================================
   LEAVE DETAILS
===================================================== */


.leave-details-card{


    background:white;

    border:1px solid #e5e7eb;

    border-radius:16px;

    padding:25px;

    box-shadow:

    0 4px 12px rgba(0,0,0,.04);


}



.detail-row{

    display:flex;

    justify-content:space-between;

    padding:12px 0;

    border-bottom:1px solid #f3f4f6;

}



.detail-row span{

    color:#6b7280;

}





.status{


    padding:6px 12px;

    border-radius:20px;

    font-size:12px;

    font-weight:600;

}



.status.Pending{

    background:#fef3c7;

    color:#92400e;

}



.status.Approved{

    background:#d1fae5;

    color:#065f46;

}



.status.Rejected{

    background:#fee2e2;

    color:#991b1b;

}






/* =====================================================
   HISTORY
===================================================== */


.history-card{


    background:white;

    border:1px solid #e5e7eb;

    border-radius:16px;

    padding:22px;

    margin-top:25px;

}



.history-title{

    font-size:18px;

    font-weight:700;

    margin-bottom:15px;

}



table{

    width:100%;

    border-collapse:collapse;

}



th{

    background:#f9fafb;

    padding:12px;

    text-align:left;

}



td{

    padding:12px;

    border-bottom:1px solid #e5e7eb;

}





.empty{

    text-align:center;

    padding:30px;

    color:#9ca3af;

}






@media(max-width:1000px){


.leave-area.selected{

    flex-direction:column;

}



.calendar-card,
.leave-form-card{

    width:100%;

    max-width:none;

}


}



</style>
</head>


<body>


<?php include "../shared/sidebar.php"; ?>


<main class="main-content">


<?php include "../shared/header.php"; ?>



<div class="leave-container">



<div class="leave-header">


<h1>

<i class="fa-solid fa-calendar-days"></i>

My Leave

</h1>


<p>

Manage your leave availments and requests.

</p>


</div>





<?php if($errorMessage): ?>

<div class="leave-alert">

<?=htmlspecialchars($errorMessage)?>

</div>

<?php endif; ?>







<!-- =========================================
     LEAVE CREDIT
========================================= -->


<div class="credit-card">


<div class="credit-title">

Monthly Leave Availability

</div>


<div class="credit-subtitle">

Maximum of 3 leave availments per month

</div>



<div class="credit-dots">


<?php for($i=1;$i<=3;$i++): ?>


<div class="credit-dot 
<?=($i <= $usedLeave)?'used':''?>
">

</div>


<?php endfor; ?>


</div>



<strong>

<?=$remainingLeave?>

remaining leave availment(s)

</strong>



</div>









<!-- =========================================
     MAIN AREA
========================================= -->


<div 
class="leave-area"
id="leaveArea"
>




<!-- =====================================
     CALENDAR
===================================== -->


<div class="calendar-card">


<div class="calendar-header">


<button
onclick="changeMonth(-1)"
>

<i class="fa-solid fa-chevron-left"></i>

</button>



<div class="calendar-title">

<?=date(
"F Y",
strtotime($selectedMonth."-01")
)?>

</div>



<button
onclick="changeMonth(1)"
>

<i class="fa-solid fa-chevron-right"></i>

</button>


</div>






<div class="weekdays">


<?php

$week=[
"Sun",
"Mon",
"Tue",
"Wed",
"Thu",
"Fri",
"Sat"
];


foreach($week as $day):

?>

<div>

<?=$day?>

</div>


<?php endforeach; ?>


</div>






<div class="days">


<?php



$firstDay =
new DateTime(
$selectedMonth."-01"
);



$start =
intval(
$firstDay->format("w")
);



$totalDays =
intval(
$firstDay->format("t")
);



for($i=0;$i<$start;$i++):

?>


<div></div>


<?php endfor; ?>





<?php

for($d=1;$d<=$totalDays;$d++):


$date =
$selectedMonth .
"-" .
str_pad(
$d,
2,
"0",
STR_PAD_LEFT
);



$class =
"calendar-day available";



$statusText="available";



foreach(
$existingLeaves as $leave
){

    if(
        $date >= $leave['start_date']
        &&
        $date <= $leave['end_date']
    ){

        if(
            $leave['status']=="Approved"
        ){

            $class =
            "calendar-day approved";

        }
        else{

            $class =
            "calendar-day pending";

        }


        $statusText =
        strtolower(
            $leave['status']
        );

    }

}


?>


<button

type="button"

class="<?=$class?>"

onclick='selectLeaveDate(
this,
<?=json_encode($date)?>,
<?=json_encode($statusText)?>
)'

>

<?=$d?>

</button>


<?php endfor; ?>



</div>



</div>







<!-- =====================================
     REQUEST / DETAILS PANEL
===================================== -->


<div class="leave-form-card"
id="leavePanel"
>





<!-- REQUEST FORM -->

<div id="requestView">



<div class="form-header">


<i class="fa-solid fa-file-circle-plus"></i>


<div>

<h3>

Leave Request

</h3>

</div>


</div>






<form method="POST">



<div class="form-group">

<label>

Leave Type

</label>



<select
name="leave_type_id"
required
>


<option value="">

Select Leave Type

</option>


<?php foreach($leaveTypes as $type): ?>


<option
value="<?=$type['leave_type_id']?>"
>

<?=$type['leave_type_name']?>

</option>


<?php endforeach; ?>


</select>


</div>






<div class="form-group">


<label>

Start Date

</label>


<input

type="date"

id="startDate"

name="start_date"

required

>



</div>






<div class="form-group">


<label>

End Date

</label>


<input

type="date"

id="endDate"

name="end_date"

required

>


</div>







<div class="days-box">


<span>

Number of Days

</span>


<strong id="daysCount">

0

</strong>


</div>







<button

class="submit-btn"

type="submit"

>

<i class="fa-solid fa-paper-plane"></i>

Submit Leave Request

</button>



</form>



</div>







<!-- EXISTING LEAVE DETAILS -->

<div 
id="detailsView"
style="display:none;"
>



<div class="details-header">


<i class="fa-solid fa-calendar-check"></i>


<div>

<h3>

Leave Details

</h3>


</div>


</div>





<div class="detail-row">

<span>
Date
</span>


<strong id="detailDate">

-

</strong>


</div>





<div class="detail-row">


<span>

Status

</span>



<strong
id="detailStatus"
>

-

</strong>


</div>





</div>






</div>


</div>









<!-- =====================================
     HISTORY
===================================== -->


<div class="history-card">


<div class="history-title">

Leave History

</div>




<table>


<thead>

<tr>

<th>
Leave Type
</th>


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



<?php if(empty($leaveHistory)): ?>


<tr>

<td colspan="4" class="empty">

No leave history available.

</td>

</tr>



<?php else: ?>



<?php foreach($leaveHistory as $row): ?>


<tr>


<td>

<?=$row['leave_type_name']?>

</td>



<td>


<?=date(
"M d, Y",
strtotime($row['start_date'])
)?>


-

<?=date(
"M d, Y",
strtotime($row['end_date'])
)?>


</td>



<td>

<?=$row['number_of_days']?>


</td>



<td>


<span class="status <?=$row['status']?>">

<?=$row['status']?>


</span>


</td>


</tr>



<?php endforeach; ?>


<?php endif; ?>



</tbody>


</table>



</div>





</div>




<?php include "../shared/logout-modal.php"; ?>


<?php include "../shared/chatbot.php"; ?>


<?php include "../shared/footer.php"; ?>

</main>





<script>


/*
=====================================================
CALENDAR MONTH
=====================================================
*/


function changeMonth(direction){


let current =
"<?=$selectedMonth?>";


let date =
new Date(
current+"-01"
);



date.setMonth(
date.getMonth()+direction
);



let month =
date.getFullYear()
+
"-"
+
String(
date.getMonth()+1
)
.padStart(
2,
"0"
);



window.location.href =
"leave.php?month="+month;



}







/*
=====================================================
SELECT DATE
=====================================================
*/


function selectLeaveDate(
button,
date,
status
){



document
.querySelectorAll(".calendar-day")
.forEach(
function(day){

day.classList.remove(
"selected"
);

}
);



button.classList.add(
"selected"
);




let area =
document.getElementById(
"leaveArea"
);



area.classList.add(
"selected"
);





let request =
document.getElementById(
"requestView"
);



let details =
document.getElementById(
"detailsView"
);





let start =
document.getElementById(
"startDate"
);




if(
status==="pending"
||
status==="approved"
){



request.style.display=
"none";


details.style.display=
"block";



document.getElementById(
"detailDate"
).innerHTML =
date;



let badge =
document.getElementById(
"detailStatus"
);



badge.className =
"status "
+
(
status.charAt(0).toUpperCase()
+
status.slice(1)
);



badge.innerHTML =
status;



}

else{


request.style.display=
"block";


details.style.display=
"none";



start.value =
date;



}



}






/*
=====================================================
AUTO DAYS COUNT
=====================================================
*/


function calculateDays(){



let start =
new Date(
document.getElementById(
"startDate"
).value
);



let end =
new Date(
document.getElementById(
"endDate"
).value
);



if(
!isNaN(start)
&&
!isNaN(end)
&&
end>=start
){


let diff =
Math.floor(
(
end-start
)
/
86400000
)
+1;



document.getElementById(
"daysCount"
).innerHTML =
diff;



}

else{


document.getElementById(
"daysCount"
).innerHTML =
0;


}


}




document
.getElementById(
"startDate"
)
?.addEventListener(
"change",
calculateDays
);



document
.getElementById(
"endDate"
)
?.addEventListener(
"change",
calculateDays
);



</script>

<script src="../assets/js/shared.js"></script>

</body>

</html>