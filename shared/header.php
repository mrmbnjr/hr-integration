<?php
    $username = $_SESSION['username'] ?? "User";
    $role = strtolower( $_SESSION['role'] ?? "guest");
    $roleDisplay = ucfirst($role);
?>
<!--===HEADER===-->
<header class="top-header">
    <div class="header-left">
        <!-- MOBILE SIDEBAR BUTTON -->
        <button
            type="button"
            class="header-icon mobile-menu"
            id="mobileSidebarToggle"
            aria-label="Open menu"
            >
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="search-box">
            <i class="fa-solid fa-search"></i>
            <input type="text" placeholder="Search employee, schedule...">
        </div>
    </div>
    <div class="header-right">
        <!--=== DATE TIME ===-->
        <div class="date-time">
            <strong id="currentTime"> 00:00:00 </strong>
            <span id="currentDate"> Loading date... </span>
        </div>
        <!--=== WEATHER ===-->
        <div class="weather-wrapper">
            <button  class="header-icon" id="weatherButton">
                <i class="fa-solid fa-cloud-sun"></i>
            </button>
            <?php include "weather.php"; ?>
        </div>
<!--=== NOTIFICATIONS ===-->
<?php include "../shared/notifications.php"; ?>        <div class="user-menu">
            <div class="user-avatar">
                <?= strtoupper( substr($username,0,1) ); ?>
            </div>
            <div class="user-info">
                <strong> <?= htmlspecialchars($username); ?> </strong>
                <span> <?= htmlspecialchars($roleDisplay); ?> </span>
            </div>
        </div>
        <!--=== LOGOUT ===-->
        <button class="logout-button" id="logoutButton">
            <i class="fa-solid fa-right-from-bracket"></i>
        </button>
    </div>
    <!-- DESKTOP VIEW REQUEST MODAL -->

<div id="desktopRequestModal" class="desktop-request-modal">


    <div class="desktop-request-box">


        <div class="desktop-request-icon">

            <i class="fa-solid fa-desktop"></i>

        </div>



        <h3>
            Desktop View Recommended
        </h3>



        <p>

        For better experience using
        Schedule, Attendance, Timesheet, Leave,
        and Payroll, we recommend using Desktop View.

        </p>




        <div class="desktop-request-actions">


            <button 
            id="requestDesktopBtn"
            class="desktop-btn primary"
            >

                Request Desktop View

            </button>



            <button 
            id="continueMobileBtn"
            class="desktop-btn secondary"
            >

                Continue Mobile

            </button>


        </div>



    </div>


</div>
</header>