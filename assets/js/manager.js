console.log("MANAGER SCHEDULING JS LOADED");
/*==================================================
 RAM-YUM WMS
 MANAGER.JS
==================================================*/


document.addEventListener("DOMContentLoaded", function(){


    let page = window.location.pathname;


    // ATTENDANCE MONITORING
    if(page.includes("/manager/attendance.php")){

        startAttendanceMonitoring();

    }
if(
page.includes(
"/manager/workforce.php"
)
){

loadWorkforceDashboard();

}

});


/*==================================================
 ATTENDANCE TREND CHART
==================================================*/


function loadAttendanceTrend(){


fetch("../api/manager/dashboard.php?action=attendance_trend")

.then(res=>res.json())

.then(result=>{


    if(!result.success)
    return;



    let labels=[];

    let present=[];

    let late=[];

    let absent=[];



    result.data.forEach(row=>{


        labels.push(row.attendance_date);

        present.push(row.present);

        late.push(row.late);

        absent.push(row.absent);


    });



    let canvas=document.getElementById(
        "attendanceTrendChart"
    );


    if(!canvas)
    return;



    new Chart(canvas,{

        type:"line",

        data:{

            labels:labels,

            datasets:[

                {
                    label:"Present",
                    data:present,
                    tension:.4
                },

                {
                    label:"Late",
                    data:late,
                    tension:.4
                },

                {
                    label:"Absent",
                    data:absent,
                    tension:.4
                }

            ]

        },


        options:{

            responsive:true,

            animation:{
                duration:1500
            }

        }


    });


});


}








/*==================================================
 POSITION CHART
==================================================*/


function loadPositionChart(){


fetch("../api/manager/dashboard.php?action=position")

.then(res=>res.json())

.then(result=>{


    if(!result.success)
    return;



    let labels=[];

    let values=[];



    result.data.forEach(item=>{

        labels.push(item.position_name);

        values.push(item.total);

    });



    let canvas=document.getElementById(
        "employeeStatusChart"
    );


    if(!canvas)
    return;



    new Chart(canvas,{

        type:"doughnut",

        data:{

            labels:labels,

            datasets:[

                {
                    data:values
                }

            ]

        },


        options:{

            responsive:true,

            animation:{

                animateScale:true,

                duration:1500

            }

        }


    });


});


}








/*==================================================
 AI WORKFORCE INSIGHT
==================================================*/


function loadAIInsight(){


let box=document.getElementById(
    "aiInsight"
);


if(!box)
return;



fetch("../api/manager/dashboard.php?action=summary")

.then(res=>res.json())

.then(result=>{


    if(!result.success)
    return;



    let data=result.data;



    let employees=
    Number(data.employees ?? 0);



    let present=
    Number(data.attendance.present ?? 0);



    let rate=0;



    if(employees){

        rate=((present/employees)*100)
        .toFixed(1);

    }



    box.innerHTML=`

    <ul>

        <li>
        Branch attendance rate:
        <strong>${rate}%</strong>
        </li>


        <li>
        Employees scheduled today:
        <strong>${data.schedule.today}</strong>
        </li>


        <li>
        Rendered working hours:
        <strong>${Number(data.timesheet.hours ?? 0).toFixed(2)}</strong>
        </li>


        <li>
        Pending leave requests:
        <strong>${data.leave.pending}</strong>
        </li>


    </ul>

    `;


});


}








/*==================================================
 MANAGER ATTENDANCE MONITORING
==================================================*/


let attendanceRefresh = null;

