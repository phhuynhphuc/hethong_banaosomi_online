'use strict';
(() => {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (!reducedMotion.matches && 'IntersectionObserver' in window && Element.prototype.animate) {
    const reveal = new IntersectionObserver(entries => {
      for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        reveal.unobserve(entry.target);
        if (reducedMotion.matches || entry.target.contains(document.activeElement)) continue;
        entry.target.animate([
          { opacity: 0.65, transform: 'translateY(12px)' },
          { opacity: 1, transform: 'translateY(0)' }
        ], { duration: 400, easing: 'ease-out' });
      }
    });
    document.querySelectorAll('.product-card, .category-picks, .quality-band, .stat-card').forEach(card => reveal.observe(card));
  }

  const success = document.querySelector('.flash.success');
  if (success) window.setTimeout(() => success.remove(), 5500);

  const fallbackImage = document.body.dataset.fallbackImage;
  document.querySelectorAll('img').forEach(img => {
    const useFallback = () => {
      if (fallbackImage && img.getAttribute('src') !== fallbackImage) img.src = fallbackImage;
    };
    img.addEventListener('error', useFallback);
    if (img.complete && !img.naturalWidth) useFallback();
  });

  const checkout = document.getElementById('place-order');
  if (checkout) {
    const updateCheckout = () => {
      const bank = checkout.elements.payment_method.value === 'vietqr';
      document.getElementById('qr-hint').hidden = !bank;
      document.querySelector('button[form="place-order"]').textContent =
        bank ? 'Đặt hàng và quét mã QR ↗' : 'Đặt hàng ↗';
    };
    checkout.elements.payment_method.addEventListener('change', updateCheckout);
    updateCheckout();
  }

  const buyForm = document.querySelector('.buy-form');
  if (buyForm) {
    const quantity = buyForm.elements.quantity;
    const price = document.querySelector('.detail-price');
    const note = buyForm.querySelector('.size-stock-note');
    const updateSize = () => {
      const size = buyForm.querySelector('[name="variant_id"]:checked');
      if (!size) return;
      const stock = Number(size.dataset.stock);
      quantity.max = Math.min(stock, 30);
      if (Number(quantity.value) > Number(quantity.max)) quantity.value = quantity.max;
      price.textContent = size.dataset.price;
      note.textContent = `Size ${size.dataset.size} còn ${stock} chiếc.`;
    };
    buyForm.querySelectorAll('[name="variant_id"]').forEach(size => size.addEventListener('change', updateSize));
    updateSize();
    const badge = document.querySelector('.cart-badge');
    const feedback = buyForm.querySelector('.cart-feedback');
    const submit = buyForm.querySelector('[type=submit]');
    if (badge) buyForm.addEventListener('submit', async event => {
      event.preventDefault();
      if (submit.disabled) return;
      const data = new FormData(buyForm);
      data.set('ajax', '1');
      submit.disabled = true;
      feedback.textContent = '';
      try {
        const response = await fetch(buyForm.getAttribute('action'), {method:'POST', body:data});
        if (response.redirected) {
          location.assign(response.url);
          return;
        }
        if (response.status === 419 || response.status === 403) {
          location.reload();
          return;
        }
        const result = await response.json();
        feedback.classList.toggle('failed', !response.ok);
        if (!response.ok) {
          feedback.textContent = result.error;
          return;
        }
        badge.textContent = result.count;
        badge.hidden = false;
        if (!reducedMotion.matches && badge.animate) {
          badge.animate([{transform:'scale(.7)'},{transform:'scale(1.3)'},{transform:'scale(1)'}], 350);
        }
        feedback.textContent = 'Đã thêm vào giỏ hàng.';
      } catch {
        feedback.classList.add('failed');
        feedback.textContent = 'Chưa thể xác nhận. Bạn hãy kiểm tra giỏ hàng trước khi thử lại.';
      } finally {
        submit.disabled = false;
      }
    });
  }
  if (document.querySelector('.cart-badge')) {
    window.addEventListener('pageshow', event => {
      if (event.persisted) location.reload();
    });
  }
  const selectAll = document.getElementById('select-all');
  if (selectAll) {
    const orders = [...document.querySelectorAll('input[name="order_ids[]"]')];
    const syncSelection = () => {
      const count = orders.filter(box => box.checked).length;
      selectAll.checked = orders.length > 0 && count === orders.length;
      selectAll.indeterminate = count > 0 && count < orders.length;
    };
    selectAll.disabled = orders.length === 0;
    selectAll.addEventListener('change', () => orders.forEach(box => { box.checked = selectAll.checked; }));
    orders.forEach(box => box.addEventListener('change', syncSelection));
    syncSelection();
  }

  const file = document.getElementById('image-file');
  const target = document.getElementById('image-path');
  const uploadStatus = document.getElementById('image-upload-status');
  if (file && target && uploadStatus) file.addEventListener('change', async () => {
    const image = file.files && file.files[0];
    if (!image) return;
    if (image.size > 3 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(image.type)) {
      uploadStatus.textContent = 'Vui lòng chọn ảnh JPG, PNG hoặc WebP không quá 3 MB.';
      file.value = '';
      return;
    }
    const submit = file.form.querySelector('button[type="submit"], button:not([type])');
    const preventSubmit = event => event.preventDefault();
    file.form.addEventListener('submit', preventSubmit);
    file.disabled = true;
    target.readOnly = true;
    submit.disabled = true;
    uploadStatus.textContent = 'Đang tải ảnh…';
    const form = new FormData(); form.append('image', image);
    try {
      const response = await fetch('upload.php', {method: 'POST', body: form, headers: {'X-CSRF-Token': file.form.elements._csrf.value}});
      if (response.redirected) throw new Error('Phiên làm việc hết hạn. Vui lòng đăng nhập lại.');
      const data = await response.json();
      if (!response.ok || !data.path) throw new Error(data.error || 'Không tải được ảnh.');
      target.value = data.path;
      uploadStatus.textContent = 'Đã tải ảnh.';
    } catch (error) {
      uploadStatus.textContent = error.message;
      file.value = '';
    } finally {
      file.form.removeEventListener('submit', preventSubmit);
      file.disabled = false;
      target.readOnly = false;
      submit.disabled = false;
    }
  });

  const chart = document.querySelector('.chart-plot');
  if (chart) {
    const tooltip = chart.querySelector('.chart-tooltip');
    chart.querySelectorAll('.bar').forEach(bar => {
      const show = () => { if (tooltip) { tooltip.textContent = bar.title; tooltip.classList.add('visible'); } };
      const hide = () => tooltip?.classList.remove('visible');
      bar.addEventListener('mouseenter', show); bar.addEventListener('focus', show);
      bar.addEventListener('mouseleave', hide); bar.addEventListener('blur', hide);
    });
  }

  const list = document.getElementById('message-list');
  const form = document.getElementById('chat-form');
  if (!list || !form) return;
  const cid = list.dataset.conversation;
  let lastId = Number(list.dataset.after || 0);
  const mine = Number(document.body.dataset.userId || 0);
  let pendingPoll;
  const poll = () => pendingPoll ??= loadMessages().finally(() => { pendingPoll = null; });
  async function loadMessages() {
    try {
      const response = await fetch(`index.php?page=chat_poll&id=${encodeURIComponent(cid)}&after=${lastId}`, {headers: {'Accept':'application/json'}});
      if (!response.ok || response.redirected) return;
      const rows = await response.json();
      const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 60;
      for (const message of rows) {
        if (Number(message.id) <= lastId) continue;
        const row = document.createElement('div'); row.className = `message-row ${Number(message.sender_id) === mine ? 'mine' : ''}`;
        const author = document.createElement('span'); author.className = 'message-author'; author.textContent = message.full_name;
        const bubble = document.createElement('div'); bubble.className = 'message-bubble'; bubble.textContent = message.body;
        const time = document.createElement('time'); time.textContent = message.created_at.slice(11, 16);
        row.append(author,bubble,time); row.classList.add('message-new'); list.append(row); lastId = Number(message.id);
      }
      if (rows.length && nearBottom) list.scrollTop = list.scrollHeight;
    } catch (_) { /* retry on next poll */ }
  }
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const input = form.querySelector('[name="body"]'); if (!input.value.trim()) return;
    const button = form.querySelector('button'); button.disabled = true;
    try {
      const data = new FormData(form); data.append('ajax', '1');
      const response = await fetch('index.php', {method:'POST', body:data, headers:{'Accept':'application/json'}});
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.error || 'Không gửi được tin nhắn.');
      input.value = ''; await poll();
    } catch (error) { alert(error.message); }
    finally { button.disabled = false; input.focus(); }
  });
  list.scrollTop = list.scrollHeight;
  poll(); window.setInterval(() => { if (!document.hidden) poll(); }, 2500);
})();
