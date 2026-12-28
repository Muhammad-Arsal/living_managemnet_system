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
      mode: 'create',
      busy: false
    };

    var modalEl = document.getElementById('lmsDiaryModal');
    // focus:false — Flatpickr is appendTo:body (outside the modal). Bootstrap's
    // focus trap would otherwise steal focus from the hour/minute inputs.
    var existingModal = window.bootstrap.Modal.getInstance(modalEl);
    if (existingModal) {
      existingModal.dispose();
    }
    var modal = new window.bootstrap.Modal(modalEl, { focus: false });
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
    var pickers = {
      start: null,
      end: null,
      until: null
    };
    var ui = {
      title: modalEl.querySelector('#lmsDiaryModalTitle'),
      meta: modalEl.querySelector('[data-diary-meta]'),
      errors: modalEl.querySelector('[data-diary-errors]'),
      readonly: modalEl.querySelector('[data-diary-readonly]'),
      recurrenceFields: modalEl.querySelector('[data-recurrence-fields]'),
      scopeGroup: modalEl.querySelector('[data-scope-group]'),
      deleteZone: modalEl.querySelector('[data-delete-zone]'),
      deleteButton: modalEl.querySelector('[data-diary-delete]'),
      deleteConfirm: modalEl.querySelector('[data-delete-confirm]'),
      deleteScopeLabel: modalEl.querySelector('[data-delete-scope-label]'),
      saveButton: modalEl.querySelector('[data-diary-save]'),
      editButton: modalEl.querySelector('[data-diary-edit]'),
      cancelButton: modalEl.querySelector('[data-diary-cancel]'),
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
      eventMinHeight: 58,
      eventShortHeight: 96,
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
        if (props.note) {
          classes.push('has-note');
        }
        return classes;
      },
      eventContent: function (arg) {
        // Keep FullCalendar's default list-row layout.
        if (arg.view.type.indexOf('list') === 0) {
          return true;
        }

        var props = arg.event.extendedProps || {};
        var note = String(props.note || '').trim();
        var typeName = String(props.event_type || '').trim();
        var fallback = String(arg.event.title || 'Event').trim();
        var isMonth = arg.view.type === 'dayGridMonth';
        var timeText = String(arg.timeText || '').trim();
        var html = '';

        if (isMonth) {
          var monthBits = [];
          if (timeText) {
            monthBits.push(timeText);
          }
          if (typeName) {
            monthBits.push(typeName);
          }
          if (note) {
            monthBits.push(note);
          }
          html =
            '<div class="fc-event-title-container">' +
              '<div class="fc-event-title fc-sticky">' +
                escapeHtml(monthBits.length ? monthBits.join(' · ') : fallback) +
              '</div>' +
            '</div>';
        } else if (arg.view.type === 'timeGridWeek') {
          // Week columns are narrow: stack time, type, then the note.
          var weekHeading = timeText || typeName || fallback;
          var weekType = timeText && typeName ? typeName : '';

          html =
            '<div class="lms-diary-event__frame lms-diary-event__frame--split">' +
              '<div class="lms-diary-event__meta">' +
                '<div class="lms-diary-event__heading">' + escapeHtml(weekHeading) + '</div>' +
                (weekType
                  ? '<div class="lms-diary-event__type">' + escapeHtml(weekType) + '</div>'
                  : '') +
              '</div>' +
              (note
                ? '<div class="lms-diary-event__note">' + escapeHtml(note) + '</div>'
                : '') +
            '</div>';
        } else {
          // Day: "01:00 — Meeting" on the left, note uses the open right side.
          var heading = typeName || fallback;
          if (timeText) {
            heading = timeText + ' — ' + heading;
          }

          html =
            '<div class="lms-diary-event__frame lms-diary-event__frame--split">' +
              '<div class="lms-diary-event__meta">' +
                '<div class="lms-diary-event__heading">' + escapeHtml(heading) + '</div>' +
              '</div>' +
              (note
                ? '<div class="lms-diary-event__note">' + escapeHtml(note) + '</div>'
                : '') +
            '</div>';
        }

        return { html: html };
      },
      eventWillUnmount: function (info) {
        if (diaryTipTarget === info.el) {
          hideDiaryTip();
        }
      },
      eventDidMount: function (info) {
        var props = info.event.extendedProps || {};
        var parts = [];
        if (props.event_type) {
          parts.push(props.event_type);
        }
        if (props.note) {
          parts.push(props.note);
        } else if (info.event.title) {
          parts.push(info.event.title);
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
        info.el.removeAttribute('title');
        info.el.setAttribute('data-diary-tip', parts.join(' · '));
        bindDiaryTip(info.el);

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
    bindDiaryTipDismiss(calendarEl);
    window.requestAnimationFrame(function () {
      calendar.setOption('height', calendarHeight());
      calendar.updateSize();
    });
    initDateTimePickers();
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
          var start = snapToStep(new Date(), 1);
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

    function initDateTimePickers() {
      if (!window.flatpickr) {
        return;
      }

      var shared = {
        enableTime: true,
        time_24hr: false,
        minuteIncrement: 1,
        allowInput: false,
        disableMobile: true,
        animate: false,
        static: false,
        monthSelectorType: 'dropdown',
        dateFormat: 'Y-m-d\\TH:i',
        altInput: true,
        altFormat: 'D j M Y · h:i K',
        altInputClass: 'form-control lms-diary-input lms-diary-datetime-input',
        // Keep picker on body so it does not expand the modal and jump the scroll.
        appendTo: document.body,
        onReady: function (selectedDates, dateStr, instance) {
          enhanceFlatpickrYearSelect(instance);
          enhanceFlatpickrTimeSpinner(instance);
          preventPickerFocusScroll(instance);
        },
        onOpen: function (selectedDates, dateStr, instance) {
          var lock = lockScrollPosition();
          if (instance._lmsFillYears) {
            instance._lmsFillYears();
          }
          enhanceFlatpickrTimeSpinner(instance);
          syncFlatpickrTimeSpinner(instance);
          pinPickerToViewport(instance);
          restoreScrollPosition(lock);
          schedulePinOpenPickers();
        },
        onValueUpdate: function (selectedDates, dateStr, instance) {
          syncFlatpickrTimeSpinner(instance);
        }
      };

      pickers.start = window.flatpickr(fields.start, Object.assign({}, shared, {
        onChange: function (selectedDates) {
          if (!selectedDates[0] || state.busy) {
            return;
          }
          var duration = Number(form.dataset.durationMs || 30 * 60000);
          setPickerValue(pickers.end, toLocalInput(new Date(selectedDates[0].getTime() + Math.max(duration, 0))));
        }
      }));

      pickers.end = window.flatpickr(fields.end, Object.assign({}, shared, {
        onChange: function () {
          rememberDuration();
        }
      }));

      pickers.until = window.flatpickr(fields.repeatUntil, {
        enableTime: false,
        allowInput: false,
        disableMobile: true,
        animate: false,
        monthSelectorType: 'dropdown',
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'D j M Y',
        altInputClass: 'form-control lms-diary-input lms-diary-date-input',
        appendTo: document.body,
        onReady: function (selectedDates, dateStr, instance) {
          enhanceFlatpickrYearSelect(instance);
          preventPickerFocusScroll(instance);
        },
        onOpen: function (selectedDates, dateStr, instance) {
          var lock = lockScrollPosition();
          if (instance._lmsFillYears) {
            instance._lmsFillYears();
          }
          pinPickerToViewport(instance);
          restoreScrollPosition(lock);
          schedulePinOpenPickers();
        }
      });

      bindPickerScrollSync();
    }

    function bindPickerScrollSync() {
      var modalBody = modalEl.querySelector('.modal-body');
      if (!modalBody || modalBody.dataset.lmsPickerScrollBound === '1') {
        return;
      }
      modalBody.dataset.lmsPickerScrollBound = '1';

      var ticking = false;
      function syncOpenPickers() {
        if (ticking) {
          return;
        }
        ticking = true;
        window.requestAnimationFrame(function () {
          ticking = false;
          var bodyRect = modalBody.getBoundingClientRect();

          [pickers.start, pickers.end, pickers.until].forEach(function (picker) {
            if (!picker || !picker.isOpen) {
              return;
            }

            var anchor = picker.altInput || picker.input;
            if (!anchor) {
              picker.close();
              return;
            }

            var inputRect = anchor.getBoundingClientRect();
            var visible = inputRect.bottom > bodyRect.top + 12 && inputRect.top < bodyRect.bottom - 12;
            if (!visible) {
              picker.close();
              return;
            }

            pinPickerToViewport(picker);
          });
        });
      }

      // Picker stays on document.body (fixed), so any page/modal scroll must re-pin it to the field.
      modalBody.addEventListener('scroll', syncOpenPickers, { passive: true });
      window.addEventListener('scroll', syncOpenPickers, { passive: true });
      window.addEventListener('resize', syncOpenPickers);
      modalEl.addEventListener('hide.bs.modal', hidePickers);
    }

    function schedulePinOpenPickers() {
      window.requestAnimationFrame(function () {
        [pickers.start, pickers.end, pickers.until].forEach(pinPickerToViewport);
      });
    }

    function pinPickerToViewport(picker) {
      if (!picker || !picker.isOpen || !picker.calendarContainer) {
        return;
      }

      var anchor = picker.altInput || picker.input;
      var cal = picker.calendarContainer;
      if (!anchor) {
        return;
      }

      var rect = anchor.getBoundingClientRect();
      var calHeight = cal.offsetHeight || 360;
      var calWidth = cal.offsetWidth || 320;
      var gap = 4;
      var top = rect.bottom + gap;
      if (top + calHeight > window.innerHeight - 8 && rect.top - gap - calHeight > 8) {
        top = rect.top - gap - calHeight;
      }

      var left = rect.left;
      if (left + calWidth > window.innerWidth - 8) {
        left = Math.max(8, window.innerWidth - calWidth - 8);
      }

      cal.style.position = 'fixed';
      cal.style.top = Math.round(top) + 'px';
      cal.style.left = Math.round(Math.max(8, left)) + 'px';
      cal.style.right = 'auto';
      cal.style.zIndex = '2000';
    }

    function lockScrollPosition() {
      var modalBody = modalEl.querySelector('.modal-body');
      return {
        windowX: window.scrollX,
        windowY: window.scrollY,
        modalTop: modalBody ? modalBody.scrollTop : 0,
        modalBody: modalBody
      };
    }

    function restoreScrollPosition(lock) {
      if (!lock) {
        return;
      }
      window.requestAnimationFrame(function () {
        window.scrollTo(lock.windowX, lock.windowY);
        if (lock.modalBody) {
          lock.modalBody.scrollTop = lock.modalTop;
        }
      });
    }

    function preventPickerFocusScroll(instance) {
      if (!instance || !instance.altInput || instance._lmsFocusGuard) {
        return;
      }
      instance._lmsFocusGuard = true;
      instance.altInput.addEventListener('mousedown', function (event) {
        // Keep focus without the browser scrolling the modal/page up.
        event.preventDefault();
        var lock = lockScrollPosition();
        instance.altInput.focus({ preventScroll: true });
        if (!instance.isOpen) {
          instance.open();
        }
        restoreScrollPosition(lock);
      });
      instance.altInput.addEventListener('focus', function () {
        restoreScrollPosition(lockScrollPosition());
      });
    }

    function enhanceFlatpickrYearSelect(instance) {
      if (!instance || !instance.calendarContainer || instance._lmsYearSelect) {
        return;
      }

      var wrapper = instance.calendarContainer.querySelector('.flatpickr-current-month .numInputWrapper');
      if (!wrapper || !instance.currentYearElement) {
        return;
      }

      var select = document.createElement('select');
      select.className = 'lms-fp-year-select';
      select.setAttribute('aria-label', 'Year');

      function fillYears() {
        var nowYear = new Date().getFullYear();
        var minYear = instance.config.minDate ? instance.config.minDate.getFullYear() : nowYear - 20;
        var maxYear = instance.config.maxDate ? instance.config.maxDate.getFullYear() : nowYear + 15;
        minYear = Math.min(minYear, instance.currentYear);
        maxYear = Math.max(maxYear, instance.currentYear);
        var selected = String(instance.currentYear);
        select.innerHTML = '';
        for (var year = minYear; year <= maxYear; year += 1) {
          var option = document.createElement('option');
          option.value = String(year);
          option.textContent = String(year);
          option.selected = String(year) === selected;
          select.appendChild(option);
        }
      }

      fillYears();
      wrapper.hidden = true;
      wrapper.parentNode.insertBefore(select, wrapper.nextSibling);

      select.addEventListener('mousedown', function (event) {
        event.stopPropagation();
      });
      select.addEventListener('change', function () {
        instance.changeYear(parseInt(select.value, 10));
      });

      instance.config.onMonthChange.push(fillYears);
      instance.config.onYearChange.push(fillYears);
      instance._lmsYearSelect = select;
      instance._lmsFillYears = fillYears;
    }

    function enhanceFlatpickrTimeSpinner(instance) {
      if (!instance || !instance.calendarContainer || instance._lmsTimeSpinner) {
        return;
      }

      instance.calendarContainer.classList.add('lms-fp-diary', 'lms-fp-diary--spinner');
      var timeBox = instance.calendarContainer.querySelector('.flatpickr-time');
      if (!timeBox) {
        return;
      }

      timeBox.innerHTML = '';
      timeBox.className = 'flatpickr-time lms-fp-spinner';

      var selected = instance.selectedDates[0] || new Date();
      var draft = {
        hours24: selected.getHours(),
        minutes: selected.getMinutes()
      };

      function hour12() {
        var h = draft.hours24 % 12;
        return h === 0 ? 12 : h;
      }

      function meridian() {
        return draft.hours24 >= 12 ? 'PM' : 'AM';
      }

      function paint() {
        if (document.activeElement !== hourValue) {
          hourValue.value = String(hour12()).padStart(2, '0');
        }
        if (document.activeElement !== minuteValue) {
          minuteValue.value = String(draft.minutes).padStart(2, '0');
        }
        meridianValue.textContent = meridian();
      }

      function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
      }

      function setHour12(raw) {
        var parsed = parseInt(String(raw).replace(/\D/g, ''), 10);
        if (!Number.isFinite(parsed)) {
          paint();
          return;
        }
        var h = clamp(parsed, 1, 12);
        var isPm = draft.hours24 >= 12;
        if (h === 12) {
          draft.hours24 = isPm ? 12 : 0;
        } else {
          draft.hours24 = isPm ? h + 12 : h;
        }
        paint();
      }

      function setMinute(raw) {
        var parsed = parseInt(String(raw).replace(/\D/g, ''), 10);
        if (!Number.isFinite(parsed)) {
          paint();
          return;
        }
        draft.minutes = clamp(parsed, 0, 59);
        paint();
      }

      function applyDraft(closeAfter) {
        setHour12(hourValue.value);
        setMinute(minuteValue.value);
        var base = instance.selectedDates[0]
          ? new Date(instance.selectedDates[0].getTime())
          : new Date();
        base.setHours(draft.hours24, draft.minutes, 0, 0);
        instance.setDate(base, true);
        if (closeAfter) {
          instance.close();
        }
      }

      function stepHour(delta) {
        draft.hours24 = (draft.hours24 + delta + 24) % 24;
        paint();
      }

      function stepMinute(delta) {
        var next = draft.minutes + delta;
        if (next >= 60) {
          draft.minutes = 0;
          stepHour(1);
          return;
        }
        if (next < 0) {
          draft.minutes = 59;
          stepHour(-1);
          return;
        }
        draft.minutes = next;
        paint();
      }

      function toggleMeridian() {
        draft.hours24 = (draft.hours24 + 12) % 24;
        paint();
      }

      function makeChevron(direction, onClick) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'lms-fp-spinner__chevron lms-fp-spinner__chevron--' + direction;
        button.setAttribute('aria-label', direction === 'up' ? 'Increase' : 'Decrease');
        button.innerHTML = direction === 'up'
          ? '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M7.4 15.4 12 10.8l4.6 4.6L18 14l-6-6-6 6z"/></svg>'
          : '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M7.4 8.6 12 13.2l4.6-4.6L18 10l-6 6-6-6z"/></svg>';
        button.addEventListener('mousedown', function (event) {
          event.preventDefault();
          event.stopPropagation();
        });
        button.addEventListener('click', function (event) {
          event.preventDefault();
          event.stopPropagation();
          onClick();
        });
        return button;
      }

      function makeEditableValue(label, onCommit) {
        var input = document.createElement('input');
        input.type = 'text';
        input.inputMode = 'numeric';
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.maxLength = 2;
        input.tabIndex = 0;
        input.className = 'lms-fp-spinner__value';
        input.setAttribute('aria-label', label);
        input.addEventListener('mousedown', function (event) {
          event.stopPropagation();
          // Focus immediately so Bootstrap / Flatpickr cannot yank it away mid-click.
          input.focus({ preventScroll: true });
        });
        input.addEventListener('click', function (event) {
          event.stopPropagation();
          input.focus({ preventScroll: true });
          input.select();
        });
        input.addEventListener('focus', function (event) {
          event.stopPropagation();
        });
        input.addEventListener('keydown', function (event) {
          event.stopPropagation();
          if (event.key === 'Enter') {
            event.preventDefault();
            onCommit(input.value);
            input.blur();
          }
          if (event.key === 'Escape') {
            event.preventDefault();
            paint();
            input.blur();
          }
        });
        input.addEventListener('keyup', function (event) {
          event.stopPropagation();
        });
        input.addEventListener('keypress', function (event) {
          event.stopPropagation();
        });
        input.addEventListener('input', function () {
          input.value = String(input.value).replace(/\D/g, '').slice(0, 2);
        });
        input.addEventListener('blur', function () {
          onCommit(input.value);
        });
        return input;
      }

      function makeColumn(label, valueEl, onUp, onDown) {
        var col = document.createElement('div');
        col.className = 'lms-fp-spinner__col';
        col.appendChild(makeChevron('up', onUp));
        col.appendChild(valueEl);
        col.appendChild(makeChevron('down', onDown));
        return col;
      }

      var timeLabel = instance.input.getAttribute('data-time-label') ||
        (instance.input.id === 'diary_end_at' ? 'End Time' : 'Start Time');
      var title = document.createElement('div');
      title.className = 'lms-fp-spinner__title';
      title.innerHTML = '<span></span><button type="button" class="lms-fp-spinner__close" aria-label="Close">&times;</button>';
      title.querySelector('span').textContent = timeLabel;

      var body = document.createElement('div');
      body.className = 'lms-fp-spinner__body';

      var hourValue = makeEditableValue('Hour', setHour12);
      var minuteValue = makeEditableValue('Minute', setMinute);
      var meridianValue = document.createElement('button');
      meridianValue.type = 'button';
      meridianValue.className = 'lms-fp-spinner__value lms-fp-spinner__value--meridian';
      meridianValue.setAttribute('aria-label', 'AM/PM');
      meridianValue.addEventListener('mousedown', function (event) {
        event.preventDefault();
        event.stopPropagation();
      });
      meridianValue.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        toggleMeridian();
      });

      body.appendChild(makeColumn('Hour', hourValue, function () { stepHour(1); }, function () { stepHour(-1); }));

      var sep = document.createElement('div');
      sep.className = 'lms-fp-spinner__sep';
      sep.textContent = ':';
      body.appendChild(sep);

      body.appendChild(makeColumn('Minute', minuteValue, function () { stepMinute(1); }, function () { stepMinute(-1); }));
      body.appendChild(makeColumn('AM/PM', meridianValue, toggleMeridian, toggleMeridian));

      var actions = document.createElement('div');
      actions.className = 'lms-fp-spinner__actions';
      actions.innerHTML =
        '<button type="button" class="lms-fp-spinner__btn lms-fp-spinner__btn--ghost" data-spinner-cancel>Cancel</button>' +
        '<button type="button" class="lms-fp-spinner__btn lms-fp-spinner__btn--ok" data-spinner-ok>OK</button>';

      timeBox.appendChild(title);
      timeBox.appendChild(body);
      timeBox.appendChild(actions);

      // Point Flatpickr at our editable fields so its time helpers stay in sync.
      instance.hourElement = hourValue;
      instance.minuteElement = minuteValue;
      instance.amPM = meridianValue;

      title.querySelector('.lms-fp-spinner__close').addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        instance.close();
      });
      actions.querySelector('[data-spinner-cancel]').addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        instance.close();
      });
      actions.querySelector('[data-spinner-ok]').addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        applyDraft(true);
      });

      instance._lmsTimeSpinner = {
        draft: draft,
        paint: paint,
        resetFromSelected: function () {
          var current = instance.selectedDates[0] || new Date();
          draft.hours24 = current.getHours();
          draft.minutes = current.getMinutes();
          paint();
        }
      };

      paint();
    }

    function syncFlatpickrTimeSpinner(instance) {
      if (!instance || !instance._lmsTimeSpinner) {
        return;
      }
      instance._lmsTimeSpinner.resetFromSelected();
    }

    function setPickerValue(picker, localValue) {
      if (!picker) {
        return;
      }

      if (localValue && /^\d{4}-\d{2}-\d{2}$/.test(String(localValue))) {
        picker.setDate(String(localValue), false, 'Y-m-d');
        return;
      }

      var normalized = normalizeLocalInput(localValue);
      if (!normalized) {
        picker.clear(false);
        return;
      }

      picker.setDate(normalized, false, 'Y-m-d\\TH:i');
    }

    function hidePickers() {
      [pickers.start, pickers.end, pickers.until].forEach(function (picker) {
        if (picker) {
          picker.close();
        }
      });
    }

    function bindForm() {
      fields.isRecurring.addEventListener('change', syncRecurrence);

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

      if (ui.editButton) {
        ui.editButton.addEventListener('click', function () {
          if (!state.current || !state.current.can_update) {
            return;
          }
          setMode('edit');
        });
      }

      if (ui.cancelButton) {
        ui.cancelButton.addEventListener('click', function () {
          if (state.mode === 'edit' && state.current) {
            fillForm(state.current);
            return;
          }
          modal.hide();
        });
      }

      modalEl.addEventListener('hidden.bs.modal', function () {
        state.current = null;
        hidePickers();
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
      setPickerValue(pickers.start, toLocalInput(start));
      setPickerValue(pickers.end, toLocalInput(end));
      rememberDuration();
      setMode('create');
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
      setPickerValue(pickers.start, normalizeLocalInput(entry.start_at));
      setPickerValue(pickers.end, normalizeLocalInput(entry.end_at));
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
      setPickerValue(pickers.until, entry.repeat_until || '');
      syncRecurrence();
      rememberDuration();

      ui.title.textContent = entry.event_type && entry.event_type.name ? entry.event_type.name : 'Event';
      ui.meta.textContent = metaLine(entry);

      ui.scopeGroup.hidden = !(entry.in_series && (entry.can_update || entry.can_delete));
      ui.deleteZone.hidden = true;
      setMode('view');
      syncScope();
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
      setPickerValue(pickers.start, '');
      setPickerValue(pickers.end, '');
      setPickerValue(pickers.until, '');
      ui.scopeGroup.hidden = true;
      ui.deleteZone.hidden = true;
      ui.readonly.classList.add('d-none');
      if (ui.editButton) {
        ui.editButton.hidden = true;
      }
      if (ui.cancelButton) {
        ui.cancelButton.textContent = 'Cancel';
      }
      syncRecurrence();
    }

    function setMode(mode) {
      state.mode = mode;
      var entry = state.current;
      var editable = mode === 'create' || mode === 'edit';

      setEditable(editable);

      if (ui.editButton) {
        ui.editButton.hidden = !(mode === 'view' && entry && entry.can_update);
      }
      if (ui.cancelButton) {
        ui.cancelButton.textContent = mode === 'view' ? 'Close' : 'Cancel';
      }

      ui.deleteZone.hidden = !(mode === 'edit' && entry && entry.can_delete);
      ui.scopeGroup.hidden = !(mode === 'edit' && entry && entry.in_series && (entry.can_update || entry.can_delete));
      ui.readonly.classList.toggle('d-none', !(mode === 'view' && entry && !entry.can_update));
      resetDeleteConfirm();
      syncRecurrence();
      if (editable) {
        syncScope();
      }
    }

    function setEditable(editable) {
      form.querySelectorAll('input, select, textarea').forEach(function (control) {
        if (control.name === 'scope') {
          return;
        }
        control.disabled = !editable;
      });
      setPickerEditable(pickers.start, editable);
      setPickerEditable(pickers.end, editable);
      setPickerEditable(pickers.until, editable && fields.isRecurring.checked && currentScope() !== 'occurrence');
      peoplePickers.admins.setDisabled(!editable);
      peoplePickers.staff.setDisabled(!editable);
      ui.saveButton.hidden = !editable;
    }

    function setPickerEditable(picker, editable) {
      if (!picker) {
        return;
      }
      picker.set('clickOpens', !!editable);
      picker.input.disabled = !editable;
      if (picker.altInput) {
        picker.altInput.disabled = !editable;
        picker.altInput.readOnly = true;
      }
      if (!editable) {
        picker.close();
      }
    }

    function syncRecurrence() {
      var on = fields.isRecurring.checked;
      ui.recurrenceFields.hidden = !on;

      if (on && !fields.repeatUntil.value) {
        var start = parseLocal(fields.start.value) || new Date();
        var until = new Date(start.getFullYear(), start.getMonth() + 1, start.getDate());
        setPickerValue(pickers.until, toDateInput(until));
      }

      var canEditUntil = !fields.isRecurring.disabled && on && !ui.saveButton.hidden;
      setPickerEditable(pickers.until, canEditUntil);
    }

    function syncScope() {
      var entry = state.current;
      if (state.mode === 'view' || !entry || !entry.in_series || !entry.can_update) {
        return;
      }

      var occurrenceOnly = currentScope() === 'occurrence';
      [fields.isRecurring, fields.frequency].forEach(function (control) {
        control.disabled = occurrenceOnly;
      });
      setPickerEditable(pickers.until, !occurrenceOnly && fields.isRecurring.checked);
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
      if (state.busy || state.mode === 'view') {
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

  function escapeHtml(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function pad(value) {
    return String(value).padStart(2, '0');
  }

  function toLocalInput(date) {
    return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) +
      'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
  }

  function normalizeLocalInput(value) {
    var match = /^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/.exec(String(value || '').trim());
    return match ? match[1] + 'T' + match[2] : '';
  }

  function toDateInput(date) {
    return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
  }

  function parseLocal(value) {
    var match = /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/.exec(String(value || '').trim());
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

  var diaryTipEl = null;
  var diaryTipTimer = null;
  var diaryTipTarget = null;
  var diaryTipX = 0;
  var diaryTipY = 0;

  function hideDiaryTip() {
    if (diaryTipTimer) {
      window.clearTimeout(diaryTipTimer);
      diaryTipTimer = null;
    }
    diaryTipTarget = null;
    if (diaryTipEl) {
      diaryTipEl.hidden = true;
    }
  }

  function placeDiaryTip() {
    var tip = diaryTipEl;
    var tipRect = tip.getBoundingClientRect();
    var left = diaryTipX + 12;
    var top = diaryTipY + 16;

    if (left + tipRect.width > window.innerWidth - 8) {
      left = diaryTipX - tipRect.width - 12;
    }
    if (left < 8) {
      left = 8;
    }
    if (top + tipRect.height > window.innerHeight - 8) {
      top = diaryTipY - tipRect.height - 12;
    }
    if (top < 8) {
      top = 8;
    }

    tip.style.left = Math.round(left) + 'px';
    tip.style.top = Math.round(top) + 'px';
  }

  function bindDiaryTip(el) {
    if (el.dataset.diaryTipBound) {
      return;
    }
    el.dataset.diaryTipBound = '1';
    el.addEventListener('mouseenter', function (event) {
      var text = el.getAttribute('data-diary-tip');
      if (!text) {
        return;
      }
      hideDiaryTip();
      diaryTipTarget = el;
      diaryTipX = event.clientX;
      diaryTipY = event.clientY;
      diaryTipTimer = window.setTimeout(function () {
        if (diaryTipTarget !== el) {
          return;
        }
        if (!diaryTipEl) {
          diaryTipEl = document.createElement('div');
          diaryTipEl.className = 'lms-diary-tip';
          diaryTipEl.setAttribute('role', 'tooltip');
          document.body.appendChild(diaryTipEl);
        }
        diaryTipEl.hidden = false;
        diaryTipEl.textContent = text;
        placeDiaryTip();
      }, 150);
    });
    el.addEventListener('mousemove', function (event) {
      diaryTipX = event.clientX;
      diaryTipY = event.clientY;
      if (diaryTipTarget === el && diaryTipEl && !diaryTipEl.hidden) {
        placeDiaryTip();
      }
    });
    el.addEventListener('mouseleave', hideDiaryTip);
    el.addEventListener('mousedown', hideDiaryTip);
  }

  function bindDiaryTipDismiss(calendarEl) {
    calendarEl.addEventListener('scroll', hideDiaryTip, true);
    window.addEventListener('scroll', hideDiaryTip, true);
    window.addEventListener('resize', hideDiaryTip);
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
