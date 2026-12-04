/*!
 * Polygon — prelaunch | animacja błyskawicy, fiszki i formularz zapisu (vanilla JS, bez zależności)
 *
 * Konfiguracja przez atrybuty na [data-pg-stage]:
 *   data-progress="73"       do ilu % napełnia się błyskawica przed pęknięciem (1–100)
 *   data-form-seconds="15"   jak długo formularz stoi w miejscu błyskawicy (5–60 s)
 *   data-loop="true"         "false" = po wybuchu formularz zostaje na stałe
 *   data-initial=""          "form" = start od otwartego formularza (np. błędy walidacji),
 *                            "sent" = start od potwierdzenia zapisu (po zwykłym POST bez JS)
 *
 * Cykl: ładowanie → pauza → pęknięcie → wybuch → formularz (odliczanie) → ponowne ładowanie.
 * Odliczanie stoi, gdy ktoś wypełnia formularz; animacja stoi, gdy otwarta jest fiszka.
 *
 * Formularz:
 *   data-demo="true"  nic nie wysyła, tylko pokazuje podziękowanie (podgląd statyczny),
 *   bez data-demo     wysyła POST przez fetch (Accept: application/json) na action formularza;
 *                     2xx = sukces, 422 = błędy walidacji przy polach; gdy fetch zawiedzie,
 *                     formularz wysyła się zwykłym POST-em.
 */
