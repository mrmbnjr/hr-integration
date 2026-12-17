<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

date_default_timezone_set("Asia/Manila");

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'manager'
) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);

    exit;
}

$branchId = (int)($_SESSION['branch_id'] ?? 0);

if ($branchId <= 0) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Manager branch is not configured."
    ]);

    exit;
}

/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
*/

require_once "../../config/database.php";

/*
|--------------------------------------------------------------------------
| REQUEST PARAMETERS
|--------------------------------------------------------------------------
*/

$action = strtolower(
    trim($_GET['action'] ?? 'all')
);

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

$startObj = DateTime::createFromFormat(
    "Y-m-d",
    $startDate
);

$endObj = DateTime::createFromFormat(
    "Y-m-d",
    $endDate
);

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
| HELPERS
|--------------------------------------------------------------------------
*/

/**
 * Convert a numeric ratio to a percentage.
 */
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

/**
 * Convert TIME / DATETIME values to minutes from midnight.
 *
 * Supported:
 * HH:MM
 * HH:MM:SS
 * YYYY-MM-DD HH:MM:SS
 * YYYY-MM-DDTHH:MM:SS
 */
function timeToMinutes($time): ?int
{
    if ($time === null) {
        return null;
    }

    $time = trim((string)$time);

    if ($time === '') {
        return null;
    }

    /*
     * Handle DATETIME values:
     * 2026-10-04 08:00:00
     */
    if (strpos($time, ' ') !== false) {

        $parts = preg_split(
            '/\s+/',
            $time
        );

        if (isset($parts[1])) {
            $time = $parts[1];
        }
    }

    /*
     * Handle ISO datetime:
     * 2026-10-04T08:00:00
     */
    if (strpos($time, 'T') !== false) {

        $parts = explode(
            'T',
            $time,
            2
        );

        if (isset($parts[1])) {
            $time = $parts[1];
        }
    }

    /*
     * Remove timezone suffix.
     */
    $time = preg_replace(
        '/([+-]\d{2}:\d{2}|Z)$/',
        '',
        $time
    );

    $time = trim($time);

    $parts = explode(
        ':',
        $time
    );

    if (count($parts) < 2) {
        return null;
    }

    if (
        !is_numeric($parts[0]) ||
        !is_numeric($parts[1])
    ) {
        return null;
    }

    $hour = (int)$parts[0];
    $minute = (int)$parts[1];

    if (
        $hour < 0 ||
        $hour > 23 ||
        $minute < 0 ||
        $minute > 59
    ) {
        return null;
    }

    return ($hour * 60) + $minute;
}

/**
 * Determine whether actual time-in is late
 * compared with scheduled start.
 *
 * 1-minute grace period:
 *
 * 08:00 = On Time
 * 08:01 = On Time
 * 08:02 = Late
 */
function isTimeInLate(
    $scheduledTime,
    $actualTime
): ?bool {

    $scheduledMinutes =
        timeToMinutes($scheduledTime);

    $actualMinutes =
        timeToMinutes($actualTime);

    /*
     * Cannot determine punctuality when either
     * schedule or actual time-in is missing.
     */
    if (
        $scheduledMinutes === null ||
        $actualMinutes === null
    ) {
        return null;
    }

    /*
     * Overnight handling.
     *
     * Example:
     *
     * Schedule: 22:00
     * Actual:   06:00
     *
     * 06:00 is treated as next-day time.
     */
    if (
        $actualMinutes < $scheduledMinutes &&
        ($scheduledMinutes - $actualMinutes) > 720
    ) {
        $actualMinutes += 1440;
    }

    return (
        $actualMinutes >
        ($scheduledMinutes + 1)
    );
}

/**
 * Calculate scheduled shift hours.
 */