function loadManagerAttendance() {

    const table =
        document.getElementById(
            "attendanceTable"
        );

    if (!table) {
        return;
    }


    /*
    |--------------------------------------------------------------------------
    | DATE
    |--------------------------------------------------------------------------
    */

    const today =
        new Date()
            .toISOString()
            .split("T")[0];


    /*
    |--------------------------------------------------------------------------
    | LOAD ATTENDANCE
    |--------------------------------------------------------------------------
    */

    fetch(
        "../api/manager/attendance.php?date=" +
        encodeURIComponent(today)
    )

    .then(response => {

        if (!response.ok) {

            throw new Error(
                "HTTP Error " +
                response.status
            );
        }

        return response.json();
    })


    .then(result => {

        console.log(
            "MANAGER ATTENDANCE:",
            result
        );


        /*
        |--------------------------------------------------------------------------
        | API ERROR
        |--------------------------------------------------------------------------
        */

        if (!result.success) {

            table.innerHTML = `
                <tr>
                    <td colspan="11">
                        ${
                            result.message ||
                            "Unable to load attendance."
                        }
                    </td>
                </tr>
            `;

            return;
        }


        /*
        |--------------------------------------------------------------------------
        | DATE LABEL
        |--------------------------------------------------------------------------
        */

        const dateLabel =
            document.getElementById(
                "attendanceWeek"
            );


        if (dateLabel) {

            const date =
                new Date(
                    result.date +
                    "T00:00:00"
                );


            dateLabel.textContent =
                date.toLocaleDateString(
                    "en-US",
                    {
                        month: "short",
                        day: "numeric",
                        year: "numeric"
                    }
                );
        }


        /*
        |--------------------------------------------------------------------------
        | NO DATA
        |--------------------------------------------------------------------------
        */

        if (
            !result.data ||
            result.data.length === 0
        ) {

            table.innerHTML = `
                <tr>
                    <td colspan="11">
                        No employees found.
                    </td>
                </tr>
            `;

            return;
        }


        /*
        |--------------------------------------------------------------------------
        | CLEAR TABLE
        |--------------------------------------------------------------------------
        */

        table.innerHTML = "";


        /*
        |--------------------------------------------------------------------------
        | RENDER
        |--------------------------------------------------------------------------
        */

        result.data.forEach(
            employee => {


                const timeIn =
                    employee.time_in ||
                    "--";


                const breakIn =
                    employee.break_in ||
                    "--";


                const breakEnd =
                    employee.break_end ||
                    "--";


                const timeOut =
                    employee.time_out ||
                    "--";


                const totalHours =
                    Number(
                        employee.total_hours ?? 0
                    );


                const otHours =
                    Number(
                        employee.ot_hours ?? 0
                    );


                const isOB =
                    Number(
                        employee.is_ob ?? 0
                    ) === 1;


                const obReason =
                    employee.ob_reason &&
                    String(
                        employee.ob_reason
                    ).trim() !== ""

                        ? employee.ob_reason

                        : "--";


                const status =
                    employee.status ||
                    "Absent";


                const statusClass =
                    String(status)
                        .toLowerCase();


                table.innerHTML += `

                    <tr>

                        <td>
                            ${
                                employee.employee_number ||
                                "--"
                            }
                        </td>


                        <td>
                            ${
                                employee.employee_name ||
                                "--"
                            }
                        </td>


                        <td>
                            ${timeIn}
                        </td>


                        <td>
                            ${breakIn}
                        </td>


                        <td>
                            ${breakEnd}
                        </td>


                        <td>
                            ${timeOut}
                        </td>


                        <td>
                            ${totalHours.toFixed(2)}
                        </td>


                        <td>
                            ${otHours.toFixed(2)}
                        </td>


                        <td>

                            <span
                                class="status ${statusClass}"
                            >
                                ${status}
                            </span>

                        </td>


                        <td>
                            ${
                                isOB
                                    ? "YES"
                                    : "NO"
                            }
                        </td>


                        <td>
                            ${obReason}
                        </td>

                    </tr>

                `;
            }
        );

    })


    /*
    |--------------------------------------------------------------------------
    | ERROR
    |--------------------------------------------------------------------------
    */

    .catch(error => {

        console.error(
            "MANAGER ATTENDANCE ERROR:",
            error
        );


        table.innerHTML = `

            <tr>

                <td colspan="11">

                    Failed to load attendance.

                </td>

            </tr>

        `;
    });
}

/*==================================================
 START ATTENDANCE MONITORING
==================================================*/


function startAttendanceMonitoring(){


    loadManagerAttendance();



    if(attendanceRefresh){

        clearInterval(
            attendanceRefresh
        );

    }



    attendanceRefresh =
    setInterval(

        loadManagerAttendance,

        30000

    );


}








