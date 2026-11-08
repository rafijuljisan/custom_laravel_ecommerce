/**
 * Lead capture helper (supports several forms on one page).
 *
 * Register a form with:
 *   window.IC_CONFIGS = window.IC_CONFIGS || [];
 *   window.IC_CONFIGS.push({
 *     id:       unique name for this form,
 *     url:      endpoint to POST to,
 *     token:    CSRF token (omit for the CSRF-exempt /_t/ic beacon),
 *     source:   'checkout' | 'quick_checkout' (beacon endpoint only),
 *     liveSave: true  -> also save while typing and on blur (plain HTML forms),
 *               false -> only save when the page is left (Livewire forms save themselves),
 *     scope:    CSS selector of the container holding this form's inputs,
 *     fields:   { name, phone, email, address, city, ... } -> input name or wire:model property
 *   });
 *
 * The older single window.IC_CONFIG = {...} format still works.
 * Also converts Bangla digits to English digits in the phone field.
 */
(function () {
  'use strict';

  if (window.__icLoaded) {
    return;
  }

  window.__icLoaded = true;

  var BANGLA = '০১২৩৪৫৬৭৮৯';
  var DEBOUNCE_MS = 700;
  var configs = {};
  var state = {};

  function toAscii(value) {
    return String(value || '').replace(/[০-৯]/g, function (d) {
      return String(BANGLA.indexOf(d));
    });
  }

  function normalizePhone(raw) {
    var p = toAscii(raw).replace(/[\s\-()]/g, '');

    if (p.indexOf('+880') === 0) {
      p = '0' + p.slice(4);
    } else if (p.indexOf('880') === 0 && p.length === 13) {
      p = '0' + p.slice(3);
    }

    return p;
  }

  function isValidPhone(raw) {
    return /^01[3-9][0-9]{8}$/.test(normalizePhone(raw));
  }

  function isControl(el) {
    return !!el && /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName);
  }

  function inScope(cfg, el) {
    return !cfg.scope || !!el.closest(cfg.scope);
  }

  // Find an input inside the config's scope by name attribute or wire:model property.
  function find(cfg, id) {
    var root = cfg.scope ? document.querySelector(cfg.scope) : document;

    if (!root) {
      return null;
    }

    var els = root.querySelectorAll('input, textarea, select');

    for (var i = 0; i < els.length; i++) {
      var el = els[i];

      if (el.name === id) {
        return el;
      }

      for (var j = 0; j < el.attributes.length; j++) {
        var attr = el.attributes[j];

        if (attr.name.indexOf('wire:model') === 0 && attr.value === id) {
          return el;
        }
      }
    }

    return null;
  }

  function collect(cfg) {
    var data = {};

    Object.keys(cfg.fields).forEach(function (key) {
      var el = find(cfg, cfg.fields[key]);

      if (el) {
        data[key] = el.value;
      }
    });

    return data;
  }

  function send(id, useBeacon) {
    var cfg = configs[id];

    if (!cfg) {
      return;
    }

    var data = collect(cfg);

    if (!isValidPhone(data.phone || '')) {
      return;
    }

    data.phone = normalizePhone(data.phone);

    var signature = JSON.stringify(data);

    if (signature === state[id].lastSent) {
      return;
    }

    state[id].lastSent = signature;

    var body = new FormData();

    Object.keys(data).forEach(function (key) {
      body.append(key, data[key]);
    });

    if (cfg.source) {
      body.append('source', cfg.source);
    }

    if (cfg.token) {
      body.append('_token', cfg.token);
    }

    if (useBeacon && navigator.sendBeacon && navigator.sendBeacon(cfg.url, body)) {
      return;
    }

    fetch(cfg.url, {
      method: 'POST',
      body: body,
      keepalive: true,
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    }).catch(function () { /* never bother the customer */ });
  }

  function register(cfg) {
    if (!cfg || !cfg.url || !cfg.fields) {
      return;
    }

    var id = cfg.id || (cfg.url + '|' + (cfg.source || '') + '|' + (cfg.scope || ''));

    configs[id] = cfg;
    state[id] = state[id] || { lastSent: '', timer: null };
  }

  // Capture phase: runs before the page's own listeners, so Livewire / the
  // form already sees English digits.
  document.addEventListener('input', function (e) {
    var el = e.target;

    if (!isControl(el)) {
      return;
    }

    Object.keys(configs).forEach(function (id) {
      var cfg = configs[id];

      if (!inScope(cfg, el)) {
        return;
      }

      if (el === find(cfg, cfg.fields.phone) && /[০-৯]/.test(el.value)) {
        var pos = el.selectionStart;

        el.value = toAscii(el.value);

        try { el.setSelectionRange(pos, pos); } catch (err) { /* not supported on this input type */ }
      }

      if (cfg.liveSave) {
        clearTimeout(state[id].timer);
        state[id].timer = setTimeout(function () { send(id, false); }, DEBOUNCE_MS);
      }
    });
  }, true);

  document.addEventListener('focusout', function (e) {
    var el = e.target;

    if (!isControl(el)) {
      return;
    }

    Object.keys(configs).forEach(function (id) {
      var cfg = configs[id];

      if (cfg.liveSave && inScope(cfg, el)) {
        clearTimeout(state[id].timer);
        send(id, false);
      }
    });
  }, true);

  function sendAll() {
    Object.keys(configs).forEach(function (id) {
      send(id, true);
    });
  }

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') {
      sendAll();
    }
  });

  window.addEventListener('pagehide', sendAll);

  // Configs queued before this file loaded, then switch the queue to live registration.
  var queued = Array.isArray(window.IC_CONFIGS) ? window.IC_CONFIGS : [];

  queued.forEach(register);

  window.IC_CONFIGS = { push: register };

  // Older single-config format (used by the /lp/{slug} landing page).
  if (window.IC_CONFIG) {
    register(window.IC_CONFIG);
  }
})();
