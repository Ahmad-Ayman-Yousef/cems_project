<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';

require_role('system_admin');

// Pagination
$per_page   = 25;
$page       = max(1, (int)($_GET['page'] ?? 1));
$offset     = ($page - 1) * $per_page;

// Optional filter by action type
$filter_action = $_GET['action_filter'] ?? '';

$where = $filter_action ? "WHERE system_logs.action = ?" : "";
$params = $filter_action ? [$filter_action] : [];

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM system_logs $where");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();
$total_pages = (int)ceil($total / $per_page);

$logs_stmt = $pdo->prepare("
    SELECT system_logs.*, users.full_name AS user_name, users.email AS user_email
    FROM system_logs
    LEFT JOIN users ON system_logs.user_id = users.id
    $where
    ORDER BY system_logs.created_at DESC
    LIMIT $per_page OFFSET $offset
");
$logs_stmt->execute($params);
$logs = $logs_stmt->fetchAll();

// Distinct action types for filter dropdown
$action_types = $pdo->query("SELECT DISTINCT action FROM system_logs ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN);

// Action badge colors
function action_badge_class(string $action): string {
    return match (true) {
        str_contains($action, 'login')   => 'badge-student',
        str_contains($action, 'delete')  => 'badge-admin',
        str_contains($action, 'create')  => 'badge-organizer',
        str_contains($action, 'approve') => 'badge-organizer',
        str_contains($action, 'reject')  => 'badge-admin',
        default                          => 'badge-club',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System Logs | CEMS</title>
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
        <h1 class="dash-title" style="margin-top:30px;">System Logs</h1>
        <p class="dash-subtitle">Audit trail of all key actions on the platform.</p>
      </div>
      <div class="header-actions">
        <span class="stat-badge">Total: <strong><?= number_format($total) ?></strong></span>

        <!-- Filter by action -->
        <form method="GET" style="display:flex; gap:10px; align-items:center;">
          <div class="select-wrapper" style="min-width:180px;">
            <select name="action_filter" onchange="this.form.submit()" style="height:40px; padding:0 30px 0 12px; font-size:13px;">
              <option value="">All Actions</option>
              <?php foreach ($action_types as $at): ?>
                <option value="<?= htmlspecialchars($at) ?>"
                  <?= ($filter_action === $at) ? 'selected' : '' ?>>
                  <?= htmlspecialchars(str_replace('_', ' ', ucfirst($at))) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>
      </div>
    </div>

    <div class="table-card">
      <?php if (count($logs) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Time</th>
              <th>User</th>
              <th>Action</th>
              <th>Detail</th>
              <th>IP Address</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $log): ?>
            <tr>
              <td style="white-space:nowrap; font-size:12px; color:var(--text-muted);">
                <?= date('M d, Y', strtotime($log['created_at'])) ?><br>
                <?= date('H:i:s', strtotime($log['created_at'])) ?>
              </td>
              <td>
                <?php if ($log['user_name']): ?>
                  <strong><?= htmlspecialchars($log['user_name']) ?></strong><br>
                  <span style="font-size:12px; color:var(--text-muted);"><?= htmlspecialchars($log['user_email'] ?? '') ?></span>
                <?php else: ?>
                  <span class="text-muted-small">System / Guest</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= action_badge_class($log['action']) ?>">
                  <?= htmlspecialchars(str_replace('_', ' ', $log['action'])) ?>
                </span>
              </td>
              <td style="font-size:13px;"><?= htmlspecialchars($log['detail'] ?? '—') ?></td>
              <td style="font-size:12px; color:var(--text-muted);"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div style="display:flex; justify-content:center; gap:8px; padding:20px;">
          <?php for ($p = 1; $p <= $total_pages; $p++): ?>
            <a href="?page=<?= $p ?>&action_filter=<?= urlencode($filter_action) ?>"
               style="padding:6px 12px; border-radius:6px; font-size:13px; font-weight:600; text-decoration:none;
                      background:<?= ($p === $page) ? 'var(--primary)' : 'white' ?>;
                      color:<?= ($p === $page) ? 'white' : 'var(--text-muted)' ?>;
                      border:1px solid <?= ($p === $page) ? 'var(--primary)' : 'var(--border-color)' ?>;">
              <?= $p ?>
            </a>
          <?php endfor; ?>
        </div>
        <?php endif; ?>

      <?php else: ?>
        <div class="empty-state">
          <h3>No Logs Found</h3>
          <p>No activity has been recorded yet, or no entries match your filter.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
