
<?php
session_start();

/* =====================================================
   AUTHENTICATION
===================================================== */
if (
    !isset($_SESSION['authenticated']) ||
    !$_SESSION['authenticated']
) {
    header("Location: ../index.php");
    exit;
}

if (strtolower($_SESSION['role'] ?? '') !== 'employee') {
    header("Location: ../index.php");
    exit;
}

/* =====================================================
   DATABASE
===================================================== */
require_once "../config/database.php";

$employee_id = $_SESSION['employee_id'] ?? null;

if (!$employee_id) {
    http_response_code(403);
    exit("Employee ID not found.");
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    exit("Database connection is unavailable.");
}

/* =====================================================
   DATE FILTER
   Defaults to the first day of the current month
   through today's date.
===================================================== */
$today = date('Y-m-d');
$defaultFrom = date('Y-m-01');

$dateFrom = $_GET['from'] ?? $defaultFrom;
$dateTo   = $_GET['to'] ?? $today;

$dateIsValid = static function ($date) {
    if (!is_string($date)) {
        return false;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
};

if (!$dateIsValid($dateFrom)) {
    $dateFrom = $defaultFrom;
}

if (!$dateIsValid($dateTo)) {
    $dateTo = $today;
}

if ($dateFrom > $dateTo) {
    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
}

/* =====================================================
   HELPERS
===================================================== */
function h($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function displayValue($value, string $fallback = '--'): string
{
    if ($value === null || trim((string)$value) === '') {
        return $fallback;
    }

    return (string)$value;
}

function displayTime($value): string
{
    if ($value === null || trim((string)$value) === '') {
        return '--';
    }

    $timestamp = strtotime((string)$value);

    if ($timestamp === false) {
        return (string)$value;
    }

    return date('h:i A', $timestamp);
}

function displayHours($value): string
{
    if ($value === null || $value === '') {
        return '0.00';
    }

    return number_format((float)$value, 2);
}

function attendanceStatusClass($status): string
{
    $status = strtolower(trim((string)$status));

    if (in_array($status, ['present', 'completed', 'approved'], true)) {
        return 'status-present';
    }

    if (in_array($status, ['late', 'undertime'], true)) {
        return 'status-warning';
    }

    if (in_array($status, ['absent', 'rejected', 'disapproved'], true)) {
        return 'status-danger';
    }

    if (in_array($status, ['pending', 'for approval', 'submitted'], true)) {
        return 'status-pending';
    }

    if (in_array($status, ['on leave', 'leave'], true)) {
        return 'status-leave';
    }

    return 'status-default';
}

/* =====================================================
   CHECK AVAILABLE ATTENDANCE COLUMNS
   Optional columns are selected only if they exist.
===================================================== */
$availableColumns = [];

$columnsResult = $conn->query("SHOW COLUMNS FROM attendance");

if (!$columnsResult) {
    error_log('Unable to inspect attendance table: ' . $conn->error);
    http_response_code(500);
    exit("Unable to load attendance records. Please check the database table.");
}

while ($column = $columnsResult->fetch_assoc()) {
    $availableColumns[] = $column['Field'];
}

$requiredColumns = [
    'employee_id',
    'attendance_date'
];

foreach ($requiredColumns as $requiredColumn) {
    if (!in_array($requiredColumn, $availableColumns, true)) {
        error_log("Missing required attendance column: " . $requiredColumn);
        http_response_code(500);
        exit("The attendance table is missing a required column.");
    }
}

/*
 * Use the actual column names in the database.
 * Optional columns are safely replaced with NULL when absent.
 */
$selectColumn = static function (
    string $column,
    string $alias,
    array $availableColumns
): string {
    if (in_array($column, $availableColumns, true)) {
        return "`" . $column . "` AS `" . $alias . "`";
    }

    return "NULL AS `" . $alias . "`";
};

$selectParts = [
    '`attendance_date` AS `attendance_date`',
    $selectColumn('time_in', 'time_in', $availableColumns),
    $selectColumn('break_in', 'break_in', $availableColumns),
    $selectColumn('break_end', 'break_end', $availableColumns),
    $selectColumn('time_out', 'time_out', $availableColumns),
    $selectColumn('total_hours', 'total_hours', $availableColumns),
    $selectColumn('ot_hours', 'ot_hours', $availableColumns),
    $selectColumn('overtime_hours', 'overtime_hours', $availableColumns),
    $selectColumn('remarks', 'remarks', $availableColumns),
    $selectColumn('status', 'status', $availableColumns),
    $selectColumn('is_ob', 'is_ob', $availableColumns),
    $selectColumn('ob_reason', 'ob_reason', $availableColumns)
];


/* =====================================================
   FETCH DAILY TIMESHEET WITH SCHEDULE REMARKS
===================================================== */

$attendanceRecords = [];
$queryError = false;

$sql = "
    SELECT
        s.schedule_date AS attendance_date,

        a.time_in,
        a.break_in,
        a.break_end,
        a.time_out,

        COALESCE(a.total_hours, 0) AS total_hours,
        COALESCE(a.ot_hours, 0) AS ot_hours,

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

        COALESCE(
            a.status,
            CASE
                WHEN s.schedule_status = 'Leave'
                    THEN 'Leave'
                ELSE 'No Scan'
            END
        ) AS status,

        COALESCE(a.is_ob, 0) AS is_ob,
        COALESCE(a.ob_reason, '') AS ob_reason

    FROM schedules s

    LEFT JOIN attendance a
        ON a.employee_id = s.employee_id
       AND a.attendance_date = s.schedule_date

    WHERE s.employee_id = ?
      AND s.schedule_date BETWEEN ? AND ?

    ORDER BY s.schedule_date DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log(
        'Employee timesheet prepare error: ' . $conn->error
    );

    $queryError = true;
} else {
    $employeeIdForQuery = (string) $employee_id;

    $stmt->bind_param(
        "sss",
        $employeeIdForQuery,
        $dateFrom,
        $dateTo
    );

    if (!$stmt->execute()) {
        error_log(
            'Employee timesheet execution error: ' . $stmt->error
        );

        $queryError = true;
    } else {
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $attendanceRecords[] = $row;
        }
    }

    $stmt->close();
}


