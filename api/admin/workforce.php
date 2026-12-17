<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

if (
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin'
) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);

    exit;
}

require_once "../../config/database.php";


/*
|--------------------------------------------------------------------------
| BASIC SETTINGS
|--------------------------------------------------------------------------
*/

date_default_timezone_set("Asia/Manila");

$action = strtolower(trim($_GET['action'] ?? 'all'));

$today = date("Y-m-d");

$startDate = $_GET['start'] ?? date(
    "Y-m-d",
    strtotime("-29 days")
);

$endDate = $_GET['end'] ?? $today;


/*
|--------------------------------------------------------------------------
| DATE VALIDATION
|--------------------------------------------------------------------------
*/

$startObj = DateTime::createFromFormat("Y-m-d", $startDate);
$endObj   = DateTime::createFromFormat("Y-m-d", $endDate);

if (
    !$startObj ||
    !$endObj ||
    $startObj->format("Y-m-d") !== $startDate ||
    $endObj->format("Y-m-d") !== $endDate
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid date format. Use YYYY-MM-DD."
    ]);

    exit;
}


if ($startDate > $endDate) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Start date cannot be later than end date."
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/


function safeNumber($value): float
{
    return round((float)$value, 2);
}


function percentage(
    float $numerator,
    float $denominator
): float {

    if ($denominator <= 0) {
        return 0;
    }

    return round(
        min(
            100,
            max(
                0,
                ($numerator / $denominator) * 100
            )
        ),
        2
    );
}


/*
|--------------------------------------------------------------------------
| TIME TO MINUTES
|--------------------------------------------------------------------------
*/

function timeToMinutes($time): ?int
{
    if (!$time) {
        return null;
    }

    $time = trim((string)$time);

    if ($time === '') {
        return null;
    }

    /*
     * Handles:
     * 08:00
     * 08:00:00
     */

    $parts = explode(":", $time);

    if (count($parts) < 2) {
        return null;
    }

    $hour = (int)$parts[0];
    $minute = (int)$parts[1];

    return ($hour * 60) + $minute;
}


/*
|--------------------------------------------------------------------------
| CALCULATE SHIFT HOURS
|--------------------------------------------------------------------------
*/

function calculateShiftHours(
    $startTime,
    $endTime,
    $breakStart = null,
    $breakEnd = null
): float {

    $start = timeToMinutes($startTime);
    $end   = timeToMinutes($endTime);

    if ($start === null || $end === null) {
        return 8;
    }

    /*
     * Overnight shift
     */

    if ($end <= $start) {
        $end += 1440;
    }

    $minutes = $end - $start;


    /*
     * Deduct scheduled break
     */

    if (
        $breakStart &&
        $breakEnd
    ) {

        $bs = timeToMinutes($breakStart);
        $be = timeToMinutes($breakEnd);

        if (
            $bs !== null &&
            $be !== null
        ) {

            if ($be <= $bs) {
                $be += 1440;
            }

            $breakMinutes = $be - $bs;

            if ($breakMinutes > 0) {
                $minutes -= $breakMinutes;
            }
        }
    }


    if ($minutes <= 0) {
        return 8;
    }

    return round(
        $minutes / 60,
        2
    );
}


/*
|--------------------------------------------------------------------------
| CALCULATE ACTUAL HOURS
|--------------------------------------------------------------------------
*/

function calculateActualHours(
    $timeIn,
    $timeOut,
    $breakIn = null,
    $breakEnd = null
): float {

    if (!$timeIn || !$timeOut) {
        return 0;
    }

    $in = timeToMinutes($timeIn);
    $out = timeToMinutes($timeOut);

    if ($in === null || $out === null) {
        return 0;
    }


    /*
     * Overnight attendance
     */

    if ($out <= $in) {
        $out += 1440;
    }

    $minutes = $out - $in;


    /*
     * Deduct break
     */

    if (
        $breakIn &&
        $breakEnd
    ) {

        $bi = timeToMinutes($breakIn);
        $be = timeToMinutes($breakEnd);

        if (
            $bi !== null &&
            $be !== null
        ) {

            if ($be <= $bi) {
                $be += 1440;
            }

            $breakMinutes = $be - $bi;

            if ($breakMinutes > 0) {
                $minutes -= $breakMinutes;
            }
        }
    }


    if ($minutes <= 0) {
        return 0;
    }

    return round(
        $minutes / 60,
        2
    );
}


/*
|--------------------------------------------------------------------------
| DETERMINE LATE
|--------------------------------------------------------------------------
*/

function isLate(
    $scheduleStart,
    $actualTimeIn
): bool {

    $scheduled = timeToMinutes($scheduleStart);
    $actual = timeToMinutes($actualTimeIn);

    if (
        $scheduled === null ||
        $actual === null
    ) {
        return false;
    }

    /*
     * 1-minute grace period.
     */

    return $actual > ($scheduled + 1);
}


