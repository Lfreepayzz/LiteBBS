(() => {
  const root = document.documentElement;
  // Lets CSS reserve late-injected widget footprints before first paint.
  root.classList.add('cmx-js');
  const system = window.matchMedia('(prefers-color-scheme: dark)');
  const storageKey = 'litebbs-default-color-scheme';
  let toggle;
  let mode;
  try { mode = localStorage.getItem(storageKey); } catch { /* Storage is optional. */ }

  const applyMode = () => {
    const dark = mode === 'dark' || (mode !== 'light' && system.matches);
    root.dataset.theme = dark ? 'dark' : 'light';
    toggle?.setAttribute('aria-pressed', String(dark));
  };
  applyMode();
  system.addEventListener('change', applyMode);

  // Decorative loops (service-bar sheen, orbit ring, status dot) keep compositing
  // while the tab is in the background; freeze them there to save GPU and battery.
  const syncMotionState = () => {
    root.classList.toggle('cmx-page-hidden', document.hidden);
  };
  document.addEventListener('visibilitychange', syncMotionState);
  window.addEventListener('pagehide', () => root.classList.add('cmx-page-hidden'));
  window.addEventListener('pageshow', syncMotionState);
  syncMotionState();

  document.addEventListener('DOMContentLoaded', () => {
    toggle = document.getElementById('theme-mode');
    if (toggle) {
      applyMode();
      toggle.hidden = false;
      toggle.addEventListener('click', () => {
        mode = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem(storageKey, mode); } catch { /* Keep the current page usable. */ }
        applyMode();
      });
    }

    const menu = document.getElementById('toggle-menu');
    if (menu) {
      const extensionNavigation = document.getElementById('extension-navigation');
      if (extensionNavigation) {
        const desktopNavigation = extensionNavigation.parentElement;
        const mobileNavigation = menu.querySelector('.nav-popover');
        const narrow = window.matchMedia('(max-width: 768px)');
        const placeNavigation = () => (narrow.matches ? mobileNavigation : desktopNavigation).append(extensionNavigation);
        placeNavigation();
        narrow.addEventListener('change', placeNavigation);
      }
      document.addEventListener('click', (event) => {
        if (menu.open && (!menu.contains(event.target) || event.target.closest('a'))) menu.open = false;
      });
      menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
          menu.open = false;
          menu.querySelector('summary').focus();
        }
      });
    }

    // In-place feed pagination: swap only #recent-posts so the hero banner and
    // sidebar never reload. Progressive enhancement — without fetch/JS the
    // normal pager links still work, and any failure falls back to a full load.
    const feed = document.getElementById('recent-posts');
    if (feed && window.fetch && window.history && window.DOMParser) {
      history.replaceState({ feedPjax: true }, '', location.href);
      const load = async (url, push) => {
        feed.setAttribute('aria-busy', 'true');
        try {
          const res = await fetch(url, { headers: { 'X-Requested-With': 'pjax' }, credentials: 'same-origin' });
          if (!res.ok) throw new Error('pagination failed');
          const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
          const next = doc.getElementById('recent-posts');
          if (!next) { window.location.href = url; return; }
          feed.innerHTML = next.innerHTML;
          if (push) history.pushState({ feedPjax: true }, '', url);
          window.scrollTo({ top: feed.getBoundingClientRect().top + window.scrollY - 72, behavior: 'auto' });
        } catch {
          window.location.href = url;
        } finally {
          feed.removeAttribute('aria-busy');
        }
      };
      feed.addEventListener('click', (event) => {
        const a = event.target.closest('#pagination a[href]');
        if (!a || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (a.target && a.target !== '_self') return;
        if (new URL(a.href, location.href).origin !== location.origin) return;
        event.preventDefault();
        load(a.href, true);
      });
      window.addEventListener('popstate', (event) => {
        if (event.state && event.state.feedPjax) load(location.href, false);
      });
    }

  });
})();

