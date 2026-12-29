// Gates use server time. Only an authorized load returns Markdown.
window.ReaderGate=(()=>{
  let timer;
  const dialog=document.getElementById('access-dialog');
  const form=dialog.querySelector('form');
  const boxes=Array.from(form.querySelectorAll('input'));
  const submit=form.querySelector('button');
  const note=dialog.querySelector('p');
  const title=dialog.querySelector('h2');
  const normalize=s=>s.replace(/[۰-۹٠-٩]/g,c=>String(c.charCodeAt(0)&15)).replace(/\D/g,'');
  function feedback(state=''){
    form.dataset.result=state;
    for(const box of boxes){
      box.readOnly=state==='valid'||state==='pending';
      box.setAttribute('aria-invalid',String(state==='wrong'));
    }
  }
  async function accepted(){
    feedback('valid');
    note.textContent='رمز صحیح است';
    await new Promise(resolve=>setTimeout(resolve,480));
  }
  boxes.forEach((box,i)=>{
    box.oninput=()=>{
      feedback();
      box.value=normalize(box.value);
      if(box.value) boxes[i+1]?.focus();
    };
    box.onfocus=()=>box.select();
    box.onkeydown=e=>{if(e.key==='Backspace'&&!box.value) boxes[i-1]?.focus()};
    box.onpaste=e=>{
      e.preventDefault();
      if(box.readOnly)return;
      feedback();
      form.reset();
      normalize(e.clipboardData.getData('text')).slice(0,4).split('').forEach((v,n)=>boxes[n].value=v);
      boxes[3].focus();
    };
  });
  dialog.oncancel=e=>e.preventDefault();
  function clear(){
    clearTimeout(timer);
    const alerts=dialog.querySelector('#toast-message-wrapper');
    if(alerts) document.body.append(alerts);
    dialog.close();
    form.reset();
  }
  const clock=dialog.querySelector('.board-clock');
  const digits=clock.querySelectorAll('b');
  const numeral=new Intl.NumberFormat('fa-IR',{minimumIntegerDigits:2,useGrouping:false});
  function show(info,retry){
    const waiting=info.gate==='waiting' && !!info.until;
    clock.hidden=!waiting;
    dialog.classList.toggle('waiting',waiting);
    clearTimeout(timer);
    const pin=['pin','wrong'].includes(info.gate);
    title.textContent=({waiting:'تا شروع نمایش لایو بورد',expired:'مهلت نمایش این لایو بورد تمام شده است',limited:'تعداد تلاش‌ها بیش از حد مجاز است',pin:'رمز نمایش لایو بورد',wrong:'رمز نمایش لایو بورد'})[info.gate] || 'لایو بورد در دسترس نیست';
    form.hidden=!pin;
    form.reset();
    feedback(info.gate==='wrong'?'wrong':'');
    submit.disabled=false;
    note.textContent=pin?'برای دیدن لایو بورد، رمز چهاررقمی را وارد کنید.':'';
    if(waiting) note.textContent=new Intl.DateTimeFormat('fa-IR',{
      timeZone:'Asia/Tehran',weekday:'long',day:'numeric',month:'long',hour:'2-digit',minute:'2-digit',hour12:false
    }).format(info.until*1000)+' به وقت تهران';
    if(!dialog.open)dialog.showModal();
    if(info.gate==='wrong'){
      window.toast.error('رمز درست نیست. دوباره تلاش کنید.');
      // Native modal dialogs sit above all body-level notifications.
      const alerts=document.getElementById('toast-message-wrapper');
      if(alerts) dialog.append(alerts);
    }
    Viewer.ready();
    if(pin) boxes[0].focus();
    form.onsubmit=e=>{
      e.preventDefault();
      const digits=boxes.map(b=>b.value).join('');
      if(submit.disabled||digits.length!==4)return;
      feedback('pending');
      submit.disabled=true;
      retry(digits);
    };
    if(info.until){
      const end=performance.now()+1000*(info.until-info.serverTime);
      const tick=()=>{
        let left=Math.ceil((end-performance.now())/1000);
        if(left<=0){retry();return}
        const values=[Math.floor(left/86400),Math.floor(left/3600)%24,Math.floor(left/60)%60,left%60];
        if(waiting){
          values.forEach((value,i)=>{
            const text=numeral.format(value);
            if(digits[i].textContent!==text) digits[i].textContent=text;
          });
        }else note.textContent=values.map((n,i)=>n.toLocaleString('fa',{minimumIntegerDigits:2})+[' روز',' ساعت',' دقیقه',' ثانیه'][i]).join(' و ');
        timer=setTimeout(tick,1000);
      };
      tick();
    }
  }
  function expire(data,onEnd){
    clear();
    if(!data.ends)return;
    const end=Date.now()+(data.ends-data.serverTime)*1000;
    function tick(){
      const ms=end-Date.now();
      if(ms<=0)onEnd();
      else timer=setTimeout(tick,Math.min(ms,3600000));
    }
    tick();
  }
  return {clear,show,expire,accepted};
})();
