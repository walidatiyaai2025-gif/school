// CI-only Chromium integration test. No external packages or browser uploads.
import { spawn } from 'node:child_process';
import { mkdtemp, readFile, readdir, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import assert from 'node:assert/strict';

const chrome=process.argv[2], url=process.argv[3];
assert(chrome&&url,'Usage: node browser_pdf_smoke.mjs CHROME URL');
const dir=await mkdtemp(join(tmpdir(),'schoolpdf-browser-'));
const browser=spawn(chrome,['--headless=new','--no-sandbox','--disable-gpu','--disable-dev-shm-usage','--remote-debugging-port=0','--user-data-dir='+dir,'about:blank'],{stdio:'ignore'});
let ws;
const wait=async(fn,limit=30000)=>{
  const end=Date.now()+limit;
  while(Date.now()<end){try{const result=await fn();if(result)return result;}catch(_){}await new Promise(r=>setTimeout(r,150));}
  throw Error('Timed out waiting for browser acceptance');
};
try{
  const port=await wait(async()=>Number((await readFile(join(dir,'DevToolsActivePort'),'utf8')).split('\n')[0]));
  const targets=await (await fetch('http://127.0.0.1:'+port+'/json/list')).json();
  const target=targets.find(x=>x.type==='page');
  assert(target?.webSocketDebuggerUrl);
  ws=new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((resolve,reject)=>{ws.addEventListener('open',resolve,{once:true});ws.addEventListener('error',reject,{once:true});});
  let id=0;const pending=new Map(),network=[];
  ws.addEventListener('message',event=>{
    const data=JSON.parse(event.data);
    if(data.method==='Network.requestWillBeSent')network.push(data.params.request);
    if(data.id&&pending.has(data.id)){
      const [resolve,reject]=pending.get(data.id);pending.delete(data.id);
      data.error?reject(Error(data.error.message)):resolve(data.result);
    }
  });
  const send=(method,params={})=>new Promise((resolve,reject)=>{
    const next=++id;pending.set(next,[resolve,reject]);ws.send(JSON.stringify({id:next,method,params}));
  });
  const evaluate=async(expression)=>{
    const r=await send('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true});
    if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));
    return r.result.value;
  };
  await send('Page.enable');await send('Network.enable');
  await send('Page.setDownloadBehavior',{behavior:'allow',downloadPath:dir});
  const locales=['ar','en','id','hi','pt-BR','es-419','vi','bn','tr','ur','th','fr','de','fil'];
  for(const locale of locales){
    await send('Page.navigate',{url:new URL('/'+locale+'/images-to-pdf',url).href});
    await wait(()=>evaluate("document.readyState==='complete' && document.documentElement.lang==="+JSON.stringify(locale)+" && document.querySelector('#status')?.textContent.includes('20')"));
    const labels=await evaluate("JSON.parse(document.querySelector('#pdf-editor-copy').textContent)");
    assert.equal(await evaluate("document.documentElement.dir"),['ar','ur'].includes(locale)?'rtl':'ltr');
    assert.equal(await evaluate("document.querySelector('#status').textContent"),'0 / 20 '+labels.pages);
    await evaluate("(async()=>{const c=document.createElement('canvas');c.width=20;c.height=30;const b=await new Promise(r=>c.toBlob(r,'image/png'));const d=new DataTransfer();d.items.add(new File([b],'test.png',{type:'image/png'}));const i=document.querySelector('#images');i.files=d.files;i.dispatchEvent(new Event('change'));return true;})()");
    await wait(()=>evaluate("document.querySelectorAll('#pages .page').length===1 && !document.querySelector('#export').disabled"));
    assert.equal(await evaluate("document.querySelector('#pages .page button:nth-child(3)').textContent"),labels.rotate);
    assert.equal(await evaluate("document.querySelector('#pages .page strong').textContent"),labels.page+' 1');
    await evaluate("document.querySelector('#clear').click();true");
    assert.equal(await evaluate("document.querySelector('#status').textContent"),'0 / 20 '+labels.pages);
    console.log('Localized editor PASS: '+locale);
  }
  await send('Page.navigate',{url});
  await wait(()=>evaluate("document.readyState==='complete' && !!document.querySelector('#images') && document.querySelector('#status').textContent.includes('20')"));
  await evaluate("(async()=>{const c=document.createElement('canvas');c.width=100;c.height=160;const ctx=c.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,100,160);ctx.fillStyle='#134c83';ctx.fillRect(10,10,50,70);const blob=await new Promise(r=>c.toBlob(r,'image/png'));const dt=new DataTransfer();for(let i=1;i<=21;i++)dt.items.add(new File([blob],'page-'+i+'.png',{type:'image/png'}));const input=document.querySelector('#images');input.files=dt.files;input.dispatchEvent(new Event('change'));return true;})()");
  await wait(()=>evaluate("document.querySelectorAll('#pages .page').length===20 && !document.querySelector('#export').disabled"));
  assert.match(await evaluate("document.querySelector('#status').textContent"),/20 \/ 20/);
  await evaluate("document.querySelector('#pages .page button:nth-child(3)').click();document.querySelector('#pages .page input[type=range]').value='10';document.querySelector('#pages .page input[type=range]').dispatchEvent(new Event('change'));document.querySelector('#pages .page button:nth-child(2)').click();true");
  assert.equal(await evaluate("document.querySelector('#pages .page .filename').textContent"),'page-2.png');
  await evaluate("document.querySelector('#filename').value='acceptance';document.querySelector('#export').click();true");
  await wait(async()=>{const names=await readdir(dir);return names.includes('acceptance.pdf');},45000);
  const pdf=await readFile(join(dir,'acceptance.pdf'));const latin=pdf.toString('latin1');
  assert(latin.startsWith('%PDF-1.4'));
  assert.equal((latin.match(/\/Type \/Page \/Parent/g)||[]).length,20);
  assert.match(latin,/\/Count 20/);
  assert.match(latin,/\/MediaBox \[0 0 841\.89 595\.28\]/);
  const xref=Number(latin.match(/startxref\n(\d+)\n%%EOF/)[1]);assert.equal(latin.slice(xref,xref+4),'xref');
  assert.equal(network.filter(x=>x.method!=='GET'||(!x.url.startsWith(new URL(url).origin)&&!x.url.startsWith('blob:')&&!x.url.startsWith('data:'))).length,0,'No external requests or uploads permitted');
  console.log('Browser PDF acceptance PASS: 20-page limit, editing, ordering, download, PDF xref and no upload.');
} finally {
  if(ws)ws.close();browser.kill();await new Promise(r=>setTimeout(r,500));await rm(dir,{recursive:true,force:true,maxRetries:4,retryDelay:200});
}
