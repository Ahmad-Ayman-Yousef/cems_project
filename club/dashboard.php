<?php
// Start the session so we can access the logged-in user's data
session_start();

// Include the database connection
require_once '../core/db.php';

// Include authentication / role-check helpers
require_once '../core/auth_check.php';

// Allow access only to club managers
require_role('club_admin');

// Get the logged-in club manager's ID from the session
$admin_id = (int)$_SESSION['user_id'];

// Get the club display name and current approval status from the users table
$club_row = $pdo->prepare("SELECT IFNULL(club_name, full_name) AS display_name, club_status FROM users WHERE id = ?");
$club_row->execute([$admin_id]);
$club_data    = $club_row->fetch();

// If club_name is null, fall back to full_name; if nothing exists, use a default label
$display_name = $club_data['display_name'] ?? 'Club Manager';

// Store the club's approval status; default is pending if missing
$club_status  = $club_data['club_status']  ?? 'pending';

// Quick stats

// Count how many events this club manager has created
$total_events  = $pdo->prepare("SELECT COUNT(*) FROM events WHERE organizer_id = ?");
$total_events->execute([$admin_id]);
$total_events = $total_events->fetchColumn();

// Count how many approved members belong to this club
$total_members = $pdo->prepare("SELECT COUNT(*) FROM club_memberships WHERE club_admin_id = ? AND status = 'approved'");
$total_members->execute([$admin_id]);
$total_members = $total_members->fetchColumn();

// Count pending join requests for this club
$pending_members = $pdo->prepare("SELECT COUNT(*) FROM club_memberships WHERE club_admin_id = ? AND status = 'pending'");
$pending_members->execute([$admin_id]);
$pending_members = $pending_members->fetchColumn();

// Count pending events created by this club that are waiting for approval
$pending_events = $pdo->prepare("SELECT COUNT(*) FROM events WHERE organizer_id = ? AND status = 'pending'");
$pending_events->execute([$admin_id]);
$pending_events = $pending_events->fetchColumn();

// Convert the status into a simple true/false variable used in the page
$is_approved = ($club_status === 'approved');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">

  <!-- Makes the page responsive on mobile screens -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Browser tab title -->
  <title>Club Dashboard | CEMS</title>

  <!-- Main CSS file -->
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <!-- Top navigation bar -->
  <nav class="dash-nav club-nav">
    <div class="nav-left nav-left-club">
      <!-- Small label showing this is a club account -->
      <span class="admin-badge badge-club-nav">Club</span>

      <!-- Show the club name safely -->
      <span class="nav-club-name"><?= htmlspecialchars($display_name) ?></span>

      <!-- Show status badge: Active if approved, otherwise show the real status -->
      <span class="badge <?= $is_approved ? 'badge-published' : 'badge-pending' ?>"><?= $is_approved ? 'Active' : ucfirst($club_status) ?></span>
    </div>

    <div class="nav-center">
      <!-- Clickable logo that returns to the correct dashboard -->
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
        <!-- Welcome message with the club display name -->
        Welcome, <strong><?= htmlspecialchars($display_name) ?></strong>

        <!-- Profile page link -->
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>

      <!-- Logout button -->
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main dashboard content -->
  <main class="container">
    <div class="club-header-block">
      <h1 class="dash-title">Club Dashboard</h1>
      <p class="dash-subtitle">Manage your club events, members, and public profile.</p>
    </div>

    <?php if (!$is_approved): ?>
      <!-- Warning shown only when the club is not approved yet -->
      <div class="alert alert-warning alert-mt">
        Your club is <strong><?= htmlspecialchars($club_status) ?></strong>. A system administrator must approve your club before it becomes visible to students and you can create events.
      </div>
    <?php endif; ?>

    <?php if (!empty($_GET['error'])): ?>
      <!-- Show an error message if one was passed through the URL -->
      <div class="alert alert-warning"><?= htmlspecialchars(urldecode($_GET['error'])) ?></div>
    <?php endif; ?>

    <!-- Stats Row -->
    <div class="stats-row">
      <div class="stat-badge stat-badge-v">
        <span class="stat-num stat-num-primary"><?= $total_events ?></span>
        <span class="stat-label">Events Created</span>
      </div>

      <div class="stat-badge stat-badge-v">
        <span class="stat-num stat-num-organizer"><?= $total_members ?></span>
        <span class="stat-label">Active Members</span>
      </div>

      <?php if ($pending_members > 0): ?>
      <!-- Show pending member requests only if there are any -->
      <div class="stat-badge stat-badge-v border-warning">
        <span class="stat-num stat-num-warning"><?= $pending_members ?></span>
        <span class="stat-label">Pending Requests</span>
      </div>
      <?php endif; ?>

      <?php if ($pending_events > 0): ?>
      <!-- Show pending events only if there are any -->
      <div class="stat-badge stat-badge-v border-warning">
        <span class="stat-num stat-num-warning"><?= $pending_events ?></span>
        <span class="stat-label">Pending Events</span>
      </div>
      <?php endif; ?>
    </div>

    <!-- Quick action buttons -->
    <div class="stats-row" style="margin-bottom:28px;">
      <?php if ($is_approved): ?>
        <!-- Approved clubs can manage events -->
        <a href="manage_events.php" class="btn-quick">Manage Events</a>
      <?php endif; ?>

      <!-- Members page is always available -->
      <a href="members.php" class="btn-quick">Members</a>

      <!-- Announcements page -->
      <a href="announcements.php" class="btn-quick">Announcements</a>

      <?php if ($is_approved): ?>
        <!-- Approved clubs can view analytics -->
        <a href="analytics.php" class="btn-quick">Analytics</a>

        <!-- Approved clubs can browse public events -->
        <a href="../organizer/public_events.php" class="btn-quick">Browse Events</a>
      <?php endif; ?>

      <!-- Settings page -->
      <a href="settings.php" class="btn-quick">Settings</a>
    </div>

    <!-- Dashboard cards -->
    <div class="dash-cards-grid">

      <?php if ($is_approved): ?>
      <!-- Card for managing events -->
      <a href="manage_events.php" class="admin-card admin-card-link">
        <h3>Manage Events</h3>
        <p>Create, edit, and track your club's events and workshops.</p>
        <span class="card-action-link-primary">
          <?= $total_events ?> event<?= $total_events !== 1 ? 's' : '' ?> &rarr;
        </span>
      </a>
      <?php endif; ?>

      <!-- Card for members management -->
      <a href="members.php" class="admin-card admin-card-link">
        <h3>Manage Members</h3>
        <p>Approve join requests and view your full member roster.</p>
        <span class="card-action-link-accent">
          <?= $total_members ?> member<?= $total_members !== 1 ? 's' : '' ?>
          <?= $pending_members > 0 ? ' &bull; <span class="pending-badge-inline">'.$pending_members.' pending</span>' : '' ?>
          &rarr;
        </span>
      </a>

      <!-- Card for announcements -->
      <a href="announcements.php" class="admin-card admin-card-link">
        <h3>Announcements</h3>
        <p>Post updates and news to your club members.</p>
        <span class="card-action-link-success">Post an update &rarr;</span>
      </a>

      <!-- Card for club settings -->
      <a href="settings.php" class="admin-card admin-card-link">
        <h3>Club Identity</h3>
        <p>Update your club's public name, code, and details.</p>
        <span class="card-action-link-amber">Edit Settings &rarr;</span>
      </a>

    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>