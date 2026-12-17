<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function api_response(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode(
        $body,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function api_require_https_or_localhost(): void
{
    $https = (
        !empty($_SERVER['HTTPS'])
        && strtolower((string) $_SERVER['HTTPS']) !== 'off'
    ) || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostName = explode(':', $host, 2)[0];
    $local = in_array($hostName, ['localhost', '127.0.0.1'], true)
        || in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);

    if (!$https && !$local) {
        api_response(426, ['error' => 'HTTPS is required']);
    }
}

function api_client(mysqli $conn): array
{
    $key = trim((string) (
        $_SERVER['HTTP_X_API_KEY']
        ?? $_SERVER['REDIRECT_HTTP_X_API_KEY']
        ?? ''
    ));
    if ($key === '') {
        api_response(401, ['error' => 'Missing X-API-Key header']);
    }
    if (strlen($key) > 512) {
        api_response(401, ['error' => 'Invalid API key']);
    }

    $stmt = $conn->prepare(
        'SELECT team_code, scopes
         FROM wms_api_clients
         WHERE key_hash = ? AND is_active = 1
         LIMIT 1'
    );
    if (!$stmt) {
        throw new RuntimeException('Could not prepare API authentication query.');
    }
    $hash = hash('sha256', $key);
    $stmt->bind_param('s', $hash);
    if (!$stmt->execute()) {
        throw new RuntimeException('Could not authenticate API client.');
    }
    $client = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$client) {
        api_response(401, ['error' => 'Invalid or disabled API key']);
    }
    return $client;
}

function api_require_scope(array $client, string $scope): void
{
    $scopes = array_filter(array_map('trim', explode(',', (string) $client['scopes'])));
    if (!in_array($scope, $scopes, true)) {
        api_response(403, ['error' => 'The API key is not authorized for this resource']);
    }
}

function api_date(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function api_date_range(): array
{
    $endValue = $_GET['end'] ?? date('Y-m-d');
    $startValue = $_GET['start'] ?? date('Y-m-d', strtotime('-29 days'));

    if (
        !is_string($startValue)
        || !is_string($endValue)
        || !api_date($startValue)
        || !api_date($endValue)
        || $startValue > $endValue
    ) {
        api_response(400, ['error' => 'start and end must be valid dates in YYYY-MM-DD format']);
    }

    $startDate = new DateTimeImmutable($startValue);
    $endDate = new DateTimeImmutable($endValue);
    if ($startDate->diff($endDate)->days > 365) {
        api_response(400, ['error' => 'Date range cannot exceed 366 days']);
    }
    return [$startValue, $endValue];
}

function api_limit(): int
{
    $value = $_GET['limit'] ?? '100';
    if (!is_string($value) || !ctype_digit($value)) {
        api_response(400, ['error' => 'limit must be an integer from 1 to 100']);
    }
    $limit = (int) $value;
    if ($limit < 1 || $limit > 100) {
        api_response(400, ['error' => 'limit must be an integer from 1 to 100']);
    }
    return $limit;
}

function api_offset(): int
{
    $value = $_GET['offset'] ?? '0';
    if (!is_string($value) || !ctype_digit($value)) {
        api_response(400, ['error' => 'offset must be a non-negative integer']);
    }
    $offset = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0]]
    );
    if ($offset === false) {
        api_response(400, ['error' => 'offset must be a non-negative integer']);
    }
    return $offset;
}

function api_employee_number(): ?string
{
    if (!array_key_exists('employee_number', $_GET)) {
        return null;
    }
    $value = $_GET['employee_number'];
    if (!is_string($value) || trim($value) === '' || strlen($value) > 30) {
        api_response(400, ['error' => 'employee_number must be a non-empty string of at most 30 characters']);
    }
    return trim($value);
}

function api_result(mysqli $conn, string $sql, string $types, array $params): array
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Could not prepare API data query.');
    }
    if ($types !== '') {
        $arguments = [$types];
        foreach ($params as $index => &$value) {
            $arguments[] = &$value;
        }
        unset($value);
        if (!call_user_func_array([$stmt, 'bind_param'], $arguments)) {
            throw new RuntimeException('Could not bind API query parameters.');
        }
    }
    if (!$stmt->execute()) {
        throw new RuntimeException('Could not retrieve API data.');
    }
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

