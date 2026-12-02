/* Holiday Sale 2026: $140 -> $99 until 31 Dec 2026 23:59:59 UTC.
   The bar and every .promo-only element are plain HTML; this script runs the countdowns,
   handles the dismiss button, and hides all sale elements once the sale has ended. */
(function () {
  var END = Date.UTC(2026, 11, 31, 23, 59, 59);
  var root = document.documentElement;

  function ended() { return Date.now() > END; }

  function hideAll() {
    root.classList.add('promo-ended');
  }

  if (ended()) { hideAll(); return; }

  try {
    if (sessionStorage.getItem('gs_promo_closed') === '1') root.classList.add('promo-bar-closed');
  } catch (e) {}

  var closeBtn = document.querySelector('.promo-bar__close');
  if (closeBtn) closeBtn.addEventListener('click', function () {
    root.classList.add('promo-bar-closed');
    try { sessionStorage.setItem('gs_promo_closed', '1'); } catch (e) {}
  });

  var nodes = document.querySelectorAll('[data-promo-countdown]');
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function tick() {
    var ms = END - Date.now();
    if (ms <= 0) { hideAll(); clearInterval(timer); return; }
    var s = Math.floor(ms / 1000);
    var d = Math.floor(s / 86400); s -= d * 86400;
    var h = Math.floor(s / 3600); s -= h * 3600;
    var m = Math.floor(s / 60); s -= m * 60;
    for (var i = 0; i < nodes.length; i++) {
      var short = nodes[i].getAttribute('data-promo-countdown') === 'short';
      nodes[i].textContent = short ? d + 'd ' + pad(h) + 'h ' + pad(m) + 'm'
                                   : d + 'd ' + pad(h) + 'h ' + pad(m) + 'm ' + pad(s) + 's';
    }
  }
  tick();
  var timer = setInterval(tick, 1000);
})();
