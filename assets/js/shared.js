/*---===SIDEBAR===---*/
const sidebar =
document.getElementById("sidebar");
const sidebarToggle =
document.getElementById("sidebarToggle");
if(sidebarToggle && sidebar){
    sidebarToggle.addEventListener(
        "click",
        ()=>{
            sidebar.classList.toggle(
                "collapsed"
            );
        }
    );
}
/*---===APPERANCE===---*/
const themeToggle =
document.getElementById("themeToggle");
if(themeToggle){
    themeToggle.addEventListener(
        "click",
        ()=>{
            const current =
            document.documentElement
            .getAttribute(
                "data-theme"
            );
            document.documentElement
            .setAttribute(
                "data-theme",
                current === "dark"
                ?
                "light"
                :
                "dark"
            );
        }
    );
}
/*---===CHATBOT===---*/
const chatbotToggle = document.getElementById("chatbotToggle");
const chatbotPanel = document.getElementById("chatbotPanel");
const chatbotClose = document.getElementById("chatbotClose");
if(chatbotToggle && chatbotPanel){
    chatbotToggle.onclick = ()=>{
        chatbotPanel.classList.toggle("show");
    };
}
if(chatbotClose && chatbotPanel){
    chatbotClose.onclick = ()=>{
        chatbotPanel.classList.remove(
            "show"
        );
    };
}

/*==================================================
 LOGOUT MODAL
==================================================*/


const logoutButton =
document.getElementById(
    "logoutButton"
);


const logoutModal =
document.getElementById(
    "logoutModal"
);


const cancelLogout =
document.getElementById(
    "cancelLogout"
);





// OPEN LOGOUT MODAL

if(
    logoutButton &&
    logoutModal
){

    logoutButton.addEventListener(
        "click",
        ()=>{

            logoutModal.classList.add(
                "show"
            );

        }
    );

}


// CANCEL LOGOUT

if(
    cancelLogout &&
    logoutModal
){

    cancelLogout.addEventListener(
        "click",
        ()=>{

            logoutModal.classList.remove(
                "show"
            );

        }
    );

}

// CLICK OUTSIDE TO CLOSE

