
<?php

require_once 'includes/config.php';

/* ===========================
   SEARCH INPUTS
=========================== */

$query = trim($_GET['q'] ?? '');

$subject = (int)($_GET['subject'] ?? 0);

$uid = (int) current_user_id();


/* ===========================
   FETCH ALL SUBJECTS
=========================== */

$subjects = $conn->query(
    'SELECT id, name FROM subjects ORDER BY name'
)->fetch_all(MYSQLI_ASSOC);


/* Create subject ID and name mapping */

$subjectNames = [];

foreach ($subjects as $s) {
    $subjectNames[(int)$s['id']] = $s['name'];
}


/* ===========================
   FETCH APPROVED TUTORS
=========================== */

$sql = "
    SELECT
        tp.id AS tutor_id,
        tp.user_id,
        tp.skills,
        tp.teaching_bio,
        tp.availability,
        tp.hourly_rate,
        tp.profile_picture_file,

        u.name,
        u.academic_level,

        COALESCE(AVG(r.score), 0) AS avg_rating,

        COUNT(DISTINCT r.id) AS rating_count,

        GROUP_CONCAT(
            DISTINCT s.name
            ORDER BY s.name
            SEPARATOR ', '
        ) AS subject_names

    FROM tutor_profiles tp

    JOIN users u
        ON u.id = tp.user_id

    LEFT JOIN tutor_subjects ts
        ON ts.tutor_id = tp.id

    LEFT JOIN subjects s
        ON s.id = ts.subject_id

    LEFT JOIN ratings r
        ON r.tutor_id = tp.id

    WHERE tp.approved = 1

    AND u.role = 'tutor'

    AND u.id <> ?

    AND (
        ? = 0

        OR EXISTS (
            SELECT 1
            FROM tutor_subjects filter_ts
            WHERE filter_ts.tutor_id = tp.id
            AND filter_ts.subject_id = ?
        )
    )

    GROUP BY tp.id
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    'iii',
    $uid,
    $subject,
    $subject
);

$stmt->execute();

$tutors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();


/* ===========================
   TEXT TOKENIZATION
=========================== */

function tokenize_text(string $text): array {

    $text = strtolower($text);

    preg_match_all('/[a-z0-9+#.]+/u', $text, $m);

    $stop = [
        'the',
        'and',
        'for',
        'with',
        'need',
        'help',
        'from',
        'that',
        'this',
        'you',
        'your',
        'are',
        'can',
        'how',
        'what',
        'into',
        'about',
        'learn',
        'learning',
        'want',
        'please'
    ];

    return array_values(
        array_filter(
            $m[0],
            fn($w) => strlen($w) > 1
                && !in_array($w, $stop, true)
        )
    );
}


/* ===========================
   TF-IDF VECTOR
=========================== */

function tfidf_vector(string $doc, array $docs): array {

    $tokens = tokenize_text($doc);

    if (!$tokens) {
        return [];
    }

    $tf = array_count_values($tokens);

    $n = count($docs);

    $v = [];

    foreach ($tf as $term => $count) {

        $df = 0;

        foreach ($docs as $d) {

            if (
                in_array(
                    $term,
                    tokenize_text($d),
                    true
                )
            ) {
                $df++;
            }
        }

        $idf = log(1 + ($n / (1 + $df)));

        $v[$term] =
            ($count / count($tokens)) * $idf;
    }

    return $v;
}


/* ===========================
   COSINE SIMILARITY
=========================== */

function cosine_score(array $a, array $b): float {

    $dot = 0;

    $na = 0;

    $nb = 0;

    foreach ($a as $k => $v) {

        $na += $v * $v;

        if (isset($b[$k])) {
            $dot += $v * $b[$k];
        }
    }

    foreach ($b as $v) {
        $nb += $v * $v;
    }

    if (!$na || !$nb) {
        return 0;
    }

    return $dot / (sqrt($na) * sqrt($nb));
}


/* ===========================
   PREPARE TUTOR DOCUMENTS
=========================== */

$docs = [];

foreach ($tutors as $t) {

    $docs[] =
        ($t['skills'] ?? '') . ' ' .
        ($t['teaching_bio'] ?? '') . ' ' .
        ($t['subject_names'] ?? '');
}


/* ===========================
   PREPARE STUDENT SEARCH
=========================== */

$requestText = $query;

if (
    $subject > 0 &&
    isset($subjectNames[$subject])
) {

    $requestText .= ' ' . $subjectNames[$subject];
}


