/**
 * iCareDonate — Shared Accessible Form Validation Module
 * frontend/js/validator.js
 *
 * Layer 1 (UX): inline errors, aria-invalid, aria-describedby, first-error
 * focus & scroll (respecting prefers-reduced-motion), value preservation,
 * and per-form in-flight submission protection.
 */
(function (global) {
  'use strict';

  const _inFlightForms = new WeakSet();

  function isSubmitting(form) {
    return Boolean(form && _inFlightForms.has(form));
  }

  function setSubmitting(form, state) {
    if (!form) return;
    if (state) _inFlightForms.add(form);
    else _inFlightForms.delete(form);
  }

  function findErrorContainer(input) {
    const group = input.closest('.form-group, .admin-field, .field-group');
    let err = (input.parentElement && input.parentElement.querySelector('.form-error, .admin-field-error'))
      || (group && group.querySelector('.form-error, .admin-field-error'));
    if (!err && input.parentElement) {
      err = document.createElement('div');
      err.className = 'form-error';
      err.setAttribute('role', 'alert');
      input.parentElement.appendChild(err);
    }
    if (err && !err.id) {
      const baseId = input.id || input.name || 'field';
      err.id = 'err-' + baseId.replace(/[^a-zA-Z0-9_-]/g, '_') + '-' + Math.random().toString(36).slice(2, 6);
    }
    return err;
  }

  function setFieldError(input, message) {
    if (!input) return;
    const err = findErrorContainer(input);
    if (message) {
      input.classList.add('is-invalid');
      input.setAttribute('aria-invalid', 'true');
      if (err) {
        err.textContent = message;
        err.style.display = 'block';
        input.setAttribute('aria-describedby', err.id);
      }
    } else {
      input.classList.remove('is-invalid');
      input.removeAttribute('aria-invalid');
      if (err) {
        err.textContent = '';
        err.style.display = 'none';
      }
    }
  }

  function validatePhone(val) {
    const digits = String(val || '').replace(/[^0-9]/g, '');
    if (/^09\d{9}$/.test(digits)) return true;
    if (/^639\d{9}$/.test(digits)) return true;
    return false;
  }

  function validateField(input, customRules = {}) {
    if (!input || input.disabled || input.type === 'hidden') return true;

    const val = input.type === 'checkbox' ? (input.checked ? '1' : '') : String(input.value || '').trim();
    const isRequired = Boolean(customRules.required ?? input.hasAttribute('required'));

    if (isRequired && !val) {
      const msg = input.type === 'checkbox'
        ? 'Please confirm this agreement before submitting.'
        : (customRules.requiredMessage || 'This field is required.');
      setFieldError(input, msg);
      return false;
    }

    // Optional empty field passes
    if (!val) {
      setFieldError(input, '');
      return true;
    }

    if (customRules.minLength && val.length < customRules.minLength) {
      setFieldError(input, `Must be at least ${customRules.minLength} characters.`);
      return false;
    }
    if (customRules.maxLength && val.length > customRules.maxLength) {
      setFieldError(input, `Must not exceed ${customRules.maxLength} characters.`);
      return false;
    }
    if (input.minLength > 0 && val.length < input.minLength) {
      setFieldError(input, `Must be at least ${input.minLength} characters.`);
      return false;
    }
    if (input.maxLength > 0 && val.length > input.maxLength) {
      setFieldError(input, `Must not exceed ${input.maxLength} characters.`);
      return false;
    }

    if (input.type === 'email' || customRules.type === 'email') {
      if (val.length > 255 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
        setFieldError(input, 'Please enter a valid email address.');
        return false;
      }
    }

    if (input.type === 'tel' || customRules.type === 'ph_phone') {
      if (!validatePhone(val)) {
        setFieldError(input, 'Please enter a valid Philippine mobile number (e.g., 09XX-XXX-XXXX or +639XXXXXXXXX).');
        return false;
      }
    }

    if (customRules.type === 'name' || input.name === 'first_name' || input.name === 'last_name') {
      if (!/^[\p{L}\p{M}\s.'\u2018\u2019-]+$/u.test(val)) {
        setFieldError(input, 'Only letters, spaces, periods, hyphens, and apostrophes are allowed.');
        return false;
      }
    }

    if (input.type === 'number' || customRules.type === 'number') {
      const num = Number(val);
      if (Number.isNaN(num)) {
        setFieldError(input, 'Please enter a valid number.');
        return false;
      }
      const min = customRules.min !== undefined ? Number(customRules.min) : (input.min !== '' ? Number(input.min) : null);
      const max = customRules.max !== undefined ? Number(customRules.max) : (input.max !== '' ? Number(input.max) : null);
      if (min !== null && num < min) {
        setFieldError(input, `Value must be at least ${min}.`);
        return false;
      }
      if (max !== null && num > max) {
        setFieldError(input, `Value must not exceed ${max}.`);
        return false;
      }
    }

    if (customRules.type === 'city' && global.ICD_LOCATIONS) {
      const res = global.ICD_LOCATIONS.validateCity(val);
      if (!res.valid) {
        setFieldError(input, res.message);
        return false;
      }
    }

    if (customRules.type === 'barangay' && global.ICD_LOCATIONS) {
      const form = input.form;
      const cityEl = customRules.citySelector
        ? (form ? form.querySelector(customRules.citySelector) : document.querySelector(customRules.citySelector))
        : (form ? form.querySelector('[name="city"], #city, #pickup_city, #editCity') : null);
      if (cityEl && cityEl.value.trim()) {
        const res = global.ICD_LOCATIONS.validateBarangay(cityEl.value, val, isRequired);
        if (!res.valid) {
          setFieldError(input, res.message);
          return false;
        }
      }
    }

    if (typeof customRules.validator === 'function') {
      const customMsg = customRules.validator(val, input);
      if (customMsg) {
        setFieldError(input, customMsg);
        return false;
      }
    }

    setFieldError(input, '');
    return true;
  }

  function focusFirstError(el) {
    if (!el) return;
    const reduced = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    el.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'center' });
    el.focus({ preventScroll: true });
  }

  function validateForm(form, fieldConfig = {}) {
    if (!form) return { valid: true, firstInvalid: null };
    let valid = true;
    let firstInvalid = null;
    const inputs = form.querySelectorAll('input:not([type="hidden"]), select, textarea');
    inputs.forEach(input => {
      const cfg = fieldConfig[input.name] || fieldConfig[input.id] || {};
      if (!validateField(input, cfg)) {
        valid = false;
        if (!firstInvalid) firstInvalid = input;
      }
    });
    if (!valid && firstInvalid) {
      focusFirstError(firstInvalid);
    }
    return { valid, firstInvalid };
  }

  global.ICD_VALIDATOR = {
    isSubmitting,
    setSubmitting,
    setFieldError,
    validateField,
    validateForm,
    focusFirstError,
    validatePhone
  };
})(window);