/*==================================================
 STOP ATTENDANCE MONITORING
==================================================*/


function stopAttendanceMonitoring(){


    if(attendanceRefresh){


        clearInterval(
            attendanceRefresh
        );


        attendanceRefresh=null;


    }


}
/*==================================================
 DOWNLOAD ATTENDANCE
==================================================*/


function downloadAttendance(){

    let date =
    document.getElementById("attendanceDate")?.value 
    || new Date().toISOString().split("T")[0];


    window.location.href =
    "../api/manager/attendance.php?action=download&date="
    + date;

}


/*==================================================
 MANAGER SCHEDULING SYSTEM
==================================================*/


let scheduleData = [];

let selectedCell = null;

let currentWeekStart = new Date();


currentWeekStart.setDate(
    currentWeekStart.getDate()
    -
    currentWeekStart.getDay()
    +
    1
);


let editMode = false;




document.addEventListener(
"DOMContentLoaded",
()=>{


console.log(
"SCHEDULING DOM READY"
);


let page =
window.location.pathname;


console.log(
"CURRENT PAGE:",
page
);

if(
page.includes("/manager/schedule.php")
){


displayWeek(
    formatDate(currentWeekStart)
);


loadSchedule();


initButtons();


}


});





/*==================================================
 LOAD
==================================================*/


function loadSchedule(){


let date =
formatDate(currentWeekStart);



fetch(
"../api/manager/schedule.php?action=load&start="
+
date
)


.then(res=>res.json())


.then(result=>{


console.log(
"Schedule API:",
result
);



if(!result.success){

showAlert(result.message);

return;

}



scheduleData =
result.data;



displayWeek(
result.weekStart
);



renderEmployees();



generateScheduleDates(
result.weekStart
);



renderSchedule();



initCellEvents();



})

.catch(err=>{

console.error(
"Schedule error:",
err
);


});


}







/*==================================================
 HEADER
==================================================*/


function displayWeek(start){


let date =
new Date(start);



let header =
document.getElementById(
"scheduleHeader"
);



if(header){


let row =
header.querySelector("tr");


row.innerHTML =
`
<th>
EMPLOYEE
</th>
`;



let days=[
"MON",
"TUE",
"WED",
"THU",
"FRI",
"SAT",
"SUN"
];



for(let i=0;i<7;i++){


let d =
new Date(date);


d.setDate(
date.getDate()+i
);



row.innerHTML +=
`
<th>
${days[i]}
<br>
<span>
${d.getDate()}
</span>
</th>
`;

}


}



let week =
document.getElementById(
"scheduleWeek"
);



if(week){


let end =
new Date(date);


end.setDate(
date.getDate()+6
);



week.innerHTML =
`
${date.getDate()}
-
${end.getDate()}
`;

}


}







/*==================================================
 CREATE EMPLOYEE ROWS
==================================================*/


function renderEmployees(){



let tbody =
document.getElementById(
"scheduleBody"
)
||
document.getElementById(
"scheduleTable"
);



if(!tbody){

console.log(
"TABLE BODY NOT FOUND"
);

return;

}



tbody.innerHTML="";



let employees=[];



scheduleData.forEach(emp=>{


if(
!employees.some(
x=>x.employee_id===emp.employee_id
)
){


employees.push(emp);


}


});



employees.forEach(emp=>{


let tr =
document.createElement("tr");



tr.innerHTML =
`

<td class="employee-name">
${emp.employee_name}
</td>


${createCell(emp.employee_id,0)}

${createCell(emp.employee_id,1)}

${createCell(emp.employee_id,2)}

${createCell(emp.employee_id,3)}

${createCell(emp.employee_id,4)}

${createCell(emp.employee_id,5)}

${createCell(emp.employee_id,6)}

`;



tbody.appendChild(tr);



});


}






function createCell(id,day){


return `

<td

class="schedule-cell"

data-employee="${id}"

data-day="${day}"

>

</td>

`;

}








/*==================================================
 DATE ASSIGN
==================================================*/


function generateScheduleDates(start){


let date =
new Date(start);



document
.querySelectorAll(".schedule-cell")
.forEach(cell=>{


let day =
Number(
cell.dataset.day
);



let d =
new Date(date);



d.setDate(
date.getDate()+day
);



cell.dataset.date =
formatDate(d);



});


}









