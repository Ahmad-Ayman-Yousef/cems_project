<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';

require_role('system_admin');

$stats = [];
$stats['users']          = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['events']         = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$stats['pending_events'] = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn();
$stats['pending_clubs']  = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'club_admin' AND club_status = 'pending'")->fetchColumn();
$stats['clubs']          = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'club_admin'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System Admin | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <span class="admin-badge badge-admin-nav">System Admin</span>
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
      <span style="font-size:14px; color:var(--text-main);">
        Welcome, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container">
    <h1 class="dash-title" style="margin-top:30px;">System Control Panel</h1>
    <p class="dash-subtitle">Manage users, review events and clubs, and monitor platform activity.</p>

    <!-- Stats Row -->
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin:20px 0 24px;">
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;">
        <span style="font-size:26px;font-weight:800;color:var(--primary);line-height:1;"><?= $stats['users'] ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Total Users</span>
      </div>
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;">
        <span style="font-size:26px;font-weight:800;color:var(--text-main);line-height:1;"><?= $stats['events'] ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Total Events</span>
      </div>
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;border-color:var(--warning-border);">
        <span style="font-size:26px;font-weight:800;color:var(--warning-text);line-height:1;"><?= $stats['pending_events'] ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Pending Events</span>
      </div>
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;border-color:#ede9fe;">
        <span style="font-size:26px;font-weight:800;color:var(--accent);line-height:1;"><?= $stats['pending_clubs'] ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Pending Clubs</span>
      </div>
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;">
        <span style="font-size:26px;font-weight:800;color:var(--text-main);line-height:1;"><?= $stats['clubs'] ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Total Clubs</span>
      </div>
    </div>

    <div class="admin-grid">
      <a href="manage_users.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box users-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <h3>Manage Users</h3>
        <p>View, add, or remove student and staff accounts. Update roles as needed.</p>
        <span class="card-link">Go to Users &rarr;</span>
      </a>

      <a href="approve_events.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box approval-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
        </div>
        <h3>Event Approvals</h3>
        <p>Review pending events from clubs and organizers before they go live.</p>
        <span class="card-link">Review Events &rarr;</span>
      </a>

      <a href="approve_clubs.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box" style="background:#f5f3ff;color:#8b5cf6;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
        </div>
        <h3>Club Approvals</h3>
        <p>Review and approve new club registrations before they become visible to students.</p>
        <span class="card-link">Review Clubs &rarr;</span>
      </a>

      <a href="logs.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box logs-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
        </div>
        <h3>System Logs</h3>
        <p>Monitor login activity, event actions, and security events across the platform.</p>
        <span class="card-link">View Logs &rarr;</span>
      </a>

      <a href="published_events.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box" style="background:#ecfdf5;color:#059669;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
        </div>
        <h3>Published Events</h3>
        <p>Browse all live events currently visible to students.</p>
        <span class="card-link">View Events &rarr;</span>
      </a>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
