<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';

require_role('club_admin');

$admin_id = (int)$_SESSION['user_id'];
$club_row = $pdo->prepare("SELECT IFNULL(club_name, full_name) AS display_name, club_status FROM users WHERE id = ?");
$club_row->execute([$admin_id]);
$club_data    = $club_row->fetch();
$display_name = $club_data['display_name'] ?? 'Club Manager';
$club_status  = $club_data['club_status']  ?? 'pending';

// Quick stats
$total_events  = $pdo->prepare("SELECT COUNT(*) FROM events WHERE organizer_id = ?");
$total_events->execute([$admin_id]);
$total_events = $total_events->fetchColumn();

$total_members = $pdo->prepare("SELECT COUNT(*) FROM club_memberships WHERE club_admin_id = ? AND status = 'approved'");
$total_members->execute([$admin_id]);
$total_members = $total_members->fetchColumn();

$pending_members = $pdo->prepare("SELECT COUNT(*) FROM club_memberships WHERE club_admin_id = ? AND status = 'pending'");
$pending_members->execute([$admin_id]);
$pending_members = $pending_members->fetchColumn();

$pending_events = $pdo->prepare("SELECT COUNT(*) FROM events WHERE organizer_id = ? AND status = 'pending'");
$pending_events->execute([$admin_id]);
$pending_events = $pending_events->fetchColumn();

$is_approved = ($club_status === 'approved');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Club Dashboard | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav club-nav">
    <div class="nav-left" style="display:flex;align-items:center;gap:10px;">
      <span class="admin-badge badge-club-nav">Club</span>
      <span style="font-weight:600;font-size:14px;color:var(--text-main);"><?= htmlspecialchars($display_name) ?></span>
      <span class="badge <?= $is_approved ? 'badge-published' : 'badge-pending' ?>"><?= $is_approved ? 'Active' : ucfirst($club_status) ?></span>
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
        Welcome, <strong><?= htmlspecialchars($display_name) ?></strong>
        <a href="../profile.php" class="btn-profile">Profile</a>
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container">
    <div style="margin-top:30px; margin-bottom:8px;">
      <h1 class="dash-title">Club Dashboard</h1>
      <p class="dash-subtitle">Manage your club events, members, and public profile.</p>
    </div>

    <?php if (!$is_approved): ?>
      <div class="alert alert-warning" style="margin:16px 0;">
        Your club is <strong><?= htmlspecialchars($club_status) ?></strong>. A system administrator must approve your club before it becomes visible to students and you can create events.
      </div>
    <?php endif; ?>

    <?php if (!empty($_GET['error'])): ?>
      <div class="alert alert-warning"><?= htmlspecialchars(urldecode($_GET['error'])) ?></div>
    <?php endif; ?>

    <!-- Stats Row -->
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin:20px 0 24px;">
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;">
        <span style="font-size:26px;font-weight:800;color:var(--primary);line-height:1;"><?= $total_events ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Events Created</span>
      </div>
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;">
        <span style="font-size:26px;font-weight:800;color:var(--color-organizer);line-height:1;"><?= $total_members ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Active Members</span>
      </div>
      <?php if ($pending_members > 0): ?>
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;border-color:var(--warning-border);">
        <span style="font-size:26px;font-weight:800;color:var(--warning-text);line-height:1;"><?= $pending_members ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Pending Requests</span>
      </div>
      <?php endif; ?>
      <?php if ($pending_events > 0): ?>
      <div class="stat-badge" style="flex-direction:column;align-items:flex-start;height:auto;padding:14px 20px;gap:4px;border-color:var(--warning-border);">
        <span style="font-size:26px;font-weight:800;color:var(--warning-text);line-height:1;"><?= $pending_events ?></span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500;">Pending Events</span>
      </div>
      <?php endif; ?>
    </div>

    <!-- Action Buttons Row -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:28px;">
      <?php if ($is_approved): ?>
        <a href="manage_events.php" class="btn-quick">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
          Manage Events
        </a>
      <?php endif; ?>
      <a href="members.php" class="btn-quick">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        Members
      </a>
      <a href="announcements.php" class="btn-quick">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
        Announcements
      </a>
      <?php if ($is_approved): ?>
        <a href="analytics.php" class="btn-quick">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
          Analytics
        </a>
        <a href="../organizer/public_events.php" class="btn-quick">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
          Browse Events
        </a>
      <?php endif; ?>
      <a href="settings.php" class="btn-quick">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        Settings
      </a>
    </div>

    <!-- 2-column card grid -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">

      <?php if ($is_approved): ?>
      <a href="manage_events.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box" style="background:#eef2ff;color:#6366f1;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
        </div>
        <h3>Manage Events</h3>
        <p>Create, edit, and track your club's events and workshops.</p>
        <span style="font-size:13px;font-weight:600;color:var(--primary);margin-top:auto;">
          <?= $total_events ?> event<?= $total_events !== 1 ? 's' : '' ?> &rarr;
        </span>
      </a>
      <?php endif; ?>

      <a href="members.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box" style="background:#f5f3ff;color:#8b5cf6;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <h3>Manage Members</h3>
        <p>Approve join requests and view your full member roster.</p>
        <span style="font-size:13px;font-weight:600;color:var(--accent);margin-top:auto;">
          <?= $total_members ?> member<?= $total_members !== 1 ? 's' : '' ?>
          <?= $pending_members > 0 ? ' &bull; <span style="color:var(--warning-text);">'.$pending_members.' pending</span>' : '' ?>
          &rarr;
        </span>
      </a>

      <a href="announcements.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box" style="background:#ecfdf5;color:#059669;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
        </div>
        <h3>Announcements</h3>
        <p>Post updates and news to your club members.</p>
        <span style="font-size:13px;font-weight:600;color:var(--success-text);margin-top:auto;">Post an update &rarr;</span>
      </a>

      <a href="settings.php" class="admin-card" style="text-decoration:none;">
        <div class="card-icon-box" style="background:#fffbeb;color:#d97706;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        </div>
        <h3>Club Identity</h3>
        <p>Update your club's public name, code, and details.</p>
        <span style="font-size:13px;font-weight:600;color:#d97706;margin-top:auto;">Edit Settings &rarr;</span>
      </a>

    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
