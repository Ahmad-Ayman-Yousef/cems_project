<?php
// Start the session so the page can identify the logged-in admin
session_start();

// Intialize the database connection 
// Load shared helper functions
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

// To make sure only the system admin is allowed to create new accounts.
require_role('system_admin');

// Feedback messages for the page
$error = '';
$success = '';

// Handle account creation 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate the CSRF token 
    csrf_verify();

    // Read submitted form values
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $role      = $_POST['role'] ?? '';
    $club_code = trim($_POST['club_code'] ?? '');

    // To make sure no null values in the form 
    if (!$full_name || !$email || !$password || !$role) {
        $error = 'Please fill in all required fields.';
    } else {

        // Choice of allowed roles for the new account 
        $allowed_roles = ['student', 'event_organizer', 'club_admin', 'system_admin'];
        // To check if the selected role is valid in the system
        if (!in_array($role, $allowed_roles, true)) {
            $error = 'Invalid role selected.';
        } else {

            // Hash the password 
            
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            try {
                // Insert the new user into the users table
                // If the club code values are missing we insert null values
                // Set club_status to 'pending' for club admins so they appear in the approval queue
                $club_status = ($role === 'club_admin') ? 'pending' : null;

                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, password, role, club_code, club_status)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                // execute to create the account in the database
                $stmt->execute([
                    $full_name,
                    $email,
                    $hashed_password,
                    $role,
                    $club_code ?: null,
                    $club_status
                ]);

                // Log the account creation in the system logs 
                log_action(
                    $pdo,
                    'create_user',
                    "Admin created user: $email ($role)",
                    (int)$_SESSION['user_id']
                );
                // Success feedback message
                $success = 'User account created successfully.';

            } catch (PDOException $e) {
                $error = 'Unable to create account. Email may already exist.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Basic page metadata and stylesheet -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add User | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>

  <!-- Top navigation bar -->
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <a href="manage_users.php" class="btn-back">&larr; Users</a>
    </div>

    <!-- Center CEMS logo -->
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
  <img src="../assets/images/cems-logo.png" alt="CEMS" class="nav-logo" style="height:32px;width:auto;">
</a>
    </div>

    <!-- Right navigation bar area -->
    <div class="nav-right">
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main page content -->
  <main class="container">

    <!-- Page title -->
    <h1 class="dash-title page-title">Create New User</h1>
    <p class="dash-subtitle">Add a new account to the platform.</p>

    <!-- Error message shown when validation or insertion fails -->
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Feedback message for successful account creation -->
    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- Form to create a new user -->
    <div class="form-card">
      <form method="POST">

        <!-- Hidden CSRF protection field -->
        <?= csrf_field(); ?>

        <!-- Full name input -->
        <label>Full Name</label>
        <input type="text" name="full_name" required>

        <!-- Email input -->
        <label>Email</label>
        <input type="email" name="email" required>

        <!-- Password input -->
        <label>Password</label>
        <input type="password" name="password" required>

        <!-- Role selection dropdown -->
        <label>Role</label>
        <select name="role" required>
          <option value="">Select Role</option>
          <option value="student">Student</option>
          <option value="event_organizer">Event Organizer</option>
          <option value="club_admin">Club Admin</option>
          <option value="system_admin">System Admin</option>
        </select>

        <!-- Optional club code for club-related accounts -->
        <label>Club Code (Optional)</label>
        <input type="text" name="club_code">

        <!-- Submit button -->
        <button type="submit" class="btn-primary">Create Account</button>
      </form>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>