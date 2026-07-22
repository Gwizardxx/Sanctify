<?php
/**
 * Dashboard Page
 * 
 * Welcomes the logged-in user and displays summary statistics
 * with quick-action navigation cards.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Dashboard';
$page_subtitle = 'Your overview at a glance';
$current_page = 'dashboard';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Fetch user details
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

// Fetch total submissions by this user
$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM contact_submissions WHERE user_id = :user_id');
$stmt->execute([':user_id' => $user_id]);
$my_submissions = $stmt->fetch()['total'];

// Fetch total submissions (all users)
$stmt = $pdo->query('SELECT COUNT(*) as total FROM contact_submissions');
$total_submissions = $stmt->fetch()['total'];

// Fetch latest submission date
$stmt = $pdo->prepare(
    'SELECT submitted_at FROM contact_submissions WHERE user_id = :user_id ORDER BY submitted_at DESC LIMIT 1'
);
$stmt->execute([':user_id' => $user_id]);
$latest = $stmt->fetch();
$latest_date = $latest ? date('M j, Y', strtotime($latest['submitted_at'])) : 'No submissions yet';

// Total registered users
$stmt = $pdo->query('SELECT COUNT(*) as total FROM users');
$total_users = $stmt->fetch()['total'];

// Member since
$member_since = date('M j, Y', strtotime($user['created_at']));

require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome Banner -->
<div class="welcome-banner animate-fade-in-up">
    <h1>Welcome back, <span><?php echo sanitize_output($username); ?></span> 👋</h1>
    <p>Here's a quick overview of your activity and the system status. Manage your submissions, update your profile, or get in touch.</p>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card animate-fade-in-up delay-1">
        <div class="stat-icon green">📬</div>
        <div class="stat-value"><?php echo (int)$my_submissions; ?></div>
        <div class="stat-label">My Submissions</div>
    </div>
    <div class="stat-card animate-fade-in-up delay-2">
        <div class="stat-icon blue">📊</div>
        <div class="stat-value"><?php echo (int)$total_submissions; ?></div>
        <div class="stat-label">Total Submissions</div>
    </div>
    <div class="stat-card animate-fade-in-up delay-3">
        <div class="stat-icon purple">👥</div>
        <div class="stat-value"><?php echo (int)$total_users; ?></div>
        <div class="stat-label">Registered Users</div>
    </div>
    <div class="stat-card animate-fade-in-up delay-4">
        <div class="stat-icon amber">📅</div>
        <div class="stat-value" style="font-size: 1.25rem;"><?php echo sanitize_output($member_since); ?></div>
        <div class="stat-label">Member Since</div>
    </div>
</div>

<!-- Quick Actions -->
<h3 class="section-title animate-fade-in-up delay-3">Quick Actions</h3>
<div class="quick-actions">
    <a href="profile.php" class="quick-action-card animate-fade-in-up delay-3">
        <div class="action-icon" style="background: rgba(124, 58, 237, 0.1); color: #7c3aed;">👤</div>
        <h3>View Profile</h3>
        <p>Check and review your account details and information.</p>
    </a>
    <a href="contact.php" class="quick-action-card animate-fade-in-up delay-4">
        <div class="action-icon" style="background: rgba(6, 214, 160, 0.1); color: #06d6a0;">✉️</div>
        <h3>Contact Us</h3>
        <p>Submit a new message, inquiry, or feedback to the team.</p>
    </a>
    <a href="submissions.php" class="quick-action-card animate-fade-in-up delay-5">
        <div class="action-icon" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">📋</div>
        <h3>View Submissions</h3>
        <p>Browse all past messages submitted through the contact form.</p>
    </a>
    <a href="info-hub.php" class="quick-action-card animate-fade-in-up delay-5">
        <div class="action-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">⚙️</div>
        <h3>Information Hub</h3>
        <p>Update your settings and explore system information.</p>
    </a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
