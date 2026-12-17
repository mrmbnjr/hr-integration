/*
==========================================================
 RAM-YUM WMS — SHARED TIMESHEET
==========================================================
 ADMIN:
   - View employees and attendance
   - Search employees
   - Filter by position and branch
   - No biometric scan buttons

 MANAGER:
   - View employees and attendance
   - Search employees
   - Filter by position
   - Verify fingerprint before recording attendance
   - Display saved attendance times

 APPROVED LEAVE:
   - Red row with ON LEAVE notice
   - No biometric buttons for leave dates

 BIOMETRIC BRIDGE:
   http://localhost:5000/api/Biometric
==========================================================
*/

(function () {
    "use strict";

    function initTimesheet() {
        const root = document.querySelector(".shared-timesheet");

        if (!root || root.dataset.timesheetInitialized === "true") {
            return;
        }

        const role = String(root.dataset.role || "").trim().toLowerCase();
        const isAdmin = role === "admin";
        const isManager = role === "manager";
        const biometricEnabled = isManager;

        if (!isAdmin && !isManager) {
            console.error("TIMESHEET: Unsupported role:", role);
            return;
        }

        root.dataset.timesheetInitialized = "true";

        const API = isAdmin
            ? "../api/admin/timesheet.php"
            : "../api/manager/timesheet.php";

        const BRIDGE = "http://localhost:5000/api/Biometric";

        const state = {
            weekStart: getMonday(new Date()),
            selectedEmployeeId: "",
            selectedEmployeeNumber: "",
            selectedEmployeeName: "",
            selectedEmployeeBranch: "",
            scanInProgress: false,
            requestVersion: 0
        };

        const weekLabel = document.getElementById("timesheetWeek");
        const modalWeekLabel = document.getElementById("modalTimesheetWeek");
        const employeeBody = document.getElementById("employeeListBody");
        const detailBody = document.getElementById("employeeTimesheetBody");
        const modal = document.getElementById("employeeTimesheetModal");
        const previousButton = document.getElementById("previousWeek");
        const nextButton = document.getElementById("nextWeek");
        const closeButton = document.getElementById("closeTimesheetModal");

        const employeeSearch = document.getElementById("timesheetEmployeeSearch");
        const positionFilter = document.getElementById("timesheetPositionFilter");
        const branchFilter = document.getElementById("timesheetBranchFilter");

        // Preserve the original API data so filters work together.
        let allEmployees = [];

        /*
        ======================================================
        STYLES
        ======================================================
        */

        if (!document.getElementById("timesheetLeaveStyles")) {
            const style = document.createElement("style");
            style.id = "timesheetLeaveStyles";

            style.textContent = `
                #employeeTimesheetBody tr.leave-row,
                #employeeTimesheetBody tr.leave-row > td {
                    background-color: #fee2e2 !important;
                    color: #991b1b !important;
                }

                #employeeTimesheetBody tr.leave-row > td {
                    border-top: 1px solid #fca5a5 !important;
                    border-bottom: 1px solid #fca5a5 !important;
                }

                #employeeTimesheetBody tr.leave-row > td:first-child {
                    border-left: 5px solid #dc2626 !important;
                }

                #employeeTimesheetBody tr.leave-row .leave-status-label {
                    display: inline-block;
                    margin-top: 5px;
                    padding: 4px 9px;
                    border-radius: 4px;
                    background-color: #dc2626 !important;
                    color: #ffffff !important;
                    font-size: 11px;
                    font-weight: 800;
                    letter-spacing: .3px;
                }

                #employeeTimesheetBody tr.leave-row .leave-cell-label {
                    color: #991b1b !important;
                    font-weight: 700;
                }

                #employeeTimesheetBody tr.leave-row .leave-notice {
                    display: inline-block;
                    padding: 5px 8px;
                    background-color: #fecaca !important;
                    color: #991b1b !important;
                    border-radius: 4px;
                    font-size: 12px;
                    font-weight: 700;
                }

                #employeeTimesheetBody .biometric-action:disabled {
                    opacity: .5;
                    cursor: not-allowed;
                }

                .employee-list-header {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    flex-wrap: wrap;
                    gap: 14px;
                }

                .employee-list-title {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    flex-shrink: 0;
                }

                .employee-list-title h2 {
                    margin: 0;
                }

                .employee-list-tools {
                    display: flex;
                    align-items: center;
                    justify-content: flex-end;
                    flex: 1;
                    flex-wrap: wrap;
                    gap: 10px;
                    min-width: 260px;
                }

                .employee-search-control {
                    display: flex;
                    align-items: center;
                    gap: 9px;
                    flex: 1 1 240px;
                    max-width: 340px;
                    min-width: 200px;
                    min-height: 42px;
                    padding: 0 12px;
                    border: 1px solid #d1d5db;
                    border-radius: 8px;
                    background: #fff;
                    color: #64748b;
                    box-sizing: border-box;
                }

                .employee-search-control:focus-within {
                    border-color: #2563eb;
                    box-shadow: 0 0 0 3px rgb(37 99 235 / 12%);
                }

                .employee-search-control input {
                    width: 100%;
                    min-width: 0;
                    padding: 10px 0;
                    border: 0;
                    outline: 0;
                    background: transparent;
                    color: #111827;
                    font: inherit;
                }

                .employee-search-control input::placeholder {
                    color: #9ca3af;
                }

                .employee-filter-select {
                    min-height: 42px;
                    min-width: 145px;
                    max-width: 210px;
                    padding: 9px 32px 9px 11px;
                    border: 1px solid #d1d5db;
                    border-radius: 8px;
                    background: #fff;
                    color: #111827;
                    font: inherit;
                    cursor: pointer;
                }

                .employee-filter-select:focus {
                    outline: 0;
                    border-color: #2563eb;
                    box-shadow: 0 0 0 3px rgb(37 99 235 / 12%);
                }

                @media (max-width: 900px) {
                    .employee-list-header {
                        align-items: stretch;
                    }

                    .employee-list-tools {
                        flex-basis: 100%;
                        justify-content: flex-start;
                    }

                    .employee-search-control {
                        max-width: none;
                    }

                    .employee-filter-select {
                        flex: 1 1 145px;
                        max-width: none;
                    }
                }

                @media (max-width: 520px) {
                    .employee-list-tools {
                        min-width: 0;
                        flex-direction: column;
                        align-items: stretch;
                    }

                    .employee-search-control,
                    .employee-filter-select {
                        width: 100%;
                        max-width: none;
                        min-width: 0;
                    }
                }
            `;

            document.head.appendChild(style);
        }

        /*
        ======================================================
        INITIALIZATION
        ======================================================
        */

        updateWeekUI();

        if (employeeSearch) {
            employeeSearch.addEventListener("input", renderEmployees);
        }

        if (positionFilter) {
            positionFilter.addEventListener("change", renderEmployees);
        }

        if (branchFilter) {
            branchFilter.addEventListener("change", renderEmployees);
        }

        if (previousButton) {
            previousButton.addEventListener("click", function () {
                changeWeek(-7);
            });
        }

        if (nextButton) {
            nextButton.addEventListener("click", function () {
                changeWeek(7);
            });
        }

        if (closeButton) {
            closeButton.addEventListener("click", closeModal);
        }

        loadEmployees();

        /*
        ======================================================
        NOTIFICATIONS
        ======================================================
        */

        function notifyUser(message, type) {
            type = type || "error";

            if (typeof window.showAlert === "function") {
                window.showAlert(message, type);
                return;
            }

            if (type === "error") {
                console.error("TIMESHEET:", message);
            } else {
                console.log("TIMESHEET:", message);
            }
        }

        function logError(label, error) {
            console.error(label, error);
        }

        /*
        ======================================================
        EMPLOYEE DATA HELPERS
        ======================================================
        */

        function getEmployeePosition(employee) {
            return String(
                employee.position ??
                employee.position_name ??
                employee.position_title ??
                ""
            ).trim();
        }

        function getEmployeeBranch(employee) {
            return String(
                employee.branch ??
                employee.branch_name ??
                employee.branch_name_display ??
                ""
            ).trim();
        }

        function getEmployeeName(employee) {
            const directName = String(
                employee.name ??
                employee.full_name ??
                employee.employee_name ??
                ""
            ).trim();

            if (directName) {
                return directName;
            }

            return [
                employee.first_name,
                employee.middle_name,
                employee.last_name
            ]
                .filter(function (part) {
                    return part !== null &&
                        part !== undefined &&
                        String(part).trim() !== "";
                })
                .map(function (part) {
                    return String(part).trim();
                })
                .join(" ");
        }

        function getEmployeeNumber(employee) {
            return String(
                employee.employee_number ??
                employee.employee_no ??
                employee.emp_number ??
                ""
            ).trim();
        }

        function getEmployeeId(employee) {
            return String(employee.employee_id ?? employee.id ?? "").trim();
        }

        /*
        ======================================================
        POPULATE POSITION AND BRANCH FILTERS
        ======================================================
        */

        function populateEmployeeFilters(employees) {
            populateSelect(
                positionFilter,
                employees.map(getEmployeePosition),
                "All Positions"
            );

            // Branch filter is available on the admin page only.
            if (isAdmin) {
                populateSelect(
                    branchFilter,
                    employees.map(getEmployeeBranch),
                    "All Branches"
                );
            }
        }

        function populateSelect(selectElement, values, defaultLabel) {
            if (!selectElement) return;

            const previousValue = selectElement.value;

            const uniqueValues = Array.from(
                new Set(
                    values
                        .map(function (value) {
                            return String(value || "").trim();
                        })
                        .filter(Boolean)
                )
            ).sort(function (a, b) {
                return a.localeCompare(b, undefined, {
                    sensitivity: "base"
                });
            });

            selectElement.innerHTML = "";

            const defaultOption = document.createElement("option");
            defaultOption.value = "";
            defaultOption.textContent = defaultLabel;
            selectElement.appendChild(defaultOption);

            uniqueValues.forEach(function (value) {
                const option = document.createElement("option");
                option.value = value;
                option.textContent = value;
                selectElement.appendChild(option);
            });

            // Keep the selected filter after a refresh when still available.
            if (uniqueValues.includes(previousValue)) {
                selectElement.value = previousValue;
            } else {
                selectElement.value = "";
            }
        }

        /*
        ======================================================
        LOAD EMPLOYEES
        ======================================================
        */

        async function loadEmployees() {
            setEmployeeLoading("Loading employees...");

            try {
                const response = await fetch(API + "?action=employees", {
                    method: "GET",
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: {
                        Accept: "application/json"
                    }
                });

                const data = await readJson(response);

                if (data.success !== true) {
                    throw new Error(
                        data.message || "Unable to load employees."
                    );
                }

                const employees = Array.isArray(data.employees)
                    ? data.employees
                    : Array.isArray(data.data)
                        ? data.data
                        : [];

                allEmployees = employees.filter(function (employee) {
                    return getEmployeeId(employee) !== "";
                });

                populateEmployeeFilters(allEmployees);
                renderEmployees();
            } catch (error) {
                logError("TIMESHEET EMPLOYEE LOAD ERROR:", error);
                setEmployeeLoading(
                    error.message || "Unable to load employees."
                );
            }
        }

        /*
        ======================================================
        SEARCH AND FILTER EMPLOYEES
        ======================================================
        */

        function renderEmployees() {
            if (!employeeBody) return;

            const searchTerm = String(
                employeeSearch ? employeeSearch.value : ""
            ).trim().toLowerCase();

            const selectedPosition = String(
                positionFilter ? positionFilter.value : ""
            ).trim().toLowerCase();

            const selectedBranch = String(
                isAdmin && branchFilter ? branchFilter.value : ""
            ).trim().toLowerCase();

            employeeBody.innerHTML = "";

            const visibleEmployees = allEmployees.filter(function (employee) {
                const employeeId = getEmployeeId(employee);
                const employeeNumber = getEmployeeNumber(employee);
                const employeeName = getEmployeeName(employee);
                const position = getEmployeePosition(employee);
                const branch = getEmployeeBranch(employee);

                // Preserve the existing manager restriction.
                if (isManager) {
                    const normalizedPosition = position.toLowerCase();

                    if (
                        normalizedPosition === "manager" ||
                        normalizedPosition === "admin"
                    ) {
                        return false;
                    }
                }

                const searchableText = [
                    employeeName,
                    employeeNumber,
                    employeeId
                ].join(" ").toLowerCase();

                if (
                    searchTerm &&
                    !searchableText.includes(searchTerm)
                ) {
                    return false;
                }

                if (
                    selectedPosition &&
                    position.toLowerCase() !== selectedPosition
                ) {
                    return false;
                }

                if (
                    isAdmin &&
                    selectedBranch &&
                    branch.toLowerCase() !== selectedBranch
                ) {
                    return false;
                }

                return true;
            });

            if (visibleEmployees.length === 0) {
                setEmployeeLoading(
                    allEmployees.length === 0
                        ? "No employees found."
                        : "No employees match your search or filters."
                );
                return;
            }

            visibleEmployees.forEach(function (employee) {
                const employeeId = getEmployeeId(employee);
                const employeeNumber = getEmployeeNumber(employee);
                const employeeName = getEmployeeName(employee) || employeeId;
                const branch = getEmployeeBranch(employee) || "-";
                const position = getEmployeePosition(employee) || "-";

                const tr = document.createElement("tr");

                tr.innerHTML = `
                    <td>${escapeHtml(employeeNumber || employeeId)}</td>
                    <td>${escapeHtml(employeeName)}</td>
                    <td>${escapeHtml(position)}</td>
                    <td>${escapeHtml(branch)}</td>
                    <td>
                        <button
                            type="button"
                            class="employee-view-btn"
                            data-id="${escapeAttr(employeeId)}"
                            data-number="${escapeAttr(employeeNumber)}"
                            data-name="${escapeAttr(employeeName)}"
                            data-branch="${escapeAttr(branch)}"
                        >
                            <i class="fa-solid fa-eye"></i>
                            View Timesheet
                        </button>
                    </td>
                `;

                employeeBody.appendChild(tr);
            });

            employeeBody
                .querySelectorAll(".employee-view-btn")
                .forEach(function (button) {
                    button.addEventListener("click", function () {
                        openEmployeeTimesheet(
                            button.dataset.id,
                            button.dataset.number || "",
                            button.dataset.name || "",
                            button.dataset.branch || "-"
                        );
                    });
                });
        }

                /*
        ======================================================
        EMPLOYEE TIMESHEET MODAL
        ======================================================
        */

        function openEmployeeTimesheet(
            employeeId,
            employeeNumber,
            employeeName,
            branch
        ) {
            if (!employeeId) return;

            state.selectedEmployeeId = String(employeeId).trim();
            state.selectedEmployeeNumber = String(employeeNumber || "").trim();
            state.selectedEmployeeName = String(employeeName || employeeId);
            state.selectedEmployeeBranch = String(branch || "-");

            setModalEmployeeHeader();
            openModal();
            setDetailLoading("Loading timesheet...");
            loadEmployeeTimesheet();
        }

        function openModal() {
            if (!modal) return;

            modal.classList.add("is-open");
            modal.setAttribute("aria-hidden", "false");
            document.body.classList.add("timesheet-modal-open");
        }

        function closeModal() {
            if (!modal) return;

            if (modal.contains(document.activeElement)) {
                document.activeElement.blur();
            }

            modal.classList.remove("is-open");
            modal.setAttribute("aria-hidden", "true");
            document.body.classList.remove("timesheet-modal-open");
        }

        function setModalEmployeeHeader() {
            const name = document.getElementById("selectedEmployeeName");
            const id = document.getElementById("selectedEmployeeID");
            const branch = document.getElementById("selectedEmployeeBranch");
            const shift = document.getElementById("selectedEmployeeShift");

            if (name) {
                name.textContent = state.selectedEmployeeName || "Employee";
            }

            if (id) {
                id.textContent =
                    state.selectedEmployeeNumber ||
                    state.selectedEmployeeId ||
                    "--";
            }

            if (branch) {
                branch.textContent = state.selectedEmployeeBranch || "--";
            }

            if (shift) {
                shift.textContent = formatDateRange(state.weekStart);
            }
        }

        /*
        ======================================================
        LOAD EMPLOYEE TIMESHEET
        ======================================================
        */

        async function loadEmployeeTimesheet() {
            if (!state.selectedEmployeeId || !detailBody) return;

            const requestVersion = ++state.requestVersion;
            const employeeId = state.selectedEmployeeId;
            const start = formatISO(state.weekStart);
            const end = formatISO(addDays(state.weekStart, 6));

            const url =
                API +
                "?action=timesheet" +
                "&employee_id=" + encodeURIComponent(employeeId) +
                "&start=" + encodeURIComponent(start) +
                "&end=" + encodeURIComponent(end);

            console.log("TIMESHEET REQUEST:", {
                employee_id: employeeId,
                start: start,
                end: end,
                url: url
            });

            try {
                const response = await fetch(url, {
                    method: "GET",
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: {
                        Accept: "application/json"
                    }
                });

                const data = await readJson(response);

                console.log("TIMESHEET API RESPONSE:", data);

                if (requestVersion !== state.requestVersion) return;

                if (data.success !== true) {
                    throw new Error(
                        data.message || "Unable to load employee timesheet."
                    );
                }

                let rows = [];

                if (Array.isArray(data.data)) {
                    rows = data.data;
                } else if (Array.isArray(data.timesheet)) {
                    rows = data.timesheet;
                } else if (Array.isArray(data.rows)) {
                    rows = data.rows;
                } else if (Array.isArray(data.attendance)) {
                    rows = data.attendance;
                }

                console.log("NORMALIZED TIMESHEET ROWS:", rows);
                renderEmployeeTimesheet(rows);
            } catch (error) {
                if (requestVersion !== state.requestVersion) return;

                logError("TIMESHEET DETAIL LOAD ERROR:", error);
                setDetailLoading(
                    error.message || "Unable to load timesheet."
                );
            }
        }

        /*
        ======================================================
        NORMALIZE API DATA
        ======================================================
        */

        function normalizeRow(row) {
            if (!row || typeof row !== "object") return {};

            const attendance =
                row.attendance && typeof row.attendance === "object"
                    ? row.attendance
                    : {};

            return Object.assign({}, attendance, row);
        }

        function firstValue() {
            for (let i = 0; i < arguments.length; i++) {
                const value = arguments[i];

                if (
                    value !== null &&
                    value !== undefined &&
                    String(value).trim() !== ""
                ) {
                    return value;
                }
            }

            return null;
        }

        function getAttendanceValue(row, field) {
            const data = normalizeRow(row);

            const aliases = {
                time_in: [
                    "time_in",
                    "timeIn",
                    "attendance_time_in"
                ],
                break_in: [
                    "break_in",
                    "breakIn",
                    "break_start",
                    "breakStart",
                    "attendance_break_in"
                ],
                break_end: [
                    "break_end",
                    "break_out",
                    "breakEnd",
                    "breakOut",
                    "breakout",
                    "breakout_time",
                    "attendance_break_out",
                    "attendance_break_end"
                ],
                time_out: [
                    "time_out",
                    "timeOut",
                    "attendance_time_out"
                ]
            };

            const keys = aliases[field] || [field];

            return firstValue.apply(
                null,
                keys.map(function (key) {
                    return data[key];
                })
            );
        }

        function getRowDate(row) {
            const data = normalizeRow(row);

            return String(
                data.date ||
                data.schedule_date ||
                data.attendance_date ||
                ""
            ).slice(0, 10);
        }
        /*
        ======================================================
        CURRENT-DATE SCAN RESTRICTION
        ======================================================
        */

        function isCurrentDate(dateString) {
            const normalizedDate = String(dateString || "").slice(0, 10);

            if (!/^\d{4}-\d{2}-\d{2}$/.test(normalizedDate)) {
                return false;
            }

            return normalizedDate === formatISO(new Date());
        }

        function updateScanButtonAccess() {
            if (!detailBody) return;

            detailBody
            .querySelectorAll(".biometric-action")
            .forEach(function (button) {
                const allowed =
                biometricEnabled &&
                isCurrentDate(button.dataset.date);
                button.disabled = !allowed;
                button.classList.toggle("scan-disabled", !allowed);

                button.title = allowed
                ? "Verify fingerprint to record today's attendance"
                : "Scanning is allowed only for today's attendance";
            });
        }

        /*
        ======================================================
        APPROVED LEAVE DETECTION
        ======================================================
        */

        function isTruthyFlag(value) {
            if (value === true || value === 1) return true;

            const normalized = String(value ?? "")
                .trim()
                .toLowerCase();

            return [
                "1",
                "true",
                "yes",
                "approved"
            ].includes(normalized);
        }

        function rowIsOnLeave(row) {
            const data = normalizeRow(row);

            const leaveFlags = [
                data.is_on_leave,
                data.isOnLeave,
                data.on_leave,
                data.onLeave,
                data.is_leave,
                data.isLeave,
                data.leave_approved,
                data.leaveApproved
            ];

            if (leaveFlags.some(isTruthyFlag)) {
                return true;
            }

            const leaveStatuses = [
                data.leave_status,
                data.leaveStatus,
                data.leave_request_status,
                data.leaveRequestStatus
            ];

            if (
                leaveStatuses.some(function (value) {
                    return String(value ?? "").trim().toLowerCase() === "approved";
                })
            ) {
                return true;
            }

            const status = String(data.status ?? "")
                .trim()
                .toLowerCase();

            return [
                "on leave",
                "on_leave",
                "leave",
                "approved leave"
            ].includes(status);
        }

        /*
        ======================================================
        RENDER TIMESHEET
        ======================================================
        */

        function renderEmployeeTimesheet(rows) {
            if (!detailBody) return;

            detailBody.innerHTML = "";

            if (!Array.isArray(rows) || rows.length === 0) {
                setDetailLoading(
                    "No schedule or attendance record found for this week."
                );
                return;
            }

            rows.forEach(function (originalRow) {
                const row = normalizeRow(originalRow);
                const tr = document.createElement("tr");
                const date = getRowDate(row);
                const isOnLeave = rowIsOnLeave(row);

                console.log("TIMESHEET LEAVE CHECK:", {
                    date: date,
                    employee_id: row.employee_id,
                    is_on_leave: row.is_on_leave,
                    leave_status: row.leave_status,
                    detected_as_leave: isOnLeave,
                    row: row
                });

                const schedule = row.schedule || buildSchedule(
                    row.start_time || row.startTime,
                    row.end_time || row.endTime
                );

                const totalHours = firstValue(
                    row.total_hours,
                    row.totalHours,
                    row.hours
                );

                const otHours = firstValue(
                    row.ot_hours,
                    row.overtime_hours,
                    row.overtimeHours,
                    row.otHours
                );

                if (isOnLeave) {
                    tr.classList.add("leave-row");

                    tr.style.setProperty(
                        "background-color",
                        "#fee2e2",
                        "important"
                    );

                    tr.style.setProperty(
                        "color",
                        "#991b1b",
                        "important"
                    );

                    tr.innerHTML = `
                        <td>
                            <strong>${escapeHtml(formatDisplayDate(date))}</strong>
                            <br>
                            <span class="leave-status-label">ON LEAVE</span>
                        </td>
                        <td>
                            <span class="leave-cell-label">Approved leave</span>
                        </td>
                        <td><span class="leave-cell-label">—</span></td>
                        <td><span class="leave-cell-label">—</span></td>
                        <td><span class="leave-cell-label">—</span></td>
                        <td><span class="leave-cell-label">—</span></td>
                        <td>—</td>
                        <td>—</td>
                    `;

                    Array.from(tr.cells).forEach(function (cell) {
                        cell.style.setProperty(
                            "background-color",
                            "#fee2e2",
                            "important"
                        );

                        cell.style.setProperty(
                            "color",
                            "#991b1b",
                            "important"
                        );

                        cell.style.setProperty(
                            "border-bottom",
                            "1px solid #fca5a5",
                            "important"
                        );
                    });

                    if (tr.cells[0]) {
                        tr.cells[0].style.setProperty(
                            "border-left",
                            "5px solid #dc2626",
                            "important"
                        );
                    }

                    detailBody.appendChild(tr);
                    return;
                }

                tr.innerHTML = `
                    <td>${escapeHtml(formatDisplayDate(date))}</td>
                    <td><small>${escapeHtml(schedule || "--")}</small></td>
                    <td>${renderAttendanceCell(row, "time_in", date)}</td>
                    <td>${renderAttendanceCell(row, "break_in", date)}</td>
                    <td>${renderAttendanceCell(row, "break_end", date)}</td>
                    <td>${renderAttendanceCell(row, "time_out", date)}</td>
                    <td class="total-hours">${formatHours(totalHours)}</td>
                    <td class="ot-hours">${formatHours(otHours)}</td>
                `;

                detailBody.appendChild(tr);
            });

            if (biometricEnabled) {
                attachScanButtons();
                updateScanButtonAccess();
            }
        }

        function renderAttendanceCell(row, field, date) {
    const value = getAttendanceValue(row, field);

    // Always display saved attendance from the database.
    if (
        value !== null &&
        value !== undefined &&
        String(value).trim() !== ""
    ) {
        return escapeHtml(formatTime12Hour(value));
    }

    // Admin is view-only.
    if (!biometricEnabled) {
        return '<span class="attendance-empty">--</span>';
    }

    const allowed = isCurrentDate(date);

    return `
        <button
            type="button"
            class="biometric-action${allowed ? "" : " scan-disabled"}"
            data-id="${escapeAttr(state.selectedEmployeeId)}"
            data-number="${escapeAttr(state.selectedEmployeeNumber)}"
            data-field="${escapeAttr(field)}"
            data-date="${escapeAttr(date)}"
            ${allowed ? "" : "disabled"}
            title="${
                allowed
                    ? "Verify fingerprint to record today's attendance"
                    : "Scanning is allowed only for today's attendance"
            }"
        >--</button>
    `;
}
                /*
        ======================================================
        BIOMETRIC SCAN BUTTONS
        ======================================================
        */

function attachScanButtons() {
    if (!biometricEnabled || !detailBody) return;

    detailBody
        .querySelectorAll(".biometric-action")
        .forEach(function (button) {
            button.addEventListener("click", async function () {
                if (state.scanInProgress) return;

                const employeeId = button.dataset.id || "";
                const employeeNumber = button.dataset.number || "";
                const field = button.dataset.field || "";
                const date = button.dataset.date || "";

                // Never allow scanning for a date other than today.
                if (!isCurrentDate(date)) {
                    button.disabled = true;
                    button.classList.add("scan-disabled");

                    notifyUser(
                        "Scanning is allowed only for today's attendance.",
                        "info"
                    );

                    return;
                }

                const row = button.closest("tr");

                if (row && row.classList.contains("leave-row")) {
                    notifyUser(
                        "Scanning is disabled because this employee is on approved leave."
                    );
                    return;
                }

                if (!employeeId || !field || !date) {
                    notifyUser(
                        "Missing employee, date, or attendance field."
                    );
                    return;
                }

                await verifyFingerprint(
                    employeeId,
                    employeeNumber,
                    field,
                    date,
                    button
                );
            });
        });
}

        /*
        ======================================================
        FINGERPRINT VERIFICATION
        ======================================================
        */


async function verifyFingerprint(
    employeeId,
    employeeNumber,
    field,
    date,
    button
) {
    // 1. Manager-only restriction.
    if (!biometricEnabled) {
        notifyUser(
            "Biometric scanning is available to managers only."
        );
        return;
    }

    // 2. Allow biometric attendance only for the current date.
    if (typeof isCurrentDate !== "function" || !isCurrentDate(date)) {
        notifyUser(
            "Biometric attendance is allowed only for the current date."
        );

        if (button && button.isConnected) {
            button.disabled = true;
            button.title = "Scanning is available for today only.";
        }

        return;
    }

    // 3. Prevent multiple simultaneous scans.
    if (state.scanInProgress) {
        return;
    }

    state.scanInProgress = true;

    if (button) {
        button.disabled = true;
    }

    try {
        // Recheck the date before starting the scanner.
        if (!isCurrentDate(date)) {
            throw new Error(
                "The selected date is no longer eligible for biometric attendance."
            );
        }

        await resetScanner();

        notifyUser(
            "Place your finger on the scanner.",
            "info"
        );

        // 4. Start fingerprint verification.
        const verifyResponse = await fetch(
            BRIDGE + "/verify",
            {
                method: "POST",
                cache: "no-store",
                headers: {
                    Accept: "application/json"
                }
            }
        );

        const verifyData = await readJson(verifyResponse);

        if (!verifyResponse.ok || verifyData.success === false) {
            throw new Error(
                verifyData.message ||
                "Unable to start fingerprint verification."
            );
        }

        // 5. Wait for fingerprint verification to finish.
        let completed = false;

        for (let attempt = 0; attempt < 60; attempt++) {
            await wait(700);

            const statusResponse = await fetch(
                BRIDGE + "/verify-status",
                {
                    method: "GET",
                    cache: "no-store",
                    headers: {
                        Accept: "application/json"
                    }
                }
            );

            if (!statusResponse.ok) {
                continue;
            }

            const status = await readJson(statusResponse);

            if (status.success === false) {
                throw new Error(
                    status.message ||
                    "Fingerprint verification failed."
                );
            }

            if (
                status.completed === true ||
                status.completed === 1 ||
                status.completed === "true"
            ) {
                completed = true;
                break;
            }
        }

        if (!completed) {
            throw new Error(
                "Fingerprint verification timed out. Please try again."
            );
        }

        // Recheck date after scanning.
        if (!isCurrentDate(date)) {
            throw new Error(
                "Attendance was not recorded because only today's date is allowed."
            );
        }

        // 6. Retrieve the matched employee from the biometric bridge.
        const matchResponse = await fetch(
            BRIDGE + "/match",
            {
                method: "POST",
                cache: "no-store",
                headers: {
                    Accept: "application/json"
                }
            }
        );

        const matchData = await readJson(matchResponse);

        if (!matchResponse.ok || matchData.success !== true) {
            throw new Error(
                matchData.message ||
                "Fingerprint not recognized."
            );
        }

        // 7. Collect possible employee identifiers returned by the bridge.
        const matchedIdentifiers = [
            matchData.employee_id,
            matchData.employeeId,
            matchData.employee_number,
            matchData.employeeNumber,
            matchData.user_id,
            matchData.userId,
            matchData.pin
        ]
            .filter(function (value) {
                return (
                    value !== null &&
                    value !== undefined &&
                    String(value).trim() !== ""
                );
            })
            .map(function (value) {
                return String(value).trim();
            });

        if (matchedIdentifiers.length === 0) {
            console.error(
                "BIOMETRIC MATCH RESPONSE:",
                matchData
            );

            throw new Error(
                "The biometric bridge did not return a matched employee identifier."
            );
        }

        // 8. Compare the fingerprint identity with the selected employee.
        const acceptedIdentifiers = [
            employeeId,
            employeeNumber
        ]
            .filter(function (value) {
                return (
                    value !== null &&
                    value !== undefined &&
                    String(value).trim() !== ""
                );
            })
            .map(function (value) {
                return String(value).trim();
            });

        const matched = matchedIdentifiers.some(
            function (matchedId) {
                return acceptedIdentifiers.some(
                    function (acceptedId) {
                        return sameEmployeeId(
                            matchedId,
                            acceptedId
                        );
                    }
                );
            }
        );

        if (!matched) {
            console.error(
                "BIOMETRIC IDENTITY MISMATCH:",
                {
                    matchedIdentifiers: matchedIdentifiers,
                    selectedEmployeeId: employeeId,
                    selectedEmployeeNumber: employeeNumber,
                    bridgeResponse: matchData
                }
            );

            throw new Error(
                "Fingerprint does not match the selected employee. " +
                "No attendance was recorded. Check the employee ID " +
                "or employee number registered in the biometric bridge."
            );
        }

        // Final client-side checks before saving attendance.
        if (!isCurrentDate(date)) {
            throw new Error(
                "Attendance was not recorded. Only today's date is allowed."
            );
        }

        // 9. Save attendance only after identity verification.
        const result = await saveAttendance(
            employeeId,
            field,
            date
        );

        if (!result || result.success !== true) {
            const message = String(
                result && result.message
                    ? result.message
                    : ""
            );

            // Handle an already-recorded Time In.
            if (
                field === "time_in" &&
                /time[\s-]*in already recorded/i.test(message)
            ) {
                notifyUser(
                    "Time In is already recorded. Refreshing saved attendance.",
                    "info"
                );

                await loadEmployeeTimesheet();
                return;
            }

            // Handle approved leave.
            if (
                result &&
                (
                    result.is_on_leave === true ||
                    isTruthyFlag(result.is_on_leave)
                )
            ) {
                notifyUser(
                    "This employee is on approved leave. Attendance was not recorded."
                );

                await loadEmployeeTimesheet();
                return;
            }

            throw new Error(
                message || "Attendance was not saved."
            );
        }

        // 10. Reload saved values from the database.
        notifyUser(
            result.message ||
            "Attendance recorded successfully.",
            "success"
        );

        await loadEmployeeTimesheet();

    } catch (error) {
        console.error(
            "BIOMETRIC ERROR:",
            error
        );

        logError(
            "BIOMETRIC ERROR:",
            error
        );

        notifyUser(
            error && error.message
                ? error.message
                : "Biometric scanning failed."
        );

    } finally {
        state.scanInProgress = false;

        // Keep past/future-date buttons disabled.
        if (button && button.isConnected) {
            const canScanToday =
                biometricEnabled &&
                typeof isCurrentDate === "function" &&
                isCurrentDate(date);

            button.disabled = !canScanToday;

            if (!canScanToday) {
                button.title =
                    "Biometric scanning is available for today only.";
            }
        }

        try {
            await resetScanner();
        } catch (resetError) {
            console.error(
                "SCANNER RESET ERROR:",
                resetError
            );
        }
    }
}


        /*
        ======================================================
        EMPLOYEE ID COMPARISON
        ======================================================
        */

        function sameEmployeeId(left, right) {
            const a = String(left ?? "").trim();
            const b = String(right ?? "").trim();

            if (!a || !b) return false;
            if (a === b) return true;

            if (/^\d+$/.test(a) && /^\d+$/.test(b)) {
                try {
                    return BigInt(a) === BigInt(b);
                } catch (error) {
                    return false;
                }
            }

            return false;
        }

        /*
        ======================================================
        SAVE ATTENDANCE TO PHP API
        ======================================================
        */

        async function saveAttendance(employeeId, field, date) {
            const response = await fetch(
                API + "?action=scan",
                {
                    method: "POST",
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json"
                    },
                    body: JSON.stringify({
                        employee_id: employeeId,
                        type: field,
                        field: field,
                        attendance_date: date,
                        date: date
                    })
                }
            );

            // Parse the API response even for HTTP 409.
            return await readJson(response, true);
        }

        /*
        ======================================================
        RESET BIOMETRIC SCANNER
        ======================================================
        */

        async function resetScanner() {
            try {
                await fetch(BRIDGE + "/reset", {
                    method: "POST",
                    cache: "no-store",
                    headers: {
                        Accept: "application/json"
                    }
                });
            } catch (error) {
                console.warn("BIOMETRIC RESET ERROR:", error);
            }
        }

        /*
        ======================================================
        WEEK NAVIGATION
        ======================================================
        */

        function changeWeek(days) {
            state.weekStart = addDays(state.weekStart, days);

            updateWeekUI();

            if (
                modal &&
                modal.classList.contains("is-open") &&
                state.selectedEmployeeId
            ) {
                setModalEmployeeHeader();
                setDetailLoading("Loading timesheet for selected week...");
                loadEmployeeTimesheet();
            }
        }

        function updateWeekUI() {
            const range = formatDateRange(state.weekStart);

            if (weekLabel) {
                weekLabel.textContent = range;
            }

            if (modalWeekLabel) {
                modalWeekLabel.textContent = range;
            }
        }

        /*
        ======================================================
        LOADING MESSAGES
        ======================================================
        */

        function setEmployeeLoading(message) {
            if (!employeeBody) return;

            employeeBody.innerHTML = `
                <tr>
                    <td colspan="5">${escapeHtml(message)}</td>
                </tr>
            `;
        }

        function setDetailLoading(message) {
            if (!detailBody) return;

            detailBody.innerHTML = `
                <tr>
                    <td colspan="8">${escapeHtml(message)}</td>
                </tr>
            `;
        }

        /*
        ======================================================
        JSON RESPONSE HANDLING
        ======================================================
        */

        async function readJson(response, allowHttpError) {
            const text = await response.text();
            let data;

            try {
                data = text ? JSON.parse(text) : null;
            } catch (error) {
                console.error(
                    "INVALID JSON RESPONSE:",
                    response.status,
                    text
                );

                throw new Error(
                    "The server returned invalid JSON (HTTP " +
                    response.status +
                    "). Check the PHP error log."
                );
            }

            if (!data || typeof data !== "object") {
                throw new Error(
                    "The server returned an empty or invalid response."
                );
            }

            // Allow the caller to handle JSON errors from HTTP 409 scans.
            if (!response.ok && !allowHttpError) {
                throw new Error(
                    data.message ||
                    "Request failed (HTTP " + response.status + ")."
                );
            }

            return data;
        }
                /*
        ======================================================
        DATE HELPERS
        ======================================================
        */

        function getMonday(date) {
            const result = new Date(date);
            result.setHours(0, 0, 0, 0);

            const day = result.getDay();

            result.setDate(
                result.getDate() + (day === 0 ? -6 : 1 - day)
            );

            return result;
        }

        function addDays(date, days) {
            const result = new Date(date);
            result.setDate(result.getDate() + days);
            return result;
        }

        function formatISO(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, "0");
            const day = String(date.getDate()).padStart(2, "0");

            return year + "-" + month + "-" + day;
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

        function formatDisplayDate(value) {
            if (!value) return "--";

            const text = String(value).slice(0, 10);
            const parts = text.split("-");

            if (parts.length !== 3) return text;

            const date = new Date(
                Number(parts[0]),
                Number(parts[1]) - 1,
                Number(parts[2])
            );

            if (Number.isNaN(date.getTime())) return text;

            return date.toLocaleDateString("en-US", {
                month: "short",
                day: "2-digit",
                year: "numeric"
            });
        }

        /*
        ======================================================
        TIME HELPERS
        ======================================================
        */

        function formatTime12Hour(value) {
            if (
                value === null ||
                value === undefined ||
                String(value).trim() === ""
            ) {
                return "--";
            }

            let text = String(value).trim();

            if (text.includes("T")) {
                text = text.split("T")[1];
            } else if (text.includes(" ")) {
                text = text.split(" ")[1];
            }

            text = text.replace(/Z$/i, "").trim();

            if (/AM|PM/i.test(text)) {
                return text.toUpperCase().replace(/\s+/g, " ").trim();
            }

            const match = text.match(
                /^(\d{1,2}):(\d{2})(?::(\d{2}))?/
            );

            if (!match) return text;

            let hour = Number(match[1]);
            const minute = match[2];

            if (!Number.isFinite(hour) || hour < 0 || hour > 23) {
                return text;
            }

            const period = hour >= 12 ? "PM" : "AM";
            hour = hour % 12 || 12;

            return hour + ":" + minute + " " + period;
        }

        function buildSchedule(start, end) {
            if (!start && !end) return "--";

            return (
                formatTime12Hour(start) +
                " - " +
                formatTime12Hour(end)
            );
        }

        function formatHours(value) {
            const number = Number(value ?? 0);

            return Number.isFinite(number)
                ? number.toFixed(2)
                : "0.00";
        }

        function wait(milliseconds) {
            return new Promise(function (resolve) {
                setTimeout(resolve, milliseconds);
            });
        }

        /*
        ======================================================
        HTML ESCAPING
        ======================================================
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
    }

    /*
    ==========================================================
    INITIALIZE WHEN DOM IS READY
    ==========================================================
    */

    if (document.readyState === "loading") {
        document.addEventListener(
            "DOMContentLoaded",
            initTimesheet,
            { once: true }
        );
    } else {
        initTimesheet();
    }
})();