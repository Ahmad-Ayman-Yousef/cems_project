<?php
session_start();
require_once 'core/db.php';
require_once 'core/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    header('Location: index.php?error=Please+fill+in+all+fields');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Prevent session fixation
        session_regenerate_id(true);

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];

        // Audit log
        log_action($pdo, 'login', "User {$user['email']} logged in", (int)$user['id']);

        $url = match ($user['role']) {
            'system_admin'    => 'admin/dashboard.php',
            'club_admin'      => 'club/dashboard.php',
            'event_organizer' => 'organizer/dashboard.php',
            default           => 'student/dashboard.php',
        };
        header("Location: $url");
        exit;
    }

    // Failed login — log it too
    log_action($pdo, 'login_failed', "Failed login attempt for: $email");
    header('Location: index.php?error=Invalid+email+or+password');
    exit;

} catch (PDOException $e) {
    header('Location: index.php?error=A+server+error+occurred.+Please+try+again.');
    exit;
}
?>
