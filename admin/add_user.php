<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('system_admin');

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name     = clean($_POST['full_name']  ?? '');
    $email    = clean($_POST['email']      ?? '');
    $password = $_POST['password']         ?? '';
    $role     = $_POST['role']             ?? 'student';

    $allowed_roles = ['student','event_organizer','club_admin','system_admin'];
    if (!in_array($role, $allowed_roles)) $role = 'student';

    // Club code — required for club_admin
    $club_code = null;
    if ($role === 'club_admin') {
        $raw_code  = strtoupper(trim($_POST['club_code'] ?? ''));
        $club_code = preg_replace('/[^A-Z0-9]/', '', $raw_code);
    }

    if (empty($name) || empty($email) || empty($password)) {
        $msg = "<div class='alert'>All fields are required.</div>";
    } elseif ($role === 'club_admin' && empty($club_code)) {
        $msg = "<div class='alert'>A Club Code is required for Club Manager accounts (e.g. AIC, GDC).</div>";
    } elseif ($role === 'club_admin' && strlen($club_code) > 10) {
        $msg = "<div class='alert'>Club Code must be 10 characters or fewer.</div>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "<div class='alert'>Please enter a valid email address.</div>";
    } elseif (strlen($password) < 8) {
        $msg = "<div class='alert'>Password must be at least 8 characters.</div>";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->rowCount() > 0) {
            $msg = "<div class='alert'>This email is already registered.</div>";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Club admins start as 'pending' until approved
            $club_status = ($role === 'club_admin') ? 'pending' : null;

            $pdo->prepare("INSERT INTO users (full_name, email, password, role, club_status, club_code) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$name, $email, $hash, $role, $club_status, $club_code]);
            log_action($pdo, 'create_user', "Admin created user: $email ($role)", (int)$_SESSION['user_id']);

            $status_note = ($role === 'club_admin') ? ' The club is pending approval.' : '';
            $msg = "<div class='alert alert-success'>User created successfully!$status_note</div>";
        }
    }
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add User | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <a href="manage_users.php" class="btn-back">&larr; Back to Users</a>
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

  <main class="container centered-container">
    <div class="form-card">
      <div class="form-header">
        <h1 class="form-title">Create New User</h1>
        <p class="form-subtitle">Add a new member to the system. Club managers require separate approval.</p>
      </div>
      <?= $msg ?>
      <form class="form" method="POST" id="add-user-form">
        <?= csrf_field() ?>
        <div class="field">
          <label>Full Name</label>
          <input type="text" name="full_name" placeholder="e.g. Sara Al-Rashid" required>
        </div>
        <div class="field">
          <label>Email Address</label>
          <input type="email" name="email" placeholder="user@alfaisal.edu" required>
        </div>
        <div class="field">
          <label>Password <span style="font-weight:normal;color:#64748b;">(min. 8 characters)</span></label>
          <input type="password" name="password" placeholder="Temporary password" required>
        </div>
        <div class="field">
          <label>Role</label>
          <div class="select-wrapper">
            <select name="role" id="role-select">
              <option value="student">Student</option>
              <option value="event_organizer">Event Organizer</option>
              <option value="club_admin">Club Manager (requires approval)</option>
              <option value="system_admin">System Admin</option>
            </select>
          </div>
        </div>

        <div class="field" id="club-code-field" style="display:none;">
          <label>Club Code <span style="font-weight:normal;color:#64748b;">(max 10 characters, uppercase alphanumeric)</span></label>
          <input type="text" name="club_code" id="club-code-input"
                 placeholder="e.g. AIC, GDC, ROBO"
                 maxlength="10"
                 style="text-transform:uppercase;"
                 oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')">
          <p style="font-size:0.82rem;color:#94a3b8;margin-top:4px;">
            Short identifier for the club, shown to students when browsing.
          </p>
        </div>

        <button type="submit" class="btn-primary" style="margin-top:10px;">Create User</button>
      </form>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>

  <script>
    (function () {
      var roleSelect   = document.getElementById('role-select');
      var codeField    = document.getElementById('club-code-field');
      var codeInput    = document.getElementById('club-code-input');

      function toggleCode() {
        var isClubAdmin = roleSelect.value === 'club_admin';
        codeField.style.display = isClubAdmin ? '' : 'none';
        codeInput.required      = isClubAdmin;
      }

      roleSelect.addEventListener('change', toggleCode);
      toggleCode(); // run on page load in case of browser-cached selection
    })();
  </script>
</body>
</html>
