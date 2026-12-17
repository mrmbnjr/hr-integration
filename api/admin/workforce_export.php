<?php

session_start();


/*
====================================================
AUTHENTICATION
====================================================
*/

if (
    !isset($_SESSION['authenticated']) ||
    !$_SESSION['authenticated']
) {

    http_response_code(403);
    exit("Unauthorized");

}



if (
    strtolower($_SESSION['role'] ?? '') !== "admin"
) {

    http_response_code(403);
    exit("Admin access required");

}



/*
====================================================
LIBRARIES
====================================================
*/


require_once __DIR__ . "/../../vendor/autoload.php";


require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../config/environment.php";


use PhpOffice\PhpSpreadsheet\Spreadsheet;

use PhpOffice\PhpSpreadsheet\Style\Fill;

use PhpOffice\PhpSpreadsheet\Writer\Xlsx;




/*
====================================================
HEADERS
====================================================
*/


header(
    "Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
);



header(
    "Content-Disposition: attachment; filename=RAM-YUM-WMS_Workforce_Intelligence_Report.xlsx"
);




/*
====================================================
DATE
====================================================
*/


$start =
$_GET['start']
??
date("Y-m-01");



$end =
$_GET['end']
??
date("Y-m-t");





/*
====================================================
GET WORKFORCE DATA
====================================================
*/


$baseUrl = rtrim((string) wms_env('WMS_BASE_URL', ''), '/');
if ($baseUrl === '') {
    http_response_code(500);
    exit("WMS_BASE_URL is not configured.");
}

$baseParts = parse_url($baseUrl);
$baseHost = strtolower((string) ($baseParts['host'] ?? ''));
$baseScheme = strtolower((string) ($baseParts['scheme'] ?? ''));
$localHost = in_array($baseHost, ['localhost', '127.0.0.1', '::1'], true);
if (
    !isset($baseParts['host'])
    || !in_array($baseScheme, ['http', 'https'], true)
    || (!$localHost && $baseScheme !== 'https')
) {
    http_response_code(500);
    exit("WMS_BASE_URL must use HTTPS except for localhost.");
}

$apiURL = $baseUrl . "/api/admin/workforce.php?" . http_build_query([
    "action" => "all",
    "start" => $start,
    "end" => $end,
]);





$ch = curl_init();



curl_setopt(
    $ch,
    CURLOPT_URL,
    $apiURL
);



curl_setopt(
    $ch,
    CURLOPT_RETURNTRANSFER,
    true
);

curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);



/*
PASS SESSION
*/

curl_setopt(
    $ch,
    CURLOPT_COOKIE,
    session_name()
    .
    "="
    .
    session_id()
);



$response =
curl_exec($ch);



if(
    curl_errno($ch)
){

    error_log("Workforce report request failed: " . curl_error($ch));
    http_response_code(502);
    exit("Could not retrieve workforce report data.");

}



curl_close($ch);




$result =
json_decode(
    $response,
    true
);





if(
    !$result ||
    !isset($result['success']) ||
    $result['success'] !== true
){

    http_response_code(502);
    echo "The workforce report service returned an invalid response.";
    exit;

}




/*
====================================================
CREATE EXCEL
====================================================
*/


$spreadsheet =
new Spreadsheet();





/*
====================================================
STYLE FUNCTION
====================================================
*/


function styleHeader(
    $sheet,
    $range
){

    $sheet
    ->getStyle($range)
    ->getFont()
    ->setBold(true);


    $sheet
    ->getStyle($range)
    ->getFill()
    ->setFillType(
        Fill::FILL_SOLID
    )
    ->getStartColor()
    ->setARGB(
        "1F4E78"
    );

}




/*
====================================================
SHEET 1
EXECUTIVE SUMMARY
====================================================
*/


$summary =
$spreadsheet->getActiveSheet();



$summary->setTitle(
    "Executive Summary"
);



$summaryRows = [


[
"RAM-YUM-WMS Workforce Intelligence Report"
],


[
"Period",
$start . " to " . $end
],


[],


[
"Metric",
"Value"
],


[
"Total Employees",
$result['kpi']['totalEmployees']
],


[
"Attendance Rate",
$result['kpi']['attendanceRate']."%"
],


[
"Average Performance",
$result['kpi']['averagePerformance']."%"
],


[
"Schedule Adherence",
$result['kpi']['averageScheduleAdherence']."%"
],


[
"Overtime Hours",
$result['kpi']['overtime']
],


[
"Total Awards",
$result['kpi']['totalAwards']
]


];



$summary->fromArray(
    $summaryRows
);



styleHeader(
    $summary,
    "A4:B4"
);





/*
====================================================
SHEET 2
ATTENDANCE
====================================================
*/


$attendance =
$spreadsheet->createSheet();



$attendance->setTitle(
    "Attendance Analytics"
);



$attendanceRows = [

[
"Date",
"Scheduled",
"Present",
"Late",
"Attendance Rate"
]

];



foreach(
$result['attendance']
as $row
){

    $attendanceRows[] = [

        $row['date'],

        $row['scheduled'],

        $row['present'],

        $row['late'],

        $row['attendance_rate']."%"

    ];

}



$attendance->fromArray(
    $attendanceRows
);



styleHeader(
    $attendance,
    "A1:E1"
);





/*
====================================================
SHEET 3
BRANCH PERFORMANCE
====================================================
*/


$branch =
$spreadsheet->createSheet();



$branch->setTitle(
    "Branch Performance"
);



$branchRows = [

[
"Branch",
"Employees",
"Attendance",
"Performance",
"OT Hours",
"Awards"
]

];



foreach(
$result['branch_performance']
as $row
){

    $branchRows[] = [

        $row['branch_name'],

        $row['employees'],

        $row['attendance_rate']."%",

        $row['performance_score']."%",

        $row['ot_hours'],

        $row['total_awards']

    ];

}



$branch->fromArray(
    $branchRows
);



styleHeader(
    $branch,
    "A1:F1"
);






/*
====================================================
SHEET 4
EMPLOYEE PERFORMANCE
====================================================
*/


$performance =
$spreadsheet->createSheet();



$performance->setTitle(
    "Employee Performance"
);



$performanceRows=[


[
"Employee",
"Branch",
"Position",
"Attendance",
"Punctuality",
"Schedule Adherence",
"Performance",
"OT Hours"
]


];




foreach(
$result['performance']
as $row
){

    $performanceRows[]=[


        $row['employee_name'],

        $row['branch_name'],

        $row['position_name'],

        $row['attendance_rate']."%",

        $row['punctuality_rate']."%",

        $row['schedule_adherence']."%",

        $row['performance_score']."%",

        $row['ot_hours']


    ];

}




$performance->fromArray(
    $performanceRows
);



styleHeader(
    $performance,
    "A1:H1"
);







/*
====================================================
AUTO SIZE
====================================================
*/


foreach(
    $spreadsheet->getAllSheets()
    as $sheet
){

    foreach(
        range(
            "A",
            $sheet->getHighestColumn()
        )
        as $column
    ){

        $sheet
        ->getColumnDimension($column)
        ->setAutoSize(true);

    }

}





/*
====================================================
EXPORT
====================================================
*/


$writer =
new Xlsx(
    $spreadsheet
);



$writer->save(
    "php://output"
);



exit;