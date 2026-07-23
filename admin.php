<?php
/**
 * Admin Management & Control Panel
 * 
 * Provides administrator privileges:
 * - Creating new user or admin accounts
 * - Managing user roles and accounts
 * - Approving or rejecting contact/submission requests
 * - Viewing system activity audit logs
 */

require_once __DIR__ . '/includes/auth.php';
require_admin(); // Security guard: Only administrators allowed

$page_title = 'Admin Privileges';
$page_subtitle = 'System administration, user creation, and request approvals';
$current_page = 'admin';

$pdo = getDBConnection();
$admin_id = $_SESSION['user_id'];
$errors = [];

// ---- Handle Post Actions ----
if (is_post()) {
    $action = $_POST['action'] ?? '';

    // Verify CSRF Token
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        flash('error', 'Invalid security token. Please try again.');
        redirect('admin.php');
    }

    // Action 1: Create Account (User or Admin)
    if ($action === 'create_account') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';
        $display_name = trim($_POST['display_name'] ?? '');

        if (empty($username) || empty($email) || empty($password)) {
            flash('error', 'Username, email, and password are required.');
        } elseif (!is_valid_email($email)) {
            flash('error', 'Invalid email address.');
        } elseif (!in_array($role, ['user', 'admin'], true)) {
            flash('error', 'Invalid role selected.');
        } else {
            // Check uniqueness
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e');
            $stmt->execute([':u' => $username, ':e' => $email]);
            if ($stmt->fetch()) {
                flash('error', 'Username or email already exists.');
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare('INSERT INTO users (username, email, password, display_name, role) VALUES (:u, :e, :p, :d, :r)');
                $stmt->execute([
                    ':u' => $username,
                    ':e' => $email,
                    ':p' => $hashed_password,
                    ':d' => $display_name ?: $username,
                    ':r' => $role
                ]);

                log_activity($pdo, $admin_id, 'Admin created account: ' . $username . ' (' . $role . ')');
                flash('success', 'Account for "' . sanitize_output($username) . '" created as ' . ucfirst($role) . '!');
                redirect('admin.php');
            }
        }
    }

    // Action 2: Update User Role
    if ($action === 'update_role') {
        $target_user_id = (int)($_POST['target_user_id'] ?? 0);
        $new_role = $_POST['new_role'] ?? '';

        if ($target_user_id === $admin_id) {
            flash('error', 'You cannot change your own role.');
        } elseif (in_array($new_role, ['user', 'admin'], true)) {
            $stmt = $pdo->prepare('UPDATE users SET role = :r WHERE id = :id');
            $stmt->execute([':r' => $new_role, ':id' => $target_user_id]);

            log_activity($pdo, $admin_id, 'Admin updated user ID ' . $target_user_id . ' role to ' . $new_role);
            flash('success', 'User role updated to ' . ucfirst($new_role) . '.');
            redirect('admin.php');
        }
    }

    // Action 3: Approve or Reject Submission Request
    if ($action === 'update_submission_status') {
        $submission_id = (int)($_POST['submission_id'] ?? 0);
        $new_status = $_POST['new_status'] ?? '';
        $admin_notes = trim($_POST['admin_notes'] ?? '');

        if (in_array($new_status, ['approved', 'rejected', 'pending'], true)) {
            $stmt = $pdo->prepare('UPDATE contact_submissions SET status = :s, admin_notes = :n WHERE id = :id');
            $stmt->execute([':s' => $new_status, ':n' => $admin_notes, ':id' => $submission_id]);

            log_activity($pdo, $admin_id, 'Admin updated submission ID ' . $submission_id . ' status to ' . $new_status);
            flash('success', 'Submission #' . $submission_id . ' request ' . ucfirst($new_status) . '!');
            redirect('admin.php');
        }
    }

    // Action 4: Delete User Account
    if ($action === 'delete_user') {
        $target_user_id = (int)($_POST['target_user_id'] ?? 0);
        if ($target_user_id === $admin_id) {
            flash('error', 'You cannot delete your own account.');
        } else {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $stmt->execute([':id' => $target_user_id]);

            log_activity($pdo, $admin_id, 'Admin deleted user ID ' . $target_user_id);
            flash('success', 'User account deleted successfully.');
            redirect('admin.php');
        }
    }
}

// ---- Fetch Data for Admin Dashboard ----

// 1. Users List
$stmt = $pdo->query('SELECT id, username, email, display_name, role, created_at FROM users ORDER BY id DESC');
$all_users = $stmt->fetchAll();

// 2. Submissions / Requests List
$stmt = $pdo->query('SELECT cs.*, u.username FROM contact_submissions cs JOIN users u ON cs.user_id = u.id ORDER BY cs.submitted_at DESC');
$all_submissions = $stmt->fetchAll();

// Counts
$total_users = count($all_users);
$total_admins = count(array_filter($all_users, fn($u) => $u['role'] === 'admin'));
$pending_requests = count(array_filter($all_submissions, fn($s) => $s['status'] === 'pending'));