/*
|--------------------------------------------------------------------------
| AWARD CALCULATION
|--------------------------------------------------------------------------
*/

function getAwards(array $employee): array
{

    $awards = [];


    $attendance =
        (float)$employee['attendance_rate'];

    $punctuality =
        (float)$employee['punctuality_rate'];

    $schedule =
        (float)$employee['schedule_adherence'];

    $working =
        (float)$employee['working_hours_score'];

    $ot =
        (float)$employee['ot_hours'];

    $performance =
        (float)$employee['performance_score'];

    $present =
        (int)$employee['present_days'];

    $absent =
        (int)$employee['absent_days'];


    /*
     * Attendance Excellence
     */

    if (
        $present > 0 &&
        $attendance >= 95 &&
        $absent === 0
    ) {

        $awards[] = [
            "name" => "Attendance Excellence",
            "basis" =>
                "Attendance rate of " .
                number_format($attendance, 2) .
                "% with no recorded absence."
        ];
    }


    /*
     * Punctuality Recognition
     */

    if (
        $present > 0 &&
        $punctuality >= 95
    ) {

        $awards[] = [
            "name" => "Punctuality Recognition",
            "basis" =>
                "Punctuality rate of " .
                number_format($punctuality, 2) .
                "%."
        ];
    }


    /*
     * Schedule Reliability
     */

    if (
        $present > 0 &&
        $schedule >= 95
    ) {

        $awards[] = [
            "name" => "Schedule Reliability",
            "basis" =>
                "Schedule adherence of " .
                number_format($schedule, 2) .
                "%."
        ];
    }


    /*
     * Full Schedule Commitment
     */

    if (
        $working >= 95
    ) {

        $awards[] = [
            "name" => "Full Schedule Commitment",
            "basis" =>
                "Working-hours score of " .
                number_format($working, 2) .
                "%."
        ];
    }


    /*
     * OT Contribution
     */

    if (
        $ot >= 20
    ) {

        $awards[] = [
            "name" => "OT Contribution",
            "basis" =>
                number_format($ot, 2) .
                " overtime hours recorded."
        ];
    }


    /*
     * Overall Performance
     */

    if (
        $performance >= 90
    ) {

        $awards[] = [
            "name" => "Overall Performance Recognition",
            "basis" =>
                "Overall performance score of " .
                number_format($performance, 2) .
                "%."
        ];
    }


    return $awards;
}


/*
|--------------------------------------------------------------------------
| GET EMPLOYEES
|--------------------------------------------------------------------------
*/

function getEmployees(
    mysqli $conn
): array {

    $sql = "

        SELECT

            e.employee_id,
            e.employee_number,
            e.first_name,
            e.middle_name,
            e.last_name,

            e.branch_id,
            e.position_id,

            e.status,

            COALESCE(
                b.branch_name,
                'Unassigned'
            ) AS branch_name,

            COALESCE(
                p.position_name,
                'Unassigned'
            ) AS position_name

        FROM employees e

        LEFT JOIN branches b
            ON b.branch_id = e.branch_id

        LEFT JOIN positions p
            ON p.position_id = e.position_id

        WHERE e.status = 'Active'

        ORDER BY
            e.last_name ASC,
            e.first_name ASC

    ";


    $result = $conn->query($sql);

    if (!$result) {

        throw new Exception(
            "Employee query failed: " .
            $conn->error
        );
    }


    $employees = [];

    while ($row = $result->fetch_assoc()) {

        $employees[] = $row;
    }


    return $employees;
}


/*
|--------------------------------------------------------------------------
| GET SCHEDULES
|--------------------------------------------------------------------------
*/

function getSchedules(
    mysqli $conn,
    string $startDate,
    string $endDate
): array {

    $sql = "

        SELECT

            s.schedule_id,
            s.employee_id,
            s.branch_id,
            s.schedule_date,

            s.start_time,
            s.end_time,

            s.break_start,
            s.break_end,

            s.schedule_status

        FROM schedules s

        WHERE s.schedule_date
            BETWEEN ?
            AND ?

        ORDER BY
            s.schedule_date ASC

    ";


    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Schedule prepare failed: " .
            $conn->error
        );
    }


    $stmt->bind_param(
        "ss",
        $startDate,
        $endDate
    );


    if (!$stmt->execute()) {

        throw new Exception(
            "Schedule execute failed: " .
            $stmt->error
        );
    }


    $result = $stmt->get_result();

    $rows = [];


    while ($row = $result->fetch_assoc()) {

        $rows[] = $row;
    }


    $stmt->close();

    return $rows;
}


/*
|--------------------------------------------------------------------------
| GET ATTENDANCE
|--------------------------------------------------------------------------
*/

