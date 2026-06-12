/* ============================================================
   InvorixTech — Session Manager & Notification Engine v2.2
   Handles: auth guard, RBAC page permissions, dynamic user
            info, live notification bell, proper logout
   ============================================================ */
(function () {
  'use strict';

  const PHP_BASE   = '../PHP';
  const PAGE       = window.location.pathname.split('/').pop() || '';
  const IS_LOGIN   = PAGE === 'login.html';
  const IS_DENIED  = PAGE === 'acceso_denegado.html';
  const LOGIN_URL  = 'login.html';
  const MENU_URL   = 'menu_admin.html';
  const DENIED_URL = 'acceso_denegado.html';

  /* ── Page permissions (pagina → roles permitidos) ──────────── */
  const PAGE_PERMISSIONS = {
    'menu_admin.html':           ['Administrador', 'Cajero', 'Inventario', 'Auditor'],
    'inventario.html':           ['Administrador', 'Inventario'],
    'gestion_ventas.html':       ['Administrador', 'Cajero'],
    'facturacion_finanzas.html': ['Administrador', 'Cajero', 'Auditor'],
    'gestion_clientes.html':     ['Administrador', 'Cajero'],
    'reportes_analisis.html':    ['Administrador', 'Cajero', 'Inventario', 'Auditor'],
    'informes_ventas.html':      ['Administrador', 'Cajero', 'Auditor'],
    'informe_compras.html':      ['Administrador', 'Inventario', 'Auditor'],
    'seguridad_usuarios.html':   ['Administrador'],
  };

  /* ── Helpers ───────────────────────────────────────────────── */
  function getInitials(name) {
    return (name || 'AD').trim().split(/\s+/).map(n => n[0]).join('').slice(0, 2).toUpperCase();
  }
  function firstName(name) {
    return (name || 'Administrador').trim().split(/\s+/)[0];
  }

  /* ── Proper logout: destroy PHP session, then go to login ─── */
  async function logout() {
    try { await fetch(PHP_BASE + '/auth.php?action=logout', { cache: 'no-store' }); } catch {}
    window.location.href = LOGIN_URL;
  }

  /* Expose globally */
  window.InvorixSession = { logout };

  /* ── Session check via PHP ─────────────────────────────────── */
  async function checkSession() {
    try {
      const r = await fetch(PHP_BASE + '/auth.php?action=check', { cache: 'no-store' });
      if (!r.ok) return { ok: false };
      const text = await r.text();
      return JSON.parse(text.replace(/^\uFEFF/, '').trim());
    } catch {
      return { ok: false };
    }
  }

  /* ── Update topbar user elements ───────────────────────────── */
  function updateUserInfo(data) {
    const name     = data.nombre || 'Administrador';
    const role     = data.rol    || 'Usuario';
    const initials = getInitials(name);

    document.querySelectorAll('.user-name').forEach(el   => { el.textContent = name; });
    document.querySelectorAll('.user-role').forEach(el   => { el.textContent = role; });
    document.querySelectorAll('.user-avatar').forEach(el => { el.textContent = initials; });

    const el = id => document.getElementById(id);
    if (el('hubUserName'))   el('hubUserName').textContent   = name;
    if (el('hubUserRole'))   el('hubUserRole').textContent   = role;
    if (el('hubUserAvatar')) el('hubUserAvatar').textContent = initials;
    if (el('hubGreetName'))  el('hubGreetName').textContent  = firstName(name);
  }

  /* ── Hide menu modules not allowed for this role ───────────── */
  function filterMenuModules(rol) {
    document.querySelectorAll('[data-roles]').forEach(el => {
      const allowed = el.getAttribute('data-roles').split(',').map(r => r.trim());
      if (!allowed.includes(rol)) {
        el.style.display = 'none';
      }
    });

    /* Hide section labels that have no visible cards after */
    document.querySelectorAll('.hub-section-label').forEach(label => {
      let sib = label.nextElementSibling;
      while (sib && !sib.classList.contains('hub-section-label')) {
        const grid = sib.querySelectorAll ? sib.querySelectorAll('.hub-module-card') : [];
        const anyVisible = [...grid].some(c => c.style.display !== 'none');
        if (anyVisible) return; /* section has visible cards — keep label */
        sib = sib.nextElementSibling;
      }
      label.style.display = 'none';
    });
  }

  /* ── Notification Bell ─────────────────────────────────────── */
  async function loadNotifications() {
    let alerts = [];
    try {
      const d = await fetch(PHP_BASE + '/api_dashboard.php', { cache: 'no-store' }).then(r => r.json());
      alerts = d.stock_alertas || [];
    } catch {}
    injectBell(alerts);
  }

  function injectBell(alerts) {
    if (document.getElementById('notif-bell-wrap')) return;
    const count    = alerts.length;
    const badgeTxt = count > 9 ? '9+' : String(count);

    const bell = document.createElement('div');
    bell.id = 'notif-bell-wrap';
    bell.className = 'notif-bell-wrap';
    bell.innerHTML = `
      <button class="notif-btn" id="notif-btn" type="button" title="Notificaciones de stock">
        <i class="fas fa-bell"></i>
        ${count > 0 ? `<span class="notif-badge">${badgeTxt}</span>` : ''}
      </button>
      <div class="notif-dropdown" id="notif-dropdown">
        <div class="notif-hdr">
          <span class="notif-hdr-title"><i class="fas fa-bell"></i> Notificaciones</span>
          <span class="notif-hdr-badge">${count} alerta${count !== 1 ? 's' : ''}</span>
        </div>
        <div class="notif-list">
          ${count === 0
            ? `<div class="notif-empty"><i class="fas fa-circle-check"></i><span>Todo en orden &mdash; Sin alertas de stock</span></div>`
            : alerts.slice(0, 10).map(a => `
              <div class="notif-item">
                <div class="notif-item-icon ${a.alerta === 'agotado' ? 'ni-danger' : 'ni-warning'}">
                  <i class="fas ${a.alerta === 'agotado' ? 'fa-ban' : 'fa-triangle-exclamation'}"></i>
                </div>
                <div class="notif-item-body">
                  <div class="notif-item-title">${escHtml(a.nombre)}</div>
                  <div class="notif-item-sub">
                    ${a.alerta === 'agotado'
                      ? 'Producto <strong>sin stock</strong>'
                      : `Stock bajo &middot; <strong>${a.stock}</strong> uds (mín. ${a.stock_minimo})`}
                  </div>
                </div>
              </div>`).join('')
          }
        </div>
        <div class="notif-footer">
          <a href="inventario.html"><i class="fas fa-boxes-stacked"></i> Ir a Inventario</a>
        </div>
      </div>`;

    bell.querySelector('#notif-btn').addEventListener('click', e => {
      e.stopPropagation();
      document.getElementById('notif-dropdown').classList.toggle('open');
    });
    document.addEventListener('click', e => {
      if (!bell.contains(e.target)) document.getElementById('notif-dropdown')?.classList.remove('open');
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') document.getElementById('notif-dropdown')?.classList.remove('open');
    });

    const container = document.querySelector('.hub-topbar-right') || document.querySelector('.topbar-right');
    if (!container) return;
    const before = container.querySelector('.hub-user-info, .topbar-user');
    if (before) container.insertBefore(bell, before); else container.prepend(bell);
  }

  function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  /* ── Main init ─────────────────────────────────────────────── */
  async function runInit() {
    const data = await checkSession();

    /* Login page: redirect to menu if already authenticated */
    if (IS_LOGIN) {
      if (data.ok) window.location.replace(MENU_URL);
      return;
    }

    /* Denied page: show but don't loop */
    if (IS_DENIED) return;

    /* Not authenticated → login */
    if (!data.ok) {
      window.location.replace(LOGIN_URL);
      return;
    }

    /* Role check for current page */
    const allowed = PAGE_PERMISSIONS[PAGE];
    if (allowed && !allowed.includes(data.rol)) {
      window.location.replace(DENIED_URL + '?page=' + encodeURIComponent(PAGE) + '&rol=' + encodeURIComponent(data.rol));
      return;
    }

    updateUserInfo(data);
    filterMenuModules(data.rol);
    loadNotifications();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', runInit);
  } else {
    runInit();
  }

})();

