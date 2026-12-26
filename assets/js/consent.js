// Cookie question for Google Analytics. Loaded only for visitors who have to be asked, who have
// answered before, or who are on the privacy page; see includes/class-analytics.php for the rule.
(function () {
  var c = window.stConsent;
  if (!c) return;

  function dropCookies() {
    var host = location.hostname.split('.');
    document.cookie.split(';').forEach(function (pair) {
      var name = pair.split('=')[0].trim();
      if (name.indexOf('_ga') !== 0) return;
      var gone = name + '=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';
      document.cookie = gone;
      for (var i = 0; i < host.length - 1; i++) document.cookie = gone + ';domain=.' + host.slice(i).join('.');
    });
  }

  function answer(yes) {
    try {
      localStorage.setItem(c.key, yes ? 'yes' : 'no');
    } catch (e) {
      /* private mode: the question comes back on the next page */
    }
    c.choice = yes ? 'yes' : 'no';
    window['ga-disable-' + c.id] = !yes;
    if (yes) c.load();
    else {
      window.gtag('consent', 'update', { analytics_storage: 'denied' });
      dropCookies();
    }
    showLink();
    close();
  }

  var box = null;
  var opener = null;
  function close() {
    if (!box) return;
    box.remove();
    box = null;
    document.documentElement.style.scrollPaddingBottom = '';
    if (opener) opener.focus();
    opener = null;
  }

  function open(from) {
    opener = from || null;
    if (!box) {
      var css = document.createElement('style');
      css.textContent =
        '.st-consent{position:fixed;z-index:60;left:0;right:0;bottom:0;padding:.75rem 1rem;background:var(--c-surface,#fff);color:var(--c-ink,#222);border-top:3px solid var(--c-wood,#9a6534);box-shadow:0 -2px 12px rgba(0,0,0,.2)}' +
        '.st-consent__in{max-width:1160px;margin:0 auto;display:flex;flex-wrap:wrap;gap:.75rem 1rem;align-items:center;justify-content:space-between}' +
        '.st-consent p{margin:0;flex:1 1 20rem;font-size:.95rem}.st-consent div div{display:flex;gap:.75rem}' +
        '.st-consent button{min-height:44px;min-width:7rem;padding:.5rem 1rem;font:inherit;font-weight:700;cursor:pointer;color:var(--c-ink,#222);background:var(--c-alt,#eee);border:2px solid var(--c-wood,#9a6534);border-radius:8px}';
      box = document.createElement('section');
      box.className = 'st-consent';
      box.setAttribute('aria-label', 'Cookie choice');
      box.innerHTML = '<div class="st-consent__in"><p></p><div><button type="button" data-yes>Accept</button><button type="button" data-no>Reject</button></div></div>';
      var p = box.querySelector('p');
      p.textContent = 'May we use Google Analytics cookies to count visits and see which tools help? Every tool works either way. ';
      var a = document.createElement('a');
      a.href = c.privacy;
      a.textContent = 'Privacy policy';
      p.appendChild(a);
      box.querySelector('[data-yes]').addEventListener('click', function () { answer(true); });
      box.querySelector('[data-no]').addEventListener('click', function () { answer(false); });
      box.appendChild(css);
      document.body.insertBefore(box, document.body.firstChild);
      // Focus never ends up behind the bar.
      document.documentElement.style.scrollPaddingBottom = box.offsetHeight + 'px';
    }
    if (opener) box.querySelector('button').focus();
  }

  function showLink() {
    document.querySelectorAll('[data-consent-link]').forEach(function (el) { el.hidden = false; });
  }

  function start() {
    showLink();
    document.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('[data-consent-open]');
      if (!a) return;
      e.preventDefault();
      open(a);
    });
    if (c.ask && !c.choice) open();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
