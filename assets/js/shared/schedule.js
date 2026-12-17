/* ==========================================================
   RAM-YUM WMS
   SHARED SCHEDULE SYSTEM

   FEATURES
   ----------------------------------------------------------
   ✓ Weekly navigation
   ✓ Monday-Sunday date headers
   ✓ Dynamic week range
   ✓ Admin branch filter
   ✓ Manager branch restriction
   ✓ AM / NOON / PM / REST
   ✓ Two relievers per employee
   ✓ Reliever selector
   ✓ Reliever replacement
   ✓ Backend-connected reliever assignment
   ✓ Schedule reload after changes
========================================================== */


/* ==========================================================
   GLOBAL STATE
========================================================== */

let currentDate = new Date();

let scheduleData = [];

let selectedBranch = "";

let activeScheduleCell = null;

// Prevent duplicate reliever submissions from repeated clicks.
const relieverAssignmentsInProgress = new Set();

/* ==========================================================
   API
========================================================== */

const scheduleRole =
(
    document.body.dataset.role
    ||
    document.querySelector("[data-role]")?.dataset.role
    ||
    document.querySelector(".shared-schedule")?.dataset.role
    ||
    document.querySelector(".schedule-wrapper")?.dataset.role
    ||
    ""
).toLowerCase();


const isAdmin =
    scheduleRole === "admin";


const isManager =
    scheduleRole === "manager";


const scheduleAPI =
    isAdmin
    ?
    "../api/admin/schedule.php"
    :
    "../api/manager/schedule.php";


console.log(
    "SCHEDULE ROLE:",
    scheduleRole
);


console.log(
    "SCHEDULE API:",
    scheduleAPI
);


/* ==========================================================
   DATE FUNCTIONS
========================================================== */

function formatDate(date)
{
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

    return (
        year +
        "-" +
        month +
        "-" +
        day
    );
}


/* ==========================================================
   GET MONDAY
========================================================== */

function getWeekStart(date)
{
    const result =
        new Date(date);

    const day =
        result.getDay();

    const diff =
        result.getDate()
        -
        day
        +
        (
            day === 0
            ?
            -6
            :
            1
        );

    result.setDate(
        diff
    );

    return result;
}


/* ==========================================================
   GET WEEK END
========================================================== */

function getWeekEnd(date)
{
    const start =
        getWeekStart(date);

    const end =
        new Date(start);

    end.setDate(
        start.getDate() + 6
    );

    return end;
}


/* ==========================================================
   WEEK LABEL
========================================================== */

function updateWeekLabel()
{
    const label =
        document.getElementById(
            "scheduleWeekLabel"
        );

    const start =
        getWeekStart(
            currentDate
        );

    const end =
        getWeekEnd(
            currentDate
        );


    if(label)
    {
        label.textContent =
            start.toLocaleDateString(
                "en-US",
                {
                    month: "short",
                    day: "numeric"
                }
            )
            +
            " - "
            +
            end.toLocaleDateString(
                "en-US",
                {
                    month: "short",
                    day: "numeric",
                    year: "numeric"
                }
            );
    }


    updateCalendarHeaders();
}


/* ==========================================================
   UPDATE MONDAY-SUNDAY HEADER DATES
========================================================== */

function updateCalendarHeaders()
{
    const weekStart =
        getWeekStart(
            currentDate
        );


    const headers = [

        "header-mon",
        "header-tue",
        "header-wed",
        "header-thu",
        "header-fri",
        "header-sat",
        "header-sun"

    ];


    headers.forEach(
        (id, index) =>
        {
            const element =
                document.getElementById(
                    id
                );


            if(!element)
            {
                return;
            }


            const date =
                new Date(
                    weekStart
                );


            date.setDate(
                weekStart.getDate()
                +
                index
            );


            element.textContent =
                date.getDate();
        }
    );


    /*
     * ALSO SUPPORT HEADERS USING
     * data-day-index
     */

    document
        .querySelectorAll(
            "[data-day-index]"
        )
        .forEach(
            element =>
            {
                const index =
                    parseInt(
                        element.dataset.dayIndex
                    );


                if(
                    Number.isNaN(index)
                )
                {
                    return;
                }


                const date =
                    new Date(
                        weekStart
                    );


                date.setDate(
                    weekStart.getDate()
                    +
                    index
                );


                element.textContent =
                    date.getDate();
            }
        );
}


/* ==========================================================
   WEEK NAVIGATION
========================================================== */

