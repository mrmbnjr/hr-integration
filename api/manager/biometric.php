<?php
declare(strict_types=1);

session_start();

date_default_timezone_set('Asia/Manila');

header('Content-Type: application/json; charset=utf-8');

require_once "../../config/database.php";


function jsonResponse(
    bool $success,
    string $message = '',
    array $extra = []
): never {

    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


if (
    !isset($_SESSION['authenticated']) ||
    strtolower((string)($_SESSION['role'] ?? '')) !== 'manager'
) {

    jsonResponse(
        false,
        'Unauthorized'
    );

}


$branchId =
    (int)($_SESSION['branch_id'] ?? 0);


$managerId =
    (int)($_SESSION['user_id'] ?? 0);


if ($branchId <= 0) {

    jsonResponse(
        false,
        'No branch assigned'
    );

}


$action =
    strtolower(
        (string)($_GET['action'] ?? '')
    );


function readJson(): array
{

    $raw =
        file_get_contents(
            'php://input'
        );


    if (
        $raw === false ||
        trim($raw) === ''
    ) {

        return [];

    }


    $data =
        json_decode(
            $raw,
            true
        );


    return
        is_array($data)
        ? $data
        : [];

}


function employeeBelongsToBranch(
    mysqli $conn,
    string $employeeId,
    int $branchId
): bool
{

    $stmt =
        $conn->prepare("

            SELECT employee_id

            FROM employees

            WHERE employee_id = ?

            AND branch_id = ?

            AND status = 'Active'

            LIMIT 1

        ");


    if (!$stmt) {

        return false;

    }


    $stmt->bind_param(
        'si',
        $employeeId,
        $branchId
    );


    $stmt->execute();


    return
        $stmt
            ->get_result()
            ->num_rows > 0;

}


/*==================================================
 LIST EMPLOYEES
==================================================*/

if ($action === 'list') {


    $stmt =
        $conn->prepare("

            SELECT

                e.employee_id,

                CONCAT(
                    e.first_name,
                    ' ',
                    e.last_name
                ) AS employee_name,


                CASE

                    WHEN EXISTS (

                        SELECT 1

                        FROM employee_biometrics b

                        WHERE
                            b.employee_id = e.employee_id

                        AND
                            b.status = 'Registered'

                    )

                    THEN 'Registered'

                    ELSE 'Unregistered'

                END AS status,


                (

                    SELECT MAX(b.created_at)

                    FROM employee_biometrics b

                    WHERE
                        b.employee_id = e.employee_id

                    AND
                        b.status = 'Registered'

                ) AS registered_at,


                (

                    SELECT b.device_name

                    FROM employee_biometrics b

                    WHERE
                        b.employee_id = e.employee_id

                    ORDER BY b.id DESC

                    LIMIT 1

                ) AS device_name


            FROM employees e


            WHERE
                e.branch_id = ?

            AND
                e.status = 'Active'


            ORDER BY
                e.first_name,
                e.last_name

        ");


    if (!$stmt) {

        jsonResponse(
            false,
            $conn->error
        );

    }


    $stmt->bind_param(
        'i',
        $branchId
    );


    $stmt->execute();


    $data = [];


    $result =
        $stmt->get_result();


    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] =
            $row;

    }


    jsonResponse(
        true,
        '',
        [
            'data' => $data
        ]
    );

}


/*==================================================
 REGISTER BIOMETRIC
==================================================*/

if ($action === 'register') {


    $input =
        readJson();


    $employeeId =
        trim(
            (string)(
                $input['employee_id']
                ?? ''
            )
        );


    $fingerprint =
        trim(
            (string)(
                $input['fingerprint_reference']
                ?? ''
            )
        );


    $deviceName =
        trim(
            (string)(
                $input['device_name']
                ?? 'ZKTeco Live20'
            )
        );


    if (
        $employeeId === '' ||
        $fingerprint === ''
    ) {

        jsonResponse(
            false,
            'Missing biometric data'
        );

    }


    if (
        !employeeBelongsToBranch(
            $conn,
            $employeeId,
            $branchId
        )
    ) {

        jsonResponse(
            false,
            'Employee not found in your branch'
        );

    }


    $conn->begin_transaction();


    try {


        /*
        DEACTIVATE OLD TEMPLATE
        */

        $deactivate =
            $conn->prepare("

                UPDATE employee_biometrics

                SET status = 'Unregistered'

                WHERE employee_id = ?

                AND status = 'Registered'

            ");


        if (!$deactivate) {

            throw new Exception(
                $conn->error
            );

        }


        $deactivate->bind_param(
            's',
            $employeeId
        );


        if (
            !$deactivate->execute()
        ) {

            throw new Exception(
                $deactivate->error
            );

        }


        /*
        NEXT TEMPLATE NUMBER
        */

        $count =
            $conn->prepare("

                SELECT

                    COALESCE(
                        MAX(template_number),
                        0
                    ) + 1 AS next_number

                FROM employee_biometrics

                WHERE employee_id = ?

            ");


        if (!$count) {

            throw new Exception(
                $conn->error
            );

        }


        $count->bind_param(
            's',
            $employeeId
        );


        $count->execute();


        $templateNumber =
            (int)(
                $count
                    ->get_result()
                    ->fetch_assoc()
                    ['next_number']
                    ?? 1
            );


        /*
        INSERT NEW TEMPLATE
        */

        $stmt =
            $conn->prepare("

                INSERT INTO employee_biometrics

                (
                    employee_id,
                    device_name,
                    fingerprint_reference,
                    registered_by,
                    status,
                    template_number
                )

                VALUES

                (
                    ?,
                    ?,
                    ?,
                    ?,
                    'Registered',
                    ?
                )

            ");


        if (!$stmt) {

            throw new Exception(
                $conn->error
            );

        }


        $stmt->bind_param(
            'sssii',
            $employeeId,
            $deviceName,
            $fingerprint,
            $managerId,
            $templateNumber
        );


        if (
            !$stmt->execute()
        ) {

            throw new Exception(
                $stmt->error
            );

        }


        $conn->commit();


        jsonResponse(
            true,
            'Biometric registered successfully',
            [
                'employee_id' =>
                    $employeeId,

                'template_length' =>
                    strlen($fingerprint)
            ]
        );


    } catch (
        Throwable $e
    ) {


        $conn->rollback();


        jsonResponse(
            false,
            'Failed to register biometric: ' .
            $e->getMessage()
        );

    }

}


/*==================================================
 REMOVE BIOMETRIC
==================================================*/

if ($action === 'remove') {


    $input =
        readJson();


    $employeeId =
        trim(
            (string)(
                $input['employee_id']
                ?? ''
            )
        );


    if (
        $employeeId === ''
    ) {

        jsonResponse(
            false,
            'Employee ID required'
        );

    }


    if (
        !employeeBelongsToBranch(
            $conn,
            $employeeId,
            $branchId
        )
    ) {

        jsonResponse(
            false,
            'Employee not found in your branch'
        );

    }


    $stmt =
        $conn->prepare("

            UPDATE employee_biometrics

            SET status = 'Unregistered'

            WHERE employee_id = ?

            AND status = 'Registered'

        ");


    if (!$stmt) {

        jsonResponse(
            false,
            $conn->error
        );

    }


    $stmt->bind_param(
        's',
        $employeeId
    );


    if (
        !$stmt->execute()
    ) {

        jsonResponse(
            false,
            $stmt->error
        );

    }


    jsonResponse(
        true,
        'Biometric removed'
    );

}


/*==================================================
 VERIFY / RECORD ATTENDANCE
==================================================*/

if ($action === 'verify') {


    $input =
        readJson();


    $employeeId =
        trim(
            (string)(
                $input['employee_id']
                ?? ''
            )
        );


    /*
    Accept both:

    type
    field

    because different JS versions
    use different names.
    */

    $type =
        strtolower(
            trim(
                (string)(
                    $input['type']
                    ??
                    $input['field']
                    ??
                    ''
                )
            )
        );


    /*
    DB uses break_end.
    Some old JS uses break_out.
    */

    if (
        $type === 'break_out'
    ) {

        $type =
            'break_end';

    }


    if (
        $employeeId === '' ||
        $type === ''
    ) {

        jsonResponse(
            false,
            'Missing attendance data'
        );

    }


    $allowed = [

        'time_in',
        'break_in',
        'break_end',
        'time_out'

    ];


    if (
        !in_array(
            $type,
            $allowed,
            true
        )
    ) {

        jsonResponse(
            false,
            'Invalid attendance type'
        );

    }


    if (
        !employeeBelongsToBranch(
            $conn,
            $employeeId,
            $branchId
        )
    ) {

        jsonResponse(
            false,
            'Employee not found in your branch'
        );

    }


    $now =
        new DateTimeImmutable(
            'now',
            new DateTimeZone(
                'Asia/Manila'
            )
        );


    $date =
        $now->format(
            'Y-m-d'
        );


    /*
    The active schedule belongs to the employee currently assigned
    to the shift. After a reliever is assigned, this lookup therefore
    resolves to the reliever's employee_id, not the employee on leave.
    */

    $scheduleCheck = $conn->prepare("
        SELECT schedule_id, start_time, end_time, schedule_status
        FROM schedules
        WHERE employee_id = ?
          AND branch_id = ?
          AND schedule_date = ?
        ORDER BY schedule_id DESC
        LIMIT 1
    ");

    if (!$scheduleCheck) {
        jsonResponse(false, 'Unable to verify scheduled shift: ' . $conn->error);
    }

    $scheduleCheck->bind_param('sis', $employeeId, $branchId, $date);

    if (!$scheduleCheck->execute()) {
        $scheduleCheck->close();
        jsonResponse(false, 'Unable to verify scheduled shift.');
    }

    $activeSchedule = $scheduleCheck->get_result()->fetch_assoc();
    $scheduleCheck->close();

    if (
        !$activeSchedule ||
        strtolower(trim((string)($activeSchedule['schedule_status'] ?? ''))) !== 'scheduled'
    ) {
        jsonResponse(
            false,
            'No active scheduled shift exists for this employee today.',
            [
                'employee_id' => $employeeId,
                'attendance_date' => $date
            ]
        );
    }

    $leaveCheck = $conn->prepare("
        SELECT 1
        FROM leave_requests
        WHERE employee_id = ?
          AND LOWER(TRIM(status)) = 'approved'
          AND ? BETWEEN start_date AND end_date
        LIMIT 1
    ");

    if (!$leaveCheck) {
        jsonResponse(false, 'Unable to verify approved leave.');
    }

    $leaveCheck->bind_param('ss', $employeeId, $date);

    if (!$leaveCheck->execute()) {
        $leaveCheck->close();
        jsonResponse(false, 'Unable to verify approved leave.');
    }

    $isOnLeave = $leaveCheck->get_result()->num_rows > 0;
    $leaveCheck->close();

    if ($isOnLeave) {
        jsonResponse(
            false,
            'Attendance is disabled because this employee is on approved leave.'
        );
    }

    $current =
        $now->format(
            'Y-m-d H:i:s'
        );


    /*
    GET TODAY'S ATTENDANCE
    */

    $attendanceStmt =
        $conn->prepare("

            SELECT

                attendance_id,
                time_in,
                break_in,
                break_end,
                time_out

            FROM attendance

            WHERE employee_id = ?

            AND attendance_date = ?

            LIMIT 1

        ");


    if (!$attendanceStmt) {

        jsonResponse(
            false,
            $conn->error
        );

    }


    $attendanceStmt->bind_param(
        'ss',
        $employeeId,
        $date
    );


    $attendanceStmt->execute();


    $attendance =
        $attendanceStmt
            ->get_result()
            ->fetch_assoc();


    /*
    TIME IN
    */

    if (
        $type === 'time_in'
    ) {


        if (
            $attendance &&
            !empty(
                $attendance['time_in']
            )
        ) {

            jsonResponse(
                false,
                'Time-in already recorded'
            );

        }


        $stmt =
            $conn->prepare("

                INSERT INTO attendance

                (
                    employee_id,
                    attendance_date,
                    time_in,
                    status,
                    recorded_by
                )

                VALUES

                (
                    ?,
                    ?,
                    ?,
                    'Present',
                    ?
                )

                ON DUPLICATE KEY UPDATE

                    time_in =
                        VALUES(time_in),

                    recorded_by =
                        VALUES(recorded_by)

            ");


        if (!$stmt) {

            jsonResponse(
                false,
                $conn->error
            );

        }


        $stmt->bind_param(
            'sssi',
            $employeeId,
            $date,
            $current,
            $managerId
        );


        if (
            !$stmt->execute()
        ) {

            jsonResponse(
                false,
                $stmt->error
            );

        }


        jsonResponse(
            true,
            'Time-in recorded',
            [
                'employee_id' =>
                    $employeeId,

                'type' =>
                    $type,

                'time' =>
                    $current
            ]
        );

    }


    /*
    BREAK IN / BREAK END
    */

    if (
        $type === 'break_in' ||
        $type === 'break_end'
    ) {


        if (!$attendance) {

            jsonResponse(
                false,
                'No time-in record exists for today'
            );

        }


        $column =
            $type === 'break_in'
            ? 'break_in'
            : 'break_end';


        $stmt =
            $conn->prepare("

                UPDATE attendance

                SET

                    {$column} = ?,

                    recorded_by = ?

                WHERE employee_id = ?

                AND attendance_date = ?

            ");


        if (!$stmt) {

            jsonResponse(
                false,
                $conn->error
            );

        }


        $stmt->bind_param(
            'siss',
            $current,
            $managerId,
            $employeeId,
            $date
        );


        if (
            !$stmt->execute()
        ) {

            jsonResponse(
                false,
                $stmt->error
            );

        }


        jsonResponse(
            true,
            strtoupper(
                str_replace(
                    '_',
                    ' ',
                    $type
                )
            ) . ' recorded',
            [
                'type' =>
                    $type,

                'time' =>
                    $current
            ]
        );

    }


    /*
    TIME OUT
    */

    $get =
        $conn->prepare("

            SELECT

                time_in,
                break_in,
                break_end

            FROM attendance

            WHERE employee_id = ?

            AND attendance_date = ?

            LIMIT 1

        ");


    if (!$get) {

        jsonResponse(
            false,
            $conn->error
        );

    }


    $get->bind_param(
        'ss',
        $employeeId,
        $date
    );


    $get->execute();


    $attendance =
        $get
            ->get_result()
            ->fetch_assoc();


    if (
        !$attendance ||
        empty(
            $attendance['time_in']
        )
    ) {

        jsonResponse(
            false,
            'Cannot time out without a time-in'
        );

    }


    $startTs =
        strtotime(
            $attendance['time_in']
        );


    $endTs =
        strtotime(
            $current
        );


    if (
        $endTs < $startTs
    ) {

        jsonResponse(
            false,
            'Invalid time-out time'
        );

    }


    $total =
        (
            $endTs -
            $startTs
        ) / 3600;


    /*
    DEDUCT BREAK
    */

    if (
        !empty(
            $attendance['break_in']
        )
        &&
        !empty(
            $attendance['break_end']
        )
    ) {


        $breakSeconds =
            strtotime(
                $attendance['break_end']
            )
            -
            strtotime(
                $attendance['break_in']
            );


        if (
            $breakSeconds > 0
        ) {

            $total -=
                $breakSeconds / 3600;

        }

    }


    $total =
        max(
            0,
            round(
                $total,
                2
            )
        );


    /*
    CALCULATE OVERTIME
    */

    $ot = 0.0;


    $scheduleStmt =
        $conn->prepare("

            SELECT end_time

            FROM schedules

            WHERE employee_id = ?

            AND schedule_date = ?

            LIMIT 1

        ");


    if ($scheduleStmt) {


        $scheduleStmt->bind_param(
            'ss',
            $employeeId,
            $date
        );


        $scheduleStmt->execute();


        $schedule =
            $scheduleStmt
                ->get_result()
                ->fetch_assoc();


        if (
            !empty(
                $schedule['end_time']
            )
            &&
            $schedule['end_time']
            !==
            '00:00:00'
        ) {


            $scheduledEnd =
                strtotime(
                    $date .
                    ' ' .
                    $schedule['end_time']
                );


            /*
            Overnight shift such as:

            10:00 PM → 06:00 AM
            */

            if (
                $scheduledEnd <=
                strtotime(
                    $date .
                    ' 12:00:00'
                )
            ) {

                $scheduledEnd +=
                    86400;

            }


            if (
                $endTs >
                $scheduledEnd
            ) {

                $ot =
                    round(
                        (
                            $endTs -
                            $scheduledEnd
                        ) / 3600,
                        2
                    );

            }

        }

    }


    $stmt =
        $conn->prepare("

            UPDATE attendance

            SET

                time_out = ?,

                total_hours = ?,

                ot_hours = ?,

                recorded_by = ?

            WHERE employee_id = ?

            AND attendance_date = ?

        ");


    if (!$stmt) {

        jsonResponse(
            false,
            $conn->error
        );

    }


    $stmt->bind_param(
        'sddiss',
        $current,
        $total,
        $ot,
        $managerId,
        $employeeId,
        $date
    );


    if (
        !$stmt->execute()
    ) {

        jsonResponse(
            false,
            $stmt->error
        );

    }


    jsonResponse(
        true,
        'Time-out recorded',
        [
            'type' =>
                $type,

            'time' =>
                $current,

            'total_hours' =>
                $total,

            'ot_hours' =>
                $ot
        ]
    );

}


jsonResponse(
    false,
    'Invalid action'
);

?>