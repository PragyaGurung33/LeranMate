
<?php

require_once 'includes/config.php';

// Only logged-in users can rate tutors.
require_login();

$uid = current_user_id();

// Get request ID.
$rid = (int)($_GET['request'] ?? $_POST['request_id'] ?? 0);

$error = '';
$score = (int)($_POST['score'] ?? 0);
$review = trim($_POST['review'] ?? '');


// Validate request ID.
if ($rid <= 0) {
    flash('Invalid tutoring session.', 'error');
    redirect(app_url('sessions.php'));
}


// Get tutoring request and tutor details.
$stmt = $conn->prepare(
    "SELECT
        tr.id,
        tr.tutor_id,
        tr.status,
        u.name
     FROM tutoring_requests tr
     JOIN tutor_profiles tp ON tp.id = tr.tutor_id
     JOIN users u ON u.id = tp.user_id
     WHERE tr.id = ?
       AND tr.student_id = ?"
);

$stmt->bind_param('ii', $rid, $uid);
$stmt->execute();

$req = $stmt->get_result()->fetch_assoc();


// Only the student who owns a completed request can rate it.
if (!$req || $req['status'] !== 'completed') {

    flash(
        'Only your completed tutoring sessions can be rated.',
        'error'
    );

    redirect(app_url('sessions.php'));
}


// Check whether this session has already been rated.
$stmt = $conn->prepare(
    'SELECT id
     FROM ratings
     WHERE request_id = ?
       AND student_id = ?
     LIMIT 1'
);

$stmt->bind_param('ii', $rid, $uid);
$stmt->execute();

$existingRating = $stmt->get_result()->fetch_assoc();

if ($existingRating) {

    flash(
        'You have already rated this tutoring session.',
        'error'
    );

    redirect(app_url('sessions.php'));
}


// Handle rating submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $score = (int)($_POST['score'] ?? 0);
    $review = trim($_POST['review'] ?? '');

    // Validate star rating.
    if ($score < 1 || $score > 5) {

        $error = 'Please select a rating from 1 to 5 stars.';

    } elseif (strlen($review) > 1000) {

        $error = 'Your review must not exceed 1000 characters.';

    } else {

        try {

            // Save the rating.
            $stmt = $conn->prepare(
                'INSERT INTO ratings (
                    request_id,
                    student_id,
                    tutor_id,
                    score,
                    review
                )
                VALUES (?, ?, ?, ?, ?)'
            );

            $tutorId = (int)$req['tutor_id'];

            $stmt->bind_param(
                'iiiis',
                $rid,
                $uid,
                $tutorId,
                $score,
                $review
            );

            $stmt->execute();

            flash('Thank you! Your tutor rating has been submitted.');

            redirect(app_url('sessions.php'));

        } catch (mysqli_sql_exception $e) {

            // Do not expose database errors to users.
            error_log('Rating submission error: ' . $e->getMessage());

            $error = 'This session may already have a rating. Please refresh and try again.';

        }

    }

}


// Set page title.
$pageTitle = 'Rate Tutor';

// Include header.
require 'includes/header.php';

?>


<style>

/* =====================================
   LEARNMATE RATE TUTOR PAGE
===================================== */

.rate-page {
    max-width: 760px;
    margin: 45px auto 65px;
    padding: 0 15px;
}

/* Main Card */

.rate-card {
    background: #ffffff;
    border: 1px solid #e9eaf2;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(35, 45, 85, 0.08);
}

/* Top Banner */

.rate-banner {
    padding: 35px 30px;
    text-align: center;
    color: white;
    background: linear-gradient(125deg, #46538d, #6879bd);
}

.rate-banner-icon {
    width: 70px;
    height: 70px;
    margin: 0 auto 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 20px;
    background: rgba(255,255,255,.16);
    font-size: 30px;
}

.rate-banner h1 {
    color: white;
    font-size: 27px;
    margin: 0 0 10px;
}

.rate-banner p {
    color: #e9ecff;
    font-size: 14px;
    line-height: 1.6;
    margin: 0;
}

/* Tutor Information */

.rate-content {
    padding: 30px;
}

.tutor-info {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 18px;
    margin-bottom: 25px;
    border-radius: 13px;
    background: #f5f6fc;
}

.tutor-avatar {
    width: 55px;
    height: 55px;
    min-width: 55px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #e5e8fa;
    color: #46538d;
    font-size: 23px;
}

.tutor-info h3 {
    color: #303b68;
    font-size: 17px;
    margin: 0 0 5px;
}

.tutor-info p {
    color: #858ba0;
    font-size: 12px;
    margin: 0;
}

/* Form Fields */

.rate-field {
    margin-bottom: 25px;
}

.rate-field > label,
.rate-field > .field-title {
    display: block;
    color: #37405e;
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 12px;
}

.rate-field textarea {
    width: 100%;
    min-height: 135px;
    padding: 14px;
    border: 1px solid #dfe2ec;
    border-radius: 11px;
    background: #fcfcfe;
    font-family: inherit;
    font-size: 14px;
    resize: vertical;
    outline: none;
}

.rate-field textarea:focus {
    border-color: #6879bd;
    box-shadow: 0 0 0 3px rgba(82,101,165,.10);
}

/* Star Rating */

.star-rating {
    display: flex;
    flex-direction: row;
    justify-content: center;
    gap: 13px;
    padding: 20px 10px;
    background: #fffaf0;
    border-radius: 13px;
}

.star-option {
    cursor: pointer;
    margin: 0 !important;
}

.star-option input {
    position: absolute;
    opacity: 0;
    width: 1px;
    height: 1px;
}

.star-option span {
    display: block;
    font-size: 38px;
    color: #d8dbe5;
    transition: .2s ease;
}

.star-option.active span {
    color: #f4b400;
    transform: scale(1.12);
}

.star-option:focus-within span {
    outline: 2px solid #46538d;
    outline-offset: 4px;
    border-radius: 4px;
}

.rating-description {
    margin-top: 12px;
    text-align: center;
    color: #68708a;
    font-size: 13px;
    min-height: 20px;
}

/* Help Text */

.rate-help {
    color: #858ba0;
    font-size: 12px;
    line-height: 1.6;
    margin-top: 8px;
}

/* Error */

.rate-error {
    padding: 13px 15px;
    border-radius: 10px;
    color: #b83232;
    background: #fff0f0;
    border: 1px solid #ffdada;
    font-size: 13px;
    margin-bottom: 20px;
}

/* Buttons */

.rate-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 25px;
}