function changeWeek(direction)
{
    currentDate.setDate(
        currentDate.getDate()
        +
        (
            direction * 7
        )
    );


    updateWeekLabel();

    loadSchedule();
}


/* ==========================================================
   LOAD SCHEDULE
========================================================== */

async function loadSchedule()
{
    const tableBody =
        document.getElementById(
            "scheduleTableBody"
        );


    if(!tableBody)
    {
        console.error(
            "scheduleTableBody not found"
        );

        return;
    }


    tableBody.innerHTML = `

        <tr>

            <td
                colspan="8"
                style="
                    text-align:center;
                    padding:30px;
                "
            >

                Loading schedule...

            </td>

        </tr>

    `;


    const week =
        formatDate(
            getWeekStart(
                currentDate
            )
        );


    let url =
        scheduleAPI
        +
        "?action=schedule"
        +
        "&weekStart="
        +
        encodeURIComponent(
            week
        );


    /*
     * ADMIN BRANCH FILTER
     */

    if(
        isAdmin
        &&
        selectedBranch
    )
    {
        url +=
            "&branch_id="
            +
            encodeURIComponent(
                selectedBranch
            );
    }


    console.log(
        "LOADING SCHEDULE:",
        url
    );


    try
    {
        const response =
            await fetch(
                url,
                {
                    credentials:
                        "same-origin"
                }
            );


        const result =
            await response.json();


        console.log(
            "SCHEDULE RESPONSE:",
            result
        );


        if(
            !result.success
        )
        {
            console.error(
                result.message
            );


            scheduleData =
                [];


            renderSchedule(
                []
            );


            return;
        }


        scheduleData =
            result.schedule
            ||
            result.data
            ||
            [];


        console.log(
            "SCHEDULE DATA:",
            scheduleData
        );


        renderSchedule(
            scheduleData
        );


        updateWeekLabel();


    }
    catch(error)
    {
        console.error(
            "Schedule loading error:",
            error
        );


        scheduleData =
            [];


        renderSchedule(
            []
        );
    }
}


/* ==========================================================
   RENDER SCHEDULE
========================================================== */