(() => {
  const ready = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);
  ready(() => {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', (event) => {
        const message = form.getAttribute('data-confirm') || '确认执行该操作？';
        if (!window.confirm(message)) {
          event.preventDefault();
          event.stopImmediatePropagation();
        }
      });
    });
    document.querySelectorAll('[data-select]').forEach((input) => {
      input.addEventListener('click', () => input.select());
    });
  });
})();

(() => {
  const ready = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);
  ready(() => {
    const body = document.querySelector('textarea[name="body"]');
    document.querySelectorAll('[data-cmx-shortcode]').forEach((button) => {
      button.addEventListener('click', () => {
        if (!body) return;
        const tag = button.dataset.cmxShortcode || '';
        if (!/^[a-z_]+$/.test(tag)) return;
        const placeholder = button.dataset.cmxPlaceholder || '';
        const open = button.dataset.cmxOpen ?? '[' + tag + ']';
        const close = button.dataset.cmxClose ?? '[/' + tag + ']';
        const start = body.selectionStart ?? body.value.length;
        const end = body.selectionEnd ?? start;
        body.setRangeText(open + placeholder + close, start, end, 'end');
        body.focus();
        body.setSelectionRange(start + open.length, start + open.length + placeholder.length);
        body.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
    const mode = document.querySelector('[data-cmx-mode]');
    const hint = document.querySelector('[data-cmx-mode-hint]');
    if (mode && hint) {
      const sync = () => { hint.textContent = mode.selectedOptions[0]?.dataset.hint || ''; };
      mode.addEventListener('change', sync);
      sync();
    }
    document.querySelectorAll('form[action="/shop/charge"]').forEach((form) => {
      const amount = form.querySelector('input[name="amount"]');
      const presets = [...form.querySelectorAll('input[name="amount_preset"]')];
      if (!amount || !presets.length) return;
      presets.forEach((preset) => preset.addEventListener('change', () => {
        if (preset.checked) amount.value = preset.value;
      }));
      amount.addEventListener('input', () => {
        const value = amount.value.trim();
        presets.forEach((preset) => { preset.checked = preset.value === value; });
      });
      const checked = presets.find((preset) => preset.checked);
      if (checked) amount.value = checked.value;
    });
  });
})();

// Buy / recharge / VIP: create the order in place and show the payment
// methods in a dialog instead of navigating to a separate checkout page.
(() => {
  const ready = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);
  ready(() => {
    const modal = document.getElementById('cmx-pay-modal');
    const body = modal?.querySelector('[data-cmx-pay-body]');
    if (!modal || !body || typeof modal.showModal !== 'function' || !window.fetch || !window.FormData) return;

    modal.querySelector('[data-cmx-pay-close]')?.addEventListener('click', () => modal.close());
    modal.addEventListener('click', (event) => {
      if (event.target === modal) modal.close();
    });

    const send = async (form) => {
      const button = form.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
        });
        if (!(res.headers.get('content-type') || '').includes('application/json')) {
          window.location.assign(res.url || form.action);
          return;
        }
        const data = await res.json();
        if (!data || data.ok !== true) {
          if (data && data.redirect) window.location.assign(data.redirect);
          else if (data && data.message) window.alert(data.message);
          return;
        }
        body.innerHTML = data.html || '';
        const summary = document.createElement('div');
        summary.className = 'cmx-pay-modal-sum';
        const label = document.createElement('span');
        label.textContent = data.subject || '订单支付';
        const amount = document.createElement('strong');
        amount.textContent = data.amount || '';
        summary.append(label, amount);
        body.prepend(summary);
        if (!modal.open) modal.showModal();
      } catch {
        form.submit();
      } finally {
        if (button) button.disabled = false;
      }
    };

    document.addEventListener('submit', (event) => {
      const form = event.target instanceof HTMLFormElement ? event.target.closest('form[data-cmx-pay]') : null;
      if (!form || event.defaultPrevented) return;
      event.preventDefault();
      send(form);
    });
  });
})();

