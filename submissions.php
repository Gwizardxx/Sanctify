<?php
/**
 * Submissions Directory Page
 * 
 * Displays a structured table of all contact submissions and requests
 * retrieved from the database with approval statuses and admin quick controls.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Submissions';
$page_subtitle = 'All submitted messages and approval statuses';
$current_page = 'submissions';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$is_admin_user = is_admin();

// Handle Admin Quick Approval from Submissions page
if (is_post() && $is_admin_user) {
    if (verify_csrf($_POST['csrf_token'] ?? '')) {
        $sub_id = (int)($_POST['submission_id'] ?? 0);
        $new_status = $_POST['new_status'] ?? '';
        if (in_array($new_status, ['approved', 'rejected', 'pending'], true)) {
            $stmt = $pdo->prepare('UPDATE contact_submissions SET status = :s WHERE id = :id');
            $stmt->execute([':s' => $new_status, ':id' => $sub_id]);
            flash('success', 'Submission status updated to ' . ucfirst($new_status) . '.');
            redirect('submissions.php');
        }
    }
}

// Fetch submissions
if ($is_admin_user) {
    $stmt = $pdo->query('SELECT cs.*, u.username FROM contact_submissions cs JOIN users u ON cs.user_id = u.id ORDER BY cs.submitted_at DESC');
} else {
    $stmt = $pdo->prepare('SELECT cs.*, u.username FROM contact_submissions cs JOIN users u ON cs.user_id = u.id WHERE cs.user_id = :uid ORDER BY cs.submitted_at DESC');
    $stmt->execute([':uid' => $user_id]);
}

$submissions = $stmt->fetchAll();
$total = count($submissions);

require_once __DIR__ . '/includes/header.php';
?>

<div class="card animate-fade-in-up">
    <div class="card-header">
        <div>
            <h3 class="card-title">Submissions & Requests Directory</h3>
            <p class="card-subtitle"><?php echo (int)$total; ?> submission<?php echo $total !== 1 ? 's' : ''; ?> <?php echo $is_admin_user ? '(System Wide)' : '(My Submissions)'; ?></p>
        </div>
        <a href="contact.php" class="btn btn-primary btn-sm">+ New Request</a>
    </div>

    <?php if ($total > 0): ?>
        <div class="table-wrapper">
            <table class="data-table" id="submissionsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Name & Email</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Date</th>
                        <?php if ($is_admin_user): ?><th>Admin Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $index => $sub): ?>
                        <tr>
                            <td>#<?php echo (int)$sub['id']; ?></td>
                            <td>
                                <span class="badge badge-info">@<?php echo sanitize_output($sub['username']); ?></span>
                            </td>
                            <td>
                                <strong><?php echo sanitize_output($sub['name']); ?></strong><br>
                                <small class="text-muted"><?php echo sanitize_output($sub['email']); ?></small>
                            </td>
                            <td><strong style="color: var(--accent-blue-light);"><?php echo sanitize_output($sub['subject']); ?></strong></td>
                            <td style="max-width: 300px; font-size: 0.85rem; color: var(--text-secondary);">
                                <?php echo sanitize_output($sub['message']); ?>
                            </td>
                            <td><?php echo render_status_badge($sub['status']); ?></td>
                            <td style="white-space: nowrap; font-size: 0.8rem;">
                                <?php echo sanitize_output(date('M j, Y', strtotime($sub['submitted_at']))); ?><br>
                                <small class="text-muted"><?php echo sanitize_output(date('g:i A', strtotime($sub['submitted_at']))); ?></small>
                            </td>
                            <?php if ($is_admin_user): ?>
                                <td>
                                    <form method="POST" action="submissions.php" style="display: flex; gap: 4px;">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="submission_id" value="<?php echo (int)$sub['id']; ?>">
                                        <?php if ($sub['status'] !== 'approved'): ?>
                                            <button type="submit" name="new_status" value="approved" class="btn btn-success btn-sm" title="Approve">✓</button>
                                        <?php endif; ?>
                                        <?php if ($sub['status'] !== 'rejected'): ?>
                                            <button type="submit" name="new_status" value="rejected" class="btn btn-danger btn-sm" title="Reject">✕</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="table-empty">
            <p style="font-size: 2rem;">📭</p>
            <p>No submissions found.</p>
            <a href="contact.php" class="btn btn-primary btn-sm mt-lg" style="margin-top: 1rem;">Submit a Request</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
