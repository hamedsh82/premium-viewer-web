const field = id => document.getElementById(id);
const order = field('doc-sort');
order.value = localStorage.getItem('viewerOrder') || 'new';
order.onchange = () => {
  localStorage.setItem('viewerOrder',order.value);
  renderDocs();
};
function sortDocuments(a,b) {
  switch(order.value) {
    case 'old': return a.createdAt.localeCompare(b.createdAt);
    case 'updated': return b.updatedAt.localeCompare(a.updatedAt);
    case 'title': return a.title.localeCompare(b.title,'fa',{numeric:true});
    case 'size': return b.bytes-a.bytes;
    default: return b.createdAt.localeCompare(a.createdAt);
  }
}
function patchDocument(doc) {
  const pos = state.documents.findIndex(d => d.id===doc.id);
  if (pos<0) return;
  state.documents[pos]=doc;
  const row=docList.querySelector('[data-id="'+CSS.escape(doc.id)+'"]');
  if (row) {
    const next=docRow(doc);
    if (!row.querySelector('.links').hidden) next.querySelector('[data-more]').click();
    row.replaceWith(next);
  }
  updateStats(state.documents);
  if(state.filter!=='all' && !filteredDocs().includes(doc)) renderDocs();
}

const digits = s => s.replace(/[۰-۹٠-٩]/g,c=>String(c.charCodeAt(0)&15));
const iran = new Intl.DateTimeFormat('fa-IR-u-ca-persian-nu-latn',{timeZone:'Asia/Tehran',year:'numeric',month:'numeric',day:'numeric'});
const day = 86400;
const parts = seconds => Object.fromEntries(iran.formatToParts(seconds*1000).map(p=>[p.type,+p.value]));
const monthName = new Intl.DateTimeFormat('fa-IR',{month:'long',year:'numeric',timeZone:'Asia/Tehran'});
const dateLabel = new Intl.DateTimeFormat('fa-IR',{dateStyle:'medium',timeZone:'Asia/Tehran'});
const cal=field('calendar');
const settings=field('settings');
let editing;
const dates={};
function calendar(key,stamp) {
  const first=stamp-(parts(stamp).day-1)*day;
  const month=parts(first).month;
  const offset=(new Date((first+43200)*1000).getUTCDay()+1)%7;
  cal.hidden=false;
  cal.innerHTML='<header><button type="button" aria-label="ماه قبل">‹</button><strong></strong><button type="button" aria-label="ماه بعد">›</button></header><div class="days"></div>';
  cal.querySelector('strong').textContent=(key==='starts'?'شروع · ':'پایان · ')+monthName.format(first*1000);
  const grid=cal.querySelector('.days');
  for(const name of ['ش','ی','د','س','چ','پ','ج']) grid.insertAdjacentHTML('beforeend','<small>'+name+'</small>');
  let t=first;
  for(let n=1;n<=31 && parts(t).month===month;n++,t+=day){
    const value=t;
    const btn=document.createElement('button');
    btn.type='button';
    if(n===1) btn.style.gridColumnStart=offset+1;
    btn.textContent=n.toLocaleString('fa');
    if(dates[key]===t) btn.className='is-active';
    btn.onclick=()=>{ dates[key]=value; drawDate(key); cal.hidden=true; };
    grid.append(btn);
  }
  const [prev,next]=cal.querySelectorAll('header button');
  prev.onclick=()=>calendar(key,first-day);
  next.onclick=()=>calendar(key,t);
}
function drawDate(key){
  const btn=field(key).querySelector('button');
  btn.textContent=dates[key]?dateLabel.format(dates[key]*1000):'انتخاب روز';
  field(key).querySelectorAll('select').forEach(el=>el.disabled=!dates[key]);
}
function settingsFor(doc){
  editing=doc;
  field('pin').value='';
  field('pin').placeholder=doc.protected?'برای حفظ رمز خالی بگذارید':'اختیاری';
  field('clear-pin').hidden=!doc.protected;
  field('clear-pin').firstElementChild.checked=false;
  cal.hidden=true;
  for(const key of ['starts','ends']){
    const wrap=field(key);
    // Tehran civil time is UTC+03:30. Keep day values at Tehran midnight.
    const midnight=t=>Math.floor((t+12600)/day)*day-12600;
    dates[key]=doc[key]?midnight(doc[key]):null;
    wrap.innerHTML='<strong>'+(key==='starts'?'شروع':'پایان')+'</strong><button type="button"></button><div class="clock" dir="ltr"><select aria-label="ساعت"></select> : <select aria-label="دقیقه"></select></div><button type="button">بدون محدودیت</button>';
    const clock=dates[key]?new Date((doc[key]+12600)*1000).toISOString().slice(11,16):key==='starts'?'00:00':'23:59';
    wrap.querySelectorAll('select').forEach((el,index)=>{
      for(let i=0;i<(index?60:24);i++)el.add(new Option(i.toLocaleString('fa',{minimumIntegerDigits:2}),i));
      el.value=Number(clock.split(':')[index]);
    });
    const [pick,clear]=wrap.querySelectorAll('button');
    pick.onclick=()=>calendar(key,dates[key]||dates.starts||midnight(Date.now()/1000));
    clear.onclick=()=>{dates[key]=null;drawDate(key);cal.hidden=true};
    drawDate(key);
  }
  settings.showModal();
}
field('settings-form').onsubmit=async e=>{
  e.preventDefault();
  const data={id:editing.id};
  for(const key of ['starts','ends']){
    const [h,m]=Array.from(field(key).querySelectorAll('select'),el=>Number(el.value));
    data[key]=dates[key]?dates[key]+h*3600+m*60:null;
  }
  if(field('clear-pin').firstElementChild.checked) data.pin='';
  else if(field('pin').value) data.pin=digits(field('pin').value);
  try{
    patchDocument((await api('access',data)).document);
    settings.close();
    toast.success('تنظیمات نمایش ذخیره شد.');
  }catch(err){showProblem(settings,err)}
};
function showProblem(dialog,err){
  let note=dialog.querySelector('[role=alert]');
  if(!note){ note=document.createElement('p');note.setAttribute('role','alert');dialog.querySelector('form').append(note) }
  note.textContent=err.message;
}
document.querySelectorAll('dialog').forEach(dialog=>{
  dialog.querySelector('[data-close]').onclick=()=>dialog.close();
  dialog.onclose=()=>{dialog.querySelector('[role=alert]')?.remove();dialog.querySelector('form').reset()};
});
field('create').onclick=()=>{
  const drafts=field('draft');
  drafts.length=1;
  let tabs=[];
  try { tabs=JSON.parse(localStorage.getItem('markdownViewerTabs')||'[]').filter(tab=>!tab.share); } catch {}
  tabs.forEach((tab,i)=>drafts.add(new Option(tab.title,i)));
  drafts.hidden=!tabs.length;
  drafts.onchange=()=>{
    const draft=tabs[drafts.value];
    field('new-title').value=draft?.title||'';
    field('new-content').value=draft?.content||'';
  };
  field('new-doc').showModal();
};
field('new-file').onchange=async e=>{
  const file=e.target.files[0];
  if(!file) return;
  if(file.size>10485760) return showProblem(field('new-doc'),new Error('حداکثر حجم ۱۰ مگابایت است.'));
  field('new-title').value=file.name.replace(/\.[^.]+$/,'');
  field('new-content').value=await file.text();
};
field('new-form').onsubmit=async e=>{
  e.preventDefault();
  e.submitter.disabled=true;
  try{
    await api('create',{title:field('new-title').value,content:field('new-content').value});
    field('new-doc').close();
    searchInput.value=state.query='';
    field('nav-docs').click();
    document.querySelector('[data-filter=all]').click();
    toast.success('لایو بورد و لینک‌ها ساخته شدند.');
  }catch(err){showProblem(field('new-doc'),err)}
  finally{e.submitter.disabled=false}
};
field('panel-theme').onclick=()=>Viewer.toggleTheme();
