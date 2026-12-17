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

notification_id,
notification_type,
title,
message,
is_read,
created_at


FROM notifications


WHERE employee_id='$employee_id'


ORDER BY created_at DESC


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