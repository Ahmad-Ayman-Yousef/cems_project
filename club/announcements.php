<?php
// Start the session so we can use the logged-in user's session data
session_start();

// Include the database connection file
require_once '../core/db.php';

// Include authentication and role-checking helpers
require_once '../core/auth_check.php';

// Include helper functions used across the project
require_once '../core/helpers.php';

// Restrict this page so only students can access it
require_role('student');

// Get the logged-in student's ID from the session
$student_id = (int)$_SESSION['user_id'];

// Fetch announcements from clubs the student is an approved member of
$ann_stmt = $pdo->prepare("
    SELECT announcements.*,
           IFNULL(users.club_name, users.full_name) AS club_name
    FROM announcements
    JOIN users ON announcements.club_admin_id = users.id
    JOIN club_memberships ON club_memberships.club_admin_id = users.id
        AND club_memberships.student_id = ?
        AND club_memberships.status = 'approved'
    ORDER BY announcements.created_at DESC
");

// Run the query for the current student
$ann_stmt->execute([$student_id]);

// Fetch all announcements into an array
$all_announcements = $ann_stmt->fetchAll();

// Group announcements by club name
// This allows the page to show each club's announcements under its own heading
$by_club = [];
foreach ($all_announcements as $ann) {
    $by_club[$ann['club_name']][] = $ann;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">

  <!-- Responsive meta tag for mobile devices -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Browser tab title -->
  <title>Club Announcements | CEMS</title>

  <!-- Main stylesheet -->
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <!-- Top navigation bar -->
  <nav class="dash-nav">
    <div class="nav-left">
      <!-- Back button to return to the student dashboard -->
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>

    <div class="nav-center">
      <!-- CEMS logo linked to the proper dashboard -->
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
      <span class="nav-welcome">
        <!-- Show the logged-in student's name safely -->
        Welcome, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>

        <!-- Link to edit/view profile -->
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>

      <!-- Logout button -->
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main page area -->
  <main class="container feedback-container">
    <h1 class="dash-title page-title">Club Announcements</h1>
    <p class="dash-subtitle">Updates and news from your clubs.</p>

    <?php if (count($all_announcements) === 0): ?>
      <!-- Empty state shown when there are no announcements to display -->
      <div class="empty-state">
        <h3>No announcements yet</h3>
        <p>No announcements yet. Join a club to see their updates.</p>
      </div>
    <?php else: ?>
      <!-- Loop through each club and show its announcements -->
      <?php foreach ($by_club as $club_name => $anns): ?>
        <h2 class="section-label section-top">
          Club: <?= htmlspecialchars($club_name) ?>
        </h2>

        <!-- Loop through all announcements for the current club -->
        <?php foreach ($anns as $ann): ?>
          <div class="organizer-card announcement-card">
            <div class="announcement-inner">
              <div class="announcement-header">
                <!-- Announcement title -->
                <strong class="announcement-title"><?= htmlspecialchars($ann['title']) ?></strong>

                <!-- Announcement creation date -->
                <span class="announcement-meta">
                  <?= date('M d, Y', strtotime($ann['created_at'])) ?>
                </span>
              </div>

              <!-- Announcement body text -->
              <p class="announcement-body"><?= htmlspecialchars($ann['body']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>