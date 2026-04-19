<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role(['event_organizer', 'club_admin', 'system_admin']);
$user_id   = (int)$_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

$event_id = (int)($_GET['event_id'] ?? 0);
if ($event_id <= 0) {
    redirect(dashboard_url());
}

// Admin can view any event; organizer/club_admin can only view their own
if ($user_role === 'system_admin') {
    $ev_stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $ev_stmt->execute([$event_id]);
} else {
    $ev_stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
    $ev_stmt->execute([$event_id, $user_id]);
}
$event = $ev_stmt->fetch();
if (!$event) {
    redirect(dashboard_url() . '?error=Event+not+found+or+access+denied');
}

// Summary: average rating and total responses
$summary_stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        ROUND(AVG(rating), 1) AS avg_rating
    FROM event_feedback
    WHERE event_id = ?
");
$summary_stmt->execute([$event_id]);
$summary = $summary_stmt->fetch();

// Star breakdown (1-5)
$breakdown_stmt = $pdo->prepare("
    SELECT rating, COUNT(*) AS cnt
    FROM event_feedback
    WHERE event_id = ?
    GROUP BY rating
    ORDER BY rating DESC
");
$breakdown_stmt->execute([$event_id]);
$breakdown_rows = $breakdown_stmt->fetchAll();
$breakdown = [];
foreach ($breakdown_rows as $row) {
    $breakdown[(int)$row['rating']] = (int)$row['cnt'];
}
$total_responses = (int)$summary['total'];

// Individual responses
$responses_stmt = $pdo->prepare("
    SELECT ef.rating, ef.comment, ef.submitted_at,
           IFNULL(u.full_name, 'Anonymous') AS student_name
    FROM event_feedback ef
    JOIN users u ON ef.user_id = u.id
    WHERE ef.event_id = ?
    ORDER BY ef.submitted_at DESC
");
$responses_stmt->execute([$event_id]);
$responses = $responses_stmt->fetchAll();

// Back link
$back_link = match($user_role) {
    'club_admin'   => '../club/manage_events.php',
    'system_admin' => '../admin/published_events.php',
    default        => '../organizer/dashboard.php',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Feedback: <?= htmlspecialchars($event['title']) ?> | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
  <style>
    .feedback-summary-grid {
      display: grid;
      grid-template-columns: auto 1fr;
      gap: 24px;
      align-items: start;
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 28px 32px;
      margin-bottom: 28px;
    }
    .avg-rating-box {
      text-align: center;
      background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
      border-radius: 14px;
      padding: 20px 28px;
      color: #fff;
      min-width: 120px;
    }
    .avg-rating-box .avg-number {
      font-size: 3rem;
      font-weight: 800;
      line-height: 1;
    }
    .avg-rating-box .avg-stars {
      font-size: 1.1rem;
      margin: 6px 0 4px;
      letter-spacing: 2px;
    }
    .avg-rating-box .avg-label {
      font-size: 0.8rem;
      opacity: 0.85;
    }
    .breakdown-list {
      list-style: none;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .breakdown-item {
      display: grid;
      grid-template-columns: 70px 1fr 40px;
      align-items: center;
      gap: 10px;
      font-size: 0.88rem;
    }
    .breakdown-item .star-label {
      color: var(--text-muted);
      font-weight: 500;
    }
    .breakdown-bar-track {
      height: 10px;
      background: var(--border);
      border-radius: 99px;
      overflow: hidden;
    }
    .breakdown-bar-fill {
      height: 100%;
      background: linear-gradient(90deg, #f59e0b, #fbbf24);
      border-radius: 99px;
      transition: width 0.4s ease;
    }
    .breakdown-count {
      text-align: right;
      color: var(--text-muted);
      font-size: 0.82rem;
    }
    .rating-stars-inline {
      color: #f59e0b;
      font-size: 1rem;
      letter-spacing: 1px;
    }
    .rating-stars-inline .star-empty {
      color: #d1d5db;
    }
    .table-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 16px;
      overflow: hidden;
    }
    .table-card-header {
      padding: 18px 24px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .table-card-header h3 {
      font-size: 1rem;
      font-weight: 700;
      margin: 0;
      color: var(--text-main);
    }
    .data-table {
      width: 100%;
      border-collapse: collapse;
    }
    .data-table th {
      padding: 12px 20px;
      text-align: left;
      font-size: 0.8rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--text-muted);
      background: var(--bg);
      border-bottom: 1px solid var(--border);
    }
    .data-table td {
      padding: 14px 20px;
      font-size: 0.9rem;
      color: var(--text-main);
      border-bottom: 1px solid var(--border);
      vertical-align: top;
    }
    .data-table tr:last-child td {
      border-bottom: none;
    }
    .data-table td.comment-cell {
      color: var(--text-muted);
      font-style: italic;
      max-width: 380px;
    }
    .data-table td.comment-cell em {
      opacity: 0.65;
    }
    .no-feedback-state {
      padding: 48px 24px;
      text-align: center;
      color: var(--text-muted);
    }
    .no-feedback-state h3 {
      font-size: 1.1rem;
      margin: 0 0 8px;
    }
  </style>
</head>
<body>
  <nav class="dash-nav <?= $user_role === 'system_admin' ? 'admin-nav' : ($user_role === 'club_admin' ? 'club-nav' : 'organizer-nav') ?>">
    <div class="nav-left">
      <a href="<?= htmlspecialchars($back_link) ?>" class="btn-back">&larr; Back to Events</a>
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
      </span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container" style="margin-top:28px;">
    <div class="page-header-row" style="margin-bottom:24px;">
      <div>
        <h1 class="dash-title" style="margin-top:30px;">Event Feedback</h1>
        <p class="dash-subtitle"><?= htmlspecialchars($event['title']) ?> &mdash;
          <?= date('M d, Y', strtotime($event['event_date'])) ?>
          &nbsp;|&nbsp; <?= htmlspecialchars($event['location']) ?>
        </p>
      </div>
    </div>

    <?php if ($total_responses > 0): ?>
      <!-- Summary Card -->
      <div class="feedback-summary-grid">
        <div class="avg-rating-box">
          <div class="avg-number"><?= $summary['avg_rating'] ?? '—' ?></div>
          <div class="avg-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
          <div class="avg-label"><?= $total_responses ?> response<?= $total_responses !== 1 ? 's' : '' ?></div>
        </div>
        <div>
          <h3 style="font-size:0.9rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.05em; margin:0 0 14px;">Rating Breakdown</h3>
          <ul class="breakdown-list">
            <?php for ($star = 5; $star >= 1; $star--): ?>
              <?php $cnt = $breakdown[$star] ?? 0; ?>
              <?php $pct = $total_responses > 0 ? round(($cnt / $total_responses) * 100) : 0; ?>
              <li class="breakdown-item">
                <span class="star-label">&#9733; <?= $star ?> star<?= $star !== 1 ? 's' : '' ?></span>
                <div class="breakdown-bar-track">
                  <div class="breakdown-bar-fill" style="width:<?= $pct ?>%;"></div>
                </div>
                <span class="breakdown-count"><?= $cnt ?></span>
              </li>
            <?php endfor; ?>
          </ul>
        </div>
      </div>

      <!-- Individual Responses -->
      <div class="table-card">
        <div class="table-card-header">
          <h3>Individual Responses</h3>
          <span style="font-size:0.82rem; color:var(--text-muted);"><?= $total_responses ?> total</span>
        </div>
        <table class="data-table">
          <thead>
            <tr>
              <th>Submitted At</th>
              <th>Rating</th>
              <th>Comment</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($responses as $resp): ?>
            <tr>
              <td style="white-space:nowrap; color:var(--text-muted); font-size:0.85rem;">
                <?= date('M d, Y', strtotime($resp['submitted_at'])) ?><br>
                <span style="font-size:0.78rem;"><?= date('h:i A', strtotime($resp['submitted_at'])) ?></span>
              </td>
              <td>
                <span class="rating-stars-inline">
                  <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span class="<?= $i <= (int)$resp['rating'] ? '' : 'star-empty' ?>">&#9733;</span>
                  <?php endfor; ?>
                </span>
                <span style="font-size:0.8rem; color:var(--text-muted); margin-left:4px;"><?= (int)$resp['rating'] ?>/5</span>
              </td>
              <td class="comment-cell">
                <?php if (!empty($resp['comment'])): ?>
                  <?= htmlspecialchars($resp['comment']) ?>
                <?php else: ?>
                  <em>No comment</em>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    <?php else: ?>
      <div class="table-card">
        <div class="no-feedback-state">
          <h3>No Feedback Yet</h3>
          <p>Participants have not submitted any feedback for this event.</p>
        </div>
      </div>
    <?php endif; ?>

  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
