/**
 * Hajjk Platform - Core Interactive Scripts (Phase 3.5)
 * Zero frameworks, accessible, high performance.
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Responsive Mobile Web Drawer Navigation
  const mobileToggle = document.getElementById('mobile-menu-toggle');
  const closeDrawerBtn = document.getElementById('close-drawer-btn');
  const drawerOverlay = document.getElementById('mobile-drawer');

  function openDrawer() {
    if (drawerOverlay) {
      drawerOverlay.style.display = 'flex';
      if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeDrawer() {
    if (drawerOverlay) {
      drawerOverlay.style.display = 'none';
      if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }
  }

  if (mobileToggle) mobileToggle.addEventListener('click', openDrawer);
  if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', closeDrawer);
  if (drawerOverlay) {
    drawerOverlay.addEventListener('click', (e) => {
      if (e.target === drawerOverlay) closeDrawer();
    });
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drawerOverlay && drawerOverlay.style.display === 'flex') {
      closeDrawer();
    }
  });

  // 3. Adaptive Directory Filter Drawer
  const filterToggleBtn = document.getElementById('filter-drawer-toggle-btn');
  const collapsibleFilters = document.getElementById('collapsible-filters-panel');

  if (filterToggleBtn && collapsibleFilters) {
    filterToggleBtn.addEventListener('click', () => {
      collapsibleFilters.classList.toggle('open');
      const isOpen = collapsibleFilters.classList.contains('open');
      filterToggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  // 4. Comparison Tray Synchronization
  initCompareTray();

  // 5. Photographic Hero Slider
  initHeroSlider();

  // 6. Accessible Password Visibility Toggle
  const passwordToggleBtn = document.getElementById('password-toggle-btn');
  const passwordInput = document.getElementById('password');
  if (passwordToggleBtn && passwordInput) {
    passwordToggleBtn.addEventListener('click', () => {
      const isPassword = passwordInput.type === 'password';
      passwordInput.type = isPassword ? 'text' : 'password';
      
      const showIcon = passwordToggleBtn.querySelector('.toggle-icon-show');
      const hideIcon = passwordToggleBtn.querySelector('.toggle-icon-hide');
      if (showIcon && hideIcon) {
        showIcon.style.display = isPassword ? 'none' : 'inline-flex';
        hideIcon.style.display = isPassword ? 'inline-flex' : 'none';
      }
      
      const labelShow = passwordToggleBtn.getAttribute('data-label-show') || 'Show password';
      const labelHide = passwordToggleBtn.getAttribute('data-label-hide') || 'Hide password';
      passwordToggleBtn.setAttribute('aria-label', isPassword ? labelHide : labelShow);
      passwordToggleBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
    });
  }
});

// Photographic Hero Slider Controller
function initHeroSlider() {
  const slider = document.getElementById('hero-slider');
  if (!slider) return;

  const slides = slider.querySelectorAll('.hero-slide');
  const dots = slider.querySelectorAll('.hero-dot');
  const prevBtn = slider.querySelector('.hero-arrow-prev');
  const nextBtn = slider.querySelector('.hero-arrow-next');
  if (slides.length <= 1) return;

  let currentIndex = 0;
  let timer = null;
  const interval = 6000;
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  let isReducedMotion = prefersReduced.matches;

  prefersReduced.addEventListener?.('change', (e) => {
    isReducedMotion = e.matches;
    if (isReducedMotion) {
      stopAutoplay();
    } else {
      startAutoplay();
    }
  });

  function showSlide(index) {
    if (index < 0) index = slides.length - 1;
    if (index >= slides.length) index = 0;
    currentIndex = index;

    slides.forEach((slide, i) => {
      if (i === currentIndex) {
        slide.classList.add('active');
        slide.setAttribute('aria-hidden', 'false');
      } else {
        slide.classList.remove('active');
        slide.setAttribute('aria-hidden', 'true');
      }
    });

    dots.forEach((dot, i) => {
      if (i === currentIndex) {
        dot.classList.add('active');
        dot.setAttribute('aria-current', 'true');
      } else {
        dot.classList.remove('active');
        dot.removeAttribute('aria-current');
      }
    });
  }

  function nextSlide() {
    showSlide(currentIndex + 1);
  }

  function prevSlide() {
    showSlide(currentIndex - 1);
  }

  function startAutoplay() {
    if (isReducedMotion) return;
    stopAutoplay();
    timer = setInterval(nextSlide, interval);
  }

  function stopAutoplay() {
    if (timer) {
      clearInterval(timer);
      timer = null;
    }
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', (e) => {
      e.preventDefault();
      nextSlide();
      startAutoplay();
    });
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', (e) => {
      e.preventDefault();
      prevSlide();
      startAutoplay();
    });
  }

  dots.forEach((dot) => {
    dot.addEventListener('click', (e) => {
      e.preventDefault();
      const idx = parseInt(dot.getAttribute('data-slide-to') || '0', 10);
      showSlide(idx);
      startAutoplay();
    });
  });

  slider.addEventListener('mouseenter', stopAutoplay);
  slider.addEventListener('mouseleave', startAutoplay);
  slider.addEventListener('focusin', stopAutoplay);
  slider.addEventListener('focusout', startAutoplay);

  // Initialize
  showSlide(0);
  startAutoplay();
}

// Comparison Management (Rule #20: 2-3 campaigns, IDs only)
const COMPARE_STORAGE_KEY = 'hajj_compare_ids';

function getStoredCompareIds() {
  try {
    const raw = sessionStorage.getItem(COMPARE_STORAGE_KEY);
    return raw ? JSON.parse(raw) : [];
  } catch (e) {
    return [];
  }
}

function saveCompareIds(ids) {
  try {
    sessionStorage.setItem(COMPARE_STORAGE_KEY, JSON.stringify(ids));
  } catch (e) {}
  updateCompareTrayUI(ids);
}

function handleCompareToggle(id, name) {
  let ids = getStoredCompareIds();
  const chk = document.getElementById(`compare-chk-${id}`);

  if (chk && chk.checked) {
    if (ids.length >= 3) {
      alert('الحد الأقصى للمقارنة هو 3 حملات / Maximum 3 campaigns allowed');
      chk.checked = false;
      return;
    }
    if (!ids.includes(id)) {
      ids.push(id);
    }
  } else {
    ids = ids.filter(item => item !== id);
  }

  saveCompareIds(ids);
}

function initCompareTray() {
  const ids = getStoredCompareIds();

  // Check matching boxes on page
  ids.forEach(id => {
    const chk = document.getElementById(`compare-chk-${id}`);
    if (chk) chk.checked = true;
  });

  updateCompareTrayUI(ids);

  // Clear button
  const clearBtn = document.getElementById('compare-clear-btn');
  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      saveCompareIds([]);
      document.querySelectorAll('.compare-checkbox').forEach(c => c.checked = false);
    });
  }
}

function updateCompareTrayUI(ids) {
  const tray = document.getElementById('compare-tray');
  const badge = document.getElementById('compare-count-badge');
  const launchBtn = document.getElementById('compare-launch-btn');

  if (!tray || !badge || !launchBtn) return;

  if (ids.length > 0) {
    tray.style.display = 'block';
    badge.textContent = ids.length;

    if (ids.length >= 2) {
      launchBtn.classList.remove('disabled');
      launchBtn.removeAttribute('aria-disabled');
      launchBtn.href = `${window.location.origin}/website/compare/index.php?ids=${ids.join(',')}`;
    } else {
      launchBtn.classList.add('disabled');
      launchBtn.setAttribute('aria-disabled', 'true');
      launchBtn.removeAttribute('href');
    }
  } else {
    tray.style.display = 'none';
  }
}

function handleCompareRemove(id) {
  try {
    let ids = getStoredCompareIds();
    ids = ids.filter(item => Number(item) !== Number(id));
    saveCompareIds(ids);
  } catch (e) {}
}

function clearAllCompare() {
  try {
    saveCompareIds([]);
    document.querySelectorAll('.compare-checkbox').forEach(c => c.checked = false);
  } catch (e) {}
}