(() => {
  const ready = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);
  ready(() => {
    const nav = document.querySelector('.member-tabs');
    if (!nav) return;
    const links = [...nav.children].filter((el) => el.tagName === 'A');
    if (links.length < 6) return;
    const narrow = window.matchMedia('(max-width: 760px)');
    const more = document.createElement('details');
    more.className = 'member-tabs-more';
    const summary = document.createElement('summary');
    summary.textContent = '更多';
    summary.setAttribute('aria-label', '展开更多标签');
    const panel = document.createElement('div');
    panel.className = 'member-tabs-more-panel';
    more.append(summary, panel);
    const active = links.find((link) => link.getAttribute('aria-current') === 'page');
    const layout = () => {
      nav.textContent = '';
      if (!narrow.matches) {
        nav.classList.remove('is-folded');
        links.forEach((link) => nav.appendChild(link));
        return;
      }
      nav.classList.add('is-folded');
      const visible = links.slice(0, 4);
      if (active && !visible.includes(active)) visible[visible.length - 1] = active;
      visible.forEach((link) => nav.appendChild(link));
      links.forEach((link) => { if (!visible.includes(link)) panel.appendChild(link); });
      nav.appendChild(more);
    };
    layout();
    narrow.addEventListener('change', layout);
    document.addEventListener('click', (event) => {
      if (more.open && !more.contains(event.target)) more.open = false;
    });
    more.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && more.open) {
        more.open = false;
        summary.focus();
      }
    });
  });
})();

// Mobile dock 分区 tab: open the category sheet instead of scrolling to the
// category bar; without dialog support the anchor keeps working.
(() => {
  const ready = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);
  ready(() => {
    const sheet = document.getElementById('cmx-category-sheet');
    const opener = document.querySelector('[data-cmx-sheet-open]');
    if (!sheet || !opener || typeof sheet.showModal !== 'function') return;
    opener.addEventListener('click', (event) => {
      event.preventDefault();
      sheet.showModal();
    });
    sheet.querySelector('[data-cmx-sheet-close]')?.addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', (event) => {
      if (event.target === sheet) sheet.close();
    });
  });
})();

// Shortcode tabs: switch the panel that follows the tab bar in place. Panels
// render as siblings of .cmx-tabs; only the first is visible without JS.
(() => {
  const ready = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);
  ready(() => {
    document.addEventListener('click', (event) => {
      const tab = event.target.closest('.cmx-tabs [data-cmx-tab]');
      if (!tab) return;
      const nav = tab.closest('.cmx-tabs');
      const index = tab.getAttribute('data-cmx-tab');
      const panels = [];
      for (let node = nav.nextElementSibling; node && node.classList.contains('cmx-tab-panel'); node = node.nextElementSibling) panels.push(node);
      if (!panels.length) return;
      nav.querySelectorAll('[data-cmx-tab]').forEach((button) => {
        const active = button === tab;
        button.classList.toggle('active', active);
        button.setAttribute('aria-selected', String(active));
      });
      panels.forEach((panel) => panel.classList.toggle('active', panel.getAttribute('data-cmx-panel') === index));
    });
  });
})();

// Gateway payments: post the cashier form with fetch and hand the browser to
// the gateway URL, so the meta-refresh fallback page never appears. Balance
// payments keep the normal form flow.
(() => {
  const ready = (fn) => document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn);
  ready(() => {
    if (!window.fetch || !window.FormData) return;
    const backToCashier = (form) => {
      const match = form.action.match(/\/shop\/order\/([^/]+)\/pay$/);
      location.assign(match ? '/shop/pay/' + encodeURIComponent(match[1]) : '/me?tab=orders');
    };
    document.addEventListener('submit', (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement) || !form.classList.contains('cmx-pay-method')) return;
      const method = form.querySelector('input[name="method"]');
      if (!method || method.value === 'balance') return;
      event.preventDefault();
      const button = form.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      })
        .then((res) => (res.ok ? res.json() : null))
        .then((data) => {
          if (data && typeof data.redirect === 'string' && /^https?:\/\//i.test(data.redirect)) {
            location.assign(data.redirect);
            return;
          }
          backToCashier(form);
        })
        .catch(() => backToCashier(form));
    });
  });
})();
