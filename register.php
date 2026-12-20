<?php
require_once __DIR__ . '/includes/config.php';

if (current_user_id()) {
    $role = $_SESSION['role'] ?? '';
    redirect(app_url($role === 'admin'
        ? 'admin/admin.php'
        : ($role === 'tutor'
            ? 'tutor/tutor_dashboard.php'
            : 'student/student_dashboard.php')));
}

$pageTitle = 'Choose an account type';
require __DIR__ . '/includes/header.php';
?>

<div class="form-card narrow">
    <div class="eyebrow">Join LearnMate</div>
    <h1 class="page-title">Choose your account type</h1>
    <p class="muted">Register as a student to find tutoring, or as a tutor to offer it.</p>

    <div class="actions">
        <a class="button" href="<?= e(app_url('student/register.php')) ?>">
            Register as a student
        </a>
        <a class="button secondary" href="<?= e(app_url('tutor/register.php')) ?>">
            Register as a tutor
        </a>
    </div>

    <p class="muted">
        Already registered? <a href="<?= e(app_url('login.php')) ?>">Log in</a>.
    </p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
