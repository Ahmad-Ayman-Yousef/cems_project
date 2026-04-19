<?php
// Here we Start the session so we can access logged-in user data stored in $_SESSION
session_start();

// database connection file so we can use $pdo
require_once '../core/db.php';

// authentication and role-check helper functions
require_once '../core/auth_check.php';

// Only allowing club_admin role to open this page
require_role('club_admin');

// Getting the logged-in club manager's ID
$club_id = (int)$_SESSION['user_id'];

// Per-event stats
// Preparing an SQL query to get all events created by this club manager
$events = $pdo->prepare("
    SELECT
        events.id,
        events.title,
        events.event_date,
        events.status,
        events.capacity AS spots_left,
        COUNT(registrations.id) AS registered,
        -- original_capacity: remaining spots + currently registered = original (cancellations already restore capacity)
        (events.capacity + COUNT(registrations.id)) AS original_capacity
    FROM events
    LEFT JOIN registrations ON events.id = registrations.event_id
    WHERE events.organizer_id = ?
    GROUP BY events.id
    ORDER BY events.event_date DESC
");

// Executing the query using the current club manager ID
$events->execute([$club_id]);

// Fetching all matching event rows into an array
$events = $events->fetchAll();

// Calculate total registrations of all club events
$total_registrations = array_sum(array_column($events, 'registered'));

// Counting how many total events this club has
$total_events        = count($events);

// Counting how many of those events are published
$published_events    = count(array_filter($events, fn($e) => $e['status'] === 'published'));

// approved memberships over time
// Make the query count how many students were approved into the club per month
$growth = $pdo->prepare("
    SELECT DATE_FORMAT(approved_at, '%Y-%m') AS month, COUNT(*) AS new_members
    FROM club_memberships
    WHERE club_admin_id = ?
      AND status = 'approved'
      AND approved_at IS NOT NULL
      AND approved_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
");

// excute the growth query
$growth->execute([$club_id]);

// Fetching membership growth rows
$growth_data = $growth->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">

  <!-- Make the page on mobile -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Browser title -->
  <title>Club Analytics | CEMS</title>

  <!-- Main stylesheet -->
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <!-- Top navigation bar -->
  <nav class="dash-nav club-nav">
    <div class="nav-left">
      <!-- Back button to return to the dashboard -->
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>

    <div class="nav-center">
      <!-- Logo linked to the dashboard for the current role -->
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
  <img src="../assets/images/cems-logo.png" alt="CEMS" class="nav-logo" style="height:32px;width:auto;">
</a>
    </div>

    <div class="nav-right">
      <!-- Shows logged-in user name  -->
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>

      <!-- Logout btn -->
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Content of the main page -->
  <main class="container">
    <!-- Title+subtitle of the page -->
    <h1 class="dash-title page-title">Event Analytics</h1>
    <p class="dash-subtitle">Track your club's event performance and membership growth.</p>

    <!-- Summary cards -->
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
        <div class="analytics-stat-num color-accent"><?= $total_registrations ?></div>
        <div class="analytics-stat-label">Total Registrations</div>
      </div>
    </div>

    <!-- table of analytics for each table -->
    <h2 class="section-label section-top">Per-Event Breakdown</h2>
    <div class="table-card table-card-bottom">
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
              // Convert all values to integers
              $orig = (int)$e['original_capacity'];
              $reg  = (int)$e['registered'];

              // Calculate rate percentage+prevent division by zero
              $fill = $orig > 0 ? round(($reg / $orig) * 100) : 0;

              // color based on rate:
              // red=high fill, orange=medium, green=low
              $bar_color = $fill >= 80 ? '#ef4444' : ($fill >= 50 ? '#f97316' : '#16a34a');
            ?>
            <tr>
              <!-- title of the event -->
              <td><strong><?= htmlspecialchars($e['title']) ?></strong></td>

              <!-- date of the event -->
              <td class="td-date"><?= date('M d, Y', strtotime($e['event_date'])) ?></td>

              <td>
                <?php
                  //badge style based on event status
                  $bc = ($e['status']==='published')?'badge-published':(($e['status']==='rejected')?'badge-rejected':'badge-pending');
                ?>
                <span class="badge <?= $bc ?>"><?= ucfirst($e['status']) ?></span>
              </td>

              <!--registered students number -->
              <td><strong><?= $reg ?></strong></td>

              <!--events capacity -->
              <td><?= $orig ?></td>

              <!-- Visual fill-rate progress bar -->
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
        <!-- Empty state is shown if the club has no events yet -->
        <div class="empty-state">
          <h3>No Events Yet</h3>
          <p>Create an event from your dashboard to start tracking analytics.</p>
        </div>
      <?php endif; ?>
    </div>

    <?php if (count($growth_data) > 0): ?>
    <!-- Membership growth chart shown only if there is growth -->
    <h2 class="section-label">Membership Growth (Last 6 Months)</h2>
    <div class="growth-chart">
      <?php
        // Find the maximum monthly value
        $max_val = max(array_column($growth_data, 'new_members')) ?: 1;
      ?>

      <div class="growth-chart-bars">
        <?php foreach ($growth_data as $gd):
          // Convert each monthly value into a bar height
          $bar_height = round(($gd['new_members'] / $max_val) * 100);

          // Convert YYYY-MM into readable format :"Apr 2026"
          $month_label = date('M Y', strtotime($gd['month'] . '-01'));
        ?>
        <div class="growth-bar-col">
          <!-- Number above the bar -->
          <span class="growth-bar-value"><?= $gd['new_members'] ?></span>

          <!-- Bar -->
          <div class="growth-bar-fill" style="
                      height:<?= $bar_height ?>px; min-height:4px; opacity:0.85;"></div>

          <!-- Month label -->
          <span class="growth-bar-month"><?= $month_label ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>