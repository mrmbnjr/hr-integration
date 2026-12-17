/* =========================================================
   RAM-YUM-WMS
   MANAGER WORKFORCE ANALYTICS
   PART 1
========================================================= */


let managerCharts = {};

let workforceConfig = {
    role: null,
    api: null
};


/* =========================================================
   WORKFORCE ANALYSIS PERIOD
========================================================= */


let workforcePeriod = {

    start: null,

    end: null

};



/* =========================================================
   FORMAT DATE
========================================================= */

function workforceFormatDate(date){

    const year =
        date.getFullYear();


    const month =
        String(
            date.getMonth() + 1
        ).padStart(2, "0");


    const day =
        String(
            date.getDate()
        ).padStart(2, "0");


    return `${year}-${month}-${day}`;

}



/* =========================================================
   PARSE DATE SAFELY
========================================================= */

function workforceParseDate(value){

    if(!value){

        return null;

    }


    const parts =
        value.split("-");


    if(parts.length !== 3){

        return null;

    }


    return new Date(
        Number(parts[0]),
        Number(parts[1]) - 1,
        Number(parts[2])
    );

}



/* =========================================================
   GET FIRST DAY OF MONTH
========================================================= */

function workforceFirstDayOfMonth(date){

    return new Date(
        date.getFullYear(),
        date.getMonth(),
        1
    );

}



/* =========================================================
   GET LAST DAY OF MONTH
========================================================= */

function workforceLastDayOfMonth(date){

    return new Date(
        date.getFullYear(),
        date.getMonth() + 1,
        0
    );

}



/* =========================================================
   SET MONTH PERIOD
========================================================= */

function setWorkforceMonth(date){

    const start =
        workforceFirstDayOfMonth(
            date
        );


    const end =
        workforceLastDayOfMonth(
            date
        );


    workforcePeriod.start =
        workforceFormatDate(start);


    workforcePeriod.end =
        workforceFormatDate(end);


    updateWorkforceDateInputs();

}



/* =========================================================
   SET DATE INPUTS
========================================================= */

function updateWorkforceDateInputs(){

    const startInput =
        document.getElementById(
            "workforceStartDate"
        );


    const endInput =
        document.getElementById(
            "workforceEndDate"
        );


    if(startInput){

        startInput.value =
            workforcePeriod.start;

    }


    if(endInput){

        endInput.value =
            workforcePeriod.end;

    }


    updateWorkforcePeriodLabel();

}



/* =========================================================
   GET CURRENT START DATE
========================================================= */

function getWorkforceStartDate(){

    const input =
        document.getElementById(
            "workforceStartDate"
        );


    if(input && input.value){

        return input.value;

    }


    return workforcePeriod.start;

}



/* =========================================================
   GET CURRENT END DATE
========================================================= */

function getWorkforceEndDate(){

    const input =
        document.getElementById(
            "workforceEndDate"
        );


    if(input && input.value){

        return input.value;

    }


    return workforcePeriod.end;

}



/* =========================================================
   UPDATE PERIOD LABEL
========================================================= */

function updateWorkforcePeriodLabel(){

    const label =
        document.getElementById(
            "workforcePeriodLabel"
        );


    if(!label){

        return;

    }


    const start =
        workforceParseDate(
            workforcePeriod.start
        );


    const end =
        workforceParseDate(
            workforcePeriod.end
        );


    if(!start || !end){

        label.textContent =
            "Custom Analysis Period";

        return;

    }


    const sameMonth =
        start.getFullYear() === end.getFullYear()
        &&
        start.getMonth() === end.getMonth();


    if(sameMonth){

        label.textContent =
            start.toLocaleDateString(
                "en-US",
                {
                    month: "long",
                    year: "numeric"
                }
            );

        return;

    }


    label.textContent =
        `${start.toLocaleDateString(
            "en-US",
            {
                month: "short",
                day: "numeric",
                year: "numeric"
            }
        )} – ${end.toLocaleDateString(
            "en-US",
            {
                month: "short",
                day: "numeric",
                year: "numeric"
            }
        )}`;

}



/* =========================================================
   VALIDATE CUSTOM PERIOD
========================================================= */

function validateWorkforcePeriod(){

    const start =
        getWorkforceStartDate();


    const end =
        getWorkforceEndDate();


    if(!start || !end){

        return false;

    }


    if(start > end){

        showAlert(
            "The Workforce analysis start date cannot be later than the end date."
        );


        return false;

    }


    workforcePeriod.start =
        start;


    workforcePeriod.end =
        end;


    updateWorkforcePeriodLabel();


    return true;

}

