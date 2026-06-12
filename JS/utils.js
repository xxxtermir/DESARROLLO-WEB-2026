/* InvorixTech — Shared toast helper */
function toast(msg, type = 'i', duration = 3200) {
  const wrap = document.getElementById('toastWrap');
  if (!wrap) return;
  const t = document.createElement('div');
  t.className = 'toast-msg ' + type;
  const icons = { s: 'fa-circle-check', e: 'fa-circle-xmark', i: 'fa-circle-info' };
  t.innerHTML = `<i class="fas ${icons[type] || icons.i}"></i><span>${msg}</span>`;
  wrap.appendChild(t);
  setTimeout(() => t.remove(), duration);
}
