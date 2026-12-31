'use strict';
document.querySelectorAll('[data-remaining]').forEach(panel => {
    const code = panel.querySelector('[data-vietqr]');
    const timer = panel.querySelector('[role=timer]');
    const expired = panel.nextElementSibling;
    const start = Date.now();
    const duration = Number(panel.dataset.remaining) * 1000;
    function tick() {
        const elapsed = Math.max(Date.now() - start, performance.now());
        const seconds = Math.ceil((duration - elapsed) / 1000);
        if (seconds <= 0) {
            clearInterval(interval);
            document.removeEventListener('visibilitychange', tick);
            panel.remove();
            expired.hidden = false;
            return;
        }
        timer.textContent = [Math.floor(seconds / 60), seconds % 60].map(n => String(n).padStart(2,'0')).join(':');
    }
    const interval = setInterval(tick, 500);
    document.addEventListener('visibilitychange', tick);
    tick();
    if (panel.isConnected) {
        const qr = qrcode(0, 'M');
        qr.addData(code.dataset.vietqr, 'Byte');
        qr.make();
        code.innerHTML = qr.createSvgTag({cellSize: 5, scalable: true});
    }
});
const payment = new URLSearchParams(location.search).get('payment');
if (payment) {
    const section = [...document.querySelectorAll('.qr-payment')]
        .find(el => el.dataset.order === payment || el.id === 'pay-' + payment);
    section?.scrollIntoView({block:'center'});
}
window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
});