/*==================================================
 EXISTING DATA
==================================================*/


function renderSchedule(){


document
.querySelectorAll(".schedule-cell")
.forEach(cell=>{


let found =
scheduleData.find(x=>

x.employee_id ==
cell.dataset.employee

&&

x.schedule_date ==
cell.dataset.date

);



if(found && found.shift_type){


cell.dataset.shift =
found.shift_type;


cell.dataset.start =
found.start_time;


cell.dataset.end =
found.end_time;



cell.innerHTML =
`

<div class="schedule-item">

${found.shift_type}

<br>

${found.start_time}

-

${found.end_time}

</div>

`;

}


});


}









/*==================================================
 CLICK CELL
==================================================*/


function initCellEvents(){


document
.querySelectorAll(".schedule-cell")
.forEach(cell=>{


cell.onclick=function(){


if(
this.dataset.shift
&&
!editMode
){

return;

}


openEditor(this);


};



});


}









function openEditor(cell){


cell.innerHTML=
`

<select class="shift-select">

<option value="">
SHIFT
</option>


<option>
AM
</option>


<option>
NOON
</option>


<option>
PM
</option>


</select>



<div class="time-area"
style="display:none">


<input type="time"
class="start-time">


<input type="time"
class="end-time">


<button class="confirm-cell">
OK
</button>


</div>

`;



let shift =
cell.querySelector(".shift-select");



let time =
cell.querySelector(".time-area");



shift.onchange=function(){


if(this.value){

time.style.display="flex";

}


};




cell.querySelector(".confirm-cell")
.onclick=function(e){


e.stopPropagation();



let start =
cell.querySelector(".start-time").value;


let end =
cell.querySelector(".end-time").value;



if(
!shift.value ||
!start ||
!end
){

showAlert(
"Complete schedule first"
);

return;

}



cell.dataset.shift =
shift.value;


cell.dataset.start =
start;


cell.dataset.end =
end;



cell.innerHTML=
`

<div class="schedule-item">

${shift.value}

<br>

${start}
-
${end}

</div>

`;



};


}









/*==================================================
 SAVE
==================================================*/


document.addEventListener(
"click",
e=>{


if(
e.target.closest("#saveScheduleBtn")
){

saveSchedule();

}


});





function saveSchedule(){


let schedules=[];



document
.querySelectorAll(".schedule-cell")
.forEach(cell=>{


if(cell.dataset.shift){


schedules.push({

employee_id:
cell.dataset.employee,


date:
cell.dataset.date,


shift:
cell.dataset.shift,


start_time:
cell.dataset.start,


end_time:
cell.dataset.end


});


}


});



if(!schedules.length){

showAlert(
"No schedule entered"
);

return;

}



fetch(
"../api/manager/schedule.php?action=save",
{

method:"POST",

headers:{
"Content-Type":"application/json"
},


body:JSON.stringify({

schedule:schedules

})


}

)


.then(r=>r.json())


.then(data=>{


showAlert(data.message);



if(data.success){


document.getElementById(
"editScheduleBtn"
).style.display="flex";


}


});


}








/*==================================================
 EDIT
==================================================*/


document.addEventListener(
"click",
e=>{


if(
e.target.closest("#editScheduleBtn")
){

editMode=true;

showAlert(
"Edit mode enabled"
);


}


});








/*==================================================
 WEEK
==================================================*/


function initButtons(){


document
.getElementById("previousWeek")
?.addEventListener(
"click",
()=>{


currentWeekStart.setDate(
currentWeekStart.getDate()-7
);


loadSchedule();


});




document
.getElementById("nextWeek")
?.addEventListener(
"click",
()=>{


currentWeekStart.setDate(
currentWeekStart.getDate()+7
);


loadSchedule();


});


}







function formatDate(date){


return `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,"0")}-${String(date.getDate()).padStart(2,"0")}`;


}

/*==================================================
 INLINE DOWNLOAD MENU
==================================================*/


