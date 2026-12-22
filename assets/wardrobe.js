'use strict';
(() => {
  const wardrobe = document.querySelector('.wardrobe');
  if (!wardrobe) return;

  const items = [...wardrobe.querySelectorAll('.wardrobe-item')];
  const scroll = wardrobe.querySelector('.wardrobe-scroll');
  const shop = wardrobe.querySelector('.wardrobe-shop');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let selected = items.findIndex(item => item.classList.contains('is-selected'));

  function select(index, center = false) {
    window.clearTimeout(centerTimer);
    selected = (index + items.length) % items.length;
    for (const [itemIndex, item] of items.entries()) {
      const active = itemIndex === selected;
      item.classList.toggle('is-selected', active);
      if (active) item.setAttribute('aria-current', 'true');
      else item.removeAttribute('aria-current');
    }
    const item = items[selected];
    wardrobe.querySelector('.wardrobe-name').textContent = item.dataset.name;
    wardrobe.querySelector('.wardrobe-brand').textContent = item.dataset.brand;
    wardrobe.querySelector('.wardrobe-price').textContent = item.dataset.price;
    wardrobe.querySelector('.wardrobe-stock').textContent = item.dataset.stock;
    shop.href = item.href;
    if (center) {
      // Measure after the slots have settled so the selected shirt stays in view.
      centerTimer = window.setTimeout(() => {
        const itemBounds = item.getBoundingClientRect();
        const scrollBounds = scroll.getBoundingClientRect();
        scroll.scrollTo({
          left: scroll.scrollLeft + itemBounds.left - scrollBounds.left + itemBounds.width / 2 - scroll.clientWidth / 2,
          behavior: reducedMotion.matches ? 'instant' : 'smooth'
        });
      }, reducedMotion.matches ? 0 : 420);
    }
  }

  let centerTimer;
  wardrobe.classList.add('wardrobe-ready');
  items.forEach((item, index) => {
    let selectingTouch = false;
    item.addEventListener('pointerenter', event => {
      if (event.pointerType === 'mouse') select(index);
    });
    item.addEventListener('pointerdown', event => {
      selectingTouch = event.pointerType !== 'mouse' && index !== selected;
    });
    item.addEventListener('focus', () => select(index, true));
    item.addEventListener('click', event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      // Touch focus can select the shirt before the click reaches this handler.
      if (selectingTouch || index !== selected) {
        event.preventDefault();
        selectingTouch = false;
        select(index, true);
      }
    });
    item.addEventListener('keydown', event => {
      let next;
      if (event.key === 'ArrowRight') next = (index + 1) % items.length;
      if (event.key === 'ArrowLeft') next = (index - 1 + items.length) % items.length;
      if (event.key === 'Home') next = 0;
      if (event.key === 'End') next = items.length - 1;
      if (next === undefined) return;
      event.preventDefault();
      items[next].focus({ preventScroll: true });
    });
  });
  wardrobe.querySelectorAll('[data-wardrobe-step]').forEach(button => {
    button.hidden = false;
    button.addEventListener('click', () => select(selected + Number(button.dataset.wardrobeStep), true));
  });
  select(selected, true);
  if ('ResizeObserver' in window) {
    const resize = new ResizeObserver(() => select(selected, true));
    resize.observe(scroll);
  }
})();
