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
    // http_x_...r this is the real ip when the server is behind a proxy remote_addr is the fallback direct connection
    // This is stored so the admin can see where actions came from.   
    // we try the 1st if null then the 2nd if again null then null
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
    $stmt = $pdo->prepare(
        "INSERT INTO system_logs (user_id, action, detail, ip_address) VALUES (?, ?, ?, ?)" // the ???? prevents SQL injection they get replaced safly by real values
    );
    $stmt->execute([$user_id, $action, $detail, $ip]); // passing in the actual values to replace ?
}

// send an HTTP header telling it: go to a different URL
// this is just a convenience wrapper
function redirect(string $url): void {
    header("Location: $url");
    exit;
}
// we do this so the same codebase works on localhost and on the live server without editing any paths.
// this is to figure out the dashboard link for who is logged in
if (!function_exists('dashboard_url')) { // to prevent function already declared crash
    function dashboard_url(): string {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'); // remove any slashes from the path of the currently running PHP file dirname to get only the folder part
        $parts = explode('/', trim($base, '/')); // split the path into an array
        $role_folders = ['admin', 'club', 'organizer', 'student', 'shared', 'core'];

        // this is to check if it's a known role
        // end($parts) looks at the last element of the array
        if (in_array(end($parts), $role_folders)) {
            array_pop($parts); // remove the last element 
        }

        $root = '/' . implode('/', $parts); // join back the '/' and add the leading '/'
        $root = rtrim($root, '/'); // this is for the double '//'

        // this is like a switch but matches what we have with the role dashboard of the user
        return match ($_SESSION['user_role'] ?? '') {
            'system_admin'    => $root . '/admin/dashboard.php',
            'club_admin'      => $root . '/club/dashboard.php',
            'event_organizer' => $root . '/organizer/dashboard.php',
            'student'         => $root . '/student/dashboard.php',
            default           => $root . '/index.php',
        };
    }
}

// basc input sanitization for user inputs removes the PHP or HTML tags
function clean(string $value): string {
    return trim(strip_tags($value));
}
?>
