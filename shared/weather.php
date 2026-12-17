<!--WEATHER POPUP-->
<div class="popup weather-popup" id="weatherPopup">
    <!-- ANIMATED BACKGROUND -->
    <div class="weather-animation" id="weatherAnimation">
        <div class="weather-cloud cloud-one"></div>
        <div class="weather-cloud cloud-two"></div>
        <div class="weather-rain" id="weatherRain"> </div>
        <div class="weather-lightning" id="weatherLightning"> </div>
    </div>
    <!-- CONTENT -->
    <div class="weather-content">
        <!-- HEADER -->
        <div class="weather-location">
            <i data-lucide="map-pin"></i>
            <span id="weatherLocation"> Detecting location... </span>
        </div>
        <!-- CURRENT WEATHER -->
        <div class="weather-current">
            <i class="weather-main-icon" id="weatherIcon" data-lucide="sun"> </i>
            <div class="weather-temperature">
                <strong id="currentTemp"> --° </strong>
                <span id="weatherCondition"> Loading... </span>
            </div>
        </div>
        <!-- WEATHER DETAILS -->
        <div class="weather-details">
            <div class="weather-detail-card">
                <i data-lucide="thermometer"> </i>
                <small> Feels Like </small>
                <strong id="feelsLike"> --° </strong>
            </div>
            <div class="weather-detail-card">
                <i data-lucide="droplets"> </i>
                <small> Humidity </small>
                <strong id="humidity"> --% </strong>
            </div>
            <div class="weather-detail-card">
                <i data-lucide="wind"> </i>
                <small> Wind </small>
                <strong id="wind"> -- </strong>
            </div>
        </div>
        <!-- WEATHER WARNING -->
        <div class="weather-alert" id="weatherAlert">
            <i data-lucide="triangle-alert"></i>
            <span> Checking weather alerts... </span>
        </div>
        <!-- HOURLY FORECAST -->
        <div class="hourly-title"> Today's Forecast </div>
        <div class="hourly-weather" id="hourlyWeather"> </div>
    </div>
</div>