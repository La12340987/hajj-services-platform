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
    if (typeof window.closeAllPublicDropdowns === 'function') {
      window.closeAllPublicDropdowns();
    }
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

// Comparison Management (Canonical State Architecture: Rule #20: 2-3 campaigns, IDs only)
const COMPARE_STORAGE_KEY = 'hajjk_compare_ids';
const COMPARE_LEGACY_KEY = 'hajj_compare_ids';

/**
 * Normalizes any campaign ID to a clean string or null if invalid.
 */
function normalizeCampaignId(id) {
  if (id === null || id === undefined) return null;
  const s = String(id).trim();
  return /^\d+$/.test(s) ? s : null;
}

/**
 * Reads canonical selected campaign IDs from storage.
 * @returns {string[]} Array of unique string IDs (max 3)
 */
function getSelectedCampaignIds() {
  try {
    let raw = sessionStorage.getItem(COMPARE_STORAGE_KEY);
    if (!raw) {
      // Fallback / migration from legacy key
      raw = sessionStorage.getItem(COMPARE_LEGACY_KEY);
    }
    if (!raw) return [];

    const parsed = JSON.parse(raw);
    if (!Array.isArray(parsed)) return [];

    const normalized = [];
    for (const item of parsed) {
      const norm = normalizeCampaignId(item);
      if (norm && !normalized.includes(norm)) {
        normalized.push(norm);
        if (normalized.length === 3) break;
      }
    }
    return normalized;
  } catch (e) {
    return [];
  }
}

// Backwards-compatible alias for existing callers
function getStoredCompareIds() {
  return getSelectedCampaignIds();
}

/**
 * Saves canonical selected campaign IDs to storage and syncs all UI elements.
 * @param {Array<string|number>} ids
 */
function setSelectedCampaignIds(ids) {
  const normalized = [];
  if (Array.isArray(ids)) {
    for (const item of ids) {
      const norm = normalizeCampaignId(item);
      if (norm && !normalized.includes(norm)) {
        normalized.push(norm);
        if (normalized.length === 3) break;
      }
    }
  }

  try {
    const json = JSON.stringify(normalized);
    sessionStorage.setItem(COMPARE_STORAGE_KEY, json);
    sessionStorage.setItem(COMPARE_LEGACY_KEY, json);
  } catch (e) {}

  syncCompareUI(normalized);
}

// Backwards-compatible alias
function saveCompareIds(ids) {
  setSelectedCampaignIds(ids);
}

/**
 * Toggles a campaign's selection state.
 * @param {string|number} id 
 */
function handleCompareToggle(id) {
  const normId = normalizeCampaignId(id);
  if (!normId) return;

  const currentIds = getSelectedCampaignIds();
  const exists = currentIds.includes(normId);

  if (exists) {
    setSelectedCampaignIds(currentIds.filter(item => item !== normId));
  } else {
    if (currentIds.length >= 3) {
      const isArabic = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
      const msg = isArabic 
        ? 'الحد الأقصى للمقارنة هو 3 حملات'
        : 'Maximum 3 campaigns allowed for comparison';
      alert(msg);
      // Revert any matching checkboxes
      syncCompareUI(currentIds);
      return;
    }
    setSelectedCampaignIds([...currentIds, normId]);
  }
}

/**
 * Centralized UI synchronization function.
 * Updates all checkboxes, counter badges, floating tray, and launch button.
 * @param {string[]} [activeIds]
 */
