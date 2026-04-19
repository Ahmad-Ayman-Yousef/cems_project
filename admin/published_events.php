<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('system_admin');

// Fetch all published events with organizer info and registration count
$events = $pdo->query("
    SELECT events.*,
           IFNULL(users.club_name, users.full_name) AS organizer_name,
           users.role AS organizer_role,
           (SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id) AS reg_count
    FROM events
    JOIN users ON events.organizer_id = users.id
    WHERE events.status = 'published'
    ORDER BY events.event_date DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Published Events | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav admin-nav">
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
    <h1 class="dash-title" style="margin-top:30px;">Published Events</h1>
    <p class="dash-subtitle">All live events currently visible to students across the platform.</p>

    <div class="table-card">
      <?php if (count($events) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Organizer</th>
              <th>Date</th>
              <th>Location</th>
              <th>Capacity</th>
              <th>Registrations</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($events as $event): ?>
            <tr>
              <td><strong><?= htmlspecialchars($event['title']) ?></strong></td>
              <td>
                <?= htmlspecialchars($event['organizer_name']) ?>
                <?php if ($event['organizer_role'] === 'club_admin'): ?>
                  <span class="badge badge-published" style="margin-left:6px; font-size:11px;">Club</span>
                <?php elseif ($event['organizer_role'] === 'event_organizer'): ?>
                  <span class="badge badge-pending" style="margin-left:6px; font-size:11px;">Organizer</span>
                <?php else: ?>
                  <span class="badge" style="margin-left:6px; font-size:11px;"><?= htmlspecialchars(ucfirst($event['organizer_role'])) ?></span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars(date('M d, Y', strtotime($event['event_date']))) ?></td>
              <td><?= htmlspecialchars($event['location'] ?? '—') ?></td>
              <td>
                <?php
                  // capacity column is decremented on each RSVP, so original = remaining + registered
                  $reg      = (int)$event['reg_count'];
                  $rem      = $event['capacity'] !== null ? (int)$event['capacity'] : null;
                  $orig_cap = $rem !== null ? ($reg + $rem) : null;
                  echo $orig_cap !== null ? $orig_cap : '&infin;';
                ?>
              </td>
              <td>
                <?php
                  $color = ($rem !== null && $rem === 0) ? 'color:#dc2626; font-weight:600;' : '';
                ?>
                <span style="<?= $color ?>"><?= $reg ?><?= $orig_cap !== null ? ' / ' . $orig_cap : '' ?></span>
              </td>
              <td class="action-buttons">
                <a href="../shared/view_attendees.php?event_id=<?= (int)$event['id'] ?>" class="btn-action btn-approve" style="text-decoration:none; white-space:nowrap;">Attendees</a>
                <?php if (strtotime($event['event_date']) < time()): ?>
                  <a href="../shared/view_feedback.php?event_id=<?= (int)$event['id'] ?>" class="btn-action-outline btn-sm" style="text-decoration:none; white-space:nowrap;">Feedback</a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Published Events</h3>
          <p>There are no live events visible to students at the moment.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
