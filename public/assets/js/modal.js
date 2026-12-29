'use strict';

/* Pop-ups for adding, editing, viewing and deleting.
 *
 * Links to a form or a single record open in a <dialog>, and forms are sent in the background, so
 * people stay on their list. The server needs nothing special: see ModalResponse.php and
 * layouts/modal.blade.php. Opening the same address directly still shows the normal full page.
 * Add data-no-modal to a link or form to opt out. */
(function () {
  const FORM_PAGE = /\/(create|\d+\/edit)$/;
  const VIEW_PAGE = /\/(\d+\/images|(sales|products|crops|income-sources|guide-videos)\/\d+)$/;
  const PDF_PAGE = /\/sales\/\d+\/(invoice|receipts)$/;
  const main = document.getElementById('pageContent');

  let dialog = null;   // the open pop-up
  let trail = [];      // addresses opened inside it; the last is showing
  let dirty = false;   // something typed but not saved
  let request = 0;     // so a slow, outdated response is ignored

  const parse = (url) => new URL(url, window.location.href);
  const opensInModal = (url) => FORM_PAGE.test(url.pathname) || VIEW_PAGE.test(url.pathname);

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text != null) node.textContent = text;
    return node;
  }

  function iconButton(icon, label, onClick) {
    const button = el('button', 'dialog-icon');
    button.type = 'button';
    button.setAttribute('aria-label', label);
    button.appendChild(el('i', 'fa-solid fa-' + icon)).setAttribute('aria-hidden', 'true');
    button.addEventListener('click', onClick);
    return button;
  }

  /* ---------- Yes/no question ---------- */
  function ask(message, yes, no) {
    return new Promise(function (resolve) {
      const box = el('dialog', 'app-dialog is-small');
      box.setAttribute('role', 'alertdialog');
      const body = el('div', 'dialog-body');
      const text = body.appendChild(el('p', '', message));
      text.id = 'askMessage';
      box.setAttribute('aria-labelledby', 'askMessage');
      const actions = el('div', 'dialog-actions');
      const cancel = el('button', 'btn btn-secondary', no || 'Cancel');
      const confirm = el('button', 'btn btn-delete', yes);
      cancel.type = confirm.type = 'button';
      cancel.addEventListener('click', () => box.close('no'));
      confirm.addEventListener('click', () => box.close('yes'));
      box.addEventListener('close', function () { box.remove(); resolve(box.returnValue === 'yes'); });
      actions.append(cancel, confirm);
      box.append(body, actions);
      document.body.appendChild(box);
      box.showModal();
      cancel.focus();
    });
  }

  /* ---------- The pop-up itself ---------- */
  function ensureDialog() {
    if (dialog) return;
    dialog = el('dialog', 'app-dialog');
    dialog.setAttribute('aria-labelledby', 'dialogTitle');
    const head = el('div', 'dialog-head');
    const back = iconButton('arrow-left', 'Back', goBack);
    back.dataset.back = '';
    const title = el('h2');
    title.id = 'dialogTitle';
    head.append(back, title, iconButton('xmark', 'Close', tryClose));
    dialog.append(head, el('div', 'dialog-body'));

    dialog.addEventListener('cancel', function (e) { e.preventDefault(); tryClose(); }); // Escape
    dialog.addEventListener('mousedown', function (e) { if (e.target === dialog) tryClose(); }); // backdrop
    dialog.addEventListener('input', function (e) { if (e.target.form && isPost(e.target.form)) dirty = true; });

    document.body.appendChild(dialog);
    document.body.classList.add('dialog-open');
    dialog.showModal();
    // Lets the phone's Back button close the pop-up instead of leaving the page.
    history.pushState({ dialog: true }, '');
  }

  function show(titleText, kind) {
    ensureDialog();
    dialog.classList.remove('is-form', 'is-document');
    if (kind) dialog.classList.add(kind);
    dialog.querySelector('#dialogTitle').textContent = titleText;
    dialog.querySelector('[data-back]').hidden = trail.length < 2;
    dirty = false;
    const body = dialog.querySelector('.dialog-body');
    body.replaceChildren();
    body.scrollTop = 0;
    return body;
  }

  function close(viaBackButton) {
    if (!dialog) return;
    request++;
    dialog.close();
    dialog.remove(); // also stops any playing video
    dialog = null;
    trail = [];
    dirty = false;
    document.body.classList.remove('dialog-open');
    if (!viaBackButton && history.state?.dialog) history.back();
  }

  async function mayDiscard() {
    return !dirty || await ask('You have not saved your changes. Close anyway?', 'Discard changes', 'Keep editing');
  }

  async function tryClose() { if (await mayDiscard()) close(); }

  async function goBack() {
    if (!(await mayDiscard())) return;
    trail.pop();
    load(trail.pop());
  }

  window.addEventListener('popstate', async function () {
    if (!dialog) return;
    if (dirty) {
      history.pushState({ dialog: true }, '');
      tryClose();
    } else {
      close(true);
    }
  });

  /* ---------- Loading a page into it ---------- */
  async function load(href, message) {
    const url = parse(href);
    const mine = ++request;
    trail.push(url.href);

    if (!dialog) show('Loading...').appendChild(el('div', 'dialog-loading')).appendChild(el('div', 'spinner'));

    try {
      const response = await fetch(url.pathname + url.search, { headers: { 'X-Modal': '1' }, cache: 'no-store' });
      if (mine !== request) return;
      if (!response.ok) throw new Error(response.status === 403 ? 'You do not have access to this.' : response.status === 404 ? 'This record no longer exists.' : '');

      if ((response.headers.get('Content-Type') || '').includes('json')) { // redirected, e.g. signed out
        window.location.href = (await response.json()).redirect;
        return;
      }
      const html = await response.text();
      if (mine === request) fill(html, url, message);
    } catch (error) {
      if (mine !== request) return;
      trail.pop();
      if (trail.length === 0) close();
      notice(error.message && !(error instanceof TypeError) ? error.message : 'Could not open this. Check your connection and try again.', 'error');
    }
  }

  function fill(html, url, message) {
    const template = document.createElement('template');
    template.innerHTML = html;
    const fragment = template.content.querySelector('[data-modal-fragment]');
    if (!fragment) { window.location.href = url.href; return; }

    // The page underneath may use the same field ids, which would break its labels.
    fragment.querySelectorAll('[id^="f-"], [id^="l-"]').forEach(function (node) { node.id = 'm' + node.id; });
    fragment.querySelectorAll('label[for^="f-"]').forEach(function (node) { node.htmlFor = 'm' + node.htmlFor; });
    fragment.querySelectorAll('input[list^="l-"]').forEach(function (node) { node.setAttribute('list', 'm' + node.getAttribute('list')); });

    const isForm = FORM_PAGE.test(url.pathname);
    const body = show(fragment.dataset.title, isForm ? 'is-form' : '');
    if (message) body.appendChild(alertBox(message, 'success'));
    body.append(...fragment.childNodes);
    wrapTables(body);
    runScripts(body);

    const target = url.hash.length > 1 ? body.querySelector(url.hash) : null;
    if (target) target.scrollIntoView();
    if (isForm || target) (target || body).querySelector('input:not([type="hidden"]), select, textarea')?.focus({ preventScroll: !!target });
  }

  /* Scripts added as HTML do not run by themselves */
  function runScripts(root) {
    root.querySelectorAll('script').forEach(function (old) {
      const script = document.createElement('script');
      script.textContent = old.textContent;
      old.replaceWith(script);
    });
  }

  function alertBox(message, type) {
    const box = el('div', 'alert alert-' + type, message);
    box.setAttribute('role', type === 'danger' ? 'alert' : 'status');
    box.dataset.notice = '';
    return box;
  }

  /* Page toasts sit behind an open pop-up, so messages go inside it when there is one */
  function notice(message, type) {
    if (!dialog) { showToast(message, type); return; }
    const body = dialog.querySelector('.dialog-body');
    body.querySelectorAll('[data-notice]').forEach((node) => node.remove());
    body.prepend(alertBox(message, type === 'error' ? 'danger' : 'success'));
    body.scrollTop = 0;
  }

  /* ---------- Refreshing the page underneath ---------- */
  async function refreshPage(href) {
    main.classList.add('loading');
    try {
      const response = await fetch(href, { cache: 'no-store' });
      if (!response.ok) throw new Error();
      const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('pageContent');
      if (!fresh) throw new Error();
      main.replaceChildren(...fresh.childNodes);
      wrapTables(main);
    } catch (error) {
      window.location.reload();
    } finally {
      main.classList.remove('loading');
    }
  }

  /* ---------- Sending forms ---------- */
  function isPost(form) { return (form.getAttribute('method') || '').toLowerCase() === 'post'; }

  function setBusy(form, busy) {
    form.dataset.sending = busy ? '1' : '';
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (button) {
      button.disabled = busy;
      if (busy && button.dataset.busy) {
        button.dataset.label = button.textContent;
        button.textContent = button.dataset.busy;
      } else if (!busy && button.dataset.label) {
        button.textContent = button.dataset.label;
      }
    });
  }

  function clearErrors(form) {
    form.querySelectorAll('.form-error, [data-notice]').forEach((node) => node.remove());
    form.querySelectorAll('[aria-invalid]').forEach((node) => node.removeAttribute('aria-invalid'));
  }

  function showErrors(form, errors) {
    const general = [];
    let first = null;
    Object.entries(errors).forEach(function ([key, messages]) {
      const name = key.split('.').map((part, i) => (i ? '[' + part + ']' : part)).join('');
      const field = Array.from(form.elements).find((node) => node.name === name && node.type !== 'hidden');
      if (!field) { general.push(messages[0]); return; }
      field.setAttribute('aria-invalid', 'true');
      (field.closest('.form-group, td') || field.parentElement).appendChild(el('span', 'form-error', messages[0]));
      first = first || field;
    });
    form.prepend(alertBox(general.length ? general.join(' ') : 'Please check the highlighted fields.', 'danger'));
    if (general.length || !first) form.firstElementChild.scrollIntoView({ block: 'nearest' });
    else first.focus();
  }

  async function send(form) {
    const inDialog = !!dialog && dialog.contains(form);
    const isDelete = form.querySelector('input[name="_method"]')?.value === 'DELETE';
    const data = new FormData(form);
    clearErrors(form);
    setBusy(form, true);

    try {
      const response = await fetch(form.getAttribute('action') || window.location.href, {
        method: 'POST', body: data, headers: { 'X-Modal': '1', Accept: 'application/json' },
      });
      const isJson = (response.headers.get('Content-Type') || '').includes('json');

      if (response.status === 422 && isJson) { showErrors(form, (await response.json()).errors); return; }
      if (response.status === 401 || response.status === 419) {
        notice('You have been signed out. Reload the page and sign in again.', 'error');
        return;
      }
      if (response.status === 413) { notice('That file is larger than this server accepts.', 'error'); return; }
      if (response.status === 403) { notice('You do not have access to do this.', 'error'); return; }
      if (!response.ok) { notice('Something went wrong and this was not saved. Please try again.', 'error'); return; }
      if (!isJson) { // a page instead of a redirect: the "video too large" form
        const html = await response.text();
        ensureDialog();
        if (!trail.length) trail.push(response.url);
        fill(html, parse(response.url));
        return;
      }

      finish(await response.json(), inDialog, isDelete);
    } catch (error) {
      notice('Could not reach the server, so this may not be saved. Check your connection.', 'error');
    } finally {
      if (form.isConnected) setBusy(form, false);
    }
  }

  function finish(result, inDialog, isDelete) {
    if (result.error) { notice(result.error, 'error'); return; }

    const target = parse(result.redirect);
    const samePage = target.pathname === window.location.pathname;
    dirty = false;

    if (inDialog) {
      const showing = parse(trail[trail.length - 1]);
      // Sent from a record's own view (a payment, a growth photo): stay on it.
      const next = opensInModal(target) && !samePage ? target
        : !isDelete && VIEW_PAGE.test(showing.pathname) ? showing : null;
      if (next) {
        next.hash = '';
        trail = trail.filter((href) => !FORM_PAGE.test(parse(href).pathname) && parse(href).pathname !== next.pathname);
        load(next.href, result.success);
      } else {
        close();
        if (result.success) showToast(result.success);
      }
      refreshPage(window.location.href);
      return;
    }

    if (samePage) {
      if (result.success) showToast(result.success);
      refreshPage(target.search ? target.href : window.location.href);
      return;
    }
    if (result.success) sessionStorage.setItem('toast', result.success);
    window.location.href = target.href;
  }

  /* ---------- Viewing a table row ---------- */
  function viewRow(button) {
    const row = button.closest('tr');
    const headings = row.closest('table').querySelectorAll('thead th');
    const list = el('dl', 'details');
    const add = function (label, nodes) {
      const item = el('div');
      const value = el('dd');
      value.append(...nodes);
      item.append(el('dt', '', label), value);
      list.appendChild(item);
    };
    Array.from(row.cells).forEach(function (cell, i) {
      if (!cell.classList.contains('actions')) add(headings[i].textContent, Array.from(cell.cloneNode(true).childNodes));
    });
    const extra = JSON.parse(button.dataset.extra || '{}');
    Object.keys(extra).forEach((label) => add(label, [String(extra[label])]));
    trail = [];
    show(button.dataset.title, 'is-form').appendChild(list);
  }

  function viewPdf(url, title) {
    trail.push(url.href);
    const frame = el('iframe', 'document');
    frame.title = title;
    frame.src = url.href;
    show(title, 'is-document').appendChild(frame);
  }

  /* ---------- Wiring ---------- */
  document.addEventListener('click', async function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

    const rowButton = e.target.closest('[data-view-row]');
    if (rowButton) { viewRow(rowButton); return; }

    const link = e.target.closest('a[href]');
    if (!link || link.dataset.noModal !== undefined || !(main.contains(link) || dialog?.contains(link))) return;
    const url = new URL(link.href);
    if (url.origin !== window.location.origin) return;

    if (dialog?.contains(link) && link.dataset.modalClose !== undefined) {
      e.preventDefault();
      tryClose();
      return;
    }

    const isPdf = PDF_PAGE.test(url.pathname) && navigator.pdfViewerEnabled; // phones keep the new tab
    if (!isPdf && !opensInModal(url)) return;
    if (url.pathname === window.location.pathname) return; // already on it, e.g. a #stock link

    e.preventDefault();
    if (dialog && !(await mayDiscard())) return;
    if (isPdf) viewPdf(url, link.textContent.trim());
    else load(url.href);
  });

  document.addEventListener('submit', async function (e) {
    const form = e.target;
    if (e.defaultPrevented || !isPost(form) || form.dataset.noModal !== undefined) return;
    if (!main.contains(form) && !dialog?.contains(form)) return;

    e.preventDefault();
    if (form.dataset.sending) return;
    if (form.dataset.confirm && !(await ask(form.dataset.confirm, 'Delete'))) return;
    send(form);
  });

  const waiting = sessionStorage.getItem('toast');
  if (waiting) { sessionStorage.removeItem('toast'); showToast(waiting); }
})();
