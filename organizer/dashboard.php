<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';

require_role('event_organizer');
$organizer_id = (int)$_SESSION['user_id'];

// Fetch events with guest count
$stmt = $pdo->prepare("
    SELECT events.*,
           (SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id) AS guest_count
    FROM events
    WHERE organizer_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$organizer_id]);
$my_events = $stmt->fetchAll();

// Stats
$total_events     = count($my_events);
$published_events = count(array_filter($my_events, fn($e) => $e['status'] === 'published'));
$pending_events   = count(array_filter($my_events, fn($e) => $e['status'] === 'pending'));
$rejected_events  = count(array_filter($my_events, fn($e) => $e['status'] === 'rejected'));
$total_guests     = array_sum(array_column($my_events, 'guest_count'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Organizer Dashboard | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
  <style>
    .search-bar-wrap {
      position: relative;
      flex: 1;
      max-width: 600px;
      min-width: 200px;
    }
    .search-bar-wrap svg {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted);
      pointer-events: none;
    }
    .search-bar-wrap input {
      padding-left: 38px;
      height: 40px;
      border-radius: var(--radius-md);
      border: 1px solid var(--border-color);
      font-size: 13px;
      width: 100%;
      background: #fff;
      color: var(--text-main);
      outline: none;
      transition: border-color 0.18s, box-shadow 0.18s;
    }
    .search-bar-wrap input:focus {
      border-color: var(--border-focus);
      box-shadow: 0 0 0 3px rgba(45,107,228,0.12);
    }
    .toolbar-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      margin-bottom: 18px;
    }
    .no-results-msg {
      display: none;
      padding: 40px 20px;
      text-align: center;
      color: var(--text-muted);
      background: white;
      border: 1px solid var(--border-color);
      border-radius: 10px;
    }
    .no-results-msg p { margin: 6px 0 0; font-size: 13px; }
    /* meta row icons replaced with SVG-like text labels */
    .meta-icon-label {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 12px;
      color: var(--text-muted);
    }
    .meta-icon-label strong { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-light); margin-right: 2px; }
  </style>
