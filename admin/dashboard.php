<?php
// Start the session so the page can access the logged-in admin's details.
session_start();

// initialize the database connection and role-based access control functions
<<<<<<< HEAD
// required for this admini dashboard page.
require_once '../core/db.php';
require_once '../core/auth_check.php';

// Restrict this page to the system admin only by checking the user's role with the require_role function.
// Other user roles must not have access to this page.
require_role('system_admin');

// Prepare a empty summary statistics array that will be used to display
// high-level platform information on the admin dashboard cards like user counts, event counts, etc.
$stats = [];

// Count the total number of accounts currently in the system.
$stats['users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Count the total number of events stored in the system.
$stats['events'] = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();

// Count how many submitted events are still pending for a review.
$stats['pending_events'] = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn();

// Count how many club manager accounts are still awaiting approval.
$stats['pending_clubs'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'club_admin' AND club_status = 'pending'")->fetchColumn();

// Count the total number of club manager accounts in the system.
=======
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
>>>>>>> parent of 7ec560d (Refactor: deduplicate & comment style.css, add logo image, update login panel background)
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
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <h3>Manage Users</h3>
        <p>View, add, or remove student and staff accounts. Update roles as needed.</p>
        <span class="card-link">Go to Users &rarr;</span>
      </a>

      <a href="approve_events.php" class="admin-card admin-card-link">
        <div class="card-icon-box approval-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
        </div>
        <h3>Event Approvals</h3>
        <p>Review pending events from clubs and organizers before they go live.</p>
        <span class="card-link">Review Events &rarr;</span>
      </a>

      <a href="approve_clubs.php" class="admin-card admin-card-link">
        <div class="card-icon-box icon-box-purple">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
        </div>
        <h3>Club Approvals</h3>
        <p>Review and approve new club registrations before they become visible to students.</p>
        <span class="card-link">Review Clubs &rarr;</span>
      </a>

      <a href="logs.php" class="admin-card admin-card-link">
        <div class="card-icon-box logs-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
        </div>
        <h3>System Logs</h3>
        <p>Monitor login activity, event actions, and security events across the platform.</p>
        <span class="card-link">View Logs &rarr;</span>
      </a>

      <a href="published_events.php" class="admin-card admin-card-link">
        <div class="card-icon-box icon-box-green">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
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