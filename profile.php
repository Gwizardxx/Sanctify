<?php
/**
 * User Profile Page
 * 
 * Displays account profile details, role status, and member activity.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'User Profile';
$page_subtitle = 'Your account details and activity';
$current_page = 'profile';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

if (!$user) {
    flash('error', 'User account not found.');
    redirect('dashboard.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM contact_submissions WHERE user_id = :user_id');
$stmt->execute([':user_id' => $user_id]);
$submission_count = $stmt->fetch()['total'];

$display_name = $user['display_name'] ?: $user['username'];
$user_initial = strtoupper(substr($display_name, 0, 1));
$member_since = date('F j, Y', strtotime($user['created_at']));
$user_role_label = $user['role'] === 'admin' ? 'Administrator' : 'Member';

require_once __DIR__ . '/includes/header.php';
?>

<div class="card animate-fade-in-up" style="max-width: 760px; margin: 0 auto;">
    <div class="profile-header">
        <div class="profile-avatar"><?php echo $user_initial; ?></div>
        <div class="profile-info">
            <h2 style="font-size: 1.5rem; color: var(--text-primary); font-weight: 700;"><?php echo sanitize_output($display_name); ?></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">
                @<?php echo sanitize_output($user['username']); ?> &middot; Joined <?php echo sanitize_output($member_since); ?>
            </p>
            <div style="margin-top: 8px; display: flex; gap: 8px; align-items: center;">
                <?php if ($user['role'] === 'admin'): ?>
                    <span class="badge badge-info">🛡️ Administrator Privileges</span>
                <?php else: ?>
                    <span class="badge badge-success">✓ Active Member</span>
                <?php endif; ?>
                <span class="badge badge-warning"><?php echo (int)$submission_count; ?> Submissions</span>
            </div>
        </div>
    </div>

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
            <div class="profile-field-label">Account Role</div>
            <div class="profile-field-value"><?php echo sanitize_output($user_role_label); ?></div>
        </div>

        <div class="profile-field animate-fade-in-up delay-4">
            <div class="profile-field-label">Theme Preference</div>
            <div class="profile-field-value"><?php echo ucfirst(sanitize_output($user['theme_preference'] ?? 'dark')); ?> Glass</div>
        </div>

        <div class="profile-field animate-fade-in-up delay-5" style="grid-column: 1 / -1;">
            <div class="profile-field-label">Bio</div>
            <div class="profile-field-value">
                <?php echo sanitize_output($user['bio'] ?: 'No bio provided yet. Visit Settings to update.'); ?>
            </div>
        </div>
    </div>

    <div style="margin-top: 1.75rem; display: flex; gap: 1rem;">
        <a href="info-hub.php" class="btn btn-primary">Edit Profile & Theme</a>
        <a href="contact.php" class="btn btn-secondary">Submit New Request</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
