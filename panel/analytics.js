const loadMetrics = (() => {
  const el=id=>document.getElementById(id);
  const target=el('metrics'), doc=el('metric-doc'), mode=el('metric-mode'), period=el('period');
  const number=n=>Number(n).toLocaleString('fa-IR');
  const duration=s=>[Math.floor(s/3600), Math.floor(s/60)%60, Math.floor(s)%60]
    .map(n=>n.toLocaleString('fa',{minimumIntegerDigits:2})).join(':');
  let clock=Date.now();
  let rows=[], titles={}, serial=0, exportRows=[];
  function group(items,key) {
    const groups=new Map();
    for(const row of items){
      const k=row[key];
      if(!groups.has(k)) groups.set(k,[]);
      groups.get(k).push(row);
    }
    return [...groups];
  }
  function stats(list){
    const sum=k=>list.reduce((n,r)=>n+Number(r[k]),0);
    const visits=sum('visits'), seconds=sum('seconds');
    return {visits, seconds, visitors:new Set(list.map(r=>r.visitor)).size,
      avg:seconds/(visits||1), refreshed:sum('refreshes'), end:sum('finished'),
      last:list[0]?.last, live:new Set(list.filter(r=>clock/1000-r.last<50).map(r=>r.visitor)).size};
  }
  function add(parent,tag,text,cls){
    const node=document.createElement(tag);
    if(cls) node.className=cls;
    if(text!=null) node.textContent=text;
    parent.append(node);
    return node;
  }
  function table(title,heads,records,select){
    const box=add(target,'section',null,'report');
    add(box,'h2',title);
    const wrap=add(box,'div',null,'table-wrap');
    const t=add(wrap,'table'), header=t.createTHead().insertRow(), body=t.createTBody();
    let sort=-1, direction=-1, limit=30;
    const more=add(box,'button','نمایش بیشتر');
    function draw(){
      body.replaceChildren();
      for(const row of records.slice(0,limit)){
        const tr=body.insertRow();
        row.cells.forEach((value,i)=>{
          const td=tr.insertCell();
          if(!i && select) add(td,'button',value).onclick=()=>select(row);
          else td.textContent=value;
        });
      }
      more.hidden=records.length<=limit;
    }
    heads.forEach((h,i)=>{
      const th=add(header,'th');
      add(th,'button',h).onclick=()=>{
        direction=sort===i?-direction:-1;sort=i;
        records.sort((a,b)=>direction*String(a.raw[i]).localeCompare(String(b.raw[i]),'fa',{numeric:true}));
        for(const cell of header.cells)cell.removeAttribute('aria-sort');
        th.setAttribute('aria-sort',direction===1?'ascending':'descending');
        draw();
      };
    });
    more.onclick=()=>{limit+=30;draw()};
    draw();
  }
  function render(){
    target.replaceChildren();
    const browser=el('metric-visitor').value.trim().toLowerCase();
    const filtered=rows.filter(r=>r.visitor.startsWith(browser)&&(!doc.value||doc.value===r.doc)&&(!mode.value||r.mode===mode.value));
    const s=stats(filtered);
    const cards=add(target,'div',null,'metric-cards');
    const returning=group(filtered,'visitor').filter(([,list])=>stats(list).visits>1).length;
    const small=stats(filtered.filter(r=>r.device==='small')).visits;
    for(const [label,value] of [
      ['بازدید',number(s.visits)],['مرورگر یکتا',number(s.visitors)],['فعال در ۵۰ ثانیهٔ اخیر',number(s.live)],
      ['بازگشتی',number(returning)],['زمان فعال',duration(s.seconds)],['میانگین زمان',duration(s.avg)],
      ['رفرش محتوا',number(s.refreshed)],['نمایش تا ۹۰٪ صفحه',number(s.end)],['بازدید در عرض زیر ۷۶۸',number(small)]
    ]){
      const card=add(cards,'div',null,'stat-card');
      add(card,'span',label);add(card,'strong',value);
    }
    const trend=add(target,'section',null,'report');
    add(trend,'h2','روند بازدید روزانه');
    const bars=add(trend,'div',null,'trend');
    const counts=new Map(group(filtered,'day').map(([d,list])=>[d,stats(list).visits]));
    const peak=Math.max(1,...counts.values());
    for(let i=Number(period.value)-1;i>=0;i--){
      const date=new Date(clock-86400000*i);
      const n=counts.get(date.toLocaleDateString('sv-SE',{timeZone:'Asia/Tehran'}))||0;
      const col=add(bars,'div');
      add(col,'b',number(n));add(col,'i').style.height=(n*80/peak+3)+'px';
      add(col,'span',date.toLocaleDateString('fa',{timeZone:'Asia/Tehran',month:'numeric',day:'numeric'}));
    }
    if(!filtered.length)add(target,'p','در این بازه بازدید ثبت نشده است.');
    const heads=['بازدید','زمان فعال','میانگین','رفرش','تا ۹۰٪','آخرین فعالیت'];
    const record=(id,labels,list)=>{
      const a=stats(list);
      return {id,raw:[...labels,a.visits,a.seconds,a.avg,a.refreshed,a.end,a.last||0],
        cells:[...labels,number(a.visits),duration(a.seconds),duration(a.avg),number(a.refreshed),number(a.end),
        a.last?formatDate(a.last*1000):'—']};
    };
    const documents=new Map(group(filtered,'doc'));
    if(!doc.value) for(const key of Object.keys(titles)) if(!documents.has(key))documents.set(key,[]);
    const ranked=[...documents].map(([id,list])=>record(id,[titles[id],number(stats(list).visitors)],list))
      .sort((a,b)=>b.raw[2]-a.raw[2]);
    table('عملکرد لایو بوردها',['لایو بورد','یکتا',...heads],ranked,r=>{doc.value=r.id;render();target.scrollIntoView()});
    const details=group(filtered.map(r=>({...r,pair:r.visitor+'-'+r.doc+'-'+r.mode})),'pair').map(([id,list])=>{
      const r=list[0];
      return record(id,[r.visitor.slice(0,10),titles[r.doc],r.mode==='edit'?'ویرایش':'نمایش'],list);
    });
    const columns=['شناسهٔ مرورگر','لایو بورد','دسترسی',...heads];
    table('جزئیات استفادهٔ هر مرورگر',columns,details);
    exportRows=[columns,...details.map(r=>r.cells)];
    el('csv').disabled=!details.length;
  }
  el('csv').onclick=()=>{
    const quote=v=>'"'+String(v).replace(/^[\s]*[=+@-]/,"'$&").replaceAll('"','""')+'"';
    const csv=exportRows.map(row=>row.map(quote).join(',')).join('\r\n');
    const link=document.createElement('a');
    link.href=URL.createObjectURL(new Blob(['\ufeff',csv],{type:'text/csv;charset=utf-8'}));
    link.download='premium-viewer.csv';link.click();setTimeout(()=>URL.revokeObjectURL(link.href),1000);
  };
  async function load(quiet=false){
    const seq=++serial;
    try{
      const data=await api('analytics',{days:Number(period.value)},quiet===true);
      if(seq!==serial)return;
      clock=data.serverTime*1000||Date.now();
      el('as-of').textContent='آخرین بررسی '+formatDate(clock);
      rows=data.rows;titles=data.titles;
      for(const r of rows) if(!titles[r.doc]) titles[r.doc]='لایو بورد حذف‌شده '+r.doc.slice(0,6);
      const selected=doc.value;
      doc.replaceChildren(new Option('همهٔ لایو بوردها',''));
      for(const [id,title] of Object.entries(titles))doc.add(new Option(title,id));
      doc.value=titles[selected]?selected:'';
      render();
    }catch(error){if(seq!==serial)return;rows=[];exportRows=[];target.replaceChildren();el('csv').disabled=true;window.toast.error(error.message)}
  }
  const reset=el('reset-metrics');
  reset.onclick=async()=>{
    if(!confirm('آمار همهٔ لایو بوردها در تمام بازه‌ها، حتی خارج از فیلتر فعلی، برای همیشه پاک شود؟ سندها و فایل‌ها باقی می‌مانند. شمارش از بازدید بعدی شروع می‌شود.'))return;
    reset.disabled=true;
    try{
      await api('reset-analytics',{confirm:'all-visits'});
      rows=[];exportRows=[];target.replaceChildren();el('csv').disabled=true;
      el('as-of').textContent='';
      window.toast.success('گزارش‌ها صفر شدند.');
      await load(true);
    }catch(error){window.toast.error(error.message)}
    finally{reset.disabled=false}
  };
  el('metric-visitor').oninput=render;
  setInterval(()=>{
    if(el('monitor').checked && !document.hidden && el('analytics').getClientRects().length) load(true);
  },30000);
  period.onchange=load;mode.onchange=doc.onchange=render;
  el('nav-analytics').onclick=()=>{
    for(const id of ['docs','files','analytics']){
      el(id).hidden=id!=='analytics';
      el('nav-'+id).classList.toggle('is-active',id==='analytics');
    }
    el('create').hidden=true;
    document.querySelector('.page-title h1').textContent='آمار و پایش';
    document.querySelector('.page-title p').textContent='بازدید و زمان مطالعهٔ لایو بوردها';
    load();
  };
  return load;
})();
