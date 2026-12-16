(() => {
  'use strict';
  const doc=document, isEn=()=>doc.documentElement.lang==='en', tr=(ar,en)=>isEn()?en:ar;
  const el=(tag,cls,text)=>{const n=doc.createElement(tag);if(cls)n.className=cls;if(text!=null)n.textContent=text;return n;};
  const grids=[],tabs=[];
  const normalize=value=>String(value??'').normalize('NFKC').trim().toLocaleLowerCase();
  const control=(text,fn)=>{const b=el('button','page-link',text);b.type='button';b.addEventListener('click',fn);return b;};
  function syncBootstrap(){const link=doc.getElementById('admin-bootstrap');if(link){const next=isEn()?link.dataset.ltr:link.dataset.rtl;if(link.href!==new URL(next,location.href).href)link.href=next;}}
  function setupGrid(table){
    if(table.dataset.gridReady||table.closest('[data-no-admin-grid]'))return;
    const header=table.tHead?.rows[0]||table.rows[0];if(!header||!header.querySelector('th'))return;
    table.dataset.gridReady='1';table.classList.add('table','table-striped','table-hover','align-middle');
    if(!table.tHead){const head=table.createTHead();head.append(header);}
    const rows=Array.from(table.tBodies).flatMap(b=>Array.from(b.rows));
    const entries=rows.filter(r=>!r.classList.contains('admin-empty-row')&&r.cells.length===header.cells.length&&!(r.cells.length===1&&r.cells[0].colSpan>1));
    const server=table.dataset.serverGrid==='true'||!!table.closest('.card')?.querySelector('.admin-pager:not([data-client-pager])');
    const queryOnServer=table.dataset.serverSort==='true';
    const wrapper=table.parentElement.classList.contains('table-responsive')?table.parentElement:el('div','table-responsive');
    if(wrapper!==table.parentElement){table.before(wrapper);wrapper.append(table);}
    const tools=el('div','admin-grid-tools');wrapper.before(tools);
    const search=el('input','form-control form-control-sm');search.type='search';search.autocomplete='off';
    const size=el('select','form-select form-select-sm');for(const n of [10,25,50,100]){const o=el('option','',String(n));o.value=String(n);size.append(o);}
    const label=el('label','');const labelText=el('span','');label.append(labelText,size);
    const info=el('span','admin-grid-info');info.setAttribute('aria-live','polite');
    if(!queryOnServer)tools.append(search);
    if(!server)tools.append(label);
    tools.append(info);
    let page=0,sortIndex=-1,descending=false;
    const pager=el('div','admin-pager');pager.dataset.clientPager='1';const ul=el('ul','pagination pagination-sm');
    const prev=control('‹',()=>{page=Math.max(0,page-1);render();}),next=control('›',()=>{page++;render();});
    const current=el('span','page-link');for(const node of [prev,current,next]){const li=el('li','page-item');li.append(node);ul.append(li);}
    pager.append(ul);if(!server)wrapper.after(pager);
    const buttons=[];
    if(!queryOnServer)Array.from(header.cells).forEach((th,i)=>{
      if(!th.textContent.trim()||th.querySelector('input,button,a,select')||th.dataset.noSort!==undefined||/^(action|actions|details|الإجراء|الإجراءات|التفاصيل)$/i.test(th.textContent.trim()))return;
      const b=el('button','admin-sort'),caption=el('span',''),arrow=el('span','','↕');
      while(th.firstChild)caption.append(th.firstChild);
      b.type='button';arrow.setAttribute('aria-hidden','true');b.append(caption,arrow);th.append(b);
      b.addEventListener('click',()=>{descending=sortIndex===i?!descending:false;sortIndex=i;page=0;render();});
      buttons.push({th,i,arrow});
    });
    function compare(a,b){const x=normalize(a.cells[sortIndex]?.textContent),y=normalize(b.cells[sortIndex]?.textContent);const numeric=s=>/^-?[\d,.]+%?$/.test(s)?Number(s.replace(/[, %]/g,'')):NaN;const nx=numeric(x),ny=numeric(y);const cmp=Number.isFinite(nx)&&Number.isFinite(ny)?nx-ny:x.localeCompare(y,doc.documentElement.lang,{numeric:true});return descending?-cmp:cmp;}
    function render(){
      const term=normalize(search.value);let filtered=entries.filter(r=>!term||normalize(r.textContent).includes(term));
      if(sortIndex>=0)filtered.sort(compare);
      const per=Number(size.value)||10,max=Math.max(0,Math.ceil(filtered.length/per)-1);page=Math.min(page,max);
      const shown=server?filtered:filtered.slice(page*per,page*per+per);
      const visible=new Set(shown);for(const r of entries)r.hidden=!visible.has(r);
      if(sortIndex>=0&&table.tBodies[0])for(const r of filtered)table.tBodies[0].append(r);
      for(const {th,i,arrow} of buttons){th.setAttribute('aria-sort',sortIndex===i?(descending?'descending':'ascending'):'none');arrow.textContent=sortIndex===i?(descending?'↓':'↑'):'↕';}
      if(server){info.textContent=queryOnServer?tr('الترتيب والبحث على كامل النتائج','Search and sort all results'):tr('بحث وترتيب الصفحة الحالية: ','Current page filter and sort: ')+shown.length+' / '+entries.length;}
      else{info.textContent=tr('عرض ','Showing ')+(filtered.length?page*per+1:0)+'–'+Math.min((page+1)*per,filtered.length)+' / '+filtered.length;current.textContent=(page+1)+' / '+(max+1);prev.disabled=page===0;next.disabled=page>=max;}
      table.dispatchEvent(new Event('admin-grid-change'));
    }
    search.addEventListener('input',()=>{page=0;render();});size.addEventListener('change',()=>{page=0;render();});
    grids.push(()=>{search.placeholder=server?tr('بحث في الصفحة الحالية','Search current page'):tr('بحث في الجدول','Search table');search.setAttribute('aria-label',search.placeholder);labelText.textContent=tr('عدد الصفوف','Rows');prev.setAttribute('aria-label',tr('السابق','Previous'));next.setAttribute('aria-label',tr('التالي','Next'));render();});grids.at(-1)();
  }
  function setupTabs(root){
    const panels=Array.from(root.children).filter(n=>n.hasAttribute('data-admin-panel'));if(panels.length<2)return;
    const nav=el('div','nav nav-tabs admin-panel-tabs');nav.setAttribute('role','tablist');root.before(nav);
    const key='schoolpdf-panel:'+location.pathname+':'+(root.dataset.adminTabs||'main');let saved=null;try{saved=sessionStorage.getItem(key);}catch(_){}
    const url=new URL(location.href);let active=panels.find(p=>p.id&&'#'+p.id===url.hash)?.dataset.adminPanel||url.searchParams.get('panel')||(url.searchParams.has('topic_id')&&root.dataset.adminTabs==='practice'?'questions':saved);
    if(!panels.some(p=>p.dataset.adminPanel===active))active=(panels.some(p=>p.dataset.adminPanel===root.dataset.defaultPanel)?root.dataset.defaultPanel:panels[0].dataset.adminPanel);
    const list=panels.map((p,i)=>{const id=(root.dataset.adminTabs||'main')+'-panel-'+i;const b=el('button','nav-link');b.type='button';b.id=id+'-tab';if(!p.id)p.id=id;p.setAttribute('role','tabpanel');p.setAttribute('aria-labelledby',b.id);b.setAttribute('role','tab');b.setAttribute('aria-controls',p.id);nav.append(b);return {p,b};});
    function select(value,remember=true){active=value;for(const {p,b} of list){const on=p.dataset.adminPanel===value;p.hidden=!on;b.classList.toggle('active',on);b.setAttribute('aria-selected',String(on));b.tabIndex=on?0:-1;}if(remember){try{sessionStorage.setItem(key,value);}catch(_){}try{const next=new URL(location.href);next.searchParams.set('panel',value);history.replaceState(null,'',next);}catch(_){}}}
    list.forEach(({p,b},i)=>{b.addEventListener('click',()=>select(p.dataset.adminPanel));b.addEventListener('keydown',e=>{if(!['ArrowLeft','ArrowRight','Home','End'].includes(e.key))return;e.preventDefault();const d=(e.key==='ArrowRight'?1:-1)*(isEn()?1:-1),n=e.key==='Home'?0:e.key==='End'?list.length-1:(i+d+list.length)%list.length;select(list[n].p.dataset.adminPanel);list[n].b.focus();});});
    tabs.push(()=>{for(const {p,b} of list)b.textContent=tr(p.dataset.tabAr||p.dataset.adminPanel,p.dataset.tabEn||p.dataset.adminPanel);});tabs.at(-1)();select(active,false);
    root.addEventListener('invalid',e=>{const p=e.target.closest('[data-admin-panel]');if(p&&p.hidden)select(p.dataset.adminPanel);},true);
  }
  function setupBulk(){
    const form=doc.getElementById('practice-bulk-form'),table=doc.getElementById('practice-question-grid');if(!form||!table)return;
    const all=table.querySelector('[data-select-all]'),items=()=>Array.from(table.querySelectorAll('input[data-select-question]')),count=form.querySelector('[data-bulk-count]'),submit=form.querySelector('button[type=submit]'),action=form.querySelector('select[name=action]'),field=form.querySelector('[data-bulk-value]'),value=field?.querySelector('input');
    function update(){const visible=items().filter(i=>!i.closest('tr').hidden),selected=items().filter(i=>i.checked);all.checked=visible.length>0&&visible.every(i=>i.checked);all.indeterminate=visible.some(i=>i.checked)&&!all.checked;count.textContent=tr('المحدد: ','Selected: ')+selected.length;const needsValue=['category','tag'].includes(action.value);if(field)field.hidden=!needsValue;if(value){value.disabled=!needsValue;value.required=needsValue;}submit.disabled=!selected.length||!action.value;}
    all.addEventListener('change',()=>{for(const i of items())if(!i.closest('tr').hidden)i.checked=all.checked;update();});
    table.addEventListener('change',update);table.addEventListener('admin-grid-change',update);action.addEventListener('change',update);
    form.addEventListener('submit',e=>{const n=items().filter(i=>i.checked).length;if(!n||!action.value||!confirm(tr('تطبيق الإجراء على '+n+' سؤال محدد؟','Apply action to '+n+' selected questions?')))e.preventDefault();});
    tabs.push(update);update();
  }
  doc.addEventListener('DOMContentLoaded',()=>{syncBootstrap();const sidebar=doc.getElementById('admin-sidebar'),toggle=doc.querySelector('[data-sidebar-toggle]');if(sidebar&&toggle){toggle.addEventListener('click',()=>{const open=sidebar.classList.toggle('is-open');toggle.setAttribute('aria-expanded',String(open));});}doc.querySelectorAll('[data-admin-tabs]').forEach(setupTabs);doc.querySelectorAll('.admin-main table').forEach(setupGrid);setupBulk();new MutationObserver(()=>{syncBootstrap();tabs.forEach(fn=>fn());grids.forEach(fn=>fn());}).observe(doc.documentElement,{attributes:true,attributeFilter:['lang']});});
})();
