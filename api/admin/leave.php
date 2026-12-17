<?php

session_start();

header("Content-Type: application/json");

require_once "../../config/database.php";


// ==================================================
// AUTHORIZATION
// ==================================================

if(
    !isset($_SESSION['authenticated'])
){

    echo json_encode([
        "success"=>false,
        "message"=>"Unauthorized"
    ]);

    exit;

}



$role = strtolower($_SESSION['role'] ?? "");


if($role !== "admin"){


    echo json_encode([
        "success"=>false,
        "message"=>"Access denied"
    ]);

    exit;

}




$action =
$_GET['action']
??
$_POST['action']
??
"";




// ==================================================
// CREATE NOTIFICATION
// ==================================================

function createNotification(
    $conn,
    $employee_id,
    $type,
    $title,
    $message,
    $reference_type,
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
        $reference_type,
        $reference_id

    );



    return $stmt->execute();


}







// ==================================================
// LOAD LEAVE CALENDAR
// ==================================================

if($action==="calendar"){


    $month =
    $_GET['month']
    ??
    date("m");



    $year =
    $_GET['year']
    ??
    date("Y");




    $startDate =
    $year."-".$month."-01";



    $endDate =
    date(
        "Y-m-t",
        strtotime($startDate)
    );




    $sql="

    SELECT


    l.leave_request_id,


    l.employee_id,


    l.leave_type_id,


    lt.leave_type_name,


    l.start_date,


    l.end_date,


    l.number_of_days,


    l.status,


    l.submitted_at,


    CONCAT(
        e.first_name,
        ' ',
        e.last_name
    ) AS employee_name,


    p.position_name,


    b.branch_name



    FROM leave_requests l



    LEFT JOIN leave_types lt

    ON l.leave_type_id = lt.leave_type_id



    LEFT JOIN employees e

    ON l.employee_id=e.employee_id



    LEFT JOIN positions p

    ON e.position_id=p.position_id



    LEFT JOIN branches b

    ON e.branch_id=b.branch_id



    WHERE


    l.start_date <= ?


    AND


    l.end_date >= ?



    ORDER BY

    l.start_date ASC



    ";



    $stmt=$conn->prepare($sql);



    if(!$stmt){


        echo json_encode([

            "success"=>false,
            "message"=>$conn->error

        ]);

        exit;

    }




    $stmt->bind_param(

        "ss",

        $endDate,
        $startDate

    );



    $stmt->execute();



    $result=$stmt->get_result();



    $leaves=[];



    while($row=$result->fetch_assoc()){


        $leaves[]=$row;


    }




    echo json_encode([


        "success"=>true,

        "month"=>$month,

        "year"=>$year,

        "leaves"=>$leaves


    ]);



    exit;


}








// ==================================================
// VIEW LEAVE DETAILS
// ==================================================

if($action==="view"){


    $id =
    $_GET['id']
    ??
    null;



    if(!$id){


        echo json_encode([

            "success"=>false,

            "message"=>"Leave ID required"

        ]);

        exit;

    }



    $sql="


    SELECT


    l.*,


    lt.leave_type_name,


    CONCAT(
        e.first_name,
        ' ',
        e.last_name
    ) AS employee_name,


    p.position_name,


    b.branch_name



    FROM leave_requests l



    LEFT JOIN leave_types lt

    ON l.leave_type_id=lt.leave_type_id



    LEFT JOIN employees e

    ON l.employee_id=e.employee_id



    LEFT JOIN positions p

    ON e.position_id=p.position_id



    LEFT JOIN branches b

    ON e.branch_id=b.branch_id



    WHERE

    l.leave_request_id=?


    ";




    $stmt=$conn->prepare($sql);



    $stmt->bind_param(

        "i",

        $id

    );



    $stmt->execute();



    $data=$stmt
    ->get_result()
    ->fetch_assoc();




    echo json_encode([


        "success"=>true,

        "data"=>$data


    ]);



    exit;


}

// ==================================================
// APPROVE LEAVE
// ==================================================

