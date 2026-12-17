<?php

session_start();


if (

    !isset(
        $_SESSION['authenticated']
    )

    ||

    strtolower(
        $_SESSION['role'] ?? ''
    ) !== 'manager'

) {

    header(
        'Location: ../login.php'
    );

    exit;

}


require_once
    '../config/database.php';


$username =
    $_SESSION['username'] ??
    'User';


$role =
    strtolower(
        $_SESSION['role'] ??
        ''
    );


$branch_id =
    $_SESSION['branch_id'] ??
    0;

?>


<!DOCTYPE html>

<html lang="en">


<head>

    <meta charset="UTF-8">


    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <title>
        RAM-YUM Timesheet Management
    </title>


    <link
        rel="stylesheet"
        href="../assets/css/shared.css"
    >


    <link
        rel="stylesheet"
        href="../assets/css/manager.css"
    >


    <link
        rel="stylesheet"
        href="../assets/css/shared/timesheet.css"
    >


    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

</head>


<body>


<div class="app">


    <?php
    include "../shared/sidebar.php";
    ?>


    <main class="main-content">


        <?php
        include "../shared/header.php";
        ?>


        <section
            class="page-content"
            id="managerTimesheet"
        >


            <?php
            include "../shared/timesheet.php";
            ?>


        </section>



        <?php
        include "../shared/logout-modal.php";
        ?>


        <?php
        include "../shared/chatbot.php";
        ?>


        <?php
        include "../shared/footer.php";
        ?>


    </main>


</div>



<script
    src="../assets/js/shared.js"
></script>


<script
    src="../assets/js/shared/timesheet.js"
></script>


</body>

</html>