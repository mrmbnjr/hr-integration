<?php

session_start();


/*
|--------------------------------------------------------------------------
| ADMIN AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['authenticated']) ||
    !$_SESSION['authenticated']
) {

    header(
        "Location: ../index.php"
    );

    exit;

}


if (
    strtolower(
        $_SESSION['role'] ?? ''
    ) !== 'admin'
) {

    header(
        "Location: ../index.php"
    );

    exit;

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
Admin Workforce Intelligence
</title>


<!-- =====================================================
     SYSTEM CSS
===================================================== -->

<link
    rel="stylesheet"
    href="../assets/css/shared.css"
>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

        <link rel="stylesheet" href="../assets/css/shared/workforce.css">


</head>


<body
    data-role="admin"
    data-api="../api/admin/workforce.php"
>


<?php include "../shared/sidebar.php"; ?>


<main class="main-content">
<?php include "../shared/header.php"; ?>

<div class="workforce-container">


<!-- =====================================================
     HEADER
===================================================== -->

<div class="workforce-header">


<div class="workforce-title">

<h1>

<i class="fa-solid fa-chart-line"></i>

Workforce Intelligence

</h1>


<p>

Employee performance analytics,
productivity monitoring, and recognition insights.

</p>

</div>


<div>

<button
    type="button"
    class="btn-primary"
    id="workforceRefreshBtn"
>

<i class="fa-solid fa-rotate"></i>

Refresh

</button>

</div>

<button
    type="button"
    class="btn-primary"
    id="workforcePrintBtn"
>
    <i class="fa-solid fa-print"></i>
    Print Report
</button>


<button
    type="button"
    class="btn-primary"
    id="workforceExportBtn"
>
    <i class="fa-solid fa-file-csv"></i>
    Export CSV
</button>

</div>


<!-- =====================================================
     ERROR
===================================================== -->

<div
    id="adminWorkforceError"
    class="admin-workforce-error"
>
</div>


<!-- =====================================================
     WORKFORCE ANALYSIS PERIOD / FILTER
===================================================== -->

<div class="workforce-toolbar admin-workforce-toolbar">

    <!-- =================================================
         MONTH NAVIGATION
    ================================================== -->

    <div class="workforce-period">

        <label>
            Analysis Period
        </label>

        <div class="workforce-month-navigation">

            <button
                type="button"
                class="workforce-period-btn"
                id="workforcePreviousMonth"
                aria-label="Previous month"
                title="Previous Month"
            >
                <i class="fa-solid fa-chevron-left"></i>
            </button>

            <span
                id="workforcePeriodLabel"
                class="workforce-period-label"
            >
                Loading Month...
            </span>

            <button
                type="button"
                class="workforce-period-btn"
                id="workforceNextMonth"
                aria-label="Next month"
                title="Next Month"
            >
                <i class="fa-solid fa-chevron-right"></i>
            </button>

        </div>

        <!--
            Hidden values are intentionally retained
            because the existing Workforce API loader
            still uses these values.
        -->

        <input
            type="hidden"
            id="workforceStartDate"
        >

        <input
            type="hidden"
            id="workforceEndDate"
        >

    </div>


    <!-- =================================================
         BRANCH
    ================================================== -->

    <div class="workforce-branch-filter">

        <label for="workforceBranch">
            Branch
        </label>

        <select id="workforceBranch">

            <option value="all">
                All Branches
            </option>

        </select>

    </div>


    <!-- =================================================
         APPLY
    ================================================== -->

    <button
        type="button"
        class="btn-primary workforce-apply-btn"
        id="workforceApplyBtn"
    >

        <i class="fa-solid fa-filter"></i>

        Apply

    </button>

</div>



<!-- =====================================================
     KPI CARDS
===================================================== -->

<div class="workforce-kpi-grid">


<div class="workforce-kpi-card">

<div class="workforce-kpi-label">

Total Employees

</div>


<div
    class="workforce-kpi-value"
    id="workforceEmployees"
>

0

</div>


<p class="workforce-kpi-description">

Overall active workforce

</p>

</div>



<div class="workforce-kpi-card">

<div class="workforce-kpi-label">

Attendance Rate

</div>


<div
    class="workforce-kpi-value"
    id="workforceAttendance"
>

0%

</div>


<p class="workforce-kpi-description">

Employee attendance performance

</p>

</div>



<div class="workforce-kpi-card">

<div class="workforce-kpi-label">

Average Performance

</div>


<div
    class="workforce-kpi-value"
    id="workforcePerformance"
>

0%

</div>


<p class="workforce-kpi-description">

Computed workforce score

</p>

</div>



<div class="workforce-kpi-card">

<div class="workforce-kpi-label">

Awards Given

</div>


<div
    class="workforce-kpi-value"
    id="workforceAwardsList"
>

0

</div>


<p class="workforce-kpi-description">

Recognition records

</p>

</div>


</div>


<!-- =====================================================
     CHARTS
===================================================== -->

<div class="workforce-chart-grid">


<div class="workforce-chart-card">

<div class="workforce-section-header">

<h2>

Performance Trend

</h2>

</div>


<div style="height: 350px;">

<canvas
    id="performanceChart"
>
</canvas>

</div>

</div>



<div class="workforce-chart-card">

<div class="workforce-section-header">

<h2>

Attendance Trend

</h2>

</div>


<div style="height: 350px;">

<canvas
    id="attendanceChart"
>
</canvas>

</div>

</div>


</div>


<!-- =====================================================
     AI INSIGHTS
===================================================== -->

<div class="workforce-section">


<div class="workforce-section-header">

<h2>

<i class="fa-solid fa-robot"></i>

AI Workforce Insights

</h2>

</div>


<div
    class="workforce-ai-grid"
    id="workforceInsights"
>

<div class="admin-workforce-loading">

<i class="fa-solid fa-spinner"></i>

Loading workforce insights...

</div>

</div>


</div>


<!-- =====================================================
     TOP PERFORMERS
===================================================== -->

<div class="workforce-section">


<div class="workforce-section-header">

<h2>

Top Performing Employees

</h2>

</div>


<div
    class="workforce-ranking"
    id="workforceRanking"
>

<div class="admin-workforce-loading">

<i class="fa-solid fa-spinner"></i>

Loading ranking...

</div>

</div>


</div>


<!-- =====================================================
     PERFORMANCE TABLE
===================================================== -->

<div class="workforce-section">


<div class="workforce-section-header">

<h2>

Employee Performance Analytics

</h2>

</div>


<div class="workforce-table-wrapper">


<table class="workforce-table">


<thead>

<tr>

<th>

Employee

</th>


<th>

Attendance

</th>


<th>

Productivity

</th>


<th>

Performance Score

</th>

</tr>

</thead>


<tbody
    id="workforcePerformanceBody"
>

<tr>

<td
    colspan="4"
    class="admin-workforce-empty"
>

Loading...

</td>

</tr>

</tbody>


</table>


</div>


</div>


<!-- =====================================================
     AWARDS
===================================================== -->

<div class="workforce-section">


<div class="workforce-section-header">

<h2>

Employee Recognition

</h2>

</div>


<div
    class="workforce-award-grid"
    id="workforceAwards"
>

<div class="admin-workforce-loading">

<i class="fa-solid fa-spinner"></i>

Loading awards...

</div>

</div>


</div>


</div>
<?php include "../shared/logout-modal.php"; ?>



<?php include "../shared/chatbot.php"; ?>



<?php include "../shared/footer.php"; ?>



</main>


<!-- =====================================================
     CHART.JS
===================================================== -->

<script
    src="https://cdn.jsdelivr.net/npm/chart.js"
></script>


<!-- =====================================================
     ADMIN WORKFORCE SCRIPT
===================================================== -->

<script>

(function(){

"use strict";


/* =========================================================
   CONFIG
========================================================= */

