<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role(['student', 'event_organizer', 'club_admin']);

$user_role = $_SESSION['user_role'];

// Determine the appropriate redirect base for this role
function cancel_base_redirect(string $role): string {
    $root = project_root_url();
    return match ($role) {
        'event_organizer' => $root . '/organizer/public_events.php',
        'club_admin'      => $root . '/organizer/public_events.php',
        default           => $root . '/student/my_events.php',
    };
}

$base = cancel_base_redirect($user_role);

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
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("DELETE FROM registrations WHERE event_id = ? AND user_id = ?");
    $stmt->execute([$event_id, $user_id]);

    if ($stmt->rowCount() > 0) {
        $pdo->prepare("UPDATE events SET capacity = capacity + 1 WHERE id = ?")->execute([$event_id]);
        log_action($pdo, 'cancel_registration', "User $user_id (role: $user_role) cancelled event $event_id", $user_id);
    }

    $pdo->commit();
    redirect($base . '?msg=cancelled');

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    redirect($base . '?msg=error');
}
?>
