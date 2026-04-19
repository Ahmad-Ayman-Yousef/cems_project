<?php
/**
 * auth_check.php — Role-based access guards
 * Include this AFTER session_start() and require_once 'db.php'
 */
require_once __DIR__ . '/helpers.php';

/**
 * Require any authenticated user. Redirect to login if not logged in.
 */
function project_root_url(): string {
    $parts = explode('/', trim(dirname($_SERVER['SCRIPT_NAME']), '/'));
    $role_folders = ['admin', 'club', 'organizer', 'student', 'shared', 'core'];
    if (in_array(end($parts), $role_folders)) {
        array_pop($parts);
    }
    $root = '/' . implode('/', $parts);
    return rtrim($root, '/');
}

function require_auth(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . project_root_url() . '/index.php');
        exit;
    }
}

/**
 * Require a specific role (or array of roles).
 * Redirects to login with an error if not authorized.
 *
 * @param string|array $roles
 */
function require_role($roles): void {
    require_auth();
    $roles = (array) $roles;
    if (!in_array($_SESSION['user_role'] ?? '', $roles, true)) {
        header('Location: ' . project_root_url() . '/index.php?error=Unauthorized+access');
        exit;
    }
}
?>
