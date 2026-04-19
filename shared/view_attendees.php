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
  <style>
    /* ── Print styles ── */
    .print-header { display: none; }

    @media print {
      /* Hide all navigation/footer elements */
      .no-print,
      .dash-nav,
      .admin-nav,
      .club-nav,
      .organizer-nav,
      .footer,
      .btn-back,
      .btn-logout,
      .btn-primary,
      .btn-sm,
      .header-actions {
        display: none !important;
      }

      /* Reset layout for print */
      body {
        background: #fff !important;
        font-size: 12pt;
        color: #000;
      }

      .container {
        max-width: 100% !important;
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
      }

      /* Show print-only header */
      .print-header {
        display: block !important;
        text-align: center;
        margin-bottom: 18pt;
        padding-bottom: 10pt;
        border-bottom: 2px solid #000;
      }
      .print-header h1 {
        font-size: 16pt;
        font-weight: 700;
        margin: 0 0 4pt;
        color: #000;
      }
      .print-header p {
        font-size: 10pt;
        color: #444;
        margin: 2pt 0 0;
      }

      /* Make table full-width with proper borders */
      .table-card {
        border: none !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        overflow: visible !important;
        margin: 0 !important;
        width: 100% !important;
      }

      .data-table {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: 10pt;
      }

      .data-table th {
        background: #f0f0f0 !important;
        color: #000 !important;
        border: 1px solid #888 !important;
        padding: 6pt 8pt !important;
        font-size: 9pt;
        text-transform: uppercase;
        letter-spacing: 0.4px;
      }

      .data-table td {
        border: 1px solid #ccc !important;
        padding: 6pt 8pt !important;
        color: #000 !important;
        background: #fff !important;
      }

      .data-table tbody tr:nth-child(even) td {
        background: #f8f8f8 !important;
      }

      .data-table tbody tr:hover { background: none !important; }

      /* Show print-only signature column */
      .print-only { display: table-cell !important; }

      /* Page setup */
      @page {
        size: A4 landscape;
        margin: 15mm 15mm 15mm 15mm;
      }

      /* Avoid page breaks inside rows */
      .data-table tbody tr { page-break-inside: avoid; }

      /* Page header repeated on each printed page */
      .page-header-row {
        margin-top: 0 !important;
        margin-bottom: 8pt !important;
      }
      .page-header-row .dash-title {
        font-size: 13pt;
        color: #000;
      }
      .page-header-row .dash-subtitle {
        font-size: 10pt;
        color: #444;
      }
    }
  </style>
</head>
<body>
  <nav class="dash-nav no-print <?= $role === 'system_admin' ? 'admin-nav' : ($role === 'club_admin' ? 'club-nav' : 'organizer-nav') ?>">
    <div class="nav-left">
      <a href="<?= $back_link ?>" class="btn-back">&larr; Back</a>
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
              <th style="width:50px;">#</th>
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
              <td class="print-only" style="border-bottom:1px solid #ddd;"></td>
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