document
.getElementById("downloadScheduleBtn")
?.addEventListener(
"click",
function(e){


e.stopPropagation();



let menu =
document.getElementById(
"downloadMenu"
);



if(!menu)
return;



menu.style.display =
menu.style.display === "flex"
?
"none"
:
"flex";



});







/*==================================================
 CLOSE DOWNLOAD MENU OUTSIDE CLICK
==================================================*/


document.addEventListener(
"click",
function(e){


let wrapper =
document.querySelector(
".download-wrapper"
);



let menu =
document.getElementById(
"downloadMenu"
);



if(
menu &&
wrapper &&
!wrapper.contains(e.target)
){


menu.style.display="none";


}



});









/*==================================================
 CURRENT DOWNLOAD
==================================================*/


document
.getElementById("downloadCurrent")
?.addEventListener(
"click",
function(){


downloadScheduleFile(
"current"
);


});









/*==================================================
 MONTH SELECTION
==================================================*/


document
.getElementById("downloadMonth")
?.addEventListener(
"click",
function(e){


e.stopPropagation();



let month =
document.getElementById(
"monthSelector"
);



let year =
document.getElementById(
"yearSelector"
);



if(month){

month.style.display="block";

}



if(year){

year.style.display="none";

}



});






document
.getElementById("monthSelect")
?.addEventListener(
"change",
function(){


downloadScheduleFile(
"month",
this.value
);


});









/*==================================================
 YEAR SELECTION
==================================================*/


document
.getElementById("downloadYear")
?.addEventListener(
"click",
function(e){


e.stopPropagation();



let month =
document.getElementById(
"monthSelector"
);



let year =
document.getElementById(
"yearSelector"
);



if(year){

year.style.display="block";

}



if(month){

month.style.display="none";

}



});







document
.getElementById("yearSelect")
?.addEventListener(
"change",
function(){


downloadScheduleFile(
"year",
this.value
);


});









/*==================================================
 DOWNLOAD FUNCTION
==================================================*/


function downloadScheduleFile(
type,
value=""
){



let url =
"../api/manager/schedule.php?action=download";




url +=
"&type="
+
type;




if(value){



if(type==="month"){


url +=
"&month="
+
value;


}



if(type==="year"){


url +=
"&year="
+
value;


}



}




window.location.href =
url;



}




/* ==========================================
   TIMESHEET DOWNLOAD
========================================== */


const btn =
document.getElementById(
    "timesheetDownloadBtn"
);


const menu =
document.getElementById(
    "timesheetDownloadMenu"
);



if(btn && menu){


    btn.onclick = (e)=>{


        e.stopPropagation();


        menu.classList.toggle(
            "show"
        );


    };



    document.addEventListener(
        "click",
        (e)=>{


            if(
                !btn.contains(e.target)
                &&
                !menu.contains(e.target)
            ){


                menu.classList.remove(
                    "show"
                );


            }


        }
    );


}







/* ==========================================
   TIMESHEET MANAGEMENT
========================================== */


document.addEventListener(
"DOMContentLoaded",
()=>{


    if(
        window.location.pathname.includes(
            "/manager/timesheet.php"
        )
    ){


        const container =
        document.getElementById(
            "employeeTimesheetContainer"
        );


        // hide details until employee click

        if(container){

            container.style.display="none";

        }



        loadTimesheetEmployees();


    }


});









/* ==========================================
   LOAD TIMESHEET EMPLOYEES
========================================== */


function loadTimesheetEmployees(){


    const table =
    document.getElementById(
        "timesheetEmployeeTable"
    );


    if(!table)
    return;




    fetch(
        "../api/manager/timesheet.php?action=list"
    )


    .then(response=>response.json())


    .then(result=>{


        console.log(
            "EMPLOYEE LIST:",
            result
        );



        if(!result.success){


            table.innerHTML=`

            <tr>

                <td colspan="5">

                    ${result.message ?? "No employees found"}

                </td>

            </tr>

            `;


            return;

        }



        table.innerHTML="";




        result.data.forEach(employee=>{


            let status =

            employee.employee_status

            ?

            employee.employee_status.toLowerCase()

            :

            "inactive";




            table.innerHTML += `


            <tr 
            class="employee-row"
            onclick="loadEmployeeTimesheet('${employee.employee_id}', this)"
            >


                <td>
                    ${employee.employee_name}
                </td>



                <td>
                    ${employee.employee_id}
                </td>



                <td>
                    ${employee.branch_name ?? "--"}
                </td>



                <td>
                    ${employee.position_name ?? "--"}
                </td>



                <td>

                    <span class="status ${status}">
                        ${employee.employee_status}
                    </span>

                </td>



            </tr>


            `;


        });



    })


    .catch(error=>{


        console.error(
            "Employee loading error:",
            error
        );


        table.innerHTML=`

        <tr>

            <td colspan="5">

                Failed loading employees

            </td>

        </tr>

        `;


    });



}









