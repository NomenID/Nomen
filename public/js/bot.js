(function () {
  'use strict';

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var area = document.createElement('textarea');
      area.value = text;
      area.setAttribute('readonly', '');
      area.style.position = 'fixed';
      area.style.opacity = '0';
      document.body.appendChild(area);
      area.select();
      try {
        document.execCommand('copy') ? resolve() : reject(new Error('copy failed'));
      } catch (err) {
        reject(err);
      } finally {
        document.body.removeChild(area);
      }
    });
  }

  document.querySelectorAll('[data-copy-target]').forEach(function (button) {
    button.addEventListener('click', function () {
      var target = document.getElementById(button.getAttribute('data-copy-target'));
      if (!target) return;
      var original = button.textContent;
      copyText(target.textContent || '').then(function () {
        button.textContent = 'Copied';
        setTimeout(function () { button.textContent = original; }, 1500);
      }).catch(function () {
        button.textContent = 'Select and copy';
      });
    });
  });

  var select = document.querySelector('[data-bot-audience]');
  var panels = document.querySelectorAll('[data-bot-panel]');

  function syncPanels() {
    if (!select) return;
    panels.forEach(function (panel) {
      var active = panel.getAttribute('data-bot-panel') === select.value;
      panel.hidden = !active;
      panel.querySelectorAll('input').forEach(function (input) {
        input.disabled = !active;
      });
    });
  }

  if (select) {
    select.addEventListener('change', syncPanels);
    syncPanels();
  }

  document.querySelectorAll('[data-confirm-label]').forEach(function (button) {
    button.addEventListener('click', function (event) {
      if (button.dataset.confirmed === '1') return;
      event.preventDefault();
      button.dataset.confirmed = '1';
      button.textContent = button.getAttribute('data-confirm-label') || 'Click again';
      setTimeout(function () {
        button.dataset.confirmed = '';
        button.textContent = button.getAttribute('data-original-label') || button.textContent;
      }, 4000);
    });
    button.setAttribute('data-original-label', button.textContent || '');
  });
})();
