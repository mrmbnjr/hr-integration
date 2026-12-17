/*
=========================================================
 RAM-YUM WMS
 SHARED ATTENDANCE MONITORING
=========================================================

 ADMIN:
   VIEW ONLY
   BRANCH FILTER
   POSITION FILTER
   DATE FILTER
   EMPLOYEE SEARCH
   WEEKLY NAVIGATION

 MANAGER:
   VIEW
   POSITION FILTER
   DATE FILTER
   EMPLOYEE SEARCH
   WEEKLY NAVIGATION
=========================================================
*/

(function () {
    "use strict";

    document.addEventListener(
        "DOMContentLoaded",
        initAttendance
    );

    function initAttendance() {
        const page = document.querySelector(
            ".attendance-page"
        );

        if (!page) {
            return;
        }

        /*
        =================================================
        ROLE
        =================================================
        */

        const role = String(
            page.dataset.role ||
            document.body.dataset.role ||
            ""
        ).trim().toLowerCase();

        const isAdmin = role === "admin";

        /*
        =================================================
        API
        =================================================
        */

        const API = isAdmin
            ? "../api/admin/attendance.php"
            : "../api/manager/attendance.php";

        /*
        =================================================
        DOM
        =================================================
        */

        const tableBody =
            document.getElementById("attendanceBody") ||
            document.getElementById("attendanceTable");

        const searchInput = document.getElementById(
            "attendanceEmployeeSearch"
        );

        const dateFilter = document.getElementById(
            "attendanceDateFilter"
        );

        const positionFilter = document.getElementById(
            "attendancePositionFilter"
        );

        const branchFilter = document.getElementById(
            "attendanceBranchFilter"
        );

        const branchFilterPopup = document.getElementById(
            "attendanceBranchFilterPopup"
        );

        const branchFilterButton =
            document.getElementById(
                "attendanceBranchFilterButton"
            );

        const branchFilterMenu =
            document.getElementById(
                "attendanceBranchFilterMenu"
            );

        const weekLabel = document.getElementById(
            "attendanceWeek"
        );

        const previousButton = document.getElementById(
            "previousAttendanceWeek"
        );

        const nextButton = document.getElementById(
            "nextAttendanceWeek"
        );

        const printButton = document.getElementById(
            "printAttendanceButton"
        );

        /*
        =================================================
        STATE
        =================================================
        */

        let currentWeekStart = getMonday(new Date());

        let attendanceRows = [];

        
        let filteredAttendanceRows = [];


        let availableBranches = [];

        /*
        =================================================
        INITIAL LOAD
        =================================================
        */

        updateWeekUI();
        loadAttendance();

        /*
        =================================================
        PREVIOUS WEEK
        =================================================
        */

        if (previousButton) {
            previousButton.addEventListener(
                "click",
                function () {
                    // Return to weekly mode when navigating.
                    if (dateFilter) {
                        dateFilter.value = "";
                    }

                    currentWeekStart = addDays(
                        currentWeekStart,
                        -7
                    );

                    updateWeekUI();
                    loadAttendance();
                }
            );
        }

        /*
        =================================================
        NEXT WEEK
        =================================================
        */

        if (nextButton) {
            nextButton.addEventListener(
                "click",
                function () {
                    // Return to weekly mode when navigating.
                    if (dateFilter) {
                        dateFilter.value = "";
                    }

                    currentWeekStart = addDays(
                        currentWeekStart,
                        7
                    );

                    updateWeekUI();
                    loadAttendance();
                }
            );
        }

        /*
        =================================================
        EMPLOYEE SEARCH
        =================================================
        */

        if (searchInput) {
            searchInput.addEventListener(
                "input",
                applyFilters
            );
        }

        /*
        =================================================
        DATE FILTER
        =================================================
        */

        if (dateFilter) {
            dateFilter.addEventListener(
                "change",
                function () {
                    updateWeekLabel();
                    loadAttendance();
                }
            );
        }

        /*
        =================================================
        POSITION FILTER
        =================================================
        */

        if (positionFilter) {
            positionFilter.addEventListener(
                "change",
                applyFilters
            );
        }

        /*
        =================================================
        BRANCH FILTER
        =================================================
        */

/*
=================================================
BRANCH FILTERS — TOOLBAR AND TABLE HEADER POPUP
=================================================
*/

if (branchFilter) {
    branchFilter.addEventListener("change", function () {
        // Keep the popup filter synchronized.
        if (branchFilterPopup) {
            branchFilterPopup.value = branchFilter.value;
        }

        applyFilters();
    });
}

if (branchFilterPopup) {
    branchFilterPopup.addEventListener("change", function () {
        // Keep the toolbar filter synchronized.
        if (branchFilter) {
            branchFilter.value = branchFilterPopup.value;
        }

        applyFilters();
    });
}
        
        /*
        =========================================================
        PRINT CURRENT FILTERED ATTENDANCE — ADMIN ONLY
        =========================================================
        */

        if (isAdmin && printButton) {
            printButton.addEventListener(
                "click",
                printFilteredAttendance
            );
        }

        /*
        =================================================
        BRANCH FILTER POPUP
        =================================================
        Preserve existing popup behavior if present.
        =================================================
        */

        if (branchFilterButton && branchFilterMenu) {
            branchFilterButton.addEventListener(
                "click",
                function (event) {
                    event.stopPropagation();

                    branchFilterMenu.classList.toggle(
                        "is-open"
                    );
                }
            );

            document.addEventListener(
                "click",
                function (event) {
                    if (
                        !branchFilterMenu.contains(
                            event.target
                        ) &&
                        !branchFilterButton.contains(
                            event.target
                        )
                    ) {
                        branchFilterMenu.classList.remove(
                            "is-open"
                        );
                    }
                }
            );
        }

        /*
        =================================================
        LOAD ATTENDANCE
        =================================================
        */
        async function loadAttendance() {
            if (isAdmin && printButton) {
                printButton.disabled = true;
        }

        setLoading("Loading attendance...");


            /*
            If a specific date is selected, request
            that date only. Otherwise load the week.
            */

            const selectedDate =
                dateFilter && dateFilter.value
                    ? dateFilter.value
                    : "";

            const start = selectedDate
                ? selectedDate
                : formatISO(currentWeekStart);

            const end = selectedDate
                ? selectedDate
                : formatISO(
                    addDays(currentWeekStart, 6)
                );

            try {
                const response = await fetch(
                    `${API}?action=weekly` +
                    `&start=${encodeURIComponent(start)}` +
                    `&end=${encodeURIComponent(end)}`,
                    {
                        credentials: "same-origin",
                        cache: "no-store"
                    }
                );

                const result = await readJson(response);

                console.log(
                    "ATTENDANCE API:",
                    result
                );

                if (!result.success) {
                    throw new Error(
                        result.message ||
                        "Unable to load attendance."
                    );
                }

                attendanceRows = Array.isArray(
                    result.data
                )
                    ? result.data
                    : [];

                /*
                -----------------------------------------
                ADMIN BRANCH LIST
                -----------------------------------------
                */

                if (isAdmin) {
                    availableBranches = Array.isArray(
                        result.branches
                    )
                        ? result.branches
                        : [];

                    populateBranches(
                        availableBranches
                    );
                }

                /*
                -----------------------------------------
                POSITION LIST
                -----------------------------------------
                */

                populatePositions(attendanceRows);

                /*
                -----------------------------------------
                APPLY ALL FILTERS
                -----------------------------------------
                */

                applyFilters();
            } catch (error) {
                console.error(
                    "ATTENDANCE API ERROR:",
                    error
                );

                setLoading(
                    error.message ||
                    "Failed to load attendance."
                );
            }
        }

        /*
        =================================================
        POPULATE BRANCH FILTER
        =================================================
        */

function populateBranches(branches) {
    const branchFilters = [
        branchFilter,
        branchFilterPopup
    ].filter(Boolean);

    if (branchFilters.length === 0) {
        return;
    }

    // Preserve the current selection before rebuilding options.
    const currentValue = branchFilter
        ? branchFilter.value
        : branchFilterPopup.value;

    branchFilters.forEach(function (filter) {
        filter.innerHTML =
            '<option value="">All Branches</option>';

        branches.forEach(function (branch) {
            const option = document.createElement("option");

            option.value = String(
                branch.branch_id ?? ""
            );

            option.textContent =
                branch.branch_name || "Unnamed Branch";

            filter.appendChild(option);
        });
    });

    // Restore the selection if the branch still exists.
    const valueExists = branchFilters[0].value !== undefined &&
        Array.from(branchFilters[0].options).some(
            function (option) {
                return option.value === currentValue;
            }
        );

    const selectedValue = valueExists ? currentValue : "";

    // Keep both dropdowns synchronized.
    branchFilters.forEach(function (filter) {
        filter.value = selectedValue;
    });
}

        /*
        =================================================
        POPULATE POSITION FILTER
        =================================================
        Requires API fields:
          position_id
          position_name
        =================================================
        */

        function populatePositions(rows) {
            if (!positionFilter) {
                return;
            }

            const currentValue = positionFilter.value;
            const positions = new Map();

            rows.forEach(function (row) {
                const id = row.position_id;

                if (
                    id !== null &&
                    id !== undefined &&
                    String(id).trim() !== ""
                ) {
                    positions.set(
                        String(id),
                        row.position_name ||
                        "Unassigned"
                    );
                }
            });

            positionFilter.innerHTML =
                '<option value="">All Positions</option>';

            Array.from(positions.entries())
                .sort(function (a, b) {
                    return a[1].localeCompare(
                        b[1],
                        undefined,
                        {
                            sensitivity: "base"
                        }
                    );
                })
                .forEach(function ([id, name]) {
                    const option =
                        document.createElement("option");

                    option.value = id;
                    option.textContent = name;

                    positionFilter.appendChild(option);
                });

            const valueStillExists = Array.from(
                positionFilter.options
            ).some(function (option) {
                return option.value === currentValue;
            });

            positionFilter.value = valueStillExists
                ? currentValue
                : "";
        }

        /*
        =================================================
        APPLY FILTERS
        =================================================
        */

        function applyFilters() {
            if (!tableBody) {
                return;
            }

            const search = String(
                searchInput?.value || ""
            ).trim().toLowerCase();

            const selectedDate = String(
                dateFilter?.value || ""
            );

            const selectedPosition = String(
                positionFilter?.value || ""
            );

            const selectedBranch = String(
                branchFilter?.value || ""
            );

            const filtered = attendanceRows.filter(
                function (row) {
                    const employeeId = String(
                        row.employee_id || ""
                    ).toLowerCase();

                    const employeeNumber = String(
                        row.employee_number || ""
                    ).toLowerCase();

                    const employeeName = String(
                        row.employee_name || ""
                    ).toLowerCase();

                    const rowDate = String(
                        row.attendance_date ||
                        row.date ||
                        ""
                    ).slice(0, 10);

                    const positionId = String(
                        row.position_id ?? ""
                    );

                    const branchId = String(
                        row.branch_id ?? ""
                    );

                    const matchesSearch =
                        !search ||
                        employeeId.includes(search) ||
                        employeeNumber.includes(search) ||
                        employeeName.includes(search);

                    const matchesDate =
                        !selectedDate ||
                        rowDate === selectedDate;

                    const matchesPosition =
                        !selectedPosition ||
                        positionId === selectedPosition;

                    const matchesBranch =
                        !isAdmin ||
                        !selectedBranch ||
                        branchId === selectedBranch;

                    return (
                        matchesSearch &&
                        matchesDate &&
                        matchesPosition &&
                        matchesBranch
                    );
                }
            );

            
            filteredAttendanceRows = filtered.slice();

            if (isAdmin && printButton) {
                printButton.disabled = false;
            }

            renderRows(filteredAttendanceRows);

        }
          
        /*
        =========================================================
        PRINT CURRENT FILTERED ATTENDANCE
        =========================================================
        */

        function printFilteredAttendance() {
            if (!isAdmin || !printButton || printButton.disabled) {
            return;
        }

        const table = document.querySelector(".attendance-table");

        if (!table) {
            window.alert("Attendance table was not found.");
            return;
        }

        const printWindow = window.open(
            "",
            "_blank",
            "width=1200,height=800"
        );

        if (!printWindow) {
            window.alert(
                "The print window was blocked. Please allow pop-ups for this site and try again."
            );
            return;
        }

        /*
        * Clone the actual table currently displayed on screen.
        * This ensures the printed rows match the active filters.
        */
        const printableTable = table.cloneNode(true);

        // Remove interactive branch-filter controls from the heading.
        printableTable
            .querySelectorAll(
                ".attendance-branch-filter-wrap, button"
            )
        .forEach(function (element) {
            element.remove();
        });

        const selectedDate = String(dateFilter?.value || "");

        const selectedBranchText = branchFilter
            ? branchFilter.options[
                branchFilter.selectedIndex
            ]?.text || "All Branches"
            : "All Branches";

        const selectedPositionText = positionFilter
            ? positionFilter.options[
                positionFilter.selectedIndex
            ]?.text || "All Positions"
            : "All Positions";

        const searchText = String(
            searchInput?.value || ""
        ).trim();

        const periodText = String(
            weekLabel?.textContent || ""
        ).trim();

        const generatedAt = new Date().toLocaleString();

        const filterSummary = [
            `Period: ${periodText || "Current selected week"}`,
            `Date: ${
                selectedDate
                ? formatDisplayDate(selectedDate)
                : "All dates in period"
            }`,
            `Branch: ${selectedBranchText}`,
            `Position: ${selectedPositionText}`,
            `Employee search: ${searchText || "All employees"}`
        ];

        const escapedSummary = filterSummary
        .map(function (item) {
            return `<span>${escapeHtml(item)}</span>`;
        })
        .join("");

        const printDocument = `<!DOCTYPE html>
        <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta
                    name="viewport"
                    content="width=device-width, initial-scale=1.0"
                >

                <title>RAM-YUM WMS - Attendance Report</title>

                <style>
                    @page {
                        size: landscape;
                        margin: 12mm;
                    }

                    * {
                        box-sizing: border-box;
                    }

                    body {
                        margin: 0;
                        padding: 0;
                        font-family: Arial, Helvetica, sans-serif;
                        color: #202020;
                        background: #fff;
                    }

                    .print-header {
                        margin-bottom: 18px;
                        border-bottom: 2px solid #222;
                        padding-bottom: 12px;
                    }

                    h1 {
                        margin: 0 0 5px;
                        font-size: 21px;
                    }

                    .subtitle {
                        margin: 0 0 12px;
                        font-size: 12px;
                        color: #444;
                    }

                    .filter-summary {
                        display: flex;
                        flex-wrap: wrap;
                        gap: 6px 16px;
                        font-size: 10px;
                    }

                    .record-count {
                        margin-top: 10px;
                        font-size: 11px;
                        font-weight: bold;
                    }

                    table {
                        width: 100%;
                        border-collapse: collapse;
                        table-layout: auto;
                    }

                    thead {
                        display: table-header-group;
                    }

                    tr {
                        page-break-inside: avoid;
                    }

                    th,
                    td {
                        border: 1px solid #b8b8b8;
                        padding: 6px 5px;
                        text-align: left;
                        font-size: 9px;
                        vertical-align: top;
                        overflow-wrap: anywhere;
                    }

                    th {
                        background: #ededed !important;
                        color: #222 !important;
                        font-weight: bold;
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }

                    .attendance-status {
                        display: inline-block;
                        padding: 2px 4px;
                        border: 1px solid #888;
                        border-radius: 4px;
                        color: #222 !important;
                        background: #fff !important;
                        font-size: 9px;
                    }

                    .print-footer {
                        margin-top: 12px;
                        font-size: 9px;
                        color: #555;
                        text-align: right;
                    }

                    @media screen {
                        body {
                            padding: 20px;
                        }
                    }
                </style>
            </head>

            <body>
                <header class="print-header">
                    <h1>RAM-YUM WMS — Attendance Monitoring</h1>

                    <p class="subtitle">
                        Attendance report based on the currently displayed filters
                    </p>

                    <div class="filter-summary">
                        ${escapedSummary}
                    </div>

                    <div class="record-count">
                        Records: ${filteredAttendanceRows.length}
                    </div>
                </header>

                ${printableTable.outerHTML}

                <footer class="print-footer">
                    Generated: ${escapeHtml(generatedAt)}
                </footer>

                <script>
                    window.addEventListener("load", function () {
                        window.focus();
                        window.print();
                    });
                </script>
            </body>
        <\/html>`;

        printWindow.document.open();
        printWindow.document.write(printDocument);
        printWindow.document.close();
    }

        /*
        =================================================
        RENDER ATTENDANCE ROWS
        =================================================
        */

        function renderRows(rows) {
            if (!tableBody) {
                return;
            }

            tableBody.innerHTML = "";

            if (!rows.length) {
                const colspan = isAdmin ? 14 : 13;

                const tr =
                    document.createElement("tr");

                const td =
                    document.createElement("td");

                td.colSpan = colspan;
                td.className = "attendance-empty-row";

                td.textContent =
                    "No attendance records found for the selected date/week/filter.";

                tr.appendChild(td);
                tableBody.appendChild(tr);

                return;
            }

            rows.forEach(function (row) {
                const tr =
                    document.createElement("tr");

                const status = row.status || "Absent";

                const statusClass = String(status)
                    .toLowerCase()
                    .replace(/\s+/g, "-");

                const ob = Number(row.is_ob || 0) === 1
                    ? "YES"
                    : "NO";

                const reason =
                    row.ob_reason &&
                    String(row.ob_reason).trim()
                        ? row.ob_reason
                        : "--";

                const remarks = row.remarks || "Scheduled";

                tr.innerHTML = `
                    <td>
                        ${escapeHtml(
                            formatDisplayDate(
                                row.attendance_date ||
                                row.date
                            )
                        )}
                    </td>

                    <td>
                        ${escapeHtml(
                            row.employee_number ||
                            row.employee_id ||
                            "--"
                        )}
                    </td>

                    <td>
                        ${escapeHtml(
                            row.employee_name || "--"
                        )}
                    </td>

                    ${
                        isAdmin
                            ? `
                                <td>
                                    ${escapeHtml(
                                        row.branch_name || "--"
                                    )}
                                </td>
                            `
                            : ""
                    }

                    <td>
                        ${escapeHtml(
                            formatTime(row.time_in)
                        )}
                    </td>

                    <td>
                        ${escapeHtml(
                            formatTime(row.break_in)
                        )}
                    </td>

                    <td>
                        ${escapeHtml(
                            formatTime(
                                row.break_end ||
                                row.break_out
                            )
                        )}
                    </td>

                    <td>
                        ${escapeHtml(
                            formatTime(row.time_out)
                        )}
                    </td>

                    <td>
                        ${formatHours(row.total_hours)}
                    </td>

                    <td>
                        ${formatHours(row.ot_hours)}
                    </td>

                    <td>
                        ${escapeHtml(remarks)}
                    </td>

                    <td>
                        <span class="attendance-status ${escapeAttr(
                            statusClass
                        )}">
                            ${escapeHtml(status)}
                        </span>
                    </td>

                    <td>
                        ${ob}
                    </td>

                    <td>
                        ${escapeHtml(reason)}
                    </td>
                `;

                tableBody.appendChild(tr);
            });
        }

        /*
        =================================================
        WEEK LABEL
        =================================================
        */

        function updateWeekUI() {
            updateWeekLabel();
        }

        function updateWeekLabel() {
            if (!weekLabel) {
                return;
            }

            const selectedDate =
                dateFilter && dateFilter.value
                    ? dateFilter.value
                    : "";

            if (selectedDate) {
                weekLabel.textContent =
                    formatDisplayDate(selectedDate);

                return;
            }

            weekLabel.textContent =
                formatDateRange(currentWeekStart);
        }

        /*
        =================================================
        LOADING
        =================================================
        */

        function setLoading(message) {
            if (!tableBody) {
                return;
            }

            const colspan = isAdmin ? 14 : 13;

            const tr =
                document.createElement("tr");

            const td =
                document.createElement("td");

            td.colSpan = colspan;
            td.className = "attendance-empty-row";
            td.textContent = message;

            tr.appendChild(td);

            tableBody.innerHTML = "";
            tableBody.appendChild(tr);
        }
    }

    /*
    =====================================================
    DATE FUNCTIONS
    =====================================================
    */

    function getMonday(date) {
        const result = new Date(date);

        result.setHours(0, 0, 0, 0);

        const day = result.getDay();

        result.setDate(
            result.getDate() +
            (day === 0 ? -6 : 1 - day)
        );

        return result;
    }

    function addDays(date, days) {
        const result = new Date(date);

        result.setDate(
            result.getDate() + days
        );

        return result;
    }

    function formatISO(date) {
        const year = date.getFullYear();

        const month = String(
            date.getMonth() + 1
        ).padStart(2, "0");

        const day = String(
            date.getDate()
        ).padStart(2, "0");

        return `${year}-${month}-${day}`;
    }

    function formatDateRange(start) {
        const end = addDays(start, 6);

        return (
            start.toLocaleDateString("en-US", {
                month: "short",
                day: "numeric"
            }) +
            " - " +
            end.toLocaleDateString("en-US", {
                month: "short",
                day: "numeric",
                year: "numeric"
            })
        );
    }

    /*
    =====================================================
    TIME FORMAT
    =====================================================
    */

    function formatTime(value) {
        if (!value) {
            return "--";
        }

        let text = String(value).trim();

        if (text.includes("T")) {
            text = text.split("T")[1];
        } else if (text.includes(" ")) {
            text = text.split(" ")[1];
        }

        text = text.replace(/Z$/, "");

        if (/AM|PM/i.test(text)) {
            return text.toUpperCase();
        }

        const parts = text.split(":");

        if (parts.length < 2) {
            return text;
        }

        let hour = parseInt(parts[0], 10);

        if (Number.isNaN(hour)) {
            return text;
        }

        const minute = String(parts[1]).padStart(
            2,
            "0"
        );

        const period = hour >= 12 ? "PM" : "AM";

        hour = hour % 12 || 12;

        return `${hour}:${minute} ${period}`;
    }

    function formatDisplayDate(value) {
        if (!value) {
            return "--";
        }

        const date = new Date(`${value}T00:00:00`);

        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        return date.toLocaleDateString("en-US", {
            month: "short",
            day: "2-digit",
            year: "numeric"
        });
    }

    function formatHours(value) {
        const number = Number(value ?? 0);

        return Number.isFinite(number)
            ? number.toFixed(2)
            : "0.00";
    }

    /*
    =====================================================
    JSON
    =====================================================
    */

    async function readJson(response) {
        const text = await response.text();

        let data;

        try {
            data = text ? JSON.parse(text) : null;
        } catch (error) {
            console.error(
                "ATTENDANCE INVALID JSON:",
                text
            );

            throw new Error(
                `Server returned invalid JSON (HTTP ${response.status}).`
            );
        }

        if (!response.ok) {
            throw new Error(
                data?.message ||
                `Request failed (HTTP ${response.status}).`
            );
        }

        if (!data) {
            throw new Error(
                "Server returned an empty response."
            );
        }

        return data;
    }

    /*
    =====================================================
    ESCAPING
    =====================================================
    */

    function escapeHtml(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function escapeAttr(value) {
        return escapeHtml(value);
    }
})();