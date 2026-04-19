<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';

require_role('club_admin');
$club_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT events.*,
           (SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id) AS guest_count
    FROM events
    WHERE organizer_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$club_id]);
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Club Events | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav club-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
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
    <div class="page-header-row">
      <div>
        <h1 class="dash-title" style="margin-top:30px;">Club Events</h1>
        <p class="dash-subtitle">View and manage all your hosted activities.</p>
      </div>
      <a href="../organizer/create_event.php" class="btn-create-new btn-primary">+ Create New Event</a>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
      <div class="alert alert-success">Event deleted successfully.</div>
    <?php endif; ?>

    <div class="event-list-container">
      <?php if (count($events) > 0): ?>
        <?php foreach ($events as $event): ?>
        <div class="organizer-card">
          <div>
            <h3 class="org-event-title"><?= htmlspecialchars($event['title']) ?></h3>
            <div class="org-meta-row">
              <span>Date: <?= date('M d, Y', strtotime($event['event_date'])) ?></span>
              <span>Location: <?= htmlspecialchars($event['location']) ?></span>
              <?php
                $bc = ($event['status'] === 'published') ? 'badge-published' :
                      (($event['status'] === 'rejected') ? 'badge-rejected' : 'badge-pending');
              ?>
              <span class="badge <?= $bc ?>"><?= ucfirst($event['status']) ?></span>
            </div>
          </div>
          <?php $is_past = strtotime($event['event_date']) < time(); ?>
          <div class="card-right">
            <div class="stat-box">
              <div class="stat-number"><?= $event['guest_count'] ?></div>
              <div class="stat-label">Guests</div>
            </div>
            <div class="stat-box">
              <div class="stat-number"><?= max(0, (int)$event['capacity'] - (int)$event['guest_count']) ?></div>
              <div class="stat-label">Spots Left</div>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
              <a href="../shared/view_attendees.php?event_id=<?= $event['id'] ?>" class="btn-action-outline">Attendees</a>
              <?php if (!$is_past): ?>
                <a href="../organizer/edit_event.php?id=<?= $event['id'] ?>" class="btn-action-outline">Edit</a>
              <?php endif; ?>
              <?php if ($event['status'] === 'published' && $is_past): ?>
                <a href="../shared/view_feedback.php?event_id=<?= $event['id'] ?>" class="btn-action-outline">Feedback</a>
              <?php endif; ?>
              <a href="../organizer/delete_event.php?id=<?= $event['id'] ?>"
                 class="btn-action-outline" style="color:#ef4444;border-color:#fecaca;"
                 onclick="return confirm('Delete this event? This cannot be undone.');">Delete</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Events Yet</h3>
          <p>Click the button above to create your first club event!</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
