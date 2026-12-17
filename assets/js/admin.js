/*---===ADMIN DASHBOARD===---*/
document.addEventListener(
"DOMContentLoaded",
async()=>{
    const dashboard =
    document.getElementById(
        "adminDashboard"
    );
    if(!dashboard)
    return;
    await syncAttendance();
    loadAdminDashboard();
});
async function syncAttendance(){
    try{
        const response =
        await fetch(
            "../api/admin/attendance.php?action=sync"
        );
        const data =
        await response.json();
        console.log(
            "ATTENDANCE SYNC",
            data
        );
    }
    catch(error){
        console.error(
            "Attendance Sync Error",
            error
        );
    }
}
function loadAdminDashboard(){
    fetch(
        "../api/admin/dashboard.php?action=summary"
    )
    .then(response=>response.json())
    .then(data=>{
        console.log(
            "ADMIN DASHBOARD DATA",
            data
        );
        if(!data.success)
        return;
        const info=data.data;
        updateDashboardValue(
            "totalEmployees",
            info.employees
        );
        updateDashboardValue(
            "presentToday",
            info.attendance.present
        );
        updateDashboardValue(
            "lateToday",
            info.attendance.late
        );
        updateDashboardValue(
            "leaveToday",
            info.leave.today
        );
        updateDashboardValue(
            "pendingLeave",
            info.leave.pending
        );
        updateDashboardValue(
            "totalHours",
            info.timesheet.hours
        );
    })
    .catch(error=>{
        console.error(
            "Dashboard Error",
            error
        );
    });
}
function updateDashboardValue(
    id,
    value
){
    const element =
    document.getElementById(id);
    if(element){
        animateNumber(
            element,
            value
        );
    }
}
function animateNumber(
    element,
    target
){
    let start=0;
    let duration=800;
    let step =
    target / (duration/16);
    let timer =
    setInterval(()=>{
        start += step;
        if(start>=target){
            start=target;
            clearInterval(timer);
        }
        element.textContent =
        Math.floor(start);
    },16);
}
/*---===TIME AND ATTENDANCE PAGE===---*/
document.addEventListener(
"DOMContentLoaded",
()=>{
    /*ADMIN SIDEBAR*/
    const adminLinks =
    document.querySelectorAll(
        ".admin-nav a"
    );
    adminLinks.forEach(link=>{
        link.addEventListener(
            "click",
        ()=>{
            adminLinks.forEach(
            item=>
            item.classList.remove("active")
            );
            link.classList.add(
                "active"
            );
        });
    });
    /*ADMIN NOTIFICATION*/
    const notificationButton =
    document.getElementById(
        "notificationButton"
    );
    const notificationPanel =
    document.getElementById(
        "notificationPopup"
    );
    if(notificationButton && notificationPanel){
        notificationButton.onclick=()=>{
            notificationPanel.classList.toggle(
                "show"
            );
        };
    }
    /*ATTENDANCE SYSTEM*/
    const attendanceTable =
    document.getElementById(
        "attendanceBody"
    );
    const branchFilter =
    document.getElementById(
        "branchFilter"
    );
    const employeeSearch =
    document.getElementById(
        "employeeSearch"
    );
    let attendance=[];
    async function loadAdminAttendance(){


let date =
document.getElementById("attendanceDate")?.value
||
new Date()
.toISOString()
.split("T")[0];



try{


let response = await fetch(

"../api/admin/attendance.php?date="+date

);



let result = await response.json();



console.log(
"ADMIN ATTENDANCE:",
result
);



let table =
document.getElementById(
"attendanceBody"
);


if(!table)
return;



if(!result.success){

table.innerHTML=`

<tr>
<td colspan="11">
No attendance data found
</td>
</tr>

`;

return;

}

attendance = result.data;

table.innerHTML="";



result.data.forEach(emp=>{


table.innerHTML += `

<tr>


<td>
${emp.employee_number}
</td>


<td>
${emp.employee_name}
</td>


<td>
${emp.branch_name ?? "--"}
</td>


<td>
${emp.time_in ?? "--"}
</td>


<td>
${emp.break_in ?? "--"}
</td>


<td>
${emp.break_end ?? "--"}
</td>


<td>
${emp.time_out ?? "--"}
</td>


<td>
${emp.total_hours}
</td>


<td>

<span class="status ${emp.status.toLowerCase()}">

${emp.status}

</span>

</td>


<td>
${emp.is_ob == 1 ? "YES":"NO"}
</td>


<td>
${emp.ob_reason ?? "--"}
</td>


</tr>

`;

});


}
catch(error){

console.error(
"ADMIN ATTENDANCE ERROR:",
error
);


}

}
function renderAttendance(data){

    if(!attendanceTable)
        return;


    attendanceTable.innerHTML="";


    data.forEach(emp=>{


        let row=document.createElement("tr");


        row.innerHTML=`

        <td>
        ${emp.employee_number ?? "--"}
        </td>


        <td>
        ${emp.employee_name ?? "--"}
        </td>


        <td>
        ${emp.branch_name ?? "--"}
        </td>


        <td>
        ${emp.time_in ?? "--"}
        </td>


        <td>
        ${emp.break_in ?? "--"}
        </td>


        <td>
        ${emp.break_end ?? "--"}
        </td>


        <td>
        ${emp.time_out ?? "--"}
        </td>


        <td>
        ${emp.total_hours ?? "0"}
        </td>

        <td>
        ${emp.ot_hours ?? "0"}
        </td>

        <td>
        <span class="status ${emp.status.toLowerCase()}">
        ${emp.status}
        </span>
        </td>


        <td>
        ${emp.is_ob == 1 ? "YES":"NO"}
        </td>


        <td>
        ${emp.ob_reason ?? "--"}
        </td>

        `;


        attendanceTable.appendChild(row);


    });

}
function filterAttendance(){

    let branch =
    branchFilter.value;


    console.log(
        "Selected branch:",
        branch
    );


    console.log(
        "First employee:",
        attendance[0]
    );


    let search =
    employeeSearch.value.toLowerCase();


    let result =
    attendance.filter(emp=>{


        let branchMatch =
        branch==="all"
        ||
        String(emp.branch_id) === String(branch);


        let nameMatch =
        (emp.employee_name ?? "")
        .toLowerCase()
        .includes(search);


        return branchMatch && nameMatch;


    });


    renderAttendance(result);

}
    loadAdminAttendance();
    /*SCHEDULE MANAGEMENT*/
    const scheduleEmployees =
    document.querySelectorAll(
        ".schedule-employee"
    );
    const scheduleModal =
    document.getElementById(
        "scheduleModal"
    );
    scheduleEmployees.forEach(emp=>{
        emp.onclick=()=>{
            if(scheduleModal){
                scheduleModal.classList.add(
                    "show"
                );
            }
        };
    });
    const closeSchedule =
    document.getElementById(
        "closeSchedule"
    );
    if(closeSchedule){
        closeSchedule.onclick=()=>{
            scheduleModal.classList.remove(
                "show"
            );
        };
    }
    /*LEAVE CALENDAR*/
    const calendarDays =
    document.querySelectorAll(
        ".calendar-day"
    );
    const leaveModal =
    document.getElementById(
        "leaveModal"
    );
    calendarDays.forEach(day=>{
        day.onclick=()=>{
            if(leaveModal){
                leaveModal.classList.add(
                    "show"
                );
            }
        };
    });
    const approve =
    document.querySelector(
        "#approveLeave"
    );
    const reject =
    document.querySelector(
        "#rejectLeave"
    );
    if(approve){
        approve.onclick=()=>{
            updateLeave(
                "approved"
            );
        };
    }
    if(reject){
        reject.onclick=()=>{
            updateLeave(
                "rejected"
            );
        };
    }
    function updateLeave(status){
        console.log(
            "Leave:",
            status
        );
        if(leaveModal){
            leaveModal.classList.remove(
                "show"
            );
        }
    }
    /*WORKFORCE ANALYTICS*/
    const counters =
    document.querySelectorAll(
        ".analytics-number"
    );
    counters.forEach(counter=>{
        let target =
        Number(
            counter.dataset.value
        );
        let current=0;
        let speed =
        target/80;
        let timer =
        setInterval(()=>{
            current += speed;
            if(current>=target){
                current=target;
                clearInterval(
                    timer
                );
            }
            counter.textContent =
            Math.floor(current);
        },20);
    });
    /*GLOSSY CARD ANIMATION*/
    const cards =
    document.querySelectorAll(
        ".admin-card"
    );
    cards.forEach(card=>{
        card.style.opacity="0";
        card.style.transform=
        "translateY(20px)";
        setTimeout(()=>{
            card.style.transition=
            ".5s";
            card.style.opacity="1";
            card.style.transform=
            "translateY(0)";
        },200);
    });
});

