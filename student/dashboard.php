<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('student');
$student_id = (int)$_SESSION['user_id'];

// Upcoming events: public events OR members-only club events where student has approved membership
$events_stmt = $pdo->prepare("
    SELECT events.*,
           IFNULL(users.club_name, users.full_name) AS organizer_name,
           users.role AS organizer_role,
           (SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id) AS reg_count
    FROM events
    JOIN users ON events.organizer_id = users.id
    LEFT JOIN club_memberships ON club_memberships.club_admin_id = users.id
          AND club_memberships.student_id = ?
          AND club_memberships.status = 'approved'
    WHERE events.status = 'published'
      AND events.event_date >= NOW()
      AND (events.visibility = 'public' OR (events.visibility = 'members_only' AND club_memberships.id IS NOT NULL))
    ORDER BY events.event_date ASC
");
$events_stmt->execute([$student_id]);
$events = $events_stmt->fetchAll();

// Student's current registrations (for RSVP state)
$reg_stmt = $pdo->prepare("SELECT event_id FROM registrations WHERE user_id = ?");
$reg_stmt->execute([$student_id]);
$my_registrations = $reg_stmt->fetchAll(PDO::FETCH_COLUMN);

// Past events the student is registered for (for feedback)
$past_stmt = $pdo->prepare("
    SELECT events.*,
           IFNULL(users.club_name, users.full_name) AS organizer_name
    FROM registrations
    JOIN events ON events.id = registrations.event_id
    JOIN users  ON events.organizer_id = users.id
    WHERE registrations.user_id = ?
      AND events.event_date < NOW()
      AND events.status = 'published'
    ORDER BY events.event_date DESC
    LIMIT 10
");
$past_stmt->execute([$student_id]);
$past_events = $past_stmt->fetchAll();

// Check which past events already have feedback submitted
$feedback_check_stmt = $pdo->prepare("SELECT event_id FROM event_feedback WHERE user_id = ?");
$feedback_check_stmt->execute([$student_id]);
$already_feedback = $feedback_check_stmt->fetchAll(PDO::FETCH_COLUMN);

$msg   = $_GET['msg']   ?? '';
$error = $_GET['error'] ?? '';
$csrf  = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
  <style>
    /* Tab navigation */
    .dash-tabs {
      display: flex;
      gap: 4px;
      margin-bottom: 28px;
      border-bottom: 2px solid var(--border);
      padding-bottom: 0;
    }
    .dash-tab-btn {
      padding: 10px 22px;
      font-size: 0.92rem;
      font-weight: 600;
      color: var(--text-muted);
      background: none;
      border: none;
      border-bottom: 2px solid transparent;
      margin-bottom: -2px;
      cursor: pointer;
      border-radius: 8px 8px 0 0;
      transition: color 0.15s, border-color 0.15s, background 0.15s;
    }
    .dash-tab-btn:hover {
      color: var(--primary);
      background: var(--primary-light);
    }
    .dash-tab-btn.active {
      color: var(--primary);
      border-bottom-color: var(--primary);
      background: var(--primary-light);
    }
    .dash-tab-panel {
      display: none;
    }
    .dash-tab-panel.active {
      display: block;
    }

    /* Quick-action cards */
    .actions-grid-3 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 32px;
    }
    .action-card-3 {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      gap: 12px;
      padding: 22px 24px;
      border-radius: 16px;
      text-decoration: none;
      transition: transform 0.18s, box-shadow 0.18s;
    }
    .action-card-3:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 24px rgba(0,0,0,0.12);
    }
    .action-card-3 .card-icon-lg { font-size: 2rem; display:flex;align-items:center; }
    .action-card-3 .card-icon-lg svg { width: 28px; height: 28px; }
    .action-card-3 h3 { margin: 0; font-size: 1rem; font-weight: 700; }
    .action-card-3 p  { margin: 0; font-size: 0.82rem; opacity: 0.82; }

    .primary-card-3 {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
      color: #fff;
    }
    .secondary-card-3 {
      background: linear-gradient(135deg, var(--color-student) 0%, #0284c7 100%);
      color: #fff;
    }
    .tertiary-card-3 {
      background: linear-gradient(135deg, var(--accent) 0%, #6d28d9 100%);
      color: #fff;
    }

    /* Past events compact list */
    .past-events-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-bottom: 32px;
    }
    .past-event-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 14px 18px;
      gap: 12px;
      flex-wrap: wrap;
    }
    .past-event-info h4 {
      margin: 0 0 3px;
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--text-main);
    }
    .past-event-info p {
      margin: 0;
      font-size: 0.8rem;
      color: var(--text-muted);
    }
    /* Event search bar */
    .event-search-wrap {
      position: relative;
      margin-bottom: 18px;
    }
    .event-search-wrap svg {
      position: absolute;
      left: 13px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted);
      pointer-events: none;
    }
    .event-search-wrap input {
      width: 100%;
      height: 44px;
      padding: 0 16px 0 42px;
      border: 1.5px solid var(--border-color);
      border-radius: var(--radius-md);
      font-size: 14px;
      color: var(--text-main);
      background: #fff;
      outline: none;
      transition: border-color 0.18s, box-shadow 0.18s;
      font-family: 'DM Sans', sans-serif;
    }
    .event-search-wrap input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
    }
    .event-search-wrap input::placeholder { color: var(--text-light); }
    .event-no-results {
      display: none;
      padding: 48px 24px;
      text-align: center;
      color: var(--text-muted);
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: var(--radius-xl);
    }
    .event-no-results strong { display: block; font-size: 15px; color: var(--text-main); margin-bottom: 6px; }

    .btn-feedback {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      border-radius: 8px;
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
      color: #fff;
      font-size: 0.82rem;
      font-weight: 600;
      text-decoration: none;
      white-space: nowrap;
      transition: opacity 0.15s;
    }
    .btn-feedback:hover { opacity: 0.88; }
    .btn-feedback-done {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      border-radius: 8px;
      background: var(--bg);
      border: 1px solid var(--border);
      color: var(--text-muted);
      font-size: 0.82rem;
      font-weight: 600;
      text-decoration: none;
      white-space: nowrap;
    }

    /* Event card image support */
    .event-card-img {
      width: 100%;
      height: 140px;
      object-fit: cover;
      border-radius: 12px 12px 0 0;
      display: block;
    }

    /* Announcements tab placeholder */
    .tab-link-card {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 22px 28px;
      text-decoration: none;
      color: var(--text-main);
      font-weight: 600;
      font-size: 1rem;
      transition: box-shadow 0.18s, transform 0.18s;
      margin-bottom: 14px;
    }
    .tab-link-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0,0,0,0.09);
    }
  </style>
