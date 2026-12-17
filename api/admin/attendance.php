<?php

session_start();

header("Content-Type: application/json; charset=utf-8");

require_once "../../config/database.php";

/*
=========================================================
ADMIN ACCESS
=========================================================
*/

if (
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin'
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);

    exit;
}

/*
=========================================================
ACTION
=========================================================
*/

$action = $_GET['action'] ?? 'weekly';

/*
=========================================================
WEEKLY ATTENDANCE
=========================================================
*/

if ($action === 'weekly') {

    $start = $_GET['start'] ?? date('Y-m-d');
    $end   = $_GET['end'] ?? $start;

    /*
    -----------------------------------------------------
    VALIDATE DATE
    -----------------------------------------------------
    */

    $startDate = DateTime::createFromFormat('!Y-m-d', $start);
    $endDate   = DateTime::createFromFormat('!Y-m-d', $end);

    if (
        !$startDate ||
        !$endDate ||
        $startDate->format('Y-m-d') !== $start ||
        $endDate->format('Y-m-d') !== $end ||
        $start > $end
    ) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid date range."
        ]);

        exit;
    }

    /*
    =====================================================
    LOAD SCHEDULE + ATTENDANCE + REMARKS
    =====================================================
    */

    $sql = "
        SELECT
            e.employee_id,
            e.employee_number,

            CONCAT(
                e.first_name,
                ' ',
                e.last_name
            ) AS employee_name,

            e.branch_id,
            b.branch_name,
            e.position_id,
            p.position_name,

            s.schedule_date AS attendance_date,
            s.schedule_status,

            CASE
                WHEN s.schedule_status = 'Leave'
                    THEN 'Leave'

                WHEN s.schedule_status = 'Rest Day'
                    THEN 'Rest Day'

                WHEN EXISTS (
                    SELECT 1
                    FROM schedule_replacements sr
                    WHERE sr.reliever_employee_id = s.employee_id
                      AND sr.replacement_date = s.schedule_date
                      AND sr.status IN ('Approved', 'Completed')
                )
                    THEN 'Reliever'

                ELSE 'Scheduled'
            END AS remarks,

            a.attendance_id,
            a.time_in,
            a.break_in,
            a.break_end,
            a.time_out,

            COALESCE(a.total_hours, 0) AS total_hours,
            COALESCE(a.ot_hours, 0) AS ot_hours,

            COALESCE(
                a.status,
                CASE
                    WHEN s.schedule_status = 'Leave'
                        THEN 'Leave'
                    ELSE 'Absent'
                END
            ) AS status,

            COALESCE(a.is_ob, 0) AS is_ob,
            COALESCE(a.ob_reason, '') AS ob_reason

        FROM schedules s

        INNER JOIN employees e
            ON e.employee_id = s.employee_id

        LEFT JOIN branches b
            ON b.branch_id = e.branch_id
        LEFT JOIN positions p
            ON p.position_id = e.position_id    

        LEFT JOIN attendance a
            ON a.employee_id = s.employee_id
           AND a.attendance_date = s.schedule_date

        WHERE
            e.status = 'Active'
            AND s.schedule_date BETWEEN ? AND ?

        ORDER BY
            s.schedule_date ASC,
            b.branch_name ASC,
            e.employee_number ASC
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Database prepare error: " . $conn->error
        ]);

        exit;
    }

    $stmt->bind_param("ss", $start, $end);

    if (!$stmt->execute()) {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Database execution error: " . $stmt->error
        ]);

        $stmt->close();
        $conn->close();

        exit;
    }

    $result = $stmt->get_result();
    $data = [];

    while ($row = $result->fetch_assoc()) {

        $data[] = [
            "employee_id" =>
                $row["employee_id"],

            "employee_number" =>
                $row["employee_number"],

            "employee_name" =>
                $row["employee_name"],

            "branch_id" =>
                $row["branch_id"],

            "branch_name" =>
                $row["branch_name"],

            "position_id" =>
                $row["position_id"],

            "position_name" =>
                $row["position_name"] ?? "Unassigned",    

            "attendance_date" =>
                $row["attendance_date"],

            "attendance_id" =>
                $row["attendance_id"],

            "time_in" =>
                $row["time_in"],

            "break_in" =>
                $row["break_in"],

            "break_end" =>
                $row["break_end"],

            "time_out" =>
                $row["time_out"],

            "total_hours" =>
                (float)$row["total_hours"],

            "ot_hours" =>
                (float)$row["ot_hours"],

            "remarks" =>
                $row["remarks"] ?? "Scheduled",

            "status" =>
                $row["status"],

            "is_ob" =>
                (int)$row["is_ob"],

            "ob_reason" =>
                $row["ob_reason"]
        ];
    }

    /*
    =====================================================
    LOAD ACTIVE BRANCHES
    =====================================================
    */

    $branches = [];

    $branchResult = $conn->query("
        SELECT
            branch_id,
            branch_name
        FROM branches
        WHERE status = 'Active'
        ORDER BY branch_name ASC
    ");

    if ($branchResult) {
        while ($branch = $branchResult->fetch_assoc()) {
            $branches[] = $branch;
        }
    }

    /*
    =====================================================
    RESPONSE
    =====================================================
    */

    echo json_encode([
        "success" => true,
        "start" => $start,
        "end" => $end,
        "count" => count($data),
        "data" => $data,
        "branches" => $branches
    ], JSON_UNESCAPED_UNICODE);

    $stmt->close();
    $conn->close();

    exit;
}

/*
=========================================================
INVALID ACTION
=========================================================
*/

echo json_encode([
    "success" => false,
    "message" => "Invalid action."
]);

$conn->close();

?>