/* ===========================
   CALCULATE TF-IDF
=========================== */

$queryVector = tfidf_vector(
    $requestText,
    $docs
);


/* ===========================
   CALCULATE TUTOR SCORES
=========================== */

foreach ($tutors as $i => &$t) {

    $t['score'] = $requestText !== ''

        ? cosine_score(
            $queryVector,
            tfidf_vector($docs[$i], $docs)
        )

        : 0;


    /* Subject matching bonus */

    if (
        $subject > 0 &&
        isset($subjectNames[$subject]) &&
        in_array(
            $subjectNames[$subject],
            array_map(
                'trim',
                explode(',', $t['subject_names'] ?? '')
            ),
            true
        )
    ) {

        $t['score'] += 0.15;
    }


    /* Keep score within 1 */

    $t['score'] = min(1, $t['score']);
}

unset($t);


/* ===========================
   RANK TUTORS
=========================== */

if ($requestText !== '') {

    usort(
        $tutors,
        fn($a, $b) =>
            $b['score'] <=> $a['score']
    );

} else {

    usort(
        $tutors,
        fn($a, $b) =>
            $b['avg_rating'] <=> $a['avg_rating']
    );
}


/* ===========================
   PAGE HEADER
=========================== */

$pageTitle = 'Find Tutors';

require 'includes/header.php';

?>

<style>

/* ===========================
   TUTOR PAGE GLOBAL
=========================== */

.tutors-page {
    width: 100%;
    min-height: 70vh;
    background: #f8f8ff;
    color: #292b42;
    font-family: Arial, sans-serif;
    padding-bottom: 70px;
}

.tutors-page *,
.tutors-page *::before,
.tutors-page *::after {
    box-sizing: border-box;
}

.tutor-container {
    width: 100%;
    max-width: 1450px;
    padding: 0 6%;
    margin: auto;
}

/* ===========================
   PAGE HERO
=========================== */

.tutor-hero {
    width: 100%;
    padding: 65px 0 75px;

    background:
        radial-gradient(
            circle at 85% 20%,
            rgba(130, 119, 220, 0.2),
            transparent 35%
        ),
        linear-gradient(
            120deg,
            #f0efff,
            #f9f8ff
        );
}

.tutor-hero-content {
    max-width: 850px;
}

.tutor-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 9px;

    color: #6660bb;
    background: #e8e6ff;

    border-radius: 30px;
    padding: 11px 17px;

    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1px;

    margin-bottom: 20px;
}

.tutor-eyebrow i {
    font-size: 14px;
}

.tutor-hero h1 {
    color: #292b42;
    font-size: clamp(36px, 5vw, 56px);
    line-height: 1.15;
    letter-spacing: -1.5px;
    margin: 0 0 20px;
}

.tutor-hero h1 span {
    color: #7169c8;
}

.tutor-hero p {
    color: #73758e;
    font-size: 17px;
    line-height: 1.8;
    max-width: 700px;
    margin: 0;
}

/* ===========================
   SEARCH SECTION
=========================== */

.tutor-search-section {
    margin-top: -30px;
    position: relative;
    z-index: 2;
}

.tutor-search-card {
    background: #fff;
    padding: 30px;
    border-radius: 20px;
    box-shadow: 0 15px 45px rgba(60, 60, 120, 0.09);
}

.tutor-search-title {
    color: #34354d;
    font-size: 19px;
    font-weight: 800;
    margin: 0 0 20px;
}

.tutor-search-form {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 230px auto auto;
    gap: 12px;
    align-items: center;
}

.tutor-input-wrapper {
    position: relative;
}

.tutor-input-wrapper i {
    position: absolute;
    top: 50%;
    left: 17px;
    transform: translateY(-50%);
    color: #898ba6;
}

.tutor-search-form input,
.tutor-search-form select {
    width: 100%;
    height: 55px;
    border: 1px solid #e3e3f0;
    border-radius: 11px;
    outline: none;
    background: #fafaff;
    color: #44465e;
    font-size: 14px;
}

.tutor-search-form input {
    padding: 0 15px 0 45px;
}

.tutor-search-form select {
    padding: 0 12px;
    cursor: pointer;
}

.tutor-search-form input:focus,
.tutor-search-form select:focus {
    border-color: #7770d4;
    box-shadow: 0 0 0 3px rgba(119, 112, 212, 0.1);
}

