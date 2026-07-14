(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-copy]').forEach(function (button) {
      button.addEventListener('click', function () {
        navigator.clipboard.writeText(button.dataset.copy).then(function () {
          const original = button.textContent;
          button.textContent = (window.lusiPermuteAdmin || {}).copied || 'Copiato';
          setTimeout(function () { button.textContent = original; }, 1500);
        });
      });
    });
    const tabs = Array.from(document.querySelectorAll('[data-admin-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-admin-panel]'));
    function activate(name) {
      tabs.forEach(function (tab) {
        const active = tab.dataset.adminTab === name;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      panels.forEach(function (panel) { panel.hidden = panel.dataset.adminPanel !== name; });
      if (history.replaceState) history.replaceState(null, '', '#' + name);
    }
    tabs.forEach(function (tab) { tab.addEventListener('click', function () { activate(tab.dataset.adminTab); }); });
    if (tabs.length) {
      const requested = location.hash.slice(1);
      activate(tabs.some(function (tab) { return tab.dataset.adminTab === requested; }) ? requested : 'summary');
    }
    document.querySelectorAll('[data-confirm]').forEach(function (element) {
      element.addEventListener('click', function (event) {
        if (!window.confirm(element.dataset.confirm || (window.lusiPermuteAdmin || {}).confirmDelete)) event.preventDefault();
      });
    });
    document.querySelectorAll('[data-select-all]').forEach(function (toggle) {
      toggle.addEventListener('change', function () {
        const form = toggle.closest('form');
        if (form) form.querySelectorAll('input[name="request_ids[]"]').forEach(function (box) { box.checked = toggle.checked; });
      });
    });
    const evaluation = document.querySelector('.lusi-perm-side-form');
    if (evaluation) {
      const recalculate = function () {
        const value = function (name) { const field = evaluation.querySelector('[name="evaluation[' + name + ']"]'); return field ? Number(field.value || 0) : 0; };
        const result = value('resale_value') - value('trade_in_value') - value('repair_costs') - value('mechanical_costs') - value('bodywork_costs') - value('tyre_costs');
        const target = document.querySelector('[data-admin-panel="evaluation"] .lusi-perm-read-field:nth-last-of-type(2) strong');
        if (target) target.textContent = new Intl.NumberFormat('it-IT', { style:'currency', currency:'EUR' }).format(result);
      };
      evaluation.addEventListener('input', recalculate);
    }
  });
})();
