<?php
/**
 * Shared Header Component
 * 
 * Provides sidebar navigation, brand logo, top bar, theme toggle,
 * and role-based links for all protected pages.
 * Requires $current_page variable to be set before including this file.
 */

$current_page = $current_page ?? '';
$username = sanitize_output($_SESSION['username'] ?? 'User');
$display_name = sanitize_output($_SESSION['display_name'] ?? $username);
$user_initial = strtoupper(substr($display_name, 0, 1));
$user_role_label = get_user_role_label();
$is_admin_user = is_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sanctify — Connecting all with secure portal tools">
    <title><?php echo sanitize_output($page_title ?? 'Sanctify'); ?> | Sanctify</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Ambient Background Blurs -->
    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <div class="app-layout">
        <!-- Sidebar Overlay (Mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="brand-container">
                    <svg class="brand-logo-svg" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="sGradHead" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#00f2fe" />
                                <stop offset="50%" stop-color="#3b82f6" />
                                <stop offset="100%" stop-color="#1d4ed8" />
                            </linearGradient>
                            <linearGradient id="ringGradHead" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#ffffff" stop-opacity="0.8" />
                                <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.3" />
                            </linearGradient>
                        </defs>
                        <circle cx="50" cy="50" r="44" stroke="url(#ringGradHead)" stroke-width="4" fill="rgba(13, 20, 36, 0.5)"/>
                        <path d="M 68 32 C 60 20, 34 20, 32 36 C 30 50, 68 48, 66 64 C 64 80, 36 80, 30 68" stroke="url(#sGradHead)" stroke-width="8" stroke-linecap="round" fill="none"/>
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

            <nav class="sidebar-nav">
                <div class="nav-section-title">Main Navigation</div>

                <a href="dashboard.php" class="nav-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    Dashboard
                </a>

                <a href="events.php" class="nav-link <?php echo $current_page === 'events' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Events Directory
                </a>

                <a href="submissions.php" class="nav-link <?php echo $current_page === 'submissions' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                    Submissions
                </a>

                <a href="contact.php" class="nav-link <?php echo $current_page === 'contact' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    Contact Us
                </a>

                <a href="profile.php" class="nav-link <?php echo $current_page === 'profile' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Profile
                </a>

                <a href="info-hub.php" class="nav-link <?php echo $current_page === 'info-hub' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    Settings & Hub
                </a>

                <?php if ($is_admin_user): ?>
                    <div class="nav-section-title" style="color: var(--accent-cyan); margin-top: 1rem;">Administrator</div>
                    <a href="admin.php" class="nav-link <?php echo $current_page === 'admin' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Admin Privileges
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="sidebar-avatar"><?php echo $user_initial; ?></div>
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name"><?php echo $display_name; ?></div>
                        <div class="sidebar-user-role"><?php echo $user_role_label; ?></div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <header class="top-bar">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <button class="mobile-menu-btn" onclick="toggleSidebar()" aria-label="Toggle navigation">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div class="top-bar-title">
                        <h2><?php echo sanitize_output($page_title ?? 'Dashboard'); ?></h2>
                        <p><?php echo sanitize_output($page_subtitle ?? 'Sanctify Portal'); ?></p>
                    </div>
                </div>

                <div class="top-bar-actions">
                    <!-- Theme Toggle Button -->
                    <button type="button" class="theme-toggle-btn" onclick="toggleTheme()" title="Toggle Theme">
                        🌙
                    </button>

                    <!-- Notifications Bell -->
                    <div class="notifications-wrapper">
                        <button class="notification-bell" id="notificationBell" aria-label="Notifications">
                            🔔
                            <?php if (notificationCount() > 0): ?>
                                <span class="notification-badge"><?php echo notificationCount(); ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="notification-dropdown" id="notificationDropdown">
                            <?php echo renderNotifications(); ?>
                        </div>
                    </div>

                    <!-- Logout Button -->
                    <a href="logout.php" class="btn btn-secondary btn-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Logout
                    </a>
                </div>
            </header>

            <!-- Page Content Container -->
            <div class="page-content">
                <?php echo display_flashes(); ?>
