<?php

declare(strict_types=1);

session_start();

date_default_timezone_set(
    'Asia/Manila'
);

header(
    'Content-Type: application/json; charset=utf-8'
);

require_once '../../config/database.php';



/*
==================================================
JSON RESPONSE
==================================================
*/

function adminJson(
    bool $success,
    string $message = '',
    array $extra = []
): never {

    echo json_encode(

        array_merge(

            [
                'success' =>
                    $success,

                'message' =>
                    $message
            ],

            $extra

        ),

        JSON_UNESCAPED_UNICODE

    );

    exit;

}



/*
==================================================
ADMIN AUTHORIZATION
==================================================
*/

if (

    !isset(
        $_SESSION['authenticated']
    )

    ||

    strtolower(
        (string)(
            $_SESSION['role'] ?? ''
        )
    ) !== 'admin'

) {

    adminJson(
        false,
        'Unauthorized'
    );

}



/*
==================================================
ACTION
==================================================
*/

$action =
    strtolower(
        trim(
            (string)(
                $_GET['action'] ?? ''
            )
        )
    );



/*
==================================================
EMPLOYEE LIST
ADMIN = VIEW ONLY
==================================================
*/

if (

    $action === 'employees'

    ||

    $action === 'list'

) {


    $sql = "

        SELECT

            e.employee_id,

            e.employee_number,

            CONCAT(
                e.first_name,
                ' ',
                e.last_name
            ) AS name,

            b.branch_name AS branch,

            p.position_name AS position

        FROM employees e

        LEFT JOIN branches b

            ON b.branch_id =
                e.branch_id

        LEFT JOIN positions p

            ON p.position_id =
                e.position_id

        WHERE

            e.status <> 'Terminated'

        ORDER BY

            e.first_name ASC,

            e.last_name ASC

    ";



    $stmt =
        $conn->prepare(
            $sql
        );


    if (!$stmt) {

        adminJson(
            false,
            'Database prepare error: ' .
            $conn->error
        );

    }



    if (
        !$stmt->execute()
    ) {

        adminJson(
            false,
            'Database execution error: ' .
            $stmt->error
        );

    }



    $result =
        $stmt->get_result();


    $employees = [];



    while (
        $row =
        $result->fetch_assoc()
    ) {


        $employees[] = [

            'employee_id' =>
                $row['employee_id'],

            'employee_number' =>
                $row['employee_number'],

            'name' =>
                $row['name'],

            'branch' =>
                $row['branch'] ??
                '-',

            'position' =>
                $row['position'] ??
                '-'

        ];

    }



    $stmt->close();



    adminJson(

        true,

        '',

        [

            'employees' =>
                $employees,

            'data' =>
                $employees,

            'count' =>
                count(
                    $employees
                )

        ]

    );

}



/*
==================================================
EMPLOYEE TIMESHEET
ADMIN = VIEW ONLY
==================================================
*/

