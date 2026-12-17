<?php

session_start();

header("Content-Type: application/json");

require_once "../../config/database.php";


/* =========================================================
   AUTHORIZATION
========================================================= */

if (
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'manager'
) {

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);

    exit;
}


/* =========================================================
   GET MANAGER BRANCH
========================================================= */

$branch_id = (int)($_SESSION['branch_id'] ?? 0);

if ($branch_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "No branch assigned to this manager."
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


$action = $_GET['action'] ?? 'summary';

$today = date("Y-m-d");


/* =========================================================
   SUMMARY
========================================================= */

if ($action === 'summary') {

    /* =====================================================
       ACTIVE EMPLOYEES IN MANAGER'S BRANCH ONLY
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM employees

        WHERE branch_id = ?

          AND status = 'Active'

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $totalEmployees = (int)(
        $stmt
            ->get_result()
            ->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    /* =====================================================
       TODAY ATTENDANCE — BRANCH ONLY
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT

            SUM(a.status = 'Present') AS present,

            SUM(a.status = 'Late') AS late,

            SUM(a.status = 'Absent') AS absent,

            SUM(a.status = 'Leave') AS leave_count,

            COUNT(*) AS records,

            COALESCE(
                SUM(a.total_hours),
                0
            ) AS total_hours,

            COALESCE(
                SUM(a.ot_hours),
                0
            ) AS ot_hours

        FROM attendance a

        INNER JOIN employees e

            ON e.employee_id = a.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

          AND a.attendance_date = ?

    ");

    $stmt->bind_param(
        "is",
        $branch_id,
        $today
    );

    $stmt->execute();

    $attendance =
        $stmt
            ->get_result()
            ->fetch_assoc();

    $stmt->close();


    $present =
        (int)($attendance['present'] ?? 0);

    $late =
        (int)($attendance['late'] ?? 0);

    $absent =
        (int)($attendance['absent'] ?? 0);

    $leaveCount =
        (int)($attendance['leave_count'] ?? 0);

    $attendanceRecords =
        (int)($attendance['records'] ?? 0);


    /* =====================================================
       ATTENDANCE RATE

       Present + Late = Employees who reported
    ====================================================== */

    $attendanceRate = 0;

    if ($totalEmployees > 0) {

        $attendanceRate =
            (
                ($present + $late)
                /
                $totalEmployees
            ) * 100;

    }


    /* =====================================================
       SCHEDULED TODAY — BRANCH ONLY
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM schedules s

        INNER JOIN employees e

            ON e.employee_id = s.employee_id

        WHERE s.branch_id = ?

          AND e.branch_id = ?

          AND e.status = 'Active'

          AND s.schedule_date = ?

          AND s.schedule_status = 'Scheduled'

    ");

    $stmt->bind_param(
        "iis",
        $branch_id,
        $branch_id,
        $today
    );

    $stmt->execute();

    $scheduledToday = (int)(
        $stmt
            ->get_result()
            ->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    /* =====================================================
       APPROVED LEAVE TODAY — BRANCH ONLY
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM leave_requests l

        INNER JOIN employees e

            ON e.employee_id = l.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

          AND l.status = 'Approved'

          AND l.start_date <= ?

          AND l.end_date >= ?

    ");

    $stmt->bind_param(
        "iss",
        $branch_id,
        $today,
        $today
    );

    $stmt->execute();

    $leaveToday = (int)(
        $stmt
            ->get_result()
            ->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    /* =====================================================
       PENDING LEAVE — BRANCH ONLY
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM leave_requests l

        INNER JOIN employees e

            ON e.employee_id = l.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

          AND l.status = 'Pending'

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $pendingLeave = (int)(
        $stmt
            ->get_result()
            ->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    /* =====================================================
       SCHEDULE GAPS
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM schedules s

        INNER JOIN employees e

            ON e.employee_id = s.employee_id

        WHERE s.branch_id = ?

          AND e.branch_id = ?

          AND e.status = 'Active'

          AND s.schedule_date = ?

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
                    BETWEEN l.start_date
                    AND l.end_date

          )

    ");

    $stmt->bind_param(
        "iis",
        $branch_id,
        $branch_id,
        $today
    );

    $stmt->execute();

    $scheduleGaps = (int)(
        $stmt
            ->get_result()
            ->fetch_assoc()['total'] ?? 0
    );

    $stmt->close();


    sendResponse([

        "branch_id" =>
            $branch_id,

        "employees" =>
            $totalEmployees,

        "attendance" => [

            "present" =>
                $present,

            "late" =>
                $late,

            "absent" =>
                $absent,

            "leave" =>
                $leaveCount,

            "records" =>
                $attendanceRecords,

            "rate" =>
                round(
                    $attendanceRate,
                    2
                ),

            "hours" =>
                (float)(
                    $attendance['total_hours']
                    ?? 0
                ),

            "ot_hours" =>
                (float)(
                    $attendance['ot_hours']
                    ?? 0
                )

        ],

        "schedule" => [

            "today" =>
                $scheduledToday,

            "gaps" =>
                $scheduleGaps

        ],

        "leave" => [

            "today" =>
                $leaveToday,

            "pending" =>
                $pendingLeave

        ]

    ]);

}


/* =========================================================
   ATTENDANCE TREND
========================================================= */

if ($action === 'attendance_trend') {

    $stmt = $conn->prepare("

        SELECT

            a.attendance_date,

            SUM(
                a.status = 'Present'
            ) AS present,

            SUM(
                a.status = 'Late'
            ) AS late,

            SUM(
                a.status = 'Absent'
            ) AS absent,

            SUM(
                a.status = 'Leave'
            ) AS leave_count

        FROM attendance a

        INNER JOIN employees e

            ON e.employee_id = a.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

        GROUP BY
            a.attendance_date

        ORDER BY
            a.attendance_date DESC

        LIMIT 30

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $data = [];

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] = [

            "attendance_date" =>
                $row['attendance_date'],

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

    $stmt->close();


    $data = array_reverse($data);


    sendResponse($data);

}


/* =========================================================
   ATTENDANCE STATUS
========================================================= */

if ($action === 'attendance_status') {

    $stmt = $conn->prepare("

        SELECT

            SUM(
                a.status = 'Present'
            ) AS present,

            SUM(
                a.status = 'Late'
            ) AS late,

            SUM(
                a.status = 'Absent'
            ) AS absent,

            SUM(
                a.status = 'Leave'
            ) AS leave_count

        FROM attendance a

        INNER JOIN employees e

            ON e.employee_id = a.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

          AND a.attendance_date = ?

    ");

    $stmt->bind_param(
        "is",
        $branch_id,
        $today
    );

    $stmt->execute();

    $row =
        $stmt
            ->get_result()
            ->fetch_assoc();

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
   POSITION DISTRIBUTION
========================================================= */

if ($action === 'position') {

    $stmt = $conn->prepare("

        SELECT

            p.position_id,

            p.position_name,

            COUNT(e.employee_id) AS total

        FROM employees e

        INNER JOIN positions p

            ON p.position_id = e.position_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

        GROUP BY

            p.position_id,

            p.position_name

        ORDER BY

            total DESC,

            p.position_name ASC

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $data = [];

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] = [

            "position_id" =>
                (int)$row['position_id'],

            "position_name" =>
                $row['position_name'],

            "total" =>
                (int)$row['total']

        ];

    }

    $stmt->close();


    sendResponse($data);

}


/* =========================================================
   EMPLOYEE STATUS
========================================================= */

if ($action === 'status') {

    $stmt = $conn->prepare("

        SELECT

            e.status,

            COUNT(*) AS total

        FROM employees e

        WHERE e.branch_id = ?

        GROUP BY e.status

        ORDER BY total DESC

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $data = [];

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] = [

            "status" =>
                $row['status'],

            "total" =>
                (int)$row['total']

        ];

    }

    $stmt->close();


    sendResponse($data);

}


/* =========================================================
   HOURS TREND
========================================================= */

if ($action === 'hours_trend') {

    $stmt = $conn->prepare("

        SELECT

            a.attendance_date,

            COALESCE(
                SUM(a.total_hours),
                0
            ) AS total_hours,

            COALESCE(
                SUM(a.ot_hours),
                0
            ) AS ot_hours

        FROM attendance a

        INNER JOIN employees e

            ON e.employee_id = a.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

        GROUP BY
            a.attendance_date

        ORDER BY
            a.attendance_date DESC

        LIMIT 30

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $data = [];

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] = [

            "attendance_date" =>
                $row['attendance_date'],

            "total_hours" =>
                (float)$row['total_hours'],

            "ot_hours" =>
                (float)$row['ot_hours']

        ];

    }

    $stmt->close();


    $data = array_reverse($data);


    sendResponse($data);

}


/* =========================================================
   OT BY EMPLOYEE
========================================================= */

if ($action === 'ot_employee') {

    $stmt = $conn->prepare("

        SELECT

            e.employee_id,

            e.first_name,

            e.last_name,

            COALESCE(
                SUM(a.ot_hours),
                0
            ) AS ot_hours

        FROM employees e

        LEFT JOIN attendance a

            ON a.employee_id = e.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

        GROUP BY

            e.employee_id,

            e.first_name,

            e.last_name

        ORDER BY

            ot_hours DESC,

            e.last_name ASC

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $data = [];

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] = [

            "employee_id" =>
                $row['employee_id'],

            "employee_name" =>
                trim(
                    $row['first_name']
                    . " "
                    . $row['last_name']
                ),

            "ot_hours" =>
                (float)$row['ot_hours']

        ];

    }

    $stmt->close();


    sendResponse($data);

}


/* =========================================================
   LEAVE
========================================================= */

if ($action === 'leave') {

    $stmt = $conn->prepare("

        SELECT

            l.status,

            COUNT(*) AS total

        FROM leave_requests l

        INNER JOIN employees e

            ON e.employee_id = l.employee_id

        WHERE e.branch_id = ?

        GROUP BY l.status

        ORDER BY total DESC

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $data = [];

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] = [

            "status" =>
                $row['status'],

            "total" =>
                (int)$row['total']

        ];

    }

    $stmt->close();


    sendResponse($data);

}


