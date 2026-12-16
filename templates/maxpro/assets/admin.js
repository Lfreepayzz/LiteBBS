(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState !== 'loading') fn();
    else document.addEventListener('DOMContentLoaded', fn);
  }

  ready(function () {
    document.querySelectorAll('.cmx-admin form').forEach(function (form) {
      if (!form.hasAttribute('data-confirm')) return;
      form.addEventListener('submit', function (event) {
        if (!window.confirm(form.getAttribute('data-confirm') || '确定执行此操作？')) {
          event.preventDefault();
        }
      });
    });

    document.querySelectorAll('.cmx-admin form[method="post"]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (event.defaultPrevented) return;
        var submitter = event.submitter || null;
        if (submitter && submitter.name && !submitter.disabled) {
          var field = document.createElement('input');
          field.type = 'hidden';
          field.name = submitter.name;
          field.value = submitter.value;
          form.appendChild(field);
        }
        form.querySelectorAll('button[type="submit"]').forEach(function (button) {
          button.disabled = true;
          button.textContent = '处理中…';
        });
      });
    });
  });
})();
