<?php
/**
 * Login Page
 * 
 * Handles user and administrator authentication with session security,
 * rate limiting, and CSRF protection.
 * Features a split-screen blue/black glassmorphic layout.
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

        // Validation & rate limiting check
        if (isLoginLocked($email)) {
            $errors[] = 'Too many failed login attempts. Try again in 15 minutes.';
        } elseif (empty($email)) {
            $errors[] = 'Email address is required.';
        } elseif (!is_valid_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (empty($password)) {
            $errors[] = 'Password is required.';
        }

        // Authentication
        if (empty($errors)) {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare('SELECT id, username, email, password, display_name, role FROM users WHERE email = :email');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                // Store user data in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['display_name'] = $user['display_name'] ?: $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();

                clearLoginAttempts($email);
                log_activity($pdo, $user['id'], 'User logged in successfully');

                flash('success', 'Welcome back, ' . $user['display_name'] . '!');
                redirect('dashboard.php');
            } else {
                recordFailedLogin($email);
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
    <!-- Ambient Background Blurs -->
    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <div class="auth-split-layout">
        <!-- Form Side -->
        <div class="auth-form-side">
            <div class="auth-form-container">
                <!-- Brand / Logo Header -->
                <div style="text-align: center; margin-bottom: 2rem;">
                    <a href="login.php" style="display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                        <svg class="brand-logo-svg" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" style="width: 58px; height: 58px;">
                            <defs>
                                <linearGradient id="sGradLogin" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#00f2fe" />
                                    <stop offset="50%" stop-color="#3b82f6" />
                                    <stop offset="100%" stop-color="#1d4ed8" />
                                </linearGradient>
                                <linearGradient id="ringGradLogin" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#ffffff" stop-opacity="0.8" />
                                    <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.3" />
                                </linearGradient>
                            </defs>
                            <circle cx="50" cy="50" r="44" stroke="url(#ringGradLogin)" stroke-width="4" fill="rgba(13, 20, 36, 0.5)"/>
                            <path d="M 68 32 C 60 20, 34 20, 32 36 C 30 50, 68 48, 66 64 C 64 80, 36 80, 30 68" stroke="url(#sGradLogin)" stroke-width="8" stroke-linecap="round" fill="none"/>
                            <path d="M 68 32 C 60 20, 34 20, 32 36" stroke="#ffffff" stroke-width="3" stroke-linecap="round" fill="none" opacity="0.7"/>
                            <circle cx="68" cy="32" r="3.5" fill="#00f2fe"/>
                            <circle cx="30" cy="68" r="3.5" fill="#3b82f6"/>
                        </svg>
                    </a>
                    <h1 style="font-family: var(--font-brand); font-size: 2rem; font-weight: 800; color: var(--text-primary); margin-bottom: 4px;">
                        Login
                    </h1>
                    <div style="font-size: 0.9rem; color: var(--text-secondary);">
                        Welcome back to <strong style="color: var(--text-primary);">Sanctify</strong>
                    </div>
                </div>

                <div class="auth-card animate-fade-in-up">
                    <!-- Google Sign-in Button -->
                    <button type="button" class="btn-social" style="width: 100%; padding: 12px; font-size: 0.95rem; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 1.25rem;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"/>
                            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" fill="#EA4335"/>
                        </svg>
                        Sign in with Google
                    </button>

                    <div class="auth-divider">
                        <span>Or sign in with email</span>
                    </div>

                    <?php echo display_flashes(); ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error">
                            <span class="alert-message"><?php echo sanitize_output($errors[0]); ?></span>
                            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php" id="loginForm" novalidate>
                        <?php echo csrf_field(); ?>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                class="form-control" 
                                placeholder="name@example.com"
                                value="<?php echo sanitize_output($old_email); ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <div style="position: relative;">
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    class="form-control" 
                                    placeholder="Enter your password"
                                    required
                                >
                                <button type="button" onclick="togglePasswordVisibility('password', this)" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 1rem; color: var(--text-muted);" title="Toggle Password Visibility">👁️‍🗨️</button>
                            </div>
                        </div>

                        <!-- Checkbox row matching reference design -->
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; font-size: 0.85rem;">
                            <label class="form-checkbox-label">
                                <input type="checkbox" name="remember_me" value="1" checked>
                                Keep me logged in
                            </label>
                            <a href="#" onclick="alert('Please contact administrator at admin@sanctify.com to reset password.'); return false;" style="color: var(--accent-blue-light); font-weight: 600;">Forgot password?</a>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            Login
                        </button>
                    </form>

                    <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-secondary);">
                        Don't have an account? <a href="register.php" style="font-weight: 700; color: var(--accent-blue-light);">Sign up</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Visual Side -->
        <div class="auth-visual-side">
            <div class="visual-content animate-fade-in-up">
                <div class="visual-title" style="font-size: 2.75rem;">
                    Sanctify <span style="font-family: var(--font-family); font-weight: 300; font-style: italic; color: var(--accent-cyan);">, connecting all</span>
                </div>
                <div class="visual-desc">
                    Connecting all your event management, user permissions, and secure portal tools into one seamless glassmorphic experience.
                </div>

                <div class="glass-floating-card animate-float">
                    <div class="floating-icon">🛡️</div>
                    <div>
                        <div style="font-weight: 700; font-size: 1rem; color: var(--text-primary);">Secure Portal & Admin Privileges</div>
                        <div style="font-size: 0.85rem; color: var(--text-muted);">After sign in, users are seamlessly directed to their dashboard</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
