<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('club_admin');

$admin_id = (int)$_SESSION['user_id'];

// Fetch club display name
$club_row = $pdo->prepare("SELECT IFNULL(club_name, full_name) AS display_name FROM users WHERE id = ?");
$club_row->execute([$admin_id]);
$display_name = $club_row->fetchColumn() ?: 'Club Manager';

$errors  = [];
$success = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = clean($_POST['title'] ?? '');
        $body  = trim($_POST['body'] ?? '');

        if ($title === '') {
            $errors[] = 'Title is required.';
        } elseif (mb_strlen($title) > 200) {
            $errors[] = 'Title must be 200 characters or fewer.';
        }
        if ($body === '') {
            $errors[] = 'Body text is required.';
        }

        if (empty($errors)) {
            $ins = $pdo->prepare("INSERT INTO announcements (club_admin_id, title, body) VALUES (?, ?, ?)");
            $ins->execute([$admin_id, $title, $body]);
            log_action($pdo, 'create_announcement', "Club admin $admin_id created announcement: $title", $admin_id);
            $success = 'Announcement posted successfully.';
        }

    } elseif ($action === 'delete') {
        $ann_id = (int)($_POST['announcement_id'] ?? 0);
        if ($ann_id > 0) {
            // Only delete own announcements
            $del = $pdo->prepare("DELETE FROM announcements WHERE id = ? AND club_admin_id = ?");
            $del->execute([$ann_id, $admin_id]);
            if ($del->rowCount() > 0) {
                log_action($pdo, 'delete_announcement', "Club admin $admin_id deleted announcement $ann_id", $admin_id);
                $success = 'Announcement deleted.';
            }
        }
    }
}

// Fetch all announcements for this club admin (reverse chronological)
$ann_stmt = $pdo->prepare("SELECT * FROM announcements WHERE club_admin_id = ? ORDER BY created_at DESC");
$ann_stmt->execute([$admin_id]);
$announcements = $ann_stmt->fetchAll();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Announcements | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav club-nav">
    <div class="nav-left">
      <span class="admin-badge badge-club-nav">Club Manager</span>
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

  <main class="container" style="margin-top:30px;">
    <div class="page-header-row">
      <div>
        <h1 class="dash-title" style="margin-top:30px;">Announcements</h1>
        <p class="dash-subtitle">Post updates and news to your club members.</p>
      </div>
      <div class="header-actions">
        <a href="dashboard.php" class="btn-back">&larr; Back to Dashboard</a>
      </div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-warning">
        <?php foreach ($errors as $e): ?>
          <div><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- Create Announcement Form -->
    <div class="organizer-card" style="margin-bottom:30px;">
      <div style="width:100%;">
        <h2 style="font-size:1.1rem; font-weight:600; margin-bottom:16px;">New Announcement</h2>
        <form method="POST" action="announcements.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <div class="form-group">
            <label for="title" class="form-label">Title</label>
            <input
              type="text"
              id="title"
              name="title"
              class="form-input"
              maxlength="200"
              placeholder="e.g. Meeting this Friday at 5 PM"
              value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
              required>
          </div>
          <div class="form-group" style="margin-top:14px;">
            <label for="body" class="form-label">Message</label>
            <textarea
              id="body"
              name="body"
              class="form-input"
              rows="5"
              placeholder="Write your announcement here..."
              required><?= htmlspecialchars($_POST['body'] ?? '') ?></textarea>
          </div>
          <div style="margin-top:16px;">
            <button type="submit" class="btn-primary">Post Announcement</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Past Announcements -->
    <h2 class="section-label">Past Announcements</h2>

    <?php if (count($announcements) > 0): ?>
      <?php foreach ($announcements as $ann): ?>
        <div class="organizer-card" style="margin-bottom:16px; flex-direction:column; align-items:flex-start; gap:10px;">
          <div style="width:100%;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px;">
              <div>
                <strong style="font-size:1rem;"><?= htmlspecialchars($ann['title']) ?></strong>
                <div style="font-size:0.82rem; color:var(--text-muted); margin-top:3px;">
                  <?= date('M d, Y', strtotime($ann['created_at'])) ?>
                </div>
              </div>
              <form method="POST" action="announcements.php"
                    onsubmit="return confirm('Delete this announcement?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="announcement_id" value="<?= (int)$ann['id'] ?>">
                <button type="submit" class="btn-action-outline" style="color:#ef4444; border-color:#fecaca;">
                  Delete
                </button>
              </form>
            </div>
            <p style="margin-top:10px; white-space:pre-wrap; line-height:1.6;"><?= htmlspecialchars($ann['body']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="empty-state">
        <h3>No announcements yet</h3>
        <p>Use the form above to post your first update to club members.</p>
      </div>
    <?php endif; ?>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
