<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('student');

$stmt = $pdo->prepare("
    SELECT events.*, users.full_name AS organizer_name
    FROM events
    JOIN registrations ON events.id = registrations.event_id
    JOIN users ON events.organizer_id = users.id
    WHERE registrations.user_id = ?
    ORDER BY events.event_date ASC
");
$stmt->execute([$_SESSION['user_id']]);
$my_events = $stmt->fetchAll();

$csrf = csrf_token();
$msg  = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Schedule | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
  <style>
    .organizer-tag {
      display: inline-block;
      font-size: 12px;
      color: var(--text-muted);
      background: #f4f6f9;
      border: 1px solid var(--border-color);
      border-radius: 99px;
      padding: 2px 10px;
      font-weight: 500;
    }
    .meta-dot { color: var(--text-light); margin: 0 4px; }
  </style>
</head>
<body>
  <nav class="dash-nav">
    <div class="nav-left">
      <a href="<?= dashboard_url() ?>" class="btn-back">&larr; Dashboard</a>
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
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container">
    <h1 class="dash-title" style="margin-top:30px;">My Event Schedule</h1>
    <p class="dash-subtitle">Your upcoming and past registered events.</p>

    <?php if ($msg === 'cancelled'): ?>
      <div class="alert alert-success">Your registration has been cancelled.</div>
    <?php elseif ($msg === 'error'): ?>
      <div class="alert alert-warning">Something went wrong. Please try again.</div>
    <?php endif; ?>

    <div class="event-list" style="margin-top:20px;">
      <?php if (count($my_events) > 0): ?>
        <?php foreach ($my_events as $event): ?>
          <?php
            $dt       = strtotime($event['event_date']);
            $is_past  = $dt < time();
          ?>
          <div class="event-row" style="<?= $is_past ? 'opacity:0.65;' : '' ?>">
            <div class="row-left">
              <div class="date-box" style="<?= $is_past ? 'background:#f3f4f6; color:#9ca3af;' : '' ?>">
                <span class="day"><?= date('d', $dt) ?></span>
                <span class="month"><?= date('M', $dt) ?></span>
              </div>
              <div class="info">
                <h3><?= htmlspecialchars($event['title']) ?></h3>
                <p class="meta">
                  <?= htmlspecialchars($event['location']) ?>
                  <span class="meta-dot">&bull;</span>
                  <?= date('g:i A', $dt) ?>
                  <span class="meta-dot">&bull;</span>
                  <span class="organizer-tag">By <?= htmlspecialchars($event['organizer_name']) ?></span>
                </p>
              </div>
            </div>
            <div class="row-right">
              <?php if ($is_past): ?>
                <span class="badge badge-pending">Past</span>
              <?php else: ?>
                <span class="status-badge">Confirmed</span>
                <form method="POST" action="../shared/cancel_regestration.php"
                      onsubmit="return confirm('Cancel your registration for this event?');">
                  <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="event_id"    value="<?= (int)$event['id'] ?>">
                  <button type="submit" class="btn-cancel">Cancel</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">
          <h3>No events registered yet</h3>
          <p>Head to the dashboard to find upcoming activities.</p>
          <a href="<?= dashboard_url() ?>" class="btn-primary"
             style="display:inline-flex;margin-top:16px;width:auto;padding:0 24px;">
            Browse Events
          </a>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
  <script src="../assets/js/main.js?v=6"></script>
</body>
</html>