if(logoutModal){

    logoutModal.addEventListener(
        "click",
        (e)=>{


            if(
                e.target === logoutModal
            ){

                logoutModal.classList.remove(
                    "active"
                );

            }


        }
    );

}
/*---===DATE AND TIME===---*/
function updateDateTime(){
    const now =
    new Date();
    const currentTime =
    document.getElementById(
        "currentTime"
    );
    const currentDate =
    document.getElementById(
        "currentDate"
    );
    const dashboardDate =
    document.getElementById(
        "dashboardDate"
    );
    const time =
    now.toLocaleTimeString(
        "en-US",
        {
            hour:"2-digit",
            minute:"2-digit",
            second:"2-digit"
        }
    );
    const date =
    now.toLocaleDateString(
        "en-US",
        {
            weekday:"long",
            month:"long",
            day:"numeric",
            year:"numeric"
        }
    );
    if(currentTime){
        currentTime.textContent =
        time;
    }
    if(currentDate){
        currentDate.textContent =
        date;
    }
    if(dashboardDate){
        dashboardDate.textContent =
        date;
    }
}
updateDateTime();
setInterval(
    updateDateTime,
    1000
);
/*---===WEATHER POPUP===---*/
const weatherButton =
document.getElementById(
"weatherButton"
);
const weatherPopup =
document.getElementById(
"weatherPopup"
);
if(weatherButton && weatherPopup){
    weatherButton.addEventListener(
        "click",
        ()=>{
            weatherPopup.classList.toggle(
                "show"
            );
        }
    );
}
if(window.lucide){
    lucide.createIcons();
}
/*WEATHER ENGINE*/
const weatherLocation =
document.getElementById(
    "weatherLocation"
);
const currentTemp =
document.getElementById(
    "currentTemp"
);
const weatherCondition =
document.getElementById(
    "weatherCondition"
);
const weatherIcon =
document.getElementById(
    "weatherIcon"
);
const feelsLike =
document.getElementById(
    "feelsLike"
);
const humidity =
document.getElementById(
    "humidity"
);
const wind =
document.getElementById(
    "wind"
);
const hourlyWeather =
document.getElementById(
    "hourlyWeather"
);
const weatherAlert =
document.getElementById(
    "weatherAlert"
);
const weatherAnimation =
document.getElementById(
    "weatherAnimation"
);
const weatherRain =
document.getElementById(
    "weatherRain"
);
const weatherLightning =
document.getElementById(
    "weatherLightning"
);
/*AUTO LOCATION*/
function loadRAMWeather(){
    if(!navigator.geolocation){
        if(weatherLocation){
            weatherLocation.textContent =
            "Location unavailable";
        }
        return;
    }
    if(weatherLocation){
        weatherLocation.textContent =
        "Detecting location...";
    }
    navigator.geolocation.getCurrentPosition(
    (position)=>{
        let lat =
        position.coords.latitude;
        let lon =
        position.coords.longitude;
        getWeatherByCoordinates(
            lat,
            lon
        );
    },
        (error)=>{
            console.log(
                "GPS ERROR",
                error
            );
            if(weatherLocation){
                weatherLocation.textContent =
                "Location denied";
            }
        }
    );
}
/*GET WEATHER BY COORDINATES*/
function getWeatherByCoordinates(
    lat,
    lon
){
    fetch(
        `../api/weather.php?lat=${lat}&lon=${lon}`
    )
    .then(response=>response.json())
    .then(data=>{
        console.log(
            "RAM WEATHER:",
            data
        );
        if(data.error){
            console.log(data.error);
            return;
        }
        updateWeather(
            data
        );
    })
    .catch(error=>{
        console.error(
            "Weather Error:",
            error
        );
    });
}
/*UPDATE WEATHER*/
function updateWeather(data){
    const current =
    data.current;
    const location =
    data.location;
    if(weatherLocation){
        weatherLocation.textContent =
        location.name+
        ", "+
        location.country;
    }
    if(currentTemp){
        currentTemp.textContent =
        Math.round(
            current.temp_c
        )
        +"°";
    }
    if(weatherCondition){
        weatherCondition.textContent =
        current.condition.text;
    }
    if(feelsLike){
        feelsLike.textContent =
        Math.round(
            current.feelslike_c
        )
        +"°";
    }    
    if(humidity){
        humidity.textContent =
        current.humidity+
        "%";
    }
    if(wind){
        wind.textContent =
        Math.round(
            current.wind_kph
        )
        +
        " km/h";
    }
    changeWeatherIcon(
        current.condition.text
    );
    changeWeatherTheme(
        current.condition.text
    );
    createHourlyForecast(
        data.forecast
        .forecastday[0]
        .hour
    );
    createWeatherAlert(
        data.alerts
    );
    if(window.lucide){
        lucide.createIcons();
    }
}
/*WEATHER ICON*/
function getWeatherIcon(
    condition
){
    condition =
    condition.toLowerCase();
    if(
        condition.includes("thunder")
        ||
        condition.includes("storm")
    ){
    return "cloud-lightning";
    }
    if(
        condition.includes("rain")
        ||
        condition.includes("drizzle")
    ){
        return "cloud-rain";
    }
    if(
        condition.includes("cloud")
    ){
        return "cloud";
    }
    if(
        condition.includes("fog")
    ){
        return "cloud-fog";
    }
    if(
        condition.includes("clear")
        ||
        condition.includes("sunny")
    ){
        return "sun";
    }
        return "cloud-sun";
}
function changeWeatherIcon(
    condition
){
    if(!weatherIcon)
    return;
    weatherIcon.setAttribute(
        "data-lucide",
        getWeatherIcon(condition)
    );
    if(window.lucide){
        lucide.createIcons();
    }
}
/*WEATHER THEME*/
function changeWeatherTheme(
    condition
){
    if(!weatherPopup)
    return;
    condition =
    condition.toLowerCase();
    weatherPopup.classList.remove(
        "sunny",
        "cloudy",
        "rain",
        "storm"
    );
    stopRain();
    if(
        condition.includes("storm")
        ||
        condition.includes("thunder")
    ){
        weatherPopup.classList.add(
            "storm"
        );
        startRain();
        startLightning();
    }
    else if(
        condition.includes("rain")
    ){
        weatherPopup.classList.add(
            "rain"
        );
        startRain();
    }
    else if(
        condition.includes("cloud")
    ){
        weatherPopup.classList.add(
            "cloudy"
        );
    }
    else{
        weatherPopup.classList.add(
            "sunny"
        );
    }
}
/*HOURLY FORECAST*/
function createHourlyForecast(hours){
    if(!hourlyWeather)
    return;
    hourlyWeather.innerHTML="";
    hours.slice(0,12)
    .forEach(hour=>{
        let date =
        new Date(
            hour.time
        );
        let time =
        date.toLocaleTimeString(
            "en-US",
            {
                hour:"numeric",
                minute:"2-digit"
            }
        );
        let card =
        document.createElement(
            "div"
        );
        card.className =
            "hour-card";
        card.innerHTML = `
            <span>
                ${time}
            </span>
            <i 
                data-lucide="${
                    getWeatherIcon(
                        hour.condition.text
                    )
                }">
            </i>
            <strong>
                ${Math.round(hour.temp_c)}°
            </strong>
        `;
        hourlyWeather.appendChild(card);
    });
    if(window.lucide){
        lucide.createIcons();
    }
}
/*WEATHER WARNING*/
function createWeatherAlert(alerts){
    if(!weatherAlert)
    return;
    if(
        alerts &&
        alerts.alert &&
        alerts.alert.length
    ){
        weatherAlert.innerHTML = `
            <i data-lucide="triangle-alert"></i>
            <span>
                ${alerts.alert[0].headline}
            </span>
        `;
    }
    else{
        weatherAlert.innerHTML = `
            <i data-lucide="circle-check"></i>
            <span>
                No weather warnings today
            </span>
        `;
    }
    if(window.lucide){
        lucide.createIcons();
    }
}
/*WEATHER ANIMATION SYSTEM*/
function startRain(){
    if(!weatherRain)
    return;
    weatherRain.innerHTML="";
    for(let i=0;i<40;i++){
        let drop =
        document.createElement(
            "span"
        );
        drop.style.left =
        Math.random()*100+"%";
        drop.style.animationDelay =
        (
            Math.random()*2
        )
        +
        "s";
        drop.style.animationDuration =
        (
            0.8+
            Math.random()
        )
        +
        "s";
        weatherRain.appendChild(
            drop
        );
    }
}
function stopRain(){
    if(weatherRain){
        weatherRain.innerHTML="";
    }
}
/*LIGHTNING EFFECT*/
let lightningTimer;
function startLightning(){
    if(!weatherLightning)
    return;
    clearInterval(
        lightningTimer
    );
    lightningTimer =
    setInterval(()=>{
        weatherLightning.classList.add(
            "flash"
        );
        setTimeout(()=>{
            weatherLightning.classList.remove(
                "flash"
            );
        },700);
    },6000);
}
/*STOP LIGHTNING*/
function stopLightning(){
    clearInterval(
        lightningTimer
    );
    if(weatherLightning){
        weatherLightning.classList.remove(
            "flash"
        );
    }
}
/*LOCATION SEARCH*/
const weatherSearch =
document.getElementById(
    "weatherSearch"
);
const weatherInput =
document.getElementById(
    "weatherLocationInput"
);
if(weatherSearch && weatherInput){
    weatherSearch.addEventListener(
        "click",
        ()=>{
            let location =
            weatherInput.value.trim();
            if(location===""){
                return;
            }
            getWeatherByLocation(
                location
            );
        }
    );
}
/*SEARCH LOCATION WEATHER*/
function getWeatherByLocation(
    location
){
    fetch(
        `../api/weather.php?location=${encodeURIComponent(location)}`
    )
    .then(response=>response.json())
    .then(data=>{
        console.log(
            "SEARCH WEATHER:",
            data
        );
        if(data.error){
            console.log(
                data.error
            );
            return;
        }
        updateWeather(
            data
        );
    })
    .catch(error=>{
        console.error(
            "Search Weather Error:",
            error
        );
    });
}
/*CLEAR WEATHER WHEN CHANGED*/
function resetWeatherAnimation(){
    stopRain();
    stopLightning();
    if(weatherPopup){
        weatherPopup.classList.remove(
            "sunny",
            "cloudy",
            "rain",
            "storm"
        );
    }
}


