<?php
// any page that includes auth_check.php it has helpers.php automaticaly
require_once __DIR__ . '/helpers.php';

// we do this so the same codebase works on localhost and on the live server without editing any paths.
// this is to figure out the dashboard link for who is logged in
function project_root_url(): string {
    $parts = explode('/', trim(dirname($_SERVER['SCRIPT_NAME']), '/')); // split the path into an array
    $role_folders = ['admin', 'club', 'organizer', 'student', 'shared', 'core'];

    // this is to check if it's a known role
    // end($parts) looks at the last element of the array
    if (in_array(end($parts), $role_folders)) {
        array_pop($parts);
    }

    $root = '/' . implode('/', $parts); // join back the '/' and add the leading '/'
    return rtrim($root, '/'); // this is for the double '//'
}

// check the userid to see if someone is logged in
// if it is empty (no session) redirect to index.php
// stops FORCED BROWSING
function require_auth(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . project_root_url() . '/index.php');
        exit;
    }
}

// checks if anyone is logged in 1st by using require_auth() if ok then next
// then it checks the user role if the role matches one of the stored roles then ok pass 
// if not then throw unauthorized access error
function require_role($roles): void {
    require_auth();
    $roles = (array) $roles; // converting it into an array without it we would be passing a string into an array

    if (!in_array($_SESSION['user_role'] ?? '', $roles, true)) { // (... ?? '') this prevents the PHP warning (undefined index) and a null ('') would never pass so it is safe
        header('Location: ' . project_root_url() . '/index.php?error=Unauthorized+access');
        exit;
    }
}
?>
