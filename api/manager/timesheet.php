<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| RAM-YUM WMS — MANAGER TIMESHEET API
|--------------------------------------------------------------------------
*/

session_start();
date_default_timezone_set('Asia/Manila');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../../config/database.php';
/* -----------------------------------------------------------------------
   JSON RESPONSE
------------------------------------------------------------------------ */

function jsonResponse(
    bool $success,
    string $message = '',
    array $extra = [],
    int $httpStatus = 200
): never {
    http_response_code($httpStatus);

    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message
        ], $extra),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

/* -----------------------------------------------------------------------
   AUTHENTICATION
------------------------------------------------------------------------ */

if (
    !isset($_SESSION['authenticated']) ||
    strtolower((string)($_SESSION['role'] ?? '')) !== 'manager'
) {
    jsonResponse(false, 'Unauthorized.', [], 401);
}

$branchId = (int)($_SESSION['branch_id'] ?? 0);
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($branchId <= 0) {
    jsonResponse(false, 'No branch assigned to this manager.', [], 403);
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    jsonResponse(false, 'Database connection is unavailable.', [], 500);
}

$conn->set_charset('utf8mb4');

/* -----------------------------------------------------------------------
   HELPERS
------------------------------------------------------------------------ */

function readJson(): array
{
    $raw = file_get_contents('php://input');

    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : [];
}

function validDate(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed !== false
        && $parsed->format('Y-m-d') === $date;
}

function getEmployee(
    mysqli $conn,
    string $employeeId,
    int $branchId
): ?array {
    $sql = "
        SELECT
            e.employee_id,
            e.employee_number,
            CONCAT_WS(
                ' ',
                e.first_name,
                e.middle_name,
                e.last_name
            ) AS name,
            e.branch_id,
            b.branch_name AS branch,
            p.position_name AS position
        FROM employees e
        LEFT JOIN branches b
            ON b.branch_id = e.branch_id
        LEFT JOIN positions p
            ON p.position_id = e.position_id
        WHERE e.employee_id = ?
          AND e.branch_id = ?
          AND LOWER(TRIM(e.status)) = 'active'
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        jsonResponse(false, 'Unable to prepare employee query.', [], 500);
    }

    $stmt->bind_param('si', $employeeId, $branchId);

    if (!$stmt->execute()) {
        $stmt->close();
        jsonResponse(false, 'Unable to retrieve employee.', [], 500);
    }

    $employee = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $employee ?: null;
}

