/**
 * js/app.js
 * Page behaviour for uShop:
 *   - add to cart without a page reload, then bump the cart badge
 *   - auto-submit sort menus and cart quantity fields
 *   - quantity stepper on the product page
 *   - checkout: show address fields for delivery and update the total
 *   - hero name letter reveal, compact chat button
 *   - confirm before destructive admin actions
 */
(function () {
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ----- Toast message ------------------------------------------------------
  var toast = document.querySelector('[data-flash]');
  var toastTimer;
  if (toast) { toastTimer = setTimeout(function () { toast.classList.remove('show'); }, 3200); }
  else {
    toast = document.createElement('div');
    toast.className = 'toast-u is-ok';
    toast.setAttribute('role', 'status');
    document.body.appendChild(toast);
  }
  function showToast(text) {
    toast.textContent = text;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('show'); }, 2600);
  }

  // ----- Add to cart (fetch) ------------------------------------------------
  document.querySelectorAll('form[data-add-to-cart]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('button[type="submit"]');
      btn.disabled = true;
      var data = new FormData(form);
      data.append('ajax', '1');
      fetch(form.getAttribute('action'), { // getAttribute: an input named "action" shadows form.action
        method: 'POST', body: data, headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          document.querySelectorAll('[data-cart-count]').forEach(function (el) {
            el.textContent = data.count;
            el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump');
          });
          showToast(data.message);
          var old = btn.textContent;
          btn.textContent = 'Added';
          setTimeout(function () { btn.textContent = old; btn.disabled = false; }, 1200);
        })
        .catch(function () { form.submit(); });
    });
  });

  // ----- Auto-submit controls ----------------------------------------------
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  // ----- Quantity stepper --------------------------------------------------
  document.querySelectorAll('[data-qty]').forEach(function (box) {
    var input = box.querySelector('input');
    box.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () {
        var v = (parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10);
        var max = parseInt(input.max, 10) || 99;
        input.value = Math.min(max, Math.max(1, v));
      });
    });
  });

  // ----- Checkout delivery toggle and live total ---------------------------
  var co = document.querySelector('[data-checkout]');
  if (co) {
    var fields = co.querySelector('[data-delivery-fields]');
    var subtotal = parseFloat(co.dataset.subtotal), fee = parseFloat(co.dataset.fee), free = parseFloat(co.dataset.free);
    var feeOut = document.querySelector('[data-fee-out]'), totalOut = document.querySelector('[data-total-out]');
    var fmt = function (n) { return '$' + n.toFixed(2); };
    co.querySelectorAll('input[name="method"]').forEach(function (r) {
      r.addEventListener('change', function () {
        var delivery = co.querySelector('input[name="method"]:checked').value === 'delivery';
        fields.hidden = !delivery;
        var f = delivery && subtotal < free ? fee : 0;
        feeOut.textContent = f ? fmt(f) : 'Free';
        totalOut.textContent = fmt(subtotal + f);
      });
    });
  }

  // ----- Confirm destructive actions ---------------------------------------
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.dataset.confirm)) e.preventDefault();
    });
  });

  // ----- Hero name: split into letters for the one-time rise on load --------
  document.querySelectorAll('[data-split]').forEach(function (el) {
    var text = el.textContent; el.textContent = '';
    text.split('').forEach(function (ch, i) {
      var s = document.createElement('span'); s.textContent = ch;
      s.style.transitionDelay = (i * 55) + 'ms';
      el.appendChild(s);
    });
  });

  // ----- Chat button shrinks to an icon after the first scroll ---------------
  var chat = document.querySelector('[data-chat]');
  if (chat) {
    window.addEventListener('scroll', function () { chat.classList.toggle('is-compact', window.scrollY > 200); }, { passive: true });
  }

  // ----- Sticky offsets follow the real header height -----------------------
  var header = document.querySelector('.site-header');
  var setHH = function () { document.documentElement.style.setProperty('--hh', header.offsetHeight + 'px'); };
  if (header) { setHH(); window.addEventListener('resize', setHH); }

  // ----- One page-load reveal for the hero ----------------------------------
  requestAnimationFrame(function () { document.documentElement.classList.add('is-loaded'); });
})();
