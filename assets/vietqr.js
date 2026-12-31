document.querySelectorAll('[data-vietqr]').forEach(element => {
    const qr = qrcode(0, 'M');
    qr.addData(element.dataset.vietqr, 'Byte');
    qr.make();
    element.innerHTML = qr.createSvgTag({cellSize: 5, scalable: true});
});
