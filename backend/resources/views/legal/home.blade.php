<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover,interactive-widget=resizes-content">
<meta name="theme-color" content="#0755bd">
<title>School PDF | حوّل صورك إلى PDF بمحادثة</title>
<meta name="description" content="School PDF: حوّل صور الواجبات والأوراق إلى ملف PDF مباشرة من المتصفح عبر مساعد تفاعلي، أو حمّل التطبيق المجاني على Google Play.">

<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --blue:#0755bd;--blue-2:#1678ed;--navy:#06275e;--ink:#0b2150;--cyan:#51c9ff;--amber:#ffcb64;
  --green:#12b76a;--violet:#7d42f3;--bg:#eaf1fc;--card:#fff;--line:#dfe9f7;--muted:#587091;
  --shadow:0 10px 30px rgba(10,50,120,.10);--shadow-lg:0 24px 60px rgba(6,39,94,.22);
  font-family:"Cairo","Segoe UI","Noto Sans Arabic",Tahoma,Arial,sans-serif;font-size:16px;font-synthesis:none;color:var(--ink);background:var(--bg)
}
*{box-sizing:border-box}html,body{margin:0}
body{line-height:1.7;-webkit-font-smoothing:antialiased;
  background:radial-gradient(900px 500px at 100% 0,#d6e7ff 0,transparent 60%),radial-gradient(700px 500px at 0 100%,#e6dcff 0,transparent 55%),var(--bg)}
html[dir=ltr] body{line-height:1.6}
a{color:inherit;text-decoration:none}button{font:inherit;cursor:pointer;color:inherit}
:focus-visible{outline:3px solid var(--amber);outline-offset:2px;border-radius:10px}
h1,h2,h3,p{margin:0}.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
.ico{display:inline-grid;place-items:center;flex:none}
/* ---------- Animated icons ---------- */
.ic{width:100%;height:100%;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round;overflow:visible;display:block}
.ico{display:inline-grid;place-items:center;flex:none}
.ic *{transform-box:fill-box;transform-origin:center}
@keyframes ring{50%{transform:scale(1.2)}}@keyframes blink{0%,78%,100%{opacity:.15}88%{opacity:1}}
@keyframes march{to{stroke-dashoffset:-12}}@keyframes bobY{50%{transform:translateY(-3px)}}@keyframes bobYr{50%{transform:translateY(3px)}}
@keyframes pulse{50%{transform:scale(1.25);opacity:.75}}@keyframes sway{50%{transform:rotate(18deg)}}
@keyframes spinX{50%{transform:scaleX(.25)}}@keyframes draw{0%{stroke-dashoffset:40}45%,100%{stroke-dashoffset:0}}
@keyframes hop{0%,100%{transform:translateY(0)}40%{transform:translateY(-5px)}60%{transform:translateY(0)}}
@keyframes inX{50%{transform:translateX(3px)}}@keyframes inXr{50%{transform:translateX(-3px)}}
@keyframes dash{to{stroke-dashoffset:-16}}@keyframes lift{50%{transform:translateY(-4px) rotate(-3deg)}}
@keyframes flyp{0%{transform:translate(0,0)}50%{transform:translate(2px,-2px)}100%{transform:translate(0,0)}}
.ic-camera .lens{animation:ring 2.4s ease-in-out infinite}.ic-camera .flash{animation:blink 2.4s infinite}
.ic-crop .marq{stroke-dasharray:3 3;animation:march 1s linear infinite}.ic-crop .cr1{animation:pulse 2s ease-in-out infinite}.ic-crop .cr2{animation:pulse 2s .5s ease-in-out infinite}
.ic-layers .l1{animation:bobY 2s ease-in-out infinite}.ic-layers .l2{animation:bobY 2s .25s ease-in-out infinite}.ic-layers .l3{animation:bobY 2s .5s ease-in-out infinite}
.ic-reorder .ra{animation:bobY 1.6s ease-in-out infinite}.ic-reorder .rb{animation:bobYr 1.6s ease-in-out infinite}
.ic-compress .a1{animation:inX 1.6s ease-in-out infinite}.ic-compress .a2{animation:inXr 1.6s ease-in-out infinite}
.ic-share .n1{animation:pulse 2s ease-in-out infinite}.ic-share .n2{animation:pulse 2s .35s ease-in-out infinite}.ic-share .n3{animation:pulse 2s .7s ease-in-out infinite}
.ic-upload .arw{animation:hop 1.6s ease-in-out infinite}
.ic-check .ck{stroke-dasharray:40;animation:draw 2.6s ease-in-out infinite}
.ic-cap .tas{transform-origin:top center;animation:sway 2.4s ease-in-out infinite}
.ic-globe .mer{animation:spinX 3s ease-in-out infinite}
.ic-lock .shk{animation:bobY 2.4s ease-in-out infinite}
.ic-help .q{animation:hop 2s ease-in-out infinite}
.ic-file .ln1{animation:bobY 2s ease-in-out infinite}.ic-file .ln2{animation:bobY 2s .2s ease-in-out infinite}.ic-file .ln3{animation:bobY 2s .4s ease-in-out infinite}
.ic-play .tri{animation:pulse 1.8s ease-in-out infinite}
.ic-sheet .gl{stroke-dasharray:4 3;animation:dash 1.2s linear infinite}
.ic-pen .pn{animation:lift 2s ease-in-out infinite}
.ic-bank .bk1{animation:inX 2s ease-in-out infinite}.ic-bank .bk2{animation:inX 2s .3s ease-in-out infinite}.ic-bank .bk3{animation:inX 2s .6s ease-in-out infinite}
.ic-send .pl{animation:flyp 1.8s ease-in-out infinite}
.ic-spark .s1{animation:pulse 2s ease-in-out infinite}.ic-spark .s2{animation:pulse 2s .6s ease-in-out infinite}
.hov:hover .ic *,.hov.act .ic *{animation-duration:.8s!important}


.ic-clip .cl{animation:sway 2.6s ease-in-out infinite}
.ic-bot .ey1,.ic-bot .ey2{animation:blink2 3.2s infinite}.ic-bot .ant{animation:pulse 1.6s infinite}
@keyframes blink2{0%,92%,100%{transform:scaleY(1)}95%{transform:scaleY(.1)}}
.ic-phone .wv{animation:pulse 1.8s ease-in-out infinite}
.ic-chart .b1{animation:bar 1.8s ease-in-out infinite;transform-origin:bottom}.ic-chart .b2{animation:bar 1.8s .2s ease-in-out infinite;transform-origin:bottom}.ic-chart .b3{animation:bar 1.8s .4s ease-in-out infinite;transform-origin:bottom}
@keyframes bar{50%{transform:scaleY(.55)}}
.ic-download .dl{animation:hopd 1.6s ease-in-out infinite}@keyframes hopd{40%{transform:translateY(4px)}}
.btn{position:relative;overflow:hidden;display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:13px;padding:9px 16px;font-weight:700;font-size:14px;transition:transform .15s,box-shadow .15s,background .15s}
.btn:hover{transform:translateY(-2px)}.btn:active{transform:scale(.97)}
.btn .ico{width:20px;height:20px}.btn svg.gp{width:20px;height:20px;fill:currentColor;flex:none}
.btn-white{background:#fff;color:var(--blue);box-shadow:0 10px 22px rgba(0,30,90,.26)}
.btn-blue{background:linear-gradient(135deg,var(--blue-2),var(--blue));color:#fff;box-shadow:0 8px 20px rgba(7,85,189,.3)}
.btn-green{background:linear-gradient(135deg,#1fbf75,#087442);color:#fff;box-shadow:0 8px 20px rgba(8,116,66,.3)}
.btn-outline{background:#fff;color:var(--blue);border:1.5px solid #bcd5f7}
.btn-soon{background:rgba(255,255,255,.1);color:#dbe9ff;border:1.5px dashed rgba(255,255,255,.35);cursor:not-allowed}.btn-soon:hover{transform:none}
.btn-store{padding:7px 16px;text-align:start}.btn-store small{display:block;font-size:10px;font-weight:600;opacity:.75;line-height:1.1}.btn-store strong{display:block;font-size:15.5px;line-height:1.2}
.btn[disabled]{opacity:.6;cursor:progress;transform:none}
.rip{position:absolute;border-radius:50%;background:rgba(255,255,255,.5);transform:scale(0);animation:rip .6s ease-out forwards;pointer-events:none}
.btn-white .rip,.btn-outline .rip{background:rgba(22,120,237,.25)}@keyframes rip{to{transform:scale(3.5);opacity:0}}
.nav{height:56px;padding:0 22px;display:flex;align-items:center;justify-content:space-between;gap:14px}
.brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px;direction:ltr;color:var(--navy)}
.brand .lg{width:34px;height:34px;border-radius:10px;box-shadow:0 4px 12px rgba(6,39,94,.28);display:block}.brand b{color:var(--blue-2)}
.nav-r{display:flex;align-items:center;gap:10px}
.lang{display:flex;border:1.5px solid #c3d6f2;border-radius:99px;padding:3px;direction:ltr;background:#fff}
.lang button{background:transparent;border:0;padding:3px 12px;border-radius:99px;font-size:12px;font-weight:700;color:var(--blue)}.lang button.on{background:var(--blue);color:#fff}
.langs{background:#fff;border:1.5px solid #c3d6f2;border-radius:10px;padding:5px 8px;font:inherit;font-size:12px;color:var(--ink)}
.shell{display:grid;grid-template-columns:300px minmax(0,1fr) 300px;gap:16px;padding:4px 22px 16px;height:calc(100dvh - 56px);min-height:640px;max-width:1600px;margin:0 auto}
.rail{display:flex;flex-direction:column;align-items:center;gap:12px;min-height:0}
@media(max-width:1279px){.shell{grid-template-columns:300px minmax(0,1fr)}.rail{display:none}}
.side{position:relative;color:#fff;border-radius:28px;padding:22px 22px 18px;display:flex;flex-direction:column;gap:14px;overflow:hidden;isolation:isolate;
  background:radial-gradient(420px 300px at 100% 0,rgba(81,201,255,.38),transparent 62%),radial-gradient(380px 300px at 0 100%,rgba(125,66,243,.34),transparent 62%),linear-gradient(165deg,#0a5fd0,#0646aa 50%,#06275e);box-shadow:var(--shadow-lg)}
.side:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.4;background-image:radial-gradient(rgba(255,255,255,.18) 1.2px,transparent 1.2px);background-size:22px 22px;-webkit-mask-image:linear-gradient(180deg,#000,transparent 75%);mask-image:linear-gradient(180deg,#000,transparent 75%)}
.live{align-self:flex-start;display:inline-flex;align-items:center;gap:8px;background:var(--amber);color:#4a3200;font-weight:700;font-size:12px;padding:2px 12px;border-radius:99px}
.live i{width:8px;height:8px;background:#1aa05a;border-radius:50%;animation:ping 2s infinite}
@keyframes ping{0%{box-shadow:0 0 0 0 rgba(26,160,90,.6)}70%,100%{box-shadow:0 0 0 8px rgba(26,160,90,0)}}
.side h1{font-size:30px;font-weight:800;line-height:1.3}
.side h1 em{font-style:normal;background:linear-gradient(90deg,#9ee6ff,#51c9ff);-webkit-background-clip:text;background-clip:text;color:transparent}
html[dir=ltr] .side h1{letter-spacing:-.02em;line-height:1.15}
.side .lead{font-size:13.5px;color:#d9e8ff}
.track{list-style:none;margin:0;padding:12px 14px;display:grid;gap:4px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);border-radius:20px}
.track-t{font-size:12px;font-weight:700;color:#bcd5f7;margin-bottom:2px}
.tk{display:flex;align-items:center;gap:10px;font-size:13.5px;font-weight:600;color:#c6dbfa;transition:color .3s}
.tk .dt{width:28px;height:28px;border-radius:50%;border:2px solid rgba(255,255,255,.3);display:grid;place-items:center;font-size:12px;font-weight:800;transition:.35s;flex:none}
.tk.on{color:#fff}.tk.on .dt{border-color:#fff;background:#fff;color:var(--blue);box-shadow:0 0 0 5px rgba(255,255,255,.16);animation:bump .5s}
.tk.ok{color:#d9ffe9}.tk.ok .dt{border-color:#3fd58b;background:#3fd58b;color:#063d22}
@keyframes bump{40%{transform:scale(1.25)}}
.mini{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}
.mini div{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);border-radius:14px;padding:6px 10px}
.mini strong{display:block;font-size:20px;font-weight:800;line-height:1.25}.mini span{font-size:12px;color:#c6dbfa}
.side .stores{display:flex;flex-wrap:wrap;gap:8px;margin-top:auto}
.side .fine{font-size:11px;color:#a9c4ec}
.chat{position:relative;background:var(--card);border:1px solid var(--line);border-radius:28px;box-shadow:var(--shadow);display:grid;grid-template-rows:auto minmax(0,1fr) auto auto;min-height:0;overflow:hidden}
.c-head{display:flex;align-items:center;gap:12px;padding:12px 18px;border-bottom:1px solid var(--line)}
.av{width:42px;height:42px;border-radius:14px;padding:8px;background:linear-gradient(135deg,var(--blue-2),var(--blue));color:#fff;box-shadow:0 6px 14px rgba(7,85,189,.3);position:relative}
.av:after{content:"";position:absolute;bottom:-2px;inset-inline-end:-2px;width:12px;height:12px;border-radius:50%;background:#22c55e;border:2px solid #fff}
.c-head b{display:block;font-size:15.5px;color:var(--navy);line-height:1.3}.c-head small{font-size:12px;color:var(--muted)}
.c-head .hb{margin-inline-start:auto;display:flex;gap:6px}
.c-head .hb button{border:1.5px solid var(--line);background:#fff;border-radius:11px;padding:4px 12px;font-size:12.5px;font-weight:700;color:var(--muted);display:flex;gap:6px;align-items:center}
.c-head .hb button:hover{color:var(--blue);border-color:#bcd5f7}.c-head .hb .ico{width:16px;height:16px}
.log{overflow-y:auto;padding:18px 18px 8px;display:flex;flex-direction:column;gap:12px;background:linear-gradient(180deg,#f7faff,#fff 40%)}
.row{display:flex;gap:9px;align-items:flex-end;max-width:min(680px,92%);animation:msg .38s cubic-bezier(.3,1.3,.5,1) both}
@keyframes msg{from{opacity:0;transform:translateY(12px) scale(.97)}}
.row .av{width:30px;height:30px;border-radius:10px;padding:6px;box-shadow:none}.row .av:after{display:none}
.row.me{align-self:flex-end;flex-direction:row-reverse}
.bub{background:#f0f5fd;border:1px solid #e2ebf8;border-radius:18px;border-end-start-radius:6px;padding:9px 14px;font-size:14.5px;line-height:1.7}
.row.me .bub{background:linear-gradient(135deg,var(--blue-2),var(--blue));color:#fff;border:0;border-radius:18px;border-end-end-radius:6px}
.bub b{color:var(--navy)}.row.me .bub b{color:#fff}
.bub p+p{margin-top:6px}
.bub .acts{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.typing{display:inline-flex;gap:4px;padding:14px 16px}
.typing i{width:7px;height:7px;border-radius:50%;background:#8aa7cf;animation:ty 1s infinite}.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}
@keyframes ty{0%,60%,100%{transform:translateY(0);opacity:.5}30%{transform:translateY(-5px);opacity:1}}
.wide{max-width:min(760px,100%);width:100%}
.wide .bub{flex:1;min-width:0;background:#fff;border:1.5px solid #d8e6f8;box-shadow:0 8px 22px rgba(10,50,120,.08)}
.st4{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:8px 0}
.st4 div{background:#f3f8ff;border:1px solid #dbe8fb;border-radius:14px;padding:6px 4px;text-align:center}
.st4 strong{display:block;font-size:20px;font-weight:800;color:var(--blue);line-height:1.25}.st4 span{font-size:12px;color:var(--muted);font-weight:600}
.flow4{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:8px 0}
.flow4 div{background:#f6faff;border:1px solid #dbe8fb;border-radius:14px;padding:8px;text-align:center;font-size:12.5px;line-height:1.4}
.flow4 .ico{width:34px;height:34px;margin:0 auto 4px;color:var(--blue-2)}
.flow4 b{display:block;font-size:13px}
.tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}.tags span{background:#eef4ff;color:var(--blue);border:1px solid #d6e5fa;border-radius:99px;padding:0 10px;font-size:12px;font-weight:700}
.small{font-size:12px;color:var(--muted)}
.ws-top{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.ws-top .ico{width:36px;height:36px;border-radius:11px;padding:7px;background:#e1efff;color:var(--blue-2)}
.ws-top b{font-size:15px}.ws-top small{display:block;font-size:12px;color:var(--muted);line-height:1.3}
.ws-top .cnt{margin-inline-start:auto;background:var(--navy);color:#fff;border-radius:99px;font-size:12px;font-weight:700;padding:1px 10px}
.drop{display:flex;align-items:center;gap:14px;border:2px dashed #9fc2f2;background:linear-gradient(180deg,#f5f9ff,#eaf3ff);border-radius:18px;padding:14px 16px;cursor:pointer;transition:.2s}
.drop:hover,.drop:focus-visible{border-color:var(--blue-2);background:#e4f0ff}
.drop .up{width:46px;height:46px;padding:11px;border-radius:14px;background:linear-gradient(135deg,var(--blue-2),var(--blue));color:#fff;box-shadow:0 8px 18px rgba(7,85,189,.3)}
.drop b{display:block;font-size:14.5px;color:var(--navy);line-height:1.4}.drop small{color:var(--muted);font-size:12.5px}
.drop.sm{padding:7px 12px}.drop.sm .up{width:32px;height:32px;padding:7px;border-radius:10px}.drop.sm small{display:none}
.thumbs{display:grid;grid-template-columns:repeat(auto-fill,minmax(96px,1fr));gap:9px;margin-top:10px;max-height:236px;overflow:auto;padding:2px}
.ti{background:#f5f9ff;border:1px solid var(--line);border-radius:13px;padding:5px;position:relative;animation:tpop .35s cubic-bezier(.3,1.5,.5,1)}
@keyframes tpop{from{opacity:0;transform:scale(.7)}}
.ti .im{height:72px;border-radius:8px;background:#e9eef6;display:grid;place-items:center;overflow:hidden}
.ti img{max-width:100%;max-height:100%;object-fit:contain;transition:transform .25s}
.ti .pn{z-index:2;position:absolute;top:3px;inset-inline-start:3px;background:var(--navy);color:#fff;font-size:11px;font-weight:700;min-width:20px;height:20px;border-radius:10px;display:grid;place-items:center;padding:0 5px}
.ti .ac{display:flex;gap:3px;margin-top:5px}
.ti .ac button{flex:1;height:24px;border-radius:7px;border:1px solid #cfdef3;background:#fff;color:var(--blue);font-weight:700;font-size:13px;line-height:1;padding:0}
.ti .ac button:hover{background:#e4f0ff}.ti .ac .rm{color:#d33}.ti .ac button:disabled{opacity:.3;cursor:not-allowed}
.optr{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center;margin-top:10px;padding-top:10px;border-top:1px solid var(--line)}
.seg{display:inline-flex;background:#eef4fd;border-radius:11px;padding:3px;gap:2px}
.seg button{border:0;background:transparent;border-radius:8px;padding:2px 11px;font-size:12.5px;font-weight:700;color:var(--muted);transition:.2s}
.seg button[aria-pressed=true]{background:#fff;color:var(--blue);box-shadow:0 2px 8px rgba(10,50,120,.12)}
.og{display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:var(--muted)}
.og input{font:inherit;font-size:13px;border:1.5px solid #cfdef3;border-radius:9px;padding:2px 9px;width:140px;color:var(--ink)}
.mkrow{display:flex;gap:8px;align-items:center;margin-top:10px;flex-wrap:wrap}
.prog{height:7px;border-radius:7px;background:#e4eefc;overflow:hidden;margin-top:10px;display:none}.prog.on{display:block}
.prog i{display:block;height:100%;width:0;border-radius:7px;background:linear-gradient(90deg,var(--cyan),var(--blue-2));transition:width .25s}
.priv{display:flex;align-items:center;gap:6px;font-size:11.5px;color:var(--muted);margin-top:8px}.priv .ico{width:15px;height:15px}
.doneCard{display:flex;align-items:center;gap:12px}
.pdfi{position:relative;width:46px;height:56px;border-radius:8px;background:#fff;border:1px solid #d8e5f7;box-shadow:0 6px 14px rgba(10,50,120,.15);flex:none}
.pdfi b{position:absolute;bottom:8px;left:50%;transform:translateX(-50%);background:#e5484d;color:#fff!important;font-size:10px;padding:0 6px;border-radius:4px}
.pdfi .okc{position:absolute;top:-8px;inset-inline-end:-8px;width:22px;height:22px;border-radius:50%;background:#12b76a;color:#fff;border:2px solid #fff;padding:3px;animation:tpop .5s .2s both cubic-bezier(.3,1.7,.5,1)}
.doneCard b.fn{display:block;font-size:14px;direction:ltr;text-align:start;word-break:break-all}
.quick{display:flex;gap:8px;padding:8px 16px;overflow-x:auto;scrollbar-width:none;border-top:1px solid var(--line);background:#fff}
.quick::-webkit-scrollbar{display:none}
.qr{flex:none;display:inline-flex;align-items:center;gap:7px;border:1.5px solid #cfe0f6;background:#f5f9ff;color:var(--blue);border-radius:99px;padding:5px 14px 5px 10px;font-size:13.5px;font-weight:700;transition:background .2s,color .2s,transform .2s;animation:msg .4s both}
.qr:hover{background:var(--blue-2);color:#fff;border-color:var(--blue-2);transform:translateY(-2px)}
.qr .ico{width:22px;height:22px}
.comp{display:flex;align-items:center;gap:8px;padding:10px 14px 6px;background:#fff;margin:0}
.comp .att{width:44px;height:44px;border-radius:14px;border:1.5px solid #cfe0f6;background:#f5f9ff;color:var(--blue);padding:9px;transition:.2s;flex:none}
.comp .att:hover{background:#e4f0ff}
.comp input[type=text]{flex:1;min-width:0;font:inherit;font-size:14.5px;border:1.5px solid #cfe0f6;border-radius:14px;padding:9px 14px;color:var(--ink);background:#fbfdff}
.comp input[type=text]:focus{outline:0;border-color:var(--blue-2);box-shadow:0 0 0 4px rgba(22,120,237,.12)}
.comp .snd{width:44px;height:44px;border-radius:14px;border:0;background:linear-gradient(135deg,var(--blue-2),var(--blue));color:#fff;padding:10px;box-shadow:0 6px 14px rgba(7,85,189,.3);transition:.2s;flex:none}
.comp .snd:hover{transform:translateY(-2px)}
html[dir=rtl] .comp .snd svg{transform:scaleX(-1)}
.c-note{font-size:11px;color:var(--muted);text-align:center;padding:0 14px 8px;background:#fff;margin:0}
.dz{position:absolute;inset:8px;z-index:20;border-radius:24px;border:3px dashed var(--blue-2);background:rgba(232,242,255,.94);display:none;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:var(--navy);font-weight:800;font-size:19px;pointer-events:none}
.dz.on{display:flex;animation:fade .2s}.dz .ico{width:70px;height:70px;padding:16px;border-radius:22px;background:linear-gradient(135deg,var(--blue-2),var(--blue));color:#fff}
.cf{position:fixed;width:8px;height:12px;border-radius:2px;pointer-events:none;z-index:200;animation:cf 1.1s ease-out forwards}
@keyframes cf{to{transform:translate(var(--dx),var(--dy)) rotate(var(--r));opacity:0}}
/* ---------- Pop-up ---------- */
.modal{position:fixed;inset:0;z-index:100;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(4,22,56,.62);backdrop-filter:blur(5px);animation:fade .25s}
.modal[hidden]{display:none}@keyframes fade{from{opacity:0}}@keyframes pop{from{opacity:0;transform:translateY(18px) scale(.96)}}
.m-card{position:relative;width:100%;max-width:500px;max-height:calc(100dvh - 24px);overflow:auto;background:#fff;border-radius:28px;box-shadow:0 30px 80px rgba(0,20,70,.5);animation:pop .35s cubic-bezier(.2,.8,.2,1)}
.m-top{background:radial-gradient(400px 200px at 90% 0,rgba(81,201,255,.45),transparent 60%),linear-gradient(150deg,#0a62d6,#06275e);color:#fff;padding:26px 26px 22px;border-radius:28px 28px 0 0}
.m-top .brand{color:#fff;font-size:17px;margin-bottom:10px;width:max-content;max-width:calc(100% - 48px)}.m-top .brand b{color:var(--cyan)}.m-top .brand .lg{width:30px;height:30px}
.m-top h2{font-size:clamp(21px,4.6vw,26px);font-weight:800;line-height:1.45}.m-top p{margin-top:6px;color:#d9e8ff;font-size:14.5px}
.m-close{position:absolute;top:12px;inset-inline-end:12px;width:36px;height:36px;border-radius:50%;border:0;background:rgba(255,255,255,.18);color:#fff;font-size:22px;line-height:1;display:grid;place-items:center}
.m-close:hover{background:rgba(255,255,255,.32)}
.m-body{padding:18px 26px 22px}
.m-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:9px}
.m-stat{background:#f3f8ff;border:1px solid #dbe8fb;border-radius:16px;padding:9px 4px;text-align:center}
.m-stat strong{display:block;font-size:23px;font-weight:800;color:var(--blue);line-height:1.2}.m-stat span{font-size:12.5px;font-weight:600;color:var(--muted)}
.m-sub{font-size:13px;font-weight:700;color:var(--navy);margin:14px 0 6px}
.bars{display:grid;gap:7px}.bar{display:grid;grid-template-columns:92px 1fr 36px;gap:10px;align-items:center;font-size:13px;font-weight:600}
.bar i{display:block;height:9px;border-radius:9px;background:#e4eefc;position:relative;overflow:hidden}
.bar i:after{content:"";position:absolute;inset-block:0;inset-inline-start:0;width:var(--w);border-radius:9px;background:linear-gradient(90deg,var(--cyan),var(--blue-2));transform-origin:left;animation:grow .9s .2s both}
html[dir=rtl] .bar i:after{transform-origin:right}@keyframes grow{from{transform:scaleX(0)}}
.bar em{font-style:normal;color:var(--muted);text-align:end}
.m-cta{display:grid;gap:9px;margin-top:18px}.m-cta .btn{width:100%}
.m-fine{font-size:11.5px;color:var(--muted);margin-top:10px;text-align:center}
@media(max-width:420px){.m-stats{grid-template-columns:repeat(2,1fr)}.m-top,.m-body{padding-inline:18px}.bar{grid-template-columns:80px 1fr 34px}}


/* ---------- Ad slots (placeholders) ---------- */
.ad{display:flex;flex-direction:column;align-items:center;gap:4px;margin-inline:auto;max-width:100%}
.ad-l{font-size:11px;font-weight:600;color:#7d8fa8;letter-spacing:.02em;align-self:stretch;text-align:center}
.ad-box{position:relative;display:grid;place-items:center;text-align:center;max-width:100%;border:1.5px dashed #b9c9df;border-radius:10px;color:#7d8fa8;font-size:12px;font-weight:600;line-height:1.5;
  background:repeating-linear-gradient(135deg,#f4f7fb 0 12px,#eef2f8 12px 24px)}
.ad-box b{display:block;font-size:13px;color:#5d7393;direction:ltr}
.ad-600{width:300px;height:600px}.ad-250{width:300px;height:250px}.ad-lb{width:728px;height:90px}.ad-in{width:100%;max-width:728px;height:280px}
@media(max-height:820px){.rail .ad-600{height:calc(100dvh - 120px);min-height:250px}}
.ad-mob{display:none;padding:44px 10px 8px}
@media(max-width:960px){.ad-top{display:none!important}}
@media(max-width:760px){.ad-lb{width:320px;height:100px}.ad-in{height:250px;max-width:300px}}

/* ---------- Content (server-rendered, crawlable) ---------- */
.content{max-width:1180px;margin:0 auto;padding:10px 22px 0}
.sec{background:#fff;border:1px solid var(--line);border-radius:26px;box-shadow:var(--shadow);padding:28px 30px;margin-top:22px}
.sec>h2{font-size:24px;font-weight:800;color:var(--navy);line-height:1.4}
.sec .sub{color:var(--muted);margin-top:4px;font-size:15px}
.ad-gap{padding:30px 0 8px}
.guide{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:18px}
.g{background:#f6faff;border:1px solid #dbe8fb;border-radius:20px;padding:18px}
.g .ico{width:46px;height:46px;border-radius:14px;padding:10px;background:#e1efff;color:var(--blue-2);margin-bottom:8px}
.g h3{font-size:16.5px;font-weight:700;color:var(--navy)}.g p{font-size:14px;color:var(--muted);margin-top:4px}
.tips{margin:18px 0 0;padding:0;list-style:none;display:grid;grid-template-columns:repeat(2,1fr);gap:8px 22px}
.tips li{position:relative;padding-inline-start:26px;font-size:14.5px}
.tips li:before{content:"✓";position:absolute;inset-inline-start:0;top:1px;width:19px;height:19px;border-radius:50%;background:#dcf6e8;color:#0e9d5b;font-size:11px;font-weight:800;display:grid;place-items:center}
.fgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:18px}
.ft{display:flex;gap:12px;align-items:flex-start;padding:14px;border-radius:18px;border:1px solid var(--line);transition:transform .2s,box-shadow .2s}
.ft:hover{transform:translateY(-3px);box-shadow:0 12px 24px rgba(10,50,120,.1)}
.ft .ico{width:44px;height:44px;border-radius:13px;padding:10px;background:#eef4ff;color:var(--blue-2)}
.ft h3{font-size:15.5px;font-weight:700}.ft p{font-size:13.5px;color:var(--muted)}
.edu2{display:grid;grid-template-columns:1.1fr .9fr;gap:24px;align-items:center}
.edu2 ol{margin:14px 0 0;padding-inline-start:20px;display:grid;gap:6px;font-size:14.5px}
.edu2 .acts{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
.edu2 .note{font-size:12.5px;color:var(--muted);margin-top:10px}
.edu2 .vis{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
.edu2 .vis div{background:#f6faff;border:1px solid #dbe8fb;border-radius:16px;padding:14px;text-align:center;font-weight:700;font-size:14px}
.edu2 .vis .ico{width:38px;height:38px;margin:0 auto 4px;color:var(--violet)}
.faq{display:grid;gap:10px;margin-top:16px}
.faq details{background:#f6faff;border:1px solid var(--line);border-radius:16px;padding:0 18px}
.faq details[open]{background:#fff;border-color:#b5d0f5}
.faq summary{cursor:pointer;padding:12px 0;font-weight:700;list-style:none;display:flex;justify-content:space-between;gap:10px}
.faq summary::-webkit-details-marker{display:none}
.faq summary:after{content:"+";font-size:22px;color:var(--blue-2);line-height:1;transition:transform .25s}.faq details[open] summary:after{transform:rotate(45deg)}
.faq p{margin:0 0 14px;color:var(--muted);font-size:14.5px}
.foot{max-width:1180px;margin:34px auto 0;padding:22px 22px 30px;border-top:1px solid #d3e0f2;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:13px;color:var(--muted)}
.foot nav{display:flex;gap:16px;flex-wrap:wrap}.foot a:hover{color:var(--blue);text-decoration:underline}
@media(max-width:960px){.guide,.fgrid{grid-template-columns:1fr 1fr}.edu2{grid-template-columns:1fr}.tips{grid-template-columns:1fr}.sec{padding:20px 18px}.content{padding:0 10px}}
@media(max-width:560px){.guide,.fgrid{grid-template-columns:1fr}}

/* ---------- Welcome card: NON-blocking slide-in (replaces full-screen modal) ---------- */
.modal{inset:auto auto 18px 18px!important;left:auto!important;background:none!important;backdrop-filter:none!important;padding:0!important;display:block!important;width:300px;max-width:calc(100vw - 24px);animation:slidein .45s cubic-bezier(.2,.9,.3,1)!important}
html[dir=rtl] .modal{right:18px!important;left:auto!important}
html[dir=ltr] .modal{left:18px!important;right:auto!important}
.modal[hidden]{display:none!important}
@keyframes slidein{from{opacity:0;transform:translateY(30px)}}
.modal .m-card{max-width:none;border-radius:22px;box-shadow:0 22px 60px rgba(0,20,70,.35)}
.modal .m-top{padding:18px 20px 14px;border-radius:22px 22px 0 0}.modal .m-top h2{font-size:19px}.modal .m-top p{font-size:13px}
.modal .m-body{padding:12px 20px 16px}.modal .m-stat strong{font-size:19px}.modal .m-stat span{font-size:11.5px}
.modal .m-sub,.modal .bars{display:none}.modal .m-cta{grid-template-columns:1fr;gap:7px;margin-top:10px}.modal .m-fine{margin-top:6px;font-size:10.5px}
.modal .m-stats{grid-template-columns:repeat(4,1fr);gap:6px}.modal .m-stat{padding:6px 2px;border-radius:12px}.modal .m-stat strong{font-size:16px}.modal .m-stat span{font-size:11px}
.modal .m-top .brand{margin-bottom:6px;font-size:15px}.modal .m-top .brand .lg{width:26px;height:26px}.modal .m-top h2{font-size:17px;line-height:1.5}
.modal .btn-store{padding:6px 14px}.modal .m-cta .btn{padding-block:7px}
@media(max-width:960px){.modal{bottom:10px}html[dir=rtl] .modal,html[dir=ltr] .modal{left:12px!important;right:12px!important;width:auto}.modal .m-top p,.modal .m-fine{display:none}.modal .m-cta{grid-template-columns:1fr 1fr}}

@media(max-width:960px){
  .shell{grid-template-columns:minmax(0,1fr);grid-template-rows:auto minmax(0,1fr);padding:0 10px 10px;gap:10px;height:calc(100svh - 52px);min-height:560px}
  .ad-mob{display:flex}
  .side{flex-direction:row;align-items:center;flex-wrap:wrap;padding:10px 14px;gap:8px 12px;border-radius:20px}
  .side .live,.side .lead,.side .mini,.side .fine,.track-t{display:none}
  .side h1{font-size:17px;flex:1;min-width:150px}.side h1 br{display:none}
  .track{flex-basis:100%;display:flex;justify-content:space-between;padding:6px 8px;order:3}
  .tk{font-size:11.5px;gap:5px}.tk .dt{width:22px;height:22px;font-size:11px}
  .side .stores{margin:0}.side .stores .btn-soon{display:none}
  .nav{padding:0 12px;height:52px}.langs{display:none}
  .chat{border-radius:20px}.log{padding:12px 10px 6px}.row{max-width:96%}
  .c-head{padding:8px 12px}.c-head .hb span.t{display:none}
  .flow4{grid-template-columns:repeat(2,1fr)}.st4{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:480px){.tk span.t{display:none}.nav .btn{display:none}.side .stores{flex-basis:100%}.side .stores .btn{flex:1}.c-note{display:none}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
<link rel="canonical" href="{{ url('/') }}">
<link rel="icon" href="{{ asset('brand-icon.png') }}">
@foreach(config('marketing.locales') as $code => $entry)
<link rel="alternate" hreflang="{{ $code }}" href="{{ url('/'.$code) }}">
@endforeach
@include('marketing.partials.adsense-verification')
<style>.ad,.rail{display:none!important}.shell{grid-template-columns:300px minmax(0,1fr)!important}@media(max-width:960px){.shell{grid-template-columns:minmax(0,1fr)!important}}.fine,.m-fine{display:none}.sec img{max-width:100%}</style>
<style>.legacy-info .features,.legacy-info .office-grid,.legacy-info .shots,.legacy-info .step-band{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px}.legacy-info section{padding:24px 0}.legacy-info .feature,.legacy-info .office-card,.legacy-info .shot{background:white;border:1px solid #dce8fa;border-radius:14px;padding:12px}.legacy-info svg{width:28px;height:28px}.legacy-info .store{display:inline-flex;gap:10px;opacity:.65}.legacy-info .shot img{max-width:100%}.hero-brand{background-image:url("{{ asset('landing/hero-ornaments.svg') }}");background-size:cover}</style><style>.legacy-info .shots{min-height:338px;height:338px;overflow:auto}.legacy-info .shots{direction:ltr}.brand{direction:ltr}.hw-nav-link{font-size:13px}</style></head>
<body>
@php $stats = \App\Services\PublicPracticeLandingStats::read(); @endphp
<header class="nav">
  <a class="brand" href="{{ url('/') }}" aria-label="School PDF"><span class="lg" data-ico="logo"></span><span>School <b>PDF</b></span></a>
  <div class="nav-r">
    <select class="langs" aria-label="Website language" onchange="if(this.value)location.href=this.value"><option value="">🌐 14 Languages</option>@foreach(config('marketing.locales') as $code=>$entry)<option value="{{ url('/'.$code) }}">{{ $entry['name'] }}</option>@endforeach</select>
    <a class="hw-nav-link" href="{{ route('homework.teacher.signup') }}?lang=ar" data-homework-auth="signup"><span data-i18n-ar="للمدرسين وأولياء الأمور" data-i18n-en="Teachers and parents">للمدرسين وأولياء الأمور</span></a><div class="lang" role="group" aria-label="Language"><button type="button" data-lang="en">EN</button><button type="button" data-lang="ar" class="on">AR</button></div>
    <a class="btn btn-blue" href="{{ config('marketing.store_url') }}" data-store target="_blank" rel="noopener noreferrer"><span data-i18n-ar="تحميل التطبيق" data-i18n-en="Get the app">تحميل التطبيق</span></a>
  </div>
</header>
<main class="shell">
  <aside class="side">
    <span class="live"><i></i><span data-i18n-ar="متاح الآن مجانًا على Google Play" data-i18n-en="Free on Google Play">متاح الآن مجانًا على Google Play</span></span>
    <h1 class="hero-brand"><span data-i18n-ar="صوّر ورقتك." data-i18n-en="Snap your page.">صوّر ورقتك.</span><br><em><span data-i18n-ar="خذ PDF جاهز." data-i18n-en="Get a ready PDF.">خذ PDF جاهز.</span></em></h1>
    <p class="lead"><span data-i18n-ar="تكلّم مع مساعد School PDF، أرسل صورك، واستلم ملف PDF مرتّب — كل ذلك داخل المتصفح." data-i18n-en="Chat with the School PDF assistant, send your photos and get a tidy PDF back — all in your browser.">تكلّم مع مساعد School PDF، أرسل صورك، واستلم ملف PDF مرتّب — كل ذلك داخل المتصفح.</span></p>
    <ol class="track" id="track" aria-label="Progress">
      <li class="track-t"><span data-i18n-ar="خطواتك الآن" data-i18n-en="Your progress">خطواتك الآن</span></li>
      <li class="tk on" data-k="0"><span class="dt">1</span><span class="t"><span data-i18n-ar="أرسل الصور" data-i18n-en="Send photos">أرسل الصور</span></span></li>
      <li class="tk" data-k="1"><span class="dt">2</span><span class="t"><span data-i18n-ar="رتّب ودوّر" data-i18n-en="Arrange">رتّب ودوّر</span></span></li>
      <li class="tk" data-k="2"><span class="dt">3</span><span class="t"><span data-i18n-ar="أنشئ PDF" data-i18n-en="Create PDF">أنشئ PDF</span></span></li>
      <li class="tk" data-k="3"><span class="dt">4</span><span class="t"><span data-i18n-ar="شارك أو احفظ" data-i18n-en="Share or save">شارك أو احفظ</span></span></li>
    </ol>
    
    <div class="mini"><div><strong data-count="{{ (int)($stats['questions'] ?? 0) }}">{{ number_format($stats['questions'] ?? 0) }}</strong><span><span data-i18n-ar="سؤال تدريب" data-i18n-en="Practice questions">سؤال تدريب</span></span></div><div><strong data-count="{{ (int)($stats['subjects'] ?? 0) }}">{{ number_format($stats['subjects'] ?? 0) }}</strong><span><span data-i18n-ar="مادة" data-i18n-en="Subjects">مادة</span></span></div></div>
    <div class="stores">
      <a class="btn btn-white btn-store" href="{{ config('marketing.store_url') }}" data-store target="_blank" rel="noopener noreferrer"><svg class="gp" viewBox="0 0 32 32"><path d="M4 2v28l15-14L4 2zm2-1 18 10-5 4L6 1zm18 20L6 31l13-14 5 4zm2-9 5 3c1 .6 1 1.4 0 2l-5 3-5-4 5-4z"/></svg><span><small>GET IT ON</small><strong>Google Play</strong></span></a>
      <span class="btn btn-soon btn-store" aria-disabled="true"><span><small><span data-i18n-ar="قريبًا على" data-i18n-en="COMING SOON">قريبًا على</span></small><strong>App Store</strong></span></span>
    </div>
    
  </aside>
  <section class="chat" id="chat" aria-label="School PDF assistant">
    <div class="c-head">
      <span class="ico av" data-ico="bot"></span>
      <div><b><span data-i18n-ar="مساعد School PDF" data-i18n-en="School PDF assistant">مساعد School PDF</span></b><small><span data-i18n-ar="متصل · يرد فورًا" data-i18n-en="Online · replies instantly">متصل · يرد فورًا</span></small></div>
      <div class="hb"><button type="button" id="restart"><span class="ico" data-ico="reorder"></span><span class="t"><span data-i18n-ar="من البداية" data-i18n-en="Restart">من البداية</span></span></button></div>
    </div>
    <div class="log" id="log" role="log" aria-live="polite"></div>
    <div class="quick" id="quick"></div>
    <div>
      <form class="comp" id="comp" autocomplete="off">
        <button class="att" type="button" id="att" aria-label="Attach photos" title="Attach photos"><span class="ico" data-ico="clip"></span></button>
        <input id="q" type="text" maxlength="200" aria-label="Message">
        <button class="snd" type="submit" aria-label="Send"><span class="ico" data-ico="send"></span></button>
        <input class="sr" type="file" id="file" accept="image/*" multiple>
      </form>
      <p class="c-note"><span data-i18n-ar="مساعد بمسارات جاهزة وليس ذكاءً اصطناعيًا · الصور تُعالَج على جهازك ولا تُرفع." data-i18n-en="Rule-based assistant, not AI · photos are processed on your device, never uploaded.">مساعد بمسارات جاهزة وليس ذكاءً اصطناعيًا · الصور تُعالَج على جهازك ولا تُرفع.</span></p>
    </div>
    <div class="dz" id="dz"><span class="ico" data-ico="upload"></span><span data-i18n-ar="أفلت الصور هنا" data-i18n-en="Drop your photos here">أفلت الصور هنا</span></div>
  </section>
  
  <aside class="rail" aria-label="Advertisements">
    <div class="ad"><span class="ad-l"><span data-i18n-ar="إعلانات" data-i18n-en="Advertisements">إعلانات</span></span><div class="ad-box ad-600"><div><b>300 × 600</b>AdSense<br><span data-i18n-ar="مساحة إعلان (معاينة)" data-i18n-en="Ad slot (preview)">مساحة إعلان (معاينة)</span></div></div></div>
    
  </aside>
</main>
<div class="content">@include('marketing.partials.web-pdf-promo',['toolLocale'=>'ar'])</div>


<div class="ad ad-mob"><span class="ad-l"><span data-i18n-ar="إعلانات" data-i18n-en="Advertisements">إعلانات</span></span><div class="ad-box ad-250"><div><b>300 × 250</b>AdSense<br><span data-i18n-ar="مساحة إعلان (معاينة)" data-i18n-en="Ad slot (preview)">مساحة إعلان (معاينة)</span></div></div></div>

<div class="content">
  
  <div class="ad ad-gap ad-top"><span class="ad-l"><span data-i18n-ar="إعلانات" data-i18n-en="Advertisements">إعلانات</span></span><div class="ad-box ad-lb"><div><b>728 × 90 / 320 × 100</b>AdSense · <span data-i18n-ar="متجاوب" data-i18n-en="responsive">متجاوب</span></div></div></div>

  <article class="sec" id="guide">
    <h2><span data-i18n-ar="كيف تحوّل صور الواجب إلى ملف PDF واحد مرتّب؟" data-i18n-en="How to turn homework photos into one tidy PDF">كيف تحوّل صور الواجب إلى ملف PDF واحد مرتّب؟</span></h2>
    <p class="sub"><span data-i18n-ar="دليل سريع يساعدك على الحصول على ملف واضح وصغير الحجم وجاهز للإرسال للمعلم." data-i18n-en="A quick guide to getting a clear, small PDF that is ready to send to your teacher.">دليل سريع يساعدك على الحصول على ملف واضح وصغير الحجم وجاهز للإرسال للمعلم.</span></p>
    <div class="guide">
      <div class="g"><span class="ico" data-ico="camera"></span><h3><span data-i18n-ar="1. التقط صورًا واضحة" data-i18n-en="1. Take clear photos">1. التقط صورًا واضحة</span></h3><p><span data-i18n-ar="ضع الورقة على سطح مستوٍ وفي إضاءة جيدة، وصوّرها من الأعلى مباشرة دون ظلال." data-i18n-en="Place the page on a flat surface in good light and shoot straight from above, without shadows.">ضع الورقة على سطح مستوٍ وفي إضاءة جيدة، وصوّرها من الأعلى مباشرة دون ظلال.</span></p></div>
      <div class="g"><span class="ico" data-ico="reorder"></span><h3><span data-i18n-ar="2. رتّب ودوّر الصفحات" data-i18n-en="2. Order and rotate pages">2. رتّب ودوّر الصفحات</span></h3><p><span data-i18n-ar="أضف الصور إلى مساحة العمل، ثم غيّر ترتيبها ودوّر أي صفحة مقلوبة قبل الإنشاء." data-i18n-en="Add the photos to the workspace, then reorder them and rotate any sideways page before creating the file.">أضف الصور إلى مساحة العمل، ثم غيّر ترتيبها ودوّر أي صفحة مقلوبة قبل الإنشاء.</span></p></div>
      <div class="g"><span class="ico" data-ico="compress"></span><h3><span data-i18n-ar="3. اختر الجودة المناسبة" data-i18n-en="3. Choose the right quality">3. اختر الجودة المناسبة</span></h3><p><span data-i18n-ar="«متوازنة» مناسبة لمعظم الواجبات، و«أصغر» عندما تحتاج ملفًا خفيفًا للإرسال عبر تطبيقات المحادثة." data-i18n-en="“Balanced” suits most homework; “Smaller” helps when you need a light file for messaging apps.">«متوازنة» مناسبة لمعظم الواجبات، و«أصغر» عندما تحتاج ملفًا خفيفًا للإرسال عبر تطبيقات المحادثة.</span></p></div>
    </div>
    <ul class="tips">
      <li><span data-i18n-ar="استخدم مقاس A4 إذا كان المعلم سيطبع الملف." data-i18n-en="Use A4 if your teacher will print the file.">استخدم مقاس A4 إذا كان المعلم سيطبع الملف.</span></li>
      <li><span data-i18n-ar="اختر «حسب الصورة» للصور العريضة أو اللقطات." data-i18n-en="Pick “Fit image” for wide photos or screenshots.">اختر «حسب الصورة» للصور العريضة أو اللقطات.</span></li>
      <li><span data-i18n-ar="سمِّ الملف باسمك واسم المادة لتسهيل التصحيح." data-i18n-en="Name the file with your name and subject to make grading easier.">سمِّ الملف باسمك واسم المادة لتسهيل التصحيح.</span></li>
      <li><span data-i18n-ar="الصور لا تغادر جهازك، فيمكنك استخدام الأداة بأمان." data-i18n-en="Photos never leave your device, so the tool is safe to use.">الصور لا تغادر جهازك، فيمكنك استخدام الأداة بأمان.</span></li>
    </ul>
  </article>

  
  <div class="ad ad-gap"><span class="ad-l"><span data-i18n-ar="إعلانات" data-i18n-en="Advertisements">إعلانات</span></span><div class="ad-box ad-in"><div><b>In-article</b>AdSense · <span data-i18n-ar="متجاوب" data-i18n-en="responsive">متجاوب</span></div></div></div>

  <section class="sec" id="app-feature-summary">
    <h2><span data-i18n-ar="مميزات تطبيق School PDF" data-i18n-en="School PDF app features">مميزات تطبيق School PDF</span></h2>
    <p class="sub"><span data-i18n-ar="كل ما في أداة الويب، بالإضافة إلى التصوير المباشر بالكاميرا وحفظ ملفاتك." data-i18n-en="Everything in the web tool, plus direct camera scanning and saved files.">كل ما في أداة الويب، بالإضافة إلى التصوير المباشر بالكاميرا وحفظ ملفاتك.</span></p>
    <div class="fgrid">
      <div class="ft"><span class="ico" data-ico="camera"></span><div><h3><span data-i18n-ar="تصوير ذكي" data-i18n-en="Smart scanning">تصوير ذكي</span></h3><p><span data-i18n-ar="التقط الورقة من داخل التطبيق أو اخترها من المعرض." data-i18n-en="Capture a page in the app or pick it from the gallery.">التقط الورقة من داخل التطبيق أو اخترها من المعرض.</span></p></div></div>
      <div class="ft"><span class="ico" data-ico="crop"></span><div><h3><span data-i18n-ar="تصحيح المنظور" data-i18n-en="Perspective correction">تصحيح المنظور</span></h3><p><span data-i18n-ar="اضبط حواف الورقة لتظهر مستقيمة وواضحة." data-i18n-en="Adjust the corners so the page looks straight.">اضبط حواف الورقة لتظهر مستقيمة وواضحة.</span></p></div></div>
      <div class="ft"><span class="ico" data-ico="layers"></span><div><h3><span data-i18n-ar="دمج عدة صور" data-i18n-en="Combine photos">دمج عدة صور</span></h3><p><span data-i18n-ar="اجمع الصفحات في ملف PDF واحد." data-i18n-en="Merge pages into one PDF.">اجمع الصفحات في ملف PDF واحد.</span></p></div></div>
      <div class="ft"><span class="ico" data-ico="reorder"></span><div><h3><span data-i18n-ar="ترتيب الصفحات" data-i18n-en="Reorder pages">ترتيب الصفحات</span></h3><p><span data-i18n-ar="غيّر ترتيب الصفحات بسهولة." data-i18n-en="Change page order easily.">غيّر ترتيب الصفحات بسهولة.</span></p></div></div>
      <div class="ft"><span class="ico" data-ico="compress"></span><div><h3><span data-i18n-ar="ضغط الحجم" data-i18n-en="Compress size">ضغط الحجم</span></h3><p><span data-i18n-ar="ملف أخف وأسهل في الإرسال." data-i18n-en="A lighter file that's easier to send.">ملف أخف وأسهل في الإرسال.</span></p></div></div>
      <div class="ft"><span class="ico" data-ico="share"></span><div><h3><span data-i18n-ar="مشاركة وحفظ" data-i18n-en="Save & share">مشاركة وحفظ</span></h3><p><span data-i18n-ar="احفظ على الجهاز أو شارك بنقرة واحدة." data-i18n-en="Save to the device or share in one tap.">احفظ على الجهاز أو شارك بنقرة واحدة.</span></p></div></div>
    </div>
  </section>

  <section class="sec" id="teacher-summary">
    <div class="edu2">
      <div>
        <h2><span data-i18n-ar="للمدرسين وأولياء الأمور: من بنك الأسئلة إلى نشاط للطالب" data-i18n-en="For teachers & parents: from question bank to student activity">للمدرسين وأولياء الأمور: من بنك الأسئلة إلى نشاط للطالب</span></h2>
        <ol>
          <li><span data-i18n-ar="حمّل قالب Excel الجاهز بالأعمدة والأمثلة." data-i18n-en="Download the Excel template with columns and examples.">حمّل قالب Excel الجاهز بالأعمدة والأمثلة.</span></li>
          <li><span data-i18n-ar="املأ الأسئلة بنفسك أو بأداة ذكاء اصطناعي من اختيارك." data-i18n-en="Fill in questions yourself or with an AI tool you choose.">املأ الأسئلة بنفسك أو بأداة ذكاء اصطناعي من اختيارك.</span></li>
          <li><span data-i18n-ar="ارفع القالب لإنشاء بنك الأسئلة." data-i18n-en="Upload it to build your question bank.">ارفع القالب لإنشاء بنك الأسئلة.</span></li>
          <li><span data-i18n-ar="أنشئ نشاطًا وأرسل رابطه للطالب." data-i18n-en="Create an activity and send its link to the student.">أنشئ نشاطًا وأرسل رابطه للطالب.</span></li>
        </ol>
        <div class="acts"><a class="btn btn-blue hw-nav-link" href="{{ route('homework.teacher.signup') }}?lang=ar" data-homework-auth="signup"><span data-i18n-ar="سجّل كمدرس / ولي أمر" data-i18n-en="Sign up as teacher / parent">سجّل كمدرس / ولي أمر</span></a><a class="btn btn-outline" href="{{ route('homework.teacher.login') }}?lang=ar" data-homework-auth="login"><span data-i18n-ar="تسجيل الدخول ↗" data-i18n-en="Sign in ↗">تسجيل الدخول ↗</span></a></div>
        <p class="note"><span data-i18n-ar="البوابة متاحة بالعربية والإنجليزية." data-i18n-en="The portal is available in Arabic and English.">البوابة متاحة بالعربية والإنجليزية.</span></p>
      </div>
      <div class="vis"><div><span class="ico" data-ico="bank"></span><span data-i18n-ar="اختيار من متعدد" data-i18n-en="Multiple choice">اختيار من متعدد</span></div><div><span class="ico" data-ico="check"></span><span data-i18n-ar="صح / خطأ" data-i18n-en="True / False">صح / خطأ</span></div><div><span class="ico" data-ico="layers"></span><span data-i18n-ar="مطابقة" data-i18n-en="Matching">مطابقة</span></div><div><span class="ico" data-ico="reorder"></span><span data-i18n-ar="ترتيب" data-i18n-en="Ordering">ترتيب</span></div></div>
    </div>
  </section>

  
  <div class="ad ad-gap"><span class="ad-l"><span data-i18n-ar="إعلانات" data-i18n-en="Advertisements">إعلانات</span></span><div class="ad-box ad-in"><div><b>In-article</b>AdSense · <span data-i18n-ar="متجاوب" data-i18n-en="responsive">متجاوب</span></div></div></div>

  <section class="sec" id="faq">
    <h2><span data-i18n-ar="الأسئلة الشائعة" data-i18n-en="Frequently asked questions">الأسئلة الشائعة</span></h2>
    <div class="faq">
      <details open><summary><span data-i18n-ar="هل أداة تحويل الصور إلى PDF مجانية؟" data-i18n-en="Is the image-to-PDF tool free?">هل أداة تحويل الصور إلى PDF مجانية؟</span></summary><p><span data-i18n-ar="نعم، الأداة مجانية وبدون تسجيل، والتطبيق مجاني على Google Play." data-i18n-en="Yes. The tool is free with no sign-up, and the app is free on Google Play.">نعم، الأداة مجانية وبدون تسجيل، والتطبيق مجاني على Google Play.</span></p></details>
      <details><summary><span data-i18n-ar="هل تُرفع صوري إلى خادمكم؟" data-i18n-en="Are my photos uploaded to your server?">هل تُرفع صوري إلى خادمكم؟</span></summary><p><span data-i18n-ar="لا. الأداة تعالج الصور داخل متصفحك، والتطبيق لا يرفع الصور أو ملفات PDF أو بيانات الطالب إلى الخادم. التفاصيل في سياسة الخصوصية." data-i18n-en="No. The tool processes photos inside your browser, and the app does not upload photos, PDFs or student details to our server. See the Privacy Policy.">لا. الأداة تعالج الصور داخل متصفحك، والتطبيق لا يرفع الصور أو ملفات PDF أو بيانات الطالب إلى الخادم. التفاصيل في سياسة الخصوصية.</span></p></details>
      <details><summary><span data-i18n-ar="كم صورة يمكنني تحويلها مرة واحدة؟" data-i18n-en="How many photos can I convert at once?">كم صورة يمكنني تحويلها مرة واحدة؟</span></summary><p><span data-i18n-ar="حتى 20 صورة." data-i18n-en="Up to 20 images.">حتى 20 صورة.</span></p></details>
      <details><summary><span data-i18n-ar="هل يعمل على iPhone؟" data-i18n-en="Does it work on iPhone?">هل يعمل على iPhone؟</span></summary><p><span data-i18n-ar="نسخة App Store قادمة قريبًا، ويمكنك استخدام أداة الويب من متصفح iPhone الآن." data-i18n-en="The App Store version is coming soon; you can use the web tool from Safari now.">نسخة App Store قادمة قريبًا، ويمكنك استخدام أداة الويب من متصفح iPhone الآن.</span></p></details>
      <details><summary><span data-i18n-ar="هل يمكن فتح ملفات Word وExcel؟" data-i18n-en="Can it open Word and Excel files?">هل يمكن فتح ملفات Word وExcel؟</span></summary><p><span data-i18n-ar="هذه الميزة مخطط لها في الإصدار 1.1.5 وليست متاحة بعد." data-i18n-en="That feature is planned for v1.1.5 and is not available yet.">هذه الميزة مخطط لها في الإصدار 1.1.5 وليست متاحة بعد.</span></p></details>
    </div>
  </section>
</div>

<div class="content legacy-info"><section id="features" class="section"><div class="wrap"><h2 class="section-heading" data-i18n-ar="أهم المميزات" data-i18n-en="Key Features">أهم المميزات</h2><div class="features">
<div class="feature"><span class="glyph" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><rect x="3" y="7" width="18" height="14" rx="3"/><path d="M7 7l2-3h6l2 3"/><circle cx="12" cy="14" r="4"/></svg></span><b><span data-i18n-ar="تصوير ذكي" data-i18n-en="Smart scanning">تصوير ذكي</span><br><span data-i18n-ar="للأوراق" data-i18n-en="for papers">للأوراق</span></b></div><div class="feature"><span class="glyph" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M6 3h12l3 3v12l-3 3H6l-3-3V6z"/><path d="M9 2v4M15 2v4M9 22v-4M15 22v-4M2 9h4M2 15h4M22 9h-4M22 15h-4"/></svg></span><b><span data-i18n-ar="تصحيح منظور" data-i18n-en="Perspective">تصحيح منظور</span><br><span data-i18n-ar="الورقة تلقائيًا" data-i18n-en="correction">الورقة تلقائيًا</span></b></div><div class="feature"><span class="glyph" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 3 2 8l10 5 10-5-10-5Z"/><path d="m2 13 10 5 10-5M2 18l10 4 10-4"/></svg></span><b><span data-i18n-ar="دمج عدة صور" data-i18n-en="Combine photos">دمج عدة صور</span><br><span data-i18n-ar="في ملف واحد" data-i18n-en="into one PDF">في ملف واحد</span></b></div><div class="feature"><span class="glyph" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M8 3v17m0 0-4-4m4 4 4-4M16 21V4m0 0-4 4m4-4 4 4"/></svg></span><b><span data-i18n-ar="ترتيب الصفحات" data-i18n-en="Reorder pages">ترتيب الصفحات</span><br><span data-i18n-ar="بسهولة" data-i18n-en="with ease">بسهولة</span></b></div><div class="feature"><span class="glyph" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M7 2h9l4 4v16H7z"/><path d="M16 2v5h5M10 12h7M10 16h7"/></svg></span><b><span data-i18n-ar="ضغط حجم" data-i18n-en="Compress">ضغط حجم</span><br><span data-i18n-ar="ملف PDF" data-i18n-en="PDF file">ملف PDF</span></b></div><div class="feature"><span class="glyph" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><circle cx="18" cy="5" r="3"/><circle cx="5" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m7.8 10.7 7.4-4.3M7.8 13.3l7.4 4.3"/></svg></span><b><span data-i18n-ar="مشاركة وحفظ" data-i18n-en="Save and share">مشاركة وحفظ</span><br><span data-i18n-ar="الملف" data-i18n-en="your file">الملف</span></b></div><div class="feature"><span class="glyph" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 9h18c0-1-3-2-3-9M10 21h4"/></svg></span><b><span data-i18n-ar="إشعارات وتنبيهات" data-i18n-en="Useful alerts">إشعارات وتنبيهات</span><br><span data-i18n-ar="مفيدة" data-i18n-en="and reminders">مفيدة</span></b></div>
</div></div></section>
<section id="office-preview" class="office-preview" aria-labelledby="office-title"><div class="wrap">
<h2 id="office-title" class="section-heading" data-i18n-ar="جديد في الإصدار 1.1.5 — فتح المستندات" data-i18n-en="Coming in 1.1.5 — Open documents">جديد في الإصدار 1.1.5 — فتح المستندات</h2>
<p class="office-lead" data-i18n-ar="قريبًا: اختر School PDF من قائمة «فتح باستخدام» لعرض المستندات المدعومة مباشرة داخل التطبيق. الميزة قيد التجهيز والاختبار وليست متاحة بعد في النسخة المنشورة." data-i18n-en="Coming soon: choose School PDF from Open with to view supported documents in the app. This feature is being developed and tested and is not yet available in the published app.">قريبًا: اختر School PDF من قائمة «فتح باستخدام» لعرض المستندات المدعومة مباشرة داخل التطبيق. الميزة قيد التجهيز والاختبار وليست متاحة بعد في النسخة المنشورة.</p>
<div class="office-grid">
<div class="office-card"><span class="office-symbol" aria-hidden="true">📕</span><strong>PDF</strong><small>.pdf</small></div>
<div class="office-card"><span class="office-symbol" aria-hidden="true">📘</span><strong>Word</strong><small>.doc · .docx</small></div>
<div class="office-card"><span class="office-symbol" aria-hidden="true">📗</span><strong>Excel</strong><small>.xls · .xlsx</small></div>
<div class="office-card"><span class="office-symbol" aria-hidden="true">📙</span><strong>PowerPoint</strong><small>.ppt · .pptx</small></div>
</div><p class="office-note" data-i18n-ar="دعم فتح الملفات من مدير الملفات والتطبيقات الأخرى على Android وiOS حسب خيارات النظام." data-i18n-en="Open files from file managers and other apps on Android and iOS, subject to operating-system options.">دعم فتح الملفات من مدير الملفات والتطبيقات الأخرى على Android وiOS حسب خيارات النظام.</p>
</div></section>
<section id="screens" class="screens-section"><div class="wrap screens-layout"><div><h2 class="section-heading" data-i18n-ar="صور من التطبيق" data-i18n-en="App Screens">صور من التطبيق</h2><p class="section-sub" data-i18n-ar="تعرّف على واجهة التطبيق وتجربة الاستخدام." data-i18n-en="Explore the app interface and workflow.">تعرّف على واجهة التطبيق وتجربة الاستخدام.</p></div>
<div class="shots" aria-label="نماذج توضيحية للشاشات وليست لقطات فعلية من التطبيق">
<div class="shot"><div class="shot-head" data-i18n-ar="التصوير" data-i18n-en="Capture">التصوير</div><div class="shot-body" style="background:#eee6dc"><div class="paper"></div><div style="width:35px;height:35px;background:white;border:6px solid #244b7a;border-radius:50%"></div></div></div>
<div class="shot"><div class="shot-head" data-i18n-ar="تصحيح المنظور" data-i18n-en="Perspective correction">تصحيح المنظور</div><div class="shot-body" style="background:#e6e5e3"><div class="crop-paper"></div><div class="shot-actions" data-i18n-ar="تطبيق | إعادة" data-i18n-en="Apply | Reset">تطبيق &nbsp; | &nbsp; إعادة</div></div></div>
<div class="shot"><div class="shot-head" data-i18n-ar="معاينة الملف" data-i18n-en="PDF preview">معاينة الملف</div><div class="shot-body"><b>1 / 4</b><div class="paper"></div><div class="shot-actions">↶ &nbsp; ◀ &nbsp; ▶ &nbsp; ↷</div></div></div>
<div class="shot"><div class="shot-head" data-i18n-ar="ترتيب الصفحات" data-i18n-en="Reorder pages">ترتيب الصفحات</div><div class="shot-body"><b data-i18n-ar="ترتيب الصفحات" data-i18n-en="Reorder pages">ترتيب الصفحات</b><div class="paper-row"><div class="paper"></div><div class="paper"></div><div class="paper"></div></div><small>1 &nbsp;&nbsp;&nbsp;&nbsp; 2 &nbsp;&nbsp;&nbsp;&nbsp; 3</small></div></div>
<div class="shot"><div class="shot-head" data-i18n-ar="مشاركة وحفظ" data-i18n-en="Save and share">مشاركة وحفظ</div><div class="shot-body"><span class="done">✓</span><b data-i18n-ar="تم إنشاء ملف PDF بنجاح" data-i18n-en="PDF created successfully">تم إنشاء ملف PDF بنجاح</b><div class="shot-actions" data-i18n-ar="مشاركة الملف" data-i18n-en="Share PDF">مشاركة الملف</div><div class="shot-actions" data-i18n-ar="حفظ على الجهاز" data-i18n-en="Save on device">حفظ على الجهاز</div></div></div>
</div></div></section>
<section id="how" class="section"><div class="wrap"><h2 class="section-heading" data-i18n-ar="كيف يعمل التطبيق؟" data-i18n-en="How Does It Work?">كيف يعمل التطبيق؟</h2><p class="section-sub" data-i18n-ar="في 3 خطوات بسيطة فقط." data-i18n-en="In just three simple steps.">في 3 خطوات بسيطة فقط.</p><div class="step-band">
<div class="step"><span class="step-num">1</span><span><strong data-i18n-ar="التقط صورة" data-i18n-en="Capture a photo">التقط صورة</strong><small data-i18n-ar="للورقة أو اخترها من المعرض" data-i18n-en="Scan a page or choose from your gallery">للورقة أو اخترها من المعرض</small></span></div>
<div class="step"><span class="step-num">2</span><span><strong data-i18n-ar="عدّل ورتّب" data-i18n-en="Edit and arrange">عدّل ورتّب</strong><small data-i18n-ar="يمكنك تصحيح الصورة وترتيب الصفحات" data-i18n-en="Correct the image and reorder pages">يمكنك تصحيح الصورة وترتيب الصفحات</small></span></div>
<div class="step"><span class="step-num">3</span><span><strong data-i18n-ar="احفظ وشارك" data-i18n-en="Save and share">احفظ وشارك</strong><small data-i18n-ar="احصل على ملف PDF جاهز للمذاكرة أو الإرسال" data-i18n-en="Get a PDF ready to study or share">احصل على ملف PDF جاهز للمذاكرة أو الإرسال</small></span></div>
</div></div></section><section class="sec"><h2 data-i18n-ar="School PDF متاح للتحميل" data-i18n-en="School PDF is available now">School PDF متاح للتحميل</h2><p data-i18n-ar="متاح الآن مجانًا على Google Play" data-i18n-en="Free on Google Play">متاح الآن مجانًا على Google Play</p><div class="store" aria-disabled="true" title="App Store — قريبًا"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M22.8 16.2c0-3.6 3-5.3 3.1-5.4-1.7-2.5-4.3-2.8-5.2-2.8-2.2-.2-4.4 1.3-5.5 1.3-1.2 0-3-1.2-4.9-1.1-2.5 0-4.8 1.5-6 3.6-2.6 4.3-.7 10.6 1.8 14.1 1.3 1.7 2.7 3.6 4.6 3.5 1.9-.1 2.6-1.1 4.9-1.1 2.2 0 3.1 1.1 4.9 1.1 1.8 0 2.9-1.6 4.2-3.3-3.9-1.5-4.2-4.3-4.2-4.3zM19.3 5.8c1-1.3 1.7-3 1.5-4.8-1.5.1-3.2 1-4.3 2.3-1 1.2-1.8 2.9-1.6 4.5 1.7.1 3.3-.8 4.4-2z"/></svg><span><small>Download on the</small><strong>App Store</strong><small>Coming Soon</small></span></div><img src="{{ asset('landing/worksheet-scene.svg') }}" alt="School PDF" width="240"></section></div><div class="content">@include('marketing.partials.homework-promo-css')
@include('marketing.partials.homework-promo',['homeworkLocale'=>'ar'])
@include('marketing.partials.practice-stats',['locale'=>'ar','stats'=>$stats])</div><footer class="foot">
  <span>© 2026 School PDF · sclpdf.50sols.com</span>
  <nav aria-label="Legal"><a href="/about"><span data-i18n-ar="من نحن" data-i18n-en="About">من نحن</span></a><a href="/privacy"><span data-i18n-ar="سياسة الخصوصية" data-i18n-en="Privacy Policy">سياسة الخصوصية</span></a><a href="/terms"><span data-i18n-ar="الشروط والأحكام" data-i18n-en="Terms">الشروط والأحكام</span></a><a href="/support"><span data-i18n-ar="الدعم" data-i18n-en="Support">الدعم</span></a><a href="/data-deletion"><span data-i18n-ar="حذف البيانات" data-i18n-en="Delete data">حذف البيانات</span></a><a href="/support"><span data-i18n-ar="تواصل معنا" data-i18n-en="Contact us">تواصل معنا</span></a></nav>
  <span><span data-i18n-ar="Google Play علامة تجارية لشركة Google LLC." data-i18n-en="Google Play is a trademark of Google LLC.">Google Play علامة تجارية لشركة Google LLC.</span></span>
</footer>

<div class="modal" id="modal" hidden>
  <div class="m-card" role="dialog" aria-modal="true" aria-labelledby="m-title">
    <button class="m-close" id="m-close" type="button" aria-label="Close">×</button>
    <div class="m-top">
      <div class="brand"><span class="lg" data-ico="logo"></span><span>School <b>PDF</b></span></div>
      <h2 id="m-title"><span data-i18n-ar="صوّر ورقتك، رتّبها، وشاركها PDF في ثوانٍ." data-i18n-en="Snap it, sort it, share it as a PDF — in seconds.">صوّر ورقتك، رتّبها، وشاركها PDF في ثوانٍ.</span></h2>
      <p><span data-i18n-ar="مذاكرة أسهل في كل مادة ومرحلة، وتطبيق مجاني على Google Play." data-i18n-en="Easier studying for every subject and grade — free on Google Play.">مذاكرة أسهل في كل مادة ومرحلة، وتطبيق مجاني على Google Play.</span></p>
    </div>
    <div class="m-body">
      
      <div class="m-stats">
        <div class="m-stat"><strong data-count="{{ (int)($stats['questions'] ?? 0) }}">{{ number_format($stats['questions'] ?? 0) }}</strong><span><span data-i18n-ar="الأسئلة" data-i18n-en="Questions">الأسئلة</span></span></div>
        <div class="m-stat"><strong data-count="{{ (int)($stats['subjects'] ?? 0) }}">{{ number_format($stats['subjects'] ?? 0) }}</strong><span><span data-i18n-ar="المواد" data-i18n-en="Subjects">المواد</span></span></div>
        <div class="m-stat"><strong data-count="{{ (int)($stats['grades'] ?? 0) }}">{{ number_format($stats['grades'] ?? 0) }}</strong><span><span data-i18n-ar="الصفوف" data-i18n-en="Grades">الصفوف</span></span></div>
        <div class="m-stat"><strong data-count="{{ (int)($stats['countries'] ?? 0) }}">{{ number_format($stats['countries'] ?? 0) }}</strong><span><span data-i18n-ar="الدول" data-i18n-en="Countries">الدول</span></span></div>
      </div>
      <p class="m-sub"><span data-i18n-ar="أكثر المواد أسئلة" data-i18n-en="Subjects with the most questions">أكثر المواد أسئلة</span></p>
      <div class="bars">@foreach(($stats['subject_breakdown'] ?? []) as $row)<div class="bar"><span>{{ $row->label }}</span><em>{{ $row->total }}</em></div>@endforeach</div>
<div class="m-cta">
        <a class="btn btn-blue btn-store" href="{{ config('marketing.store_url') }}" data-store target="_blank" rel="noopener noreferrer"><svg class="gp" viewBox="0 0 32 32"><path d="M4 2v28l15-14L4 2zm2-1 18 10-5 4L6 1zm18 20L6 31l13-14 5 4zm2-9 5 3c1 .6 1 1.4 0 2l-5 3-5-4 5-4z"/></svg><span><small>GET IT ON</small><strong>Google Play</strong></span></a>
        <button class="btn btn-outline" id="m-go" type="button"><span><span data-i18n-ar="جرّب الأداة الآن" data-i18n-en="Try the tool now">جرّب الأداة الآن</span></span></button>
      </div>
      
    </div>
  </div>
</div>


<script>
var ICONS={
logo:'<svg viewBox="0 0 64 64"><defs><linearGradient id="lgg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2aa6ff"/><stop offset="1" stop-color="#0646aa"/></linearGradient></defs><rect width="64" height="64" rx="16" fill="url(#lgg)"/><path d="M19 12h19l9 9v31a2 2 0 0 1-2 2H19a2 2 0 0 1-2-2V14a2 2 0 0 1 2-2Z" fill="#fff"/><path d="M38 12v9h9" fill="#cfe6ff"/><rect x="21" y="38" width="22" height="10" rx="3" fill="#0a62d6"/><text x="32" y="46.4" font-family="Arial" font-weight="900" font-size="8.5" fill="#fff" text-anchor="middle">PDF</text><rect x="22" y="24" width="14" height="2.4" rx="1.2" fill="#9db9df"/><rect x="22" y="29" width="18" height="2.4" rx="1.2" fill="#c3d3ea"/></svg>',
camera:'<svg class="ic ic-camera" viewBox="0 0 48 48"><path d="M8 16h8l3-5h10l3 5h8a3 3 0 0 1 3 3v17a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3V19a3 3 0 0 1 3-3z"/><circle class="lens" cx="24" cy="27" r="7"/><circle cx="24" cy="27" r="2.5" fill="currentColor" stroke="none"/><circle class="flash" cx="37" cy="21.5" r="1.7" fill="currentColor" stroke="none"/></svg>',
crop:'<svg class="ic ic-crop" viewBox="0 0 48 48"><path class="cr1" d="M14 5v29h29"/><path class="cr2" d="M5 14h29v29"/><rect class="marq" x="19" y="19" width="10" height="10" rx="1.5"/></svg>',
layers:'<svg class="ic ic-layers" viewBox="0 0 48 48"><path class="l1" d="M24 7 41 15.5 24 24 7 15.5z"/><path class="l2" d="M7 24l17 8.5L41 24"/><path class="l3" d="M7 32.5 24 41l17-8.5"/></svg>',
reorder:'<svg class="ic ic-reorder" viewBox="0 0 48 48"><g class="ra"><path d="M15 39V9M15 9 8 16M15 9l7 7"/></g><g class="rb"><path d="M33 9v30M33 39l-7-7M33 39l7-7"/></g></svg>',
compress:'<svg class="ic ic-compress" viewBox="0 0 48 48"><path d="M11 5h18l8 8v30H11z"/><path d="M29 5v8h8"/><path class="a1" d="M17 23l5 5-5 5"/><path class="a2" d="M31 23l-5 5 5 5"/></svg>',
share:'<svg class="ic ic-share" viewBox="0 0 48 48"><circle class="n1" cx="36" cy="11" r="5"/><circle class="n2" cx="12" cy="24" r="5"/><circle class="n3" cx="36" cy="37" r="5"/><path d="M16.5 21.6l15-8.2M16.5 26.4l15 8.2"/></svg>',
upload:'<svg class="ic ic-upload" viewBox="0 0 48 48"><path d="M8 32v6a3 3 0 0 0 3 3h26a3 3 0 0 0 3-3v-6"/><g class="arw"><path d="M24 31V8M24 8l-9 9M24 8l9 9"/></g></svg>',
check:'<svg class="ic ic-check" viewBox="0 0 48 48"><path class="ck" d="M11 25l9 9 18-20"/></svg>',
cap:'<svg class="ic ic-cap" viewBox="0 0 48 48"><path d="M24 9 4 19l20 10 20-10z"/><path d="M12 24v9c7 5 17 5 24 0v-9"/><path class="tas" d="M44 19v11"/></svg>',
globe:'<svg class="ic ic-globe" viewBox="0 0 48 48"><circle cx="24" cy="24" r="17"/><path d="M7 24h34"/><ellipse class="mer" cx="24" cy="24" rx="8" ry="17"/></svg>',
lock:'<svg class="ic ic-lock" viewBox="0 0 48 48"><rect x="9" y="21" width="30" height="21" rx="5"/><path class="shk" d="M16 21v-6a8 8 0 0 1 16 0v6"/></svg>',
help:'<svg class="ic ic-help" viewBox="0 0 48 48"><circle cx="24" cy="24" r="18"/><g class="q"><path d="M18 19a6 6 0 1 1 9 5c-2 1.4-3 2.6-3 5"/><circle cx="24" cy="35" r="1.4" fill="currentColor"/></g></svg>',
file:'<svg class="ic ic-file" viewBox="0 0 48 48"><path d="M11 5h18l8 8v30H11z"/><path d="M29 5v8h8"/><path class="ln1" d="M17 23h14"/><path class="ln2" d="M17 29h14"/><path class="ln3" d="M17 35h8"/></svg>',
play:'<svg class="ic ic-play" viewBox="0 0 48 48"><circle cx="24" cy="24" r="18"/><path class="tri" d="M20 16l13 8-13 8z" fill="currentColor"/></svg>',
sheet:'<svg class="ic ic-sheet" viewBox="0 0 48 48"><rect x="7" y="9" width="34" height="30" rx="4"/><path class="gl" d="M7 19h34M7 29h34M19 9v30"/></svg>',
pen:'<svg class="ic ic-pen" viewBox="0 0 48 48"><g class="pn"><path d="M31 8l9 9L16 41H7v-9z"/><path d="M27 12l9 9"/></g></svg>',
bank:'<svg class="ic ic-bank" viewBox="0 0 48 48"><g class="bk1"><path d="M8 13l3 3 5-6"/><path d="M22 13h18"/></g><g class="bk2"><path d="M8 25l3 3 5-6"/><path d="M22 25h18"/></g><g class="bk3"><path d="M8 37l3 3 5-6"/><path d="M22 37h18"/></g></svg>',
send:'<svg class="ic ic-send" viewBox="0 0 48 48"><g class="pl"><path d="M42 6 6 20l13 6 6 13z"/><path d="M42 6 19 26"/></g></svg>',
spark:'<svg class="ic ic-spark" viewBox="0 0 48 48"><path class="s1" d="M20 8l4 11 11 4-11 4-4 11-4-11-11-4 11-4z"/><path class="s2" d="M38 5l1.6 4.4L44 11l-4.4 1.6L38 17l-1.6-4.4L32 11l4.4-1.6z"/></svg>'
};

ICONS.clip='<svg class="ic ic-clip" viewBox="0 0 48 48"><path class="cl" d="M30 14 17 27a4 4 0 0 0 6 6l14-14a7 7 0 0 0-10-10L13 23a10 10 0 0 0 14 14l11-11"/></svg>';
ICONS.bot='<svg class="ic ic-bot" viewBox="0 0 48 48"><rect x="8" y="15" width="32" height="24" rx="8"/><circle class="ey1" cx="18" cy="27" r="2.6" fill="currentColor"/><circle class="ey2" cx="30" cy="27" r="2.6" fill="currentColor"/><path d="M24 15V9"/><circle class="ant" cx="24" cy="7" r="2.4" fill="currentColor"/><path d="M4 25v6M44 25v6"/></svg>';
ICONS.phone='<svg class="ic ic-phone" viewBox="0 0 48 48"><rect x="13" y="4" width="22" height="40" rx="5"/><path d="M21 38h6"/><path class="wv" d="M40 16c2 2 2 6 0 8M43 13c4 4 4 10 0 14"/></svg>';
ICONS.chart='<svg class="ic ic-chart" viewBox="0 0 48 48"><path d="M6 42h36"/><rect class="b1" x="10" y="22" width="7" height="18" rx="2"/><rect class="b2" x="21" y="12" width="7" height="28" rx="2"/><rect class="b3" x="32" y="26" width="7" height="14" rx="2"/></svg>';
ICONS.download='<svg class="ic ic-download" viewBox="0 0 48 48"><path d="M8 32v6a3 3 0 0 0 3 3h26a3 3 0 0 0 3-3v-6"/><g class="dl"><path d="M24 7v24M24 31l-9-9M24 31l9-9"/></g></svg>';
document.querySelectorAll('[data-ico]').forEach(function(el){el.innerHTML=ICONS[el.dataset.ico]||''});
var html=document.documentElement,LANG=function(){return html.lang==='en'?'en':'ar'};
var reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
var C={
ar:{ph:'اكتب سؤالك… مثل «حوّل صور» أو «أنا مدرس»',
 hi:'أهلًا 👋 أنا مساعد <b>School PDF</b>.',hi2:'أرسل صور الواجب أو الأوراق وأحوّلها لك إلى <b>PDF</b> مرتّب في ثوانٍ — أو اختر ما تحتاجه من الأزرار بالأسفل.',
 q:{tool:'حوّل صور إلى PDF',edu:'أنا مدرس / ولي أمر',app:'حمّل التطبيق',stats:'إحصائيات بنك الأسئلة',faq:'أسئلة شائعة',more:'كيف أرتّب الصفحات؟',make:'أنشئ PDF',again:'ملف جديد',privacy:'هل تُرفع صوري؟',iphone:'هل يعمل على iPhone؟',free:'هل هو مجاني؟',docs:'فتح Word وExcel؟'},
 u:{tool:'أريد تحويل صور إلى PDF',edu:'أنا مدرس / ولي أمر',app:'أريد تحميل التطبيق',stats:'اعرض إحصائيات بنك الأسئلة',faq:'عندي سؤال',privacy:'هل تُرفع صوري إلى الخادم؟',iphone:'هل يعمل على iPhone؟',free:'هل التطبيق مجاني؟',docs:'هل يفتح ملفات Word وExcel؟',make:'أنشئ الملف',again:'أريد ملفًا جديدًا',more:'كيف أرتّب الصفحات؟'},
 tool1:'تمام! أضف صورك هنا 👇 يمكنك أيضًا سحبها إلى أي مكان في المحادثة أو لصقها (Ctrl+V).',
 ws:'مساحة العمل',wsSub:'كل شيء يتم على جهازك ولا يُرفع لأي خادم',drop:'اضغط لاختيار الصور أو اسحبها هنا',dropSm:'أضف صورًا أخرى',types:'JPG · PNG · WEBP — حتى 20 صورة',
 size:'الصفحة',fit:'حسب الصورة',qual:'الجودة',hq:'عالية',mq:'متوازنة',lq:'أصغر',name:'اسم الملف',make:'إنشاء PDF',clear:'مسح',
 got:function(n){return 'عندي الآن '+n+' '+(n===1?'صورة':n===2?'صورتان':(n<=10?'صور':'صورة'))+' ✓ رتّبها بالأسهم، دوّرها بـ ⟳، ثم اضغط <b>إنشاء PDF</b>.'},
 more:'كل صورة لها أزرار: <b>‹ ›</b> لتغيير الترتيب، <b>⟳</b> للتدوير، و<b>✕</b> للحذف. الرقم أعلى الصورة هو رقم الصفحة.',
 needImg:'لم تُضف صورًا بعد 🙂 اضغط على مساحة العمل أو زر 📎 لإضافتها.',
 skip:'تجاهلت ملفات ليست صورًا.',max:'الحد الأقصى 20 صورة.',fail:'تعذّر قراءة إحدى الصور. جرّب JPG أو PNG.',
 done:'جاهز! 🎉 ملفك تم إنشاؤه وبدأ التنزيل.',pages:'صفحات',dl:'تنزيل مرة أخرى',share:'مشاركة',
 promo:'💡 تريد تصوير الأوراق مباشرة بالكاميرا مع <b>تصحيح المنظور</b> وحفظ ملفاتك؟ جرّب التطبيق المجاني.',
 app:'تطبيق <b>School PDF</b> متاح مجانًا على Google Play: تصوير، تصحيح منظور، دمج وترتيب الصفحات، ضغط الحجم، ومشاركة بنقرة. نسخة iPhone قادمة قريبًا.',
 edu:'رائع! من بنك الأسئلة إلى نشاط يصل للطالب في 4 خطوات:',
 eduF:[['sheet','حمّل القالب','ملف Excel'],['pen','املأ الأسئلة','بنفسك أو بأداة ذكاء اصطناعي من اختيارك'],['bank','بنك الأسئلة','4 أنواع'],['send','نشاط للطالب','رابط يُرسل له']],
 eduT:['اختيار من متعدد','صح / خطأ','مطابقة','ترتيب'],signup:'سجّل كمدرس / ولي أمر',login:'تسجيل الدخول',
 stats:'هذه أرقام بنك أسئلة التدريب المفتوح:',stL:['الأسئلة','المواد','الصفوف','الدول'],sample:'* أرقام تجريبية للمعاينة؛ تُستبدل بالبيانات الحقيقية.',
 faq:'اختر سؤالًا من الأزرار بالأسفل، أو اكتب سؤالك.',
 privacy:'لا. أداة الويب هذه تعالج الصور داخل متصفحك، والتطبيق لا يرفع الصور أو ملفات PDF أو بيانات الطالب إلى الخادم. التفاصيل في سياسة الخصوصية.',
 iphone:'نسخة App Store قادمة قريبًا. الآن يمكنك استخدام هذه الأداة من متصفح iPhone مباشرة.',
 free:'نعم، التطبيق مجاني على Google Play، وأداة الويب هنا مجانية وبدون تسجيل.',
 docs:'فتح ملفات PDF وWord وExcel وPowerPoint داخل التطبيق مخطط له في الإصدار 1.1.5 وليس متاحًا بعد.',
 unk:'لم أفهم تمامًا 🤔 أستطيع المساعدة في هذه المواضيع 👇',again:'تمام، بدأنا ملفًا جديدًا. أضف صورك 👇'},
en:{ph:'Type a question… e.g. “convert photos” or “I’m a teacher”',
 hi:'Hi 👋 I’m the <b>School PDF</b> assistant.',hi2:'Send me photos of homework or documents and I’ll turn them into a tidy <b>PDF</b> in seconds — or pick an option below.',
 q:{tool:'Convert photos to PDF',edu:'I’m a teacher / parent',app:'Get the app',stats:'Question bank stats',faq:'FAQ',more:'How to reorder?',make:'Create PDF',again:'New file',privacy:'Are photos uploaded?',iphone:'Works on iPhone?',free:'Is it free?',docs:'Open Word & Excel?'},
 u:{tool:'I want to convert photos to PDF',edu:'I’m a teacher / parent',app:'I want the app',stats:'Show question bank stats',faq:'I have a question',privacy:'Are my photos uploaded to your server?',iphone:'Does it work on iPhone?',free:'Is the app free?',docs:'Can it open Word and Excel files?',make:'Create the file',again:'I want a new file',more:'How do I reorder pages?'},
 tool1:'Great! Add your photos here 👇 You can also drag them anywhere onto the chat or paste them (Ctrl+V).',
 ws:'Workspace',wsSub:'Everything happens on your device — nothing is uploaded',drop:'Click to choose photos or drag them here',dropSm:'Add more photos',types:'JPG · PNG · WEBP — up to 20 images',
 size:'Page',fit:'Fit image',qual:'Quality',hq:'High',mq:'Balanced',lq:'Smaller',name:'File name',make:'Create PDF',clear:'Clear',
 got:function(n){return 'I now have '+n+' photo'+(n===1?'':'s')+' ✓ Reorder with the arrows, rotate with ⟳, then press <b>Create PDF</b>.'},
 more:'Each photo has buttons: <b>‹ ›</b> to change order, <b>⟳</b> to rotate and <b>✕</b> to remove. The number on top is the page number.',
 needImg:'No photos yet 🙂 Click the workspace or the 📎 button to add some.',
 skip:'Skipped files that are not images.',max:'Maximum 20 images.',fail:'Could not read one of the images. Try JPG or PNG.',
 done:'Done! 🎉 Your PDF is ready and the download has started.',pages:'pages',dl:'Download again',share:'Share',
 promo:'💡 Want to scan pages straight from the camera with <b>perspective correction</b> and keep your files? Try the free app.',
 app:'The <b>School PDF</b> app is free on Google Play: scanning, perspective correction, merging and reordering pages, compression and one-tap sharing. The iPhone version is coming soon.',
 edu:'Great! From question bank to a student activity in 4 steps:',
 eduF:[['sheet','Get template','Excel file'],['pen','Fill questions','By hand or with an AI tool you choose'],['bank','Question bank','4 types'],['send','Student activity','Shared by link']],
 eduT:['Multiple choice','True / False','Matching','Ordering'],signup:'Sign up as teacher / parent',login:'Sign in',
 stats:'Here are the open practice question bank numbers:',stL:['Questions','Subjects','Grades','Countries'],sample:'* Sample numbers for the preview; replaced by live data.',
 faq:'Pick a question below, or type your own.',
 privacy:'No. This web tool processes photos inside your browser, and the app does not upload photos, PDFs or student details to our server. See the Privacy Policy.',
 iphone:'The App Store version is coming soon. For now you can use this tool directly from Safari on iPhone.',
 free:'Yes. The app is free on Google Play, and this web tool is free with no sign-up.',
 docs:'Opening PDF, Word, Excel and PowerPoint files in the app is planned for v1.1.5 and is not available yet.',
 unk:'I didn’t quite get that 🤔 I can help with these 👇',again:'OK, new file started. Add your photos 👇'}
};
@php $chatStats = $stats ? array_intersect_key($stats, array_flip(['questions','subjects','grades','countries'])) : null; @endphp
var STATS=@json($chatStats);
var GP='<svg class="gp" viewBox="0 0 32 32"><path d="M4 2v28l15-14L4 2zm2-1 18 10-5 4L6 1zm18 20L6 31l13-14 5 4zm2-9 5 3c1 .6 1 1.4 0 2l-5 3-5-4 5-4z"/></svg>';
var QI={tool:'file',edu:'cap',app:'phone',stats:'chart',faq:'help',more:'reorder',make:'check',again:'upload',privacy:'lock',iphone:'phone',free:'spark',docs:'file'};
var log=document.getElementById('log'),quick=document.getElementById('quick'),input=document.getElementById('q');
var msgs=[],quickKeys=[],queue=Promise.resolve(),gen=0;
function T(){return C[LANG()]}
function ic(n,cls){return '<span class="ico'+(cls?' '+cls:'')+'">'+(ICONS[n]||'')+'</span>'}
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
var R={
  hi:function(t){return '<p>'+t.hi+'</p><p>'+t.hi2+'</p>'},
  text:function(t,m){var v=t[m.k];return '<p>'+(typeof v==='function'?v(m.n):v)+'</p>'},
  app:function(t){return '<p>'+t.app+'</p><div class="acts"><a class="btn btn-blue btn-store" href="{{ config('marketing.store_url') }}" data-store target="_blank" rel="noopener noreferrer">'+GP+'<span><small>GET IT ON</small><strong>Google Play</strong></span></a></div>'},
  promo:function(t){return '<p>'+t.promo+'</p><div class="acts"><a class="btn btn-blue btn-store" href="{{ config('marketing.store_url') }}" data-store target="_blank" rel="noopener noreferrer">'+GP+'<span><small>GET IT ON</small><strong>Google Play</strong></span></a></div>'},
  edu:function(t){return '<p>'+t.edu+'</p><div class="flow4">'+t.eduF.map(function(f){return '<div>'+ic(f[0])+'<b>'+f[1]+'</b>'+f[2]+'</div>'}).join('')+'</div><div class="tags">'+t.eduT.map(function(x){return '<span>'+x+'</span>'}).join('')+'</div><div class="acts"><a class="btn btn-blue" href="{{ route('homework.teacher.signup') }}?lang=ar" data-homework-auth="signup">'+t.signup+'</a><a class="btn btn-outline" href="{{ route('homework.teacher.login') }}?lang=ar" data-homework-auth="login">'+t.login+' ↗</a></div>'},
  stats:function(t){if(!STATS)return '<p>'+ (LANG()==='ar'?'الإحصائيات غير متاحة حاليًا':'Statistics currently unavailable')+'</p>';var v=[STATS.questions,STATS.subjects,STATS.grades,STATS.countries];return '<p>'+t.stats+'</p><div class="st4">'+v.map(function(n,i){return '<div><strong data-count="'+n+'">'+n.toLocaleString('en-US')+'</strong><span>'+t.stL[i]+'</span></div>'}).join('')+'</div>'},
  done:function(t,m){return '<div class="doneCard"><span class="pdfi"><b>PDF</b><span class="ico okc">'+ICONS.check+'</span></span><div><p>'+t.done+'</p><b class="fn">'+esc(m.name)+'.pdf</b><span class="small">'+m.n+' '+t.pages+' · '+m.mb+' MB</span></div></div><div class="acts"><a class="btn btn-green" href="'+m.url+'" download="'+esc(m.name)+'.pdf">'+ic('download')+t.dl+'</a>'+(m.canShare?'<button type="button" class="btn btn-outline" data-share>'+ic('share')+t.share+'</button>':'')+'</div>'},
  ws:function(){return '<div id="ws"></div>'}
};
function rowHTML(m){
  var t=T();
  if(m.who==='me')return '<div class="row me"><div class="bub">'+esc(m.raw!=null?m.raw:t.u[m.k])+'</div></div>';
  var wide=(m.type==='ws'||m.type==='edu'||m.type==='stats'||m.type==='done');
  return '<div class="row'+(wide?' wide':'')+'">'+ic('bot','av')+'<div class="bub">'+R[m.type](t,m)+'</div></div>';
}
function scrollEnd(){requestAnimationFrame(function(){log.scrollTo({top:log.scrollHeight,behavior:reduce?'auto':'smooth'})})}
function append(m){msgs.push(m);log.insertAdjacentHTML('beforeend',rowHTML(m));if(m.type==='ws')renderWS();if(m.type==='stats')countUp(log.lastElementChild);scrollEnd()}
function rerender(){log.querySelectorAll('.row:not(.typing-row)').forEach(function(r){r.remove()});var ty=log.querySelector('.typing-row');log.insertAdjacentHTML('afterbegin',msgs.map(rowHTML).join(''));log.querySelectorAll('.row').forEach(function(r){r.style.animation='none'});if(ty)log.appendChild(ty);renderWS();setQuick(quickKeys,true);log.scrollTop=log.scrollHeight}
function wait(ms){return new Promise(function(r){setTimeout(r,reduce?0:ms)})}
function bot(m,delay){
  var g=gen;
  queue=queue.then(function(){
    if(g!==gen)return;
    var ty=document.createElement('div');ty.className='row typing-row';ty.innerHTML=ic('bot','av')+'<div class="bub typing"><i></i><i></i><i></i></div>';log.appendChild(ty);scrollEnd();
    return wait(delay==null?520:delay).then(function(){ty.remove();if(g===gen)append(m)});
  });return queue;
}
function me(k,raw){append({who:'me',k:k,raw:raw})}
function setQuick(keys,still){
  quickKeys=keys;var t=T();
  quick.innerHTML=keys.map(function(k,i){return '<button type="button" class="qr" data-q="'+k+'" style="animation-delay:'+(still?0:i*60)+'ms'+(still?';animation:none':'')+'">'+ic(QI[k])+'<span>'+t.q[k]+'</span></button>'}).join('');
}
quick.addEventListener('click',function(e){var b=e.target.closest('.qr');if(b)route(b.dataset.q)});
function hasWS(){return msgs.some(function(m){return m.type==='ws'})}
function showWS(){
  if(hasWS()){var w=document.getElementById('ws');if(w){w.closest('.row').scrollIntoView({behavior:reduce?'auto':'smooth',block:'nearest'});glow(w)}return}
  bot({who:'bot',type:'text',k:'tool1'});bot({who:'bot',type:'ws'},250);
}
function glow(w){var b=w.closest('.bub');if(b&&b.animate)b.animate([{boxShadow:'0 0 0 0 rgba(22,120,237,.55)'},{boxShadow:'0 0 0 12px rgba(22,120,237,0)'}],{duration:800})}
function route(k,raw){
  me(k,raw);
  switch(k){
    case 'tool':showWS();setQuick(items.length?['make','more','app']:['edu','app','stats','faq']);break;
    case 'edu':bot({who:'bot',type:'edu'},700);setQuick(['tool','stats','faq','app']);break;
    case 'app':bot({who:'bot',type:'app'});setQuick(['tool','iphone','free','faq']);break;
    case 'stats':bot({who:'bot',type:'stats'},650);setQuick(['edu','tool','app']);break;
    case 'faq':bot({who:'bot',type:'text',k:'faq'});setQuick(['free','privacy','iphone','docs','tool']);break;
    case 'privacy':case 'free':case 'docs':bot({who:'bot',type:'text',k:k});setQuick(['tool','app','iphone','faq']);break;
    case 'iphone':bot({who:'bot',type:'text',k:k});setQuick(['tool','app','free','faq']);break;
    case 'more':bot({who:'bot',type:'text',k:'more'});setQuick(items.length?['make','app']:['tool','app']);break;
    case 'make':if(!items.length){bot({who:'bot',type:'text',k:'needImg'});showWS()}else makePdf();break;
    case 'again':clearAll();bot({who:'bot',type:'text',k:'again'});bot({who:'bot',type:'ws'},200);setQuick(['edu','app','faq']);break;
    default:bot({who:'bot',type:'text',k:'unk'});setQuick(['tool','edu','app','stats','faq']);
  }
}
function intent(s){
  s=s.toLowerCase();
  var rules=[['privacy',/خصوص|ترفع|تُرفع|رفع|خادم|سيرفر|privacy|upload|server|safe|آمن|امان/],['iphone',/iphone|ios|ايفون|آيفون|ابل|apple/],['docs',/word|excel|powerpoint|وورد|اكسل|إكسل|بوربوينت|docx|xlsx/],
    ['free',/مجان|سعر|فلوس|بكام|free|price|cost/],['edu',/مدرس|معلم|ولي|أستاذ|استاذ|teacher|parent|tutor|قالب|template/],['stats',/إحصا|احصا|stat|عدد|أرقام|ارقام|مواد|subject/],
    ['app',/تطبيق|ابلكيشن|أبلكيشن|تحميل|نزل|android|اندرويد|أندرويد|app|download|play|جوجل/],['more',/رتب|ترتيب|دور|تدوير|order|rotate|arrange/],
    ['make',/أنشئ|انشئ|اعمل|create|make|generate/],['tool',/pdf|صور|صورة|حول|حوّل|تحويل|ورق|واجب|image|photo|convert|scan|picture/],['faq',/سؤال|اسأل|مساعد|help|faq|question/]];
  for(var i=0;i<rules.length;i++)if(rules[i][1].test(s))return rules[i][0];return 'unk';
}
document.getElementById('comp').addEventListener('submit',function(e){e.preventDefault();var v=input.value.trim();if(!v)return;input.value='';route(intent(v),v)});
var stage=0;
function setStage(n){stage=n;document.querySelectorAll('.tk').forEach(function(t){var k=+t.dataset.k;t.classList.toggle('ok',k<n);t.classList.toggle('on',k===n)})}
var items=[],uid=0,MAX=20,opt={size:'a4',q:'mid',name:'School-PDF'},making=false,lastUrl=null,lastFile=null;
var fileIn=document.getElementById('file');
function renderWS(){
  var w=document.getElementById('ws');if(!w)return;var t=T(),rtl=LANG()==='ar',sc=w.querySelector('.thumbs'),st=sc?sc.scrollTop:0;
  var h='<div class="ws-top">'+ic('file')+'<div><b>'+t.ws+'</b><small>'+t.wsSub+'</small></div>'+(items.length?'<span class="cnt">'+items.length+'</span>':'')+'</div>';
  h+='<div class="drop'+(items.length?' sm':'')+'" role="button" tabindex="0" data-pick>'+ic('upload','up')+'<span><b>'+(items.length?t.dropSm:t.drop)+'</b><small>'+t.types+'</small></span></div>';
  if(items.length){
    h+='<div class="thumbs">'+items.map(function(it,i){return '<div class="ti" data-id="'+it.id+'"'+(it.seen?' style="animation:none"':'')+'><span class="pn">'+(i+1)+'</span><div class="im"><img alt="'+(rtl?'صفحة ':'Page ')+(i+1)+'" src="'+it.url+'" style="transform:rotate('+it.rot+'deg)'+((it.rot%180)?' scale(.72)':'')+'"></div><div class="ac">'+
      '<button type="button" data-a="earlier" title="'+(rtl?'تقديم':'Earlier')+'" aria-label="'+(rtl?'تقديم':'Move earlier')+'"'+(i===0?' disabled':'')+'>'+(rtl?'›':'‹')+'</button>'+
      '<button type="button" data-a="rot" title="'+(rtl?'تدوير':'Rotate')+'" aria-label="'+(rtl?'تدوير':'Rotate')+'">⟳</button>'+
      '<button type="button" data-a="later" title="'+(rtl?'تأخير':'Later')+'" aria-label="'+(rtl?'تأخير':'Move later')+'"'+(i===items.length-1?' disabled':'')+'>'+(rtl?'‹':'›')+'</button>'+
      '<button type="button" class="rm" data-a="del" title="'+(rtl?'حذف':'Remove')+'" aria-label="'+(rtl?'حذف':'Remove')+'">✕</button></div></div>'}).join('')+'</div>';
    h+='<div class="optr"><span class="og">'+t.size+' <span class="seg" data-o="size"><button type="button" data-v="a4" aria-pressed="'+(opt.size==='a4')+'">A4</button><button type="button" data-v="fit" aria-pressed="'+(opt.size==='fit')+'">'+t.fit+'</button></span></span>'+
      '<span class="og">'+t.qual+' <span class="seg" data-o="q"><button type="button" data-v="high" aria-pressed="'+(opt.q==='high')+'">'+t.hq+'</button><button type="button" data-v="mid" aria-pressed="'+(opt.q==='mid')+'">'+t.mq+'</button><button type="button" data-v="low" aria-pressed="'+(opt.q==='low')+'">'+t.lq+'</button></span></span>'+
      '<label class="og">'+t.name+' <input type="text" data-name maxlength="60" value="'+esc(opt.name)+'"></label></div>';
    h+='<div class="mkrow"><button type="button" class="btn btn-blue" data-make'+(making?' disabled':'')+'>'+ic('check')+t.make+'</button><button type="button" class="btn btn-outline" data-clear>'+t.clear+'</button></div><div class="prog'+(making?' on':'')+'"><i></i></div>';
  }
  h+='<p class="priv">'+ic('lock')+t.wsSub+'</p>';
  w.innerHTML=h;items.forEach(function(i){i.seen=true});
  var sc2=w.querySelector('.thumbs');if(sc2)sc2.scrollTop=st;
}
log.addEventListener('click',function(e){
  var el=e.target;
  if(el.closest('a[href="#"]')){e.preventDefault();return}
  if(el.closest('[data-pick]')){fileIn.click();return}
  var seg=el.closest('.seg button');if(seg){opt[seg.parentNode.dataset.o]=seg.dataset.v;renderWS();return}
  if(el.closest('[data-make]')){route('make');return}
  if(el.closest('[data-clear]')){clearAll();renderWS();setQuick(['tool','app','faq']);return}
  if(el.closest('[data-share]')){share();return}
  var a=el.closest('.ti [data-a]');if(a){
    var id=+a.closest('.ti').dataset.id,i=items.findIndex(function(x){return x.id===id}),it=items[i],k=a.dataset.a;
    if(k==='rot')it.rot=(it.rot+90)%360;if(k==='earlier'&&i>0)items.splice(i-1,0,items.splice(i,1)[0]);
    if(k==='later'&&i<items.length-1)items.splice(i+1,0,items.splice(i,1)[0]);if(k==='del'){URL.revokeObjectURL(it.url);items.splice(i,1)}
    setStage(items.length?1:0);renderWS();
  }
});
log.addEventListener('keydown',function(e){if((e.key==='Enter'||e.key===' ')&&e.target.matches('[data-pick]')){e.preventDefault();fileIn.click()}});
log.addEventListener('input',function(e){if(e.target.matches('[data-name]'))opt.name=e.target.value});
function clearAll(){items.forEach(function(i){URL.revokeObjectURL(i.url)});items=[];setStage(0)}
function addFiles(files){
  var added=0,skipped=false,full=false;
  [].forEach.call(files,function(f){if(!/^image\//.test(f.type)){skipped=true;return}if(items.length>=MAX){full=true;return}items.push({id:++uid,url:URL.createObjectURL(f),rot:0});added++});
  if(added){
    append({who:'me',raw:'📎 × '+added});
    if(!hasWS())append({who:'bot',type:'ws'});else renderWS();
    bot({who:'bot',type:'text',k:'got',n:items.length},450);setStage(1);setQuick(['make','more','app']);
  }
  if(full)bot({who:'bot',type:'text',k:'max'},300);else if(skipped)bot({who:'bot',type:'text',k:'skip'},300);
}
document.getElementById('att').addEventListener('click',function(){fileIn.click()});
fileIn.addEventListener('change',function(){if(fileIn.files.length)addFiles(fileIn.files);fileIn.value=''});
document.addEventListener('paste',function(e){var f=[].filter.call((e.clipboardData||{}).files||[],function(x){return /^image\//.test(x.type)});if(f.length){e.preventDefault();addFiles(f)}});
(function(){var dz=document.getElementById('dz'),n=0;
  function has(e){return e.dataTransfer&&[].indexOf.call(e.dataTransfer.types||[],'Files')>-1}
  window.addEventListener('dragenter',function(e){if(!has(e))return;e.preventDefault();n++;dz.classList.add('on')});
  window.addEventListener('dragover',function(e){if(has(e))e.preventDefault()});
  window.addEventListener('dragleave',function(){n=Math.max(0,n-1);if(!n)dz.classList.remove('on')});
  window.addEventListener('drop',function(e){if(!has(e))return;e.preventDefault();n=0;dz.classList.remove('on');addFiles(e.dataTransfer.files)});
})();
  /* ---- PDF writer ---- */
  var enc=function(s){return new TextEncoder().encode(s)},f=function(n){return (Math.round(n*100)/100).toString()};
  function buildPdf(pgs){
    var parts=[],len=0,offs=[];
    function push(b){if(typeof b==='string')b=enc(b);parts.push(b);len+=b.length}
    function obj(id,fn){offs[id]=len;push(id+' 0 obj\n');fn();push('\nendobj\n')}
    var n=pgs.length;push('%PDF-1.4\n%\u00e2\u00e3\u00cf\u00d3\n');
    obj(1,function(){push('<< /Type /Catalog /Pages 2 0 R >>')});
    obj(2,function(){push('<< /Type /Pages /Count '+n+' /Kids ['+pgs.map(function(_,i){return (5+3*i)+' 0 R'}).join(' ')+'] >>')});
    pgs.forEach(function(p,i){var im=3+3*i,ct=4+3*i,pg=5+3*i;
      obj(im,function(){push('<< /Type /XObject /Subtype /Image /Width '+p.w+' /Height '+p.h+' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '+p.jpg.length+' >>\nstream\n');push(p.jpg);push('\nendstream')});
      var c='q '+f(p.dw)+' 0 0 '+f(p.dh)+' '+f(p.dx)+' '+f(p.dy)+' cm /Im0 Do Q';
      obj(ct,function(){push('<< /Length '+c.length+' >>\nstream\n'+c+'\nendstream')});
      obj(pg,function(){push('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '+f(p.pw)+' '+f(p.ph)+'] /Resources << /XObject << /Im0 '+im+' 0 R >> >> /Contents '+ct+' 0 R >>')});
    });
    var total=3+3*n,xr=len,x='xref\n0 '+total+'\n0000000000 65535 f \n';
    for(var i=1;i<total;i++)x+=String(offs[i]).padStart(10,'0')+' 00000 n \n';
    x+='trailer\n<< /Size '+total+' /Root 1 0 R >>\nstartxref\n'+xr+'\n%%EOF';push(x);
    return new Blob(parts,{type:'application/pdf'});
  }
  var Q={high:[2600,.9],mid:[2000,.82],low:[1400,.7]};
  function load(url){return new Promise(function(res,rej){var im=new Image();im.onload=function(){res(im)};im.onerror=rej;im.src=url})}
  function toJpeg(it,q){return load(it.url).then(function(im){
    var nw=im.naturalWidth,nh=im.naturalHeight,s=Math.min(1,Q[q][0]/Math.max(nw,nh)),sw=Math.round(nw*s),sh=Math.round(nh*s),odd=it.rot%180!==0,w=odd?sh:sw,h=odd?sw:sh;
    var c=document.createElement('canvas');c.width=w;c.height=h;var x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,w,h);x.translate(w/2,h/2);x.rotate(it.rot*Math.PI/180);x.drawImage(im,-sw/2,-sh/2,sw,sh);
    return new Promise(function(res,rej){c.toBlob(function(b){b?b.arrayBuffer().then(function(a){res({w:w,h:h,jpg:new Uint8Array(a)})}):rej()},'image/jpeg',Q[q][1])});
  })}
  function layout(img,size,m){var A4W=595.28,A4H=841.89;
    if(size==='fit'){var k=842/Math.max(img.w,img.h),dw=img.w*k,dh=img.h*k;return {pw:dw+2*m,ph:dh+2*m,dx:m,dy:m,dw:dw,dh:dh}}
    var land=img.w>img.h,pw=land?A4H:A4W,ph=land?A4W:A4H,sc=Math.min((pw-2*m)/img.w,(ph-2*m)/img.h),dw=img.w*sc,dh=img.h*sc;return {pw:pw,ph:ph,dx:(pw-dw)/2,dy:(ph-dh)/2,dw:dw,dh:dh};}

function makePdf(){
  if(making||!items.length)return;making=true;renderWS();setStage(2);
  var q=opt.q,size=opt.size,m=0,name=(opt.name||'School-PDF').replace(/[\\/:*?"<>|]+/g,'-').trim()||'School-PDF';
  var out=[],chain=Promise.resolve(),list=items.slice(),N=list.length;
  function bar(p){var b=document.querySelector('#ws .prog i');if(b)b.style.width=p+'%'}
  bar(4);
  list.forEach(function(it){chain=chain.then(function(){return toJpeg(it,q)}).then(function(r){var l=layout(r,size,m);out.push({w:r.w,h:r.h,jpg:r.jpg,pw:l.pw,ph:l.ph,dx:l.dx,dy:l.dy,dw:l.dw,dh:l.dh});bar(10+out.length/N*86)})});
  chain.then(function(){
    var blob=buildPdf(out);if(lastUrl)URL.revokeObjectURL(lastUrl);lastUrl=URL.createObjectURL(blob);
    try{lastFile=new File([blob],name+'.pdf',{type:'application/pdf'})}catch(_){lastFile=null}
    var a=document.createElement('a');a.href=lastUrl;a.download=name+'.pdf';document.body.appendChild(a);a.click();a.remove();
    bar(100);burst();
    setTimeout(function(){making=false;renderWS()},500);setStage(3);
    var canShare=!!(lastFile&&navigator.canShare&&navigator.canShare({files:[lastFile]}));
    bot({who:'bot',type:'done',name:name,n:out.length,mb:(blob.size/1048576).toFixed(2),url:lastUrl,canShare:canShare},300);
    bot({who:'bot',type:'promo'},900);setQuick(['again','app','edu','faq']);
  }).catch(function(){making=false;renderWS();setStage(1);bot({who:'bot',type:'text',k:'fail'},200)});
}
function share(){if(lastFile&&navigator.share)navigator.share({files:[lastFile],title:lastFile.name}).then(function(){setStage(4)}).catch(function(){})}
function burst(){if(reduce)return;var b=document.querySelector('[data-make]')||log,r=b.getBoundingClientRect(),cols=['#1678ed','#51c9ff','#ffcb64','#12b76a','#7d42f3','#ff6b81'];
  for(var i=0;i<28;i++){var s=document.createElement('i');s.className='cf';s.style.left=(r.left+r.width/2)+'px';s.style.top=(r.top+r.height/2)+'px';s.style.background=cols[i%6];
    s.style.setProperty('--dx',((Math.random()-.5)*300)+'px');s.style.setProperty('--dy',(-40-Math.random()*200)+'px');s.style.setProperty('--r',(Math.random()*720-360)+'deg');document.body.appendChild(s);setTimeout(function(x){x.remove()}.bind(null,s),1200)}}
function countUp(root){(root||document).querySelectorAll('[data-count]').forEach(function(el){var end=+el.dataset.count;if(reduce){el.textContent=end.toLocaleString('en-US');return}
  var t0=null;(function step(t){if(!t0)t0=t;var p=Math.min((t-t0)/900,1),e=1-Math.pow(1-p,3);el.textContent=Math.round(end*e).toLocaleString('en-US');if(p<1)requestAnimationFrame(step)})(performance.now())})}
function setLang(lang){var l=lang;
  var en=l==='en';try{localStorage.setItem('schoolpdf-language',lang)}catch(_){};html.lang=l;html.dir=en?'ltr':'rtl';document.querySelectorAll('[data-homework-auth]').forEach(a=>{const u=new URL(a.href,window.location.href);u.searchParams.set('lang',lang);a.href=u.toString()});document.querySelectorAll('[data-web-pdf-link]').forEach(a=>{a.href='/'+lang+'/images-to-pdf'});
  document.title=en?'School PDF | Turn photos into a PDF by chat':'School PDF | حوّل صورك إلى PDF بمحادثة';
  document.querySelectorAll('[data-i18n-ar]').forEach(function(n){n.textContent=n.getAttribute(en?'data-i18n-en':'data-i18n-ar')});
  document.querySelectorAll('[data-lang]').forEach(function(b){var on=b.dataset.lang===l;b.classList.toggle('on',on);b.setAttribute('aria-pressed',on)});
  input.placeholder=T().ph;document.getElementById('m-close').setAttribute('aria-label',en?'Close':'إغلاق');
  rerender();
}
document.querySelectorAll('[data-lang]').forEach(function(b){b.addEventListener('click',function(){setLang(b.dataset.lang)})});
document.addEventListener('pointerdown',function(e){var b=e.target.closest('.btn');if(!b)return;var r=b.getBoundingClientRect(),d=Math.max(r.width,r.height),s=document.createElement('span');
  s.className='rip';s.style.cssText='width:'+d+'px;height:'+d+'px;left:'+(e.clientX-r.left-d/2)+'px;top:'+(e.clientY-r.top-d/2)+'px';b.appendChild(s);setTimeout(function(){s.remove()},650)});
document.addEventListener('click',function(e){var a=e.target.closest('a[href="#"]');if(a)e.preventDefault()});
document.getElementById('restart').addEventListener('click',function(){gen++;clearAll();msgs=[];log.innerHTML='';queue=Promise.resolve();start()});
function start(){bot({who:'bot',type:'hi'},700);setQuick(['tool','edu','app','stats','faq'])}
(function(){
  var modal=document.getElementById('modal'),closeBtn=document.getElementById('m-close');
  var dlg=modal.querySelector('[role=dialog]');dlg.removeAttribute('aria-modal');dlg.setAttribute('role','complementary');
  function open(){modal.hidden=false;countUp(modal)}
  function close(){modal.hidden=true}
  closeBtn.addEventListener('click',close);
  document.getElementById('m-go').addEventListener('click',function(){close();window.scrollTo({top:0,behavior:reduce?'auto':'smooth'});route('tool')});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!modal.hidden)close()});
  // Non-blocking card: never covers the ad rail (placed on the brand-panel side) and hides once the visitor scrolls to the content/ads.
  window.addEventListener('scroll',function(){if(!modal.hidden&&window.scrollY>innerHeight*.5)close()},{passive:true});
  // Production: show once per session.
  if(STATS){try{if(!sessionStorage.getItem('schoolpdf-stats-shown')){sessionStorage.setItem('schoolpdf-stats-shown','1');setTimeout(open,900)}}catch(_){}}
})();
try{var saved=localStorage.getItem('schoolpdf-language');if(saved==='en'||saved==='ar')setLang(saved)}catch(_){};countUp(document.querySelector('.side'));start();
</script>
</body>
</html>