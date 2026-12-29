'use strict';

/* Sidebar */
(function () {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');

  if (!toggle || !sidebar) return;

  toggle.addEventListener('click', function () {
    sidebar.classList.toggle('open');
    overlay?.classList.toggle('open');
  });

  overlay?.addEventListener('click', function () {
    sidebar.classList.remove('open');
    overlay.classList.remove('open');
  });
})();

/* Modal Helpers */
function openModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;

  modal.classList.add('open');
  modal.style.display = 'flex';
  modal.setAttribute('aria-hidden', 'false');

  document.body.classList.add('modal-open');

  setTimeout(function () {
    const focusable = modal.querySelector(
      'input:not([type="hidden"]), select, textarea, button, a'
    );

    if (focusable) focusable.focus();
  }, 100);
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;

  modal.classList.remove('open');
  modal.setAttribute('aria-hidden', 'true');

  setTimeout(function () {
    if (!modal.classList.contains('open')) {
      modal.style.display = 'none';
    }

    if (!document.querySelector('.modal-backdrop.open, .modal-overlay.open')) {
      document.body.classList.remove('modal-open');
    }
  }, 150);
}

/* Support old modal class names too */
document.addEventListener('click', function (e) {
  const closeBtn = e.target.closest('[data-close-modal], .modal-close');
  if (closeBtn) {
    const modal = closeBtn.closest('.modal-backdrop, .modal-overlay');
    if (modal?.id) closeModal(modal.id);
  }

  if (
    e.target.classList.contains('modal-backdrop') ||
    e.target.classList.contains('modal-overlay')
  ) {
    closeModal(e.target.id);
  }
});

document.addEventListener('keydown', function (e) {
  if (e.key !== 'Escape') return;

  document
    .querySelectorAll('.modal-backdrop.open, .modal-overlay.open')
    .forEach(function (modal) {
      closeModal(modal.id);
    });
});

/* Toast */
function showToast(message, type = 'success') {
  let container = document.getElementById('toastContainer');

  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;

  const icon =
    type === 'success'
      ? 'fa-circle-check'
      : type === 'error'
      ? 'fa-circle-exclamation'
      : type === 'warning'
      ? 'fa-triangle-exclamation'
      : 'fa-circle-info';

  toast.innerHTML = `
    <i class="fa-solid ${icon}"></i>
    <span>${escapeHtml(message)}</span>
    <button type="button" onclick="this.parentElement.remove()">
      <i class="fa-solid fa-xmark"></i>
    </button>
  `;

  container.appendChild(toast);

  setTimeout(function () {
    toast.classList.add('hide');
    setTimeout(function () {
      toast.remove();
    }, 250);
  }, 3500);
}

function escapeHtml(value) {
  return String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

/* Confirm delete */
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.confirm-delete');
  if (!btn) return;

  const msg = btn.dataset.message || 'Are you sure? This cannot be undone.';

  if (!confirm(msg)) {
    e.preventDefault();
  }
});

/* Counter */
function animateCount(el) {
  const raw = el.dataset.count || el.textContent.replace(/[^\d.]/g, '');
  const target = Number(raw);

  if (!target || Number.isNaN(target)) return;

  let current = 0;
  const duration = 900;
  const step = target / (duration / 16);

  const timer = setInterval(function () {
    current = Math.min(current + step, target);
    el.textContent = Math.floor(current).toLocaleString();

    if (current >= target) clearInterval(timer);
  }, 16);
}

document.querySelectorAll('[data-count]').forEach(animateCount);

/* Bar animations */
document.querySelectorAll('.bar-fill[data-height], .chart-bar-fill[data-width]').forEach(function (el) {
  setTimeout(function () {
    if (el.dataset.height) el.style.height = el.dataset.height;
    if (el.dataset.width) el.style.width = el.dataset.width;
  }, 200);
});

/* Live search + ajax pagination.
   Wrap a search box and any filter <select>/<input> in a container tagged
   [data-live-filters] with data-url + data-target. Every named field inside
   gets serialized into the query string and the target [data-live-region] is
   refetched. Pagination links inside the region are intercepted too. */
(function () {
  function debounce(fn, delay) {
    let timer;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => fn.apply(this, args), delay);
    };
  }

  function loadRegion(url, region) {
    region.classList.add('loading');

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' })
      .then(function (res) {
        if (!res.ok) throw new Error(res.status);
        return res.text();
      })
      .then(function (html) {
        region.innerHTML = html;
        region.classList.remove('loading');
        wrapTables(region);
        // Keep this page's own path: some lists are fetched from a table-only URL.
        const search = new URL(url, window.location.origin).search;
        history.replaceState(null, '', window.location.pathname + search);
        // Exports follow the current filters.
        region.closest('.card')?.querySelectorAll('a[data-export]').forEach(function (a) { a.search = search; });
      })
      .catch(function () {
        region.classList.remove('loading');
        showToast('Could not load the list. Check your connection and try again.', 'error');
      });
  }

  function triggerFilter(container) {
    const region = document.querySelector(container.dataset.target);
    if (!region) return;

    const url = new URL(container.dataset.url, window.location.origin);

    container.querySelectorAll('input[name], select[name]').forEach(function (el) {
      if (el.value) url.searchParams.set(el.name, el.value);
      else url.searchParams.delete(el.name);
    });

    url.searchParams.delete('page');
    loadRegion(url.toString(), region);
  }

  document.addEventListener('input', debounce(function (e) {
    const container = e.target.closest('[data-live-filters]');
    if (!container) return;
    triggerFilter(container);
  }, 350));

  document.addEventListener('change', function (e) {
    const container = e.target.closest('[data-live-filters]');
    if (!container || e.target.tagName !== 'SELECT') return;
    triggerFilter(container);
  });

  document.addEventListener('click', function (e) {
    const region = e.target.closest('[data-live-region]');
    if (!region) return;

    // Only page links reload the list; every other link opens normally.
    const link = e.target.closest('.pagination a[href]');
    if (!link || !region.contains(link)) return;

    e.preventDefault();
    loadRegion(link.href, region);
  });
})();