if($action==="approve"){


    $id =
    $_POST['id']
    ??
    null;



    if(!$id){


        echo json_encode([

            "success"=>false,

            "message"=>"Leave ID required"

        ]);

        exit;

    }





    $reviewer =
    $_SESSION['user_id']
    ??
    null;





    /*
    ==============================================
    GET LEAVE INFORMATION
    ==============================================
    */


    $stmt=$conn->prepare("

        SELECT

        l.employee_id,

        l.leave_type_id,

        l.start_date,

        l.end_date,

        l.number_of_days,

        lt.leave_type_name


        FROM leave_requests l


        LEFT JOIN leave_types lt

        ON l.leave_type_id=lt.leave_type_id


        WHERE l.leave_request_id=?


    ");



    $stmt->bind_param(

        "i",

        $id

    );



    $stmt->execute();



    $leaveData=
    $stmt
    ->get_result()
    ->fetch_assoc();





    if(!$leaveData){


        echo json_encode([

            "success"=>false,

            "message"=>"Leave request not found"

        ]);

        exit;

    }






    /*
    ==============================================
    CHECK MONTHLY 3 LEAVE LIMIT
    ==============================================
    */


    $month =
    date(
        "m",
        strtotime(
            $leaveData['start_date']
        )
    );


    $year =
    date(
        "Y",
        strtotime(
            $leaveData['start_date']
        )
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

        $leaveData['employee_id'],

        $month,

        $year

    );



    $check->execute();



    $monthlyUsed=
    $check
    ->get_result()
    ->fetch_assoc();





    if($monthlyUsed['total'] >= 3){


        echo json_encode([

            "success"=>false,

            "message"=>

            "Employee already reached maximum 3 leave availments this month."

        ]);


        exit;


    }


    /*
    ==============================================
    APPROVE REQUEST
    ==============================================
    */


    $update=$conn->prepare("


        UPDATE leave_requests


        SET


        status='Approved',


        reviewed_by=?,


        reviewed_at=NOW()


        WHERE leave_request_id=?


    ");





    $update->bind_param(

        "ii",

        $reviewer,

        $id

    );




    if(!$update->execute()){


        echo json_encode([

            "success"=>false,

            "message"=>"Failed to approve leave"

        ]);

        exit;

    }








    /*
    ==============================================
    UPDATE LEAVE BALANCE
    ==============================================
    */


    $deduct=$conn->prepare("


        UPDATE leave_balances


        SET used_uses = used_uses + 1


        WHERE employee_id=?


        AND leave_type_id=?


        AND leave_year=YEAR(CURDATE())


    ");




    $deduct->bind_param(

        "si",

        $leaveData['employee_id'],

        $leaveData['leave_type_id']

    );



    $deduct->execute();








    /*
    ==============================================
    EMPLOYEE NOTIFICATION
    ==============================================
    */


    createNotification(

        $conn,

        $leaveData['employee_id'],

        "leave",

        "Leave Approved",

        "Your ".$leaveData['leave_type_name'].

        " request has been approved.",

        "leave_request",

        $id

    );







    echo json_encode([

        "success"=>true,

        "message"=>"Leave approved successfully"

    ]);


    exit;


}

// ==================================================
// REJECT LEAVE
// ==================================================

if($action==="reject"){


    $id =
    $_POST['id']
    ??
    null;


    $remarks =
    $_POST['remarks']
    ??
    "Leave request rejected.";





    if(!$id){


        echo json_encode([

            "success"=>false,

            "message"=>"Leave ID required"

        ]);


        exit;

    }





    $reviewer =
    $_SESSION['user_id']
    ??
    null;






    /*
    ==============================================
    GET EMPLOYEE INFORMATION
    ==============================================
    */


    $stmt=$conn->prepare("


        SELECT


        l.employee_id,


        lt.leave_type_name



        FROM leave_requests l



        LEFT JOIN leave_types lt


        ON l.leave_type_id=lt.leave_type_id



        WHERE l.leave_request_id=?


    ");




    $stmt->bind_param(

        "i",

        $id

    );



    $stmt->execute();



    $leaveData =
    $stmt
    ->get_result()
    ->fetch_assoc();






    if(!$leaveData){


        echo json_encode([

            "success"=>false,

            "message"=>"Leave request not found"

        ]);


        exit;

    }








    /*
    ==============================================
    UPDATE REJECT STATUS
    ==============================================
    */


    $update=$conn->prepare("


        UPDATE leave_requests


        SET


        status='Rejected',


        reviewed_by=?,


        reviewed_at=NOW(),


        reviewer_remarks=?


        WHERE leave_request_id=?


    ");





    $update->bind_param(

        "isi",

        $reviewer,

        $remarks,

        $id

    );







    if(!$update->execute()){


        echo json_encode([

            "success"=>false,

            "message"=>"Failed to reject leave"

        ]);


        exit;

    }








    /*
    ==============================================
    EMPLOYEE NOTIFICATION
    ==============================================
    */


    createNotification(

        $conn,

        $leaveData['employee_id'],

        "leave",

        "Leave Rejected",

        "Your ".$leaveData['leave_type_name'].

        " request has been rejected. Reason: ".

        $remarks,

        "leave_request",

        $id

    );






    echo json_encode([

        "success"=>true,

        "message"=>"Leave rejected successfully"

    ]);



    exit;


}









// ==================================================
// EXPORT LEAVE DATA
// ==================================================

if($action==="export"){


    $type =
    $_GET['type']
    ??
    "month";



    $month =
    $_GET['month']
    ??
    date("m");



    $year =
    $_GET['year']
    ??
    date("Y");






    if($type==="year"){


        $startDate =
        $year."-01-01";


        $endDate =
        $year."-12-31";


    }
    else{


        $startDate =
        $year."-".$month."-01";


        $endDate =
        date(

            "Y-m-t",

            strtotime($startDate)

        );


    }






    $stmt=$conn->prepare("


    SELECT



    l.leave_request_id,


    l.employee_id,


    CONCAT(
        e.first_name,
        ' ',
        e.last_name
    ) employee_name,


    lt.leave_type_name,


    l.start_date,


    l.end_date,


    l.number_of_days,


    l.status,


    l.submitted_at,


    l.reviewed_at,


    l.reviewer_remarks



    FROM leave_requests l



    LEFT JOIN employees e

    ON l.employee_id=e.employee_id



    LEFT JOIN leave_types lt

    ON l.leave_type_id=lt.leave_type_id




    WHERE


    l.start_date <= ?


    AND


    l.end_date >= ?



    ORDER BY


    l.start_date ASC



    ");





    $stmt->bind_param(

        "ss",

        $endDate,

        $startDate

    );




    $stmt->execute();




    $result =
    $stmt
    ->get_result();




    $data=[];



    while($row=$result->fetch_assoc()){


        $data[]=$row;


    }






    echo json_encode([


        "success"=>true,


        "type"=>$type,


        "month"=>$month,


        "year"=>$year,


        "data"=>$data



    ]);



    exit;


}









// ==================================================
// INVALID ACTION
// ==================================================


echo json_encode([

    "success"=>false,

    "message"=>"Invalid action"

]);


exit;


?>