/*---===TIMESHEET MANAGEMENT===---*/
let timesheetData = [];
let selectedTimesheetEmployee = null;
document.addEventListener(
"DOMContentLoaded",
()=>{
    const timesheetRows =
    document.getElementById(
        "timesheetEmployeeRows"
    );
    if(!timesheetRows){
        return;
    }
    loadAdminTimesheet();
});
function loadAdminTimesheet(date=null){
    let url =
    "../api/admin/timesheet.php?action=weekly";
    if(date){
        url +=
        "&date="+date;
    }
    fetch(url)
    .then(response=>response.json())
    .then(data=>{
        console.log(
            "ADMIN TIMESHEET DATA",
            data
        );
        if(!data.success){
            console.error(
                data.message
            );
            return; 
        }
        timesheetData =
        data.employees || [];
        renderTimesheetEmployees(
            timesheetData
        );
        updateTimesheetWeekLabel(
            data.week_start,
            data.week_end
        );
    })
    .catch(error=>{
        console.error(
            "Timesheet Loading Error:",
            error
        );
    });
}
/*EMPLOYEE LIST*/
function renderTimesheetEmployees(
    employees
){
    const container =
    document.getElementById(
        "timesheetEmployeeRows"
    );
    if(!container)
    return;
    container.innerHTML="";
    if(
        employees.length === 0
    ){
        container.innerHTML=`
            <tr>
                <td colspan="5">
                    No timesheet records found.
                </td>
            </tr>
        `;
        return;
    }
    employees.forEach(employee=>{
        let status =
        employee.timesheet &&
        employee.timesheet.length > 0
        ?
        "Available"
        :
        "No Attendance";
        let row =
        document.createElement(
            "tr"
        );
        row.innerHTML=`
            <td>
                <span class="timesheet-employee-link" data-id="${employee.employee_id}">
                    ${employee.name}
                </span>
            </td>
            <td>
                ${employee.employee_id}
            </td>
            <td>
                ${employee.position ?? "-"}
            </td>
            <td>
                ${employee.branch ?? "-"}
            </td>
            <td>
                ${status}
            </td>
        `;
        container.appendChild(row);
    });
    document
    .querySelectorAll(
        ".timesheet-employee-link"
    )
    .forEach(link=>{
        link.onclick=()=>{
            openTimesheetViewer(
                link.dataset.id
            );
        };
    });
}
/*OPEN TIMESHEET VIEWER*/
function openTimesheetViewer(
    employeeID
){
    selectedTimesheetEmployee =
    employeeID;
    let employee =
    timesheetData.find(
        emp =>
        emp.employee_id === employeeID
    );
    if(!employee)
    return;
    const viewer =
    document.getElementById(
        "timesheetViewer"
    );
    if(viewer){
        viewer.classList.add(
            "show"
        );
    }
    const name =
    document.getElementById(
        "viewerName"
    );
    const id =
    document.getElementById(
        "viewerID"
    );
    const position =
    document.getElementById(
        "viewerPosition"
    );
    if(name)
    name.textContent =
    employee.name;
    if(id)
    id.textContent =
    employee.employee_id;
    if(position)
    position.textContent =
    employee.position;
    renderTimesheetDetails(
        employee.timesheet
    );
}
/*TIMESHEET DETAIL*/
function renderTimesheetDetails(
    records
){
    const tbody =
    document.getElementById(
        "timesheetDetailRows"
    );
    if(!tbody)
    return;
    tbody.innerHTML="";
    records.forEach(record=>{
        let row =
        document.createElement(
            "tr"
        );
        row.innerHTML=`
            <td>
                ${formatDay(record.date)}
            </td>
            <td>
                ${formatTime(record.time_in)}
            </td>
            <td>
                ${formatTime(record.break_in)}
            </td>
            <td>
                ${formatTime(record.break_end)}
            </td>
            <td>
                ${formatTime(record.time_out)}
            </td>
            <td>
                ${record.overtime ?? "-"}
            </td>
            <td>
                ${record.total_hours ?? "0"}
            </td>
        `;
        tbody.appendChild(row);
    });
}
function formatTime(value){
    if(!value)
    return "-";
    let date =
    new Date(value);
    if(isNaN(date)){
        return value;
    }
    return date.toLocaleTimeString(
        [],
        {
            hour:"2-digit",
            minute:"2-digit"
        }
    );
}
function formatDay(value){
    if(!value)
    return "-";
    return new Date(value)
    .toLocaleDateString(
        "en-US",
        {
            weekday:"short"
        }
    );
}
function updateTimesheetWeekLabel(
    start,
    end
){
    const label =
    document.getElementById(
        "timesheetWeekLabel"
    );
    if(!label)
    return;
    label.textContent =
    start+
    " - "+
    end;
}
/*TIMESHEET EXCEL DOWNLOAD*/
let timesheetExportType = "week";
document.addEventListener(
    "DOMContentLoaded",
    ()=>{
        const downloadBtn =
        document.getElementById(
            "timesheetDownloadBtn"
        );
        const downloadMenu =
        document.getElementById(
            "timesheetDownloadMenu"
        );
        const exportSelector =
        document.getElementById(
            "timesheetExportSelector"
        );
        if(
            !downloadBtn ||
            !downloadMenu
        ){
            return;
        }
        downloadBtn.onclick=(e)=>{
            e.stopPropagation();
            downloadMenu.classList.toggle(
                "show"
            );
        };
        /* DOWNLOAD CHOICES */
        document
        .querySelectorAll(
            "#timesheetDownloadMenu button"
        )
        .forEach(button=>{
            button.onclick=(e)=>{
                e.stopPropagation();
                timesheetExportType =
                button.dataset.type;
                downloadMenu.classList.remove(
                    "show"
                );
                if(
                    timesheetExportType === "week"
                ){
                    exportTimesheetExcel(
                        "week"
                    );
                    return;
                }
                if(exportSelector){
                    setTimeout(()=>{
                        exportSelector.classList.add("show");
                    },50);
                }
                const monthBox =
                document.getElementById(
                    "monthSelectorBox"
                );
                if(
                    timesheetExportType === "month"
                ){
                    if(monthBox){
                        monthBox.style.display =
                        "block";
                    }
                }
                if(
                    timesheetExportType === "year"
                ){
                    if(monthBox){
                        monthBox.style.display =
                        "none";
                    }
                }
            };
        });
        /* CONFIRM EXPORT */
        const confirmBtn =
        document.getElementById(
            "confirmTimesheetExport"
        );
        if(confirmBtn){
            confirmBtn.onclick=()=>{
                let month =
                document.getElementById(
                    "exportMonth"
                )
                ?.value;
                let year =
                document.getElementById(
                    "exportYear"
                )
                ?.value;
                exportTimesheetExcel(
                    timesheetExportType,
                    month,
                    year 
                );
                if(exportSelector){
                    exportSelector.classList.remove(
                        "show"
                    );
                }
            };
        }
        document.addEventListener(
            "click",
        ()=>{
            if(downloadMenu){
            downloadMenu.classList.remove(
                "show"
            );
        }
    });
});
const yearSelect =
document.getElementById(
    "exportYear"
);
if(yearSelect && yearSelect.children.length===0){
    let currentYear =
    new Date().getFullYear();
    for(    
        let year=currentYear-5;
        year<=currentYear+5;
        year++
    ){
        yearSelect.innerHTML += `
            <option value="${year}">
                ${year}
            </option>
        `;
    }
}
/*CREATE EXCEL*/
function exportTimesheetExcel(
    type,
    month=null,
    year=null
){
    let rows=[];
    timesheetData.forEach(employee=>{
        employee.timesheet.forEach(record=>{
            rows.push({
                "EMPLOYEE":
                employee.name,
                "EMP ID":
                employee.employee_id,
                "POSITION":
                employee.position,
                "BRANCH":
                employee.branch,
                "DATE":
                record.date,
                "DAY":
                formatDay(record.date),
                "SCHEDULE IN":
                record.schedule_in ?? "-",
                "SCHEDULE OUT":
                record.schedule_out ?? "-",
                "TIME IN":
                record.time_in ?? "-",
                "BREAK IN":
                record.break_in ?? "-",
                "BREAK END":
                record.break_end ?? "-",
                "TIME OUT":
                record.time_out ?? "-",
                "OVERTIME":
                record.overtime ?? "0",
                "TOTAL HOURS":
                record.total_hours ?? "0",
                "STATUS":
                record.status ?? "-"
            });
        });
    });
    if(rows.length===0){
        showAlert(
            "No timesheet data available"
        );
        return;
    }
    let worksheet =
    XLSX.utils.json_to_sheet(
        rows
    );
    worksheet["!cols"]=[
        {wch:22},
        {wch:15},
        {wch:18},
        {wch:20},
        {wch:14},
        {wch:12},
        {wch:15},
        {wch:15},
        {wch:15},
        {wch:15},
        {wch:15},
        {wch:15},
        {wch:12},
        {wch:15},
        {wch:15}
    ];
    let workbook =
    XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(
        workbook,
        worksheet,
        "Timesheet"
    );
    let filename =
    "RAM-YUM_TIMESHEET_";
    if(type==="week"){
        filename +=
        "CURRENT_WEEK";
    }
    if(type==="month"){
        filename +=
        month+
        "_"+
        year;
    }
    if(type==="year"){
        filename +=
        year;
    }
    filename += ".xlsx";
    XLSX.writeFile(
        workbook,
        filename
    );
}
document.addEventListener(
    "click",
    (e)=>{
        const downloadArea =
        document.querySelector(
            ".timesheet-download"
        );
        const downloadMenu =
        document.getElementById(
            "timesheetDownloadMenu"
        );
        const exportSelector =
        document.getElementById(
            "timesheetExportSelector"
        );
        if(
            downloadArea &&
            !downloadArea.contains(e.target)
        ){
            if(downloadMenu){
                downloadMenu.classList.remove(
                    "show"
                );
            }
            if(exportSelector){
                exportSelector.classList.remove(
                    "show"
               );
            }
        }
    }
);
/*ADMIN LEAVE AVAILMENTS*/
let leaveCalendarDate = new Date();
let leaveRequests = [];
let selectedLeaveID = null;
document.addEventListener(
"DOMContentLoaded",
()=>{
    const calendar =
    document.getElementById(
        "leaveCalendarDays"
    );
    if(!calendar){
        return;
    }
    loadLeaveCalendar();
    setupLeaveNavigation();
    setupLeaveActions();
    setupLeaveDownload();
});
/*MONTH NAVIGATION*/
function setupLeaveNavigation(){
    const prev =
    document.getElementById(
        "previousLeaveMonth"
    );
    const next =
    document.getElementById(
        "nextLeaveMonth"
    );
    if(prev){
        prev.onclick=()=>{
            leaveCalendarDate.setMonth(
                leaveCalendarDate.getMonth()-1
            );
            loadLeaveCalendar();
        };
    }
    if(next){
        next.onclick=()=>{
            leaveCalendarDate.setMonth(
                leaveCalendarDate.getMonth()+1
            );
            loadLeaveCalendar();
        };
    }
}
/*LOAD CALENDAR*/
function loadLeaveCalendar(){
    let month =
    leaveCalendarDate.getMonth()+1;
    let year =
    leaveCalendarDate.getFullYear();
    fetch(
        `../api/admin/leave.php?action=calendar&month=${month}&year=${year}`
    )
    .then(response=>response.json())
    .then(data=>{
        console.log(
            "LEAVE DATA",
            data
        );
        if(!data.success){
            console.error(
                data.message
            );
            return;
        }
        leaveRequests =
        data.leaves || [];
        renderLeaveCalendar(
            month,
            year
        );
    })
    .catch(error=>{
        console.error(
            "Leave Calendar Error",
            error
        );
    });
}
/*CREATE CALENDAR*/
function renderLeaveCalendar(
    month,
    year
){
    const container =
    document.getElementById(
        "leaveCalendarDays"
    );
    if(!container){
        return;
    }
    container.innerHTML = "";
    const firstDay =
    new Date(
        year,
        month-1,
        1
    )
    .getDay();
    const totalDays =
    new Date(
        year,
        month,
        0
    )
    .getDate();
    const label =
    document.getElementById(
        "leaveMonthLabel"
    );
    if(label){
        label.textContent =
        new Date(
            year,
            month-1
        )
        .toLocaleDateString(
            "en-US",
            {
                month:"long",
                year:"numeric"
            }
        );
    }
    for(
        let i=0;
        i<firstDay;
        i++
    ){
        let empty =
        document.createElement(
            "div"
        );
        container.appendChild(
            empty
        );
    }
    for(
        let day=1;
        day<=totalDays;
        day++
    ){
        let box =
        document.createElement(
            "div"
        );
        box.className =
        "leave-date";
        box.innerHTML = `
            <div class="leave-date-number">
                ${day}
            </div>
        `;
        let dateString =
        `${year}-${String(month).padStart(2,"0")}-${String(day).padStart(2,"0")}`;
        let leave =
        leaveRequests.find(
            item=>
            dateString >= item.start_date
            &&
            dateString <= item.end_date
        );
        if(leave){
            box.classList.add(
                String(leave.status).toLowerCase()
            );
            box.style.cursor =
                "pointer";
            box.addEventListener(
                "click",
            ()=>{
                showLeaveDetails(
                    leave
                );
            });
        }
        container.appendChild(
            box
        );
    }
}
function showLeaveDetails(leave){

    selectedLeaveID =
    leave.leave_request_id;


    const panel =
    document.getElementById(
        "leaveDetails"
    );


    const info =
    document.getElementById(
        "leaveInfo"
    );


    if(panel){

        panel.classList.add(
            "show"
        );

    }



    if(info){

        info.innerHTML = `

            <b>Employee:</b>
            ${leave.employee_name ?? "-"}

            <br>


            <b>Employee ID:</b>
            ${leave.employee_id ?? "-"}

            <br>


            <b>Position:</b>
            ${leave.position_name ?? "-"}

            <br><br>


            <b>Leave Type:</b>
            ${leave.leave_type_name ?? "-"}

            <br>


            <b>Date:</b>
            ${leave.start_date}

            to

            ${leave.end_date}

            <br>


            <b>Total Days:</b>
            ${leave.number_of_days ?? 0}

            <br>


            <b>Remarks:</b>
            ${leave.reviewer_remarks ?? "-"}

            <br>


            <b>Status:</b>
            ${leave.status}

        `;


    }



    const approve =
    document.getElementById(
        "approveLeaveBtn"
    );


    const reject =
    document.getElementById(
        "rejectLeaveBtn"
    );



    if(
        leave.status !== "Pending"
    ){

        if(approve)
            approve.style.display="none";


        if(reject)
            reject.style.display="none";


    }
    else{


        if(approve)
            approve.style.display="inline-block";


        if(reject)
            reject.style.display="inline-block";


    }

}
// ==========================================
// SETUP LEAVE ACTION BUTTONS
// ==========================================

