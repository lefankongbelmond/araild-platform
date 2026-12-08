/* MX-CONNECT — notifications « push » sur l'appareil et pastille de l'icône (lot N1, 2027.01.03).
   Chargé seulement pour un membre connecté. Rien n'est demandé sans un clic de la personne :
   l'autorisation du navigateur n'est sollicitée qu'avec le bouton « Activer ». */
(function () {
  'use strict';
  var root = document.documentElement;
  var cfgEl = document.getElementById('mx-push');
  var cfg = {};
  try { cfg = cfgEl ? JSON.parse(cfgEl.textContent) : {}; } catch (e) { cfg = {}; }

  // Pastille de l'icône de l'application installée = nombre de notifications non lues.
  var unread = parseInt(root.getAttribute('data-unread') || '0', 10) || 0;
  try {
    if ('setAppBadge' in navigator) { (unread > 0 ? navigator.setAppBadge(unread) : navigator.clearAppBadge()).catch(function () {}); }
  } catch (e) {}

  // Lot N2 : mode (site / application installée / application Android) et type de réseau, une fois par session.
  // Le type de réseau n'est connu que si le navigateur le donne (API Network Information) : sinon « non communiqué ».
  (function () {
    var ss = function (k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } };
    var url = root.getAttribute('data-device-beacon');
    if (!url || ss('mx_dev')) return;
    if (document.referrer.indexOf('android-app://') === 0) ss('mx_twa', '1');
    var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
    var mode = ss('mx_twa') ? 'twa' : (standalone ? 'pwa' : 'web');
    var c = navigator.connection || {}, net = 'unknown';
    if (c.type) net = ({ wifi: 'wifi', cellular: 'cellular', ethernet: 'ethernet', none: 'other', other: 'other', wimax: 'other', bluetooth: 'other', mixed: 'other' })[c.type] || 'unknown';
    var body = { mode: mode, net: net };
    if (['slow-2g', '2g', '3g', '4g'].indexOf(c.effectiveType) >= 0) body.eff = c.effectiveType;
    var m = document.querySelector('meta[name="csrf-token"]');
    fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': m ? m.content : '' }, body: JSON.stringify(body) })
      .then(function (r) { if (r.ok) ss('mx_dev', '1'); }).catch(function () {});
  })();

  if (!cfg.key) return;
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };
  var supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && window.isSecureContext;
  var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
  var ios = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

  function keyBytes(b64) {
    var s = (b64 + '===='.slice((b64.length % 4) || 4)).replace(/-/g, '+').replace(/_/g, '/');
    var raw = atob(s), out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }
  function csrf() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; }
  function post(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { var e = new Error(j.message || ('HTTP ' + r.status)); e.server = j.message; throw e; } return j; }); });
  }
  function registration() {
    return navigator.serviceWorker.getRegistration('/').then(function (r) { return r || navigator.serviceWorker.register('/sw-social.js'); })
      .then(function () { return navigator.serviceWorker.ready; });
  }
  function send(sub) {
    return post(cfg.subscribe, sub.toJSON()).then(function (j) { store.set('mx_push_on', '1'); store.set('mx_push_sync', String(Date.now()) + '|' + cfg.key); return j; });
  }
  // Le service de push du navigateur peut ne pas répondre (réseau coupé) : on n'attend pas indéfiniment.
  function timeout(promise, ms) {
    return new Promise(function (ok, ko) { var t = setTimeout(function () { ko(new Error('timeout')); }, ms); promise.then(function (v) { clearTimeout(t); ok(v); }, function (e) { clearTimeout(t); ko(e); }); });
  }
  function subscribe(reg) {
    var opts = { userVisibleOnly: true, applicationServerKey: keyBytes(cfg.key) };
    return timeout(reg.pushManager.subscribe(opts), 20000).catch(function (err) {
      if (err && err.message === 'timeout') throw err;
      // Abonnement pris avec une ancienne clé du serveur : on le remplace.
      return reg.pushManager.getSubscription().then(function (old) {
        if (!old) throw err;
        return old.unsubscribe().then(function () { return reg.pushManager.subscribe(opts); });
      });
    });
  }

  // État affiché dans les blocs [data-push] (Paramètres, Notifications).
  function show(state, message, isError) {
    document.querySelectorAll('[data-push]').forEach(function (box) {
      box.hidden = false;
      box.style.display = '';
      box.querySelectorAll('[data-push-state]').forEach(function (el) { el.hidden = el.getAttribute('data-push-state').split(' ').indexOf(state) < 0; el.style.display = el.hidden ? 'none' : ''; });
      var msg = box.querySelector('[data-push-msg]');
      if (msg) { msg.textContent = message || ''; msg.hidden = !message; msg.style.display = message ? '' : 'none'; msg.className = 'mx-alert ' + (isError ? 'mx-alert--err' : 'mx-alert--ok'); }
    });
    document.querySelectorAll('[data-push-cta]').forEach(function (el) { el.hidden = state !== 'off'; el.style.display = el.hidden ? 'none' : ''; });
  }

  function refresh() {
    if (!supported) { show(ios && !standalone ? 'ios' : 'unsupported'); return Promise.resolve(); }
    if (ios && !standalone) { show('ios'); return Promise.resolve(); }
    if (Notification.permission === 'denied') { show('denied'); return Promise.resolve(); }
    return registration().then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
      if (sub && Notification.permission === 'granted') {
        show('on');
        // Rappel au serveur une fois par jour (ou si la clé a changé) : l'appareil reste rattaché à ce compte.
        var last = (store.get('mx_push_sync') || '').split('|');
        if (last[1] !== cfg.key || Date.now() - (parseInt(last[0], 10) || 0) > 86400000) {
          return (last[1] && last[1] !== cfg.key ? registration().then(subscribe) : Promise.resolve(sub)).then(send).catch(function () {});
        }
        return;
      }
      if (!sub && Notification.permission === 'granted' && store.get('mx_push_on') === '1') {
        // Autorisation déjà donnée mais abonnement perdu (nouvelle clé serveur, navigateur nettoyé) : on le refait.
        return registration().then(subscribe).then(send).then(function () { show('on'); }).catch(function () { show('off'); });
      }
      show('off');
    }).catch(function () { show('unsupported'); });
  }

  document.addEventListener('click', function (e) {
    var on = e.target.closest('[data-push-enable]'), off = e.target.closest('[data-push-disable]');
    if (!on && !off) return;
    e.preventDefault();
    var btn = on || off; btn.disabled = true;
    var done = function () { btn.disabled = false; };
    if (on) {
      Notification.requestPermission().then(function (perm) {
        if (perm !== 'granted') { show(perm === 'denied' ? 'denied' : 'off'); return; }
        return registration().then(subscribe).then(send).then(function (j) { show('on', j.message); });
      }).catch(function (err) { show('off', err.server || btn.getAttribute('data-error'), true); }).then(done);
    } else {
      registration().then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
        if (!sub) return {};
        return post(cfg.unsubscribe, { endpoint: sub.endpoint }).then(function (j) { return sub.unsubscribe().then(function () { return j; }); });
      }).then(function (j) { store.set('mx_push_on', '0'); show('off', j && j.message); })
        .catch(function (err) { show('on', err.server || btn.getAttribute('data-error'), true); }).then(done);
    }
  });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', refresh); else refresh();
})();
