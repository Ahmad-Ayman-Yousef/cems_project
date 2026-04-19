<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('student');

$student_id = (int)$_SESSION['user_id'];
$msg = '';

// Handle Join Request via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_id'])) {
    csrf_verify();
    $club_admin_id = (int)$_POST['join_id'];

    // Check no existing request
    $check = $pdo->prepare("SELECT id FROM club_memberships WHERE student_id = ? AND club_admin_id = ?");
    $check->execute([$student_id, $club_admin_id]);

    if ($check->rowCount() === 0) {
        $pdo->prepare("INSERT INTO club_memberships (student_id, club_admin_id, status) VALUES (?, ?, 'pending')")
            ->execute([$student_id, $club_admin_id]);
        log_action($pdo, 'request_join_club', "Student $student_id requested to join club $club_admin_id", $student_id);
        $msg = 'requested';
    }
}

// Fetch only APPROVED clubs with membership status for this student
$clubs_stmt = $pdo->prepare("
    SELECT users.id,
           IFNULL(users.club_name, users.full_name) AS display_name,
           users.email,
           users.club_code,
           cm.status AS membership_status
    FROM users
    LEFT JOIN club_memberships cm
           ON cm.club_admin_id = users.id AND cm.student_id = ?
    WHERE users.role = 'club_admin'
      AND users.club_status = 'approved'
    ORDER BY display_name ASC
");
$clubs_stmt->execute([$student_id]);
$clubs = $clubs_stmt->fetchAll();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Browse Clubs | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Back to Dashboard</a>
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
    <div class="page-header" style="margin-top:30px;">
      <h1 class="dash-title" style="margin-top:30px;">University Clubs</h1>
      <p class="dash-subtitle">Request to join a club. The club manager will review your application.</p>
    </div>

    <?php if ($msg === 'requested'): ?>
      <div class="alert alert-success">Your join request has been sent! The club manager will review it.</div>
    <?php endif; ?>

    <div style="margin-bottom:20px;">
      <input type="text" id="club-search"
             placeholder="Search by name or code (e.g. AIC)..."
             style="max-width:340px;"
             oninput="filterClubs(this.value)">
    </div>

    <div class="club-list" id="club-list">
      <?php if (count($clubs) > 0): ?>
        <?php foreach ($clubs as $club): ?>
        <?php
          $search_data = strtolower(
              ($club['display_name'] ?? '') . ' ' . ($club['club_code'] ?? '')
          );
        ?>
        <div class="club-row" data-search="<?= htmlspecialchars($search_data) ?>">
          <div class="club-info-group">
            <div class="club-icon-circle"><?= htmlspecialchars(!empty($club['club_code']) ? $club['club_code'] : strtoupper(substr($club['display_name'], 0, 2))) ?></div>
            <div class="club-text">
              <h3>
                <?= htmlspecialchars($club['display_name']) ?>
                <?php if (!empty($club['club_code'])): ?>
                  <span class="badge badge-club" style="font-size:10px; padding:2px 8px;"><?= htmlspecialchars($club['club_code']) ?></span>
                <?php else: ?>
                  <span class="badge badge-club" style="font-size:10px; padding:2px 8px;">&#8212;</span>
                <?php endif; ?>
              </h3>
              <p>Contact: <?= htmlspecialchars($club['email']) ?></p>
            </div>
          </div>
          <div class="club-action">
            <?php if ($club['membership_status'] === 'approved'): ?>
              <span class="btn-member">Member</span>
            <?php elseif ($club['membership_status'] === 'pending'): ?>
              <span class="btn-member" style="background:#fff7ed; color:#c2410c; border-color:#ffedd5;">Pending</span>
            <?php elseif ($club['membership_status'] === 'rejected'): ?>
              <span class="btn-member" style="background:#fff1f2; color:#be123c; border-color:#fecdd3;">Declined</span>
            <?php else: ?>
              <form method="POST">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="join_id" value="<?= (int)$club['id'] ?>">
                <button type="submit" class="btn-join-club">Request to Join</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">
          <h3>No Clubs Available</h3>
          <p>There are no approved clubs in the system right now.</p>
        </div>
      <?php endif; ?>
    </div>

    <div id="no-results" style="display:none;">
      <div class="empty-state">
        <h3>No Clubs Found</h3>
        <p>No clubs match your search. Try a different name or code.</p>
      </div>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>

  <script>
    function filterClubs(term) {
      var q       = term.toLowerCase().trim();
      var rows    = document.querySelectorAll('.club-row');
      var visible = 0;

      rows.forEach(function (row) {
        var haystack = row.getAttribute('data-search') || '';
        var show     = q === '' || haystack.indexOf(q) !== -1;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
      });

      document.getElementById('no-results').style.display =
        (visible === 0 && q !== '') ? '' : 'none';
    }
  </script>
</body>
</html>
