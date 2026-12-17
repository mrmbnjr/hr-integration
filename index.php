<?php

session_start();


if(
    !isset($_SESSION['authenticated']) ||
    $_SESSION['authenticated'] !== true
){

    header(
        "Location: login.php"
    );

    exit;

}



$role = strtolower(
    $_SESSION['role'] ?? ''
);





switch($role){


    case "admin":


        header(
            "Location: admin/dashboard.php"
        );

        exit;



    case "manager":


        header(
            "Location: manager/dashboard.php"
        );

        exit;



    case "employee":


        header(
            "Location: employee/portal.php"
        );

        exit;



    default:


        session_unset();

        session_destroy();


        header(
            "Location: login.php"
        );

        exit;


}

?>