function getAttendance(
    mysqli $conn,
    string $startDate,
    string $endDate
): array {

    $sql = "

        SELECT

            a.attendance_id,
            a.employee_id,
            a.attendance_date,

            a.time_in,
            a.break_in,
            a.break_end,
            a.time_out,

            a.total_hours,
            a.ot_hours,

            a.status,

            a.is_ob,
            a.ob_reason

        FROM attendance a

        WHERE a.attendance_date
            BETWEEN ?
            AND ?

    ";


    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Attendance prepare failed: " .
            $conn->error
        );
    }


    $stmt->bind_param(
        "ss",
        $startDate,
        $endDate
    );


    if (!$stmt->execute()) {

        throw new Exception(
            "Attendance execute failed: " .
            $stmt->error
        );
    }


    $result = $stmt->get_result();

    $rows = [];


    while ($row = $result->fetch_assoc()) {

        $rows[] = $row;
    }


    $stmt->close();

    return $rows;
}


/*
|--------------------------------------------------------------------------
| BUILD PERFORMANCE
|--------------------------------------------------------------------------
*/

function buildPerformance(
    array $employees,
    array $schedules,
    array $attendance,
    string $startDate,
    string $endDate
): array {


    /*
     * -------------------------------------------------------
     * INDEX SCHEDULES
     * -------------------------------------------------------
     */

    $scheduleMap = [];

    foreach ($schedules as $schedule) {

        $employeeId =
            (string)$schedule['employee_id'];

        $date =
            $schedule['schedule_date'];

        $key =
            $employeeId .
            "|" .
            $date;


        $scheduleMap[$key] = $schedule;
    }


    /*
     * -------------------------------------------------------
     * INDEX ATTENDANCE
     * -------------------------------------------------------
     */

    $attendanceMap = [];

    foreach ($attendance as $row) {

        $employeeId =
            (string)$row['employee_id'];

        $date =
            $row['attendance_date'];

        $key =
            $employeeId .
            "|" .
            $date;


        $attendanceMap[$key] = $row;
    }


    /*
     * -------------------------------------------------------
     * EMPLOYEE METRICS
     * -------------------------------------------------------
     */

    $performanceRows = [];


    foreach ($employees as $employee) {


        $employeeId =
            (string)$employee['employee_id'];


        $scheduledDays = 0;
        $approvedLeaveDays = 0;

        $presentDays = 0;
        $lateDays = 0;
        $onTimeDays = 0;

        $completedShifts = 0;

        $expectedHours = 0;
        $actualHours = 0;

        $otHours = 0;

        $absentDays = 0;


        /*
         * ---------------------------------------------------
         * LOOP DATES
         * ---------------------------------------------------
         */

        $periodStart =
            new DateTime($startDate);

        $periodEnd =
            new DateTime($endDate);

        $periodEnd->modify("+1 day");


        $period = new DatePeriod(
            $periodStart,
            new DateInterval("P1D"),
            $periodEnd
        );


        foreach ($period as $dateObj) {

            $date =
                $dateObj->format("Y-m-d");

            $key =
                $employeeId .
                "|" .
                $date;


            if (
                !isset(
                    $scheduleMap[$key]
                )
            ) {
                continue;
            }


            $schedule =
                $scheduleMap[$key];


            /*
             * Only scheduled workdays
             */

            if (
                $schedule['schedule_status']
                !== 'Scheduled'
            ) {
                continue;
            }


            $scheduledDays++;


            /*
             * Expected scheduled hours
             */

            $shiftHours =
                calculateShiftHours(
                    $schedule['start_time'],
                    $schedule['end_time'],
                    $schedule['break_start'],
                    $schedule['break_end']
                );


            $expectedHours +=
                $shiftHours;


            /*
             * Attendance
             */

            $att =
                $attendanceMap[$key]
                ?? null;


            if (!$att) {

                $absentDays++;

                continue;
            }


            /*
             * Present / Late
             */

            $hasTimeIn =
                !empty($att['time_in']);


            $status =
                strtolower(
                    trim(
                        (string)$att['status']
                    )
                );


            $isPresent =
                $hasTimeIn ||
                in_array(
                    $status,
                    [
                        'present',
                        'late'
                    ],
                    true
                );


            if (!$isPresent) {

                $absentDays++;

                continue;
            }


            $presentDays++;


            /*
             * Late calculation
             */

            $late =
                ($status === 'late');


            if (
                !$late &&
                !empty($att['time_in'])
            ) {

                $late =
                    isLate(
                        $schedule['start_time'],
                        $att['time_in']
                    );
            }


            if ($late) {

                $lateDays++;

            } else {

                $onTimeDays++;

            }


            /*
             * Completed shift
             */

            if (
                !empty($att['time_in']) &&
                !empty($att['time_out'])
            ) {

                $completedShifts++;
            }


            /*
             * Actual hours
             */

            $hours =
                (float)($att['total_hours'] ?? 0);


            /*
             * If total_hours isn't available,
             * calculate from time records.
             */

            if (
                $hours <= 0 &&
                !empty($att['time_in']) &&
                !empty($att['time_out'])
            ) {

                $hours =
                    calculateActualHours(
                        $att['time_in'],
                        $att['time_out'],
                        $att['break_in'] ?? null,
                        $att['break_end'] ?? null
                    );
            }


            if ($hours > 0) {

                $actualHours += $hours;
            }


            /*
             * OT
             */

            $ot =
                (float)($att['ot_hours'] ?? 0);

            if ($ot > 0) {

                $otHours += $ot;
            }

        }


        /*
         * ---------------------------------------------------
         * PERFORMANCE METRICS
         * ---------------------------------------------------
         */


        /*
         * Attendance
         */

        $attendanceRate =
            percentage(
                $presentDays,
                $scheduledDays
            );


        /*
         * Punctuality
         */

        $punctualityRate =
            percentage(
                $onTimeDays,
                $presentDays
            );


        /*
         * Schedule adherence
         */

        $scheduleAdherence =
            percentage(
                $completedShifts,
                $presentDays
            );


        /*
         * Working hours score
         */

        $workingHoursScore =
            percentage(
                $actualHours,
                $expectedHours
            );


        /*
         * OT contribution
         *
         * 20 OT hours = 100 OT score.
         */

        $otScore =
            min(
                100,
                max(
                    0,
                    ($otHours / 20) * 100
                )
            );


        /*
         * FINAL PERFORMANCE
         *
         * Attendance      30%
         * Punctuality     25%
         * Schedule        20%
         * Working Hours   15%
         * OT              10%
         */

        $performanceScore =
            (
                ($attendanceRate * 0.30) +
                ($punctualityRate * 0.25) +
                ($scheduleAdherence * 0.20) +
                ($workingHoursScore * 0.15) +
                ($otScore * 0.10)
            );


        $performanceScore =
            round(
                min(
                    100,
                    max(
                        0,
                        $performanceScore
                    )
                ),
                2
            );


        /*
         * AWARDS
         */

        $row = [

            "employee_id" =>
                $employeeId,

            "employee_number" =>
                $employee['employee_number'],

            "employee_name" =>
                trim(
                    $employee['first_name'] .
                    " " .
                    (
                        $employee['middle_name']
                        ? $employee['middle_name'] . " "
                        : ""
                    ) .
                    $employee['last_name']
                ),

            "branch_id" =>
                (int)$employee['branch_id'],

            "branch_name" =>
                $employee['branch_name'],

            "position_id" =>
                (int)$employee['position_id'],

            "position_name" =>
                $employee['position_name'],

            "scheduled_days" =>
                $scheduledDays,

            "approved_leave_days" =>
                $approvedLeaveDays,

            "present_days" =>
                $presentDays,

            "late_days" =>
                $lateDays,

            "on_time_days" =>
                $onTimeDays,

            "absent_days" =>
                max(
                    0,
                    $absentDays
                ),

            "completed_shifts" =>
                $completedShifts,

            "expected_hours" =>
                round(
                    $expectedHours,
                    2
                ),

            "actual_hours" =>
                round(
                    $actualHours,
                    2
                ),

            "attendance_rate" =>
                $attendanceRate,

            "punctuality_rate" =>
                $punctualityRate,

            "schedule_adherence" =>
                $scheduleAdherence,

            "working_hours_score" =>
                $workingHoursScore,

            "ot_hours" =>
                round(
                    $otHours,
                    2
                ),

            "ot_score" =>
                round(
                    $otScore,
                    2
                ),

            "performance_score" =>
                $performanceScore

        ];


        $awards =
            getAwards($row);


        $row['awards'] =
            $awards;

        $row['award_count'] =
            count($awards);

        $row['award_eligible'] =
            count($awards) > 0;


        $performanceRows[] =
            $row;
    }


    /*
     * Highest performance first
     */

    usort(
        $performanceRows,
        function ($a, $b) {

            return
                $b['performance_score']
                <=>
                $a['performance_score'];
        }
    );


    return $performanceRows;
}


