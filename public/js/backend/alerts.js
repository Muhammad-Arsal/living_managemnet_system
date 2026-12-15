document.addEventListener('DOMContentLoaded', function () {
  var alerts = document.querySelectorAll('.alert.alert-dismissible');
  var delay = 4000;

  alerts.forEach(function (alertEl) {
    window.setTimeout(function () {
      if (!alertEl || !alertEl.isConnected) {
        return;
      }

      if (window.bootstrap && window.bootstrap.Alert) {
        window.bootstrap.Alert.getOrCreateInstance(alertEl).close();
        return;
      }

      alertEl.classList.remove('show');
      window.setTimeout(function () {
        alertEl.remove();
      }, 150);
    }, delay);
  });

  // Icon-only action buttons: use the hidden label as hover/accessible name.
  document.querySelectorAll('.lms-action-btn, .lms-docs__btn').forEach(function (btn) {
    if (btn.getAttribute('title') || btn.getAttribute('aria-label')) {
      return;
    }

    var label = btn.querySelector('span');
    var text = label ? label.textContent.trim() : '';
    if (!text) {
      return;
    }

    btn.setAttribute('title', text);
    btn.setAttribute('aria-label', text);
  });
});
