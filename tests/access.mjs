// Run with Node 20+ and PHP on PATH. Only PHP source is copied into the test site.
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { copyFile, mkdir, mkdtemp, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { once } from 'node:events';
import { setTimeout as delay } from 'node:timers/promises';

const root = await mkdtemp(join(tmpdir(), 'viewer-check-'));
const password = randomUUID();
const endpoint = '127.0.0.1:' + (20000 + Math.floor(Math.random()*20000));
let server;
let cookie = '';
async function request(action, data = {}, status = 200, panel = false) {
  const script = panel ? 'panel-share' : 'share';
  const response = await fetch('http://' + endpoint + '/api/' + script + '.php?action=' + action, {
    method: 'POST',
    headers: {'Content-Type':'application/json', 'X-Viewer-Panel':'1', Cookie:cookie},
    body: JSON.stringify(data)
  });
  assert.equal(response.status,status,action);
  const grant = response.headers.get('set-cookie');
  if (grant) cookie = grant.split(';')[0];
  const text = await response.text();
  assert.ok(text.startsWith("{"),action+" "+text.slice(0,200));
  return JSON.parse(text);
}
try {
  await mkdir(join(root,'api'));
  for (const name of ['analytics.php','access.php','files.php','panel-share.php','share.php']) {
    await copyFile(new URL('../api/'+name,import.meta.url),join(root,'api',name));
  }
  server = spawn('php',['-d','session.save_path='+root,'-S',endpoint,'-t',root],{
    windowsHide:true,env:{...process.env,PANEL_USERNAME:'demo',PANEL_PASSWORD:password}
  });
  await once(server,'spawn');
  await Promise.race([once(server.stderr,'data'),delay(3000)]);
  assert.equal(server.exitCode,null);
  await request('save',{content:'blocked'},403);
  await request('login',{username:'demo',password},200,true);
  const admin = cookie;
  assert.ok(admin);
  const doc = await request('save',{title:'نمونه',content:'متن آزمایشی'});
  const view = {code:doc.viewCode};
  const access = async (options,status=200) => {
    cookie=admin;
    await request('access',{id:doc.id,...options},status,true);
    cookie='';
  };
  const denied = async (gate,body=view) => {
    const result=await request('load',body,403);
    assert.equal(result.gate,gate);
    assert.equal('content' in result,false);
    assert.equal('title' in result,false);
  };
  const now=Math.floor(Date.now()/1000);
  await access({starts:now+60,ends:now},400);
  await access({pin:'123'},400);
  await access({starts:now+60,pin:'0123'});
  await denied('waiting');
  assert.equal((await request('load',{code:doc.editCode})).permissions.canEdit,true);
  await access({ends:now-1});
  await denied('expired');
  await access({});
  await denied('pin',{id:doc.id,token:doc.readToken});
  await denied('wrong',{...view,pin:'0000'});
  assert.equal((await request('load',{...view,pin:'0123'})).content,'متن آزمایشی');
  const remembered=cookie;
  assert.equal((await request('load',view)).permissions.canEdit,false);
  await access({pin:'9876'});
  cookie=remembered;
  await denied('pin');
  for(let i=0;i<8;i++) await denied('wrong',{...view,pin:'0000'});
  await denied('limited');
  await access({pin:''});
  assert.equal((await request('load',view)).content,'متن آزمایشی');
  await request('analytics',{},401,true);
  await request('reset-analytics',{confirm:'all-visits'},401,true);
  const visitor='a'.repeat(32);
  const hit=await request('load',{...view,visitor,small:true});
  assert.equal(hit.ticket.length,48);
  await delay(1100);
  await request('pulse',{ticket:hit.ticket,depth:96,refreshes:1});
  await request('pulse',{ticket:hit.ticket,depth:50,refreshes:0});
  assert.equal((await request('load',view)).ticket,null);
  await request('load',{code:doc.editCode,visitor});
  cookie=admin;
  const report=await request('analytics',{days:7},200,true);
  assert.equal(report.rows.length,2);
  const row=report.rows.find(r=>r.mode==='view');
  assert.equal(row.visits,1);
  assert.equal(row.finished,1);
  assert.equal(row.depth,96);
  assert.equal(row.seconds,0);
  assert.equal(row.refreshes,1);
  assert.equal(row.device,'small');
  assert.equal(report.rows[0].visitor,report.rows[1].visitor);
  assert.ok(!JSON.stringify(report).includes(hit.ticket));
  await request('reset-analytics',{},403,true);
  assert.equal((await request('analytics',{},200,true)).rows.length,2);
  await request('reset-analytics',{confirm:'all-visits'},200,true);
  await request('pulse',{ticket:hit.ticket,depth:99});
  assert.equal((await request('analytics',{},200,true)).rows.length,0);
  cookie=remembered;
  await request('load',{...view,visitor});
  cookie=admin;
  assert.equal((await request('analytics',{},200,true)).rows[0].visits,1);
  console.log('Viewer access checks passed');
} finally {
  if (server?.pid && server.exitCode===null) {
    const closed=once(server,'close');
    server.kill();
    await closed;
  }
  await rm(root,{recursive:true,force:true});
}
