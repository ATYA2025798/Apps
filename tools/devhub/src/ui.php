<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DevHub — لوحة المطوّر</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23111827'/><path d='M9 11l-4 5 4 5M23 11l4 5-4 5M18 8l-4 16' stroke='%2334D399' stroke-width='2.6' fill='none' stroke-linecap='round'/></svg>">
<link rel="stylesheet" href="fonts/fonts.css">
<script>try{if(localStorage.getItem('devhub.theme')==='light')document.documentElement.dataset.theme='light'}catch(e){}</script>
<style>
:root{
  --bg:#0A0C11;--surface:#12151D;--surface-2:#191D28;--ink:#ECEEF4;--muted:#9CA4B6;--line:rgba(255,255,255,.07);--line-2:rgba(255,255,255,.13);
  --accent:#6D72F6;--accent-soft:rgba(124,131,255,.15);--accent-text:#9DA2FF;
  --and:#1F7A5C;
  --ok:#3DDC97;--ok-soft:rgba(61,220,151,.12);--ok-line:rgba(61,220,151,.30);
  --warn:#F5B84B;--warn-soft:rgba(245,184,75,.13);--bad:#FF8796;--bad-soft:rgba(255,122,138,.12);
  --glow:rgba(109,114,246,.18);--shadow:0 18px 40px -26px rgba(0,0,0,.9);--shadow-lg:0 30px 70px -30px rgba(0,0,0,.85);
  --code:#0A0C11;--code-ink:#C3CADA;--av-l:74%;--av-s:80%;--av-a:.16;
  --mono:"JetBrains Mono","Cascadia Mono",Consolas,monospace;
  color-scheme:dark;
}
:root[data-theme=light]{
  --bg:#F3F4F8;--surface:#FFFFFF;--surface-2:#F5F6FA;--ink:#0E1220;--muted:#596175;--line:rgba(14,18,32,.08);--line-2:rgba(14,18,32,.15);
  --accent-soft:rgba(109,114,246,.12);--accent-text:#4B50D6;--and:#13795B;
  --ok:#067A4E;--ok-soft:rgba(16,185,129,.12);--ok-line:rgba(6,122,78,.30);
  --warn:#9A5B00;--warn-soft:rgba(245,158,11,.15);--bad:#C81E43;--bad-soft:rgba(225,29,72,.09);
  --glow:rgba(109,114,246,.12);--shadow:0 18px 40px -28px rgba(14,18,32,.35);--shadow-lg:0 30px 70px -30px rgba(14,18,32,.4);
  --code:#0E1220;--av-l:28%;--av-s:75%;--av-a:.14;
  color-scheme:light;
}
*{box-sizing:border-box}
html{scrollbar-gutter:stable}
body{margin:0;color:var(--ink);font:14px/1.6 "IBM Plex Sans Arabic","Segoe UI",Tahoma,system-ui,sans-serif;background:var(--bg);background-image:radial-gradient(900px 420px at 100% -10%,var(--glow),transparent 65%);background-repeat:no-repeat;min-height:100vh;-webkit-font-smoothing:antialiased}
svg.i{width:18px;height:18px;flex:none;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.spin{animation:spin 1s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
@media (prefers-reduced-motion:reduce){.spin,.dot.busy,.meter i.busy{animation:none}}
button,select,input,textarea{font:inherit;color:inherit}
a{color:inherit}
.sp{flex:1}.ltr{direction:ltr;unicode-bidi:isolate}.muted{color:var(--muted)}.mono{font-family:var(--mono)}
/* header */
header{position:sticky;top:0;z-index:20;display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:14px 32px;background:color-mix(in srgb,var(--bg) 80%,transparent);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1px solid var(--line)}
.brand{display:flex;align-items:center;gap:12px;margin-inline-end:12px}
.logo{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;color:#fff;background:var(--accent)}
.logo svg.i{width:20px;height:20px;stroke-width:2.2}
.brand b{font-size:18px;display:block;line-height:1.1}
.brand small{color:var(--muted);font-size:12px}
.search{flex:1 1 280px;max-width:460px;display:flex;align-items:center;gap:10px;height:44px;padding:0 14px;border-radius:14px;background:var(--surface);border:1px solid var(--line);color:var(--muted);transition:border-color .15s,box-shadow .15s}
.search:focus-within{border-color:var(--accent);box-shadow:0 0 0 4px var(--accent-soft)}
.search input{border:0;outline:0;background:transparent;flex:1;min-width:0;color:var(--ink)}
.search kbd{font:11px var(--mono);border:1px solid var(--line-2);border-radius:6px;padding:0 6px}
.btn{display:inline-flex;align-items:center;gap:8px;height:44px;padding:0 14px;border-radius:14px;border:1px solid var(--line);background:var(--surface);cursor:pointer;white-space:nowrap;text-decoration:none;transition:transform .12s,border-color .15s,background .15s}
.btn svg.i{width:17px;height:17px}
.btn:hover{border-color:var(--line-2);transform:translateY(-1px)}
.btn:active{transform:none}
.btn:disabled{opacity:.45;cursor:not-allowed;transform:none}
.btn.icon{width:44px;padding:0;justify-content:center}
.btn.danger{background:var(--bad-soft);border-color:transparent;color:var(--bad);font-weight:600}
.btn.primary{background:var(--accent);border-color:transparent;color:#fff;font-weight:700}
.btn.sm{height:32px;padding:0 10px;border-radius:10px;font-size:12.5px;gap:6px;background:var(--surface)}
.btn.sm svg.i{width:15px;height:15px}
.btn.sm.danger{background:var(--bad-soft)}
main{max-width:1376px;margin:0 auto;padding:28px 32px 250px}
/* overview tiles */
.tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-bottom:36px}
.tile{background:var(--surface);border:1px solid var(--line);border-radius:20px;padding:20px;box-shadow:var(--shadow);display:flex;flex-direction:column;gap:14px;min-width:0}
.tile-h{display:flex;align-items:center;gap:10px;color:var(--muted);font-size:13px;font-weight:600}
.tile-h .ico{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;background:var(--accent-soft);color:var(--accent-text)}
.tile-h .ico.g{background:var(--ok-soft);color:var(--ok)}.tile-h .ico.y{background:var(--warn-soft);color:var(--warn)}
.num{margin-inline-start:auto;font-size:30px;font-weight:700;color:var(--ink);line-height:1}
.num small{font-size:16px;color:var(--muted);font-weight:600}
.meter{display:flex;gap:6px}.meter i{flex:1;height:6px;border-radius:99px;background:var(--line-2)}
.meter i.on{background:var(--ok)}.meter i.busy{background:var(--warn);animation:pulse 1.2s infinite}
.slots{display:flex;flex-wrap:wrap;gap:8px}
.slot{display:inline-flex;align-items:center;gap:8px;height:32px;padding:0 6px 0 12px;border-radius:99px;background:var(--surface-2);border:1px solid var(--line);font-size:13px;max-width:100%}
.slot a{color:var(--accent-text);font:700 13px var(--mono);text-decoration:none}
.slot button{border:0;background:transparent;cursor:pointer;color:var(--muted);width:24px;height:24px;border-radius:50%;display:grid;place-items:center}
.slot button:hover{background:var(--bad-soft);color:var(--bad)}
.slot button svg.i{width:13px;height:13px;stroke-width:2.4}
.note{font-size:12.5px;color:var(--warn);display:flex;gap:8px;align-items:center}
.note svg.i{width:15px;height:15px}
.serial{font:700 20px var(--mono);direction:ltr;text-align:right}
.row2{display:flex;gap:8px;align-items:center}
.row2 select{flex:1;min-width:0;height:40px;border-radius:12px;border:1px solid var(--line);background:var(--surface-2);padding:0 10px;font-family:var(--mono);font-size:13px}
.row2 .btn{height:40px;border-radius:12px;background:var(--surface-2);font-size:13px}
.ports{display:flex;gap:8px;direction:ltr;justify-content:flex-end;flex-wrap:wrap}
.port{display:inline-flex;align-items:center;height:32px;padding:0 12px;border-radius:10px;font:700 13px var(--mono);border:1px dashed var(--line-2);color:var(--muted)}
.port.used{border:0;background:var(--ok-soft);color:var(--ok)}
/* dots + pills */
.dot{width:8px;height:8px;border-radius:50%;background:#7B8496;display:inline-block;flex:none}
.dot.on{background:var(--ok)}.dot.busy{background:var(--warn);animation:pulse 1.2s infinite}.dot.bad{background:var(--bad)}
@keyframes pulse{50%{opacity:.4}}
.pill{display:inline-flex;align-items:center;gap:6px;height:26px;padding:0 10px;border-radius:99px;font-size:12px;font-weight:600;background:var(--surface-2);color:var(--muted);white-space:nowrap}
.pill svg.i{width:12px;height:12px;stroke-width:2.4}
.pill .dot{width:7px;height:7px}
.pill.ok{background:var(--ok-soft);color:var(--ok)}.pill.warn{background:var(--warn-soft);color:var(--warn)}.pill.bad{background:var(--bad-soft);color:var(--bad)}
/* section title */
.sec{display:flex;align-items:baseline;flex-wrap:wrap;gap:4px 12px;margin-bottom:16px}
.sec h1{margin:0;font-size:22px;font-weight:700}.sec span{color:var(--muted)}
/* cards */
.grid{display:grid;align-items:start;gap:16px;grid-template-columns:repeat(auto-fill,minmax(min(100%,380px),1fr))}
.card{background:var(--surface);border:1px solid var(--line);border-radius:20px;padding:18px;box-shadow:var(--shadow);display:flex;flex-direction:column;gap:16px;min-width:0;transition:transform .18s,border-color .18s}
.card:hover{transform:translateY(-2px);border-color:var(--line-2)}
.card.live{border-color:var(--ok-line)}
.top{display:flex;gap:14px;align-items:flex-start}
.avatar{width:48px;height:48px;flex:none;border-radius:15px;display:grid;place-items:center;font-size:21px;font-weight:700;
  color:hsl(var(--h) var(--av-s) var(--av-l));background:hsl(var(--h) 75% 55% / var(--av-a));box-shadow:inset 0 0 0 1px hsl(var(--h) 75% 55% / .28)}
.avatar.logo{background:#fff;overflow:hidden;box-shadow:inset 0 0 0 1px var(--line)}
.avatar.logo img{width:100%;height:100%;object-fit:contain;display:block}
.ttl{min-width:0;flex:1}
.ttl h2{margin:0;font-size:17px;font-weight:700;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ttl h2 em{font:500 11px var(--mono);font-style:normal;padding:1px 8px;border-radius:7px;background:var(--accent-soft);color:var(--accent-text)}
.path{color:var(--muted);font:11.5px var(--mono);direction:ltr;text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pin{width:30px;height:30px;flex:none;border:0;border-radius:9px;background:transparent;color:var(--muted);cursor:pointer;display:grid;place-items:center;opacity:.55;transition:opacity .15s,background .15s}
.card:hover .pin,.pin.on{opacity:1}.pin:hover{background:var(--surface-2)}
.pin svg.i{width:16px;height:16px}.pin.on{color:var(--warn)}.pin.on svg.i{fill:currentColor}
.branch{display:inline-flex;align-items:center;gap:4px;font:500 11px var(--mono);color:var(--muted);padding:1px 7px;border-radius:7px;border:1px solid var(--line);max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;direction:ltr}
.branch svg.i{width:11px;height:11px}
button.pill{border:0;cursor:pointer;font:inherit;font-size:12px;font-weight:600}
.port.ext{border:0;background:var(--warn-soft);color:var(--warn)}
.tabs{display:inline-flex;gap:4px;padding:4px;border-radius:14px;background:var(--surface);border:1px solid var(--line);margin-bottom:24px}
.tabs button{display:inline-flex;align-items:center;gap:8px;height:38px;padding:0 16px;border:0;border-radius:10px;background:transparent;color:var(--muted);font-weight:600;cursor:pointer}
.tabs button svg.i{width:16px;height:16px}
.tabs button[aria-selected=true]{background:var(--accent);color:#fff}
.tabs button .n{font:700 11.5px var(--mono);padding:0 7px;border-radius:99px;background:color-mix(in srgb,currentColor 16%,transparent)}
.act.admin{background:var(--accent-soft);color:var(--accent-text);box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--accent) 30%,transparent)}
.creds{display:grid;gap:6px;background:var(--surface-2);border:1px solid var(--line);border-radius:14px;padding:10px 12px}
.cred{display:flex;align-items:center;gap:8px;min-height:32px}
.cred .k{width:76px;flex:none;color:var(--muted);font-size:12.5px}
.cred .v{flex:1;min-width:0;font:500 13px var(--mono);direction:ltr;text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cred .v.none{font-family:inherit;color:var(--muted);font-size:12.5px;direction:rtl}
.ib{width:32px;height:32px;flex:none;border:1px solid var(--line);border-radius:9px;background:var(--surface);color:var(--muted);cursor:pointer;display:grid;place-items:center}
.ib:hover{color:var(--ink);border-color:var(--line-2)}
.ib svg.i{width:15px;height:15px}
.snotes{font-size:12.5px;color:var(--muted);white-space:pre-line;margin:0}
.sfoot{display:flex;align-items:center;gap:8px;padding-top:12px;border-top:1px solid var(--line);font-size:12.5px;color:var(--muted)}
.sfoot .sp{flex:1}
.urlline{color:var(--muted);font:11.5px var(--mono);direction:ltr;text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-decoration:none;display:block}
.urlline:hover{color:var(--accent-text)}
.pwwrap{position:relative}.form .pwwrap input{padding-right:44px}
.pwwrap button{position:absolute;right:4px;top:4px;width:32px;height:32px;border:0;border-radius:9px;background:transparent;color:var(--muted);cursor:pointer;display:grid;place-items:center}
.check{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted)}
.form .check input{width:18px;height:18px;padding:0;margin:0;accent-color:var(--accent)}
.badges{display:flex;flex-direction:column;align-items:flex-end;gap:6px}
/* the two main actions */
.acts2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.acts2.one{grid-template-columns:minmax(0,1fr)}
.act{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center;gap:8px;height:50px;border-radius:14px;border:0;cursor:pointer;color:#fff;font-weight:700;font-size:15px;text-decoration:none;transition:transform .12s,filter .15s;min-width:0}
.act svg.i{width:19px;height:19px}
.act:hover{transform:translateY(-1px);filter:brightness(1.08)}
.act:active{transform:none}
.act:disabled{cursor:not-allowed;opacity:.55;transform:none;filter:none}
.act.web{background:var(--accent);box-shadow:0 10px 24px -14px var(--accent)}
.act.and{background:var(--and)}
.act.wapp{background:var(--accent-soft);color:var(--accent-text);box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--accent) 30%,transparent)}
.acts2>.wapp{grid-column:1/-1}
.act.open{background:var(--ok-soft);color:var(--ok);box-shadow:inset 0 0 0 1px var(--ok-line)}
.act.ghost{background:var(--surface-2);color:var(--ink);box-shadow:inset 0 0 0 1px var(--line);font-weight:600;font-size:13.5px}
.act.ghost svg.i{color:var(--accent-text);stroke-width:2.4}
.act.ghost span.t{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.act .prog{position:absolute;bottom:0;right:0;height:3px;background:var(--accent);transition:width .4s}
.act small{font-weight:500;opacity:.9;font-size:12.5px}
.act .portn{font:700 12.5px var(--mono);background:var(--ok-soft);border-radius:7px;padding:1px 8px}
.split{display:flex;gap:8px;min-width:0}.split .act:first-child{flex:1}
.act.stop{width:50px;flex:none;background:var(--bad-soft);color:var(--bad)}
.act.stop svg.i{width:16px;height:16px;fill:currentColor;stroke:none}
/* tools */
details.more{border-top:1px solid var(--line);padding-top:12px;margin-top:-2px}
details.more>summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:6px;color:var(--muted);font-size:12.5px;user-select:none}
details.more>summary::-webkit-details-marker{display:none}
details.more>summary svg.i{width:14px;height:14px;transition:transform .2s}
details.more[open]>summary svg.i{transform:rotate(180deg)}
details.more>summary .meta{margin-inline-start:auto;font:11.5px var(--mono)}
.part{background:var(--surface-2);border:1px solid var(--line);border-radius:14px;padding:12px;margin-top:10px}
.part .head{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:10px}
.part .head b{font-size:13px}
.acts{display:flex;flex-wrap:wrap;gap:6px}
.tag{font-size:11.5px;border-radius:7px;padding:1px 8px;background:var(--surface);border:1px solid var(--line);color:var(--muted)}
.tag.ok{color:var(--ok);background:var(--ok-soft);border-color:transparent}.tag.bad{color:var(--bad);background:var(--bad-soft);border-color:transparent}.tag.warn{color:var(--warn);background:var(--warn-soft);border-color:transparent}
a.tag{text-decoration:none;font-family:var(--mono)}
select.sm{height:32px;padding:0 8px;border:1px solid var(--line);border-radius:10px;background:var(--surface);max-width:200px}
.empty{grid-column:1/-1;text-align:center;padding:60px 20px;color:var(--muted);background:var(--surface);border:1px dashed var(--line-2);border-radius:20px}
/* jobs dock */
#jobs{position:fixed;left:24px;bottom:24px;width:min(380px,calc(100vw - 48px));z-index:15;background:var(--surface);border:1px solid var(--line-2);border-radius:18px;box-shadow:var(--shadow-lg);overflow:hidden}
#jobs:empty{display:none}
#jobs .jh{display:flex;align-items:center;gap:8px;padding:12px 16px;font-weight:700;font-size:13.5px;border-bottom:1px solid var(--line)}
#jobs .jh svg.i{width:16px;height:16px;color:var(--accent-text);stroke-width:2.4}
#jobs .jh span{color:var(--muted);font-weight:500}
#jobs .jh button{margin-inline-start:auto;border:0;background:transparent;color:var(--muted);cursor:pointer;width:26px;height:26px;border-radius:8px;display:grid;place-items:center}
#jobs .jh button:hover{background:var(--surface-2)}
#jobs.min .row{display:none}
#jobs .row{display:grid;gap:6px;padding:12px 16px;cursor:pointer;border-bottom:1px solid var(--line)}
#jobs .row:last-child{border-bottom:0}
#jobs .row:hover{background:var(--surface-2)}
#jobs .r1{display:flex;align-items:center;gap:8px;font-size:13px;min-width:0}
#jobs .r1 b{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#jobs .r1 .pr{margin-inline-start:auto;font-size:12px;white-space:nowrap}
#jobs .st{font-size:12px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#jobs .bar{height:4px;border-radius:99px;background:var(--line);overflow:hidden}
#jobs .bar i{display:block;height:100%;background:var(--accent);transition:width .4s}
/* dialogs */
dialog{border:1px solid var(--line-2);border-radius:22px;background:var(--surface);color:var(--ink);width:min(960px,96vw);padding:0;box-shadow:var(--shadow-lg);overflow:hidden}
dialog::backdrop{background:rgba(5,6,10,.55);backdrop-filter:blur(4px)}
dialog .dh{display:flex;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid var(--line)}
dialog .dh .t{flex:1;min-width:0}
dialog .dh .t b{display:block;font-size:16px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
dialog .dh .t small{color:var(--muted);font-size:12.5px}
dialog .db{padding:16px 20px;max-height:72vh;overflow:auto}
.logwrap{display:grid;grid-template-columns:240px minmax(0,1fr)}
.logwrap.nosteps{grid-template-columns:minmax(0,1fr)}
.steps{list-style:none;margin:0;padding:16px;display:flex;flex-direction:column;gap:4px;border-left:1px solid var(--line);font-size:13px;max-height:60vh;overflow:auto}
.logwrap.nosteps .steps{display:none}
.steps li{display:flex;align-items:center;gap:10px;min-height:36px;padding:4px 10px;border-radius:10px;color:var(--muted)}
.steps li .m{width:22px;height:22px;flex:none;border-radius:50%;display:grid;place-items:center;font-size:11px;font-weight:700;border:1px solid var(--line-2)}
.steps li.done .m{border:0;background:var(--ok-soft);color:var(--ok)}
.steps li.now{background:var(--accent-soft);color:var(--ink)}
.steps li.now .m{border:0;background:var(--accent);color:#fff}
.steps li.fail .m{border:0;background:var(--bad-soft);color:var(--bad)}
pre.log{direction:ltr;text-align:left;background:var(--code);color:var(--code-ink);padding:16px 20px;font:12.5px/1.75 var(--mono);white-space:pre-wrap;word-break:break-all;margin:0;height:60vh;max-height:520px;overflow:auto}
.dlgbar{height:4px;background:var(--line)}.dlgbar i{display:block;height:100%;width:0;background:var(--accent);transition:width .4s;margin-inline-start:0}
.chip{display:inline-flex;gap:6px;align-items:center;background:var(--surface-2);border-radius:99px;padding:2px 10px;font-size:12.5px}
.form{display:grid;grid-template-columns:210px 1fr;gap:12px 16px;align-items:center}
.form label{font-weight:600;font-size:13px}
.form input,.form textarea,.form select{width:100%;height:40px;padding:0 12px;border:1px solid var(--line);border-radius:12px;background:var(--surface-2);outline:0;transition:border-color .15s,box-shadow .15s}
.form textarea{height:auto;min-height:76px;padding:8px 12px;direction:ltr}
.form input:focus,.form textarea:focus,.form select:focus{border-color:var(--accent);box-shadow:0 0 0 4px var(--accent-soft)}
.form input.ltr-in{direction:ltr;text-align:left}
.form .full{grid-column:1/-1}
.hint{font-size:12px;color:var(--muted);margin-top:4px}
#toast{position:fixed;top:84px;left:50%;transform:translateX(-50%);z-index:30;display:flex;flex-direction:column;gap:8px;align-items:center}
#toast div{background:var(--ink);color:var(--bg);padding:10px 16px;border-radius:14px;max-width:min(560px,92vw);box-shadow:var(--shadow-lg);animation:pop .25s ease}
#toast div.err{background:var(--bad);color:#fff}
@keyframes pop{from{opacity:0;transform:translateY(-6px)}}
@media (max-width:980px){header .btn .lbl{display:none}header .btn{width:44px;padding:0;justify-content:center}}
@media (max-width:640px){#jobs .row.fin{display:none}header{padding:12px 16px}.search{order:9;max-width:none;flex-basis:100%}main{padding:20px 16px 250px}.form{grid-template-columns:1fr}.logwrap{grid-template-columns:1fr}.steps{border-left:0;border-bottom:1px solid var(--line);max-height:none}}
</style>
</head>
<body>
<header>
  <div class="brand"><div class="logo" data-i="code"></div><div><b>DevHub</b><small>لوحة المطوّر المحلية</small></div></div>
  <label class="search"><span data-i="search"></span><input id="q" placeholder="ابحث عن مشروع…" autocomplete="off" aria-label="بحث"><kbd>/</kbd></label>
  <span class="sp"></span>
  <button class="btn" id="rescan" title="إعادة فحص المجلدات" data-i="refresh"><span class="lbl">إعادة الفحص</span></button>
  <button class="btn" data-act="build_all" data-confirm="بناء وتثبيت كل تطبيقات الموبايل على الجهاز واحداً تلو الآخر (قد يأخذ وقتاً طويلاً). متابعة؟" title="بناء وتثبيت كل التطبيقات" data-i="download"><span class="lbl">بناء الكل</span></button>
  <button class="btn danger" data-act="stop_all" title="إيقاف كل الخوادم" data-i="power"><span class="lbl">إيقاف الكل</span></button>
  <button class="btn icon" data-act="reverse" title="ربط المنافذ بالجهاز (adb reverse)" aria-label="ربط المنافذ بالجهاز" data-i="link"></button>
  <button class="btn icon" id="themeBtn" title="الوضع الفاتح / الداكن" aria-label="تبديل الوضع الفاتح والداكن"></button>
  <button class="btn icon" id="openSettings" title="الإعدادات" aria-label="الإعدادات" data-i="settings"></button>
</header>
<main>
  <nav class="tabs" role="tablist" aria-label="الأقسام">
    <button role="tab" id="tabLocal" data-tab="local" aria-selected="true" data-i="layers">المشاريع المحلية <span class="n" id="nLocal">0</span></button>
    <button role="tab" id="tabSites" data-tab="sites" aria-selected="false" data-i="globe">المواقع على السيرفر <span class="n" id="nSites">0</span></button>
  </nav>
  <div id="sitesView" hidden>
    <div class="sec"><h1>المواقع على السيرفر</h1><span>روابط مواقعك المرفوعة وبيانات الدخول — كلمات السر مشفّرة على هذا الجهاز فقط</span><span class="sp"></span>
      <button class="btn" id="checkSites" data-i="refresh">فحص الكل</button><button class="btn primary" id="addSite" data-i="plus">إضافة موقع</button></div>
    <div class="grid" id="sitesGrid"></div>
  </div>
  <div id="localView">
  <div class="tiles" id="tiles"></div>
  <div class="sec"><h1>المشاريع</h1><span id="count">اضغط «ويب» لفتح اللوحة، أو «أندرويد» لتشغيل التطبيق على المحاكي</span></div>
  <div class="grid" id="grid"><div class="empty">جارٍ التحميل…</div></div>
  </div>
</main>
<div id="jobs"></div>
<div id="toast"></div>

<dialog id="logDlg"><div class="dh"><div class="t"><b id="logTitle">السجل</b><small id="logSub"></small></div><span class="pill" id="logStatus"></span><button class="btn sm danger" id="cancelJob" style="display:none">إلغاء</button><button class="btn sm icon" style="width:36px;height:36px;padding:0;justify-content:center" onclick="logDlg.close()" aria-label="إغلاق" data-i="x"></button></div><div class="logwrap" id="logWrap"><ol class="steps" id="logSteps"></ol><pre class="log" id="logBody"></pre></div><div class="dlgbar"><i id="logBar"></i></div></dialog>

<dialog id="siteDlg">
  <div class="dh"><div class="t"><b id="siteDlgTitle">إضافة موقع</b><small>كلمة السر تُشفَّر وتُحفظ على هذا الجهاز فقط (storage\sites.json)</small></div><button class="btn sm icon" style="width:36px;height:36px;padding:0;justify-content:center" onclick="siteDlg.close()" aria-label="إغلاق" data-i="x"></button></div>
  <div class="db">
    <form id="siteForm" class="form" onsubmit="return false" autocomplete="off">
      <input type="hidden" name="id">
      <label for="sf-name">الاسم</label><input id="sf-name" name="name" placeholder="مثلاً: تكافل — النسخة الحية" required>
      <label for="sf-url">رابط الموقع</label><input id="sf-url" name="url" class="ltr-in" placeholder="https://takaful.example.com" required>
      <label for="sf-admin">رابط لوحة التحكم</label><input id="sf-admin" name="admin_url" class="ltr-in" placeholder="https://takaful.example.com/admin (اختياري)">
      <label for="sf-user">اسم المستخدم / البريد</label><input id="sf-user" name="username" class="ltr-in" autocomplete="off">
      <label for="sf-pass">كلمة السر</label><div><div class="pwwrap"><input id="sf-pass" name="password" type="password" class="ltr-in" autocomplete="new-password" spellcheck="false"><button type="button" id="sfEye" aria-label="إظهار كلمة السر"></button></div>
        <label class="check" id="sfClearWrap" style="margin-top:6px"><input type="checkbox" name="clear_password"> حذف كلمة السر المحفوظة</label></div>
      <label for="sf-server">السيرفر</label><input id="sf-server" name="server" placeholder="مثلاً: Hostinger VPS (اختياري)">
      <label for="sf-project">المشروع المحلي</label><select id="sf-project" name="project"><option value="">— بدون —</option></select>
      <label for="sf-notes">ملاحظات</label><textarea id="sf-notes" name="notes" style="direction:rtl" placeholder="مثلاً: حساب المشرف، تاريخ انتهاء الاستضافة… (لا تكتب كلمات سر هنا)"></textarea>
      <div class="full" style="display:flex;gap:8px"><button class="btn primary" id="saveSite">حفظ</button><button class="btn" type="button" onclick="siteDlg.close()">إلغاء</button></div>
    </form>
  </div>
</dialog>

<dialog id="setDlg">
  <div class="dh"><b>الإعدادات</b><span class="sp"></span><button class="btn sm" onclick="setDlg.close()">إغلاق</button></div>
  <div class="db">
    <form id="setForm" class="form" onsubmit="return false">
      <label>مجلدات المشاريع</label><div><textarea name="roots" placeholder="C:\Projects"></textarea><div class="hint">سطر لكل مجلد. اللوحة تكتشف كل مشروع Laravel (artisan) وكل تطبيق Flutter (pubspec + android) بداخلها.</div></div>
      <label>PHP</label><input name="php" class="ltr-in" placeholder="php أو C:\laragon\bin\php\php-8.3\php.exe">
      <label>Composer</label><input name="composer" class="ltr-in" placeholder="composer">
      <label>Flutter</label><input name="flutter" class="ltr-in" placeholder="flutter أو C:\src\flutter\bin\flutter.bat">
      <label>Android SDK</label><div><input name="android_sdk" class="ltr-in" placeholder="فارغ = تلقائي (%LOCALAPPDATA%\Android\Sdk)"><div class="hint">منه يُستخدم adb و emulator.</div></div>
      <label>منافذ الويب المحجوزة</label><div><input name="web_ports" class="ltr-in" placeholder="8001, 8002, 8003"><div class="hint">كل مشروع يأخذ أول منفذ فارغ منها عند الضغط على «ويب».</div></div>
      <label>أقصى عدد خوادم معاً</label><div><input name="max_running" type="number" min="1" max="10"><div class="hint">عند تشغيل مشروع جديد والحد ممتلئ، يُوقف أقدم خادم تلقائياً.</div></div>
      <label>منافذ تطبيقات الموبايل</label><div><input name="base_port" type="number" min="1024" max="65000"><div class="hint">أول منفذ ثابت يُبنى به كل تطبيق (<span class="ltr">localhost:9001</span>…)؛ DevHub يوصله بالمنفذ الفعلي بـ<span class="ltr">adb reverse</span>.</div></div>
      <label>قاعدة البيانات عند التجهيز</label><select name="database"><option value="sqlite">SQLite (ملف داخل كل مشروع — بلا إعداد)</option><option value="mysql">MySQL (Laragon / XAMPP)</option></select>
      <label>MySQL</label><div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:6px"><input name="mysql.host" class="ltr-in" placeholder="127.0.0.1"><input name="mysql.port" placeholder="3306"><input name="mysql.username" placeholder="root"><input name="mysql.password" placeholder="كلمة المرور" type="password"></div>
      <label>مسار الـAPI</label><input name="api_path" class="ltr-in" placeholder="/api/v1">
      <label>اسم dart-define</label><input name="dart_define" class="ltr-in" placeholder="API_BASE_URL">
      <label>عمق البحث</label><input name="scan_depth" type="number" min="1" max="8">
      <div class="full" style="display:flex;gap:8px"><button class="btn primary" id="saveSettings">حفظ</button><button class="btn" id="doctorBtn">فحص الأدوات</button></div>
      <div class="full" id="doctor"></div>
    </form>
  </div>
</dialog>

<script>
const TOKEN = <?= json_encode($token) ?>;
// ---------------------------------------------------------------- icons (inline SVG, no internet needed)
const ICONS = {
  code: '<path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
  refresh: '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
  link: '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
  download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
  power: '<path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.8 0"/>',
  settings: '<path d="M21 4h-7M10 4H3M21 12h-9M8 12H3M21 20h-5M12 20H3M14 2v4M8 10v4M16 18v4"/>',
  globe: '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
  phone: '<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/>',
  ext: '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
  stop: '<rect x="6" y="6" width="12" height="12" rx="2.5"/>',
  x: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
  server: '<rect x="2" y="3" width="20" height="7" rx="2"/><rect x="2" y="14" width="20" height="7" rx="2"/><path d="M6 6.5h.01M6 17.5h.01"/>',
  layers: '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>',
  chev: '<path d="m6 9 6 6 6-6"/>',
  loader: '<path d="M21 12a9 9 0 1 1-6.2-8.6"/>',
  play: '<path d="M7 4v16l13-8z"/>',
  wrench: '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-6.9 6.9a2.1 2.1 0 0 1-3-3l6.9-6.9a6 6 0 0 1 7.9-7.9z"/>',
  db: '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>',
  clock: '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
  inbox: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/>',
  file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>',
  zap: '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
  check: '<path d="M20 6 9 17l-5-5"/>',
  sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
  moon: '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
  min: '<path d="M5 12h14"/>',
  star: '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
  branch: '<circle cx="6" cy="5" r="2.5"/><circle cx="6" cy="19" r="2.5"/><circle cx="18" cy="7" r="2.5"/><path d="M6 7.5v9M18 9.5c0 5-6 4-11 7"/>',
  folder: '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
  eyeoff: '<path d="M10.7 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-2.2 3.2M6.6 6.6A16 16 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="m2 2 20 20"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
  copy: '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
  edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
  trash: '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
  shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
  pull: '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/>',
  alert: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
};
const ic = (n, cls = '') => '<svg class="i ' + cls + '" viewBox="0 0 24 24" aria-hidden="true">' + (ICONS[n] || '') + '</svg>';
document.querySelectorAll('[data-i]').forEach((e) => e.insertAdjacentHTML('afterbegin', ic(e.dataset.i)));
function paintTheme() { const light = document.documentElement.dataset.theme === 'light'; document.getElementById('themeBtn').innerHTML = ic(light ? 'moon' : 'sun'); }
paintTheme();
document.getElementById('themeBtn').onclick = () => { const light = document.documentElement.dataset.theme !== 'light'; if (light) document.documentElement.dataset.theme = 'light'; else delete document.documentElement.dataset.theme; try { localStorage.setItem('devhub.theme', light ? 'light' : 'dark'); } catch (e) {} paintTheme(); };
const hue = (id) => { let h = 0; for (const c of String(id)) h = (h * 31 + c.charCodeAt(0)) % 360; return h; };

let S = null, polling = null, logTimer = null, filter = '';
let SITES = [], TAB = (() => { try { return localStorage.getItem('devhub.tab') || 'local'; } catch (e) { return 'local'; } })();
const openMore = new Set();
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
function store(k, v) { try { if (v === undefined) return localStorage.getItem('devhub.' + k); localStorage.setItem('devhub.' + k, v); } catch (e) { return null; } }
// "تكافل (Takaful-branch2)" when two projects share a name
function label(laravelId, fallback) {
  for (const p of (S ? S.projects : [])) for (const l of p.laravel) if (l.id === laravelId) return p.name + (p.dup ? ' (' + p.path.split(/[\\/]/).pop() + ')' : '');
  return fallback;
}
function pinned() { try { return JSON.parse(store('pins') || '[]'); } catch (e) { return []; } }
function togglePin(id) { const p = pinned(); const i = p.indexOf(id); i >= 0 ? p.splice(i, 1) : p.push(id); store('pins', JSON.stringify(p)); render(); }
const findLaravel = (id) => { for (const p of (S ? S.projects : [])) for (const l of p.laravel) if (l.id === id) return [p, l]; return [null, null]; };
const $ = (s, r = document) => r.querySelector(s);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function toast(msg, err) {
  const d = document.createElement('div'); d.textContent = msg; if (err) d.className = 'err';
  $('#toast').appendChild(d); setTimeout(() => d.remove(), err ? 7000 : 3500);
}
async function api(name, body, qs = '') {
  const opt = body === undefined ? {} : { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-DevHub-Token': TOKEN }, body: JSON.stringify(body) };
  const r = await fetch('?api=' + name + qs, opt);
  const j = await r.json().catch(() => ({ error: 'HTTP ' + r.status }));
  if (!r.ok || j.error) throw new Error(j.error || ('HTTP ' + r.status));
  return j;
}
async function act(action, extra = {}) {
  try {
    const r = await api('action', { action, ...extra });
    if (r.message) toast(r.message);
    if (r.command) toast('الأمر: ' + r.command);
    if (r.job) openJob(r.job.id);
    setTimeout(load, 700);
  } catch (e) { toast(e.message, true); }
}

async function load() {
  try {
    S = await api('state');
    if (!S.configured) { render(); openSettings(); return; }
    render();
  } catch (e) { $('#grid').innerHTML = '<div class="empty">' + esc(e.message) + '</div>'; }
}

function render() {
  if (!S || !S.configured) { $('#grid').innerHTML = '<div class="empty">أول مرة؟ حدّد مجلد المشاريع من الإعدادات.</div>'; return; }
  const names = {}; S.projects.forEach((p) => { names[p.name] = (names[p.name] || 0) + 1; });
  S.projects.forEach((p) => { p.dup = names[p.name] > 1; });
  // ---- overview tiles (as in the design)
  const used = S.servers.length, max = S.max_running;
  const meter = Array.from({ length: max }, (_, i) => '<i class="' + (S.servers[i] ? (S.servers[i].listening ? 'on' : 'busy') : '') + '"></i>').join('');
  const slots = used ? S.servers.map((x) => '<span class="slot"><span class="dot ' + (x.listening ? 'on' : 'busy') + '"></span>' + esc(label(x.id, x.name)) +
      ' <a href="http://localhost:' + x.port + '" target="_blank">' + x.port + '</a><button title="إيقاف" aria-label="إيقاف ' + esc(label(x.id, x.name)) + '" data-act="stop" data-id="' + x.id + '">' + ic('x') + '</button></span>').join('')
    : '<span class="muted" style="font-size:13px">لا يوجد خادم يعمل — اضغط «ويب» على أي مشروع.</span>';
  const full = used >= max ? '<div class="note">' + ic('alert') + 'الحد ممتلئ — التشغيل التالي يوقف «' + esc(label(S.servers[0].id, S.servers[0].name)) + '» (الأقدم)</div>' : '';
  const online = S.devices.filter((d) => d.state === 'device');
  const devPill = online.length ? '<span class="pill ok" style="margin-inline-start:auto"><span class="dot on"></span>متصل</span>'
    : S.emulator_starting ? '<span class="pill warn" style="margin-inline-start:auto"><span class="dot busy"></span>يقلع…</span>'
    : '<span class="pill" style="margin-inline-start:auto"><span class="dot"></span>غير متصل</span>';
  const serial = online.length ? esc(online[0].serial) : (S.emulator_starting ? 'المحاكي يقلع…' : 'لا يوجد جهاز');
  const portOwner = {}; S.servers.forEach((x) => { portOwner[x.port] = x; });
  const busy = S.busy_ports || [];
  const ports = S.web_ports.map((p) => portOwner[p] ? '<span class="port used" title="' + esc(label(portOwner[p].id, portOwner[p].name)) + '">' + p + '</span>'
      : busy.includes(p) ? '<span class="port ext" title="مشغول ببرنامج خارج DevHub — سيُتخطّى">' + p + '</span>'
      : '<span class="port" title="فارغ">' + p + '</span>').join('');
  const withApp = S.projects.filter((p) => p.flutter.length).length;
  $('#tiles').innerHTML =
    '<div class="tile"><div class="tile-h"><span class="ico g">' + ic('server') + '</span>الخوادم الشغّالة<span class="num">' + used + '<small>/' + max + '</small></span></div>' +
      '<div class="meter">' + meter + '</div><div class="slots">' + slots + '</div>' + full + '</div>' +
    '<div class="tile"><div class="tile-h"><span class="ico">' + ic('phone') + '</span>جهاز أندرويد' + devPill + '</div>' +
      '<div class="serial"' + (online.length ? '' : ' style="font-family:inherit;font-size:17px;color:var(--muted)"') + '>' + serial + '</div>' +
      '<div class="row2"><select id="avd" aria-label="المحاكي">' + (S.avds.length ? S.avds.map((a) => '<option>' + esc(a) + '</option>').join('') : '<option value="">لا توجد محاكيات (Android Studio ← Device Manager)</option>') + '</select>' +
      '<button class="btn" id="startEmu"' + (S.avds.length && !online.length && !S.emulator_starting ? '' : ' disabled') + '>' + (online.length ? 'يعمل الآن' : ic('play') + 'تشغيل') + '</button></div></div>' +
    '<div class="tile"><div class="tile-h"><span class="ico y">' + ic('layers') + '</span>المشاريع<span class="num">' + S.projects.length + '</span></div>' +
      '<div class="muted" style="font-size:13px">' + withApp + ' منها مع تطبيق أندرويد · منافذ الويب المحجوزة:' + (busy.length ? ' <span style="color:var(--warn)">(' + busy.join('، ') + ' مشغول ببرنامج آخر)</span>' : '') + '</div><div class="ports">' + ports + '</div></div>';
  const savedAvd = store('avd'); if (savedAvd && S.avds.includes(savedAvd)) $('#avd').value = savedAvd;
  $('#avd').onchange = (e) => store('avd', e.target.value);
  $('#startEmu').onclick = () => act('emulator', { avd: $('#avd').value });

  const pins = pinned();
  const rank = (p) => (p.laravel.some((l) => l.running || l.starting) ? 0 : 2) + (pins.includes(p.id) ? 0 : 1);
  const items = S.projects.filter((p) => !filter || (p.name + ' ' + p.path + ' ' + (p.branch || '')).toLowerCase().includes(filter))
    .map((p, i) => [p, i]).sort((a, b) => rank(a[0]) - rank(b[0]) || a[1] - b[1]).map((x) => x[0]);
  $('#grid').innerHTML = items.length ? items.map(card).join('') : '<div class="empty">لم يُعثر على مشاريع. تأكد من مجلد المشاريع في الإعدادات.</div>';
  $('#nLocal').textContent = S.projects.length;
  renderJobs();
}

const jobPct = (j) => { const m = /^(\d+)\/(\d+)$/.exec(j.progress || ''); return j.status === 'running' ? (m ? Math.max(6, Math.round(((+m[1] - 0.5) / +m[2]) * 100)) : 6) : 100; };
const shortStep = (st) => String(st || '').replace(/^[\w\-]+: /, '').replace(/ ←.*$/, '');
function bigButtons(p) {
  const l = p.laravel[0], f = p.flutter[0];
  const out = [];
  if (l) {
    if (l.job) out.push('<button class="act ghost" data-job="' + l.job.id + '">' + ic('loader', 'spin') + '<span class="t">' + esc(shortStep(l.job.step) || 'تجهيز…') + ' ' + esc(l.job.progress || '') + '</span><span class="prog" style="width:' + jobPct(l.job) + '%"></span></button>');
    else if (l.running) out.push('<div class="split"><a class="act open" href="' + l.url + esc(l.admin_path) + '" target="_blank">' + ic('ext') + 'فتح <span class="portn ltr">' + l.port + '</span></a>' +
      '<button class="act stop" data-act="stop" data-id="' + l.id + '" title="إيقاف الخادم">' + ic('stop') + '</button></div>');
    else if (l.starting) out.push('<button class="act ghost" disabled>' + ic('loader', 'spin') + 'يقلع على <span class="ltr">' + l.port + '</span></button>');
    else out.push('<button class="act web" data-web="' + l.id + '">' + ic('globe') + 'ويب' + (!l.has_vendor || !l.has_env ? ' <small>· تجهيز</small>' : '') + '</button>');
  }
  if (f) {
    if (f.job) out.push('<button class="act ghost" data-job="' + f.job.id + '">' + ic('loader', 'spin') + '<span class="t">' + esc(shortStep(f.job.step)) + ' ' + esc(f.job.progress || '') + '</span><span class="prog" style="width:' + jobPct(f.job) + '%"></span></button>');
    else if (!f.api_base) out.push('<button class="act ghost" disabled title="اختر الخادم من «أدوات المشروع»">' + ic('phone') + 'اختر الخادم أولاً</button>');
    else out.push('<button class="act and" data-android="' + f.id + '">' + ic('phone') + 'أندرويد</button>', '<button class="act wapp" data-webapp="' + f.id + '" title="تطبيق Flutter نفسه داخل المتصفح">' + ic('globe') + 'تطبيق ويب</button>');
  }
  return '<div class="acts2' + (out.length === 1 ? ' one' : '') + '">' + out.join('') + '</div>';
}

function card(p) {
  const l0 = p.laravel[0], f0 = p.flutter[0];
  const live = l0 && (l0.running || l0.starting);
  const initial = Array.from(p.name.trim())[0] || '?';
  const folder = p.path.split(/[\\/]/).pop();
  let badges = '';
  if (l0 && l0.running) badges += '<span class="pill ok"><span class="dot on"></span>يعمل</span>';
  else if (l0 && l0.starting) badges += '<span class="pill warn"><span class="dot busy"></span>يقلع</span>';
  else if (l0 && (!l0.has_vendor || !l0.has_env)) badges += '<span class="pill warn">غير مجهّز</span>';
  if (l0 && l0.failed) badges += '<button class="pill bad" data-log="' + l0.id + '" title="لم يبدأ الخادم — اضغط لرؤية السجل">' + ic('alert') + 'فشل التشغيل</button>';
  if (f0 && f0.installed) badges += '<span class="pill">' + ic('check') + 'مثبت</span>';
  let h = '<section class="card' + (live ? ' live' : '') + '" style="--h:' + hue(p.id) + '">' +
    '<div class="top">' + (p.logo
      ? '<div class="avatar logo"><img src="?api=logo&amp;id=' + encodeURIComponent(p.id) + '&amp;v=' + p.logo + '" alt="شعار ' + esc(p.name) + '" data-i="' + esc(initial) + '" onerror="this.parentNode.classList.remove(\'logo\');this.replaceWith(this.dataset.i)"></div>'
      : '<div class="avatar">' + esc(initial) + '</div>') +
    '<div class="ttl"><h2>' + esc(p.name) + (p.dup ? '<em>' + esc(folder) + '</em>' : '') + '</h2>' +
    '<div class="path" title="' + esc(p.path) + '">' + esc(p.path) + '</div>' + (p.branch ? '<div style="margin-top:4px"><span class="branch" title="فرع git">' + ic('branch') + esc(p.branch) + '</span></div>' : '') + '</div>' +
    '<div class="badges">' + badges + '</div><button class="pin' + (pinned().includes(p.id) ? ' on' : '') + '" data-pin="' + p.id + '" title="تثبيت في الأعلى" aria-label="تثبيت ' + esc(p.name) + ' في الأعلى">' + ic('star') + '</button></div>' + bigButtons(p) +
    '<details class="more" data-more="' + p.id + '"' + (openMore.has(p.id) ? ' open' : '') + '><summary>' + ic('chev') + 'أدوات المشروع<span class="meta">' + [l0 ? 'Laravel' : '', f0 ? 'Flutter' : ''].filter(Boolean).join(' · ') + '</span></summary>' +
    '<div class="acts" style="margin-top:10px">' + (p.branch ? '<button class="btn sm" data-act="update" data-id="' + p.id + '" data-confirm="سحب آخر تحديثات «' + esc(p.name) + '» (git pull)، ثم composer install والترحيل إن لزم. متابعة؟" title="git pull + composer install + migrate عند الحاجة">' + ic('pull') + 'تحديث</button>' : '') +
    '<button class="btn sm" data-act="folder" data-id="' + p.id + '">' + ic('folder') + 'المجلد</button><button class="btn sm" data-act="code" data-id="' + p.id + '">' + ic('code') + 'VS Code</button>' +
    SITES.filter((x) => x.project === p.id).map((x) => '<a class="btn sm" href="' + esc(x.url) + '" target="_blank" rel="noopener">' + ic('globe') + esc(x.name) + '</a>').join('') + '</div>';
  for (const l of p.laravel) {
    const busy = !!l.job;
    h += '<div class="part"><div class="head"><span class="dot ' + (busy ? 'busy' : (l.running ? 'on' : '')) + '"></span><b>لوحة Laravel</b>' +
      (l.running ? '<a class="tag ok ltr" href="' + l.url + '" target="_blank">' + l.url + '</a>' : l.starting ? '<span class="tag warn">يقلع…</span>' : '<span class="tag">متوقف</span>') +
      '<span class="tag" title="المنفذ الثابت الذي يُبنى به تطبيق الموبايل">📱 <span class="ltr">' + l.app_port + '</span></span>' +
      (!l.has_vendor ? '<span class="tag warn">بلا vendor</span>' : '') + (!l.has_env ? '<span class="tag warn">بلا .env</span>' : '') +
      (l.filament ? '<span class="tag">Filament</span>' : '') + '</div><div class="acts">' +
      (l.running || l.starting ? '<button class="btn sm danger" data-act="stop" data-id="' + l.id + '">' + ic('stop') + 'إيقاف</button>'
                 : '<button class="btn sm" data-act="start" data-id="' + l.id + '"' + (busy || !l.has_vendor || !l.has_env ? ' disabled' : '') + '>' + ic('play') + 'تشغيل بدون فتح</button>') +
      '<button class="btn sm" data-act="setup" data-id="' + l.id + '"' + (busy ? ' disabled' : '') + ' title="composer install، .env، مفتاح، ترحيل، بيانات تجريبية">' + ic('wrench') + 'تجهيز</button>' +
      '<button class="btn sm" data-act="fresh" data-id="' + l.id + '" data-confirm="سيُحذف كل شيء في قاعدة هذا المشروع وتُعاد البيانات التجريبية. متابعة؟"' + (busy || !l.has_env ? ' disabled' : '') + '>' + ic('db') + 'بيانات تجريبية</button>' +
      '<button class="btn sm" data-act="schedule" data-id="' + l.id + '" data-on="' + (l.scheduler ? 0 : 1) + '" title="php artisan schedule:work">' + ic('clock') + (l.scheduler ? 'المجدول ✔' : 'المجدول') + '</button>' +
      '<button class="btn sm" data-act="queue" data-id="' + l.id + '" data-on="' + (l.queue ? 0 : 1) + '" title="php artisan queue:work">' + ic('inbox') + (l.queue ? 'الطابور ✔' : 'الطابور') + '</button>' +
      '<button class="btn sm" data-log="' + l.id + '">' + ic('file') + 'السجل</button>' +
      '</div></div>';
  }
  for (const f of p.flutter) {
    const busy = !!f.job;
    h += '<div class="part"><div class="head"><span class="dot ' + (busy ? 'busy' : (f.installed ? 'on' : '')) + '"></span><b>تطبيق ' + esc(f.label || f.package) + '</b>' +
      '<span class="tag ltr">' + esc(f.application_id || '?') + '</span></div>' +
      '<div class="acts" style="margin-bottom:8px;align-items:center"><span class="muted" style="font-size:12px">الخادم:</span><select class="sm" data-link="' + f.id + '"><option value="">— اختر —</option>' +
      S.backends.map((b) => '<option value="' + b.id + '"' + (b.id === f.backend_id ? ' selected' : '') + '>' + esc(b.name) + '</option>').join('') + '</select>' +
      (f.api_base ? '<span class="tag ltr">' + esc(f.api_base) + '</span>' : '<span class="tag bad">بلا خادم</span>') + '</div><div class="acts">' +
      '<button class="btn sm" data-act="build" data-id="' + f.id + '"' + (busy || !f.api_base ? ' disabled' : '') + ' title="إعادة البناء حتى لو لم يتغيّر الكود">' + ic('download') + 'إعادة بناء</button>' +
      '<button class="btn sm" data-act="launch" data-id="' + f.id + '"' + (f.installed ? '' : ' disabled') + '>' + ic('play') + 'فتح على الجهاز</button>' +
      '<button class="btn sm" data-act="run_live" data-id="' + f.id + '"' + (f.api_base ? '' : ' disabled') + ' title="flutter run مع Hot Reload في نافذة">' + ic('zap') + 'flutter run</button>' +
      '</div></div>';
  }
  return h + '</details></section>';
}

function renderJobs() {
  const jobs = ((S && S.jobs) || []).slice(0, 4);
  if (!jobs.length) { $('#jobs').innerHTML = ''; return; }
  const running = jobs.filter((j) => j.status === 'running').length;
  $('#jobs').classList.toggle('min', store('jobsMin') === '1');
  $('#jobs').innerHTML = '<div class="jh">' + ic(running ? 'loader' : 'check', running ? 'spin' : '') + 'المهام<span>· ' + (running ? running + ' جارية' : 'آخر ما تم') + '</span>' +
    '<button id="jobsMin" aria-label="تصغير">' + ic('min') + '</button></div>' +
    jobs.map((j) => {
      const color = j.status === 'ok' ? 'var(--ok)' : j.status === 'failed' ? 'var(--bad)' : 'var(--warn)';
      const right = j.status === 'running' ? (j.progress || '…') : j.status === 'ok' ? 'تم' : 'فشل';
      return '<div class="row' + (j.status === 'running' ? '' : ' fin') + '" data-job="' + j.id + '"><div class="r1"><span class="dot ' + (j.status === 'running' ? 'busy' : j.status === 'ok' ? 'on' : 'bad') + '"></span><b>' + esc(j.title) + '</b><span class="pr" style="color:' + color + '">' + right + '</span></div>' +
        (j.status === 'running' ? '<div class="st">' + esc(j.step || '') + '</div><div class="bar"><i style="width:' + jobPct(j) + '%"></i></div>' : '') + '</div>';
    }).join('');
  $('#jobsMin').onclick = (e) => { e.stopPropagation(); const m = !$('#jobs').classList.contains('min'); store('jobsMin', m ? '1' : '0'); $('#jobs').classList.toggle('min', m); };
}

function paintSteps(j) {
  const m = /^(\d+)\/(\d+)$/.exec(j.progress || ''); const cur = m ? +m[1] - 1 : -1;
  $('#logSteps').innerHTML = (j.steps || []).map((t, i) => {
    const st = i < cur || j.status === 'ok' ? 'done' : i === cur ? (j.status === 'failed' ? 'fail' : 'now') : '';
    return '<li class="' + st + '"><span class="m">' + (st === 'done' ? '✓' : st === 'fail' ? '!' : i + 1) + '</span>' + esc(shortStep(t)) + '</li>';
  }).join('');
}
async function openJob(id) {
  clearInterval(logTimer);
  $('#logWrap').classList.remove('nosteps'); $('#logBody').textContent = '…'; $('#logSteps').innerHTML = ''; $('#logSub').textContent = ''; $('#logBar').style.width = '0'; logDlg.showModal();
  const t0 = Date.now();
  const tick = async () => {
    try {
      const j = await api('job', undefined, '&id=' + encodeURIComponent(id));
      $('#logTitle').textContent = j.title;
      const m = /^(\d+)\/(\d+)$/.exec(j.progress || '');
      $('#logSub').textContent = m ? 'الخطوة ' + m[1] + ' من ' + m[2] + ' · ' + shortStep(j.step) : '';
      const ls = $('#logStatus');
      ls.className = 'pill ' + ({ ok: 'ok', failed: 'bad', running: 'warn' }[j.status]);
      ls.innerHTML = '<span class="dot ' + ({ ok: 'on', failed: 'bad', running: 'busy' }[j.status]) + '"></span>' + ({ ok: 'تم', failed: 'فشل', running: 'جارٍ' }[j.status]);
      paintSteps(j);
      $('#logBar').style.width = jobPct(j) + '%'; $('#logBar').style.background = j.status === 'failed' ? 'var(--bad)' : j.status === 'ok' ? 'var(--ok)' : '';
      const pre = $('#logBody'); const atEnd = pre.scrollTop + pre.clientHeight >= pre.scrollHeight - 30;
      pre.textContent = j.log || '…'; if (atEnd) pre.scrollTop = pre.scrollHeight;
      const c = $('#cancelJob'); c.style.display = j.status === 'running' ? '' : 'none';
      c.onclick = async () => { if (!confirm('إيقاف هذه المهمة الآن؟')) return; try { await api('cancel', { id }); toast('أُلغيت'); } catch (e) { toast(e.message, true); } };
      if (j.status !== 'running') { clearInterval(logTimer); load(); }
    } catch (e) { clearInterval(logTimer); }
  };
  tick(); logTimer = setInterval(tick, 1500);
}
async function openLog(id) {
  clearInterval(logTimer); $('#cancelJob').style.display = 'none'; $('#logWrap').classList.add('nosteps'); $('#logBar').style.width = '0';
  const [p] = findLaravel(id);
  $('#logTitle').textContent = 'سجل الخادم' + (p ? ': ' + p.name : ''); $('#logSub').textContent = 'php artisan serve'; $('#logStatus').className = 'pill'; $('#logStatus').textContent = '';
  logDlg.showModal();
  const tick = async () => { try { const r = await api('log', undefined, '&id=' + id + '&kind=serve'); const pre = $('#logBody'); pre.textContent = r.log || '(فارغ)'; pre.scrollTop = pre.scrollHeight; } catch (e) {} };
  tick(); logTimer = setInterval(tick, 2000);
}
logDlg.addEventListener('close', () => clearInterval(logTimer));

// «ويب»: start on a free pool port (the oldest server stops if the limit is reached), then open it in a new tab.
async function web(id) {
  const [p, l] = findLaravel(id);
  const tab = window.open('', '_blank'); // opened now, inside the click, so the browser does not block it
  if (tab) tab.document.write('<meta charset="utf-8"><title>DevHub · ' + esc(p ? p.name : '') + '</title><style>body{margin:0;height:100vh;display:grid;place-items:center;background:#0A0C11;color:#ECEEF4;font:15px Segoe UI,Tahoma,sans-serif}.c{text-align:center}.s{width:42px;height:42px;margin:0 auto 18px;border-radius:50%;border:3px solid rgba(109,114,246,.25);border-top-color:#6D72F6;animation:r 0.9s linear infinite}@keyframes r{to{transform:rotate(360deg)}}b{display:block;font-size:20px;margin-bottom:4px}span{color:#8A93A8}</style><body dir="rtl"><div class="c"><div class="s"></div><b>' + esc(p ? p.name : '') + '</b><span>جارٍ تشغيل الخادم…</span></div></body>');
  try {
    const r = await api('action', { action: 'web', id });
    if (r.message) toast(r.message);
    if (r.job) { if (tab) tab.close(); openJob(r.job.id); load(); return; }
    load();
    for (let i = 0; i < 90; i++) {
      const q = await api('port', undefined, '&port=' + r.port).catch(() => ({}));
      if (q.listening) { if (tab) tab.location = r.open; else window.open(r.open, '_blank'); setTimeout(load, 300); return; }
      await sleep(1000);
    }
    if (tab) tab.document.body.textContent = 'لم يبدأ الخادم خلال 90 ثانية — افتح «المزيد ← السجل» في DevHub.';
  } catch (e) { if (tab) tab.close(); toast(e.message, true); }
}

// «تطبيق ويب»: build the Flutter app for the browser when needed, serve it, open it in a new tab.
async function webApp(id) {
  const p = S.projects.find((x) => x.flutter.some((f) => f.id === id));
  const tab = window.open('', '_blank');
  const say = (t) => { if (tab && !tab.closed) tab.document.body.innerHTML = '<div dir="rtl" style="height:90vh;display:grid;place-items:center;font:18px Segoe UI,Tahoma,sans-serif;text-align:center"><div><b>' + esc(p ? p.name : '') + '</b><br><br>' + esc(t) + '</div></div>'; };
  say('جارٍ التحضير…');
  try {
    let r = await api('action', { action: 'web_app', id });
    if (r.job) {
      toast(r.message); load();
      for (;;) {
        const j = await api('job', undefined, '&id=' + encodeURIComponent(r.job.id));
        if (j.status === 'failed') { if (tab) tab.close(); openJob(j.id); load(); return; }
        if (j.status === 'ok') break;
        say('يُبنى تطبيق الويب (أول مرة تأخذ دقائق): ' + shortStep(j.step) + ' ' + (j.progress || ''));
        await sleep(2500);
      }
      say('جارٍ التشغيل…');
      r = await api('action', { action: 'web_app', id });
      if (r.job) throw new Error('تغيّر الكود أثناء البناء — اضغط «تطبيق ويب» مرة أخرى.');
    }
    toast(r.message); load();
    for (let i = 0; i < 90; i++) {
      const [a, b] = await Promise.all([r.port, r.backend_port].map((x) => api('port', undefined, '&port=' + x).catch(() => ({}))));
      if (a.listening && b.listening) { if (tab && !tab.closed) tab.location = r.open; else window.open(r.open, '_blank'); setTimeout(load, 300); return; }
      await sleep(1000);
    }
    say('لم يبدأ الخادم خلال 90 ثانية — افتح السجل في DevHub.');
  } catch (e) { if (tab) tab.close(); toast(e.message, true); }
}

document.addEventListener('toggle', (e) => {
  const d = e.target; if (!d.dataset || !d.dataset.more) return;
  d.open ? openMore.add(d.dataset.more) : openMore.delete(d.dataset.more);
}, true);

document.addEventListener('click', (e) => {
  const pin = e.target.closest('[data-pin]');
  if (pin) return togglePin(pin.dataset.pin);
  const wa = e.target.closest('[data-webapp]');
  if (wa) return webApp(wa.dataset.webapp);
  const w = e.target.closest('[data-web],[data-android]');
  if (w && !w.disabled) {
    if (w.dataset.web) return web(w.dataset.web);
    w.disabled = true;
    return act('android', { id: w.dataset.android, avd: ($('#avd') && $('#avd').value) || '' });
  }
  const b = e.target.closest('[data-act],[data-job],[data-log]');
  if (!b || b.disabled) return;
  if (b.dataset.job) return openJob(b.dataset.job);
  if (b.dataset.log) return openLog(b.dataset.log);
  if (b.dataset.confirm && !confirm(b.dataset.confirm)) return;
  const extra = { id: b.dataset.id };
  if (b.dataset.on !== undefined) extra.on = b.dataset.on === '1';
  act(b.dataset.act, extra);
});
document.addEventListener('change', (e) => {
  if (e.target.dataset.link) act('link', { id: e.target.dataset.link, backend: e.target.value });
  if (e.target.dataset.port) act('port', { id: e.target.dataset.port, port: parseInt(e.target.value, 10) });
});
$('#q').addEventListener('input', (e) => { filter = e.target.value.trim().toLowerCase(); render(); if (TAB === 'sites') renderSites(); });
$('#rescan').onclick = () => { load(); loadSites(); };
document.addEventListener('keydown', (e) => { if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); $('#q').focus(); } });

function openSettings() {
  const c = S ? S.config : {}; const f = $('#setForm');
  f.roots.value = (c.roots || []).join('\n');
  for (const k of ['php', 'composer', 'flutter', 'android_sdk', 'base_port', 'max_running', 'database', 'api_path', 'dart_define', 'scan_depth']) f[k].value = c[k] ?? '';
  f.web_ports.value = (c.web_ports || []).join(', ');
  for (const k of ['host', 'port', 'username', 'password']) f['mysql.' + k].value = (c.mysql || {})[k] ?? '';
  setDlg.showModal();
}
$('#openSettings').onclick = openSettings;
$('#saveSettings').onclick = async () => {
  const f = $('#setForm');
  const data = { roots: f.roots.value.split(/\n+/).map((s) => s.trim()).filter(Boolean), mysql: {} };
  for (const k of ['php', 'composer', 'flutter', 'android_sdk', 'database', 'api_path', 'dart_define']) data[k] = f[k].value.trim();
  data.base_port = parseInt(f.base_port.value || '9001', 10); data.scan_depth = parseInt(f.scan_depth.value || '5', 10);
  data.web_ports = f.web_ports.value.split(/[\s,،]+/).map((x) => parseInt(x, 10)).filter((x) => x > 0);
  data.max_running = parseInt(f.max_running.value || '2', 10);
  for (const k of ['host', 'username', 'password']) data.mysql[k] = f['mysql.' + k].value;
  data.mysql.port = parseInt(f['mysql.port'].value || '3306', 10);
  try { await api('config', data); toast('حُفظت الإعدادات'); setDlg.close(); load(); } catch (e) { toast(e.message, true); }
};
$('#doctorBtn').onclick = async () => {
  $('#doctor').innerHTML = '<span class="muted">جارٍ الفحص…</span>';
  try {
    const d = await api('doctor');
    const row = (n, r) => '<div><span class="tag ' + (r.ok ? 'ok' : 'bad') + '">' + (r.ok ? '✔' : '✘') + '</span> <b>' + n + '</b> <span class="muted ltr" style="font-size:12px">' + esc(r.out) + '</span></div>';
    $('#doctor').innerHTML = row('PHP', d.php) + row('Composer', d.composer) + row('Flutter', d.flutter) + row('adb', d.adb) + row('emulator', d.emulator) + row('Android SDK', d.android_sdk) +
      d.roots.map((r) => row('مجلد', { ok: r.ok, out: r.path })).join('');
  } catch (e) { $('#doctor').textContent = e.message; }
};

// ================================================================ server sites
const revealed = {};
async function sitesApi(op, extra = {}) { return api('sites', { op, ...extra }); }
async function loadSites() { try { SITES = (await sitesApi('list')).sites || []; } catch (e) { toast(e.message, true); } $('#nSites').textContent = SITES.length; if (TAB === 'sites') renderSites(); }
function setTab(t) {
  TAB = t; store('tab', t);
  $('#tabLocal').setAttribute('aria-selected', t === 'local'); $('#tabSites').setAttribute('aria-selected', t === 'sites');
  $('#localView').hidden = t !== 'local'; $('#sitesView').hidden = t !== 'sites';
  if (t === 'sites') { renderSites(); checkSites(); }
}
function host(u) { try { return new URL(u).host; } catch (e) { return u; } }
function siteCard(x) {
  const proj = S && S.projects ? S.projects.find((p) => p.id === x.project) : null;
  const pw = revealed[x.id];
  return '<section class="card" style="--h:' + hue(x.id) + '">' +
    '<div class="top"><div class="avatar">' + esc(Array.from(x.name.trim())[0] || '?') + '</div><div class="ttl"><h2>' + esc(x.name) + (x.server ? '<em>' + esc(x.server) + '</em>' : '') + '</h2>' +
    '<a class="urlline" href="' + esc(x.url) + '" target="_blank" rel="noopener">' + esc(x.url.replace(/^https?:\/\//, '')) + '</a></div>' +
    '<div class="badges"><span class="pill" data-status="' + x.id + '">' + (siteStatus[x.id] || '<span class="dot"></span>لم يُفحص') + '</span></div></div>' +
    '<div class="acts2' + (x.admin_url ? '' : ' one') + '"><a class="act web" href="' + esc(x.url) + '" target="_blank" rel="noopener">' + ic('ext') + 'فتح الموقع</a>' +
    (x.admin_url ? '<a class="act admin" href="' + esc(x.admin_url) + '" target="_blank" rel="noopener">' + ic('shield') + 'لوحة التحكم</a>' : '') + '</div>' +
    (x.username || x.has_password ? '<div class="creds">' +
      '<div class="cred"><span class="k">المستخدم</span><span class="v' + (x.username ? '' : ' none') + '">' + (x.username ? esc(x.username) : 'غير محفوظ') + '</span>' +
        (x.username ? '<button class="ib" data-copy-user="' + x.id + '" title="نسخ اسم المستخدم" aria-label="نسخ اسم المستخدم">' + ic('copy') + '</button>' : '') + '</div>' +
      '<div class="cred"><span class="k">كلمة السر</span><span class="v' + (x.has_password ? '' : ' none') + '">' + (x.has_password ? (pw ? esc(pw) : '••••••••••') : 'غير محفوظة') + '</span>' +
        (x.has_password ? '<button class="ib" data-reveal="' + x.id + '" title="' + (pw ? 'إخفاء' : 'إظهار') + '" aria-label="' + (pw ? 'إخفاء كلمة السر' : 'إظهار كلمة السر') + '">' + ic(pw ? 'eyeoff' : 'eye') + '</button><button class="ib" data-copy-pass="' + x.id + '" title="نسخ كلمة السر" aria-label="نسخ كلمة السر">' + ic('copy') + '</button>' : '') + '</div></div>' : '') +
    (x.notes ? '<p class="snotes">' + esc(x.notes) + '</p>' : '') +
    '<div class="sfoot">' + (proj ? '<span class="pill">' + ic('layers') + esc(proj.name) + '</span>' : '<span>' + esc(host(x.url)) + '</span>') + '<span class="sp"></span>' +
    '<button class="ib" data-edit-site="' + x.id + '" title="تعديل" aria-label="تعديل ' + esc(x.name) + '">' + ic('edit') + '</button>' +
    '<button class="ib" data-del-site="' + x.id + '" title="حذف" aria-label="حذف ' + esc(x.name) + '">' + ic('trash') + '</button></div></section>';
}
function renderSites() {
  const q = filter;
  const list = SITES.filter((x) => !q || (x.name + ' ' + x.url + ' ' + (x.server || '') + ' ' + (x.username || '')).toLowerCase().includes(q));
  $('#sitesGrid').innerHTML = list.length ? list.map(siteCard).join('')
    : '<div class="empty">' + (SITES.length ? 'لا نتائج للبحث.' : 'لا توجد مواقع بعد. اضغط «إضافة موقع» واحفظ رابط موقعك وبيانات الدخول.') + '</div>';
}
const siteStatus = {};
async function checkSites() {
  await Promise.all(SITES.map(async (x) => {
    const el = () => document.querySelector('[data-status="' + x.id + '"]');
    const set = (cls, html) => { siteStatus[x.id] = html; const e = el(); if (e) { e.className = 'pill ' + cls; e.innerHTML = html; } };
    set('', '<span class="dot busy"></span>يفحص…');
    const ctl = new AbortController(); const timer = setTimeout(() => ctl.abort(), 8000); const t0 = performance.now();
    try {
      await fetch(x.url, { mode: 'no-cors', cache: 'no-store', signal: ctl.signal });
      const ms = Math.round(performance.now() - t0);
      set('ok', '<span class="dot on"></span>يستجيب · <span class="ltr">' + ms + 'ms</span>');
    } catch (e) {
      set('bad', '<span class="dot bad"></span>' + (ctl.signal.aborted ? 'لا يستجيب (8 ث)' : 'لا يستجيب'));
    } finally { clearTimeout(timer); }
  }));
}
function openSiteForm(x) {
  const f = $('#siteForm'); f.reset();
  $('#sf-project').innerHTML = '<option value="">— بدون —</option>' + (S && S.projects ? S.projects.map((p) => '<option value="' + p.id + '">' + esc(p.name) + (p.dup ? ' (' + esc(p.path.split(/[\\/]/).pop()) + ')' : '') + '</option>').join('') : '');
  f.id.value = x ? x.id : ''; $('#siteDlgTitle').textContent = x ? 'تعديل: ' + x.name : 'إضافة موقع';
  for (const k of ['name', 'url', 'admin_url', 'username', 'server', 'notes', 'project']) f[k].value = x ? (x[k] || '') : '';
  f.password.type = 'password'; $('#sfEye').innerHTML = ic('eye');
  f.password.placeholder = x && x.has_password ? 'محفوظة — اتركها فارغة للإبقاء عليها' : '';
  $('#sfClearWrap').style.display = x && x.has_password ? '' : 'none';
  siteDlg.showModal(); f.name.focus();
}
$('#sfEye').onclick = () => { const i = $('#siteForm').password; i.type = i.type === 'password' ? 'text' : 'password'; $('#sfEye').innerHTML = ic(i.type === 'password' ? 'eye' : 'eyeoff'); };
$('#saveSite').onclick = async () => {
  const f = $('#siteForm'); const site = { clear_password: f.clear_password.checked };
  for (const k of ['id', 'name', 'url', 'admin_url', 'username', 'password', 'server', 'project', 'notes']) site[k] = f[k].value;
  try { await sitesApi('save', { site }); siteDlg.close(); toast('حُفظ الموقع'); delete revealed[site.id]; await loadSites(); checkSites(); } catch (e) { toast(e.message, true); }
};
$('#addSite').onclick = () => openSiteForm(null);
$('#checkSites').onclick = checkSites;
document.querySelectorAll('[data-tab]').forEach((b) => { b.onclick = () => setTab(b.dataset.tab); });
async function copyText(t, what) { try { await navigator.clipboard.writeText(t); toast('نُسخ ' + what); } catch (e) { toast('تعذّر النسخ', true); } }
document.addEventListener('click', async (e) => {
  const b = e.target.closest('[data-reveal],[data-copy-pass],[data-copy-user],[data-edit-site],[data-del-site]');
  if (!b) return;
  const id = b.dataset.reveal || b.dataset.copyPass || b.dataset.copyUser || b.dataset.editSite || b.dataset.delSite;
  const x = SITES.find((s) => s.id === id); if (!x) return;
  try {
    if (b.dataset.reveal) {
      if (revealed[id]) delete revealed[id];
      else { revealed[id] = (await sitesApi('secret', { id })).password; setTimeout(() => { delete revealed[id]; if (TAB === 'sites') renderSites(); }, 20000); }
      renderSites();
    } else if (b.dataset.copyPass) copyText(revealed[id] || (await sitesApi('secret', { id })).password, 'كلمة السر');
    else if (b.dataset.copyUser) copyText(x.username, 'اسم المستخدم');
    else if (b.dataset.editSite) openSiteForm(x);
    else if (b.dataset.delSite && confirm('حذف «' + x.name + '» وبيانات دخوله من DevHub؟ (لا يمسّ الموقع نفسه)')) { await sitesApi('delete', { id }); toast('حُذف'); loadSites(); }
  } catch (err) { toast(err.message, true); }
});


load();
loadSites();
setTab(TAB);
polling = setInterval(() => {
  const a = document.activeElement;
  if (document.hidden || setDlg.open || siteDlg.open || (a && (a.classList.contains('port') || a.tagName === 'SELECT' || a.id === 'q'))) return;
  load();
}, 4000);
</script>
</body>
</html>
