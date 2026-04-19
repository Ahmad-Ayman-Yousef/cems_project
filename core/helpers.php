<?php
// Shared functions

// This is to stop the CSRF attack using a CSRF token
// This is a random token the server checks the token if it matches then ok if not then the fake request gets rejected
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) { // if no token is generated
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // generate a token (random hex 32B)
    }
    return $_SESSION['csrf_token']; // Return either the generated token or the old one
}

// This function is called at the top of every POST and it returns nothing
function csrf_verify(): void {
    $token = $_POST['_csrf_token'] ?? ''; // Read the token that was submited with the form, if there is no token use an empty string
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) { // Compare the submitted token against the one stored. hash_equals is used not == because there is an attack where the attecker can guess the token by measuring how long it would take to compare
        http_response_code(403);
        die('Invalid CSRF token. Please go back and try again.');
        // if form token != the stored token error 403 and die
    }
}

// This function output a hidden HTML input field and gets the token and makes it safe to put in HTML 
function csrf_field(): string {
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

// This function takes 4 inputs (database connection, action name, optional detail message, optional user ID) 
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
