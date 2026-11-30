/**
 * iCareDonate — Cross-Platform External Application Integration Helpers
 * frontend/js/external-app-links.js
 *
 * Pure vanilla JS helpers to safely validate, encode, and render OS/browser
 * external application links (tel:, sms:, wa.me, mailto:, Google Maps directions)
 * with non-intrusive copy/browser fallbacks.
 *
 * Rules:
 * - Every action requires an explicit user click.
 * - Never imitates OS app-chooser dialogs.
 * - Never claims an external app was opened when the browser cannot confirm it.
 */
(function (global) {
  'use strict';

  function escAttr(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
  }

  function sanitizePhone(raw) {
    const str = String(raw == null ? '' : raw).trim();
    if (!str) return '';
    const hasPlus = str.startsWith('+');
    const digits = str.replace(/\D/g, '');
    if (digits.length < 7 || digits.length > 15) return '';
    return (hasPlus ? '+' : '') + digits;
  }

  function toWhatsAppDigits(raw) {
    const clean = sanitizePhone(raw);
    if (!clean) return '';
    if (clean.startsWith('+')) {
      return clean.slice(1);
    }
    // Normalize common local PH mobile format (09XXXXXXXXX -> 639XXXXXXXXX)
    if (clean.startsWith('09') && clean.length === 11) {
      return '63' + clean.slice(1);
    }
    // If already includes country code without '+' (e.g. 639...)
    if (clean.startsWith('63') && clean.length >= 11) {
      return clean;
    }
    return clean;
  }

  function sanitizeEmail(raw) {
    const str = String(raw == null ? '' : raw).trim();
    if (!str || /[\r\n\s?#&]/.test(str)) return '';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(str)) return '';
    return str;
  }

  function sanitizeLocation(raw) {
    return String(raw == null ? '' : raw).replace(/[\r\n\t]+/g, ' ').trim();
  }

  function buildTelUrl(phone) {
    const clean = sanitizePhone(phone);
    return clean ? 'tel:' + clean : '';
  }

  function buildSmsUrl(phone) {
    const clean = sanitizePhone(phone);
    return clean ? 'sms:' + clean : '';
  }

  function buildWhatsAppUrl(phone, prefillText) {
    const digits = toWhatsAppDigits(phone);
    if (!digits) return '';
    const base = 'https://wa.me/' + encodeURIComponent(digits);
    const msg = String(prefillText == null ? '' : prefillText).trim();
    return msg ? base + '?text=' + encodeURIComponent(msg) : base;
  }

  function buildMailtoUrl(email, subject) {
    const clean = sanitizeEmail(email);
    if (!clean) return '';
    const subj = String(subject == null ? '' : subject).trim();
    return subj
      ? 'mailto:' + clean + '?subject=' + encodeURIComponent(subj)
      : 'mailto:' + clean;
  }

  function buildMapsDirectionsUrl(location) {
    const clean = sanitizeLocation(location);
    if (!clean) return '';
    return 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(clean);
  }

  function notifyUser(type, message) {
    if (typeof global.showPortalFlash === 'function') {
      global.showPortalFlash(type, message);
    } else if (typeof global.showAdminFlash === 'function') {
      global.showAdminFlash(type, message);
    }
  }

  async function copyText(text, label) {
    const val = String(text == null ? '' : text).trim();
    if (!val) return false;
    try {
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        await navigator.clipboard.writeText(val);
      } else {
        const ta = document.createElement('textarea');
        ta.value = val;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
      }
      notifyUser('success', (label || 'Contact detail') + ' copied to clipboard.');
      return true;
    } catch (e) {
      notifyUser('error', 'Unable to copy automatically. Please copy it manually: ' + val);
      return false;
    }
  }

  // Delegated click handler for copy fallback buttons
  document.addEventListener('click', function (e) {
    const btn = e.target && e.target.closest ? e.target.closest('[data-icd-copy]') : null;
    if (!btn) return;
    e.preventDefault();
    const val = btn.getAttribute('data-icd-copy') || '';
    const label = btn.getAttribute('data-icd-copy-label') || 'Contact detail';
    copyText(val, label);
  });

  /**
   * Render external app action buttons for a transaction/claim participant.
   * Returns '' if no contact/location fields are available or allowed.
   */
  function renderActionBar(opts) {
    const o = opts || {};
    if (o.allowed === false) return '';

    const phoneRaw = String(o.phone || '').trim();
    const emailRaw = String(o.email || '').trim();
    const locRaw = String(o.location || '').trim();
    const subject = o.subject || 'iCareDonate Handover Coordination';
    const smsPrefill = o.messageText || '';
    const compact = Boolean(o.compact);

    const telUrl = buildTelUrl(phoneRaw);
    const smsUrl = buildSmsUrl(phoneRaw);
    const waUrl = buildWhatsAppUrl(phoneRaw, smsPrefill);
    const mailUrl = buildMailtoUrl(emailRaw, subject);
    const mapsUrl = buildMapsDirectionsUrl(locRaw);

    const items = [];
    const btnCls = compact ? 'btn btn-outline btn-xs' : 'btn btn-outline';
    const baseStyle = compact
      ? 'font-size:11.5px;padding:3px 8px;display:inline-flex;align-items:center;gap:4px;text-decoration:none;border-radius:6px;'
      : 'font-size:12.5px;padding:6px 11px;display:inline-flex;align-items:center;gap:6px;text-decoration:none;';

    if (telUrl) {
      items.push(
        '<a href="' + escAttr(telUrl) + '" class="' + btnCls + '" style="' + baseStyle + '" title="Call ' + escAttr(phoneRaw) + ' using your device calling app">' +
          '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>' +
          '<span>Call</span>' +
        '</a>'
      );
    }

    if (smsUrl) {
      items.push(
        '<a href="' + escAttr(smsUrl) + '" class="' + btnCls + '" style="' + baseStyle + '" title="Send SMS via your device messaging app">' +
          '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>' +
          '<span>Message</span>' +
        '</a>'
      );
    }

    if (waUrl) {
      items.push(
        '<a href="' + escAttr(waUrl) + '" target="_blank" rel="noopener noreferrer" class="' + btnCls + '" style="' + baseStyle + '" title="Message on WhatsApp (alternative if SMS is unavailable)">' +
          '<span>WhatsApp</span>' +
        '</a>'
      );
    }

    if (telUrl && !compact) {
      items.push(
        '<button type="button" class="' + btnCls + '" style="' + baseStyle + '" data-icd-copy="' + escAttr(phoneRaw) + '" data-icd-copy-label="Phone number" title="Copy phone number if no calling/SMS app is installed">' +
          '<span>Copy #</span>' +
        '</button>'
      );
    }

    if (mailUrl) {
      items.push(
        '<a href="' + escAttr(mailUrl) + '" class="' + btnCls + '" style="' + baseStyle + '" title="Email ' + escAttr(emailRaw) + ' using your email app">' +
          '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>' +
          '<span>Email</span>' +
        '</a>'
      );
      if (!compact) {
        items.push(
          '<button type="button" class="' + btnCls + '" style="' + baseStyle + '" data-icd-copy="' + escAttr(emailRaw) + '" data-icd-copy-label="Email address" title="Copy email address if no email client is configured">' +
            '<span>Copy Email</span>' +
          '</button>'
        );
      }
    }

    if (mapsUrl) {
      items.push(
        '<a href="' + escAttr(mapsUrl) + '" target="_blank" rel="noopener noreferrer" class="' + btnCls + '" style="' + baseStyle + '" title="Open directions to ' + escAttr(locRaw) + ' in Maps or browser">' +
          '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>' +
          '<span>Get Directions</span>' +
        '</a>'
      );
    }

    if (items.length === 0) return '';

    return (
      '<div class="icd-external-actions" style="display:flex;flex-wrap:wrap;gap:' + (compact ? '5px' : '8px') + ';margin-top:' + (compact ? '6px' : '10px') + ';">' +
        items.join('') +
      '</div>'
    );
  }

  global.icdExternalApps = {
    sanitizePhone: sanitizePhone,
    toWhatsAppDigits: toWhatsAppDigits,
    sanitizeEmail: sanitizeEmail,
    sanitizeLocation: sanitizeLocation,
    buildTelUrl: buildTelUrl,
    buildSmsUrl: buildSmsUrl,
    buildWhatsAppUrl: buildWhatsAppUrl,
    buildMailtoUrl: buildMailtoUrl,
    buildMapsDirectionsUrl: buildMapsDirectionsUrl,
    copyText: copyText,
    renderActionBar: renderActionBar
  };
})(window);
