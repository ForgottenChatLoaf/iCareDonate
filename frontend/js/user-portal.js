/**
 * iCareDonate — User Portal Interactive Client Engine
 * frontend/js/user-portal.js
 * Vanilla JavaScript UI behaviors for all user pages
 */

(function() {
  'use strict';

  // Highlight active sidebar navigation based on data-nav attribute or href fallback
  function setupActiveNav() {
    const urlParams = new URLSearchParams(window.location.search);
    const queryPage = (urlParams.get('page') || '').replace(/\.html$/i, '').toLowerCase();
    const path = window.location.pathname;
    const pathFile = path.split('/').pop().replace(/\.(html|php)$/i, '').toLowerCase() || 'dashboard';
    const page = (pathFile === 'index' && queryPage) ? queryPage : (queryPage || pathFile);
    const parentMap = {
      'index': 'dashboard',
      'dashboard': 'dashboard',
      'settings': 'profile',
      'request-details': 'requests',
      'request-donation': 'requests',
      'edit-donation': 'donations',
      'view-item': 'browse-donations',
      'help-center': 'help',
      'help': 'help',
      'messages': 'activity-log'
    };
    const activeNavKey = parentMap[page] || page;

    document.querySelectorAll('.sidebar-link').forEach(link => {
      const navKey = link.getAttribute('data-nav') || (link.getAttribute('href') || '').split('/').pop().replace(/\.(html|php)$/i, '').toLowerCase();
      link.classList.remove('is-active', 'active', 'sidebar-link--active');
      link.removeAttribute('aria-current');
      if (navKey === activeNavKey) {
        link.classList.add('sidebar-link--active');
        link.setAttribute('aria-current', 'page');
      }
    });
  }

  // Topbar dropdown toggle
  function setupTopbarUser() {
    const btn = document.getElementById('topbarUserMenuBtn') || document.getElementById('userUserMenuBtn');
    const dd = document.getElementById('topbarDropdownMenu') || document.getElementById('userDropdownMenu') || document.getElementById('topbarDropdown');
    if (!btn || !dd) return;

    function closeDropdown() {
      dd.classList.remove('is-open');
      dd.style.display = 'none';
      btn.setAttribute('aria-expanded', 'false');
      const chev = btn.querySelector('.topbar-chevron, svg:last-of-type');
      if (chev) chev.style.transform = '';
    }

    function openDropdown() {
      dd.classList.add('is-open');
      dd.style.display = 'flex';
      btn.setAttribute('aria-expanded', 'true');
      const chev = btn.querySelector('.topbar-chevron, svg:last-of-type');
      if (chev) chev.style.transform = 'rotate(180deg)';
    }

    btn.addEventListener('click', function(e) {
      e.stopPropagation();
      if (dd.classList.contains('is-open') || dd.style.display === 'flex') {
        closeDropdown();
      } else {
        openDropdown();
      }
    });

    document.addEventListener('click', function(e) {
      if (!btn.contains(e.target) && !dd.contains(e.target)) {
        closeDropdown();
      }
    });

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeDropdown();
      }
    });
  }

  // Flash Message Helper (F-23 Shared Notification Design System)
  window.showPortalFlash = function(type, message, titleText) {
    const existing = document.getElementById('portal-flash-msg');
    if (existing) existing.remove();

    const kind = ['success', 'error', 'warning', 'info', 'neutral'].includes(type) ? type : 'error';
    const iconSvg = kind === 'success'
      ? '<svg class="icd-alert__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>'
      : (kind === 'warning'
        ? '<svg class="icd-alert__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
        : (kind === 'info' || kind === 'neutral'
          ? '<svg class="icd-alert__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
          : '<svg class="icd-alert__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>'));

    const flash = document.createElement('div');
    flash.id = 'portal-flash-msg';
    flash.className = `icd-alert icd-alert--${kind}`;
    flash.setAttribute('role', (kind === 'error' || kind === 'warning') ? 'alert' : 'status');
    const titleHtml = titleText ? `<div class="icd-alert__title">${escapeHtml(titleText)}</div>` : '';
    flash.innerHTML = `
      <div class="icd-alert__body">
        ${iconSvg}
        <div>${titleHtml}<div>${escapeHtml(message)}</div></div>
      </div>
      <button type="button" class="icd-alert__close" aria-label="Dismiss notification" onclick="this.parentElement.remove()">&times;</button>
    `;

    const container = document.querySelector('.user-content') || document.querySelector('.admin-content');
    if (container) {
      container.insertBefore(flash, container.firstChild);
      if (kind === 'success' || kind === 'info') {
        setTimeout(() => { if (flash.parentElement) flash.remove(); }, 6500);
      }
    }
  };

  // Logout Confirmation Overlay Modal
  function initLogoutModal() {
    let modal = document.getElementById('logoutConfirmModal');
    if (!modal) {
      modal = document.createElement('div');
      modal.id = 'logoutConfirmModal';
      modal.className = 'modal-backdrop';
      modal.style.cssText = 'position:fixed;inset:0;width:100vw;height:100dvh;background:rgba(15,23,42,0.62);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;z-index:10050;padding:20px;box-sizing:border-box;';
      modal.setAttribute('role', 'dialog');
      modal.setAttribute('aria-modal', 'true');
      modal.setAttribute('aria-labelledby', 'logoutModalTitle');
      modal.innerHTML = `
        <div style="background:#FFFFFF;border-radius:18px;max-width:390px;width:100%;padding:28px 24px;text-align:center;box-shadow:0 20px 45px rgba(20,33,61,0.25);border:1px solid #E2E8F0;">
          <div style="width:52px;height:52px;border-radius:50%;background:#FEE2E2;color:#DC2626;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
              <polyline points="16 17 21 12 16 7"/>
              <line x1="21" x2="9" y1="12" y2="12"/>
            </svg>
          </div>
          <h3 id="logoutModalTitle" style="font-size:18px;font-weight:700;color:#1E293B;margin:0 0 8px;font-family:var(--font-heading, inherit);">Confirm Logout</h3>
          <p style="font-size:13.5px;color:#64748B;line-height:1.55;margin:0 0 24px;">Are you sure you want to log out of your account?</p>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <button type="button" id="logoutModalCancelBtn" class="btn" style="padding:10px 16px;font-size:14px;font-weight:600;border-radius:10px;border:1px solid #CBD5E1;color:#475569;background:#FFFFFF;cursor:pointer;">
              Cancel
            </button>
            <button type="button" id="logoutModalConfirmBtn" class="btn" style="padding:10px 16px;font-size:14px;font-weight:600;border-radius:10px;background:#E0553D;color:#FFFFFF;border:none;cursor:pointer;">
              Log Out
            </button>
          </div>
        </div>
      `;
      document.body.appendChild(modal);

      let lastTrigger = null;
      let savedScrollY = 0;

      function closeModal() {
        modal.classList.remove('open');
        modal.style.display = 'none';
        modal.style.opacity = '0';
        modal.style.visibility = 'hidden';
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
        window.scrollTo(0, savedScrollY);
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
          try { lastTrigger.focus(); } catch (err) {}
        }
      }

      function openModal(e) {
        if (e) e.preventDefault();
        lastTrigger = (e && e.currentTarget) || document.activeElement;
        savedScrollY = window.scrollY || window.pageYOffset || 0;
        if (modal.parentNode !== document.body) document.body.appendChild(modal);
        modal.classList.add('open');
        modal.style.display = 'flex';
        modal.style.opacity = '1';
        modal.style.visibility = 'visible';
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        const cancelBtn = modal.querySelector('#logoutModalCancelBtn');
        if (cancelBtn) setTimeout(() => cancelBtn.focus(), 20);
      }

      modal.querySelector('#logoutModalCancelBtn').addEventListener('click', closeModal);
      modal.addEventListener('click', function(e) {
        if (e.target === modal) closeModal();
      });
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
      });

      modal.querySelector('#logoutModalConfirmBtn').addEventListener('click', function() {
        const isSubdir = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
        window.location.href = isSubdir ? '../logout.html' : 'logout.html';
      });

      // Bind all logout triggers
      document.addEventListener('click', function(e) {
        const trigger = e.target.closest('.sidebar-link--logout, #sidebarLogoutBtn, .btn-logout, a.dropdown-danger, a[href*="logout.php"], a[href*="logout.html"]');
        if (trigger) {
          openModal(e);
        }
      });
    }
  }

  // Auth & Profile Guard for User Portal
  function checkUserSession() {
    // If PHP session is injected into window.ICD_SESSION, sync it to localStorage
    if (window.ICD_SESSION && window.ICD_SESSION.loggedIn) {
      try {
        if (!localStorage.getItem('icd_token')) {
          localStorage.setItem('icd_token', 'session-' + Date.now());
        }
        if (!localStorage.getItem('icd_user')) {
          const parts = (window.ICD_SESSION.name || 'Maria Santos').split(' ');
          localStorage.setItem('icd_user', JSON.stringify({
            id: 1,
            first_name: parts[0] || 'Maria',
            last_name: parts.slice(1).join(' ') || 'Santos',
            email: 'user@icaredonate.test',
            role: window.ICD_SESSION.role || 'user'
          }));
        }
      } catch(e) {}
    }

    let token = null;
    let user = null;
    try {
      token = localStorage.getItem('icd_token');
      user = JSON.parse(localStorage.getItem('icd_user') || 'null');
    } catch(e) {}

    if (!token || !user) {
      const isSubdir = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
      const page = window.location.pathname.split('/').pop() || 'dashboard.html';
      const target = isSubdir ? `user/${page}${window.location.search}` : page;
      window.location.href = isSubdir ? `../login.html?redirect=${encodeURIComponent(target)}` : `login.html?redirect=${encodeURIComponent(target)}`;
      return false;
    }

    const adminRoles = ['admin', 'head_admin', 'superadmin', 'donation_admin', 'campaign_admin', 'moderator', 'support_admin'];
    const curUserPage = (window.location.pathname.split('/').pop() || '').toLowerCase();
    if (adminRoles.includes(user.role) && (curUserPage === '' || curUserPage === 'dashboard.html' || curUserPage === 'index.html')) {
      window.location.href = '../admin/index.html';
      return false;
    }

    const fullName = `${user.first_name || ''} ${user.last_name || ''}`.trim() || 'Community Member';
    const initials = ((user.first_name ? user.first_name[0] : '') + (user.last_name ? user.last_name[0] : '')).toUpperCase() || 'CM';

    document.querySelectorAll('#topbarUserName, #user-topbar-name, .topbar-user-name, #user-sidebar-name, [data-user-name]').forEach(el => el.textContent = fullName);
    document.querySelectorAll('#topbarUserRole, .topbar-user-role').forEach(el => el.textContent = adminRoles.includes(user.role) ? 'Administrator' : 'Verified Member');
    document.querySelectorAll('#topbarUserAvatar, #topbarUserInitials, .topbar-avatar, .user-avatar-circle').forEach(el => {
      if (el.tagName === 'SPAN' || el.classList.contains('topbar-avatar-initials') || el.classList.contains('user-avatar-circle')) el.textContent = initials;
    });

    // Also update any raw span inside #topbarUserMenuBtn
    document.querySelectorAll('#topbarUserMenuBtn > span:not(.user-avatar-circle)').forEach(el => {
      if (!el.querySelector('svg') && !el.classList.contains('topbar-chevron')) {
        el.textContent = fullName;
      }
    });

    document.documentElement.classList.add('portal-hydrated');
    return true;
  }

  // Synchronous early hydration if elements already parsed
  try {
    checkUserSession();
  } catch(e) {}

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function icd_formatRole(role) {
    const key = String(role || 'donor').trim().toLowerCase().replace(/[\s-]+/g, '_');
    const map = {
      donor: 'Donor',
      requester: 'Requester',
      user: 'Community Member',
      member: 'Community Member',
      admin: 'Administrator',
      head_admin: 'Head Administrator',
      superadmin: 'Super Administrator',
      donation_admin: 'Donation Administrator',
      campaign_admin: 'Campaign Administrator',
      support_admin: 'Support Administrator',
      moderator: 'Moderator'
    };
    return map[key] || key.replace(/_/g, ' ').replace(/\b\w/g, ch => ch.toUpperCase());
  }

  function icd_formatDate(input, fmtOverride) {
    if (!input) return '—';
    const d = (input instanceof Date) ? input : new Date(input);
    if (isNaN(d.getTime())) return String(input);
    let fmt = fmtOverride;
    if (!fmt) {
      try { fmt = localStorage.getItem('icd_date_format') || 'MMM D, YYYY'; } catch (e) { fmt = 'MMM D, YYYY'; }
    }
    if (fmt === 'YYYY-MM-DD') {
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${y}-${m}-${day}`;
    }
    if (fmt === 'MM/DD/YYYY') {
      return `${String(d.getMonth() + 1).padStart(2, '0')}/${String(d.getDate()).padStart(2, '0')}/${d.getFullYear()}`;
    }
    if (fmt === 'DD/MM/YYYY') {
      return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}/${d.getFullYear()}`;
    }
    return d.toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
  }

  function icd_actionsBase() {
    if (typeof window.icd_actionsBase === 'function' && window.icd_actionsBase !== icd_actionsBase) {
      return window.icd_actionsBase();
    }
    const host = window.location.hostname;
    if (host === 'localhost' || host === '127.0.0.1') {
      const p = window.location.pathname;
      const idxFrontend = p.indexOf('/frontend/');
      if (idxFrontend !== -1) {
        return p.substring(0, idxFrontend);
      }
      const idxUser = p.indexOf('/user/');
      if (idxUser !== -1) {
        return p.substring(0, idxUser);
      }
      const idxAdmin = p.indexOf('/admin/');
      if (idxAdmin !== -1) {
        return p.substring(0, idxAdmin);
      }
      const match = p.match(/^(\/[^\/]+)/);
      if (match && match[1] !== '/actions') {
        return match[1];
      }
      return '';
    }
    return 'https://icaredonate.onrender.com';
  }
  window.icd_actionsBase = icd_actionsBase;

  let _userCsrfToken = null;
  async function ensureUserCsrfToken(forceRefresh = false) {
    if (_userCsrfToken && !forceRefresh) return _userCsrfToken;
    if (forceRefresh) _userCsrfToken = null;
    try {
      const res = await fetch(icd_actionsBase() + '/actions/csrf_token.php', { credentials: 'include' });
      const data = await res.json().catch(() => null);
      if (data && data.csrf_token) _userCsrfToken = data.csrf_token;
    } catch (e) {}
    return _userCsrfToken;
  }

  // ── Authenticated API Client ──────────────────────────────────────────────
  async function fetchWithAuth(url, options = {}) {
    let token = null;
    try {
      token = localStorage.getItem('icd_token');
    } catch(e) {}

    const method = String(options.method || 'GET').toUpperCase();
    const headers = Object.assign({
      'Accept': 'application/json'
    }, options.headers || {});

    if (token) {
      headers['Authorization'] = 'Bearer ' + token;
    }
    if (method !== 'GET' && method !== 'HEAD') {
      const csrf = await ensureUserCsrfToken();
      if (csrf) {
        headers['X-CSRF-Token'] = csrf;
      }
    }

    const fullUrl = (typeof url === 'string' && url.startsWith('http')) ? url : (icd_actionsBase() + url);

    const opts = Object.assign({}, options, {
      credentials: 'include',
      headers: headers
    });

    let res;
    try {
      res = await fetch(fullUrl, opts);
    } catch (netErr) {
      throw new Error('Network error: Unable to reach server. Please check your connection.');
    }

    if (res.status === 401) {
      // Session expired or invalid
      try {
        localStorage.removeItem('icd_token');
        localStorage.removeItem('icd_user');
      } catch(e) {}
      const isSubdir = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
      const page = window.location.pathname.split('/').pop() || 'dashboard.html';
      const target = isSubdir ? `user/${page}${window.location.search}` : page;
      window.location.href = isSubdir ? `../login.html?redirect=${encodeURIComponent(target)}` : `login.html?redirect=${encodeURIComponent(target)}`;
      throw new Error('Session expired. Please log in again.');
    }

    return res;
  }

  // ── Dynamic Dashboard Data Loader ─────────────────────────────────────────
  async function loadDashboardData() {
    const activityContainer = document.getElementById('recentActivityContainer');
    const welcomeUserEl = document.getElementById('welcomeUserName');
    const statCompletedBadge = document.getElementById('statCompletedBadge');
    const statMyDonations = document.getElementById('statMyDonations');
    const statMyRequests = document.getElementById('statMyRequests');
    const statInProgress = document.getElementById('statInProgress');
    const statCompleted = document.getElementById('statCompleted');
    const notifBadge = document.getElementById('sidebarNotifBadge');
    const activeListingsContainer = document.getElementById('activeListingsContainer');

    if (activityContainer) {
      activityContainer.innerHTML = `
        <div style="padding: 36px 20px; text-align: center; color: var(--color-text-muted, #64748B);">
          <div class="btn-spinner" style="display:inline-block; width:22px; height:22px; border:2.5px solid #CBD5E1; border-top-color:var(--color-primary, #1F4FA3); border-radius:50%; animation:spin 0.8s linear infinite; margin-bottom:10px;"></div>
          <div style="font-size:13.5px;">Loading your recent activity...</div>
        </div>
      `;
    }

    try {
      const res = await fetchWithAuth('/actions/user_dashboard.php');
      let data;
      try {
        data = await res.json();
      } catch (jsonErr) {
        throw new Error(`Server returned status ${res.status} with non-JSON response.`);
      }

      if (!res.ok || !data || !data.success) {
        throw new Error((data && data.message) ? data.message : 'Failed to retrieve dashboard records.');
      }

      // 1. User name
      const user = data.user || {};
      const firstName = user.first_name || (user.name ? user.name.split(' ')[0] : 'Member');
      if (welcomeUserEl) {
        welcomeUserEl.textContent = firstName;
      }

      // Sync updated user into localStorage
      try {
        const stored = JSON.parse(localStorage.getItem('icd_user') || '{}');
        const updated = Object.assign({}, stored, user);
        localStorage.setItem('icd_user', JSON.stringify(updated));
      } catch(e) {}

      // 2. Aggregate statistics
      const stats = data.stats || {};
      if (statMyDonations) statMyDonations.textContent = stats.donations ?? 0;
      if (statMyRequests) statMyRequests.textContent = stats.requests ?? 0;
      if (statInProgress) statInProgress.textContent = stats.in_progress ?? 0;
      if (statCompleted) statCompleted.textContent = stats.completed ?? 0;
      if (statCompletedBadge) statCompletedBadge.textContent = stats.completed ?? 0;

      // Sidebar notifications badge
      if (notifBadge) {
        const unread = stats.unread_notifications || 0;
        notifBadge.textContent = unread;
        notifBadge.style.display = unread > 0 ? 'inline-block' : 'none';
      }

      // 3. Render recent activity (wireframe alignment with preserved icons)
      if (activityContainer) {
        let activities = data.recent_activity || [];
        if (activities.length === 0) {
          activityContainer.innerHTML = `
            <div style="padding:36px 16px;text-align:center;color:var(--color-text-muted,#64748B);">
              <div style="font-weight:600;font-size:14px;margin-bottom:4px;color:var(--color-text,#1E293B);">No recent activity recorded yet</div>
              <div style="font-size:12.5px;">Your donation listings, request submissions, and handovers will appear here.</div>
            </div>
          `;
          return;
        }

        let html = '';
        activities.forEach((item, idx) => {
          const isLast = (idx === activities.length - 1);
          const t = (item.type || '').toLowerCase();
          const isDonation = t === 'donation';
          const isClaim = t === 'claim' || t === 'transaction' || (item.title && item.title.toLowerCase().includes('handover'));

          let iconBg = '#EEF2FF';
          let iconBorder = '#C7D2FE';
          let iconColor = '#1F4FA3';
          let iconSvg = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' + iconColor + '" stroke-width="2.2"><polyline points="20 12 20 22 4 22 4 12"/><rect width="20" height="5" x="2" y="7"/><line x1="12" x2="12" y1="22" y2="7"/></svg>';

          if (isClaim) {
            iconBg = '#F5F3FF';
            iconBorder = '#DDD6FE';
            iconColor = '#7C3AED';
            iconSvg = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' + iconColor + '" stroke-width="2.2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>';
          } else if (!isDonation) {
            iconBg = '#FFF0EC';
            iconBorder = '#FECACA';
            iconColor = '#E0553D';
            iconSvg = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' + iconColor + '" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>';
          }

          const timeStr = item.time_ago || item.created_at || 'Recently';
          const titleStr = item.title || (isDonation ? 'Donation Listing Update' : 'Assistance Request Update');
          const descStr = item.text || item.description || 'Status update or handover confirmation';

          html += `
            <div style="display:flex;gap:12px;align-items:flex-start;padding:14px 16px;transition:background 0.15s ease;${!isLast ? 'border-bottom:1px solid var(--color-border, #E2E8F0);' : ''}" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background='transparent'">
              <div style="width:38px;height:38px;border-radius:10px;background:${iconBg};border:1px solid ${iconBorder};display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:2px;">
                ${iconSvg}
              </div>
              <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:6px;margin-bottom:3px;">
                  <span style="font-size:11px;font-weight:700;color:#64748B;background:#F1F5F9;padding:2px 8px;border-radius:9999px;">${escapeHtml(timeStr)}</span>
                </div>
                <div style="font-size:13.5px;font-weight:700;color:var(--color-text, #1E293B);margin-bottom:3px;">${escapeHtml(titleStr)}</div>
                <div style="font-size:12.5px;color:var(--color-text-muted, #64748B);line-height:1.45;">${escapeHtml(descStr)}</div>
              </div>
            </div>
          `;
        });
        activityContainer.innerHTML = html;
      }

      // 4. Render Active Listings & Claims (wireframe alignment)
      if (activeListingsContainer) {
        let listings = data.active_listings || [];

        if (listings.length === 0) {
          activeListingsContainer.innerHTML = `
            <tr>
              <td colspan="5" style="padding: 36px 16px; text-align: center; color: var(--color-text-muted, #64748B);">
                <div style="font-weight: 600; font-size: 14px; margin-bottom: 4px; color: var(--color-text, #1E293B);">No active listings or claims yet</div>
                <div style="font-size: 12.5px;">Your active donations and assistance requests will appear here once submitted.</div>
              </td>
            </tr>
          `;
          return;
        }

        let rowsHtml = '';
        listings.forEach(item => {
          let statusBadge = '';
          const s = (item.status || '').toLowerCase();
          if (s === 'approved' || s === 'active') {
            statusBadge = '<span style="display:inline-flex;align-items:center;gap:6px;padding:4px 11px;font-size:12px;font-weight:700;border-radius:9999px;background:#DCFCE7;color:#15803D;border:1px solid #86EFAC;"><span style="width:6px;height:6px;border-radius:50%;background:#16A34A;"></span>Approved</span>';
          } else if (s === 'pending') {
            statusBadge = '<span style="display:inline-flex;align-items:center;gap:6px;padding:4px 11px;font-size:12px;font-weight:700;border-radius:9999px;background:#FEF3C7;color:#B45309;border:1px solid #FCD34D;"><span style="width:6px;height:6px;border-radius:50%;background:#D97706;"></span>Pending Review</span>';
          } else if (s === 'claimed' || s === 'scheduled') {
            statusBadge = '<span style="display:inline-flex;align-items:center;gap:6px;padding:4px 11px;font-size:12px;font-weight:700;border-radius:9999px;background:#EDE9FE;color:#6D28D9;border:1px solid #C4B5FD;"><span style="width:6px;height:6px;border-radius:50%;background:#7C3AED;"></span>Claim Scheduled</span>';
          } else if (s === 'completed') {
            statusBadge = '<span style="display:inline-flex;align-items:center;gap:6px;padding:4px 11px;font-size:12px;font-weight:700;border-radius:9999px;background:#E0F2FE;color:#0369A1;border:1px solid #BAE6FD;"><span style="width:6px;height:6px;border-radius:50%;background:#0284C7;"></span>Completed</span>';
          } else {
            statusBadge = '<span style="display:inline-flex;align-items:center;gap:6px;padding:4px 11px;font-size:12px;font-weight:700;border-radius:9999px;background:#F1F5F9;color:#475569;border:1px solid #CBD5E1;"><span style="width:6px;height:6px;border-radius:50%;background:#94A3B8;"></span>' + escapeHtml(item.status) + '</span>';
          }

          const actionLabel = item.action_label || (s === 'pending' ? 'Edit' : (s === 'claimed' ? 'Claim Pass' : 'Details'));
          const actionUrl = item.action_url || (s === 'pending' ? ('edit-donation.html?id=' + (item.id || '')) : (s === 'claimed' ? 'transactions.html' : ('view-item.html?id=' + (item.id || ''))));

          let actionBtnStyle = 'display:inline-flex;align-items:center;gap:5px;font-size:12px;padding:5px 13px;text-decoration:none;border-radius:6px;font-weight:700;transition:all 0.15s ease;white-space:nowrap;';
          if (s === 'pending') {
            actionBtnStyle += 'background:#FFFBEB;color:#D97706;border:1px solid #FDE68A;';
          } else if (s === 'claimed' || s === 'scheduled') {
            actionBtnStyle += 'background:#F5F3FF;color:#7C3AED;border:1px solid #DDD6FE;';
          } else {
            actionBtnStyle += 'background:#EEF2FF;color:#1F4FA3;border:1px solid #C7D2FE;';
          }

          rowsHtml += `
            <tr style="border-bottom: 1px solid var(--color-border, #E2E8F0); transition: background 0.15s ease;" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background='transparent'">
              <td style="padding: 14px 16px;">
                <div style="font-weight: 700; color: #1E293B; font-size: 13.5px;">${escapeHtml(item.title)}</div>
                <div style="margin-top: 3px;">
                  <span style="font-size: 11px; color: #2563EB; background: #EFF6FF; border: 1px solid #DBEAFE; padding: 2px 7px; border-radius: 5px; font-weight: 700; font-family: ui-monospace, monospace;">${escapeHtml(item.ref_code)}</span>
                </div>
              </td>
              <td style="padding: 14px 16px;">
                <span style="display:inline-block;padding:3px 9px;font-size:12px;font-weight:600;border-radius:6px;background:#F1F5F9;color:#334155;border:1px solid #E2E8F0;">${escapeHtml(item.category)}</span>
              </td>
              <td style="padding: 14px 16px; font-size: 13px; color: #0F172A; font-weight: 700;">${escapeHtml(item.quantity)}</td>
              <td style="padding: 14px 16px;">${statusBadge}</td>
              <td style="padding: 14px 16px; text-align: right;">
                <a href="${escapeHtml(actionUrl)}" style="${actionBtnStyle}">
                  ${escapeHtml(actionLabel)} →
                </a>
              </td>
            </tr>
          `;
        });

        activeListingsContainer.innerHTML = `
          <div style="overflow-x: auto; border: 1px solid var(--color-border, #E2E8F0); border-radius: 8px;">
            <table style="width: 100%; border-collapse: collapse; text-align: left;">
              <thead>
                <tr style="background: #F8FAFC; border-bottom: 1px solid var(--color-border, #E2E8F0); font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted, #64748B);">
                  <th style="padding: 10px 16px; font-weight: 600;">Item Reference</th>
                  <th style="padding: 10px 16px; font-weight: 600;">Category</th>
                  <th style="padding: 10px 16px; font-weight: 600;">Quantity</th>
                  <th style="padding: 10px 16px; font-weight: 600;">Status</th>
                  <th style="padding: 10px 16px; font-weight: 600; text-align: right;">Actions</th>
                </tr>
              </thead>
              <tbody>
                ${rowsHtml}
              </tbody>
            </table>
          </div>
        `;
      }

    } catch (err) {
      if (activityContainer) {
        activityContainer.innerHTML = `
          <div style="padding: 28px 20px; text-align: center;">
            <div style="color: #DC2626; font-size: 14px; font-weight: 600; margin-bottom: 6px;">Failed to load activity</div>
            <p style="color: #64748B; font-size: 13px; margin: 0 0 14px;">${escapeHtml(err.message || 'Server connection error.')}</p>
            <button type="button" class="btn btn-outline btn-sm" onclick="window.loadDashboardData()" style="font-size: 12.5px; padding: 6px 14px;">
              Retry
            </button>
          </div>
        `;
      }
      if (activeListingsContainer) {
        activeListingsContainer.innerHTML = `
          <div style="padding: 28px 20px; text-align: center;">
            <div style="color: #DC2626; font-size: 14px; font-weight: 600; margin-bottom: 6px;">Failed to load active listings</div>
            <p style="color: #64748B; font-size: 13px; margin: 0 0 14px;">${escapeHtml(err.message || 'Server connection error.')}</p>
            <button type="button" class="btn btn-outline btn-sm" onclick="window.loadDashboardData()" style="font-size: 12.5px; padding: 6px 14px;">
              Retry
            </button>
          </div>
        `;
      }
    }
  }

  // ── Dynamic Notifications Loader & Filter Tabs & Mark-All-Read ───────────
  let currentNotifFilter = 'all';
  let cachedNotifsList = [];

  function updateNotifBadgeUI(badgeEl, unreadCount) {
    if (!badgeEl) return;
    const count = Math.max(0, Number(unreadCount) || 0);
    const prevCount = badgeEl.dataset.prevCount !== undefined ? Number(badgeEl.dataset.prevCount) : null;
    badgeEl.dataset.prevCount = String(count);

    if (count > 0) {
      badgeEl.classList.remove('icd-notif-badge--hiding');
      badgeEl.textContent = String(count);
      badgeEl.style.display = 'inline-block';
      if (prevCount === null || prevCount !== count) {
        badgeEl.classList.remove('icd-notif-badge--pop');
        void badgeEl.offsetWidth;
        badgeEl.classList.add('icd-notif-badge--pop');
      }
    } else {
      if (badgeEl.style.display !== 'none' && prevCount !== null && prevCount > 0) {
        badgeEl.classList.add('icd-notif-badge--hiding');
        setTimeout(function() {
          if (Number(badgeEl.dataset.prevCount) === 0) {
            badgeEl.style.display = 'none';
            badgeEl.classList.remove('icd-notif-badge--hiding');
          }
        }, 200);
      } else {
        badgeEl.style.display = 'none';
      }
      badgeEl.textContent = '0';
    }
  }

  async function refreshSidebarNotifBadge() {
    const notifBadge = document.getElementById('sidebarNotifBadge');
    if (!notifBadge) return;
    try {
      const res = await fetchWithAuth('/actions/notifications.php');
      if (!res.ok) {
        updateNotifBadgeUI(notifBadge, 0);
        return;
      }
      const data = await res.json();
      if (data && data.success) {
        const unreadCount = Number(data.unread_count ?? (Array.isArray(data.notifications) ? data.notifications.filter(n => !n.is_read).length : 0));
        updateNotifBadgeUI(notifBadge, unreadCount);
      }
    } catch (e) {
      updateNotifBadgeUI(notifBadge, 0);
    }
  }

  window.addEventListener('pageshow', function (ev) {
    let tok = null;
    let usr = null;
    try {
      tok = localStorage.getItem('icd_token');
      usr = localStorage.getItem('icd_user');
    } catch (e) {}
    if (!tok || !usr) {
      document.documentElement.style.visibility = 'hidden';
      const isSubdir = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
      window.location.replace(isSubdir ? '../login.html' : 'login.html');
      return;
    }
    if (ev.persisted) {
      refreshSidebarNotifBadge();
      if (typeof window.fetchWithAuth === 'function') {
        window.fetchWithAuth('/actions/user_profile.php').then(function (res) {
          if (res && res.status === 401) {
            try { localStorage.removeItem('icd_token'); localStorage.removeItem('icd_user'); } catch (e) {}
            const isSubdir = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
            window.location.replace(isSubdir ? '../login.html' : 'login.html');
          }
        }).catch(function () {});
      }
    }
  });

  function filterNotifs(items, filter) {
    if (filter === 'all') return items;
    if (filter === 'unread') return items.filter(n => !n.is_read);
    if (filter === 'match') return items.filter(n => (n.type || '').includes('match') || (n.type || '').includes('claim') || (n.type || '').includes('handover'));
    if (filter === 'system') return items.filter(n => (n.type || '').includes('verif') || (n.type || '').includes('approv') || (n.type || '').includes('system') || (n.type || '').includes('donation') || (n.type || '').includes('request'));
    return items;
  }

  function renderNotifItems() {
    const listEl = document.getElementById('notificationsList');
    if (!listEl) return;
    const items = filterNotifs(cachedNotifsList, currentNotifFilter);

    const unreadCount = cachedNotifsList.filter(n => !n.is_read).length;
    const notifBadge = document.getElementById('sidebarNotifBadge');
    updateNotifBadgeUI(notifBadge, unreadCount);

    const tabUnread = document.getElementById('notifTab-unread');
    if (tabUnread) {
      tabUnread.textContent = `Unread${unreadCount > 0 ? ' (' + unreadCount + ')' : ''}`;
    }

    if (items.length === 0) {
      listEl.innerHTML = `
        <div style="padding: 48px 24px; text-align: center; border-radius: 12px; background: #fff;">
          <div style="width: 48px; height: 48px; border-radius: 50%; background: #F1F5F9; color: #94A3B8; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
            </svg>
          </div>
          <h3 style="font-size: 16px; font-weight: 700; color: #1E293B; margin: 0 0 6px;">All Caught Up!</h3>
          <p style="font-size: 13.5px; color: #64748B; margin: 0;">You have no ${currentNotifFilter === 'unread' ? 'unread ' : ''}notifications at this time.</p>
        </div>
      `;
      return;
    }

    listEl.innerHTML = items.map((n, idx) => {
      const isUnread = !n.is_read;
      const bg = isUnread ? '#EFF6FF' : '#FFFFFF';
      const border = idx < items.length - 1 ? 'border-bottom: 1px solid #F1F5F9;' : '';

      let iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>';
      let iconBg = 'var(--color-primary, #1F4FA3)';
      let iconColor = '#FFFFFF';

      const t = (n.type || '').toLowerCase();
      if (t.includes('match') || t.includes('claim') || t.includes('handover')) {
        iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>';
        iconBg = '#FEF3C7';
        iconColor = '#D97706';
      } else if (t.includes('donation')) {
        iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 12 20 22 4 22 4 12"/><rect width="20" height="5" x="2" y="7"/><line x1="12" x2="12" y1="22" y2="7"/></svg>';
        iconBg = '#E6F4F1';
        iconColor = 'var(--color-primary, #1F4FA3)';
      } else if (t.includes('request')) {
        iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>';
        iconBg = '#FFF0EC';
        iconColor = 'var(--coral, #E0553D)';
      }

      return `
        <div class="card notif-card ${isUnread ? 'is-unread' : 'is-read'}" data-id="${n.id}" onclick="window.markNotifRead(${n.id}, this)" style="padding:16px 20px;border-radius:12px;border:1px solid var(--border, #E2E8F0);background:${bg};${border}display:flex;gap:14px;align-items:flex-start;cursor:pointer;transition:background 0.2s ease;">
          <div style="width:36px;height:36px;border-radius:50%;background:${iconBg};color:${iconColor};display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:2px;">
            ${iconSvg}
          </div>
          <div style="flex:1;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px;">
              <strong style="font-size:14px;color:var(--text, #1E293B);">${escapeHtml(n.title)}</strong>
              ${isUnread ? '<span style="font-size:11px;font-weight:600;background:var(--color-primary,#1F4FA3);color:#fff;padding:2px 8px;border-radius:12px;">New</span>' : '<span style="font-size:11px;color:#94A3B8;">Read</span>'}
            </div>
            <p style="font-size:13.5px;color:#475569;margin:2px 0 6px;line-height:1.45;">
              ${escapeHtml(n.message)}
            </p>
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span style="font-size:11.5px;color:#94A3B8;">${escapeHtml(n.time_ago || '')}</span>
              ${n.link ? `<a href="${n.link}" class="btn btn-sm btn-outline" style="font-size:12px;padding:3px 10px;" onclick="event.stopPropagation()">View &rarr;</a>` : ''}
            </div>
          </div>
        </div>
      `;
    }).join('');
  }

  window.setNotificationFilter = function(filter) {
    currentNotifFilter = filter || 'all';
    document.querySelectorAll('.notif-tab-btn').forEach(btn => {
      if (btn.getAttribute('data-filter') === currentNotifFilter) {
        btn.classList.remove('btn-outline');
        btn.classList.add('btn-primary');
      } else {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline');
      }
    });
    renderNotifItems();
  };

  window.markNotifRead = async function(id, rowEl) {
    if (!id) return;
    const target = cachedNotifsList.find(n => n.id === id);
    if (target && target.is_read) return;

    try {
      const res = await fetchWithAuth('/actions/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_read', id })
      });
      const data = await res.json();
      if (target) target.is_read = true;
      if (data && typeof data.unread_count === 'number') {
        const notifBadge = document.getElementById('sidebarNotifBadge');
        if (notifBadge) {
          notifBadge.textContent = data.unread_count;
          notifBadge.style.display = data.unread_count > 0 ? 'inline-block' : 'none';
        }
      }
      renderNotifItems();
    } catch(e) {}
  };

  async function loadNotificationsData() {
    const listEl = document.getElementById('notificationsList');
    if (!listEl) return;

    listEl.innerHTML = `
      <div style="padding: 36px 20px; text-align: center; color: var(--color-text-muted, #64748B);">
        <div class="btn-spinner" style="display:inline-block; width:22px; height:22px; border:2.5px solid #CBD5E1; border-top-color:var(--color-primary, #1F4FA3); border-radius:50%; animation:spin 0.8s linear infinite; margin-bottom:10px;"></div>
        <div style="font-size:13.5px;">Loading notifications...</div>
      </div>
    `;

    try {
      const res = await fetchWithAuth('/actions/notifications.php');
      let data;
      try {
        data = await res.json();
      } catch (jsonErr) {
        throw new Error(`Server returned status ${res.status} with non-JSON response.`);
      }

      if (!res.ok || !data || !data.success) {
        throw new Error((data && data.message) ? data.message : 'Unable to load notifications.');
      }

      cachedNotifsList = data.notifications || [];
      renderNotifItems();

    } catch (err) {
      listEl.innerHTML = `
        <div style="padding: 32px 20px; text-align: center;">
          <div style="color: #DC2626; font-size: 14px; font-weight: 600; margin-bottom: 6px;">Unable to load notifications</div>
          <p style="color: #64748B; font-size: 13px; margin: 0 0 14px;">${escapeHtml(err.message || 'Server connection error.')}</p>
          <button type="button" class="btn btn-outline btn-sm" onclick="window.loadNotificationsData()" style="font-size: 12.5px; padding: 6px 14px;">
            Retry
          </button>
        </div>
      `;
    }
  }

  async function handleMarkAllRead() {
    const btn = document.getElementById('markAllReadBtn');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Updating...';
    }

    try {
      const res = await fetchWithAuth('/actions/notifications.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ action: 'mark_all_read' })
      });

      const data = await res.json();
      if (!res.ok || !data || !data.success) {
        throw new Error((data && data.message) ? data.message : 'Server failed to mark notifications as read.');
      }

      cachedNotifsList.forEach(n => { n.is_read = true; });
      renderNotifItems();

      if (window.showPortalFlash) {
        window.showPortalFlash('success', 'All notifications marked as read.');
      }

    } catch (err) {
      if (window.showPortalFlash) {
        window.showPortalFlash('error', err.message || 'Failed to mark notifications as read.');
      } else {
        alert(err.message || 'Failed to mark notifications as read.');
      }
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml || 'Mark all as read';
      }
    }
  }

  // ── Dynamic User Donations Loader & Filter ────────────────────────────────
  async function loadUserDonations() {
    const tableWrap = document.getElementById('donationsTableWrap');
    if (!tableWrap) return;

    let allItems = [];
    let currentTab = 'all';
    let searchQuery = '';
    let categoryFilter = 'all';
    let sortBy = 'newest';

    const searchInput = document.getElementById('donationsSearchInput');
    const categorySelect = document.getElementById('donationsCategorySelect');
    const sortSelect = document.getElementById('donationsSortSelect');
    const tabButtons = document.querySelectorAll('.donations-tabs .tab-btn');

    function updateCountBadges() {
      const counts = {
        all: allItems.length,
        pending: 0,
        approved: 0,
        matched: 0,
        completed: 0,
        archived: 0
      };

      allItems.forEach(item => {
        const s = (item.status || '').toLowerCase();
        if (s === 'pending') counts.pending++;
        else if (s === 'approved' || s === 'active') counts.approved++;
        else if (s === 'matched') counts.matched++;
        else if (s === 'completed') counts.completed++;
        else if (s === 'archived') counts.archived++;
      });

      const countAllEl = document.getElementById('countAll');
      const countPendingEl = document.getElementById('countPending');
      const countApprovedEl = document.getElementById('countApproved');
      const countMatchedEl = document.getElementById('countMatched');
      const countCompletedEl = document.getElementById('countCompleted');
      const countArchivedEl = document.getElementById('countArchived');

      if (countAllEl) countAllEl.textContent = counts.all;
      if (countPendingEl) countPendingEl.textContent = counts.pending;
      if (countApprovedEl) countApprovedEl.textContent = counts.approved;
      if (countMatchedEl) countMatchedEl.textContent = counts.matched;
      if (countCompletedEl) countCompletedEl.textContent = counts.completed;
      if (countArchivedEl) countArchivedEl.textContent = counts.archived;
    }

    function renderTable() {
      let filtered = allItems.filter(item => {
        // Tab filter
        const s = (item.status || '').toLowerCase();
        if (currentTab === 'pending' && s !== 'pending') return false;
        if (currentTab === 'approved' && s !== 'approved' && s !== 'active') return false;
        if (currentTab === 'matched' && s !== 'matched') return false;
        if (currentTab === 'completed' && s !== 'completed') return false;
        if (currentTab === 'archived' && s !== 'archived') return false;

        // Category filter (flexible normalized matching for display name, slug, or ampersand differences)
        if (categoryFilter !== 'all') {
          const normItemCat = ((item.category_name || '') + ' ' + (item.category || '')).toLowerCase().replace(/[^a-z0-9]/g, '');
          const normSelCat = categoryFilter.toLowerCase().replace(/[^a-z0-9]/g, '');
          if (!normItemCat.includes(normSelCat)) {
            return false;
          }
        }

        // Search query
        if (searchQuery) {
          const q = searchQuery.toLowerCase();
          const title = (item.title || '').toLowerCase();
          const ref = (item.ref_code || '').toLowerCase();
          const cat = ((item.category_name || '') + ' ' + (item.category || '')).toLowerCase();
          if (!title.includes(q) && !ref.includes(q) && !cat.includes(q)) return false;
        }

        return true;
      });

      // Sort
      if (sortBy === 'oldest') {
        filtered.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
      } else if (sortBy === 'quantity') {
        filtered.sort((a, b) => (b.quantity || 0) - (a.quantity || 0));
      } else {
        filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
      }

      if (filtered.length === 0) {
        tableWrap.innerHTML = `
          <div style="padding: 56px 20px; text-align: center;">
            <div style="width: 54px; height: 54px; border-radius: 50%; background: #F1F5F9; color: #94A3B8; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="11" x2="14" y2="11"/>
              </svg>
            </div>
            <div style="font-size: 16px; font-weight: 700; color: var(--color-text, #1E293B); margin-bottom: 4px;">No donation listings found</div>
            <p style="font-size: 13.5px; color: var(--color-text-muted, #64748B); max-width: 420px; margin: 0 auto 18px;">
              No donations match your selected filter criteria. Try clearing search filters or create a new donation listing.
            </p>
            <a href="offer-donation.html" class="btn btn-primary" style="font-size: 13px; padding: 8px 18px; text-decoration: none;">+ Post New Donation</a>
          </div>
        `;
        return;
      }

      let rows = '';
      const formatCat = (raw) => {
        if (!raw) return 'General';
        const map = {
          'food-groceries': 'Food & Groceries',
          'school-supplies': 'School Supplies',
          'clothing-shoes': 'Clothing & Shoes',
          'medical-first-aid': 'Medical & First Aid',
          'household-goods': 'Household Goods',
          'books-educational': 'Books & Educational',
          'toys-games': 'Toys & Games',
          'electronics-gadgets': 'Electronics & Gadgets',
          'other-essentials': 'Other Essentials'
        };
        const k = String(raw).trim().toLowerCase().replace(/[\s_]+/g, '-');
        return map[k] || String(raw).trim().replace(/[-_]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
      };
      const formatCond = (raw) => {
        if (!raw) return 'Good';
        const map = { new: 'New', like_new: 'Like New', good: 'Good', fair: 'Fair', poor: 'Poor' };
        const k = String(raw).trim().toLowerCase().replace(/[\s-]+/g, '_');
        return map[k] || String(raw).trim().replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
      };

      filtered.forEach(item => {
        let badgeHtml = '';
        const s = (item.status || '').toLowerCase();
        const badgeBase = 'display:inline-flex;align-items:center;white-space:nowrap;font-size:11.5px;font-weight:600;padding:3px 10px;border-radius:999px;line-height:1.25;';
        if (s === 'approved' || s === 'active') {
          badgeHtml = `<span class="status-badge status-badge--active" style="${badgeBase}background:#ECFDF5;color:#065F46;border:1px solid #A7F3D0;">Approved</span>`;
        } else if (s === 'pending') {
          badgeHtml = `<span class="status-badge status-badge--pending" style="${badgeBase}background:#FFFBEB;color:#92400E;border:1px solid #FDE68A;">Pending Review</span>`;
        } else if (s === 'matched') {
          badgeHtml = `<span class="status-badge" style="${badgeBase}background:#EFF6FF;color:#1E40AF;border:1px solid #BFDBFE;">Claim Scheduled</span>`;
        } else if (s === 'completed') {
          badgeHtml = `<span class="status-badge" style="${badgeBase}background:#F1F5F9;color:#475569;border:1px solid #CBD5E1;">Completed</span>`;
        } else if (s === 'archived') {
          badgeHtml = `<span class="status-badge" style="${badgeBase}background:#F1F5F9;color:#475569;border:1px solid #CBD5E1;">Archived</span>`;
        } else {
          badgeHtml = `<span class="status-badge" style="${badgeBase}background:#F8FAFC;color:#475569;border:1px solid #E2E8F0;">${escapeHtml(item.status)}</span>`;
        }

        const rawImg = String(item.image_url || '').trim();
        const imgSrc = (function (raw) {
          if (!raw) return '../assets/images/placeholder.svg';
          if (raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('data:')) return raw;
          const clean = raw.replace(/^(\.\.\/|\.\/|\/)+/, '');
          if (clean.startsWith('uploads/') || clean.startsWith('actions/')) {
            const base = icd_actionsBase();
            return base ? (base + '/' + clean) : ('../' + clean);
          }
          return '../' + clean;
        })(rawImg);

        const catLabel = item.category_name || formatCat(item.category);
        const condLabel = formatCond(item.item_condition);
        const refLabel = item.ref_code || ('REF-' + String(item.id).padStart(5, '0'));

        rows += `
          <tr style="border-bottom: 1px solid var(--border, #E2E8F0); transition: background 0.15s ease;">
            <td style="padding: 14px 16px; width: 92px; vertical-align: middle;">
              <div style="width: 72px; height: 72px; border-radius: 10px; overflow: hidden; background: #F1F5F9; display: flex; align-items: center; justify-content: center; border: 1px solid #E2E8F0;">
                <img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(item.title)}" loading="lazy" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.onerror=null;this.src='../assets/images/placeholder.svg';">
              </div>
            </td>
            <td style="padding: 14px 16px; vertical-align: middle;">
              <a href="view-item.html?id=${item.id}" style="font-weight: 600; color: var(--color-text, #1E293B); font-size: 14px; text-decoration: none; display: block; line-height: 1.35;">
                ${escapeHtml(item.title)}
              </a>
              <div style="font-size: 12.5px; color: #334155; font-weight: 600; font-family: monospace; margin-top: 4px; letter-spacing: 0.02em;">
                ${escapeHtml(refLabel)}
              </div>
            </td>
            <td style="padding: 14px 16px; font-size: 13px; color: #334155; vertical-align: middle;">
              <span class="badge badge-neutral" style="display: inline-block; white-space: nowrap; font-size: 11.5px; font-weight: 600; padding: 3px 10px; background: #F1F5F9; color: #334155; border-radius: 999px;">
                ${escapeHtml(catLabel)}
              </span>
            </td>
            <td style="padding: 14px 16px; font-size: 13px; color: #1E293B; font-weight: 600; white-space: nowrap; vertical-align: middle;">
              ${escapeHtml(item.quantity + ' ' + (item.unit || 'units'))}
            </td>
            <td style="padding: 14px 16px; font-size: 13px; color: #475569; white-space: nowrap; vertical-align: middle;">
              ${escapeHtml(condLabel)}
            </td>
            <td style="padding: 14px 16px; white-space: nowrap; vertical-align: middle;">
              ${badgeHtml}
            </td>
            <td style="padding: 14px 16px; font-size: 12.5px; color: #475569; white-space: nowrap; vertical-align: middle;">
              ${escapeHtml(item.formatted_date || item.created_at || 'Recently')}
            </td>
            <td style="padding: 14px 16px; text-align: right; white-space: nowrap; vertical-align: middle;">
              <div style="display: inline-flex; gap: 6px; align-items: center; justify-content: flex-end; position: relative;">
                <a href="view-item.html?id=${encodeURIComponent(item.id)}&from=my-donations" class="btn btn-sm btn-outline" style="font-size: 12px; padding: 5px 12px; text-decoration: none;">View</a>
                <div class="icd-row-menu-wrap" style="position: relative; display: inline-block;">
                  <button type="button" class="btn btn-sm btn-outline" aria-haspopup="true" aria-expanded="false" aria-label="More actions for ${escapeHtml(item.title)}" style="font-size: 14px; padding: 4px 9px; line-height: 1;" onclick="const m=this.nextElementSibling; const open=m.style.display==='block'; document.querySelectorAll('.icd-row-overflow').forEach(el=>el.style.display='none'); m.style.display=open?'none':'block'; this.setAttribute('aria-expanded', open?'false':'true');">
                    &#8942;
                  </button>
                  <div class="icd-row-overflow" role="menu" style="display:none;position:absolute;right:0;top:calc(100% + 4px);min-width:140px;background:#fff;border:1px solid #E2E8F0;border-radius:10px;box-shadow:0 10px 25px rgba(15,23,42,0.12);z-index:50;padding:4px;text-align:left;">
                    <a href="edit-donation.html?id=${item.id}" role="menuitem" style="display:block;padding:7px 10px;font-size:12.5px;color:#1E293B;text-decoration:none;border-radius:6px;">Edit Listing</a>
                    <a href="support.html?donation_id=${item.id}" role="menuitem" style="display:block;padding:7px 10px;font-size:12.5px;color:#1E293B;text-decoration:none;border-radius:6px;">Contact Support</a>
                    <button type="button" role="menuitem" style="display:block;width:100%;text-align:left;padding:7px 10px;font-size:12.5px;color:#DC2626;background:none;border:none;cursor:pointer;border-radius:6px;" onclick="this.closest('.icd-row-overflow').style.display='none'; if(confirm('Archive this donation listing?')) window.archiveUserDonation(${item.id});">Archive</button>
                  </div>
                </div>
              </div>
            </td>
          </tr>
        `;
      });

      tableWrap.innerHTML = `
        <div style="overflow-x: auto;">
          <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
              <tr style="background: #F8FAFC; border-bottom: 1px solid var(--border, #E2E8F0); font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted, #64748B);">
                <th style="padding: 12px 16px; width: 92px;">Image</th>
                <th style="padding: 12px 16px;">Item Reference &amp; Title</th>
                <th style="padding: 12px 16px; white-space: nowrap;">Category</th>
                <th style="padding: 12px 16px; white-space: nowrap;">Quantity</th>
                <th style="padding: 12px 16px; white-space: nowrap;">Condition</th>
                <th style="padding: 12px 16px; white-space: nowrap;">Status</th>
                <th style="padding: 12px 16px; white-space: nowrap;">Date Posted</th>
                <th style="padding: 12px 16px; text-align: right; white-space: nowrap;">Actions</th>
              </tr>
            </thead>
            <tbody>
              ${rows}
            </tbody>
          </table>
        </div>
      `;
    }

    try {
      const res = await fetchWithAuth('/actions/user_donations.php');
      const data = await res.json();
      if (data && data.success && Array.isArray(data.donations)) {
        allItems = data.donations;
      }
    } catch (e) {
      // Network/offline fallback
    }

    // If empty, keep allItems as an empty array to reflect real database state
    if (!allItems || !Array.isArray(allItems)) {
      allItems = [];
    }

    updateCountBadges();
    renderTable();

    // Event listeners
    tabButtons.forEach(btn => {
      btn.addEventListener('click', () => {
        tabButtons.forEach(b => {
          b.classList.remove('is-active');
          b.style.borderBottomColor = 'transparent';
          b.style.color = '#64748B';
          b.style.fontWeight = '600';
        });
        btn.classList.add('is-active');
        btn.style.borderBottomColor = 'var(--color-primary, #1F4FA3)';
        btn.style.color = 'var(--color-primary, #1F4FA3)';
        btn.style.fontWeight = '700';
        currentTab = btn.getAttribute('data-tab') || 'all';
        renderTable();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', (e) => {
        searchQuery = e.target.value.trim();
        renderTable();
      });
    }

    if (categorySelect) {
      categorySelect.addEventListener('change', (e) => {
        categoryFilter = e.target.value;
        renderTable();
      });
    }

    if (sortSelect) {
      sortSelect.addEventListener('change', (e) => {
        sortBy = e.target.value;
        renderTable();
      });
    }

    window.resetDonationFilters = function() {
      currentTab = 'all';
      searchQuery = '';
      categoryFilter = 'all';
      sortBy = 'newest';
      if (searchInput) searchInput.value = '';
      if (categorySelect) categorySelect.value = 'all';
      if (sortSelect) sortSelect.value = 'newest';
      tabButtons.forEach(btn => {
        const isAll = (btn.getAttribute('data-tab') === 'all');
        btn.classList.toggle('is-active', isAll);
        btn.style.borderBottomColor = isAll ? 'var(--color-primary, #1F4FA3)' : 'transparent';
        btn.style.color = isAll ? 'var(--color-primary, #1F4FA3)' : '#64748B';
        btn.style.fontWeight = isAll ? '700' : '600';
      });
      renderTable();
    };

    window.archiveUserDonation = async function(id) {
      const ok = await window.userConfirmModal({
        title: 'Archive Donation Listing',
        message: 'Are you sure you want to archive this donation listing? It will no longer appear on public community feeds.',
        confirmText: 'Archive Listing',
        variant: 'warning'
      });
      if (!ok) return;
      try {
        const res = await fetchWithAuth('/actions/user_donations.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'archive', id: id })
        });
        const d = await res.json();
        if (!res.ok || !d || !d.success) {
          throw new Error((d && d.message) || 'Failed to archive donation.');
        }
        const target = allItems.find(it => it.id === id);
        if (target) target.status = 'archived';
        updateCountBadges();
        renderTable();
        if (window.showPortalFlash) {
          window.showPortalFlash('success', d.message || 'Listing successfully archived.');
        }
      } catch (err) {
        if (window.showPortalFlash) {
          window.showPortalFlash('error', err.message || 'Unable to archive listing.');
        }
      }
    };
  }

  // ── Reusable Accessible User Confirmation Modal ──────────────────────────
  window.userConfirmModal = function(opts) {
    const o = opts || {};
    const title = String(o.title || 'Confirm Action');
    const message = String(o.message || 'Are you sure you want to proceed?');
    const confirmText = String(o.confirmText || 'Confirm');
    const cancelText = String(o.cancelText || 'Cancel');
    const variant = o.variant || 'primary';
    const triggerEl = document.activeElement;

    return new Promise((resolve) => {
      const existing = document.getElementById('icdUserConfirmBackdrop');
      if (existing) existing.remove();

      const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const backdrop = document.createElement('div');
      backdrop.id = 'icdUserConfirmBackdrop';
      backdrop.style.cssText = [
        'position:fixed;inset:0;z-index:9999;',
        'background:rgba(15,23,42,0.58);backdrop-filter:blur(3px);',
        'display:flex;align-items:center;justify-content:center;padding:16px;',
        reducedMotion ? '' : 'transition:opacity 0.18s ease;'
      ].join('');

      const confirmStyle = variant === 'danger'
        ? 'background:#DC2626;border-color:#DC2626;color:#fff;'
        : variant === 'warning'
          ? 'background:#D97706;border-color:#D97706;color:#fff;'
          : '';

      backdrop.innerHTML =
        '<div role="dialog" aria-modal="true" aria-labelledby="icdUserConfirmTitle" aria-describedby="icdUserConfirmMsg" ' +
        'style="background:#fff;border-radius:14px;max-width:440px;width:100%;max-height:calc(100dvh - 32px);overflow-y:auto;padding:24px;box-shadow:0 20px 50px rgba(15,23,42,0.28);border:1px solid #E2E8F0;">' +
          '<h3 id="icdUserConfirmTitle" style="margin:0 0 8px;font-size:17px;font-weight:700;color:#0F172A;"></h3>' +
          '<p id="icdUserConfirmMsg" style="margin:0 0 18px;font-size:13.5px;color:#475569;line-height:1.55;white-space:pre-line;"></p>' +
          '<div style="display:flex;justify-content:flex-end;gap:10px;">' +
            '<button type="button" id="icdUserConfirmCancel" class="btn btn-outline" style="padding:8px 16px;font-size:13px;"></button>' +
            '<button type="button" id="icdUserConfirmOk" class="btn btn-primary" style="padding:8px 18px;font-size:13px;' + confirmStyle + '"></button>' +
          '</div>' +
        '</div>';

      document.body.appendChild(backdrop);
      const prevOverflow = document.body.style.overflow;
      document.body.style.overflow = 'hidden';

      backdrop.querySelector('#icdUserConfirmTitle').textContent = title;
      backdrop.querySelector('#icdUserConfirmMsg').textContent = message;
      const cancelBtn = backdrop.querySelector('#icdUserConfirmCancel');
      const okBtn = backdrop.querySelector('#icdUserConfirmOk');
      cancelBtn.textContent = cancelText;
      okBtn.textContent = confirmText;

      function cleanup(result) {
        document.removeEventListener('keydown', onKeyDown, true);
        backdrop.remove();
        document.body.style.overflow = prevOverflow;
        if (triggerEl && typeof triggerEl.focus === 'function') {
          try { triggerEl.focus(); } catch (e) {}
        }
        resolve(result);
      }

      function onKeyDown(e) {
        if (e.key === 'Escape') {
          e.preventDefault();
          cleanup(false);
          return;
        }
        if (e.key === 'Tab') {
          const focusables = [cancelBtn, okBtn];
          const first = focusables[0];
          const last = focusables[1];
          if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
          } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
          }
        }
      }

      document.addEventListener('keydown', onKeyDown, true);
      backdrop.addEventListener('click', function(e) {
        if (e.target === backdrop) cleanup(false);
      });
      cancelBtn.addEventListener('click', function() { cleanup(false); });
      okBtn.addEventListener('click', function() { cleanup(true); });
      okBtn.focus();
    });
  };

  // Global <dialog> backdrop-click-to-close UX
  document.addEventListener('click', function(e) {
    if (e.target && e.target.tagName === 'DIALOG' && e.target.open) {
      e.target.close();
    }
  });

  // Expose on window
  window.fetchWithAuth = fetchWithAuth;
  window.icd_ensureCsrfToken = ensureUserCsrfToken;
  window.icd_formatDate = icd_formatDate;
  window.icd_formatRole = icd_formatRole;
  window.escapeHtml = escapeHtml;
  window.loadDashboardData = loadDashboardData;
  window.loadNotificationsData = loadNotificationsData;
  window.refreshSidebarNotifBadge = refreshSidebarNotifBadge;
  window.loadUserDonations = loadUserDonations;
  window.handleMarkAllRead = handleMarkAllRead;
  window.markAllRead = handleMarkAllRead;

  function initUserSidebarDrawerUX() {
    const sidebar = document.querySelector('.user-sidebar');
    if (!sidebar || sidebar.dataset.icdDrawerBound) return;
    sidebar.dataset.icdDrawerBound = '1';

    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('userSidebarToggle');

    function closeDrawer() {
      sidebar.classList.remove('sidebar-open');
      if (backdrop) backdrop.classList.remove('is-active');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
    }

    const brand = sidebar.querySelector('.brand-sidebar-container');
    if (brand && !brand.querySelector('.sidebar-mobile-close')) {
      const closeBtn = document.createElement('button');
      closeBtn.type = 'button';
      closeBtn.className = 'sidebar-mobile-close';
      closeBtn.setAttribute('aria-label', 'Close navigation menu');
      closeBtn.innerHTML = '&times;';
      closeBtn.addEventListener('click', closeDrawer);
      brand.appendChild(closeBtn);
    }

    sidebar.querySelectorAll('.sidebar-link').forEach(function(link) {
      link.addEventListener('click', function() {
        if (window.innerWidth <= 900) {
          closeDrawer();
        }
      });
    });

    let wasOpen = sidebar.classList.contains('sidebar-open');
    const obs = new MutationObserver(function() {
      const isOpen = sidebar.classList.contains('sidebar-open');
      document.body.classList.toggle('nav-drawer-open', isOpen);
      if (wasOpen && !isOpen && toggleBtn && window.innerWidth <= 900) {
        try { toggleBtn.focus(); } catch (e) {}
      }
      wasOpen = isOpen;
    });
    obs.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
  }

  document.addEventListener('DOMContentLoaded', function() {
    if (checkUserSession()) {
      setupActiveNav();
      setupTopbarUser();
      initLogoutModal();
      initUserSidebarDrawerUX();
      (function initUserSidebarScrollUX() {
        const nav = document.querySelector('.user-sidebar .sidebar-nav');
        if (!nav || nav.dataset.scrollBound) return;
        nav.dataset.scrollBound = '1';
        const KEY = 'icd_user_sidebar_scroll';
        function updateFades() {
          const canScroll = nav.scrollHeight > nav.clientHeight + 2;
          nav.classList.toggle('has-scroll-top', canScroll && nav.scrollTop > 4);
          nav.classList.toggle('has-scroll-bottom', canScroll && (nav.scrollTop + nav.clientHeight < nav.scrollHeight - 4));
        }
        try {
          const saved = parseInt(sessionStorage.getItem(KEY) || '0', 10);
          if (Number.isFinite(saved) && saved > 0) nav.scrollTop = saved;
        } catch (e) {}
        const active = nav.querySelector('.sidebar-link.active');
        if (active) {
          const navRect = nav.getBoundingClientRect();
          const actRect = active.getBoundingClientRect();
          if (actRect.top < navRect.top || actRect.bottom > navRect.bottom) {
            active.scrollIntoView({ block: 'nearest' });
          }
        }
        nav.addEventListener('scroll', function () {
          updateFades();
          try { sessionStorage.setItem(KEY, String(Math.round(nav.scrollTop))); } catch (e) {}
        }, { passive: true });
        window.addEventListener('resize', updateFades, { passive: true });
        updateFades();
      })();

      // Automatically sync unread notification badge across all pages
      refreshSidebarNotifBadge();
      (function hydrateUserTopbarAvatar() {
        function applyAvatarUri(uri) {
          document.querySelectorAll('#topbarUserInitials, .user-avatar-circle').forEach(el => {
            el.style.overflow = 'hidden';
            el.innerHTML = `<img src="${uri}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">`;
          });
        }
        try {
          const tok = localStorage.getItem('icd_token');
          if (!tok) return;
          let uid = '';
          try { const u = JSON.parse(localStorage.getItem('icd_user') || '{}'); uid = u.id ? String(u.id) : ''; } catch (e) {}
          const cacheKey = uid ? ('icd_avatar_' + uid) : '';
          window.icd_invalidateAvatarCache = function () {
            try { if (cacheKey) sessionStorage.removeItem(cacheKey); } catch (e) {}
          };
          if (cacheKey) {
            try {
              const cached = JSON.parse(sessionStorage.getItem(cacheKey) || 'null');
              if (cached && cached.uri && (Date.now() - cached.ts < 300000)) {
                applyAvatarUri(cached.uri);
                return;
              }
            } catch (e) {}
          }
          const base = icd_actionsBase();
          fetch(base + '/actions/user_avatar.php', { credentials: 'include', headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + tok } })
            .then(r => r.json())
            .then(d => {
              if (d && d.success && d.has_avatar && d.data_uri) {
                applyAvatarUri(d.data_uri);
                if (cacheKey) {
                  try { sessionStorage.setItem(cacheKey, JSON.stringify({ uri: d.data_uri, ts: Date.now() })); } catch (e) {}
                }
              } else if (d && d.success && !d.has_avatar && cacheKey) {
                try { sessionStorage.removeItem(cacheKey); } catch (e) {}
              }
            }).catch(() => {});
        } catch (e) {}
      })();

      // Automatically trigger loader if on dashboard, notifications, or donations page
      if (document.getElementById('recentActivityContainer')) {
        loadDashboardData();
      }
      if (document.getElementById('notificationsList')) {
        loadNotificationsData();
      }
      if (document.getElementById('donationsTableWrap')) {
        loadUserDonations();
      }
    }
  });

  // ---------------------------------------------------------------------------
  // F-08: Consistent Asia/Manila (PHT) Date/Time Formatter
  // ---------------------------------------------------------------------------
  window.icd_formatDateTime = function (ts, dateOnly) {
    if (!ts) return '';
    try {
      const raw = String(ts).trim();
      const iso = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/.test(raw)
        ? raw.replace(' ', 'T') + '+08:00'
        : raw;
      const d = new Date(iso);
      if (isNaN(d.getTime())) return raw;
      if (dateOnly) {
        return d.toLocaleDateString('en-PH', {
          timeZone: 'Asia/Manila',
          month: 'short',
          day: 'numeric',
          year: 'numeric'
        });
      }
      return d.toLocaleString('en-PH', {
        timeZone: 'Asia/Manila',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
      });
    } catch (e) {
      return String(ts);
    }
  };

  // ---------------------------------------------------------------------------
  // E-02: Custom Accessible Date Picker Modal for Portal Forms
  // ---------------------------------------------------------------------------
  function getManilaTodayYMD() {
    try {
      const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
      }).formatToParts(new Date());
      const map = {};
      parts.forEach(p => { map[p.type] = p.value; });
      return `${map.year}-${map.month}-${map.day}`;
    } catch (e) {
      const now = new Date();
      return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    }
  }

  function formatYMD(y, m, d) {
    return `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
  }

  function parseYMD(str) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(String(str || ''))) return null;
    const [y, m, d] = str.split('-').map(Number);
    return { y, m: m - 1, d };
  }

  window.openPortalDatePicker = function (inputEl, opts) {
    if (!inputEl || inputEl.disabled || inputEl.readOnly) return;
    const existing = document.getElementById('icdPortalDatePicker');
    if (existing) existing.remove();

    const options = opts || {};
    const todayStr = getManilaTodayYMD();
    const minStr = options.minDate || inputEl.getAttribute('min') || '';
    const maxStr = options.maxDate || inputEl.getAttribute('max') || '';

    let selectedStr = /^\d{4}-\d{2}-\d{2}$/.test(inputEl.value) ? inputEl.value : '';
    const todayParts = parseYMD(todayStr) || { y: new Date().getFullYear(), m: new Date().getMonth(), d: new Date().getDate() };
    const initial = parseYMD(selectedStr) || todayParts;
    let viewYear = initial.y;
    let viewMonth = initial.m;

    const triggerEl = document.activeElement;
    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    const backdrop = document.createElement('div');
    backdrop.id = 'icdPortalDatePicker';
    backdrop.className = 'icd-datepicker-backdrop';
    backdrop.innerHTML =
      '<div class="icd-datepicker-card" role="dialog" aria-modal="true" aria-labelledby="icdPortalDpTitle">' +
        '<div class="icd-dp-header">' +
          '<h3 id="icdPortalDpTitle" style="margin:0;font-size:16px;font-weight:700;color:#0F172A;">Select Expiration Date</h3>' +
          '<button type="button" id="icdPortalDpClose" aria-label="Close calendar" style="background:none;border:none;font-size:20px;line-height:1;color:#64748B;cursor:pointer;padding:2px 6px;">&times;</button>' +
        '</div>' +
        '<div class="icd-dp-nav">' +
          '<button type="button" id="icdPortalDpPrev" class="icd-dp-nav-btn" aria-label="Previous month">' +
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>' +
          '</button>' +
          '<strong id="icdPortalDpMonthLabel" style="font-size:14.5px;font-weight:700;color:#1E293B;"></strong>' +
          '<button type="button" id="icdPortalDpNext" class="icd-dp-nav-btn" aria-label="Next month">' +
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>' +
          '</button>' +
        '</div>' +
        '<div class="icd-dp-weekdays" aria-hidden="true">' +
          '<span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span>' +
        '</div>' +
        '<div id="icdPortalDpGrid" class="icd-dp-grid" role="grid"></div>' +
        '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;padding-top:12px;border-top:1px solid #E2E8F0;gap:8px;">' +
          '<button type="button" id="icdPortalDpClear" class="btn btn-outline btn-sm" style="font-size:12px;padding:6px 12px;">Clear</button>' +
          '<div style="display:flex;gap:8px;">' +
            '<button type="button" id="icdPortalDpCancel" class="btn btn-outline btn-sm" style="font-size:12.5px;padding:6px 14px;">Cancel</button>' +
            '<button type="button" id="icdPortalDpConfirm" class="btn btn-primary btn-sm" style="font-size:12.5px;padding:6px 16px;">Confirm Date</button>' +
          '</div>' +
        '</div>' +
      '</div>';

    document.body.appendChild(backdrop);

    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    const monthLabel = backdrop.querySelector('#icdPortalDpMonthLabel');
    const grid = backdrop.querySelector('#icdPortalDpGrid');

    function renderMonth() {
      monthLabel.textContent = `${monthNames[viewMonth]} ${viewYear}`;
      const firstDow = new Date(viewYear, viewMonth, 1).getDay();
      const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
      grid.innerHTML = '';

      for (let i = 0; i < firstDow; i++) {
        const blank = document.createElement('span');
        blank.setAttribute('aria-hidden', 'true');
        grid.appendChild(blank);
      }

      for (let d = 1; d <= daysInMonth; d++) {
        const ymd = formatYMD(viewYear, viewMonth, d);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'icd-dp-day';
        btn.textContent = String(d);
        btn.setAttribute('aria-label', ymd);
        if (ymd === todayStr) btn.classList.add('is-today');
        if (ymd === selectedStr) btn.classList.add('is-selected');
        if ((minStr && ymd < minStr) || (maxStr && ymd > maxStr)) {
          btn.disabled = true;
        } else {
          btn.addEventListener('click', function () {
            selectedStr = ymd;
            renderMonth();
          });
        }
        grid.appendChild(btn);
      }
    }

    function closePicker() {
      document.removeEventListener('keydown', onKey, true);
      backdrop.remove();
      document.body.style.overflow = prevOverflow;
      if (triggerEl && typeof triggerEl.focus === 'function') {
        try { triggerEl.focus(); } catch (e) {}
      }
    }

    function onKey(e) {
      if (e.key === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        closePicker();
      }
    }

    document.addEventListener('keydown', onKey, true);
    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) closePicker();
    });
    backdrop.querySelector('#icdPortalDpClose').addEventListener('click', closePicker);
    backdrop.querySelector('#icdPortalDpCancel').addEventListener('click', closePicker);
    backdrop.querySelector('#icdPortalDpPrev').addEventListener('click', function () {
      viewMonth--;
      if (viewMonth < 0) { viewMonth = 11; viewYear--; }
      renderMonth();
    });
    backdrop.querySelector('#icdPortalDpNext').addEventListener('click', function () {
      viewMonth++;
      if (viewMonth > 11) { viewMonth = 0; viewYear++; }
      renderMonth();
    });
    backdrop.querySelector('#icdPortalDpClear').addEventListener('click', function () {
      inputEl.value = '';
      inputEl.dispatchEvent(new Event('input', { bubbles: true }));
      inputEl.dispatchEvent(new Event('change', { bubbles: true }));
      closePicker();
    });
    backdrop.querySelector('#icdPortalDpConfirm').addEventListener('click', function () {
      if (selectedStr) {
        inputEl.value = selectedStr;
        inputEl.dispatchEvent(new Event('input', { bubbles: true }));
        inputEl.dispatchEvent(new Event('change', { bubbles: true }));
      }
      closePicker();
    });

    renderMonth();
    backdrop.querySelector('#icdPortalDpConfirm').focus();
  };

  window.icd_bindDatePicker = function (inputEl, opts) {
    if (!inputEl || inputEl.dataset.icdDateBound) return;
    inputEl.dataset.icdDateBound = '1';
    const options = opts || {};
    if (options.minDate && !inputEl.getAttribute('min')) {
      inputEl.setAttribute('min', options.minDate);
    }

    if (!inputEl.parentElement.classList.contains('portal-date-wrap')) {
      const wrap = document.createElement('span');
      wrap.className = 'portal-date-wrap';
      inputEl.parentNode.insertBefore(wrap, inputEl);
      wrap.appendChild(inputEl);

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'portal-date-btn';
      btn.setAttribute('aria-label', 'Open calendar picker');
      btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        window.openPortalDatePicker(inputEl, options);
      });
      wrap.appendChild(btn);
    }

    inputEl.addEventListener('click', function (e) {
      if (inputEl.disabled || inputEl.readOnly) return;
      e.preventDefault();
      window.openPortalDatePicker(inputEl, options);
    });
  };

  // ---------------------------------------------------------------------------
  // E-03: Form Draft Autosave & Recovery Helper
  // ---------------------------------------------------------------------------
  window.icd_initDraftAutosave = function (formId, storagePrefix, opts) {
    const form = document.getElementById(formId);
    if (!form) return null;
    const options = opts || {};

    let uid = 'anon';
    try {
      const u = JSON.parse(localStorage.getItem('icd_user') || '{}');
      if (u && u.id) uid = String(u.id);
    } catch (e) {}

    const storageKey = `${storagePrefix}_${uid}`;
    const bar = document.createElement('div');
    bar.className = 'icd-draft-bar';
    bar.style.display = 'none';
    bar.innerHTML =
      '<span class="icd-draft-bar__msg"></span>' +
      '<div class="icd-draft-bar__actions">' +
        '<button type="button" class="btn btn-outline btn-sm icd-draft-discard" style="font-size:12px;padding:4px 10px;">Discard Draft</button>' +
      '</div>';
    form.parentNode.insertBefore(bar, form);

    const msgEl = bar.querySelector('.icd-draft-bar__msg');
    const discardBtn = bar.querySelector('.icd-draft-discard');

    function shouldPersistField(el) {
      if (!el || !el.name) return false;
      const type = (el.type || '').toLowerCase();
      if (type === 'file' || type === 'password' || type === 'submit' || type === 'button' || type === 'reset') return false;
      if (el.name === 'website_url' || el.name === 'csrf_token') return false;
      if (Array.isArray(options.excludeNames) && options.excludeNames.includes(el.name)) return false;
      return true;
    }

    function collectValues() {
      const data = {};
      form.querySelectorAll('input, select, textarea').forEach(el => {
        if (!shouldPersistField(el)) return;
        const type = (el.type || '').toLowerCase();
        if (type === 'checkbox') {
          data[el.name] = Boolean(el.checked);
        } else if (type === 'radio') {
          if (el.checked) data[el.name] = el.value;
        } else {
          data[el.name] = el.value;
        }
      });
      return data;
    }

    function showBar(text, savedStyle) {
      bar.style.display = 'flex';
      bar.classList.toggle('icd-draft-bar--saved', Boolean(savedStyle));
      if (msgEl) msgEl.textContent = text;
    }

    function clearDraft(silent) {
      try { localStorage.removeItem(storageKey); } catch (e) {}
      if (!silent) {
        bar.style.display = 'none';
      }
    }

    // Restore saved draft if present
    try {
      const raw = localStorage.getItem(storageKey);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && parsed.values && typeof parsed.values === 'object') {
          let restoredCount = 0;
          Object.keys(parsed.values).forEach(name => {
            const val = parsed.values[name];
            const els = form.querySelectorAll(`[name="${CSS.escape(name)}"]`);
            els.forEach(el => {
              if (!shouldPersistField(el)) return;
              const type = (el.type || '').toLowerCase();
              if (type === 'checkbox') {
                el.checked = Boolean(val);
              } else if (type === 'radio') {
                el.checked = (el.value === String(val));
              } else if (val !== undefined && val !== null && String(val) !== '') {
                el.value = String(val);
                restoredCount++;
              }
            });
          });
          if (restoredCount > 0) {
            const note = options.hasFileInput
              ? 'Draft restored. Please reselect any photos or proof files before submitting.'
              : 'Draft restored from your previous session.';
            showBar(note, true);
            if (typeof options.onRestore === 'function') {
              try { options.onRestore(parsed.values); } catch (e) {}
            }
          }
        }
      }
    } catch (e) {}

    let timer = null;
    function scheduleSave() {
      if (timer) clearTimeout(timer);
      timer = setTimeout(() => {
        try {
          const values = collectValues();
          localStorage.setItem(storageKey, JSON.stringify({
            updated_at: Date.now(),
            values
          }));
          showBar('Draft saved automatically on this device.', false);
        } catch (e) {}
      }, 350);
    }

    form.addEventListener('input', scheduleSave);
    form.addEventListener('change', scheduleSave);
    form.addEventListener('icd:draft-clear', function () {
      if (timer) clearTimeout(timer);
      clearDraft(false);
    });

    if (discardBtn) {
      discardBtn.addEventListener('click', function () {
        if (timer) clearTimeout(timer);
        clearDraft(false);
        form.reset();
        if (typeof options.onDiscard === 'function') {
          try { options.onDiscard(); } catch (e) {}
        }
        if (window.showPortalFlash) {
          window.showPortalFlash('info', 'Saved draft discarded.');
        }
      });
    }

    return { clear: () => clearDraft(false) };
  };

})();
