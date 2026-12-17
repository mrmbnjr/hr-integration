<?php

session_start();

$error = $_SESSION['error'] ?? '';

unset($_SESSION['error']);

$showOtp =
    isset($_GET['otp']) &&
    $_GET['otp'] === '1' &&
    isset($_SESSION['pending_user']) &&
    isset($_SESSION['otp_code']);

$remainingTime = 0;

if (isset($_SESSION['otp_expires'])) {

    $remainingTime = max(
        0,
        $_SESSION['otp_expires'] - time()
    );
}

$resendCount =
    $_SESSION['otp_resends'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>RAM-YUM WMS | Login</title>

    <link rel="stylesheet" href="assets/css/shared.css">

</head>

<body>

<div class="login-screen">

    <div class="login-panel">

        <div class="login-box">

            <?php if (!$showOtp): ?>

                <!-- LOGIN -->

                <img
                    src="assets/images/logo.png"
                    alt="RAM-YUM WMS Logo"
                    class="login-box-logo"
                >

                <h2>
                    Welcome Back
                </h2>

                <p>
                    Login to your workforce management account.
                </p>


                <?php if ($error !== ''): ?>

                    <div class="error-message">

                        <?= htmlspecialchars(
                            $error,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                <?php endif; ?>


                <form
                    method="POST"
                    action="auth.php"
                    autocomplete="off"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="login"
                    >


                    <div class="form-group">

                        <label
                            for="username"
                            class="form-label"
                        >
                            Username or Email
                        </label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control"
                            placeholder="Enter username or email"
                            autocomplete="username"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label
                            for="password"
                            class="form-label"
                        >
                            Password
                        </label>

                        <div class="password-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Enter password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                id="passwordToggle"
                            >
                                Show
                            </button>

                        </div>

                    </div>


                    <button
                        type="submit"
                        class="btn-primary"
                    >
                        Login
                    </button>

                </form>


            <?php else: ?>

                <!-- OTP -->

                <div class="otp-screen">

                    <img
                        src="assets/images/logo.png"
                        alt="RAM-YUM WMS Logo"
                        class="login-box-logo"
                    >

                    <h2>
                        OTP Verification
                    </h2>

                    <p>
                        Enter the 6-digit verification code
                        sent to your registered email.
                    </p>


                    <?php if ($error !== ''): ?>

                        <div class="error-message">

                            <?= htmlspecialchars(
                                $error,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </div>

                    <?php endif; ?>


                    <!-- OTP TIMER -->

                    <div id="otpTimer">
                        01:00
                    </div>


                    <!-- OTP FORM -->

                    <form
                        method="POST"
                        action="auth.php"
                        id="otpForm"
                        autocomplete="off"
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="verify_otp"
                        >


                        <div class="otp-inputs">

                            <input
                                type="text"
                                id="otp1"
                                name="otp1"
                                class="otp-input"
                                maxlength="1"
                                inputmode="numeric"
                                pattern="[0-9]"
                                required
                            >

                            <input
                                type="text"
                                id="otp2"
                                name="otp2"
                                class="otp-input"
                                maxlength="1"
                                inputmode="numeric"
                                pattern="[0-9]"
                                required
                            >

                            <input
                                type="text"
                                id="otp3"
                                name="otp3"
                                class="otp-input"
                                maxlength="1"
                                inputmode="numeric"
                                pattern="[0-9]"
                                required
                            >

                            <input
                                type="text"
                                id="otp4"
                                name="otp4"
                                class="otp-input"
                                maxlength="1"
                                inputmode="numeric"
                                pattern="[0-9]"
                                required
                            >

                            <input
                                type="text"
                                id="otp5"
                                name="otp5"
                                class="otp-input"
                                maxlength="1"
                                inputmode="numeric"
                                pattern="[0-9]"
                                required
                            >

                            <input
                                type="text"
                                id="otp6"
                                name="otp6"
                                class="otp-input"
                                maxlength="1"
                                inputmode="numeric"
                                pattern="[0-9]"
                                required
                            >

                        </div>


                        <button
                            type="submit"
                            class="btn-primary"
                        >
                            Verify OTP
                        </button>

                    </form>


                    <!-- RESEND -->

                    <form
                        method="POST"
                        action="auth.php"
                        class="resend-form"
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="resend_otp"
                        >

                        <button
                            type="submit"
                            class="resend-button"
                        >
                            Resend Code
                        </button>

                    </form>


                    <p class="resend-count">

                        Resend attempts:
                        <?= (int)$resendCount ?>/3

                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>


<script>

const passwordInput =
    document.getElementById('password');

const passwordToggle =
    document.getElementById('passwordToggle');


if (
    passwordInput &&
    passwordToggle
) {

    passwordToggle.addEventListener(
        'click',
        function () {

            if (
                passwordInput.type === 'password'
            ) {

                passwordInput.type = 'text';

                passwordToggle.textContent =
                    'Hide';

            } else {

                passwordInput.type = 'password';

                passwordToggle.textContent =
                    'Show';

            }

        }
    );

}


<?php if ($showOtp): ?>

let remaining =
    <?= (int)$remainingTime ?>;


const otpInputs =
    document.querySelectorAll('.otp-input');


otpInputs.forEach(
    function (input, index) {

        input.addEventListener(
            'input',
            function () {

                this.value =
                    this.value.replace(
                        /[^0-9]/g,
                        ''
                    );

                if (
                    this.value !== '' &&
                    index <
                    otpInputs.length - 1
                ) {

                    otpInputs[
                        index + 1
                    ].focus();

                }

            }
        );


        input.addEventListener(
            'keydown',
            function (event) {

                if (
                    event.key === 'Backspace' &&
                    this.value === '' &&
                    index > 0
                ) {

                    otpInputs[
                        index - 1
                    ].focus();

                }

            }
        );


        input.addEventListener(
            'paste',
            function (event) {

                event.preventDefault();

                const pasted =
                    (
                        event.clipboardData ||
                        window.clipboardData
                    )
                    .getData('text')
                    .replace(
                        /[^0-9]/g,
                        ''
                    )
                    .substring(0, 6);


                pasted
                    .split('')
                    .forEach(
                        function (number, i) {

                            if (
                                otpInputs[i]
                            ) {

                                otpInputs[i].value =
                                    number;

                            }

                        }
                    );


                if (
                    otpInputs[pasted.length - 1]
                ) {

                    otpInputs[
                        pasted.length - 1
                    ].focus();

                }

            }
        );

    }
);


function updateOtpTimer() {

    const timer =
        document.getElementById('otpTimer');


    if (!timer) {
        return;
    }


    if (remaining <= 0) {

        timer.textContent =
            'OTP EXPIRED';

        otpInputs.forEach(
            function (input) {

                input.disabled = true;

            }
        );

        return;
    }


    const minutes =
        Math.floor(
            remaining / 60
        );

    const seconds =
        remaining % 60;


    timer.textContent =
        String(minutes).padStart(2, '0')
        + ':'
        + String(seconds).padStart(2, '0');


    remaining--;

    setTimeout(
        updateOtpTimer,
        1000
    );

}


updateOtpTimer();


if (otpInputs.length > 0) {

    otpInputs[0].focus();

}

<?php endif; ?>

</script>

</body>

</html>