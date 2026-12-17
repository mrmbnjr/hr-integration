/* =========================================================
   RAM-YUM-WMS DASHBOARD
========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const dashboard =
        document.querySelector(".shared-dashboard");

    if (!dashboard) {
        return;
    }


    const role =
        dashboard.dataset.role || "";


    if (role === "admin") {

        loadAdminDashboard();

    } else if (role === "manager") {

        loadManagerDashboard();

    }

});


/* =========================================================
   API
========================================================= */

const adminAPI =
    "../api/admin/dashboard.php";

const managerAPI =
    "../api/manager/dashboard.php";


/* =========================================================
   CHART STORAGE
========================================================= */

let adminBranchChart = null;

let adminPositionChart = null;

let adminAttendanceTrendChart = null;

let adminAttendanceStatusChart = null;

let adminHoursTrendChart = null;

let adminOTBranchChart = null;

let adminLeaveChart = null;

let adminOBChart = null;


/* =========================================================
   NUMBER ANIMATION
========================================================= */

function animateNumber(
    element,
    target,
    decimals = 0
) {

    if (!element) {
        return;
    }


    target = Number(target) || 0;


    const duration = 800;

    const startTime = performance.now();


    function update(currentTime) {

        const progress =
            Math.min(
                (currentTime - startTime) / duration,
                1
            );


        const value =
            target * progress;


        if (decimals > 0) {

            element.textContent =
                value.toFixed(decimals);

        } else {

            element.textContent =
                Math.floor(value);

        }


        if (progress < 1) {

            requestAnimationFrame(update);

        }

    }


    requestAnimationFrame(update);

}


/* =========================================================
   ADMIN DASHBOARD
========================================================= */

function loadAdminDashboard() {

    loadAdminSummary();

    loadAdminBranchHeadcount();

    loadAdminPositionDistribution();

    loadAdminAttendanceTrend();

    loadAdminAttendanceStatus();

    loadAdminHoursTrend();

    loadAdminOTByBranch();

    loadAdminLeave();

    loadAdminOB();

    loadAdminEmployees();

    loadAdminAlerts();

}


/* =========================================================
   FETCH HELPER
========================================================= */

async function dashboardFetch(
    action
) {

    const response =
        await fetch(
            adminAPI +
            "?action=" +
            encodeURIComponent(action),
            {
                cache: "no-store"
            }
        );


    if (!response.ok) {

        throw new Error(
            "HTTP " + response.status
        );

    }


    const data =
        await response.json();


    if (!data.success) {

        throw new Error(
            data.message ||
            "Dashboard request failed."
        );

    }


    return data.data;

}


/* =========================================================
   SUMMARY
========================================================= */

async function loadAdminSummary() {

    try {

        const data =
            await dashboardFetch("summary");


        animateNumber(
            document.getElementById(
                "adminTotalEmployees"
            ),
            data.employees
        );


        animateNumber(
            document.getElementById(
                "adminPresentToday"
            ),
            data.attendance?.present
        );


        const attendanceRate =
            Number(
                data.attendance?.rate || 0
            );


        const rateElement =
            document.getElementById(
                "adminAttendanceRate"
            );


        if (rateElement) {

            rateElement.textContent =
                attendanceRate.toFixed(1) + "%";

        }


        animateNumber(
            document.getElementById(
                "adminLateToday"
            ),
            data.attendance?.late
        );


        animateNumber(
            document.getElementById(
                "adminOTHours"
            ),
            data.attendance?.ot_hours,
            2
        );


        animateNumber(
            document.getElementById(
                "adminPendingLeave"
            ),
            data.leave?.pending
        );


        animateNumber(
            document.getElementById(
                "adminScheduledToday"
            ),
            data.schedule?.today
        );


        animateNumber(
            document.getElementById(
                "adminAttendanceRecordsToday"
            ),
            data.attendance?.records
        );


        animateNumber(
            document.getElementById(
                "adminScheduleGaps"
            ),
            data.schedule?.gaps
        );


        animateNumber(
            document.getElementById(
                "adminLeaveToday"
            ),
            data.leave?.today
        );


        const updated =
            document.getElementById(
                "dashboardLastUpdated"
            );


        if (updated) {

            updated.textContent =
                "Updated " +
                new Date().toLocaleTimeString(
                    [],
                    {
                        hour: "2-digit",
                        minute: "2-digit"
                    }
                );

        }


    } catch (error) {

        console.error(
            "Admin Summary Error:",
            error
        );

    }

}


