<?php
// Start the session so the page can access the logged-in admin's details.
session_start();

// initialize the database connection and role-based access control functions
// required for this admin dashboard page
require_once '../core/db.php';
require_once '../core/auth_check.php';


// Other user roles must not have access to this page
require_role('system_admin');

// Prepare a empty array to help in soring resluts of quires 

$stats = [];

// Query to display the total number of users 
$stats['users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Query to display the total number of events 
$stats['events'] = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();

// Query to count how many pending events 
$stats['pending_events'] = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn();

// Query to count how many club manager accounts are still awaiting approval
$stats['pending_clubs'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'club_admin' AND club_status = 'pending'")->fetchColumn();

// Query to count the total number of club manager accounts 
$stats['clubs'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'club_admin'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Basic page metadata and stylesheet -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System Admin | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>

  <!-- Top navigation bar for the system admini dashboard -->
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <span class="admin-badge badge-admin-nav">System Admin</span>
    </div>

    <!-- Center CEMS that links back to the main dashboard -->
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
        <img src="../assets/images/cems-logo.png" alt="CEMS" class="nav-logo" style="height:32px;width:auto;">
      </a>
    </div>

    <!-- Right-side navigation area -->
    <div class="nav-right">
      <span class="nav-welcome">
        Welcome, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main dashboard content -->
  <main class="container">

    <!-- Page title and short description -->
    <h1 class="dash-title page-title">System Control Panel</h1>
    <p class="dash-subtitle">Manage users, review events and clubs, and monitor platform activity.</p>

    <!-- Summary statistic cards that give the admin a quick overview of the platform -->
    <div class="stats-row">
      <div class="stat-badge stat-badge-v">
        <span class="stat-num stat-num-primary"><?= $stats['users'] ?></span>
        <span class="stat-label">Total Users</span>
      </div>
      <div class="stat-badge stat-badge-v">
        <span class="stat-num stat-num-main"><?= $stats['events'] ?></span>
        <span class="stat-label">Total Events</span>
      </div>
      <div class="stat-badge stat-badge-v border-warning">
        <span class="stat-num stat-num-warning"><?= $stats['pending_events'] ?></span>
        <span class="stat-label">Pending Events</span>
      </div>
      <div class="stat-badge stat-badge-v border-accent">
        <span class="stat-num stat-num-accent"><?= $stats['pending_clubs'] ?></span>
        <span class="stat-label">Pending Clubs</span>
      </div>
      <div class="stat-badge stat-badge-v">
        <span class="stat-num stat-num-main"><?= $stats['clubs'] ?></span>
        <span class="stat-label">Total Clubs</span>
      </div>
    </div>

    <!-- Main admin navigation cards linking to the different management pages -->
    <div class="admin-grid">
      <a href="manage_users.php" class="admin-card admin-card-link">
        <div class="card-icon-box users-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
        </div>
        <h3>Manage Users</h3>
        <p>View, add, or remove student and staff accounts. Update roles as needed.</p>
        <span class="card-link">Go to Users &rarr;</span>
      </a>

      <a href="approve_events.php" class="admin-card admin-card-link">
        <div class="card-icon-box approval-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
        </div>
        <h3>Event Approvals</h3>
        <p>Review pending events from clubs and organizers before they go live.</p>
        <span class="card-link">Review Events &rarr;</span>
      </a>

      <a href="approve_clubs.php" class="admin-card admin-card-link">
        <div class="card-icon-box icon-box-purple">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z"/></svg>
        </div>
        <h3>Club Approvals</h3>
        <p>Review and approve new club registrations before they become visible to students.</p>
        <span class="card-link">Review Clubs &rarr;</span>
      </a>

      <a href="logs.php" class="admin-card admin-card-link">
        <div class="card-icon-box logs-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
        </div>
        <h3>System Logs</h3>
        <p>Monitor login activity, event actions, and security events across the platform.</p>
        <span class="card-link">View Logs &rarr;</span>
      </a>

      <a href="published_events.php" class="admin-card admin-card-link">
        <div class="card-icon-box icon-box-green">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"/></svg>
        </div>
        <h3>Published Events</h3>
        <p>Browse all live events currently visible to students.</p>
        <span class="card-link">View Events &rarr;</span>
      </a>
    </div>
  </main>

  <!-- Footer section -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>