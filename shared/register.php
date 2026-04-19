<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role(['student', 'event_organizer', 'club_admin']);

$user_role = $_SESSION['user_role'];

// Determine the appropriate redirect base for this role
function base_redirect(string $role): string {
    $root = project_root_url();
    return match ($role) {
        'event_organizer' => $root . '/organizer/public_events.php',
        'club_admin'      => $root . '/club/dashboard.php',
        default           => $root . '/student/dashboard.php',
    };
}

$base = base_redirect($user_role);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($base);
}

csrf_verify();

$event_id = (int)($_POST['event_id'] ?? 0);
$user_id  = (int)$_SESSION['user_id'];

if ($event_id <= 0) {
    redirect($base);
}

try {
    // Check duplicate registration
    $check = $pdo->prepare("SELECT id FROM registrations WHERE user_id = ? AND event_id = ?");
    $check->execute([$user_id, $event_id]);
    if ($check->rowCount() > 0) {
        redirect($base . '?msg=already_registered');
    }

    // Fetch event and check capacity — lock the row for update
    $pdo->beginTransaction();
    $cap_stmt = $pdo->prepare("SELECT capacity FROM events WHERE id = ? AND status = 'published' FOR UPDATE");
    $cap_stmt->execute([$event_id]);
    $event = $cap_stmt->fetch();

    if (!$event) {
        $pdo->rollBack();
        redirect($base);
    }

    // Only block if capacity is set (not null) AND has run out
    if ($event['capacity'] !== null && (int)$event['capacity'] <= 0) {
        $pdo->rollBack();
        redirect($base . '?msg=full');
    }

    $pdo->prepare("INSERT INTO registrations (user_id, event_id) VALUES (?, ?)")->execute([$user_id, $event_id]);
    $pdo->prepare("UPDATE events SET capacity = capacity - 1 WHERE id = ?")->execute([$event_id]);
    $pdo->commit();

    log_action($pdo, 'register_event', "User $user_id (role: $user_role) registered for event $event_id", $user_id);
    redirect($base . '?msg=success');

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    redirect($base . '?msg=error');
}
?>
