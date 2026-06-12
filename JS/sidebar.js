/* shared sidebar renderer */
(function () {
  const current = location.pathname.split('/').pop();

  const items = [
    { type: 'section', label: 'Principal' },
    { type: 'link', href: 'menu_admin.html',          icon: 'fa-home',                label: 'Dashboard' },
    { type: 'section', label: 'Operaciones' },
    { type: 'link', href: 'inventario.html',           icon: 'fa-boxes-stacked',       label: 'Inventario' },
    { type: 'link', href: 'gestion_ventas.html',       icon: 'fa-cash-register',       label: 'Gestión de Ventas' },
    { type: 'link', href: 'facturacion_finanzas.html', icon: 'fa-file-invoice-dollar', label: 'Facturación' },
    { type: 'link', href: 'gestion_clientes.html',     icon: 'fa-users',               label: 'Clientes' },
    { type: 'divider' },
    { type: 'section', label: 'Reportes' },
    { type: 'link', href: 'reportes_analisis.html',    icon: 'fa-chart-bar',           label: 'Reportes y Análisis' },
    { type: 'link', href: 'informes_ventas.html',      icon: 'fa-chart-line',          label: 'Informe de Ventas' },
    { type: 'link', href: 'informe_compras.html',      icon: 'fa-cart-flatbed',        label: 'Informe de Compras' },
    { type: 'divider' },
    { type: 'section', label: 'Sistema' },
    { type: 'link', href: 'seguridad_usuarios.html',   icon: 'fa-shield-halved',       label: 'Seguridad &amp; Usuarios' },
  ];

  const nav = items.map(item => {
    if (item.type === 'section') return `<div class="sidebar-section-label">${item.label}</div>`;
    if (item.type === 'divider') return '<div class="nav-divider"></div>';
    const active = current === item.href ? ' active' : '';
    return `<a href="${item.href}" class="${active}"><i class="fas ${item.icon}"></i> ${item.label}</a>`;
  }).join('');

  const html = `
  <aside class="sidebar" id="appSidebar">
    <a href="menu_admin.html" class="sidebar-brand">
      <div class="brand-icon"><i class="fas fa-store"></i></div>
      <div>
        <div class="brand-text">InvorixTech</div>
        <span class="brand-sub">Sistema POS v2.0</span>
      </div>
    </a>
    <nav class="sidebar-nav">
      ${nav}
    </nav>
    <div class="sidebar-footer">
      <a href="login.html" onclick="return confirm('¿Cerrar sesión?')">
        <i class="fas fa-right-from-bracket"></i> Cerrar Sesión
      </a>
    </div>
  </aside>
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>`;

  const target = document.getElementById('sidebar-placeholder');
  if (target) target.outerHTML = html;

  // Inject mobile hamburger button into topbar
  const topbarTitle = document.querySelector('.topbar-title');
  if (topbarTitle) {
    const btn = document.createElement('button');
    btn.className = 'btn-sidebar-toggle';
    btn.setAttribute('aria-label', 'Abrir menú');
    btn.innerHTML = '<i class="fas fa-bars"></i>';
    btn.addEventListener('click', toggleSidebar);
    topbarTitle.insertBefore(btn, topbarTitle.firstChild);
  }

  window.toggleSidebar = function () {
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('show');
  };

  window.closeSidebar = function () {
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('show');
  };
})();
