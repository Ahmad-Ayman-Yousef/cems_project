<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('student');
$user_id   = (int)$_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

$event_id = (int)($_GET['event_id'] ?? 0);
if ($event_id <= 0) {
    redirect(dashboard_url());
}

// Verify event exists, is published, and is in the past
$ev_stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND status = 'published' AND event_date < NOW()");
$ev_stmt->execute([$event_id]);
$event = $ev_stmt->fetch();
if (!$event) {
    redirect(dashboard_url() . '?error=Event+not+found+or+not+eligible+for+feedback');
}

// Verify the user is registered for the event
$reg_stmt = $pdo->prepare("SELECT id FROM registrations WHERE event_id = ? AND user_id = ?");
$reg_stmt->execute([$event_id, $user_id]);
if (!$reg_stmt->fetch()) {
    redirect(dashboard_url() . '?error=You+must+be+registered+to+leave+feedback');
}

// Check if already submitted
$existing_stmt = $pdo->prepare("SELECT * FROM event_feedback WHERE event_id = ? AND user_id = ?");
$existing_stmt->execute([$event_id, $user_id]);
$existing = $existing_stmt->fetch();

$msg    = $_GET['msg'] ?? '';
$errors = [];

// POST handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please select a star rating between 1 and 5.';
    }

    if (empty($errors)) {
        $ins = $pdo->prepare("
            INSERT INTO event_feedback (event_id, user_id, rating, comment, submitted_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $ins->execute([$event_id, $user_id, $rating, $comment ?: null]);
        log_action($pdo, 'submit_feedback', "User $user_id submitted feedback for event $event_id (rating: $rating)", $user_id);
        redirect("event_feedback.php?event_id=$event_id&msg=thanks");
    }
}

// Back link based on role
$back_link = match($user_role) {
    'event_organizer' => '../organizer/dashboard.php',
    'club_admin'      => '../club/dashboard.php',
    default           => '../student/dashboard.php',
};

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Event Feedback | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
  <style>
    /* Star rating widget */
    .star-rating {
      display: flex;
      flex-direction: row-reverse;
      justify-content: flex-end;
      gap: 6px;
      margin: 12px 0 18px;
    }
    .star-rating input[type="radio"] {
      display: none;
    }
    .star-rating label {
      font-size: 2.4rem;
      color: #d1d5db;
      cursor: pointer;
      transition: color 0.15s;
      line-height: 1;
    }
    .star-rating input[type="radio"]:checked ~ label,
    .star-rating label:hover,
    .star-rating label:hover ~ label {
      color: #f59e0b;
    }
    .readonly-stars {
      display: inline-flex;
      gap: 4px;
      font-size: 1.8rem;
    }
    .readonly-stars .star-filled { color: #f59e0b; }
    .readonly-stars .star-empty  { color: #d1d5db; }
    .feedback-card {
      background: var(--card-bg);
      border-radius: 16px;
      border: 1px solid var(--border);
      padding: 32px 36px;
      max-width: 600px;
      margin: 0 auto;
    }
    .feedback-card h2 {
      font-size: 1.5rem;
      font-weight: 700;
      margin: 0 0 6px;
      color: var(--text-main);
    }
    .feedback-card .event-meta-sub {
      font-size: 0.875rem;
      color: var(--text-muted);
      margin-bottom: 24px;
    }
    .form-label {
      display: block;
      font-weight: 600;
      font-size: 0.9rem;
      color: var(--text-main);
      margin-bottom: 6px;
    }
    .form-textarea {
      width: 100%;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--bg);
      color: var(--text-main);
      font-size: 0.95rem;
      padding: 12px 14px;
      resize: vertical;
      min-height: 110px;
      font-family: inherit;
      box-sizing: border-box;
    }
    .form-textarea:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
    }
    .readonly-comment-box {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 12px 14px;
      font-size: 0.95rem;
      color: var(--text-muted);
      font-style: italic;
      min-height: 60px;
    }
    .submitted-at-note {
      font-size: 0.8rem;
      color: var(--text-muted);
      margin-top: 16px;
    }
  </style>
</head>
<body>
  <nav class="dash-nav">
    <div class="nav-left">
      <a href="<?= htmlspecialchars($back_link) ?>" class="btn-back">&larr; Back</a>
    </div>
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" style="display:flex;align-items:center;gap:8px;text-decoration:none;">
  <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect width="32" height="32" rx="8" fill="#6366f1"/>
    <path d="M20 10C20 10 17 8 14 8C10.686 8 8 10.686 8 14C8 17.314 10.686 20 14 20C17 20 19 18.5 20 17" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
    <circle cx="22" cy="14" r="2.5" fill="white"/>
    <path d="M13 24H19" stroke="white" stroke-width="2" stroke-linecap="round"/>
    <path d="M16 20V24" stroke="white" stroke-width="2" stroke-linecap="round"/>
  </svg>
  <span style="font-size:16px; font-weight:700; color:#1a1a2e; letter-spacing:-0.3px;">CEMS</span>
</a>
    </div>
    <div class="nav-right">
      <span style="font-size:14px; color:var(--text-main);">
        Welcome, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container" style="margin-top:30px;">

    <?php if ($msg === 'thanks'): ?>
      <div class="alert alert-success" style="max-width:600px; margin:0 auto 24px;">
        Your feedback has been submitted successfully.
      </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-warning" style="max-width:600px; margin:0 auto 24px;">
        <?php foreach ($errors as $e): ?>
          <div><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="feedback-card">

      <h2>Rate Your Experience</h2>
      <p class="event-meta-sub">
        Date: <?= date('M d, Y', strtotime($event['event_date'])) . ' &bull; ' . date('g:i A', strtotime($event['event_date'])) ?>
        &nbsp;|&nbsp; Location: <?= htmlspecialchars($event['location']) ?>
      </p>

      <h3 style="font-size:1.15rem; font-weight:600; margin:0 0 20px; color:var(--text-main);">
        <?= htmlspecialchars($event['title']) ?>
      </h3>

      <?php if ($existing): ?>
        <!-- Already submitted — read-only view -->
        <div class="alert alert-success" style="margin-bottom:20px;">
          You have already submitted feedback for this event.
        </div>

        <label class="form-label">Your Rating</label>
        <div class="readonly-stars" style="margin-bottom:20px;">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <span class="<?= $i <= (int)$existing['rating'] ? 'star-filled' : 'star-empty' ?>">&#9733;</span>
          <?php endfor; ?>
          <span style="font-size:0.9rem; color:var(--text-muted); margin-left:8px; align-self:center;">
            <?= (int)$existing['rating'] ?> / 5
          </span>
        </div>

        <label class="form-label">Your Comment</label>
        <div class="readonly-comment-box">
          <?php if (!empty($existing['comment'])): ?>
            <?= htmlspecialchars($existing['comment']) ?>
          <?php else: ?>
            <em>No comment provided.</em>
          <?php endif; ?>
        </div>

        <p class="submitted-at-note">
          Submitted on <?= date('M d, Y \a\t h:i A', strtotime($existing['submitted_at'])) ?>
        </p>

      <?php elseif ($msg !== 'thanks'): ?>
        <!-- Feedback form -->
        <form method="POST" action="event_feedback.php?event_id=<?= $event_id ?>">
          <?= csrf_field() ?>

          <label class="form-label">Star Rating <span style="color:#ef4444;">*</span></label>
          <div class="star-rating" role="group" aria-label="Star rating">
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" required
                     <?= (isset($_POST['rating']) && (int)$_POST['rating'] === $i) ? 'checked' : '' ?>>
              <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">&#9733;</label>
            <?php endfor; ?>
          </div>

          <label class="form-label" for="comment">Comment <span style="color:var(--text-muted); font-weight:400;">(optional)</span></label>
          <textarea id="comment" name="comment" class="form-textarea"
                    placeholder="Share your experience..."><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>

          <button type="submit" class="btn-primary" style="margin-top:20px; width:100%; padding:12px; font-size:1rem; border-radius:10px;">
            Submit Feedback
          </button>
        </form>

      <?php else: ?>
        <!-- After submission redirect — feedback now exists, show it -->
        <?php
          // Re-fetch the just-submitted feedback
          $refetch = $pdo->prepare("SELECT * FROM event_feedback WHERE event_id = ? AND user_id = ?");
          $refetch->execute([$event_id, $user_id]);
          $just_submitted = $refetch->fetch();
        ?>
        <?php if ($just_submitted): ?>
          <label class="form-label">Your Rating</label>
          <div class="readonly-stars" style="margin-bottom:20px;">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <span class="<?= $i <= (int)$just_submitted['rating'] ? 'star-filled' : 'star-empty' ?>">&#9733;</span>
            <?php endfor; ?>
            <span style="font-size:0.9rem; color:var(--text-muted); margin-left:8px; align-self:center;">
              <?= (int)$just_submitted['rating'] ?> / 5
            </span>
          </div>
          <label class="form-label">Your Comment</label>
          <div class="readonly-comment-box">
            <?php if (!empty($just_submitted['comment'])): ?>
              <?= htmlspecialchars($just_submitted['comment']) ?>
            <?php else: ?>
              <em>No comment provided.</em>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>


    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