const API_URL =
    document.body.dataset.api ||
    "../api/admin/workforce.php";


let adminWorkforceData =
    null;


let adminPerformanceRows =
    [];


let adminBranchRows =
    [];


let adminCharts = {};


/* =========================================================
   DOM
========================================================= */

const startInput =
    document.getElementById(
        "workforceStartDate"
    );


const endInput =
    document.getElementById(
        "workforceEndDate"
    );


const branchSelect =
    document.getElementById(
        "workforceBranch"
    );


const applyButton =
    document.getElementById(
        "workforceApplyBtn"
    );


const refreshButton =
    document.getElementById(
        "workforceRefreshBtn"
    );


const errorBox =
    document.getElementById(
        "adminWorkforceError"
    );


/* =========================================================
   THEME
========================================================= */

function cssVar(
    name,
    fallback
){

    const value =
        getComputedStyle(
            document.documentElement
        )
        .getPropertyValue(
            name
        )
        .trim();


    return value || fallback;

}


function rgba(
    color,
    alpha
){

    color =
        String(
            color || ""
        ).trim();


    if(
        color.startsWith("#")
    ){

        let hex =
            color.substring(1);


        if(
            hex.length === 3
        ){

            hex =
                hex
                    .split("")
                    .map(
                        function(c){
                            return c + c;
                        }
                    )
                    .join("");

        }


        if(
            hex.length === 6
        ){

            const r =
                parseInt(
                    hex.substring(0,2),
                    16
                );


            const g =
                parseInt(
                    hex.substring(2,4),
                    16
                );


            const b =
                parseInt(
                    hex.substring(4,6),
                    16
                );


            return `rgba(${r}, ${g}, ${b}, ${alpha})`;

        }

    }


    return color;

}


