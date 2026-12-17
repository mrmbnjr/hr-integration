<?php

session_start();


if(
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== "admin"
){

    header("Location: ../login.php");
    exit;

}


?>



<!DOCTYPE html>

<html lang="en">


<head>


<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">


<title>
Admin Shift & Schedule Management
</title>




<link rel="stylesheet"
href="../assets/css/shared.css">



<link rel="stylesheet"
href="../assets/css/shared/schedule.css">




<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">



</head>




<body>



<div class="app">



<?php include "../shared/sidebar.php"; ?>



<main class="main-content">



<?php include "../shared/header.php"; ?>





<section class="page-content">



<div class="schedule-wrapper"
data-role="admin">





<!-- ADMIN ONLY -->

<div class="admin-branch-container">





</div>







<?php include "../shared/schedule.php"; ?>



</div>




</section>






<?php include "../shared/footer.php"; ?>


</main>


</div>







<?php include "../shared/chatbot.php"; ?>






<script src="../assets/js/shared.js"></script>


<script src="../assets/js/shared/schedule.js"></script>


<script src="../assets/js/admin.js"></script>



</body>


</html>