/*
|--------------------------------------------------------------------------
| ATTENDANCE TREND
|--------------------------------------------------------------------------
*/

function buildAttendanceTrend(
    array $schedules,
    array $attendance,
    string $startDate,
    string $endDate
): array {

    $attendanceMap = [];

    foreach ($attendance as $row) {

        $key =
            $row['employee_id'] .
            "|" .
            $row['attendance_date'];

        $attendanceMap[$key] = $row;
    }


    $daily = [];

    $start =
        new DateTime($startDate);

    $end =
        new DateTime($endDate);

    $end->modify("+1 day");


    $period = new DatePeriod(
        $start,
        new DateInterval("P1D"),
        $end
    );


    foreach ($period as $dateObj) {

        $date =
            $dateObj->format("Y-m-d");

        $scheduled = 0;
        $present = 0;
        $late = 0;


        foreach ($schedules as $schedule) {

            if (
                $schedule['schedule_date']
                !== $date
            ) {
                continue;
            }


            if (
                $schedule['schedule_status']
                !== 'Scheduled'
            ) {
                continue;
            }


            $scheduled++;


            $key =
                $schedule['employee_id'] .
                "|" .
                $date;


            if (
                !isset(
                    $attendanceMap[$key]
                )
            ) {
                continue;
            }


            $att =
                $attendanceMap[$key];


            $status =
                strtolower(
                    trim(
                        (string)$att['status']
                    )
                );


            if (
                !empty($att['time_in']) ||
                in_array(
                    $status,
                    ['present', 'late'],
                    true
                )
            ) {

                $present++;
            }


            if ($status === 'late') {

                $late++;
            }
        }


        $daily[] = [

            "date" =>
                $date,

            "scheduled" =>
                $scheduled,

            "present" =>
                $present,

            "late" =>
                $late,

            "attendance_rate" =>
                percentage(
                    $present,
                    $scheduled
                )

        ];
    }


    return $daily;
}