(function () {
  'use strict';

  var BOLT = 'M120 12 L36 196 L100 196 L76 328 L186 132 L122 132 L170 12 Z';
  var SVGNS = 'http://www.w3.org/2000/svg';

  var ease = function (k) { return k < .5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2; };
  var out = function (k) { return 1 - Math.pow(1 - k, 3); };
  var clamp = function (v, a, b) { return Math.max(a, Math.min(b, v)); };
  var $ = function (root, sel) { return root.querySelector(sel); };
  var $$ = function (root, sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); };

  function init() {
    var stage = document.querySelector('[data-pg-stage]');
    if (!stage) return;

    var P = clamp(parseFloat(stage.getAttribute('data-progress')) || 73, 1, 100);
    var WAIT = clamp(parseFloat(stage.getAttribute('data-form-seconds')) || 15, 5, 60);
    var loop = stage.getAttribute('data-loop') !== 'false';
    var initial = (stage.getAttribute('data-initial') || '').trim();
    var T = { fill: 4.2, hold: 1.4, crack: 1.1, burst: 1.3, wait: WAIT, reset: 0.7 };
    var M = { a1: T.fill };
    M.a2 = M.a1 + T.hold; M.a3 = M.a2 + T.crack; M.a4 = M.a3 + T.burst; M.a5 = M.a4 + T.wait; M.total = M.a5 + T.reset;

    var boltBox = $(stage, '[data-pg-boltbox]');
    var spin = $(stage, '[data-pg-spin]');
    var front = $(stage, '[data-pg-front]');
    var formwrap = $(stage, '[data-pg-formwrap]');
    var form = $(stage, '[data-pg-form]');
    var success = $(stage, '[data-pg-success]');
    var timerLabel = $(stage, '[data-pg-timer-label]');
    var timerFill = $(stage, '[data-pg-timer-fill]');

    // --- Bryła 3D: tylna ścianka + przezroczyste warstwy grzbietu ---
    var back = front.cloneNode(true);
    back.removeAttribute('data-pg-front');
    back.removeAttribute('role');
    back.removeAttribute('aria-label');
    back.setAttribute('aria-hidden', 'true');
    back.setAttribute('class', 'pg-face pg-face--back');
    back.style.transform = 'translateZ(-22px)';
    ['defs', '[data-pg-cracks]'].forEach(function (sel) { var el = back.querySelector(sel); if (el) el.parentNode.removeChild(el); });
    spin.insertBefore(back, front);
    for (var z = -21; z <= 21; z += 3) {
      var edge = Math.abs(z) >= 18;
      var slice = document.createElementNS(SVGNS, 'svg');
      slice.setAttribute('viewBox', '0 0 220 340');
      slice.setAttribute('aria-hidden', 'true');
      slice.setAttribute('class', 'pg-slice');
      slice.style.transform = 'translateZ(' + z + 'px)';
      slice.innerHTML =
        '<path d="' + BOLT + '" fill="#FFFFFF" fill-opacity=".03" stroke="#FFFFFF" stroke-opacity="' + (edge ? '.35' : '.14') +
        '" stroke-width="16" stroke-linejoin="round"></path>' +
        '<g clip-path="url(#pgBoltClip)"><rect data-pg-level-rect x="0" y="340" width="220" height="420" fill="#2dd4bf" fill-opacity=".2"></rect></g>';
      spin.insertBefore(slice, front);
    }

    var levels = $$(stage, '[data-pg-level]');
    var levelRects = $$(stage, '[data-pg-level-rect]');
    var cracks = $(front, '[data-pg-cracks]');
    var glow = $(stage, '[data-pg-glow]');
    var pctEl = document.querySelector('[data-pg-pct]');
    var statusEl = document.querySelector('[data-pg-status]');
    var steps = $$(document, '[data-pg-steps] li');
    var chips = $$(stage, '.pg-chip');
    var splash = $(stage, '[data-pg-splash]');
    var ring = $(stage, '[data-pg-ring]');

    // --- Krople rozprysku ---
    var drops = [];
    for (var i = 0; i < 26; i++) {
      var size = i % 3 === 0 ? 16 + (i % 4) * 3 : 6 + (i % 5) * 2;
      var el = document.createElement('span');
      el.className = 'pg-drop';
      el.style.width = size + 'px';
      el.style.height = Math.round(size * (1 + ((i * 17) % 7) / 10)) + 'px';
      el.style.margin = (-size / 2) + 'px 0 0 ' + (-size / 2) + 'px';
      splash.appendChild(el);
      drops.push({ el: el, ang: (i / 26) * Math.PI * 2 + Math.sin(i * 7.3) * 0.35, dist: 120 + ((i * 53) % 150), lift: 60 + ((i * 31) % 80) });
    }

    // --- Stan ---
    var state = { focus: false, sent: initial === 'sent', openChip: -1, hasErrors: initial === 'form' };
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var raf = null, t0 = 0, last = 0, t = 0;
    var lastPct = -1, lastStatus = '', lastBurst = null, lastFormShown = null;

    function engaged() {
      if (state.sent || !form) return false;
      if (state.focus || state.hasErrors) return true;
      var email = form.querySelector('input[name="email"]');
      if (email && email.value.trim() !== '') return true;
      return !!form.querySelector('input[name="apps[]"]:checked');
    }

    function setChip(i) {
      state.openChip = i;
      chips.forEach(function (c, n) {
        var open = n === i;
        c.classList.toggle('is-open', open);
        c.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    function showForm(on) {
      if (on === lastFormShown) return;
      lastFormShown = on;
      boltBox.hidden = on;
      formwrap.hidden = !on;
      if (on) {
        if (form) form.hidden = state.sent;
        if (success) success.hidden = !state.sent;
        setChip(-1);
      }
    }

    function render(t) {
      var phase, k = 0, p = 0, rotY = 0, shakeX = 0, scale = 1, op = 1, crack = 0, burstK = 0, wk = 0;
      if (t < M.a1) { phase = 'fill'; k = t / T.fill; p = out(k) * P; rotY = ease(k) * 360; }
      else if (t < M.a2) { phase = 'hold'; p = P; scale = 1 + Math.sin((t - M.a1) * 9) * 0.012; }
      else if (t < M.a3) { phase = 'crack'; k = (t - M.a2) / T.crack; p = P; crack = out(Math.min(1, k * 1.4)); shakeX = Math.sin(t * 70) * (2 + 5 * k); scale = 1 + 0.03 * k; }
      else if (t < M.a4) { phase = 'burst'; burstK = (t - M.a3) / T.burst; p = P; crack = 1; scale = 1.03 + 0.3 * out(Math.min(1, burstK * 3)); op = Math.max(0, 1 - burstK * 4); }
      else if (t < M.a5) { phase = 'wait'; wk = (t - M.a4) / T.wait; }
      else { phase = 'reset'; k = (t - M.a5) / T.reset; p = 0; scale = 0.92 + 0.08 * out(k); op = 0.45 + 0.55 * out(k); }

      showForm(phase === 'wait');

      // licznik, status, etapy
      var pct = Math.round(phase === 'wait' ? P : p);
      if (pct !== lastPct) {
        lastPct = pct;
        if (pctEl) pctEl.textContent = pct;
        steps.forEach(function (s) { s.classList.toggle('is-done', pct >= Number(s.getAttribute('data-at'))); });
      }
      var status = phase === 'hold' ? (P >= 100 ? 'Naładowane do pełna!' : 'Napięcie rośnie…')
        : { fill: 'Ładowanie premiery…', crack: 'Przeładowanie…', burst: 'Energia uwolniona!', wait: 'Energia uwolniona!', reset: 'Ładujemy od nowa…' }[phase];
      if (status !== lastStatus && statusEl) { lastStatus = status; statusEl.textContent = status; }

      if (phase === 'wait') {
        var left = Math.max(1, Math.ceil(T.wait * (1 - wk)));
        if (timerLabel) timerLabel.textContent = (!loop || reduce) ? 'Formularz zapisu'
          : (engaged() ? 'Wstrzymano — wypełniasz formularz' : 'Błyskawica naładuje się ponownie za ' + left + ' s');
        if (timerFill) timerFill.style.transform = 'scaleX(' + ((!loop || reduce) ? 1 : (1 - wk)).toFixed(3) + ')';
        return;
      }

      // bryła
      spin.style.transform = 'rotateY(' + rotY.toFixed(1) + 'deg) translateX(' + shakeX.toFixed(1) + 'px) scale(' + scale.toFixed(3) + ')';
      spin.style.opacity = op.toFixed(2);
      var y = (340 - 330 * p / 100).toFixed(1);
      levels.forEach(function (l) { l.setAttribute('transform', 'translate(0 ' + y + ')'); });
      levelRects.forEach(function (r) { r.setAttribute('y', y); });
      cracks.setAttribute('stroke-dashoffset', (260 * (1 - crack)).toFixed(1));
      cracks.setAttribute('opacity', crack > 0 ? '1' : '0');
      glow.style.opacity = Math.min(1, 0.25 + 0.6 * p / 100 + (phase === 'burst' ? 0.4 * (1 - burstK) : 0)).toFixed(2);

      // fiszki: pojawiają się z ładowaniem, znikają przy ponownym ładowaniu
      var f = phase === 'fill' ? p / P : (phase === 'reset' ? 0 : 1);
      chips.forEach(function (c, n) {
        var o = phase === 'reset' ? 1 - out(k) : clamp((f - (n + 1) / 10) * 9, 0, 1);
        c.style.opacity = o.toFixed(2);
        c.style.transform = 'translateY(' + ((1 - o) * 12).toFixed(1) + 'px) scale(' + (0.92 + 0.08 * o).toFixed(3) + ')';
        c.style.pointerEvents = o > 0.5 ? 'auto' : 'none';
        c.tabIndex = o > 0.5 ? 0 : -1;
        if (o <= 0.5 && state.openChip === n) setChip(-1);
      });

      // rozprysk
      var bursting = phase === 'burst';
      if (bursting !== lastBurst) { lastBurst = bursting; splash.style.display = bursting ? '' : 'none'; }
      if (bursting) {
        var bk = out(burstK);
        ring.style.transform = 'scale(' + (0.3 + 2.4 * bk).toFixed(2) + ')';
        ring.style.opacity = Math.max(0, 0.8 - burstK).toFixed(2);
        drops.forEach(function (d) {
          var r = d.dist * bk;
          d.el.style.transform = 'translate(' + (Math.cos(d.ang) * r).toFixed(1) + 'px,' + (Math.sin(d.ang) * r - d.lift * bk + 260 * burstK * burstK).toFixed(1) +
            'px) rotate(' + (d.ang * 180 / Math.PI + 90).toFixed(0) + 'deg) scale(' + (1 - 0.45 * burstK).toFixed(2) + ')';
          d.el.style.opacity = Math.max(0, 1 - Math.pow(burstK, 1.6)).toFixed(2);
        });
      }
    }

    function tick(now) {
      var dt = now - last; last = now;
      t = (now - t0) / 1000;
      var inWait = t >= M.a4 && t < M.a5;
      var freeze = (inWait && (engaged() || !loop)) || (!inWait && state.openChip >= 0);
      if (freeze) { t0 += dt; t = (now - t0) / 1000; }
      if (t >= M.total) { t0 = now; t = 0; }
      render(t);
      raf = requestAnimationFrame(tick);
    }

    function start(at) {
      if (raf) cancelAnimationFrame(raf);
      raf = null;
      if (reduce) { render(M.a4 + 0.01); return; }   // ograniczony ruch: od razu formularz, bez animacji
      var now = performance.now();
      t0 = now - (at || 0) * 1000; last = now;
      raf = requestAnimationFrame(tick);
    }

    // --- Zdarzenia ---
    chips.forEach(function (c, n) {
      c.addEventListener('click', function () { setChip(state.openChip === n ? -1 : n); });
    });
    $$(document, '[data-pg-open]').forEach(function (b) {
      b.addEventListener('click', function () {
        setChip(-1); start(M.a4);
        var email = form && form.querySelector('input[name="email"]');
        setTimeout(function () { if (email && !state.sent) email.focus({ preventScroll: false }); }, 60);
      });
    });
    $$(document, '[data-pg-replay]').forEach(function (b) { b.addEventListener('click', function () { setChip(-1); start(0); }); });
    $$(stage, '[data-pg-close]').forEach(function (b) {
      b.addEventListener('click', function () { state.focus = false; state.hasErrors = false; start(M.a5); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && state.openChip >= 0) setChip(-1);
    });
    document.addEventListener('visibilitychange', function () {
      if (reduce) return;
      if (document.hidden) { if (raf) cancelAnimationFrame(raf); raf = null; }
      else if (!raf) { var now = performance.now(); t0 = now - t * 1000; last = now; raf = requestAnimationFrame(tick); }
    });

    if (form) {
      form.addEventListener('focusin', function () { state.focus = true; });
      form.addEventListener('focusout', function () { state.focus = false; });
      form.addEventListener('submit', function (e) { onSubmit(e); });
    }

    function clearErrors() {
      $$(form, '[data-pg-error]').forEach(function (el) { el.parentNode.removeChild(el); });
      $$(form, '.pg-field.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
      var ge = $(form, '[data-pg-form-error]'); if (ge) { ge.hidden = true; ge.textContent = ''; }
      var email = form.querySelector('input[name="email"]');
      if (email) { email.removeAttribute('aria-invalid'); email.removeAttribute('aria-describedby'); }
    }

    function showErrors(errors) {
      state.hasErrors = true;
      var emailMsg = errors.email && errors.email[0];
      if (emailMsg) {
        var field = $(form, '[data-pg-field="email"]');
        var input = form.querySelector('input[name="email"]');
        field.classList.add('is-invalid');
        var p = document.createElement('p');
        p.className = 'pg-error'; p.id = 'pg-email-error'; p.setAttribute('data-pg-error', 'email'); p.textContent = emailMsg;
        field.parentNode.appendChild(p);
        input.setAttribute('aria-invalid', 'true'); input.setAttribute('aria-describedby', 'pg-email-error');
        input.focus();
      }
      var appsMsg = null;
      Object.keys(errors).forEach(function (k) { if (k.indexOf('apps') === 0 && !appsMsg) appsMsg = errors[k][0]; });
      if (appsMsg) {
        var ap = document.createElement('p');
        ap.className = 'pg-error'; ap.setAttribute('data-pg-error', 'apps'); ap.textContent = appsMsg;
        $(form, '.pg-apps').parentNode.appendChild(ap);
      }
    }

    function done() {
      state.sent = true; state.focus = false; state.hasErrors = false;
      form.hidden = true;
      if (success) { success.hidden = false; success.setAttribute('tabindex', '-1'); success.focus(); }
    }

    function onSubmit(e) {
      e.preventDefault();
      clearErrors();
      var email = form.querySelector('input[name="email"]');
      if (!email.value.trim() || !email.checkValidity()) {
        showErrors({ email: ['Podaj poprawny adres e-mail.'] });
        return;
      }
      if (form.getAttribute('data-demo') === 'true') { done(); return; }

      var btn = form.querySelector('button[type="submit"]');
      btn.disabled = true;
      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      }).then(function (res) {
        btn.disabled = false;
        if (res.ok) { done(); return; }
        if (res.status === 422) return res.json().then(function (j) { showErrors(j.errors || {}); });
        if (res.status === 429) { generalError('Za dużo prób. Spróbuj ponownie za chwilę.'); return; }
        generalError('Nie udało się zapisać. Spróbuj ponownie.');
      }).catch(function () {
        btn.disabled = false;
        form.submit(); // awaryjnie zwykły POST
      });
    }

    function generalError(msg) {
      var ge = $(form, '[data-pg-form-error]');
      if (ge) { ge.textContent = msg; ge.hidden = false; }
      state.hasErrors = true;
    }

    // --- Start ---
    if (initial === 'form' || initial === 'sent') start(M.a4); else start(0);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
