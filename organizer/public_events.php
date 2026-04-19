<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role(['event_organizer', 'club_admin']);

$user_id   = (int)$_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Determine back link based on role
$back_link  = ($user_role === 'club_admin') ? '../club/dashboard.php' : '../organizer/dashboard.php';
$back_label = ($user_role === 'club_admin') ? 'Club Dashboard' : 'My Events';

// Fetch public published upcoming events not created by current user
$events_stmt = $pdo->prepare("
    SELECT events.*,
           IFNULL(users.club_name, users.full_name) AS organizer_name,
           (SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id) AS reg_count
    FROM events
    JOIN users ON events.organizer_id = users.id
    WHERE events.status = 'published'
      AND events.visibility = 'public'
      AND events.organizer_id != ?
      AND events.event_date >= NOW()
    ORDER BY events.event_date ASC
");
$events_stmt->execute([$user_id]);
$events = $events_stmt->fetchAll();

// Fetch current user's existing registrations
$reg_stmt = $pdo->prepare("SELECT event_id FROM registrations WHERE user_id = ?");
$reg_stmt->execute([$user_id]);
$my_registrations = $reg_stmt->fetchAll(PDO::FETCH_COLUMN);

$msg  = $_GET['msg'] ?? '';
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Public Events | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <?php if ($user_role === 'club_admin'): ?>
  <nav class="dash-nav club-nav">
    <div class="nav-left">
      <span class="admin-badge badge-club-nav">Club Manager</span>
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
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>
  <?php else: ?>
  <nav class="dash-nav organizer-nav">
    <div class="nav-left">
      <span class="admin-badge badge-organizer-nav">Organizer</span>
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
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>
  <?php endif; ?>

  <main class="container" style="margin-top:20px;">
    <div class="page-header-row">
      <div>
        <h1 class="dash-title">Public Events</h1>
        <p class="dash-subtitle">Browse and RSVP to public events from other organizers.</p>
      </div>
      <div class="header-actions">
        <a href="<?= htmlspecialchars($back_link) ?>" class="btn-back">&larr; <?= htmlspecialchars($back_label) ?></a>
      </div>
    </div>

    <?php if ($msg === 'success'): ?>
      <div class="alert alert-success">You have successfully registered for this event.</div>
    <?php elseif ($msg === 'already_registered'): ?>
      <div class="alert alert-warning">You are already registered for this event.</div>
    <?php elseif ($msg === 'full'): ?>
      <div class="alert alert-warning">Sorry, this event is at full capacity.</div>
    <?php elseif ($msg === 'error'): ?>
      <div class="alert alert-warning">An error occurred. Please try again.</div>
    <?php endif; ?>

    <div class="events-grid">
      <?php if (count($events) > 0): ?>
        <?php foreach ($events as $event): ?>
        <div class="event-card">
          <div class="event-header">
            <span class="event-date">
              <?= date('M d, Y', strtotime($event['event_date'])) . ' &bull; ' . date('g:i A', strtotime($event['event_date'])) ?>
            </span>
          </div>
          <div class="event-body">
            <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
            <div class="event-meta">
              <p>Location: <?= htmlspecialchars($event['location']) ?></p>
              <p>Organized by <?= htmlspecialchars($event['organizer_name']) ?></p>
              <p>Registered: <?= (int)$event['reg_count'] ?> / Capacity: <?= (int)$event['capacity'] ?></p>
            </div>
            <?php if (!empty($event['description'])): ?>
              <p class="event-desc">
                <?= htmlspecialchars(mb_substr($event['description'], 0, 120)) ?>...
              </p>
            <?php endif; ?>
          </div>
          <div class="event-footer">
            <?php if (in_array($event['id'], $my_registrations)): ?>
              <button class="btn-join btn-disabled" disabled>Registered</button>
            <?php elseif ($event['capacity'] <= 0 || (int)$event['reg_count'] >= (int)$event['capacity']): ?>
              <button class="btn-join btn-disabled" disabled>Full</button>
            <?php else: ?>
              <form method="POST" action="../shared/register.php" class="register-form">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                <button type="submit" class="btn-join js-register-btn">RSVP Now</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Public Events</h3>
          <p>There are no upcoming public events from other organizers at this time.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
  <script src="../assets/js/main.js?v=6"></script>
</body>
</html>
