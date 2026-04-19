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
$back_link    = ($_SESSION['user_role'] === 'club_admin') ? '../club/manage_events.php' : '../organizer/dashboard.php';

// Fetch event — enforce ownership
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
$stmt->execute([$event_id, $organizer_id]);
$event = $stmt->fetch();

if (!$event) {
    http_response_code(403);
    die("Error: Event not found or access denied.");
}

// Ensure uploads directory exists
$upload_dir = dirname(__DIR__) . '/uploads/events/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $title       = clean($_POST['title']       ?? '');
    $description = trim($_POST['description']  ?? '');
    $location    = clean($_POST['location']    ?? '');
    $date        = $_POST['date']              ?? '';
    $capacity    = max(1, (int)($_POST['capacity'] ?? 50));
    $remove_media = !empty($_POST['remove_media']);

    // Visibility: club_admin can choose; event_organizer is always public
    if ($_SESSION['user_role'] === 'club_admin') {
        $visibility = in_array($_POST['visibility'] ?? '', ['public', 'members_only'])
            ? $_POST['visibility']
            : 'members_only';
    } else {
        $visibility = 'public';
    }

    if (empty($title) || empty($location) || empty($date)) {
        $msg = "<div class='alert alert-warning'>Please fill in all required fields.</div>";
    } elseif (strtotime($date) < time()) {
        $msg = "<div class='alert alert-warning'>Event date must be in the future.</div>";
    } else {
        // Resolve media_path
        $media_path = $event['media_path']; // keep existing by default

        // Handle removal first
        if ($remove_media && !empty($event['media_path'])) {
            $old_file = dirname(__DIR__) . '/' . $event['media_path'];
            if (is_file($old_file)) {
                @unlink($old_file);
            }
            $media_path = null;
        }

        // Handle new upload (overrides removal result if a new file is provided)
        $upload_error = '';
        if (!empty($_FILES['event_media']['name']) && $_FILES['event_media']['error'] === UPLOAD_ERR_OK) {
            $allowed_mime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $finfo        = new finfo(FILEINFO_MIME_TYPE);
            $mime         = $finfo->file($_FILES['event_media']['tmp_name']);

            if (!in_array($mime, $allowed_mime)) {
                $upload_error = "<div class='alert alert-warning'>Only JPEG, PNG, GIF, and WebP images are allowed.</div>";
            } else {
                $ext_map  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                $ext      = $ext_map[$mime];
                $filename = uniqid('ev_') . '.' . $ext;
                $dest     = $upload_dir . $filename;

                if (!move_uploaded_file($_FILES['event_media']['tmp_name'], $dest)) {
                    $upload_error = "<div class='alert alert-warning'>File upload failed. Please try again.</div>";
                } else {
                    // Delete old file if it exists and wasn't already removed
                    if (!$remove_media && !empty($event['media_path'])) {
                        $old_file = dirname(__DIR__) . '/' . $event['media_path'];
                        if (is_file($old_file)) {
                            @unlink($old_file);
                        }
                    }
                    $media_path = 'uploads/events/' . $filename; // stored relative to project root
                }
            }
        }

        if (!empty($upload_error)) {
            $msg = $upload_error;
        } else {
            try {
                // Reset to 'pending' so admin must re-approve after edits
                $pdo->prepare("UPDATE events SET title=?, description=?, location=?, event_date=?, capacity=?, visibility=?, media_path=?, status='pending' WHERE id=?")
                    ->execute([$title, $description, $location, $date, $capacity, $visibility, $media_path, $event_id]);

                log_action($pdo, 'edit_event', "Edited event ID $event_id: $title", $organizer_id);

                // Refresh event data for display
                $event = array_merge($event, [
                    'title'       => $title,
                    'description' => $description,
                    'location'    => $location,
                    'capacity'    => $capacity,
                    'event_date'  => $date,
                    'status'      => 'pending',
                    'visibility'  => $visibility,
                    'media_path'  => $media_path,
                ]);
                $msg = "<div class='alert alert-success'>Event updated! It is now pending re-approval.</div>";
            } catch (PDOException $e) {
                $msg = "<div class='alert alert-warning'>Database error. Please try again.</div>";
            }
        }
    }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Event | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav">
    <div class="nav-left">
      <a href="<?= $back_link ?>" class="btn-back">&larr; Back</a>
    </div>
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" style="display:flex;align-items:center;gap:8px;text-decoration:none;">
  <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect width="32" height="32" rx="8" fill="#6366f1"/>
    <path d="M20 10C20 10 17 8 14 8C10.686 8 8 10.686 8 14C8 17.314 10.686 20 14 20C17 20 19 18.5 20 17" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
    <circle cx="22" cy="14" r="2.5" fill="white"/>
    <path d="M13 24H19" stroke="white" stroke-width="2" stroke-linecap="round"/>
    <path d="M16 20V24" stroke="white" stroke-width="2" stroke-linecap="round"/>
  </svg>
  <span style="font-size:16px; font-weight:700; color:#1a1a2e; letter-spacing:-0.3px;">CEMS</span>