function renderSchedule(data)
{
    const tableBody =
        document.getElementById(
            "scheduleTableBody"
        );


    if(!tableBody)
    {
        return;
    }


    tableBody.innerHTML =
        "";


    if(
        !data
        ||
        data.length === 0
    )
    {
        showEmptySchedule();

        return;
    }


    const weekStart =
        getWeekStart(
            currentDate
        );


    data.forEach(
        employee =>
        {

            const row =
                document.createElement(
                    "tr"
                );


            /* ==================================================
               EMPLOYEE COLUMN
            ================================================== */

            const employeeCell =
                document.createElement(
                    "td"
                );


            employeeCell.className =
                "employee-cell";


            employeeCell.dataset.employee =
                employee.employee_id;


            const initials =
                (
                    employee.first_name?.charAt(0)
                    ||
                    ""
                )
                +
                (
                    employee.last_name?.charAt(0)
                    ||
                    ""
                );


            /*
             * SHOW RELIEVERS ONLY IF THIS EMPLOYEE
             * ACTUALLY HAS A GENERATED SCHEDULE
             * IN THE CURRENT WEEK.
             *
             * IMPORTANT:
             * The API may return the employee + relievers
             * even when the 7 schedule cells are still empty.
             * In that case, relievers must NOT be displayed.
             */

            const hasGeneratedSchedule =
                Array.isArray(employee.days)
                &&
                employee.days.some(
                    day =>
                        day
                        &&
                        (
                            day.schedule_id
                            ||
                            day.shift
                            ||
                            day.shift_type
                            ||
                            day.start
                            ||
                            day.start_time
                            ||
                            day.end
                            ||
                            day.end_time
                        )
                );


            /*
             * EXACTLY TWO RELIEVERS
             * ONLY WHEN A SCHEDULE EXISTS.
             */

            const reliever1 =
                hasGeneratedSchedule
                ?
                (
                    employee.relievers?.[0]
                    ||
                    null
                )
                :
                null;


            const reliever2 =
                hasGeneratedSchedule
                ?
                (
                    employee.relievers?.[1]
                    ||
                    null
                )
                :
                null;


            employeeCell.innerHTML = `

                <div
                    class="employee-logo-wrapper"
                    data-id="${employee.employee_id}"
                >

                    ${
                        reliever1
                        ?
                        `
                        <div
                            class="
                                reliever-logo
                                reliever-one
                            "
                            data-id="
                                ${reliever1.employee_id}
                            "
                            title="
                                ${reliever1.first_name}
                                ${reliever1.last_name}
                            "
                        >

                            ${
                                (
                                    reliever1.first_name
                                    ?.charAt(0)
                                    ||
                                    ""
                                )
                            }

                            ${
                                (
                                    reliever1.last_name
                                    ?.charAt(0)
                                    ||
                                    ""
                                )
                            }

                        </div>
                        `
                        :
                        ""
                    }


                    ${
                        reliever2
                        ?
                        `
                        <div
                            class="
                                reliever-logo
                                reliever-two
                            "
                            data-id="
                                ${reliever2.employee_id}
                            "
                            title="
                                ${reliever2.first_name}
                                ${reliever2.last_name}
                            "
                        >

                            ${
                                (
                                    reliever2.first_name
                                    ?.charAt(0)
                                    ||
                                    ""
                                )
                            }

                            ${
                                (
                                    reliever2.last_name
                                    ?.charAt(0)
                                    ||
                                    ""
                                )
                            }

                        </div>
                        `
                        :
                        ""
                    }


                    <div
                        class="employee-logo"
                    >

                        ${initials.toUpperCase()}

                    </div>

                </div>


                <div
                    class="employee-name"
                >

                    ${employee.first_name || ""}

                    ${employee.last_name || ""}

                </div>

            `;


            row.appendChild(
                employeeCell
            );


            /* ==================================================
               MONDAY - SUNDAY
            ================================================== */

            for(
                let i = 0;
                i < 7;
                i++
            )
            {

                const currentDay =
                    new Date(
                        weekStart
                    );


                currentDay.setDate(
                    weekStart.getDate()
                    +
                    i
                );


                const dateKey =
                    formatDate(
                        currentDay
                    );


                const dayData =
                    (
                        employee.days
                        ||
                        []
                    ).find(
                        day =>
                            day.date
                            &&
                            day.date
                                .substring(
                                    0,
                                    10
                                )
                            ===
                            dateKey
                    );


                const cell =
                    document.createElement(
                        "td"
                    );


                cell.className =
                    "schedule-cell";


                cell.dataset.employee =
                    employee.employee_id;


                cell.dataset.date =
                    dateKey;


                /*
                 * SCHEDULE ID
                 */

                if(dayData)
                {
                    cell.dataset.scheduleId =
                        dayData.schedule_id
                        ||
                        "";
                }


                /* ==================================================
                   LEAVE
                ================================================== */

                if(
                    dayData
                    &&
                    dayData.status ===
                        "Leave"
                )
                {

                    cell.innerHTML = `

                        <div
                            class="leave-card"
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-person-circle-xmark
                                "
                            ></i>

                            <span>
                                ON LEAVE
                            </span>

                            <small>
                                ${
                                    dayData.leave_type
                                    ||
                                    ""
                                }
                            </small>

                        </div>

                    `;
                }


                /* ==================================================
                   REST DAY
                ================================================== */

                else if(
                    dayData
                    &&
                    (
                        dayData.shift ===
                            "REST"
                        ||
                        dayData.shift_type_id ===
                            4
                        ||
                        dayData.status ===
                            "Rest Day"
                    )
                )
                {

                    cell.innerHTML = `

                        <div
                            class="schedule-card rest-day"
                        >

                            <div
                                class="shift-name"
                            >
                                REST
                            </div>

                            <div
                                class="shift-time"
                            >
                                Rest Day
                            </div>

                        </div>

                    `;
                }


                /* ==================================================
                   NORMAL SHIFT
                ================================================== */

                else if(
                    dayData
                    &&
                    (
                        dayData.shift
                        ||
                        dayData.start
                        ||
                        dayData.end
                    )
                )
                {

                    cell.innerHTML =
                        createScheduleCard(
                            dayData
                        );
                }


                else
                {
                    cell.innerHTML =
                        "";
                }


                row.appendChild(
                    cell
                );
            }


            tableBody.appendChild(
                row
            );
        }
    );


    enableScheduleCells();

    enableEmployeeReliever();
}


/* ==========================================================
   SCHEDULE CARD
========================================================== */

function createScheduleCard(day)
{
    if(!day)
    {
        return "";
    }


    const shift =
        day.shift
        ||
        day.shift_type
        ||
        "";


    const start =
        formatTime(
            day.start
            ||
            day.start_time
        );


    const end =
        formatTime(
            day.end
            ||
            day.end_time
        );


    return `

        <div
            class="schedule-card"
            data-shift="${shift}"
        >

            <div
                class="shift-name"
            >

                ${shift}

            </div>


            <div
                class="shift-time"
            >

                ${start}

                -

                ${end}

            </div>

        </div>

    `;
}