function getTheme(){

    return {

        primary:
            cssVar(
                "--primary-color",
                "#2563eb"
            ),

        primaryLight:
            cssVar(
                "--primary-light",
                "#eff6ff"
            ),

        text:
            cssVar(
                "--text-color",
                "#1f2937"
            ),

        secondary:
            cssVar(
                "--text-secondary",
                "#6b7280"
            ),

        border:
            cssVar(
                "--border-color",
                "#e5e7eb"
            ),

        card:
            cssVar(
                "--card-bg",
                "#ffffff"
            )

    };

}


/* =========================================================
   DATE HELPERS
========================================================= */

function formatDate(
    date
){

    const year =
        date.getFullYear();


    const month =
        String(
            date.getMonth() + 1
        ).padStart(
            2,
            "0"
        );


    const day =
        String(
            date.getDate()
        ).padStart(
            2,
            "0"
        );


    return `${year}-${month}-${day}`;

}


function setDefaultDates(){

    const today =
        new Date();


    const first =
        new Date(
            today.getFullYear(),
            today.getMonth(),
            1
        );


    const last =
        new Date(
            today.getFullYear(),
            today.getMonth() + 1,
            0
        );


    startInput.value =
        formatDate(
            first
        );


    endInput.value =
        formatDate(
            last
        );


    updatePeriodLabel();

}


function updatePeriodLabel(){

    const label =
        document.getElementById(
            "workforcePeriodLabel"
        );


    if(
        !label ||
        !startInput.value ||
        !endInput.value
    ){

        return;

    }


    const start =
        new Date(
            startInput.value +
            "T00:00:00"
        );


    const end =
        new Date(
            endInput.value +
            "T00:00:00"
        );


    label.textContent =

        start.toLocaleDateString(
            "en-US",
            {
                month: "long",
                day: "numeric",
                year: "numeric"
            }
        )

        +

        " - "

        +

        end.toLocaleDateString(
            "en-US",
            {
                month: "long",
                day: "numeric",
                year: "numeric"
            }
        );

}


/* =========================================================
   ERROR
========================================================= */

function showError(
    message
){

    if(!errorBox){

        return;

    }


    errorBox.textContent =
        message;


    errorBox.classList.add(
        "show"
    );

}


function clearError(){

    if(!errorBox){

        return;

    }


    errorBox.textContent =
        "";


    errorBox.classList.remove(
        "show"
    );

}


/* =========================================================
   NUMBER HELPERS
========================================================= */

function number(
    value
){

    const result =
        Number(
            value ?? 0
        );


    return Number.isFinite(
        result
    )
        ? result
        : 0;

}


function percent(
    value
){

    return (
        number(
            value
        )
        .toFixed(1)
        +
        "%"
    );

}


function escapeHtml(
    value
){

    return String(
        value ?? ""
    )
    .replace(
        /&/g,
        "&amp;"
    )
    .replace(
        /</g,
        "&lt;"
    )
    .replace(
        />/g,
        "&gt;"
    )
    .replace(
        /"/g,
        "&quot;"
    )
    .replace(
        /'/g,
        "&#039;"
    );

}


/* =========================================================
   API REQUEST
========================================================= */

async function request(
    action
){

    const start =
        startInput.value;


    const end =
        endInput.value;


    const url =
        API_URL
        +
        "?action="
        +
        encodeURIComponent(
            action
        )
        +
        "&start="
        +
        encodeURIComponent(
            start
        )
        +
        "&end="
        +
        encodeURIComponent(
            end
        );


    console.log(
        "[ADMIN WORKFORCE] REQUEST:",
        action,
        url
    );


    const response =
        await fetch(
            url,
            {
                method: "GET",
                credentials: "same-origin",
                headers: {
                    "Accept":
                        "application/json"
                },
                cache: "no-store"
            }
        );


    const raw =
        await response.text();


    console.log(
        "[ADMIN WORKFORCE] RAW RESPONSE:",
        action,
        raw
    );


    if(
        !response.ok
    ){

        throw new Error(
            `HTTP ${response.status}: ${raw}`
        );

    }


    let result;


    try{

        result =
            JSON.parse(
                raw
            );

    }

    catch(error){

        throw new Error(
            "The Admin Workforce API did not return valid JSON. " +
            "Check the PHP API for warnings/errors."
        );

    }


    if(
        result.success === false
    ){

        throw new Error(
            result.message ||
            result.error ||
            "Workforce API returned an error."
        );

    }


    return result;

}


/* =========================================================
   DESTROY CHART
========================================================= */

function destroyChart(
    name
){

    if(
        adminCharts[name]
    ){

        try{

            adminCharts[name].destroy();

        }

        catch(error){

            console.warn(
                "[ADMIN WORKFORCE] Chart destroy error:",
                error
            );

        }


        delete adminCharts[name];

    }

}


/* =========================================================
   LOAD ALL DATA
========================================================= */

