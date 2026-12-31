'use strict';
(() => {
  const main = document.querySelector('#shirt-main');
  const name = main.alt;
  const thumbs = [...document.querySelectorAll('.shirt-thumbs button')];
  let current = 0;
  function show(index) {
    current = (index + thumbs.length) % thumbs.length;
    const selected = thumbs[current];
    main.src = selected.querySelector('img').src;
    main.alt = name + ' · ' + selected.textContent.trim();
    document.querySelector('.detail-photo-note').textContent =
      '0' + (current + 1) + ' / 0' + thumbs.length + ' · ' + selected.textContent.trim();
    thumbs.forEach(b => b.setAttribute('aria-pressed', String(b === selected)));
  }
  thumbs.forEach((button,i) => button.addEventListener('click', () => show(i)));
  if (thumbs.length) {
    let start;
    main.addEventListener('touchstart', e => { start = e.touches[0].clientX; }, {passive:true});
    main.addEventListener('touchend', e => {
      const dx = e.changedTouches[0].clientX - start;
      if (Math.abs(dx) > 50) show(current - Math.sign(dx));
    });
  }
  const form = document.querySelector('.fit-search');
  const apply = form.querySelector('.fit-apply');
  const options = [...document.querySelectorAll('.size-choice input')];
  const specs = document.querySelectorAll('[data-fit]');
  function highlight(size) {
    specs.forEach(row => row.classList.toggle('fit-active', row.dataset.fit === size));
  }
  options.forEach(input => input.addEventListener('change', () => highlight(input.dataset.size)));
  highlight(options.find(input => input.checked)?.dataset.size);
  const clear = () => {
    apply.hidden = true;
    form.querySelector('output').textContent = 'Nhập số đo để tra lại size.';
    document.querySelector('.fit-map .fit-active')?.classList.remove('fit-active');
    highlight(options.find(input => input.checked)?.dataset.size);
  };
  form.addEventListener('input', clear);
  form.addEventListener('submit', event => {
    event.preventDefault();
    clear();
    const column = [...document.querySelectorAll('.fit-map thead [data-min]')]
      .filter(th => Number(th.dataset.min) <= form.elements.height.valueAsNumber).length;
    const row = [...document.querySelectorAll('.fit-map tbody tr')]
      .filter(tr => Number(tr.dataset.min) <= form.elements.weight.valueAsNumber).pop();
    const cell = row.cells[column];
    const size = cell.textContent.trim();
    cell.classList.add('fit-active');
    highlight(size);
    const option = options.find(input => input.dataset.size === size);
    const available = option && !option.disabled;
    form.querySelector('output').textContent = 'Gợi ý size ' + size +
      (available ? ' · Còn ' + option.dataset.stock + ' chiếc' : ' · Mẫu này hiện chưa có hàng ở size này.');
    apply.hidden = !available;
    apply.textContent = 'Chọn ' + size + ' ↑';
    apply.onclick = () => {
      if (!available) return;
      option.click();
      option.focus({preventScroll:true});
      option.closest('.buy-form').scrollIntoView({block:'center'});
    };
  });
})();
