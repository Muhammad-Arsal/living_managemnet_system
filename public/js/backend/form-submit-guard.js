/**
 * Prevents duplicate mutating form submissions across the backend.
 * Disables submit controls and shows a loader after the first valid submit.
 * Opt out with data-submit-guard="off" on the form.
 */
(function () {
  var LOCK_ATTR = 'data-lms-submitting';
  var STYLE_ID = 'lms-form-submit-guard-style';

  function ensureStyles() {
    if (document.getElementById(STYLE_ID)) {
      return;
    }

    var style = document.createElement('style');
    style.id = STYLE_ID;
    style.textContent = [
      'html.lms-form-submitting { cursor: progress; }',
      'html.lms-form-submitting body::before {',
      '  content: ""; position: fixed; top: 0; left: 0; right: 0; height: 3px;',
      '  z-index: 2000; background: linear-gradient(90deg, #0f766e, #14b8a6, #0f766e);',
      '  background-size: 200% 100%; animation: lms-submit-bar 1s linear infinite;',
      '}',
      '@keyframes lms-submit-bar { from { background-position: 100% 0; } to { background-position: -100% 0; } }',
      '.lms-btn-loading { pointer-events: none; opacity: 0.85; display: inline-flex !important;',
      '  align-items: center; justify-content: center; gap: 0.5rem; }',
      '.lms-btn-spinner { width: 1rem; height: 1rem; border-radius: 50%;',
      '  border: 2px solid rgba(255,255,255,0.35); border-top-color: #fff;',
      '  animation: lms-btn-spin 0.7s linear infinite; flex-shrink: 0; }',
      '.btn-outline-primary.lms-btn-loading .lms-btn-spinner,',
      '.btn-outline-secondary.lms-btn-loading .lms-btn-spinner,',
      '.btn-outline-danger.lms-btn-loading .lms-btn-spinner,',
      '.btn-light.lms-btn-loading .lms-btn-spinner,',
      '.btn-secondary.lms-btn-loading .lms-btn-spinner {',
      '  border-color: rgba(15, 23, 42, 0.2); border-top-color: #0f172a;',
      '}',
      '@keyframes lms-btn-spin { to { transform: rotate(360deg); } }',
    ].join('');
    document.head.appendChild(style);
  }

  function isMutatingForm(form) {
    var method = (form.getAttribute('method') || 'get').toLowerCase();
    return method !== 'get';
  }

  function shouldGuard(form) {
    return form instanceof HTMLFormElement
      && form.getAttribute('data-submit-guard') !== 'off'
      && isMutatingForm(form);
  }

  function needsConfirm(form, submitter) {
    if (form.getAttribute('data-confirm-skip') === '1') {
      return false;
    }

    if (submitter && submitter.hasAttribute && submitter.hasAttribute('data-confirm-title')) {
      return true;
    }

    return form.hasAttribute('data-confirm-title');
  }

  function submitControls(form) {
    return Array.prototype.slice.call(
      form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])')
    );
  }

  function lockForm(form, submitter) {
    ensureStyles();

    if (form.getAttribute(LOCK_ATTR) === '1') {
      return false;
    }

    form.setAttribute(LOCK_ATTR, '1');

    var controls = submitControls(form);
    var target = null;

    if (submitter && form.contains(submitter) && controls.indexOf(submitter) !== -1) {
      target = submitter;
    } else {
      target = controls[0] || null;
    }

    controls.forEach(function (btn) {
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
    });

    if (target && target.tagName === 'BUTTON') {
      if (!target.getAttribute('data-lms-original-html')) {
        target.setAttribute('data-lms-original-html', target.innerHTML);
      }
      target.classList.add('lms-btn-loading');
      target.innerHTML = '<span class="lms-btn-spinner" aria-hidden="true"></span><span>Please wait…</span>';
    } else if (target && target.tagName === 'INPUT') {
      if (!target.getAttribute('data-lms-original-value')) {
        target.setAttribute('data-lms-original-value', target.value);
      }
      target.value = 'Please wait…';
    }

    document.documentElement.classList.add('lms-form-submitting');
    return true;
  }

  function unlockForm(form) {
    form.removeAttribute(LOCK_ATTR);

    submitControls(form).forEach(function (btn) {
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
      btn.classList.remove('lms-btn-loading');

      var originalHtml = btn.getAttribute('data-lms-original-html');
      if (originalHtml !== null) {
        btn.innerHTML = originalHtml;
        btn.removeAttribute('data-lms-original-html');
      }

      var originalValue = btn.getAttribute('data-lms-original-value');
      if (originalValue !== null) {
        btn.value = originalValue;
        btn.removeAttribute('data-lms-original-value');
      }
    });

    if (!document.querySelector('form[' + LOCK_ATTR + '="1"]')) {
      document.documentElement.classList.remove('lms-form-submitting');
    }
  }

  function unlockAll() {
    document.querySelectorAll('form[' + LOCK_ATTR + '="1"]').forEach(unlockForm);
    document.documentElement.classList.remove('lms-form-submitting');
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!shouldGuard(form)) {
      return;
    }

    if (needsConfirm(form, event.submitter)) {
      return;
    }

    if (form.getAttribute(LOCK_ATTR) === '1') {
      event.preventDefault();
      event.stopImmediatePropagation();
      return;
    }

    lockForm(form, event.submitter || null);
  }, true);

  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      unlockAll();
    }
  });

  window.LmsFormSubmitGuard = {
    lock: lockForm,
    unlock: unlockForm,
    unlockAll: unlockAll,
  };
})();
