/**
 * Armorbullet cart slide-out drawer
 * Configure once: window.AbCartConfig = { api: 'api/cart', cartPage: 'cart', currency: 'USD' }
 */
(function () {
  'use strict';

  const cfg = () =>
    Object.assign(
      { api: 'api/cart', cartPage: 'cart', currency: 'USD' },
      window.AbCartConfig || {}
    );

  function money(n) {
    const v = Number(n) || 0;
    return '$' + v.toFixed(2);
  }

  function el(id) {
    return document.getElementById(id);
  }

  function setBadges(count) {
    const n = Number(count) || 0;
    document.querySelectorAll('[data-cart-badge]').forEach((badge) => {
      badge.textContent = String(n);
      if (n > 0) {
        badge.classList.remove('hidden');
        badge.classList.add('flex');
        badge.style.display = '';
      } else {
        badge.classList.add('hidden');
        badge.classList.remove('flex');
      }
    });
    // legacy ids
    ['nav-cart-badge', 'hero-cart-count', 'panel-cart-badge', 'ab-cart-count-label'].forEach((id) => {
      const b = el(id);
      if (!b) return;
      if (id === 'hero-cart-count' || id === 'ab-cart-count-label') {
        b.textContent = String(n);
        return;
      }
      b.textContent = String(n);
      if (n > 0) {
        b.classList.remove('hidden');
        b.classList.add('flex');
      } else {
        b.classList.add('hidden');
        b.classList.remove('flex');
      }
    });
  }

  function renderCart(data) {
    const list = el('ab-cart-list');
    const empty = el('ab-cart-empty');
    const totalEl = el('ab-cart-total');
    const foot = el('ab-cart-foot-actions');
    if (!list) return;

    const items = (data && data.cart && data.cart.items) || [];
    const count = data && typeof data.count === 'number' ? data.count : items.length;
    const total = data && typeof data.total === 'number' ? data.total : 0;

    setBadges(count);
    if (totalEl) totalEl.textContent = money(total);

    list.innerHTML = '';
    if (!items.length) {
      if (empty) empty.classList.remove('hidden');
      if (foot) foot.classList.add('opacity-50', 'pointer-events-none');
      return;
    }
    if (empty) empty.classList.add('hidden');
    if (foot) foot.classList.remove('opacity-50', 'pointer-events-none');

    items.forEach((item) => {
      const row = document.createElement('div');
      row.className = 'ab-cart-item';
      row.dataset.key = item.key || '';

      const main = document.createElement('div');
      main.className = 'min-w-0 flex-1';
      main.innerHTML =
        '<p class="ab-cart-item__type"></p>' +
        '<p class="text-sm font-semibold text-neutral-900 dark:text-white leading-snug break-all"></p>';
      main.querySelector('.ab-cart-item__type').textContent = item.type || 'item';
      main.querySelector('.text-sm').textContent = item.label || item.key || 'Item';

      const side = document.createElement('div');
      side.className = 'flex flex-col items-end gap-2 shrink-0';
      const price = document.createElement('p');
      price.className = 'font-mono text-sm font-bold text-neutral-800 dark:text-neutral-200';
      price.textContent = money(item.price);
      const rm = document.createElement('button');
      rm.type = 'button';
      rm.className =
        'text-[10px] font-bold uppercase tracking-wider text-red-500 hover:text-red-600 hover:underline';
      rm.textContent = 'Remove';
      rm.addEventListener('click', () => removeItem(item.key));
      side.appendChild(price);
      side.appendChild(rm);

      row.appendChild(main);
      row.appendChild(side);
      list.appendChild(row);
    });
  }

  function refresh() {
    const { api } = cfg();
    return fetch(api, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then((r) => r.json())
      .then((d) => {
        if (d && d.ok) renderCart(d);
        return d;
      })
      .catch(() => null);
  }

  function removeItem(key) {
    if (!key) return;
    const { api } = cfg();
    fetch(api, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ action: 'remove', key: key }),
    })
      .then((r) => r.json())
      .then((d) => {
        if (d && d.ok) renderCart(d);
      });
  }

  function clearCart() {
    const go = () => {
      const { api } = cfg();
      fetch(api, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'clear' }),
      })
        .then((r) => r.json())
        .then((d) => {
          if (d && d.ok) renderCart(d);
        });
    };
    if (window.AbAlert && AbAlert.confirm) {
      AbAlert.confirm({
        title: 'Clear cart?',
        text: 'Remove all items from your cart?',
        confirmText: 'Clear',
        confirmDanger: true,
      }).then((ok) => {
        if (ok) go();
      });
    } else if (confirm('Clear cart?')) {
      go();
    }
  }

  function open(opts) {
    const drawer = el('ab-cart-drawer');
    const backdrop = el('ab-cart-backdrop');
    if (!drawer || !backdrop) return;
    backdrop.classList.add('is-open');
    drawer.classList.add('is-open');
    document.body.classList.add('ab-cart-open');
    drawer.setAttribute('aria-hidden', 'false');
    if (!(opts && opts.skipRefresh)) refresh();
  }

  function close() {
    const drawer = el('ab-cart-drawer');
    const backdrop = el('ab-cart-backdrop');
    if (!drawer || !backdrop) return;
    backdrop.classList.remove('is-open');
    drawer.classList.remove('is-open');
    document.body.classList.remove('ab-cart-open');
    drawer.setAttribute('aria-hidden', 'true');
  }

  function openWithData(data) {
    if (data && data.ok) renderCart(data);
    open({ skipRefresh: true });
  }

  /**
   * Add item then open drawer.
   * @param {object} payload — API body (type: domain|plan, …)
   * @returns {Promise<object|null>}
   */
  function add(payload) {
    const { api } = cfg();
    return fetch(api, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(payload || {}),
    })
      .then((r) => r.json())
      .then((d) => {
        if (d && d.ok) {
          openWithData(d);
        }
        return d;
      })
      .catch(() => null);
  }

  function bindUi() {
    el('ab-cart-backdrop')?.addEventListener('click', close);
    el('ab-cart-close')?.addEventListener('click', close);
    el('ab-cart-clear')?.addEventListener('click', clearCart);
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') close();
    });
    document.querySelectorAll('[data-cart-open]').forEach((node) => {
      node.addEventListener('click', (e) => {
        e.preventDefault();
        open();
      });
    });
  }

  window.AbCartDrawer = {
    open,
    close,
    refresh,
    add,
    openWithData,
    setBadges,
    removeItem,
    clearCart,
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      bindUi();
      refresh();
    });
  } else {
    bindUi();
    refresh();
  }
})();
