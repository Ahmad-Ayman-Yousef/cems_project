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
</head>
<body>
  <nav class="dash-nav">
    <div class="nav-left">
      <span class="admin-badge badge-student">Student</span>
    </div>
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
  <img src="../assets/images/cems-logo.png" alt="CEMS" class="nav-logo" style="height:32px;width:auto;">
</a>
    </div>
    <div class="nav-right">
      <span class="nav-welcome">
        Welcome, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container main-top-sm">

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
          <div class="card-icon-lg">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
          </div>
          <div>
            <h3>Browse Clubs</h3>
            <p>Request membership in university clubs.</p>
          </div>
        </a>
        <a href="my_events.php" class="action-card-3 secondary-card-3">
          <div class="card-icon-lg">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
          </div>
          <div>
            <h3>My Schedule</h3>
            <p>View your upcoming event timeline.</p>
          </div>
        </a>
        <a href="announcements.php" class="action-card-3 tertiary-card-3">
          <div class="card-icon-lg">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
          </div>
          <div>
            <h3>Announcements</h3>
            <p>Read the latest club announcements.</p>
          </div>
        </a>
      </div>

      <!-- Upcoming Events -->
      <div class="event-header-row">
        <div>
          <h1 class="dash-title">Upcoming Events</h1>
          <p class="dash-subtitle">Discover workshops, seminars, and club activities happening at Alfaisal.</p>
        </div>
        <?php if (count($events) > 0): ?>
          <span class="event-count-label" id="event-count-label"><?= count($events) ?> event<?= count($events) !== 1 ? 's' : '' ?></span>
        <?php endif; ?>
      </div>

      <?php if (count($events) > 0): ?>
      <div class="event-search-wrap">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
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
        <h2 class="section-label past-events-header">Past Events</h2>
        <p class="dash-subtitle past-events-subtitle">Events you attended — share your feedback!</p>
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
      <div class="tab-links-wrap">
        <a href="browse_clubs.php" class="tab-link-card">
          <span>Browse &amp; Join Clubs</span>
          <span class="tab-link-arrow">&#8250;</span>
        </a>
        <a href="my_events.php" class="tab-link-card">
          <span>My Event Schedule</span>
          <span class="tab-link-arrow">&#8250;</span>
        </a>
      </div>
    </div>

    <!-- Tab 3: Announcements -->
    <div id="tab-announcements" class="dash-tab-panel">
      <h1 class="dash-title">Announcements</h1>
      <p class="dash-subtitle">Stay up to date with the latest club news and announcements.</p>
      <div class="tab-links-wrap">
        <a href="announcements.php" class="tab-link-card">
          <span>View All Announcements</span>
          <span class="tab-link-arrow">&#8250;</span>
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
