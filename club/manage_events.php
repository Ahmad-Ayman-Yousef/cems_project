<?php
// Start the PHP session so we can access logged-in user information from $_SESSION
session_start();

// Include the database connection file so we can use $pdo to run SQL queries
require_once '../core/db.php';

// Include the authentication and authorization helper functions
require_once '../core/auth_check.php';

// Make sure only users with the club_admin role can open this page
require_role('club_admin');

// Get the logged-in club manager's user ID from the session and cast it to integer for safety
$club_id = (int)$_SESSION['user_id'];

// Prepare an SQL query to get all events created by this club manager
$stmt = $pdo->prepare("
    SELECT events.*,
           (SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id) AS guest_count
    FROM events
    WHERE organizer_id = ?
    ORDER BY created_at DESC
");

// Execute the prepared query and pass the club manager's ID as the organizer_id value
$stmt->execute([$club_id]);

// Fetch all matching events into an array so we can loop through them in the HTML
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">

  <!-- Page title shown in the browser tab -->
  <title>Club Events | CEMS</title>

  <!-- Link the main stylesheet for the page design -->
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <!-- Top navigation bar -->
  <nav class="dash-nav club-nav">
    <div class="nav-left">
      <!-- Back button to return to the club dashboard -->
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>

    <div class="nav-center">
      <!-- Logo in the center, linked to the correct dashboard based on the current user role -->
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

    <div class="nav-right">
      <!-- Show the logged-in user's name safely using htmlspecialchars to prevent XSS -->
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>

      <!-- Logout link ends the session and sends the user out of the system -->
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main page content -->
  <main class="container">
    <div class="page-header-row">
      <div>
        <!-- Main page heading -->
        <h1 class="dash-title page-title">Club Events</h1>

        <!-- Short description of this page -->
        <p class="dash-subtitle">View and manage all your hosted activities.</p>
      </div>

      <!-- Button to create a new event; it links to the shared create event page -->
      <a href="../organizer/create_event.php" class="btn-create-new btn-primary">+ Create New Event</a>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
      <!-- Show a success message if the URL contains ?msg=deleted -->
      <div class="alert alert-success">Event deleted successfully.</div>
    <?php endif; ?>

    <div class="event-list-container">
      <?php if (count($events) > 0): ?>
        <!-- If the club manager has events, loop through each event and display it -->
        <?php foreach ($events as $event): ?>
        <div class="organizer-card">
          <div>
            <!-- Show the event title safely -->
            <h3 class="org-event-title"><?= htmlspecialchars($event['title']) ?></h3>

            <div class="org-meta-row">
              <!-- Format and display the event date -->
              <span>Date: <?= date('M d, Y', strtotime($event['event_date'])) ?></span>

              <!-- Show the event location safely -->
              <span>Location: <?= htmlspecialchars($event['location']) ?></span>

              <?php
                // Decide which CSS badge class to use based on event status
                // published -> green/approved style
                // rejected -> rejected style
                // anything else -> pending style
                $bc = ($event['status'] === 'published') ? 'badge-published' :
                      (($event['status'] === 'rejected') ? 'badge-rejected' : 'badge-pending');
              ?>

              <!-- Show the event status badge with the first letter capitalized -->
              <span class="badge <?= $bc ?>"><?= ucfirst($event['status']) ?></span>
            </div>
          </div>

          <?php
            // Check whether the event date is in the past
            // If true, the event already happened
            $is_past = strtotime($event['event_date']) < time();
          ?>

          <div class="card-right">
            <div class="stat-box">
              <!-- Show how many users registered for this event -->
              <div class="stat-number"><?= $event['guest_count'] ?></div>
              <div class="stat-label">Guests</div>
            </div>

            <div class="stat-box">
              <!-- Calculate remaining spots:
                   capacity - guest_count
                   max(0, ...) prevents negative numbers from showing -->
              <div class="stat-number"><?= max(0, (int)$event['capacity'] - (int)$event['guest_count']) ?></div>
              <div class="stat-label">Spots Left</div>
            </div>

            <div class="event-action-row">
              <!-- Link to view the list of attendees for this event -->
              <a href="../shared/view_attendees.php?event_id=<?= $event['id'] ?>" class="btn-action-outline">Attendees</a>

              <?php if (!$is_past): ?>
                <!-- Show Edit only if the event has not happened yet -->
                <a href="../organizer/edit_event.php?id=<?= $event['id'] ?>" class="btn-action-outline">Edit</a>
              <?php endif; ?>

              <?php if ($event['status'] === 'published' && $is_past): ?>
                <!-- Show Feedback only if the event is published and already finished -->
                <a href="../shared/view_feedback.php?event_id=<?= $event['id'] ?>" class="btn-action-outline">Feedback</a>
              <?php endif; ?>

              <!-- Delete button sends the user to the delete page for this event
                   confirm(...) shows a browser popup before deleting -->
              <a href="../organizer/delete_event.php?id=<?= $event['id'] ?>"
                 class="btn-action-outline btn-delete-ann"
                 onclick="return confirm('Delete this event? This cannot be undone.');">Delete</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <!-- If no events exist for this club manager, show an empty state message -->
        <div class="empty-state">
          <h3>No Events Yet</h3>
          <p>Click the button above to create your first club event!</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- Footer section shown at the bottom of the page -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>