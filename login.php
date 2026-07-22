<?php
/**
 * Login Page
 * 
 * Handles user authentication with session management,
 * session fixation prevention, and CSRF protection.
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$errors = [];
$old_email = '';

if (is_post()) {
    // Verify CSRF token
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $old_email = $email;

        // ---- Validation ----
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!is_valid_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (empty($password)) {
            $errors[] = 'Password is required.';
        }

        // ---- Authentication ----
        if (empty($errors)) {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare('SELECT id, username, password FROM users WHERE email = :email');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                // Store user data in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['login_time'] = time();

                flash('success', 'Welcome back, ' . $user['username'] . '!');
                redirect('dashboard.php');
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign in to your Sanctify account">
    <title>Login | Sanctify</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-container">
            <div class="auth-logo">
                <h1>Sanctify</h1>
                <p>Sign in to your secure portal</p>
            </div>

            <div class="auth-card animate-fade-in-up">
                <h2>Login</h2>

                <?php
                // Display flash messages (e.g., from registration success or logout)
                echo display_flashes();
                ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <span class="alert-message"><?php echo sanitize_output($errors[0]); ?></span>
                        <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" id="loginForm" novalidate>
                    <?php echo csrf_field(); ?>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control" 
                            placeholder="you@example.com"
                            value="<?php echo sanitize_output($old_email); ?>"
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
                            placeholder="Enter your password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Sign In
                    </button>
                </form>
            </div>

            <div class="auth-footer">
                Don't have an account? <a href="register.php">Create one</a>
            </div>
        </div>
    </div>
</body>
</html>
