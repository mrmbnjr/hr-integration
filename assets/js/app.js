const express = require("express");
const bcrypt = require("bcrypt");
const crypto = require("crypto");
const { Pool } = require("pg");
const nodemailer = require("nodemailer");

const app = express();

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

const pool = new Pool({
    connectionString: process.env.DATABASE_URL,
    ssl: {
        rejectUnauthorized: false
    }
});

/*
|--------------------------------------------------------------------------
| EMAIL CONFIGURATION
|--------------------------------------------------------------------------
| Put your actual email credentials in environment variables.
*/

const transporter = nodemailer.createTransport({
    service: "gmail",
    auth: {
        user: process.env.EMAIL_USER,
        pass: process.env.EMAIL_PASSWORD
    }
});

/*
|--------------------------------------------------------------------------
| OTP STORAGE
|--------------------------------------------------------------------------
| For production, move this to Redis or a database table.
*/

const otpSessions = new Map();

/*
|--------------------------------------------------------------------------
| LOGIN
|--------------------------------------------------------------------------
*/

app.post("/api/auth/login", async (req, res) => {

    try {

        const { username, password } = req.body;

        if (!username || !password) {
            return res.status(400).json({
                success: false,
                message: "Username and password are required."
            });
        }

        const result = await pool.query(`
            SELECT
                u.user_id,
                u.username,
                u.password_hash,
                u.employee_id,
                u.role_id,
                u.status,
                r.role_name,
                e.first_name,
                e.last_name,
                e.branch_id
            FROM users u
            INNER JOIN roles r
                ON u.role_id = r.role_id
            LEFT JOIN employees e
                ON u.employee_id = e.employee_id
            WHERE u.username = $1
            LIMIT 1
        `, [username]);

        if (result.rows.length === 0) {

            return res.status(401).json({
                success: false,
                message: "Invalid username or password."
            });

        }

        const user = result.rows[0];

        if (user.status !== "Active") {

            return res.status(403).json({
                success: false,
                message: "This account is inactive."
            });

        }

        const passwordCorrect = await bcrypt.compare(
            password,
            user.password_hash
        );

        if (!passwordCorrect) {

            return res.status(401).json({
                success: false,
                message: "Invalid username or password."
            });

        }

        /*
        |--------------------------------------------------------------------------
        | GENERATE OTP
        |--------------------------------------------------------------------------
        */

        const otp = crypto
            .randomInt(100000, 999999)
            .toString();

        const otpToken = crypto
            .randomBytes(32)
            .toString("hex");

        const expiresAt = Date.now() + (30 * 60 * 1000);

        otpSessions.set(otpToken, {
            userId: user.user_id,
            otp,
            expiresAt,
            resendAttempts: 0
        });

        /*
        |--------------------------------------------------------------------------
        | SEND OTP
        |--------------------------------------------------------------------------
        */

        // Replace this with the employee/user's actual email column
        const email = user.email;

        if (email) {

            await transporter.sendMail({
                from: process.env.EMAIL_USER,
                to: email,
                subject: "RAM-YUM WMS OTP Verification",
                html: `
                    <div style="font-family:Arial">

                        <h2>RAM-YUM Workforce Management System</h2>

                        <p>Your OTP verification code is:</p>

                        <h1 style="letter-spacing:8px">
                            ${otp}
                        </h1>

                        <p>
                            This OTP will expire in
                            <strong>30 minutes</strong>.
                        </p>

                        <p>
                            If you did not request this code,
                            please ignore this email.
                        </p>

                    </div>
                `
            });

        }

        return res.json({
            success: true,
            requiresOtp: true,
            otpToken,
            role: user.role_name,
            userId: user.user_id,
            branchId: user.branch_id,
            message: "OTP sent successfully."
        });

    } catch (error) {

        console.error(error);

        return res.status(500).json({
            success: false,
            message: "Login service error."
        });

    }

});

/*
|--------------------------------------------------------------------------
| VERIFY OTP
|--------------------------------------------------------------------------
*/

app.post("/api/auth/verify-otp", async (req, res) => {

    try {

        const {
            otpToken,
            otp
        } = req.body;

        if (!otpToken || !otp) {

            return res.status(400).json({
                success: false,
                message: "OTP is required."
            });

        }

        const session = otpSessions.get(otpToken);

        if (!session) {

            return res.status(401).json({
                success: false,
                message: "OTP session is invalid or expired."
            });

        }

        /*
        |--------------------------------------------------------------------------
        | CHECK 30 MINUTE EXPIRATION
        |--------------------------------------------------------------------------
        */

        if (Date.now() > session.expiresAt) {

            otpSessions.delete(otpToken);

            return res.status(401).json({
                success: false,
                message: "OTP has expired. Please request a new code."
            });

        }

        /*
        |--------------------------------------------------------------------------
        | CHECK OTP
        |--------------------------------------------------------------------------
        */

        if (otp !== session.otp) {

            return res.status(401).json({
                success: false,
                message: "Incorrect OTP."
            });

        }

        /*
        |--------------------------------------------------------------------------
        | SUCCESS
        |--------------------------------------------------------------------------
        */

        otpSessions.delete(otpToken);

        const userResult = await pool.query(`
            SELECT
                u.user_id,
                u.username,
                u.employee_id,
                r.role_name,
                e.branch_id,
                e.first_name,
                e.last_name
            FROM users u
            INNER JOIN roles r
                ON u.role_id = r.role_id
            LEFT JOIN employees e
                ON u.employee_id = e.employee_id
            WHERE u.user_id = $1
            LIMIT 1
        `, [session.userId]);

        const user = userResult.rows[0];

        return res.json({
            success: true,
            authenticated: true,
            user: {
                userId: user.user_id,
                username: user.username,
                employeeId: user.employee_id,
                role: user.role_name,
                branchId: user.branch_id,
                firstName: user.first_name,
                lastName: user.last_name
            }
        });

    } catch (error) {

        console.error(error);

        return res.status(500).json({
            success: false,
            message: "OTP verification failed."
        });

    }

});

