
/*
==================================================
 RAM-YUM WMS
 BIOMETRIC MANAGEMENT
==================================================

 CONNECT:
   - Automatically detect bridge
   - Wait for bridge startup
   - Initialize scanner
   - Check scanner device

 REGISTER:
   - Enroll fingerprint
   - Poll enrollment status
   - Retrieve fingerprint template
   - Save fingerprint to PHP API

 MATCHING:
   - Handled by shared/timesheet.js

 BRIDGE:
   http://localhost:5000

==================================================
*/

document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    console.log("BIOMETRIC JS LOADED");

    // ==================================================
    // CONFIGURATION
    // ==================================================

    const BRIDGE = "http://localhost:5000/api/Biometric";
    const BRIDGE_HEALTH = "http://localhost:5000/health";
    const PHP_API = "../api/manager/biometric.php";

    const DEVICE_NAME = "ZKTeco Live20";

    const BRIDGE_MAX_ATTEMPTS = 30;
    const BRIDGE_RETRY_DELAY = 1000;

    const ENROLL_MAX_ATTEMPTS = 60;
    const ENROLL_RETRY_DELAY = 700;

    // ==================================================
    // DOM ELEMENTS
    // ==================================================

    const connectBtn =
        document.getElementById("connectDeviceBtn");

    const deviceStatus =
        document.getElementById("deviceStatus");

    const employeeTable =
        document.getElementById("biometricTable");

    const popup =
        document.getElementById("registerPopup");

    const selectedEmployeeLabel =
        document.getElementById("selectedEmployee");

    const scanStatus =
        document.getElementById("scanStatus");

    const cancelBtn =
        document.getElementById("cancelScanBtn");

    const fingerprintScanner =
        document.querySelector(".fingerprint-scanner");

    // ==================================================
    // STATE
    // ==================================================

    let selectedEmployee = null;
    let registering = false;
    let scannerReady = false;

    let connectionPromise = null;
    let enrollmentPromise = null;
    let operationId = 0;

    // ==================================================
    // UI HELPERS
    // ==================================================

    function setDeviceStatus(message, connected) {
        if (!deviceStatus) return;

        deviceStatus.textContent = message;

        deviceStatus.classList.toggle(
            "connected",
            connected === true
        );

        deviceStatus.classList.toggle(
            "disconnected",
            connected !== true
        );
    }

    function setScanStatus(message) {
        if (scanStatus) {
            scanStatus.textContent = message;
        }
    }

    function escapeHtml(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function sleep(milliseconds) {
        return new Promise(function (resolve) {
            setTimeout(resolve, milliseconds);
        });
    }

    function isCurrentOperation(id) {
        return registering && operationId === id;
    }

    // ==================================================
    // FETCH JSON
    // ==================================================

    async function fetchJson(url, options = {}) {
        const response = await fetch(url, {
            cache: "no-store",
            ...options
        });

        const text = await response.text();

        let data;

        try {
            data = text ? JSON.parse(text) : {};
        } catch (error) {
            throw new Error(
                `Invalid JSON response (HTTP ${response.status}).`
            );
        }

        if (!response.ok) {
            throw new Error(
                data.message ||
                `Request failed (HTTP ${response.status}).`
            );
        }

        return data;
    }

    // ==================================================
    // WAIT FOR .NET BRIDGE
    // ==================================================

    async function waitForBridge() {
        let lastError = null;

        for (
            let attempt = 1;
            attempt <= BRIDGE_MAX_ATTEMPTS;
            attempt++
        ) {
            try {
                const response = await fetch(
                    BRIDGE_HEALTH,
                    {
                        method: "GET",
                        cache: "no-store"
                    }
                );

                if (!response.ok) {
                    throw new Error(
                        `Bridge health check failed: HTTP ${response.status}.`
                    );
                }

                const data = await response.json();

                if (data.success === true) {
                    console.log(
                        "BIOMETRIC BRIDGE READY:",
                        data
                    );

                    return true;
                }

                throw new Error(
                    "Bridge health check did not return success."
                );
            } catch (error) {
                lastError = error;

                setDeviceStatus(
                    `Waiting for biometric bridge... (${attempt}/${BRIDGE_MAX_ATTEMPTS})`,
                    false
                );

                console.log(
                    "Waiting for biometric bridge:",
                    attempt
                );

                await sleep(BRIDGE_RETRY_DELAY);
            }
        }

        throw new Error(
            "Cannot connect to the biometric bridge. " +
            "Check the Windows startup script and port 5000. " +
            (lastError ? lastError.message : "")
        );
    }

    // ==================================================
    // INITIALIZE AND CHECK SCANNER
    // ==================================================

    async function ensureScannerReady() {
        if (scannerReady) {
            return true;
        }

        // Prevent duplicate initialization requests.
        if (connectionPromise) {
            return connectionPromise;
        }

        connectionPromise = (async function () {
            await waitForBridge();

            setDeviceStatus(
                "Initializing fingerprint scanner...",
                false
            );

            // GET /api/Biometric/initialize
            const initData = await fetchJson(
                `${BRIDGE}/initialize`
            );

            console.log("INITIALIZE RESPONSE:", initData);

            const initMessage = String(
                initData.message || ""
            );

            if (
                /^ERROR:/i.test(initMessage) ||
                /initialization failed/i.test(initMessage)
            ) {
                throw new Error(
                    initMessage || "Scanner initialization failed."
                );
            }

            setDeviceStatus(
                "Checking fingerprint device...",
                false
            );

            // GET /api/Biometric/device
            const deviceData = await fetchJson(
                `${BRIDGE}/device`
            );

            console.log("DEVICE RESPONSE:", deviceData);

            const deviceName = String(
                deviceData.device || ""
            ).trim();

            if (
                !deviceName ||
                /^ERROR:/i.test(deviceName) ||
                /scanner not initialized/i.test(deviceName)
            ) {
                throw new Error(
                    deviceName ||
                    "Fingerprint scanner was not detected."
                );
            }

            scannerReady = true;

            setDeviceStatus(
                `Scanner Connected: ${deviceName}`,
                true
            );

            console.log("BIOMETRIC SCANNER CONNECTED");

            return true;
        })();

        try {
            return await connectionPromise;
        } catch (error) {
            scannerReady = false;
            throw error;
        } finally {
            connectionPromise = null;
        }
    }

    // ==================================================
    // CONNECT DEVICE
    // ==================================================

    async function connectScanner() {
        if (connectBtn && connectBtn.disabled) {
            return;
        }

        if (connectBtn) {
            connectBtn.disabled = true;
        }

        try {
            await ensureScannerReady();
        } catch (error) {
            console.error("CONNECT ERROR:", error);

            setDeviceStatus(
                error.message || "Scanner connection failed.",
                false
            );
        } finally {
            if (connectBtn) {
                connectBtn.disabled = false;
            }
        }
    }

    if (connectBtn) {
        connectBtn.addEventListener(
            "click",
            connectScanner
        );
    }

    // ==================================================
    // LOAD EMPLOYEES
    // ==================================================

    async function loadEmployees() {
        if (!employeeTable) {
            console.warn(
                "Biometric employee table not found."
            );
            return;
        }

        employeeTable.innerHTML = `
            <tr>
                <td colspan="4">Loading employees...</td>
            </tr>
        `;

        try {
            const result = await fetchJson(
                `${PHP_API}?action=list`,
                {
                    method: "GET",
                    credentials: "same-origin"
                }
            );

            console.log("BIOMETRIC EMPLOYEES:", result);

            if (!result.success) {
                throw new Error(
                    result.message || "Unable to load employees."
                );
            }

            const employees = Array.isArray(result.data)
                ? result.data
                : [];

            employeeTable.innerHTML = "";

            if (employees.length === 0) {
                employeeTable.innerHTML = `
                    <tr>
                        <td colspan="4">No employees found.</td>
                    </tr>
                `;
                return;
            }

            employees.forEach(function (employee) {
                const row = document.createElement("tr");

                const employeeId = String(
                    employee.employee_id ?? ""
                );

                const employeeName = String(
                    employee.employee_name ?? ""
                );

                const registeredAt = String(
                    employee.registered_at ?? "-"
                );

                const isRegistered =
                    employee.status === "Registered";

                row.innerHTML = `
                    <td>${escapeHtml(employeeId)}</td>

                    <td>${escapeHtml(employeeName)}</td>

                    <td>${escapeHtml(registeredAt)}</td>

                    <td>
                        ${
                            isRegistered
                                ? `
                                    <span
                                        class="biometric-indicator"
                                        title="Registered">
                                    </span>
                                `
                                : `
                                    <button
                                        type="button"
                                        class="register-btn"
                                        data-id="${escapeHtml(employeeId)}"
                                        data-name="${escapeHtml(employeeName)}">
                                        Register
                                    </button>
                                `
                        }
                    </td>
                `;

                employeeTable.appendChild(row);
            });

            attachRegisterButtons();
        } catch (error) {
            console.error(
                "LOAD EMPLOYEE ERROR:",
                error
            );

            employeeTable.innerHTML = `
                <tr>
                    <td colspan="4">
                        Unable to load employees:
                        ${escapeHtml(error.message)}
                    </td>
                </tr>
            `;
        }
    }

    // ==================================================
    // REGISTER BUTTONS
    // ==================================================

    function attachRegisterButtons() {
        if (!employeeTable) return;

        employeeTable
            .querySelectorAll(".register-btn")
            .forEach(function (button) {
                button.addEventListener("click", function () {
                    if (registering) return;

                    selectedEmployee = {
                        id: button.dataset.id || "",
                        name: button.dataset.name || ""
                    };

                    openRegister();
                });
            });
    }

    // ==================================================
    // OPEN REGISTRATION POPUP
    // ==================================================

    async function openRegister() {
        if (!selectedEmployee || registering) {
            return;
        }

        registering = true;

        const currentOperation = ++operationId;

        if (popup) {
            popup.style.display = "flex";
        }

        if (fingerprintScanner) {
            fingerprintScanner.classList.remove("success");
        }

        if (selectedEmployeeLabel) {
            selectedEmployeeLabel.innerHTML = `
                Employee:
                <b>
                    ${escapeHtml(selectedEmployee.id)}
                    -
                    ${escapeHtml(selectedEmployee.name)}
                </b>
            `;
        }

        setScanStatus(
            "Connecting to fingerprint scanner..."
        );

        enrollmentPromise = runEnrollment(currentOperation);

        try {
            await enrollmentPromise;
        } finally {
            enrollmentPromise = null;
        }
    }

    // ==================================================
    // ENROLL FINGERPRINT
    // ==================================================

    async function runEnrollment(currentOperation) {
        try {
            // Ensure bridge and scanner are ready first.
            await ensureScannerReady();

            if (!isCurrentOperation(currentOperation)) {
                return;
            }

            setScanStatus(
                "Place finger on scanner as instructed."
            );

            // POST /api/Biometric/enroll
            const enrollData = await fetchJson(
                `${BRIDGE}/enroll`,
                {
                    method: "POST"
                }
            );

            console.log("ENROLL RESPONSE:", enrollData);

            if (enrollData.success === false) {
                throw new Error(
                    enrollData.message ||
                    "Unable to start fingerprint enrollment."
                );
            }

            let completed = false;

            // Poll enrollment status.
            for (
                let attempt = 0;
                attempt < ENROLL_MAX_ATTEMPTS;
                attempt++
            ) {
                if (!isCurrentOperation(currentOperation)) {
                    return;
                }

                await sleep(ENROLL_RETRY_DELAY);

                const statusData = await fetchJson(
                    `${BRIDGE}/status`
                );

                console.log(
                    "ENROLL STATUS:",
                    statusData
                );

                completed = Boolean(
                    statusData.enrollCompleted
                );

                if (completed) {
                    break;
                }

                setScanStatus(
                    `Reading fingerprint... (${attempt + 1}/${ENROLL_MAX_ATTEMPTS})`
                );
            }

            if (!isCurrentOperation(currentOperation)) {
                return;
            }

            if (!completed) {
                throw new Error(
                    "Fingerprint enrollment timed out. Please try again."
                );
            }

            // GET /api/Biometric/template
            setScanStatus(
                "Getting fingerprint template..."
            );

            const templateData = await fetchJson(
                `${BRIDGE}/template`
            );

            const template = templateData.template;

            console.log(
                "FINGERPRINT TEMPLATE LENGTH:",
                typeof template === "string"
                    ? template.length
                    : 0
            );

            if (
                typeof template !== "string" ||
                template.trim().length < 50
            ) {
                throw new Error(
                    "Invalid fingerprint template returned by the scanner."
                );
            }

            if (!isCurrentOperation(currentOperation)) {
                return;
            }

            setScanStatus("Saving fingerprint...");

            const saved = await saveFingerprint(template);

            if (!saved) {
                throw new Error(
                    "The fingerprint template could not be saved."
                );
            }

            if (!isCurrentOperation(currentOperation)) {
                return;
            }

            if (fingerprintScanner) {
                fingerprintScanner.classList.add("success");
            }

            setScanStatus(
                "Fingerprint registered successfully."
            );

            registering = false;

            setTimeout(function () {
                if (popup) {
                    popup.style.display = "none";
                }

                loadEmployees();
            }, 2000);

        } catch (error) {
            console.error(
                "ENROLL ERROR:",
                error
            );

            if (isCurrentOperation(currentOperation)) {
                registering = false;

                setScanStatus(
                    error.message ||
                    "Fingerprint registration failed."
                );
            }
        }
    }

    // ==================================================
    // SAVE FINGERPRINT TO PHP API
    // ==================================================

    async function saveFingerprint(template) {
        if (!selectedEmployee) {
            throw new Error("No employee selected.");
        }

        const result = await fetchJson(
            `${PHP_API}?action=register`,
            {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    employee_id: selectedEmployee.id,
                    fingerprint_reference: template,
                    device_name: DEVICE_NAME
                })
            }
        );

        console.log("SAVE RESULT:", result);

        if (!result.success) {
            throw new Error(
                result.message ||
                "Failed to save fingerprint."
            );
        }

        return true;
    }

    // ==================================================
    // CANCEL REGISTRATION
    // ==================================================

    if (cancelBtn) {
        cancelBtn.addEventListener(
            "click",
            async function () {
                // Invalidate pending enrollment operations.
                operationId++;
                registering = false;

                if (popup) {
                    popup.style.display = "none";
                }

                setScanStatus("Registration cancelled.");

                try {
                    await waitForBridge();

                    await fetchJson(
                        `${BRIDGE}/reset`,
                        {
                            method: "POST"
                        }
                    );

                    console.log(
                        "BIOMETRIC REGISTRATION RESET"
                    );
                } catch (error) {
                    console.warn(
                        "BIOMETRIC RESET ERROR:",
                        error
                    );
                }
            }
        );
    }

    // ==================================================
    // AUTOMATIC STARTUP
    // ==================================================

    // Load employees independently of scanner availability.
    loadEmployees();

    // Automatically wait for the bridge and initialize
    // the scanner when the biometric page opens.
    connectScanner();

});