/* =========================================================
   BRANCH HEADCOUNT
========================================================= */

async function loadAdminBranchHeadcount() {

    const canvas =
        document.getElementById(
            "adminBranchHeadcountChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await dashboardFetch("branch");


        const labels =
            data.map(
                row => row.branch_name
            );


        const values =
            data.map(
                row => Number(row.total)
            );


        if (adminBranchChart) {

            adminBranchChart.destroy();

        }


        adminBranchChart =
            new Chart(
                canvas,
                {

                    type: "bar",

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                label:
                                    "Active Employees",

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                display: false

                            }

                        },

                        scales: {

                            y: {

                                beginAtZero: true,

                                ticks: {

                                    precision: 0

                                }

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Branch Chart Error:",
            error
        );

    }

}


/* =========================================================
   POSITION DISTRIBUTION
========================================================= */

async function loadAdminPositionDistribution() {

    const canvas =
        document.getElementById(
            "adminPositionChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await dashboardFetch("position");


        const labels =
            data.map(
                row => row.position_name
            );


        const values =
            data.map(
                row => Number(row.total)
            );


        if (adminPositionChart) {

            adminPositionChart.destroy();

        }


        adminPositionChart =
            new Chart(
                canvas,
                {

                    type: "doughnut",

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Position Chart Error:",
            error
        );

    }

}


/* =========================================================
   ATTENDANCE TREND
========================================================= */

async function loadAdminAttendanceTrend() {

    const canvas =
        document.getElementById(
            "adminAttendanceTrendChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await dashboardFetch(
                "attendance_trend"
            );


        const labels =
            data.map(
                row => formatChartDate(
                    row.attendance_date
                )
            );


        const present =
            data.map(
                row => Number(row.present)
            );


        const late =
            data.map(
                row => Number(row.late)
            );


        const absent =
            data.map(
                row => Number(row.absent)
            );


        if (adminAttendanceTrendChart) {

            adminAttendanceTrendChart.destroy();

        }


        adminAttendanceTrendChart =
            new Chart(
                canvas,
                {

                    type: "line",

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                label: "Present",

                                data: present,

                                tension: 0.35,

                                fill: false

                            },

                            {

                                label: "Late",

                                data: late,

                                tension: 0.35,

                                fill: false

                            },

                            {

                                label: "Absent",

                                data: absent,

                                tension: 0.35,

                                fill: false

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        interaction: {

                            intersect: false,

                            mode: "index"

                        },

                        scales: {

                            y: {

                                beginAtZero: true,

                                ticks: {

                                    precision: 0

                                }

                            }

                        },

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Attendance Trend Error:",
            error
        );

    }

}


/* =========================================================
   ATTENDANCE STATUS
========================================================= */

async function loadAdminAttendanceStatus() {

    const canvas =
        document.getElementById(
            "adminAttendanceStatusChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await dashboardFetch(
                "attendance_status"
            );


        const labels = [

            "Present",

            "Late",

            "Absent",

            "Leave"

        ];


        const values = [

            Number(data.present || 0),

            Number(data.late || 0),

            Number(data.absent || 0),

            Number(data.leave || 0)

        ];


        if (adminAttendanceStatusChart) {

            adminAttendanceStatusChart.destroy();

        }


        adminAttendanceStatusChart =
            new Chart(
                canvas,
                {

                    type: "doughnut",

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Attendance Status Error:",
            error
        );

    }

}


/* =========================================================
   HOURS TREND
========================================================= */

async function loadAdminHoursTrend() {

    const canvas =
        document.getElementById(
            "adminHoursTrendChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await dashboardFetch(
                "hours_trend"
            );


        const labels =
            data.map(
                row => formatChartDate(
                    row.attendance_date
                )
            );


        const hours =
            data.map(
                row => Number(
                    row.total_hours
                )
            );


        const overtime =
            data.map(
                row => Number(
                    row.ot_hours
                )
            );


        if (adminHoursTrendChart) {

            adminHoursTrendChart.destroy();

        }


        adminHoursTrendChart =
            new Chart(
                canvas,
                {

                    type: "line",

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                label:
                                    "Rendered Hours",

                                data: hours,

                                tension: 0.35

                            },

                            {

                                label:
                                    "OT Hours",

                                data: overtime,

                                tension: 0.35

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        scales: {

                            y: {

                                beginAtZero: true

                            }

                        },

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Hours Trend Error:",
            error
        );

    }

}


/* =========================================================
   OT BY BRANCH
========================================================= */

async function loadAdminOTByBranch() {

    const canvas =
        document.getElementById(
            "adminOTBranchChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await dashboardFetch(
                "ot_branch"
            );


        const labels =
            data.map(
                row => row.branch_name
            );


        const values =
            data.map(
                row => Number(
                    row.ot_hours
                )
            );


        if (adminOTBranchChart) {

            adminOTBranchChart.destroy();

        }


        adminOTBranchChart =
            new Chart(
                canvas,
                {

                    type: "bar",

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                label:
                                    "OT Hours",

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                display: false

                            }

                        },

                        scales: {

                            y: {

                                beginAtZero: true

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "OT Branch Error:",
            error
        );

    }

}


/* =========================================================
   LEAVE
========================================================= */

async function loadAdminLeave() {

    const canvas =
        document.getElementById(
            "adminLeaveChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await dashboardFetch("leave");


        const labels =
            data.map(
                row => row.status
            );


        const values =
            data.map(
                row => Number(row.total)
            );


        if (adminLeaveChart) {

            adminLeaveChart.destroy();

        }


        adminLeaveChart =
            new Chart(
                canvas,
                {

                    type: "doughnut",

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Leave Chart Error:",
            error
        );

    }

}


/* =========================================================
   OB
========================================================= */

async function loadAdminOB() {

    const canvas =
        document.getElementById(
            "adminOBChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await dashboardFetch("ob");


        const labels =
            data.map(
                row => row.reason
            );


        const values =
            data.map(
                row => Number(row.total)
            );


        if (adminOBChart) {

            adminOBChart.destroy();

        }


        adminOBChart =
            new Chart(
                canvas,
                {

                    type: "bar",

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                label:
                                    "OB Records",

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        indexAxis: "y",

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                display: false

                            }

                        },

                        scales: {

                            x: {

                                beginAtZero: true

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "OB Chart Error:",
            error
        );

    }

}


/* =========================================================
   EMPLOYEE TABLE
========================================================= */

async function loadAdminEmployees() {

    const body =
        document.getElementById(
            "adminEmployeeTableBody"
        );


    if (!body) {
        return;
    }


    try {

        const data =
            await dashboardFetch(
                "employees"
            );


        body.innerHTML = "";


        if (!data.length) {

            body.innerHTML = `

                <tr>

                    <td
                        colspan="6"
                        class="dashboard-table-empty"
                    >
                        No active employees found.
                    </td>

                </tr>

            `;

            return;

        }


        data.forEach(employee => {

            const row =
                document.createElement("tr");


            const attendanceClass =
                getAttendanceClass(
                    employee.attendance_status
                );


            row.innerHTML = `

                <td>

                    <div class="dashboard-employee">

                        <strong>
                            ${escapeHTML(
                                employee.employee_name
                            )}
                        </strong>

                        <small>
                            ${escapeHTML(
                                employee.employee_id
                            )}
                        </small>

                    </div>

                </td>


                <td>

                    ${escapeHTML(
                        employee.branch_name
                    )}

                </td>


                <td>

                    ${escapeHTML(
                        employee.position_name
                    )}

                </td>


                <td>

                    <span class="dashboard-status-badge active">

                        ${escapeHTML(
                            employee.status
                        )}

                    </span>

                </td>


                <td>

                    <span class="dashboard-status-badge ${attendanceClass}">

                        ${escapeHTML(
                            employee.attendance_status
                        )}

                    </span>

                </td>


                <td>

                    ${Number(
                        employee.ot_hours || 0
                    ).toFixed(2)}

                </td>

            `;


            body.appendChild(row);

        });


    } catch (error) {

        console.error(
            "Employee Table Error:",
            error
        );


        body.innerHTML = `

            <tr>

                <td
                    colspan="6"
                    class="dashboard-table-empty"
                >
                    Unable to load workforce data.
                </td>

            </tr>

        `;

    }

}


/* =========================================================
   ALERTS
========================================================= */

async function loadAdminAlerts() {

    const container =
        document.getElementById(
            "adminDashboardAlerts"
        );


    if (!container) {
        return;
    }


    try {

        const data =
            await dashboardFetch(
                "alerts"
            );


        container.innerHTML = "";


        if (!data.length) {

            container.innerHTML = `

                <div class="dashboard-alert success">

                    <i class="fa-solid fa-circle-check"></i>

                    <div>

                        <strong>
                            No active workforce alerts
                        </strong>

                        <span>
                            No immediate dashboard exceptions
                            were detected.
                        </span>

                    </div>

                </div>

            `;

            return;

        }


        data.forEach(alert => {

            const item =
                document.createElement("div");


            item.className =
                "dashboard-alert " +
                (alert.type || "info");


            item.innerHTML = `

                <i class="fa-solid ${
                    escapeHTML(
                        alert.icon ||
                        "fa-circle-info"
                    )
                }"></i>

                <div>

                    <strong>
                        ${escapeHTML(
                            alert.title
                        )}
                    </strong>

                    <span>
                        ${escapeHTML(
                            alert.message
                        )}
                    </span>

                </div>

            `;


            container.appendChild(item);

        });


    } catch (error) {

        console.error(
            "Alert Error:",
            error
        );


        container.innerHTML = `

            <div class="dashboard-alert danger">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <div>

                    <strong>
                        Dashboard alert service unavailable
                    </strong>

                    <span>
                        Check the Admin Dashboard API.
                    </span>

                </div>

            </div>

        `;

    }

}


/* =========================================================
   DATE FORMATTER
========================================================= */

function formatChartDate(value) {

    if (!value) {
        return "";
    }


    const date =
        new Date(value + "T00:00:00");


    if (Number.isNaN(date.getTime())) {
        return value;
    }


    return date.toLocaleDateString(
        "en-US",
        {
            month: "short",
            day: "numeric"
        }
    );

}


/* =========================================================
   HTML ESCAPE
========================================================= */

function escapeHTML(value) {

    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}


/* =========================================================
   ATTENDANCE STATUS CLASS
========================================================= */

function getAttendanceClass(status) {

    switch (
        String(status || "").toLowerCase()
    ) {

        case "present":
            return "present";

        case "late":
            return "late";

        case "absent":
            return "absent";

        case "leave":
            return "leave";

        default:
            return "neutral";

    }

}


/* =========================================================
   MANAGER BRANCH DASHBOARD
========================================================= */

let managerPositionChart = null;
let managerStatusChart = null;
let managerAttendanceTrendChart = null;
let managerAttendanceStatusChart = null;
let managerHoursTrendChart = null;
let managerOTEmployeeChart = null;
let managerLeaveChart = null;
let managerOBChart = null;


/* =========================================================
   MANAGER DASHBOARD INIT
========================================================= */

function loadManagerDashboard() {

    loadManagerSummary();

    loadManagerPosition();

    loadManagerStatus();

    loadManagerAttendanceTrend();

    loadManagerAttendanceStatus();

    loadManagerHoursTrend();

    loadManagerOTEmployee();

    loadManagerLeave();

    loadManagerOB();

    loadManagerEmployees();

    loadManagerAlerts();

}


/* =========================================================
   MANAGER API FETCH
========================================================= */

async function managerDashboardFetch(action) {

    const response = await fetch(

        "../api/manager/dashboard.php?action=" +
        encodeURIComponent(action),

        {
            cache: "no-store"
        }

    );


    if (!response.ok) {

        throw new Error(
            "HTTP " + response.status
        );

    }


    const result =
        await response.json();


    if (!result.success) {

        throw new Error(
            result.message ||
            "Manager dashboard request failed."
        );

    }


    return result.data;

}


/* =========================================================
   SUMMARY
========================================================= */

async function loadManagerSummary() {

    try {

        const data =
            await managerDashboardFetch(
                "summary"
            );


        animateNumber(
            document.getElementById(
                "managerTotalEmployees"
            ),
            data.employees
        );


        animateNumber(
            document.getElementById(
                "managerPresentToday"
            ),
            data.attendance?.present
        );


        const rate =
            Number(
                data.attendance?.rate || 0
            );


        const rateElement =
            document.getElementById(
                "managerAttendanceRate"
            );


        if (rateElement) {

            rateElement.textContent =
                rate.toFixed(1) + "%";

        }


        animateNumber(
            document.getElementById(
                "managerLateToday"
            ),
            data.attendance?.late
        );


        animateNumber(
            document.getElementById(
                "managerOTHours"
            ),
            data.attendance?.ot_hours,
            2
        );


        animateNumber(
            document.getElementById(
                "managerPendingLeave"
            ),
            data.leave?.pending
        );


        animateNumber(
            document.getElementById(
                "managerScheduledToday"
            ),
            data.schedule?.today
        );


        animateNumber(
            document.getElementById(
                "managerAttendanceRecords"
            ),
            data.attendance?.records
        );


        animateNumber(
            document.getElementById(
                "managerScheduleGaps"
            ),
            data.schedule?.gaps
        );


        animateNumber(
            document.getElementById(
                "managerLeaveToday"
            ),
            data.leave?.today
        );


        const updated =
            document.getElementById(
                "managerDashboardUpdated"
            );


        if (updated) {

            updated.textContent =
                "Updated " +
                new Date().toLocaleTimeString(
                    [],
                    {
                        hour: "2-digit",
                        minute: "2-digit"
                    }
                );

        }


    } catch (error) {

        console.error(
            "Manager Summary Error:",
            error
        );

    }

}


/* =========================================================
   POSITION
========================================================= */

async function loadManagerPosition() {

    const canvas =
        document.getElementById(
            "managerPositionChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "position"
            );


        const labels =
            data.map(
                row => row.position_name
            );


        const values =
            data.map(
                row => Number(row.total)
            );


        if (managerPositionChart) {

            managerPositionChart.destroy();

        }


        managerPositionChart =
            new Chart(
                canvas,
                {

                    type: "doughnut",

                    data: {

                        labels,

                        datasets: [

                            {

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Manager Position Error:",
            error
        );

    }

}


/* =========================================================
   EMPLOYEE STATUS
========================================================= */

async function loadManagerStatus() {

    const canvas =
        document.getElementById(
            "managerStatusChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "status"
            );


        const labels =
            data.map(
                row => row.status
            );


        const values =
            data.map(
                row => Number(row.total)
            );


        if (managerStatusChart) {

            managerStatusChart.destroy();

        }


        managerStatusChart =
            new Chart(
                canvas,
                {

                    type: "doughnut",

                    data: {

                        labels,

                        datasets: [

                            {

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Manager Status Error:",
            error
        );

    }

}


/* =========================================================
   ATTENDANCE TREND
========================================================= */

async function loadManagerAttendanceTrend() {

    const canvas =
        document.getElementById(
            "managerAttendanceTrendChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "attendance_trend"
            );


        const labels =
            data.map(
                row =>
                    formatChartDate(
                        row.attendance_date
                    )
            );


        const present =
            data.map(
                row =>
                    Number(row.present)
            );


        const late =
            data.map(
                row =>
                    Number(row.late)
            );


        const absent =
            data.map(
                row =>
                    Number(row.absent)
            );


        if (managerAttendanceTrendChart) {

            managerAttendanceTrendChart.destroy();

        }


        managerAttendanceTrendChart =
            new Chart(
                canvas,
                {

                    type: "line",

                    data: {

                        labels,

                        datasets: [

                            {

                                label: "Present",

                                data: present,

                                tension: 0.35

                            },

                            {

                                label: "Late",

                                data: late,

                                tension: 0.35

                            },

                            {

                                label: "Absent",

                                data: absent,

                                tension: 0.35

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        interaction: {

                            intersect: false,

                            mode: "index"

                        },

                        scales: {

                            y: {

                                beginAtZero: true,

                                ticks: {

                                    precision: 0

                                }

                            }

                        },

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Manager Attendance Trend Error:",
            error
        );

    }

}


/* =========================================================
   ATTENDANCE STATUS
========================================================= */

async function loadManagerAttendanceStatus() {

    const canvas =
        document.getElementById(
            "managerAttendanceStatusChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "attendance_status"
            );


        const labels = [

            "Present",

            "Late",

            "Absent",

            "Leave"

        ];


        const values = [

            Number(data.present || 0),

            Number(data.late || 0),

            Number(data.absent || 0),

            Number(data.leave || 0)

        ];


        if (managerAttendanceStatusChart) {

            managerAttendanceStatusChart.destroy();

        }


        managerAttendanceStatusChart =
            new Chart(
                canvas,
                {

                    type: "doughnut",

                    data: {

                        labels,

                        datasets: [

                            {

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Manager Attendance Status Error:",
            error
        );

    }

}


/* =========================================================
   HOURS TREND
========================================================= */

async function loadManagerHoursTrend() {

    const canvas =
        document.getElementById(
            "managerHoursTrendChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "hours_trend"
            );


        const labels =
            data.map(
                row =>
                    formatChartDate(
                        row.attendance_date
                    )
            );


        const hours =
            data.map(
                row =>
                    Number(row.total_hours)
            );


        const overtime =
            data.map(
                row =>
                    Number(row.ot_hours)
            );


        if (managerHoursTrendChart) {

            managerHoursTrendChart.destroy();

        }


        managerHoursTrendChart =
            new Chart(
                canvas,
                {

                    type: "line",

                    data: {

                        labels,

                        datasets: [

                            {

                                label:
                                    "Rendered Hours",

                                data: hours,

                                tension: 0.35

                            },

                            {

                                label:
                                    "OT Hours",

                                data: overtime,

                                tension: 0.35

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        scales: {

                            y: {

                                beginAtZero: true

                            }

                        },

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Manager Hours Error:",
            error
        );

    }

}


/* =========================================================
   OT BY EMPLOYEE
========================================================= */

async function loadManagerOTEmployee() {

    const canvas =
        document.getElementById(
            "managerOTEmployeeChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "ot_employee"
            );


        const filtered =
            data.filter(
                row =>
                    Number(row.ot_hours) > 0
            ).slice(0, 10);


        const labels =
            filtered.map(
                row =>
                    row.employee_name
            );


        const values =
            filtered.map(
                row =>
                    Number(row.ot_hours)
            );


        if (managerOTEmployeeChart) {

            managerOTEmployeeChart.destroy();

        }


        managerOTEmployeeChart =
            new Chart(
                canvas,
                {

                    type: "bar",

                    data: {

                        labels,

                        datasets: [

                            {

                                label:
                                    "OT Hours",

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        indexAxis: "y",

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                display: false

                            }

                        },

                        scales: {

                            x: {

                                beginAtZero: true

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Manager OT Error:",
            error
        );

    }

}


/* =========================================================
   LEAVE
========================================================= */

async function loadManagerLeave() {

    const canvas =
        document.getElementById(
            "managerLeaveChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "leave"
            );


        const labels =
            data.map(
                row =>
                    row.status
            );


        const values =
            data.map(
                row =>
                    Number(row.total)
            );


        if (managerLeaveChart) {

            managerLeaveChart.destroy();

        }


        managerLeaveChart =
            new Chart(
                canvas,
                {

                    type: "doughnut",

                    data: {

                        labels,

                        datasets: [

                            {

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: "bottom"

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Manager Leave Error:",
            error
        );

    }

}


/* =========================================================
   OB
========================================================= */

async function loadManagerOB() {

    const canvas =
        document.getElementById(
            "managerOBChart"
        );


    if (!canvas) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "ob"
            );


        const labels =
            data.map(
                row =>
                    row.reason
            );


        const values =
            data.map(
                row =>
                    Number(row.total)
            );


        if (managerOBChart) {

            managerOBChart.destroy();

        }


        managerOBChart =
            new Chart(
                canvas,
                {

                    type: "bar",

                    data: {

                        labels,

                        datasets: [

                            {

                                label:
                                    "OB Records",

                                data: values,

                                borderWidth: 1

                            }

                        ]

                    },

                    options: {

                        indexAxis: "y",

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                display: false

                            }

                        },

                        scales: {

                            x: {

                                beginAtZero: true

                            }

                        }

                    }

                }
            );


    } catch (error) {

        console.error(
            "Manager OB Error:",
            error
        );

    }

}


/* =========================================================
   EMPLOYEE TABLE
========================================================= */

async function loadManagerEmployees() {

    const body =
        document.getElementById(
            "managerEmployeeTableBody"
        );


    if (!body) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "employees"
            );


        body.innerHTML = "";


        if (!data.length) {

            body.innerHTML = `

                <tr>

                    <td
                        colspan="5"
                        class="dashboard-table-empty"
                    >
                        No employees found in this branch.
                    </td>

                </tr>

            `;

            return;

        }


        data.forEach(employee => {

            const row =
                document.createElement("tr");


            row.innerHTML = `

                <td>

                    <div class="dashboard-employee">

                        <strong>
                            ${escapeHTML(
                                employee.employee_name
                            )}
                        </strong>

                        <small>
                            ${escapeHTML(
                                employee.employee_id
                            )}
                        </small>

                    </div>

                </td>


                <td>

                    ${escapeHTML(
                        employee.position_name
                    )}

                </td>


                <td>

                    <span class="dashboard-status-badge active">

                        ${escapeHTML(
                            employee.status
                        )}

                    </span>

                </td>


                <td>

                    <span class="dashboard-status-badge ${
                        getAttendanceClass(
                            employee.attendance_status
                        )
                    }">

                        ${escapeHTML(
                            employee.attendance_status
                        )}

                    </span>

                </td>


                <td>

                    ${Number(
                        employee.ot_hours || 0
                    ).toFixed(2)}

                </td>

            `;


            body.appendChild(row);

        });


    } catch (error) {

        console.error(
            "Manager Employee Error:",
            error
        );


        body.innerHTML = `

            <tr>

                <td
                    colspan="5"
                    class="dashboard-table-empty"
                >
                    Unable to load branch employees.
                </td>

            </tr>

        `;

    }

}


/* =========================================================
   ALERTS
========================================================= */

async function loadManagerAlerts() {

    const container =
        document.getElementById(
            "managerDashboardAlerts"
        );


    if (!container) {
        return;
    }


    try {

        const data =
            await managerDashboardFetch(
                "alerts"
            );


        container.innerHTML = "";


        if (!data.length) {

            container.innerHTML = `

                <div class="dashboard-alert success">

                    <i class="fa-solid fa-circle-check"></i>

                    <div>

                        <strong>
                            No active branch alerts
                        </strong>

                        <span>
                            No immediate exceptions were detected.
                        </span>

                    </div>

                </div>

            `;

            return;

        }


        data.forEach(alert => {

            const item =
                document.createElement("div");


            item.className =
                "dashboard-alert " +
                (
                    alert.type ||
                    "info"
                );


            item.innerHTML = `

                <i class="fa-solid ${
                    escapeHTML(
                        alert.icon ||
                        "fa-circle-info"
                    )
                }"></i>

                <div>

                    <strong>
                        ${escapeHTML(
                            alert.title
                        )}
                    </strong>

                    <span>
                        ${escapeHTML(
                            alert.message
                        )}
                    </span>

                </div>

            `;


            container.appendChild(item);

        });


    } catch (error) {

        console.error(
            "Manager Alert Error:",
            error
        );


        container.innerHTML = `

            <div class="dashboard-alert danger">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <div>

                    <strong>
                        Dashboard alert service unavailable
                    </strong>

                    <span>
                        Check the Manager Dashboard API.
                    </span>

                </div>

            </div>

        `;

    }

}


/* =========================================================
   RESIZE
========================================================= */

window.addEventListener(
    "resize",
    function () {

        const charts = [

            adminBranchChart,

            adminPositionChart,

            adminAttendanceTrendChart,

            adminAttendanceStatusChart,

            adminHoursTrendChart,

            adminOTBranchChart,

            adminLeaveChart,

            adminOBChart

        ];


        charts.forEach(chart => {

            if (chart) {

                chart.resize();

            }

        });

    }
);