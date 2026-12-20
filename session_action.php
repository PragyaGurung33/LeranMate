<?php
require_once 'includes/session_functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('sessions.php');
}
verify_csrf();

$userId = (int)current_user_id();
$role = $_SESSION['role'] ?? '';
$action = $_POST['action'] ?? '';
$bookingId = (int)($_POST['booking_id'] ?? 0);
$occurrenceId = (int)($_POST['occurrence_id'] ?? 0);

try {
    if (in_array($action, ['accept', 'reject'], true)) {
        require_tutor_role();
        require_approved_tutor($conn, $userId);

        $conn->begin_transaction();

        $stmt = $conn->prepare(
            "SELECT * FROM session_bookings
             WHERE id = ? AND tutor_id = ? AND status = 'pending'
             FOR UPDATE"
        );
        $stmt->bind_param('ii', $bookingId, $userId);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();

        if (!$booking) {
            throw new RuntimeException('This request is no longer available.');
        }

        if ($action === 'accept') {
            $meetUrl = $_POST['meet_url'] ?? '';
            if (!is_string($meetUrl) || !is_google_meet_url(trim($meetUrl))) {
                throw new RuntimeException('Enter a valid Google Meet link before accepting this request.');
            }
            $meetUrl = trim($meetUrl);
        }

        if ($action === 'reject') {
            $stmt = $conn->prepare(
                "UPDATE session_bookings SET status = 'rejected'
                 WHERE id = ? AND tutor_id = ? AND status = 'pending'"
            );
            $stmt->bind_param('ii', $bookingId, $userId);
            $stmt->execute();
            $conn->commit();
            flash('Session request rejected.');
            redirect(app_url('tutor/requests.php'));
        }

        // Check conflicts for every date in the requested series.
        $firstDate = new DateTime($booking['first_session_date']);
        $lastDate = new DateTime(
            $booking['booking_type'] === 'weekly'
                ? $booking['recurrence_end_date']
                : $booking['first_session_date']
        );
        $duration = (int)$booking['duration_minutes'];
        $newStart = strtotime($booking['start_time']);
        $newEnd = $newStart + ($duration * 60);

        $conflictStmt = $conn->prepare(
            "SELECT o.start_time, o.duration_minutes
             FROM session_occurrences o
             INNER JOIN session_bookings b ON b.id = o.booking_id
             WHERE b.tutor_id = ? AND b.status = 'accepted'
               AND o.session_date = ? AND o.status = 'scheduled'"
        );

        $conflict = false;
        while ($firstDate <= $lastDate) {
            $date = $firstDate->format('Y-m-d');
            $conflictStmt->bind_param('is', $userId, $date);
            $conflictStmt->execute();
            $existingSessions = $conflictStmt->get_result();

            while ($existing = $existingSessions->fetch_assoc()) {
                $oldStart = strtotime($existing['start_time']);
                $oldEnd = $oldStart + ((int)$existing['duration_minutes'] * 60);
                if ($newStart < $oldEnd && $oldStart < $newEnd) {
                    $conflict = true;
                    break 2;
                }
            }
            $firstDate->modify('+7 days');
        }

        if ($conflict) {
            throw new RuntimeException('You already have a session scheduled during one of those times.');
        }

        $stmt = $conn->prepare(
            "UPDATE session_bookings SET status = 'accepted', meet_url = ?
             WHERE id = ? AND tutor_id = ? AND status = 'pending'"
        );
        $stmt->bind_param('sii', $meetUrl, $bookingId, $userId);
        $stmt->execute();

        if ($booking['booking_type'] === 'weekly') {
            generate_weekly_sessions(
                $conn,
                $bookingId,
                $booking['first_session_date'],
                $booking['start_time'],
                $duration,
                $booking['recurrence_end_date']
            );
        } else {
            $stmt = $conn->prepare(
                'INSERT INTO session_occurrences
                 (booking_id, session_date, start_time, duration_minutes)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'issi',
                $bookingId,
                $booking['first_session_date'],
                $booking['start_time'],
                $duration
            );
            $stmt->execute();
        }

        $conn->commit();
        flash('Session request accepted successfully.');
        redirect(app_url('tutor/requests.php'));
    }

    if ($action === 'update_meet_link') {
        require_tutor_role();
        require_approved_tutor($conn, $userId);

        $meetUrl = $_POST['meet_url'] ?? '';
        if (!is_string($meetUrl) || !is_google_meet_url(trim($meetUrl))) {
            throw new RuntimeException('Enter a valid Google Meet link.');
        }
        $meetUrl = trim($meetUrl);

        $stmt = $conn->prepare(
            "UPDATE session_bookings
             SET meet_url = ?
             WHERE id = ? AND tutor_id = ? AND status = 'accepted'"
        );
        $stmt->bind_param('sii', $meetUrl, $bookingId, $userId);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            $checkStmt = $conn->prepare(
                "SELECT id FROM session_bookings
                 WHERE id = ? AND tutor_id = ? AND status = 'accepted'"
            );
            $checkStmt->bind_param('ii', $bookingId, $userId);
            $checkStmt->execute();
            if (!$checkStmt->get_result()->fetch_assoc()) {
                throw new RuntimeException('This accepted session is unavailable.');
            }
        }

        flash('Google Meet link saved.');
        redirect('sessions.php');
    }

    if ($action === 'cancel_booking') {
        require_student_role();
        $stmt = $conn->prepare(
            "UPDATE session_bookings SET status = 'cancelled'
             WHERE id = ? AND student_id = ? AND status = 'pending'"
        );
        $stmt->bind_param('ii', $bookingId, $userId);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new RuntimeException('This request cannot be cancelled.');
        }
        flash('Your pending request has been cancelled.');
        redirect('sessions.php');
    }

    if ($action === 'complete') {
        require_tutor_role();
        require_approved_tutor($conn, $userId);

        $stmt = $conn->prepare(
            "UPDATE session_occurrences o
             INNER JOIN session_bookings b ON b.id = o.booking_id
             SET o.status = 'completed'
             WHERE o.id = ? AND b.tutor_id = ?
               AND b.status = 'accepted' AND o.status = 'scheduled'
               AND TIMESTAMP(o.session_date, o.start_time)
                   + INTERVAL o.duration_minutes MINUTE <= NOW()"
        );
        $stmt->bind_param('ii', $occurrenceId, $userId);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new RuntimeException('This session cannot be marked completed yet. It must have ended.');
        }
        flash('Session marked as completed.');
        redirect('sessions.php');
    }

    if ($action === 'rate') {
        require_student_role();
        $score = (int)($_POST['score'] ?? 0);
        $review = trim($_POST['review'] ?? '');

        if ($score < 1 || $score > 5 || mb_strlen($review) > 2000) {
            throw new RuntimeException('Enter a valid rating and a review of no more than 2000 characters.');
        }

        $stmt = $conn->prepare(
            "INSERT INTO session_ratings
             (occurrence_id, student_id, tutor_id, score, review)
             SELECT o.id, b.student_id, b.tutor_id, ?, ?
             FROM session_occurrences o
             INNER JOIN session_bookings b ON b.id = o.booking_id
             WHERE o.id = ? AND b.student_id = ? AND o.status = 'completed'"
        );
        $stmt->bind_param('isii', $score, $review, $occurrenceId, $userId);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new RuntimeException('You cannot rate this session, or it has already been rated.');
        }
        flash('Thank you for rating your tutor.');
        redirect('sessions.php');
    }

    throw new RuntimeException('Invalid action.');
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log($e->getMessage());
    flash(
        $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Something went wrong. Please try again.',
        'error'
    );
    redirect(app_url($role === 'tutor' ? 'tutor/requests.php' : 'sessions.php'));
}
