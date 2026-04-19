<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('system_admin');

// Handle approve/reject/delete via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    csrf_verify();
    $id     = (int)$_POST['id'];
    $action = $_POST['action'];

    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'club_admin'")->execute([$id]);
        log_action($pdo, 'delete_club', "Admin deleted club user ID $id", (int)$_SESSION['user_id']);
        redirect('approve_clubs.php?msg=deleted');
    } else {
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        $pdo->prepare("UPDATE users SET club_status = ? WHERE id = ? AND role = 'club_admin'")->execute([$status, $id]);
        log_action($pdo, $action . '_club', "Admin {$status} club ID $id", (int)$_SESSION['user_id']);
        redirect('approve_clubs.php?msg=updated');
    }
}

// Fetch pending clubs
$pending = $pdo->query("
    SELECT id, full_name, email, club_name, club_status, created_at
    FROM users
    WHERE role = 'club_admin' AND club_status = 'pending'
    ORDER BY created_at DESC
")->fetchAll();

// Also fetch all clubs for a full overview
$all_clubs = $pdo->query("
    SELECT id, full_name, email, club_name, club_status, created_at
    FROM users
    WHERE role = 'club_admin'
    ORDER BY club_status ASC, club_name ASC
")->fetchAll();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Approve Clubs | CEMS</title>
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
    <h1 class="dash-title" style="margin-top:30px;">Club Approvals</h1>
    <p class="dash-subtitle">Review and approve new club registrations before they go live.</p>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
      <div class="alert alert-success">Club deleted successfully.</div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
      <div class="alert alert-success">Club status updated successfully.</div>
    <?php endif; ?>

    <!-- Pending Clubs -->
    <h2 class="section-label">Pending Review</h2>
    <div class="table-card" style="margin-bottom:40px;">
      <?php if (count($pending) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Club Name</th>
              <th>Manager</th>
              <th>Email</th>
              <th>Submitted</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pending as $club): ?>
            <tr>
              <td><strong><?= htmlspecialchars($club['club_name'] ?: '(Not set)') ?></strong></td>
              <td><?= htmlspecialchars($club['full_name']) ?></td>
              <td><?= htmlspecialchars($club['email']) ?></td>
              <td><?= date('M d, Y', strtotime($club['created_at'])) ?></td>
              <td><span class="badge badge-pending">Pending</span></td>
              <td>
                <div class="action-buttons">
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)$club['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn-action btn-approve">Approve</button>
                  </form>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int)$club['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <button type="submit" class="btn-action btn-reject">Reject</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Pending Clubs</h3>
          <p>All club applications have been reviewed.</p>
        </div>
      <?php endif; ?>
    </div>

    <!-- All Clubs Overview -->
    <h2 class="section-label">All Clubs</h2>
    <div class="table-card">
      <?php if (count($all_clubs) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Club Name</th>
              <th>Manager</th>
              <th>Email</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($all_clubs as $club): ?>
            <tr>
              <td><strong><?= htmlspecialchars($club['club_name'] ?: '(Not set)') ?></strong></td>
              <td><?= htmlspecialchars($club['full_name']) ?></td>
              <td><?= htmlspecialchars($club['email']) ?></td>
              <td>
                <?php
                  $bc = match($club['club_status']) {
                      'approved' => 'badge-published',
                      'rejected' => 'badge-rejected',
                      default    => 'badge-pending',
                  };
                ?>
                <span class="badge <?= $bc ?>"><?= ucfirst($club['club_status'] ?? 'pending') ?></span>
              </td>
              <td>
                <form method="POST" style="display:inline;"
                      onsubmit="return confirm('Delete club &quot;<?= htmlspecialchars(addslashes($club['club_name'] ?: 'this club'), ENT_QUOTES) ?>&quot; and all associated data? This cannot be undone.');">
                  <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$club['id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button type="submit" class="btn-action btn-reject">Delete</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Clubs in System</h3>
          <p>No club manager accounts have been created yet.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