function getAttendance(
    mysqli $conn,
    string $employeeId,
    string $date
): ?array {
    $stmt = $conn->prepare("
        SELECT
            attendance_id,
            employee_id,
            attendance_date,
            time_in,
            break_in,
            break_end,
            time_out,
            total_hours,
            ot_hours,
            status,
            is_ob,
            ob_reason
        FROM attendance
        WHERE employee_id = ?
          AND attendance_date = ?
        ORDER BY attendance_id DESC
        LIMIT 1
    ");

    if (!$stmt) {
        jsonResponse(false, 'Unable to prepare attendance query.', [], 500);
    }

    $stmt->bind_param('ss', $employeeId, $date);

    if (!$stmt->execute()) {
        $stmt->close();
        jsonResponse(false, 'Unable to retrieve attendance.', [], 500);
    }

    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $record ?: null;
}

/**
 * Checks whether the employee has approved leave on the given date.
 * Uses SELECT 1 so it does not depend on a particular leave-request ID
 * column name.
 */
function isEmployeeOnApprovedLeave(
    mysqli $conn,
    string $employeeId,
    string $date
): bool {
    $stmt = $conn->prepare("
        SELECT 1
        FROM leave_requests
        WHERE employee_id = ?
          AND LOWER(TRIM(status)) = 'approved'
          AND ? BETWEEN start_date AND end_date
        LIMIT 1
    ");

    if (!$stmt) {
        jsonResponse(
            false,
            'Unable to prepare leave verification.',
            [],
            500
        );
    }

    $stmt->bind_param('ss', $employeeId, $date);

    if (!$stmt->execute()) {
        $stmt->close();

        jsonResponse(
            false,
            'Unable to verify employee leave status.',
            [],
            500
        );
    }

    $result = $stmt->get_result();
    $onLeave = $result->num_rows > 0;

    $stmt->close();

    return $onLeave;
}

/* -----------------------------------------------------------------------
   ACTION
------------------------------------------------------------------------ */

$action = strtolower(trim((string)($_GET['action'] ?? '')));

/* -----------------------------------------------------------------------
   EMPLOYEE LIST
------------------------------------------------------------------------ */

if ($action === 'employees' || $action === 'list') {
    $stmt = $conn->prepare("
        SELECT
            e.employee_id,
            e.employee_number,
            CONCAT_WS(
                ' ',
                e.first_name,
                e.middle_name,
                e.last_name
            ) AS name,
            b.branch_name AS branch,
            p.position_name AS position
        FROM employees e
        LEFT JOIN branches b
            ON b.branch_id = e.branch_id
        LEFT JOIN positions p
            ON p.position_id = e.position_id
        WHERE e.branch_id = ?
          AND LOWER(TRIM(e.status)) = 'active'
          AND (
              p.position_name IS NULL
              OR LOWER(TRIM(p.position_name)) NOT IN ('manager', 'admin')
          )
        ORDER BY e.last_name ASC, e.first_name ASC
    ");

    if (!$stmt) {
        jsonResponse(false, 'Unable to prepare employee list.', [], 500);
    }

    $stmt->bind_param('i', $branchId);

    if (!$stmt->execute()) {
        $stmt->close();
        jsonResponse(false, 'Unable to load employee list.', [], 500);
    }

    $result = $stmt->get_result();
    $employees = [];

    while ($row = $result->fetch_assoc()) {
        $employees[] = [
            'employee_id' => (string)$row['employee_id'],
            'employee_number' => (string)($row['employee_number'] ?? ''),
            'name' => (string)($row['name'] ?? ''),
            'branch' => (string)($row['branch'] ?? ''),
            'position' => (string)($row['position'] ?? '')
        ];
    }

    $stmt->close();

    jsonResponse(true, 'Employees loaded.', [
        'employees' => $employees,
        'data' => $employees,
        'count' => count($employees)
    ]);
}

/* -----------------------------------------------------------------------
   WEEKLY TIMESHEET
------------------------------------------------------------------------ */

if ($action === 'timesheet' || $action === 'view') {
    $employeeId = trim((string)($_GET['employee_id'] ?? ''));

    if ($employeeId === '') {
        jsonResponse(false, 'Employee ID is required.', [], 400);
    }

    $employee = getEmployee($conn, $employeeId, $branchId);

    if (!$employee) {
        jsonResponse(
            false,
            'Employee not found or employee does not belong to your branch.',
            [],
            404
        );
    }

    $defaultStart = (new DateTimeImmutable('monday this week'))
        ->format('Y-m-d');

    $start = trim((string)($_GET['start'] ?? $defaultStart));
    $end = trim((string)($_GET['end'] ?? ''));

    if (!validDate($start)) {
        jsonResponse(false, 'Invalid start date. Use YYYY-MM-DD.', [], 400);
    }

    if ($end === '') {
        $end = (new DateTimeImmutable($start))
            ->modify('+6 days')
            ->format('Y-m-d');
    }

    if (!validDate($end)) {
        jsonResponse(false, 'Invalid end date. Use YYYY-MM-DD.', [], 400);
    }

    if ($end < $start) {
        jsonResponse(
            false,
            'End date cannot be earlier than start date.',
            [],
            400
        );
    }

    /*
     * Schedules are the base rows.
     * Attendance is joined by employee ID and scheduled date.
     * Approved leave is checked separately for each scheduled date.
     */
    $sql = "
        SELECT
            s.schedule_id,
            s.employee_id,
            s.schedule_date AS date,
            s.schedule_date,
            s.day_name,
            s.shift_type,
            s.start_time,
            s.end_time,
            s.schedule_status,

            CONCAT(
                TIME_FORMAT(s.start_time, '%h:%i %p'),
                ' - ',
                TIME_FORMAT(s.end_time, '%h:%i %p')
            ) AS schedule,

            a.attendance_id,
            TIME(a.time_in) AS time_in,
            TIME(a.break_in) AS break_in,
            TIME(a.break_end) AS break_end,
            TIME(a.time_out) AS time_out,
            COALESCE(a.total_hours, 0) AS total_hours,
            COALESCE(a.ot_hours, 0) AS ot_hours,
            COALESCE(a.status, 'No Scan') AS status,
            COALESCE(a.is_ob, 0) AS is_ob,
            COALESCE(a.ob_reason, '') AS ob_reason,

            EXISTS (
                SELECT 1
                FROM leave_requests AS lr
                WHERE CAST(lr.employee_id AS CHAR) =
                       CAST(s.employee_id AS CHAR)
                   AND LOWER(TRIM(lr.status)) = 'approved'
                   AND DATE(s.schedule_date) BETWEEN
                       DATE(lr.start_date) AND DATE(lr.end_date)
            ) AS is_on_leave

        FROM schedules s

        LEFT JOIN attendance a
            ON a.employee_id = s.employee_id
           AND a.attendance_date = s.schedule_date

        WHERE s.employee_id = ?
          AND s.branch_id = ?
          AND s.schedule_date BETWEEN ? AND ?

        ORDER BY s.schedule_date ASC
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        jsonResponse(
            false,
            'Unable to prepare timesheet query: ' . $conn->error,
            [],
            500
        );
    }

    $stmt->bind_param('siss', $employeeId, $branchId, $start, $end);

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();

        jsonResponse(false, 'Unable to load timesheet: ' . $error, [], 500);
    }

    $result = $stmt->get_result();
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $rows[] = [
            'schedule_id' => $row['schedule_id'],
            'employee_id' => (string)$row['employee_id'],
            'date' => (string)$row['date'],
            'schedule_date' => (string)$row['schedule_date'],
            'day_name' => (string)($row['day_name'] ?? ''),
            'shift_type' => (string)($row['shift_type'] ?? ''),
            'schedule' => (string)($row['schedule'] ?? ''),
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time'],
            'schedule_status' => $row['schedule_status'],

            'is_on_leave' => (int)$row['is_on_leave'],

            'attendance_id' => $row['attendance_id'],
            'time_in' => $row['time_in'],
            'break_in' => $row['break_in'],
            'break_end' => $row['break_end'],
            'time_out' => $row['time_out'],
            'total_hours' => (float)$row['total_hours'],
            'ot_hours' => (float)$row['ot_hours'],
            'status' => (string)$row['status'],
            'is_ob' => (int)$row['is_ob'],
            'ob_reason' => (string)$row['ob_reason']
        ];
    }

    $stmt->close();

    jsonResponse(true, 'Timesheet loaded.', [
        'employee' => $employee,
        'employee_id' => $employeeId,
        'start' => $start,
        'end' => $end,
        'data' => $rows,
        'timesheet' => $rows,
        'rows' => $rows
    ]);
}