// 3. System Activity Logs
$stmt = $pdo->query('SELECT al.*, u.username FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 10');
$activity_logs = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Admin Metrics Banner -->
<div class="stats-grid animate-fade-in-up">
    <div class="stat-card">
        <div class="stat-icon blue">👥</div>
        <div class="stat-value"><?php echo $total_users; ?></div>
        <div class="stat-label">Total Accounts</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon cyan">🛡️</div>
        <div class="stat-value"><?php echo $total_admins; ?></div>
        <div class="stat-label">Administrators</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber">⏳</div>
        <div class="stat-value"><?php echo $pending_requests; ?></div>
        <div class="stat-label">Pending Requests</div>
    </div>
</div>

<!-- Admin Action: Create New User / Admin Account -->
<div class="card animate-fade-in-up delay-1">
    <div class="card-header">
        <div>
            <h3 class="card-title">➕ Create New Account (Admin Privilege)</h3>
            <p class="card-subtitle">Administrators can manually provision User or Admin accounts.</p>
        </div>
    </div>

    <form method="POST" action="admin.php" id="createAccountForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create_account">

        <div class="form-row">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="e.g. alex_admin" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="alex@sanctify.com" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="display_name">Display Name</label>
                <input type="text" id="display_name" name="display_name" class="form-control" placeholder="Alex Morgan">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Initial temporary password" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="role">Select Privilege Role</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="user">User (Standard Member)</option>
                    <option value="admin">Administrator (Full Privileges)</option>
                </select>
            </div>
            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-primary btn-block">
                    Create Account
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Admin Action: Request Approval Queue -->
<div class="card animate-fade-in-up delay-2">
    <div class="card-header">
        <div>
            <h3 class="card-title">📬 Request Approval Queue</h3>
            <p class="card-subtitle">Review, approve, or reject user messages and requests.</p>
        </div>
    </div>

    <?php if (!empty($all_submissions)): ?>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Subject & Message</th>
                        <th>Status</th>
                        <th>Submitted At</th>
                        <th>Action / Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_submissions as $sub): ?>
                        <tr>
                            <td>#<?php echo (int)$sub['id']; ?></td>
                            <td>
                                <strong><?php echo sanitize_output($sub['name']); ?></strong><br>
                                <small class="text-muted">@<?php echo sanitize_output($sub['username']); ?></small>
                            </td>
                            <td>
                                <strong style="color: var(--accent-blue-light);"><?php echo sanitize_output($sub['subject']); ?></strong>
                                <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 4px;">
                                    <?php echo sanitize_output($sub['message']); ?>
                                </div>
                            </td>
                            <td><?php echo render_status_badge($sub['status']); ?></td>
                            <td style="white-space: nowrap; font-size: 0.8rem;">
                                <?php echo date('M j, Y g:i A', strtotime($sub['submitted_at'])); ?>
                            </td>
                            <td>
                                <form method="POST" action="admin.php" style="display: flex; gap: 6px;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="update_submission_status">
                                    <input type="hidden" name="submission_id" value="<?php echo (int)$sub['id']; ?>">

                                    <?php if ($sub['status'] !== 'approved'): ?>
                                        <button type="submit" name="new_status" value="approved" class="btn btn-success btn-sm" title="Approve Request">
                                            ✓ Approve
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($sub['status'] !== 'rejected'): ?>
                                        <button type="submit" name="new_status" value="rejected" class="btn btn-danger btn-sm" title="Reject Request">
                                            ✕ Reject
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="table-empty">No requests in queue.</div>
    <?php endif; ?>
</div>

<!-- Admin Action: User Account Management -->
<div class="card animate-fade-in-up delay-3">
    <div class="card-header">
        <div>
            <h3 class="card-title">👥 User Accounts & Privileges</h3>
            <p class="card-subtitle">Manage registered accounts and assign administrator privileges.</p>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined Date</th>
                    <th>Manage Role</th>
                    <th>Danger Zone</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_users as $usr): ?>
                    <tr>
                        <td>#<?php echo (int)$usr['id']; ?></td>
                        <td>
                            <strong><?php echo sanitize_output($usr['display_name'] ?: $usr['username']); ?></strong><br>
                            <small class="text-muted">@<?php echo sanitize_output($usr['username']); ?></small>
                        </td>
                        <td><?php echo sanitize_output($usr['email']); ?></td>
                        <td>
                            <?php if ($usr['role'] === 'admin'): ?>
                                <span class="badge badge-info">🛡️ Admin</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Member</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 0.8rem;"><?php echo date('M j, Y', strtotime($usr['created_at'])); ?></td>
                        <td>
                            <?php if ($usr['id'] !== $admin_id): ?>
                                <form method="POST" action="admin.php" style="display: flex; gap: 6px; align-items: center;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="target_user_id" value="<?php echo (int)$usr['id']; ?>">
                                    <select name="new_role" class="form-control" style="padding: 4px 8px; font-size: 0.8rem; width: auto;">
                                        <option value="user" <?php echo $usr['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $usr['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                    <button type="submit" class="btn btn-secondary btn-sm">Set</button>
                                </form>
                            <?php else: ?>
                                <small class="text-muted">Current Admin</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($usr['id'] !== $admin_id): ?>
                                <form method="POST" action="admin.php" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="target_user_id" value="<?php echo (int)$usr['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