/*
|--------------------------------------------------------------------------
| RESEND OTP
|--------------------------------------------------------------------------
*/

app.post("/api/auth/resend-otp", async (req, res) => {

    try {

        const { otpToken } = req.body;

        const session = otpSessions.get(otpToken);

        if (!session) {

            return res.status(401).json({
                success: false,
                message: "OTP session has expired."
            });

        }

        /*
        |--------------------------------------------------------------------------
        | MAXIMUM 3 RESENDS
        |--------------------------------------------------------------------------
        */

        if (session.resendAttempts >= 3) {

            return res.status(429).json({
                success: false,
                message: "Maximum of 3 OTP resend attempts reached."
            });

        }

        session.resendAttempts++;

        const newOtp = crypto
            .randomInt(100000, 999999)
            .toString();

        session.otp = newOtp;

        /*
        | Every resend gets another 30-minute validity period.
        */

        session.expiresAt =
            Date.now() + (30 * 60 * 1000);

        /*
        |--------------------------------------------------------------------------
        | GET USER EMAIL
        |--------------------------------------------------------------------------
        */

        const result = await pool.query(`
            SELECT
                u.email,
                u.username
            FROM users u
            WHERE u.user_id = $1
            LIMIT 1
        `, [session.userId]);

        const user = result.rows[0];

        if (user?.email) {

            await transporter.sendMail({
                from: process.env.EMAIL_USER,
                to: user.email,
                subject: "RAM-YUM WMS New OTP Code",
                html: `
                    <div style="font-family:Arial">

                        <h2>RAM-YUM WMS</h2>

                        <p>Your new OTP code is:</p>

                        <h1 style="letter-spacing:8px">
                            ${newOtp}
                        </h1>

                        <p>
                            This code is valid for
                            <strong>30 minutes</strong>.
                        </p>

                        <p>
                            Resend attempt:
                            ${session.resendAttempts}/3
                        </p>

                    </div>
                `
            });

        }

        return res.json({
            success: true,
            remainingAttempts:
                3 - session.resendAttempts,
            message: "New OTP sent."
        });

    } catch (error) {

        console.error(error);

        return res.status(500).json({
            success: false,
            message: "Unable to resend OTP."
        });

    }

});

/*
|--------------------------------------------------------------------------
| LOGOUT
|--------------------------------------------------------------------------
*/

app.post("/api/auth/logout", (req, res) => {

    /*
    | When we add sessions/JWT, invalidate the session here.
    */

    return res.json({
        success: true,
        message: "Logged out successfully."
    });

});

/*
|--------------------------------------------------------------------------
| START SERVER
|--------------------------------------------------------------------------
*/

app.listen(3000, () => {

    console.log(
        "RAM-YUM WMS running on http://localhost:3000"
    );

});
function showAlert(message,type="success"){


let box=document.createElement("div");


box.className =
"system-alert "+type;



let icon =
type==="success"
?
"fa-circle-check"
:
type==="error"
?
"fa-circle-xmark"
:
"fa-triangle-exclamation";



box.innerHTML = `

<i class="fa-solid ${icon}"></i>

<div class="system-alert-message">

${message}

</div>

`;



document.body.appendChild(box);



setTimeout(()=>{

box.remove();

},4000);



}
// =====================================
// DESKTOP VIEW REQUEST
// =====================================


document.addEventListener(
"DOMContentLoaded",
()=>{


    const modal =
    document.getElementById(
        "desktopRequestModal"
    );


    if(!modal) return;



const isMobile =
/Mobi|Android/i.test(navigator.userAgent);



    const preference =
    localStorage.getItem(
        "ramyum_mobile_view"
    );



    if(isMobile && preference !== "mobile"){

        modal.classList.add("show");

    }




    const continueBtn =
    document.getElementById(
        "continueMobileBtn"
    );



    if(continueBtn){


        continueBtn.onclick = ()=>{


            localStorage.setItem(
                "ramyum_mobile_view",
                "mobile"
            );


            modal.classList.remove(
                "show"
            );


        };


    }





    const desktopBtn =
    document.getElementById(
        "requestDesktopBtn"
    );



    if(desktopBtn){


        desktopBtn.onclick = ()=>{


            alert(

            "Android:\n\n"+
            "1. Tap the browser menu ⋮\n"+
            "2. Enable Desktop Site\n\n"+
            "iPhone:\n\n"+
            "1. Tap aA\n"+
            "2. Choose Request Desktop Website"

            );


        };


    }



});