/* Tabs (.tabs > .tab-btn[data-tab] toggles #tab-{value} .tab-content) */
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.tab-btn');
  if (!btn) return;

  const group = btn.closest('.tabs') || document;

  group.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
  document.querySelectorAll('.tab-content').forEach(function (c) { c.classList.remove('active'); });

  btn.classList.add('active');
  const target = document.getElementById('tab-' + btn.dataset.tab);
  if (target) target.classList.add('active');
});

/* Responsive tables */
function wrapTables(root) {
  root.querySelectorAll('table').forEach(function (table) {
    if (!table.parentElement.classList.contains('table-wrapper')) {
      const wrapper = document.createElement('div');
      wrapper.className = 'table-wrapper';
      table.parentNode.insertBefore(wrapper, table);
      wrapper.appendChild(table);
    }
  });
}
wrapTables(document);

/* Three-dot action menus. The list is position:fixed so tables that scroll
   sideways cannot cut it off. */
(function () {
  let open = null;

  function close(returnFocus) {
    if (!open) return;
    const button = open.querySelector('.action-menu-btn');
    open.querySelector('.action-menu-list').hidden = true;
    button.setAttribute('aria-expanded', 'false');
    if (returnFocus) button.focus();
    open = null;
  }

  function show(menu) {
    const button = menu.querySelector('.action-menu-btn');
    const list = menu.querySelector('.action-menu-list');
    list.hidden = false;
    button.setAttribute('aria-expanded', 'true');
    open = menu;

    const b = button.getBoundingClientRect();
    const height = list.offsetHeight;
    const fitsBelow = b.bottom + 4 + height <= window.innerHeight - 8;
    list.style.top = Math.max(8, fitsBelow ? b.bottom + 4 : b.top - 4 - height) + 'px';
    list.style.left = Math.max(8, Math.min(b.right, window.innerWidth - 8) - list.offsetWidth) + 'px';
  }

  document.addEventListener('click', function (e) {
    const button = e.target.closest('.action-menu-btn');
    if (button) {
      const menu = button.closest('.action-menu');
      const wasOpen = open === menu;
      close();
      if (!wasOpen) show(menu);
      return;
    }

    if (open && (!open.contains(e.target) || e.target.closest('.action-menu-item'))) close();
  });

  document.addEventListener('keydown', function (e) {
    if (!open) return;
    if (e.key === 'Escape') { e.preventDefault(); close(true); return; } // keeps a pop-up around it open
    if (e.key === 'Tab') { close(); return; }
    if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;

    e.preventDefault();
    const items = Array.from(open.querySelectorAll('.action-menu-item'));
    if (!items.length) return;
    const step = e.key === 'ArrowDown' ? 1 : -1;
    const at = items.indexOf(document.activeElement);
    items[at === -1 ? (step === 1 ? 0 : items.length - 1) : (at + step + items.length) % items.length].focus();
  });

  window.addEventListener('scroll', function () { close(); }, true);
  window.addEventListener('resize', function () { close(); });
})();

/* File inputs with data-max-bytes: say so at once instead of after a long upload */
document.addEventListener('change', function (e) {
  const input = e.target;
  if (!input.matches || !input.matches('input[type="file"][data-max-bytes]')) return;

  const file = input.files[0];
  const max = Number(input.dataset.maxBytes);
  const tooBig = file && max && file.size > max;
  input.setCustomValidity(tooBig
    ? 'This file is ' + Math.ceil(file.size / 1048576) + ' MB. The limit is ' + Math.floor(max / 1048576) + ' MB.'
    : '');
  if (tooBig) input.reportValidity();
});

/* Chat: Ctrl+Enter sends */
document.addEventListener('keydown', function (e) {
  if (e.key !== 'Enter' || !(e.ctrlKey || e.metaKey) || !e.target.matches('[data-ctrl-enter]')) return;
  e.preventDefault();
  e.target.form.requestSubmit();
});

/* Chat: show new messages without a reload. Only the message area is replaced,
   so a reply being typed is safe. Paused while the tab is hidden. */
if (document.querySelector('[data-chat-live]')) {
  setInterval(async function () {
    if (document.hidden) return;
    const address = window.location.href;
    try {
      const response = await fetch(address, { cache: 'no-store' });
      if (!response.ok) return;
      const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');
      const from = fresh.querySelector('[data-chat-live]');
      const into = document.querySelector('[data-chat-live]');
      // The person may have searched or replied while this was loading.
      if (!from || !into || address !== window.location.href) return;

      const badge = document.querySelector('[data-chat-badge]');
      const freshBadge = fresh.querySelector('[data-chat-badge]');
      if (badge && freshBadge) { badge.textContent = freshBadge.textContent; badge.hidden = freshBadge.hidden; }

      if (into.dataset.version === undefined) {
        if (from.innerHTML !== into.innerHTML && !into.contains(document.activeElement)) into.innerHTML = from.innerHTML;
      } else if (Number(from.dataset.version) > Number(into.dataset.version)) {
        into.replaceWith(from);
      }
    } catch (error) { /* offline: try again next time */ }
  }, 20000);
}
