<?php
// Start the session so the page can access the logged-in admin's information
session_start();

// Initialize the database connection 
require_once '../core/db.php';
require_once '../core/auth_check.php';

// Allow only the admin to access 
require_role('system_admin');


$per_page   = 25; // Number of log entries per page 
$page       = max(1, (int)($_GET['page'] ?? 1)); // if the page number is missing then default to page 1
$offset     = ($page - 1) * $per_page;

// Used to only show logs of a specific actions type 
$filter_action = $_GET['action_filter'] ?? '';

// Filtering base query 
$where = $filter_action ? "WHERE system_logs.action = ?" : "";
$params = $filter_action ? [$filter_action] : [];

// Total number of matching log records so pagination can be calculated correctly
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM system_logs $where");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();
$total_pages = (int)ceil($total / $per_page);

// If a registered user is specified then retrieve log entries along with the related user name and email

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

// Dropdown filter 
$action_types = $pdo->query("SELECT DISTINCT action FROM system_logs ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN);

// Mapping actions to different category badges 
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
  <!-- Basic page metadata and shared stylesheet -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System Logs | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>

  <!-- Top navigation bar -->
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>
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
    <div class="nav-right">
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main page content -->
  <main class="container">
    <div class="page-header-row">
      <div>
        <!-- Page title and short description -->
        <h1 class="dash-title page-title">System Logs</h1>
        <p class="dash-subtitle">Audit trail of all key actions on the platform.</p>
      </div>
      <div class="header-actions">
        <!-- Display the total number of log records currently matching the selected filter -->
        <span class="stat-badge">Total: <strong><?= number_format($total) ?></strong></span>

        <!-- Filter form by action type -->
        <form method="GET" class="filter-form">
          <div class="select-wrapper filter-select-wrap">
            <select name="action_filter" onchange="this.form.submit()" class="filter-select">
              <option value="">All Actions</option>

              <!-- Dropdown with all distinct action types found in the logs -->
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

    <!-- Main card containing either the logs table or the empty-state message -->
    <div class="table-card">
      <?php if (count($logs) > 0): ?>
        <!-- Logs table shown when matching records exist -->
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

            <!-- Display one table row per log entry -->
            <?php foreach ($logs as $log): ?>
            <tr>
              <td class="td-log-date">
                <?= date('M d, Y', strtotime($log['created_at'])) ?><br>
                <?= date('H:i:s', strtotime($log['created_at'])) ?>
              </td>
              <td>
                <?php if ($log['user_name']): ?>
                  <!-- Show the related user name and email -->
                  <strong><?= htmlspecialchars($log['user_name']) ?></strong><br>
                  <span class="td-log-email"><?= htmlspecialchars($log['user_email'] ?? '') ?></span>
                <?php else: ?>
                  <!-- Fallback label used when the action is not tied to a specific stored user -->
                  <span class="text-muted-small">System / Guest</span>
                <?php endif; ?>
              </td>
              <td>
                <!-- Colored badge used to visually categorize the action type -->
                <span class="badge <?= action_badge_class($log['action']) ?>">
                  <?= htmlspecialchars(str_replace('_', ' ', $log['action'])) ?>
                </span>
              </td>
              <td class="td-log-detail"><?= htmlspecialchars($log['detail'] ?? '—') ?></td>
              <td class="td-log-ip"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <!-- Shown only when more than one results page exists -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination-wrap">
          <?php for ($p = 1; $p <= $total_pages; $p++): ?>
            <a href="?page=<?= $p ?>&action_filter=<?= urlencode($filter_action) ?>"
               class="pagination-link"        background:<?= ($p === $page) ? 'var(--primary)' : 'white' ?>;
                      color:<?= ($p === $page) ? 'white' : 'var(--text-muted)' ?>;
                      border:1px solid <?= ($p === $page) ? 'var(--primary)' : 'var(--border-color)' ?>;">
              <?= $p ?>
            </a>
          <?php endfor; ?>
        </div>
        <?php endif; ?>

      <?php else: ?>
        <!-- Empty state shown when there are no logs or no records match the active filter -->
        <div class="empty-state">
          <h3>No Logs Found</h3>
          <p>No activity has been recorded yet, or no entries match your filter.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>