function calculateShiftHours(
    $startTime,
    $endTime,
    $breakStart = null,
    $breakEnd = null
): float {

    $start =
        timeToMinutes($startTime);

    $end =
        timeToMinutes($endTime);

    if (
        $start === null ||
        $end === null
    ) {
        return 8;
    }

    /*
     * Overnight schedule.
     */
    if ($end <= $start) {
        $end += 1440;
    }

    $minutes =
        $end - $start;

    /*
     * Scheduled break.
     */
    if (
        $breakStart &&
        $breakEnd
    ) {

        $bs =
            timeToMinutes($breakStart);

        $be =
            timeToMinutes($breakEnd);

        if (
            $bs !== null &&
            $be !== null
        ) {

            if ($be <= $bs) {
                $be += 1440;
            }

            $breakMinutes =
                $be - $bs;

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

/**
 * Calculate actual working hours.
 */
function calculateActualHours(
    $timeIn,
    $timeOut,
    $breakIn = null,
    $breakEnd = null
): float {

    if (
        !$timeIn ||
        !$timeOut
    ) {
        return 0;
    }

    $in =
        timeToMinutes($timeIn);

    $out =
        timeToMinutes($timeOut);

    if (
        $in === null ||
        $out === null
    ) {
        return 0;
    }

    /*
     * Overnight attendance.
     */
    if ($out <= $in) {
        $out += 1440;
    }

    $minutes =
        $out - $in;

    /*
     * Deduct actual break.
     */
    if (
        $breakIn &&
        $breakEnd
    ) {

        $bi =
            timeToMinutes($breakIn);

        $be =
            timeToMinutes($breakEnd);

        if (
            $bi !== null &&
            $be !== null
        ) {

            if ($be <= $bi) {
                $be += 1440;
            }

            $breakMinutes =
                $be - $bi;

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
| AWARDS
|--------------------------------------------------------------------------
*/

function getAwards(
    array $employee
): array {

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
                number_format(
                    $attendance,
                    2
                ) .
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
                number_format(
                    $punctuality,
                    2
                ) .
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
                number_format(
                    $schedule,
                    2
                ) .
                "%."
        ];
    }

    /*
     * Full Schedule Commitment
     */
    if ($working >= 95) {

        $awards[] = [
            "name" => "Full Schedule Commitment",
            "basis" =>
                "Working-hours score of " .
                number_format(
                    $working,
                    2
                ) .
                "%."
        ];
    }

    /*
     * OT Contribution
     */
    if ($ot >= 20) {

        $awards[] = [
            "name" => "OT Contribution",
            "basis" =>
                number_format(
                    $ot,
                    2
                ) .
                " overtime hours recorded."
        ];
    }

    /*
     * Overall Performance
     */
    if ($performance >= 90) {

        $awards[] = [
            "name" => "Overall Performance Recognition",
            "basis" =>
                "Overall performance score of " .
                number_format(
                    $performance,
                    2
                ) .
                "%."
        ];
    }

    return $awards;
}

/*
|--------------------------------------------------------------------------
| GET BRANCH EMPLOYEES
|--------------------------------------------------------------------------
*/

function getEmployees(
    mysqli $conn,
    int $branchId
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

        WHERE
            e.status = 'Active'
            AND e.branch_id = ?

        ORDER BY
            e.last_name ASC,
            e.first_name ASC
    ";

    $stmt =
        $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Employee query failed: " .
            $conn->error
        );
    }

    $stmt->bind_param(
        "i",
        $branchId
    );

    if (!$stmt->execute()) {

        throw new Exception(
            "Employee query execution failed: " .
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

        $employees[] =
            $row;
    }

    $stmt->close();

    return $employees;
}

/*
|--------------------------------------------------------------------------
| GET BRANCH SCHEDULES
|--------------------------------------------------------------------------
*/

function getSchedules(
    mysqli $conn,
    int $branchId,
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

        WHERE
            s.branch_id = ?
            AND s.schedule_date BETWEEN ? AND ?

        ORDER BY
            s.schedule_date ASC,
            s.employee_id ASC,
            s.schedule_id ASC
    ";

    $stmt =
        $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Schedule query failed: " .
            $conn->error
        );
    }

    $stmt->bind_param(
        "iss",
        $branchId,
        $startDate,
        $endDate
    );

    if (!$stmt->execute()) {

        throw new Exception(
            "Schedule query execution failed: " .
            $stmt->error
        );
    }

    $result =
        $stmt->get_result();

    $rows = [];

    while (
        $row =
            $result->fetch_assoc()
    ) {

        $rows[] =
            $row;
    }

    $stmt->close();

    return $rows;
}

/*
|--------------------------------------------------------------------------
| GET BRANCH ATTENDANCE
|--------------------------------------------------------------------------
*/

function getAttendance(
    mysqli $conn,
    int $branchId,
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

        INNER JOIN employees e
            ON e.employee_id = a.employee_id

        WHERE
            e.branch_id = ?
            AND a.attendance_date BETWEEN ? AND ?

        ORDER BY
            a.attendance_date ASC,
            a.employee_id ASC,
            a.attendance_id ASC
    ";

    $stmt =
        $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Attendance query failed: " .
            $conn->error
        );
    }

    $stmt->bind_param(
        "iss",
        $branchId,
        $startDate,
        $endDate
    );

    if (!$stmt->execute()) {

        throw new Exception(
            "Attendance query execution failed: " .
            $stmt->error
        );
    }

    $result =
        $stmt->get_result();

    $rows = [];

    while (
        $row =
            $result->fetch_assoc()
    ) {

        $rows[] =
            $row;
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
     * Schedule index.
     *
     * The latest schedule record for an employee/date
     * remains the active record.
     */
    $scheduleMap = [];

    foreach ($schedules as $schedule) {

        $key =
            (string)$schedule['employee_id'] .
            "|" .
            $schedule['schedule_date'];

        $scheduleMap[$key] =
            $schedule;
    }

    /*
     * Attendance index.
     *
     * The latest attendance record for an employee/date
     * remains the active record.
     */
    $attendanceMap = [];

    foreach ($attendance as $row) {

        $key =
            (string)$row['employee_id'] .
            "|" .
            $row['attendance_date'];

        $attendanceMap[$key] =
            $row;
    }

    $performanceRows = [];

    foreach ($employees as $employee) {

        $employeeId =
            (string)$employee['employee_id'];

        $scheduledDays = 0;
        $presentDays = 0;
        $lateDays = 0;
        $onTimeDays = 0;
        $completedShifts = 0;

        $expectedHours = 0;
        $actualHours = 0;
        $otHours = 0;

        $absentDays = 0;

        /*
         * Date range.
         */
        $periodStart =
            new DateTime($startDate);

        $periodEnd =
            new DateTime($endDate);

        $periodEnd->modify("+1 day");

        $period =
            new DatePeriod(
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

            /*
             * No schedule = no scheduled workday.
             */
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
             * Only Scheduled records count.
             */
            $scheduleStatus =
                strtolower(
                    trim(
                        (string)(
                            $schedule['schedule_status']
                            ?? ''
                        )
                    )
                );

            if ($scheduleStatus !== 'scheduled') {
                continue;
            }

            $scheduledDays++;

            /*
             * Expected hours.
             */
            $expectedHours +=
                calculateShiftHours(
                    $schedule['start_time'] ?? null,
                    $schedule['end_time'] ?? null,
                    $schedule['break_start'] ?? null,
                    $schedule['break_end'] ?? null
                );

            /*
             * Attendance.
             */
            $att =
                $attendanceMap[$key]
                ?? null;

            /*
             * No attendance record.
             */
            if (!$att) {

                $absentDays++;

                continue;
            }

            /*
             * Actual time-in is authoritative.
             */
             $hasTimeIn = !empty($att['time_in']);

             $isPresent = $hasTimeIn;

            if (!$isPresent) {

                $absentDays++;

                continue;

            }

            $presentDays++;

            /*
             * ------------------------------------------------------
             * PUNCTUALITY
             * ------------------------------------------------------
             */

            $lateResult =
                isTimeInLate(
                    $schedule['start_time'] ?? null,
                    $att['time_in'] ?? null
                );

            /*
             * Only count punctuality when both the scheduled
             * start and actual time-in can be evaluated.
             */
            if ($lateResult !== null) {

                if ($lateResult) {

                    $lateDays++;

                } else {

                    $onTimeDays++;
                }
            }

            /*
             * Completed shift.
             */
            if (
                !empty($att['time_in']) &&
                !empty($att['time_out'])
            ) {

                $completedShifts++;
            }

            /*
             * Actual working hours.
             */
            $hours =
                (float)(
                    $att['total_hours']
                    ?? 0
                );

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

                $actualHours +=
                    $hours;
            }

            /*
             * Overtime.
             */
            $ot =
                (float)(
                    $att['ot_hours']
                    ?? 0
                );

            if ($ot > 0) {

                $otHours +=
                    $ot;
            }
        }

        /*
         * ==========================================================
         * CALCULATE SCORES
         * ==========================================================
         */

        /*
         * Attendance = 30%
         */
        $attendanceRate =
            percentage(
                $presentDays,
                $scheduledDays
            );

        /*
         * Punctuality = 25%
         *
         * Only valid present records with a valid
         * schedule start and time-in are included.
         */
        $punctualityRate =
            percentage(
                $onTimeDays,
                ($onTimeDays + $lateDays)
            );

        /*
         * Schedule adherence = 20%
         */
        $scheduleAdherence =
            percentage(
                $completedShifts,
                $presentDays
            );

        /*
         * Working hours = 15%
         */
        $workingHoursScore =
            percentage(
                $actualHours,
                $expectedHours
            );

        /*
         * OT = 10%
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
         * FINAL PERFORMANCE SCORE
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
         * Employee name.
         */
        $employeeName =
            trim(
                $employee['first_name'] .
                " " .
                (
                    !empty($employee['middle_name'])
                    ? $employee['middle_name'] . " "
                    : ""
                ) .
                $employee['last_name']
            );

        /*
         * Employee record.
         */
        $row = [

            "employee_id" =>
                $employeeId,

            "employee_number" =>
                $employee['employee_number'],

            "employee_name" =>
                $employeeName,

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

        /*
         * Awards.
         */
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
     * Highest performance first.
     */
    usort(
        $performanceRows,
        function (
            $a,
            $b
        ) {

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
            (string)$row['employee_id'] .
            "|" .
            $row['attendance_date'];

        $attendanceMap[$key] =
            $row;
    }

    $daily = [];

    $start =
        new DateTime($startDate);

    $end =
        new DateTime($endDate);

    $end->modify("+1 day");

    $period =
        new DatePeriod(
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

            $scheduleStatus =
                strtolower(
                    trim(
                        (string)(
                            $schedule['schedule_status']
                            ?? ''
                        )
                    )
                );

            if ($scheduleStatus !== 'scheduled') {
                continue;
            }

            $scheduled++;

            $key =
                (string)$schedule['employee_id'] .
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

            /*
             * Present requires actual time-in.
             */
            if (
                empty($att['time_in'])
            ) {
                continue;
            }

            $present++;

            /*
             * Determine lateness.
             */
            $isLate =
                isTimeInLate(
                    $schedule['start_time'] ?? null,
                    $att['time_in'] ?? null
                );

            if ($isLate === true) {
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

            $distribution['90-100']++;

        } elseif ($score >= 80) {

            $distribution['80-89']++;

        } elseif ($score >= 70) {

            $distribution['70-79']++;

        } elseif ($score >= 60) {

            $distribution['60-69']++;

        } else {

            $distribution['Below 60']++;
        }
    }

    return $distribution;
}

/*
|--------------------------------------------------------------------------
| POSITION DISTRIBUTION
|--------------------------------------------------------------------------
*/

function buildPositionDistribution(
    array $employees
): array {

    $positions = [];

    foreach ($employees as $employee) {

        $position =
            $employee['position_name']
            ?: 'Unassigned';

        if (
            !isset(
                $positions[$position]
            )
        ) {

            $positions[$position] = 0;
        }

        $positions[$position]++;
    }

    $result = [];

    foreach (
        $positions
        as $name => $total
    ) {

        $result[] = [

            "position_name" =>
                $name,

            "total" =>
                $total
        ];
    }

    usort(
        $result,
        function ($a, $b) {

            return
                $b['total']
                <=>
                $a['total'];
        }
    );

    return $result;
}

/*
|--------------------------------------------------------------------------
| EMPLOYEE STATUS
|--------------------------------------------------------------------------
*/

function buildStatusDistribution(
    mysqli $conn,
    int $branchId
): array {

    $sql = "
        SELECT
            e.status,
            COUNT(*) AS total

        FROM employees e

        WHERE
            e.branch_id = ?

        GROUP BY
            e.status

        ORDER BY
            total DESC
    ";

    $stmt =
        $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Status query failed: " .
            $conn->error
        );
    }

    $stmt->bind_param(
        "i",
        $branchId
    );

    if (!$stmt->execute()) {

        throw new Exception(
            "Status query execution failed: " .
            $stmt->error
        );
    }

    $result =
        $stmt->get_result();

    $rows = [];

    while (
        $row =
            $result->fetch_assoc()
    ) {

        $rows[] = [

            "status" =>
                $row['status'],

            "total" =>
                (int)$row['total']
        ];
    }

    $stmt->close();

    return $rows;
}

