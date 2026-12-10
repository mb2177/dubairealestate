/* Forms, popup, menu, analytics and consent. Identical on every site. */
(function () {
  'use strict';
  var A = window.SITE_ANALYTICS || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var store = {
    get: function (k) { try { return window.localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { window.localStorage.setItem(k, v); } catch (e) {} },
    del: function (k) { try { window.localStorage.removeItem(k); } catch (e) {} }
  };
  var session = {
    get: function (k) { try { return window.sessionStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { window.sessionStorage.setItem(k, v); } catch (e) {} },
    del: function (k) { try { window.sessionStorage.removeItem(k); } catch (e) {} }
  };
  document.documentElement.classList.add('js');

  /* ---------- Where did the visitor come from (saved with every lead) ---------- */
  var KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'ttclid'];
  var params = new URLSearchParams(window.location.search);
  var fresh = {};
  KEYS.forEach(function (k) { if (params.get(k)) fresh[k] = params.get(k).slice(0, 200); });
  var saved = null;
  try { saved = JSON.parse(store.get('attribution') || 'null'); } catch (e) {}
  if (!saved || Object.keys(fresh).length) {
    fresh.landing = window.location.pathname;
    fresh.referrer = document.referrer.slice(0, 200);
    fresh.first_seen = new Date().toISOString();
    saved = fresh;
    store.set('attribution', JSON.stringify(saved));
  }

  /* ---------- Analytics: loads only when an ID is filled in site.json ---------- */
  var hasTags = !!(A.gtm || A.ga4 || A.ads || A.pixel);
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  function script(src) { var s = document.createElement('script'); s.async = true; s.src = src; document.head.appendChild(s); }
  function consentState(v) { return { ad_storage: v, analytics_storage: v, ad_user_data: v, ad_personalization: v }; }
  var pixelLoaded = false;
  function loadPixel() {
    if (!A.pixel || pixelLoaded) return;
    pixelLoaded = true;
    var n = window.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
    if (!window._fbq) window._fbq = n;
    n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
    script('https://connect.facebook.net/en_US/fbevents.js');
    window.fbq('init', A.pixel);
    window.fbq('track', 'PageView');
  }
  var consent = store.get('consent');
  if (hasTags) {
    var needAsk = A.consentBanner && consent !== 'granted';
    gtag('consent', 'default', consentState(needAsk ? 'denied' : 'granted'));
    if (A.gtm) {
      window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
      script('https://www.googletagmanager.com/gtm.js?id=' + A.gtm);
    } else if (A.ga4 || A.ads) {
      script('https://www.googletagmanager.com/gtag/js?id=' + (A.ga4 || A.ads));
      gtag('js', new Date());
      if (A.ga4) gtag('config', A.ga4);
      if (A.ads) gtag('config', A.ads);
    }
    if (!needAsk) loadPixel();
    if (needAsk && !consent) banner();
  }
  function banner() {
    if ($('.cookie')) return;
    var box = document.createElement('div');
    box.className = 'cookie';
    box.innerHTML = 'We use cookies to measure visits and advertising. <a href="/privacy">Details</a>' +
      '<div><button type="button" class="btn btn-line" data-c="denied">Decline</button><button type="button" class="btn btn-solid" data-c="granted">Accept</button></div>';
    box.addEventListener('click', function (ev) {
      var v = ev.target.getAttribute('data-c');
      if (!v) return;
      store.set('consent', v);
      gtag('consent', 'update', consentState(v));
      if (v === 'granted') loadPixel();
      box.remove();
    });
    document.body.appendChild(box);
  }
  $$('[data-consent-reset]').forEach(function (b) {
    if (!hasTags || !A.consentBanner) { b.hidden = true; return; }
    b.addEventListener('click', function () { store.del('consent'); banner(); });
  });
  function track(name, data) {
    data = data || {};
    if (!hasTags) return;
    if (A.gtm) window.dataLayer.push(Object.assign({ event: name }, data));
    else if (A.ga4 || A.ads) gtag('event', name, data);
  }

  /* ---------- Thank-you page: count the conversion once ---------- */
  if (document.body.hasAttribute('data-thanks')) {
    var lead = session.get('lead');
    if (lead) {
      session.del('lead');
      var info = {};
      try { info = JSON.parse(lead); } catch (e) {}
      track('generate_lead', info);
      if (!A.gtm && A.ads && A.adsLabel) gtag('event', 'conversion', { send_to: A.ads + '/' + A.adsLabel });
      if (window.fbq) window.fbq('track', 'Lead');
    }
    return;
  }

  /* ---------- Menu ---------- */
  var menu = $('.menu-btn'), nav = $('#nav');
  if (menu && nav) {
    menu.addEventListener('click', function () {
      menu.setAttribute('aria-expanded', String(nav.classList.toggle('open')));
    });
    nav.addEventListener('click', function () { nav.classList.remove('open'); menu.setAttribute('aria-expanded', 'false'); });
  }

  /* ---------- Popup form ---------- */
  var modal = $('#modal');
  var titles = { 'Prices': 'Get the price list', 'Floor plan': 'Get the floor plan', 'Floor plans': 'Get floor plans', 'Brochure': 'Request the brochure',
    'Payment plan': 'Get the payment plan', 'Location': 'Get the exact location', 'Question': 'Ask your question' };
  $$('[data-open-form]').forEach(function (b) {
    b.addEventListener('click', function () {
      var interest = b.getAttribute('data-open-form');
      var form = $('#form-modal');
      form.elements.interest.value = interest;
      form.elements.location.value = b.getAttribute('data-location') || 'popup';
      var home = b.getAttribute('data-home');
      if (home && form.elements.unit) form.elements.unit.value = home;
      if (interest === 'Question') $('.form-more', form).open = true;
      $('.form-title', form).textContent = titles[interest] || 'Register your interest';
      track('form_open', { interest: interest, form_location: b.getAttribute('data-location') });
      if (box && box.open) box.close();
      if (modal.showModal) modal.showModal(); else $('#register').scrollIntoView();
    });
  });
  if (modal) {
    $('.modal-close', modal).addEventListener('click', function () { modal.close(); });
    modal.addEventListener('click', function (ev) { if (ev.target === modal) modal.close(); });
  }

  /* ---------- Gallery: tap to enlarge, arrows or swipe to move ---------- */
  var box = $('#lightbox'), shots = $$('.shot'), at = 0;
  function show(i) {
    at = (i + shots.length) % shots.length;
    var img = $('img', box);
    img.src = shots[at].getAttribute('data-full');
    img.alt = $('img', shots[at]).alt;
    $('figcaption', box).textContent = [shots[at].getAttribute('data-caption'), (at + 1) + ' / ' + shots.length].filter(Boolean).join(' · ');
  }
  if (box && box.showModal) {
    shots.forEach(function (s, i) {
      s.addEventListener('click', function () { show(i); box.showModal(); track('gallery_open', { picture: i + 1 }); });
    });
    $('.lb-close', box).addEventListener('click', function () { box.close(); });
    $$('[data-step]', box).forEach(function (b) { b.addEventListener('click', function () { show(at + Number(b.getAttribute('data-step'))); }); });
    box.addEventListener('keydown', function (ev) { if (ev.key === 'ArrowRight') show(at + 1); if (ev.key === 'ArrowLeft') show(at - 1); });
    var x0 = null;
    box.addEventListener('touchstart', function (ev) { x0 = ev.touches.length === 1 ? ev.touches[0].clientX : null; }, { passive: true });
    box.addEventListener('touchend', function (ev) {
      if (x0 === null) return;
      var dx = ev.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 45) show(at + (dx < 0 ? 1 : -1));
      x0 = null;
    }, { passive: true });
  }

  /* ---------- Sending a lead ---------- */
  var started = Math.floor(Date.now() / 1000);
  $$('.lead-form').forEach(function (form) {
    var status = $('.form-status', form);
    var touched = false;
    form.elements.started.value = started;
    form.addEventListener('input', function () {
      if (!touched) { touched = true; track('form_start', { form_location: form.getAttribute('data-location') }); }
    });
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var name = form.elements.name, phone = form.elements.phone, email = form.elements.email;
      var digits = phone.value.replace(/\D/g, '');
      var bad = [];
      [name, phone, email].forEach(function (f) { f.removeAttribute('aria-invalid'); });
      if (name.value.trim().length < 2) bad.push([name, 'Please enter your name.']);
      if (digits.length < 6 || digits.length > 15) bad.push([phone, 'Please enter your mobile number.']);
      if (email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) bad.push([email, 'Please check the email address.']);
      if (bad.length) {
        bad.forEach(function (x) { x[0].setAttribute('aria-invalid', 'true'); });
        status.textContent = bad[0][1];
        bad[0][0].focus();
        return;
      }
      var data = {};
      new FormData(form).forEach(function (v, k) { data[k] = v; });
      var number = phone.value.trim();
      if (number.charAt(0) !== '+' && number.indexOf('00') !== 0 && data.code) number = data.code + ' ' + number.replace(/^0+/, '');
      data.phone = number;
      delete data.code;
      data.attribution = saved;
      data.page = window.location.href.slice(0, 300);
      var btn = $('button[type="submit"]', form);
      btn.disabled = true;
      status.textContent = '';
      fetch('/lead.php', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(data) })
        .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || !j.ok) throw new Error(j.error || 'send'); }); })
        .then(function () {
          session.set('lead', JSON.stringify({ interest: data.interest || 'Register', home_type: data.unit || '', form_location: data.location }));
          window.location.assign('/thank-you');
        })
        .catch(function () {
          btn.disabled = false;
          status.textContent = 'Could not send. Please try again in a moment.';
          track('form_error', { form_location: form.getAttribute('data-location') });
        });
    });
  });

  /* ---------- Hide the bottom button while a form is on screen ---------- */
  var sticky = $('#sticky');
  if (sticky && 'IntersectionObserver' in window) {
    var visible = new Set();
    var io = new IntersectionObserver(function (items) {
      items.forEach(function (i) { if (i.isIntersecting) visible.add(i.target); else visible.delete(i.target); });
      sticky.classList.toggle('hide', visible.size > 0);
    }, { threshold: 0.25 });
    $$('#form-hero,#form-final').forEach(function (f) { io.observe(f); });
  }

  /* ---------- Soft appearance on scroll ---------- */
  if ('IntersectionObserver' in window) {
    var rv = new IntersectionObserver(function (items) {
      items.forEach(function (i) { if (i.isIntersecting) { i.target.classList.add('in'); rv.unobserve(i.target); } });
    }, { rootMargin: '0px 0px -40px 0px' });
    $$('.reveal').forEach(function (el) { rv.observe(el); });
  } else {
    $$('.reveal').forEach(function (el) { el.classList.add('in'); });
  }
})();
