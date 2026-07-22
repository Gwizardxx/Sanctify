<?php
/**
 * Information Hub Page
 * 
 * User settings/preferences form (display name, bio) and system information.
 * Demonstrates form interactions and additional database operations.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Information Hub';
$page_subtitle = 'Settings & system information';
$current_page = 'info-hub';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

$errors = [];

if (is_post()) {
    // Verify CSRF token
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $display_name = trim($_POST['display_name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        // ---- Validation ----
        if (empty($display_name)) {
            $errors[] = 'Display name is required.';
        } elseif (strlen($display_name) > 100) {
            $errors[] = 'Display name must not exceed 100 characters.';
        }

        if (strlen($bio) > 500) {
            $errors[] = 'Bio must not exceed 500 characters.';
        }

        // ---- Update ----
        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'UPDATE users SET display_name = :display_name, bio = :bio WHERE id = :id'
            );
            $stmt->execute([
                ':display_name' => $display_name,
                ':bio'          => $bio,
                ':id'           => $user_id,
            ]);

            // Update session username display if needed
            flash('success', 'Profile settings updated successfully!');
            redirect('info-hub.php');
        } else {
            // Override user data with submitted values for re-population
            $user['display_name'] = $display_name;
            $user['bio'] = $bio;
        }
    }
}

// System statistics
$stmt = $pdo->query('SELECT COUNT(*) as total FROM users');
$total_users = $stmt->fetch()['total'];

$stmt = $pdo->query('SELECT COUNT(*) as total FROM contact_submissions');
$total_submissions = $stmt->fetch()['total'];

$stmt = $pdo->query('SELECT submitted_at FROM contact_submissions ORDER BY submitted_at DESC LIMIT 1');
$latest_submission = $stmt->fetch();
$latest_date = $latest_submission ? date('M j, Y \a\t g:i A', strtotime($latest_submission['submitted_at'])) : 'N/A';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Settings Form -->
<div class="card animate-fade-in-up mb-xl" style="max-width: 700px;">
    <div class="card-header">
        <div>
            <h3 class="card-title">Profile Settings</h3>
            <p class="card-subtitle">Update your display name and bio. These changes will be visible across the application.</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <span class="alert-message">
                <?php foreach ($errors as $error): ?>
                    <?php echo sanitize_output($error); ?><br>
                <?php endforeach; ?>
            </span>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>

    <form method="POST" action="info-hub.php" id="settingsForm" novalidate>
        <?php echo csrf_field(); ?>

        <div class="form-group">
            <label for="display_name">Display Name</label>
            <input 
                type="text" 
                id="display_name" 
                name="display_name" 
                class="form-control" 
                placeholder="Your display name"
                value="<?php echo sanitize_output($user['display_name'] ?? ''); ?>"
                maxlength="100"
                required
            >
        </div>

        <div class="form-group">
            <label for="bio">Bio</label>
            <textarea 
                id="bio" 
                name="bio" 
                class="form-control" 
                placeholder="Tell us a little about yourself (max 500 characters)..."
                rows="4"
                maxlength="500"
            ><?php echo sanitize_output($user['bio'] ?? ''); ?></textarea>
            <div class="form-error" id="bioCounter" style="color: var(--color-text-muted);">
                <?php echo strlen($user['bio'] ?? ''); ?>/500 characters
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg">
            Save Changes
        </button>
    </form>
</div>

<!-- System Information -->
<div class="card animate-fade-in-up delay-2">
    <div class="card-header">
        <div>
            <h3 class="card-title">System Information</h3>
            <p class="card-subtitle">Technical details and platform statistics.</p>
        </div>
    </div>

    <div class="info-grid">
        <div class="info-item">
            <div class="info-item-label">PHP Version</div>
            <div class="info-item-value"><?php echo sanitize_output(phpversion()); ?></div>
        </div>

        <div class="info-item">
            <div class="info-item-label">Server Time</div>
            <div class="info-item-value"><?php echo sanitize_output(date('g:i A')); ?></div>
        </div>

        <div class="info-item">
            <div class="info-item-label">Server Date</div>
            <div class="info-item-value"><?php echo sanitize_output(date('M j, Y')); ?></div>
        </div>

        <div class="info-item">
            <div class="info-item-label">App Version</div>
            <div class="info-item-value"><?php echo sanitize_output(APP_VERSION); ?></div>
        </div>

        <div class="info-item">
            <div class="info-item-label">Total Users</div>
            <div class="info-item-value"><?php echo (int)$total_users; ?></div>
        </div>

        <div class="info-item">
            <div class="info-item-label">Total Submissions</div>
            <div class="info-item-value"><?php echo (int)$total_submissions; ?></div>
        </div>

        <div class="info-item">
            <div class="info-item-label">Latest Submission</div>
            <div class="info-item-value" style="font-size: var(--font-size-sm);"><?php echo sanitize_output($latest_date); ?></div>
        </div>

        <div class="info-item">
            <div class="info-item-label">Database</div>
            <div class="info-item-value">MySQL</div>
        </div>
    </div>
</div>

<script>
    // Bio character counter
    const bioField = document.getElementById('bio');
    const bioCounter = document.getElementById('bioCounter');
    if (bioField && bioCounter) {
        bioField.addEventListener('input', function() {
            const count = this.value.length;
            bioCounter.textContent = count + '/500 characters';
            bioCounter.style.color = count > 450 
                ? (count >= 500 ? 'var(--color-error)' : 'var(--color-warning)') 
                : 'var(--color-text-muted)';
        });
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
