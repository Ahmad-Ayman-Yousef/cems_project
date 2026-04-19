<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';

require_role('event_organizer');

$organizer_id = (int)$_SESSION['user_id'];

// Per-event stats
$events = $pdo->prepare("
    SELECT
        events.id,
        events.title,
        events.event_date,
        events.status,
        events.capacity AS spots_left,
        COUNT(registrations.id) AS registered,
        -- original_capacity: remaining spots + currently registered + any cancellations
        -- Since capacity is decremented on RSVP and incremented on cancel, current_capacity + registered = original
        (events.capacity + COUNT(registrations.id)) AS original_capacity
    FROM events
    LEFT JOIN registrations ON events.id = registrations.event_id
    WHERE events.organizer_id = ?
    GROUP BY events.id
    ORDER BY events.event_date DESC
");
$events->execute([$organizer_id]);
$events = $events->fetchAll();

$total_registrations = array_sum(array_column($events, 'registered'));
$total_events        = count($events);
$published_events    = count(array_filter($events, fn($e) => $e['status'] === 'published'));
$pending_events      = count(array_filter($events, fn($e) => $e['status'] === 'pending'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Analytics | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav organizer-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
  <img src="../assets/images/cems-logo.png" alt="CEMS" class="nav-logo" style="height:32px;width:auto;">
</a>
    </div>
    <div class="nav-right">
      <span class="nav-welcome">
        <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container">
    <h1 class="dash-title page-title">Event Analytics</h1>
    <p class="dash-subtitle">Performance overview across all your events.</p>

    <!-- Summary Cards -->
    <div class="analytics-stats-grid">
      <div class="analytics-stat-card">
        <div class="analytics-stat-num color-primary"><?= $total_events ?></div>
        <div class="analytics-stat-label">Total Events</div>
      </div>
      <div class="analytics-stat-card">
        <div class="analytics-stat-num color-published"><?= $published_events ?></div>
        <div class="analytics-stat-label">Published</div>
      </div>
      <div class="analytics-stat-card">
        <div class="analytics-stat-num color-pending"><?= $pending_events ?></div>
        <div class="analytics-stat-label">Pending</div>
      </div>
      <div class="analytics-stat-card">
        <div class="analytics-stat-num color-accent"><?= $total_registrations ?></div>
        <div class="analytics-stat-label">Total Registrations</div>
      </div>
    </div>

    <!-- Per-Event Table -->
    <h2 class="section-label section-top">Per-Event Breakdown</h2>
    <div class="table-card table-card-bottom-lg">
      <?php if (count($events) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Event</th>
              <th>Date</th>
              <th>Status</th>
              <th>Registered</th>
              <th>Capacity</th>
              <th>Fill Rate</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($events as $e):
              $orig = (int)$e['original_capacity'];
              $reg  = (int)$e['registered'];
              $fill = $orig > 0 ? round(($reg / $orig) * 100) : 0;
              $bar_color = $fill >= 80 ? '#ef4444' : ($fill >= 50 ? '#f97316' : '#16a34a');
            ?>
            <tr>
              <td><strong><?= htmlspecialchars($e['title']) ?></strong></td>
              <td class="td-date"><?= date('M d, Y', strtotime($e['event_date'])) ?></td>
              <td>
                <?php $bc = match($e['status']) {
                    'published' => 'badge-published',
                    'rejected'  => 'badge-rejected',
                    default     => 'badge-pending',
                }; ?>
                <span class="badge <?= $bc ?>"><?= ucfirst($e['status']) ?></span>
              </td>
              <td><strong><?= $reg ?></strong></td>
              <td><?= $orig ?></td>
              <td class="fill-rate-cell">
                <div class="fill-rate-bar-wrap">
                  <div class="fill-rate-bar-bg">
                    <div class="fill-rate-bar-fill" style="width:<?= $fill ?>%; background:<?= $bar_color ?>;"></div>
                  </div>
                  <span class="fill-rate-pct" style="color:<?= $bar_color ?>;"><?= $fill ?>%</span>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Events Yet</h3>
          <p>Create an event from your dashboard to start tracking analytics.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
