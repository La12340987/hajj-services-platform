/**
 * Integrated Hajj Services Platform - Theme Controller
 * Handles Light/Dark mode toggling and persistence via localStorage
 */
(function() {
  const THEME_KEY = 'hajjk_theme';
  const THEME_KEY_ALT = 'hajj_theme_preference';
  
  function getPreferredTheme() {
    const saved = localStorage.getItem(THEME_KEY) || localStorage.getItem(THEME_KEY_ALT);
    if (saved === 'dark' || saved === 'light') {
      return saved;
    }
    // Canonical default for Hajjk Public Website is Light Mode (Warm Cream / Off-White)
    return 'light';
  }

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem(THEME_KEY, theme);
    localStorage.setItem(THEME_KEY_ALT, theme);
    
    // Update theme toggle button icon if present
    const toggleBtns = [document.getElementById('theme-toggle-btn'), document.getElementById('drawer-theme-toggle-btn')];
    toggleBtns.forEach(btn => {
      if (btn) {
        btn.setAttribute('aria-label', theme === 'dark' ? 'تبديل للوضع الفاتح' : 'تبديل للوضع الداكن');
      }
    });
  }

  // Initial application before DOM render to prevent flashing
  applyTheme(getPreferredTheme());

  window.addEventListener('DOMContentLoaded', () => {
    function handleToggle() {
      const current = document.documentElement.getAttribute('data-theme') || 'light';
      const next = current === 'dark' ? 'light' : 'dark';
      applyTheme(next);
    }
    const headerToggle = document.getElementById('theme-toggle-btn');
    const drawerToggle = document.getElementById('drawer-theme-toggle-btn');
    if (headerToggle) headerToggle.addEventListener('click', handleToggle);
    if (drawerToggle) drawerToggle.addEventListener('click', handleToggle);
  });
})();
