(function () {
  var form = document.getElementById('lms-onboard-form');
  if (!form) return;
  if (document.getElementById('lms-onboard') && document.getElementById('lms-onboard').getAttribute('data-dirty-warning') === '0') {
    return;
  }

  var dirty = false;
  var submitting = false;
  var intentInput = form.querySelector('[data-onboard-intent]');
  var savingStatus = document.querySelector('[data-onboard-saving]');

  function markDirty() {
    dirty = true;
  }

  function intentButtons() {
    return document.querySelectorAll(
      '#lms-onboard-form button[type="submit"][name="intent"], button[type="submit"][name="intent"][form="lms-onboard-form"]'
    );
  }

  function savingLabel(intent) {
    if (intent === 'continue' || intent === 'complete' || intent === 'update') {
      return 'Saving and checking this step…';
    }
    if (intent === 'previous') {
      return 'Saving progress and returning…';
    }
    return 'Saving progress…';
  }

  form.addEventListener('input', markDirty);
  form.addEventListener('change', markDirty);

  intentButtons().forEach(function (button) {
    button.addEventListener('click', function () {
      if (intentInput) intentInput.value = button.value;
      if (savingStatus) savingStatus.textContent = savingLabel(button.value);
    });
  });

  form.addEventListener('submit', function (event) {
    if (submitting) {
      event.preventDefault();
      return;
    }
    submitting = true;
    dirty = false;
    document.querySelectorAll('[form="lms-onboard-form"], #lms-onboard-form [type="submit"]').forEach(function (button) {
      button.setAttribute('aria-disabled', 'true');
      button.classList.add('disabled');
    });
    if (savingStatus) {
      savingStatus.hidden = false;
      if (intentInput) savingStatus.textContent = savingLabel(intentInput.value);
    }
  });

  document.querySelectorAll('[data-onboard-decision]').forEach(function (input) {
    input.addEventListener('change', function () {
      var key = input.getAttribute('data-onboard-decision');
      var show = form.querySelector('input[name="' + key + '"]:checked');
      var yes = show && show.value === 'yes';
      document.querySelectorAll('[data-conditional-form="' + key + '"]').forEach(function (panel) {
        panel.classList.toggle('d-none', !yes);
      });
      document.querySelectorAll('[data-conditional-panel="' + key + '"]').forEach(function (panel) {
        panel.hidden = yes;
      });
    });
  });

  document.querySelectorAll('[data-onboard-step-link]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      if (!dirty) return;
      event.preventDefault();
      if (intentInput) intentInput.value = 'save';
      var target = document.createElement('input');
      target.type = 'hidden';
      target.name = 'redirect_step';
      target.value = new URL(link.href).searchParams.get('step') || '';
      form.appendChild(target);
      form.requestSubmit();
    });
  });

  window.addEventListener('beforeunload', function (event) {
    if (!dirty || submitting) return;
    event.preventDefault();
    event.returnValue = '';
  });

  var firstInvalid = form.querySelector('.is-invalid, .invalid-feedback');
  if (firstInvalid) {
    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
})();
