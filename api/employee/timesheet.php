
<?php
session_start();

require_once "../../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

if (
    !isset($_SESSION['authenticated']) ||
    !$_SESSION['authenticated'] ||
    strtolower($_SESSION['role'] ?? '') !== 'employee' ||
    !isset($_SESSION['employee_id'])
) {
    http_response_code(401);

    echo json_encode([
        "status" => false,
        "message" => "Unauthorized"
    ]);

    exit;
}

$employee_id = (string) $_SESSION['employee_id'];

$sql = "
    SELECT
        timesheet_id,
        week_start,
        week_end,
        regular_hours,
        overtime_hours,
        total_hours,
        status
    FROM timesheets
    WHERE employee_id = ?
    ORDER BY week_start DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        "status" => false,
        "message" => "Unable to prepare timesheet query."
    ]);

    exit;
}

$stmt->bind_param("s", $employee_id);

if (!$stmt->execute()) {
    http_response_code(500);

    echo json_encode([
        "status" => false,
        "message" => "Unable to retrieve timesheet records."
    ]);

    $stmt->close();
    exit;
}

$result = $stmt->get_result();
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

$stmt->close();

echo json_encode([
    "status" => true,
    "data" => $data
]);

exit;
?>
