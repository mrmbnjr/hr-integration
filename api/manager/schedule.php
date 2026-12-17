<?php

declare(strict_types=1);

session_start();

date_default_timezone_set('Asia/Manila');

header(
    'Content-Type: application/json; charset=utf-8'
);

require_once "../../config/database.php";


/* =========================================================
   JSON RESPONSE
========================================================= */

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


/* =========================================================
   AUTHENTICATION
========================================================= */

if (
    !isset($_SESSION['authenticated'])
    ||
    !$_SESSION['authenticated']
) {

    jsonResponse(
        false,
        'Unauthorized'
    );
}


$role =
    strtolower(
        (string)(
            $_SESSION['role'] ?? ''
        )
    );


if (
    !in_array(
        $role,
        ['admin', 'manager'],
        true
    )
) {

    jsonResponse(
        false,
        'Access denied'
    );
}


/* =========================================================
   MANAGER SESSION INFORMATION
========================================================= */

$sessionBranchId =
    (int)(
        $_SESSION['branch_id'] ?? 0
    );


$sessionEmployeeId =
    (string)(
        $_SESSION['employee_id'] ?? ''
    );


$action =
    strtolower(
        (string)(
            $_GET['action'] ?? ''
        )
    );


/* =========================================================
   BRANCH
========================================================= */

function getManagerBranch(): int
{
    return (int)(
        $_SESSION['branch_id'] ?? 0
    );
}


/* =========================================================
   DISPLAY SHIFT
========================================================= */

function displayShift(
    ?string $shiftName,
    ?int $shiftId
): string {

    return match ($shiftId) {

        1 => 'AM',

        3 => 'NOON',

        2 => 'PM',

        4 => 'REST',

        default =>
            (string)(
                $shiftName ?? ''
            )

    };
}


/* =========================================================
   AVAILABLE RELIEVERS
========================================================= */