/* =========================================================
   OFFICIAL BUSINESS
========================================================= */

if ($action === 'ob') {

    $stmt = $conn->prepare("

        SELECT

            CASE

                WHEN a.ob_reason IS NULL
                    OR TRIM(a.ob_reason) = ''

                THEN 'Unspecified'

                ELSE TRIM(a.ob_reason)

            END AS reason,

            COUNT(*) AS total

        FROM attendance a

        INNER JOIN employees e

            ON e.employee_id = a.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

          AND a.is_ob = 1

        GROUP BY

            CASE

                WHEN a.ob_reason IS NULL
                    OR TRIM(a.ob_reason) = ''

                THEN 'Unspecified'

                ELSE TRIM(a.ob_reason)

            END

        ORDER BY total DESC

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $data = [];

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $data[] = [

            "reason" =>
                $row['reason'],

            "total" =>
                (int)$row['total']

        ];

    }

    $stmt->close();


    sendResponse($data);

}


/* =========================================================
   EMPLOYEES
========================================================= */

if ($action === 'employees') {

    $stmt = $conn->prepare("

        SELECT

            e.employee_id,

            e.employee_number,

            e.first_name,

            e.middle_name,

            e.last_name,

            e.status,

            p.position_name,

            COALESCE(
                a.status,
                'No Record'
            ) AS attendance_status,

            COALESCE(
                a.ot_hours,
                0
            ) AS ot_hours

        FROM employees e

        LEFT JOIN positions p

            ON p.position_id = e.position_id

        LEFT JOIN attendance a

            ON a.employee_id = e.employee_id

            AND a.attendance_date = ?

        WHERE e.branch_id = ?

        ORDER BY

            e.status = 'Active' DESC,

            e.last_name ASC,

            e.first_name ASC

    ");

    $stmt->bind_param(
        "si",
        $today,
        $branch_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    $data = [];

    while (
        $row =
        $result->fetch_assoc()
    ) {

        $fullName =
            trim(

                $row['first_name']
                . " "

                . (
                    $row['middle_name']
                    ?
                    $row['middle_name'] . " "
                    :
                    ""
                )

                . $row['last_name']

            );


        $data[] = [

            "employee_id" =>
                $row['employee_id'],

            "employee_number" =>
                $row['employee_number'],

            "employee_name" =>
                $fullName,

            "position_name" =>
                $row['position_name']
                ?? "Unassigned",

            "status" =>
                $row['status'],

            "attendance_status" =>
                $row['attendance_status'],

            "ot_hours" =>
                (float)$row['ot_hours']

        ];

    }

    $stmt->close();


    sendResponse($data);

}


/* =========================================================
   ALERTS
========================================================= */

if ($action === 'alerts') {

    $alerts = [];


    /* =====================================================
       LATE
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM attendance a

        INNER JOIN employees e

            ON e.employee_id = a.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

          AND a.attendance_date = ?

          AND a.status = 'Late'

    ");

    $stmt->bind_param(
        "is",
        $branch_id,
        $today
    );

    $stmt->execute();

    $late =
        (int)(
            $stmt
                ->get_result()
                ->fetch_assoc()['total']
            ?? 0
        );

    $stmt->close();


    if ($late > 0) {

        $alerts[] = [

            "type" =>
                "warning",

            "icon" =>
                "fa-clock",

            "title" =>
                $late .
                " employee(s) marked late",

            "message" =>
                "Review today's branch attendance."

        ];

    }


    /* =====================================================
       PENDING LEAVE
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM leave_requests l

        INNER JOIN employees e

            ON e.employee_id = l.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

          AND l.status = 'Pending'

    ");

    $stmt->bind_param(
        "i",
        $branch_id
    );

    $stmt->execute();

    $pending =
        (int)(
            $stmt
                ->get_result()
                ->fetch_assoc()['total']
            ?? 0
        );

    $stmt->close();


    if ($pending > 0) {

        $alerts[] = [

            "type" =>
                "info",

            "icon" =>
                "fa-calendar-check",

            "title" =>
                $pending .
                " pending leave request(s)",

            "message" =>
                "Branch leave requests require review."

        ];

    }


    /* =====================================================
       HIGH OT
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM attendance a

        INNER JOIN employees e

            ON e.employee_id = a.employee_id

        WHERE e.branch_id = ?

          AND e.status = 'Active'

          AND a.attendance_date = ?

          AND a.ot_hours >= 3

    ");

    $stmt->bind_param(
        "is",
        $branch_id,
        $today
    );

    $stmt->execute();

    $highOT =
        (int)(
            $stmt
                ->get_result()
                ->fetch_assoc()['total']
            ?? 0
        );

    $stmt->close();


    if ($highOT > 0) {

        $alerts[] = [

            "type" =>
                "warning",

            "icon" =>
                "fa-business-time",

            "title" =>
                $highOT .
                " employee(s) with 3+ OT hours",

            "message" =>
                "Review overtime records."

        ];

    }


    /* =====================================================
       SCHEDULE GAPS
    ====================================================== */

    $stmt = $conn->prepare("

        SELECT COUNT(*) AS total

        FROM schedules s

        INNER JOIN employees e

            ON e.employee_id = s.employee_id

        WHERE s.branch_id = ?

          AND e.branch_id = ?

          AND e.status = 'Active'

          AND s.schedule_date = ?

          AND s.schedule_status = 'Scheduled'

          AND NOT EXISTS (

              SELECT 1

              FROM attendance a

              WHERE a.employee_id = s.employee_id

                AND a.attendance_date =
                    s.schedule_date

          )

          AND NOT EXISTS (

              SELECT 1

              FROM leave_requests l

              WHERE l.employee_id = s.employee_id

                AND l.status = 'Approved'

                AND s.schedule_date
                    BETWEEN l.start_date
                    AND l.end_date

          )

    ");

    $stmt->bind_param(
        "iis",
        $branch_id,
        $branch_id,
        $today
    );

    $stmt->execute();

    $gaps =
        (int)(
            $stmt
                ->get_result()
                ->fetch_assoc()['total']
            ?? 0
        );

    $stmt->close();


    if ($gaps > 0) {

        $alerts[] = [

            "type" =>
                "danger",

            "icon" =>
                "fa-calendar-xmark",

            "title" =>
                $gaps .
                " scheduled employee(s) without attendance",

            "message" =>
                "Review branch schedule coverage."

        ];

    }


    sendResponse($alerts);

}


/* =========================================================
   INVALID ACTION
========================================================= */

sendError(
    "Invalid manager dashboard action."
);

?>