async function loadAdminWorkforce(){

    clearError();


    updatePeriodLabel();


    if(
        !startInput.value ||
        !endInput.value
    ){

        showError(
            "Please select a valid start and end date."
        );

        return;

    }


    if(
        startInput.value >
        endInput.value
    ){

        showError(
            "Start date cannot be later than end date."
        );

        return;

    }


    setLoading(
        true
    );


    try{

        const result =
            await request(
                "all"
            );

    workforceReportData = result;


    console.log(
        "[ADMIN WORKFORCE] DATABASE RESULT:",
        result
    );


        if(
            !result ||
            result.success !== true
        ){

            throw new Error(
                result?.message ||
                "Unable to load workforce data."
            );

        }


        adminWorkforceData =
            result;


        adminPerformanceRows =
            Array.isArray(
                result.performance
            )
                ? result.performance
                : [];


        adminBranchRows =
            Array.isArray(
                result.branch_performance
            )
                ? result.branch_performance
                : [];


        renderKPI(
            result.kpi || {}
        );


        renderBranches(
            adminBranchRows
        );


        renderPerformanceChart(
            adminPerformanceRows
        );


        renderAttendanceChart(
            result.attendance || []
        );


        renderRanking(
            adminPerformanceRows
        );


        renderPerformanceTable(
            adminPerformanceRows
        );


        renderAI(
            result.ai || {}
        );


        renderAwards(
            adminPerformanceRows
        );


        console.log(
            "[ADMIN WORKFORCE] LOADED SUCCESSFULLY"
        );

    }

    catch(error){

        console.error(
            "[ADMIN WORKFORCE] LOAD FAILED:",
            error
        );


        showError(
            error.message
        );

    }

    finally{

        setLoading(
            false
        );

    }

}


/* =========================================================
   LOADING BUTTON
========================================================= */

function setLoading(
    loading
){

    if(
        refreshButton
    ){

        refreshButton.disabled =
            loading;


        refreshButton.innerHTML =

            loading

                ?

                `
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    Loading...
                `

                :

                `
                    <i class="fa-solid fa-rotate"></i>
                    Refresh
                `;

    }


    if(
        applyButton
    ){

        applyButton.disabled =
            loading;

    }

}


/* =========================================================
   KPI
========================================================= */

function renderKPI(
    kpi
){

    const totalEmployees =
        document.getElementById(
            "workforceEmployees"
        );


    const attendance =
        document.getElementById(
            "workforceAttendance"
        );


    const performance =
        document.getElementById(
            "workforcePerformance"
        );


    const awards =
        document.getElementById(
            "workforceAwardsList"
        );


    if(
        totalEmployees
    ){

        totalEmployees.textContent =
            number(
                kpi.totalEmployees
            ).toLocaleString();

    }


    if(
        attendance
    ){

        attendance.textContent =
            percent(
                kpi.attendanceRate
            );

    }


    if(
        performance
    ){

        performance.textContent =
            percent(
                kpi.averagePerformance
            );

    }


    if(
        awards
    ){

        awards.textContent =
            number(
                kpi.totalAwards
            ).toLocaleString();

    }

}


/* =========================================================
   BRANCH DROPDOWN
========================================================= */

function renderBranches(
    rows
){

    if(
        !branchSelect
    ){

        return;

    }


    const current =
        branchSelect.value;


    branchSelect.innerHTML = `

        <option value="all">

            All Branches

        </option>

    `;


    rows.forEach(
        function(branch){

            const option =
                document.createElement(
                    "option"
                );


            option.value =
                branch.branch_id;


            option.textContent =
                branch.branch_name ||
                "Branch";


            branchSelect.appendChild(
                option
            );

        }
    );


    if(
        current &&
        (
            current === "all" ||
            Array.from(
                branchSelect.options
            )
            .some(
                option =>
                    option.value ===
                    current
            )
        )
    ){

        branchSelect.value =
            current;

    }

}


/* =========================================================
   GET FILTERED PERFORMANCE
========================================================= */

function getFilteredPerformance(){

    const branch =
        branchSelect
            ? branchSelect.value
            : "all";


    if(
        branch === "all"
    ){

        return [
            ...adminPerformanceRows
        ];

    }


    return adminPerformanceRows.filter(
        function(row){

            return String(
                row.branch_id
            ) === String(
                branch
            );

        }
    );

}


/* =========================================================
   PERFORMANCE CHART
========================================================= */

