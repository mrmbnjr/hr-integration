<?php

session_start();

require_once "../../config/database.php";


header("Content-Type: application/json");



if(!isset($_SESSION['employee_id']) || $_SESSION['role'] != "employee"){

echo json_encode([

"status"=>false,

"message"=>"Unauthorized"

]);


exit();

}



$employee_id=$_SESSION['employee_id'];



$date=date("Y-m-d");



$sql="

SELECT

s.shift_type,

s.start_time,

s.end_time,

s.schedule_date


FROM schedules s


WHERE s.employee_id='$employee_id'


AND s.schedule_date='$date'


LIMIT 1


";



$result=mysqli_query($conn,$sql);



$data=mysqli_fetch_assoc($result);



if(!$data){

$data=[

"shift_type"=>"No Schedule",

"start_time"=>null,

"end_time"=>null

];

}




echo json_encode([

"status"=>true,

"data"=>$data

]);



?>