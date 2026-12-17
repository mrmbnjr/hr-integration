<?php

session_start();

require_once __DIR__ . '/config/environment.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$action = $_POST['action'] ?? '';

/*=== SECURITY SETTINGS ===*/

const OTP_LIFETIME = 60;
const MAX_OTP_ATTEMPTS = 5;
const MAX_OTP_RESENDS = 3;
const RESEND_COOLDOWN = 30;


/*=== SEND OTP EMAIL ===*/

function sendOTPEmail($email, $otp)
{
    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();

        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = wms_env('MAIL_USERNAME', '');
        $mail->Password = wms_env('MAIL_PASSWORD', '');
        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_STARTTLS;

        $mail->Port = 587;

        $mail->CharSet = 'UTF-8';

        $mail->setFrom(
            'ramyumstore@gmail.com',
            'RAM-YUM WORKFORCE MANAGEMENT'
        );

        $mail->addAddress($email);

        $mail->isHTML(true);

        $mail->Subject =
            'RAM-YUM WMS Login OTP';

        $mail->Body = '
            <div style="
                font-family:Arial,sans-serif;
                max-width:500px;
                margin:auto;
                padding:30px;
                background:#f7f5ef;
                border-radius:12px;
            ">

                <h2 style="
                    color:#7A2020;
                    margin-bottom:10px;
                ">
                    RAM-YUM WMS
                </h2>

                <p>
                    Your verification code is:
                </p>

                <div style="
                    font-size:32px;
                    font-weight:bold;
                    letter-spacing:8px;
                    color:#7A2020;
                    padding:20px 0;
                ">
                    ' . htmlspecialchars($otp) . '
                </div>

                <p style="
                    color:#666;
                    font-size:14px;
                ">
                    This OTP is valid for
                    <strong>1 minute</strong>.
                </p>

                <p style="
                    color:#666;
                    font-size:13px;
                ">
                    If you did not attempt to log in,
                    you can safely ignore this email.
                </p>

            </div>
        ';

        $mail->AltBody =
            "Your RAM-YUM WMS OTP is: $otp\n\n" .
            "This OTP is valid for 1 minute.";

        $mail->send();

        return true;

    } catch (Exception $e) {

        $_SESSION['email_error'] =
            $mail->ErrorInfo;

        return false;
    }
}


/*=== LOGIN ===*/

if ($action === 'login') {

    $username =
        trim($_POST['username'] ?? '');

    $password =
        $_POST['password'] ?? '';

    if (
        $username === '' ||
        $password === ''
    ) {

        $_SESSION['error'] =
            'Username and password are required.';

        header('Location: login.php');
        exit;
    }


    /*=== DATABASE LOGIN ===*/

    try {
        $sql = "
            SELECT
            u.*,
            r.role_name,
            e.branch_id,
            CONCAT(
                e.first_name,
                ' ',
                COALESCE(CONCAT(e.middle_name, ' '), ''),
                e.last_name
            ) AS employee_name

            FROM users AS u
            LEFT JOIN roles AS r
            ON r.role_id = u.role_id
            LEFT JOIN employees AS e
            ON e.employee_id = u.employee_id

            WHERE
            u.username = ?
            OR u.email = ?
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ss",
            $username,
            $username
        );
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
    } catch (PDOException $e) {

        $_SESSION['error'] =
            'Login database error: ' .
            $e->getMessage();

        header('Location: login.php');
        exit;
    }


    /*=== CHECK USER ===*/

    if (!$user) {

        $_SESSION['error'] =
            'Invalid username or password.';

        header('Location: login.php');
        exit;
    }


    /*=== CHECK PASSWORD ===*/

    if (
        empty($user['password_hash']) ||
        !password_verify(
            $password,
            $user['password_hash']
        )
    ) {

        $_SESSION['error'] =
            'Invalid username or password.';

        header('Location: login.php');
        exit;
    }


    /*=== CHECK STATUS ===*/

    if (
        isset($user['status']) &&
        strtolower(trim($user['status'])) !== 'active'
    ) {

        $_SESSION['error'] =
            'This account is inactive.';

        header('Location: login.php');
        exit;
    }


    /*=== GET ROLE ===*/

    $role =
        $user['role_name']?? '';


    /*=== CHECK EMAIL ===*/

    if (
        empty($user['email'])
    ) {

        $_SESSION['error'] =
            'This account does not have an email address.';

        header('Location: login.php');
        exit;
    }


    /*=== GENERATE OTP ===*/

    $otp =
        random_int(
            100000,
            999999
        );


    /*=== STORE OTP ===*/

    $_SESSION['otp_code'] =
        (string)$otp;

    $_SESSION['otp_expires'] =
        time() + OTP_LIFETIME;

    $_SESSION['otp_attempts'] =
        0;

    $_SESSION['otp_resends'] =
        0;

    $_SESSION['last_otp_sent'] =
        time();


    /*=== STORE USER ===*/

    $_SESSION['pending_user'] = [

        'user_id' =>
            $user['user_id'] ?? null,

        'employee_id' =>
            $user['employee_id'] ?? null,

        'role' =>
           strtolower($role),

        'branch_id' =>
            $user['branch_id'] ?? null,

        'email' =>
            $user['email']
    ];


    /*=== SEND OTP ===*/

    if (
        !sendOTPEmail(
            $user['email'],
            $otp
        )
    ) {

        $emailError =
            $_SESSION['email_error']
            ?? 'Unknown email error.';

        unset(
            $_SESSION['otp_code'],
            $_SESSION['otp_expires'],
            $_SESSION['otp_attempts'],
            $_SESSION['otp_resends'],
            $_SESSION['last_otp_sent'],
            $_SESSION['pending_user'],
            $_SESSION['email_error']
        );

        $_SESSION['error'] =
            'Unable to send OTP email: ' .
            $emailError;

        header('Location: login.php');
        exit;
    }


    /*=== GO TO OTP INSIDE LOGIN.PHP ===*/

    header(
        'Location: login.php?otp=1'
    );

    exit;
}