function renderPerformanceChart(
    rows
){

    destroyChart(
        "performance"
    );


    const canvas =
        document.getElementById(
            "performanceChart"
        );


    if(
        !canvas
    ){

        return;

    }


    const filtered =
        getFilteredPerformance();


    const topRows =
        filtered
            .slice()
            .sort(
                function(a,b){

                    return (
                        number(
                            b.performance_score
                        )
                        -
                        number(
                            a.performance_score
                        )
                    );

                }
            )
            .slice(
                0,
                10
            );


    const theme =
        getTheme();


    adminCharts.performance =

        new Chart(
            canvas,
            {

                type: "bar",

                data: {

                    labels:

                        topRows.map(
                            function(row){

                                return (
                                    row.employee_name ||
                                    "Employee"
                                );

                            }
                        ),

                    datasets: [

                        {

                            label:
                                "Performance Score",

                            data:

                                topRows.map(
                                    function(row){

                                        return number(
                                            row.performance_score
                                        );

                                    }
                                ),

                            backgroundColor:
                                rgba(
                                    theme.primary,
                                    0.18
                                ),

                            borderColor:
                                theme.primary,

                            borderWidth:
                                2,

                            borderRadius:
                                6

                        }

                    ]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {

                            display: false,

                            labels: {

                                color:
                                    theme.text

                            }

                        },

                        tooltip: {

                            backgroundColor:
                                theme.text,

                            titleColor:
                                "#ffffff",

                            bodyColor:
                                "#ffffff"

                        }

                    },

                    scales: {

                        x: {

                            ticks: {

                                color:
                                    theme.secondary,

                                maxRotation:
                                    45,

                                minRotation:
                                    0

                            },

                            grid: {

                                display:
                                    false

                            },

                            border: {

                                color:
                                    theme.border

                            }

                        },

                        y: {

                            beginAtZero:
                                true,

                            max:
                                100,

                            ticks: {

                                color:
                                    theme.secondary

                            },

                            grid: {

                                color:
                                    theme.border

                            },

                            border: {

                                color:
                                    theme.border

                            }

                        }

                    }

                }

            }

        );

}


/* =========================================================
   ATTENDANCE CHART
========================================================= */

function renderAttendanceChart(
    rows
){

    destroyChart(
        "attendance"
    );


    const canvas =
        document.getElementById(
            "attendanceChart"
        );


    if(
        !canvas
    ){

        return;

    }


    const theme =
        getTheme();


    const filteredBranch =
        branchSelect
            ? branchSelect.value
            : "all";


    /*
     * Attendance API is already aggregated by date.
     * For All Branches we use it directly.
     *
     * When a branch is selected, we keep the same API
     * aggregate because the current PHP endpoint does not
     * receive a branch parameter.
     */

    const attendanceRows =
        Array.isArray(
            rows
        )
            ? rows
            : [];


    adminCharts.attendance =

        new Chart(
            canvas,
            {

                type: "line",

                data: {

                    labels:

                        attendanceRows.map(
                            function(row){

                                return (
                                    row.date ||
                                    row.attendance_date ||
                                    ""
                                );

                            }
                        ),

                    datasets: [

                        {

                            label:
                                "Attendance Rate",

                            data:

                                attendanceRows.map(
                                    function(row){

                                        return number(
                                            row.attendance_rate ??
                                            row.attendanceRate
                                        );

                                    }
                                ),

                            borderColor:
                                theme.primary,

                            backgroundColor:
                                rgba(
                                    theme.primary,
                                    0.12
                                ),

                            borderWidth:
                                2,

                            pointRadius:
                                3,

                            pointBackgroundColor:
                                theme.primary,

                            pointBorderColor:
                                theme.primary,

                            fill:
                                true,

                            tension:
                                0.35

                        }

                    ]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    interaction: {

                        mode:
                            "index",

                        intersect:
                            false

                    },

                    plugins: {

                        legend: {

                            labels: {

                                color:
                                    theme.text

                            }

                        },

                        tooltip: {

                            backgroundColor:
                                theme.text,

                            titleColor:
                                "#ffffff",

                            bodyColor:
                                "#ffffff",

                            callbacks: {

                                label:
                                    function(context){

                                        return (
                                            " Attendance Rate: "
                                            +
                                            number(
                                                context.raw
                                            ).toFixed(1)
                                            +
                                            "%"
                                        );

                                    }

                            }

                        }

                    },

                    scales: {

                        x: {

                            ticks: {

                                color:
                                    theme.secondary

                            },

                            grid: {

                                display:
                                    false

                            },

                            border: {

                                color:
                                    theme.border

                            }

                        },

                        y: {

                            beginAtZero:
                                true,

                            max:
                                100,

                            ticks: {

                                color:
                                    theme.secondary,

                                callback:
                                    function(value){

                                        return (
                                            value +
                                            "%"
                                        );

                                    }

                            },

                            grid: {

                                color:
                                    theme.border

                            },

                            border: {

                                color:
                                    theme.border

                            }

                        }

                    }

                }

            }

        );

}


/* =========================================================
   TOP RANKING
========================================================= */

