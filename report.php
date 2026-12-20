
<?php

require_once 'includes/config.php';

// Ensure the user is logged in.
require_login();

// Get the currently logged-in user's ID.
$uid = current_user_id();

// Initialize error message.
$error = '';


// Handle report form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    // Get submitted form values.
    $rid = (int)($_POST['request_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    $details = trim($_POST['details'] ?? '');


    // Validate the reason.
    if ($reason === '') {

        $error = 'Please enter a reason.';

    } else {

        // Insert report into the database.
        $stmt = $conn->prepare(
            'INSERT INTO reports(
                reporter_id,
                request_id,
                reason,
                details
            )
            VALUES(?, ?, ?, ?)'
        );

        $stmt->bind_param(
            'iiss',
            $uid,
            $rid,
            $reason,
            $details
        );

        $stmt->execute();


        // Display success message.
        flash('Report submitted for administrator review.');

        // Redirect to sessions page.
        redirect(app_url('sessions.php'));

    }

}


// Set page title.
$pageTitle = 'Report an issue';

// Include header.
require 'includes/header.php';

?>


<!-- Report Form -->
<div class="form-card narrow">

    <h1 class="page-title">
        Report an issue
    </h1>

    <p class="muted">
        Use this form to report inappropriate behavior
        or a session issue. Admins can review it.
    </p>


    <!-- Display Error Message -->
    <?php if ($error): ?>

        <div class="alert error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <!-- Report Submission Form -->
    <form method="post">

        <!-- CSRF Security Token -->
        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >


        <!-- Related Session ID -->
        <div class="field">

            <label>
                Related session ID (optional)
            </label>

            <input
                type="number"
                name="request_id"
                min="1"
            >

        </div>


        <!-- Report Reason -->
        <div class="field">

            <label>
                Reason
            </label>

            <input
                name="reason"
                required
                maxlength="255"
            >

        </div>


        <!-- Additional Details -->
        <div class="field">

            <label>
                Details
            </label>

            <textarea name="details"></textarea>

        </div>


        <!-- Submit Button -->
        <button class="button" type="submit">
            Submit report
        </button>

    </form>

</div>


<?php

// Include footer.
require 'includes/footer.php';

?>
