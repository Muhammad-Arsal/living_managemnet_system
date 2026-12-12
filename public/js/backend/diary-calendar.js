(function () {
  'use strict';

  var FULLCALENDAR_CDN = 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js';
  var NARROW_BREAKPOINT = 768;

  document.addEventListener('DOMContentLoaded', function () {
    var config = window.LmsDiaryConfig;
    var calendarEl = document.getElementById('lmsDiaryCalendar');

    if (!config || !calendarEl) {
      return;
    }

    if (window.FullCalendar) {
      initDiary(config, calendarEl);
      return;
    }

    var script = document.createElement('script');
    script.src = FULLCALENDAR_CDN;
    script.onload = function () {
      initDiary(config, calendarEl);
    };
    script.onerror = function () {
      var fallback = document.querySelector('[data-diary-fallback]');
      if (fallback) {
        fallback.classList.remove('d-none');
      }
    };
    document.head.appendChild(script);
  });

  function initDiary(config, calendarEl) {
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var state = {
      mode: config.mode || 'personal',
      hiddenTypes: new Set(),
      current: null,
      busy: false
    };

    var modalEl = document.getElementById('lmsDiaryModal');
    var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    var form = document.getElementById('lmsDiaryForm');
    var fields = {
      eventType: form.querySelector('#diary_event_type_id'),
      start: form.querySelector('#diary_start_at'),
      end: form.querySelector('#diary_end_at'),
      note: form.querySelector('#diary_note'),
      admins: form.querySelector('#diary_assigned_admin_ids'),
      staff: form.querySelector('#diary_assigned_staff_ids'),
      notification: form.querySelector('#diary_notification'),
      isPrivate: form.querySelector('#diary_is_private'),
      isRecurring: form.querySelector('#diary_is_recurring'),
      frequency: form.querySelector('#diary_recurrence_frequency'),
      repeatUntil: form.querySelector('#diary_repeat_until')
    };
    var ui = {
      title: modalEl.querySelector('#lmsDiaryModalTitle'),
      meta: modalEl.querySelector('[data-diary-meta]'),
      swatch: modalEl.querySelector('[data-diary-swatch]'),
      errors: modalEl.querySelector('[data-diary-errors]'),
      readonly: modalEl.querySelector('[data-diary-readonly]'),
      recurrenceFields: modalEl.querySelector('[data-recurrence-fields]'),
      scopeGroup: modalEl.querySelector('[data-scope-group]'),
      deleteZone: modalEl.querySelector('[data-delete-zone]'),
      deleteButton: modalEl.querySelector('[data-diary-delete]'),
      deleteConfirm: modalEl.querySelector('[data-delete-confirm]'),
      deleteScopeLabel: modalEl.querySelector('[data-delete-scope-label]'),
      saveButton: modalEl.querySelector('[data-diary-save]'),
      saveSpinner: modalEl.querySelector('[data-save-spinner]'),
      loading: document.querySelector('[data-diary-loading]')
    };

    var calendar = new window.FullCalendar.Calendar(calendarEl, {
      initialView: 'dayGridMonth',
      initialDate: config.initialDate || undefined,
      headerToolbar: toolbarFor(isNarrow()),
      buttonText: { today: 'Today', month: 'Month', week: 'Week', day: 'Day', list: 'Agenda' },
      firstDay: 1,
      height: calendarHeight(),
      expandRows: true,
      nowIndicator: true,
      selectable: true,
      selectMirror: true,
      editable: false,
      eventDisplay: 'block',
      dayMaxEvents: 4,
      displayEventEnd: false,
      eventMinHeight: 22,
      eventShortHeight: 36,
      slotEventOverlap: true,
      navLinks: true,
      allDaySlot: false,
      slotDuration: '00:30:00',
      scrollTime: '08:00:00',
      businessHours: { daysOfWeek: [1, 2, 3, 4, 5], startTime: '08:00', endTime: '18:00' },
      slotLabelFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
      eventTimeFormat: { hour: 'numeric', minute: '2-digit', hour12: false },
      dayHeaderFormat: { weekday: 'short', day: 'numeric' },
      views: {
        dayGridMonth: {
          dayHeaderFormat: { weekday: 'short' },
          eventDisplay: 'block',
          displayEventTime: true,
          displayEventEnd: false,
          dayMaxEvents: 4,
          eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false }
        }
      },
      noEventsContent: 'No events in this period',
      events: fetchEvents,
      loading: function (isLoading) {
        if (ui.loading) {
          ui.loading.hidden = !isLoading;
        }
      },
      select: function (info) {
        openCreate(info.start, info.end, info.allDay);
        calendar.unselect();
      },
      eventClick: function (info) {
        info.jsEvent.preventDefault();
        openExisting(info.event.id);
      },
      eventClassNames: function (arg) {
        var props = arg.event.extendedProps || {};
        var classes = ['lms-diary-event'];
        if (props.is_private) {
          classes.push('is-private');
        }
        if (props.in_series) {
          classes.push('is-recurring');
        }
        return classes;
      },
      eventDidMount: function (info) {
        var props = info.event.extendedProps || {};
        var parts = [info.event.title];
        if (props.note) {
          parts.push(props.note);
        }
        if (props.creator_name) {
          parts.push('Created by ' + props.creator_name);
        }
        if (props.is_private) {
          parts.push('Private');
        }
        if (props.in_series) {
          parts.push('Recurring');
        }
        info.el.setAttribute('title', parts.join(' · '));

        if (info.view.type === 'dayGridMonth' || info.view.type.indexOf('timeGrid') === 0) {
          styleSoftEvent(info.el, info.event.backgroundColor || '#64748B');
        }
      },
      windowResize: function () {
        var narrow = isNarrow();
        calendar.setOption('headerToolbar', toolbarFor(narrow));
        calendar.setOption('height', calendarHeight());
        if (narrow && calendar.view.type === 'timeGridWeek') {
          calendar.changeView('timeGridDay');
        }
        calendar.updateSize();
      }
    });

    var peoplePickers = {
      admins: createPeoplePicker(form.querySelector('[data-people-picker="admins"]'), fields.admins),
      staff: createPeoplePicker(form.querySelector('[data-people-picker="staff"]'), fields.staff)
    };

    calendar.render();
    window.requestAnimationFrame(function () {
      calendar.setOption('height', calendarHeight());
      calendar.updateSize();
    });
    bindRail();
    bindForm();

    if (config.focusEntryId) {
      openExisting(config.focusEntryId);
    }

    function isNarrow() {
      return window.innerWidth < NARROW_BREAKPOINT;
    }

    function calendarHeight() {
      var chrome = isNarrow() ? 280 : 250;
      return Math.max(560, window.innerHeight - chrome);
    }

    function toolbarFor(narrow) {
      if (narrow) {
        return { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridDay,listWeek' };
      }

      return { left: 'today prev,next title', center: '', right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek' };
    }

    function fetchEvents(info, success, failure) {
      var params = new URLSearchParams({ start: info.startStr, end: info.endStr, mode: state.mode });

      request('GET', config.urls.events + '?' + params.toString())
        .then(function (result) {
          if (!result.ok) {
            throw new Error(result.message);
          }
          success((result.body || []).filter(function (event) {
            var typeId = event.extendedProps ? String(event.extendedProps.event_type_id) : '';
            return !state.hiddenTypes.has(typeId);
          }));
        })
        .catch(function (error) {
          toast(error.message || 'Could not load diary events.', true);
          failure(error);
        });
    }

    function bindRail() {
      var newButton = document.querySelector('[data-diary-new]');
      if (newButton) {
        newButton.addEventListener('click', function () {
          var start = snapToStep(new Date(), 5);
          openCreate(start, new Date(start.getTime() + 30 * 60000), false);
        });
      }

      document.querySelectorAll('input[name="diary_mode"]').forEach(function (input) {
        input.addEventListener('change', function () {
          if (!input.checked) {
            return;
          }
          state.mode = input.value;
          document.querySelectorAll('[data-mode-hint]').forEach(function (hint) {
            hint.hidden = hint.getAttribute('data-mode-hint') !== state.mode;
          });
          var url = new URL(window.location.href);
          url.searchParams.set('mode', state.mode);
          url.searchParams.delete('entry');
          window.history.replaceState(null, '', url.toString());
          calendar.refetchEvents();
        });
      });

      document.querySelectorAll('[data-type-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
          var typeId = button.getAttribute('data-type-toggle');
          var hidden = !state.hiddenTypes.has(typeId);
          if (hidden) {
            state.hiddenTypes.add(typeId);
          } else {
            state.hiddenTypes.delete(typeId);
          }
          button.setAttribute('aria-pressed', hidden ? 'false' : 'true');
          button.classList.toggle('is-off', hidden);
          calendar.refetchEvents();
        });
      });
    }

    function bindForm() {
      fields.isRecurring.addEventListener('change', syncRecurrence);
      fields.eventType.addEventListener('change', syncSwatch);

      fields.start.addEventListener('change', function () {
        var start = parseLocal(fields.start.value);
        var duration = Number(form.dataset.durationMs || 30 * 60000);
        if (start) {
          fields.end.value = toLocalInput(new Date(start.getTime() + Math.max(duration, 0)));
        }
      });

      fields.end.addEventListener('change', rememberDuration);

      form.querySelectorAll('input[name="scope"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
          syncScope();
          resetDeleteConfirm();
        });
      });

      form.addEventListener('submit', function (event) {
        event.preventDefault();
        save();
      });

      ui.deleteButton.addEventListener('click', function () {
        ui.deleteScopeLabel.textContent = deleteLabel();
        ui.deleteButton.hidden = true;
        ui.deleteConfirm.hidden = false;
      });

      modalEl.querySelector('[data-diary-delete-cancel]').addEventListener('click', resetDeleteConfirm);
      modalEl.querySelector('[data-diary-delete-confirm]').addEventListener('click', destroy);

      modalEl.addEventListener('hidden.bs.modal', function () {
        state.current = null;
        if (config.focusEntryId) {
          config.focusEntryId = null;
          var url = new URL(window.location.href);
          url.searchParams.delete('entry');
          window.history.replaceState(null, '', url.toString());
        }
      });
    }

    function openCreate(start, end, allDay) {
      resetForm();
      state.current = null;

      if (allDay) {
        var days = end ? Math.round((end.getTime() - start.getTime()) / 86400000) : 1;
        start = new Date(start.getFullYear(), start.getMonth(), start.getDate(), 9, 0);
        end = days > 1
          ? new Date(start.getFullYear(), start.getMonth(), start.getDate() + days - 1, 17, 0)
          : new Date(start.getTime() + 60 * 60000);
      }

      if (!end || end <= start) {
        end = new Date(start.getTime() + 30 * 60000);
      }

      ui.title.textContent = 'New event';
      ui.meta.textContent = '';
      fields.start.value = toLocalInput(start);
      fields.end.value = toLocalInput(end);
      rememberDuration();
      setEditable(true);
      syncSwatch();
      modal.show();
      window.setTimeout(function () {
        fields.eventType.focus();
      }, 250);
    }

    function openExisting(id) {
      request('GET', entryUrl(id))
        .then(function (result) {
          if (!result.ok) {
            throw new Error(result.status === 404 ? 'This event is not available to you.' : result.message);
          }
          fillForm(result.body.data);
          modal.show();
        })
        .catch(function (error) {
          toast(error.message || 'Could not open the event.', true);
        });
    }

    function fillForm(entry) {
      resetForm();
      state.current = entry;

      ensureEventTypeOption(entry.event_type);
      fields.eventType.value = String(entry.event_type_id);
      fields.start.value = normalizeLocalInput(entry.start_at);
      fields.end.value = normalizeLocalInput(entry.end_at);
      fields.note.value = entry.note || '';
      selectValues(fields.admins, entry.assigned_admin_ids);
      selectValues(fields.staff, entry.assigned_staff_ids);
      peoplePickers.admins.refresh();
      peoplePickers.staff.refresh();
      fields.notification.value = entry.notification || 'none';
      fields.isPrivate.checked = !!entry.is_private;
      fields.isRecurring.checked = !!entry.is_recurring;
      if (entry.recurrence_frequency) {
        fields.frequency.value = entry.recurrence_frequency;
      }
      fields.repeatUntil.value = entry.repeat_until || '';
      syncRecurrence();
      rememberDuration();

      ui.title.textContent = entry.event_type && entry.event_type.name ? entry.event_type.name : 'Event';
      ui.meta.textContent = metaLine(entry);

      ui.scopeGroup.hidden = !(entry.in_series && (entry.can_update || entry.can_delete));
      ui.deleteZone.hidden = !entry.can_delete;
      setEditable(!!entry.can_update);
      syncScope();
      syncSwatch();
    }

    function metaLine(entry) {
      var parts = [];
      if (entry.creator && entry.creator.name) {
        parts.push('Created by ' + entry.creator.name);
      }
      if (entry.is_private) {
        parts.push('Private');
      }
      if (entry.in_series && entry.recurrence_frequency) {
        var label = fields.frequency.querySelector('option[value="' + entry.recurrence_frequency + '"]');
        parts.push('Repeats ' + (label ? label.textContent.toLowerCase() : entry.recurrence_frequency) +
          (entry.repeat_until ? ' until ' + formatDate(entry.repeat_until) : ''));
      }
      return parts.join(' · ');
    }

    function resetForm() {
      form.reset();
      clearErrors();
      resetDeleteConfirm();
      form.querySelectorAll('option[data-inactive]').forEach(function (option) {
        option.remove();
      });
      selectValues(fields.admins, []);
      selectValues(fields.staff, []);
      peoplePickers.admins.refresh();
      peoplePickers.staff.refresh();
      fields.frequency.value = 'weekly';
      ui.scopeGroup.hidden = true;
      ui.deleteZone.hidden = true;
      ui.readonly.classList.add('d-none');
      syncRecurrence();
    }

    function setEditable(editable) {
      form.querySelectorAll('input, select, textarea').forEach(function (control) {
        if (control.name === 'scope') {
          return;
        }
        control.disabled = !editable;
      });
      peoplePickers.admins.setDisabled(!editable);
      peoplePickers.staff.setDisabled(!editable);
      ui.saveButton.hidden = !editable;
      ui.readonly.classList.toggle('d-none', editable);
    }

    function syncRecurrence() {
      var on = fields.isRecurring.checked;
      ui.recurrenceFields.hidden = !on;

      if (on && !fields.repeatUntil.value) {
        var start = parseLocal(fields.start.value) || new Date();
        var until = new Date(start.getFullYear(), start.getMonth() + 1, start.getDate());
        fields.repeatUntil.value = toDateInput(until);
      }
    }

    function syncScope() {
      var entry = state.current;
      if (!entry || !entry.in_series || !entry.can_update) {
        return;
      }

      var occurrenceOnly = currentScope() === 'occurrence';
      [fields.isRecurring, fields.frequency, fields.repeatUntil].forEach(function (control) {
        control.disabled = occurrenceOnly;
      });
    }

    function syncSwatch() {
      var option = fields.eventType.options[fields.eventType.selectedIndex];
      var color = option ? option.getAttribute('data-color') : '';
      ui.swatch.style.backgroundColor = color || '';
      ui.swatch.hidden = !color;
    }

    function ensureEventTypeOption(eventType) {
      if (!eventType || !eventType.id) {
        return;
      }
      if (fields.eventType.querySelector('option[value="' + eventType.id + '"]')) {
        return;
      }
      var option = document.createElement('option');
      option.value = String(eventType.id);
      option.textContent = eventType.name + (eventType.is_active ? '' : ' (inactive)');
      option.setAttribute('data-color', eventType.color || '');
      option.setAttribute('data-inactive', '1');
      fields.eventType.appendChild(option);
    }

    function currentScope() {
      var checked = form.querySelector('input[name="scope"]:checked');
      return checked ? checked.value : 'occurrence';
    }

    function deleteLabel() {
      var entry = state.current;
      if (entry && entry.in_series) {
        return currentScope() === 'series' ? 'this and all future occurrences' : 'this occurrence';
      }
      return 'this event';
    }

    function resetDeleteConfirm() {
      ui.deleteButton.hidden = false;
      ui.deleteConfirm.hidden = true;
    }

    function rememberDuration() {
      var start = parseLocal(fields.start.value);
      var end = parseLocal(fields.end.value);
      if (start && end && end >= start) {
        form.dataset.durationMs = String(end.getTime() - start.getTime());
      }
    }

    function payload() {
      var recurring = fields.isRecurring.checked;
      var data = {
        event_type_id: fields.eventType.value,
        start_at: fields.start.value,
        end_at: fields.end.value,
        note: fields.note.value,
        assigned_admin_ids: selectedValues(fields.admins),
        assigned_staff_ids: selectedValues(fields.staff),
        notification: fields.notification.value,
        is_private: fields.isPrivate.checked,
        is_recurring: recurring,
        recurrence_frequency: recurring ? fields.frequency.value : null,
        repeat_until: recurring ? fields.repeatUntil.value : null
      };

      if (state.current) {
        data.scope = state.current.in_series ? currentScope() : 'occurrence';
      }

      return data;
    }

    function save() {
      if (state.busy) {
        return;
      }

      clearErrors();
      setBusy(true);

      var editing = state.current;
      var method = editing ? 'PUT' : 'POST';
      var url = editing ? entryUrl(editing.id) : config.urls.store;

      request(method, url, payload())
        .then(function (result) {
          if (result.status === 422) {
            showErrors(result.body.errors || {}, result.body.message);
            return;
          }
          if (!result.ok) {
            showErrors({}, result.message);
            return;
          }

          modal.hide();
          toast(result.body.message || 'Saved.');
          focusSavedDate(result.body.data);
          calendar.refetchEvents();
        })
        .catch(function () {
          showErrors({}, 'Something went wrong. Please try again.');
        })
        .finally(function () {
          setBusy(false);
        });
    }

    function destroy() {
      var entry = state.current;
      if (!entry || state.busy) {
        return;
      }

      setBusy(true);

      request('DELETE', entryUrl(entry.id), { scope: entry.in_series ? currentScope() : 'occurrence' })
        .then(function (result) {
          if (!result.ok) {
            showErrors({}, result.message);
            resetDeleteConfirm();
            return;
          }
          modal.hide();
          toast(result.body.message || 'Deleted.');
          calendar.refetchEvents();
        })
        .catch(function () {
          showErrors({}, 'Something went wrong. Please try again.');
        })
        .finally(function () {
          setBusy(false);
        });
    }

    function focusSavedDate(data) {
      if (!data || !data.start_at) {
        return;
      }
      var start = parseLocal(data.start_at.substring(0, 16));
      var view = calendar.view;
      if (start && (start < view.activeStart || start >= view.activeEnd)) {
        calendar.gotoDate(start);
      }
    }

    function setBusy(busy) {
      state.busy = busy;
      ui.saveButton.disabled = busy;
      ui.saveSpinner.classList.toggle('d-none', !busy);
    }

    function clearErrors() {
      ui.errors.classList.add('d-none');
      ui.errors.textContent = '';
      form.querySelectorAll('.is-invalid').forEach(function (control) {
        control.classList.remove('is-invalid');
      });
      form.querySelectorAll('[data-error-for]').forEach(function (feedback) {
        feedback.textContent = '';
      });
    }

    function showErrors(errors, message) {
      var messages = [];

      Object.keys(errors).forEach(function (key) {
        var base = key.split('.')[0];
        var text = [].concat(errors[key])[0];
        var control = form.querySelector('[name="' + base + '"]');
        var feedback = form.querySelector('[data-error-for="' + base + '"]');

        if (control) {
          control.classList.add('is-invalid');
        }
        if (feedback && !feedback.textContent) {
          feedback.textContent = text;
        }
        messages.push(text);
      });

      if (messages.length === 0 && message) {
        messages.push(message);
      }

      if (messages.length > 0) {
        ui.errors.textContent = messages.length === 1 ? messages[0] : 'Please fix the highlighted fields.';
        ui.errors.classList.remove('d-none');
      }
    }

    function request(method, url, body) {
      var options = {
        method: method,
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfToken
        },
        credentials: 'same-origin'
      };

      if (body !== undefined) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
      }

      return fetch(url, options).then(function (response) {
        return response.json().catch(function () {
          return {};
        }).then(function (json) {
          return {
            ok: response.ok,
            status: response.status,
            body: json,
            message: errorMessage(response.status, json)
          };
        });
      });
    }

    function errorMessage(status, json) {
      if (status === 419) {
        return 'Your session has expired. Refresh the page and try again.';
      }
      if (status === 403) {
        return (json && json.message) || 'You are not allowed to do that.';
      }
      if (status === 404) {
        return 'This event is not available to you.';
      }
      return (json && json.message) || 'Something went wrong. Please try again.';
    }

    function toast(message, isError) {
      var toastEl = document.getElementById('lmsDiaryToast');
      if (!toastEl) {
        return;
      }
      toastEl.querySelector('[data-toast-body]').textContent = message;
      toastEl.classList.toggle('is-error', !!isError);
      window.bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3500 }).show();
    }

    function entryUrl(id) {
      return config.urls.base.replace(/\/$/, '') + '/' + encodeURIComponent(id);
    }
  }

  function selectedValues(select) {
    return Array.prototype.filter.call(select.options, function (option) {
      return option.selected;
    }).map(function (option) {
      return Number(option.value);
    });
  }

  function selectValues(select, values) {
    var wanted = (values || []).map(String);
    Array.prototype.forEach.call(select.options, function (option) {
      option.selected = wanted.indexOf(option.value) !== -1;
    });
  }

  function createPeoplePicker(root, select) {
    if (!root || !select) {
      return {
        refresh: function () {},
        setDisabled: function () {}
      };
    }

    var chips = root.querySelector('[data-picker-chips]');
    var toggle = root.querySelector('[data-picker-toggle]');
    var menu = root.querySelector('[data-picker-menu]');
    var disabled = false;

    function options() {
      return Array.prototype.map.call(select.options, function (option) {
        return {
          value: option.value,
          label: option.textContent.trim(),
          selected: option.selected
        };
      });
    }

    function initials(label) {
      return label
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map(function (part) { return part.charAt(0).toUpperCase(); })
        .join('') || '?';
    }

    function renderChips() {
      chips.innerHTML = '';
      options().filter(function (item) { return item.selected; }).forEach(function (item) {
        var chip = document.createElement('span');
        chip.className = 'lms-people-picker__chip';
        chip.innerHTML =
          '<span class="lms-people-picker__chip-avatar"></span>' +
          '<span class="lms-people-picker__chip-label"></span>' +
          '<button type="button" class="lms-people-picker__chip-remove" aria-label="Remove">&times;</button>';
        chip.querySelector('.lms-people-picker__chip-avatar').textContent = initials(item.label);
        chip.querySelector('.lms-people-picker__chip-label').textContent = item.label;
        chip.querySelector('.lms-people-picker__chip-remove').addEventListener('click', function (event) {
          event.preventDefault();
          event.stopPropagation();
          if (disabled) {
            return;
          }
          toggleValue(item.value, false);
        });
        chips.appendChild(chip);
      });
    }

    function renderMenu() {
      var items = options();
      menu.innerHTML = '';

      if (!items.length) {
        var empty = document.createElement('div');
        empty.className = 'lms-people-picker__empty';
        empty.textContent = 'No people available';
        menu.appendChild(empty);
        return;
      }

      items.forEach(function (item) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'lms-people-picker__option' + (item.selected ? ' is-selected' : '');
        button.setAttribute('role', 'option');
        button.setAttribute('aria-selected', item.selected ? 'true' : 'false');
        button.innerHTML =
          '<span class="lms-people-picker__check" aria-hidden="true">✓</span>' +
          '<span class="lms-people-picker__avatar"></span>' +
          '<span class="lms-people-picker__option-name"></span>';
        button.querySelector('.lms-people-picker__avatar').textContent = initials(item.label);
        button.querySelector('.lms-people-picker__option-name').textContent = item.label;
        button.addEventListener('click', function (event) {
          event.preventDefault();
          toggleValue(item.value, !item.selected);
        });
        menu.appendChild(button);
      });
    }

    function openMenu() {
      if (disabled) {
        return;
      }
      document.querySelectorAll('.lms-people-picker.is-open').forEach(function (other) {
        if (other !== root) {
          other.classList.remove('is-open');
          var otherMenu = other.querySelector('[data-picker-menu]');
          var otherToggle = other.querySelector('[data-picker-toggle]');
          if (otherMenu) {
            otherMenu.hidden = true;
          }
          if (otherToggle) {
            otherToggle.setAttribute('aria-expanded', 'false');
          }
        }
      });
      root.classList.add('is-open');
      menu.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
      renderMenu();
    }

    function closeMenu() {
      root.classList.remove('is-open');
      menu.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
    }

    function toggleValue(value, selected) {
      Array.prototype.forEach.call(select.options, function (option) {
        if (option.value === String(value)) {
          option.selected = !!selected;
        }
      });
      renderChips();
      if (!menu.hidden) {
        renderMenu();
      }
    }

    toggle.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      if (menu.hidden) {
        openMenu();
      } else {
        closeMenu();
      }
    });

    document.addEventListener('click', function (event) {
      if (!root.contains(event.target)) {
        closeMenu();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        closeMenu();
      }
    });

    renderChips();

    return {
      refresh: function () {
        renderChips();
        if (!menu.hidden) {
          renderMenu();
        }
      },
      setDisabled: function (value) {
        disabled = !!value;
        toggle.disabled = disabled;
        root.classList.toggle('is-disabled', disabled);
        if (disabled) {
          closeMenu();
        }
      }
    };
  }

  function pad(value) {
    return String(value).padStart(2, '0');
  }

  function toLocalInput(date) {
    return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) +
      'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
  }

  function normalizeLocalInput(value) {
    var match = /^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/.exec(value || '');
    return match ? match[1] + 'T' + match[2] : '';
  }

  function toDateInput(date) {
    return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
  }

  function parseLocal(value) {
    var match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(value || '');
    if (!match) {
      return null;
    }
    return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]), Number(match[4]), Number(match[5]));
  }

  function formatDate(value) {
    var match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || '');
    if (!match) {
      return value;
    }
    return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
      .toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
  }

  function snapToStep(date, stepMinutes) {
    var snapped = new Date(date.getTime());
    snapped.setSeconds(0, 0);
    var step = Math.max(1, stepMinutes || 5);
    var total = snapped.getHours() * 60 + snapped.getMinutes();
    var rounded = Math.floor(total / step) * step;
    snapped.setHours(Math.floor(rounded / 60), rounded % 60, 0, 0);
    return snapped;
  }

  function styleSoftEvent(el, color) {
    var soft = softColor(color, 0.18);
    el.style.backgroundColor = soft;
    el.style.borderColor = 'transparent';
    el.style.borderLeft = '3px solid ' + color;
    el.style.color = '#0f172a';
  }

  function softColor(hex, alpha) {
    var clean = String(hex || '').replace('#', '');
    if (clean.length !== 6) {
      return 'rgba(100, 116, 139, ' + alpha + ')';
    }
    var r = parseInt(clean.slice(0, 2), 16);
    var g = parseInt(clean.slice(2, 4), 16);
    var b = parseInt(clean.slice(4, 6), 16);
    return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
  }
})();
