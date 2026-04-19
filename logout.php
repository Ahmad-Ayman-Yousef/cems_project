<?php
session_start();
require_once 'core/db.php';
require_once 'core/helpers.php';

// Log the logout before destroying session
if (!empty($_SESSION['user_id'])) {
    log_action($pdo, 'logout', "User {$_SESSION['user_name']} logged out", (int)$_SESSION['user_id']);
}

session_unset();
session_destroy();

header('Location: index.php');
exit;
?>
