<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';

require_role(['event_organizer', 'club_admin', 'system_admin']);

if (!isset($_GET['event_id'])) {
    redirect('../index.php');
}

$event_id = (int)$_GET['event_id'];
$user_id  = (int)$_SESSION['user_id'];
$role     = $_SESSION['user_role'];

// Determine back link
if ($role === 'system_admin') {
    $back_link = '../admin/published_events.php';
} elseif ($role === 'club_admin') {
    $back_link = '../club/manage_events.php';
} else {
    $back_link = '../organizer/dashboard.php';
}

// Verify ownership (admin can view any event)
if ($role === 'system_admin') {
    $check = $pdo->prepare("SELECT title FROM events WHERE id = ?");
    $check->execute([$event_id]);
} else {
    $check = $pdo->prepare("SELECT title FROM events WHERE id = ? AND organizer_id = ?");
    $check->execute([$event_id, $user_id]);
}
$event = $check->fetch();

if (!$event) {
    http_response_code(403);
    die("Error: Access denied or event not found.");
}

$attendees = $pdo->prepare("
    SELECT users.full_name, users.email, registrations.registered_at
    FROM registrations
    JOIN users ON registrations.user_id = users.id
    WHERE registrations.event_id = ?
    ORDER BY users.full_name ASC
");
$attendees->execute([$event_id]);
$attendees = $attendees->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Attendee List | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav no-print <?= $role === 'system_admin' ? 'admin-nav' : ($role === 'club_admin' ? 'club-nav' : 'organizer-nav') ?>">
    <div class="nav-left">
      <a href="<?= $back_link ?>" class="btn-back">&larr; Back</a>
    </div>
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
    <div class="nav-right">
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout no-print">Logout</a>
    </div>
  </nav>

  <main class="container">
    <!-- Print-only institutional header -->
    <div class="print-header">
      <h1>Alfaisal University &mdash; Clubs &amp; Events Management System</h1>
      <p>Attendee Roster &mdash; <?= htmlspecialchars($event['title']) ?> &mdash; Printed <?= date('F d, Y') ?></p>
    </div>

    <div class="page-header-row">
      <div>
        <h1 class="dash-title"><?= htmlspecialchars($event['title']) ?></h1>
        <p class="dash-subtitle">Confirmed Attendee Roster &mdash; <?= count($attendees) ?> registered</p>
      </div>
      <div class="header-actions no-print">
        <button onclick="window.print()" class="btn-primary btn-sm">Print List</button>
      </div>
    </div>

    <div class="table-card">
      <?php if (count($attendees) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th class="th-num">#</th>
              <th>Student Name</th>
              <th>Email Address</th>
              <th>Registered At</th>
              <th class="print-only">Signature</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($attendees as $i => $s): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
              <td><?= htmlspecialchars($s['email']) ?></td>
              <td><?= date('M d, Y H:i', strtotime($s['registered_at'])) ?></td>
              <td class="print-only td-print-separator"></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Registrations Yet</h3>
          <p>No one has signed up for this event yet.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer no-print">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
