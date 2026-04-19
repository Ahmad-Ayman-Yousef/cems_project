<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('student');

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
$ann_stmt->execute([$student_id]);
$all_announcements = $ann_stmt->fetchAll();

// Group announcements by club name
$by_club = [];
foreach ($all_announcements as $ann) {
    $by_club[$ann['club_name']][] = $ann;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Club Announcements | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav">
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
        Welcome, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container feedback-container">
    <h1 class="dash-title page-title">Club Announcements</h1>
    <p class="dash-subtitle">Updates and news from your clubs.</p>

    <?php if (count($all_announcements) === 0): ?>
      <div class="empty-state">
        <h3>No announcements yet</h3>
        <p>No announcements yet. Join a club to see their updates.</p>
      </div>
    <?php else: ?>
      <?php foreach ($by_club as $club_name => $anns): ?>
        <h2 class="section-label section-top">
          Club: <?= htmlspecialchars($club_name) ?>
        </h2>
        <?php foreach ($anns as $ann): ?>
          <div class="organizer-card announcement-card">
            <div class="announcement-inner">
              <div class="announcement-header">
                <strong class="announcement-title"><?= htmlspecialchars($ann['title']) ?></strong>
                <span class="announcement-meta">
                  <?= date('M d, Y', strtotime($ann['created_at'])) ?>
                </span>
              </div>
              <p class="announcement-body"><?= htmlspecialchars($ann['body']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
