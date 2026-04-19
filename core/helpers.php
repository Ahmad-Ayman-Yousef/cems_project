<?php
// Shared functions

// This is to stop the CSRF attack using a CSRF token
// This is a random token the server checks the token if it matches then ok if not then the fake request gets rejected
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate that the POSTed _csrf_token matches the session token.
 * Call at the top of every POST handler. Dies on failure.
 */
function csrf_verify(): void {
    $token = $_POST['_csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token. Please go back and try again.');
    }
}

/**
 * Render a hidden CSRF input field — embed inside every <form>.
 */
function csrf_field(): string {
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/**
 * Write an entry to the system_logs table.
 *
 * @param PDO    $pdo
 * @param string $action   Short action name, e.g. 'login', 'create_event'
 * @param string $detail   Human-readable detail string
 * @param int|null $user_id Authenticated user ID (null if unauthenticated)
 */
function log_action(PDO $pdo, string $action, string $detail = '', ?int $user_id = null): void {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
    $stmt = $pdo->prepare(
        "INSERT INTO system_logs (user_id, action, detail, ip_address) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$user_id, $action, $detail, $ip]);
}

/**
 * Redirect to a URL with an optional query parameter message.
 */
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

/**
 * Return the home dashboard URL for the currently logged-in user's role.
 * Falls back to index.php if no session exists.
 */
if (!function_exists('dashboard_url')) {
    function dashboard_url(): string {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        // Walk up until we reach the project root (the folder containing index.php)
        // We detect root as the folder that does NOT end in a role subfolder
        $parts = explode('/', trim($base, '/'));
        // Find the project root by stripping the last segment if it's a role folder
        $role_folders = ['admin', 'club', 'organizer', 'student', 'shared', 'core'];
        if (in_array(end($parts), $role_folders)) {
            array_pop($parts);
        }
        $root = '/' . implode('/', $parts);
        $root = rtrim($root, '/');
        return match ($_SESSION['user_role'] ?? '') {
            'system_admin'    => $root . '/admin/dashboard.php',
            'club_admin'      => $root . '/club/dashboard.php',
            'event_organizer' => $root . '/organizer/dashboard.php',
            'student'         => $root . '/student/dashboard.php',
            default           => $root . '/index.php',
        };
    }
}

/**
 * Sanitize a string — trim and strip tags.
 */
function clean(string $value): string {
    return trim(strip_tags($value));
}
?>