function renderRanking(
    rows
){

    const container =
        document.getElementById(
            "workforceRanking"
        );


    if(
        !container
    ){

        return;

    }


    const filtered =
        getFilteredPerformance();


    const ranking =
        filtered
            .slice()
            .sort(
                function(a,b){

                    return (
                        number(
                            b.performance_score
                        )
                        -
                        number(
                            a.performance_score
                        )
                    );

                }
            )
            .slice(
                0,
                10
            );


    if(
        !ranking.length
    ){

        container.innerHTML = `

            <div class="admin-workforce-empty">

                No performance data available.

            </div>

        `;

        return;

    }


    container.innerHTML = "";


    ranking.forEach(
        function(row,index){

            const item =
                document.createElement(
                    "div"
                );


            item.className =
                "admin-ranking-item";


            item.innerHTML = `

                <div
                    class="admin-ranking-number"
                >

                    ${index + 1}

                </div>


                <div
                    class="admin-ranking-info"
                >

                    <div
                        class="admin-ranking-name"
                    >

                        ${escapeHtml(
                            row.employee_name
                        )}

                    </div>


                    <div
                        class="admin-ranking-meta"
                    >

                        ${escapeHtml(
                            row.position_name ||
                            "No position"
                        )}

                        &nbsp; • &nbsp;

                        ${escapeHtml(
                            row.branch_name ||
                            "No branch"
                        )}

                    </div>

                </div>


                <div
                    class="admin-ranking-score"
                >

                    ${percent(
                        row.performance_score
                    )}

                </div>

            `;


            container.appendChild(
                item
            );

        }
    );

}


/* =========================================================
   PERFORMANCE TABLE
========================================================= */

function renderPerformanceTable(
    rows
){

    const tbody =
        document.getElementById(
            "workforcePerformanceBody"
        );


    if(
        !tbody
    ){

        return;

    }


    const filtered =
        getFilteredPerformance();


    if(
        !filtered.length
    ){

        tbody.innerHTML = `

            <tr>

                <td
                    colspan="4"
                    class="admin-workforce-empty"
                >

                    No performance data available.

                </td>

            </tr>

        `;

        return;

    }


    tbody.innerHTML = "";


    filtered.forEach(
        function(row){

            const tr =
                document.createElement(
                    "tr"
                );


            tr.innerHTML = `

                <td>

                    <strong>

                        ${escapeHtml(
                            row.employee_name
                        )}

                    </strong>

                    <br>

                    <small>

                        ${escapeHtml(
                            row.position_name ||
                            "No position"
                        )}

                    </small>

                </td>


                <td>

                    <span
                        class="admin-performance-badge"
                    >

                        ${percent(
                            row.attendance_rate
                        )}

                    </span>

                </td>


                <td>

                    ${percent(
                        row.working_hours_score
                    )}

                </td>


                <td>

                    <strong>

                        ${percent(
                            row.performance_score
                        )}

                    </strong>

                </td>

            `;


            tbody.appendChild(
                tr
            );

        }
    );

}


/* =========================================================
   AI INSIGHTS
========================================================= */

function renderAI(
    ai
){

    const container =
        document.getElementById(
            "workforceInsights"
        );


    if(
        !container
    ){

        return;

    }


    const insights =
        ai.insights || {};


    const cards = [

        {

            title:
                "Performance",

            value:
                insights.performance

        },

        {

            title:
                "Attendance",

            value:
                insights.attendance

        },

        {

            title:
                "Punctuality",

            value:
                insights.punctuality

        },

        {

            title:
                "Schedule Adherence",

            value:
                insights.schedule_adherence

        },

        {

            title:
                "Recognition",

            value:
                insights.awards

        }

    ];


    const available =
        cards.filter(
            function(card){

                return (
                    card.value !==
                    undefined &&
                    card.value !==
                    null &&
                    String(
                        card.value
                    ).trim() !== ""
                );

            }
        );


    if(
        !available.length
    ){

        container.innerHTML = `

            <div class="admin-workforce-empty">

                No AI workforce insights available.

            </div>

        `;

        return;

    }


    container.innerHTML = "";


    available.forEach(
        function(card){

            const div =
                document.createElement(
                    "div"
                );


            div.className =
                "admin-ai-card";


            div.innerHTML = `

                <div
                    class="admin-ai-title"
                >

                    ${escapeHtml(
                        card.title
                    )}

                </div>


                <div
                    class="admin-ai-text"
                >

                    ${escapeHtml(
                        card.value
                    )}

                </div>

            `;


            container.appendChild(
                div
            );

        }
    );

}


/* =========================================================
   AWARDS
========================================================= */

