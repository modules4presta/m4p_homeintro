/**
 * m4p_homeintro
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */
(function () {
  'use strict';

  function countdown(el) {
    var deadline = Number(el.getAttribute('data-m4p-deadline'));
    var formatHours = el.getAttribute('data-format-hours');
    var formatMinutes = el.getAttribute('data-format-minutes');
    function render() {
      var minutes = Math.max(0, Math.ceil((deadline - Date.now()) / 60000));
      var hours = Math.floor(minutes / 60);
      var format = hours ? formatHours : formatMinutes;
      el.textContent = format.replace('{h}', String(hours)).replace('{m}', String(minutes % 60));
    }
    render();
    window.setInterval(render, 30000);
  }

  function board(root) {
    var status = root.querySelector('[data-m4p-reorder-status]');
    var addButton = root.querySelector('[data-m4p-reorder-add]');
    var lines = Array.prototype.slice.call(root.querySelectorAll('[data-m4p-line]'));

    // A line shown as a product card takes the quantity typed in the card.
    function quantity(line) {
      var selector = '.js-product-miniature[data-id-product="' + line.getAttribute('data-id-product') + '"]';
      var card = root.querySelector(selector + '[data-id-product-attribute="' + line.getAttribute('data-id-product-attribute') + '"]')
        || root.querySelector(selector);
      var input = card ? card.querySelector('input[name="qty"]') : null;
      var value = parseInt(input ? input.value : line.getAttribute('data-qty'), 10);
      return isNaN(value) ? 0 : Math.max(0, value);
    }

    function add(line) {
      var body = new URLSearchParams();
      body.append('token', root.getAttribute('data-token'));
      body.append('id_product', line.getAttribute('data-id-product'));
      body.append('id_product_attribute', line.getAttribute('data-id-product-attribute'));
      body.append('qty', String(quantity(line)));
      body.append('add', '1');
      body.append('action', 'update');
      body.append('ajax', '1');
      return fetch(root.getAttribute('data-cart-url'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString(),
      })
        .then(function (response) {
          return response.json();
        })
        .then(function (data) {
          return { line: line, data: data, ok: !data.hasError };
        })
        .catch(function () {
          return { line: line, data: null, ok: false };
        });
    }

    // type: success, warning, danger or info; the theme's m4p-msg component styles it when present.
    function show(type, lines, withCartLink) {
      var body = status.querySelector('[data-m4p-reorder-status-body]');
      body.textContent = '';
      lines.forEach(function (line, index) {
        var p = document.createElement('p');
        p.className = lines.length > 1 && index === 0 ? 'm4p-msg__title' : 'm4p-msg__text';
        p.textContent = line;
        body.appendChild(p);
      });
      if (withCartLink) {
        var cartUrl = root.getAttribute('data-cart-url');
        var link = document.createElement('a');
        link.className = 'm4p-msg__action';
        link.href = cartUrl + (cartUrl.indexOf('?') === -1 ? '?' : '&') + 'action=show';
        link.textContent = root.getAttribute('data-msg-cart');
        body.appendChild(link);
      }
      ['success', 'warning', 'danger', 'info'].forEach(function (name) {
        status.classList.toggle('m4p-msg--' + name, name === type);
      });
      status.classList.add('m4p-msg');
      status.setAttribute('role', type === 'danger' ? 'alert' : 'status');
      status.hidden = false;
    }

    function say(addedCount, failed) {
      var lines = [];
      if (addedCount) {
        lines.push(root.getAttribute('data-msg-added'));
      }
      if (failed.length) {
        lines.push(root.getAttribute('data-msg-failed') + ' ' + failed.join(', ') + '.');
      }
      var type = !failed.length ? 'success' : (addedCount ? 'warning' : 'danger');
      show(type, lines, addedCount > 0);
    }

    if (!addButton) {
      return;
    }
    addButton.addEventListener('click', function () {
      var todo = lines.filter(function (line) {
        return quantity(line) > 0;
      });
      if (!todo.length) {
        return;
      }
      addButton.disabled = true;
      show('info', [root.getAttribute('data-msg-working')], false);

      // One at a time: parallel requests race on the same cart row.
      var results = [];
      todo.reduce(function (chain, line) {
        return chain.then(function () {
          return add(line).then(function (result) {
            results.push(result);
          });
        });
      }, Promise.resolve()).then(function () {
        var failed = results.filter(function (r) {
          return !r.ok;
        }).map(function (r) {
          return r.line.getAttribute('data-name');
        });
        var last = results.filter(function (r) {
          return r.ok;
        }).pop();
        if (last && window.prestashop && typeof window.prestashop.emit === 'function') {
          window.prestashop.emit('updateCart', { reason: { idProduct: null, linkAction: 'm4p-reorder' }, resp: last.data });
        }
        say(results.length - failed.length, failed);
        addButton.disabled = false;
      });
    });
  }

  function init() {
    document.querySelectorAll('.m4p-intro [data-m4p-deadline]').forEach(countdown);
    document.querySelectorAll('[data-m4p-reorder]').forEach(board);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
