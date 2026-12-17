/*
=========================================================
 RAM-YUM WMS
 WORKFORCE PERIOD NAVIGATION
=========================================================

 ADMIN:
 Previous Month / Current Month / Next Month

 The hidden inputs are still used by the existing
 Workforce API loader.

 This also keeps the legacy weekly navigation
 available for other Workforce pages.
=========================================================
*/

(function () {

    "use strict";


    document.addEventListener(
        "DOMContentLoaded",
        function () {


            /* =================================================
               COMMON ELEMENTS
            ================================================= */

            const startInput =
                document.getElementById(
                    "workforceStartDate"
                );


            const endInput =
                document.getElementById(
                    "workforceEndDate"
                );


            /* =================================================
               ADMIN MONTH NAVIGATION
            ================================================= */

            const previousMonth =
                document.getElementById(
                    "workforcePreviousMonth"
                );


            const nextMonth =
                document.getElementById(
                    "workforceNextMonth"
                );


            const periodLabel =
                document.getElementById(
                    "workforcePeriodLabel"
                );


            /*
             * If these three elements exist,
             * Workforce is using MONTH navigation.
             */

            if (
                previousMonth &&
                nextMonth &&
                periodLabel
            ) {

                initMonthNavigation();

                return;

            }


            /* =================================================
               LEGACY WEEK NAVIGATION
            ================================================= */

            const weekLabel =
                document.getElementById(
                    "workforceWeekLabel"
                );


            const previousWeek =
                document.getElementById(
                    "previousWorkforceWeek"
                );


            const nextWeek =
                document.getElementById(
                    "nextWorkforceWeek"
                );


            if (
                !weekLabel ||
                !previousWeek ||
                !nextWeek
            ) {

                return;

            }


            initWeekNavigation();


            /* =================================================
               MONTH NAVIGATION
            ================================================= */

            function initMonthNavigation() {


                let currentMonth =
                    getInitialMonth();


                /*
                 * Set initial values immediately.
                 */

                applyMonth(
                    false
                );


                /* ---------------------------------------------
                   PREVIOUS MONTH
                --------------------------------------------- */

                previousMonth.addEventListener(
                    "click",
                    function () {

                        currentMonth =
                            new Date(
                                currentMonth.getFullYear(),
                                currentMonth.getMonth() - 1,
                                1
                            );


                        applyMonth(
                            true
                        );

                    }
                );


                /* ---------------------------------------------
                   NEXT MONTH
                --------------------------------------------- */

                nextMonth.addEventListener(
                    "click",
                    function () {

                        currentMonth =
                            new Date(
                                currentMonth.getFullYear(),
                                currentMonth.getMonth() + 1,
                                1
                            );


                        applyMonth(
                            true
                        );

                    }
                );


                /* ---------------------------------------------
                   APPLY MONTH
                --------------------------------------------- */

                function applyMonth(
                    shouldReload
                ) {


                    const firstDay =
                        firstDayOfMonth(
                            currentMonth
                        );


                    const lastDay =
                        lastDayOfMonth(
                            currentMonth
                        );


                    /*
                     * Update hidden date inputs.
                     */

                    if (startInput) {

                        startInput.value =
                            formatISO(
                                firstDay
                            );

                    }


                    if (endInput) {

                        endInput.value =
                            formatISO(
                                lastDay
                            );

                    }


                    /*
                     * Update visible month label.
                     */

                    periodLabel.textContent =
                        currentMonth.toLocaleDateString(
                            "en-US",
                            {
                                month: "long",
                                year: "numeric"
                            }
                        );


                    /*
                     * Reload Workforce data when
                     * Previous / Next is clicked.
                     */

                    if (
                        shouldReload
                    ) {

                        triggerWorkforceLoad();

                    }

                }


            }


            /* =================================================
               LEGACY WEEK NAVIGATION
            ================================================= */

            function initWeekNavigation() {


                let weekStart =
                    getMonday(
                        new Date()
                    );


                updateWeek();


                /* ---------------------------------------------
                   PREVIOUS WEEK
                --------------------------------------------- */

                previousWeek.addEventListener(
                    "click",
                    function () {

                        weekStart =
                            addDays(
                                weekStart,
                                -7
                            );


                        applyWeek();

                    }
                );


                /* ---------------------------------------------
                   NEXT WEEK
                --------------------------------------------- */

                nextWeek.addEventListener(
                    "click",
                    function () {

                        weekStart =
                            addDays(
                                weekStart,
                                7
                            );


                        applyWeek();

                    }
                );


                function applyWeek() {


                    updateWeek();


                    if (startInput) {

                        startInput.value =
                            formatISO(
                                weekStart
                            );

                    }


                    if (endInput) {

                        endInput.value =
                            formatISO(
                                addDays(
                                    weekStart,
                                    6
                                )
                            );

                    }


                    triggerWorkforceLoad();

                }


                function updateWeek() {

                    weekLabel.textContent =
                        formatDateRange(
                            weekStart
                        );

                }

            }


            /* =================================================
               LOAD WORKFORCE
            ================================================= */

            function triggerWorkforceLoad() {


                /*
                 * Preferred Admin Workforce loader.
                 */

                if (
                    typeof window.loadWorkforceByPeriod ===
                    "function"
                ) {

                    window.loadWorkforceByPeriod();

                    return;

                }


                /*
                 * Existing Admin Workforce loader.
                 */

                if (
                    typeof window.loadAdminWorkforce ===
                    "function"
                ) {

                    window.loadAdminWorkforce();

                    return;

                }


                /*
                 * Legacy Workforce loader.
                 */

                if (
                    typeof window.loadWorkforce ===
                    "function"
                ) {

                    window.loadWorkforce();

                }

            }


            /* =================================================
               GET INITIAL MONTH
            ================================================= */

            function getInitialMonth() {


                /*
                 * If the PHP/Workforce JS already populated
                 * the start date, use that month.
                 */

                if (
                    startInput &&
                    startInput.value
                ) {

                    const parsed =
                        parseISODate(
                            startInput.value
                        );


                    if (parsed) {

                        return new Date(
                            parsed.getFullYear(),
                            parsed.getMonth(),
                            1
                        );

                    }

                }


                /*
                 * Otherwise use the current month.
                 */

                const today =
                    new Date();


                return new Date(
                    today.getFullYear(),
                    today.getMonth(),
                    1
                );

            }


            /* =================================================
               PARSE DATE
            ================================================= */

            function parseISODate(
                value
            ) {


                if (!value) {

                    return null;

                }


                const parts =
                    String(
                        value
                    ).split("-");


                if (
                    parts.length !== 3
                ) {

                    return null;

                }


                const year =
                    Number(
                        parts[0]
                    );


                const month =
                    Number(
                        parts[1]
                    );


                const day =
                    Number(
                        parts[2]
                    );


                if (
                    !Number.isInteger(year) ||
                    !Number.isInteger(month) ||
                    !Number.isInteger(day)
                ) {

                    return null;

                }


                return new Date(
                    year,
                    month - 1,
                    day
                );

            }


            /* =================================================
               FIRST DAY OF MONTH
            ================================================= */

            function firstDayOfMonth(
                date
            ) {

                return new Date(
                    date.getFullYear(),
                    date.getMonth(),
                    1
                );

            }


            /* =================================================
               LAST DAY OF MONTH
            ================================================= */

            function lastDayOfMonth(
                date
            ) {

                return new Date(
                    date.getFullYear(),
                    date.getMonth() + 1,
                    0
                );

            }


            /* =================================================
               GET MONDAY
            ================================================= */

            function getMonday(
                date
            ) {


                const result =
                    new Date(
                        date
                    );


                result.setHours(
                    0,
                    0,
                    0,
                    0
                );


                const day =
                    result.getDay();


                result.setDate(
                    result.getDate() +
                    (
                        day === 0
                            ? -6
                            : 1 - day
                    )
                );


                return result;

            }


            /* =================================================
               ADD DAYS
            ================================================= */

            function addDays(
                date,
                days
            ) {


                const result =
                    new Date(
                        date
                    );


                result.setDate(
                    result.getDate() +
                    days
                );


                return result;

            }


            /* =================================================
               FORMAT YYYY-MM-DD
            ================================================= */

            function formatISO(
                date
            ) {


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
                    `${year}-${month}-${day}`
                );

            }


            /* =================================================
               FORMAT WEEK RANGE
            ================================================= */

            function formatDateRange(
                start
            ) {


                const end =
                    addDays(
                        start,
                        6
                    );


                return (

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
                    )

                );

            }

        }
    );

})();