/* Search Button */

.tutor-search-btn {
    height: 55px;
    padding: 0 22px;

    border: none;
    border-radius: 11px;

    background: linear-gradient(120deg, #505c9a, #7770d4);
    color: #fff;

    font-size: 14px;
    font-weight: 700;

    cursor: pointer;
    transition: 0.3s ease;
    white-space: nowrap;
}

.tutor-search-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(80, 92, 154, 0.2);
}

/* Clear Button */

.tutor-clear-btn {
    height: 55px;
    padding: 0 18px;

    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;

    border: 1px solid #e4e3f0;
    border-radius: 11px;

    background: #fff;
    color: #6c6e88;

    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;

    transition: 0.3s ease;
}

.tutor-clear-btn:hover {
    background: #f1f0ff;
    color: #7169c8;
}

/* Search Hint */

.tutor-search-hint {
    color: #999bb0;
    font-size: 13px;
    margin: 15px 0 0;
}

/* ===========================
   RESULTS SECTION
=========================== */

.tutor-results-section {
    padding-top: 55px;
}

.tutor-results-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 25px;
}

.tutor-results-title h2 {
    color: #303149;
    font-size: 27px;
    margin: 0 0 8px;
}

.tutor-results-title p {
    color: #85879e;
    font-size: 14px;
    margin: 0;
}

.tutor-results-count {
    display: inline-flex;
    align-items: center;
    gap: 8px;

    padding: 11px 16px;

    background: #eeedff;
    color: #6861bf;

    border-radius: 30px;
    font-size: 13px;
    font-weight: 700;
}

/* Sort Control */

.tutor-sort {
    display: flex;
    align-items: center;
    gap: 10px;
}

.tutor-sort label {
    color: #777990;
    font-size: 13px;
    font-weight: 600;
}

.tutor-sort select {
    min-width: 175px;
    height: 42px;

    padding: 0 12px;

    background: #fff;
    border: 1px solid #e5e5f0;
    border-radius: 9px;

    color: #555770;
    font-size: 13px;

    outline: none;
    cursor: pointer;
}

/* Recommendation Notice */

.tutor-recommendation {
    display: flex;
    align-items: flex-start;
    gap: 12px;

    padding: 17px 20px;
    margin-bottom: 25px;

    background: #eeedff;
    border: 1px solid #dfdcff;
    border-radius: 12px;

    color: #6660a9;
    font-size: 13px;
    line-height: 1.7;
}

.tutor-recommendation i {
    margin-top: 3px;
    font-size: 17px;
}

/* ===========================
   TUTOR GRID
=========================== */

.tutor-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 25px;
}

.tutor-card {
    position: relative;

    display: flex;
    flex-direction: column;

    min-width: 0;
    padding: 25px;

    background: #fff;
    border: 1px solid #ededf6;
    border-radius: 18px;

    box-shadow: 0 8px 25px rgba(50, 50, 100, 0.04);

    transition: transform 0.3s ease,
                box-shadow 0.3s ease,
                border-color 0.3s ease;
}

.tutor-card:hover {
    transform: translateY(-7px);
    border-color: #d8d4ff;
    box-shadow: 0 18px 40px rgba(50, 50, 100, 0.1);
}

/* Card Top */

.tutor-card-top {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 17px;
}

.tutor-avatar {
    width: 58px;
    height: 58px;
    min-width: 58px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 17px;

    background: linear-gradient(135deg, #e8e6ff, #d8d5ff);
    color: #5e58b1;

    font-size: 23px;
    font-weight: 800;
    overflow: hidden;
}

.tutor-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.tutor-name {
    min-width: 0;
}

.tutor-name h3 {
    color: #34354d;
    font-size: 17px;
    margin: 0 0 6px;
    overflow-wrap: anywhere;
}

.tutor-name p {
    color: #999bb0;
    font-size: 12px;
    margin: 0;
}

/* Rating */

.tutor-rating {
    display: flex;
    align-items: center;
    gap: 6px;

    color: #6b6d86;
    font-size: 13px;

    margin-bottom: 17px;
}

.tutor-rating i {
    color: #f3b94f;
}

.tutor-rating strong {
    color: #44465e;
}

/* Relevance Score */

.tutor-score {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;

    padding: 12px 14px;
    margin-bottom: 20px;

    background: #f0efff;
    border-radius: 10px;

    color: #6861bf;
    font-size: 12px;
    font-weight: 700;
}

.tutor-score-bar {
    height: 6px;
    flex: 1;
    overflow: hidden;

    background: #dcd9ff;
    border-radius: 10px;
}

.tutor-score-fill {
    height: 100%;
    background: #7770d4;
    border-radius: 10px;
}

/* Card Details */

.tutor-card-label {
    color: #454761;
    font-size: 14px;
    font-weight: 800;
    margin: 0 0 10px;
}

.tutor-skills {
    color: #73758e;
    font-size: 14px;
    line-height: 1.7;
    margin: 0 0 16px;
    overflow-wrap: anywhere;
}

/* Subject Tags */

.tutor-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 18px;
}