/* -----------------------------------------------------------------------
   BIOMETRIC ATTENDANCE SCAN
------------------------------------------------------------------------ */

if ($action === 'scan') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'POST method required.', [], 405);
    }

    $input = readJson();

    $employeeId = trim((string)($input['employee_id'] ?? ''));

    $type = strtolower(trim((string)(
        $input['type'] ?? $input['field'] ?? ''
    )));

    if ($type === 'break_out') {
        $type = 'break_end';
    }

    $allowedTypes = [
        'time_in',
        'break_in',
        'break_end',
        'time_out'
    ];

    if ($employeeId === '' || $type === '') {
        jsonResponse(
            false,
            'Missing employee ID or attendance type.',
            [],
            400
        );
    }

    if (!in_array($type, $allowedTypes, true)) {
        jsonResponse(false, 'Invalid attendance type.', [], 400);
    }

    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));

    $date = trim((string)(
        $input['attendance_date']
        ?? $input['date']
        ?? $now->format('Y-m-d')
    ));

    if (!validDate($date)) {
        jsonResponse(false, 'Invalid attendance date.', [], 400);
    }

    $employee = getEmployee($conn, $employeeId, $branchId);

    if (!$employee) {
        jsonResponse(
            false,
            'Employee not found or employee does not belong to your branch.',
            [],
            404
        );
    }

    /*
     * BLOCK SCANS ON APPROVED LEAVE.
     * This check is done on the server, even if someone manually sends
     * a scan request without using the frontend button.
     */
    if (isEmployeeOnApprovedLeave($conn, $employeeId, $date)) {
        jsonResponse(
            false,
            'Attendance scanning is disabled because this employee is on approved leave.',
            [
                'employee_id' => $employeeId,
                'attendance_date' => $date,
                'is_on_leave' => true
            ],
            409
        );
    }

    /*
     * Verify that the employee is scheduled on this date.
     */
    $scheduleStmt = $conn->prepare("
        SELECT start_time, end_time, schedule_status
        FROM schedules
        WHERE employee_id = ?
          AND branch_id = ?
          AND schedule_date = ?
        ORDER BY schedule_id DESC
        LIMIT 1
    ");

    if (!$scheduleStmt) {
        jsonResponse(false, 'Unable to prepare schedule lookup.', [], 500);
    }

    $scheduleStmt->bind_param('sis', $employeeId, $branchId, $date);

    if (!$scheduleStmt->execute()) {
        $scheduleStmt->close();

        jsonResponse(false, 'Unable to verify employee schedule.', [], 500);
    }

    $schedule = $scheduleStmt->get_result()->fetch_assoc();
    $scheduleStmt->close();

    if (
        !$schedule ||
        strtolower(trim((string)($schedule['schedule_status'] ?? ''))) !== 'scheduled'
    ) {
        jsonResponse(
            false,
            'No active scheduled shift exists for this employee on ' . $date . '.',
            [
                'employee_id' => $employeeId,
                'attendance_date' => $date
            ],
            409
        );
    }

    $current = $now->format('Y-m-d H:i:s');

    $conn->begin_transaction();

    try {
        $record = getAttendance($conn, $employeeId, $date);

        /*
         * TIME IN
         */
        if ($type === 'time_in') {
            if ($record && !empty($record['time_in'])) {
                $conn->rollback();

                jsonResponse(
                    false,
                    'Time-in already recorded.',
                    [
                        'employee_id' => $employeeId,
                        'attendance_date' => $date,
                        'saved_time' => $record['time_in']
                    ],
                    409
                );
            }

            $status = 'Present';

            $scheduledStart = strtotime(
                $date . ' ' . (string)$schedule['start_time']
            );

            $currentTimestamp = strtotime($current);

            if (
                $scheduledStart !== false &&
                $currentTimestamp !== false &&
                $currentTimestamp > ($scheduledStart + 60)
            ) {
                $status = 'Late';
            }

            if ($record) {
                $stmt = $conn->prepare("
                    UPDATE attendance
                    SET time_in = ?,
                        status = ?,
                        recorded_by = ?
                    WHERE attendance_id = ?
                ");

                if (!$stmt) {
                    throw new RuntimeException(
                        'Unable to prepare time-in update.'
                    );
                }

                $attendanceId = (int)$record['attendance_id'];

                $stmt->bind_param(
                    'ssii',
                    $current,
                    $status,
                    $userId,
                    $attendanceId
                );
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO attendance (
                        employee_id,
                        attendance_date,
                        time_in,
                        status,
                        recorded_by
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                if (!$stmt) {
                    throw new RuntimeException(
                        'Unable to prepare time-in insert.'
                    );
                }

                $stmt->bind_param(
                    'ssssi',
                    $employeeId,
                    $date,
                    $current,
                    $status,
                    $userId
                );
            }

            if (!$stmt->execute()) {
                $error = $stmt->error;
                $stmt->close();

                throw new RuntimeException(
                    'Unable to save time-in: ' . $error
                );
            }

            $stmt->close();
        }

        /*
         * OTHER ATTENDANCE FIELDS REQUIRE AN EXISTING TIME IN
         */
        if ($type !== 'time_in') {
            if (!$record || empty($record['time_in'])) {
                $conn->rollback();

                jsonResponse(
                    false,
                    'No time-in record exists for ' . $date . '.',
                    [],
                    409
                );
            }

            $column = $type;

            if (!empty($record[$column])) {
                $conn->rollback();

                $messages = [
                    'break_in' => 'Break-in already recorded.',
                    'break_end' => 'Break-out already recorded.',
                    'time_out' => 'Time-out already recorded.'
                ];

                jsonResponse(
                    false,
                    $messages[$type] ?? 'Attendance field already recorded.',
                    [
                        'employee_id' => $employeeId,
                        'attendance_date' => $date,
                        'saved_time' => $record[$column]
                    ],
                    409
                );
            }

            if ($type === 'break_end' && empty($record['break_in'])) {
                $conn->rollback();

                jsonResponse(
                    false,
                    'Break-in must be recorded first.',
                    [],
                    409
                );
            }

            /*
             * BREAK IN / BREAK OUT
             */
            if ($type === 'break_in' || $type === 'break_end') {
                $stmt = $conn->prepare("
                    UPDATE attendance
                    SET {$column} = ?,
                        recorded_by = ?
                    WHERE attendance_id = ?
                ");

                if (!$stmt) {
                    throw new RuntimeException(
                        'Unable to prepare break update.'
                    );
                }

                $attendanceId = (int)$record['attendance_id'];

                $stmt->bind_param(
                    'sii',
                    $current,
                    $userId,
                    $attendanceId
                );

                if (!$stmt->execute()) {
                    $error = $stmt->error;
                    $stmt->close();

                    throw new RuntimeException(
                        'Unable to save break: ' . $error
                    );
                }

                $stmt->close();
            }

            /*
             * TIME OUT AND HOURS CALCULATION
             */
            if ($type === 'time_out') {
                $startTs = strtotime((string)$record['time_in']);
                $endTs = strtotime($current);

                if ($startTs === false || $endTs === false) {
                    throw new RuntimeException(
                        'Invalid attendance timestamps.'
                    );
                }

                if ($endTs < $startTs) {
                    $endTs += 86400;
                }

                $totalHours = ($endTs - $startTs) / 3600;

                if (
                    !empty($record['break_in']) &&
                    !empty($record['break_end'])
                ) {
                    $breakStart = strtotime((string)$record['break_in']);
                    $breakEnd = strtotime((string)$record['break_end']);

                    if ($breakStart !== false && $breakEnd !== false) {
                        if ($breakEnd < $breakStart) {
                            $breakEnd += 86400;
                        }

                        $breakSeconds = $breakEnd - $breakStart;

                        if ($breakSeconds > 0) {
                            $totalHours -= $breakSeconds / 3600;
                        }
                    }
                }

                $totalHours = max(0, round($totalHours, 2));
                $overtimeHours = 0.0;

                if (!empty($schedule['end_time'])) {
                    $scheduledEnd = strtotime(
                        $date . ' ' . (string)$schedule['end_time']
                    );

                    $scheduledStart = strtotime(
                        $date . ' ' . (string)$schedule['start_time']
                    );

                    if (
                        $scheduledEnd !== false &&
                        $scheduledStart !== false &&
                        $scheduledEnd <= $scheduledStart
                    ) {
                        $scheduledEnd += 86400;
                    }

                    if (
                        $scheduledEnd !== false &&
                        $endTs > $scheduledEnd
                    ) {
                        $overtimeHours = round(
                            ($endTs - $scheduledEnd) / 3600,
                            2
                        );
                    }
                }

                $attendanceId = (int)$record['attendance_id'];

                $stmt = $conn->prepare("
                    UPDATE attendance
                    SET time_out = ?,
                        total_hours = ?,
                        ot_hours = ?,
                        recorded_by = ?
                    WHERE attendance_id = ?
                ");

                if (!$stmt) {
                    throw new RuntimeException(
                        'Unable to prepare time-out update.'
                    );
                }

                $stmt->bind_param(
                    'sddii',
                    $current,
                    $totalHours,
                    $overtimeHours,
                    $userId,
                    $attendanceId
                );

                if (!$stmt->execute()) {
                    $error = $stmt->error;
                    $stmt->close();

                    throw new RuntimeException(
                        'Unable to save time-out: ' . $error
                    );
                }

                $stmt->close();
            }
        }

        $conn->commit();

    } catch (Throwable $e) {
        $conn->rollback();

        error_log(
            'Manager timesheet scan error: ' . $e->getMessage()
        );

        jsonResponse(
            false,
            'Unable to save attendance. Check the PHP error log.',
            [],
            500
        );
    }

    /*
     * Return the actual database record after saving.
     */
    $saved = getAttendance($conn, $employeeId, $date);

    if (!$saved) {
        jsonResponse(
            false,
            'Attendance was processed, but the saved record could not be retrieved.',
            [],
            500
        );
    }

    jsonResponse(true, 'Attendance recorded successfully.', [
        'employee_id' => $employeeId,
        'employee_number' => $employee['employee_number'] ?? '',
        'attendance_date' => $date,
        'type' => $type,
        'current_time' => $current,
        'time' => $current,
        'attendance' => [
            'attendance_id' => $saved['attendance_id'],
            'employee_id' => $saved['employee_id'],
            'attendance_date' => $saved['attendance_date'],
            'time_in' => $saved['time_in'],
            'break_in' => $saved['break_in'],
            'break_end' => $saved['break_end'],
            'time_out' => $saved['time_out'],
            'total_hours' => (float)$saved['total_hours'],
            'ot_hours' => (float)$saved['ot_hours'],
            'status' => $saved['status']
        ]
    ]);
}

/* -----------------------------------------------------------------------
   UNKNOWN ACTION
------------------------------------------------------------------------ */

jsonResponse(false, 'Invalid action.', [], 400);
