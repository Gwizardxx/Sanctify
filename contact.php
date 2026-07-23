<?php
/**
 * Contact & Request Submission Page
 * 
 * Allows users to submit messages or formal requests to administrators.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Contact Us';
$page_subtitle = 'Send a message or submit a request to administration';
$current_page = 'contact';

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

// Pre-fill with user data
$stmt = $pdo->prepare('SELECT username, email, display_name FROM users WHERE id = :id');
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();
$old['name'] = $user['display_name'] ?: $user['username'];
$old['email'] = $user['email'];

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        $old = compact('name', 'email', 'subject', 'message');

        if (empty($name)) {
            $errors[] = 'Full name is required.';
        }
        if (empty($email) || !is_valid_email($email)) {
            $errors[] = 'Valid email address is required.';
        }
        if (empty($subject)) {
            $errors[] = 'Subject is required.';
        }
        if (empty($message) || strlen($message) < 10) {
            $errors[] = 'Message must be at least 10 characters long.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO contact_submissions (user_id, name, email, subject, message, status)
                 VALUES (:user_id, :name, :email, :subject, :message, "pending")'
            );
            $stmt->execute([
                ':user_id' => $user_id,
                ':name'    => $name,
                ':email'   => $email,
                ':subject' => $subject,
                ':message' => $message,
            ]);

            log_activity($pdo, $user_id, 'User submitted contact request: ' . $subject);
            flash('success', 'Your request has been submitted successfully! Administrators will review it shortly.');
            redirect('submissions.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card animate-fade-in-up" style="max-width: 760px; margin: 0 auto;">
    <div class="card-header">
        <div>
            <h3 class="card-title">Send a Request / Contact Us</h3>
            <p class="card-subtitle">Fill out the details below. Requests are routed to administrators for approval.</p>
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

    <form method="POST" action="contact.php" id="contactForm" novalidate>
        <?php echo csrf_field(); ?>

        <div class="form-row">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    class="form-control" 
                    placeholder="Your full name"
                    value="<?php echo sanitize_output($old['name']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-control" 
                    placeholder="you@example.com"
                    value="<?php echo sanitize_output($old['email']); ?>"
                    required
                >
            </div>
        </div>

        <div class="form-group">
            <label for="subject">Subject / Request Title</label>
            <input 
                type="text" 
                id="subject" 
                name="subject" 
                class="form-control" 
                placeholder="What is this request or inquiry regarding?"
                value="<?php echo sanitize_output($old['subject']); ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="message">Detailed Message / Description</label>
            <textarea 
                id="message" 
                name="message" 
                class="form-control" 
                placeholder="Describe your request or message in detail (minimum 10 characters)..."
                rows="5"
                required
            ><?php echo sanitize_output($old['message']); ?></textarea>
        </div>

        <div style="display: flex; gap: 1rem; align-items: center; margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary btn-lg">
                Submit Request
            </button>
            <a href="submissions.php" class="btn btn-secondary">View Past Submissions</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
