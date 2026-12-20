<?php
require_once 'includes/config.php';

if (current_user_id()) {
    redirect(app_url(($_SESSION['role'] ?? '') === 'admin'
        ? 'admin/admin.php'
        : (($_SESSION['role'] ?? '') === 'tutor'
            ? 'tutor/tutor_dashboard.php'
            : 'student/student_dashboard.php')));
}

$message = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $conn->prepare(
            'SELECT id FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            // Invalidate previous unused reset tokens.
            $stmt = $conn->prepare(
                'DELETE FROM password_resets
                 WHERE user_id = ? AND used_at IS NULL'
            );
            $stmt->bind_param('i', $user['id']);
            $stmt->execute();

            // Generate a secure, random token.
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            $stmt = $conn->prepare(
                'INSERT INTO password_resets
                 (user_id, token_hash, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
            );

            $stmt->bind_param(
                'is',
                $user['id'],
                $tokenHash
            );
            $stmt->execute();

            // LOCAL TESTING ONLY: adjust LearnMate if your
            // project folder has a different name.
            $resetLink =
                'http://localhost/LearnMate/reset_password.php?token='
                . urlencode($token);
        }
    }

    // Same general message whether the email exists or not.
    $message =
        'If an account matches that email, password recovery has been initiated.';
}

$pageTitle = 'Forgot Password';
require 'includes/header.php';
?>

<div class="form-card narrow">
    <div class="eyebrow">Account recovery</div>

    <h1 class="page-title">Forgot Password?</h1>

    <p class="muted">
        Enter the email address associated with your LearnMate account.
    </p>

    <?php if ($message): ?>
        <div class="alert">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="field">
            <label for="email">Email address</label>
            <input
                type="email"
                id="email"
                name="email"
                required
                value="<?= e($_POST['email'] ?? '') ?>"
            >
        </div>

        <button class="button" type="submit">
            Reset Password
        </button>
    </form>

    <?php if ($resetLink): ?>
        <div class="alert" style="margin-top: 20px;">
            <strong>Local testing link only</strong>
            <p>
                Open this link to reset your password.
                It expires in 30 minutes.
            </p>
            <a href="<?= e($resetLink) ?>">
                Open password reset page
            </a>
        </div>
    <?php endif; ?>

    <p class="muted">
        Remember your password?
        <a href="login.php">Log in</a>
    </p>
</div>

<?php require 'includes/footer.php'; ?>