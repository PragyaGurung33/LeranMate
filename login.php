
<?php
require_once 'includes/config.php';

/*
|--------------------------------------------------------------------------
| Redirect users who are already logged in
|--------------------------------------------------------------------------
*/

if (current_user_id()) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        redirect(app_url('admin/admin.php'));
    }

    redirect(app_url(($_SESSION['role'] ?? '') === 'tutor'
        ? 'tutor/tutor_dashboard.php'
        : 'student/student_dashboard.php'));
}

$error = '';
$email = '';

/*
|--------------------------------------------------------------------------
| Login configuration
|--------------------------------------------------------------------------
*/

$maxAttempts = 5;
$lockSeconds = 30;
$attemptWindow = 900; // 15 minutes

$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

/*
|--------------------------------------------------------------------------
| Process login form
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $password === ''
    ) {

        $error = 'Email or password is incorrect.';

    } else {

        /*
        |--------------------------------------------------------------------------
        | Get login attempt information
        |--------------------------------------------------------------------------
        */

        $attemptStmt = $conn->prepare(
            'SELECT attempts, first_attempt, locked_until
             FROM login_attempts
             WHERE email = ? AND ip_address = ?'
        );

        $attemptStmt->bind_param('ss', $email, $ipAddress);
        $attemptStmt->execute();

        $attemptData = $attemptStmt->get_result()->fetch_assoc();

        $attemptStmt->close();

        /*
        |--------------------------------------------------------------------------
        | Check whether account is locked
        |--------------------------------------------------------------------------
        */

        $isLocked = false;

        if ($attemptData && !empty($attemptData['locked_until'])) {

            $lockTime = strtotime($attemptData['locked_until']);

            if ($lockTime > time()) {

                $isLocked = true;

            } else {

                /*
                | 30 seconds have passed.
                | Reset failed login attempts.
                */

                $resetStmt = $conn->prepare(
                    'UPDATE login_attempts
                     SET attempts = 0,
                         first_attempt = NOW(),
                         locked_until = NULL
                     WHERE email = ? AND ip_address = ?'
                );

                $resetStmt->bind_param(
                    'ss',
                    $email,
                    $ipAddress
                );

                $resetStmt->execute();
                $resetStmt->close();

                $attemptData['attempts'] = 0;
                $attemptData['first_attempt'] = date('Y-m-d H:i:s');
                $attemptData['locked_until'] = null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Stop login if account is locked
        |--------------------------------------------------------------------------
        */

        if ($isLocked) {

            $remainingSeconds = max(
                1,
                $lockTime - time()
            );

            $error = 'Too many failed attempts. Please try again after '
                   . $remainingSeconds . ' seconds.';

        } else {

            /*
            |--------------------------------------------------------------------------
            | Find user by email
            |--------------------------------------------------------------------------
            */

            $stmt = $conn->prepare(
                'SELECT id, name, email, password_hash, role
                 FROM users
                 WHERE email = ?'
            );

            $stmt->bind_param('s', $email);
            $stmt->execute();

            $user = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            /*
            |--------------------------------------------------------------------------
            | Verify password and user role
            |--------------------------------------------------------------------------
            */

            if (
                $user &&
                password_verify($password, $user['password_hash']) &&
                in_array($user['role'], ['admin', 'student', 'tutor'], true)
            ) {

                /*
                |--------------------------------------------------------------------------
                | Successful login: delete failed attempts
                |--------------------------------------------------------------------------
                */

                $deleteStmt = $conn->prepare(
                    'DELETE FROM login_attempts
                     WHERE email = ? AND ip_address = ?'
                );

                $deleteStmt->bind_param(
                    'ss',
                    $email,
                    $ipAddress
                );

                $deleteStmt->execute();
                $deleteStmt->close();

                /*
                |--------------------------------------------------------------------------
                | Regenerate session ID
                |--------------------------------------------------------------------------
                */

                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];

                /*
                |--------------------------------------------------------------------------
                | Redirect according to role
                |--------------------------------------------------------------------------
                */

                if ($user['role'] === 'admin') {
                    redirect(app_url('admin/admin.php'));
                }

                redirect(app_url($user['role'] === 'tutor'
                    ? 'tutor/tutor_dashboard.php'
                    : 'student/student_dashboard.php'));

            } else {

                /*
                |--------------------------------------------------------------------------
                | Record failed login attempt
                |--------------------------------------------------------------------------
                */

                if (!$attemptData) {

                    // First failed attempt.

                    $insertStmt = $conn->prepare(
                        'INSERT INTO login_attempts
                         (email, ip_address, attempts, first_attempt)
                         VALUES (?, ?, 1, NOW())'
                    );

                    $insertStmt->bind_param(
                        'ss',
                        $email,
                        $ipAddress
                    );

                    $insertStmt->execute();
                    $insertStmt->close();

                    $newAttempts = 1;

                } elseif (
                    strtotime($attemptData['first_attempt'])
                    < time() - $attemptWindow
                ) {

                    // Reset the 15-minute counting window.

                    $resetStmt = $conn->prepare(
                        'UPDATE login_attempts
                         SET attempts = 1,
                             first_attempt = NOW(),
                             locked_until = NULL
                         WHERE email = ? AND ip_address = ?'
                    );

                    $resetStmt->bind_param(
                        'ss',
                        $email,
                        $ipAddress
                    );

                    $resetStmt->execute();
                    $resetStmt->close();

                    $newAttempts = 1;

                } else {

                    // Increase failed attempts.

                    $newAttempts = (int) $attemptData['attempts'] + 1;

                    if ($newAttempts >= $maxAttempts) {

                        // Lock account for 30 seconds.

                        $updateStmt = $conn->prepare(
                            'UPDATE login_attempts
                             SET attempts = ?,
                                 locked_until = DATE_ADD(
                                     NOW(),
                                     INTERVAL 30 SECOND
                                 )
                             WHERE email = ? AND ip_address = ?'
                        );

                    } else {

                        $updateStmt = $conn->prepare(
                            'UPDATE login_attempts
                             SET attempts = ?
                             WHERE email = ? AND ip_address = ?'
                        );
                    }

                    $updateStmt->bind_param(
                        'iss',
                        $newAttempts,
                        $email,
                        $ipAddress
                    );

                    $updateStmt->execute();
                    $updateStmt->close();
                }

                /*
                |--------------------------------------------------------------------------
                | Display login error
                |--------------------------------------------------------------------------
                */

                if ($newAttempts >= $maxAttempts) {

                    $error = 'Too many failed attempts. '
                           . 'Please try again after 30 seconds.';

                } else {

                    $remainingAttempts = $maxAttempts - $newAttempts;

                    $error = 'Email or password is incorrect. '
                           . $remainingAttempts
                           . ' attempts remaining.';
                }
            }
        }
    }
}

