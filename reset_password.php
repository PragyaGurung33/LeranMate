<?php
require_once 'includes/config.php';

if (current_user_id()) {
    redirect(app_url(($_SESSION['role'] ?? '') === 'admin'
        ? 'admin/admin.php'
        : (($_SESSION['role'] ?? '') === 'tutor'
            ? 'tutor/tutor_dashboard.php'
            : 'student/student_dashboard.php')));
}

$error = '';
$success = false;

$token = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? trim($_POST['token'] ?? '')
    : trim($_GET['token'] ?? '');

$validToken = preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$validToken) {
        $error = 'This reset link is invalid or has expired.';
    } elseif (strlen($password) < 8) {
        $error = 'Your password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'The passwords do not match.';
    } else {
        $tokenHash = hash('sha256', $token);

        $stmt = $conn->prepare(
            'SELECT id, user_id
             FROM password_resets
             WHERE token_hash = ?
               AND used_at IS NULL
               AND expires_at > NOW()
             LIMIT 1'
        );

        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();

        $reset = $stmt->get_result()->fetch_assoc();

        if (!$reset) {
            $error = 'This reset link is invalid or has expired.';
        } else {
            $newPasswordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $conn->begin_transaction();

            try {
                $stmt = $conn->prepare(
                    'UPDATE users
                     SET password_hash = ?
                     WHERE id = ?'
                );

                $stmt->bind_param(
                    'si',
                    $newPasswordHash,
                    $reset['user_id']
                );

                $stmt->execute();

                if ($stmt->affected_rows !== 1) {
                    throw new Exception('Password update failed.');
                }

                $stmt = $conn->prepare(
                    'UPDATE password_resets
                     SET used_at = NOW()
                     WHERE id = ? AND used_at IS NULL'
                );

                $stmt->bind_param('i', $reset['id']);
                $stmt->execute();

                if ($stmt->affected_rows !== 1) {
                    throw new Exception('Reset token could not be used.');
                }

                // Invalidate other reset tokens for this account.
                $stmt = $conn->prepare(
                    'DELETE FROM password_resets
                     WHERE user_id = ? AND id <> ?'
                );

                $stmt->bind_param(
                    'ii',
                    $reset['user_id'],
                    $reset['id']
                );

                $stmt->execute();

                $conn->commit();
                $success = true;

            } catch (Throwable $exception) {
                $conn->rollback();
                $error = 'Unable to reset your password. Please try again.';
            }
        }
    }
}

$pageTitle = 'Reset Password';
require 'includes/header.php';
?>

<style>
.password-wrapper {
    position: relative;
    width: 100%;
}

.password-wrapper input {
    width: 100%;
    padding-right: 55px !important;
    box-sizing: border-box;
}

.toggle-password {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 35px;
    height: 28px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: #493ec8;
    border-radius: 50%;
    color: white;
    cursor: pointer;
}

.toggle-password:hover {
    background: #493ec8;
}

.toggle-password svg {
    width: 20px;
    height: 20px;
}
</style>

<div class="form-card narrow">
    <div class="eyebrow">Account recovery</div>

    <h1 class="page-title">Reset Password</h1>

    <?php if ($success): ?>

        <div class="alert">
            Your password has been changed successfully.
        </div>

        <p>
            <a class="button" href="login.php">
                Log in with your new password
            </a>
        </p>

    <?php elseif (!$validToken): ?>

        <div class="alert error">
            This reset link is invalid. Please request a new one.
        </div>

        <p>
            <a href="forgot_password.php">
                Request a new reset link
            </a>
        </p>

    <?php else: ?>

        <?php if ($error): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <p class="muted">
            Choose a new password with at least 8 characters.
        </p>

        <form method="post">
            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="token"
                value="<?= e($token) ?>"
            >

            <!-- New password -->
            <div class="field">
                <label for="password">New password</label>

                <div class="password-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('password', this)"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Confirm password -->
            <div class="field">
                <label for="confirm_password">
                    Confirm new password
                </label>

                <div class="password-wrapper">
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('confirm_password', this)"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button class="button" type="submit">
                Save New Password
            </button>
        </form>

    <?php endif; ?>
</div>

<script>
function togglePassword(inputId, button) {
    const input = document.getElementById(inputId);
    const showPassword = input.type === 'password';

    input.type = showPassword ? 'text' : 'password';

    if (showPassword) {
        // Crossed-out eye when the password is visible.
        button.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="M3 3l18 18"/>
                <path d="M10.6 10.6a2 2 0 002.8 2.8"/>
                <path d="M9.9 5.2A10.8 10.8 0 0112 5c6.4 0 10 7 10 7a15 15 0 01-4 4.5"/>
                <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.3 3.3-.7"/>
            </svg>`;
    } else {
        // Normal eye when the password is hidden.
        button.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>`;
    }

    button.setAttribute(
        'aria-label',
        showPassword ? 'Hide password' : 'Show password'
    );

    button.setAttribute('aria-pressed', String(showPassword));
}
</script>

<?php require 'includes/footer.php'; ?>