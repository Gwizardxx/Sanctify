<?php
/**
 * Submissions Directory Page
 * 
 * Displays a structured HTML table of all past contact submissions
 * retrieved from the database. All output is sanitized.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Submissions';
$page_subtitle = 'All contact form submissions';
$current_page = 'submissions';

$pdo = getDBConnection();

// Fetch all submissions ordered by most recent first
$stmt = $pdo->query(
    'SELECT cs.*, u.username 
     FROM contact_submissions cs 
     JOIN users u ON cs.user_id = u.id 
     ORDER BY cs.submitted_at DESC'
);
$submissions = $stmt->fetchAll();
$total = count($submissions);

require_once __DIR__ . '/includes/header.php';
?>

<div class="card animate-fade-in-up">
    <div class="card-header">
        <div>
            <h3 class="card-title">Submissions Directory</h3>
            <p class="card-subtitle"><?php echo (int)$total; ?> total submission<?php echo $total !== 1 ? 's' : ''; ?> on record</p>
        </div>
        <a href="contact.php" class="btn btn-primary btn-sm">+ New Submission</a>
    </div>

    <?php if ($total > 0): ?>
        <div class="table-wrapper">
            <table class="data-table" id="submissionsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Submitted By</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $index => $sub): ?>
                        <tr class="animate-fade-in-up" style="animation-delay: <?php echo ($index * 0.05); ?>s; opacity: 0;">
                            <td><?php echo (int)$sub['id']; ?></td>
                            <td>
                                <span class="badge badge-info">@<?php echo sanitize_output($sub['username']); ?></span>
                            </td>
                            <td><?php echo sanitize_output($sub['name']); ?></td>
                            <td><?php echo sanitize_output($sub['email']); ?></td>
                            <td><?php echo sanitize_output($sub['subject']); ?></td>
                            <td class="message-cell" title="<?php echo sanitize_output($sub['message']); ?>">
                                <?php echo sanitize_output($sub['message']); ?>
                            </td>
                            <td style="white-space: nowrap;">
                                <?php echo sanitize_output(date('M j, Y', strtotime($sub['submitted_at']))); ?>
                                <br>
                                <small class="text-muted"><?php echo sanitize_output(date('g:i A', strtotime($sub['submitted_at']))); ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="table-empty">
            <p style="font-size: 2rem;">📭</p>
            <p>No submissions yet.</p>
            <a href="contact.php" class="btn btn-primary btn-sm mt-lg">Submit Your First Message</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