$pageTitle = 'Log in';

require 'includes/header.php';
?>

<style>

/* =====================================
   LEARNMATE LOGIN PAGE
===================================== */

.login-page {
    min-height: 75vh;
    padding: 65px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background:
        radial-gradient(circle at 10% 15%, #e7eaff 0, transparent 35%),
        radial-gradient(circle at 90% 85%, #fce8f3 0, transparent 35%),
        #f7f8fc;
}

.login-wrapper {
    width: 100%;
    max-width: 980px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #fff;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 15px 55px rgba(34, 44, 90, 0.12);
}

/* LEFT PANEL */

.login-welcome {
    background: linear-gradient(145deg, #46538d, #303d73);
    color: white;
    padding: 55px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-logo {
    width: 65px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 18px;
    background: rgba(255,255,255,0.15);
    font-size: 30px;
    font-weight: 800;
    margin-bottom: 25px;
}

.login-welcome h2 {
    font-size: 31px;
    line-height: 1.3;
    margin-bottom: 18px;
    color: white;
}

.login-welcome p {
    color: #e1e5ff;
    line-height: 1.8;
    font-size: 15px;
}

.login-benefits {
    margin-top: 30px;
    display: grid;
    gap: 18px;
}

.login-benefit {
    display: flex;
    align-items: center;
    gap: 13px;
    color: white;
    font-size: 14px;
}

.benefit-icon {
    width: 35px;
    height: 35px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: rgba(255,255,255,0.15);
    border-radius: 10px;
}

/* RIGHT PANEL */

.login-form-panel {
    padding: 55px 45px;
}

.login-eyebrow {
    color: #46538d;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.login-form-panel h1 {
    color: #252c45;
    font-size: 29px;
    margin-bottom: 9px;
}

.login-description {
    color: #777f92;
    font-size: 14px;
    margin-bottom: 30px;
}

/* ERROR MESSAGE */

.login-error {
    padding: 13px 15px;
    margin-bottom: 22px;
    background: #fff0f0;
    border: 1px solid #ffd1d1;
    color: #c0392b;
    border-radius: 10px;
    font-size: 13px;
    line-height: 1.6;
}

/* FORM FIELDS */

.login-field {
    margin-bottom: 21px;
}

.login-field label {
    display: block;
    margin-bottom: 9px;
    color: #333b55;
    font-size: 13px;
    font-weight: 700;
}

.login-input-wrap {
    position: relative;
}

.login-input-wrap input {
    width: 100%;
    height: 49px;
    padding: 0 55px 0 14px;
    border: 1px solid #dfe2eb;
    border-radius: 10px;
    outline: none;
    font-size: 14px;
    color: #252c45;
    background: #fff;
    transition: 0.25s;
}

.login-input-wrap input:focus {
    border-color: #46538d;
    box-shadow: 0 0 0 4px rgba(70,83,141,0.10);
}

.login-input-wrap input::placeholder {
    color: #a5aabb;
}

.password-toggle {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #737b90;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
}

.password-toggle:hover {
    color: #46538d;
}

/* FORGOT PASSWORD */

.login-options {
    display: flex;
    justify-content: flex-end;
    margin: -5px 0 23px;
}

.login-options a,
.login-bottom a {
    color: #46538d;
    font-weight: 700;
    text-decoration: none;
}

.login-options a:hover,
.login-bottom a:hover {
    text-decoration: underline;
}

/* LOGIN BUTTON */

.login-submit {
    width: 100%;
    height: 50px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(120deg, #46538d, #6675b7);
    color: white;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.25s;
}

.login-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(70,83,141,0.25);
}

.login-submit:active {
    transform: scale(0.99);
}

/* REGISTER LINK */

.login-bottom {
    text-align: center;
    color: #858b9c;
    font-size: 13px;
    margin-top: 25px;
}

/* SECURITY NOTE */

.login-security {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    color: #8b91a1;
    font-size: 12px;
    margin-top: 25px;
}

/* RESPONSIVE DESIGN */

@media (max-width: 760px) {

    .login-page {
        padding: 30px 14px;
    }

    .login-wrapper {
        max-width: 480px;
        grid-template-columns: 1fr;
    }

    .login-welcome {
        padding: 30px;
    }

    .login-welcome h2 {
        font-size: 25px;
    }

    .login-benefits {
        gap: 12px;
        margin-top: 20px;
    }

    .login-form-panel {
        padding: 35px 25px;
    }
}

@media (max-width: 380px) {

    .login-form-panel {
        padding: 28px 18px;
    }
}

</style>

<section class="login-page">

    <div class="login-wrapper">

        <!-- LEFT WELCOME PANEL -->

        <div class="login-welcome">

            <div class="login-logo">L</div>

            <h2>Welcome Back to LearnMate!</h2>

            <p>
                Your learning journey continues here.
                Connect with tutors, improve your skills,
                and achieve your academic goals.
            </p>

            <div class="login-benefits">

                <div class="login-benefit">
                    <span class="benefit-icon">✓</span>
                    <span>Connect with qualified tutors</span>
                </div>

                <div class="login-benefit">
                    <span class="benefit-icon">✓</span>
                    <span>Manage your tutoring sessions</span>
                </div>

                <div class="login-benefit">
                    <span class="benefit-icon">✓</span>
                    <span>Learn at your own pace</span>
                </div>

            </div>

        </div>

        <!-- RIGHT LOGIN FORM -->

        <div class="login-form-panel">

            <div class="login-eyebrow">
                Welcome back
            </div>

            <h1>Log in</h1>

            <p class="login-description">
                Enter your account details to continue.
            </p>

            <?php if ($error): ?>

                <div class="login-error" role="alert">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="post" action="login.php">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>"
                >

                <div class="login-field">

                    <label for="email">
                        Email address
                    </label>

                    <div class="login-input-wrap">

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email address"
                            value="<?= e($email) ?>"
                            maxlength="254"
                            autocomplete="username"
                            required
                            autofocus
                        >

                    </div>

                </div>

                <div class="login-field">

                    <label for="password">
                        Password
                    </label>

                    <div class="login-input-wrap">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            Show
                        </button>

                    </div>

                </div>

                <div class="login-options">

                    <a href="forgot_password.php">
                        Forgot password?
                    </a>

                </div>

                <button
                    type="submit"
                    class="login-submit"
                >
                    Log in to LearnMate →
                </button>

            </form>

            <p class="login-bottom">

                New to LearnMate?

                <a href="register.php">
                    Create an account
                </a>

            </p>

            <div class="login-security">

                <span>🔒</span>

                Your login information is protected.

            </div>

        </div>

    </div>

</section>

<script>

/* =====================================
   SHOW / HIDE PASSWORD
===================================== */

const passwordInput = document.getElementById('password');

const togglePassword = document.getElementById('togglePassword');

togglePassword.addEventListener('click', function () {

    const isHidden = passwordInput.type === 'password';

    passwordInput.type = isHidden ? 'text' : 'password';

    this.textContent = isHidden ? 'Hide' : 'Show';

    this.setAttribute(
        'aria-label',
        isHidden ? 'Hide password' : 'Show password'
    );

    this.setAttribute(
        'aria-pressed',
        String(isHidden)
    );

});

</script>

<?php require 'includes/footer.php'; ?>
