<?php

session_start();

require_once "../config/database.php";


/*================================
MANAGER ACCESS
================================*/

if(
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== "manager"
){

    header("Location: ../login.php");
    exit;

}



$username =
$_SESSION['username'] ?? "Manager";


$branch_id =
$_SESSION['branch_id'] ?? 0;


?>


<!DOCTYPE html>

<html lang="en">


<head>


<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">



<title>
Manager Biometric Registration
</title>




<link rel="stylesheet"
href="../assets/css/shared.css">


<link rel="stylesheet"
href="../assets/css/manager.css">



<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">



</head>







<body>



<div class="app">






<?php include "../shared/sidebar.php"; ?>








<main class="main-content">







<?php include "../shared/header.php"; ?>









<section

class="page-content biometric-page"

id="biometricPage"

data-page="biometric">







<!--================================
PAGE HEADER
================================-->



<div class="page-heading biometric-heading">





<div class="page-title">



<span class="page-kicker">

MANAGER PANEL

</span>





<h1>

Biometric Registration

</h1>





<p>

Register employee fingerprints for attendance monitoring.

</p>





</div>









<!--================================
CONNECT DEVICE
================================-->



<div class="biometric-connect">





<div class="device-info-inline">



<i class="fa-solid fa-fingerprint"></i>




<div>


<h3>

ZKTeco Live20

</h3>




<p id="deviceStatus">

Scanner not connected

</p>



</div>



</div>








<button

type="button"

class="device-connect-btn"

id="connectDeviceBtn">


<i class="fa-solid fa-link"></i>


CONNECT


</button>





</div>







</div>














<!--================================
EMPLOYEE BIOMETRIC TABLE
================================-->



<div class="dashboard-panel biometric-panel">



<div class="table-container">





<table class="biometric-table">



<thead>


<tr>



<th>

EMP ID

</th>



<th>

EMPLOYEE NAME

</th>



<th>

REGISTERED DATE

</th>



<th>

ACTION

</th>



</tr>



</thead>









<tbody id="biometricTable">


<tr>


<td colspan="4">

Loading employees...

</td>


</tr>



</tbody>







</table>







</div>




</div>









</section>









</main>







</div>















<!--================================
REGISTER POPUP
================================-->



<div

id="registerPopup"

class="biometric-popup"

style="display:none;">






<div class="fingerprint-modal">






<h2>

Fingerprint Registration

</h2>








<p

id="selectedEmployee"

class="selected-employee">

</p>









<div class="fingerprint-scanner">


<i class="fa-solid fa-fingerprint"></i>


</div>








<h3

id="scanStatus">

Place your finger on scanner

</h3>








<button

type="button"

id="cancelScanBtn"

class="cancel-scan-btn">


CANCEL


</button>








</div>







</div>













<?php include "../shared/chatbot.php"; ?>


<?php include "../shared/footer.php"; ?>









<script src="../assets/js/shared.js"></script>


<script src="../assets/js/biometric.js"></script>








</body>


</html>