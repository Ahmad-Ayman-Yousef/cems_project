<?php
// Start the session so the page can access the logged-in administrator data.
session_start();

// initialize the database connection and load shared helper functions
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

// Ensure only admin can access 
require_role('system_admin');

// Query to get all published events details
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
  <!-- Basic page metadata and shared stylesheet -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Published Events | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>

  <!-- Top navigation bar with dashboard link, logo, and logout controls -->
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>

    <!-- Center CEMS logo that goes back to the main dashboard -->
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
  <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect width="32" height="32" rx="8" fill="#6366f1"/>
    <path d="M20 10C20 10 17 8 14 8C10.686 8 8 10.686 8 14C8 17.314 10.686 20 14 20C17 20 19 18.5 20 17" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
    <circle cx="22" cy="14" r="2.5" fill="white"/>
    <path d="M13 24H19" stroke="white" stroke-width="2" stroke-linecap="round"/>
    <path d="M16 20V24" stroke="white" stroke-width="2" stroke-linecap="round"/>
  </svg>
  <span class="nav-logo-text">CEMS</span>
</a>
    </div>

    <!-- Logged-in admin name and logout button -->
    <div class="nav-right">
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main page content -->
  <main class="container">

    <!-- Page title and description -->
    <h1 class="dash-title page-title">Published Events</h1>
    <p class="dash-subtitle">All live events currently visible to students across the platform.</p>

    <!-- Main content card that shows either the events table or an empty-state message -->
    <div class="table-card">

      <?php if (count($events) > 0): ?>
        <!-- Events table shown when published events exist -->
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

            <!-- Print one row for each published event -->
            <?php foreach ($events as $event): ?>
            <tr>

              <!-- Event title -->
              <td><strong><?= htmlspecialchars($event['title']) ?></strong></td>

              <!-- Organizer name and role badge -->
              <td>
                <?= htmlspecialchars($event['organizer_name']) ?>

                <?php if ($event['organizer_role'] === 'club_admin'): ?>
                  <span class="badge badge-published badge-role">Club</span>

                <?php elseif ($event['organizer_role'] === 'event_organizer'): ?>
                  <span class="badge badge-pending badge-role">Organizer</span>

                <?php else: ?>
                  <span class="badge badge-role"><?= htmlspecialchars(ucfirst($event['organizer_role'])) ?></span>
                <?php endif; ?>
              </td>

              <!-- Event date -->
              <td><?= htmlspecialchars(date('M d, Y', strtotime($event['event_date']))) ?></td>

              <!-- Event location -->
              <td><?= htmlspecialchars($event['location'] ?? '—') ?></td>

              <!-- Capacity calculation -->
              <td>
                <?php
                  // The capacity column stores remaining seats after registrations.
                  // Reconstruct the original capacity by adding remaining seats
                  // and the number of registered users.
                  $reg      = (int)$event['reg_count'];
                  $rem      = $event['capacity'] !== null ? (int)$event['capacity'] : null;
                  $orig_cap = $rem !== null ? ($reg + $rem) : null;

                  echo $orig_cap !== null ? $orig_cap : '&infin;';
                ?>
              </td>

              <!-- Registration count -->
              <td>
                <?php
                  // Highlight the registration count if the event is full.
                  $color = ($rem !== null && $rem === 0) ? 'color:#dc2626; font-weight:600;' : '';
                ?>
                <span class="<?= $color ? 'reg-full' : '' ?>">
                  <?= $reg ?><?= $orig_cap !== null ? ' / ' . $orig_cap : '' ?>
                </span>
              </td>

              <!-- Action buttons -->
              <td class="action-buttons">

                <!-- View attendee list for this event -->
                <a href="../shared/view_attendees.php?event_id=<?= (int)$event['id'] ?>"
                   class="btn-action btn-approve btn-action-nowrap">
                   Attendees
                </a>

                <!-- Feedback button only after the event date has passed -->
                <?php if (strtotime($event['event_date']) < time()): ?>
                  <a href="../shared/view_feedback.php?event_id=<?= (int)$event['id'] ?>"
                     class="btn-action-outline btn-sm btn-action-nowrap">
                     Feedback
                  </a>
                <?php endif; ?>

              </td>
            </tr>
            <?php endforeach; ?>

          </tbody>
        </table>

      <?php else: ?>
        <!-- Empty state shown when there are no published events -->
        <div class="empty-state">
          <h3>No Published Events</h3>
          <p>There are no live events visible to students at the moment.</p>
        </div>
      <?php endif; ?>

    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>