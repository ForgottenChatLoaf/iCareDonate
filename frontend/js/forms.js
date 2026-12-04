/**
 * iCareDonate — Form Validation, File Previews, & Submission Handler
 * frontend/js/forms.js
 */

(function() {
  'use strict';

  /**
   * Resolve the correct base URL for /actions/ endpoints.
   *
   * On localhost/XAMPP:
   *   Preserves relative pathing inside subfolders (e.g. /iCareDonate).
   *
   * On Vercel / Production:
   *   Connects directly to Render backend (https://icaredonate.onrender.com)
   *   bypassing reverse-proxy Cloudflare Host header 403 Forbidden drops.
   */
  function icd_actionsBase() {
    const host = window.location.hostname;
    if (host === 'localhost' || host === '127.0.0.1') {
      const p = window.location.pathname;
      const idx = p.indexOf('/frontend/');
      if (idx !== -1) {
        return p.substring(0, idx);
      }
      return '';
    }
    return 'https://icaredonate.onrender.com';
  }

  // Expose globally for portal scripts
  window.icd_actionsBase = icd_actionsBase;

  let _icdCsrfToken = null;
  async function icd_ensureCsrfToken() {
    if (_icdCsrfToken) return _icdCsrfToken;
    try {
      const res = await fetch(icd_actionsBase() + '/actions/csrf_token.php', { credentials: 'include' });
      const data = await res.json();
      if (data && data.csrf_token) _icdCsrfToken = data.csrf_token;
    } catch (e) {}
    return _icdCsrfToken;
  }
  window.icd_ensureCsrfToken = icd_ensureCsrfToken;

  // Production authentication: requests proxy directly to Render PHP backend
  // via /actions/login_process.php and /actions/signup_process.php.
  // Mock-authentication fallbacks have been removed.

  // ============================================================
  // PREFILL FORM FROM URL PARAMETERS
  // ============================================================
  function prefillFromQueryParams() {
    const params = new URLSearchParams(window.location.search);
    const category = params.get('category');
    const donationId = params.get('donation_id');
    const redirect = params.get('redirect') || params.get('returnUrl');

    if (redirect) {
      document.querySelectorAll('a[href="login.html"], a[href="signup.html"]').forEach(a => {
        const target = a.getAttribute('href').split('?')[0];
        a.href = `${target}?redirect=${encodeURIComponent(redirect)}`;
      });
    }

    if (category) {
      const catSelect = document.querySelector('select[name="category"], select#category');
      if (catSelect) {
        // Try finding option by value or slug
        Array.from(catSelect.options).forEach(opt => {
          if (opt.value.toLowerCase() === category.toLowerCase() || 
              opt.text.toLowerCase().includes(category.toLowerCase())) {
            opt.selected = true;
          }
        });
      }
    }

    if (donationId) {
      const hiddenItemInput = document.querySelector('input[name="donation_id"], input#donation_id');
      if (hiddenItemInput) hiddenItemInput.value = donationId;
    }
  }

  // ============================================================
  // PASSWORD VISIBILITY TOGGLE
  // ============================================================
  function initPasswordToggles() {
    document.querySelectorAll('.btn-toggle-password').forEach(btn => {
      btn.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const input = targetId ? document.getElementById(targetId) : this.closest('.input-password-wrap').querySelector('input');
        if (!input) return;

        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        
        this.innerHTML = isPassword 
          ? '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>'
          : '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
      });
    });
  }

  // ============================================================
  // FILE UPLOAD VALIDATION & PREVIEW
  // ============================================================
  function initFileUploads() {
    document.querySelectorAll('.file-dropzone').forEach(dropzone => {
      const fileInput = dropzone.querySelector('input[type="file"]');
      const previewWrap = dropzone.parentElement.querySelector('.file-preview-wrap');
      if (!fileInput || !previewWrap) return;

      const thumb = previewWrap.querySelector('.file-preview-thumb');
      const nameEl = previewWrap.querySelector('.file-preview-name');
      const sizeEl = previewWrap.querySelector('.file-preview-size');
      const removeBtn = previewWrap.querySelector('.file-preview-remove');

      function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
      }

      function handleFile(file) {
        if (!file) return;

        // Size limit: 5MB
        const MAX_SIZE = 5 * 1024 * 1024;
        if (file.size > MAX_SIZE) {
          if (window.ICD_MAIN) {
            window.ICD_MAIN.showToast('File too large', 'Please upload a photo under 5MB.', 'error');
          }
          fileInput.value = '';
          return;
        }

        // Preview thumbnail
        if (file.type.startsWith('image/')) {
          const reader = new FileReader();
          reader.onload = function(e) {
            if (thumb) thumb.src = e.target.result;
          };
          reader.readAsDataURL(file);
        } else {
          if (thumb) thumb.src = 'assets/images/placeholder.svg';
        }

        if (nameEl) nameEl.textContent = file.name;
        if (sizeEl) sizeEl.textContent = formatSize(file.size);
        previewWrap.classList.add('has-file');
      }

      fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
          handleFile(this.files[0]);
        }
      });

      // Drag and drop events
      ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, e => {
          e.preventDefault();
          dropzone.classList.add('dragover');
        });
      });

      ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, e => {
          e.preventDefault();
          dropzone.classList.remove('dragover');
        });
      });

      dropzone.addEventListener('drop', e => {
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
          fileInput.files = e.dataTransfer.files;
          handleFile(e.dataTransfer.files[0]);
        }
      });

      if (removeBtn) {
        removeBtn.addEventListener('click', function(e) {
          e.preventDefault();
          fileInput.value = '';
          previewWrap.classList.remove('has-file');
          if (thumb) thumb.src = '';
        });
      }
    });
  }

  // ============================================================
  // FORM VALIDATION & SUBMISSION
  // ============================================================
  function validateField(input) {
    const group = input.closest('.form-group');
    const errorEl = input.parentElement.querySelector('.form-error') || (group && group.querySelector('.form-error'));
    let isValid = true;
    let message = '';

    const val = input.type === 'checkbox' ? (input.checked ? '1' : '') : input.value.trim();

    // Required check
    if (input.hasAttribute('required') && !val) {
      isValid = false;
      message = input.type === 'checkbox' ? 'Please confirm this agreement before submitting.' : 'This field is required.';
    }
           // Name fields: letters, spaces, periods, hyphens, and apostrophes only (no numbers or symbols)
    else if (val && (input.name === 'first_name' || input.name === 'last_name' || (input.name === 'name' && input.closest('#contact-inquiry-form, #contact-form')))) {
      const namePattern = /^[\p{L}\s.'\u2018\u2019-]+$/u;
      if (!namePattern.test(val)) {
        isValid = false;
        message = 'Only letters, spaces, periods, hyphens, and apostrophes are allowed (no numbers).';
      }
    }


    // Email check (strict syntax + disposable domain blocking)
    else if (input.type === 'email' && val) {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
      const domainPart = val.includes('@') ? val.split('@').pop().toLowerCase() : '';
      const DISPOSABLE_DOMAINS = new Set([
        'mailinator.com','guerrillamail.com','guerrillamail.org','guerrillamail.net',
        'tempmail.com','temp-mail.org','temp-mail.io','10minutemail.com','10minutemail.net',
        'yopmail.com','yopmail.fr','yopmail.net','throwawaymail.com','trashmail.com',
        'trashmail.net','fakeinbox.com','getnada.com','nada.email','dispostable.com',
        'maildrop.cc','mintemail.com','sharklasers.com','grr.la','pokemail.net',
        'spam4.me','mohmal.com','emailondeck.com','burnermail.io','tempail.com',
        'tmpmail.org','tmpmail.net','inboxbear.com','harakirimail.com','mailnesia.com',
        'mytemp.email','dropmail.me','mailsac.com','trashmail.me'
      ]);
      if (val.length > 255 || !emailRegex.test(val) || domainPart.includes('..') || val.indexOf('@') !== val.lastIndexOf('@')) {
        isValid = false;
        message = 'Please enter a valid email address.';
      } else if (DISPOSABLE_DOMAINS.has(domainPart)) {
        isValid = false;
        message = 'Temporary or disposable email addresses are not accepted. Please use a regular email address.';
      }
    }
    // Phone / Tel check
    else if (input.type === 'tel' && val) {
      const digits = val.replace(/[^0-9+]/g, '');
      if (digits.length < 10) {
        isValid = false;
        message = 'Please enter a valid phone number (at least 10 digits).';
      }
    }
    // Numeric min/max check
    else if (input.type === 'number' && val !== '') {
      const numVal = Number(val);
      if (Number.isNaN(numVal)) {
        isValid = false;
        message = 'Please enter a valid number.';
      } else if (input.min !== '' && numVal < Number(input.min)) {
        isValid = false;
        message = `Value must be at least ${input.min}.`;
      } else if (input.max !== '' && numVal > Number(input.max)) {
        isValid = false;
        message = `Value must not exceed ${input.max}.`;
      }
    }
    // Minimum length check
    else if (input.minLength > 0 && val.length < input.minLength) {
      isValid = false;
      message = `Must be at least ${input.minLength} characters.`;
    }
    // Maximum length check
    else if (input.maxLength > 0 && val.length > input.maxLength) {
      isValid = false;
      message = `Must not exceed ${input.maxLength} characters.`;
    }
    // Strong Password policy check (skip login forms and current_password)
    else if (input.type === 'password' && val && input.id !== 'signup-confirm-password' && input.name !== 'confirm_password' && input.name !== 'current_password' && !input.closest('#user-login-form, #admin-login-form')) {
      if (val.length < 8) {
        isValid = false;
        message = 'Password must be at least 8 characters long.';
      } else if (!/[A-Z]/.test(val)) {
        isValid = false;
        message = 'Password must include at least one uppercase letter (A-Z).';
      } else if (!/[0-9]/.test(val)) {
        isValid = false;
        message = 'Password must include at least one number (0-9).';
      } else if (!/[^A-Za-z0-9\s]/.test(val)) {
        isValid = false;
        message = 'Password must include at least one special character (e.g. @, #, $, !, %, &, *).';
      }
    }
    // Password match check
    else if (input.id === 'signup-confirm-password' || input.name === 'confirm_password') {
      const pass = document.getElementById('signup-password') || document.querySelector('input[name="password"]');
      if (pass && pass.value !== val) {
        isValid = false;
        message = 'Confirm Password must exactly match Password.';
      }
    }

    if (!isValid) {
      input.classList.add('is-invalid');
      input.setAttribute('aria-invalid', 'true');
      if (errorEl) {
        if (!errorEl.id) {
          errorEl.id = 'err-' + (input.id || input.name || 'field').replace(/[^a-zA-Z0-9_-]/g, '_');
        }
        errorEl.textContent = message;
        errorEl.style.display = 'block';
        input.setAttribute('aria-describedby', errorEl.id);
      }
    } else {
      input.classList.remove('is-invalid');
      input.removeAttribute('aria-invalid');
      if (errorEl) {
        errorEl.textContent = '';
        errorEl.style.display = 'none';
      }
    }

    return isValid;
  }

  const _inFlightForms = new WeakSet();

  function handleFormSubmit(form, endpointPath, successTitle, successMsg, redirectUrl, options = {}) {
    form.addEventListener('submit', async function(e) {
      e.preventDefault();
      if (_inFlightForms.has(form)) return;

      let isFormValid = true;
      let firstInvalid = null;
      const inputs = form.querySelectorAll('input:not([type="hidden"]), select, textarea');
      inputs.forEach(input => {
        if (!validateField(input)) {
          isFormValid = false;
          if (!firstInvalid) firstInvalid = input;
        }
      });

      if (!isFormValid) {
        if (firstInvalid) {
          const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
          firstInvalid.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'center' });
          firstInvalid.focus({ preventScroll: true });
        }
        if (window.ICD_MAIN) {
          window.ICD_MAIN.showToast('Validation Error', 'Please check the highlighted fields.', 'error');
        }
        return;
      }

      _inFlightForms.add(form);

      // Submission UI state
      const submitBtn = form.querySelector('button[type="submit"]');
      const originalBtnHTML = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="btn-spinner"></span> Submitting...';
      }

      try {
        const token = localStorage.getItem('icd_token');
        const csrf = await icd_ensureCsrfToken();
        const headers = { 'Accept': 'application/json' };
        if (token) headers['Authorization'] = 'Bearer ' + token;
        if (csrf) headers['X-CSRF-Token'] = csrf;

        let body;
        if (options.json) {
          headers['Content-Type'] = 'application/json';
          const fd = new FormData(form);
          const obj = Object.fromEntries(fd.entries());
          if (options.extraPayload) Object.assign(obj, options.extraPayload);
          body = JSON.stringify(obj);
        } else {
          body = new FormData(form);
          if (options.extraPayload) {
            Object.entries(options.extraPayload).forEach(([k, v]) => body.append(k, v));
          }
        }

        const res = await fetch(icd_actionsBase() + endpointPath, {
          method: 'POST',
          credentials: 'include',
          headers,
          body
        });

        let data = null;
        try {
          data = await res.json();
        } catch (jsonErr) {
          throw new Error(`Server returned status ${res.status} with an unexpected response.`);
        }

        if (res.status === 401) {
          const currentPath = window.location.pathname.split('/').pop() || 'index.html';
          if (window.ICD_MAIN) {
            window.ICD_MAIN.showToast('Sign In Required', (data && data.message) || 'Please log in to submit this form.', 'error');
          }
          setTimeout(() => {
            window.location.href = 'login.html?redirect=' + encodeURIComponent(currentPath);
          }, 1200);
          return;
        }

        if (!res.ok || !data || !data.success) {
          const rawErr = data && (data.message ?? data.error);
          const errMsg = typeof rawErr === 'string'
            ? rawErr
            : (rawErr && typeof rawErr.message === 'string' ? rawErr.message : `Submission failed (${res.status}).`);
          throw new Error(errMsg);
        }

        const finalSuccessMsg = typeof successMsg === 'function' ? successMsg(data) : (data.message || successMsg);
        if (window.ICD_MAIN) {
          window.ICD_MAIN.showToast(successTitle, finalSuccessMsg, 'success');
        }

        form.reset();
        const preview = form.querySelector('.file-preview-wrap');
        if (preview) preview.classList.remove('has-file');

        if (redirectUrl) {
          setTimeout(() => {
            window.location.href = redirectUrl;
          }, 1500);
        }
      } catch (err) {
        const msg = err.message || 'Unable to process your submission. Please try again.';
        if (window.ICD_MAIN) {
          window.ICD_MAIN.showToast('Submission Error', msg, 'error');
        } else {
          alert(msg);
        }
      } finally {
        _inFlightForms.delete(form);
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtnHTML;
        }
      }
    });

    // Real-time error clearance on input/change
    form.querySelectorAll('input, select, textarea').forEach(input => {
      const evt = (input.type === 'checkbox' || input.tagName === 'SELECT') ? 'change' : 'input';
      input.addEventListener(evt, function() {
        if (this.classList.contains('is-invalid')) {
          validateField(this);
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function() {
    prefillFromQueryParams();
    initPasswordToggles();
    initFileUploads();

    // Wire forms to real backend endpoints
    const donateForm = document.getElementById('donate-form');
    if (donateForm) {
      handleFormSubmit(
        donateForm,
        '/actions/submit_donation.php',
        'Donation Listing Submitted!',
        'Your donation has been sent to administrators for review. Thank you for your generosity!',
        'user/donations.html'
      );
    }

    const requestForm = document.getElementById('request-form');
    if (requestForm) {
      handleFormSubmit(
        requestForm,
        '/actions/submit_request.php',
        'Request Submitted!',
        'Your request and proof documents are being verified by our community coordinators.',
        'user/donations.html'
      );
    }

    const contactForm = document.getElementById('contact-form');
    if (contactForm) {
      handleFormSubmit(
        contactForm,
        '/actions/support_tickets.php',
        'Message Sent!',
        'Thank you for contacting iCareDonate. Our support team will reply within 24 hours.',
        null,
        { json: true, extraPayload: { action: 'create', category: 'general' } }
      );
    }

    const supportForm = document.getElementById('support-form');
    if (supportForm) {
      handleFormSubmit(
        supportForm,
        '/actions/support_tickets.php',
        'Support Ticket Created!',
        (data) => `Your help request has been logged. Ticket #${data.ticket_id || ''}`,
        null,
        { json: true, extraPayload: { action: 'create' } }
      );
    }

    const loginForm = document.getElementById('user-login-form');
    if (loginForm) {
      loginForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const emailInput = document.getElementById('login-email');
        const passInput = document.getElementById('login-password');
        if (!validateField(emailInput) || !validateField(passInput)) {
          return;
        }

        const submitBtn = loginForm.querySelector('button[type="submit"]');
        const origText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="btn-spinner"></span> Logging in...';

        try {
          let res;
          try {
            res = await fetch(icd_actionsBase() + '/actions/login_process.php', {
              method: 'POST',
              credentials: 'include',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
              },
              body: JSON.stringify({
                email: emailInput.value.trim(),
                password: passInput.value,
                redirect: (new URLSearchParams(window.location.search).get('redirect') || new URLSearchParams(window.location.search).get('returnUrl') || '')
              })
            });
          } catch (netErr) {
            throw new Error('Network error: Unable to reach authentication server. Please check your connection.');
          }

          let data;
          try {
            data = await res.json();
          } catch (jsonErr) {
            throw new Error(`Server returned status ${res.status} with non-JSON response.`);
          }

          if (!res.ok || !data || !data.success) {
            const errorMsg = (data && data.message) ? data.message : `Authentication failed (${res.status}).`;
            throw new Error(errorMsg);
          }

          if (data.token) localStorage.setItem('icd_token', data.token);
          if (data.user) localStorage.setItem('icd_user', JSON.stringify(data.user));

          if (window.ICD_MAIN) {
            const displayName = data.user ? (data.user.first_name || data.user.name || 'User') : 'User';
            window.ICD_MAIN.showToast('Welcome back!', `Logged in as ${displayName}`, 'success');
          }

          setTimeout(() => {
            const adminRoles = ['admin', 'head_admin', 'superadmin', 'moderator', 'donation_admin', 'campaign_admin', 'support_admin'];
            const role = (data && data.user && data.user.role) ? String(data.user.role).toLowerCase() : 'donor';
            const isAdmin = adminRoles.includes(role);
            const inSubdir = window.location.pathname.includes('/admin/') || window.location.pathname.includes('/user/');
            const prefix = inSubdir ? '../' : '';

            const safeTarget = (raw) => {
              const s = String(raw || '').replace(/[\r\n\0\\]/g, '').replace(/^\/+/, '').trim();
              if (!s || /^(https?:|javascript:|data:|vbscript:)/i.test(s) || s.includes('//') || s.includes('..') || /\.php($|\?)/i.test(s)) return '';
              if (isAdmin) return /^admin\/[a-zA-Z0-9_.\-/?=&%]+$/.test(s) ? s : '';
              return /^(user\/[a-zA-Z0-9_.\-/?=&%]+|(?:donations|donation-details|index)\.html(?:\?[a-zA-Z0-9_.\-=&%]+)?)$/.test(s) ? s : '';
            };

            const params = new URLSearchParams(window.location.search);
            const chosen = safeTarget(data.redirect) || safeTarget(params.get('redirect') || params.get('returnUrl'));
            if (chosen) {
              window.location.href = prefix + chosen;
            } else {
              window.location.href = prefix + (isAdmin ? 'admin/index.html' : 'user/dashboard.html');
            }
          }, 800);
        } catch (err) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origText;
          const msg = err.message || 'Login failed. Please check your credentials and try again.';
          if (window.ICD_MAIN) {
            window.ICD_MAIN.showToast('Login Failed', msg, 'error');
          } else {
            alert(msg);
          }
        }
      });
    }

    const signupForm = document.getElementById('user-signup-form');
    if (signupForm) {
      signupForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const nameInput = document.getElementById('signup-name');
        const lastNameInput = document.getElementById('signup-lastname');
        const emailInput = document.getElementById('signup-email');
        const phoneInput = document.getElementById('signup-phone');
        const passInput = document.getElementById('signup-password');
        const confirmInput = document.getElementById('signup-confirm-password');

        let valid = true;
        [nameInput, lastNameInput, emailInput, phoneInput, passInput, confirmInput].forEach(inp => {
          if (inp && !validateField(inp)) valid = false;
        });
        if (!valid) return;

        let firstName = (nameInput ? nameInput.value : '').trim();
        let lastName = lastNameInput ? lastNameInput.value.trim() : '';
        if (!lastNameInput) {
          const parts = firstName.split(/\s+/);
          firstName = parts[0];
          lastName = parts.slice(1).join(' ');
        }
        firstName = firstName || 'Community';
        lastName = lastName || 'Member';

        const submitBtn = signupForm.querySelector('button[type="submit"]');
        const origText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="btn-spinner"></span> Creating account...';

        try {
          let res;
          try {
            res = await fetch(icd_actionsBase() + '/actions/signup_process.php', {
              method: 'POST',
              credentials: 'include',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
              },
              body: JSON.stringify({
                first_name: firstName,
                last_name: lastName,
                email: emailInput.value.trim(),
                phone: phoneInput ? phoneInput.value.trim() : '',
                password: passInput.value,
                confirm_password: confirmInput ? confirmInput.value : passInput.value,
                role: (document.getElementById('signup-role') ? document.getElementById('signup-role').value : 'donor')
              })
            });
          } catch (netErr) {
            throw new Error('Network error: Unable to reach registration server. Please check your connection.');
          }

          let data;
          try {
            data = await res.json();
          } catch (jsonErr) {
            throw new Error(`Server returned status ${res.status} with non-JSON response.`);
          }

          if (!res.ok || !data || !data.success) {
            const errorMsg = (data && data.message) ? data.message : `Registration failed (${res.status}).`;
            throw new Error(errorMsg);
          }

          if (data.token) localStorage.setItem('icd_token', data.token);
          if (data.user) localStorage.setItem('icd_user', JSON.stringify(data.user));

          if (window.ICD_MAIN) {
            window.ICD_MAIN.showToast('Account Created!', 'Welcome to iCareDonate community!', 'success');
          }

          setTimeout(() => {
            const params = new URLSearchParams(window.location.search);
            const raw = String(params.get('redirect') || params.get('returnUrl') || '').replace(/[\r\n\0\\]/g, '').replace(/^\/+/, '').trim();
            const isSafeUser = raw && !/^(https?:|javascript:|data:|vbscript:)/i.test(raw) && !raw.includes('//') && !raw.includes('..') && !/\.php($|\?)/i.test(raw) && /^(user\/[a-zA-Z0-9_.\-/?=&%]+|(?:donations|donation-details|index)\.html(?:\?[a-zA-Z0-9_.\-=&%]+)?)$/.test(raw);
            if (isSafeUser) {
              window.location.href = raw;
            } else if (data.redirect && !data.redirect.endsWith('.php') && !data.redirect.startsWith('admin/')) {
              window.location.href = data.redirect;
            } else {
              window.location.href = 'user/dashboard.html';
            }
          }, 1000);
        } catch (err) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origText;
          const msg = err.message || 'Registration failed. Please try again.';
          if (window.ICD_MAIN) {
            window.ICD_MAIN.showToast('Registration Error', msg, 'error');
          } else {
            alert(msg);
          }
        }
      });
    }

    const adminLoginForm = document.getElementById('admin-login-form');
    if (adminLoginForm) {
      adminLoginForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const userInput = document.getElementById('admin-username');
        const passInput = document.getElementById('admin-password');

        if (!validateField(userInput) || !validateField(passInput)) {
          return;
        }

        const usernameVal = userInput.value.trim().toLowerCase();
        const passVal = passInput.value;

        const submitBtn = adminLoginForm.querySelector('button[type="submit"]');
        const origText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="btn-spinner"></span> Verifying...';

        try {
          let res;
          try {
            res = await fetch(icd_actionsBase() + '/actions/login_process.php', {
              method: 'POST',
              credentials: 'include',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
              },
              body: JSON.stringify({
                email: usernameVal,
                password: passVal
              })
            });
          } catch (netErr) {
            throw new Error('Network error: Unable to reach authentication server. Please check your connection.');
          }

          let data;
          try {
            data = await res.json();
          } catch (jsonErr) {
            throw new Error(`Server returned status ${res.status} with non-JSON response.`);
          }

          if (!res.ok || !data || !data.success) {
            const errorMsg = (data && data.message) ? data.message : `Authentication failed (${res.status}).`;
            throw new Error(errorMsg);
          }

          const adminRoles = ['admin', 'head_admin', 'superadmin', 'moderator', 'donation_admin', 'campaign_admin', 'support_admin'];
          if (!data.user || !adminRoles.includes(data.user.role)) {
            throw new Error('Access denied. Administrator privileges required.');
          }

          if (data.token) localStorage.setItem('icd_token', data.token);
          if (data.user) localStorage.setItem('icd_user', JSON.stringify(data.user));

          if (window.ICD_MAIN) {
            window.ICD_MAIN.showToast('Admin Verified', 'Administrative session initialized successfully.', 'success');
          }

          setTimeout(() => {
            const params = new URLSearchParams(window.location.search);
            const raw = String(params.get('redirect') || params.get('returnUrl') || '').replace(/[\r\n\0\\]/g, '').replace(/^\/+/, '').trim();
            const isSafeAdmin = /^admin\/[a-zA-Z0-9_.\-/?=&%]+$/.test(raw) && !raw.includes('..') && !/\.php($|\?)/i.test(raw);
            const inAdminSubdir = window.location.pathname.includes('/admin/');
            const prefix = inAdminSubdir ? '../' : '';
            if (isSafeAdmin) {
              window.location.href = prefix + raw;
            } else if (data.redirect && !data.redirect.endsWith('.php') && data.redirect.includes('admin/')) {
              window.location.href = data.redirect.startsWith('/') ? data.redirect : (prefix + data.redirect);
            } else {
              window.location.href = prefix + 'admin/index.html';
            }
          }, 800);
        } catch (err) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origText;
          const msg = err.message || 'Verification failed. Please check your credentials and try again.';
          if (window.ICD_MAIN) {
            window.ICD_MAIN.showToast('Verification Failed', msg, 'error');
          } else {
            alert(msg);
          }
        }
      });
    }
  });

  window.ICD_FORMS = {
    API_BASE_URL: icd_actionsBase(),
    validateField: validateField
  };
})();
