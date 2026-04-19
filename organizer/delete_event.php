<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role(['event_organizer', 'club_admin']);

if (!isset($_GET['id'])) {
    redirect('../index.php');
}

$event_id     = (int)$_GET['id'];
$organizer_id = (int)$_SESSION['user_id'];
$redirect_url = ($_SESSION['user_role'] === 'club_admin')
    ? project_root_url() . '/club/manage_events.php?msg=deleted'
    : project_root_url() . '/organizer/dashboard.php?msg=deleted';

// Verify ownership before deleting
$check = $pdo->prepare("SELECT id, title FROM events WHERE id = ? AND organizer_id = ?");
$check->execute([$event_id, $organizer_id]);
$ev = $check->fetch();

if (!$ev) {
    http_response_code(403);
    die("Error: Event not found or access denied.");
}

try {
    // Delete child records explicitly (belt-and-suspenders in case FK checks are off)
    $pdo->prepare("DELETE FROM event_feedback WHERE event_id = ?")->execute([$event_id]);
    $pdo->prepare("DELETE FROM registrations WHERE event_id = ?")->execute([$event_id]);
    $pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$event_id]);
    log_action($pdo, 'delete_event', "Deleted event ID $event_id: {$ev['title']}", $organizer_id);
    redirect($redirect_url);
} catch (PDOException $e) {
    die("Error deleting event: " . $e->getMessage());
}
?>
