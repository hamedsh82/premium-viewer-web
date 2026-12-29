(() => {
  const root=document.documentElement;
  const key='markdownViewerGlobalState';
  let prefs={};
  try { prefs=JSON.parse(localStorage.getItem(key)) || {}; } catch {}
  root.dataset.theme=prefs.theme || 'dark';
  root.classList.add('starting');
  let count=0;
  const ready=()=>root.classList.remove('starting');
  const failsafe=setTimeout(ready,18000);
  window.Viewer={
    ready(){
      clearTimeout(failsafe);
      Promise.all([document.fonts.ready,...Array.from(document.querySelectorAll('.viewer-logo,.mast img'),im=>im.decode().catch(()=>{}))])
        .then(()=>requestAnimationFrame(()=>requestAnimationFrame(ready)));
    },
    busy(){
      let visible=false;
      const timer=setTimeout(()=>{visible=true;count++;root.classList.add('busy')},150);
      return ()=>{clearTimeout(timer);if(visible && --count===0) root.classList.remove('busy')};
    },
    toggleTheme(){
      const theme=root.dataset.theme==='dark'?'light':'dark';
      root.dataset.theme=theme;
      try{localStorage.setItem(key,JSON.stringify({...JSON.parse(localStorage.getItem(key)||'{}'),theme}))}catch{}
    }
  };
})();
