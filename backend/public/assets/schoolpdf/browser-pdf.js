(() => {
'use strict';
const $ = id => document.getElementById(id);
const ar = document.body.dataset.locale === 'ar';
const t = (a,b) => ar ? a : b;
const pages = [];
let busy = false, drag = -1, previewQueue = Promise.resolve();
const status = message => { $('status').textContent = message; };
const limit = 20;
function state(value) {
  busy=value;
  $('images').disabled=value;
  $('export').disabled=value || !pages.length;
  $('clear').disabled=value || !pages.length;
  $('progress').hidden=!value;
  document.querySelectorAll('#pages button,#pages input').forEach(el=>{el.disabled=value;});
}
function jpeg(canvas,quality=.88) {
  return new Promise((resolve,reject)=>canvas.toBlob(b=>b?resolve(b):reject(new Error('JPEG encoding failed')),'image/jpeg',quality));
}
async function decode(blob) {
  if (typeof createImageBitmap === 'function') {
    try { return await createImageBitmap(blob,{imageOrientation:'from-image'}); } catch (_) {}
  }
  const url=URL.createObjectURL(blob);
  try { const img=new Image(); img.src=url; await img.decode(); return img; }
  finally { URL.revokeObjectURL(url); }
}
function canvas(w,h) {
  const c=document.createElement('canvas'); c.width=w; c.height=h; return c;
}
async function normalized(file) {
  const img=await decode(file);
  try {
    const w=img.width,h=img.height;
    if(!w||!h||w*h>60000000) throw Error('Image dimensions exceed limit');
    const ratio=Math.min(1,2200/Math.max(w,h));
    const c=canvas(Math.max(1,Math.round(w*ratio)),Math.max(1,Math.round(h*ratio)));
    const ctx=c.getContext('2d',{alpha:false});
    ctx.fillStyle='#fff';ctx.fillRect(0,0,c.width,c.height);ctx.drawImage(img,0,0,c.width,c.height);
    return await jpeg(c,.94);
  } finally { if(img.close) img.close(); }
}
function edited(img,p,max) {
  const x=Math.floor(img.width*p.cropX/100), y=Math.floor(img.height*p.cropY/100);
  const w=img.width-2*x,h=img.height-2*y;
  const scale=Math.min(1,max/Math.max(w,h)), a=Math.max(1,Math.round(w*scale)), b=Math.max(1,Math.round(h*scale));
  const rotated=p.rotation%180!==0;
  const c=canvas(rotated?b:a,rotated?a:b), ctx=c.getContext('2d',{alpha:false});
  ctx.fillStyle='#fff';ctx.fillRect(0,0,c.width,c.height);
  ctx.translate(c.width/2,c.height/2);ctx.rotate(p.rotation*Math.PI/180);
  ctx.drawImage(img,x,y,w,h,-a/2,-b/2,a,b);
  if(p.brightness!==100||p.contrast!==100||p.gray){
    const data=ctx.getImageData(0,0,c.width,c.height), pixels=data.data;
    for(let i=0;i<pixels.length;i+=4){
      for(let j=0;j<3;j++)pixels[i+j]=(pixels[i+j]*p.brightness/100-128)*p.contrast/100+128;
      if(p.gray){const lum=.2126*pixels[i]+.7152*pixels[i+1]+.0722*pixels[i+2];pixels[i]=pixels[i+1]=pixels[i+2]=lum;}
    }
    ctx.putImageData(data,0,0);
  }
  return c;
}
function refresh(p,img) {
  p.dirty=true;
  const revision=++p.revision;
  previewQueue=previewQueue.catch(()=>{}).then(async()=>{
  if(revision!==p.revision||!pages.includes(p)||!img.isConnected)return;
  try {
    const source=await decode(p.blob);
    try {
      const c=edited(source,p,360);
      const b=await jpeg(c,.78);
      if(revision!==p.revision||!pages.includes(p)||!img.isConnected) return;
      if(p.thumb)URL.revokeObjectURL(p.thumb);
      p.thumb=URL.createObjectURL(b);p.dirty=false;img.src=p.thumb;
    } finally { if(source.close)source.close(); }
  } catch(_) { if(revision===p.revision)status(t('تعذر عرض صورة.','Could not preview an image.')); }
  });
}
function move(from,to) {
  if(busy||from===to||from<0||to<0||from>=pages.length||to>=pages.length)return;
  pages.splice(to,0,pages.splice(from,1)[0]); render();
}
function button(label,fn,disabled=false) {
  const b=document.createElement('button');b.type='button';b.textContent=label;b.disabled=disabled;b.addEventListener('click',fn);return b;
}
function render() {
  const root=$('pages');root.replaceChildren();
  pages.forEach((p,i)=>{
    const card=document.createElement('section');card.className='page';
    const title=document.createElement('strong');title.textContent=t('صفحة ','Page ')+(i+1);
    title.draggable=true; title.tabIndex=0;
    title.addEventListener('dragstart',e=>{if(busy){e.preventDefault();return;}drag=i;e.dataTransfer.setData('text/plain',String(i));});
    title.addEventListener('dragend',()=>{drag=-1;});
    card.addEventListener('dragover',e=>{if(drag>=0)e.preventDefault();});
    card.addEventListener('drop',e=>{if(drag>=0){e.preventDefault();e.stopPropagation();move(drag,i);drag=-1;}});
    const name=document.createElement('div');name.className='filename';name.textContent=p.name;
    const image=document.createElement('img');image.alt=t('معاينة الصفحة ','Page preview ')+(i+1);if(p.thumb)image.src=p.thumb;
    const controls=document.createElement('div');
    controls.append(button(t('للأعلى','Earlier'),()=>move(i,i-1),i===0),button(t('للأسفل','Later'),()=>move(i,i+1),i===pages.length-1),button(t('تدوير','Rotate'),()=>{p.rotation=(p.rotation+90)%360;refresh(p,image);}),button(t('حذف','Remove'),()=>{if(p.thumb)URL.revokeObjectURL(p.thumb);pages.splice(i,1);render();}));
    card.append(title,name,image,controls);
    for(const [key,label,min,max] of [['cropX',t('قص أفقي','Horizontal trim'),0,35],['cropY',t('قص رأسي','Vertical trim'),0,35],['brightness',t('السطوع','Brightness'),50,150],['contrast',t('التباين','Contrast'),50,150]]){
      const l=document.createElement('label'),input=document.createElement('input');input.type='range';input.min=min;input.max=max;input.value=p[key];
      l.append(label,input);input.addEventListener('change',()=>{p[key]=Number(input.value);refresh(p,image);});card.append(l);
    }
    const l=document.createElement('label'),check=document.createElement('input');check.type='checkbox';check.checked=p.gray;l.append(t('أبيض وأسود','Grayscale'),check);check.addEventListener('change',()=>{p.gray=check.checked;refresh(p,image);});card.append(l);
    card.append(button(t('إعادة الأصل','Reset edits'),()=>{Object.assign(p,{rotation:0,cropX:0,cropY:0,brightness:100,contrast:100,gray:false});if(p.thumb){URL.revokeObjectURL(p.thumb);p.thumb=null;}render();}));
    root.append(card);if(!p.thumb||p.dirty)refresh(p,image);
  });
  $('export').disabled=busy||!pages.length;$('clear').disabled=busy||!pages.length;
  status(pages.length+' / '+limit+' '+t('صفحة','pages'));
}
async function add(files) {
  if(busy)return;
  const input=Array.from(files), available=limit-pages.length;
  if(!input.length)return;
  if(available<=0){status(t('الحد 20 صفحة. احذف صفحة أو ابدأ ملفاً جديداً.','20-page limit reached. Remove a page or start a new PDF.'));return;}
  state(true);let rejected=0;
  try {
    for(const [index,file] of input.slice(0,available).entries()){
      try{
        if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>15*1024*1024)throw Error('Unsupported file');
        const blob=await normalized(file);
        pages.push({name:file.name,blob,rotation:0,cropX:0,cropY:0,brightness:100,contrast:100,gray:false,revision:0});
      } catch(_){rejected++;}
      $('progress').value=100*(index+1)/Math.min(input.length,available);
    }
  } finally {state(false);$('images').value='';render();}
  if(rejected||input.length>available)status(pages.length+' / '+limit+' — '+t('صور غير مضافة (حد العدد أو النوع أو الحجم أو تعذر القراءة): ','Images skipped (limit, format, size or unreadable): ')+(rejected+Math.max(0,input.length-available)));
}
$('images').addEventListener('change',e=>add(e.target.files));
$('drop').addEventListener('dragover',e=>e.preventDefault());
$('drop').addEventListener('drop',e=>{e.preventDefault();add(e.dataTransfer.files);});
$('clear').addEventListener('click',()=>{if(busy)return;for(const p of pages)if(p.thumb)URL.revokeObjectURL(p.thumb);pages.length=0;render();});
async function pdf() {
  const enc=new TextEncoder(),parts=[],offsets=[0];let pos=0;
  function put(v){const b=typeof v==='string'?enc.encode(v):v;parts.push(b);pos+=b.byteLength;}
  function obj(n,body,stream=null){offsets[n]=pos;put(n+' 0 obj\n'+body);if(stream){put('\nstream\n');put(stream);put('\nendstream');}put('\nendobj\n');}
  put('%PDF-1.4\n');put(new Uint8Array([37,226,227,207,211,10]));
  obj(1,'<< /Type /Catalog /Pages 2 0 R >>');
  obj(2,'<< /Type /Pages /Count '+pages.length+' /Kids ['+pages.map((_,i)=>(3+i*3)+' 0 R').join(' ')+'] >>');
  const size=$('size').value==='a4'?[595.28,841.89]:[612,792],orientation=$('orientation').value,margin=Number($('margin').value)*72/25.4;
  for(const [i,p] of pages.entries()){
    const image=await decode(p.blob);let c;
    try{c=edited(image,p,2200);}finally{if(image.close)image.close();}
    const bytes=new Uint8Array(await (await jpeg(c)).arrayBuffer());
    const land=orientation==='landscape'||(orientation==='auto'&&c.width>c.height);
    const [w,h]=land?[size[1],size[0]]:size;
    const ratio=Math.min((w-2*margin)/c.width,(h-2*margin)/c.height),iw=c.width*ratio,ih=c.height*ratio;
    const n=3+i*3,commands=enc.encode('q\n'+iw.toFixed(3)+' 0 0 '+ih.toFixed(3)+' '+((w-iw)/2).toFixed(3)+' '+((h-ih)/2).toFixed(3)+' cm\n/Im0 Do\nQ\n');
    obj(n,'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '+w+' '+h+'] /Resources << /XObject << /Im0 '+(n+1)+' 0 R >> >> /Contents '+(n+2)+' 0 R >>');
    obj(n+1,'<< /Type /XObject /Subtype /Image /Width '+c.width+' /Height '+c.height+' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '+bytes.byteLength+' >>',bytes);
    obj(n+2,'<< /Length '+commands.byteLength+' >>',commands);
    c.width=c.height=1;$('progress').value=100*(i+1)/pages.length;
  }
  const xref=pos;put('xref\n0 '+offsets.length+'\n0000000000 65535 f \n');
  for(let i=1;i<offsets.length;i++)put(String(offsets[i]).padStart(10,'0')+' 00000 n \n');
  put('trailer\n<< /Size '+offsets.length+' /Root 1 0 R >>\nstartxref\n'+xref+'\n%%EOF\n');
  return new Blob(parts,{type:'application/pdf'});
}
$('export').addEventListener('click',async()=>{
  if(busy||!pages.length)return;
  state(true);$('progress').value=0;status(t('جارٍ إنشاء الملف…','Creating PDF…'));
  try{
    const blob=await pdf(),url=URL.createObjectURL(blob),a=document.createElement('a');
    a.href=url;a.download=($('filename').value.trim().replace(/[\\/:*?"<>|\x00-\x1f]/g,'_').replace(/\.pdf$/i,'')||'SchoolPDF')+'.pdf';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);
    status(t('تم إنشاء الملف. تحقق من التنزيلات.','PDF created. Check your downloads.'));
  }catch(_){status(t('تعذر إنشاء PDF. جرّب صوراً أصغر.','PDF creation failed. Try smaller images.'));}
  finally{state(false);document.querySelectorAll('#pages .page').forEach((card,i)=>{const b=card.querySelectorAll('button');if(b.length>=2){b[0].disabled=i===0;b[1].disabled=i===pages.length-1;}});}
});
render();
})();