/* ==========================================
   LOAD EMPLOYEE TIMESHEET
========================================== */


function loadEmployeeTimesheet(
    employee_id,
    row=null
){



    const container =
    document.getElementById(
        "employeeTimesheetContainer"
    );


    if(!container)
    return;





    fetch(

        "../api/manager/timesheet.php?action=view&employee_id="
        +
        employee_id

    )


    .then(response=>response.json())


    .then(result=>{


        console.log(
            "EMPLOYEE TIMESHEET:",
            result
        );




        if(!result.success){


            showAlert(
                result.message ??
                "Unable to load timesheet"
            );


            return;


        }





        const employee =
        result.employee;





        document.getElementById(
            "timesheetEmployeeName"
        ).textContent =
        employee.employee_name;





        document.getElementById(
            "timesheetEmployeeID"
        ).textContent =
        "EMP ID: " + employee.employee_id;





        document.getElementById(
            "timesheetEmployeePosition"
        ).textContent =
        employee.position_name ?? "--";





        document.getElementById(
            "timesheetEmployeeBranch"
        ).textContent =
        employee.branch_name ?? "--";







        const table =
        document.getElementById(
            "employeeTimesheetTable"
        );



        table.innerHTML="";





        if(
            !result.records ||
            result.records.length===0
        ){


            table.innerHTML=`

            <tr>

                <td colspan="9">

                    No timesheet records found

                </td>

            </tr>


            `;


        }

        else{


            result.records.forEach(record=>{


                table.innerHTML += `


                <tr>


                    <td>
                        ${record.attendance_date ?? "--"}
                    </td>


                    <td>
                        ${record.day_name ?? "--"}
                    </td>


                    <td>
                        ${record.schedule ?? "--"}
                    </td>



                    <td 
                    class="attendance-clickable"
                    onclick="openRTA('${employee.employee_id}','time_in')"
                    >
                        ${record.time_in ?? "--"}
                    </td>



                    <td 
                    class="attendance-clickable"
                    onclick="openRTA('${employee.employee_id}','break_in')"
                    >
                        ${record.break_in ?? "--"}
                    </td>



                    <td 
                    class="attendance-clickable"
                    onclick="openRTA('${employee.employee_id}','break_out')"
                    >
                        ${record.break_out ?? "--"}
                    </td>



                    <td 
                    class="attendance-clickable"
                    onclick="openRTA('${employee.employee_id}','time_out')"
                    >
                        ${record.time_out ?? "--"}
                    </td>



                    <td>
                        ${record.overtime ?? "0"}
                    </td>



                    <td>
                        ${record.total_hours ?? "0"}
                    </td>


                </tr>


                `;


            });


        }





        // show only after click

        container.style.display="block";





        // highlight selected employee

        document
        .querySelectorAll(".employee-row")
        .forEach(r=>{

            r.classList.remove(
                "active"
            );

        });



        if(row){

            row.classList.add(
                "active"
            );

        }





        container.scrollIntoView({

            behavior:"smooth",

            block:"start"

        });



    })


    .catch(error=>{


        console.error(
            "Timesheet error:",
            error
        );


    });



}







/* ==========================================
   RTA ATTENDANCE CLICK
========================================== */


