const byId = id => document.getElementById(id);
const selected = new Set();
let inventory = [];
let visibleFiles = [];
let loadingFiles = false;
const all = byId('all');

function selectPage(files) {
  byId('analytics').hidden=true;
  byId('nav-analytics').classList.remove('is-active');
  byId('create').hidden=false;
  byId('docs').hidden = files;
  byId('files').hidden = !files;
  byId('nav-docs').classList.toggle('is-active', !files);
  byId('nav-files').classList.toggle('is-active', files);
  document.querySelector('.page-title h1').textContent = files ? 'مدیریت فایل‌ها' : 'لایو بوردها';
  document.querySelector('.page-title p').textContent = files
    ? 'تصاویر و پیوست‌های بارگذاری‌شده در همهٔ اسناد' : 'دسترسی نمایش و ویرایش هر لایو بورد را مدیریت کنید.';
  if (files) loadFiles();
  else loadDocs();
}

async function loadFiles(ids) {
  if (loadingFiles) return;
  if (ids && !confirm('حذف دائمی ' + ids.length + ' فایل؟ لینک این فایل‌ها در همهٔ اسناد از کار می‌افتد.')) return;
  loadingFiles = true;
  byId('files').inert = true;
  setToast(panelStatus, 'در حال به‌روزرسانی…');
  try {
    const data = await api(ids ? 'delete-files' : 'files', {ids});
    inventory = data.files;
    selected.clear();
    renderFiles();
    setToast(panelStatus, '');
    if (data.failed) window.toast.error('حذف ' + data.failed + ' فایل انجام نشد.');
    else if (ids) window.toast.success('حذف انجام شد.');
  } catch (error) {
    if (/Authentication/.test(error.message)) showLogin();
    setToast(panelStatus, error.message, 'error');
  } finally {
    byId('files').inert = false;
    loadingFiles = false;
  }
}

function totalBytes(files) {
  return formatBytes(files.reduce((sum, file) => sum + file.bytes, 0));
}

function updateSelection() {
  const count = selected.size;
  all.checked = count > 0 && count === visibleFiles.length;
  all.indeterminate = count > 0 && !all.checked;
  all.disabled = !visibleFiles.length;
  byId('remove').disabled = !count;
  byId('remove').textContent = count ? 'حذف ' + count.toLocaleString('fa') + ' فایل' : 'حذف انتخاب‌شده‌ها';
  byId('selected-size').textContent = totalBytes(visibleFiles.filter(file => selected.has(file.id)));
}

function renderFiles() {
  byId('file-size').textContent = totalBytes(inventory);
  byId('file-count').textContent = inventory.length.toLocaleString('fa');
  const query = byId('file-search').value.trim().toLowerCase();
  const order = byId('sort').value;
  visibleFiles = inventory.filter(file => file.name.toLowerCase().includes(query));
  visibleFiles.sort((a,b) => {
    if (order === 'date') return b.date.localeCompare(a.date);
    if (order === 'old') return a.date.localeCompare(b.date);
    if (order === 'bytes') return b.bytes - a.bytes;
    if (order === 'small') return a.bytes - b.bytes;
    return a[order].localeCompare(b[order],'fa',{numeric:true});
  });
  const list = byId('file-list');
  list.textContent = visibleFiles.length ? '' : 'فایلی پیدا نشد.';
  byId('results').textContent = '(' + visibleFiles.length.toLocaleString('fa') + ')';
  const fragment = document.createDocumentFragment();
  for (const file of visibleFiles) {
    const row = document.createElement('div');
    row.className = 'file-row';
    row.innerHTML = '<input type="checkbox"><b></b><a download dir="auto"></a><span dir="ltr"></span><time></time><button class="button-danger" title="حذف فایل"><i class="bi bi-trash3"></i></button>';
    const [box, ext, link, size, date, remove] = row.children;
    box.checked = selected.has(file.id);
    box.setAttribute('aria-label', file.name);
    box.onchange = () => {
      if (box.checked) selected.add(file.id);
      else selected.delete(file.id);
      updateSelection();
    };
    ext.textContent = file.ext.toUpperCase();
    link.textContent = file.name;
    link.href = file.url;
    size.textContent = formatBytes(file.bytes);
    date.textContent = formatDate(file.date);
    remove.onclick = () => loadFiles([file.id]);
    fragment.append(row);
  }
  list.append(fragment);
  updateSelection();
}

all.onchange = () => {
  selected.clear();
  if (all.checked) visibleFiles.forEach(file => selected.add(file.id));
  renderFiles();
};
byId('sort').onchange = renderFiles;
byId('file-search').oninput = () => { selected.clear(); renderFiles(); };
byId('remove').onclick = () => loadFiles([...selected]);
byId('nav-files').onclick = () => selectPage(true);
byId('nav-docs').onclick = () => selectPage(false);
byId('reload-btn').onclick = () => !byId('analytics').hidden ? loadMetrics() : byId('files').hidden ? loadDocs() : loadFiles();