function setupLeaveActions(){

    const approve =
    document.getElementById(
        "approveLeaveBtn"
    );


    const reject =
    document.getElementById(
        "rejectLeaveBtn"
    );



    if(approve){

        approve.onclick = ()=>{

            updateLeaveStatus(
                "approve"
            );

        };

    }




    if(reject){

        reject.onclick = ()=>{

            updateLeaveStatus(
                "reject"
            );

        };

    }

}
function updateLeaveStatus(
    action
){
    if(!selectedLeaveID){
        showAlert(
            "No leave selected"
        );
        return;
    }
    let form =
    new FormData();
    form.append(
        "id",
        selectedLeaveID
    );
    fetch(
        `../api/admin/leave.php?action=${action}`,
        {
            method:"POST",
            body:form
        }
    )
    .then(response=>response.json())
    .then(data=>{
        showAlert(
            data.message
        );
if(data.success){

    const panel =
    document.getElementById(
        "leaveDetails"
    );


    const approve =
    document.getElementById(
        "approveLeaveBtn"
    );


    const reject =
    document.getElementById(
        "rejectLeaveBtn"
    );


    if(approve){
        approve.style.display="none";
    }


    if(reject){
        reject.style.display="none";
    }


    showAlert(
        "Leave request updated successfully."
    );


    if(panel){
        panel.classList.remove(
            "show"
        );
    }


    selectedLeaveID=null;


    loadLeaveCalendar();

}
    })
    .catch(error=>{
        console.error(
            "Leave Status Error",
            error
        );
    });
}