/*
|--------------------------------------------------------------------------
| PERFORMANCE DISTRIBUTION
|--------------------------------------------------------------------------
*/

function buildPerformanceDistribution(
    array $performance
): array {

    $distribution = [

        "90-100" => 0,
        "80-89" => 0,
        "70-79" => 0,
        "60-69" => 0,
        "Below 60" => 0

    ];


    foreach ($performance as $row) {

        $score =
            (float)$row['performance_score'];


        if ($score >= 90) {

            $distribution["90-100"]++;

        } elseif ($score >= 80) {

            $distribution["80-89"]++;

        } elseif ($score >= 70) {

            $distribution["70-79"]++;

        } elseif ($score >= 60) {

            $distribution["60-69"]++;

        } else {

            $distribution["Below 60"]++;
        }
    }


    return $distribution;
}


/*
|--------------------------------------------------------------------------
| BRANCH PERFORMANCE
|--------------------------------------------------------------------------
*/

function buildBranchPerformance(
    array $performance
): array {

    $branches = [];


    foreach ($performance as $row) {

        $branchId =
            (int)$row['branch_id'];


        if (!isset($branches[$branchId])) {

            $branches[$branchId] = [

                "branch_id" =>
                    $branchId,

                "branch_name" =>
                    $row['branch_name'],

                "employees" => 0,

                "performance_total" => 0,

                "attendance_total" => 0,

                "punctuality_total" => 0,

                "schedule_total" => 0,

                "working_hours_total" => 0,

                "ot_hours" => 0,

                "award_eligible" => 0,

                "total_awards" => 0

            ];
        }


        $branches[$branchId]['employees']++;

        $branches[$branchId]['performance_total']
            += (float)$row['performance_score'];

        $branches[$branchId]['attendance_total']
            += (float)$row['attendance_rate'];

        $branches[$branchId]['punctuality_total']
            += (float)$row['punctuality_rate'];

        $branches[$branchId]['schedule_total']
            += (float)$row['schedule_adherence'];

        $branches[$branchId]['working_hours_total']
            += (float)$row['working_hours_score'];

        $branches[$branchId]['ot_hours']
            += (float)$row['ot_hours'];

        if ($row['award_eligible']) {

            $branches[$branchId]['award_eligible']++;
        }

        $branches[$branchId]['total_awards']
            += (int)$row['award_count'];
    }


    $result = [];


    foreach ($branches as $branch) {

        $count =
            max(
                1,
                (int)$branch['employees']
            );


        $result[] = [

            "branch_id" =>
                $branch['branch_id'],

            "branch_name" =>
                $branch['branch_name'],

            "employees" =>
                $branch['employees'],

            "performance_score" =>
                round(
                    $branch['performance_total'] /
                    $count,
                    2
                ),

            "attendance_rate" =>
                round(
                    $branch['attendance_total'] /
                    $count,
                    2
                ),

            "punctuality_rate" =>
                round(
                    $branch['punctuality_total'] /
                    $count,
                    2
                ),

            "schedule_adherence" =>
                round(
                    $branch['schedule_total'] /
                    $count,
                    2
                ),

            "working_hours_score" =>
                round(
                    $branch['working_hours_total'] /
                    $count,
                    2
                ),

            "ot_hours" =>
                round(
                    $branch['ot_hours'],
                    2
                ),

            "award_eligible" =>
                $branch['award_eligible'],

            "total_awards" =>
                $branch['total_awards']

        ];
    }


    usort(
        $result,
        function ($a, $b) {

            return
                $b['performance_score']
                <=>
                $a['performance_score'];
        }
    );


    return $result;
}


/*
|--------------------------------------------------------------------------
| EMPLOYEE STATUS
|--------------------------------------------------------------------------
*/