/*
|--------------------------------------------------------------------------
| HOURS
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
    int $branchId,
    array $performance,
    string $startDate,
    string $endDate
): array {

    $totalEmployees =
        count($performance);

    /*
     * Today's actual branch attendance.
     *
     * This remains TODAY regardless of the
     * selected Workforce analysis period.
     */
    $today =
        date("Y-m-d");

    $sql = "
        SELECT

            COUNT(
                DISTINCT CASE
                    WHEN
                       (
                            a.time_in IS NOT NULL
                            AND a.time_in <> ''
                        )
                        OR
                        LOWER(
                            TRIM(
                                COALESCE(a.status, '')
                            )
                        ) IN ('present', 'late')
                    THEN a.employee_id
                END
            ) AS present_today,

            COUNT(
                DISTINCT CASE
                    WHEN
                        LOWER(
                            TRIM(
                                COALESCE(
                                    a.status,
                                    ''
                                )
                            )
                        ) = 'late'
                    THEN a.employee_id
                END
            ) AS late_today

        FROM attendance a

        INNER JOIN employees e
            ON e.employee_id = a.employee_id

        WHERE
            e.branch_id = ?
            AND e.status = 'Active'
            AND a.attendance_date = ?
    ";

    $stmt =
        $conn->prepare($sql);

    if (!$stmt) {

        throw new Exception(
            "Today KPI query failed: " .
            $conn->error
        );
    }

    $stmt->bind_param(
        "is",
        $branchId,
        $today
    );

    if (!$stmt->execute()) {

        throw new Exception(
            "Today KPI query execution failed: " .
            $stmt->error
        );
    }

    $result =
        $stmt->get_result();

    $todayRow =
        $result->fetch_assoc();

    $stmt->close();

    $presentToday =
        (int)(
            $todayRow['present_today']
            ?? 0
        );

    $lateToday =
        (int)(
            $todayRow['late_today']
            ?? 0
        );

    /*
     * Aggregate employee metrics.
     */
    $attendanceTotal = 0;
    $punctualityTotal = 0;
    $scheduleTotal = 0;
    $performanceTotal = 0;

    $overtime = 0;

    $awardEligible = 0;
    $totalAwards = 0;

    foreach ($performance as $row) {

        $attendanceTotal +=
            (float)$row['attendance_rate'];

        $punctualityTotal +=
            (float)$row['punctuality_rate'];

        $scheduleTotal +=
            (float)$row['schedule_adherence'];

        $performanceTotal +=
            (float)$row['performance_score'];

        $overtime +=
            (float)$row['ot_hours'];

        if (
            !empty(
                $row['award_eligible']
            )
        ) {

            $awardEligible++;
        }

        $totalAwards +=
            (int)$row['award_count'];
    }

    $count =
        max(
            1,
            $totalEmployees
        );

    /*
     * Approved leave during selected period.
     */
    $leaveSql = "
        SELECT
            COALESCE(
                SUM(lr.number_of_days),
                0
            ) AS total_days

        FROM leave_requests lr

        INNER JOIN employees e
            ON e.employee_id =
               lr.employee_id

        WHERE
            e.branch_id = ?
            AND lr.status = 'Approved'
            AND lr.start_date <= ?
            AND lr.end_date >= ?
    ";

    $leaveStmt =
        $conn->prepare($leaveSql);

    $approvedLeaveDays = 0;

    if ($leaveStmt) {

        $leaveStmt->bind_param(
            "iss",
            $branchId,
            $endDate,
            $startDate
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

    /*
     * On leave today.
     */
    $leaveTodaySql = "
        SELECT
            COUNT(
                DISTINCT lr.employee_id
            ) AS total

        FROM leave_requests lr

        INNER JOIN employees e
            ON e.employee_id =
               lr.employee_id

        WHERE
            e.branch_id = ?
            AND e.status = 'Active'
            AND lr.status = 'Approved'
            AND lr.start_date <= ?
            AND lr.end_date >= ?
    ";

    $leaveTodayStmt =
        $conn->prepare(
            $leaveTodaySql
        );

    $onLeaveToday = 0;

    if ($leaveTodayStmt) {

        $leaveTodayStmt->bind_param(
            "iss",
            $branchId,
            $today,
            $today
        );

        $leaveTodayStmt->execute();

        $leaveTodayResult =
            $leaveTodayStmt->get_result();

        $leaveTodayRow =
            $leaveTodayResult->fetch_assoc();

        $onLeaveToday =
            (int)(
                $leaveTodayRow['total']
                ?? 0
            );

        $leaveTodayStmt->close();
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

        /*
         * Keep this key because the existing
         * workforce.js reads the KPI overtime value.
         */
        "overtime" =>
            round(
                $overtime,
                2
            ),

        "onLeaveToday" =>
            $onLeaveToday,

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
    array $kpi
): array {

    $performance =
        (float)$kpi['averagePerformance'];

    $attendance =
        (float)$kpi['attendanceRate'];

    $punctuality =
        (float)$kpi['averagePunctuality'];

    $schedule =
        (float)$kpi['averageScheduleAdherence'];

    $eligible =
        (int)$kpi['awardEligible'];

    /*
     * Performance insight.
     */
    if ($performance >= 90) {

        $performanceInsight =
            "The branch average performance score is " .
            number_format(
                $performance,
                2
            ) .
            "%. The computed workforce metrics show a high level of overall performance.";

    } elseif ($performance >= 80) {

        $performanceInsight =
            "The branch average performance score is " .
            number_format(
                $performance,
                2
            ) .
            "%. The workforce shows generally consistent performance with room for improvement.";

    } else {

        $performanceInsight =
            "The branch average performance score is " .
            number_format(
                $performance,
                2
            ) .
            "%. Attendance, punctuality, schedule adherence and working-hour records should be reviewed.";
    }

    /*
     * Attendance insight.
     */
    $attendanceInsight =
        "Branch attendance rate is " .
        number_format(
            $attendance,
            2
        ) .
        "% based on scheduled workdays recorded during the selected period.";

    /*
     * Punctuality insight.
     */
    $punctualityInsight =
        "Branch punctuality is " .
        number_format(
            $punctuality,
            2
        ) .
        "% based on employee arrival times compared with scheduled start times.";

    /*
     * Schedule insight.
     */
    $scheduleInsight =
        "Schedule adherence is " .
        number_format(
            $schedule,
            2
        ) .
        "% based on completed scheduled shifts with recorded time-in and time-out data.";

    /*
     * Awards insight.
     */
    $awardInsight =
        $eligible .
        " employee(s) currently satisfy at least one defined recognition criterion.";

    return [

        "metrics" => [

            "performance" =>
                $performance,

            "attendance" =>
                $attendance,

            "punctuality" =>
                $punctuality,

            "schedule_adherence" =>
                $schedule,

            "award_eligible" =>
                $eligible
        ],

        "insights" => [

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
        ]
    ];
}

/*
|--------------------------------------------------------------------------
| MAIN EXECUTION
|--------------------------------------------------------------------------
*/

try {

    /*
     * Branch-restricted data.
     */
    $employees =
        getEmployees(
            $conn,
            $branchId
        );

    $schedules =
        getSchedules(
            $conn,
            $branchId,
            $startDate,
            $endDate
        );

    $attendance =
        getAttendance(
            $conn,
            $branchId,
            $startDate,
            $endDate
        );

    /*
     * Performance.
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
     * KPI.
     */
    $kpi =
        buildKPI(
            $conn,
            $branchId,
            $performance,
            $startDate,
            $endDate
        );

    /*
     * Attendance trend.
     */
    $attendanceTrend =
        buildAttendanceTrend(
            $schedules,
            $attendance,
            $startDate,
            $endDate
        );

    /*
     * Performance distribution.
     */
    $performanceDistribution =
        buildPerformanceDistribution(
            $performance
        );

    /*
     * Position.
     */
    $position =
        buildPositionDistribution(
            $employees
        );

    /*
     * Status.
     */
    $status =
        buildStatusDistribution(
            $conn,
            $branchId
        );

    /*
     * Hours.
     */
    $hours =
        buildHoursData(
            $performance
        );

    /*
     * AI.
     */
    $ai =
        buildAIInsights(
            $kpi
        );

    /*
     * ==========================================================
     * ACTION RESPONSE
     * ==========================================================
     */

    switch ($action) {

        /*
         * ------------------------------------------------------
         * KPI
         * ------------------------------------------------------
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

                "branch_id" =>
                    $branchId,

                "data" =>
                    $kpi
            ]);

            break;

        /*
         * ------------------------------------------------------
         * ATTENDANCE
         * ------------------------------------------------------
         */
        case "attendance":

            echo json_encode([

                "success" =>
                    true,

                "start" =>
                    $startDate,

                "end" =>
                    $endDate,

                "branch_id" =>
                    $branchId,

                "data" =>
                    $attendanceTrend
            ]);

            break;

        /*
         * ------------------------------------------------------
         * PERFORMANCE
         * ------------------------------------------------------
         */
        case "performance":

            echo json_encode([

                "success" =>
                    true,

                "start" =>
                    $startDate,

                "end" =>
                    $endDate,

                "branch_id" =>
                    $branchId,

                "data" =>
                    $performance
            ]);

            break;

        /*
         * ------------------------------------------------------
         * PERFORMANCE DISTRIBUTION
         * ------------------------------------------------------
         */
        case "performance_distribution":

            echo json_encode([

                "success" =>
                    true,

                "branch_id" =>
                    $branchId,

                "data" =>
                    $performanceDistribution
            ]);

            break;

        /*
         * ------------------------------------------------------
         * STATUS
         * ------------------------------------------------------
         */
        case "status":

            echo json_encode([

                "success" =>
                    true,

                "branch_id" =>
                    $branchId,

                "data" =>
                    $status
            ]);

            break;

        /*
         * ------------------------------------------------------
         * POSITION
         * ------------------------------------------------------
         */
        case "position":

            echo json_encode([

                "success" =>
                    true,

                "branch_id" =>
                    $branchId,

                "data" =>
                    $position
            ]);

            break;

        /*
         * ------------------------------------------------------
         * HOURS
         * ------------------------------------------------------
         */
        case "hours":

            echo json_encode([

                "success" =>
                    true,

                "branch_id" =>
                    $branchId,

                "data" =>
                    $hours
            ]);

            break;

        /*
         * ------------------------------------------------------
         * AWARDS
         * ------------------------------------------------------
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

                "branch_id" =>
                    $branchId,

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
         * ------------------------------------------------------
         * AI
         * ------------------------------------------------------
         */
        case "ai":

            echo json_encode([

                "success" =>
                    true,

                "branch_id" =>
                    $branchId,

                "data" =>
                    $ai
            ]);

            break;

        /*
         * ------------------------------------------------------
         * ALL
         * ------------------------------------------------------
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

                "branch_id" =>
                    $branchId,

                "kpi" =>
                    $kpi,

                "attendance" =>
                    $attendanceTrend,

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
            "Manager workforce analytics error.",

        "error" =>
            $e->getMessage()
    ]);
}

?>