/* ==========================================================
   FORMAT TIME
========================================================== */

function formatTime(time)
{
    if(!time)
    {
        return "";
    }


    const parts =
        String(time).split(":");


    let hour =
        parseInt(
            parts[0],
            10
        );


    const minute =
        parts[1]
        ||
        "00";


    const suffix =
        hour >= 12
        ?
        "PM"
        :
        "AM";


    hour =
        hour % 12
        ||
        12;


    return (
        hour
        +
        ":"
        +
        minute
        +
        " "
        +
        suffix
    );
}


/* ==========================================================
   SCHEDULE CELL CLICK
========================================================== */

function enableScheduleCells()
{
    document
        .querySelectorAll(
            ".schedule-cell"
        )
        .forEach(
            cell =>
            {

                cell.onclick =
                    function()
                    {

                        activeScheduleCell =
                            cell;


                        console.log(
                            "SCHEDULE CELL:",
                            {
                                employee:
                                    cell.dataset.employee,

                                date:
                                    cell.dataset.date,

                                schedule_id:
                                    cell.dataset.scheduleId
                            }
                        );

                    };

            }
        );
}


/* ==========================================================
   RELIEVER SYSTEM
========================================================== */

function enableEmployeeReliever()
{
    /*
     * MAIN EMPLOYEE LOGO
     */

    document
        .querySelectorAll(
            ".employee-logo-wrapper"
        )
        .forEach(
            wrapper =>
            {

                wrapper.onclick =
                    function(event)
                    {
                        event.stopPropagation();


                        const employeeID =
                            wrapper.dataset.id;


                        showRelieverSelector(
                            employeeID,
                            wrapper
                        );
                    };

            }
        );


    /*
     * RELIEVER LOGOS
     */

    document
        .querySelectorAll(
            ".reliever-logo"
        )
        .forEach(
            logo =>
            {

                logo.onclick =
                    function(event)
                    {
                        event.stopPropagation();


                        const relieverID =
                            this.dataset.id;


                        const employeeCell =
                            this.closest(
                                ".employee-cell"
                            );


                        const employeeID =
                            employeeCell
                            ?.dataset
                            ?.employee;


                        console.log(
                            "RELIEVER CLICKED:",
                            {
                                employeeID,
                                relieverID
                            }
                        );


                        showRelieverSelector(
                            employeeID,
                            employeeCell
                        );
                    };

            }
        );
}



/* ==========================================================
   RELIEVER SELECTOR — SELECT APPROVED LEAVE DATE FIRST
========================================================== */

