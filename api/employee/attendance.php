<?php


session_start();

require_once "../../config/database.php";


header("Content-Type: application/json");



if(!isset($_SESSION['employee_id'])){


echo json_encode([

"status"=>false,

"message"=>"Unauthorized"

]);


exit();


}



$employee_id=$_SESSION['employee_id'];



$sql="

SELECT


attendance_id,

attendance_date,

time_in,

break_in,

break_end,

time_out,

total_hours,

status,

ot_hours


FROM attendance



WHERE employee_id='$employee_id'



ORDER BY attendance_date DESC



";



$result=mysqli_query($conn,$sql);



$data=[];



while($row=mysqli_fetch_assoc($result)){


$data[]=$row;


}




echo json_encode([

"status"=>true,

"data"=>$data

]);



?>