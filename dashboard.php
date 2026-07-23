<?php
/**
 * Dashboard Page
 * 
 * Main landing overview displaying statistics, quick action cards,
 * upcoming events, and admin request approval queues.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Dashboard';
$page_subtitle = 'Your overview at a glance';
$current_page = 'dashboard';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$is_admin_user = is_admin();

// Fetch user details
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

// Fetch submission metrics
$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM contact_submissions WHERE user_id = :user_id');
$stmt->execute([':user_id' => $user_id]);
$my_submissions = $stmt->fetch()['total'];

$stmt = $pdo->query('SELECT COUNT(*) as total FROM contact_submissions');
$total_submissions = $stmt->fetch()['total'];

$stmt = $pdo->query('SELECT COUNT(*) as total FROM contact_submissions WHERE status = "pending"');
$pending_requests = $stmt->fetch()['total'];

// Total registered users
$stmt = $pdo->query('SELECT COUNT(*) as total FROM users');
$total_users = $stmt->fetch()['total'];

// Upcoming events
$stmt = $pdo->query('SELECT * FROM events WHERE event_date >= NOW() ORDER BY event_date ASC LIMIT 3');
$upcoming_events = $stmt->fetchAll();

$member_since = date('M j, Y', strtotime($user['created_at']));

require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome Banner -->
<div class="welcome-banner animate-fade-in-up">
    <h1>Welcome back, <span><?php echo sanitize_output($user['display_name'] ?: $username); ?></span> 👋</h1>
    <p>Sanctify portal connects all your requests, community events, and security management in a modern glassmorphic dashboard.</p>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card animate-fade-in-up delay-1">
        <div class="stat-icon blue">📬</div>
        <div class="stat-value"><?php echo (int)$my_submissions; ?></div>
        <div class="stat-label">My Submissions</div>
    </div>
    
    <div class="stat-card animate-fade-in-up delay-2">
        <div class="stat-icon cyan">📅</div>
        <div class="stat-value"><?php echo count($upcoming_events); ?></div>
        <div class="stat-label">Upcoming Events</div>
    </div>

    <div class="stat-card animate-fade-in-up delay-3">
        <div class="stat-icon green">👥</div>
        <div class="stat-value"><?php echo (int)$total_users; ?></div>
        <div class="stat-label">Registered Members</div>
    </div>

    <?php if ($is_admin_user): ?>
        <div class="stat-card animate-fade-in-up delay-4">
            <div class="stat-icon amber">⏳</div>
            <div class="stat-value"><?php echo (int)$pending_requests; ?></div>
            <div class="stat-label">Pending Requests (Admin)</div>
        </div>
    <?php else: ?>
        <div class="stat-card animate-fade-in-up delay-4">
            <div class="stat-icon amber">🛡️</div>
            <div class="stat-value" style="font-size: 1.25rem;">Member</div>
            <div class="stat-label">Access Level</div>
        </div>
    <?php endif; ?>
</div>

<!-- Upcoming Events Section -->
<?php if (!empty($upcoming_events)): ?>
    <h3 class="section-title animate-fade-in-up delay-3" style="margin-bottom: 1rem;">Upcoming Community Events</h3>
    <div class="events-grid mb-xl animate-fade-in-up delay-3">
        <?php foreach ($upcoming_events as $evt): ?>
            <div class="event-card">
                <div>
                    <div class="event-date-tag">
                        <span>📅</span> <?php echo date('M j, Y \a\t g:i A', strtotime($evt['event_date'])); ?>
                    </div>
                    <h4 class="event-title"><?php echo sanitize_output($evt['title']); ?></h4>
                    <div class="event-meta">📍 <?php echo sanitize_output($evt['location']); ?></div>
                    <p class="event-desc"><?php echo sanitize_output($evt['description']); ?></p>
                </div>
                <a href="events.php" class="btn btn-secondary btn-sm" style="margin-top: 1rem; text-align: center;">View Event Details</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Quick Actions Grid -->
<h3 class="section-title animate-fade-in-up delay-3" style="margin-bottom: 1rem;">Quick Actions</h3>
<div class="quick-actions">
    <a href="events.php" class="quick-action-card animate-fade-in-up delay-3">
        <div class="action-icon" style="background: rgba(0, 242, 254, 0.15); color: var(--accent-cyan);">📅</div>
        <h3>Events Directory</h3>
        <p>Browse, RSVP, or schedule community and corporate events.</p>
    </a>

    <a href="contact.php" class="quick-action-card animate-fade-in-up delay-4">
        <div class="action-icon" style="background: rgba(59, 130, 246, 0.15); color: var(--accent-blue-light);">✉️</div>
        <h3>Submit Request</h3>
        <p>Send a message or request approval from administrators.</p>
    </a>

    <a href="submissions.php" class="quick-action-card animate-fade-in-up delay-4">
        <div class="action-icon" style="background: rgba(16, 185, 129, 0.15); color: #34d399;">📋</div>
        <h3>My Submissions</h3>
        <p>Track request status and review past contact messages.</p>
    </a>

    <a href="info-hub.php" class="quick-action-card animate-fade-in-up delay-5">
        <div class="action-icon" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24;">⚙️</div>
        <h3>Settings & Hub</h3>
        <p>Toggle theme, edit profile details, and review system specs.</p>
    </a>

    <?php if ($is_admin_user): ?>
        <a href="admin.php" class="quick-action-card animate-fade-in-up delay-5" style="border-color: var(--accent-cyan);">
            <div class="action-icon" style="background: rgba(59, 130, 246, 0.2); color: #ffffff;">🛡️</div>
            <h3>Admin Privileges</h3>
            <p>Create accounts, assign roles, and approve user requests.</p>
        </a>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