/* =========================================================
   INITIALIZATION
========================================================= */

document.addEventListener(
    "DOMContentLoaded",
    () => {

        initWorkforce();

    }
);



function initWorkforce(){

    workforceConfig.role =
        document.body.dataset.role;


    workforceConfig.api =
        document.body.dataset.api;

    setWorkforceMonth(
        new Date()
    );

    console.log(
        "WORKFORCE INITIALIZED:",
        workforceConfig
    );


    if(!workforceConfig.api){

        console.error(
            "WORKFORCE API NOT FOUND"
        );

        return;
    }



    if(
        workforceConfig.role === "manager"
    ){

        loadManagerWorkforce();

    }


    else if(
        workforceConfig.role === "admin"
    ){

        loadAdminWorkforce();

    }

}



/* =========================================================
   MANAGER MAIN LOADER
========================================================= */


async function loadManagerWorkforce(){


    console.log(
        "MANAGER WORKFORCE: Loading analytics..."
    );


await Promise.allSettled([


    loadManagerKPI(),


    loadManagerAttendance(),


    loadManagerPerformanceDistribution(),


    loadManagerEmployeePerformance(),


    loadManagerPerformanceTable(),


    loadManagerStatus(),


    loadManagerPosition(),


    loadManagerHours(),


    loadManagerAwards(),


    loadManagerAI()


]);



    console.log(
        "MANAGER WORKFORCE: Analytics loaded."
    );


}



/* =========================================================
   API CONNECTION
========================================================= */


async function workforceRequest(action){


    try{


const startDate =
    getWorkforceStartDate();


const endDate =
    getWorkforceEndDate();


const url =
    `${workforceConfig.api}` +
    `?action=${encodeURIComponent(action)}` +
    `&start=${encodeURIComponent(startDate)}` +
    `&end=${encodeURIComponent(endDate)}`;


console.log(
    "WORKFORCE REQUEST:",
    {
        action,
        start: startDate,
        end: endDate,
        url
    }
);


const response =
    await fetch(url);



        if(!response.ok){

            throw new Error(
                "API ERROR"
            );

        }



        const data =
            await response.json();



        console.log(
            "WORKFORCE API:",
            action,
            data
        );



        return data;


    }


    catch(error){


        console.error(
            "WORKFORCE API FAILED:",
            action,
            error
        );


        return {

            success:false,

            data:[]

        };

    }


}




/* =========================================================
   SAFE DATA
========================================================= */


function workforceArray(result){


    if(
        Array.isArray(result)
    ){

        return result;

    }



    if(
        Array.isArray(result.data)
    ){

        return result.data;

    }



    return [];

}
/* =========================================================
   MANAGER KPI
========================================================= */

async function loadManagerKPI(){

    const result =
        await workforceRequest("kpi");

    const data =
        result.data || {};

    console.log(
        "MANAGER KPI DATA:",
        data
    );


    /* TOTAL EMPLOYEES */
    setText(
        "workforceEmployees",
        data.totalEmployees ?? 0
    );


    /* PRESENT TODAY */
    setText(
        "workforcePresent",
        data.presentToday ?? 0
    );


    /* ATTENDANCE RATE */
    setText(
        "workforceAttendanceRate",
        formatPercent(
            data.attendanceRate ?? 0
        )
    );


    /* PUNCTUALITY */
    setText(
        "workforcePunctuality",
        formatPercent(
            data.averagePunctuality ?? 0
        )
    );


    /* SCHEDULE ADHERENCE */
    setText(
        "workforceAdherence",
        formatPercent(
            data.averageScheduleAdherence ?? 0
        )
    );


    /* AVERAGE PERFORMANCE */
    setText(
        "workforcePerformance",
        formatPercent(
            data.averagePerformance ?? 0
        )
    );


    /* OVERTIME */
    setText(
        "wfOvertime",
        data.totalOvertime ?? 0
    );


    /* AWARD ELIGIBLE */
    setText(
        "wfAwardEligible",
        data.awardEligible ?? 0
    );

}
/* =========================================================
   ATTENDANCE TREND CHART
========================================================= */