.rate-submit {
    flex: 1;
    border: none;
    border-radius: 10px;
    padding: 15px 20px;
    background: linear-gradient(135deg, #e84393, #d63384);
    color: white;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s ease;
}

.rate-submit:hover {
    background: #c92c76;
    transform: translateY(-2px);
}

.rate-submit i {
    margin-right: 7px;
}

.rate-cancel {
    padding: 14px 20px;
    border: 1px solid #dfe2ec;
    border-radius: 10px;
    color: #59627c;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    text-align: center;
}

.rate-cancel:hover {
    background: #f5f6fc;
}

/* Responsive */

@media(max-width: 520px) {

    .rate-banner {
        padding: 27px 18px;
    }

    .rate-banner h1 {
        font-size: 23px;
    }

    .rate-content {
        padding: 20px;
    }

    .star-rating {
        gap: 8px;
    }

    .star-option span {
        font-size: 32px;
    }

    .rate-actions {
        flex-direction: column;
    }

    .rate-submit,
    .rate-cancel {
        width: 100%;
    }

}

</style>


<div class="rate-page">

    <div class="rate-card">

        <!-- Page Banner -->
        <div class="rate-banner">

            <div class="rate-banner-icon">
                <i class="fas fa-star"></i>
            </div>

            <h1>Rate Your Tutor</h1>

            <p>
                Your feedback helps other students discover
                helpful and supportive tutors.
            </p>

        </div>


        <div class="rate-content">

            <!-- Tutor Details -->
            <div class="tutor-info">

                <div class="tutor-avatar">
                    <i class="fas fa-user-graduate"></i>
                </div>

                <div>

                    <h3><?= e($req['name']) ?></h3>

                    <p>
                        <i class="fas fa-check-circle"></i>
                        Completed tutoring session
                    </p>

                </div>

            </div>


            <!-- Error Message -->
            <?php if ($error): ?>

                <div class="rate-error">
                    <i class="fas fa-circle-exclamation"></i>
                    <?= e($error) ?>
                </div>

            <?php endif; ?>


            <!-- Rating Form -->
            <form method="post">

                <!-- CSRF Token -->
                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>"
                >

                <!-- Request ID -->
                <input
                    type="hidden"
                    name="request_id"
                    value="<?= $rid ?>"
                >


                <!-- Star Rating -->
                <div class="rate-field">

                    <span class="field-title">
                        How was your learning experience?
                        <span style="color:#e84393">*</span>
                    </span>

                    <div class="star-rating" id="starRating">

                        <?php for ($i = 1; $i <= 5; $i++): ?>

                            <label class="star-option">

                                <input
                                    type="radio"
                                    name="score"
                                    value="<?= $i ?>"
                                    <?= $score === $i ? 'checked' : '' ?>
                                    required
                                >

                                <span aria-hidden="true">★</span>

                            </label>

                        <?php endfor; ?>

                    </div>

                    <div class="rating-description" id="ratingDescription">
                        Select a star rating from 1 to 5.
                    </div>

                </div>


                <!-- Optional Review -->
                <div class="rate-field">

                    <label for="review">
                        Share your experience
                        <span style="color:#858ba0;font-weight:400;">
                            (Optional)
                        </span>
                    </label>

                    <textarea
                        id="review"
                        name="review"
                        maxlength="1000"
                        placeholder="What did you like about this tutor? Was the explanation easy to understand?"
                    ><?= e($review) ?></textarea>

                    <div class="rate-help">
                        You can share your thoughts about the tutor's
                        teaching style, communication, and helpfulness.
                        Maximum 1000 characters.
                    </div>

                </div>


                <!-- Buttons -->
                <div class="rate-actions">

                    <a href="<?= e(app_url('sessions.php')) ?>" class="rate-cancel">
                        Cancel
                    </a>

                    <button type="submit" class="rate-submit">

                        <i class="fas fa-paper-plane"></i>

                        Submit Rating

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- Interactive Star Rating -->
<script>

const starOptions = document.querySelectorAll('.star-option');
const ratingDescription = document.getElementById('ratingDescription');

const ratingMessages = {
    1: 'Poor - Needs improvement',
    2: 'Fair - Could be better',
    3: 'Good - Satisfactory experience',
    4: 'Very good - Great experience',
    5: 'Excellent - Outstanding experience'
};

function updateStars() {

    const selected = document.querySelector(
        'input[name="score"]:checked'
    );

    const score = selected ? Number(selected.value) : 0;

    starOptions.forEach((option, index) => {

        option.classList.toggle(
            'active',
            index < score
        );

    });

    ratingDescription.textContent = score
        ? ratingMessages[score]
        : 'Select a star rating from 1 to 5.';

}

starOptions.forEach(option => {

    option.querySelector('input').addEventListener(
        'change',
        updateStars
    );

});

updateStars();

</script>


<?php

// Include footer.
require 'includes/footer.php';

?>