function openRTAAttendance(
    employee_id,
    field
){


    console.log(
        "RTA CLICK",
        employee_id,
        field
    );



    if(
        !employee_id ||
        !field
    ){

        return;

    }



    let confirmAction =
    confirm(
        "Record attendance for "
        +
        field.replace("_"," ").toUpperCase()
        +
        "?"
    );



    if(!confirmAction){

        return;

    }






    fetch(
        "../api/manager/timesheet.php?action=scan",
        {


            method:"POST",


            headers:{


                "Content-Type":
                "application/json"


            },


            body:JSON.stringify({


                employee_id:
                employee_id,


                field:
                field


            })


        }

    )



    .then(response=>response.json())



    .then(result=>{


        console.log(
            "RTA RESULT:",
            result
        );



        if(result.success){


            showAlert(
                result.message ??
                "Attendance recorded successfully"
            );



            // refresh current employee

            loadEmployeeTimesheet(
                employee_id
            );


        }

        else{


            showAlert(
                result.message ??
                "Failed to record attendance"
            );


        }



    })



    .catch(error=>{


        console.error(
            "RTA ERROR:",
            error
        );


        showAlert(
            "RTA connection error"
        );


    });



}

/* ==========================================
   BIOMETRIC ATTENDANCE TRIGGER
========================================== */


function openBiometricScanner(
    employee_id,
    attendance_type
){


    console.log(
        "OPEN BIOMETRIC SCANNER",
        employee_id,
        attendance_type
    );



    /*
        HERE WE OPEN YOUR BIOMETRIC DEVICE

        Example:

        fingerprint scanner
        face recognition
        RFID scanner
        biometric API

    */



    const biometricWindow =
    document.createElement("div");



    biometricWindow.id =
    "biometricScanner";



    biometricWindow.innerHTML = `

    <div class="biometric-box">


        <h3>
        Biometric Verification
        </h3>


        <p>
        Please scan employee fingerprint
        </p>


        <div class="fingerprint-icon">
            <i class="fa-solid fa-fingerprint"></i>
        </div>


        <button onclick="cancelBiometric()">
        Cancel
        </button>


    </div>

    `;



    document.body.appendChild(
        biometricWindow
    );



    /*
        SEND REQUEST TO BIOMETRIC SERVICE HERE

        Example:

        connectBiometric(
            employee_id,
            attendance_type
        )

    */



}

/* ==========================================
   BIOMETRIC ATTENDANCE SCAN
========================================== */


let attendanceScanChecker = null;



function openAttendanceBiometric(
    employee_id,
    field
){


    console.log(
        "START ATTENDANCE SCAN",
        employee_id,
        field
    );



    fetch(
        "http://localhost:5000/api/biometric/device"
    )


    .then(res=>res.json())


    .then(device=>{


        if(
            !device.message ||
            !device.message.includes("Sensors")
        ){

            showAlert(
                "Fingerprint scanner is not connected"
            );

            return;

        }



        startAttendanceScan(
            employee_id,
            field
        );


    });



}






function startAttendanceScan(
    employee_id,
    field
){


    fetch(
        "http://localhost:5000/api/biometric/verify",
        {

            method:"POST"

        }

    )


    .then(res=>res.json())


    .then(result=>{


        console.log(
            "VERIFY START",
            result
        );


        monitorAttendanceResult(
            employee_id,
            field
        );


    });


}






function monitorAttendanceResult(
    employee_id,
    field
){


    attendanceScanChecker =
    setInterval(()=>{


        fetch(
            "http://localhost:5000/api/biometric/status"
        )


        .then(res=>res.json())


        .then(data=>{


            console.log(
                "BIOMETRIC STATUS",
                data
            );



            if(data.completed === true){


                clearInterval(
                    attendanceScanChecker
                );



                recordAttendance(
                    employee_id,
                    field
                );


            }


        });



    },500);



}







function recordAttendance(
    employee_id,
    field
){


fetch(
"../api/manager/timesheet.php?action=scan",
{


method:"POST",


headers:{

"Content-Type":"application/json"

},


body:JSON.stringify({

employee_id:employee_id,

field:field

})


}

)


.then(res=>res.json())


.then(result=>{


console.log(
"ATTENDANCE SAVED",
result
);



if(result.success){


showAlert(
"Attendance recorded"
);


loadEmployeeTimesheet(
employee_id
);


}


});


}