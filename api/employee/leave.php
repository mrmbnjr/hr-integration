<?php

session_start();

header("Content-Type: application/json; charset=utf-8");

if (
    ($_SESSION['authenticated'] ?? false) !== true
    || strtolower((string) ($_SESSION['role'] ?? '')) !== 'employee'
    || empty($_SESSION['employee_id'])
) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Authentication required."
    ]);
    exit;
}

$employee_id = (string) $_SESSION['employee_id'];

require_once __DIR__ . "/../../config/database.php";



$action = $_GET['action'] ?? $_POST['action'] ?? "";





//==================================================
// CREATE NOTIFICATION
//==================================================

function createNotification(
    $conn,
    $employee_id,
    $type,
    $title,
    $message,
    $reference,
    $reference_id
){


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



    if(!$stmt){

        return false;

    }



    $stmt->bind_param(

        "sssssi",

        $employee_id,
        $type,
        $title,
        $message,
        $reference,
        $reference_id

    );



    return $stmt->execute();


}








//==================================================
// GET MONTHLY BALANCE
//==================================================

if($action==="balance"){



    $month=date("m");

    $year=date("Y");



    $stmt=$conn->prepare("


        SELECT COUNT(*) total


        FROM leave_requests


        WHERE employee_id=?


        AND status IN ('Pending','Approved')


        AND MONTH(start_date)=?


        AND YEAR(start_date)=?


    ");



    $stmt->bind_param(

        "sii",

        $employee_id,

        $month,

        $year

    );



    $stmt->execute();



    $result=$stmt
    ->get_result()
    ->fetch_assoc();



    $used=(int)$result['total'];



    echo json_encode([


        "success"=>true,


        "maximum"=>3,


        "used"=>$used,


        "remaining"=>max(
            0,
            3-$used
        )


    ]);



    exit;


}









//==================================================
// GET LEAVE TYPES
//==================================================

if($action==="types"){



    $result=$conn->query("


        SELECT


        leave_type_id,


        leave_type_name



        FROM leave_types



        WHERE status='Active'



        ORDER BY leave_type_name ASC



    ");




    $types=[];



    while($row=$result->fetch_assoc()){


        $types[]=$row;


    }





    echo json_encode([


        "success"=>true,


        "types"=>$types


    ]);



    exit;


}









//==================================================
// SUBMIT LEAVE
//==================================================

if($action==="submit"){



    $leave_type_id =
    $_POST['leave_type_id']
    ?? null;


    $start_date =
    $_POST['start_date']
    ?? null;


    $end_date =
    $_POST['end_date']
    ?? null;





    if(
        !$leave_type_id ||
        !$start_date ||
        !$end_date
    ){


        echo json_encode([

            "success"=>false,

            "message"=>"Complete all fields"

        ]);


        exit;

    }







    // CHECK MONTHLY LIMIT

    $month=date(
        "m",
        strtotime($start_date)
    );


    $year=date(
        "Y",
        strtotime($start_date)
    );




    $check=$conn->prepare("


        SELECT COUNT(*) total


        FROM leave_requests


        WHERE employee_id=?


        AND status IN ('Pending','Approved')


        AND MONTH(start_date)=?


        AND YEAR(start_date)=?



    ");




    $check->bind_param(

        "sii",

        $employee_id,

        $month,

        $year

    );



    $check->execute();



    $used=$check
    ->get_result()
    ->fetch_assoc();





    if($used['total'] >= 3){


        echo json_encode([


            "success"=>false,


            "message"=>

            "You already reached the maximum 3 leave availments this month."

        ]);


        exit;


    }







    // CHECK OVERLAPPING REQUEST

    $overlap=$conn->prepare("


        SELECT COUNT(*) total


        FROM leave_requests


        WHERE employee_id=?


        AND status IN ('Pending','Approved')


        AND (

            ? BETWEEN start_date AND end_date

            OR

            ? BETWEEN start_date AND end_date

        )


    ");




    $overlap->bind_param(

        "sss",

        $employee_id,

        $start_date,

        $end_date

    );



    $overlap->execute();



    $exist=$overlap
    ->get_result()
    ->fetch_assoc();





    if($exist['total'] > 0){


        echo json_encode([


            "success"=>false,


            "message"=>"You already have a leave request on these dates."

        ]);

        exit;


    }









    // COMPUTE DAYS

    $days = (

        strtotime($end_date)

        -

        strtotime($start_date)

    )

    /86400 + 1;








    // INSERT REQUEST

    $insert=$conn->prepare("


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

        $leave_type_id,

        $start_date,

        $end_date,

        $days

    );







    if(!$insert->execute()){


        echo json_encode([


            "success"=>false,


            "message"=>"Failed to submit leave request"

        ]);


        exit;


    }






    $request_id=$conn->insert_id;







    createNotification(

        $conn,

        $employee_id,

        "leave",

        "Leave Submitted",

        "Your leave request has been submitted and is waiting for approval.",

        "leave_request",

        $request_id

    );








    echo json_encode([


        "success"=>true,


        "message"=>"Leave request submitted successfully"



    ]);



    exit;


}



//==================================================
// GET EMPLOYEE LEAVE HISTORY
//==================================================

if($action==="history"){


    $stmt=$conn->prepare("


        SELECT


        l.leave_request_id,


        l.start_date,


        l.end_date,


        l.number_of_days,


        l.status,


        l.submitted_at,


        l.reviewer_remarks,


        lt.leave_type_name



        FROM leave_requests l



        LEFT JOIN leave_types lt


        ON l.leave_type_id=lt.leave_type_id



        WHERE l.employee_id=?



        ORDER BY l.submitted_at DESC



    ");



    $stmt->bind_param(

        "s",

        $employee_id

    );



    $stmt->execute();



    $result=$stmt
    ->get_result();



    $history=[];



    while($row=$result->fetch_assoc()){


        $history[]=$row;


    }





    echo json_encode([


        "success"=>true,


        "history"=>$history



    ]);



    exit;


}




echo json_encode([


    "success"=>false,


    "message"=>"Invalid action"



]);

?>