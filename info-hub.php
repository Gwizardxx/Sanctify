<?php
/**
 * Information Hub & Settings Page
 * 
 * Includes theme toggle preference, profile settings, and system statistics.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Information Hub & Settings';
$page_subtitle = 'Theme controls, profile settings, and platform diagnostics';
$current_page = 'info-hub';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// AJAX Theme Update handler
if (is_post() && isset($_POST['action']) && $_POST['action'] === 'update_theme') {
    $new_theme = $_POST['theme'] === 'light' ? 'light' : 'dark';
    $_SESSION['theme'] = $new_theme;
    $stmt = $pdo->prepare('UPDATE users SET theme_preference = :t WHERE id = :id');
    $stmt->execute([':t' => $new_theme, ':id' => $user_id]);
    echo json_encode(['status' => 'success']);
    exit;
}

// Fetch user data
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

$errors = [];

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $display_name = trim($_POST['display_name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $theme_preference = $_POST['theme_preference'] ?? 'dark';

        if (empty($display_name)) {
            $errors[] = 'Display name is required.';
        }

        if (empty($errors)) {
            $_SESSION['display_name'] = $display_name;
            $_SESSION['theme'] = $theme_preference;

            $stmt = $pdo->prepare(
                'UPDATE users SET display_name = :d, bio = :b, theme_preference = :t WHERE id = :id'
            );
            $stmt->execute([
                ':d' => $display_name,
                ':b' => $bio,
                ':t' => $theme_preference,
                ':id' => $user_id,
            ]);

            flash('success', 'Profile and theme settings saved successfully!');
            redirect('info-hub.php');
        }
    }
}

// Diagnostics
$stmt = $pdo->query('SELECT COUNT(*) as total FROM users');
$total_users = $stmt->fetch()['total'];

$stmt = $pdo->query('SELECT COUNT(*) as total FROM contact_submissions');
$total_submissions = $stmt->fetch()['total'];

$stmt = $pdo->query('SELECT COUNT(*) as total FROM events');
$total_events = $stmt->fetch()['total'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Theme & Profile Settings -->
<div class="card animate-fade-in-up mb-xl" style="max-width: 760px; margin: 0 auto 2rem auto;">
    <div class="card-header">
        <div>
            <h3 class="card-title">⚙️ Preferences & Profile Settings</h3>
            <p class="card-subtitle">Toggle your visual theme and customize your public display profile.</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <span class="alert-message">
                <?php foreach ($errors as $e): echo sanitize_output($e) . '<br>'; endforeach; ?>
            </span>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>

    <form method="POST" action="info-hub.php" id="settingsForm">
        <?php echo csrf_field(); ?>

        <!-- Theme Toggle Choice -->
        <div class="form-group mb-xl">
            <label style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">
                Visual Theme Selection
            </label>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <label style="background: rgba(13, 20, 36, 0.8); border: 2px solid var(--accent-blue); padding: 1rem; border-radius: var(--radius-md); cursor: pointer; display: flex; align-items: center; gap: 12px;">
                    <input type="radio" name="theme_preference" value="dark" <?php echo ($user['theme_preference'] ?? 'dark') === 'dark' ? 'checked' : ''; ?> onchange="setTheme('dark')">
                    <div>
                        <strong style="color: white;">🌙 Dark Glass (Default)</strong>
                        <div style="font-size: 0.8rem; color: #94a3b8;">Blue, Black, White glass aesthetic</div>
                    </div>
                </label>

                <label style="background: rgba(255, 255, 255, 0.85); border: 2px solid var(--accent-blue); padding: 1rem; border-radius: var(--radius-md); cursor: pointer; display: flex; align-items: center; gap: 12px;">
                    <input type="radio" name="theme_preference" value="light" <?php echo ($user['theme_preference'] ?? 'dark') === 'light' ? 'checked' : ''; ?> onchange="setTheme('light')">
                    <div>
                        <strong style="color: #0f172a;">☀️ Light Glass</strong>
                        <div style="font-size: 0.8rem; color: #475569;">Cool white and blue glass theme</div>
                    </div>
                </label>
            </div>
        </div>

        <div class="form-group">
            <label for="display_name">Display Name</label>
            <input 
                type="text" 
                id="display_name" 
                name="display_name" 
                class="form-control" 
                value="<?php echo sanitize_output($user['display_name'] ?? ''); ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="bio">Profile Bio</label>
            <textarea 
                id="bio" 
                name="bio" 
                class="form-control" 
                rows="4" 
                placeholder="Tell the community a bit about yourself..."
            ><?php echo sanitize_output($user['bio'] ?? ''); ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-lg">
            Save Preferences
        </button>
    </form>
</div>

<!-- System Diagnostics -->
<div class="card animate-fade-in-up delay-2" style="max-width: 760px; margin: 0 auto;">
    <div class="card-header">
        <div>
            <h3 class="card-title">🖥️ Platform Diagnostics</h3>
            <p class="card-subtitle">Technical specifications and active counts.</p>
        </div>
    </div>

    <div class="profile-details">
        <div class="profile-field">
            <div class="profile-field-label">Platform Name</div>
            <div class="profile-field-value">Sanctify</div>
        </div>
        <div class="profile-field">
            <div class="profile-field-label">App Version</div>
            <div class="profile-field-value"><?php echo sanitize_output(APP_VERSION); ?></div>
        </div>
        <div class="profile-field">
            <div class="profile-field-label">PHP Version</div>
            <div class="profile-field-value"><?php echo sanitize_output(phpversion()); ?></div>
        </div>
        <div class="profile-field">
            <div class="profile-field-label">Database</div>
            <div class="profile-field-value">MySQL (InnoDB)</div>
        </div>
        <div class="profile-field">
            <div class="profile-field-label">Total Registered Users</div>
            <div class="profile-field-value"><?php echo (int)$total_users; ?></div>
        </div>
        <div class="profile-field">
            <div class="profile-field-label">Total Events Scheduled</div>
            <div class="profile-field-value"><?php echo (int)$total_events; ?></div>
        </div>
        <div class="profile-field">
            <div class="profile-field-label">Total Submissions</div>
            <div class="profile-field-value"><?php echo (int)$total_submissions; ?></div>
        </div>
        <div class="profile-field">
            <div class="profile-field-label">Server Time</div>
            <div class="profile-field-value"><?php echo date('Y-m-d H:i:s'); ?></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