function getAvailableRelievers(
    mysqli $conn,
    int $branchId,
    string $currentEmployee,
    string $managerEmployeeId
): array {

    $relievers = [];


    /* =====================================================
       SAME BRANCH RELIEVERS

       IMPORTANT:
       The logged-in manager is excluded.
    ===================================================== */

    $stmt =
        $conn->prepare("
            SELECT
                employee_id,
                first_name,
                last_name,
                branch_id

            FROM employees

            WHERE branch_id = ?

            AND employee_id != ?

            AND employee_id != ?

            AND status = 'Active'

            ORDER BY employee_id

            LIMIT 2
        ");


    if ($stmt) {

        $stmt->bind_param(
            'iss',
            $branchId,
            $currentEmployee,
            $managerEmployeeId
        );


        $stmt->execute();


        $result =
            $stmt->get_result();


        while (
            $row =
            $result->fetch_assoc()
        ) {

            $relievers[] =
                $row;
        }


        $stmt->close();
    }


    /* =====================================================
       OTHER BRANCH RELIEVERS

       IMPORTANT:
       The logged-in manager is also excluded here.
    ===================================================== */

    if (
        count($relievers) < 2
    ) {

        $limit =
            2 -
            count($relievers);


        $stmt =
            $conn->prepare("
                SELECT
                    employee_id,
                    first_name,
                    last_name,
                    branch_id

                FROM employees

                WHERE branch_id != ?

                AND employee_id != ?

                AND employee_id != ?

                AND status = 'Active'

                ORDER BY employee_id

                LIMIT ?
            ");


        if ($stmt) {

            $stmt->bind_param(
                'issi',
                $branchId,
                $currentEmployee,
                $managerEmployeeId,
                $limit
            );


            $stmt->execute();


            $result =
                $stmt->get_result();


            while (
                $row =
                $result->fetch_assoc()
            ) {

                $relievers[] =
                    $row;
            }


            $stmt->close();
        }
    }


    /*
     * HARD SAFETY FILTER
     *
     * Even if something changes in the SQL,
     * never allow the logged-in manager to
     * appear in the reliever list.
     */

    $relievers =
        array_values(
            array_filter(
                $relievers,
                function ($employee) use (
                    $managerEmployeeId
                ) {

                    return
                        (string)(
                            $employee[
                                'employee_id'
                            ]
                        )
                        !==
                        (string)(
                            $managerEmployeeId
                        );
                }
            )
        );


    /*
     * ONLY TWO RELIEVERS
     */

    return array_slice(
        $relievers,
        0,
        2
    );
}


/* =========================================================
   SHIFTS
========================================================= */

if (
    $action === 'shifts'
) {

    $result =
        $conn->query("
            SELECT
                shift_type_id,
                shift_name,
                start_time,
                end_time,
                break_minutes

            FROM shift_types

            WHERE status = 'Active'

            ORDER BY shift_type_id
        ");


    if (!$result) {

        jsonResponse(
            false,
            $conn->error
        );
    }


    $shifts = [];


    while (
        $row =
        $result->fetch_assoc()
    ) {

        $row['display_name'] =
            displayShift(
                $row['shift_name'],
                (int)(
                    $row[
                        'shift_type_id'
                    ]
                )
            );


        $shifts[] =
            $row;
    }


    jsonResponse(
        true,
        '',
        [
            'data' =>
                $shifts
        ]
    );
}


/* =========================================================
   MANAGER LOAD SCHEDULE
========================================================= */

if (
    $action === 'schedule'
    ||
    $action === 'load'
) {

    /*
     * MANAGER CAN ONLY SEE
     * HIS/HER OWN BRANCH.
     */

    $branchId =
        getManagerBranch();


    if (
        $branchId <= 0
    ) {

        jsonResponse(
            false,
            'Manager branch is not configured.'
        );
    }


    /*
     * MANAGER EMPLOYEE ID
     *
     * This is the employee record that
     * must NOT appear inside the
     * Manager Schedule table.
     */

    $managerEmployeeId =
        (string)(
            $_SESSION['employee_id'] ?? ''
        );


    if (
        $managerEmployeeId === ''
    ) {

        jsonResponse(
            false,
            'Manager employee record is not configured.'
        );
    }


    /*
     * REQUESTED WEEK
     */

    $requestedWeek =
        (string)(
            $_GET['weekStart']
            ??
            $_GET['week']
            ??
            $_GET['start']
            ??
            date('Y-m-d')
        );


    $date =
        DateTimeImmutable::createFromFormat(
            'Y-m-d',
            $requestedWeek,
            new DateTimeZone(
                'Asia/Manila'
            )
        );


    if (!$date) {

        jsonResponse(
            false,
            'Invalid week date.'
        );
    }


    /*
     * MONDAY
     */

    $weekStart =
        $date->modify(
            'monday this week'
        );


    /*
     * SUNDAY
     */

    $weekEnd =
        $weekStart->modify(
            '+6 days'
        );


    $start =
        $weekStart->format(
            'Y-m-d'
        );


    $end =
        $weekEnd->format(
            'Y-m-d'
        );


    /* =====================================================
       GET EMPLOYEES

       IMPORTANT FIX:
       Exclude the logged-in manager.
    ===================================================== */

    $stmt =
        $conn->prepare("
            SELECT

                e.employee_id,
                e.first_name,
                e.last_name,

                s.schedule_id,
                s.schedule_date,
                s.shift_type,
                s.shift_type_id,
                s.start_time,
                s.end_time,
                s.schedule_status,

                lt.leave_type_name

            FROM employees e

            LEFT JOIN schedules s

                ON s.employee_id =
                   e.employee_id

                AND s.schedule_date
                    BETWEEN ? AND ?

            LEFT JOIN leave_requests l

                ON l.employee_id =
                   e.employee_id

                AND l.status =
                    'Approved'

                AND s.schedule_date
                    BETWEEN
                        l.start_date
                        AND l.end_date

            LEFT JOIN leave_types lt

                ON lt.leave_type_id =
                   l.leave_type_id

            WHERE

                e.branch_id = ?

                AND e.status = 'Active'

                AND e.employee_id != ?

            ORDER BY

                e.employee_id,

                s.schedule_date
        ");


    if (!$stmt) {

        jsonResponse(
            false,
            $conn->error
        );
    }


    /*
     * PARAMETERS:
     *
     * s = start
     * s = end
     * i = branch
     * s = manager employee ID
     */

    $stmt->bind_param(
        'ssis',
        $start,
        $end,
        $branchId,
        $managerEmployeeId
    );


    $stmt->execute();


    $result =
        $stmt->get_result();


    $employees = [];


    /* =====================================================
       BUILD EMPLOYEE SCHEDULE
    ===================================================== */

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $employeeId =
            (string)(
                $row[
                    'employee_id'
                ]
            );


        /*
         * EXTRA SAFETY
         *
         * Never allow manager record
         * to enter the response.
         */

        if (
            $employeeId ===
            $managerEmployeeId
        ) {

            continue;
        }


        if (
            !isset(
                $employees[
                    $employeeId
                ]
            )
        ) {

            $employees[
                $employeeId
            ] = [

                'employee_id' =>
                    $employeeId,

                'first_name' =>
                    $row[
                        'first_name'
                    ],

                'last_name' =>
                    $row[
                        'last_name'
                    ],

                'days' =>
                    [],

                'relievers' =>
                    getAvailableRelievers(
                        $conn,
                        $branchId,
                        $employeeId,
                        $managerEmployeeId
                    )

            ];
        }


        /*
         * ONLY ADD ACTUAL SCHEDULE DAYS
         */

        if (
            !empty(
                $row[
                    'schedule_date'
                ]
            )
        ) {

            $isLeave =
                !empty(
                    $row[
                        'leave_type_name'
                    ]
                );


            $employees[
                $employeeId
            ]['days'][] = [

                'schedule_id' =>
                    $row[
                        'schedule_id'
                    ],

                'date' =>
                    $row[
                        'schedule_date'
                    ],

                'shift' =>
                    $isLeave
                    ?
                    null
                    :
                    displayShift(
                        $row[
                            'shift_type'
                        ],
                        isset(
                            $row[
                                'shift_type_id'
                            ]
                        )
                        ?
                        (int)(
                            $row[
                                'shift_type_id'
                            ]
                        )
                        :
                        null
                    ),

                'shift_type' =>
                    $row[
                        'shift_type'
                    ],

                'shift_type_id' =>
                    $row[
                        'shift_type_id'
                    ],

                'start' =>
                    $row[
                        'start_time'
                    ],

                'end' =>
                    $row[
                        'end_time'
                    ],

                'start_time' =>
                    $row[
                        'start_time'
                    ],

                'end_time' =>
                    $row[
                        'end_time'
                    ],

                'status' =>
                    $isLeave
                    ?
                    'Leave'
                    :
                    (
                        $row[
                            'schedule_status'
                        ]
                        ??
                        'Scheduled'
                    ),

                'leave_type' =>
                    $row[
                        'leave_type_name'
                    ]

            ];
        }
    }


    $stmt->close();


    /*
     * CONVERT TO NORMAL ARRAY
     */

    $schedule =
        array_values(
            $employees
        );


    /*
     * FINAL SAFETY FILTER
     *
     * Manager MUST NEVER appear
     * in the Manager Schedule response.
     */

    $schedule =
        array_values(
            array_filter(
                $schedule,
                function ($employee)
                    use (
                        $managerEmployeeId
                    ) {

                    return
                        (string)(
                            $employee[
                                'employee_id'
                            ]
                        )
                        !==
                        (string)(
                            $managerEmployeeId
                        );
                }
            )
        );


    /* =====================================================
       RETURN SCHEDULE
    ===================================================== */

    jsonResponse(
        true,
        '',
        [

            'schedule' =>
                $schedule,

            'data' =>
                $schedule,

            'weekStart' =>
                $start,

            'weekEnd' =>
                $end,

            'readOnly' =>
                true

        ]
    );
}


/* =========================================================
   MANAGER CANNOT GENERATE
========================================================= */

if (
    $action === 'generate'
) {

    jsonResponse(
        false,
        'Managers are not allowed to generate schedules. Schedule generation is handled by Admin.'
    );
}


/* =========================================================
   MANAGER CANNOT SAVE
========================================================= */

if (
    $action === 'save'
) {

    jsonResponse(
        false,
        'Managers are not allowed to modify schedules. Schedule changes are handled by Admin.'
    );
}


/* =========================================================
   ASSIGN RELIEVER — MANAGER API
   Replaces the employee on the selected schedule row.
========================================================= */


if ($action === 'assign_reliever') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        jsonResponse(false, 'Invalid JSON request.');
    }

    $scheduleId = (int)($input['schedule_id'] ?? 0);
    $originalId = trim((string)($input['employee_id'] ?? ''));
    $relieverId = trim((string)($input['new_employee_id'] ?? ''));
    $date = trim((string)($input['date'] ?? ''));

    if (!$scheduleId || !$originalId || !$relieverId || !$date) {
        jsonResponse(false, 'Missing schedule, employee, reliever, or date.');
    }

    if ($originalId === $relieverId) {
        jsonResponse(false, 'An employee cannot be their own reliever.');
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
        jsonResponse(false, 'Invalid schedule date.');
    }

    $branchId = getManagerBranch();

    if ($branchId < 1) {
        jsonResponse(false, 'Manager branch is not configured.');
    }

    $conn->begin_transaction();

    try {
        // Lock the exact schedule row in the manager's branch.
        $stmt = $conn->prepare("
            SELECT schedule_id, employee_id, branch_id, schedule_date,
                   shift_type, start_time, end_time
            FROM schedules
            WHERE schedule_id = ?
              AND employee_id = ?
              AND schedule_date = ?
              AND branch_id = ?
            LIMIT 1
            FOR UPDATE
        ");
        if (!$stmt) {
            throw new Exception('Schedule lookup failed: ' . $conn->error);
        }

        $stmt->bind_param('issi', $scheduleId, $originalId, $date, $branchId);
        $stmt->execute();
        $schedule = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$schedule) {
            throw new Exception('Schedule was not found in your branch.');
        }

        // Validate approved leave for the original employee.
        $stmt = $conn->prepare("
            SELECT leave_request_id
            FROM leave_requests
            WHERE employee_id = ?
              AND status = 'Approved'
              AND start_date <= ?
              AND end_date >= ?
            LIMIT 1
        ");
        if (!$stmt) {
            throw new Exception('Leave validation failed: ' . $conn->error);
        }

        $stmt->bind_param('sss', $originalId, $date, $date);
        $stmt->execute();
        $leave = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$leave) {
            throw new Exception('No approved leave exists for the selected date.');
        }

        // Validate reliever.
        $stmt = $conn->prepare("
            SELECT employee_id, branch_id, status
            FROM employees
            WHERE employee_id = ?
            LIMIT 1
        ");
        if (!$stmt) {
            throw new Exception('Reliever lookup failed: ' . $conn->error);
        }

        $stmt->bind_param('s', $relieverId);
        $stmt->execute();
        $reliever = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$reliever ||
            strtolower((string)$reliever['status']) !== 'active') {
            throw new Exception('Reliever does not exist or is inactive.');
        }

        if ((int)$reliever['branch_id'] !== $branchId) {
            throw new Exception('Cross-branch assignment requires the approved workflow.');
        }

        // Do not assign a reliever who already has another shift that date.
        $stmt = $conn->prepare("
            SELECT schedule_id
            FROM schedules
            WHERE employee_id = ?
              AND schedule_date = ?
              AND schedule_id <> ?
              LIMIT 1
        ");
        if (!$stmt) {
            throw new Exception('Conflict check failed: ' . $conn->error);
        }

        $stmt->bind_param('ssi', $relieverId, $date, $scheduleId);
        $stmt->execute();
        $conflict = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($conflict) {
            throw new Exception('Reliever already has a schedule on this date.');
        }

        // Record the old schedule for audit.
        $changedBy = $sessionEmployeeId !== ''
            ? $sessionEmployeeId
            : 'manager';

        $reason = 'Reliever replacement: ' . $originalId . ' -> ' . $relieverId;

        $stmt = $conn->prepare("
            INSERT INTO schedule_history
                (schedule_id, employee_id, branch_id, schedule_date,
                 shift_type, time_in, time_out, changed_by, change_reason)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if (!$stmt) {
            throw new Exception('History preparation failed: ' . $conn->error);
        }

        $stmt->bind_param(
            'isissssss',
            $scheduleId,
            $originalId,
            $branchId,
            $date,
            $schedule['shift_type'],
            $schedule['start_time'],
            $schedule['end_time'],
            $changedBy,
            $reason
        );

        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new Exception('Could not save schedule history: ' . $error);
        }
        $stmt->close();

        // Preserve the original employee's Leave row. Schedule-based
        // Attendance and Timesheet queries need one row per employee/date.
        $stmt = $conn->prepare("
            UPDATE schedules
            SET schedule_status = 'Leave',
                updated_at = CURRENT_TIMESTAMP
            WHERE schedule_id = ?
              AND employee_id = ?
              AND schedule_date = ?
              AND branch_id = ?
        ");
        if (!$stmt) {
            throw new Exception('Original leave schedule update failed: ' . $conn->error);
        }
        $stmt->bind_param('issi', $scheduleId, $originalId, $date, $branchId);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new Exception('Could not preserve original leave schedule: ' . $error);
        }
        $stmt->close();

        // Create a separate schedule row for the reliever with the exact same shift.
        $relieverNote = 'Reliever replacement for ' . $originalId;
        $stmt = $conn->prepare("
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
                CONCAT(COALESCE(notes, ''),
                    CASE WHEN COALESCE(notes, '') = '' THEN '' ELSE ' | ' END,
                    ?),
                created_by, is_locked
            FROM schedules
            WHERE schedule_id = ?
              AND employee_id = ?
              AND schedule_date = ?
              AND branch_id = ?
        ");
        if (!$stmt) {
            throw new Exception('Reliever schedule insert preparation failed: ' . $conn->error);
        }
        $stmt->bind_param('ssissi', $relieverId, $relieverNote, $scheduleId, $originalId, $date, $branchId);
        if (!$stmt->execute() || $stmt->affected_rows !== 1) {
            $error = $stmt->error ?: 'Reliever schedule row was not created.';
            $stmt->close();
            throw new Exception('Could not create reliever schedule: ' . $error);
        }
        $relieverScheduleId = (int)$stmt->insert_id;
        $stmt->close();

        // Original employee's attendance must show Leave unless punches exist.
        $stmt = $conn->prepare("
            INSERT INTO attendance
                (employee_id, attendance_date, time_in, break_in,
                 break_end, time_out, total_hours, ot_hours, status)
            VALUES (?, ?, NULL, NULL, NULL, NULL, 0, 0, 'Leave')
            ON DUPLICATE KEY UPDATE
                status = CASE
                    WHEN time_in IS NULL AND break_in IS NULL
                     AND break_end IS NULL AND time_out IS NULL
                    THEN 'Leave'
                    ELSE status
                END
        ");
        if (!$stmt) {
            throw new Exception('Original leave attendance preparation failed: ' . $conn->error);
        }
        $stmt->bind_param('ss', $originalId, $date);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new Exception('Could not sync original leave attendance: ' . $error);
        }
        $stmt->close();

        // Reliever's attendance starts blank; never overwrite existing punches.
        $stmt = $conn->prepare("
            INSERT INTO attendance
                (employee_id, attendance_date, time_in, break_in,
                 break_end, time_out, total_hours, ot_hours, status)
            VALUES (?, ?, NULL, NULL, NULL, NULL, 0, 0, 'Absent')
            ON DUPLICATE KEY UPDATE
                status = CASE
                    WHEN time_in IS NULL AND break_in IS NULL
                     AND break_end IS NULL AND time_out IS NULL
                    THEN 'Absent'
                    ELSE status
                END
        ");
        if (!$stmt) {
            throw new Exception('Reliever attendance preparation failed: ' . $conn->error);
        }
        $stmt->bind_param('ss', $relieverId, $date);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new Exception('Could not sync reliever attendance: ' . $error);
        }
        $stmt->close();

        $conn->commit();

        jsonResponse(true, 'Reliever assigned successfully.', [
            'schedule_id' => $scheduleId,
            'reliever_schedule_id' => $relieverScheduleId,
            'original_employee_id' => $originalId,
            'reliever_employee_id' => $relieverId,
            'date' => $date
        ]);

    } catch (Throwable $e) {
        $conn->rollback();
        error_log('MANAGER ASSIGN RELIEVER: ' . $e->getMessage());
        jsonResponse(false, $e->getMessage());
    }
}



/* =========================================================
   INVALID ACTION
========================================================= */

jsonResponse(
    false,
    'Invalid action'
);

?>