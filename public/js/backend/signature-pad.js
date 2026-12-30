/**
 * Sign-on-screen for tenants and documents.
 *
 * The writing area opens on demand and can be made bigger, dragged or shown full screen.
 * On Done the ink is cropped and shrunk to a small image, which is either saved to the
 * tenant record (data-save-url) or placed in the pad's hidden input.
 */
(function () {
  var MIN_HEIGHT = 140;
  var DEFAULT_HEIGHT = 220;
  var HEIGHT_STEP = 90;
  var HEIGHT_KEY = 'lms-signature-height';
  var INK = '#0f172a';
  var PEN = 2.6;
  var EXPORT = { width: 900, height: 300 };
  // Largest size a signature is printed at (see documents/templates/layout.blade.php).
  var PRINT = { width: 240, height: 70 };
  var OFFLINE = 'The server could not be reached. Check your connection and try again.';
  var SAVE_FAILED = 'Something went wrong on the server, so the signature was not saved. Please try again or contact support.';

  var active = null;

  function each(list, callback) {
    Array.prototype.forEach.call(list, callback);
  }

  function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
  }

  function storedHeight() {
    try {
      return parseInt(window.localStorage.getItem(HEIGHT_KEY), 10) || DEFAULT_HEIGHT;
    } catch (error) {
      return DEFAULT_HEIGHT;
    }
  }

  function rememberHeight(height) {
    try {
      window.localStorage.setItem(HEIGHT_KEY, String(height));
    } catch (error) {
      // Storage can be blocked; the size simply resets next time.
    }
  }

  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function send(url, fields) {
    var body = new FormData();
    Object.keys(fields).forEach(function (key) {
      body.append(key, fields[key]);
    });

    return fetch(url, {
      method: 'POST',
      body: body,
      headers: {
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
      credentials: 'same-origin',
    }).then(
      function (response) {
        return response.json().catch(function () { return {}; }).then(function (data) {
          if (response.ok && data.urls) return data;
          if (response.status === 401 || response.status === 419) {
            throw new Error('Your session has ended. Reload the page and log in, then sign again.');
          }
          var errors = data.errors ? Object.keys(data.errors) : [];
          throw new Error(response.status === 422 && errors.length ? data.errors[errors[0]][0] : SAVE_FAILED);
        });
      },
      function () {
        throw new Error(OFFLINE);
      }
    );
  }

  /* Ink: strokes are kept as points, so resizing never blurs or loses the signature. */

  function paintStroke(ctx, points, width) {
    ctx.lineWidth = width;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = INK;
    ctx.fillStyle = INK;
    ctx.beginPath();

    if (points.length === 1) {
      ctx.arc(points[0].x, points[0].y, width * 0.75, 0, Math.PI * 2);
      ctx.fill();
      return;
    }

    ctx.moveTo(points[0].x, points[0].y);
    for (var i = 1; i < points.length - 1; i++) {
      ctx.quadraticCurveTo(
        points[i].x,
        points[i].y,
        (points[i].x + points[i + 1].x) / 2,
        (points[i].y + points[i + 1].y) / 2
      );
    }
    ctx.lineTo(points[points.length - 1].x, points[points.length - 1].y);
    ctx.stroke();
  }

  function inkBounds(strokes) {
    var box = { left: Infinity, top: Infinity, right: -Infinity, bottom: -Infinity };
    strokes.forEach(function (points) {
      points.forEach(function (point) {
        box.left = Math.min(box.left, point.x);
        box.top = Math.min(box.top, point.y);
        box.right = Math.max(box.right, point.x);
        box.bottom = Math.max(box.bottom, point.y);
      });
    });
    return box;
  }

  function exportInk(strokes) {
    var margin = 8;
    var box = inkBounds(strokes);
    var width = box.right - box.left + margin * 2;
    var height = box.bottom - box.top + margin * 2;
    var scale = Math.min(EXPORT.width / width, EXPORT.height / height, 4);
    var canvas = document.createElement('canvas');
    canvas.width = Math.ceil(width * scale);
    canvas.height = Math.ceil(height * scale);

    // Keep the line readable once printed, however big the signature was written.
    var printScale = Math.min(PRINT.width / canvas.width, PRINT.height / canvas.height);
    var pen = clamp(PEN * scale, 1.1 / printScale, 2.2 / printScale);

    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    strokes.forEach(function (points) {
      paintStroke(ctx, points.map(function (point) {
        return {
          x: (point.x - box.left + margin) * scale,
          y: (point.y - box.top + margin) * scale,
        };
      }), pen);
    });

    return canvas.toDataURL('image/png');
  }

  var STAGE_HTML = [
    '<div class="lms-sign__tools">',
    '  <strong class="lms-sign__title" data-stage-title></strong>',
    '  <div class="lms-sign__sizes" role="group" aria-label="Signature box size">',
    '    <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-stage="smaller">Smaller</button>',
    '    <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-stage="bigger">Bigger</button>',
    '    <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-stage="full">Full screen</button>',
    '  </div>',
    '</div>',
    '<div class="lms-sign__area" data-stage-area>',
    '  <canvas></canvas>',
    '  <span class="lms-sign__hint" data-stage-hint aria-hidden="true">Sign here</span>',
    '</div>',
    '<div class="lms-sign__handle" data-stage-handle title="Drag to resize" aria-hidden="true"></div>',
    '<p class="lms-sign__error" data-stage-error role="alert" hidden></p>',
    '<div class="lms-sign__actions">',
    '  <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-stage="undo">Undo</button>',
    '  <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-stage="clear">Clear</button>',
    '  <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-stage="cancel">Cancel</button>',
    '  <button type="button" class="lms-filter-btn lms-filter-btn--primary" data-stage="done">Done</button>',
    '</div>',
  ].join('');

  function Stage(root) {
    var self = this;
    this.root = root;
    this.form = root.closest('form');
    this.strokes = [];
    this.pointer = null;
    this.saving = null;
    this.placeholder = null;

    this.element = document.createElement('div');
    this.element.className = 'lms-sign__stage';
    this.element.innerHTML = STAGE_HTML;
    this.area = this.find('[data-stage-area]');
    this.canvas = this.find('canvas');
    this.ctx = this.canvas.getContext('2d');

    var label = root.getAttribute('data-label') || 'Signature';
    this.find('[data-stage-title]').textContent = label;
    this.canvas.setAttribute('role', 'img');
    this.canvas.setAttribute('aria-label', 'Signature box: ' + label);

    this.element.addEventListener('click', function (event) {
      var button = event.target.closest('[data-stage]');
      if (button) self.run(button.getAttribute('data-stage'));
    });
    this.bindPen();
    this.bindHandle();

    root.querySelector('[data-sign-summary]').hidden = true;
    root.appendChild(this.element);
    this.setHeight(storedHeight());

    this.onResize = function () { self.fit(); };
    if (window.ResizeObserver) {
      this.observer = new ResizeObserver(this.onResize);
      this.observer.observe(this.area);
    } else {
      window.addEventListener('resize', this.onResize);
    }
    this.fit();
    this.update();
  }

  Stage.prototype.find = function (selector) {
    return this.element.querySelector(selector);
  };

  Stage.prototype.hasInk = function () {
    return this.strokes.length > 0;
  };

  Stage.prototype.isFull = function () {
    return this.placeholder !== null;
  };

  Stage.prototype.run = function (action) {
    if (this.saving) return;

    if (action === 'bigger') {
      if (this.height >= this.maxHeight()) this.toggleFull();
      else this.setHeight(this.height + HEIGHT_STEP, true);
    } else if (action === 'smaller') {
      this.setHeight(this.height - HEIGHT_STEP, true);
    } else if (action === 'full') {
      this.toggleFull();
    } else if (action === 'undo') {
      this.strokes.pop();
      this.redraw();
    } else if (action === 'clear') {
      this.strokes = [];
      this.redraw();
    } else if (action === 'cancel') {
      this.close();
    } else if (action === 'done') {
      this.finish().catch(function () {});
    }
  };

  Stage.prototype.maxHeight = function () {
    return Math.max(320, Math.round(window.innerHeight * 0.8));
  };

  Stage.prototype.setHeight = function (height, remember) {
    this.height = Math.round(clamp(height, MIN_HEIGHT, this.maxHeight()));
    this.element.style.setProperty('--lms-sign-height', this.height + 'px');
    this.find('[data-stage="smaller"]').disabled = this.height <= MIN_HEIGHT;
    if (remember) rememberHeight(this.height);
  };

  /* Full screen moves the box to <body>, because cards on these pages clip and transform. */
  Stage.prototype.toggleFull = function () {
    var full = !this.isFull();
    if (full) {
      this.placeholder = document.createComment('signature');
      this.element.parentNode.insertBefore(this.placeholder, this.element);
      document.body.appendChild(this.element);
      this.element.setAttribute('role', 'dialog');
      this.element.setAttribute('aria-modal', 'true');
      this.element.setAttribute('aria-label', 'Sign on screen');
    } else {
      this.placeholder.parentNode.replaceChild(this.element, this.placeholder);
      this.placeholder = null;
      this.element.removeAttribute('role');
      this.element.removeAttribute('aria-modal');
      this.element.removeAttribute('aria-label');
    }
    this.element.classList.toggle('is-full', full);
    document.documentElement.classList.toggle('lms-sign-open', full);

    var button = this.find('[data-stage="full"]');
    button.textContent = full ? 'Exit full screen' : 'Full screen';
    button.focus({ preventScroll: true });
    this.fit();
  };

  Stage.prototype.fit = function () {
    var width = this.area.clientWidth;
    var height = this.area.clientHeight;
    if (!width || !height) return;

    if (this.hasInk()) {
      var box = inkBounds(this.strokes);
      var scale = Math.min(1, (width - 6) / box.right, (height - 6) / box.bottom);
      if (scale < 1) {
        this.strokes.forEach(function (points) {
          points.forEach(function (point) {
            point.x *= scale;
            point.y *= scale;
          });
        });
      }
    }

    var ratio = Math.max(window.devicePixelRatio || 1, 1);
    this.canvas.width = Math.round(width * ratio);
    this.canvas.height = Math.round(height * ratio);
    this.ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    this.redraw();
  };

  Stage.prototype.redraw = function () {
    var ctx = this.ctx;
    ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
    this.strokes.forEach(function (points) {
      paintStroke(ctx, points, PEN);
    });
    this.update();
  };

  Stage.prototype.update = function () {
    var empty = !this.hasInk();
    this.find('[data-stage-hint]').hidden = !empty;
    this.find('[data-stage="undo"]').disabled = empty;
    this.find('[data-stage="clear"]').disabled = empty;
  };

  Stage.prototype.bindPen = function () {
    var self = this;
    var canvas = this.canvas;

    function point(event) {
      var rect = canvas.getBoundingClientRect();
      return {
        x: clamp(event.clientX - rect.left, 0, rect.width),
        y: clamp(event.clientY - rect.top, 0, rect.height),
      };
    }

    canvas.addEventListener('pointerdown', function (event) {
      if (self.saving || self.pointer !== null || (event.pointerType === 'mouse' && event.button !== 0)) return;
      event.preventDefault();
      self.pointer = event.pointerId;
      try {
        canvas.setPointerCapture(event.pointerId);
      } catch (error) {
        // Capture is only a convenience for strokes that leave the box.
      }
      if (!self.hasInk()) self.root.dispatchEvent(new Event('input', { bubbles: true }));
      self.strokes.push([point(event)]);
      self.showError('');
      self.redraw();
    });

    canvas.addEventListener('pointermove', function (event) {
      if (event.pointerId !== self.pointer) return;
      event.preventDefault();
      var stroke = self.strokes[self.strokes.length - 1];
      var moves = event.getCoalescedEvents ? event.getCoalescedEvents() : [];
      (moves.length ? moves : [event]).forEach(function (move) {
        stroke.push(point(move));
      });
      self.redraw();
    });

    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (name) {
      canvas.addEventListener(name, function (event) {
        if (event.pointerId === self.pointer) self.pointer = null;
      });
    });
  };

  Stage.prototype.bindHandle = function () {
    var self = this;
    var handle = this.find('[data-stage-handle]');
    var drag = null;

    handle.addEventListener('pointerdown', function (event) {
      event.preventDefault();
      drag = { id: event.pointerId, y: event.clientY, height: self.height };
      try {
        handle.setPointerCapture(event.pointerId);
      } catch (error) {
        // Without capture the drag only follows while the pointer is on the handle.
      }
    });
    handle.addEventListener('pointermove', function (event) {
      if (drag && event.pointerId === drag.id) self.setHeight(drag.height + event.clientY - drag.y);
    });
    ['pointerup', 'pointercancel'].forEach(function (name) {
      handle.addEventListener(name, function () {
        if (drag) rememberHeight(self.height);
        drag = null;
      });
    });
  };

  Stage.prototype.showError = function (message) {
    var error = this.find('[data-stage-error]');
    error.textContent = message;
    error.hidden = !message;
  };

  Stage.prototype.setSaving = function (saving) {
    each(this.element.querySelectorAll('button'), function (button) {
      button.disabled = saving;
    });
    this.find('[data-stage="done"]').textContent = saving ? 'Saving…' : 'Done';
    if (!saving) {
      this.setHeight(this.height);
      this.update();
    }
  };

  /** Field pads finish synchronously, so a form being submitted already carries the value. */
  Stage.prototype.finish = function () {
    var self = this;
    if (this.saving) return this.saving;

    if (!this.hasInk()) {
      this.showError('Sign in the box first.');
      return Promise.reject(new Error('empty'));
    }

    var image = exportInk(this.strokes);
    var url = this.root.getAttribute('data-save-url');

    if (!url) {
      setLine(this.root, image);
      this.close();
      return Promise.resolve();
    }

    this.showError('');
    this.setSaving(true);
    this.saving = send(url, { signature: image }).then(
      function (state) {
        self.saving = null;
        self.close();
        showOwnSignature(self.root, state);
        applyState(state, true);
      },
      function (error) {
        self.saving = null;
        self.setSaving(false);
        self.showError(error.message);
        throw error;
      }
    );
    return this.saving;
  };

  Stage.prototype.close = function () {
    if (this.isFull()) this.toggleFull();
    if (this.observer) this.observer.disconnect();
    else window.removeEventListener('resize', this.onResize);
    this.element.remove();
    this.root.querySelector('[data-sign-summary]').hidden = false;
    if (active === this) active = null;
  };

  function currentStage() {
    if (active && !active.root.isConnected) {
      active.close();
    }
    return active;
  }

  /** Save ink that was written but not confirmed with Done. */
  function flush(form) {
    var stage = currentStage();
    if (!stage || !stage.hasInk() || (form && stage.form !== form)) return Promise.resolve();
    return stage.finish();
  }

  function open(root) {
    var stage = currentStage();
    if (stage && stage.root === root) return;

    flush().then(function () {
      if (active) active.close();
      active = new Stage(root);
      active.element.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }, function () {});
  }

  /* Signature lines that belong to one document */

  function setLine(root, value) {
    var input = root.querySelector('[data-sign-input]');
    input.value = value;
    refreshLine(root);
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function refreshLine(root) {
    var input = root.querySelector('[data-sign-input]');
    if (!input) return;

    var form = root.closest('form');
    var include = form ? form.querySelector('[data-signature-include]') : null;
    var signed = input.value !== '';
    var auto = !signed && root.hasAttribute('data-tenant-line') && !!include && include.checked && !include.disabled;
    var image = root.querySelector('[data-sign-image]');
    var openLabel = root.querySelector('[data-sign-open-label]');
    var remove = root.querySelector('[data-sign-remove]');

    if (signed) image.src = input.value;
    else image.removeAttribute('src');
    root.querySelector('[data-sign-result]').hidden = !signed;
    root.querySelector('[data-sign-auto]').hidden = !auto;
    if (remove) remove.hidden = !signed;
    if (openLabel) openLabel.textContent = signed ? 'Sign again' : auto ? 'Sign this line separately' : 'Sign on screen';

    var field = root.closest('[data-signature-field]');
    var badge = field ? field.querySelector('[data-sign-badge]') : null;
    if (badge) {
      var status = signed ? 'editable' : auto ? 'prefilled' : 'missing';
      badge.className = 'lms-field-badge lms-field-badge--' + status;
      badge.textContent = signed ? 'Signed' : auto ? 'Automatic' : 'Missing';
    }
  }

  function refreshLines(scope) {
    each((scope || document).querySelectorAll('[data-signature-pad]'), refreshLine);
  }

  /* A saved pad outside a tenant panel (My Profile) shows its own result. */

  function showOwnSignature(root, state) {
    if (root.closest('[data-signature-panel]') || !state.urls.drawn) return;
    root.querySelector('[data-sign-image]').src = state.urls.drawn;
    root.querySelector('[data-sign-result]').hidden = false;
    root.querySelector('[data-sign-open-label]').textContent = 'Sign again';
  }

  /* The tenant's saved signature, shown in every panel on the page */

  function applyState(state, signed) {
    each(document.querySelectorAll('[data-signature-panel]'), function (panel) {
      panel.querySelector('[data-signature-empty]').hidden = state.has_signature;
      panel.querySelector('[data-sign-open-label]').textContent = state.urls.drawn ? 'Sign again' : 'Sign on screen';
      showMessage(panel, '');
      each(panel.querySelectorAll('[data-signature-use]'), function (option) {
        var source = option.getAttribute('data-signature-use');
        var url = state.urls[source];
        var inUse = state.source === source;
        option.hidden = !url;
        if (url) option.querySelector('img').src = url;
        option.classList.toggle('is-active', inUse);
        option.setAttribute('aria-pressed', inUse ? 'true' : 'false');
        option.querySelector('[data-signature-state]').textContent = inUse ? 'In use' : 'Use this one';
      });
    });

    each(document.querySelectorAll('[data-signature-remove-drawn]'), function (row) {
      row.hidden = !state.urls.drawn;
      if (signed) row.querySelector('input').checked = false;
    });

    each(document.querySelectorAll('[data-signature-include]'), function (include) {
      include.disabled = !state.has_signature;
      if (signed && !include.checked && include.getAttribute('data-signature-auto') === '1') {
        include.checked = true;
        include.dispatchEvent(new Event('change', { bubbles: true }));
      }
    });

    refreshLines();
  }

  function showMessage(panel, message) {
    var element = panel.querySelector('[data-signature-message]');
    element.textContent = message;
    element.hidden = !message;
  }

  function choose(option) {
    var panel = option.closest('[data-signature-panel]');
    if (option.classList.contains('is-active') || panel.hasAttribute('data-busy')) return;

    panel.setAttribute('data-busy', '1');
    send(panel.getAttribute('data-signature-url'), {
      _method: 'PUT',
      source: option.getAttribute('data-signature-use'),
    }).then(
      function (state) {
        applyState(state, false);
      },
      function (error) {
        showMessage(panel, error.message);
      }
    ).then(function () {
      panel.removeAttribute('data-busy');
    });
  }

  document.addEventListener('click', function (event) {
    var target = event.target.closest('[data-sign-open], [data-sign-remove], [data-signature-use]');
    if (!target) return;

    if (target.hasAttribute('data-signature-use')) choose(target);
    else if (target.hasAttribute('data-sign-open')) open(target.closest('[data-signature-pad]'));
    else setLine(target.closest('[data-signature-pad]'), '');
  });

  document.addEventListener('change', function (event) {
    if (event.target.matches && event.target.matches('[data-signature-include]')) refreshLines(event.target.form);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && active && active.isFull() && !active.saving) active.toggleFull();
  });

  // On window so it runs before form-submit-guard.js locks the form.
  window.addEventListener('submit', function (event) {
    var stage = currentStage();
    var form = event.target;
    if (!stage || !stage.hasInk() || stage.form !== form) return;

    if (!stage.root.hasAttribute('data-save-url')) {
      stage.finish();
      return;
    }

    var submitter = event.submitter;
    event.preventDefault();
    event.stopImmediatePropagation();
    stage.finish().then(function () {
      if (submitter) form.requestSubmit(submitter);
      else form.requestSubmit();
    }, function () {
      stage.element.scrollIntoView({ block: 'center', behavior: 'smooth' });
    });
  }, true);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { refreshLines(); });
  } else {
    refreshLines();
  }

  window.LmsSignaturePads = { init: refreshLines, flush: flush };
})();