function showRelieverSelector(employeeID, target) {
    document.querySelector(".reliever-panel")?.remove();

    const employee = scheduleData.find(
        item => String(item.employee_id) === String(employeeID)
    );

    if (!employee) {
        showAlert("Employee schedule was not found.");
        return;
    }

    const days = Array.isArray(employee.days) ? employee.days : [];

    // Only show dates identified by the API as Leave.
const leaveDays = days.filter(day => {
    const status = String(
        day.status || day.schedule_status || ""
    ).trim().toLowerCase();

    return status === "leave"
        && day.schedule_id
        && day.date
        && !(
            day.reliever_assigned === true ||
            Number(day.reliever_assigned) === 1
        );
});

    if (!leaveDays.length) {
        showAlert(
            "Walang approved leave date na may generated schedule para sa employee na ito."
        );
        return;
    }

    const panel = document.createElement("div");
    panel.className = "reliever-panel";

    const title = document.createElement("div");
    title.className = "selector-title";
    title.textContent = "Select Approved Leave Date";
    panel.appendChild(title);

    const dateSelect = document.createElement("select");
    dateSelect.className = "reliever-date-select";
    dateSelect.style.cssText =
        "width:100%;padding:10px;margin:10px 0;border-radius:6px;";

    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.textContent = "-- Choose leave date --";
    dateSelect.appendChild(placeholder);

    leaveDays.forEach(day => {
        const dateValue = String(day.date).substring(0, 10);
        const option = document.createElement("option");
        option.value = String(day.schedule_id);
        option.dataset.date = dateValue;
        option.textContent = dateValue;
        dateSelect.appendChild(option);
    });

    panel.appendChild(dateSelect);

    const relieverTitle = document.createElement("div");
    relieverTitle.className = "selector-title";
    relieverTitle.textContent = "Select Reliever";
    panel.appendChild(relieverTitle);

    const relieverContainer = document.createElement("div");
    relieverContainer.className = "reliever-options";
    panel.appendChild(relieverContainer);

    const relievers = Array.isArray(employee.relievers)
        ? employee.relievers.slice(0, 2)
        : [];

    if (!relievers.length) {
        const empty = document.createElement("div");
        empty.className = "no-relievers";
        empty.textContent = "No relievers available.";
        relieverContainer.appendChild(empty);
    }

    relievers.forEach(reliever => {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "reliever-option";
        button.disabled = true;

        const initials = document.createElement("span");
        initials.className = "reliever-option-logo";
        initials.textContent =
            (reliever.first_name?.charAt(0) || "") +
            (reliever.last_name?.charAt(0) || "");

        const name = document.createElement("span");
        name.textContent =
            `${reliever.first_name || ""} ${reliever.last_name || ""}`.trim();

        button.append(initials, name);

        button.addEventListener("click", async () => {
            const selectedOption =
                dateSelect.options[dateSelect.selectedIndex];

            const scheduleID = dateSelect.value;
            const selectedDate = selectedOption?.dataset?.date || "";

            if (!scheduleID || !selectedDate) {
                showAlert("Piliin muna ang approved leave date.");
                return;
            }

            const confirmed = confirm(
                `Assign ${name.textContent} as reliever on ${selectedDate}?`
            );

            if (!confirmed) return;

            panel.remove();

            await assignReliever(
                employeeID,
                reliever.employee_id,
                scheduleID,
                selectedDate
            );
        });

        relieverContainer.appendChild(button);
    });

    dateSelect.addEventListener("change", () => {
        const hasDate = Boolean(dateSelect.value);
        relieverContainer
            .querySelectorAll("button.reliever-option")
            .forEach(button => {
                button.disabled = !hasDate;
            });
    });

    const closeButton = document.createElement("button");
    closeButton.type = "button";
    closeButton.className = "reliever-close";
    closeButton.textContent = "Cancel";
    closeButton.addEventListener("click", () => panel.remove());
    panel.appendChild(closeButton);

    document.body.appendChild(panel);

    positionSelector(
        panel,
        target?.querySelector(".employee-logo") || target
    );
}


/* ==========================================================
   ASSIGN RELIEVER — EXACT SCHEDULE DATE ONLY
========================================================== */

async function assignReliever(
    employeeID,
    newEmployeeID,
    scheduleID,
    selectedDate
) {
    if (!employeeID || !newEmployeeID || !scheduleID || !selectedDate) {
        showAlert("Missing employee, reliever, schedule, or date.");
        return;
    }
const assignmentKey = String(scheduleID);

if (relieverAssignmentsInProgress.has(assignmentKey)) {
    showAlert("A reliever assignment for this schedule is already being processed.");
    return;
}

relieverAssignmentsInProgress.add(assignmentKey);
    try {
    const response = await fetch(
        `${scheduleAPI}?action=assign_reliever`,
        {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                schedule_id: Number(scheduleID),
                employee_id: String(employeeID),
                new_employee_id: String(newEmployeeID),
                date: String(selectedDate)
            })
        }
    );

    const result = await response.json();

    if (!response.ok || !result.success) {
        showAlert(
            result.message || "Failed to assign reliever."
        );
        return;
    }

    showAlert(
        result.message || "Reliever assigned successfully."
    );

    await loadSchedule();

} catch (error) {
    console.error("Assign reliever error:", error);

    showAlert(
        "Unable to assign reliever. Check the API response and PHP error log."
    );

} finally {
    relieverAssignmentsInProgress.delete(String(scheduleID));
}
}



/* ==========================================================
   RELIEVER PANEL POSITION
========================================================== */

function positionSelector(
    panel,
    target
)
{
    if(
        !panel
        ||
        !target
    )
    {
        return;
    }


    const rect =
        target.getBoundingClientRect();


    panel.style.position =
        "fixed";


    panel.style.top =
        (
            rect.bottom
            +
            8
        )
        +
        "px";


    panel.style.left =
        rect.left
        +
        "px";


    panel.style.zIndex =
        "999999";
}


/* ==========================================================
   EMPTY SCHEDULE
========================================================== */

