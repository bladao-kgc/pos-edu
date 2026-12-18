// public/assets/js/app.js — hành vi dùng chung: sidebar, toast, dialog, xác nhận, đếm tiền
(function () {
  'use strict';

  // Thanh bên trên thiết bị nhỏ
  const navToggle = document.querySelector('[data-nav-toggle]');
  if (navToggle) {
    const setNav = (open) => {
      document.body.classList.toggle('nav-open', open);
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    const isOpen = () => document.body.classList.contains('nav-open');
    navToggle.addEventListener('click', () => setNav(!isOpen()));
    document.addEventListener('click', (e) => {
      if (!isOpen()) return;
      const sb = document.querySelector('.sidebar');
      if (sb && !sb.contains(e.target) && !navToggle.contains(e.target)) setNav(false);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen()) { setNav(false); navToggle.focus(); }
    });
    // Đóng ngăn kéo sau khi chọn mục menu (điều hướng)
    document.querySelectorAll('.sidebar a').forEach((a) => {
      a.addEventListener('click', () => setNav(false));
    });
    // Nếu xoay ngang / vào màn lớn thì trả về trạng thái mặc định
    const mq = window.matchMedia('(min-width: 961px)');
    mq.addEventListener?.('change', (ev) => { if (ev.matches) setNav(false); });
  }
  document.querySelectorAll('[data-nav-close]').forEach((btn) => {
    btn.addEventListener('click', () => document.body.classList.remove('nav-open'));
  });
  // Đóng ngăn kéo bằng nút Back của Android/iOS (lịch sử trình duyệt)
  window.addEventListener('popstate', () => {
    if (document.body.classList.contains('nav-open')) document.body.classList.remove('nav-open');
  });

  // Tự động ẩn toast sau 4 giây
  document.querySelectorAll('.toast').forEach((el) => {
    const close = () => { el.style.opacity = '0'; el.style.transform = 'translateY(-6px)'; setTimeout(() => el.remove(), 180); };
    el.querySelector('[data-dismiss]')?.addEventListener('click', close);
    setTimeout(close, 4500);
  });

  // Dialog: mở/đóng
  document.querySelectorAll('[data-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const dlg = document.getElementById(btn.getAttribute('data-open'));
      if (!dlg) return;
      if (btn.dataset.fill) {
        try {
          const fill = JSON.parse(btn.dataset.fill);
          Object.entries(fill).forEach(([name, value]) => {
            const input = dlg.querySelector(`[name="${name}"]`);
            if (input) input.value = value;
            dlg.querySelectorAll(`[data-bind="${name}"]`).forEach((n) => { n.textContent = value; });
          });
        } catch (err) { /* ignore malformed fill */ }
      }
      if (typeof dlg.showModal === 'function') dlg.showModal();
      else dlg.setAttribute('open', '');
      // iOS Safari: cuộn nội dung dialog, khóa nền phía sau
      document.body.classList.add('dlg-open');
      dlg.addEventListener('close', () => document.body.classList.remove('dlg-open'), { once: true });
      const first = dlg.querySelector('input:not([type=hidden]), select, textarea');
      if (first) setTimeout(() => first.focus({ preventScroll: true }), 40);
    });
  });
  document.querySelectorAll('dialog.modal [data-close]').forEach((btn) => {
    btn.addEventListener('click', () => btn.closest('dialog').close());
  });
  document.querySelectorAll('dialog.modal').forEach((dlg) => {
    dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
    dlg.querySelectorAll('form[data-confirm]').forEach(bindConfirm);
  });

  // Xác nhận trước khi gửi form nguy hiểm
  function bindConfirm(form) {
    if (form.dataset.bound === '1') return;
    form.dataset.bound = '1';
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm');
      if (msg && !window.confirm(msg)) e.preventDefault();
    });
  }
  document.querySelectorAll('form[data-confirm]').forEach(bindConfirm);

  // Chống gửi trùng: khoá nút submit khi form đang gửi
  document.querySelectorAll('form[data-once]').forEach((form) => {
    form.addEventListener('submit', () => {
      if (form.dataset.sent === '1') return;
      form.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = true; b.classList.add('is-loading'); });
      form.dataset.sent = '1';
    });
  });

  // Tự gửi form khi đổi bộ lọc
  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => el.closest('form').submit());
  });

  // Tìm kiếm thực đơn tức thời
  const search = document.querySelector('[data-menu-search]');
  if (search) {
    search.addEventListener('input', () => {
      const q = search.value.trim().toLowerCase();
      document.querySelectorAll('[data-menu-card]').forEach((card) => {
        const text = card.dataset.menuCard.toLowerCase();
        card.classList.toggle('hidden', q !== '' && !text.includes(q));
      });
    });
  }

  // Lọc thực đơn theo danh mục
  document.querySelectorAll('[data-cat]').forEach((chip) => {
    chip.addEventListener('click', () => {
      const cat = chip.getAttribute('data-cat');
      document.querySelectorAll('[data-cat]').forEach((c) => c.classList.toggle('active', c === chip));
      document.querySelectorAll('[data-menu-card]').forEach((card) => {
        card.classList.toggle('hidden', cat !== 'all' && card.dataset.cat !== cat);
      });
    });
  });

  // Đếm tiền mặt: cộng nhanh các tờ tiền
  const cashCalc = document.querySelector('[data-cash-calc]');
  if (cashCalc) {
    const target = document.querySelector(cashCalc.getAttribute('data-cash-calc'));
    cashCalc.querySelectorAll('[data-note]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!target) return;
        target.value = String((parseInt(target.value || '0', 10) || 0) + parseInt(btn.dataset.note, 10));
        target.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
    cashCalc.querySelector('[data-clear]')?.addEventListener('click', () => {
      if (target) { target.value = ''; target.dispatchEvent(new Event('input', { bubbles: true })); }
    });
  }

  // Tính tiền thối khi nhập tiền khách đưa
  const cashReceived = document.querySelector('[data-cash-received]');
  const cashChange = document.querySelector('[data-cash-change]');
  if (cashReceived && cashChange) {
    const total = parseFloat(cashReceived.dataset.total || '0');
    const update = () => {
      const got = parseFloat(cashReceived.value || '0');
      const change = got - total;
      cashChange.textContent = change >= 0
        ? (change === 0 ? '0' : new Intl.NumberFormat('vi-VN').format(change)) + ' ₫'
        : 'Thiếu ' + new Intl.NumberFormat('vi-VN').format(Math.abs(change)) + ' ₫';
      cashChange.classList.toggle('text-red', change < 0);
    };
    cashReceived.addEventListener('input', update);
    update();
  }

  // Đồng hồ thanh trạng thái
  const clock = document.querySelector('[data-clock]');
  if (clock) {
    const tick = () => {
      const d = new Date();
      clock.textContent = d.toLocaleTimeString('vi-VN', { hour12: false }) + ' · ' + d.toLocaleDateString('vi-VN');
    };
    tick();
    setInterval(tick, 1000);
  }

  // Đổi ngôn ngữ
  document.querySelectorAll('[data-set-lang]').forEach((a) => {
    a.addEventListener('click', () => {
      // để trình duyệt tự điều hướng; không chặn
    });
  });
})();