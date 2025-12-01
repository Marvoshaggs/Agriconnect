// Agriconnect main JS (stub)
// Keeps the script reference valid and ready for enhancements.

document.addEventListener('DOMContentLoaded', () => {
  // Mobile nav toggle — target ONLY the header nav to avoid conflicts
  const mobileBtn = document.querySelector('.mobile-menu-btn');
  const nav = document.querySelector('header nav');
  if (mobileBtn && nav) {
    mobileBtn.addEventListener('click', () => {
      nav.classList.toggle('open');
    });

    // Close menu when clicking outside
    document.addEventListener('click', (e) => {
      if (nav.classList.contains('open') && !nav.contains(e.target) && !mobileBtn.contains(e.target)) {
        nav.classList.remove('open');
      }
    });

    // Close on ESC key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && nav.classList.contains('open')) {
        nav.classList.remove('open');
      }
    });
  }

  // Auth dropdown toggle (if present)
  const dropdownTrigger = document.querySelector('.dropdown .dropdown-toggle');
  const dropdownMenu = document.querySelector('.dropdown .dropdown-menu');
  if (dropdownTrigger && dropdownMenu) {
    dropdownTrigger.addEventListener('click', (e) => {
      e.preventDefault();
      dropdownMenu.classList.toggle('show');
    });
    document.addEventListener('click', (e) => {
      if (!dropdownMenu.contains(e.target) && !dropdownTrigger.contains(e.target)) {
        dropdownMenu.classList.remove('show');
      }
    });
  }

  // Password eye toggles (robust and accessible)
  const bindPasswordToggle = (btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      // Resolve target by data-target or nearest password-field
      const targetSelector = btn.getAttribute('data-target');
      let input = null;
      if (targetSelector) {
        input = document.querySelector(targetSelector);
      }
      if (!input) {
        const field = btn.closest('.password-field');
        if (field) {
          input = field.querySelector('input[type="password"], input[type="text"]');
        }
      }
      if (!input) return;

      const isPassword = input.getAttribute('type') === 'password';
      input.setAttribute('type', isPassword ? 'text' : 'password');

      // Update icon classes for better UX
      const icon = btn.querySelector('i');
      if (icon) {
        if (isPassword) {
          icon.classList.remove('fa-eye-slash');
          icon.classList.add('fa-eye');
        } else {
          icon.classList.remove('fa-eye');
          icon.classList.add('fa-eye-slash');
        }
      }

      // Reflect state using CSS helper and ARIA
      btn.classList.toggle('visible', isPassword);
      btn.setAttribute('aria-pressed', (!isPassword).toString());
      btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
      btn.setAttribute('title', isPassword ? 'Hide password' : 'Show password');
    });
  };

  document.querySelectorAll('[data-toggle="password"], .password-toggle-btn').forEach(bindPasswordToggle);
});