function getEmployeeStatus(
    mysqli $conn
): array {

    $sql = "

        SELECT

            status,
            COUNT(*) AS total

        FROM employees

        GROUP BY status

        ORDER BY status

    ";


    $result =
        $conn->query($sql);


    if (!$result) {

        throw new Exception(
            "Employee status query failed: " .
            $conn->error
        );
    }


    $rows = [];


    while ($row = $result->fetch_assoc()) {

        $rows[] = [

            "status" =>
                $row['status'],

            "total" =>
                (int)$row['total']

        ];
    }


    return $rows;
}


/*
|--------------------------------------------------------------------------
| POSITION DISTRIBUTION
|--------------------------------------------------------------------------
*/

function getPositionDistribution(
    mysqli $conn
): array {

    $sql = "

        SELECT

            COALESCE(
                p.position_name,
                'Unassigned'
            ) AS position_name,

            COUNT(*) AS total

        FROM employees e

        LEFT JOIN positions p
            ON p.position_id = e.position_id

        WHERE e.status = 'Active'

        GROUP BY
            e.position_id,
            p.position_name

        ORDER BY
            total DESC

    ";


    $result =
        $conn->query($sql);


    if (!$result) {

        throw new Exception(
            "Position query failed: " .
            $conn->error
        );
    }


    $rows = [];


    while ($row = $result->fetch_assoc()) {

        $rows[] = [

            "position_name" =>
                $row['position_name'],

            "total" =>
                (int)$row['total']

        ];
    }


    return $rows;
}


/*
|--------------------------------------------------------------------------
| WORKING HOURS
|--------------------------------------------------------------------------
*/

function buildHoursData(
    array $performance
): array {

    $totalHours = 0;
    $totalOT = 0;


    foreach ($performance as $row) {

        $totalHours +=
            (float)$row['actual_hours'];

        $totalOT +=
            (float)$row['ot_hours'];
    }


    return [

        "total_hours" =>
            round(
                $totalHours,
                2
            ),

        "total_ot_hours" =>
            round(
                $totalOT,
                2
            )

    ];
}


/*
|--------------------------------------------------------------------------
| KPI
|--------------------------------------------------------------------------
*/

function buildKPI(
    mysqli $conn,
    array $performance
): array {


    $totalEmployees =
        count($performance);


    /*
     * Today's attendance
     */

    $today =
        date("Y-m-d");


    $presentToday = 0;
    $lateToday = 0;


    foreach ($performance as $row) {

        /*
         * We use attendance from today's
         * schedule when available.
         *
         * Actual KPI is also recalculated
         * directly below from DB.
         */

        if (
            $row['present_days'] > 0 &&
            $today >= date("Y-m-d")
        ) {
            /*
             * No direct assumption here.
             */
        }
    }


    $sql = "

        SELECT

            COUNT(
                DISTINCT CASE

                    WHEN
                        a.time_in IS NOT NULL
                        AND a.time_in <> ''

                    THEN a.employee_id

                END
            ) AS present_today,

            COUNT(
                DISTINCT CASE

                    WHEN
                        LOWER(a.status) = 'late'

                    THEN a.employee_id

                END
            ) AS late_today

        FROM attendance a

        INNER JOIN employees e
            ON e.employee_id = a.employee_id

        WHERE
            e.status = 'Active'

            AND a.attendance_date = ?

    ";


    $stmt =
        $conn->prepare($sql);


    if (!$stmt) {

        throw new Exception(
            "Today KPI prepare failed: " .
            $conn->error
        );
    }


    $stmt->bind_param(
        "s",
        $today
    );


    $stmt->execute();


    $result =
        $stmt->get_result();


    $todayRow =
        $result->fetch_assoc();


    $stmt->close();


    $presentToday =
        (int)($todayRow['present_today'] ?? 0);

    $lateToday =
        (int)($todayRow['late_today'] ?? 0);


    /*
     * Overall metrics
     */

    $attendanceTotal = 0;
    $punctualityTotal = 0;
    $scheduleTotal = 0;
    $performanceTotal = 0;

    $overtime = 0;

    $awardEligible = 0;

    $totalAwards = 0;


    foreach ($performance as $row) {

        $attendanceTotal
            += (float)$row['attendance_rate'];

        $punctualityTotal
            += (float)$row['punctuality_rate'];

        $scheduleTotal
            += (float)$row['schedule_adherence'];

        $performanceTotal
            += (float)$row['performance_score'];

        $overtime
            += (float)$row['ot_hours'];

        if ($row['award_eligible']) {

            $awardEligible++;
        }

        $totalAwards
            += (int)$row['award_count'];
    }


    $count =
        max(
            1,
            $totalEmployees
        );


    /*
     * Approved leaves in selected period
     */

    $leaveSql = "

        SELECT

            COALESCE(
                SUM(number_of_days),
                0
            ) AS total_days

        FROM leave_requests

        WHERE status = 'Approved'

            AND start_date <= ?

            AND end_date >= ?

    ";


    $leaveStmt =
        $conn->prepare($leaveSql);


    $approvedLeaveDays = 0;


    if ($leaveStmt) {

        $leaveStmt->bind_param(
            "ss",
            $GLOBALS['endDate'],
            $GLOBALS['startDate']
        );

        $leaveStmt->execute();

        $leaveResult =
            $leaveStmt->get_result();

        $leaveRow =
            $leaveResult->fetch_assoc();

        $approvedLeaveDays =
            (float)(
                $leaveRow['total_days']
                ?? 0
            );

        $leaveStmt->close();
    }


    return [

        "totalEmployees" =>
            $totalEmployees,

        "presentToday" =>
            $presentToday,

        "lateToday" =>
            $lateToday,

        "attendanceRate" =>
            round(
                $attendanceTotal / $count,
                2
            ),

        "averagePunctuality" =>
            round(
                $punctualityTotal / $count,
                2
            ),

        "averageScheduleAdherence" =>
            round(
                $scheduleTotal / $count,
                2
            ),

        "averagePerformance" =>
            round(
                $performanceTotal / $count,
                2
            ),

        "overtime" =>
            round(
                $overtime,
                2
            ),

        "onLeaveToday" =>
            0,

        "approvedLeaveDays" =>
            round(
                $approvedLeaveDays,
                2
            ),

        "awardEligible" =>
            $awardEligible,

        "totalAwards" =>
            $totalAwards

    ];
}