(function () {
  'use strict';

  const PHP_BASE  = '../PHP';
  const IS_LOGIN  = /login\.html/.test(window.location.pathname);
  const LOGIN_URL = 'login.html';
  const MENU_URL  = 'menu_admin.html';

  /* ── Helpers ───────────────────────────────────────────────── */
  function getInitials(name) {
    return (name || 'AD')
      .trim().split(/\s+/)
      .map(n => n[0]).join('').slice(0, 2).toUpperCase();
  }

  function firstName(name) {
    return (name || 'Administrador').trim().split(/\s+/)[0];
  }

  /* ── Session check via PHP ─────────────────────────────────── */
  async function checkSession() {
    try {
      const r = await fetch(PHP_BASE + '/auth.php?action=check', {
        cache: 'no-store',
      });
      if (!r.ok) return { ok: false };
      const text = await r.text();
      return JSON.parse(text.replace(/^\uFEFF/, '').trim());
    } catch {
      return { ok: false };
    }
  }

  /* ── Proper logout: destroy PHP session, then go to login ─── */
  async function logout() {
    try {
      await fetch(PHP_BASE + '/auth.php?action=logout', { cache: 'no-store' });
    } catch { /* ignore network errors */ }
    window.location.href = LOGIN_URL;
  }

  /* Expose globally so onclick handlers can call InvorixSession.logout() */
  window.InvorixSession = { logout };

  /* ── Update topbar user elements ───────────────────────────── */
  function updateUserInfo(data) {
    const name     = data.nombre || 'Administrador';
    const role     = data.rol    || 'Usuario';
    const initials = getInitials(name);

    // ── Inner-page topbar (.topbar)
    document.querySelectorAll('.user-name').forEach(el   => { el.textContent = name; });
    document.querySelectorAll('.user-role').forEach(el   => { el.textContent = role; });
    document.querySelectorAll('.user-avatar').forEach(el => { el.textContent = initials; });

    // ── Hub page (menu_admin.html)
    const el = (id) => document.getElementById(id);
    if (el('hubUserName'))   el('hubUserName').textContent   = name;
    if (el('hubUserRole'))   el('hubUserRole').textContent   = role;
    if (el('hubUserAvatar')) el('hubUserAvatar').textContent = initials;
    if (el('hubGreetName'))  el('hubGreetName').textContent  = firstName(name);
  }

  /* ── Notification Bell ─────────────────────────────────────── */
  async function loadNotifications() {
    let alerts = [];
    try {
      const d = await fetch(PHP_BASE + '/api_dashboard.php', { cache: 'no-store' }).then(r => r.json());
      alerts = d.stock_alertas || [];
    } catch { /* server may be offline */ }
    injectBell(alerts);
  }

  function injectBell(alerts) {
    if (document.getElementById('notif-bell-wrap')) return;

    const count    = alerts.length;
    const items    = alerts.slice(0, 10);
    const badgeTxt = count > 9 ? '9+' : String(count);

    const bell = document.createElement('div');
    bell.id = 'notif-bell-wrap';
    bell.className = 'notif-bell-wrap';
    bell.innerHTML = `
      <button class="notif-btn" id="notif-btn" type="button" title="Notificaciones de stock">
        <i class="fas fa-bell"></i>
        ${count > 0 ? `<span class="notif-badge">${badgeTxt}</span>` : ''}
      </button>
      <div class="notif-dropdown" id="notif-dropdown" role="dialog" aria-label="Notificaciones">
        <div class="notif-hdr">
          <span class="notif-hdr-title"><i class="fas fa-bell"></i> Notificaciones</span>
          <span class="notif-hdr-badge">${count} alerta${count !== 1 ? 's' : ''}</span>
        </div>
        <div class="notif-list">
          ${count === 0
            ? `<div class="notif-empty">
                <i class="fas fa-circle-check"></i>
                <span>Todo en orden &mdash; Sin alertas de stock</span>
               </div>`
            : items.map(a => `
              <div class="notif-item">
                <div class="notif-item-icon ${a.alerta === 'agotado' ? 'ni-danger' : 'ni-warning'}">
                  <i class="fas ${a.alerta === 'agotado' ? 'fa-ban' : 'fa-triangle-exclamation'}"></i>
                </div>
                <div class="notif-item-body">
                  <div class="notif-item-title">${escHtml(a.nombre)}</div>
                  <div class="notif-item-sub">
                    ${a.alerta === 'agotado'
                      ? 'Producto <strong>sin stock</strong>'
                      : `Stock bajo &middot; <strong>${a.stock}</strong> uds (mín. ${a.stock_minimo})`}
                  </div>
                </div>
              </div>`).join('')
          }
        </div>
        <div class="notif-footer">
          <a href="inventario.html"><i class="fas fa-boxes-stacked"></i> Ir a Inventario</a>
        </div>
      </div>`;

    /* Toggle on bell click */
    bell.querySelector('#notif-btn').addEventListener('click', (e) => {
      e.stopPropagation();
      document.getElementById('notif-dropdown').classList.toggle('open');
    });

    /* Close on outside click */
    document.addEventListener('click', (e) => {
      if (!bell.contains(e.target)) {
        const dd = document.getElementById('notif-dropdown');
        if (dd) dd.classList.remove('open');
      }
    });

    /* Close on Escape */
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const dd = document.getElementById('notif-dropdown');
        if (dd) dd.classList.remove('open');
      }
    });

    /* Inject into the right container */
    const hubRight  = document.querySelector('.hub-topbar-right');
    const pageRight = document.querySelector('.topbar-right');
    const container = hubRight || pageRight;
    if (!container) return;

    const before = container.querySelector('.hub-user-info, .topbar-user');
    if (before) {
      container.insertBefore(bell, before);
    } else {
      container.prepend(bell);
    }
  }

  function escHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  /* ── Main init (readyState-safe, no race condition) ────────── */
  async function runInit() {
    const data = await checkSession();

    if (IS_LOGIN) {
      /* Login page: only redirect if session is truly active */
      if (data.ok) window.location.replace(MENU_URL);
      return;
    }

    /* Protected pages: redirect to login if not authenticated */
    if (!data.ok) {
      window.location.replace(LOGIN_URL);
      return;
    }

    updateUserInfo(data);
    loadNotifications();
  }

  /* Safe init: works whether DOM is ready or not */
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', runInit);
  } else {
    runInit();
  }

})();

