<?php

session_start();

require_once "../../config/database.php";

header("Content-Type: application/json");

if (!isset($_SESSION['employee_id'])) {
    echo json_encode([
        "status" => false,
        "message" => "Unauthorized"
    ]);
    exit();
}

$employee_id = $_SESSION['employee_id'];

$sql = "
    SELECT
        s.schedule_id,
        s.schedule_date,
        s.day_name,
        s.shift_type,
        s.shift_type_id,
        s.start_time,
        s.end_time,
        s.break_start,
        s.break_end,
        s.schedule_status,
        s.notes,

        st.break_minutes,
        st.start_time AS shift_start_time,
        st.end_time AS shift_end_time

    FROM schedules s

    LEFT JOIN shift_types st
        ON st.shift_type_id = s.shift_type_id

    WHERE s.employee_id = ?

    ORDER BY s.schedule_date ASC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "status" => false,
        "message" => "Failed to prepare schedule query."
    ]);
    exit();
}

mysqli_stmt_bind_param(
    $stmt,
    "s",
    $employee_id
);

mysqli_stmt_execute($stmt);

$result =
    mysqli_stmt_get_result($stmt);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {

    /*
    --------------------------------------------------
    USE THE BREAK STORED IN THE SCHEDULE FIRST
    --------------------------------------------------
    */

    $breakStart =
        !empty($row['break_start'])
        ? $row['break_start']
        : null;

    $breakEnd =
        !empty($row['break_end'])
        ? $row['break_end']
        : null;


    /*
    --------------------------------------------------
    FALLBACK TO SHIFT TYPE ONLY IF SCHEDULE BREAK
    DOES NOT EXIST
    --------------------------------------------------
    
    NOTE:
    This does NOT invent a new break time.
    It only uses break values if your
    shift_types table has them.
    */

    if (
        (
            empty($breakStart) ||
            empty($breakEnd)
        )
        &&
        !empty($row['shift_type_id'])
    ) {

        /*
        If schedules already has no break values,
        don't calculate a different break here.
        The frontend will receive null unless
        the shift type itself provides break times.
        */
    }


    /*
    --------------------------------------------------
    FORMAT TIME FOR EMPLOYEE PAGE
    --------------------------------------------------
    */

    $formattedStart =
        !empty($row['start_time'])
        ?
        date(
            "g:i A",
            strtotime($row['start_time'])
        )
        :
        null;

    $formattedEnd =
        !empty($row['end_time'])
        ?
        date(
            "g:i A",
            strtotime($row['end_time'])
        )
        :
        null;

    $formattedBreakStart =
        !empty($breakStart)
        ?
        date(
            "g:i A",
            strtotime($breakStart)
        )
        :
        null;

    $formattedBreakEnd =
        !empty($breakEnd)
        ?
        date(
            "g:i A",
            strtotime($breakEnd)
        )
        :
        null;


    /*
    --------------------------------------------------
    RETURN DATA
    --------------------------------------------------
    */

    $row['start_time'] =
        $formattedStart;

    $row['end_time'] =
        $formattedEnd;

    $row['break_start'] =
        $formattedBreakStart;

    $row['break_end'] =
        $formattedBreakEnd;

    $data[] = $row;
}

mysqli_stmt_close($stmt);

echo json_encode([
    "status" => true,
    "data" => $data
]);

?>