function showEmptySchedule()
{
    const tableBody =
        document.getElementById(
            "scheduleTableBody"
        );


    if(!tableBody)
    {
        return;
    }


    tableBody.innerHTML = `

        <tr>

            <td
                colspan="8"
                style="
                    text-align:center;
                    padding:40px;
                "
            >

                <i
                    class="
                        fa-solid
                        fa-calendar-xmark
                    "
                ></i>

                <br><br>

                No schedule available
                for this week.

            </td>

        </tr>

    `;
}


/* ==========================================================
   ADMIN BRANCH FILTER
========================================================== */

async function loadBranchFilter()
{
    if(!isAdmin)
    {
        return;
    }


    const branchSelect =
        document.getElementById(
            "scheduleBranchFilter"
        );


    if(!branchSelect)
    {
        return;
    }


    try
    {
        const response =
            await fetch(
                "../api/admin/schedule.php?action=branches",
                {
                    credentials:
                        "same-origin"
                }
            );


        const result =
            await response.json();


        if(
            !result.success
        )
        {
            return;
        }


        const branches =
            result.branches
            ||
            result.data
            ||
            [];


        branchSelect.innerHTML = `

            <option value="">
                All Branches
            </option>

        `;


        branches.forEach(
            branch =>
            {
                const option =
                    document.createElement(
                        "option"
                    );


                option.value =
                    branch.branch_id;


                option.textContent =
                    branch.branch_name;


                branchSelect.appendChild(
                    option
                );
            }
        );


        branchSelect.onchange =
            function()
            {
                selectedBranch =
                    this.value;


                loadSchedule();
            };
    }
    catch(error)
    {
        console.error(
            "Branch filter error:",
            error
        );
    }
}


/* ==========================================================
   GENERATE SCHEDULE
========================================================== */

async function generateSchedule()
{
    if(
        !isAdmin
        &&
        !isManager
    )
    {
        return;
    }


    const weekStart =
        formatDate(
            getWeekStart(
                currentDate
            )
        );


    try
    {
        const response =
            await fetch(
                scheduleAPI
                +
                "?action=generate",
                {
                    method: "POST",

                    credentials:
                        "same-origin",

                    headers:
                    {
                        "Content-Type":
                            "application/json"
                    },

                    body:
                        JSON.stringify({

                            weekStart:
                                weekStart,

                            branch_id:
                                selectedBranch
                                ||
                                null

                        })
                }
            );


        const result =
            await response.json();


        console.log(
            "GENERATE RESULT:",
            result
        );


        if(
            !result.success
        )
        {
            showAlert(
                result.message
                ||
                "Failed to generate schedule."
            );

            return;
        }


        await loadSchedule();


    }
    catch(error)
    {
        console.error(
            "Generate schedule error:",
            error
        );


        showAlert(
            "Unable to generate schedule."
        );
    }
}


/* ==========================================================
   DOM READY
========================================================== */

document.addEventListener(
    "DOMContentLoaded",
    function()
    {

        console.log(
            "SCHEDULE DOM READY"
        );


        /*
         * INITIAL WEEK
         */

        currentDate =
            new Date();


        updateWeekLabel();


        /*
         * LOAD SCHEDULE
         */

        loadSchedule();


        /*
         * ADMIN BRANCHES
         */

        loadBranchFilter();


        /*
         * PREVIOUS WEEK
         */

        const previousBtn =
            document.getElementById(
                "previousScheduleWeek"
            );


        if(previousBtn)
        {
            previousBtn.onclick =
                function(event)
                {
                    event.preventDefault();

                    changeWeek(
                        -1
                    );
                };
        }


        /*
         * NEXT WEEK
         */

        const nextBtn =
            document.getElementById(
                "nextScheduleWeek"
            );


        if(nextBtn)
        {
            nextBtn.onclick =
                function(event)
                {
                    event.preventDefault();

                    changeWeek(
                        1
                    );
                };
        }


        /*
         * GENERATE BUTTON
         */

        const generateBtn =
            document.getElementById(
                "generateScheduleBtn"
            );


        if(generateBtn)
        {
            generateBtn.onclick =
                function(event)
                {
                    event.preventDefault();

                    generateSchedule();
                };
        }


        /*
         * EXPOSE FUNCTIONS
         */

        window.loadSchedule =
            loadSchedule;


        window.changeWeek =
            changeWeek;


        window.generateSchedule =
            generateSchedule;


        window.getWeekStart =
            getWeekStart;


        window.formatDate =
            formatDate;


        window.scheduleState =
        {
            role:
                scheduleRole,

            API:
                scheduleAPI,

            currentDate:
                currentDate,

            scheduleData:
                scheduleData,

            selectedBranch:
                selectedBranch
        };

    }
);