function renderAwards(
    rows
){

    const container =
        document.getElementById(
            "workforceAwards"
        );


    if(
        !container
    ){

        return;

    }


    const filtered =
        getFilteredPerformance();


    const awards = [];


    filtered.forEach(
        function(row){

            if(
                !Array.isArray(
                    row.awards
                )
            ){

                return;

            }


            row.awards.forEach(
                function(award){

                    awards.push({

                        employee:
                            row.employee_name,

                        performance:
                            row.performance_score,

                        award:
                            award.name,

                        basis:
                            award.basis

                    });

                }
            );

        }
    );


    if(
        !awards.length
    ){

        container.innerHTML = `

            <div class="admin-workforce-empty">

                No recognition records available
                for the selected period.

            </div>

        `;

        return;

    }


    container.innerHTML = "";


    awards.forEach(
        function(item){

            const card =
                document.createElement(
                    "div"
                );


            card.className =
                "admin-award-card";


            card.innerHTML = `

                <div
                    class="admin-award-name"
                >

                    ${escapeHtml(
                        item.employee
                    )}

                </div>


                <div
                    class="admin-award-title"
                >

                    ${escapeHtml(
                        item.award
                    )}

                </div>


                <div
                    class="admin-award-basis"
                >

                    ${escapeHtml(
                        item.basis
                    )}

                    <br>

                    Performance:
                    ${percent(
                        item.performance
                    )}

                </div>

            `;


            container.appendChild(
                card
            );

        }
    );

}


/* =========================================================
   BRANCH FILTER
========================================================= */

function applyBranchFilter(){

    if(
        !adminWorkforceData
    ){

        return;

    }


    renderPerformanceChart(
        adminPerformanceRows
    );


    renderRanking(
        adminPerformanceRows
    );


    renderPerformanceTable(
        adminPerformanceRows
    );


    renderAwards(
        adminPerformanceRows
    );

}


/* =========================================================
   EVENTS
========================================================= */

if(
    applyButton
){

    applyButton.addEventListener(
        "click",
        function(){

            loadAdminWorkforce();

        }
    );

}


if(
    refreshButton
){

    refreshButton.addEventListener(
        "click",
        function(){

            loadAdminWorkforce();

        }
    );

}


if(
    branchSelect
){

    branchSelect.addEventListener(
        "change",
        function(){

            applyBranchFilter();

        }
    );

}


if(
    startInput
){

    startInput.addEventListener(
        "change",
        updatePeriodLabel
    );

}


if(
    endInput
){

    endInput.addEventListener(
        "change",
        updatePeriodLabel
    );

}

/* =========================================================
   COMPATIBILITY GLOBALS
========================================================= */

window.loadWorkforce =
    loadAdminWorkforce;


window.loadAdminWorkforce =
    loadAdminWorkforce;


/*
 * Used by workforce-week-navigation.js
 * when Previous / Next Month is clicked.
 */

window.loadWorkforceByPeriod =
    loadAdminWorkforce;

/* =========================================================
   INITIAL LOAD
========================================================= */

setDefaultDates();


loadAdminWorkforce();


})();

/* =====================================================
   WORKFORCE REPORT GENERATOR
===================================================== */


let workforceReportData = {};