async function loadManagerAttendance(){


    const result =
        await workforceRequest(
            "attendance"
        );



    const rows =
        workforceArray(result);



    const canvas =
        document.getElementById(
            "attendanceChart"
        );



    if(
        !canvas ||
        !rows.length
    ){

        return;

    }



    destroyChart(
        "attendance"
    );



    managerCharts.attendance =

    new Chart(
        canvas,
        {


        type:"line",


        data:{


            labels:

            rows.map(
                item =>
                item.date ??
                item.attendance_date
            ),



            datasets:[{

                label:
                "Attendance Rate",


                data:

                rows.map(
                    item =>
                    Number(
                        item.attendanceRate ??
                        item.attendance_rate ??
                        0
                    )
                ),


                tension:.4


            }]

        },


        options:{

            responsive:true,

            maintainAspectRatio:false


        }


    });


}









/* =========================================================
   PERFORMANCE DISTRIBUTION
========================================================= */

async function loadManagerPerformanceDistribution(){


    const result =
        await workforceRequest(
            "performance_distribution"
        );


const data =
    result.data || {};

const rows = [

{
    label:"90-100",
    value:data["90-100"] ?? 0
},

{
    label:"80-89",
    value:data["80-89"] ?? 0
},

{
    label:"70-79",
    value:data["70-79"] ?? 0
},

{
    label:"60-69",
    value:data["60-69"] ?? 0
},

{
    label:"Below 60",
    value:data["Below 60"] ?? 0
}

];


    const canvas =
        document.getElementById(
            "performanceChart"
        );


    if(!canvas || !rows.length){

        return;

    }


    destroyChart("performance");


    managerCharts.performance = new Chart(
        canvas,
        {

        type:"bar",

        data:{


            labels:

            rows.map(
                item =>
                item.label
            ),


            datasets:[{

                label:"Employees",


                data:

                rows.map(
                    item =>
                    Number(
                        item.value ?? 0
                    )
                )

            }]


        },


        options:{

            responsive:true,

            maintainAspectRatio:false

        }


        }
    );


}

async function loadManagerPerformanceTable(){


    const result =
        await workforceRequest(
            "performance"
        );


    const rows =
        workforceArray(result);



    const tbody =
        document.getElementById(
            "workforcePerformanceBody"
        );


    if(!tbody){

        return;

    }



    tbody.innerHTML="";



    rows.forEach(employee=>{


        tbody.innerHTML += `

        <tr>

<td>
${employee.employee_name ?? "-"}
</td>


<td>
${employee.position_name ?? employee.position ?? "-"}
</td>


<td>
${employee.attendance_rate ?? 0}%
</td>


<td>
${employee.punctuality_rate ?? employee.punctuality ?? 0}%
</td>


<td>
${employee.schedule_adherence_rate ?? employee.schedule_adherence ?? 0}%
</td>


<td>
${employee.working_hours ?? employee.total_hours ?? 0}
</td>


<td>
${employee.overtime_hours ?? employee.ot_hours ?? 0}
</td>


<td>
${employee.performance_score ?? 0}%
</td>


<td>
${employee.award_count ?? employee.awards ?? 0}
</td>


</tr>

        `;


    });


}

/* =========================================================
   EMPLOYEE PERFORMANCE TABLE CHART
========================================================= */


async function loadManagerEmployeePerformance(){


    const result =
        await workforceRequest(
            "performance"
        );



    const rows =
        workforceArray(result);



    const canvas =
        document.getElementById(
            "employeePerformanceChart"
        );



    if(
        !canvas ||
        !rows.length
    ){

        return;

    }



    destroyChart(
        "employeePerformance"
    );



    managerCharts.employeePerformance =

    new Chart(

        canvas,

        {


        type:"bar",


        data:{


            labels:

            rows.map(

                item =>
                item.employee_name ??
                "Employee"

            ),



            datasets:[{


                label:
                "Score",



                data:

                rows.map(

                    item =>

                    Number(

                    item.performance_score ??
                    0

                    )

                )


            }]


        },


        options:{

            responsive:true,

            maintainAspectRatio:false


        }


    });



}
/* =========================================================
   EMPLOYEE STATUS CHART
========================================================= */


async function loadManagerStatus(){


    const result =
        await workforceRequest(
            "status"
        );



    const rows =
        workforceArray(result);



    const canvas =
        document.getElementById(
            "employeeStatusChart"
        );



    if(
        !canvas ||
        !rows.length
    ){

        return;

    }



    destroyChart(
        "status"
    );



    managerCharts.status =

    new Chart(

        canvas,

        {


        type:"doughnut",


        data:{


            labels:

            rows.map(

                item =>

                item.status ??
                "Status"

            ),



            datasets:[{

                data:

                rows.map(

                    item =>

                    Number(
                        item.employee_count ??
                        item.total ??
                        item.count ??
                        0
                    )

                )

            }]


        },


        options:{

            responsive:true,

            maintainAspectRatio:false


        }


    });


}









