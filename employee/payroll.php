<?php
session_start();

/* =========================================================
   AUTHENTICATION
========================================================= */

if (
    empty($_SESSION['authenticated']) ||
    strtolower($_SESSION['role'] ?? '') !== 'employee'
) {
    header("Location: ../index.php");
    exit;
}

require_once "../config/database.php";

$employee_id = $_SESSION['employee_id'] ?? null;

if (!$employee_id) {
    die("Employee session not found.");
}

/* =========================================================
   PAYROLL SETTINGS
========================================================= */

const DAILY_RATE = 500.00;
const OVERTIME_RATE = 95.00;
const SSS_RATE = 150.00;
const PHILHEALTH_RATE = 150.00;
const PAGIBIG_RATE = 150.00;

/* =========================================================
   HELPER FUNCTIONS
========================================================= */

function e($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function money($amount): string
{
    return number_format((float)($amount ?? 0), 2);
}

function displayDate(
    ?string $date,
    string $format = 'F j, Y'
): string {
    if (!$date) {
        return '—';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date($format, $timestamp)
        : '—';
}

function getPayrollValue(
    array $row,
    array $possibleNames,
    float $default = 0.00
): float {
    $fields = [];

    foreach ($row as $key => $value) {
        $fields[strtolower($key)] = $value;
    }

    foreach ($possibleNames as $name) {
        $key = strtolower($name);

        if (
            array_key_exists($key, $fields) &&
            $fields[$key] !== null &&
            $fields[$key] !== ''
        ) {
            return (float)$fields[$key];
        }
    }

    return $default;
}

/**
 * Get the correct payday for a payroll record.
 *
 * First cutoff:
 * 1st–15th = payday on the 15th.
 *
 * Second cutoff:
 * 16th–last day of the month = payday on the 30th.
 *
 * The second cutoff payday remains the 30th even when
 * the coverage period ends on the 31st.
 */
function getPayday(array $row): ?string
{
    $end = $row['payroll_end'] ?? null;

    if (!$end || strtotime($end) === false) {
        return null;
    }

    $timestamp = strtotime($end);

    $year = (int)date('Y', $timestamp);
    $month = (int)date('n', $timestamp);
    $day = (int)date('j', $timestamp);

    $lastDay = (int)date('t', $timestamp);

    $payday = ($day <= 15) ? 15 : 30;

    /*
     * Prevent invalid dates, such as February 30.
     * The second cutoff's payday will be the month's
     * last valid day if the month has fewer than 30 days.
     */
    $payday = min($payday, $lastDay);

    return sprintf(
        '%04d-%02d-%02d',
        $year,
        $month,
        $payday
    );
}

function getPayrollPeriod(array $row): string
{
    if (
        empty($row['payroll_start']) ||
        empty($row['payroll_end'])
    ) {
        return '—';
    }

    return displayDate($row['payroll_start'], 'F j')
        . ' – '
        . displayDate($row['payroll_end'], 'F j, Y');
}

function statusClass(string $status): string
{
    switch (strtolower(trim($status))) {
        case 'released':
            return 'released';

        case 'generated':
            return 'generated';

        default:
            return 'other';
    }
}

/**
 * Determine the exact coverage period for a selected month.
 *
 * First cutoff: 1st through 15th.
 * Second cutoff: 16th through the last day of the month.
 */
function getCutoffPeriod(
    int $year,
    int $month,
    string $cutoff
): array {
    $lastDay = (int)cal_days_in_month(
        CAL_GREGORIAN,
        $month,
        $year
    );

    if ($cutoff === '15') {
        return [
            'start' => sprintf('%04d-%02d-01', $year, $month),
            'end' => sprintf('%04d-%02d-15', $year, $month),
            'payday' => sprintf('%04d-%02d-15', $year, $month),
            'label' => 'First Cutoff'
        ];
    }

    return [
        'start' => sprintf('%04d-%02d-16', $year, $month),
        'end' => sprintf('%04d-%02d-%02d', $year, $month, $lastDay),
        'payday' => sprintf(
            '%04d-%02d-%02d',
            $year,
            $month,
            min(30, $lastDay)
        ),
        'label' => 'Second Cutoff'
    ];
}

/**
 * Check whether a payroll record belongs to the selected
 * cutoff using its actual saved payroll_start/payroll_end.
 *
 * Exact date matching prevents an old 26th–10th or
 * 11th–25th payroll period from being treated as a new
 * 1st–15th or 16th–last-day period.
 */
function matchesCutoff(
    array $row,
    array $period
): bool {
    $start = $row['payroll_start'] ?? '';
    $end = $row['payroll_end'] ?? '';

    return (
        $start === $period['start'] &&
        $end === $period['end']
    );
}

/**
 * Read a saved amount when available. Otherwise calculate
 * it from a saved number of hours and the supplied rate.
 */
function getEarningAmount(
    array $row,
    array $amountFields,
    array $hourFields = [],
    float $rate = OVERTIME_RATE
): float {
    $amount = getPayrollValue($row, $amountFields, -1.00);

    if ($amount >= 0) {
        return $amount;
    }

    $hours = getPayrollValue($row, $hourFields, 0.00);

    return $hours * $rate;
}

/* =========================================================
   FILTERS
========================================================= */

$currentMonth = (int)date('n');
$currentYear = (int)date('Y');

$selectedMonth = filter_input(
    INPUT_GET,
    'month',
    FILTER_VALIDATE_INT
);

$selectedYear = filter_input(
    INPUT_GET,
    'year',
    FILTER_VALIDATE_INT
);

$selectedCutoff = (string)($_GET['cutoff'] ?? 'all');

if (
    !$selectedMonth ||
    $selectedMonth < 1 ||
    $selectedMonth > 12
) {
    $selectedMonth = $currentMonth;
}

if (
    !$selectedYear ||
    $selectedYear < 2000 ||
    $selectedYear > 2100
) {
    $selectedYear = $currentYear;
}

if (!in_array($selectedCutoff, ['all', '15', '30'], true)) {
    $selectedCutoff = 'all';
}

$months = [
    1 => 'January',
    2 => 'February',
    3 => 'March',
    4 => 'April',
    5 => 'May',
    6 => 'June',
    7 => 'July',
    8 => 'August',
    9 => 'September',
    10 => 'October',
    11 => 'November',
    12 => 'December'
];

$years = range(
    max(2020, $currentYear - 5),
    $currentYear + 1
);

if (!in_array((int)$selectedYear, $years, true)) {
    $years[] = (int)$selectedYear;
    sort($years);
}

$firstCutoff = getCutoffPeriod(
    (int)$selectedYear,
    (int)$selectedMonth,
    '15'
);

$secondCutoff = getCutoffPeriod(
    (int)$selectedYear,
    (int)$selectedMonth,
    '30'
);

/* =========================================================
   EMPLOYEE INFORMATION
========================================================= */

$employeeName = 'Employee';
$employeeNumber = '';

$employeeStmt = $conn->prepare("
    SELECT *
    FROM employees
    WHERE employee_id = ?
    LIMIT 1
");

if ($employeeStmt) {
    $employeeStmt->bind_param('s', $employee_id);
    $employeeStmt->execute();

    $employeeResult = $employeeStmt->get_result();
    $employee = $employeeResult->fetch_assoc() ?: [];

    $firstName = $employee['first_name']
        ?? $employee['firstname']
        ?? '';

    $middleName = $employee['middle_name']
        ?? $employee['middlename']
        ?? '';

    $lastName = $employee['last_name']
        ?? $employee['lastname']
        ?? '';

    $suffix = $employee['suffix']
        ?? $employee['name_suffix']
        ?? '';

    $employeeName = trim(
        preg_replace(
            '/\s+/',
            ' ',
            $firstName . ' ' . $middleName . ' '
            . $lastName . ' ' . $suffix
        )
    );

    if ($employeeName === '') {
        $employeeName = 'Employee';
    }

    $employeeNumber = $employee['employee_number']
        ?? $employee['employee_no']
        ?? $employee['emp_no']
        ?? '';

    $employeeStmt->close();
}

/* =========================================================
   LOAD PAYROLL RECORDS
========================================================= */

$payrollRecords = [];
$payrollError = '';

$payrollStmt = $conn->prepare("
    SELECT *
    FROM payroll
    WHERE employee_id = ?
    ORDER BY payroll_end DESC, payroll_start DESC
");

if ($payrollStmt) {
    $payrollStmt->bind_param('s', $employee_id);

    if ($payrollStmt->execute()) {
        $result = $payrollStmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $payrollRecords[] = $row;
        }
    } else {
        $payrollError = 'Unable to retrieve your payroll records.';
    }

    $payrollStmt->close();
} else {
    $payrollError = 'Unable to prepare the payroll query.';
}

/* =========================================================
   BUILD THE SELECTED PAYROLL PERIOD
========================================================= */

$filteredPayroll = [];
$selectedPayroll = null;
$attendance = [];

$periodStart = sprintf(
    '%04d-%02d-01',
    $selectedYear,
    $selectedMonth
);

$periodEnd = sprintf(
    '%04d-%02d-%02d',
    $selectedYear,
    $selectedMonth,
    (int)cal_days_in_month(
        CAL_GREGORIAN,
        $selectedMonth,
        $selectedYear
    )
);

if ($selectedCutoff === '15') {
    $periodStart = sprintf(
        '%04d-%02d-01',
        $selectedYear,
        $selectedMonth
    );

    $periodEnd = sprintf(
        '%04d-%02d-15',
        $selectedYear,
        $selectedMonth
    );
} elseif ($selectedCutoff === '30') {
    $periodStart = sprintf(
        '%04d-%02d-16',
        $selectedYear,
        $selectedMonth
    );
}

/*
 * Find the saved monthly payroll record for status/reference
 * only. Do not treat its monthly amounts as cutoff amounts.
 */
foreach ($payrollRecords as $row) {
    $end = $row['payroll_end'] ?? '';

    if (!$end || strtotime($end) === false) {
        continue;
    }

    if (
        (int)date('Y', strtotime($end)) !== (int)$selectedYear ||
        (int)date('n', strtotime($end)) !== (int)$selectedMonth
    ) {
        continue;
    }

    $selectedPayroll = $row;
    break;
}

/* =========================================================
   INITIALIZE PAYSLIP VALUES
========================================================= */

$daysPresent = 0;
$daysAbsent = 0;
$scheduledDays = 0;
$daysOnLeave = 0;

$basicSalary = 0.00;
$basicPay = 0.00;
$absenceDeduction = 0.00;

$regularOtHours = 0.00;
$regularOtPay = 0.00;
$regularHolidayOtPay = 0.00;
$restDayOtPay = 0.00;
$nightDifferential = 0.00;

$withholdingTax = 0.00;
$sss = 0.00;
$philhealth = 0.00;
$pagibig = 0.00;
$advances = 0.00;

$grossPay = 0.00;
$totalDeductions = 0.00;
$netPay = 0.00;

/* =========================================================
   GET SCHEDULES AND MATCHING ATTENDANCE
========================================================= */

$scheduleStmt = $conn->prepare("
    SELECT
        s.schedule_date,
        s.schedule_status,
        a.attendance_id,
        a.status AS attendance_status,
        a.total_hours,
        a.ot_hours
    FROM schedules s
    LEFT JOIN attendance a
        ON a.employee_id = s.employee_id
       AND a.attendance_date = s.schedule_date
    WHERE s.employee_id = ?
      AND s.schedule_date BETWEEN ? AND ?
      AND COALESCE(s.schedule_status, 'Scheduled') <> 'Cancelled'
    ORDER BY s.schedule_date ASC
");

if ($scheduleStmt) {
    $scheduleStmt->bind_param(
        'sss',
        $employee_id,
        $periodStart,
        $periodEnd
    );

    if ($scheduleStmt->execute()) {
        $scheduleResult = $scheduleStmt->get_result();

        while ($row = $scheduleResult->fetch_assoc()) {
            $scheduleStatus = strtolower(
                trim((string)($row['schedule_status'] ?? 'scheduled'))
            );

            $attendanceStatus = strtolower(
                trim((string)($row['attendance_status'] ?? ''))
            );

            $hours = (float)($row['total_hours'] ?? 0);
            $otHours = (float)($row['ot_hours'] ?? 0);

            /*
             * Only scheduled workdays are used to calculate
             * absences. Rest days, leave, and cancelled shifts
             * are not automatically counted as absences.
             */
            if (in_array(
                $scheduleStatus,
                ['rest day', 'leave', 'cancelled'],
                true
            )) {
                continue;
            }

            $isScheduledWorkday = in_array(
                $scheduleStatus,
                ['scheduled', 'absent'],
                true
            );

            if (!$isScheduledWorkday) {
                continue;
            }

            $scheduledDays++;

            if (
                $scheduleStatus === 'absent' ||
                $attendanceStatus === 'absent' ||
                empty($row['attendance_id'])
            ) {
                $daysAbsent++;
            } elseif ($attendanceStatus === 'leave') {
                $daysOnLeave++;
            } elseif (
                in_array($attendanceStatus, ['present', 'late'], true)
            ) {
                $daysPresent++;
                $regularOtHours += $otHours;
            }

            $attendance[] = [
                'attendance_date' => $row['schedule_date'],
                'status' => $row['attendance_status']
                    ?: (
                        $scheduleStatus === 'absent'
                            ? 'Absent'
                            : 'No attendance record'
                    ),
                'total_hours' => $hours,
                'ot_hours' => $otHours
            ];
        }
    } else {
        $payrollError = 'Unable to retrieve schedule and attendance data.';
    }

    $scheduleStmt->close();
}

/* =========================================================
   CALCULATE EARNINGS AND DEDUCTIONS
========================================================= */

/*
 * Basic salary is based on scheduled workdays.
 * Absence deduction is calculated separately.
 */
$basicSalary = $scheduledDays * DAILY_RATE;
$absenceDeduction = $daysAbsent * DAILY_RATE;

$basicPay = max(
    0,
    $basicSalary - $absenceDeduction
);

/*
 * Regular overtime uses the attendance OT hours.
 * Holiday/rest-day OT and night differential remain zero
 * because the current attendance schema does not classify
 * these earnings separately.
 */
$regularOtPay = $regularOtHours * OVERTIME_RATE;

/*
 * These amounts are configured as per-cutoff deductions.
 * Selecting "All cutoffs" represents the whole month.
 */
$cutoffCount = ($selectedCutoff === 'all') ? 2 : 1;

$sss = SSS_RATE * $cutoffCount;
$philhealth = PHILHEALTH_RATE * $cutoffCount;
$pagibig = PAGIBIG_RATE * $cutoffCount;

/*
 * Do not split monthly tax or advance deductions arbitrarily.
 * These remain zero until cutoff-specific data is available.
 */
$withholdingTax = 0.00;
$advances = 0.00;

$grossPay =
      $basicPay
    + $regularOtPay
    + $regularHolidayOtPay
    + $restDayOtPay
    + $nightDifferential;

$totalDeductions =
      $withholdingTax
    + $sss
    + $philhealth
    + $pagibig
    + $advances
    + $absenceDeduction;

$netPay = $grossPay - $totalDeductions;

/* =========================================================
   PAYROLL HISTORY REFERENCE
========================================================= */

foreach ($payrollRecords as $row) {
    $end = $row['payroll_end'] ?? '';

    if (!$end || strtotime($end) === false) {
        continue;
    }

    if (
        (int)date('Y', strtotime($end)) !== (int)$selectedYear ||
        (int)date('n', strtotime($end)) !== (int)$selectedMonth
    ) {
        continue;
    }

    $row['_payday'] = getPayday($row);
    $row['_cutoff_label'] = 'Monthly payroll record';
    $row['_cutoff_key'] = 'all';

    $filteredPayroll[] = $row;
}

/* =========================================================
   DISPLAY VARIABLES
========================================================= */

$payrollPeriod =
    displayDate($periodStart, 'F j')
    . ' – '
    . displayDate($periodEnd, 'F j, Y');

if ($selectedCutoff === '15') {
    $paydayDate = $periodEnd;
    $cutoffDescription = 'First Cutoff (1st–15th)';
} elseif ($selectedCutoff === '30') {
    $lastDay = (int)date(
        't',
        strtotime($periodEnd)
    );

    $paydayDate = sprintf(
        '%04d-%02d-%02d',
        $selectedYear,
        $selectedMonth,
        min(30, $lastDay)
    );

    $cutoffDescription = 'Second Cutoff (16th–last day)';
} else {
    $lastDay = (int)date(
        't',
        strtotime($periodEnd)
    );

    $paydayDate = sprintf(
        '%04d-%02d-%02d',
        $selectedYear,
        $selectedMonth,
        min(30, $lastDay)
    );

    $cutoffDescription = 'All cutoffs (full month)';
}

$paydayDisplay = displayDate($paydayDate);

$status = (string)($selectedPayroll['status'] ?? 'Calculated');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Payroll | RAM-YUM-WMS</title>

    <link
        rel="stylesheet"
        href="../assets/css/shared.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>
        /* =====================================================
           PAGE WIDTH AND BOX SIZING
           Prevent shared CSS from shrinking payroll contents.
        ===================================================== */

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html {
            width: 100%;
            min-width: 0;
        }

        body {
            min-width: 0;
            margin: 0;
        }

        main.main-content {
            min-width: 0;
            width: auto;
        }

        main.main-content > .payroll-container {
            display: block;
            width: 100%;
            max-width: 1600px;
            min-width: 0;
            margin: 0 auto;
            padding: 28px;
            color: #1f2937;
            box-sizing: border-box;
        }

        .payroll-container *,
        .payroll-container *::before,
        .payroll-container *::after {
            box-sizing: border-box;
        }

        .payroll-container section,
        .payroll-container .payroll-summary-strip,
        .payroll-container .table-wrapper,
        .payroll-container .payslip-paper {
            width: 100%;
            min-width: 0;
        }

        /* =====================================================
           PAGE HEADER
        ===================================================== */

        .payroll-header {
            display: block;
            width: 100%;
            margin: 0 0 25px;
        }

        .payroll-header h1 {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin: 0;
            color: #111827;
            font-size: clamp(24px, 2vw, 30px);
            font-weight: 800;
            line-height: 1.3;
        }

        .payroll-header h1 i {
            color: #2563eb;
        }

        .payroll-header p {
            margin: 9px 0 0;
            color: #6b7280;
            font-size: 14px;
            line-height: 1.7;
        }

        /* =====================================================
           CARDS
        ===================================================== */

        .payroll-filter-card,
        .section-card {
            display: block;
            width: 100%;
            min-width: 0;
            padding: 25px;
            margin: 0 0 25px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 15px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, .045);
        }

        .filter-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 21px;
            color: #111827;
            font-size: 17px;
            font-weight: 800;
        }

        .filter-heading i {
            color: #2563eb;
        }

        /* =====================================================
           FILTERS
           Explicit dimensions help prevent layout changes
           after submitting a GET filter.
        ===================================================== */

        .payroll-filter-form {
            display: grid;
            grid-template-columns:
                minmax(180px, 1.15fr)
                minmax(130px, .7fr)
                minmax(220px, 1.15fr)
                max-content;
            gap: 18px;
            align-items: end;
            width: 100%;
            min-width: 0;
            margin: 0;
        }

        .filter-field {
            display: block;
            min-width: 0;
            width: 100%;
        }

        .filter-field label {
            display: block;
            margin: 0 0 9px;
            color: #4b5563;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .035em;
            text-transform: uppercase;
        }

        .payroll-container .filter-field select {
            display: block;
            width: 100%;
            max-width: none;
            min-width: 0;
            min-height: 48px;
            height: 48px;
            margin: 0;
            padding: 0 38px 0 14px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            background-color: #fff;
            color: #111827;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            line-height: normal;
            box-shadow: none;
        }

        .payroll-container .filter-field select:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
        }

        .filter-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 9px;
            min-width: 0;
        }

        .payroll-container .filter-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-width: 0;
            min-height: 48px;
            height: 48px;
            margin: 0;
            padding: 0 18px;
            border: 1px solid transparent;
            border-radius: 9px;
            background: #2563eb;
            color: #fff;
            font-family: inherit;
            font-size: 13px;
            font-weight: 750;
            line-height: 1.2;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            box-shadow: none;
        }

        .payroll-container .filter-btn:hover {
            background: #1d4ed8;
            color: #fff;
        }

        .payroll-container .filter-btn.secondary {
            background: #fff;
            color: #374151;
            border-color: #d1d5db;
        }

        .payroll-container .filter-btn.secondary:hover {
            background: #f9fafb;
            color: #111827;
        }

        .cutoff-hint {
            margin: 18px 0 0;
            color: #6b7280;
            font-size: 12px;
            line-height: 1.8;
        }

        .cutoff-hint i {
            margin-right: 5px;
            color: #2563eb;
        }

        /* =====================================================
           SUMMARY CARDS
        ===================================================== */

        .payroll-summary-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin: 0 0 25px;
        }

        .summary-item {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
            min-height: 120px;
            padding: 21px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 13px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, .035);
        }

        .summary-label {
            margin: 0 0 13px;
            color: #6b7280;
            font-size: 12px;
            font-weight: 650;
            line-height: 1.5;
        }

        .summary-label i {
            margin-right: 7px;
            color: #2563eb;
        }

        .summary-value {
            color: #111827;
            font-size: clamp(18px, 1.5vw, 23px);
            font-weight: 850;
            line-height: 1.4;
            overflow-wrap: anywhere;
            font-variant-numeric: tabular-nums;
        }

        .summary-value.period-value {
            font-size: 15px;
        }

        .net-summary {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }

        .net-summary .summary-label,
        .net-summary .summary-label i,
        .net-summary .summary-value {
            color: #fff;
        }

        /* =====================================================
           SECTION HEADINGS
        ===================================================== */

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin: 0 0 22px;
        }

        .section-heading h2 {
            margin: 0;
            color: #111827;
            font-size: 18px;
            font-weight: 800;
            line-height: 1.4;
        }

        .section-heading p {
            margin: 6px 0 0;
            color: #6b7280;
            font-size: 12px;
            line-height: 1.7;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 800;
            line-height: 1.3;
            white-space: nowrap;
        }

        .status-badge.released {
            background: #dcfce7;
            color: #166534;
        }

        .status-badge.generated {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge.other {
            background: #f3f4f6;
            color: #374151;
        }

        /* =====================================================
           PAYSLIP
        ===================================================== */

        .payslip-paper {
            display: block;
            max-width: 1150px;
            min-width: 0;
            margin: 0 auto;
            color: #111827;
            background: #fff;
            border: 1px solid #d1d5db;
            box-shadow: 0 5px 20px rgba(15, 23, 42, .055);
        }

        .payslip-top {
            padding: 32px 35px 25px;
            border-bottom: 3px solid #1e3a8a;
        }

        .payslip-brand {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin: 0 0 25px;
        }

        .payslip-brand-title {
            color: #1e3a8a;
            font-size: 13px;
            font-weight: 850;
            letter-spacing: .12em;
        }

        .payslip-brand-subtitle {
            margin-top: 6px;
            color: #6b7280;
            font-size: 11px;
        }

        .payslip-document-label {
            padding: 9px 12px;
            color: #1d4ed8;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 850;
        }

        .payslip-title {
            text-align: center;
        }

        .payslip-title h2 {
            margin: 0;
            font-size: clamp(24px, 3vw, 30px);
            font-weight: 900;
            letter-spacing: .12em;
            line-height: 1.35;
        }

        .payslip-title p {
            margin: 10px 0 0;
            color: #4b5563;
            font-size: 11px;
            font-weight: 750;
            line-height: 1.8;
            text-transform: uppercase;
            overflow-wrap: anywhere;
        }

        .payslip-employee-details {
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) repeat(2, minmax(0, 1fr));
            gap: 25px;
            margin-top: 27px;
            padding-top: 21px;
            border-top: 1px solid #e5e7eb;
        }

        .employee-detail-label {
            margin: 0 0 8px;
            color: #6b7280;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .06em;
            line-height: 1.5;
            text-transform: uppercase;
        }

        .employee-detail-value {
            color: #111827;
            font-size: 13px;
            font-weight: 800;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .employee-number {
            margin-top: 5px;
            color: #6b7280;
            font-size: 11px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .payslip-content {
            padding: 28px 35px 32px;
        }

        .payslip-columns {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: start;
            gap: 28px;
            width: 100%;
            min-width: 0;
        }

        .payslip-column {
            min-width: 0;
            width: 100%;
        }

        .payslip-column-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 14px;
            background: #f3f4f6;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            color: #111827;
            font-size: 11px;
            font-weight: 850;
            line-height: 1.5;
            text-transform: uppercase;
        }

        .payslip-line {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
            min-height: 43px;
            padding: 11px 14px;
            border-bottom: 1px solid #edf0f3;
            font-size: 12px;
            line-height: 1.55;
        }

        .line-label {
            min-width: 0;
            color: #374151;
            overflow-wrap: anywhere;
        }

        .line-amount {
            color: #111827;
            text-align: right;
            white-space: nowrap;
            font-weight: 650;
            font-variant-numeric: tabular-nums;
        }

        .subtotal {
            background: #f9fafb;
            border-bottom: 1px solid #d1d5db;
        }

        .subtotal .line-label,
        .subtotal .line-amount {
            color: #111827;
            font-weight: 850;
        }

        .total-row {
            margin-top: 12px;
            background: #f9fafb;
            border: 1px solid #d1d5db;
            border-radius: 7px;
        }

        .total-row .line-label,
        .total-row .line-amount {
            font-weight: 900;
        }

        .payslip-footer {
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #d1d5db;
        }

        .net-pay-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            padding: 23px 25px;
            background: #1e3a8a;
            color: #fff;
            border-radius: 9px;
        }

        .net-pay-label {
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .08em;
        }

        .net-pay-description {
            margin-top: 6px;
            color: #dbeafe;
            font-size: 11px;
            line-height: 1.6;
        }

        .net-pay-amount {
            max-width: 100%;
            color: #fff;
            font-size: clamp(22px, 2.5vw, 30px);
            font-weight: 900;
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .payslip-note {
            margin-top: 19px;
            color: #6b7280;
            font-size: 10px;
            line-height: 1.8;
            text-align: center;
        }

        .payslip-actions {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        /* =====================================================
           TABLES
        ===================================================== */

        .table-wrapper {
            display: block;
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #e5e7eb;
            border-radius: 9px;
        }

        .payroll-table {
            width: 100%;
            min-width: 800px;
            margin: 0;
            border-collapse: collapse;
            background: #fff;
            font-family: inherit;
            font-size: 12px;
            white-space: nowrap;
        }

        .payroll-table th {
            padding: 15px 14px;
            color: #4b5563;
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            font-size: 11px;
            font-weight: 800;
        }

        .payroll-table td {
            padding: 15px 14px;
            color: #374151;
            border-bottom: 1px solid #e5e7eb;
            font-size: 12px;
            line-height: 1.6;
        }

        .payroll-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .payroll-table tbody tr:hover {
            background: #fafcff;
        }

        .payroll-table .amount {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        /* =====================================================
           EMPTY STATES AND ERRORS
        ===================================================== */

        .empty-state {
            display: block;
            width: 100%;
            padding: 48px 22px;
            color: #6b7280;
            text-align: center;
            white-space: normal;
        }

        .empty-state i {
            display: block;
            margin-bottom: 15px;
            color: #9ca3af;
            font-size: 36px;
        }

        .empty-state h3 {
            margin: 0 0 9px;
            color: #374151;
            font-size: 17px;
            font-weight: 800;
            line-height: 1.5;
        }

        .empty-state p {
            max-width: 500px;
            margin: 0 auto;
            font-size: 13px;
            line-height: 1.8;
        }

        .error-message {
            display: block;
            width: 100%;
            padding: 15px 17px;
            margin: 0 0 22px;
            color: #991b1b;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.7;
        }

        /* =====================================================
           RESPONSIVE LAYOUT
        ===================================================== */

        @media (max-width: 1200px) {
            main.main-content > .payroll-container {
                padding: 22px;
            }

            .payroll-filter-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .filter-actions {
                grid-column: 1 / -1;
            }

            .payroll-summary-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 800px) {
            main.main-content > .payroll-container {
                padding: 18px;
            }

            .payroll-filter-card,
            .section-card {
                padding: 20px;
            }

            .payslip-top {
                padding: 25px 22px;
            }

            .payslip-content {
                padding: 22px;
            }

            .payslip-columns {
                grid-template-columns: 1fr;
                gap: 25px;
            }

            .payslip-employee-details {
                gap: 18px;
            }
        }

        @media (max-width: 600px) {
            main.main-content > .payroll-container {
                padding: 13px;
            }

            .payroll-header {
                margin-bottom: 20px;
            }

            .payroll-header h1 {
                font-size: 24px;
            }

            .payroll-filter-card,
            .section-card {
                padding: 16px;
                margin-bottom: 18px;
                border-radius: 12px;
            }

            .payroll-filter-form {
                grid-template-columns: minmax(0, 1fr);
                gap: 15px;
            }

            .filter-actions {
                grid-column: auto;
                display: grid;
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                width: 100%;
            }

            .payroll-container .filter-btn {
                width: 100%;
                padding: 0 10px;
                font-size: 12px;
            }

            .payroll-summary-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                margin-bottom: 18px;
            }

            .summary-item {
                min-height: 108px;
                padding: 14px;
            }

            .summary-label {
                font-size: 11px;
            }

            .summary-value {
                font-size: 18px;
            }

            .summary-value.period-value {
                font-size: 13px;
            }

            .section-heading {
                align-items: flex-start;
            }

            .payslip-top {
                padding: 20px 15px;
            }

            .payslip-content {
                padding: 17px 12px;
            }

            .payslip-employee-details {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 17px 12px;
            }

            .payslip-employee-details > div:first-child {
                grid-column: 1 / -1;
            }

            .payslip-line {
                min-height: 41px;
                padding: 10px;
                font-size: 11px;
            }

            .payslip-column-heading {
                padding: 12px 10px;
            }

            .net-pay-box {
                align-items: flex-start;
                padding: 18px;
            }

            .net-pay-amount {
                width: 100%;
                text-align: left;
            }

            .payslip-actions .filter-btn {
                width: 100%;
            }

            .empty-state {
                padding: 35px 15px;
            }
        }

        @media (max-width: 380px) {
            .payroll-summary-strip {
                grid-template-columns: minmax(0, 1fr);
            }

            .filter-actions {
                grid-template-columns: minmax(0, 1fr);
            }

            .payslip-brand {
                flex-direction: column;
            }

            .payslip-employee-details {
                grid-template-columns: minmax(0, 1fr);
            }

            .payslip-employee-details > div:first-child {
                grid-column: auto;
            }
        }

        /* =====================================================
           PRINT
        ===================================================== */

        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            html,
            body {
                width: 100% !important;
                min-width: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            body * {
                visibility: hidden;
            }

            #payslipPaper,
            #payslipPaper * {
                visibility: visible;
            }

            #payslipPaper {
                position: absolute;
                top: 0;
                left: 0;
                display: block;
                width: 100%;
                max-width: none;
                margin: 0;
                border: 0;
                box-shadow: none;
            }

            .no-print,
            .payslip-actions,
            aside,
            nav,
            header,
            footer {
                display: none !important;
            }

            .payslip-top {
                padding: 18px 20px;
            }

            .payslip-content {
                padding: 18px 20px;
            }

            .payslip-columns {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            .payslip-line {
                min-height: 31px;
                padding: 7px 8px;
                font-size: 9px;
            }

            .payslip-paper,
            .payslip-columns,
            .payslip-footer {
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

<?php include "../shared/sidebar.php"; ?>

<main class="main-content">

    <?php include "../shared/header.php"; ?>

    <div class="payroll-container">

        <div class="payroll-header">
            <h1>
                <i class="fa-solid fa-money-bill-wave"></i>
                My Payroll
            </h1>

            <p>
                View your payslips, payroll periods, earnings,
                deductions, and take-home pay.
            </p>
        </div>

        <?php if ($payrollError): ?>
            <div class="error-message">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= e($payrollError) ?>
            </div>
        <?php endif; ?>

        <!-- FILTERS -->

        <section class="payroll-filter-card no-print">

            <div class="filter-heading">
                <i class="fa-solid fa-filter"></i>
                Filter Payslips
            </div>

            <form
                method="GET"
                action="payroll.php"
                class="payroll-filter-form"
            >

                <div class="filter-field">
                    <label for="month">Month</label>

                    <select id="month" name="month" required>
                        <?php foreach ($months as $number => $name): ?>
                            <option
                                value="<?= $number ?>"
                                <?= (int)$selectedMonth === $number
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= e($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="year">Year</label>

                    <select id="year" name="year" required>
                        <?php foreach ($years as $year): ?>
                            <option
                                value="<?= (int)$year ?>"
                                <?= (int)$selectedYear === (int)$year
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= (int)$year ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="cutoff">Cutoff</label>

                    <select id="cutoff" name="cutoff">
                        <option
                            value="all"
                            <?= $selectedCutoff === 'all'
                                ? 'selected'
                                : '' ?>
                        >
                            All cutoffs
                        </option>

                        <option
                            value="15"
                            <?= $selectedCutoff === '15'
                                ? 'selected'
                                : '' ?>
                        >
                            First cutoff (1st–15th)
                        </option>

                        <option
                            value="30"
                            <?= $selectedCutoff === '30'
                                ? 'selected'
                                : '' ?>
                        >
                            Second cutoff (16th–last day)
                        </option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button class="filter-btn" type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        Apply Filters
                    </button>

                    <a
                        class="filter-btn secondary"
                        href="payroll.php"
                    >
                        <i class="fa-solid fa-rotate-left"></i>
                        Reset
                    </a>
                </div>

            </form>

            <p class="cutoff-hint">
                <i class="fa-solid fa-circle-info"></i>
                First cutoff: <?= e(displayDate($firstCutoff['start'], 'F j')) ?>
                – <?= e(displayDate($firstCutoff['end'], 'F j, Y')) ?>.
                Second cutoff: <?= e(displayDate($secondCutoff['start'], 'F j')) ?>
                – <?= e(displayDate($secondCutoff['end'], 'F j, Y')) ?>.
                Payday is the 15th for the first cutoff and the 30th
                for the second cutoff, adjusted to the last valid day
                for shorter months.
            </p>

        </section>

        <?php if ($selectedPayroll || !empty($attendance)): ?>

            <!-- SUMMARY CARDS -->

            <div class="payroll-summary-strip no-print">

                <div class="summary-item">
                    <div class="summary-label">
                        <i class="fa-solid fa-calendar-check"></i>
                        Payroll Period
                    </div>

                    <div class="summary-value period-value">
                        <?= e($payrollPeriod) ?>
                    </div>
                </div>

                <div class="summary-item">
                    <div class="summary-label">
                        <i class="fa-solid fa-wallet"></i>
                        Gross Pay
                    </div>

                    <div class="summary-value">
                        ₱<?= money($grossPay) ?>
                    </div>
                </div>

                <div class="summary-item">
                    <div class="summary-label">
                        <i class="fa-solid fa-minus-circle"></i>
                        Total Deductions
                    </div>

                    <div class="summary-value">
                        ₱<?= money($totalDeductions) ?>
                    </div>
                </div>

                <div class="summary-item net-summary">
                    <div class="summary-label">
                        <i class="fa-solid fa-money-check-dollar"></i>
                        Net Pay
                    </div>

                    <div class="summary-value">
                        ₱<?= money($netPay) ?>
                    </div>
                </div>

            </div>

            <!-- PAYSLIP -->

            <section class="section-card">

                <div class="section-heading no-print">
                    <div>
                        <h2>Employee Payslip</h2>

                        <p>
                            <?= e($selectedPayroll['_cutoff_label'] ?? $cutoffDescription) ?>
                            — earnings and deductions for the selected period.
                        </p>
                    </div>

                    <span class="status-badge <?= statusClass($status) ?>">
                        <?= e($status ?: 'Unavailable') ?>
                    </span>
                </div>

                <div class="payslip-paper" id="payslipPaper">

                    <div class="payslip-top">

                        <div class="payslip-brand">
                            <div>
                                <div class="payslip-brand-title">
                                    RAM-YUM-WMS
                                </div>

                                <div class="payslip-brand-subtitle">
                                    Employee Payroll Statement
                                </div>
                            </div>

                            <div class="payslip-document-label">
                                EMPLOYEE COPY
                            </div>
                        </div>

                        <div class="payslip-title">
                            <h2>PAYSLIP</h2>

                            <p>
                                FOR THE PERIOD
                                <?= e(strtoupper($payrollPeriod)) ?>
                            </p>
                        </div>

                        <div class="payslip-employee-details">

                            <div>
                                <div class="employee-detail-label">
                                    Name of Employee
                                </div>

                                <div class="employee-detail-value">
                                    <?= e($employeeName) ?>
                                </div>

                                <?php if ($employeeNumber !== ''): ?>
                                    <div class="employee-number">
                                        Employee No.: <?= e($employeeNumber) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div>
                                <div class="employee-detail-label">
                                    Payday
                                </div>

                                <div class="employee-detail-value">
                                    <?= e($paydayDisplay) ?>
                                </div>
                            </div>

                            <div>
                                <div class="employee-detail-label">
                                    Days Worked
                                </div>

                                <div class="employee-detail-value">
                                    <?= money($daysPresent) ?> days
                                </div>
                            </div>

                        </div>

                    </div>

                    <div class="payslip-content">

                        <div class="payslip-columns">

                            <!-- EARNINGS -->

                            <div class="payslip-column">

                                <div class="payslip-column-heading">
                                    <span>Earnings</span>
                                    <span>Amount</span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Daily Rate
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money(DAILY_RATE) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Days Worked
                                    </span>

                                    <span class="line-amount">
                                        <?= money($daysPresent) ?> days
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Absences (days)
                                    </span>

                                    <span class="line-amount">
                                        <?= money($daysAbsent) ?> days
                                    </span>
                                </div>

                                <div class="payslip-line subtotal">
                                    <span class="line-label">
                                        BASIC PAY
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($basicPay) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Regular OT Rate / Hour
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money(OVERTIME_RATE) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Regular OT Hours
                                    </span>

                                    <span class="line-amount">
                                        <?= money($regularOtHours) ?> hrs
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Overtime – Regular
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($regularOtPay) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Overtime – Regular Holiday
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($regularHolidayOtPay) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Overtime – Rest Day
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($restDayOtPay) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Night Differential
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($nightDifferential) ?>
                                    </span>
                                </div>

                                <div class="payslip-line total-row">
                                    <span class="line-label">
                                        GROSS PAY
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($grossPay) ?>
                                    </span>
                                </div>

                            </div>

                            <!-- DEDUCTIONS -->

                            <div class="payslip-column">

                                <div class="payslip-column-heading">
                                    <span>Deductions</span>
                                    <span>Amount</span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Withholding Tax
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($withholdingTax) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        SSS
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($sss) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        PhilHealth
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($philhealth) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Pag-IBIG
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($pagibig) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Advances
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($advances) ?>
                                    </span>
                                </div>

                                <div class="payslip-line">
                                    <span class="line-label">
                                        Absence Deduction
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($absenceDeduction) ?>
                                    </span>
                                </div>

                                <div class="payslip-line total-row">
                                    <span class="line-label">
                                        TOTAL DEDUCTIONS
                                    </span>

                                    <span class="line-amount">
                                        ₱<?= money($totalDeductions) ?>
                                    </span>
                                </div>

                            </div>

                        </div>

                        <div class="payslip-footer">

                            <div class="net-pay-box">
                                <div>
                                    <div class="net-pay-label">
                                        NET PAY
                                    </div>

                                    <div class="net-pay-description">
                                        Gross pay less total deductions
                                    </div>
                                </div>

                                <div class="net-pay-amount">
                                    ₱<?= money($netPay) ?>
                                </div>
                            </div>

                            <div class="payslip-note">
                                Daily salary: ₱500.00.
                                Regular overtime rate: ₱95.00 per hour.
                                SSS, PhilHealth, and Pag-IBIG:
                                ₱150.00 each per cutoff.

                                <br>

                                Withholding tax, advances, absence deductions,
                                and other earnings are read from matching
                                saved payroll fields when available.
                                Contact HR for discrepancies.
                            </div>

                        </div>

                    </div>

                </div>

                <div class="payslip-actions no-print">
                    <button
                        type="button"
                        class="filter-btn secondary"
                        onclick="window.print()"
                    >
                        <i class="fa-solid fa-print"></i>
                        Print / Save PDF
                    </button>
                </div>

            </section>

            <!-- ATTENDANCE BREAKDOWN -->

            <section class="section-card no-print">

                <div class="section-heading">
                    <div>
                        <h2>Attendance Breakdown</h2>

                        <p>
                            Attendance records within this payroll period.
                        </p>
                    </div>
                </div>

                <div class="table-wrapper">

                    <table class="payroll-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="amount">Working Hours</th>
                                <th class="amount">Overtime</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($attendance)): ?>

                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            No attendance records found.
                                        </div>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($attendance as $row): ?>

                                    <tr>
                                        <td>
                                            <?= e(displayDate(
                                                $row['attendance_date'] ?? null,
                                                'M j, Y'
                                            )) ?>
                                        </td>

                                        <td>
                                            <?= e($row['status'] ?? '—') ?>
                                        </td>

                                        <td class="amount">
                                            <?= money($row['total_hours'] ?? 0) ?>
                                            hrs
                                        </td>

                                        <td class="amount">
                                            <?= money($row['ot_hours'] ?? 0) ?>
                                            hrs
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

            </section>

        <?php else: ?>

            <section class="section-card">
                <div class="empty-state">
                    <i class="fa-regular fa-file-lines"></i>

                    <h3>No Payslip Found</h3>

                    <p>
                        No payroll record matching the selected cutoff
                        was found for
                        <?= e($months[(int)$selectedMonth]) ?>
                        <?= (int)$selectedYear ?>.

                        The payroll record must have the correct coverage
                        dates saved in the database. For the first cutoff,
                        use the 1st–15th. For the second cutoff, use the
                        16th through the last day of the month.

                        If you believe a payslip should be available,
                        please contact HR.
                    </p>
                </div>
            </section>

        <?php endif; ?>

        <!-- PAYROLL HISTORY -->

        <section class="section-card no-print">

            <div class="section-heading">
                <div>
                    <h2>Payroll History</h2>

                    <p>
                        Payroll records matching the selected month,
                        year, and cutoff.
                    </p>
                </div>
            </div>

            <div class="table-wrapper">

                <table class="payroll-table">

                    <thead>
                        <tr>
                            <th>Payroll Period</th>
                            <th>Payday</th>
                            <th>Cutoff</th>
                            <th class="amount">Saved Basic Pay</th>
                            <th class="amount">Saved OT Pay</th>
                            <th class="amount">Saved Deductions</th>
                            <th class="amount">Saved Net Pay</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($filteredPayroll)): ?>

                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="fa-regular fa-folder-open"></i>

                                        <h3>No Payroll History Found</h3>

                                        <p>
                                            No payroll records match the
                                            selected filters and cutoff
                                            coverage dates.
                                        </p>
                                    </div>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($filteredPayroll as $history): ?>

                                <?php
                                $historyStatus = (string)(
                                    $history['status'] ?? ''
                                );

                                $historyPayday = $history['_payday']
                                    ?? getPayday($history);
                                ?>

                                <tr>
                                    <td>
                                        <?= e(getPayrollPeriod($history)) ?>
                                    </td>

                                    <td>
                                        <?= e(
                                            $historyPayday
                                                ? displayDate($historyPayday)
                                                : '—'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= e(
                                            $history['_cutoff_label']
                                                ?? '—'
                                        ) ?>
                                    </td>

                                    <td class="amount">
                                        ₱<?= money(
                                            $history['basic_pay'] ?? 0
                                        ) ?>
                                    </td>

                                    <td class="amount">
                                        ₱<?= money(
                                            $history['overtime_pay'] ?? 0
                                        ) ?>
                                    </td>

                                    <td class="amount">
                                        ₱<?= money(
                                            $history['deductions'] ?? 0
                                        ) ?>
                                    </td>

                                    <td class="amount">
                                        ₱<?= money(
                                            $history['net_pay'] ?? 0
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= statusClass($historyStatus) ?>">
                                            <?= e(
                                                $historyStatus ?: 'Unavailable'
                                            ) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </div>

    <?php include "../shared/logout-modal.php"; ?>
    <?php include "../shared/chatbot.php"; ?>
    <?php include "../shared/footer.php"; ?>

</main>

<script src="../assets/js/shared.js"></script>

</body>
</html>