/*==================================================
 INITIAL LOAD
==================================================*/


document.addEventListener(

"DOMContentLoaded",

()=>{


loadRAMWeather();

setInterval(


30000

);



}

);
// =====================================
// MOBILE SIDEBAR
// =====================================

document.addEventListener(
    "DOMContentLoaded",
    () => {

        const sidebar =
            document.getElementById("sidebar");

        const mobileToggle =
            document.getElementById(
                "mobileSidebarToggle"
            );


        if(!sidebar || !mobileToggle){

            return;

        }


        mobileToggle.addEventListener(
            "click",
            () => {

                sidebar.classList.toggle(
                    "mobile-open"
                );

            }
        );


    }
);

/* =========================================
   GLOBAL SYSTEM ALERT
   Used by Timesheet and biometric scanning
   ========================================= */

window.showAlert = function(message, type = "success") {

    let box = document.createElement("div");

    box.className = "system-alert " + type;

    const icon =
        type === "success"
            ? "fa-circle-check"
            : type === "error"
                ? "fa-circle-xmark"
                : "fa-triangle-exclamation";

    const iconElement = document.createElement("i");
    iconElement.className = "fa-solid " + icon;

    const messageElement = document.createElement("div");
    messageElement.className = "system-alert-message";
    messageElement.textContent = String(message ?? "");

    box.appendChild(iconElement);
    box.appendChild(messageElement);

    document.body.appendChild(box);

    setTimeout(() => {
        box.remove();
    }, 4000);
};
