<?php
require_once 'includes/session_functions.php';
require_login();

$userId = (int)current_user_id();
$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['student', 'tutor', 'admin'], true)) {
    exit('Invalid account role.');
}

$pageTitle = 'My Sessions';
require_once 'includes/header.php';

// Pending requests
if ($role === 'student') {
    $pendingStmt = $conn->prepare(
        "SELECT b.*, u.name AS other_name, s.name AS subject_name
         FROM session_bookings b
         INNER JOIN users u ON u.id = b.tutor_id
         INNER JOIN subjects s ON s.id = b.subject_id
         WHERE b.student_id = ? AND b.status = 'pending'
         ORDER BY b.created_at DESC"
    );
} elseif ($role === 'tutor') {
    $pendingStmt = $conn->prepare(
        "SELECT b.*, u.name AS other_name, s.name AS subject_name
         FROM session_bookings b
         INNER JOIN users u ON u.id = b.student_id
         INNER JOIN subjects s ON s.id = b.subject_id
         WHERE b.tutor_id = ? AND b.status = 'pending'
         ORDER BY b.created_at DESC"
    );
} else {
    $pendingStmt = $conn->prepare(
        "SELECT b.*, u.name AS other_name, s.name AS subject_name
         FROM session_bookings b
         INNER JOIN users u ON u.id = b.student_id
         INNER JOIN subjects s ON s.id = b.subject_id
         WHERE b.status = 'pending'
         ORDER BY b.created_at DESC"
    );
}

if ($role !== 'admin') {
    $pendingStmt->bind_param('i', $userId);
}
$pendingStmt->execute();
$pendingRequests = $pendingStmt->get_result();

// Accepted session occurrences
if ($role === 'student') {
    $sessionStmt = $conn->prepare(
        "SELECT o.*, b.id AS booking_id, b.booking_type, b.topic,
                b.meet_url,
                u.name AS other_name, s.name AS subject_name,
                r.id AS rating_id,
                (NOW() >= DATE_SUB(TIMESTAMP(o.session_date, o.start_time), INTERVAL 15 MINUTE)
                 AND NOW() < TIMESTAMP(o.session_date, o.start_time)
                     + INTERVAL o.duration_minutes MINUTE) AS join_open,
                NOW() < TIMESTAMP(o.session_date, o.start_time) AS join_not_started
         FROM session_occurrences o
         INNER JOIN session_bookings b ON b.id = o.booking_id
         INNER JOIN users u ON u.id = b.tutor_id
         INNER JOIN subjects s ON s.id = b.subject_id
         LEFT JOIN session_ratings r ON r.occurrence_id = o.id
         WHERE b.student_id = ? AND b.status = 'accepted'
         ORDER BY o.session_date DESC, o.start_time DESC"
    );
} elseif ($role === 'tutor') {
    $sessionStmt = $conn->prepare(
        "SELECT o.*, b.id AS booking_id, b.booking_type, b.topic,
                b.meet_url,
                u.name AS other_name, s.name AS subject_name,
                NULL AS rating_id,
                (NOW() >= DATE_SUB(TIMESTAMP(o.session_date, o.start_time), INTERVAL 15 MINUTE)
                 AND NOW() < TIMESTAMP(o.session_date, o.start_time)
                     + INTERVAL o.duration_minutes MINUTE) AS join_open,
                NOW() < TIMESTAMP(o.session_date, o.start_time) AS join_not_started
         FROM session_occurrences o
         INNER JOIN session_bookings b ON b.id = o.booking_id
         INNER JOIN users u ON u.id = b.student_id
         INNER JOIN subjects s ON s.id = b.subject_id
         WHERE b.tutor_id = ? AND b.status = 'accepted'
         ORDER BY o.session_date DESC, o.start_time DESC"
    );
} else {
    $sessionStmt = $conn->prepare(
        "SELECT o.*, b.id AS booking_id, b.booking_type, b.topic,
                b.meet_url,
                u.name AS other_name, s.name AS subject_name,
                NULL AS rating_id,
                (NOW() >= DATE_SUB(TIMESTAMP(o.session_date, o.start_time), INTERVAL 15 MINUTE)
                 AND NOW() < TIMESTAMP(o.session_date, o.start_time)
                     + INTERVAL o.duration_minutes MINUTE) AS join_open,
                NOW() < TIMESTAMP(o.session_date, o.start_time) AS join_not_started
         FROM session_occurrences o
         INNER JOIN session_bookings b ON b.id = o.booking_id
         INNER JOIN users u ON u.id = b.student_id
         INNER JOIN subjects s ON s.id = b.subject_id
         WHERE b.status = 'accepted'
         ORDER BY o.session_date DESC, o.start_time DESC"
    );
}

