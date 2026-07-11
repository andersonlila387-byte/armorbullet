/**
 * AbAlert — custom SweetAlert-style popups for ArmorBullet Host
 * Usage:
 *   AbAlert.fire({ icon: 'error', title: 'Oops', text: 'Something failed' })
 *   AbAlert.error('Message')
 *   AbAlert.success('Saved')
 *   AbAlert.confirm({ title: 'Delete?', text: '...' }).then(ok => {})
 */
(function (global) {
  'use strict';

  const ICONS = {
    error: '✕',
    success: '✓',
    warning: '!',
    info: 'i',
    question: '?',
  };

  let root = null;
  let resolvePromise = null;

  function ensureRoot() {
    if (root && document.body.contains(root)) return root;
    root = document.createElement('div');
    root.className = 'ab-alert-root';
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.innerHTML =
      '<div class="ab-alert-backdrop" data-ab-dismiss="1"></div>' +
      '<div class="ab-alert-card" role="document">' +
      '  <div class="ab-alert-icon ab-alert-icon--info" data-ab-icon>i</div>' +
      '  <h2 class="ab-alert-title" data-ab-title></h2>' +
      '  <p class="ab-alert-text" data-ab-text></p>' +
      '  <div class="ab-alert-actions" data-ab-actions></div>' +
      '</div>';
    document.body.appendChild(root);

    root.addEventListener('click', function (e) {
      const t = e.target;
      if (t && t.getAttribute && t.getAttribute('data-ab-dismiss') === '1') {
        // only allow backdrop dismiss when not requiring confirm
        if (root.dataset.allowDismiss === '1') close(false);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && root && root.classList.contains('is-open') && root.dataset.allowDismiss === '1') {
        close(false);
      }
    });

    return root;
  }

  function close(result) {
    if (!root) return;
    root.classList.remove('is-open');
    document.body.classList.remove('ab-alert-open');
    const fn = resolvePromise;
    resolvePromise = null;
    setTimeout(function () {
      if (typeof fn === 'function') fn(result);
    }, 180);
  }

  function fire(options) {
    const opts = Object.assign(
      {
        icon: 'info',
        title: '',
        text: '',
        html: '',
        confirmText: 'OK',
        cancelText: '',
        showCancel: false,
        confirmDanger: false,
        allowOutsideClick: true,
      },
      options || {}
    );

    const el = ensureRoot();
    const icon = el.querySelector('[data-ab-icon]');
    const title = el.querySelector('[data-ab-title]');
    const text = el.querySelector('[data-ab-text]');
    const actions = el.querySelector('[data-ab-actions]');

    const type = ICONS[opts.icon] ? opts.icon : 'info';
    icon.className = 'ab-alert-icon ab-alert-icon--' + (type === 'question' ? 'info' : type);
    icon.textContent = ICONS[type] || ICONS.info;

    title.textContent = opts.title || defaultTitle(type);
    if (opts.html) {
      text.innerHTML = opts.html;
    } else {
      text.textContent = opts.text || '';
    }
    text.style.display = opts.text || opts.html ? '' : 'none';

    el.dataset.allowDismiss = opts.allowOutsideClick && !opts.showCancel ? '1' : '0';

    actions.innerHTML = '';
    if (opts.showCancel) {
      const cancel = document.createElement('button');
      cancel.type = 'button';
      cancel.className = 'ab-alert-btn ab-alert-btn--cancel';
      cancel.textContent = opts.cancelText || 'Cancel';
      cancel.addEventListener('click', function () {
        close(false);
      });
      actions.appendChild(cancel);
    }

    const confirm = document.createElement('button');
    confirm.type = 'button';
    confirm.className =
      'ab-alert-btn ' + (opts.confirmDanger ? 'ab-alert-btn--danger' : 'ab-alert-btn--confirm');
    confirm.textContent = opts.confirmText || 'OK';
    confirm.addEventListener('click', function () {
      close(true);
    });
    actions.appendChild(confirm);

    document.body.classList.add('ab-alert-open');
    // force reflow for animation
    void el.offsetWidth;
    el.classList.add('is-open');
    setTimeout(function () {
      confirm.focus();
    }, 50);

    return new Promise(function (resolve) {
      resolvePromise = resolve;
    });
  }

  function defaultTitle(type) {
    if (type === 'error') return 'Something went wrong';
    if (type === 'success') return 'Success';
    if (type === 'warning') return 'Please check';
    if (type === 'question') return 'Are you sure?';
    return 'Notice';
  }

  function error(text, title) {
    return fire({
      icon: 'error',
      title: title || 'Error',
      text: Array.isArray(text) ? text.join('\n') : String(text || ''),
    });
  }

  function success(text, title) {
    return fire({
      icon: 'success',
      title: title || 'Success',
      text: Array.isArray(text) ? text.join('\n') : String(text || ''),
    });
  }

  function warning(text, title) {
    return fire({
      icon: 'warning',
      title: title || 'Warning',
      text: Array.isArray(text) ? text.join('\n') : String(text || ''),
    });
  }

  function info(text, title) {
    return fire({
      icon: 'info',
      title: title || 'Notice',
      text: Array.isArray(text) ? text.join('\n') : String(text || ''),
    });
  }

  function confirm(options) {
    const opts = Object.assign(
      {
        icon: 'question',
        title: 'Are you sure?',
        text: '',
        confirmText: 'Yes',
        cancelText: 'Cancel',
        showCancel: true,
        allowOutsideClick: false,
      },
      options || {}
    );
    opts.showCancel = true;
    return fire(opts);
  }

  /** Show from PHP-injected payload: { type, title, messages: [] } */
  function fromServer(payload) {
    if (!payload) return Promise.resolve();
    const type = payload.type || 'info';
    const messages = payload.messages || payload.text || '';
    const text = Array.isArray(messages) ? messages.join('\n') : String(messages);
    const title = payload.title || '';
    if (type === 'error') return error(text, title || 'Error');
    if (type === 'success') return success(text, title || 'Success');
    if (type === 'warning') return warning(text, title || 'Warning');
    return info(text, title || 'Notice');
  }

  global.AbAlert = {
    fire: fire,
    error: error,
    success: success,
    warning: warning,
    info: info,
    confirm: confirm,
    fromServer: fromServer,
  };
})(typeof window !== 'undefined' ? window : this);