/*
|--------------------------------------------------------------------------
| AI INSIGHTS
|--------------------------------------------------------------------------
*/

function buildAIInsights(
    array $kpi,
    array $performance
): array {


    $performanceScore =
        (float)$kpi['averagePerformance'];

    $attendance =
        (float)$kpi['attendanceRate'];

    $punctuality =
        (float)$kpi['averagePunctuality'];

    $schedule =
        (float)$kpi['averageScheduleAdherence'];

    $eligible =
        (int)$kpi['awardEligible'];


    $insights = [];


    /*
     * Performance
     */

    if ($performanceScore >= 90) {

        $performanceInsight =
            "The workforce average performance score is " .
            number_format(
                $performanceScore,
                2
            ) .
            "%. The current computed metrics show a high level of overall workforce performance.";

    } elseif ($performanceScore >= 80) {

        $performanceInsight =
            "The workforce average performance score is " .
            number_format(
                $performanceScore,
                2
            ) .
            "%. The current results show generally consistent performance with room for further improvement.";

    } else {

        $performanceInsight =
            "The workforce average performance score is " .
            number_format(
                $performanceScore,
                2
            ) .
            "%. Attendance, punctuality, schedule adherence and working-hour data should be reviewed for improvement opportunities.";
    }


    /*
     * Attendance
     */

    $attendanceInsight =
        "Attendance rate is " .
        number_format(
            $attendance,
            2
        ) .
        "% based on scheduled workdays recorded during the selected period.";


    /*
     * Punctuality
     */

    $punctualityInsight =
        "Punctuality is " .
        number_format(
            $punctuality,
            2
        ) .
        "% based on recorded employee arrival times compared with scheduled start times.";


    /*
     * Schedule
     */

    $scheduleInsight =
        "Schedule adherence is " .
        number_format(
            $schedule,
            2
        ) .
        "% based on completed scheduled shifts with recorded time-in and time-out data.";


    /*
     * Awards
     */

    $awardInsight =
        $eligible .
        " employee(s) currently satisfy at least one defined recognition criterion.";


    $insights = [

        "performance" =>
            $performanceInsight,

        "attendance" =>
            $attendanceInsight,

        "punctuality" =>
            $punctualityInsight,

        "schedule_adherence" =>
            $scheduleInsight,

        "awards" =>
            $awardInsight

    ];


    return [

        "metrics" => [

            "performance" =>
                $performanceScore,

            "attendance" =>
                $attendance,

            "punctuality" =>
                $punctuality,

            "schedule_adherence" =>
                $schedule,

            "award_eligible" =>
                $eligible

        ],

        "insights" =>
            $insights

    ];
}


/*
|--------------------------------------------------------------------------
| MAIN EXECUTION
|--------------------------------------------------------------------------
*/

