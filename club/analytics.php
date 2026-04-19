<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';

require_role('club_admin');

$club_id = (int)$_SESSION['user_id'];

// Per-event stats
$events = $pdo->prepare("
    SELECT
        events.id,
        events.title,
        events.event_date,
        events.status,
        events.capacity AS spots_left,
        COUNT(registrations.id) AS registered,
        -- original_capacity: remaining spots + currently registered = original (cancellations already restore capacity)
        (events.capacity + COUNT(registrations.id)) AS original_capacity
    FROM events
    LEFT JOIN registrations ON events.id = registrations.event_id
    WHERE events.organizer_id = ?
    GROUP BY events.id
    ORDER BY events.event_date DESC
");
$events->execute([$club_id]);
$events = $events->fetchAll();

$total_registrations = array_sum(array_column($events, 'registered'));
$total_events        = count($events);
$published_events    = count(array_filter($events, fn($e) => $e['status'] === 'published'));

// Growth: approved memberships over time (last 6 months)
$growth = $pdo->prepare("
    SELECT DATE_FORMAT(approved_at, '%Y-%m') AS month, COUNT(*) AS new_members
    FROM club_memberships
    WHERE club_admin_id = ?
      AND status = 'approved'
      AND approved_at IS NOT NULL
      AND approved_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
");
$growth->execute([$club_id]);
$growth_data = $growth->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Club Analytics | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav club-nav">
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
    <h1 class="dash-title" style="margin-top:30px;">Event Analytics</h1>
    <p class="dash-subtitle">Track your club's event performance and membership growth.</p>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:20px; margin:25px 0;">
      <div style="background:white; border:1px solid var(--border-color); border-radius:16px; padding:25px; text-align:center;">
        <div style="font-size:36px; font-weight:800; color:var(--primary);"><?= $total_events ?></div>
        <div style="font-size:13px; color:var(--text-muted); margin-top:4px;">Total Events</div>
      </div>
      <div style="background:white; border:1px solid var(--border-color); border-radius:16px; padding:25px; text-align:center;">
        <div style="font-size:36px; font-weight:800; color:#16a34a;"><?= $published_events ?></div>
        <div style="font-size:13px; color:var(--text-muted); margin-top:4px;">Published</div>
      </div>
      <div style="background:white; border:1px solid var(--border-color); border-radius:16px; padding:25px; text-align:center;">
        <div style="font-size:36px; font-weight:800; color:#9333ea;"><?= $total_registrations ?></div>
        <div style="font-size:13px; color:var(--text-muted); margin-top:4px;">Total Registrations</div>
      </div>
    </div>

    <h2 class="section-label" style="margin-top:30px;">Per-Event Breakdown</h2>
    <div class="table-card" style="margin-bottom:40px;">
      <?php if (count($events) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Event</th>
              <th>Date</th>
              <th>Status</th>
              <th>Registered</th>
              <th>Capacity</th>
              <th>Fill Rate</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($events as $e):
              $orig = (int)$e['original_capacity'];
              $reg  = (int)$e['registered'];
              $fill = $orig > 0 ? round(($reg / $orig) * 100) : 0;
              $bar_color = $fill >= 80 ? '#ef4444' : ($fill >= 50 ? '#f97316' : '#16a34a');
            ?>
            <tr>
              <td><strong><?= htmlspecialchars($e['title']) ?></strong></td>
              <td style="white-space:nowrap;"><?= date('M d, Y', strtotime($e['event_date'])) ?></td>
              <td>
                <?php $bc = ($e['status']==='published')?'badge-published':(($e['status']==='rejected')?'badge-rejected':'badge-pending'); ?>
                <span class="badge <?= $bc ?>"><?= ucfirst($e['status']) ?></span>
              </td>
              <td><strong><?= $reg ?></strong></td>
              <td><?= $orig ?></td>
              <td style="min-width:140px;">
                <div style="display:flex; align-items:center; gap:10px;">
                  <div style="flex:1; background:#f1f5f9; border-radius:6px; height:8px; overflow:hidden;">
                    <div style="width:<?= $fill ?>%; height:100%; background:<?= $bar_color ?>; border-radius:6px;"></div>
                  </div>
                  <span style="font-size:12px; font-weight:700; color:<?= $bar_color ?>; min-width:36px;"><?= $fill ?>%</span>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Events Yet</h3>
          <p>Create an event from your dashboard to start tracking analytics.</p>
        </div>
      <?php endif; ?>
    </div>

    <?php if (count($growth_data) > 0): ?>
    <h2 class="section-label">Membership Growth (Last 6 Months)</h2>
    <div style="background:white; border:1px solid var(--border-color); border-radius:16px; padding:30px; margin-bottom:60px;">
      <?php $max_val = max(array_column($growth_data, 'new_members')) ?: 1; ?>
      <div style="display:flex; align-items:flex-end; gap:20px; height:120px;">
        <?php foreach ($growth_data as $gd):
          $bar_height = round(($gd['new_members'] / $max_val) * 100);
          $month_label = date('M Y', strtotime($gd['month'] . '-01'));
        ?>
        <div style="display:flex; flex-direction:column; align-items:center; gap:6px; flex:1;">
          <span style="font-size:11px; font-weight:700; color:var(--primary);"><?= $gd['new_members'] ?></span>
          <div style="width:100%; background:var(--primary); border-radius:4px 4px 0 0;
                      height:<?= $bar_height ?>px; min-height:4px; opacity:0.85;"></div>
          <span style="font-size:10px; color:var(--text-muted); text-align:center;"><?= $month_label ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
