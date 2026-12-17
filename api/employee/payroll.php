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

p.payroll_start,

p.payroll_end,

p.shift,

p.days_present,

p.regular_hours,

p.overtime_hours,

p.basic_pay,

p.overtime_pay,

p.deductions,

p.net_pay,

p.status


FROM payroll p


WHERE p.employee_id='$employee_id'


ORDER BY p.payroll_start DESC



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