<?php
/**
 * Profile Page
 * 
 * Displays user account details retrieved from the MySQL database.
 * All output is sanitized to prevent XSS.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Profile';
$page_subtitle = 'Your account details';
$current_page = 'profile';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Fetch full user details from the database
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

if (!$user) {
    flash('error', 'User not found.');
    redirect('dashboard.php');
}

// Get submission count for this user
$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM contact_submissions WHERE user_id = :user_id');
$stmt->execute([':user_id' => $user_id]);
$submission_count = $stmt->fetch()['total'];

$display_name = $user['display_name'] ?: $user['username'];
$user_initial = strtoupper(substr($display_name, 0, 1));
$member_since = date('F j, Y \a\t g:i A', strtotime($user['created_at']));

require_once __DIR__ . '/includes/header.php';
?>

<div class="card animate-fade-in-up">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-avatar"><?php echo $user_initial; ?></div>
        <div class="profile-info">
            <h2><?php echo sanitize_output($display_name); ?></h2>
            <p>@<?php echo sanitize_output($user['username']); ?> &middot; Member since <?php echo sanitize_output($member_since); ?></p>
            <div style="margin-top: 0.5rem; display: flex; gap: 0.5rem;">
                <span class="badge badge-success">Active</span>
                <span class="badge badge-info"><?php echo (int)$submission_count; ?> Submissions</span>
            </div>
        </div>
    </div>

    <!-- Profile Details Grid -->
    <div class="profile-details">
        <div class="profile-field animate-fade-in-up delay-1">
            <div class="profile-field-label">Username</div>
            <div class="profile-field-value"><?php echo sanitize_output($user['username']); ?></div>
        </div>

        <div class="profile-field animate-fade-in-up delay-2">
            <div class="profile-field-label">Email Address</div>
            <div class="profile-field-value"><?php echo sanitize_output($user['email']); ?></div>
        </div>

        <div class="profile-field animate-fade-in-up delay-3">
            <div class="profile-field-label">Display Name</div>
            <div class="profile-field-value"><?php echo sanitize_output($display_name); ?></div>
        </div>

        <div class="profile-field animate-fade-in-up delay-4">
            <div class="profile-field-label">Account Created</div>
            <div class="profile-field-value"><?php echo sanitize_output($member_since); ?></div>
        </div>

        <div class="profile-field animate-fade-in-up delay-5" style="grid-column: 1 / -1;">
            <div class="profile-field-label">Bio</div>
            <div class="profile-field-value">
                <?php echo sanitize_output($user['bio'] ?: 'No bio set. Visit the Information Hub to add one.'); ?>
            </div>
        </div>
    </div>

    <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
        <a href="info-hub.php" class="btn btn-primary">Edit Profile</a>
        <a href="contact.php" class="btn btn-secondary">Contact Us</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
