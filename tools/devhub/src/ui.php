<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DevHub — لوحة المطوّر</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23111827'/><path d='M9 11l-4 5 4 5M23 11l4 5-4 5M18 8l-4 16' stroke='%2334D399' stroke-width='2.6' fill='none' stroke-linecap='round'/></svg>">
<style>
:root{--bg:#F4F5F7;--card:#fff;--ink:#111827;--muted:#6B7280;--line:#E5E7EB;--accent:#0F766E;--accent-ink:#fff;--ok:#15803D;--bad:#B91C1C;--warn:#B45309;--chip:#F3F4F6;--shadow:0 1px 2px rgba(0,0,0,.05)}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]){--bg:#0B0F14;--card:#121821;--ink:#E5E7EB;--muted:#9CA3AF;--line:#1F2937;--accent:#34D399;--accent-ink:#06281F;--chip:#1A2230;--shadow:none}}
:root[data-theme=dark]{--bg:#0B0F14;--card:#121821;--ink:#E5E7EB;--muted:#9CA3AF;--line:#1F2937;--accent:#34D399;--accent-ink:#06281F;--chip:#1A2230;--shadow:none}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.6 "Segoe UI",Tahoma,"Noto Sans Arabic",system-ui,sans-serif}
header{position:sticky;top:0;z-index:5;background:var(--card);border-bottom:1px solid var(--line);padding:10px 16px;display:flex;flex-wrap:wrap;gap:8px;align-items:center}
header h1{font-size:17px;margin:0 0 0 12px;font-weight:800;display:flex;gap:8px;align-items:center}
header h1 small{font-weight:500;color:var(--muted);font-size:12px}
.sp{flex:1}
button,select,input{font:inherit;color:inherit}
a.btn{color:inherit;text-decoration:none}
.btn{border:1px solid var(--line);background:var(--card);border-radius:8px;padding:5px 11px;cursor:pointer;white-space:nowrap}
.btn:hover{border-color:var(--accent)}
.btn.primary{background:var(--accent);border-color:var(--accent);color:var(--accent-ink);font-weight:700}
.btn.danger{color:var(--bad)}
.btn:disabled{opacity:.45;cursor:not-allowed}
.btn.sm{padding:2px 8px;font-size:12.5px}
main{padding:14px 16px 120px;max-width:1500px;margin:0 auto}
.bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;background:var(--card);border:1px solid var(--line);border-radius:12px;padding:10px 12px;margin-bottom:12px;box-shadow:var(--shadow)}
.chip{display:inline-flex;gap:6px;align-items:center;background:var(--chip);border-radius:99px;padding:2px 10px;font-size:12.5px}
.dot{width:9px;height:9px;border-radius:50%;background:#9CA3AF;display:inline-block}
.dot.on{background:var(--ok)}.dot.busy{background:var(--warn);animation:pulse 1s infinite}.dot.off{background:#9CA3AF}
@keyframes pulse{50%{opacity:.35}}
.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(370px,1fr))}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:12px 14px;box-shadow:var(--shadow)}
.card h2{font-size:16px;margin:0;font-weight:800}
.path{color:var(--muted);font-size:11.5px;direction:ltr;text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.part{border-top:1px dashed var(--line);margin-top:10px;padding-top:8px}
.part .head{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px}
.part .head b{font-size:13px}
.acts{display:flex;flex-wrap:wrap;gap:6px}
.ltr{direction:ltr;unicode-bidi:isolate}
.muted{color:var(--muted)}
.port{width:72px;padding:1px 6px;border:1px solid var(--line);border-radius:6px;background:transparent;direction:ltr}
select.sm{padding:2px 6px;border:1px solid var(--line);border-radius:6px;background:var(--card);max-width:200px}
.tag{font-size:11.5px;border-radius:6px;padding:0 6px;background:var(--chip)}
.tag.ok{color:var(--ok)}.tag.bad{color:var(--bad)}.tag.warn{color:var(--warn)}
#jobs{position:fixed;bottom:0;left:0;right:0;background:var(--card);border-top:1px solid var(--line);max-height:34vh;overflow:auto;z-index:6}
#jobs .row{display:flex;gap:10px;align-items:center;padding:6px 16px;border-bottom:1px solid var(--line);cursor:pointer;font-size:13px}
#jobs .row:hover{background:var(--chip)}
dialog{border:1px solid var(--line);border-radius:14px;background:var(--card);color:var(--ink);width:min(860px,96vw);padding:0}
dialog::backdrop{background:rgba(0,0,0,.45)}
dialog .dh{display:flex;align-items:center;gap:8px;padding:10px 14px;border-bottom:1px solid var(--line)}
dialog .db{padding:12px 14px;max-height:72vh;overflow:auto}
pre.log{direction:ltr;text-align:left;background:#0B0F14;color:#D1D5DB;border-radius:10px;padding:10px;font:12px/1.5 Consolas,Menlo,monospace;white-space:pre-wrap;word-break:break-all;margin:0;min-height:200px}
.form{display:grid;grid-template-columns:200px 1fr;gap:8px 12px;align-items:center}
.form input,.form textarea,.form select{width:100%;padding:6px 8px;border:1px solid var(--line);border-radius:8px;background:transparent}
.form textarea{min-height:70px;direction:ltr}
.form input.ltr-in{direction:ltr;text-align:left}
.form .full{grid-column:1/-1}
.hint{font-size:12px;color:var(--muted)}
#toast{position:fixed;top:66px;left:16px;z-index:9;display:flex;flex-direction:column;gap:6px}
#toast div{background:var(--ink);color:var(--bg);padding:8px 12px;border-radius:10px;max-width:420px;box-shadow:0 4px 14px rgba(0,0,0,.2)}
#toast div.err{background:var(--bad);color:#fff}
.empty{text-align:center;padding:40px;color:var(--muted)}
@media (max-width:600px){.grid{grid-template-columns:1fr}.form{grid-template-columns:1fr}}
</style>
</head>
<body>
<header>
  <h1>⌘ DevHub <small>لوحة المطوّر المحلية</small></h1>
  <button class="btn primary" data-act="start_all">▶ تشغيل كل الخوادم</button>
  <button class="btn" data-act="stop_all">■ إيقاف الكل</button>
  <button class="btn primary" data-act="build_all">📱 بناء وتثبيت كل التطبيقات</button>
  <button class="btn" data-act="reverse" title="adb reverse: الجهاز يصل إلى localhost:PORT">🔗 ربط المنافذ بالجهاز</button>
  <span class="sp"></span>
  <input id="q" placeholder="بحث…" style="padding:4px 10px;border:1px solid var(--line);border-radius:8px;background:transparent;width:160px">
  <button class="btn" id="rescan">↻ إعادة الفحص</button>
  <button class="btn" id="openSettings">⚙ الإعدادات</button>
</header>
<main>
  <div class="bar" id="devicebar"></div>
  <div class="grid" id="grid"><div class="empty">جارٍ التحميل…</div></div>
</main>
<div id="jobs"></div>
<div id="toast"></div>

<dialog id="logDlg"><div class="dh"><b id="logTitle">السجل</b><span class="chip" id="logStatus"></span><span class="sp"></span><button class="btn sm danger" id="cancelJob" style="display:none">إلغاء المهمة</button><button class="btn sm" onclick="logDlg.close()">إغلاق</button></div><div class="db"><pre class="log" id="logBody"></pre></div></dialog>

<dialog id="setDlg">
  <div class="dh"><b>الإعدادات</b><span class="sp"></span><button class="btn sm" onclick="setDlg.close()">إغلاق</button></div>
  <div class="db">
    <form id="setForm" class="form" onsubmit="return false">
      <label>مجلدات المشاريع</label><div><textarea name="roots" placeholder="C:\Projects"></textarea><div class="hint">سطر لكل مجلد. اللوحة تكتشف كل مشروع Laravel (artisan) وكل تطبيق Flutter (pubspec + android) بداخلها.</div></div>
      <label>PHP</label><input name="php" class="ltr-in" placeholder="php أو C:\laragon\bin\php\php-8.3\php.exe">
      <label>Composer</label><input name="composer" class="ltr-in" placeholder="composer">
      <label>Flutter</label><input name="flutter" class="ltr-in" placeholder="flutter أو C:\src\flutter\bin\flutter.bat">
      <label>Android SDK</label><div><input name="android_sdk" class="ltr-in" placeholder="فارغ = تلقائي (%LOCALAPPDATA%\Android\Sdk)"><div class="hint">منه يُستخدم adb و emulator.</div></div>
      <label>أول منفذ</label><input name="base_port" type="number" min="1024" max="65000">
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
let S = null, polling = null, logTimer = null, filter = '';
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
  // device bar
  const online = S.devices.filter((d) => d.state === 'device');
  $('#devicebar').innerHTML =
    '<b>الجهاز:</b> ' + (online.length
      ? online.map((d) => '<span class="chip"><span class="dot on"></span><span class="ltr">' + esc(d.serial) + '</span></span>').join(' ')
      : '<span class="chip"><span class="dot ' + (S.emulator_starting ? 'busy' : 'off') + '"></span>' + (S.emulator_starting ? 'المحاكي يقلع…' : 'لا يوجد جهاز متصل') + '</span>') +
    ' <span class="sp"></span> <select class="sm" id="avd">' + (S.avds.length ? S.avds.map((a) => '<option>' + esc(a) + '</option>').join('') : '<option value="">لا توجد محاكيات (أنشئ واحداً من Android Studio)</option>') + '</select>' +
    ' <button class="btn sm" id="startEmu"' + (S.avds.length ? '' : ' disabled') + '>تشغيل المحاكي</button>' +
    ' <span class="chip muted">' + S.projects.length + ' مشروعاً · ' + S.os + '</span>';
  $('#startEmu') && ($('#startEmu').onclick = () => act('emulator', { avd: $('#avd').value }));

  const items = S.projects.filter((p) => !filter || (p.name + ' ' + p.path).toLowerCase().includes(filter));
  $('#grid').innerHTML = items.length ? items.map(card).join('') : '<div class="empty">لم يُعثر على مشاريع. تأكد من مجلد المشاريع في الإعدادات.</div>';
  renderJobs();
}

function card(p) {
  let h = '<section class="card"><h2>' + esc(p.name) + '</h2><div class="path" title="' + esc(p.path) + '">' + esc(p.path) + '</div>';
  for (const l of p.laravel) {
    const busy = !!l.job;
    const state = busy ? 'busy' : (l.running ? 'on' : 'off');
    h += '<div class="part"><div class="head"><span class="dot ' + state + '"></span><b>Laravel</b>' +
      '<span class="chip">المنفذ <input class="port" value="' + l.port + '" data-port="' + l.id + '"></span>' +
      (l.running ? '<a class="tag ok ltr" href="' + l.url + '" target="_blank">' + l.url + '</a>' : '<span class="tag">متوقف</span>') +
      (!l.has_vendor ? '<span class="tag warn">بلا vendor</span>' : '') + (!l.has_env ? '<span class="tag warn">بلا .env</span>' : '') +
      (l.filament ? '<span class="tag">Filament</span>' : '') + '</div><div class="acts">' +
      (l.running ? '<button class="btn sm danger" data-act="stop" data-id="' + l.id + '">■ إيقاف</button>'
                 : '<button class="btn sm primary" data-act="start" data-id="' + l.id + '"' + (busy || !l.has_vendor || !l.has_env ? ' disabled' : '') + '>▶ تشغيل</button>') +
      '<a class="btn sm" href="' + l.url + esc(l.admin_path) + '" target="_blank"' + (l.running ? '' : ' style="pointer-events:none;opacity:.45"') + '>🖥 فتح اللوحة</a>' +
      '<button class="btn sm" data-act="setup" data-id="' + l.id + '"' + (busy ? ' disabled' : '') + ' title="composer install، .env، مفتاح، ترحيل، بيانات تجريبية">🛠 تجهيز</button>' +
      '<button class="btn sm" data-act="fresh" data-id="' + l.id + '" data-confirm="سيُحذف كل شيء في قاعدة هذا المشروع وتُعاد البيانات التجريبية. متابعة؟"' + (busy || !l.has_env ? ' disabled' : '') + '>♻ بيانات تجريبية</button>' +
      '<button class="btn sm" data-act="schedule" data-id="' + l.id + '" data-on="' + (l.scheduler ? 0 : 1) + '" title="php artisan schedule:work">' + (l.scheduler ? '⏱ المجدول ✔' : '⏱ المجدول') + '</button>' +
      '<button class="btn sm" data-act="queue" data-id="' + l.id + '" data-on="' + (l.queue ? 0 : 1) + '" title="php artisan queue:work">' + (l.queue ? '📨 الطابور ✔' : '📨 الطابور') + '</button>' +
      '<button class="btn sm" data-log="' + l.id + '">📄 السجل</button>' +
      (busy ? '<button class="btn sm" data-job="' + l.job.id + '">⏳ ' + esc(l.job.step || 'جارٍ…') + '</button>' : '') +
      '</div></div>';
  }
  for (const f of p.flutter) {
    const busy = !!f.job;
    h += '<div class="part"><div class="head"><span class="dot ' + (busy ? 'busy' : (f.installed ? 'on' : 'off')) + '"></span><b>📱 ' + esc(f.label || f.package) + '</b>' +
      '<span class="tag ltr">' + esc(f.application_id || '?') + '</span>' +
      (f.installed ? '<span class="tag ok">مثبت</span>' : '<span class="tag">غير مثبت</span>') + '</div>' +
      '<div class="acts" style="margin-bottom:6px"><span class="muted" style="font-size:12px">الخادم:</span><select class="sm" data-link="' + f.id + '"><option value="">— اختر —</option>' +
      S.backends.map((b) => '<option value="' + b.id + '"' + (b.id === f.backend_id ? ' selected' : '') + '>' + esc(b.name) + '</option>').join('') + '</select>' +
      (f.api_base ? '<span class="tag ltr">' + esc(f.api_base) + '</span>' : '<span class="tag bad">بلا خادم</span>') + '</div><div class="acts">' +
      '<button class="btn sm primary" data-act="build" data-id="' + f.id + '"' + (busy || !f.api_base ? ' disabled' : '') + '>⬇ بناء وتثبيت</button>' +
      '<button class="btn sm" data-act="launch" data-id="' + f.id + '"' + (f.installed ? '' : ' disabled') + '>▶ فتح على الجهاز</button>' +
      '<button class="btn sm" data-act="run_live" data-id="' + f.id + '"' + (f.api_base ? '' : ' disabled') + ' title="flutter run مع Hot Reload في نافذة">⚡ flutter run</button>' +
      (busy ? '<button class="btn sm" data-job="' + f.job.id + '">⏳ ' + esc(f.job.progress || '') + ' ' + esc(f.job.step || '') + '</button>' : '') +
      '</div></div>';
  }
  return h + '</section>';
}

function renderJobs() {
  const jobs = (S && S.jobs) || [];
  $('#jobs').innerHTML = jobs.slice(0, 6).map((j) =>
    '<div class="row" data-job="' + j.id + '"><span class="dot ' + (j.status === 'running' ? 'busy' : (j.status === 'ok' ? 'on' : '')) + '" style="' + (j.status === 'failed' ? 'background:var(--bad)' : '') + '"></span>' +
    '<b>' + esc(j.title) + '</b><span class="muted">' + esc(j.progress || '') + ' ' + esc(j.step || '') + '</span><span class="sp"></span>' +
    '<span class="tag ' + (j.status === 'ok' ? 'ok' : j.status === 'failed' ? 'bad' : 'warn') + '">' + ({ ok: 'تم', failed: 'فشل', running: 'جارٍ' }[j.status]) + '</span></div>').join('');
}

async function openJob(id) {
  clearInterval(logTimer);
  $('#logBody').textContent = '…'; logDlg.showModal();
  const tick = async () => {
    try {
      const j = await api('job', undefined, '&id=' + encodeURIComponent(id));
      $('#logTitle').textContent = j.title;
      $('#logStatus').textContent = ({ ok: '✔ تم', failed: '✘ فشل', running: '⏳ ' + (j.progress || '') + ' ' + (j.step || '') }[j.status]);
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
  clearInterval(logTimer); $('#cancelJob').style.display = 'none'; logDlg.showModal(); $('#logTitle').textContent = 'سجل الخادم'; $('#logStatus').textContent = '';
  const tick = async () => { try { const r = await api('log', undefined, '&id=' + id + '&kind=serve'); $('#logBody').textContent = r.log || '(فارغ)'; } catch (e) {} };
  tick(); logTimer = setInterval(tick, 2000);
}
logDlg.addEventListener('close', () => clearInterval(logTimer));

document.addEventListener('click', (e) => {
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
$('#q').addEventListener('input', (e) => { filter = e.target.value.trim().toLowerCase(); render(); });
$('#rescan').onclick = load;

function openSettings() {
  const c = S ? S.config : {}; const f = $('#setForm');
  f.roots.value = (c.roots || []).join('\n');
  for (const k of ['php', 'composer', 'flutter', 'android_sdk', 'base_port', 'database', 'api_path', 'dart_define', 'scan_depth']) f[k].value = c[k] ?? '';
  for (const k of ['host', 'port', 'username', 'password']) f['mysql.' + k].value = (c.mysql || {})[k] ?? '';
  setDlg.showModal();
}
$('#openSettings').onclick = openSettings;
$('#saveSettings').onclick = async () => {
  const f = $('#setForm');
  const data = { roots: f.roots.value.split(/\n+/).map((s) => s.trim()).filter(Boolean), mysql: {} };
  for (const k of ['php', 'composer', 'flutter', 'android_sdk', 'database', 'api_path', 'dart_define']) data[k] = f[k].value.trim();
  data.base_port = parseInt(f.base_port.value || '8001', 10); data.scan_depth = parseInt(f.scan_depth.value || '5', 10);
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

load();
polling = setInterval(() => {
  const a = document.activeElement;
  if (document.hidden || setDlg.open || (a && (a.classList.contains('port') || a.tagName === 'SELECT' || a.id === 'q'))) return;
  load();
}, 5000);
</script>
</body>
</html>
