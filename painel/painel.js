/* Painel de leads: confirmações e QR Code da verificação em duas etapas (fora do HTML por causa da CSP). */
document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
document.querySelectorAll('[data-qr]').forEach(el => {
  if (typeof qrcode !== 'function' || !el.dataset.qr) return;
  const q = qrcode(0, 'M'); q.addData(el.dataset.qr); q.make();
  el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
});
