<?php

session_start();

header("Content-Type: application/json");

require_once "../../config/database.php";


/* =========================================================
   AUTHORIZATION
========================================================= */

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


/* =========================================================
   HELPERS
========================================================= */

function sendResponse($data = [], $message = null)
{
    echo json_encode([
        "success" => true,
        "data" => $data,
        "message" => $message
    ]);

    exit;
}


function sendError($message)
{
    echo json_encode([
        "success" => false,
        "message" => $message
    ]);

    exit;
}


/* =========================================================
   ACTION
========================================================= */

$action = $_GET['action'] ?? 'summary';

$today = date("Y-m-d");


/* =========================================================
   SUMMARY
========================================================= */

if ($action === 'summary') {

    /* TOTAL ACTIVE EMPLOYEES */

    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM employees
        WHERE status = 'Active'
    ");

    $totalEmployees = (int)(
        $result->fetch_assoc()['total'] ?? 0
    );


    /* TODAY ATTENDANCE */

    $stmt = $conn->prepare("
        SELECT
            SUM(status = 'Present') AS present,
            SUM(status = 'Late') AS late,
            SUM(status = 'Absent') AS absent,
            SUM(status = 'Leave') AS leave_count,
            COUNT(*) AS total_records,
            COALESCE(SUM(total_hours), 0) AS total_hours,
            COALESCE(SUM(ot_hours), 0) AS ot_hours
        FROM attendance
        WHERE attendance_date = ?
    ");

    $stmt->bind_param("s", $today);

    $stmt->execute();

    $attendance = $stmt
        ->get_result()
        ->fetch_assoc();

    $stmt->close();


    $present = (int)($attendance['present'] ?? 0);

    $late = (int)($attendance['late'] ?? 0);

    $absent = (int)($attendance['absent'] ?? 0);

    $leaveCount = (int)($attendance['leave_count'] ?? 0);

    $attendanceRecords = (int)(
        $attendance['total_records'] ?? 0
    );


    /*
       Attendance rate is based on active employees.

       If there are no active employees,
       return 0 instead of division by zero.
    */

    $attendanceRate = 0;

    if ($totalEmployees > 0) {

        $attendanceRate =
            (($present + $late) / $totalEmployees) * 100;

    }


    /* SCHEDULED TODAY */

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM schedules s
        INNER JOIN employees e
            ON e.employee_id = s.employee_id
        WHERE s.schedule_date = ?
          AND e.status = 'Active'
          AND s.schedule_status = 'Scheduled'
          AND NOT EXISTS (
              SELECT 1
              FROM leave_requests l
              WHERE l.employee_id = s.employee_id
                AND l.status = 'Approved'
                AND s.schedule_date
                    BETWEEN l.start_date AND l.end_date
          )
    ");

    $stmt->bind_param("s", $today);

    $stmt->execute();

    $scheduledToday = (int)(
        $stmt->get_result()->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    /* APPROVED LEAVE TODAY */

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM leave_requests
        WHERE status = 'Approved'
          AND start_date <= ?
          AND end_date >= ?
    ");

    $stmt->bind_param(
        "ss",
        $today,
        $today
    );

    $stmt->execute();

    $leaveToday = (int)(
        $stmt->get_result()->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    /* PENDING LEAVE */

    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM leave_requests
        WHERE status = 'Pending'
    ");

    $pendingLeave = (int)(
        $result->fetch_assoc()['total'] ?? 0
    );


    /* APPROVED LEAVE */

    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM leave_requests
        WHERE status = 'Approved'
    ");

    $approvedLeave = (int)(
        $result->fetch_assoc()['total'] ?? 0
    );


    /* SCHEDULE GAPS */

    $scheduleGaps = max(
        0,
        $scheduledToday - $attendanceRecords
    );


    sendResponse([

        "employees" => $totalEmployees,

        "attendance" => [

            "present" => $present,

            "late" => $late,

            "absent" => $absent,

            "leave" => $leaveCount,

            "records" => $attendanceRecords,

            "rate" => round($attendanceRate, 2),

            "hours" =>
                (float)($attendance['total_hours'] ?? 0),

            "ot_hours" =>
                (float)($attendance['ot_hours'] ?? 0)

        ],

        "schedule" => [

            "today" => $scheduledToday,

            "gaps" => $scheduleGaps

        ],

        "leave" => [

            "today" => $leaveToday,

            "pending" => $pendingLeave,

            "approved" => $approvedLeave

        ]

    ]);

}


/* =========================================================
   BRANCH HEADCOUNT
========================================================= */

if ($action === 'branch') {

    $result = $conn->query("

        SELECT

            b.branch_id,

            b.branch_name,

            b.branch_code,

            COUNT(e.employee_id) AS total

        FROM branches b

        LEFT JOIN employees e

            ON e.branch_id = b.branch_id

            AND e.status = 'Active'

        WHERE b.status = 'Active'

        GROUP BY

            b.branch_id,

            b.branch_name,

            b.branch_code

        ORDER BY

            total DESC,

            b.branch_name ASC

    ");


    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [

            "branch_id" =>
                (int)$row['branch_id'],

            "branch_name" =>
                $row['branch_name'],

            "branch_code" =>
                $row['branch_code'],

            "total" =>
                (int)$row['total']

        ];

    }


    sendResponse($data);

}


/* =========================================================
   POSITION DISTRIBUTION
========================================================= */

if ($action === 'position') {

    $result = $conn->query("

        SELECT

            p.position_id,

            p.position_name,

            COUNT(e.employee_id) AS total

        FROM positions p

        LEFT JOIN employees e

            ON e.position_id = p.position_id

            AND e.status = 'Active'

        WHERE p.position_name <> 'Admin'

        GROUP BY

            p.position_id,

            p.position_name

        ORDER BY

            total DESC,

            p.position_name ASC

    ");


    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [

            "position_id" =>
                (int)$row['position_id'],

            "position_name" =>
                $row['position_name'],

            "total" =>
                (int)$row['total']

        ];

    }


    sendResponse($data);

}


/* =========================================================
   ATTENDANCE TREND
========================================================= */

if ($action === 'attendance_trend') {

    $result = $conn->query("

        SELECT

            attendance_date,

            COUNT(*) AS total,

            SUM(status = 'Present') AS present,

            SUM(status = 'Late') AS late,

            SUM(status = 'Absent') AS absent,

            SUM(status = 'Leave') AS leave_count

        FROM attendance

        GROUP BY attendance_date

        ORDER BY attendance_date DESC

        LIMIT 30

    ");


    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [

            "attendance_date" =>
                $row['attendance_date'],

            "total" =>
                (int)$row['total'],

            "present" =>
                (int)$row['present'],

            "late" =>
                (int)$row['late'],

            "absent" =>
                (int)$row['absent'],

            "leave" =>
                (int)$row['leave_count']

        ];

    }


    /*
       Query is DESC for performance.
       Reverse it before sending so chart
       displays oldest → newest.
    */

    $data = array_reverse($data);

    sendResponse($data);

}


/* =========================================================
   ATTENDANCE STATUS TODAY
========================================================= */

if ($action === 'attendance_status') {

    $stmt = $conn->prepare("

        SELECT

            SUM(status = 'Present') AS present,

            SUM(status = 'Late') AS late,

            SUM(status = 'Absent') AS absent,

            SUM(status = 'Leave') AS leave_count

        FROM attendance

        WHERE attendance_date = ?

    ");

    $stmt->bind_param("s", $today);

    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $stmt->close();


    sendResponse([

        "present" =>
            (int)($row['present'] ?? 0),

        "late" =>
            (int)($row['late'] ?? 0),

        "absent" =>
            (int)($row['absent'] ?? 0),

        "leave" =>
            (int)($row['leave_count'] ?? 0)

    ]);

}


/* =========================================================
   HOURS TREND
========================================================= */

if ($action === 'hours_trend') {

    $result = $conn->query("

        SELECT

            attendance_date,

            COALESCE(SUM(total_hours), 0) AS total_hours,

            COALESCE(SUM(ot_hours), 0) AS ot_hours

        FROM attendance

        GROUP BY attendance_date

        ORDER BY attendance_date DESC

        LIMIT 30

    ");


    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [

            "attendance_date" =>
                $row['attendance_date'],

            "total_hours" =>
                (float)$row['total_hours'],

            "ot_hours" =>
                (float)$row['ot_hours']

        ];

    }


    $data = array_reverse($data);

    sendResponse($data);

}


/* =========================================================
   OT BY BRANCH
========================================================= */

if ($action === 'ot_branch') {

    $result = $conn->query("

        SELECT

            b.branch_id,

            b.branch_name,

            COALESCE(SUM(a.ot_hours), 0) AS ot_hours

        FROM branches b

        LEFT JOIN employees e

            ON e.branch_id = b.branch_id

            AND e.status = 'Active'

        LEFT JOIN attendance a

            ON a.employee_id = e.employee_id

        WHERE b.status = 'Active'

        GROUP BY

            b.branch_id,

            b.branch_name

        ORDER BY

            ot_hours DESC

    ");


    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [

            "branch_id" =>
                (int)$row['branch_id'],

            "branch_name" =>
                $row['branch_name'],

            "ot_hours" =>
                (float)$row['ot_hours']

        ];

    }


    sendResponse($data);

}


/* =========================================================
   LEAVE DISTRIBUTION
========================================================= */

if ($action === 'leave') {

    $result = $conn->query("

        SELECT

            status,

            COUNT(*) AS total

        FROM leave_requests

        GROUP BY status

        ORDER BY total DESC

    ");


    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [

            "status" =>
                $row['status'],

            "total" =>
                (int)$row['total']

        ];

    }


    sendResponse($data);

}


/* =========================================================
   OB REASONS
========================================================= */

if ($action === 'ob') {

    $result = $conn->query("

        SELECT

            CASE

                WHEN ob_reason IS NULL
                    OR TRIM(ob_reason) = ''

                THEN 'Unspecified'

                ELSE TRIM(ob_reason)

            END AS reason,

            COUNT(*) AS total

        FROM attendance

        WHERE is_ob = 1

        GROUP BY

            CASE

                WHEN ob_reason IS NULL
                    OR TRIM(ob_reason) = ''

                THEN 'Unspecified'

                ELSE TRIM(ob_reason)

            END

        ORDER BY total DESC

    ");


    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [

            "reason" =>
                $row['reason'],

            "total" =>
                (int)$row['total']

        ];

    }


    sendResponse($data);

}


/* =========================================================
   EMPLOYEE WORKFORCE
========================================================= */

if ($action === 'employees') {

    $result = $conn->query("

        SELECT

            e.employee_id,

            e.employee_number,

            e.first_name,

            e.middle_name,

            e.last_name,

            e.status,

            b.branch_name,

            p.position_name,

            COALESCE(a.status, 'No Record') AS attendance_status,

            COALESCE(a.ot_hours, 0) AS ot_hours

        FROM employees e

        LEFT JOIN branches b

            ON b.branch_id = e.branch_id

        LEFT JOIN positions p

            ON p.position_id = e.position_id

        LEFT JOIN attendance a

            ON a.employee_id = e.employee_id

            AND a.attendance_date = CURDATE()

        WHERE e.status = 'Active'

        ORDER BY

            b.branch_name ASC,

            e.last_name ASC,

            e.first_name ASC

    ");


    $data = [];

    while ($row = $result->fetch_assoc()) {

        $fullName = trim(

            $row['first_name'] . ' ' .

            ($row['middle_name']
                ? $row['middle_name'] . ' '
                : '') .

            $row['last_name']

        );


        $data[] = [

            "employee_id" =>
                $row['employee_id'],

            "employee_number" =>
                $row['employee_number'],

            "employee_name" =>
                $fullName,

            "branch_name" =>
                $row['branch_name'] ?? 'Unassigned',

            "position_name" =>
                $row['position_name'] ?? 'Unassigned',

            "status" =>
                $row['status'],

            "attendance_status" =>
                $row['attendance_status'],

            "ot_hours" =>
                (float)$row['ot_hours']

        ];

    }


    sendResponse($data);

}


/* =========================================================
   ALERTS
========================================================= */

if ($action === 'alerts') {

    $alerts = [];


    /* LATE EMPLOYEES */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM attendance

        WHERE attendance_date = ?

          AND status = 'Late'

    ");

    $stmt->bind_param("s", $today);

    $stmt->execute();

    $lateToday = (int)(
        $stmt->get_result()->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    if ($lateToday > 0) {

        $alerts[] = [

            "type" => "warning",

            "icon" => "fa-clock",

            "title" =>
                $lateToday . " employee(s) marked late",

            "message" =>
                "Review today's late attendance records."

        ];

    }


    /* PENDING LEAVE */

    $result = $conn->query("

        SELECT COUNT(*) AS total

        FROM leave_requests

        WHERE status = 'Pending'

    ");

    $pendingLeave = (int)(
        $result->fetch_assoc()['total'] ?? 0
    );


    if ($pendingLeave > 0) {

        $alerts[] = [

            "type" => "info",

            "icon" => "fa-calendar-check",

            "title" =>
                $pendingLeave . " pending leave request(s)",

            "message" =>
                "Leave requests require administrative review."

        ];

    }


    /* HIGH OT */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM attendance

        WHERE attendance_date = ?

          AND ot_hours >= 3

    ");

    $stmt->bind_param("s", $today);

    $stmt->execute();

    $highOT = (int)(
        $stmt->get_result()->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    if ($highOT > 0) {

        $alerts[] = [

            "type" => "warning",

            "icon" => "fa-business-time",

            "title" =>
                $highOT . " employee(s) with 3+ OT hours",

            "message" =>
                "Review overtime records for today."

        ];

    }


    /* SCHEDULE GAPS */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM schedules s

        INNER JOIN employees e

            ON e.employee_id = s.employee_id

        WHERE s.schedule_date = ?

          AND e.status = 'Active'

          AND s.schedule_status = 'Scheduled'

          AND NOT EXISTS (

              SELECT 1

              FROM attendance a

              WHERE a.employee_id = s.employee_id

                AND a.attendance_date = s.schedule_date

          )

          AND NOT EXISTS (

              SELECT 1

              FROM leave_requests l

              WHERE l.employee_id = s.employee_id

                AND l.status = 'Approved'

                AND s.schedule_date
                    BETWEEN l.start_date AND l.end_date

          )

    ");

    $stmt->bind_param("s", $today);

    $stmt->execute();

    $scheduleGapCount = (int)(
        $stmt->get_result()->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    if ($scheduleGapCount > 0) {

        $alerts[] = [

            "type" => "danger",

            "icon" => "fa-calendar-xmark",

            "title" =>
                $scheduleGapCount .
                " scheduled employee(s) without attendance",

            "message" =>
                "Review attendance and schedule coverage."

        ];

    }


    sendResponse($alerts);

}


/* =========================================================
   INVALID ACTION
========================================================= */

sendError("Invalid dashboard action.");

?>