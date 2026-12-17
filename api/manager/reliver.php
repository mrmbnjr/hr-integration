<?php

session_start();

header("Content-Type: application/json");

require_once "../../config/database.php";



/*
==================================================
MANAGER ACCESS
==================================================
*/

if(
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== "manager"
){

    echo json_encode([

        "success"=>false,

        "message"=>"Unauthorized"

    ]);

    exit;

}



$user_id =
$_SESSION['user_id'] ?? 0;


$branch_id =
$_SESSION['branch_id'] ?? 0;



$action =
$_GET['action'] ?? "";



/*
==================================================
PENDING RELIEVER REQUESTS
==================================================
*/


if($action==="pending"){


$sql="

SELECT

r.registration_id,

r.employee_id,


CONCAT(
e.first_name,
' ',
e.last_name
) AS employee_name,


hb.branch_name AS home_branch,


rb.branch_name AS reliever_branch,


r.schedule_date,


r.registration_status,


r.created_at



FROM reliever_registration_history r



INNER JOIN employees e

ON r.employee_id=e.employee_id



LEFT JOIN branches hb

ON r.home_branch_id=hb.branch_id



LEFT JOIN branches rb

ON r.reliever_branch_id=rb.branch_id



WHERE

r.reliever_branch_id=?

AND

r.registration_status='Pending'



ORDER BY

r.created_at DESC



";



$stmt=$conn->prepare($sql);


$stmt->bind_param(
"i",
$branch_id
);


$stmt->execute();



$result=$stmt->get_result();



$data=[];


while($row=$result->fetch_assoc()){

    $data[]=$row;

}



echo json_encode([

    "success"=>true,

    "requests"=>$data

]);


exit;

}







/*
==================================================
APPROVE RELIEVER
==================================================
*/


if($action==="approve"){



$input =
json_decode(
file_get_contents("php://input"),
true
);



$registration_id =
$input['registration_id'] ?? 0;



if(!$registration_id){


echo json_encode([

    "success"=>false,

    "message"=>"Registration ID required"

]);


exit;


}




$conn->begin_transaction();



try{


/*
==================================================
GET REQUEST
==================================================
*/


$stmt=$conn->prepare("

SELECT *

FROM reliever_registration_history

WHERE

registration_id=?

AND

reliever_branch_id=?

AND

registration_status='Pending'

LIMIT 1

");



$stmt->bind_param(

"ii",

$registration_id,

$branch_id

);



$stmt->execute();



$request =

$stmt->get_result()
->fetch_assoc();



if(!$request){


throw new Exception(
"Reliever request not found"
);


}






/*
==================================================
APPROVE REQUEST
==================================================
*/


$stmt=$conn->prepare("

UPDATE reliever_registration_history

SET

registration_status='Approved',

approved_by=?,

approved_at=NOW()

WHERE

registration_id=?

");



$stmt->bind_param(

"ii",

$user_id,

$registration_id

);



$stmt->execute();






/*
==================================================
NOTIFY EMPLOYEE
==================================================
*/


$stmt=$conn->prepare("

INSERT INTO notifications

(

employee_id,

notification_type,

title,

message,

reference_type,

reference_id

)

VALUES

(?,?,?,?,?,?)

");



$type =
"Reliever Registration";


$title =
"Reliever Registration Approved";


$message =
"Your reliever registration request has been approved. You may now proceed with biometric registration.";



$reference =
"reliever_registration";



$stmt->bind_param(

"sssssi",

$request['employee_id'],

$type,

$title,

$message,

$reference,

$registration_id

);



$stmt->execute();






$conn->commit();



echo json_encode([

    "success"=>true,

    "message"=>"Reliever approved. Biometric registration unlocked."

]);



}



catch(Exception $e){


$conn->rollback();



echo json_encode([

    "success"=>false,

    "message"=>$e->getMessage()

]);


}



exit;


}







/*
==================================================
REJECT RELIEVER
==================================================
*/


if($action==="reject"){



$input =
json_decode(
file_get_contents("php://input"),
true
);



$registration_id =
$input['registration_id'] ?? 0;



$remarks =
$input['remarks'] ?? "Rejected";



if(!$registration_id){


echo json_encode([

    "success"=>false,

    "message"=>"Registration ID required"

]);


exit;


}





$stmt=$conn->prepare("

UPDATE reliever_registration_history

SET

registration_status='Rejected',

approved_by=?,

approved_at=NOW(),

remarks=?

WHERE

registration_id=?

AND

reliever_branch_id=?

");



$stmt->bind_param(

"isii",

$user_id,

$remarks,

$registration_id,

$branch_id

);



$stmt->execute();





echo json_encode([

    "success"=>true,

    "message"=>"Reliever request rejected"

]);



exit;


}







echo json_encode([

    "success"=>false,

    "message"=>"Invalid action"

]);


?>