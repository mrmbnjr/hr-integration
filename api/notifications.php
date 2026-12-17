<?php

session_start();


error_reporting(E_ALL);
ini_set('display_errors', 1);


header("Content-Type: application/json");


require_once "../config/database.php";



if(!isset($conn)){

    echo json_encode([
        "success"=>false,
        "message"=>"Database connection missing"
    ]);

    exit;

}




$action =
$_GET['action'] ?? '';



$role =
strtolower(
    $_SESSION['role'] ?? ''
);



$user_id =
$_SESSION['user_id'] ?? null;



$employee_id =
$_SESSION['employee_id'] ?? null;





/*
====================================================
GET LIST
====================================================
*/


if($action=="list"){



    if($role=="employee"){



        $stmt =
        $conn->prepare("

            SELECT *

            FROM notifications

            WHERE employee_id = ?

            ORDER BY created_at DESC

            LIMIT 10

        ");



        $stmt->bind_param(
            "s",
            $employee_id
        );



    }
    else{



        $stmt =
        $conn->prepare("

            SELECT *

            FROM notifications

            WHERE user_id = ?

            ORDER BY created_at DESC

            LIMIT 10

        ");



        $stmt->bind_param(
            "i",
            $user_id
        );


    }





    $stmt->execute();



    $result =
    $stmt->get_result();



    $notifications=[];



    while(
        $row =
        $result->fetch_assoc()
    ){

        $notifications[] =
        $row;

    }



    echo json_encode([

        "success"=>true,

        "notifications"=>$notifications

    ]);



    exit;

}






/*
====================================================
GET COUNT
====================================================
*/


if($action=="count"){



    if($role=="employee"){



        $stmt =
        $conn->prepare("

            SELECT COUNT(*) AS unread

            FROM notifications

            WHERE employee_id = ?

            AND is_read = 0

        ");



        $stmt->bind_param(
            "s",
            $employee_id
        );



    }
    else{



        $stmt =
        $conn->prepare("

            SELECT COUNT(*) AS unread

            FROM notifications

            WHERE user_id = ?

            AND is_read = 0

        ");



        $stmt->bind_param(
            "i",
            $user_id
        );



    }





    $stmt->execute();



    $result =
    $stmt->get_result();



    $row =
    $result->fetch_assoc();



    echo json_encode([

        "success"=>true,

        "count"=>(int)$row['unread']

    ]);



    exit;


}







/*
====================================================
READ ONE
====================================================
*/


if($action=="read"){



    $id =
    $_POST['notification_id'] ?? null;



    if(!$id){

        echo json_encode([

            "success"=>false,

            "message"=>"Missing notification id"

        ]);

        exit;

    }




    $stmt =
    $conn->prepare("

        UPDATE notifications

        SET is_read = 1

        WHERE notification_id = ?

    ");



    $stmt->bind_param(
        "i",
        $id
    );



    $stmt->execute();



    echo json_encode([

        "success"=>true

    ]);



    exit;

}






/*
====================================================
READ ALL
====================================================
*/


if($action=="read_all"){



    if($role=="employee"){



        $stmt =
        $conn->prepare("

            UPDATE notifications

            SET is_read = 1

            WHERE employee_id = ?

            AND is_read = 0

        ");



        $stmt->bind_param(
            "s",
            $employee_id
        );



    }
    else{



        $stmt =
        $conn->prepare("

            UPDATE notifications

            SET is_read = 1

            WHERE user_id = ?

            AND is_read = 0

        ");



        $stmt->bind_param(
            "i",
            $user_id
        );


    }




    $stmt->execute();



    echo json_encode([

        "success"=>true

    ]);



    exit;

}





echo json_encode([

    "success"=>false,

    "message"=>"Invalid action"

]);


?>