function syncCompareUI(activeIds) {
  const ids = Array.isArray(activeIds) ? activeIds : getSelectedCampaignIds();
  const idSet = new Set(ids);

  // 1. Synchronize all campaign card checkboxes on the page
  const checkboxes = document.querySelectorAll('.compare-checkbox');
  checkboxes.forEach(chk => {
    const chkId = normalizeCampaignId(chk.dataset.campaignId || chk.value || chk.id.replace('compare-chk-', ''));
    if (chkId) {
      chk.checked = idSet.has(chkId);
    }
  });

  // 2. Synchronize tray, badge, and launch button
  const tray = document.getElementById('compare-tray');
  const badge = document.getElementById('compare-count-badge');
  const launchBtn = document.getElementById('compare-launch-btn');

  if (!tray || !badge || !launchBtn) return;

  // Suppress floating compare tray on Compare page itself
  if (document.body.classList.contains('page-compare') || document.querySelector('.compare-page-container')) {
    tray.style.display = 'none';
    return;
  }

  const count = ids.length;
  badge.textContent = String(count);

  // Update launch button text according to locale template
  const isArabic = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
  const labelTemplate = launchBtn.getAttribute('data-label-template');
  let launchLabel = '';
  if (labelTemplate && labelTemplate.includes(':count')) {
    launchLabel = labelTemplate.replace(':count', String(count));
  } else {
    launchLabel = isArabic ? `قارن الحملات (${count})` : `Compare Campaigns (${count})`;
  }
  launchBtn.textContent = launchLabel;

  if (count > 0) {
    tray.style.display = 'block';

    if (count >= 2) {
      const compareBase = (window.HajjkConfig && window.HajjkConfig.compareUrl) 
        || launchBtn.getAttribute('data-compare-url');

      if (compareBase) {
        launchBtn.classList.remove('disabled');
        launchBtn.removeAttribute('aria-disabled');
        launchBtn.href = `${compareBase}?ids=${ids.join(',')}`;
      } else {
        launchBtn.classList.add('disabled');
        launchBtn.setAttribute('aria-disabled', 'true');
        launchBtn.removeAttribute('href');
        console.warn('Hajjk Compare: Authoritative compare URL configuration not found.');
      }
    } else {
      // 1 item selected: tray visible to prompt user for 2nd campaign, but launch disabled
      launchBtn.classList.add('disabled');
      launchBtn.setAttribute('aria-disabled', 'true');
      launchBtn.removeAttribute('href');
    }
  } else {
    tray.style.display = 'none';
    launchBtn.classList.add('disabled');
    launchBtn.setAttribute('aria-disabled', 'true');
    launchBtn.removeAttribute('href');
  }
}

// Backwards-compatible alias
function updateCompareTrayUI(ids) {
  syncCompareUI(ids);
}

/**
 * Initializes compare state, delegated event listeners, and UI sync.
 */
function initCompareTray() {
  // 1. Initial UI synchronization
  syncCompareUI();

  // 2. Global delegated change listener for compare checkboxes
  // Avoid duplicate registration if called multiple times
  if (!window._hajjkCompareDelegated) {
    window._hajjkCompareDelegated = true;

    document.addEventListener('change', (e) => {
      const target = e.target;
      if (target && target.classList && target.classList.contains('compare-checkbox')) {
        const id = target.dataset.campaignId || target.value || target.id.replace('compare-chk-', '');
        const normId = normalizeCampaignId(id);
        if (!normId) return;

        const currentIds = getSelectedCampaignIds();
        if (target.checked) {
          if (currentIds.length >= 3) {
            const isArabic = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
            alert(isArabic ? 'الحد الأقصى للمقارنة هو 3 حملات' : 'Maximum 3 campaigns allowed for comparison');
            target.checked = false;
            return;
          }
          if (!currentIds.includes(normId)) {
            setSelectedCampaignIds([...currentIds, normId]);
          }
        } else {
          setSelectedCampaignIds(currentIds.filter(item => item !== normId));
        }
      }
    });

    // 3. Clear button handler
    const clearBtn = document.getElementById('compare-clear-btn');
    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        clearAllCompare();
      });
    }

    // 4. Cross-tab storage synchronization
    window.addEventListener('storage', (e) => {
      if (e.key === COMPARE_STORAGE_KEY || e.key === COMPARE_LEGACY_KEY) {
        syncCompareUI();
      }
    });
  }
}

/**
 * Removes a single campaign from comparison by ID.
 * @param {string|number} id 
 */
function handleCompareRemove(id) {
  try {
    const normId = normalizeCampaignId(id);
    if (!normId) return;
    const current = getSelectedCampaignIds();
    setSelectedCampaignIds(current.filter(item => item !== normId));
  } catch (e) {}
}

/**
 * Resets comparison selection completely.
 */
function clearAllCompare() {
  try {
    setSelectedCampaignIds([]);
  } catch (e) {}
}

