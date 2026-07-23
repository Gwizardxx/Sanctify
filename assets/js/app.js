/**
 * Sanctify Application Client Scripts
 * Handles:
 * - Theme switching (Dark Glass / Light Glass) with localStorage persistence
 * - Mobile sidebar navigation drawer
 * - Notification bell dropdown
 * - Alert closing
 */

(function () {
  'use strict';

  // ---- Theme Management ----
  function initTheme() {
    const savedTheme = localStorage.getItem('sanctify_theme') || 'dark';
    setTheme(savedTheme);
  }

  function setTheme(theme) {
    if (theme === 'light') {
      document.documentElement.setAttribute('data-theme', 'light');
    } else {
      document.documentElement.removeAttribute('data-theme');
    }
    localStorage.setItem('sanctify_theme', theme);

    // Update toggle icons if present
    const toggleBtns = document.querySelectorAll('.theme-toggle-btn');
    toggleBtns.forEach(btn => {
      btn.innerHTML = theme === 'light' ? '☀️' : '🌙';
      btn.setAttribute('title', theme === 'light' ? 'Switch to Dark Mode' : 'Switch to Light Mode');
    });
  }

  window.toggleTheme = function () {
    const currentTheme = localStorage.getItem('sanctify_theme') || 'dark';
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    setTheme(newTheme);

    // Optional AJAX sync to user profile if logged in
    fetch('info-hub.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'action=update_theme&theme=' + encodeURIComponent(newTheme)
    }).catch(() => {});
  };

  // ---- Mobile Navigation ----
  window.toggleSidebar = function () {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar && overlay) {
      sidebar.classList.toggle('open');
      overlay.classList.toggle('active');
    }
  };

  // ---- Notifications Dropdown ----
  function initNotifications() {
    const bell = document.getElementById('notificationBell');
    const dropdown = document.getElementById('notificationDropdown');

    if (bell && dropdown) {
      bell.addEventListener('click', function (e) {
        e.stopPropagation();
        dropdown.classList.toggle('show');
      });

      document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== bell) {
          dropdown.classList.remove('show');
        }
      });
    }
  }

  // ---- Keyboard shortcuts ----
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('sidebarOverlay');
      const dropdown = document.getElementById('notificationDropdown');
      if (sidebar) sidebar.classList.remove('open');
      if (overlay) overlay.classList.remove('active');
      if (dropdown) dropdown.classList.remove('show');
    }
  });

  // ---- Password Visibility Toggle ----
  window.togglePasswordVisibility = function (fieldId, btn) {
    const field = document.getElementById(fieldId);
    if (field) {
      if (field.type === 'password') {
        field.type = 'text';
        btn.textContent = '👁️';
      } else {
        field.type = 'password';
        btn.textContent = '👁️‍🗨️';
      }
    }
  };

  // Initialize on DOM Ready
  document.addEventListener('DOMContentLoaded', function () {
    initTheme();
    initNotifications();
  });
})();
