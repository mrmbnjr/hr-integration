<?php

error_reporting(E_ALL);

ini_set('display_errors', 0);

session_start();

header("Content-Type: application/json");

require_once "../../config/database.php";

/*
==================================================
ADMIN ACCESS
==================================================
*/

if (
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin'
) {

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);

    exit;

}

$user_id = $_SESSION['user_id'] ?? 0;

$action = $_GET['action'] ?? "";

/*
==================================================
JSON ERROR HANDLER
==================================================
*/

function adminJsonResponse(
    bool $success,
    string $message = '',
    array $extra = []
) {

    echo json_encode(
        array_merge(
            [
                "success" => $success,
                "message" => $message
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

/*
==================================================
LOAD BRANCHES
==================================================
*/

if ($action === "branches") {

    $result = $conn->query("

        SELECT

            branch_id,

            branch_name

        FROM branches

        WHERE status = 'Active'

        ORDER BY branch_name ASC

    ");

    if (!$result) {

        adminJsonResponse(
            false,
            "Failed to load branches: " . $conn->error
        );

    }

    $branches = [];

    while ($row = $result->fetch_assoc()) {

        $branches[] = $row;

    }

    adminJsonResponse(
        true,
        '',
        [
            "branches" => $branches
        ]
    );

}

/*
==================================================
LOAD SHIFT TYPES
==================================================
*/

if ($action === "shifts") {

    $result = $conn->query("

        SELECT

            shift_type_id,

            shift_name,

            start_time,

            end_time,

            break_minutes

        FROM shift_types

        WHERE status = 'Active'

        ORDER BY start_time ASC

    ");

    if (!$result) {

        adminJsonResponse(
            false,
            "Failed to load shifts: " . $conn->error
        );

    }

    $shifts = [];

    while ($row = $result->fetch_assoc()) {

        $shifts[] = $row;

    }

    adminJsonResponse(
        true,
        '',
        [
            "data" => $shifts
        ]
    );

}

/*
==================================================
LOAD WEEKLY SCHEDULE
==================================================
*/

if ($action === "schedule") {

    $branch_id = (int)(
        $_GET['branch_id'] ?? 0
    );

    /*
    --------------------------------------------------
    GET WEEK START
    --------------------------------------------------
    */

    $week =

        $_GET['weekStart']

        ??

        $_GET['week']

        ??

        date("Y-m-d");

    $timestamp = strtotime($week);

    if ($timestamp === false) {

        adminJsonResponse(
            false,
            "Invalid week date"
        );

    }

    /*
    --------------------------------------------------
    ALWAYS NORMALIZE TO MONDAY
    --------------------------------------------------
    */

    $dayNumber = (int)date(
        "N",
        $timestamp
    );

    $weekStartTimestamp = strtotime(
        "-" . ($dayNumber - 1) . " days",
        $timestamp
    );

    $weekStart = date(
        "Y-m-d",
        $weekStartTimestamp
    );

    $weekEnd = date(
        "Y-m-d",
        strtotime(
            "+6 days",
            $weekStartTimestamp
        )
    );

    /*
    --------------------------------------------------
    BRANCH FILTER
    --------------------------------------------------
    */

    $whereBranch = "";

    $params = [
        $weekStart,
        $weekEnd
    ];

    $types = "ss";

    if ($branch_id > 0) {

        $whereBranch = "

            AND e.branch_id = ?

        ";

        $params[] = $branch_id;

        $types .= "i";

    }

    /*
    --------------------------------------------------
    GET EMPLOYEES + SCHEDULES
    --------------------------------------------------
    */

    $stmt = $conn->prepare("

        SELECT

            e.employee_id,

            e.first_name,

            e.last_name,

            e.branch_id,

            s.schedule_id,

            DATE_FORMAT(
                s.schedule_date,
                '%Y-%m-%d'
            ) AS schedule_date,

            s.day_name,

            s.shift_type,

            s.shift_type_id,

            s.start_time,

            s.end_time,

            s.break_start,

            s.break_end,

            s.schedule_status,

            s.time_in,

            s.time_out,

            (
                SELECT COUNT(*)
                FROM schedule_replacements sr
                WHERE sr.schedule_id = s.schedule_id
                  AND sr.status IN ('Pending', 'Approved', 'Completed')
            ) AS reliever_assigned

        FROM employees e

        LEFT JOIN schedules s

            ON e.employee_id = s.employee_id

            AND s.schedule_date
                BETWEEN ? AND ?

        WHERE

            e.status = 'Active'

            $whereBranch

        ORDER BY

            e.first_name ASC,

            e.last_name ASC,

            s.schedule_date ASC

    ");

    if (!$stmt) {

        adminJsonResponse(
            false,
            "Failed to prepare schedule query: " .
            $conn->error
        );

    }

    $stmt->bind_param(
        $types,
        ...$params
    );

    if (!$stmt->execute()) {

        adminJsonResponse(
            false,
            "Failed to load schedule: " .
            $stmt->error
        );

    }

    $result = $stmt->get_result();

    $employees = [];

    while (
        $row = $result->fetch_assoc()
    ) {

        $employeeId =
            $row['employee_id'];

        if (
            !isset(
                $employees[$employeeId]
            )
        ) {

            $employees[$employeeId] = [

                "employee_id" =>
                    $employeeId,

                "first_name" =>
                    $row['first_name'],

                "last_name" =>
                    $row['last_name'],

                "branch_id" =>
                    $row['branch_id'],

                "relievers" =>
                    [],

                "days" =>
                    []

            ];

        }

/*
--------------------------------------------------
ONLY ADD ACTUAL SCHEDULE ROWS
--------------------------------------------------
*/

if (!empty($row['schedule_date'])) {

    $employees[$employeeId]['days'][] = [

        "schedule_id" =>
            $row['schedule_id'],

        "date" =>
            $row['schedule_date'],

        // Check if a reliever is already assigned for this date
        "reliever_assigned" =>
            (int)($row['reliever_assigned'] ?? 0) > 0,

        "day_name" =>
            $row['day_name'],

        "shift" =>
            $row['shift_type'],

        "shift_type" =>
            $row['shift_type'],

        "shift_type_id" =>
            $row['shift_type_id'],

        "start" =>
            !empty($row['start_time'])
                ? date("g:i A", strtotime($row['start_time']))
                : null,

        "end" =>
            !empty($row['end_time'])
                ? date("g:i A", strtotime($row['end_time']))
                : null,

        "start_time" =>
            !empty($row['start_time'])
                ? date("g:i A", strtotime($row['start_time']))
                : null,

        "end_time" =>
            !empty($row['end_time'])
                ? date("g:i A", strtotime($row['end_time']))
                : null,

        "break_start" =>
            $row['break_start'],

        "break_end" =>
            $row['break_end'],

        "status" =>
            $row['schedule_status'],

        "time_in" =>
            $row['time_in'],

        "time_out" =>
            $row['time_out']

    ];

}

}

$stmt->close();
    /*
    ==================================================
    GET APPROVED LEAVES
    ==================================================
    */

    $leaveSql = "

        SELECT

            l.employee_id,

            DATE_FORMAT(
                l.start_date,
                '%Y-%m-%d'
            ) AS start_date,

            DATE_FORMAT(
                l.end_date,
                '%Y-%m-%d'
            ) AS end_date,

            lt.leave_type_name

        FROM leave_requests l

        INNER JOIN employees e

            ON e.employee_id =
                l.employee_id

        LEFT JOIN leave_types lt

            ON lt.leave_type_id =
                l.leave_type_id

        WHERE

            e.status = 'Active'

            AND l.status = 'Approved'

            AND l.start_date <= ?

            AND l.end_date >= ?

    ";

    $leaveParams = [
        $weekEnd,
        $weekStart
    ];

    $leaveTypes = "ss";

    if ($branch_id > 0) {

        $leaveSql .= "

            AND e.branch_id = ?

        ";

        $leaveParams[] =
            $branch_id;

        $leaveTypes .= "i";

    }

    $leaveStmt = $conn->prepare(
        $leaveSql
    );

    if ($leaveStmt) {

        $leaveStmt->bind_param(
            $leaveTypes,
            ...$leaveParams
        );

        if (
            $leaveStmt->execute()
        ) {

            $leaveResult =
                $leaveStmt->get_result();

            while (
                $leave =
                $leaveResult->fetch_assoc()
            ) {

                $employeeId =
                    $leave['employee_id'];

                if (
                    !isset(
                        $employees[
                            $employeeId
                        ]
                    )
                ) {

                    continue;

                }

                $leaveStart =
                    new DateTime(
                        $leave['start_date']
                    );

                $leaveEnd =
                    new DateTime(
                        $leave['end_date']
                    );

                $currentDate =
                    new DateTime(
                        $weekStart
                    );

                $finalDate =
                    new DateTime(
                        $weekEnd
                    );

                while (
                    $currentDate <=
                    $finalDate
                ) {

                    $currentDateString =
                        $currentDate->format(
                            'Y-m-d'
                        );

                    if (
                        $currentDateString >=
                            $leave['start_date']
                        &&
                        $currentDateString <=
                            $leave['end_date']
                    ) {

                        $foundIndex = null;

                        foreach (
                            $employees[
                                $employeeId
                            ]['days']
                            as $index =>
                            $day
                        ) {

                            if (
                                ($day['date'] ?? '') ===
                                $currentDateString
                            ) {

                                $foundIndex =
                                    $index;

                                break;

                            }

                        }

                        $leaveDay = [

                            "schedule_id" =>
                                $foundIndex !== null
                                ?
                                (
                                    $employees[
                                        $employeeId
                                    ]['days'][
                                        $foundIndex
                                    ]['schedule_id']
                                    ??
                                    null
                                )
                                :
                                null,

                            "date" =>
                                $currentDateString,

                            "day_name" =>
                                $currentDate->format(
                                    'l'
                                ),

                            "shift" =>
                                null,

                            "shift_type" =>
                                null,

                            "shift_type_id" =>
                                null,

                            "start" =>
                                null,

                            "end" =>
                                null,

                            "start_time" =>
                                null,

                            "end_time" =>
                                null,

                            "break_start" =>
                                null,

                            "break_end" =>
                                null,

                            "status" =>
                                "Leave",

                            "leave_type" =>
                                $leave[
                                    'leave_type_name'
                                ]
                                ??
                                "Leave",

                            "time_in" =>
                                null,

                            "time_out" =>
                                null

                        ];

                        if (
                            $foundIndex !== null
                        ) {

                            $employees[
                                $employeeId
                            ]['days'][
                                $foundIndex
                            ] = $leaveDay;

                        } else {

                            $employees[
                                $employeeId
                            ]['days'][] =
                                $leaveDay;

                        }

                    }

                    $currentDate->modify(
                        '+1 day'
                    );

                }

            }

        }

        $leaveStmt->close();

    }

    /*
    ==================================================
    SORT DAYS
    ==================================================
    */

    foreach (
        $employees as
        &$employee
    ) {

        usort(
            $employee['days'],
            function (
                $a,
                $b
            ) {

                return strcmp(
                    $a['date'] ?? '',
                    $b['date'] ?? ''
                );

            }
        );

    }

    unset($employee);

    /*
    ==================================================
    GET TWO RELIEVERS
    ==================================================
    */

    foreach (
        $employees as
        &$employee
    ) {

        /*
        --------------------------------------------------
        ONLY PROVIDE RELIEVERS IF THE EMPLOYEE
        HAS A GENERATED SCHEDULE THIS WEEK
        --------------------------------------------------
        */

        if (
            empty(
                $employee['days']
            )
        ) {

            $employee['relievers'] = [];

            continue;

        }

        $hasGeneratedSchedule =
            false;

        foreach (
            $employee['days']
            as $day
        ) {

            if (
                !empty(
                    $day['schedule_id']
                )
            ) {

                $hasGeneratedSchedule =
                    true;

                break;

            }

        }

        if (
            !$hasGeneratedSchedule
        ) {

            $employee['relievers'] = [];

            continue;

        }

        $relieverQuery =
            $conn->prepare("

                SELECT

                    e.employee_id,

                    e.first_name,

                    e.last_name,

                    e.branch_id

                FROM employees e

                WHERE

                    e.status = 'Active'

                    AND e.employee_id != ?

                ORDER BY

                    CASE

                        WHEN e.branch_id = ?

                        THEN 0

                        ELSE 1

                    END,

                    e.first_name ASC,

                    e.last_name ASC

                LIMIT 2

            ");

        if (
            $relieverQuery
        ) {

            $relieverQuery->bind_param(

                "si",

                $employee[
                    'employee_id'
                ],

                $employee[
                    'branch_id'
                ]

            );

            $relieverQuery->execute();

            $relieverResult =
                $relieverQuery->get_result();

            $employee[
                'relievers'
            ] =
                $relieverResult->fetch_all(
                    MYSQLI_ASSOC
                );

            $relieverQuery->close();

        }

    }

    unset($employee);

    /*
    ==================================================
    RETURN SCHEDULE
    ==================================================
    */

    adminJsonResponse(
        true,
        '',
        [

            "schedule" =>
                array_values(
                    $employees
                ),

            "data" =>
                array_values(
                    $employees
                ),

            "weekStart" =>
                $weekStart,

            "weekEnd" =>
                $weekEnd

        ]
    );

}

/*
==================================================
GENERATE SCHEDULE
==================================================
*/

if ($action === "generate") {

    $rawInput =
        file_get_contents(
            "php://input"
        );

    $input =
        json_decode(
            $rawInput,
            true
        );

    if (
        !is_array($input)
    ) {

        $input = [];

    }

    /*
    --------------------------------------------------
    BRANCH
    --------------------------------------------------
    */

    $branch_id =
        (int)(
            $input['branch_id']
            ??
            0
        );

    if (
        $branch_id <= 0
    ) {

        adminJsonResponse(
            false,
            "Please select a branch before generating the schedule."
        );

    }

    /*
    --------------------------------------------------
    DATE / WEEK START
    --------------------------------------------------
    */

    $requestedDate =

        $input['date']

        ??

        $input['weekStart']

        ??

        date("Y-m-d");

    $timestamp =
        strtotime(
            $requestedDate
        );

    if (
        $timestamp === false
    ) {

        adminJsonResponse(
            false,
            "Invalid schedule date."
        );

    }

    /*
    --------------------------------------------------
    ALWAYS GENERATE FROM MONDAY
    --------------------------------------------------
    */

    $dayNumber =
        (int)date(
            "N",
            $timestamp
        );

    $weekStartTimestamp =
        strtotime(
            "-" .
            ($dayNumber - 1) .
            " days",
            $timestamp
        );

    $startDate =
        date(
            "Y-m-d",
            $weekStartTimestamp
        );

    $endDate =
        date(
            "Y-m-d",
            strtotime(
                "+6 days",
                $weekStartTimestamp
            )
        );

    /*
    --------------------------------------------------
    GET ACTIVE EMPLOYEES
    --------------------------------------------------
    */

    $employeeStmt =
        $conn->prepare("

            SELECT

                employee_id,

                branch_id

            FROM employees

            WHERE

                branch_id = ?

                AND status = 'Active'

            ORDER BY employee_id ASC

        ");

    if (
        !$employeeStmt
    ) {

        adminJsonResponse(
            false,
            "Failed to load employees: " .
            $conn->error
        );

    }

    $employeeStmt->bind_param(
        "i",
        $branch_id
    );

    if (
        !$employeeStmt->execute()
    ) {

        adminJsonResponse(
            false,
            "Failed to load employees: " .
            $employeeStmt->error
        );

    }

    $employeeResult =
        $employeeStmt->get_result();

    $employees =
        $employeeResult->fetch_all(
            MYSQLI_ASSOC
        );

    $employeeStmt->close();

    if (
        empty($employees)
    ) {

        adminJsonResponse(
            false,
            "No active employees found in the selected branch."
        );

    }

    /*
    --------------------------------------------------
    GET ACTIVE SHIFTS
    --------------------------------------------------
    */

    $shiftResult =
        $conn->query("

            SELECT

                shift_type_id,

                shift_name,

                start_time,

                end_time

            FROM shift_types

            WHERE

                status = 'Active'

                AND shift_type_id IN (
                    1,
                    2,
                    3
                )

            ORDER BY
                shift_type_id ASC

        ");

    if (
        !$shiftResult
    ) {

        adminJsonResponse(
            false,
            "Failed to load shift types: " .
            $conn->error
        );

    }

    $shifts = [];

    while (
        $shift =
        $shiftResult->fetch_assoc()
    ) {

        $shifts[] =
            $shift;

    }

    if (
        empty($shifts)
    ) {

        adminJsonResponse(
            false,
            "No active AM/NOON/PM shifts found."
        );

    }

    /*
    --------------------------------------------------
    CHECK LEAVE
    --------------------------------------------------
    */

    $leaveStmt =
        $conn->prepare("

            SELECT

                leave_type_id

            FROM leave_requests

            WHERE

                employee_id = ?

                AND status = 'Approved'

                AND ? BETWEEN
                    start_date
                    AND end_date

            LIMIT 1

        ");

    if (
        !$leaveStmt
    ) {

        adminJsonResponse(
            false,
            "Failed to prepare leave check: " .
            $conn->error
        );

    }

    /*
    --------------------------------------------------
    START TRANSACTION
    --------------------------------------------------
    */

    $conn->begin_transaction();

    $saved = 0;

    try {

        /*
        --------------------------------------------------
        GENERATE 7 DAYS
        --------------------------------------------------
        */

        foreach (
            $employees as
            $employee
        ) {

            $employeeId =
                $employee[
                    'employee_id'
                ];

            $branchId =
                (int)$employee[
                    'branch_id'
                ];

            for (
                $i = 0;
                $i < 7;
                $i++
            ) {

                $date =
                    date(
                        "Y-m-d",
                        strtotime(
                            "+" . $i . " days",
                            $weekStartTimestamp
                        )
                    );

                $dayName =
                    date(
                        "l",
                        strtotime($date)
                    );

                /*
                --------------------------------------------------
                CHECK APPROVED LEAVE
                --------------------------------------------------
                */

                $leaveStmt->bind_param(
                    "ss",
                    $employeeId,
                    $date
                );

                $leaveStmt->execute();

                $leaveResult =
                    $leaveStmt->get_result();

                $leaveRow =
                    $leaveResult->fetch_assoc();

                if (
                    $leaveRow
                ) {
                    // Keep the planned shift on Leave rows so a reliever can
                    // inherit the correct shift without changing the UI.
                    if (empty($shifts)) {
                        throw new Exception("No shifts are configured; cannot preserve shift details for leave.");
                    }
                    $leaveShiftIndex = ($i + (int)$employee['employee_id']) % count($shifts);
                    $leaveShiftData = $shifts[$leaveShiftIndex];
                    $leaveShiftId = (int)$leaveShiftData['shift_type_id'];
                    $leaveShiftName = strtoupper((string)$leaveShiftData['shift_name']);
                    $leaveShiftCode = $leaveShiftId === 1 ? 'AM' : ($leaveShiftId === 3 ? 'NOON' : 'PM');
                    $leaveStartTime = (string)$leaveShiftData['start_time'];
                    $leaveEndTime = (string)$leaveShiftData['end_time'];

                    /*
                    --------------------------------------------------
                    PRESERVE LEAVE STATUS AND SHIFT DETAILS
                    --------------------------------------------------
                    */

                    $existingLeaveStmt =
                        $conn->prepare("

                            SELECT
                                schedule_id

                            FROM schedules

                            WHERE
                                employee_id = ?

                                AND schedule_date = ?

                            LIMIT 1

                        ");

                    if (
                        !$existingLeaveStmt
                    ) {

                        throw new Exception(
                            $conn->error
                        );

                    }

                    $existingLeaveStmt->bind_param(
                        "ss",
                        $employeeId,
                        $date
                    );

                    $existingLeaveStmt->execute();

                    $existingLeave =
                        $existingLeaveStmt
                            ->get_result()
                            ->fetch_assoc();

                    $existingLeaveStmt->close();

                    if (
                        $existingLeave
                    ) {

                        $updateLeave =
                            $conn->prepare("

                                UPDATE schedules
                                SET
                                    shift_type = COALESCE(shift_type, ?),
                                    shift_type_id = COALESCE(shift_type_id, ?),
                                    start_time = COALESCE(start_time, ?),
                                    end_time = COALESCE(end_time, ?),
                                    schedule_status = 'Leave',
                                    updated_at = CURRENT_TIMESTAMP
                                WHERE schedule_id = ?

                            ");

                        if (
                            !$updateLeave
                        ) {

                            throw new Exception(
                                $conn->error
                            );

                        }

                        $scheduleId =
                            (int)$existingLeave[
                                'schedule_id'
                            ];

                        $updateLeave->bind_param(
                            "sissi",
                            $leaveShiftCode,
                            $leaveShiftId,
                            $leaveStartTime,
                            $leaveEndTime,
                            $scheduleId
                        );

                        if (
                            !$updateLeave->execute()
                        ) {

                            throw new Exception(
                                $updateLeave->error
                            );

                        }

                        $updateLeave->close();

                    } else {

                        /*
                        --------------------------------------------------
                        CREATE LEAVE SCHEDULE ROW
                        --------------------------------------------------
                        */

                        $insertLeave =
                            $conn->prepare("

                                INSERT INTO schedules

                                (

                                    employee_id,

                                    branch_id,

                                    schedule_date,

                                    day_name,

                                    shift_type,

                                    shift_type_id,

                                    start_time,

                                    end_time,

                                    schedule_status,

                                    created_by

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
                                    ?,
                                    'Leave',
                                    ?

                                )

                            ");

                        if (
                            !$insertLeave
                        ) {

                            throw new Exception(
                                $conn->error
                            );

                        }

                        $insertLeave->bind_param(
                            "sisssissi",
                            $employeeId,
                            $branchId,
                            $date,
                            $dayName,
                            $leaveShiftCode,
                            $leaveShiftId,
                            $leaveStartTime,
                            $leaveEndTime,
                            $user_id
                        );

                        if (
                            !$insertLeave->execute()
                        ) {

                            throw new Exception(
                                $insertLeave->error
                            );

                        }

                        $insertLeave->close();

                    }

                    $saved++;

                    continue;

                }

                /*
                --------------------------------------------------
                ROTATING SHIFT
                --------------------------------------------------
                */

                $shiftIndex =
                    (
                        $i +
                        (int)$employee['employee_id']
                    ) %
                    count($shifts);

                $shiftData =
                    $shifts[
                        $shiftIndex
                    ];

                $shiftId =
                    (int)$shiftData[
                        'shift_type_id'
                    ];

                $shiftName =
                    strtoupper(
                        (string)
                        $shiftData[
                            'shift_name'
                        ]
                    );

                if (
                    $shiftId === 1
                ) {

                    $shiftCode =
                        "AM";

                } elseif (
                    $shiftId === 3
                ) {

                    $shiftCode =
                        "NOON";

                } else {

                    $shiftCode =
                        "PM";

                }

                $startTime =
                    $shiftData[
                        'start_time'
                    ];

                $endTime =
                    $shiftData[
                        'end_time'
                    ];

                /*
                --------------------------------------------------
                EXISTING SCHEDULE
                --------------------------------------------------
                */

                $existingStmt =
                    $conn->prepare("

                        SELECT

                            schedule_id

                        FROM schedules

                        WHERE

                            employee_id = ?

                            AND schedule_date = ?

                        LIMIT 1

                    ");

                if (
                    !$existingStmt
                ) {

                    throw new Exception(
                        $conn->error
                    );

                }

                $existingStmt->bind_param(
                    "ss",
                    $employeeId,
                    $date
                );

                $existingStmt->execute();

                $existing =
                    $existingStmt
                        ->get_result()
                        ->fetch_assoc();

                $existingStmt->close();

                if (
                    $existing
                ) {

                    /*
                    --------------------------------------------------
                    UPDATE
                    --------------------------------------------------
                    */

                    $updateStmt =
                        $conn->prepare("

                            UPDATE schedules

                            SET

                                branch_id = ?,

                                day_name = ?,

                                shift_type = ?,

                                shift_type_id = ?,

                                start_time = ?,

                                end_time = ?,

                                schedule_status =
                                    'Scheduled',

                                updated_at =
                                    CURRENT_TIMESTAMP

                            WHERE

                                schedule_id = ?

                        ");

                    if (
                        !$updateStmt
                    ) {

                        throw new Exception(
                            $conn->error
                        );

                    }

                    $scheduleId =
                        (int)$existing[
                            'schedule_id'
                        ];

                    $updateStmt->bind_param(

                        "ississi",

                        $branchId,

                        $dayName,

                        $shiftCode,

                        $shiftId,

                        $startTime,

                        $endTime,

                        $scheduleId

                    );

                    if (
                        !$updateStmt->execute()
                    ) {

                        throw new Exception(
                            $updateStmt->error
                        );

                    }

                    $updateStmt->close();

                } else {

                    /*
                    --------------------------------------------------
                    INSERT
                    --------------------------------------------------
                    */

                    $insertStmt =
                        $conn->prepare("

                            INSERT INTO schedules

                            (

                                employee_id,

                                branch_id,

                                schedule_date,

                                day_name,

                                shift_type,

                                shift_type_id,

                                start_time,

                                end_time,

                                schedule_status,

                                created_by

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
                                ?,
                                'Scheduled',
                                ?

                            )

                        ");

                    if (
                        !$insertStmt
                    ) {

                        throw new Exception(
                            $conn->error
                        );

                    }

                    $insertStmt->bind_param(

                        "sisssissi",

                        $employeeId,

                        $branchId,

                        $date,

                        $dayName,

                        $shiftCode,

                        $shiftId,

                        $startTime,

                        $endTime,

                        $user_id

                    );

                    if (
                        !$insertStmt->execute()
                    ) {

                        throw new Exception(
                            $insertStmt->error
                        );

                    }

                    $insertStmt->close();

                }

                $saved++;

            }

        }

        $leaveStmt->close();

        $conn->commit();

        adminJsonResponse(
            true,
            "Schedule generated successfully.",
            [

                "saved" =>
                    $saved,

                "weekStart" =>
                    $startDate,

                "weekEnd" =>
                    $endDate,

                "branch_id" =>
                    $branch_id

            ]
        );

    } catch (
        Throwable $e
    ) {

        $conn->rollback();

        adminJsonResponse(
            false,
            "Failed to generate schedule: " .
            $e->getMessage()
        );

    }

}

/*
==================================================
SAVE SCHEDULE
==================================================
*/

if ($action === "save") {

    $input =
        json_decode(
            file_get_contents(
                "php://input"
            ),
            true
        );

    if (
        !is_array($input)
    ) {

        adminJsonResponse(
            false,
            "Invalid JSON request."
        );

    }

    $schedules =
        $input['schedules']
        ??
        $input['data']
        ??
        [];

    if (
        !is_array($schedules)
    ) {

        adminJsonResponse(
            false,
            "Invalid schedule data."
        );

    }

    $conn->begin_transaction();

    $saved = 0;

    try {

        foreach (
            $schedules as
            $item
        ) {

            $scheduleId =
                (int)(
                    $item[
                        'schedule_id'
                    ]
                    ??
                    0
                );

            if (
                $scheduleId <= 0
            ) {

                continue;

            }

            $shift =
                strtoupper(
                    trim(
                        (string)(
                            $item[
                                'shift'
                            ]
                            ??
                            ''
                        )
                    )
                );

            $startTime =
                $item[
                    'start_time'
                ]
                ??
                $item[
                    'start'
                ]
                ??
                null;

            $endTime =
                $item[
                    'end_time'
                ]
                ??
                $item[
                    'end'
                ]
                ??
                null;

            $status =
                $item[
                    'status'
                ]
                ??
                'Scheduled';

            if (
                $status === 'Leave'
            ) {

                $shift = null;

                $startTime = null;

                $endTime = null;

            }

            $stmt =
                $conn->prepare("

                    UPDATE schedules

                    SET

                        shift_type = ?,

                        start_time = ?,

                        end_time = ?,

                        schedule_status = ?,

                        updated_at =
                            CURRENT_TIMESTAMP

                    WHERE

                        schedule_id = ?

                ");

            if (
                !$stmt
            ) {

                throw new Exception(
                    $conn->error
                );

            }

            $stmt->bind_param(

                "ssssi",

                $shift,

                $startTime,

                $endTime,

                $status,

                $scheduleId

            );

            if (
                !$stmt->execute()
            ) {

                throw new Exception(
                    $stmt->error
                );

            }

            $saved++;

            $stmt->close();

        }

        $conn->commit();

        adminJsonResponse(
            true,
            "Schedule saved successfully.",
            [
                "saved" =>
                    $saved
            ]
        );

    } catch (
        Throwable $e
    ) {

        $conn->rollback();

        adminJsonResponse(
            false,
            "Failed to save schedule: " .
            $e->getMessage()
        );

    }

}
/*
==================================================
LOAD AVAILABLE RELIEVERS
==================================================
*/

if ($action === "relievers") {

    $employeeId = trim((string)($_GET['employee_id'] ?? ''));
    $date = trim((string)($_GET['date'] ?? ''));

    if (
        $employeeId === '' ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
    ) {
        adminJsonResponse(false, "Employee ID and valid date are required.");
    }

    $employeeStmt = $conn->prepare("
        SELECT employee_id, branch_id
        FROM employees
        WHERE employee_id = ?
          AND status = 'Active'
        LIMIT 1
    ");

    if (!$employeeStmt) {
        adminJsonResponse(false, "Unable to prepare employee query: " . $conn->error);
    }

    $employeeStmt->bind_param("s", $employeeId);

    if (!$employeeStmt->execute()) {
        adminJsonResponse(false, "Unable to load employee: " . $employeeStmt->error);
    }

    $employee = $employeeStmt->get_result()->fetch_assoc();
    $employeeStmt->close();

    if (!$employee) {
        adminJsonResponse(false, "Active employee not found.");
    }

    /*
    A reliever must be active, must not be the employee
    on leave, and must not already have a schedule
    on the selected date.
    Admin may select an employee from another branch.
    */

    $relieverStmt = $conn->prepare("
        SELECT
            e.employee_id,
            e.employee_number,
            e.first_name,
            e.middle_name,
            e.last_name,
            e.branch_id,
            b.branch_name
        FROM employees e
        LEFT JOIN branches b
            ON b.branch_id = e.branch_id
        WHERE e.status = 'Active'
          AND e.employee_id <> ?
          AND NOT EXISTS (
              SELECT 1
              FROM schedules s
              WHERE s.employee_id = e.employee_id
                AND s.schedule_date = ?
                AND s.schedule_status IN ('Scheduled', 'Leave')
          )
        ORDER BY
            CASE WHEN e.branch_id = ? THEN 0 ELSE 1 END,
            e.first_name ASC,
            e.last_name ASC
    ");

    if (!$relieverStmt) {
        adminJsonResponse(false, "Unable to prepare reliever query: " . $conn->error);
    }

    $branchId = (int)$employee['branch_id'];

    $relieverStmt->bind_param(
        "ssi",
        $employeeId,
        $date,
        $branchId
    );

    if (!$relieverStmt->execute()) {
        adminJsonResponse(false, "Unable to load relievers: " . $relieverStmt->error);
    }

    $result = $relieverStmt->get_result();
    $relievers = [];

    while ($row = $result->fetch_assoc()) {
        $middleName = trim((string)($row['middle_name'] ?? ''));

        $relievers[] = [
            "employee_id" => $row['employee_id'],
            "employee_number" => $row['employee_number'] ?? '',
            "first_name" => $row['first_name'],
            "middle_name" => $middleName,
            "last_name" => $row['last_name'],
            "full_name" => trim(
                $row['first_name'] . ' ' .
                ($middleName !== '' ? $middleName . ' ' : '') .
                $row['last_name']
            ),
            "branch_id" => (int)$row['branch_id'],
            "branch_name" => $row['branch_name'] ?? ''
        ];
    }

    $relieverStmt->close();

    adminJsonResponse(
        true,
        '',
        [
            "employee_id" => $employeeId,
            "date" => $date,
            "relievers" => $relievers
        ]
    );
}


/*
==================================================
ASSIGN RELIEVER
==================================================
*/

if ($action === "assign_reliever") {

    $input = json_decode(file_get_contents("php://input"), true);

    if (!is_array($input)) {
        adminJsonResponse(false, "Invalid JSON request.");
    }

    $scheduleId = (int)($input['schedule_id'] ?? 0);
    $newEmployeeId = trim((string)($input['new_employee_id'] ?? ''));
    $requestedEmployeeId = trim((string)($input['employee_id'] ?? ''));
    $requestedDate = trim((string)($input['date'] ?? ''));

    if ($scheduleId <= 0 || $newEmployeeId === '') {
        adminJsonResponse(
            false,
            "Schedule ID and reliever employee are required."
        );
    }

    if (
        $requestedDate !== '' &&
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate)
    ) {
        adminJsonResponse(false, "Invalid replacement date.");
    }

    $conn->begin_transaction();

    try {

        /*
        --------------------------------------------------
        1. LOCK AND LOAD THE SELECTED SCHEDULE
        --------------------------------------------------
        */

        $stmt = $conn->prepare("
            SELECT
                schedule_id,
                employee_id,
                branch_id,
                schedule_date,
                day_name,
                shift_type,
                shift_type_id,
                start_time,
                end_time,
                time_in,
                time_out,
                break_start,
                break_end,
                schedule_status,
                notes
            FROM schedules
            WHERE schedule_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        if (!$stmt) {
            throw new Exception("Unable to prepare schedule query: " . $conn->error);
        }

        $stmt->bind_param("i", $scheduleId);

        if (!$stmt->execute()) {
            throw new Exception("Unable to load schedule: " . $stmt->error);
        }

        $current = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$current) {
            throw new Exception("Schedule not found.");
        }

        $originalEmployeeId = (string)$current['employee_id'];
        $scheduleDate = (string)$current['schedule_date'];
        $branchId = (int)$current['branch_id'];

        if (
            $requestedEmployeeId !== '' &&
            $requestedEmployeeId !== $originalEmployeeId
        ) {
            throw new Exception(
                "The selected employee does not match the schedule."
            );
        }

        if (
            $requestedDate !== '' &&
            $requestedDate !== $scheduleDate
        ) {
            throw new Exception(
                "The selected date does not match the schedule."
            );
        }

        /*
--------------------------------------------------
PREVENT A SECOND RELIEVER ASSIGNMENT
--------------------------------------------------
*/

$existingReplacementStmt = $conn->prepare("
    SELECT replacement_id
    FROM schedule_replacements
    WHERE schedule_id = ?
      AND status IN ('Pending', 'Approved', 'Completed')
    LIMIT 1
");

if (!$existingReplacementStmt) {
    throw new Exception(
        "Unable to check existing reliever assignment: " .
        $conn->error
    );
}

$existingReplacementStmt->bind_param("i", $scheduleId);

if (!$existingReplacementStmt->execute()) {
    $error = $existingReplacementStmt->error;
    $existingReplacementStmt->close();

    throw new Exception(
        "Unable to verify existing reliever assignment: " . $error
    );
}

$existingReplacement = $existingReplacementStmt
    ->get_result()
    ->fetch_assoc();

$existingReplacementStmt->close();

if ($existingReplacement) {
    throw new Exception(
        "A reliever has already been assigned to this schedule. " .
        "The assignment can only be made once."
    );
}

        if ($newEmployeeId === $originalEmployeeId) {
            throw new Exception("An employee cannot be their own reliever.");
        }

        /*
        --------------------------------------------------
        2. CONFIRM APPROVED LEAVE
        --------------------------------------------------
        */

        $leaveStmt = $conn->prepare("
            SELECT leave_request_id
            FROM leave_requests
            WHERE employee_id = ?
              AND status = 'Approved'
              AND start_date <= ?
              AND end_date >= ?
            LIMIT 1
        ");

        if (!$leaveStmt) {
            throw new Exception("Unable to prepare leave check: " . $conn->error);
        }

        $leaveStmt->bind_param(
            "sss",
            $originalEmployeeId,
            $scheduleDate,
            $scheduleDate
        );

        if (!$leaveStmt->execute()) {
            throw new Exception("Unable to check approved leave: " . $leaveStmt->error);
        }

        $approvedLeave = $leaveStmt->get_result()->fetch_assoc();
        $leaveStmt->close();

        if (!$approvedLeave) {
            throw new Exception(
                "The original employee has no approved leave on this date."
            );
        }

        /*
        --------------------------------------------------
        3. CONFIRM RELIEVER IS ACTIVE
        --------------------------------------------------
        */

        $relieverStmt = $conn->prepare("
            SELECT employee_id, status, branch_id
            FROM employees
            WHERE employee_id = ?
            LIMIT 1
        ");

        if (!$relieverStmt) {
            throw new Exception("Unable to prepare reliever check: " . $conn->error);
        }

        $relieverStmt->bind_param("s", $newEmployeeId);

        if (!$relieverStmt->execute()) {
            throw new Exception("Unable to check reliever: " . $relieverStmt->error);
        }

        $reliever = $relieverStmt->get_result()->fetch_assoc();
        $relieverStmt->close();

        if (!$reliever || strtolower((string)$reliever['status']) !== 'active') {
            throw new Exception("Reliever not found or inactive.");
        }

        /*
        --------------------------------------------------
        4. CHECK FOR SCHEDULE CONFLICT
        --------------------------------------------------
        */

        $conflictStmt = $conn->prepare("
            SELECT schedule_id
            FROM schedules
            WHERE employee_id = ?
              AND schedule_date = ?
              AND schedule_id <> ?
              LIMIT 1
        ");

        if (!$conflictStmt) {
            throw new Exception("Unable to prepare conflict check: " . $conn->error);
        }

        $conflictStmt->bind_param(
            "ssi",
            $newEmployeeId,
            $scheduleDate,
            $scheduleId
        );

        if (!$conflictStmt->execute()) {
            throw new Exception("Unable to check schedule conflict: " . $conflictStmt->error);
        }

        $conflict = $conflictStmt->get_result()->fetch_assoc();
        $conflictStmt->close();

        if ($conflict) {
            throw new Exception(
                "The selected reliever already has a schedule or leave on " .
                $scheduleDate . "."
            );
        }

        /*
        --------------------------------------------------
        5. VERIFY SHIFT DETAILS BEFORE REASSIGNMENT
        --------------------------------------------------
        Important: do not turn a Leave row with no shift
        into a Scheduled row with blank working hours.
        --------------------------------------------------
        */

        $shiftType = $current['shift_type'];
        $shiftTypeId = $current['shift_type_id'];
        $startTime = $current['start_time'];
        $endTime = $current['end_time'];

        if (
            empty($shiftTypeId) ||
            empty($startTime) ||
            empty($endTime)
        ) {
            throw new Exception(
                "This schedule has no saved shift details. " .
                "Restore or select the original shift before assigning a reliever."
            );
        }

        /*
        --------------------------------------------------
        6. SAVE ORIGINAL SCHEDULE HISTORY
        --------------------------------------------------
        */

        $changedBy = (int)($user_id ?? 0);
        $changeReason = "Reliever assigned for approved leave";

        $historyStmt = $conn->prepare("
            INSERT INTO schedule_history
            (
                schedule_id,
                employee_id,
                branch_id,
                schedule_date,
                shift_type,
                time_in,
                time_out,
                changed_by,
                change_reason
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$historyStmt) {
            throw new Exception("Unable to prepare history insert: " . $conn->error);
        }

        $historyStmt->bind_param(
            "isissssis",
            $scheduleId,
            $originalEmployeeId,
            $branchId,
            $scheduleDate,
            $shiftType,
            $startTime,
            $endTime,
            $changedBy,
            $changeReason
        );

        if (!$historyStmt->execute()) {
            throw new Exception("Unable to save schedule history: " . $historyStmt->error);
        }

        $historyStmt->close();

        /*
        --------------------------------------------------
        7. SAVE REPLACEMENT RECORD
        --------------------------------------------------
        */

        $replacementStatus = "Approved";

        $replacementStmt = $conn->prepare("
            INSERT INTO schedule_replacements
            (
                schedule_id,
                original_employee_id,
                reliever_employee_id,
                replacement_date,
                status
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        if (!$replacementStmt) {
            throw new Exception("Unable to prepare replacement insert: " . $conn->error);
        }

        $replacementStmt->bind_param(
            "issss",
            $scheduleId,
            $originalEmployeeId,
            $newEmployeeId,
            $scheduleDate,
            $replacementStatus
        );

        if (!$replacementStmt->execute()) {
            throw new Exception("Unable to save replacement: " . $replacementStmt->error);
        }

        $replacementId = $replacementStmt->insert_id;
        $replacementStmt->close();

        /*
        --------------------------------------------------
        8. KEEP ORIGINAL LEAVE ROW AND CREATE RELIEVER ROW
        --------------------------------------------------
        Do not change the original schedule employee_id.
        Attendance and Timesheet use schedules as their base rows.
        Keeping both rows lets the original show Leave and the
        reliever show the actual scheduled shift.
        --------------------------------------------------
        */

        $replacementNote = "Reliever for employee " . $originalEmployeeId;

        // Preserve the original employee's schedule as Leave.
        $originalScheduleStmt = $conn->prepare("
            UPDATE schedules
            SET schedule_status = 'Leave',
                updated_at = CURRENT_TIMESTAMP
            WHERE schedule_id = ?
              AND employee_id = ?
              AND schedule_date = ?
        ");
        if (!$originalScheduleStmt) {
            throw new Exception("Unable to preserve original leave schedule: " . $conn->error);
        }
        $originalScheduleStmt->bind_param("iss", $scheduleId, $originalEmployeeId, $scheduleDate);
        if (!$originalScheduleStmt->execute()) {
            throw new Exception("Unable to preserve original leave schedule: " . $originalScheduleStmt->error);
        }
        $originalScheduleStmt->close();

        // Create a separate scheduled row for the reliever by copying the
        // exact shift details from the original leave row.
        $relieverScheduleStmt = $conn->prepare("
            INSERT INTO schedules
                (employee_id, branch_id, schedule_date, day_name,
                 shift_type, time_in, time_out, shift_type_id,
                 start_time, end_time, break_start, break_end,
                 schedule_status, notes, created_by, is_locked)
            SELECT
                ?, branch_id, schedule_date, day_name,
                shift_type, time_in, time_out, shift_type_id,
                start_time, end_time, break_start, break_end,
                'Scheduled',
                CONCAT(
                    COALESCE(notes, ''),
                    CASE WHEN COALESCE(notes, '') = '' THEN '' ELSE ' | ' END,
                    ?
                ),
                created_by, is_locked
            FROM schedules
            WHERE schedule_id = ?
              AND employee_id = ?
              AND schedule_date = ?
        ");
        if (!$relieverScheduleStmt) {
            throw new Exception("Unable to prepare reliever schedule: " . $conn->error);
        }
        $relieverScheduleStmt->bind_param(
            "ssiss",
            $newEmployeeId,
            $replacementNote,
            $scheduleId,
            $originalEmployeeId,
            $scheduleDate
        );
        if (!$relieverScheduleStmt->execute() || $relieverScheduleStmt->affected_rows !== 1) {
            $error = $relieverScheduleStmt->error ?: "Reliever schedule row was not created.";
            $relieverScheduleStmt->close();
            throw new Exception("Unable to create reliever schedule: " . $error);
        }
        $relieverScheduleId = (int)$relieverScheduleStmt->insert_id;
        $relieverScheduleStmt->close();

        /*
        --------------------------------------------------
        9. SYNC BOTH ATTENDANCE RECORDS WITHOUT OVERWRITING PUNCHES
        --------------------------------------------------
        */

        // Original employee: mark Leave only when there are no punches.
        $originalAttendanceStmt = $conn->prepare("
            INSERT INTO attendance
                (employee_id, attendance_date, time_in, break_in, break_end,
                 time_out, total_hours, ot_hours, status)
            VALUES (?, ?, NULL, NULL, NULL, NULL, 0, 0, 'Leave')
            ON DUPLICATE KEY UPDATE
                status = CASE
                    WHEN time_in IS NULL AND break_in IS NULL
                     AND break_end IS NULL AND time_out IS NULL
                    THEN 'Leave'
                    ELSE status
                END
        ");
        if (!$originalAttendanceStmt) {
            throw new Exception("Unable to prepare original leave attendance: " . $conn->error);
        }
        $originalAttendanceStmt->bind_param("ss", $originalEmployeeId, $scheduleDate);
        if (!$originalAttendanceStmt->execute()) {
            $error = $originalAttendanceStmt->error;
            $originalAttendanceStmt->close();
            throw new Exception("Unable to sync original employee leave attendance: " . $error);
        }
        $originalAttendanceStmt->close();

        // Reliever: create a blank attendance row, preserving any existing punches.
        $attendanceStmt = $conn->prepare("
            INSERT INTO attendance
                (employee_id, attendance_date, time_in, break_in, break_end,
                 time_out, total_hours, ot_hours, status)
            VALUES (?, ?, NULL, NULL, NULL, NULL, 0, 0, 'Absent')
            ON DUPLICATE KEY UPDATE
                status = CASE
                    WHEN time_in IS NULL AND break_in IS NULL
                     AND break_end IS NULL AND time_out IS NULL
                    THEN 'Absent'
                    ELSE status
                END
        ");
        if (!$attendanceStmt) {
            throw new Exception("Unable to prepare reliever attendance: " . $conn->error);
        }
        $attendanceStmt->bind_param("ss", $newEmployeeId, $scheduleDate);
        if (!$attendanceStmt->execute()) {
            $error = $attendanceStmt->error;
            $attendanceStmt->close();
            throw new Exception("Unable to sync reliever attendance: " . $error);
        }
        $attendanceStmt->close();

        /*
        --------------------------------------------------
        10. COMMIT TRANSACTION
        --------------------------------------------------
        */

        $conn->commit();

        adminJsonResponse(
            true,
            "Reliever assigned successfully.",
            [
                "schedule_id" => $scheduleId,
                "reliever_schedule_id" => $relieverScheduleId,
                "replacement_id" => $replacementId,
                "original_employee_id" => $originalEmployeeId,
                "new_employee_id" => $newEmployeeId,
                "date" => $scheduleDate,
                "status" => $replacementStatus
            ]
        );

    } catch (Throwable $e) {

        $conn->rollback();

        error_log("ADMIN ASSIGN RELIEVER ERROR: " . $e->getMessage());

        adminJsonResponse(
            false,
            "Failed to assign reliever: " . $e->getMessage()
        );
    }
}


/*
==================================================
UNKNOWN ACTION — MUST BE LAST
==================================================
*/

adminJsonResponse(false, "Invalid schedule API action.");