<?php
declare(strict_types=1);
header('Cache-Control: no-store');
?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <title>مدیریت | Premium Viewer</title>
  <link href="../assets/favicon.svg" rel="icon" type="image/svg+xml">
  <link rel="stylesheet" href="panel.css?v=<?=filemtime(__DIR__.'/panel.css')?>">
  <link rel="stylesheet" href="../assets/ui-handler.min.css?v=3.2.9">
  <script src="../assets/viewer-toast.js?v=3.2.9"></script>
  <link rel="stylesheet" href="../assets/brand.css?v=3.2.9">
  <link rel="stylesheet" href="../assets/icons.css?v=3.2">
  <script src="../assets/boot.js?v=3.2"></script>
</head>
<body dir="rtl">
  <section id="login-view" class="login-view">
    <form id="login-form" class="login-card">
      <div class="brand-mark"><svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10.49 2.23 5.5 4.11c-1.15.43-2.09 1.79-2.09 3.01v7.43c0 1.18.78 2.73 1.73 3.44l4.3 3.21c1.41 1.06 3.73 1.06 5.14 0l4.3-3.21c.95-.71 1.73-2.26 1.73-3.44V7.12c0-1.23-.94-2.59-2.09-3.02l-4.99-1.87c-.85-.31-2.21-.31-3.04 0Z"/><path d="M12 12.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM12 12.5v3"/></svg></div>
      <div class="login-title">
        <h1>ورود به مدیریت</h1>
        <p>لایو بوردها و فایل‌های خود را مدیریت کنید.</p>
      </div>
      <div class="field">
        <label for="username">نام کاربری</label>
        <input id="username" autocomplete="username" placeholder="نام کاربری">
      </div>
      <div class="field">
        <label for="password">رمز عبور</label>
        <input id="password" type="password" autocomplete="current-password" placeholder="رمز عبور">
      </div>
      <button id="login-btn" class="button-primary" type="submit"><i class="bi bi-box-arrow-in-left"></i> ورود به پنل</button>
      <div id="login-status" class="toast"></div>
    </form>
  </section>

  <section id="panel-view" class="panel-shell hidden">
    <header class="mast"><div><img src="../assets/premium.webp" width="42" height="42" alt=""> پریمیوم ویور</div>
      <button id="panel-theme" aria-label="تغییر پوسته"><i class="bi bi-moon"></i></button></header>
    <aside class="sidebar">
      <nav class="nav-list" aria-label="راهبری مدیریت">
        <button id="nav-docs" class="nav-item is-active"><svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 7v10c0 3-1.5 5-5 5H8c-3.5 0-5-2-5-5V7c0-3 1.5-5 5-5h8c3.5 0 5 2 5 5Z"/><path d="M14.5 4.5v2c0 1.1.9 2 2 2h2M8 13h4M8 17h8"/></svg> لایو بوردها</button>
        <button id="nav-files" class="nav-item"><svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="m21.67 14.3-.4 5c-.15 1.53-.27 2.7-2.98 2.7H5.71C3 22 2.88 20.83 2.73 19.3l-.4-5c-.08-.83.18-1.6.65-2.19l.02-.02C3.55 11.42 4.38 11 5.31 11h13.38c.93 0 1.75.42 2.29 1.07.01.01.02.02.02.03.49.59.76 1.36.67 2.2Z"/><path d="M3.5 11.43V6.28c0-3.4.85-4.25 4.25-4.25h1.27c1.27 0 1.56.38 2.04 1.02l1.27 1.7c.32.42.51.68 1.36.68h2.55c3.4 0 4.25.85 4.25 4.25v1.79M9.43 17h5.14"/></svg> مدیریت فایل‌ها</button>
        <button id="nav-analytics" class="nav-item"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="2" y="2" width="20" height="20" rx="6"/><path d="M7 16v-4m5 4V7m5 9v-6"/></svg> آمار و پایش</button>
      </nav>
      <div class="sidebar-footer">
        <a class="link-button" href="../" target="_blank" rel="noopener"><i class="bi bi-house"></i> ویرایشگر</a>
        <button id="logout-btn"><i class="bi bi-box-arrow-right"></i> خروج</button>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div class="page-title">
          <h1>لایو بوردها</h1>
          <p>دسترسی نمایش و ویرایش هر لایو بورد را مدیریت کنید.</p>
        </div>
        <div class="topbar-actions">
          <button id="reload-btn"><i class="bi bi-arrow-clockwise"></i> به‌روزرسانی</button>
          <button id="create" class="button-primary"><i class="bi bi-plus-lg"></i> لایو بورد جدید</button>
        </div>
      </header>

      <div id="panel-status" role="status" class="toast"></div>
      <section id="docs">
      <section class="stats-grid"  aria-label="آمار لایو بوردها">
        <div class="stat-card"><span>تعداد اسناد</span><strong id="stat-total">0</strong></div>
        <div class="stat-card"><span>فعال</span><strong id="stat-active">0</strong></div>
        <div class="stat-card"><span>متوقف</span><strong id="stat-paused">0</strong></div>
        <div class="stat-card"><span>حجم کل</span><strong id="stat-bytes">0</strong></div>
      </section>

      <section class="toolbar">
        <div class="search-box">
          <i class="bi bi-search"></i>
          <input id="search-input" type="search" placeholder="جستجو در عنوان، شناسه یا متن...">
        </div>
        <select id="doc-sort" aria-label="مرتب‌سازی اسناد">
          <option value="new">تازه‌ترین لایو بورد</option><option value="old">قدیمی‌ترین لایو بورد</option>
          <option value="updated">آخرین ویرایش</option><option value="title">عنوان</option><option value="size">بیشترین حجم</option>
        </select>
        <div class="filter-group">
          <button class="filter-button is-active" data-filter="all">همه</button>
          <button class="filter-button" data-filter="active">فعال</button>
          <button class="filter-button" data-filter="paused">متوقف</button>
        </div>
      </section>


      <section id="doc-list" class="doc-list" aria-live="polite"></section>
      </section>
      <section id="analytics" hidden>
        <div class="metrics-controls">
          <select id="period" aria-label="بازه"><option value="1">امروز</option><option value="7" selected>۷ روز اخیر</option><option value="30">۳۰ روز اخیر</option><option value="90">۹۰ روز اخیر</option></select>
          <select id="metric-doc" aria-label="لایو بورد"></select>
          <select id="metric-mode" aria-label="نوع استفاده"><option value="">همهٔ دسترسی‌ها</option><option value="view">فقط نمایش</option><option value="edit">ویرایش</option></select>
          <input id="metric-visitor" type="search" dir="ltr" placeholder="شناسهٔ مرورگر" aria-label="شناسهٔ مرورگر">
          <button type="button" class="button-danger" id="reset-metrics">صفر کردن همهٔ گزارش‌ها</button>
          <button id="csv">خروجی گزارش</button>
          <label><input type="checkbox" id="monitor"> پایش هر ۳۰ ثانیه</label>
          <span id="as-of"></span>
        </div>
        <div id="metrics"></div>
        <p>زمان فعال تقریبی است. پس از ۹۰ ثانیه بی‌تعامل بودن، محاسبه متوقف می‌شود. شناسه‌ها مربوط به مرورگر هستند و با پاک‌کردن داده‌های سایت تغییر می‌کنند. آمار لینک‌های اشتراکی سرور از زمان نصب، تا ۹۰ روز براساس زمان تهران نگهداری می‌شود.</p>
      </section>
      <section id="files" hidden>
        <div class="stats-grid">
          <div class="stat-card"><span>فضای اشغال‌شده</span><strong id="file-size" dir="ltr">–</strong></div>
          <div class="stat-card"><span>تعداد فایل‌ها</span><strong id="file-count">–</strong></div>
          <div class="stat-card"><span>حجم انتخاب‌شده</span><strong id="selected-size" dir="ltr">–</strong></div>
        </div>
        <div class="toolbar">
          <label class="search-box"><i class="bi bi-search"></i><input id="file-search" type="search" placeholder="جست‌وجوی نام یا پسوند فایل"></label>
          <select id="sort" aria-label="مرتب‌سازی">
            <option value="date">جدیدترین</option><option value="old">قدیمی‌ترین</option>
            <option value="bytes">بزرگ‌ترین</option><option value="small">کوچک‌ترین</option>
            <option value="name">نام فایل</option><option value="ext">نوع فایل</option>
          </select>
          <button id="remove" class="button-danger" disabled>حذف انتخاب‌شده‌ها</button>
        </div>
        <div class="file-card">
          <label class="select-all"><input id="all" type="checkbox"> انتخاب همهٔ نتایج <span id="results"></span></label>
          <div id="file-list" aria-live="polite"></div>
        </div>
      </section>
    </main>
  </section>

  <dialog id="settings">
    <form id="settings-form">
      <header><h2>تنظیمات نمایش</h2><button type="button" aria-label="بستن" data-close><i class="bi bi-x-lg"></i></button></header>
      <p>زمان‌ها به وقت تهران هستند و فقط روی لینک نمایش اعمال می‌شوند.</p>
      <div class="dates"><div id="starts"></div><div id="ends"></div></div>
      <div id="calendar" hidden></div>
      <label class="field">رمز چهاررقمی<input id="pin" inputmode="numeric" autocomplete="new-password" type="password" maxlength="4" dir="ltr"></label>
      <label id="clear-pin"><input type="checkbox"> حذف رمز فعلی</label>
      <button class="button-primary">ذخیره تنظیمات</button>
    </form>
  </dialog>
  <dialog id="new-doc">
    <form id="new-form">
      <header><h2>ساخت لایو بورد</h2><button type="button" data-close aria-label="بستن"><i class="bi bi-x-lg"></i></button></header>
      <select id="draft" aria-label="انتخاب برگهٔ محلی"><option value="">ورود از برگه‌های همین مرورگر</option></select>
      <input id="new-title" placeholder="عنوان لایو بورد" required maxlength="100">
      <textarea id="new-content" rows="8" placeholder="متن مارک‌داون را بنویسید یا اینجا بچسبانید."></textarea>
      <label class="field">یا از فایل مارک‌داون وارد کنید<input type="file" id="new-file" accept=".md,.markdown,.txt"></label>
      <button class="button-primary">ساخت لایو بورد و لینک‌ها</button>
    </form>
  </dialog>
  <script>
    const apiBase = '../api/panel-share.php';
    const state = { documents: [], filter: 'all', query: '' };

    const loginView = document.getElementById('login-view');
    const panelView = document.getElementById('panel-view');
    const docList = document.getElementById('doc-list');
    const panelStatus = document.getElementById('panel-status');
    const loginStatus = document.getElementById('login-status');
    const searchInput = document.getElementById('search-input');

    function setToast(el, message, type) {
      if (message && (type === 'ok' || type === 'error')) {
        window.toast[type === 'ok' ? 'success' : 'error'](message);
        message = '';
      }
      el.textContent = message || '';
      el.classList.toggle('is-error', type === 'error');
      el.classList.toggle('is-ok', type === 'ok');
    }

    async function api(action, body, quiet=false) {
      const release = quiet ? ()=>{} : Viewer.busy();
      try {
      const response = await fetch(action === 'create' ? '../api/share.php?action=save' : apiBase + '?action=' + encodeURIComponent(action), {
        method: 'POST',
        headers: { 'X-Viewer-Panel':'1', 'Accept': 'application/json', 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        cache: 'no-store',
        body: JSON.stringify(body || {})
      });
      const data = await response.json().catch(() => null);
      if (response.status===401 && action!=='login') {showLogin();throw new Error('دوباره وارد پنل شوید.');}
      if (!response.ok || !data || data.ok !== true) {
        throw new Error((data && data.error) || 'درخواست ناموفق بود.');
      }
      return data;
      } finally { release(); }
    }

    function showPanel() {
      loginView.classList.add('hidden');
      panelView.classList.remove('hidden');
      selectPage(false);
    }

    function showLogin() {
      panelView.classList.add('hidden');
      loginView.classList.remove('hidden');
    }

    function formatDate(value) {
      if (!value) return '-';
      const date = new Date(value);
      if (Number.isNaN(date.getTime())) return value;
      return date.toLocaleString('fa-IR',{timeZone:'Asia/Tehran',dateStyle:'short',timeStyle:'short'});
    }

    function formatBytes(bytes) {
      const value = Number(bytes) || 0;
      if (value < 1024) return value.toLocaleString('fa') + ' بایت';
      if (value < 1024 * 1024) return (value / 1024).toLocaleString('fa',{maximumFractionDigits:1}) + ' کیلوبایت';
      return (value / 1048576).toLocaleString('fa',{maximumFractionDigits:1}) + ' مگابایت';
    }

    function copyText(text) {
      if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(text);
      }
      const textarea = document.createElement('textarea');
      textarea.value = text;
      document.body.appendChild(textarea);
      textarea.select();
      document.execCommand('copy');
      textarea.remove();
      return Promise.resolve();
    }

    function updateStats(docs) {
      const total = docs.length;
      const paused = docs.filter(doc => doc.paused).length;
      const bytes = docs.reduce((sum, doc) => sum + (Number(doc.bytes) || 0), 0);
      document.getElementById('stat-total').textContent = total.toLocaleString('fa');
      document.getElementById('stat-active').textContent = (total-paused).toLocaleString('fa');
      document.getElementById('stat-paused').textContent = paused.toLocaleString('fa');
      document.getElementById('stat-bytes').textContent = formatBytes(bytes);
    }

    function filteredDocs() {
      const query = state.query.trim().toLowerCase();
      return state.documents.filter(doc => {
        if (state.filter === 'active' && doc.paused) return false;
        if (state.filter === 'paused' && !doc.paused) return false;
        if (!query) return true;
        return [doc.title, doc.id, doc.excerpt].some(value => String(value || '').toLowerCase().includes(query));
      });
    }

    function renderDocs() {
      updateStats(state.documents);
      const docs = filteredDocs().sort(sortDocuments);
      docList.textContent = '';
      if (docs.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'empty-state';
        empty.innerHTML = '<i class="bi bi-inbox"></i><br>موردی برای نمایش وجود ندارد.';
        docList.appendChild(empty);
        return;
      }
      docs.forEach(doc => docList.appendChild(docRow(doc)));
    }

    function docRow(doc) {
      const row = document.createElement('article');
      row.className = 'doc-row';
      row.dataset.id = doc.id;
      const status = doc.paused ? 'متوقف' : doc.starts > Date.now()/1000 ? 'زمان‌بندی شده' :
        doc.ends && doc.ends <= Date.now()/1000 ? 'پایان‌یافته' : 'فعال';
      row.innerHTML = `
        <div class="doc-heading">
          <div class="doc-sign"><i class="bi bi-file-text"></i></div>
          <h2 class="doc-title"></h2>
          <span class="badge ${status==='فعال'?'badge-active':'badge-paused'}">${status}</span>
          <div class="quick">
            <button data-copy-view><i class="bi bi-link"></i> کپی لینک نمایش</button>
            <button data-settings><i class="bi bi-clock"></i> زمان و رمز</button>
            <a class="link-button button-primary" data-open-edit target="_blank" rel="noopener"><i class="bi bi-pencil"></i> ویرایش</a>
          </div>
        </div>
        <div class="doc-meta">
          <span>${doc.protected?'رمزدار':'بدون رمز'}</span>
          <span>ویرایش ${formatDate(doc.updatedAt)}</span>
          <span>${formatBytes(doc.bytes)}</span>
          ${doc.starts?'<span>از '+formatDate(doc.starts*1000)+'</span>':''}
          ${doc.ends?'<span>تا '+formatDate(doc.ends*1000)+'</span>':''}
          <button data-pause>${doc.paused?'فعال‌سازی':'توقف موقت'}</button>
          <a data-open-view target="_blank" rel="noopener">نمایش لایو بورد</a>
          <button data-more aria-expanded="false">مدیریت لینک‌ها <i class="bi bi-chevron-down"></i></button>
        </div>
        <div class="links" hidden>
          <div class="doc-excerpt"></div>
          <div class="link-grid">
            <div class="link-card">لینک نمایش<div class="link-line"><input data-view-url readonly><button data-regen-view>بازسازی</button></div></div>
            <div class="link-card">لینک ویرایش<div class="link-line"><input data-edit-url readonly><button data-copy-edit title="کپی"><i class="bi bi-clipboard"></i></button><button data-regen-edit>بازسازی</button></div></div>
          </div>
          <div class="doc-actions"><button data-regen-both>بازسازی هر دو لینک</button><button class="button-danger" data-revoke>حذف لایو بورد</button></div>
        </div>`;
      row.querySelector('[data-settings]').onclick = () => settingsFor(doc);
      row.querySelector('[data-more]').onclick = event => {
        const links = row.querySelector('.links');
        links.hidden = !links.hidden;
        event.currentTarget.setAttribute('aria-expanded',String(!links.hidden));
      };
      row.querySelector('.doc-title').textContent = doc.title || 'بدون عنوان';
      row.querySelector('.doc-excerpt').textContent = doc.excerpt || 'بدون پیش نمایش متنی';
      row.querySelector('[data-view-url]').value = doc.viewUrl;
      row.querySelector('[data-edit-url]').value = doc.editUrl;
      row.querySelector('[data-open-view]').href = doc.viewUrl;
      row.querySelector('[data-open-edit]').href = doc.editUrl;
      row.querySelector('[data-copy-view]').addEventListener('click', () => copyText(doc.viewUrl).then(() => setToast(panelStatus, 'لینک نمایش کپی شد.', 'ok')));
      row.querySelector('[data-copy-edit]').addEventListener('click', () => copyText(doc.editUrl).then(() => setToast(panelStatus, 'لینک ویرایش کپی شد.', 'ok')));
      row.querySelector('[data-regen-view]').addEventListener('click', () => regenerate(doc.id, 'view'));
      row.querySelector('[data-regen-edit]').addEventListener('click', () => regenerate(doc.id, 'edit'));
      row.querySelector('[data-regen-both]').addEventListener('click', () => regenerate(doc.id, 'both'));
      row.querySelector('[data-pause]').addEventListener('click', () => pauseDoc(doc.id, !doc.paused));
      row.querySelector('[data-revoke]').addEventListener('click', () => revoke(doc.id, doc.title));
      return row;
    }

    async function loadDocs() {
      setToast(panelStatus, 'در حال دریافت لیست...', '');
      try {
        const data = await api('list');
        state.documents = data.documents || [];
        renderDocs();
        setToast(panelStatus, '', '');
      } catch (error) {
        if (/Authentication/.test(error.message)) {
          showLogin();
          return;
        }
        setToast(panelStatus, error.message, 'error');
      }
    }

    async function regenerate(id, mode) {
      const label = mode === 'view' ? 'نمایش' : mode === 'edit' ? 'ویرایش' : 'نمایش و ویرایش';
      if (!confirm(`لینک ${label} قبلی از کار می افتد. ادامه می دهی؟`)) return;
      setToast(panelStatus, 'در حال بازسازی لینک...', '');
      try {
        patchDocument((await api('regenerate', { id, mode })).document);
        setToast(panelStatus, 'لینک جدید ساخته شد.', 'ok');

      } catch (error) {
        setToast(panelStatus, error.message, 'error');
      }
    }

    async function pauseDoc(id, paused) {
      setToast(panelStatus, paused ? 'در حال توقف موقت...' : 'در حال فعال سازی مجدد...', '');
      try {
        patchDocument((await api('pause', { id, paused })).document);
        setToast(panelStatus, paused ? 'دسترسی موقتا بسته شد.' : 'لینک ها دوباره فعال شدند.', 'ok');

      } catch (error) {
        setToast(panelStatus, error.message, 'error');
      }
    }

    async function revoke(id, title) {
      if (!confirm(`اشتراک گذاری "${title || id}" کامل متوقف و حذف شود؟`)) return;
      setToast(panelStatus, 'در حال حذف اشتراک گذاری...', '');
      try {
        await api('revoke', { id });
        setToast(panelStatus, 'اشتراک گذاری حذف شد.', 'ok');
        await loadDocs();
      } catch (error) {
        setToast(panelStatus, error.message, 'error');
      }
    }

    document.getElementById('login-form').addEventListener('submit', async event => {
      event.preventDefault();
      setToast(loginStatus, 'در حال ورود...', '');
      try {
        await api('login', {
          username: document.getElementById('username').value,
          password: document.getElementById('password').value
        });
        setToast(loginStatus, '', '');
        showPanel();
      } catch (error) {
        setToast(loginStatus, error.message, 'error');
      }
    });


    document.getElementById('logout-btn').addEventListener('click', async () => {
      await api('logout').catch(() => {});
      showLogin();
    });
    searchInput.addEventListener('input', () => {
      state.query = searchInput.value;
      renderDocs();
    });
    document.querySelectorAll('.filter-button').forEach(button => {
      button.addEventListener('click', () => {
        document.querySelectorAll('.filter-button').forEach(item => item.classList.remove('is-active'));
        button.classList.add('is-active');
        state.filter = button.dataset.filter || 'all';
        renderDocs();
      });
    });

  </script>
  <script src="documents.js?v=<?=filemtime(__DIR__.'/documents.js')?>"></script>
  <script src="analytics.js?v=3.2.9"></script>
  <script src="files.js?v=<?=filemtime(__DIR__.'/files.js')?>"></script>
  <script>
    api('me').then(showPanel).catch(showLogin).finally(Viewer.ready);
  </script>
</body>
</html>