if ($role !== 'admin') {
    $sessionStmt->bind_param('i', $userId);
}
$sessionStmt->execute();
$sessions = $sessionStmt->get_result();
?>
<style>
.sessions-container{max-width:1100px;margin:35px auto;padding:15px}
.sessions-container h2{color:#46538d;margin-bottom:20px}
.session-card{background:#fff;padding:22px;border-radius:14px;margin-bottom:17px;box-shadow:0 5px 20px rgba(0,0,0,.06)}
.session-card h3{color:#46538d;margin-bottom:12px}
.session-status{display:inline-block;padding:5px 11px;border-radius:20px;background:#eee;font-size:13px}
.session-status.completed{background:#d8f3dc;color:#146c43}
.session-status.scheduled{background:#dce8ff;color:#244c91}
.session-join-link{display:inline-block;margin-top:10px;padding:10px 15px;border-radius:7px;background:#198754;color:#fff;text-decoration:none}
.session-card button{padding:10px 15px;border:0;border-radius:7px;background:#46538d;color:#fff;cursor:pointer;margin-top:10px}
.session-card input,.session-card textarea,.session-card select{padding:9px;margin:6px 0;border:1px solid #ddd;border-radius:7px;max-width:100%}
.session-card form{margin-top:12px}
</style>
<div class="sessions-container">
    <h2>My Session Management</h2>
    <h3>Pending Requests</h3>

    <?php if ($pendingRequests->num_rows === 0): ?>
        <p>No pending requests.</p>
    <?php else: ?>
        <?php while ($request = $pendingRequests->fetch_assoc()): ?>
            <div class="session-card">
                <h3><?= e($request['topic']) ?></h3>
                <p><?= $role === 'student' ? 'Tutor' : 'Student' ?>:
                    <strong><?= e($request['other_name']) ?></strong></p>
                <p>Subject: <?= e($request['subject_name']) ?></p>
                <p>First session: <?= e(session_date($request['first_session_date'])) ?>
                    at <?= e(session_time($request['start_time'])) ?></p>
                <p>Type: <?= e(ucfirst($request['booking_type'])) ?></p>

                <?php if ($role === 'student'): ?>
                    <form method="POST" action="<?= e(app_url('session_action.php')) ?>"
                          onsubmit="return confirm('Cancel this pending request?');">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="booking_id" value="<?= (int)$request['id'] ?>">
                        <input type="hidden" name="action" value="cancel_booking">
                        <button type="submit">Cancel Request</button>
                    </form>
                <?php elseif ($role === 'tutor'): ?>
                    <a href="<?= e(app_url('tutor/requests.php')) ?>">Manage this request</a>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>

    <h3 style="margin-top:35px">All Accepted Sessions</h3>
    <?php if ($sessions->num_rows === 0): ?>
        <p>No accepted sessions yet.</p>
    <?php else: ?>
        <?php while ($session = $sessions->fetch_assoc()): ?>
            <div class="session-card">
                <h3><?= e($session['topic']) ?></h3>
                <p><?= $role === 'student' ? 'Tutor' : 'Student' ?>:
                    <strong><?= e($session['other_name']) ?></strong></p>
                <p>Subject: <?= e($session['subject_name']) ?></p>
                <p>Date: <?= e(session_date($session['session_date'])) ?></p>
                <p>Time: <?= e(session_time($session['start_time'])) ?></p>
                <p>Duration: <?= (int)$session['duration_minutes'] ?> minutes</p>
                <span class="session-status <?= e($session['status']) ?>">
                    <?= e(ucfirst($session['status'])) ?>
                </span>

                <?php if ($role === 'tutor' && $session['status'] === 'scheduled'): ?>
                    <form method="POST" action="<?= e(app_url('session_action.php')) ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_meet_link">
                        <input type="hidden" name="booking_id" value="<?= (int)$session['booking_id'] ?>">
                        <label>
                            Google Meet link
                            <input type="url" name="meet_url" maxlength="2048"
                                   value="<?= e($session['meet_url'] ?? '') ?>"
                                   placeholder="https://meet.google.com/..." required>
                        </label>
                        <button type="submit">Save Meet link</button>
                    </form>
                <?php endif; ?>

                <?php if ($role === 'student' && $session['status'] === 'scheduled'): ?>
                    <?php if (!empty($session['meet_url'])): ?>
                        <p>Google Meet link: <code><?= e($session['meet_url']) ?></code></p>
                        <?php if ((int)$session['join_open'] === 1): ?>
                        <a href="<?= e($session['meet_url']) ?>" target="_blank"
                           rel="noopener noreferrer" class="session-join-link">
                            Join Google Meet
                        </a>
                        <?php elseif ((int)$session['join_not_started'] === 1): ?>
                            <p>The Join button will be available 15 minutes before the session.</p>
                        <?php else: ?>
                            <p>This session has ended.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p>The tutor has not added a Google Meet link yet.</p>
                    <?php endif; ?>
                <?php elseif ($role === 'tutor' && $session['status'] === 'scheduled' && !empty($session['meet_url']) && (int)$session['join_open'] === 1): ?>
                    <a href="<?= e($session['meet_url']) ?>" target="_blank"
                       rel="noopener noreferrer" class="session-join-link">
                        Join Google Meet
                    </a>
                <?php endif; ?>

                <?php if ($role === 'tutor' && $session['status'] === 'scheduled'): ?>
                    <form method="POST" action="<?= e(app_url('session_action.php')) ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="complete">
                        <input type="hidden" name="occurrence_id" value="<?= (int)$session['id'] ?>">
                        <button type="submit">Mark as Completed</button>
                    </form>
                <?php endif; ?>

                <?php if ($role === 'student' && $session['status'] === 'completed' && empty($session['rating_id'])): ?>
                    <form method="POST" action="<?= e(app_url('session_action.php')) ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="rate">
                        <input type="hidden" name="occurrence_id" value="<?= (int)$session['id'] ?>">
                        <label>Rate your tutor</label><br>
                        <select name="score" required>
                            <option value="">Select rating</option>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Very good</option>
                            <option value="3">3 - Good</option>
                            <option value="2">2 - Fair</option>
                            <option value="1">1 - Poor</option>
                        </select><br>
                        <textarea name="review" rows="3" maxlength="2000"
                                  placeholder="Write your review (optional)"></textarea><br>
                        <button type="submit">Submit Rating</button>
                    </form>
                <?php elseif ($role === 'student' && !empty($session['rating_id'])): ?>
                    <p>You have already rated this session.</p>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