/*=== VERIFY OTP ===*/

if ($action === 'verify_otp') {

    /*=== CHECK SESSION ===*/

    if (
        !isset($_SESSION['otp_code']) ||
        !isset($_SESSION['pending_user'])
    ) {

        $_SESSION['error'] =
            'Your login session has expired. Please login again.';

        header('Location: login.php');
        exit;
    }


    /*=== CHECK OTP EXPIRATION ===*/

    if (
        !isset($_SESSION['otp_expires']) ||
        time() > $_SESSION['otp_expires']
    ) {

        unset(
            $_SESSION['otp_code'],
            $_SESSION['otp_expires'],
            $_SESSION['otp_attempts'],
            $_SESSION['otp_resends'],
            $_SESSION['last_otp_sent'],
            $_SESSION['pending_user']
        );

        $_SESSION['error'] =
            'OTP expired. Please login again.';

        header('Location: login.php');
        exit;
    }


    /*=== CHECK ATTEMPT LIMIT ===*/

    if (
        ($_SESSION['otp_attempts'] ?? 0)
        >= MAX_OTP_ATTEMPTS
    ) {

        unset(
            $_SESSION['otp_code'],
            $_SESSION['otp_expires'],
            $_SESSION['otp_attempts'],
            $_SESSION['otp_resends'],
            $_SESSION['last_otp_sent'],
            $_SESSION['pending_user']
        );

        $_SESSION['error'] =
            'Too many incorrect OTP attempts. Please login again.';

        header('Location: login.php');
        exit;
    }


    /*=== GET OTP DIGITS ===*/

    $otp1 =
        trim($_POST['otp1'] ?? '');

    $otp2 =
        trim($_POST['otp2'] ?? '');

    $otp3 =
        trim($_POST['otp3'] ?? '');

    $otp4 =
        trim($_POST['otp4'] ?? '');

    $otp5 =
        trim($_POST['otp5'] ?? '');

    $otp6 =
        trim($_POST['otp6'] ?? '');


    $enteredOtp =
        $otp1 .
        $otp2 .
        $otp3 .
        $otp4 .
        $otp5 .
        $otp6;


    /*=== VALIDATE OTP ===*/

    if (
        !preg_match(
            '/^\d{6}$/',
            $enteredOtp
        )
    ) {

        $_SESSION['error'] =
            'Please enter the complete 6-digit OTP.';

        header(
            'Location: login.php?otp=1'
        );

        exit;
    }


    /*=== VERIFY OTP ===*/

    if (
        !hash_equals(
            $_SESSION['otp_code'],
            $enteredOtp
        )
    ) {

        $_SESSION['otp_attempts'] =
            ($_SESSION['otp_attempts'] ?? 0) + 1;


        $remaining =
            MAX_OTP_ATTEMPTS -
            $_SESSION['otp_attempts'];


        if ($remaining <= 0) {

            unset(
                $_SESSION['otp_code'],
                $_SESSION['otp_expires'],
                $_SESSION['otp_attempts'],
                $_SESSION['otp_resends'],
                $_SESSION['last_otp_sent'],
                $_SESSION['pending_user']
            );

            $_SESSION['error'] =
                'Too many incorrect OTP attempts. Please login again.';

            header('Location: login.php');
            exit;
        }


        $_SESSION['error'] =
            'Incorrect OTP. ' .
            $remaining .
            ' attempt(s) remaining.';

        header(
            'Location: login.php?otp=1'
        );

        exit;
    }


    /*=== OTP SUCCESS ===*/

    $user =
        $_SESSION['pending_user'];


    /*=== AUTHENTICATE USER ===*/

    $_SESSION['authenticated'] =
        true;

    $_SESSION['user_id'] =
        $user['user_id'];

    $_SESSION['employee_id'] =
        $user['employee_id'];

    $_SESSION['role'] =
        strtolower($user['role']);

    $_SESSION['branch_id'] =
        $user['branch_id'];


/*=== UPDATE LAST LOGIN ===*/

try {


    $stmt = $conn->prepare("

        UPDATE users

        SET last_login_at = NOW()

        WHERE user_id = ?

    ");



    $stmt->bind_param(
        "i",
        $user['user_id']
    );



    $stmt->execute();



} catch (Exception $e) {


    /*
    Login continues even if
    last login update fails
    */


}
    /*=== REMOVE OTP DATA ===*/

    unset(
        $_SESSION['otp_code'],
        $_SESSION['otp_expires'],
        $_SESSION['otp_attempts'],
        $_SESSION['otp_resends'],
        $_SESSION['last_otp_sent'],
        $_SESSION['pending_user']
    );


    /*=== ROLE REDIRECT ===*/

    if (
        strtolower($user['role']) === 'admin'
    ) {

        header(
            'Location: admin/dashboard.php'
        );
        exit;
    }


    if (
        strtolower($user['role']) === 'manager'
    ) {

        header(
            'Location: manager/dashboard.php'
        );

        exit;
    }

    if (
    strtolower($user['role']) === 'employee'
    ) {

        header(
            'Location: employee/dashboard.php'
        );

        exit;
    }


    /*=== UNAUTHORIZED ROLE ===*/

    session_unset();
    session_destroy();

    session_start();

    $_SESSION['error'] =
        'Your account does not have access to the system.';

    header('Location: login.php');

    exit;
}


/*=== RESEND OTP ===*/

if ($action === 'resend_otp') {

    /*=== CHECK LOGIN SESSION ===*/

    if (
        !isset($_SESSION['pending_user'])
    ) {

        $_SESSION['error'] =
            'Your login session has expired. Please login again.';

        header('Location: login.php');

        exit;
    }


    /*=== INITIALIZE COUNTERS ===*/

    if (
        !isset($_SESSION['otp_resends'])
    ) {

        $_SESSION['otp_resends'] = 0;
    }


    /*=== CHECK RESEND LIMIT ===*/

    if (
        $_SESSION['otp_resends'] >= MAX_OTP_RESENDS
    ) {

        /*
        | Clear the OTP session completely.
        | The user must authenticate again.
        */

        unset(
            $_SESSION['otp_code'],
            $_SESSION['otp_expires'],
            $_SESSION['otp_attempts'],
            $_SESSION['otp_resends'],
            $_SESSION['last_otp_sent'],
            $_SESSION['pending_user']
        );

        $_SESSION['error'] =
            'Maximum OTP resend attempts reached. Please login again.';

        header('Location: login.php');

        exit;
    }


    /*=== CHECK RESEND COOLDOWN ===*/

    $lastSent =
        $_SESSION['last_otp_sent']
        ?? 0;

    $elapsed =
        time() - $lastSent;


    if (
        $elapsed < RESEND_COOLDOWN
    ) {

        $remaining =
            RESEND_COOLDOWN - $elapsed;

        $_SESSION['error'] =
            'Please wait ' .
            $remaining .
            ' seconds before requesting another OTP.';

        header(
            'Location: login.php?otp=1'
        );

        exit;
    }


    /*=== GENERATE NEW OTP ===*/

    $otp =
        random_int(
            100000,
            999999
        );


    /*=== REPLACE OLD OTP ===*/

    $_SESSION['otp_code'] =
        (string)$otp;

    $_SESSION['otp_expires'] =
        time() + OTP_LIFETIME;

    $_SESSION['otp_attempts'] =
        0;

    $_SESSION['last_otp_sent'] =
        time();

    $_SESSION['otp_resends']++;


    /*=== GET EMAIL ===*/

    $email =
        $_SESSION['pending_user']['email'];


    /*=== SEND NEW OTP ===*/

    if (
        !sendOTPEmail(
            $email,
            $otp
        )
    ) {

        $emailError =
            $_SESSION['email_error']
            ?? 'Unknown email error.';

        unset(
            $_SESSION['email_error']
        );

        $_SESSION['error'] =
            'Unable to resend OTP: ' .
            $emailError;

        header(
            'Location: login.php?otp=1'
        );

        exit;
    }


    /*=== SUCCESS ===*/

    $_SESSION['success'] =
        'A new OTP has been sent to your email.';

    header(
        'Location: login.php?otp=1'
    );

    exit;
}


/*=== LOGOUT ===*/

if ($action === 'logout') {

    $_SESSION = [];

    if (
        ini_get('session.use_cookies')
    ) {

        $params =
            session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    header('Location: login.php');

    exit;
}


/*=== INVALID ACTION ===*/

$_SESSION['error'] =
    'Invalid request.';

header('Location: login.php');

exit;