</head>
<body>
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

  <main class="container">

    <!-- Page Header -->
    <div class="page-header-row">
      <div>
        <h1 class="dash-title">My Events</h1>
        <p class="dash-subtitle">Manage your workshops, seminars, and activities.</p>
      </div>
      <div class="header-actions">
        <a href="analytics.php" class="btn-back">Analytics</a>
        <a href="../organizer/public_events.php"        class="btn-back">Browse Public Events</a>
        <a href="../organizer/create_event.php"          class="btn-create-new btn-primary">+ Create New Event</a>
      </div>
    </div>

    <!-- Stats Row -->
    <div style="display:flex; gap:12px; flex-wrap:wrap; margin:0 0 24px;">
      <span class="stat-badge">Total: <strong><?= $total_events ?></strong></span>
      <span class="stat-badge" style="border-color:#bbf7d0;">
        Published: <strong style="color:#16a34a;"><?= $published_events ?></strong>
      </span>
      <?php if ($pending_events > 0): ?>
        <span class="stat-badge" style="border-color:#ffedd5; color:#c2410c;">
          Pending Approval: <strong><?= $pending_events ?></strong>
        </span>
      <?php endif; ?>
      <?php if ($rejected_events > 0): ?>
        <span class="stat-badge" style="border-color:#fecdd3; color:#be123c;">
          Rejected: <strong><?= $rejected_events ?></strong>
        </span>
      <?php endif; ?>
      <span class="stat-badge">Total Registrations: <strong><?= $total_guests ?></strong></span>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
      <div class="alert alert-success">Event deleted successfully.</div>
    <?php elseif (!empty($_GET['error'])): ?>
      <div class="alert alert-warning"><?= htmlspecialchars(urldecode($_GET['error'])) ?></div>
    <?php endif; ?>

    <?php if ($total_events > 0): ?>
    <!-- Toolbar: search + count -->
    <div class="toolbar-row">
      <div class="search-bar-wrap">
        <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="8.5" cy="8.5" r="5.5"/><line x1="13.5" y1="13.5" x2="18" y2="18"/>
        </svg>
        <input type="text" id="event-search" placeholder="Search events by title or location..." oninput="filterEvents(this.value)">
      </div>
      <span style="font-size:13px; color:var(--text-muted);" id="event-count"><?= $total_events ?> event<?= $total_events !== 1 ? 's' : '' ?></span>
    </div>
    <?php endif; ?>

    <div class="event-list-container" id="event-list">
      <?php if ($total_events > 0): ?>
        <?php foreach ($my_events as $event): ?>
        <?php
          $dt        = strtotime($event['event_date']);
          $is_past   = $dt < time();
          $date_str  = date('M d, Y', $dt);
          $time_str  = date('g:i A', $dt);
          $bc = match($event['status']) {
              'published' => 'badge-published',
              'rejected'  => 'badge-rejected',
              default     => 'badge-pending',
          };
          $search_val = strtolower($event['title'] . ' ' . $event['location']);
        ?>
        <div class="organizer-card" data-search="<?= htmlspecialchars($search_val) ?>">
          <div style="flex:1; min-width:0;">
            <div style="display:flex; align-items:center; gap:10px; margin-bottom:6px;">
              <h3 class="org-event-title" style="margin:0;"><?= htmlspecialchars($event['title']) ?></h3>
              <span class="badge <?= $bc ?>"><?= ucfirst($event['status']) ?></span>
            </div>
            <div class="org-meta-row">
              <span class="meta-icon-label"><strong>Date</strong><?= $date_str ?></span>
              <span class="meta-icon-label"><strong>Time</strong><?= $time_str ?></span>
              <span class="meta-icon-label"><strong>Location</strong><?= htmlspecialchars($event['location']) ?></span>
            </div>
          </div>
          <div class="card-right">
            <div class="stat-box">
              <div class="stat-number"><?= $event['guest_count'] ?></div>
              <div class="stat-label">Registered</div>
            </div>
            <div class="stat-box">
              <div class="stat-number"><?= max(0, (int)$event['capacity'] - (int)$event['guest_count']) ?></div>
              <div class="stat-label">Spots Left</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <a href="../shared/view_attendees.php?event_id=<?= $event['id'] ?>" class="btn-action-outline btn-sm">Attendees</a>
              <?php if (!$is_past): ?>
                <a href="../organizer/edit_event.php?id=<?= $event['id'] ?>" class="btn-action-outline btn-sm">Edit</a>
              <?php endif; ?>
              <?php if ($event['status'] === 'published' && $is_past): ?>
                <a href="../shared/view_feedback.php?event_id=<?= $event['id'] ?>" class="btn-action-outline btn-sm">Feedback</a>
              <?php endif; ?>
              <a href="../organizer/delete_event.php?id=<?= $event['id'] ?>"
                 class="btn-sm" style="display:inline-flex;align-items:center;justify-content:center;height:32px;padding:0 12px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;background:#fff1f2;color:#be123c;border:1px solid #fecdd3;transition:background .18s;"
                 onclick="return confirm('Delete this event? This cannot be undone.');">Delete</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">
          <h3>No events yet</h3>
          <p>Click the button above to create your first event.</p>
        </div>
      <?php endif; ?>
    </div>

    <div class="no-results-msg" id="no-results-msg">
      <strong style="font-size:15px; color:var(--text-main);">No events found</strong>
      <p>Try a different search term.</p>
    </div>

  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
  <script>
    function filterEvents(term) {
      var q       = term.toLowerCase().trim();
      var cards   = document.querySelectorAll('.organizer-card');
      var visible = 0;
      cards.forEach(function(card) {
        var hay  = card.getAttribute('data-search') || '';
        var show = q === '' || hay.indexOf(q) !== -1;
        card.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      var noRes = document.getElementById('no-results-msg');
      var count = document.getElementById('event-count');
      if (noRes) noRes.style.display = (visible === 0 && q !== '') ? '' : 'none';
      if (count) count.textContent = visible + ' event' + (visible !== 1 ? 's' : '');
    }
  </script>
</body>
</html>
