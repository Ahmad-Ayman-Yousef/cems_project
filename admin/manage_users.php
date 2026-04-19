<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('system_admin');

$msg = '';

// Handle DELETE via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_verify();
    $delete_id = (int)$_POST['delete_id'];
    if ($delete_id !== (int)$_SESSION['user_id']) {
        // Clean up uploaded event media files belonging to this user before deleting
        $media_stmt = $pdo->prepare("SELECT media_path FROM events WHERE organizer_id = ? AND media_path IS NOT NULL");
        $media_stmt->execute([$delete_id]);
        foreach ($media_stmt->fetchAll(PDO::FETCH_COLUMN) as $media_path) {
            $full_path = dirname(__DIR__) . '/' . $media_path;
            if (is_file($full_path)) {
                @unlink($full_path);
            }
        }
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$delete_id]);
        log_action($pdo, 'delete_user', "Admin deleted user ID $delete_id", (int)$_SESSION['user_id']);
        $msg = 'deleted';
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY role ASC, full_name ASC")->fetchAll();
$csrf  = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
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
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container">
    <div class="page-header-row">
      <div>
        <h1 class="dash-title" style="margin-top:30px;">User Management</h1>
      </div>
      <div class="header-actions">
        <span class="stat-badge">Total: <strong><?= count($users) ?></strong></span>
        <a href="add_user.php" class="btn-primary btn-sm">+ Add User</a>
      </div>
    </div>

    <?php if ($msg === 'deleted'): ?>
      <div class="alert alert-success">User deleted successfully.</div>
    <?php endif; ?>

    <div class="table-card">
      <table class="data-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Joined</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td>
              <?php
                $rc = match($u['role']) {
                    'system_admin'    => 'badge-admin',
                    'event_organizer' => 'badge-organizer',
                    'club_admin'      => 'badge-club',
                    default           => 'badge-student',
                };
              ?>
              <span class="badge <?= $rc ?>"><?= str_replace('_', ' ', ucfirst($u['role'])) ?></span>
            </td>
            <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                <form method="POST" style="display:inline;"
                      onsubmit="return confirm('Delete this user and all their data?');">
                  <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="delete_id"  value="<?= (int)$u['id'] ?>">
                  <button type="submit" class="btn-delete">Delete</button>
                </form>
              <?php else: ?>
                <span class="text-muted-small">(You)</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
