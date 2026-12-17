<?php


function sendNotification(
    $conn,
    $user_id,
    $employee_id,
    $type,
    $title,
    $message,
    $reference_type = null,
    $reference_id = null
){

    $sql = "

    INSERT INTO notifications
    (
        user_id,
        employee_id,
        notification_type,
        title,
        message,
        reference_type,
        reference_id,
        is_read,
        created_at
    )

    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        0,
        NOW()
    )

    ";


    $stmt = $conn->prepare($sql);


    $stmt->bind_param(
        "iissssi",
        $user_id,
        $employee_id,
        $type,
        $title,
        $message,
        $reference_type,
        $reference_id
    );


    return $stmt->execute();

}

?>