try {
    api_require_https_or_localhost();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Allow: GET');
        api_response(405, ['error' => 'Only GET is supported']);
    }

    require_once __DIR__ . '/../../config/database.php';
    $client = api_client($conn);
    $route = trim((string) ($_GET['route'] ?? ''), '/');
    $baseMeta = [
        'source_system' => 'ram-yum-wms',
        'employee_key_namespace' => 'wms_employee_number',
        'client' => (string) $client['team_code'],
    ];

    switch ($route) {
        case 'health':
            api_response(200, [
                'data' => [
                    'system' => 'ram-yum-wms',
                    'status' => 'ok',
                    'you_are' => (string) $client['team_code'],
                ],
            ]);

        case 'attendance-summary':
            api_require_scope($client, 'attendance_summary');
            [$start, $end] = api_date_range();
            $rows = api_result(
                $conn,
                "SELECT a.attendance_date,
                        b.branch_code,
                        b.branch_name,
                        COUNT(*) AS record_count,
                        SUM(a.status = 'Present') AS present_count,
                        SUM(a.status = 'Late') AS late_count,
                        SUM(a.status = 'Absent') AS absent_count,
                        SUM(a.status = 'Leave') AS leave_count,
                        ROUND(COALESCE(SUM(a.total_hours), 0), 2) AS total_hours,
                        ROUND(COALESCE(SUM(a.ot_hours), 0), 2) AS overtime_hours
                 FROM attendance a
                 INNER JOIN employees e ON e.employee_id = a.employee_id
                 INNER JOIN branches b ON b.branch_id = e.branch_id
                 WHERE a.attendance_date BETWEEN ? AND ?
                 GROUP BY a.attendance_date, b.branch_id, b.branch_code, b.branch_name
                 ORDER BY a.attendance_date, b.branch_code",
                'ss',
                [$start, $end]
            );
            api_response(200, ['data' => $rows, 'meta' => $baseMeta + ['start' => $start, 'end' => $end]]);

        case 'attendance-details':
            api_require_scope($client, 'attendance_details');
            [$start, $end] = api_date_range();
            $limit = api_limit();
            $offset = api_offset();
            $employeeNumber = api_employee_number();
            $sql = "SELECT e.employee_number AS employee_number,
                           b.branch_code,
                           a.attendance_date,
                           a.time_in,
                           a.break_in,
                           a.break_end,
                           a.time_out,
                           a.total_hours,
                           a.status,
                           a.is_ob,
                           a.ot_hours
                    FROM attendance a
                    INNER JOIN employees e ON e.employee_id = a.employee_id
                    INNER JOIN branches b ON b.branch_id = e.branch_id
                    WHERE a.attendance_date BETWEEN ? AND ?";
            $types = 'ss';
            $params = [$start, $end];
            if ($employeeNumber !== null) {
                $sql .= ' AND e.employee_number = ?';
                $types .= 's';
                $params[] = $employeeNumber;
            }
            $sql .= ' ORDER BY a.attendance_date, e.employee_number, a.attendance_id LIMIT '
                . ($limit + 1) . ' OFFSET ' . $offset;
            $rows = api_result($conn, $sql, $types, $params);
            $hasMore = count($rows) > $limit;
            if ($hasMore) {
                array_pop($rows);
            }
            api_response(200, [
                'data' => $rows,
                'meta' => $baseMeta + [
                    'start' => $start,
                    'end' => $end,
                    'limit' => $limit,
                    'offset' => $offset,
                    'next_offset' => $offset + count($rows),
                    'has_more' => $hasMore,
                ],
            ]);

        case 'leave-balances':
            api_require_scope($client, 'leave_balances');
            $yearValue = $_GET['year'] ?? date('Y');
            if (
                !is_string($yearValue)
                || !preg_match('/^\d{4}$/', $yearValue)
                || (int) $yearValue < 1901
                || (int) $yearValue > 2155
            ) {
                api_response(400, ['error' => 'year must be between 1901 and 2155']);
            }
            $limit = api_limit();
            $offset = api_offset();
            $employeeNumber = api_employee_number();
            $sql = 'SELECT e.employee_number,
                           lb.leave_year,
                           lt.leave_type_name,
                           lb.allowed_uses,
                           lb.used_uses,
                           lb.remaining_uses
                    FROM leave_balances lb
                    INNER JOIN employees e ON e.employee_id = lb.employee_id
                    INNER JOIN leave_types lt ON lt.leave_type_id = lb.leave_type_id
                    WHERE lb.leave_year = ?';
            $types = 's';
            $params = [$yearValue];
            if ($employeeNumber !== null) {
                $sql .= ' AND e.employee_number = ?';
                $types .= 's';
                $params[] = $employeeNumber;
            }
            $sql .= ' ORDER BY e.employee_number, lt.leave_type_name, lb.leave_balance_id LIMIT '
                . ($limit + 1) . ' OFFSET ' . $offset;
            $rows = api_result($conn, $sql, $types, $params);
            $hasMore = count($rows) > $limit;
            if ($hasMore) {
                array_pop($rows);
            }
            api_response(200, [
                'data' => $rows,
                'meta' => $baseMeta + [
                    'year' => $yearValue,
                    'limit' => $limit,
                    'offset' => $offset,
                    'next_offset' => $offset + count($rows),
                    'has_more' => $hasMore,
                ],
            ]);

        case 'leave-requests':
            api_require_scope($client, 'leave_requests');
            $limit = api_limit();
            $afterValue = $_GET['after_id'] ?? '0';
            if (!is_string($afterValue)) {
                api_response(400, ['error' => 'after_id must be a non-negative integer']);
            }
            $afterId = filter_var(
                $afterValue,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            );
            if ($afterId === false) {
                api_response(400, ['error' => 'after_id must be a non-negative integer']);
            }
            $employeeNumber = api_employee_number();
            $sql = 'SELECT l.leave_request_id,
                           e.employee_number,
                           lt.leave_type_name,
                           l.start_date,
                           l.end_date,
                           l.number_of_days,
                           l.status,
                           l.submitted_at
                    FROM leave_requests l
                    INNER JOIN employees e ON e.employee_id = l.employee_id
                    INNER JOIN leave_types lt ON lt.leave_type_id = l.leave_type_id
                    WHERE l.leave_request_id > ?';
            $types = 'i';
            $params = [$afterId];
            if ($employeeNumber !== null) {
                $sql .= ' AND e.employee_number = ?';
                $types .= 's';
                $params[] = $employeeNumber;
            }
            $sql .= ' ORDER BY l.leave_request_id LIMIT ' . ($limit + 1);
            $rows = api_result($conn, $sql, $types, $params);
            $hasMore = count($rows) > $limit;
            if ($hasMore) {
                array_pop($rows);
            }
            $nextAfterId = $rows === [] ? $afterId : (int) $rows[count($rows) - 1]['leave_request_id'];
            api_response(200, [
                'data' => $rows,
                'meta' => $baseMeta + [
                    'after_id' => $afterId,
                    'next_after_id' => $nextAfterId,
                    'has_more' => $hasMore,
                ],
            ]);

        case 'schedules':
            api_require_scope($client, 'schedules');
            [$start, $end] = api_date_range();
            $limit = api_limit();
            $offset = api_offset();
            $employeeNumber = api_employee_number();
            $sql = 'SELECT e.employee_number,
                           b.branch_code,
                           s.schedule_date,
                           s.day_name,
                           s.shift_type,
                           COALESCE(s.start_time, st.start_time, s.time_in) AS start_time,
                           COALESCE(s.end_time, st.end_time, s.time_out) AS end_time,
                           s.break_start,
                           s.break_end,
                           s.schedule_status
                    FROM schedules s
                    INNER JOIN employees e ON e.employee_id = s.employee_id
                    INNER JOIN branches b ON b.branch_id = s.branch_id
                    LEFT JOIN shift_types st ON st.shift_type_id = s.shift_type_id
                    WHERE s.schedule_date BETWEEN ? AND ?';
            $types = 'ss';
            $params = [$start, $end];
            if ($employeeNumber !== null) {
                $sql .= ' AND e.employee_number = ?';
                $types .= 's';
                $params[] = $employeeNumber;
            }
            $sql .= ' ORDER BY s.schedule_date, e.employee_number, s.schedule_id LIMIT '
                . ($limit + 1) . ' OFFSET ' . $offset;
            $rows = api_result($conn, $sql, $types, $params);
            $hasMore = count($rows) > $limit;
            if ($hasMore) {
                array_pop($rows);
            }
            api_response(200, [
                'data' => $rows,
                'meta' => $baseMeta + [
                    'start' => $start,
                    'end' => $end,
                    'limit' => $limit,
                    'offset' => $offset,
                    'next_offset' => $offset + count($rows),
                    'has_more' => $hasMore,
                ],
            ]);

        default:
            api_response(404, ['error' => 'Unknown endpoint']);
    }
} catch (Throwable $error) {
    error_log('WMS integration API: ' . $error->getMessage());
    api_response(500, ['error' => 'Server error. Check the PHP/Apache error log.']);
}
