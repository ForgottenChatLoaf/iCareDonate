/**
 * iCareDonate — Admin Portal Interactive Engine
 * frontend/js/admin-portal.js
 * Handles client-side search, filtering, archival workflow, and user moderation
 */

(function () {
  'use strict';

  // Highlight active sidebar navigation and filter visible links by admin role
  function setupAdminNav() {
    const urlParams = new URLSearchParams(window.location.search);
    const queryPage = (urlParams.get('page') || '').replace(/\.html$/i, '').toLowerCase();
    const path = window.location.pathname;
    const pathFile = path.split('/').pop().replace(/\.(html|php)$/i, '').toLowerCase() || 'index';
    const page = (pathFile === 'index' && queryPage) ? queryPage : (queryPage || pathFile);

    let role = 'head_admin';
    try {
      const u = JSON.parse(localStorage.getItem('icd_user') || '{}');
      if (u && u.role) role = u.role;
    } catch (e) { }

    const roleAllowMap = {
      donation_admin: ['dashboard', 'donations', 'requests', 'matches', 'transactions', 'interviews', 'categories', 'reports', 'statistics', 'profile', 'logout'],
      campaign_admin: ['dashboard', 'campaigns', 'categories', 'reports', 'statistics', 'profile', 'logout'],
      moderator: ['dashboard', 'users', 'moderation', 'support', 'inquiries', 'faqs', 'statistics', 'profile', 'logout'],
      support_admin: ['dashboard', 'support', 'inquiries', 'faqs', 'statistics', 'profile', 'logout'],
    };
    const allowedNavs = roleAllowMap[role] || null; // null = head_admin / admin / superadmin (all allowed)

    const parentMap = {
      'index': 'dashboard',
      'dashboard': 'dashboard',
      'donation-review': 'donations',
      'request-review': 'requests',
      'user-detail': 'users',
      'claims': 'transactions'
    };
    const activeNavKey = parentMap[page] || page;

    document.querySelectorAll('.sidebar-link').forEach(link => {
      const navKey = link.getAttribute('data-nav') || (link.getAttribute('href') || '').split('/').pop().replace('.html', '');
      if (allowedNavs && navKey && !allowedNavs.includes(navKey)) {
        link.style.display = 'none';
      }
      link.classList.remove('is-active', 'active', 'sidebar-link--active');
      link.removeAttribute('aria-current');
      if (navKey === activeNavKey) {
        link.classList.add('sidebar-link--active');
        link.setAttribute('aria-current', 'page');
      }
    });
  }

  // Topbar dropdown toggle
  function setupAdminTopbarUser() {
    const btn = document.getElementById('topbarUserMenuBtn') || document.getElementById('adminUserMenuBtn');
    const dd = document.getElementById('topbarDropdownMenu') || document.getElementById('adminDropdownMenu') || document.getElementById('topbarDropdown');
    if (!btn || !dd) return;

    function closeDropdown() {
      dd.classList.remove('is-open');
      dd.style.display = 'none';
      btn.setAttribute('aria-expanded', 'false');
      const chev = btn.querySelector('.topbar-chevron');
      if (chev) chev.style.transform = '';
    }

    function openDropdown() {
      dd.classList.add('is-open');
      dd.style.display = 'flex';
      btn.setAttribute('aria-expanded', 'true');
      const chev = btn.querySelector('.topbar-chevron');
      if (chev) chev.style.transform = 'rotate(180deg)';
    }

    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (dd.classList.contains('is-open') || dd.style.display === 'flex') {
        closeDropdown();
      } else {
        openDropdown();
      }
    });

    document.addEventListener('click', function (e) {
      if (!btn.contains(e.target) && !dd.contains(e.target)) {
        closeDropdown();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeDropdown();
      }
    });
  }

  // Flash Notification Helper
  window.showAdminFlash = function (type, message) {
    const existing = document.getElementById('admin-flash-msg');
    if (existing) existing.remove();

    const flash = document.createElement('div');
    flash.id = 'admin-flash-msg';
    flash.className = `alert alert-${type === 'success' ? 'success' : type === 'info' ? 'info' : 'error'}`;
    flash.style.cssText = 'margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; padding: 12px 18px; border-radius: 8px; font-size: 13.5px; z-index: 100;';

    let iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>';
    if (type === 'info') {
      iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="16" y2="12"/><line x1="12" x2="12.01" y1="8" y2="8"/></svg>';
    }

    const safeMsg = String(message == null ? '' : message)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');

    flash.innerHTML = `
      <div style="display:flex;align-items:center;gap:10px;">
        ${iconSvg}
        <span>${safeMsg}</span>
      </div>
      <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-size:18px;line-height:1;color:inherit;">&times;</button>
    `;

    const container = document.querySelector('.admin-content');
    if (container) {
      container.insertBefore(flash, container.firstChild);
      setTimeout(() => { if (flash.parentElement) flash.remove(); }, 6000);
    }
  };

  // Logout Confirmation Overlay Modal
  function initLogoutModal() {
    let modal = document.getElementById('logoutConfirmModal');
    if (!modal) {
      modal = document.createElement('div');
      modal.id = 'logoutConfirmModal';
      modal.className = 'modal-backdrop';
      modal.style.cssText = 'position:fixed;inset:0;background:rgba(20,33,61,0.65);backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;z-index:9999;padding:20px;';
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
          <p style="font-size:13.5px;color:#64748B;line-height:1.55;margin:0 0 24px;">Are you sure you want to log out of your administrative account?</p>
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

      function closeModal() {
        modal.classList.remove('open');
        modal.style.display = 'none';
        modal.style.opacity = '0';
        modal.style.visibility = 'hidden';
        document.body.style.overflow = '';
      }

      function openModal(e) {
        if (e) e.preventDefault();
        modal.classList.add('open');
        modal.style.display = 'flex';
        modal.style.opacity = '1';
        modal.style.visibility = 'visible';
        document.body.style.overflow = 'hidden';
      }

      modal.querySelector('#logoutModalCancelBtn').addEventListener('click', closeModal);
      modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
      });

      modal.querySelector('#logoutModalConfirmBtn').addEventListener('click', function () {
        const isSubdir = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
        window.location.href = isSubdir ? '../logout.html' : 'logout.html';
      });

      // Bind all logout triggers
      document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.sidebar-link--logout, #sidebarLogoutBtn, .btn-logout, a.dropdown-danger, a[href*="logout.php"], a[href*="logout.html"]');
        if (trigger) {
          openModal(e);
        }
      });
    }
  }

  // Auth & Role Guard for Admin Portal
  function checkAdminSession() {
    // If PHP session is injected into window.ICD_SESSION, sync it to localStorage
    if (window.ICD_SESSION && window.ICD_SESSION.loggedIn) {
      try {
        if (!localStorage.getItem('icd_token')) {
          localStorage.setItem('icd_token', 'session-admin-' + Date.now());
        }
        if (!localStorage.getItem('icd_user')) {
          const parts = (window.ICD_SESSION.name || 'Admin Officer').split(' ');
          localStorage.setItem('icd_user', JSON.stringify({
            id: 1,
            first_name: parts[0] || 'Admin',
            last_name: parts.slice(1).join(' ') || 'Officer',
            email: 'admin@icaredonate.test',
            role: window.ICD_SESSION.role || 'admin'
          }));
        }
      } catch (e) { }
    }

    let token = null;
    let user = null;
    try {
      token = localStorage.getItem('icd_token');
      user = JSON.parse(localStorage.getItem('icd_user') || 'null');
    } catch (e) { }

    if (!token || !user) {
      const isSubdir = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
      const page = window.location.pathname.split('/').pop() || 'index.html';
      const target = isSubdir ? `admin/${page}${window.location.search}` : page;
      window.location.href = isSubdir ? `../login.html?redirect=${encodeURIComponent(target)}` : `login.html?redirect=${encodeURIComponent(target)}`;
      return false;
    }

    const adminRoles = ['admin', 'head_admin', 'superadmin', 'donation_admin', 'campaign_admin', 'moderator', 'support_admin'];
    if (!adminRoles.includes(user.role)) {
      const isSubdir = window.location.pathname.includes('/user') || window.location.pathname.includes('/admin');
      window.location.href = isSubdir ? '../user/dashboard.html' : 'user-dashboard.html';
      return false;
    }

    // Enforce first-login password change before accessing other admin pages
    const curPage = (window.location.pathname.split('/').pop() || '').toLowerCase();
    if (user.must_change_password && curPage !== 'profile.html') {
      const isSubdir = window.location.pathname.includes('/admin');
      window.location.href = isSubdir ? 'profile.html?force_pw=1' : 'admin/profile.html?force_pw=1';
      return false;
    }

    const fullName = `${user.first_name || ''} ${user.last_name || ''}`.trim() || 'Admin Officer';
    const initials = ((user.first_name ? user.first_name[0] : '') + (user.last_name ? user.last_name[0] : '')).toUpperCase() || 'AO';

    document.querySelectorAll('#admin-topbar-name, #admin-sidebar-name, .admin-user-name, #topbarUserName, .topbar-user-name').forEach(el => el.textContent = fullName);
    document.querySelectorAll('#admin-avatar-initials, .admin-avatar, #topbarUserInitials, .user-avatar-circle').forEach(el => {
      if (el.tagName === 'SPAN' || el.classList.contains('admin-avatar-initials') || el.classList.contains('user-avatar-circle')) el.textContent = initials;
    });

    // Also update any raw span inside #topbarUserMenuBtn / #adminUserMenuBtn
    document.querySelectorAll('#topbarUserMenuBtn > span:not(.user-avatar-circle), #adminUserMenuBtn > span:not(.user-avatar-circle):not(#admin-avatar-initials)').forEach(el => {
      if (!el.querySelector('svg') && !el.classList.contains('topbar-chevron')) {
        el.textContent = fullName;
      }
    });

    document.documentElement.classList.add('portal-hydrated');
    return true;
  }

  // Synchronous early hydration if elements already parsed
  try {
    checkAdminSession();
  } catch (e) { }

  // ─────────────────────────────────────────────────────────────
  // Real Admin Backend API Client (MySQL / Aiven / PHP Actions)
  // ─────────────────────────────────────────────────────────────
  window.AdminAPI = {
    getBaseUrl: function (endpoint) {
      if (typeof window.icd_actionsBase === 'function') {
        const b = window.icd_actionsBase();
        return `${b}/actions/${endpoint}`;
      }
      const host = window.location.hostname;
      if (host === 'localhost' || host === '127.0.0.1') {
        const p = window.location.pathname;
        const idx = p.indexOf('/frontend/');
        if (idx !== -1) {
          return `${p.substring(0, idx)}/actions/${endpoint}`;
        }
        if (p.includes('/admin')) {
          return `../../actions/${endpoint}`;
        }
        return `actions/${endpoint}`;
      }
      return `https://icaredonate.onrender.com/actions/${endpoint}`;
    },

    _csrfToken: null,

    ensureCsrfToken: async function () {
      if (this._csrfToken) return this._csrfToken;
      try {
        const res = await fetch(this.getBaseUrl('csrf_token.php'), { credentials: 'include' });
        const data = await res.json().catch(() => null);
        if (data && data.csrf_token) {
          this._csrfToken = data.csrf_token;
        }
      } catch (e) { }
      return this._csrfToken;
    },

    request: async function (endpoint, options = {}) {
      const url = this.getBaseUrl(endpoint);
      const token = localStorage.getItem('icd_token') || '';
      const method = String(options.method || 'GET').toUpperCase();

      const defaultHeaders = {
        'Accept': 'application/json',
      };
      if (token) {
        defaultHeaders['Authorization'] = `Bearer ${token}`;
      }
      if (method !== 'GET' && method !== 'HEAD') {
        const csrf = await this.ensureCsrfToken();
        if (csrf) {
          defaultHeaders['X-CSRF-Token'] = csrf;
        }
      }

      const config = {
        credentials: 'include',
        ...options,
        headers: {
          ...defaultHeaders,
          ...(options.headers || {})
        }
      };

      try {
        const response = await fetch(url, config);
        const data = await response.json().catch(() => null);

        if (!response.ok) {
          const errMsg = (data && (data.message || data.error)) || `HTTP ${response.status} Error`;
          throw new Error(errMsg);
        }

        return data;
      } catch (err) {
        console.warn(`[AdminAPI Error: ${endpoint}]`, err);
        throw err;
      }
    },

    getDashboard: function () {
      return this.request('admin_dashboard.php');
    },

    getDonations: function (params = {}) {
      const q = new URLSearchParams(params).toString();
      return this.request(`admin_donations.php${q ? '?' + q : ''}`);
    },

    getDonation: function (id) {
      return this.request(`admin_donations.php?id=${encodeURIComponent(id)}`);
    },

    updateDonation: function (id, action, reason = '') {
      return this.request('admin_donations.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, action, reason })
      });
    },

    getRequests: function (params = {}) {
      const q = new URLSearchParams(params).toString();
      return this.request(`admin_requests.php${q ? '?' + q : ''}`);
    },

    getRequest: function (id) {
      return this.request(`admin_requests.php?id=${encodeURIComponent(id)}`);
    },

    updateRequest: function (id, action, reason = '') {
      return this.request('admin_requests.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, action, reason })
      });
    },

    getUsers: function (params = {}) {
      const q = new URLSearchParams(params).toString();
      return this.request(`admin_users.php${q ? '?' + q : ''}`);
    },

    getUser: function (id) {
      return this.request(`admin_users.php?id=${encodeURIComponent(id)}`);
    },

    updateUser: function (id, action, reason = '') {
      return this.request('admin_users.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, action, reason })
      });
    },

    getTransactions: function (params = {}) {
      const q = new URLSearchParams(params).toString();
      return this.request(`admin_transactions.php${q ? '?' + q : ''}`);
    },

    confirmTransaction: function (id) {
      return this.request('admin_transactions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, action: 'confirm_handover' })
      });
    },

    getReports: function (params = {}) {
      const q = new URLSearchParams(params).toString();
      return this.request(`admin_reports.php${q ? '?' + q : ''}`);
    },

    getLogs: function (params = {}) {
      const q = new URLSearchParams(params).toString();
      return this.request(`admin_logs.php${q ? '?' + q : ''}`);
    },

    getCategories: function () {
      return this.request('admin_categories.php');
    },

    updateCategory: function (payload) {
      return this.request('admin_categories.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
    },

    getSupportTickets: function (params = {}) {
      const q = new URLSearchParams(params).toString();
      return this.request(`support_tickets.php${q ? '?' + q : ''}`);
    },

    updateSupportTicket: function (id, action, reply = '') {
      return this.request('support_tickets.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, action, reply })
      });
    },

    createAdmin: function (data) {
      return this.request('admin_users.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
    },

    updateUserAccount: function (data) {
      return this.request('admin_users.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
    }
  };

  // ── Reusable Accessible Admin Confirmation Modal ─────────────────────────
  window.adminConfirmModal = function (opts) {
    const o = opts || {};
    const title = String(o.title || 'Confirm Action');
    const message = String(o.message || 'Are you sure you want to proceed?');
    const confirmText = String(o.confirmText || 'Confirm');
    const cancelText = String(o.cancelText || 'Cancel');
    const variant = o.variant || 'primary'; // 'primary' | 'danger' | 'warning'
    const onConfirm = typeof o.onConfirm === 'function' ? o.onConfirm : null;
    const triggerEl = document.activeElement;

    return new Promise((resolve) => {
      const existing = document.getElementById('icdAdminConfirmBackdrop');
      if (existing) existing.remove();

      const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const backdrop = document.createElement('div');
      backdrop.id = 'icdAdminConfirmBackdrop';
      backdrop.style.cssText = [
        'position:fixed;inset:0;z-index:9999;',
        'background:rgba(15,23,42,0.55);backdrop-filter:blur(2px);',
        'display:flex;align-items:center;justify-content:center;padding:16px;',
        reducedMotion ? '' : 'transition:opacity 0.18s ease;'
      ].join('');

      const confirmStyle = variant === 'danger'
        ? 'background:#DC2626;border-color:#DC2626;color:#fff;'
        : variant === 'warning'
          ? 'background:#D97706;border-color:#D97706;color:#fff;'
          : '';

      backdrop.innerHTML =
        '<div role="dialog" aria-modal="true" aria-labelledby="icdAdminConfirmTitle" aria-describedby="icdAdminConfirmMsg" ' +
        'style="background:#fff;border-radius:14px;max-width:440px;width:100%;max-height:calc(100dvh - 32px);overflow-y:auto;padding:24px;box-shadow:0 20px 50px rgba(15,23,42,0.28);border:1px solid #E2E8F0;">' +
        '<h3 id="icdAdminConfirmTitle" style="margin:0 0 8px;font-size:17px;font-weight:700;color:#0F172A;"></h3>' +
        '<p id="icdAdminConfirmMsg" style="margin:0 0 18px;font-size:13.5px;color:#475569;line-height:1.55;white-space:pre-line;"></p>' +
        '<div id="icdAdminConfirmErr" role="alert" style="display:none;margin-bottom:14px;padding:9px 12px;border-radius:8px;background:#FEF2F2;border:1px solid #FECACA;color:#B91C1C;font-size:12.5px;"></div>' +
        '<div style="display:flex;justify-content:flex-end;gap:10px;">' +
        '<button type="button" id="icdAdminConfirmCancel" class="btn btn-outline" style="padding:8px 16px;font-size:13px;"></button>' +
        '<button type="button" id="icdAdminConfirmOk" class="btn btn-primary" style="padding:8px 18px;font-size:13px;' + confirmStyle + '"></button>' +
        '</div>' +
        '</div>';

      document.body.appendChild(backdrop);

      const titleEl = backdrop.querySelector('#icdAdminConfirmTitle');
      const msgEl = backdrop.querySelector('#icdAdminConfirmMsg');
      const errEl = backdrop.querySelector('#icdAdminConfirmErr');
      const cancelBtn = backdrop.querySelector('#icdAdminConfirmCancel');
      const okBtn = backdrop.querySelector('#icdAdminConfirmOk');

      titleEl.textContent = title;
      msgEl.textContent = message;
      cancelBtn.textContent = cancelText;
      okBtn.textContent = confirmText;

      const prevOverflow = document.body.style.overflow;
      document.body.style.overflow = 'hidden';

      let busy = false;
      function cleanup(result) {
        document.removeEventListener('keydown', onKeyDown, true);
        backdrop.remove();
        document.body.style.overflow = prevOverflow;
        if (triggerEl && typeof triggerEl.focus === 'function') {
          try { triggerEl.focus(); } catch (e) { }
        }
        resolve(result);
      }

      function onKeyDown(e) {
        if (e.key === 'Escape') {
          if (!busy) {
            e.preventDefault();
            cleanup(false);
          }
          return;
        }
        if (e.key === 'Tab') {
          const focusables = [cancelBtn, okBtn].filter(el => !el.disabled);
          if (focusables.length === 0) return;
          const first = focusables[0];
          const last = focusables[focusables.length - 1];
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
      backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop && !busy) cleanup(false);
      });
      cancelBtn.addEventListener('click', function () {
        if (!busy) cleanup(false);
      });

      okBtn.addEventListener('click', async function () {
        if (busy) return;
        if (!onConfirm) {
          cleanup(true);
          return;
        }
        busy = true;
        errEl.style.display = 'none';
        errEl.textContent = '';
        cancelBtn.disabled = true;
        okBtn.disabled = true;
        okBtn.textContent = 'Processing...';
        try {
          await onConfirm();
          cleanup(true);
        } catch (err) {
          busy = false;
          cancelBtn.disabled = false;
          okBtn.disabled = false;
          okBtn.textContent = confirmText;
          errEl.textContent = (err && err.message) ? err.message : 'Action failed. Please try again.';
          errEl.style.display = 'block';
        }
      });

      okBtn.focus();
    });
  };

  function initGlobalDialogUX() {
    document.querySelectorAll('dialog').forEach(function (dlg) {
      if (dlg.dataset.icdDialogBound) return;
      dlg.dataset.icdDialogBound = '1';
      dlg.addEventListener('click', function (e) {
        if (e.target === dlg) {
          dlg.close();
        }
      });
    });
  }

  function initPortalSidebarDrawerUX() {
    const sidebar = document.querySelector('.admin-sidebar');
    if (!sidebar || sidebar.dataset.icdDrawerBound) return;
    sidebar.dataset.icdDrawerBound = '1';

    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('adminSidebarToggle');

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

    sidebar.querySelectorAll('.sidebar-link').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.innerWidth <= 900) {
          closeDrawer();
        }
      });
    });

    let wasOpen = sidebar.classList.contains('sidebar-open');
    const obs = new MutationObserver(function () {
      const isOpen = sidebar.classList.contains('sidebar-open');
      document.body.classList.toggle('nav-drawer-open', isOpen);
      if (wasOpen && !isOpen && toggleBtn && window.innerWidth <= 900) {
        try { toggleBtn.focus(); } catch (e) { }
      }
      wasOpen = isOpen;
    });
    obs.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (checkAdminSession()) {
      setupAdminNav();
      setupAdminTopbarUser();
      initLogoutModal();
      initGlobalDialogUX();
      initPortalSidebarDrawerUX();
    }
  });

})();