</a>
    </div>
    <div class="nav-right">
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container centered-container">
    <div class="form-card">
      <div class="form-header">
        <h1 class="form-title">Edit Event</h1>
        <p class="form-subtitle">Editing will reset this event to pending approval.</p>
      </div>

      <?= $msg ?>

      <form class="form" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="field">
          <label>Event Title</label>
          <input type="text" name="title" value="<?= htmlspecialchars($event['title']) ?>" required>
        </div>

        <div class="field">
          <label>Description</label>
          <textarea name="description" class="input-textarea"><?= htmlspecialchars($event['description'] ?? '') ?></textarea>
        </div>

        <div class="form-row-split">
          <div class="field">
            <label>Date &amp; Time</label>
            <input type="datetime-local" name="date"
                   value="<?= date('Y-m-d\TH:i', strtotime($event['event_date'])) ?>" required>
          </div>
          <div class="field">
            <label>Capacity</label>
            <input type="number" name="capacity" value="<?= (int)$event['capacity'] ?>" min="1">
          </div>
        </div>

        <div class="field">
          <label>Location</label>
          <input type="text" name="location" value="<?= htmlspecialchars($event['location']) ?>" required>
        </div>

        <div class="field">
          <label>Event Banner <span style="font-weight:normal;color:#64748b;">(optional, image only)</span></label>
          <?php if (!empty($event['media_path'])): ?>
            <div style="margin-bottom:10px;">
              <img src="<?= htmlspecialchars($event['media_path']) ?>"
                   style="max-height:120px; border-radius:8px; margin-bottom:8px; display:block;">
              <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.88rem;cursor:pointer;">
                <input type="checkbox" name="remove_media" value="1">
                Remove current banner
              </label>
            </div>
          <?php endif; ?>
          <input type="file" name="event_media" accept="image/*"
                 style="padding:6px 0; font-size:0.93rem;">
          <p style="font-size:0.82rem;color:#94a3b8;margin-top:4px;">Upload a new image to replace the current banner. Accepted formats: JPEG, PNG, GIF, WebP</p>
        </div>

        <?php if ($_SESSION['user_role'] === 'club_admin'): ?>
        <div class="field">
          <label>Visibility</label>
          <div class="select-wrapper">
            <select name="visibility">
              <option value="members_only" <?= ($event['visibility'] ?? 'members_only') === 'members_only' ? 'selected' : '' ?>>Members Only</option>
              <option value="public" <?= ($event['visibility'] ?? '') === 'public' ? 'selected' : '' ?>>Public &mdash; anyone can RSVP</option>
            </select>
          </div>
        </div>
        <?php endif; ?>

        <div class="form-actions">
          <a href="<?= $back_link ?>" class="btn-secondary">Cancel</a>
          <button type="submit" class="btn-primary">Save &amp; Resubmit</button>
        </div>
      </form>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
