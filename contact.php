<?php
/**
 * Contact Us Page
 * 
 * Contains a form for Name, Email, Subject, and Message.
 * Submitting the form stores data in the contact_submissions table.
 * Server-side validation and CSRF protection applied.
 */

require_once __DIR__ . '/includes/auth.php';

$page_title = 'Contact Us';
$page_subtitle = 'Send us a message';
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
    // Verify CSRF token
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Sanitize and trim inputs
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        // Preserve old input
        $old = compact('name', 'email', 'subject', 'message');

        // ---- Validation ----

        // Name validation
        if (empty($name)) {
            $errors[] = 'Name is required.';
        } elseif (strlen($name) > 100) {
            $errors[] = 'Name must not exceed 100 characters.';
        }

        // Email validation
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!is_valid_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($email) > 100) {
            $errors[] = 'Email must not exceed 100 characters.';
        }

        // Subject validation
        if (empty($subject)) {
            $errors[] = 'Subject is required.';
        } elseif (strlen($subject) > 200) {
            $errors[] = 'Subject must not exceed 200 characters.';
        }

        // Message validation
        if (empty($message)) {
            $errors[] = 'Message is required.';
        } elseif (strlen($message) < 10) {
            $errors[] = 'Message must be at least 10 characters long.';
        }

        // ---- Insert Submission ----
        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO contact_submissions (user_id, name, email, subject, message)
                 VALUES (:user_id, :name, :email, :subject, :message)'
            );
            $stmt->execute([
                ':user_id' => $user_id,
                ':name'    => $name,
                ':email'   => $email,
                ':subject' => $subject,
                ':message' => $message,
            ]);

            flash('success', 'Your message has been submitted successfully!');
            redirect('contact.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card animate-fade-in-up" style="max-width: 700px;">
    <div class="card-header">
        <div>
            <h3 class="card-title">Send a Message</h3>
            <p class="card-subtitle">Fill out the form below and we'll get back to you shortly.</p>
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
                    maxlength="100"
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
                    maxlength="100"
                    required
                >
            </div>
        </div>

        <div class="form-group">
            <label for="subject">Subject</label>
            <input 
                type="text" 
                id="subject" 
                name="subject" 
                class="form-control" 
                placeholder="What is this about?"
                value="<?php echo sanitize_output($old['subject']); ?>"
                maxlength="200"
                required
            >
        </div>

        <div class="form-group">
            <label for="message">Message</label>
            <textarea 
                id="message" 
                name="message" 
                class="form-control" 
                placeholder="Write your message here (minimum 10 characters)..."
                rows="6"
                required
            ><?php echo sanitize_output($old['message']); ?></textarea>
        </div>

        <div style="display: flex; gap: 1rem; align-items: center;">
            <button type="submit" class="btn btn-primary btn-lg">
                Send Message
            </button>
            <a href="submissions.php" class="btn btn-secondary">View Past Submissions</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
