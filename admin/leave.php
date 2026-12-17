<?php

session_start();

if(
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin'
){

    header("Location: ../login.php");
    exit;

}


require_once "../config/database.php";


$username = $_SESSION['username'] ?? "Admin";

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>RAM-YUM Leave Availments</title>


<link rel="stylesheet" href="../assets/css/shared.css">

<link rel="stylesheet" href="../assets/css/admin.css">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">


</head>


<body>


<div class="app">


<?php include "../shared/sidebar.php"; ?>


<main class="main-content">


<?php include "../shared/header.php"; ?>



<section class="leave-page">


<div class="leave-header">


<div>

<span class="page-kicker">
LEAVE AVAILMENTS
</span>


<h1>
Employee Leave Management
</h1>


<p>
Review, approve, and manage employee leave requests.
</p>


</div>


</div>





<!-- CALENDAR -->

<div class="leave-calendar-container">


<div class="leave-calendar-header">


<button id="previousLeaveMonth">

<i class="fa-solid fa-chevron-left"></i>

</button>



<h2 id="leaveMonthLabel">
September 2026
</h2>




<button id="nextLeaveMonth">

<i class="fa-solid fa-chevron-right"></i>

</button>


</div>






<div class="leave-calendar">



<div class="leave-day-name">SUN</div>

<div class="leave-day-name">MON</div>

<div class="leave-day-name">TUE</div>

<div class="leave-day-name">WED</div>

<div class="leave-day-name">THU</div>

<div class="leave-day-name">FRI</div>

<div class="leave-day-name">SAT</div>




<div id="leaveCalendarDays">

</div>



</div>


</div>







<!-- DETAILS PANEL -->


<div class="leave-details" id="leaveDetails">


<div class="leave-details-header">

LEAVE REQUEST DETAILS

</div>




<div id="leaveInfo">

Select a highlighted date to view request.

</div>





<div class="leave-buttons">


<button id="approveLeaveBtn">


<i class="fa-solid fa-check"></i>

Approve


</button>





<button id="rejectLeaveBtn">


<i class="fa-solid fa-xmark"></i>

Reject


</button>



</div>



</div>




</section>





<?php include "../shared/chatbot.php"; ?>


<?php include "../shared/logout-modal.php"; ?>


<?php include "../shared/footer.php"; ?>




</main>


</div>





<script src="../assets/js/shared.js"></script>


<script src="../assets/js/admin.js"></script>



<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>



</body>


</html>