</head>
<body>
  <nav class="dash-nav">
    <div class="nav-left">
      <span class="admin-badge badge-student">Student</span>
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

  <main class="container" style="margin-top:20px;">

    <?php if ($error): ?>
      <div class="alert alert-warning"><?= htmlspecialchars(urldecode($error)) ?></div>
    <?php elseif ($msg === 'success'): ?>
      <div class="alert alert-success">You have successfully registered for this event.</div>
    <?php elseif ($msg === 'already_registered'): ?>
      <div class="alert alert-warning">You are already registered for this event.</div>
    <?php elseif ($msg === 'full'): ?>
      <div class="alert alert-warning">Sorry, this event is at full capacity.</div>
    <?php elseif ($msg === 'cancelled'): ?>
      <div class="alert alert-success">Your registration has been cancelled.</div>
    <?php endif; ?>

    <!-- Tab Bar -->
    <div class="dash-tabs" role="tablist">
      <button class="dash-tab-btn active" role="tab" aria-selected="true"
              onclick="switchTab('events', this)">Events</button>
      <button class="dash-tab-btn" role="tab" aria-selected="false"
              onclick="switchTab('clubs', this)">My Clubs</button>
      <button class="dash-tab-btn" role="tab" aria-selected="false"
              onclick="switchTab('announcements', this)">Announcements</button>
    </div>

    <!-- Tab 1: Events -->
    <div id="tab-events" class="dash-tab-panel active">

      <!-- Quick Actions (3 cards) -->
      <h2 class="section-label">Quick Actions</h2>
      <div class="actions-grid-3">
        <a href="browse_clubs.php" class="action-card-3 primary-card-3">
          <div class="card-icon-lg"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg></div>
          <div>
            <h3>Browse Clubs</h3>
            <p>Request membership in university clubs.</p>
          </div>
        </a>
        <a href="my_events.php" class="action-card-3 secondary-card-3">
          <div class="card-icon-lg"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></div>
          <div>
            <h3>My Schedule</h3>
            <p>View your upcoming event timeline.</p>
          </div>
        </a>
        <a href="announcements.php" class="action-card-3 tertiary-card-3">
          <div class="card-icon-lg"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg></div>
          <div>
            <h3>Announcements</h3>
            <p>Read the latest club announcements.</p>
          </div>
        </a>
      </div>

      <!-- Upcoming Events -->
      <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:6px;">
        <div>
          <h1 class="dash-title">Upcoming Events</h1>
          <p class="dash-subtitle">Discover workshops, seminars, and club activities happening at Alfaisal.</p>
        </div>
        <?php if (count($events) > 0): ?>
          <span style="font-size:13px; color:var(--text-muted);" id="event-count-label"><?= count($events) ?> event<?= count($events) !== 1 ? 's' : '' ?></span>
        <?php endif; ?>
      </div>

      <?php if (count($events) > 0): ?>
      <div class="event-search-wrap">
        <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="8.5" cy="8.5" r="5.5"/><line x1="13.5" y1="13.5" x2="18" y2="18"/>
        </svg>
        <input type="text" id="student-event-search" placeholder="Search events by title or location..." oninput="filterStudentEvents(this.value)" autocomplete="off">
      </div>
      <?php endif; ?>

      <div class="events-grid" id="student-events-grid">
        <?php if (count($events) > 0): ?>
          <?php foreach ($events as $event): ?>
          <div class="event-card" data-search="<?= htmlspecialchars(strtolower($event['title'] . ' ' . $event['location'] . ' ' . $event['organizer_name'])) ?>">
            <?php if (!empty($event['media_path'])): ?>
              <img src="<?= htmlspecialchars($event['media_path']) ?>"
                   alt="<?= htmlspecialchars($event['title']) ?>"
                   class="event-card-img">
            <?php endif; ?>
            <div class="event-header">
              <span class="event-date">
                <?= date('M d, Y', strtotime($event['event_date'])) ?> &bull; <?= date('g:i A', strtotime($event['event_date'])) ?>
              </span>
            </div>
            <div class="event-body">
              <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
              <div class="event-meta">
                <p><?= htmlspecialchars($event['location']) ?></p>
                <p><?= htmlspecialchars($event['organizer_name']) ?></p>
                <p>Capacity remaining: <?= (int)$event['capacity'] ?></p>
                <?php if ($event['visibility'] === 'members_only'): ?>
                  <p><span class="badge badge-pending">Members Only</span></p>
                <?php endif; ?>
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
              <?php elseif ($event['capacity'] <= 0): ?>
                <button class="btn-join btn-disabled" disabled>Full</button>
              <?php else: ?>
                <form method="POST" action="../shared/register.php" class="register-form">
                  <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                  <button type="submit" class="btn-join js-register-btn">Register Now</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="empty-state">
            <h3>No Upcoming Events</h3>
            <p>Join a club to see exclusive activities, or check back soon!</p>
          </div>
        <?php endif; ?>
      </div><!-- /.events-grid -->

      <div class="event-no-results" id="student-no-results">
        <strong>No events found</strong>
        Try a different search term.
      </div>

      <!-- Past Events Section -->
      <?php if (count($past_events) > 0): ?>
        <h2 class="section-label" style="margin-top:36px;">Past Events</h2>
        <p class="dash-subtitle" style="margin-bottom:16px;">Events you attended — share your feedback!</p>
        <div class="past-events-list">
          <?php foreach ($past_events as $pe): ?>
          <div class="past-event-row">
            <div class="past-event-info">
              <h4><?= htmlspecialchars($pe['title']) ?></h4>
              <p>
                <?= date('M d, Y', strtotime($pe['event_date'])) ?>
                &bull; <?= htmlspecialchars($pe['location']) ?>
                &bull; <?= htmlspecialchars($pe['organizer_name']) ?>
              </p>
            </div>
            <?php if (in_array($pe['id'], $already_feedback)): ?>
              <a href="event_feedback.php?event_id=<?= $pe['id'] ?>" class="btn-feedback-done">
                Feedback Submitted
              </a>
            <?php else: ?>
              <a href="event_feedback.php?event_id=<?= $pe['id'] ?>" class="btn-feedback">
                Leave Feedback
              </a>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div><!-- end tab-events -->

    <!-- Tab 2: My Clubs -->
    <div id="tab-clubs" class="dash-tab-panel">
      <h1 class="dash-title">My Clubs</h1>
      <p class="dash-subtitle">Browse and join university clubs, or manage your existing memberships.</p>
      <div style="margin-top:24px;">
        <a href="browse_clubs.php" class="tab-link-card">
          <span>Browse &amp; Join Clubs</span>
          <span style="font-size:1.2rem; color:var(--text-muted);">&#8250;</span>
        </a>
        <a href="my_events.php" class="tab-link-card">
          <span>My Event Schedule</span>
          <span style="font-size:1.2rem; color:var(--text-muted);">&#8250;</span>
        </a>
      </div>
    </div>

    <!-- Tab 3: Announcements -->
    <div id="tab-announcements" class="dash-tab-panel">
      <h1 class="dash-title">Announcements</h1>
      <p class="dash-subtitle">Stay up to date with the latest club news and announcements.</p>
      <div style="margin-top:24px;">
        <a href="announcements.php" class="tab-link-card">
          <span>View All Announcements</span>
          <span style="font-size:1.2rem; color:var(--text-muted);">&#8250;</span>
        </a>
      </div>
    </div>

  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
  <script src="../assets/js/main.js?v=6"></script>
  <script>
    function filterStudentEvents(term) {
      var q       = term.toLowerCase().trim();
      var cards   = document.querySelectorAll('#student-events-grid .event-card');
      var visible = 0;
      cards.forEach(function(card) {
        var hay  = card.getAttribute('data-search') || '';
        var show = q === '' || hay.indexOf(q) !== -1;
        card.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      var noRes = document.getElementById('student-no-results');
      var label = document.getElementById('event-count-label');
      if (noRes) noRes.style.display = (visible === 0 && q !== '') ? 'block' : 'none';
      if (label) label.textContent = visible + ' event' + (visible !== 1 ? 's' : '');
    }

    function switchTab(tabName, btn) {
      // Hide all panels
      document.querySelectorAll('.dash-tab-panel').forEach(function(p) {
        p.classList.remove('active');
      });
      // Deactivate all tab buttons
      document.querySelectorAll('.dash-tab-btn').forEach(function(b) {
        b.classList.remove('active');
        b.setAttribute('aria-selected', 'false');
      });
      // Show selected panel
      document.getElementById('tab-' + tabName).classList.add('active');
      // Activate button
      btn.classList.add('active');
      btn.setAttribute('aria-selected', 'true');
    }

    // Activate tab from URL hash on page load
    (function() {
      var hash = window.location.hash;
      if (hash === '#clubs') {
        switchTab('clubs', document.querySelectorAll('.dash-tab-btn')[1]);
      } else if (hash === '#announcements') {
        switchTab('announcements', document.querySelectorAll('.dash-tab-btn')[2]);
      }
    })();
  </script>
</body>
</html>
