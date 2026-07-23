<?php
/**
 * Events Directory & Manager
 * 
 * Displays community and organizational events.
 * Admins have full privileges to create, edit, and delete events.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Events Directory';
$page_subtitle = 'Discover community events or manage schedules';
$current_page = 'events';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$is_admin_user = is_admin();

// ---- Handle Admin Actions (Create / Delete Event) ----
if (is_post()) {
    $action = $_POST['action'] ?? '';

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        flash('error', 'Invalid token. Please try again.');
        redirect('events.php');
    }

    if ($action === 'create_event' && $is_admin_user) {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? 'Virtual');
        $event_date = $_POST['event_date'] ?? '';
        $status = $_POST['status'] ?? 'upcoming';

        if (empty($title) || empty($description) || empty($event_date)) {
            flash('error', 'Event title, description, and date are required.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO events (title, description, location, event_date, status, created_by) VALUES (:t, :d, :l, :ed, :s, :c)');
            $stmt->execute([
                ':t'  => $title,
                ':d'  => $description,
                ':l'  => $location,
                ':ed' => date('Y-m-d H:i:s', strtotime($event_date)),
                ':s'  => $status,
                ':c'  => $user_id
            ]);

            log_activity($pdo, $user_id, 'Admin created event: ' . $title);
            flash('success', 'Event "' . sanitize_output($title) . '" created successfully!');
            redirect('events.php');
        }
    }

    if ($action === 'delete_event' && $is_admin_user) {
        $event_id = (int)($_POST['event_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute([':id' => $event_id]);

        log_activity($pdo, $user_id, 'Admin deleted event ID ' . $event_id);
        flash('success', 'Event removed.');
        redirect('events.php');
    }

    if ($action === 'rsvp') {
        $event_id = (int)($_POST['event_id'] ?? 0);
        flash('success', 'You have registered interest for this event!');
        redirect('events.php');
    }
}

// Fetch events
$stmt = $pdo->query('SELECT e.*, u.username as creator FROM events e JOIN users u ON e.created_by = u.id ORDER BY e.event_date ASC');
$events = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($is_admin_user): ?>
    <!-- Admin Creation Panel -->
    <div class="card animate-fade-in-up mb-xl">
        <div class="card-header">
            <div>
                <h3 class="card-title">📅 Create New Event (Admin Privilege)</h3>
                <p class="card-subtitle">Schedule a community workshop, summit, or internal session.</p>
            </div>
        </div>

        <form method="POST" action="events.php" id="createEventForm">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create_event">

            <div class="form-row">
                <div class="form-group">
                    <label for="title">Event Title</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Sanctify Tech Summit 2026" required>
                </div>

                <div class="form-group">
                    <label for="location">Location / Platform</label>
                    <input type="text" id="location" name="location" class="form-control" placeholder="e.g. Main Auditorium or Zoom Link" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="event_date">Event Date & Time</label>
                    <input type="datetime-local" id="event_date" name="event_date" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="status">Initial Status</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="upcoming">Upcoming</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="description">Event Description</label>
                <textarea id="description" name="description" class="form-control" rows="3" placeholder="Describe the topics, speakers, and agenda..." required></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">
                Publish Event
            </button>
        </form>
    </div>
<?php endif; ?>

<div class="card animate-fade-in-up">
    <div class="card-header">
        <div>
            <h3 class="card-title">Events Schedule</h3>
            <p class="card-subtitle"><?php echo count($events); ?> event(s) listed</p>
        </div>
    </div>

    <?php if (!empty($events)): ?>
        <div class="events-grid">
            <?php foreach ($events as $evt): ?>
                <div class="event-card animate-fade-in-up">
                    <div>
                        <div class="event-date-tag">
                            <span>📅</span>
                            <?php echo date('M j, Y \a\t g:i A', strtotime($evt['event_date'])); ?>
                            &middot;
                            <?php echo render_status_badge($evt['status']); ?>
                        </div>
                        <h4 class="event-title"><?php echo sanitize_output($evt['title']); ?></h4>
                        <div class="event-meta">
                            <span>📍 <?php echo sanitize_output($evt['location']); ?></span>
                            <span>&middot;</span>
                            <span>By @<?php echo sanitize_output($evt['creator']); ?></span>
                        </div>
                        <p class="event-desc"><?php echo sanitize_output($evt['description']); ?></p>
                    </div>

                    <div style="display: flex; gap: 8px; margin-top: 1rem; align-items: center; justify-content: space-between;">
                        <form method="POST" action="events.php">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="rsvp">
                            <input type="hidden" name="event_id" value="<?php echo (int)$evt['id']; ?>">
                            <button type="submit" class="btn btn-primary btn-sm">RSVP / Register</button>
                        </form>

                        <?php if ($is_admin_user): ?>
                            <form method="POST" action="events.php" onsubmit="return confirm('Delete this event?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_event">
                                <input type="hidden" name="event_id" value="<?php echo (int)$evt['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="table-empty">
            <p style="font-size: 2rem;">📅</p>
            <p>No events scheduled yet.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
