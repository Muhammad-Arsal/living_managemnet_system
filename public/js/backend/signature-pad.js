/**
 * Lightweight canvas signature pads for document generation.
 * Expects .lms-signature-pad[data-signature-pad] wrappers with canvas + hidden input.
 */
(function () {
  function setupPad(root) {
    var canvas = root.querySelector('canvas');
    var input = root.querySelector('input[type="hidden"]');
    var clearBtn = root.querySelector('[data-signature-clear]');
    if (!canvas || !input) {
      return;
    }

    var ctx = canvas.getContext('2d');
    var drawing = false;
    var ratio = Math.max(window.devicePixelRatio || 1, 1);

    function resize() {
      var rect = canvas.getBoundingClientRect();
      var snapshot = canvas.width > 0 && canvas.height > 0 ? canvas.toDataURL('image/png') : null;
      canvas.width = Math.floor(rect.width * ratio);
      canvas.height = Math.floor(rect.height * ratio);
      ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
      ctx.lineWidth = 2;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      ctx.strokeStyle = '#0f172a';

      if (snapshot && input.value && input.value.indexOf('data:image/') === 0) {
        var image = new Image();
        image.onload = function () {
          ctx.drawImage(image, 0, 0, rect.width, rect.height);
        };
        image.src = input.value;
      }
    }

    function pointerPos(event) {
      var rect = canvas.getBoundingClientRect();
      var point = event.touches && event.touches[0] ? event.touches[0] : event;
      return {
        x: point.clientX - rect.left,
        y: point.clientY - rect.top,
      };
    }

    function start(event) {
      event.preventDefault();
      drawing = true;
      var pos = pointerPos(event);
      ctx.beginPath();
      ctx.moveTo(pos.x, pos.y);
    }

    function move(event) {
      if (!drawing) {
        return;
      }
      event.preventDefault();
      var pos = pointerPos(event);
      ctx.lineTo(pos.x, pos.y);
      ctx.stroke();
    }

    function end() {
      if (!drawing) {
        return;
      }
      drawing = false;
      input.value = canvas.toDataURL('image/png');
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function clear() {
      var rect = canvas.getBoundingClientRect();
      ctx.clearRect(0, 0, rect.width, rect.height);
      input.value = '';
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', move);
    window.addEventListener('mouseup', end);
    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', end);
    if (clearBtn) {
      clearBtn.addEventListener('click', clear);
    }

    resize();
    window.addEventListener('resize', resize);

    if (input.value && input.value.indexOf('data:image/') === 0) {
      var image = new Image();
      image.onload = function () {
        var rect = canvas.getBoundingClientRect();
        ctx.drawImage(image, 0, 0, rect.width, rect.height);
      };
      image.src = input.value;
    }
  }

  function init(scope) {
    var root = scope && scope.querySelectorAll ? scope : document;
    root.querySelectorAll('[data-signature-pad]').forEach(function (pad) {
      if (pad.getAttribute('data-signature-ready') === '1') {
        return;
      }
      pad.setAttribute('data-signature-ready', '1');
      setupPad(pad);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    init(document);
  });

  window.LmsSignaturePads = { init: init };
})();