/* ==========================================================================
   Pilgrim Public Header Dropdowns & Favorite Toggle Controller
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  // 1. Header Dropdown Controllers (Account & Notifications)
  const notifToggle = document.getElementById('public-notifications-toggle');
  const notifDropdown = document.getElementById('public-notifications-dropdown');
  const accountToggle = document.getElementById('public-account-toggle');
  const accountDropdown = document.getElementById('public-account-dropdown');

  function closeAllPublicDropdowns() {
    if (notifDropdown) {
      notifDropdown.classList.remove('is-open');
      notifDropdown.style.display = 'none';
      if (notifToggle) notifToggle.setAttribute('aria-expanded', 'false');
    }
    if (accountDropdown) {
      accountDropdown.classList.remove('is-open');
      accountDropdown.style.display = 'none';
      if (accountToggle) accountToggle.setAttribute('aria-expanded', 'false');
    }
  }

  window.closeAllPublicDropdowns = closeAllPublicDropdowns;

  if (notifToggle && notifDropdown) {
    notifToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = notifDropdown.classList.contains('is-open') || notifDropdown.style.display === 'block';
      closeAllPublicDropdowns();
      if (!isOpen) {
        notifDropdown.classList.add('is-open');
        notifDropdown.style.display = 'block';
        notifToggle.setAttribute('aria-expanded', 'true');
      }
    });
  }

  if (accountToggle && accountDropdown) {
    accountToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = accountDropdown.classList.contains('is-open') || accountDropdown.style.display === 'block';
      closeAllPublicDropdowns();
      if (!isOpen) {
        accountDropdown.classList.add('is-open');
        accountDropdown.style.display = 'block';
        accountToggle.setAttribute('aria-expanded', 'true');
      }
    });
  }

  // Prevent dropdown menu clicks from bubbling and closing
  if (notifDropdown) {
    notifDropdown.addEventListener('click', function (e) {
      e.stopPropagation();
    });
  }
  if (accountDropdown) {
    accountDropdown.addEventListener('click', function (e) {
      e.stopPropagation();
    });
  }

  // Close on outside click
  document.addEventListener('click', function () {
    closeAllPublicDropdowns();
  });

  // Close on Escape key
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' || e.key === 'Esc') {
      closeAllPublicDropdowns();
    }
  });

  // 2. Favorite Toggle Action Handler (AJAX with fallback)
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.card-favorite-btn, .card-favorite-btn-detail');
    if (!btn) return;

    e.preventDefault();
    e.stopPropagation();

    const campaignId = btn.getAttribute('data-campaign-id');
    const csrfToken = btn.getAttribute('data-csrf') || (document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') : '');

    if (!campaignId) return;

    const baseUrl = (window.HajjkConfig && window.HajjkConfig.baseUrl) ? window.HajjkConfig.baseUrl : '/hajj-services-platform/';
    const toggleUrl = baseUrl.replace(/\/+$/, '') + '/website/favorites/toggle.php';

    btn.disabled = true;

    const formData = new FormData();
    formData.append('campaign_id', campaignId);
    formData.append('_csrf_token', csrfToken);

    fetch(toggleUrl, {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(function (res) {
      if (res.status === 401) {
        return res.json().then(function (data) {
          if (data && data.login_url) {
            window.location.href = data.login_url;
          } else {
            window.location.href = baseUrl.replace(/\/+$/, '') + '/website/auth/login.php';
          }
        });
      }
      return res.json();
    })
    .then(function (data) {
      btn.disabled = false;
      if (!data) return;

      if (data.success) {
        const isFav = !!data.is_favorite;
        // Update all buttons for this campaign ID
        document.querySelectorAll('[data-campaign-id="' + campaignId + '"].card-favorite-btn, [data-campaign-id="' + campaignId + '"].card-favorite-btn-detail').forEach(function (b) {
          if (isFav) {
            b.classList.add('is-favorited');
            b.setAttribute('title', 'إزالة من المفضلة');
            b.setAttribute('aria-label', 'إزالة من المفضلة');
            const textSpan = b.querySelector('.fav-btn-text');
            if (textSpan) textSpan.textContent = 'محفوظة في المفضلة';
          } else {
            b.classList.remove('is-favorited');
            b.setAttribute('title', 'إضافة إلى المفضلة');
            b.setAttribute('aria-label', 'إضافة إلى المفضلة');
            const textSpan = b.querySelector('.fav-btn-text');
            if (textSpan) textSpan.textContent = 'حفظ في المفضلة';
          }
        });

        // Update header favorite badge
        const favBadge = document.getElementById('header-fav-badge');
        if (typeof data.total_count !== 'undefined') {
          if (data.total_count > 0) {
            if (favBadge) {
              favBadge.textContent = data.total_count > 99 ? '99+' : data.total_count;
              favBadge.style.display = '';
            }
          } else {
            if (favBadge) {
              favBadge.style.display = 'none';
            }
          }
        }
      } else if (data.error) {
        alert(data.error);
      }
    })
    .catch(function (err) {
      btn.disabled = false;
      console.error('Favorite toggle error:', err);
    });
  });
});