/* =====================================================
   SUMMARY TOTALS
===================================================== */
$totalHours = 0.0;
$totalOvertime = 0.0;
$obCount = 0;

foreach ($attendanceRecords as $record) {
    $totalHours += (float)($record['total_hours'] ?? 0);
    $totalOvertime += (float)($record['ot_hours'] ?? 0);

    $isOB = $record['is_ob'] ?? 0;

    if (
        $isOB === true ||
        $isOB === 1 ||
        $isOB === '1' ||
        strtolower((string)$isOB) === 'yes'
    ) {
        $obCount++;
    }
}

$recordCount = count($attendanceRecords);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Timesheet | RAM-YUM-WMS</title>

    <link rel="stylesheet" href="../assets/css/shared.css">
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>
        /* =====================================================
           PAGE LAYOUT
        ===================================================== */
        .employee-container {
            padding: 24px;
            min-width: 0;
        }

        .timesheet-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .timesheet-page-title {
            min-width: 180px;
        }

        .timesheet-page-title h1 {
            margin: 0;
            color: var(--text-color, #1f2937);
            font-size: 25px;
            font-weight: 700;
        }

        .timesheet-page-title p {
            margin: 7px 0 0;
            color: var(--text-secondary, #6b7280);
            font-size: 13px;
            line-height: 1.5;
        }

        /* =====================================================
           DATE FILTER - RIGHT SIDE OF PAGE TITLE
        ===================================================== */
        .timesheet-filter {
            display: flex;
            align-items: flex-end;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
            margin-left: auto;
        }

        .filter-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .filter-field label {
            color: var(--text-secondary, #6b7280);
            font-size: 12px;
            font-weight: 600;
        }

        .filter-field input {
            min-width: 155px;
            height: 39px;
            padding: 0 10px;
            border: 1px solid var(--border-color, #d1d5db);
            border-radius: 8px;
            background: var(--card-bg, #fff);
            color: var(--text-color, #1f2937);
            font: inherit;
            font-size: 13px;
            outline: none;
        }

        .filter-field input:focus {
            border-color: var(--primary-color, #2563eb);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
        }

        .filter-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 39px;
            padding: 0 14px;
            border: 1px solid var(--primary-color, #2563eb);
            border-radius: 8px;
            background: var(--primary-color, #2563eb);
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: opacity .2s ease, background .2s ease;
        }

        .filter-btn:hover {
            opacity: .9;
        }

        .filter-reset {
            background: transparent;
            color: var(--text-secondary, #6b7280);
            border-color: var(--border-color, #d1d5db);
        }

        /* =====================================================
           SUMMARY CARDS
        ===================================================== */
        .timesheet-summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .summary-card {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            padding: 18px;
            border: 1px solid var(--border-color, #e5e7eb);
            border-radius: 13px;
            background: var(--card-bg, #fff);
            box-shadow: 0 3px 12px rgba(0, 0, 0, .04);
        }

        .summary-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 45px;
            height: 45px;
            border-radius: 11px;
            background: #eff6ff;
            color: var(--primary-color, #2563eb);
            font-size: 19px;
        }

        .summary-info {
            min-width: 0;
        }

        .summary-label {
            margin-bottom: 5px;
            color: var(--text-secondary, #6b7280);
            font-size: 12px;
        }

        .summary-value {
            color: var(--text-color, #1f2937);
            font-size: 21px;
            font-weight: 700;
            line-height: 1.2;
        }

        /* =====================================================
           TABLE SECTION
        ===================================================== */
        .timesheet-section {
            overflow: hidden;
            border: 1px solid var(--border-color, #e5e7eb);
            border-radius: 14px;
            background: var(--card-bg, #fff);
            box-shadow: 0 3px 12px rgba(0, 0, 0, .04);
        }

        .timesheet-section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 18px 20px;
            border-bottom: 1px solid var(--border-color, #e5e7eb);
        }

        .timesheet-section-heading h2 {
            margin: 0;
            color: var(--text-color, #1f2937);
            font-size: 16px;
            font-weight: 700;
        }

        .timesheet-section-heading h2 i {
            margin-right: 8px;
            color: var(--primary-color, #2563eb);
        }

        .record-count {
            color: var(--text-secondary, #6b7280);
            font-size: 12px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .timesheet-table {
            width: 100%;
            min-width: 1250px;
            border-collapse: collapse;
        }

        .timesheet-table thead th {
            padding: 14px 13px;
            background: #f8fafc;
            border-bottom: 1px solid #e5e7eb;
            color: #64748b;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .25px;
            white-space: nowrap;
        }

        .timesheet-table tbody td {
            padding: 14px 13px;
            border-bottom: 1px solid #edf0f3;
            color: var(--text-color, #374151);
            font-size: 12px;
            vertical-align: middle;
        }

        .timesheet-table tbody tr:hover {
            background: #fafcff;
        }

        .timesheet-table tbody tr:last-child td {
            border-bottom: none;
        }

        .date-cell {
            min-width: 105px;
            font-weight: 600;
            white-space: nowrap;
        }

        .remarks-cell,
        .ob-reason-cell {
            min-width: 140px;
            max-width: 220px;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .hours-cell {
            font-weight: 600;
            white-space: nowrap;
        }

        /* =====================================================
           STATUS BADGES
        ===================================================== */
        .status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-present {
            color: #166534;
            background: #dcfce7;
        }

        .status-warning {
            color: #92400e;
            background: #fef3c7;
        }

        .status-danger {
            color: #991b1b;
            background: #fee2e2;
        }

        .status-pending {
            color: #854d0e;
            background: #fef9c3;
        }

        .status-leave {
            color: #1d4ed8;
            background: #dbeafe;
        }

        .status-default {
            color: #4b5563;
            background: #e5e7eb;
        }

        .ob-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 8px;
            border-radius: 20px;
            background: #ede9fe;
            color: #5b21b6;
            font-size: 11px;
            font-weight: 700;
        }

        .not-ob {
            color: #9ca3af;
        }

        /* =====================================================
           EMPTY AND ERROR STATES
        ===================================================== */
        .empty-state {
            padding: 48px 20px;
            text-align: center;
            color: var(--text-secondary, #6b7280);
        }

        .empty-state i {
            display: block;
            margin-bottom: 13px;
            color: #cbd5e1;
            font-size: 36px;
        }

        .empty-state strong {
            display: block;
            margin-bottom: 6px;
            color: var(--text-color, #374151);
            font-size: 15px;
        }

        .table-footer {
            padding: 13px 20px;
            border-top: 1px solid #edf0f3;
            color: #9ca3af;
            font-size: 11px;
        }

        .error-message {
            margin: 16px 20px;
            padding: 12px 14px;
            border: 1px solid #fecaca;
            border-radius: 8px;
            background: #fef2f2;
            color: #991b1b;
            font-size: 13px;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */
        @media (max-width: 1000px) {
            .timesheet-page-header {
                align-items: flex-start;
            }

            .timesheet-filter {
                justify-content: flex-start;
                margin-left: 0;
            }

            .timesheet-summary-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .employee-container {
                padding: 15px;
            }

            .timesheet-page-header {
                flex-direction: column;
                align-items: stretch;
                gap: 16px;
            }

            .timesheet-page-title h1 {
                font-size: 22px;
            }

            .timesheet-filter {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                width: 100%;
            }

            .filter-field input {
                width: 100%;
                min-width: 0;
                box-sizing: border-box;
            }

            .filter-actions {
                grid-column: 1 / -1;
            }

            .filter-btn {
                flex: 1;
            }

            .timesheet-summary-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .summary-card {
                padding: 15px;
            }

            .timesheet-section-heading {
                padding: 15px;
            }
        }
    </style>
</head>

<body data-role="employee">

    <?php include "../shared/sidebar.php"; ?>

    <main class="main-content">

        <?php include "../shared/header.php"; ?>

        <div class="employee-container">

            <!-- PAGE TITLE AND DATE FILTER -->
            <div class="timesheet-page-header">

                <div class="timesheet-page-title">
                    <h1>My Timesheet</h1>
                    <p>View your daily attendance, working hours, overtime, and official business records.</p>
                </div>

                <form class="timesheet-filter" method="GET" action="timesheet.php">

                    <div class="filter-field">
                        <label for="date-from">From</label>
                        <input
                            type="date"
                            id="date-from"
                            name="from"
                            value="<?= h($dateFrom); ?>"
                            max="9999-12-31"
                            required
                        >
                    </div>

                    <div class="filter-field">
                        <label for="date-to">To</label>
                        <input
                            type="date"
                            id="date-to"
                            name="to"
                            value="<?= h($dateTo); ?>"
                            max="9999-12-31"
                            required
                        >
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="filter-btn">
                            <i class="fa-solid fa-filter"></i>
                            Apply
                        </button>

                        <a
                            href="timesheet.php"
                            class="filter-btn filter-reset"
                            title="Reset date filter"
                        >
                            <i class="fa-solid fa-rotate-left"></i>
                            Reset
                        </a>
                    </div>

                </form>
            </div>

            <!-- SUMMARY CARDS -->
            <div class="timesheet-summary-grid">

                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>

                    <div class="summary-info">
                        <div class="summary-label">Attendance Records</div>
                        <div class="summary-value">
                            <?= number_format($recordCount); ?>
                        </div>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>

                    <div class="summary-info">
                        <div class="summary-label">Total Hours</div>
                        <div class="summary-value">
                            <?= number_format($totalHours, 2); ?>
                        </div>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fa-solid fa-briefcase"></i>
                    </div>

                    <div class="summary-info">
                        <div class="summary-label">Overtime Hours</div>
                        <div class="summary-value">
                            <?= number_format($totalOvertime, 2); ?>
                        </div>
                    </div>
                </div>

            </div>

            <!-- DAILY TIMESHEET TABLE -->
            <section class="timesheet-section">

                <div class="timesheet-section-heading">
                    <h2>
                        <i class="fa-solid fa-table-list"></i>
                        Daily Attendance Records
                    </h2>

                    <span class="record-count">
                        <?= number_format($recordCount); ?>
                        record(s)
                    </span>
                </div>

                <?php if ($queryError): ?>

                    <div class="error-message">
                        Unable to load your timesheet records. Please check the attendance table and database connection.
                    </div>

                <?php elseif (!empty($attendanceRecords)): ?>

                    <div class="table-wrapper">
                        <table class="timesheet-table">

                            <thead>
                                <tr>
                                    <th>DATE</th>
                                    <th>TIME IN</th>
                                    <th>BREAK IN</th>
                                    <th>BREAK END</th>
                                    <th>TIME OUT</th>
                                    <th>TOTAL HRS</th>
                                    <th>OT HOURS</th>
                                    <th>REMARKS</th>
                                    <th>STATUS</th>
                                    <th>OB</th>
                                    <th>OB REASON</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($attendanceRecords as $record): ?>

                                    <?php
                                    $rawDate = $record['attendance_date'] ?? '';
                                    $dateTimestamp = $rawDate ? strtotime($rawDate) : false;
                                    $formattedDate = $dateTimestamp !== false
                                        ? date('M d, Y', $dateTimestamp)
                                        : displayValue($rawDate);

                                    $status = displayValue($record['status'] ?? null, 'No Status');

                                    $isOBValue = $record['is_ob'] ?? 0;
                                    $isOB = (
                                        $isOBValue === true ||
                                        $isOBValue === 1 ||
                                        $isOBValue === '1' ||
                                        strtolower((string)$isOBValue) === 'yes'
                                    );
                                    ?>

                                    <tr>
                                        <td class="date-cell">
                                            <?= h($formattedDate); ?>
                                        </td>

                                        <td>
                                            <?= h(displayTime($record['time_in'] ?? null)); ?>
                                        </td>

                                        <td>
                                            <?= h(displayTime($record['break_in'] ?? null)); ?>
                                        </td>

                                        <td>
                                            <?= h(displayTime($record['break_end'] ?? null)); ?>
                                        </td>

                                        <td>
                                            <?= h(displayTime($record['time_out'] ?? null)); ?>
                                        </td>

                                        <td class="hours-cell">
                                            <?= h(displayHours($record['total_hours'] ?? 0)); ?>
                                        </td>

                                        <td class="hours-cell">
                                            <?= h(displayHours($record['ot_hours'] ?? 0)); ?>
                                        </td>

                                        <td class="remarks-cell">
                                            <?= h(displayValue($record['remarks'] ?? null)); ?>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= h(attendanceStatusClass($status)); ?>">
                                                <?= h($status); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php if ($isOB): ?>
                                                <span class="ob-badge">Yes</span>
                                            <?php else: ?>
                                                <span class="not-ob">No</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="ob-reason-cell">
                                            <?= h(displayValue($record['ob_reason'] ?? null)); ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>
                            </tbody>

                        </table>
                    </div>

                    <div class="table-footer">
                        Showing attendance records from
                        <?= h(date('M d, Y', strtotime($dateFrom))); ?>
                        to
                        <?= h(date('M d, Y', strtotime($dateTo))); ?>.
                    </div>

                <?php else: ?>

                    <div class="empty-state">
                        <i class="fa-solid fa-calendar-xmark"></i>

                        <strong>No attendance records found</strong>

                        <span>
                            No records were found for the selected date range.
                            Try selecting another date range.
                        </span>
                    </div>

                <?php endif; ?>

            </section>

        </div>

        <?php include "../shared/chatbot.php"; ?>
        <?php include "../shared/footer.php"; ?>

    </main>

    <script src="../assets/js/shared.js"></script>

    <script>
        /*
         * Prevent selecting a start date later than the end date,
         * and prevent selecting an end date earlier than the start.
         */
        document.addEventListener('DOMContentLoaded', function () {
            const dateFrom = document.getElementById('date-from');
            const dateTo = document.getElementById('date-to');

            if (!dateFrom || !dateTo) {
                return;
            }

            function syncDateLimits() {
                dateTo.min = dateFrom.value || '';
                dateFrom.max = dateTo.value || '9999-12-31';
            }

            dateFrom.addEventListener('change', syncDateLimits);
            dateTo.addEventListener('change', syncDateLimits);

            syncDateLimits();
        });
    </script>

</body>
</html>