try {


    /*
     * Load base data
     */

    $employees =
        getEmployees($conn);

    $schedules =
        getSchedules(
            $conn,
            $startDate,
            $endDate
        );

    $attendance =
        getAttendance(
            $conn,
            $startDate,
            $endDate
        );


    /*
     * Build employee performance
     */

    $performance =
        buildPerformance(
            $employees,
            $schedules,
            $attendance,
            $startDate,
            $endDate
        );


    /*
     * KPI
     */

    $kpi =
        buildKPI(
            $conn,
            $performance
        );


    /*
     * Attendance trend
     */

    $attendanceTrend =
        buildAttendanceTrend(
            $schedules,
            $attendance,
            $startDate,
            $endDate
        );


    /*
     * Performance distribution
     */

    $performanceDistribution =
        buildPerformanceDistribution(
            $performance
        );


    /*
     * Branch performance
     */

    $branchPerformance =
        buildBranchPerformance(
            $performance
        );


    /*
     * Status
     */

    $status =
        getEmployeeStatus(
            $conn
        );


    /*
     * Position
     */

    $position =
        getPositionDistribution(
            $conn
        );


    /*
     * Hours
     */

    $hours =
        buildHoursData(
            $performance
        );


    /*
     * AI
     */

    $ai =
        buildAIInsights(
            $kpi,
            $performance
        );


    /*
     * =======================================================
     * RETURN SPECIFIC ACTION
     * =======================================================
     */

    switch ($action) {


        /*
         * ---------------------------------------------------
         * KPI
         * ---------------------------------------------------
         */

        case "kpi":

        case "summary":

            echo json_encode([

                "success" =>
                    true,

                "start" =>
                    $startDate,

                "end" =>
                    $endDate,

                "data" =>
                    $kpi

            ]);

            break;



        /*
         * ---------------------------------------------------
         * ATTENDANCE
         * ---------------------------------------------------
         */

        case "attendance":

            echo json_encode([

                "success" =>
                    true,

                "start" =>
                    $startDate,

                "end" =>
                    $endDate,

                "data" =>
                    $attendanceTrend

            ]);

            break;



        /*
         * ---------------------------------------------------
         * BRANCH
         * ---------------------------------------------------
         */

        case "branch":

        case "branch_performance":

            echo json_encode([

                "success" =>
                    true,

                "data" =>
                    $branchPerformance

            ]);

            break;



        /*
         * ---------------------------------------------------
         * PERFORMANCE
         * ---------------------------------------------------
         */

        case "performance":

            echo json_encode([

                "success" =>
                    true,

                "start" =>
                    $startDate,

                "end" =>
                    $endDate,

                "data" =>
                    $performance

            ]);

            break;



        /*
         * ---------------------------------------------------
         * PERFORMANCE DISTRIBUTION
         * ---------------------------------------------------
         */

        case "performance_distribution":

            echo json_encode([

                "success" =>
                    true,

                "data" =>
                    $performanceDistribution

            ]);

            break;



        /*
         * ---------------------------------------------------
         * STATUS
         * ---------------------------------------------------
         */

        case "status":

            echo json_encode([

                "success" =>
                    true,

                "data" =>
                    $status

            ]);

            break;



        /*
         * ---------------------------------------------------
         * POSITION
         * ---------------------------------------------------
         */

        case "position":

            echo json_encode([

                "success" =>
                    true,

                "data" =>
                    $position

            ]);

            break;



        /*
         * ---------------------------------------------------
         * HOURS
         * ---------------------------------------------------
         */

        case "hours":

            echo json_encode([

                "success" =>
                    true,

                "data" =>
                    $hours

            ]);

            break;



        /*
         * ---------------------------------------------------
         * AWARDS
         * ---------------------------------------------------
         */

        case "awards":

            $awards = [];


            foreach ($performance as $row) {

                if (
                    empty($row['awards'])
                ) {
                    continue;
                }


                foreach (
                    $row['awards']
                    as $award
                ) {

                    $awards[] = [

                        "employee_id" =>
                            $row['employee_id'],

                        "employee_number" =>
                            $row['employee_number'],

                        "employee_name" =>
                            $row['employee_name'],

                        "branch_name" =>
                            $row['branch_name'],

                        "performance_score" =>
                            $row['performance_score'],

                        "award" =>
                            $award['name'],

                        "basis" =>
                            $award['basis']

                    ];
                }
            }


            echo json_encode([

                "success" =>
                    true,

                "data" =>
                    $awards,

                "summary" => [

                    "eligible" =>
                        $kpi['awardEligible'],

                    "total_awards" =>
                        $kpi['totalAwards'],

                    "average_performance" =>
                        $kpi['averagePerformance']

                ]

            ]);

            break;



        /*
         * ---------------------------------------------------
         * AI
         * ---------------------------------------------------
         */

        case "ai":

            echo json_encode([

                "success" =>
                    true,

                "data" =>
                    $ai

            ]);

            break;



        /*
         * ---------------------------------------------------
         * ALL
         * ---------------------------------------------------
         */

        case "all":

        default:

            echo json_encode([

                "success" =>
                    true,

                "start" =>
                    $startDate,

                "end" =>
                    $endDate,

                "kpi" =>
                    $kpi,

                "attendance" =>
                    $attendanceTrend,

                "branch_performance" =>
                    $branchPerformance,

                "performance" =>
                    $performance,

                "performance_distribution" =>
                    $performanceDistribution,

                "status" =>
                    $status,

                "position" =>
                    $position,

                "hours" =>
                    $hours,

                "ai" =>
                    $ai

            ]);

            break;

    }


} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([

        "success" =>
            false,

        "message" =>
            "Workforce analytics error.",

        "error" =>
            $e->getMessage()

    ]);

}

?>