function generateWorkforceReport(){


    const content =
        document.getElementById(
            "workforceReportContent"
        );


    if(!content){

        console.error(
            "Report container missing"
        );

        return;

    }



    let html = "";



    const data =
        workforceReportData || {};



    /* ===============================
       REPORT PERIOD
    =============================== */


    const period =
        document.getElementById(
            "workforceReportPeriod"
        );


    if(period){

        period.textContent =
            `${data.start ?? ''} to ${data.end ?? ''}`;

    }




    /* ===============================
       KPI SUMMARY
    =============================== */


    html += `


    <h3>KPI Summary</h3>


    <table class="workforce-report-table">


    <tr>
        <th>Metric</th>
        <th>Value</th>
    </tr>


    <tr>
        <td>Total Employees</td>
        <td>${data.kpi?.totalEmployees ?? 0}</td>
    </tr>


    <tr>
        <td>Attendance Rate</td>
        <td>${data.kpi?.attendanceRate ?? 0}%</td>
    </tr>


    <tr>
        <td>Average Performance</td>
        <td>${data.kpi?.averagePerformance ?? 0}%</td>
    </tr>


    <tr>
        <td>Schedule Adherence</td>
        <td>${data.kpi?.averageScheduleAdherence ?? 0}%</td>
    </tr>


    <tr>
        <td>Total Overtime</td>
        <td>${data.kpi?.overtime ?? 0} hrs</td>
    </tr>


    <tr>
        <td>Total Awards</td>
        <td>${data.kpi?.totalAwards ?? 0}</td>
    </tr>


    </table>

    `;




    /* ===============================
       ATTENDANCE TABLE
    =============================== */


    html += `


    <h3>Attendance Analytics</h3>


    <table class="workforce-report-table">


    <tr>

        <th>Date</th>
        <th>Scheduled</th>
        <th>Present</th>
        <th>Late</th>
        <th>Attendance Rate</th>

    </tr>


    `;



    if(
        Array.isArray(data.attendance)
    ){


        data.attendance.forEach(row=>{


            html += `


            <tr>

            <td>${row.date}</td>

            <td>${row.scheduled}</td>

            <td>${row.present}</td>

            <td>${row.late}</td>

            <td>${row.attendance_rate}%</td>


            </tr>


            `;


        });


    }


    html += `</table>`;





    /* ===============================
       BRANCH PERFORMANCE
    =============================== */


    html += `


    <h3>Branch Performance Analytics</h3>


    <table class="workforce-report-table">


    <tr>

    <th>Branch</th>
    <th>Employees</th>
    <th>Attendance</th>
    <th>Performance</th>
    <th>OT Hours</th>
    <th>Awards</th>


    </tr>


    `;



    if(
        Array.isArray(
            data.branch_performance
        )
    ){


        data.branch_performance.forEach(branch=>{


            html += `


            <tr>

            <td>${branch.branch_name}</td>

            <td>${branch.employees}</td>

            <td>${branch.attendance_rate}%</td>

            <td>${branch.performance_score}%</td>

            <td>${branch.ot_hours}</td>

            <td>${branch.total_awards}</td>


            </tr>


            `;


        });


    }



    html += `</table>`;






    /* ===============================
       EMPLOYEE PERFORMANCE
    =============================== */


    html += `


    <h3>Employee Performance Analytics</h3>


    <table class="workforce-report-table">


    <tr>

    <th>Employee</th>
    <th>Branch</th>
    <th>Attendance</th>
    <th>Punctuality</th>
    <th>Performance</th>


    </tr>


    `;



    if(
        Array.isArray(
            data.performance
        )
    ){


        data.performance.forEach(emp=>{


            html += `


            <tr>


            <td>${emp.employee_name}</td>


            <td>${emp.branch_name}</td>


            <td>${emp.attendance_rate}%</td>


            <td>${emp.punctuality_rate}%</td>


            <td>${emp.performance_score}%</td>


            </tr>


            `;


        });


    }



    html += `</table>`;





    /* ===============================
       PERFORMANCE DISTRIBUTION
       GENERATED FROM PERFORMANCE ARRAY
    =============================== */


    let distribution = {


        "Excellent (90-100)":0,

        "Good (75-89)":0,

        "Average (50-74)":0,

        "Needs Improvement (<50)":0


    };



    if(
        Array.isArray(data.performance)
    ){


        data.performance.forEach(emp=>{


            let score =
                Number(
                    emp.performance_score || 0
                );



            if(score >= 90){

                distribution["Excellent (90-100)"]++;

            }

            else if(score >=75){

                distribution["Good (75-89)"]++;

            }

            else if(score >=50){

                distribution["Average (50-74)"]++;

            }

            else{

                distribution["Needs Improvement (<50)"]++;

            }


        });


    }





    html += `


    <h3>Performance Distribution</h3>


    <table class="workforce-report-table">


    <tr>

    <th>Category</th>
    <th>Count</th>

    </tr>


    `;



    Object.entries(distribution)
    .forEach(([category,count])=>{


        html += `


        <tr>

        <td>${category}</td>

        <td>${count}</td>


        </tr>


        `;


    });



    html += `</table>`;





    /* ===============================
       AWARDS
    =============================== */


    html += `


    <h3>Employee Recognition</h3>


    <table class="workforce-report-table">


    <tr>

    <th>Employee</th>
    <th>Award</th>
    <th>Basis</th>


    </tr>


    `;



    if(
        Array.isArray(data.performance)
    ){


        data.performance.forEach(emp=>{


            if(
                Array.isArray(emp.awards)
            ){


                emp.awards.forEach(award=>{


                    html += `


                    <tr>

                    <td>${emp.employee_name}</td>

                    <td>${award.name}</td>

                    <td>${award.basis}</td>


                    </tr>


                    `;


                });


            }


        });


    }



    html += `</table>`;





    content.innerHTML =
        html;


}






/* =====================================================
   PRINT
===================================================== */


document
.getElementById(
    "workforcePrintBtn"
)
?.addEventListener(
"click",
()=>{


    generateWorkforceReport();


    setTimeout(()=>{


        window.print();


    },300);


});






/* =====================================================
   EXPORT CSV
===================================================== */


document
.getElementById(
    "workforceExportBtn"
)
?.addEventListener(
"click",
()=>{


    exportWorkforceExcel();


});


function exportWorkforceExcel(){


    const start =
    document.getElementById(
        "workforceStartDate"
    ).value;


    const end =
    document.getElementById(
        "workforceEndDate"
    ).value;



    window.open(

        "../api/admin/workforce_export.php?start="
        +
        start
        +
        "&end="
        +
        end,

        "_blank"

    );

}



document
.getElementById(
"workforceExportBtn"
)
.addEventListener(
"click",
exportWorkforceExcel
);
</script>

<script src="../assets/js/shared.js"></script>
<script src="../assets/js/shared/workforce-week-navigation.js"></script>
<!-- =====================================
     WORKFORCE PRINT REPORT CONTAINER
===================================== -->

<div id="workforceReportPrint">

    <div class="workforce-report-title">

        <h2>
            RAM-YUM-WMS Workforce Report
        </h2>

        <p id="workforceReportPeriod"></p>

    </div>


    <div id="workforceReportContent">

    </div>


</div>
</body>

</html>