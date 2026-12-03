/* EHome Improvement Center — storefront interactions */

// Quantity selectors (+ / − buttons)
document.addEventListener('click', function (e) {
  var btn = e.target.closest('.qty-selector button');
  if (!btn) return;
  var wrap = btn.closest('.qty-selector');
  var input = wrap ? wrap.querySelector('input') : null;
  if (!input) return;
  var val = parseInt(input.value, 10) || 1;
  if (btn.textContent.trim() === '+') val++;
  else val = Math.max(1, val - 1);
  input.value = val;
  input.dispatchEvent(new Event('change', { bubbles: true }));
});

// Product detail image gallery thumbnails
document.querySelectorAll('.pdp-thumbs img').forEach(function (thumb) {
  thumb.addEventListener('click', function () {
    var main = document.querySelector('.pdp-gallery img.main');
    if (main && main.src !== thumb.src) {
      main.src = thumb.src;
    }
    thumb.parentElement.querySelectorAll('img').forEach(function (t) { t.classList.remove('active'); });
    thumb.classList.add('active');
  });
});

// Auto-hide flash messages after 6 seconds
document.querySelectorAll('.alert').forEach(function (alert) {
  setTimeout(function () {
    alert.style.transition = 'opacity 0.6s';
    alert.style.opacity = '0';
    setTimeout(function () { alert.remove(); }, 700);
  }, 6000);
});

// Confirmations
document.querySelectorAll('[data-confirm]').forEach(function (el) {
  el.addEventListener('click', function (e) {
    if (!window.confirm(el.getAttribute('data-confirm'))) {
      e.preventDefault();
      e.stopPropagation();
    }
  });
});