if (

    $action === 'timesheet'

    ||

    $action === 'view'

) {


    $employeeId =
        trim(
            (string)(
                $_GET['employee_id']
                ?? ''
            )
        );


    $start =
        trim(
            (string)(
                $_GET['start']
                ?? ''
            )
        );


    $end =
        trim(
            (string)(
                $_GET['end']
                ?? ''
            )
        );



    if (
        $employeeId === ''
    ) {

        adminJson(
            false,
            'Employee ID required.'
        );

    }



    if (
        $start === ''
    ) {

        $start =
            date(
                'Y-m-d',
                strtotime(
                    'monday this week'
                )
            );

    }



    if (
        $end === ''
    ) {

        $end =
            date(
                'Y-m-d',
                strtotime(
                    '+6 days',
                    strtotime(
                        $start
                    )
                )
            );

    }



    $startDate =
        DateTime::createFromFormat(
            'Y-m-d',
            $start
        );


    $endDate =
        DateTime::createFromFormat(
            'Y-m-d',
            $end
        );



    if (

        !$startDate

        ||

        $startDate->format(
            'Y-m-d'
        ) !== $start

    ) {

        adminJson(
            false,
            'Invalid start date.'
        );

    }



    if (

        !$endDate

        ||

        $endDate->format(
            'Y-m-d'
        ) !== $end

    ) {

        adminJson(
            false,
            'Invalid end date.'
        );

    }



    /*
    ==================================================
    TIMESHEET QUERY
    ==================================================
    */

 
$sql = "
    SELECT
        s.schedule_id,
        s.employee_id,
        s.schedule_date AS date,
        s.day_name,
        s.shift_type,
        s.start_time,
        s.end_time,
        s.schedule_status,

        TIME(a.time_in) AS time_in,
        TIME(a.break_in) AS break_in,
        TIME(a.break_end) AS break_out,
        TIME(a.time_out) AS time_out,

        COALESCE(a.total_hours, 0) AS total_hours,
        COALESCE(a.ot_hours, 0) AS ot_hours,
        COALESCE(a.status, 'No Scan') AS status,

        CASE
            WHEN EXISTS (
                SELECT 1
                FROM leave_requests lr
                WHERE lr.employee_id = s.employee_id
                  AND LOWER(TRIM(lr.status)) = 'approved'
                  AND s.schedule_date BETWEEN lr.start_date AND lr.end_date
            )
            THEN 1
            ELSE 0
        END AS is_on_leave

    FROM schedules s

    LEFT JOIN attendance a
        ON a.employee_id = s.employee_id
       AND a.attendance_date = s.schedule_date

    WHERE s.employee_id = ?
      AND s.schedule_date BETWEEN ? AND ?

    ORDER BY s.schedule_date ASC
";



    $stmt =
        $conn->prepare(
            $sql
        );


    if (!$stmt) {

        adminJson(
            false,
            'Database prepare error: ' .
            $conn->error
        );

    }



    /*
    employee_id = VARCHAR
    start = VARCHAR
    end = VARCHAR

    THIS MUST BE sss
    */

    $stmt->bind_param(

        'sss',

        $employeeId,

        $start,

        $end

    );



    if (
        !$stmt->execute()
    ) {

        adminJson(
            false,
            'Timesheet query error: ' .
            $stmt->error
        );

    }



    $result =
        $stmt->get_result();


    $data = [];



    while (
        $row =
        $result->fetch_assoc()
    ) {


        $data[] = [

            'schedule_id' =>
                $row['schedule_id'],

            'employee_id' =>
                $row['employee_id'],

            'date' =>
                $row['date'],

            'day_name' =>
                $row['day_name'],

            'shift_type' =>
                $row['shift_type'],

            'start_time' =>
                $row['start_time'],

            'end_time' =>
                $row['end_time'],

            'schedule' =>
                buildScheduleLabel(

                    $row['start_time'],

                    $row['end_time']

                ),

            'schedule_status' =>
                $row['schedule_status'],

            'time_in' =>
                $row['time_in'],

            'break_in' =>
                $row['break_in'],

            'break_out' =>
                $row['break_out'],

            'break_end' =>
                $row['break_out'],

            'time_out' =>
                $row['time_out'],

            'total_hours' =>
                (float)(
                    $row['total_hours']
                ),

            'ot_hours' =>
                (float)(
                    $row['ot_hours']
                ),

            'status' =>
                $row['status']

        ];

    }



    $stmt->close();



    adminJson(

        true,

        '',

        [

            'start' =>
                $start,

            'end' =>
                $end,

            'data' =>
                $data

        ]

    );

}



/*
==================================================
ADMIN DOES NOT HAVE SCAN ACTION
==================================================
*/

adminJson(

    false,

    'Invalid or unsupported admin timesheet action.'

);



/*
==================================================
HELPERS
==================================================
*/

function buildScheduleLabel(
    ?string $start,
    ?string $end
): string {

    if (
        !$start &&
        !$end
    ) {

        return '-';

    }


    return

        formatTime(
            $start
        )

        .

        ' - '

        .

        formatTime(
            $end
        );

}



function formatTime(
    ?string $time
): string {

    if (!$time) {
        return '--';
    }


    $timestamp =
        strtotime(
            $time
        );


    if (
        $timestamp === false
    ) {

        return $time;

    }


    return date(
        'g:i A',
        $timestamp
    );

}