<?php
/**
 * Registration Page
 * 
 * Handles user registration with validation, password hashing,
 * and CSRF protection.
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
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $old['username'] = $username;
        $old['email'] = $email;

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
            $errors[] = 'Email address is required.';
        } elseif (!is_valid_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        }

        // Password validation
        $password_errors = validatePasswordStrength($password);
        if (!empty($password_errors)) {
            $errors = array_merge($errors, $password_errors);
        }

        // Confirm password
        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }

        // Uniqueness check
        if (empty($errors)) {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
            $stmt->execute([':username' => $username]);
            if ($stmt->fetch()) {
                $errors[] = 'This username is already taken.';
            }

            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            }
        }

        // Create Account
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare(
                'INSERT INTO users (username, email, password, display_name, role, theme_preference) 
                 VALUES (:username, :email, :password, :display_name, "user", "dark")'
            );
            $stmt->execute([
                ':username'     => $username,
                ':email'        => $email,
                ':password'     => $hashed_password,
                ':display_name' => $username,
            ]);

            $new_user_id = $pdo->lastInsertId();
            log_activity($pdo, $new_user_id, 'New user registered: ' . $username);

            flash('success', 'Account created successfully! Please log in with your credentials.');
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
    <title>Create Account | Sanctify</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Ambient Background Blurs -->
    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <div class="auth-split-layout">
        <!-- Form Side -->
        <div class="auth-form-side">
            <div class="auth-form-container">
                <div class="auth-brand-head">
                    <a href="login.php" class="brand-container">
                        <svg class="brand-logo-svg" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="sGradReg" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#00f2fe" />
                                    <stop offset="50%" stop-color="#3b82f6" />
                                    <stop offset="100%" stop-color="#1d4ed8" />
                                </linearGradient>
                                <linearGradient id="ringGradReg" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#ffffff" stop-opacity="0.8" />
                                    <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.3" />
                                </linearGradient>
                            </defs>
                            <circle cx="50" cy="50" r="44" stroke="url(#ringGradReg)" stroke-width="4" fill="rgba(13, 20, 36, 0.5)"/>
                            <path d="M 68 32 C 60 20, 34 20, 32 36 C 30 50, 68 48, 66 64 C 64 80, 36 80, 30 68" stroke="url(#sGradReg)" stroke-width="8" stroke-linecap="round" fill="none"/>
                            <path d="M 68 32 C 60 20, 34 20, 32 36" stroke="#ffffff" stroke-width="3" stroke-linecap="round" fill="none" opacity="0.7"/>
                            <circle cx="68" cy="32" r="3.5" fill="#00f2fe"/>
                            <circle cx="30" cy="68" r="3.5" fill="#3b82f6"/>
                        </svg>
                        <div class="brand-title-wrap">
                            <div class="brand-title">
                                Sanctify <span class="slogan-accent">, connecting all</span>
                            </div>
                            <div class="brand-subtitle">Secure Portal</div>
                        </div>
                    </a>
                </div>

                <div class="auth-card animate-fade-in-up">
                    <h2>Create Account</h2>
                    <p class="auth-sub">Register to access events, request approvals, and services.</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error">
                            <span class="alert-message">
                                <?php echo sanitize_output($errors[0]); ?>
                                <?php if (count($errors) > 1): ?>
                                    <br><small>+<?php echo count($errors) - 1; ?> more requirement(s)</small>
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

                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    class="form-control" 
                                    placeholder="8+ characters"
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
                                    placeholder="Repeat password"
                                    required
                                >
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 1rem;">
                            Register Account
                        </button>
                    </form>

                    <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-secondary);">
                        Already have an account? <a href="login.php" style="font-weight: 700;">Sign in here</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Visual Side -->
        <div class="auth-visual-side">
            <div class="visual-content animate-fade-in-up">
                <div class="visual-title">
                    Join Sanctify <span style="font-family: var(--font-family); font-weight: 300; font-style: italic; color: var(--accent-cyan);">, connecting all</span>
                </div>
                <div class="visual-desc">
                    Get instant access to community events, personalized profile settings, submission tracking, and real-time support.
                </div>

                <div class="glass-floating-card animate-float">
                    <div class="floating-icon">✨</div>
                    <div>
                        <div style="font-weight: 700; font-size: 1rem; color: var(--text-primary);">Seamless Portal Experience</div>
                        <div style="font-size: 0.85rem; color: var(--text-muted);">Blue, black, and white glassmorphic interface</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