/* =========================================================
   POSITION DISTRIBUTION
========================================================= */


async function loadManagerPosition(){


    const result =
        await workforceRequest(
            "position"
        );



    const rows =
        workforceArray(result);



    const canvas =
        document.getElementById(
            "positionDistributionChart"
        );



    if(
        !canvas ||
        !rows.length
    ){

        return;

    }



    destroyChart(
        "position"
    );



    managerCharts.position =

    new Chart(

        canvas,

        {


        type:"bar",


        data:{


            labels:

            rows.map(

                item =>
                item.position_name ??
                item.position ??
                "Position"

            ),



            datasets:[{

                label:
                "Employees",



                data:

                rows.map(

                    item =>

                    Number(

                    item.total ??
                    item.count ??
                    0

                    )

                )


            }]


        },


        options:{

            responsive:true,

            maintainAspectRatio:false


        }


    });



}

/* =========================================================
   WORKING HOURS / OVERTIME
========================================================= */
async function loadManagerHours(){

    const result =
        await workforceRequest(
            "hours"
        );


    console.log(
        "WORKING HOURS DATA:",
        result
    );


    const data =
        result.data || {};

    setText(
        "wfOvertime",
        data.total_ot_hours ??
        data.overtime_hours ??
        0
    );

    const canvas =
        document.getElementById(
            "workingHoursChart"
        );


    if(!canvas){
        return;
    }


    destroyChart("hours");


    managerCharts.hours = new Chart(
        canvas,
        {

        type:"bar",

        data:{

            labels:[

                "Total Working Hours",

                "Total Overtime Hours"

            ],


            datasets:[{

                label:
                "Hours",


                data:[

                    Number(
                        data.total_hours ?? 0
                    ),


                    Number(
                        data.total_ot_hours ??
                        data.overtime_hours ??
                        0
                    )

                ]

            }]

        },


        options:{

            responsive:true,

            maintainAspectRatio:false

        }

        }

    );


}




/* =========================================================
   AWARDS
========================================================= */
async function loadManagerAwards(){


    const result =
        await workforceRequest(
            "awards"
        );


    console.log(
        "AWARDS API DATA:",
        result
    );


    // ==============================
    // AWARD SUMMARY KPI CARDS
    // ==============================

    const summary =
        result.summary || {};



    console.log(
        "AWARD SUMMARY:",
        summary
    );

    console.log(
        "AWARD SUMMARY KEYS:",
        Object.keys(summary)
    );

    setText(
        "awardEligibleCount",
        summary.eligible ?? 0
    );



    setText(
        "workforceAwards",
        summary.total_awards ?? 0
    );



    setText(
        "awardAveragePerformance",
        formatPercent(
            summary.average_performance ?? 0
        )
    );



    // ==============================
    // AWARD TABLE
    // ==============================

    const rows =
        result.data || [];



    const tbody =
        document.getElementById(
            "workforceAwardsBody"
        );



    if(!tbody){

        console.error(
            "workforceAwardsBody NOT FOUND"
        );

        return;

    }



    tbody.innerHTML = "";



    if(!rows.length){


        tbody.innerHTML = `

        <tr>

            <td colspan="4"
                class="table-empty">

                No awards data available

            </td>

        </tr>

        `;


        return;

    }





    rows.forEach(

        award => {


            tbody.innerHTML += `


            <tr>


                <td>

                    ${
                        award.employee_name ??
                        award.name ??
                        "-"
                    }

                </td>



                <td>

                    ${
                        award.performance_score ??
                        0
                    }%

                </td>



                <td>

                    ${
                        award.award ??
                        award.award_name ??
                        award.title ??
                        "-"
                    }

                </td>



                <td>

                    ${
                        award.basis ??
                        "-"
                    }

                </td>



            </tr>


            `;


        }


    );


}



/* =========================================================
   AI INSIGHTS
========================================================= */


