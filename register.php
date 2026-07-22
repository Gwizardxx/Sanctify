<?php
/**
 * Registration Page
 * 
 * Handles user registration with server-side validation,
 * password hashing, and CSRF protection.
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$errors = [];
$old = ['username' => '', 'email' => ''];

if (is_post()) {
    // Verify CSRF token
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Sanitize and trim inputs
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Preserve old input for re-population
        $old['username'] = $username;
        $old['email'] = $email;

        // ---- Validation ----

        // Username validation
        if (empty($username)) {
            $errors[] = 'Username is required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers, and underscores.';
        }

        // Email validation
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!is_valid_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($email) > 100) {
            $errors[] = 'Email must not exceed 100 characters.';
        }

        // Password validation
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }

        // Confirm password
        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }

        // Check uniqueness (only if no errors so far)
        if (empty($errors)) {
            $pdo = getDBConnection();

            // Check username
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
            $stmt->execute([':username' => $username]);
            if ($stmt->fetch()) {
                $errors[] = 'This username is already taken.';
            }

            // Check email
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email already exists.';
            }
        }

        // ---- Insert User ----
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare(
                'INSERT INTO users (username, email, password, display_name) 
                 VALUES (:username, :email, :password, :display_name)'
            );
            $stmt->execute([
                ':username'     => $username,
                ':email'        => $email,
                ':password'     => $hashed_password,
                ':display_name' => $username,  // Default display name = username
            ]);

            flash('success', 'Account created successfully! Please log in.');
            redirect('login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Create your Sanctify account">
    <title>Register | Sanctify</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-container">
            <div class="auth-logo">
                <h1>Sanctify</h1>
                <p>Create your secure account</p>
            </div>

            <div class="auth-card animate-fade-in-up">
                <h2>Register</h2>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <span class="alert-message">
                            <?php echo sanitize_output($errors[0]); ?>
                            <?php if (count($errors) > 1): ?>
                                <br><small>+<?php echo count($errors) - 1; ?> more issue(s)</small>
                            <?php endif; ?>
                        </span>
                        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php" id="registerForm" novalidate>
                    <?php echo csrf_field(); ?>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="form-control" 
                            placeholder="Choose a username"
                            value="<?php echo sanitize_output($old['username']); ?>"
                            maxlength="50"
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

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control" 
                            placeholder="Minimum 8 characters"
                            minlength="8"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-control" 
                            placeholder="Repeat your password"
                            minlength="8"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Create Account
                    </button>
                </form>
            </div>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Sign in</a>
            </div>
        </div>
    </div>
</body>
</html>