.tutor-tag {
    display: inline-flex;
    align-items: center;

    padding: 7px 11px;

    background: #f2f1ff;
    border-radius: 7px;

    color: #6d66bf;
    font-size: 11px;
    font-weight: 700;
}

/* Tutor Bio */

.tutor-bio {
    color: #85879d;
    font-size: 13px;
    line-height: 1.8;

    margin: 0 0 18px;
    overflow-wrap: anywhere;
}

/* Tutor Information */

.tutor-info {
    display: grid;
    gap: 12px;

    padding: 16px 0;
    margin-top: auto;

    border-top: 1px solid #eeeeF5;
}

.tutor-info-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;

    color: #85879d;
    font-size: 12px;
}

.tutor-info-row span {
    display: flex;
    align-items: center;
    gap: 7px;
}

.tutor-info-row i {
    color: #7770d4;
}

.tutor-info-row strong {
    color: #454761;
    text-align: right;
}

/* Request Button */

.tutor-request-btn {
    width: 100%;
    min-height: 47px;

    display: flex;
    justify-content: center;
    align-items: center;
    gap: 9px;

    background: linear-gradient(120deg, #505c9a, #7770d4);
    color: #fff;

    border-radius: 10px;
    text-decoration: none;

    font-size: 13px;
    font-weight: 700;

    transition: 0.3s ease;
}

.tutor-request-btn:hover {
    color: #fff;
    transform: translateY(-3px);
    box-shadow: 0 8px 18px rgba(80, 92, 154, 0.2);
}

/* ===========================
   EMPTY RESULTS
=========================== */

.tutor-empty {
    padding: 65px 25px;

    background: #fff;
    border: 1px solid #ededf6;
    border-radius: 18px;

    text-align: center;
}

.tutor-empty-icon {
    width: 75px;
    height: 75px;

    display: flex;
    align-items: center;
    justify-content: center;

    margin: 0 auto 22px;

    background: #efedff;
    color: #7770d4;

    border-radius: 50%;
    font-size: 30px;
}

.tutor-empty h3 {
    color: #34354d;
    font-size: 22px;
    margin: 0 0 12px;
}

.tutor-empty p {
    color: #85879d;
    font-size: 14px;
    line-height: 1.7;
    margin: 0 auto 22px;
    max-width: 450px;
}

.tutor-empty a {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    padding: 13px 22px;

    background: #7169c8;
    color: #fff;

    border-radius: 9px;
    text-decoration: none;

    font-size: 13px;
    font-weight: 700;
}

/* Hidden cards after client-side filtering */

.tutor-card.hidden {
    display: none;
}

/* ===========================
   RESPONSIVE DESIGN
=========================== */

@media (max-width: 1100px) {

    .tutor-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .tutor-search-form {
        grid-template-columns: 1fr 220px;
    }

}

@media (max-width: 700px) {

    .tutor-hero {
        padding: 50px 0 65px;
    }

    .tutor-hero h1 {
        font-size: 39px;
    }

    .tutor-hero p {
        font-size: 15px;
    }

    .tutor-search-form {
        grid-template-columns: 1fr;
    }

    .tutor-search-btn,
    .tutor-clear-btn {
        width: 100%;
    }

    .tutor-grid {
        grid-template-columns: 1fr;
    }

    .tutor-results-top {
        align-items: flex-start;
        flex-direction: column;
    }

    .tutor-search-card {
        padding: 22px;
    }

    .tutor-results-title h2 {
        font-size: 24px;
    }

}

@media (max-width: 450px) {

    .tutor-container {
        padding-left: 5%;
        padding-right: 5%;
    }

    .tutor-hero h1 {
        font-size: 34px;
    }

    .tutor-card {
        padding: 20px;
    }

    .tutor-sort {
        width: 100%;
        justify-content: space-between;
    }

    .tutor-sort select {
        min-width: 0;
        flex: 1;
    }

}

</style>


<!-- ===========================
     TUTOR PAGE
=========================== -->

<main class="tutors-page">


    <!-- HERO SECTION -->

    <section class="tutor-hero">

        <div class="tutor-container">

            <div class="tutor-hero-content">

                <div class="tutor-eyebrow">

                    <i class="fas fa-graduation-cap"></i>

                    FIND YOUR LEARNING MATCH

                </div>

                <h1>
                    Discover your perfect
                    <span>peer tutor.</span>
                </h1>

                <p>
                    Learning becomes easier when you have the right
                    person to guide you. Explore tutors, discover
                    their skills, and find someone who matches
                    your learning needs.
                </p>

            </div>

        </div>

    </section>


    <!-- SEARCH SECTION -->

    <section class="tutor-container tutor-search-section">

        <div class="tutor-search-card">

            <h2 class="tutor-search-title">

                <i class="fas fa-search"
                   style="color:#7770d4; margin-right:8px;"></i>

                Find a tutor for your subject

            </h2>


            <form
                class="tutor-search-form"
                method="get"
                action="tutors.php"
            >

                <div class="tutor-input-wrapper">

                    <i class="fas fa-search"></i>

                    <input
                        type="search"
                        name="q"
                        value="<?=e($query)?>"
                        placeholder="Search Java, Python, SQL, networking..."
                    >

                </div>


                <select
                    name="subject"
                    aria-label="Select subject"
                >

                    <option value="0">
                        All subjects
                    </option>

                    <?php foreach ($subjects as $s): ?>

                        <option
                            value="<?= (int)$s['id'] ?>"
                            <?= $subject === (int)$s['id']
                                ? 'selected'
                                : ''
                            ?>
                        >

                            <?=e($s['name'])?>

                        </option>

                    <?php endforeach; ?>

                </select>


                <button
                    type="submit"
                    class="tutor-search-btn"
                >

                    <i class="fas fa-search"></i>

                    Find Tutors

                </button>


                <a
                    href="tutors.php"
                    class="tutor-clear-btn"
                >

                    <i class="fas fa-redo-alt"></i>

                    Reset

                </a>

            </form>


            <p class="tutor-search-hint">

                <i class="fas fa-lightbulb"></i>

                Tip: Search specific topics such as Java inheritance,
                SQL joins, or data structures for better recommendations.

            </p>

        </div>

    </section>


    <!-- RESULTS SECTION -->

    <section class="tutor-container tutor-results-section">


        <div class="tutor-results-top">

            <div class="tutor-results-title">

                <h2>
                    Available peer tutors
                </h2>

                <p>
                    Explore tutors and choose the right learning partner.
                </p>

            </div>


            <div class="tutor-results-count">

                <i class="fas fa-users"></i>

                <span id="tutor-result-count">
                    <?=count($tutors)?> tutors found
                </span>

            </div>

        </div>


        <?php if ($query !== '' || $subject > 0): ?>

            <div class="tutor-recommendation">

                <i class="fas fa-lightbulb"></i>

                <div>

                    <?php if ($query !== ''): ?>

                        Tutors are ranked using TF-IDF and cosine
                        similarity between your search text and tutor
                        profiles.

                    <?php else: ?>

                        Showing tutors who teach your selected subject.

                    <?php endif; ?>

                    Relevance scores indicate text similarity,
                    not teaching quality.

                </div>

            </div>

        <?php endif; ?>


        <?php if (!$tutors): ?>


            <!-- No Database Results -->

            <div class="tutor-empty">

                <div class="tutor-empty-icon">

                    <i class="fas fa-user-graduate"></i>

                </div>

                <h3>No tutors found</h3>

                <p>
                    We could not find any approved tutors matching
                    your selected subject. Try another subject or
                    check back later.
                </p>

                <a href="tutors.php">
                    <i class="fas fa-redo-alt"></i>
                    View all tutors
                </a>

            </div>


        <?php else: ?>


            <!-- SORT OPTIONS -->

            <div class="tutor-results-top">

                <div class="tutor-sort">

                    <label for="tutor-sort-select">
                        Sort by:
                    </label>

                    <select id="tutor-sort-select">

                        <option value="recommended">
                            Recommended
                        </option>

                        <option value="rating">
                            Highest rating
                        </option>

                        <option value="price-low">
                            Lowest hourly rate
                        </option>

                        <option value="price-high">
                            Highest hourly rate
                        </option>

                    </select>

                </div>


                <div class="tutor-sort">

                    <label for="tutor-live-search">
                        Filter results:
                    </label>

                    <input
                        type="search"
                        id="tutor-live-search"
                        placeholder="Type a tutor name or skill..."
                        style="
                            height:42px;
                            padding:0 12px;
                            border:1px solid #e5e5f0;
                            border-radius:9px;
                            outline:none;
                            font-size:13px;
                            max-width:230px;
                        "
                    >

                </div>

            </div>


            <!-- TUTOR CARDS -->

            <div class="tutor-grid" id="tutor-grid">


                <?php foreach ($tutors as $t): ?>


                    <?php

                    $tutorName = $t['name'] ?? '';

                    $tutorSkills = $t['skills'] ?? '';

                    $tutorBio = $t['teaching_bio'] ?? '';

                    $tutorSubjects = $t['subject_names'] ?? '';

                    $rating = (float)$t['avg_rating'];

                    $rate = (float)$t['hourly_rate'];

                    $score = (float)$t['score'];

                    $searchContent = strtolower(
                        $tutorName . ' ' .
                        $tutorSkills . ' ' .
                        $tutorBio . ' ' .
                        $tutorSubjects . ' ' .
                        ($t['academic_level'] ?? '')
                    );

                    ?>


                    <article
                        class="tutor-card"

                        data-search="<?=e($searchContent)?>"

                        data-rating="<?=$rating?>"

                        data-price="<?=$rate?>"

                        data-score="<?=$score?>"
                    >


                        <!-- Tutor Profile -->

                        <div class="tutor-card-top">

                            <div class="tutor-avatar">

                                <?php if (
                                    !empty($t['profile_picture_file']) &&
                                    preg_match('/\A[a-f0-9]{48}\.(jpg|png|webp)\z/', $t['profile_picture_file'])
                                ): ?>
                                    <img
                                        src="<?= e(app_url('assets/tutor-profile-pictures/' . $t['profile_picture_file'])) ?>"
                                        alt="<?= e($tutorName) ?> profile picture"
                                    >
                                <?php else: ?>
                                    <?= e(strtoupper(substr($tutorName, 0, 1))) ?>
                                <?php endif; ?>

                            </div>


                            <div class="tutor-name">

                                <h3>
                                    <?=e($tutorName)?>
                                </h3>

                                <p>

                                    <i class="fas fa-user-graduate"></i>

                                    <?=e(
                                        $t['academic_level']
                                        ?: 'Peer tutor'
                                    )?>

                                </p>

                            </div>

                        </div>


                        <!-- Rating -->

                        <div class="tutor-rating">

                            <i class="fas fa-star"></i>

                            <strong>
                                <?=number_format($rating, 1)?>
                            </strong>

                            <span>
                                (<?=$t['rating_count']?> ratings)
                            </span>

                        </div>


                        <!-- Recommendation Score -->

                        <?php if ($requestText !== ''): ?>

                            <div class="tutor-score">

                                <span>
                                    <i class="fas fa-magic"></i>
                                    Match relevance
                                </span>

                                <div class="tutor-score-bar">

                                    <div
                                        class="tutor-score-fill"
                                        style="width:<?=round($score * 100)?>%;"
                                    ></div>

                                </div>

                                <strong>
                                    <?=number_format($score * 100, 1)?>%
                                </strong>

                            </div>

                        <?php endif; ?>


                        <!-- Skills -->

                        <h4 class="tutor-card-label">
                            <i class="fas fa-lightbulb"
                               style="color:#7770d4;"></i>

                            Skills and topics
                        </h4>


                        <p class="tutor-skills">

                            <?=e(
                                $tutorSkills ?: 'No skills added yet.'
                            )?>

                        </p>


                        <!-- Subjects -->

                        <?php if ($tutorSubjects): ?>

                            <div class="tutor-tags">

                                <?php foreach (
                                    explode(',', $tutorSubjects)
                                    as $tag
                                ): ?>

                                    <span class="tutor-tag">

                                        <?=e(trim($tag))?>

                                    </span>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>


                        <!-- Tutor Bio -->

                        <p class="tutor-bio">

                            <?=e(
                                $tutorBio
                                ?: 'This tutor has not added an introduction yet.'
                            )?>

                        </p>


                        <!-- Tutor Information -->

                        <div class="tutor-info">


                            <div class="tutor-info-row">

                                <span>

                                    <i class="fas fa-clock"></i>

                                    Availability

                                </span>

                                <strong>

                                    <?=e(
                                        $t['availability']
                                        ?: 'Ask tutor'
                                    )?>

                                </strong>

                            </div>


                            <div class="tutor-info-row">

                                <span>

                                    <i class="fas fa-wallet"></i>

                                    Hourly rate

                                </span>

                                <strong>

                                    <?=$rate > 0

                                        ? 'NPR ' . number_format($rate, 2)

                                        : 'Free / peer exchange'

                                    ?>

                                </strong>

                            </div>


                        </div>


                        <!-- Request Session -->

                        <a
                            class="tutor-request-btn"
                            href="<?= e(app_url('student/request_session.php?tutor_id=' . (int)$t['user_id'])) ?>"
                        >

                            <i class="fas fa-paper-plane"></i>

                            Request a session

                        </a>


                    </article>


                <?php endforeach; ?>


            </div>


            <!-- Client-side No Results -->

            <div
                class="tutor-empty"
                id="tutor-live-empty"
                style="display:none; margin-top:25px;"
            >

                <div class="tutor-empty-icon">

                    <i class="fas fa-search"></i>

                </div>

                <h3>No matching tutors</h3>

                <p>
                    No displayed tutor matches your filter.
                    Try another name, subject, or skill.
                </p>

                <button
                    type="button"
                    id="tutor-clear-filter"
                    class="tutor-search-btn"
                >
                    Clear filter
                </button>

            </div>


        <?php endif; ?>


    </section>

</main>


<!-- ===========================
     TUTOR PAGE JAVASCRIPT
=========================== -->

<script>

/* ===========================
   LIVE SEARCH FILTER
=========================== */

const liveSearch =
    document.getElementById('tutor-live-search');

const tutorCards =
    Array.from(document.querySelectorAll('.tutor-card'));

const resultCount =
    document.getElementById('tutor-result-count');

const liveEmpty =
    document.getElementById('tutor-live-empty');


function filterTutors() {

    if (!liveSearch) {
        return;
    }

    const searchValue =
        liveSearch.value.toLowerCase().trim();

    let visibleCount = 0;

    tutorCards.forEach(card => {

        const content =
            card.dataset.search || '';

        const matches =
            content.includes(searchValue);

        card.classList.toggle('hidden', !matches);

        if (matches) {
            visibleCount++;
        }

    });


    if (resultCount) {

        resultCount.textContent =
            visibleCount + ' tutors found';

    }


    if (liveEmpty) {

        liveEmpty.style.display =
            visibleCount === 0 ? 'block' : 'none';

    }

}


if (liveSearch) {

    liveSearch.addEventListener(
        'input',
        filterTutors
    );

}


/* ===========================
   CLEAR LIVE FILTER
=========================== */

const clearFilter =
    document.getElementById('tutor-clear-filter');

if (clearFilter) {

    clearFilter.addEventListener('click', function () {

        liveSearch.value = '';

        filterTutors();

        liveSearch.focus();

    });

}


/* ===========================
   SORT TUTOR CARDS
=========================== */

const sortSelect =
    document.getElementById('tutor-sort-select');

const tutorGrid =
    document.getElementById('tutor-grid');


if (sortSelect && tutorGrid) {

    sortSelect.addEventListener('change', function () {

        const sortValue = this.value;

        const sortedCards = [...tutorCards];


        sortedCards.sort((a, b) => {

            const ratingA =
                Number(a.dataset.rating || 0);

            const ratingB =
                Number(b.dataset.rating || 0);

            const priceA =
                Number(a.dataset.price || 0);

            const priceB =
                Number(b.dataset.price || 0);

            const scoreA =
                Number(a.dataset.score || 0);

            const scoreB =
                Number(b.dataset.score || 0);


            switch (sortValue) {

                case 'rating':

                    return ratingB - ratingA;


                case 'price-low':

                    return priceA - priceB;


                case 'price-high':

                    return priceB - priceA;


                default:

                    return scoreB - scoreA;

            }

        });


        sortedCards.forEach(card => {
            tutorGrid.appendChild(card);
        });

    });

}

</script>


<?php

require 'includes/footer.php';

?>