async function loadManagerAI(){


    const result =
        await workforceRequest(
            "ai"
        );



    const data =
        result.data || {};



    setHTML(

        "aiPerformanceInsight",

        data.performance ??
        "No performance insight available."

    );



    setHTML(

        "aiAttendanceInsight",

        data.attendance ??
        "No attendance insight available."

    );



    setHTML(

        "aiPunctualityInsight",

        data.punctuality ??
        "No punctuality insight available."

    );



    setHTML(

        "aiScheduleInsight",

        data.schedule_adherence ??
        "No schedule insight available."

    );


}









/* =========================================================
   HELPERS
========================================================= */


function setText(id,value){


    const element =
        document.getElementById(id);



    if(element){

        element.textContent =
            value ?? 0;

    }


}





function setHTML(id,value){


    const element =
        document.getElementById(id);



    if(element){

        element.innerHTML =
            value;

    }


}





function formatPercent(value){

    if(
        value === null ||
        value === undefined ||
        value === ""
    ){

        return "0%";

    }


    let number = Number(value);


    if(number <= 1){

        number = number * 100;

    }


    return number.toFixed(1) + "%";

}







function destroyChart(name){


    if(

        managerCharts[name]

        &&

        typeof managerCharts[name].destroy === "function"

    ){

        managerCharts[name].destroy();

        managerCharts[name] = null;

    }


}

/* =========================================================
   CHANGE WORKFORCE MONTH
========================================================= */

function changeWorkforceMonth(direction){

    const currentStart =
        workforceParseDate(
            getWorkforceStartDate()
        );


    if(!currentStart){

        setWorkforceMonth(
            new Date()
        );

        loadWorkforceByPeriod();

        return;

    }


    const targetMonth =
        new Date(
            currentStart.getFullYear(),
            currentStart.getMonth() + direction,
            1
        );


    setWorkforceMonth(
        targetMonth
    );


    loadWorkforceByPeriod();

}

/* =========================================================
   RELOAD ALL WORKFORCE ANALYTICS
========================================================= */

async function loadWorkforceByPeriod(){

    if(!validateWorkforcePeriod()){

        return;

    }


    const startDate =
        getWorkforceStartDate();


    const endDate =
        getWorkforceEndDate();


    console.log(
        "WORKFORCE PERIOD CHANGED:",
        {
            start: startDate,
            end: endDate
        }
    );


    /*
     * -----------------------------------------------------
     * LOAD BASED ON USER ROLE
     * -----------------------------------------------------
     */

    if(
        workforceConfig.role === "manager"
    ){

        await loadManagerWorkforce();

    }


    else if(
        workforceConfig.role === "admin"
    ){

        await loadAdminWorkforce();

    }


    else {

        console.error(
            "WORKFORCE: Unknown role:",
            workforceConfig.role
        );

    }

}

/* =========================================================
   WORKFORCE PERIOD CONTROLS
========================================================= */

document.addEventListener(
    "DOMContentLoaded",
    function(){

        const previousButton =
            document.getElementById(
                "workforcePreviousMonth"
            );


        const nextButton =
            document.getElementById(
                "workforceNextMonth"
            );


        const refreshButton =
            document.getElementById(
                "workforceRefreshBtn"
            );


        const startInput =
            document.getElementById(
                "workforceStartDate"
            );


        const endInput =
            document.getElementById(
                "workforceEndDate"
            );



        /* =========================================
           PREVIOUS MONTH
        ========================================= */

        if(previousButton){

            previousButton.addEventListener(
                "click",
                function(){

                    changeWorkforceMonth(-1);

                }
            );

        }



        /* =========================================
           NEXT MONTH
        ========================================= */

        if(nextButton){

            nextButton.addEventListener(
                "click",
                function(){

                    changeWorkforceMonth(1);

                }
            );

        }



        /* =========================================
           REFRESH
        ========================================= */

        if(refreshButton){

            refreshButton.addEventListener(
                "click",
                function(){

                    loadWorkforceByPeriod();

                }
            );

        }



        /* =========================================
           CUSTOM START DATE
        ========================================= */

        if(startInput){

            startInput.addEventListener(
                "change",
                function(){

                    if(
                        !validateWorkforcePeriod()
                    ){

                        return;

                    }


                    loadWorkforceByPeriod();

                }
            );

        }



        /* =========================================
           CUSTOM END DATE
        ========================================= */

        if(endInput){

            endInput.addEventListener(
                "change",
                function(){

                    if(
                        !validateWorkforcePeriod()
                    ){

                        return;

                    }


                    loadWorkforceByPeriod();

                }
            );

        }

    }
);