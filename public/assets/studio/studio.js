/* DeVisIT Studio. One small script, no framework: hash routes, JSON API, background jobs. */
(() => {
'use strict';
const DEMO = !!window.STUDIO_DEMO;
const TOUR = DEMO && /[?&]tour=1/.test(location.search);
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const fmt = (n) => Number(n || 0).toLocaleString('en-US');
const ago = (iso) => {
  if (!iso) return '';
  const t = new Date(iso.replace(' ', 'T') + 'Z').getTime();
  const m = Math.round((Date.now() - t) / 60000);
  if (m < 1) return 'just now';
  if (m < 60) return m + ' min ago';
  const h = Math.round(m / 60);
  if (h < 24) return h + ' h ago';
  const d = Math.round(h / 24);
  return d === 1 ? 'yesterday' : d + ' days ago';
};

const I = {
  home: '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>',
  pen: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
  radar: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><path d="M12 12 19 5"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/>',
  brain: '<path d="M9 4a3 3 0 0 0-3 3v.2A3 3 0 0 0 4 10a3 3 0 0 0 1 2.2A3 3 0 0 0 6 17a3 3 0 0 0 3 3h0V4z"/><path d="M15 4a3 3 0 0 1 3 3v.2A3 3 0 0 1 20 10a3 3 0 0 1-1 2.2A3 3 0 0 1 18 17a3 3 0 0 1-3 3h0V4z"/>',
  chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
  mic: '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
  stop: '<rect x="7" y="7" width="10" height="10" rx="2" fill="currentColor"/>',
  check: '<path d="m5 12 5 5 9-10"/>',
  x: '<path d="M6 6l12 12M18 6 6 18"/>',
  redo: '<path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/>',
  edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4z"/>',
  copy: '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
  ext: '<path d="M14 4h6v6M20 4l-9 9"/><path d="M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/>',
  back: '<path d="M15 5 8 12l7 7"/>',
  spark: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
  send: '<path d="M4 12 20 4l-6 16-2.5-6.5z"/>',
  undo: '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
  link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
  bell: '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>',
};
const icon = (n, cls = '') => `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${I[n] || ''}</svg>`;
const MARK = '<svg viewBox="0 0 128 128" aria-hidden="true"><rect width="128" height="128" rx="30" fill="#10203a"/><path d="M38 88 78 40h17L55 88z" fill="#d2ab6a"/><path d="M90 88 50 40h17l40 48z" fill="#b48a49"/></svg>';

const S = { home: null, jobs: {}, helper: [], installEvt: null, ui: null, preview: null };
const app = document.getElementById('app');

/* ---------------- API ---------------- */
async function api(path, opts = {}) {
  if (DEMO) return Demo.api(path, opts);
  const init = { method: opts.method || (opts.body !== undefined || opts.form ? 'POST' : 'GET'), headers: { 'X-Studio': '1' }, credentials: 'same-origin' };
  if (opts.form) init.body = opts.form;
  else if (opts.body !== undefined) { init.headers['Content-Type'] = 'application/json'; init.body = JSON.stringify(opts.body); }
  let res;
  try { res = await fetch('/studio/api/' + path, init); } catch (e) { throw new Error('No connection. Please check your internet and try again.'); }
  let data = {};
  try { data = await res.json(); } catch (e) { /* empty */ }
  if (res.status === 401) { renderGate(); throw new Error('signed_out'); }
  if (!res.ok) throw new Error(data.error || 'Something went wrong (' + res.status + ').');
  return data;
}

/* Start a job and wait for it, showing the progress card. Survives leaving the screen. */
async function job(path, body, opts = {}) {
  const r = await api(path, { body: body || {} });
  return waitJob(r.job, opts);
}
function waitJob(j, opts = {}) {
  return new Promise((resolve, reject) => {
    S.jobs[j.id] = { j, resolve, reject };
    showJob(j);
    const tick = async () => {
      let cur;
      try { cur = (await api('job/' + j.id)).job; } catch (e) { if (e.message === 'signed_out') return; setTimeout(tick, 4000); return; }
      if (!cur) { delete S.jobs[j.id]; hideJob(); reject(new Error('The task was not found.')); return; }
      if (cur.status === 'running') { setTimeout(tick, DEMO ? 700 : 2500); return; }
      delete S.jobs[j.id];
      hideJob();
      if (cur.status === 'done') resolve(cur.result); else reject(new Error(cur.error || 'That did not work. Please try again.'));
    };
    setTimeout(tick, DEMO ? 500 : 1500);
  });
}
let jobTimer = null;
function showJob(j) {
  let el = $('#job');
  if (!el) { el = document.createElement('div'); el.id = 'job'; el.className = 'job'; el.setAttribute('role', 'status'); document.body.appendChild(el); }
  const start = Date.now();
  el.innerHTML = `<div class="spin"></div><strong>${esc(j.label)}…</strong><span id="jobt">You can leave this screen, it keeps working.</span><div class="bar"><i></i></div>`;
  clearInterval(jobTimer);
  jobTimer = setInterval(() => { const s = Math.round((Date.now() - start) / 1000); const t = $('#jobt'); if (t && s > 4) t.textContent = s + ' s · you can leave this screen, it keeps working.'; }, 1000);
}
function hideJob() { if (Object.keys(S.jobs).length) return; clearInterval(jobTimer); $('#job')?.remove(); }

function toast(msg, bad = false) {
  let t = $('#toast');
  if (!t) { t = document.createElement('div'); t.id = 'toast'; t.className = 'toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
  t.textContent = msg; t.classList.toggle('bad', bad); t.classList.add('on');
  clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove('on'), bad ? 5200 : 2600);
}
const fail = (e) => { if (e && e.message !== 'signed_out') toast(e.message || String(e), true); };

/* ---------------- sheet ---------------- */
function sheet(html, onOpen) {
  closeSheet();
  const scrim = document.createElement('div'); scrim.className = 'scrim'; scrim.id = 'scrim';
  const el = document.createElement('div'); el.className = 'sheet'; el.id = 'sheet'; el.setAttribute('role', 'dialog');
  el.innerHTML = '<div class="grab"></div>' + html;
  document.body.append(scrim, el);
  requestAnimationFrame(() => { scrim.classList.add('on'); el.classList.add('on'); });
  scrim.onclick = closeSheet;
  onOpen && onOpen(el);
  return el;
}
function closeSheet() {
  const s = $('#sheet'), c = $('#scrim');
  if (!s) return;
  s.classList.remove('on'); c?.classList.remove('on');
  setTimeout(() => { s.remove(); c?.remove(); }, 250);
}

/* ---------------- voice ---------------- */
/* A text box with a microphone: record, transcribe, insert. */
function compose(id, placeholder, value = '') {
  return `<div class="compose"><textarea class="textarea" id="${id}" placeholder="${esc(placeholder)}">${esc(value)}</textarea><button type="button" class="mic" data-mic="${id}" aria-label="Speak instead of typing">${icon('mic')}</button></div>`;
}
let rec = null;
async function toggleMic(btn) {
  const target = document.getElementById(btn.dataset.mic);
  if (rec) { rec.stop(); return; }
  if (DEMO) { btn.classList.add('rec'); await sleep(1600); btn.classList.remove('rec'); target.value = (target.value ? target.value + ' ' : '') + Demo.spoken(); target.dispatchEvent(new Event('input')); return; }
  if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) { toast('Voice recording is not supported in this browser.', true); return; }
  let stream;
  try { stream = await navigator.mediaDevices.getUserMedia({ audio: true }); } catch (e) { toast('Please allow the microphone for this site.', true); return; }
  const type = ['audio/webm;codecs=opus', 'audio/mp4', 'audio/webm', 'audio/ogg'].find((t) => MediaRecorder.isTypeSupported?.(t)) || '';
  const chunks = [];
  rec = new MediaRecorder(stream, type ? { mimeType: type } : undefined);
  rec.ondataavailable = (e) => e.data.size && chunks.push(e.data);
  rec.onstop = async () => {
    stream.getTracks().forEach((t) => t.stop());
    btn.classList.remove('rec'); btn.innerHTML = icon('mic');
    const blob = new Blob(chunks, { type: rec.mimeType || type || 'audio/webm' });
    rec = null;
    if (blob.size < 1200) { toast('That was too short.', true); return; }
    const fd = new FormData(); fd.append('audio', blob, 'voice');
    btn.disabled = true; toast('Listening…');
    try {
      const r = await api('transcribe', { form: fd });
      target.value = (target.value ? target.value.trimEnd() + ' ' : '') + r.text;
      target.dispatchEvent(new Event('input')); target.focus();
    } catch (e) { fail(e); } finally { btn.disabled = false; }
  };
  rec.start(); btn.classList.add('rec'); btn.innerHTML = icon('stop');
}
document.addEventListener('click', (e) => { const b = e.target.closest('[data-mic]'); if (b) { e.preventDefault(); toggleMic(b); } });

/* ---------------- look (per-author UI) ---------------- */
function applyUi(ui, preview = false) {
  S.ui = ui || S.ui || { css: '', layout: {} };
  const u = S.ui, l = u.layout || {};
  let st = $('#user-css');
  if (!st) { st = document.createElement('style'); st.id = 'user-css'; document.head.appendChild(st); }
  st.textContent = u.css || '';
  document.documentElement.dataset.size = l.textSize || 'm';
  document.documentElement.classList.toggle('dark', !!l.dark);
  document.documentElement.classList.toggle('previewing', preview);
}

/* ---------------- frame ---------------- */
const TABS = [['home', '#/', 'Home', 'home'], ['write', '#/write', 'Write', 'pen'], ['radar', '#/radar', 'Radar', 'radar'], ['memory', '#/memory', 'Memory', 'brain'], ['stats', '#/stats', 'Stats', 'chart']];
function frame() {
  if ($('#main')) return;
  const h = S.home;
  app.innerHTML = `${DEMO ? '<div class="demo-banner">Demo with sample data. Nothing here is saved or published.</div>' : ''}
  <div class="app">
    <header class="top">
      <a class="brand" href="#/">${MARK}<span>DeVisIT<small>Studio</small></span></a>
      <div class="grow"></div>
      <button class="iconbtn" id="helpbtn" aria-label="Ask the Studio">${icon('spark')}</button>
      <button class="avatar" id="avatar" aria-label="Settings" style="background-image:url('${esc(h?.author?.photo || '')}')"></button>
    </header>
    <nav class="tabs" aria-label="Main">${TABS.map(([k, href, label, ic]) => `<a href="${href}" data-tab="${k}">${icon(ic)}<span>${label}</span>${k === 'radar' && h?.radar ? '<i class="dot"></i>' : ''}</a>`).join('')}</nav>
    <main class="main" id="main" tabindex="-1"></main>
  </div>`;
  $('#avatar').onclick = () => go('#/settings');
  $('#helpbtn').onclick = openHelper;
}
function setTab(k) { $$('.tabs a').forEach((a) => a.classList.toggle('on', a.dataset.tab === k)); }
function go(h) { if (location.hash === h) route(); else location.hash = h; }
function view(html, tab) {
  frame(); setTab(tab);
  const m = $('#main'); m.innerHTML = html;
  window.scrollTo(0, 0);
  return m;
}

/* ---------------- screens ---------------- */
async function loadHome() { S.home = await api('home'); applyUi(S.home.ui); return S.home; }

async function home() {
  const h = await loadHome();
  frame();
  $$('.tabs a[data-tab="radar"] .dot').forEach((d) => d.remove());
  if (h.radar) $('.tabs a[data-tab="radar"]').insertAdjacentHTML('beforeend', '<i class="dot"></i>');
  $('#avatar').style.backgroundImage = `url('${h.author.photo}')`;
  const greet = new Date().getHours() < 12 ? 'Good morning' : new Date().getHours() < 18 ? 'Good afternoon' : 'Good evening';
  const parts = {
    hero: `<div class="card hero"><p class="eyebrow" style="color:#d2ab6a">DeVisIT Studio</p><h1 class="h1">${greet}, ${esc(h.author.first)}.</h1>
      <p class="lead" style="color:rgba(255,255,255,.78)">${h.drafts.length ? `${h.drafts.length} draft${h.drafts.length > 1 ? 's are' : ' is'} waiting for you.` : h.radar ? 'A new radar question is waiting.' : 'What would you like to write about?'}</p>
      <div class="stats3"><div><strong>${h.live}</strong><span>articles live</span></div><div><strong>${h.drafts.length}</strong><span>open drafts</span></div><div><strong>${h.memory.concepts}</strong><span>things I know</span></div></div>
      <div class="row" style="margin-top:16px"><button class="btn gold" data-act="suggest">${icon('spark')} New topic ideas</button></div></div>`,
    radar: h.radar ? `<section class="section"><div class="head"><h2 class="h2">Radar question</h2><span class="grow"></span><a href="#/radar">Open</a></div>
      <a class="card tap dark" href="#/radar" style="display:block;text-decoration:none"><div class="radar-src">${icon('radar')}<span>${esc(h.radar.source || 'News')}</span></div><p class="radar-q" style="font-size:18px">${esc(h.radar.question)}</p><span class="pill gold">Answer in one or two sentences</span></a></section>` : '',
    drafts: `<section class="section"><div class="head"><h2 class="h2">Your drafts</h2><span class="grow"></span><a href="#/write">All</a></div>
      ${h.drafts.length ? `<div class="list">${h.drafts.slice(0, 3).map(draftCard).join('')}</div>` : '<div class="empty">No open drafts. Pick a topic and one arrives in 1–2 minutes.</div>'}</section>`,
    topics: h.topics.length ? `<section class="section"><div class="head"><h2 class="h2">Topic ideas</h2><span class="grow"></span><a href="#/write">More</a></div><div class="list">${h.topics.slice(0, 3).map(topicCard).join('')}</div></section>` : '',
    interview: h.interview.answered < h.interview.max ? `<section class="section"><a class="card tap sand" href="#/interview" style="display:block;text-decoration:none;color:inherit">
      <h3>Interview: ${h.interview.answered} of ${h.interview.max} answered</h3><div class="progress" style="margin:8px 0 10px"><i style="width:${Math.round(h.interview.answered / h.interview.max * 100)}%"></i></div>
      <p class="muted small">A few questions about your views and readers. Every answer makes the drafts sound more like you.</p></a></section>` : '',
    memory: `<section class="section"><a class="card tap" href="#/memory" style="display:block;text-decoration:none;color:inherit"><h3>${icon('brain', 'inl')} Memory</h3><p class="muted small">${h.memory.concepts} concepts, ${h.memory.entries} entries. See and correct what I know about you.</p></a></section>`,
  };
  const l = (S.ui && S.ui.layout) || {};
  const order = (l.order && l.order.length ? l.order : Object.keys(parts)).filter((k) => !(l.hidden || []).includes(k));
  view(order.map((k) => parts[k] || '').join(''), 'home');
  h.jobs.forEach((j) => { if (!S.jobs[j.id]) waitJob(j).then(onJobResult).catch(fail); });
}
const draftCard = (d) => `<a class="card tap" href="#/draft/${d.id}" style="display:block;text-decoration:none;color:inherit"><h3>${esc(d.title)}</h3><p class="muted small">${esc((d.excerpt || '').slice(0, 150))}…</p>
  <div class="meta"><span class="pill ${d.purpose === 'explainer' ? '' : d.status === 'published' ? 'ok' : 'gold'}">${d.purpose === 'explainer' ? 'Private briefing' : d.status === 'published' ? 'Live' : 'Version ' + d.version}</span><span>${d.words} words</span><span>${ago(d.createdAt)}</span></div></a>`;
const topicCard = (t, i) => `<div class="card topic"><span class="n">${(i ?? 0) + 1}</span><h3>${esc(t.title)}</h3><p class="small">${esc(t.angle || '')}</p><p class="why">${t.reason ? 'Why now: ' + esc(t.reason) : ''}</p>
  <div class="row" style="grid-column:2;margin-top:10px"><button class="btn small" data-act="write" data-id="${t.id}">${icon('pen')} Write this</button></div></div>`;

function onJobResult(r) {
  if (!r) return;
  if (r.draftId) go('#/draft/' + r.draftId);
}

async function write() {
  const [d, h] = await Promise.all([api('drafts'), S.home ? Promise.resolve(S.home) : loadHome()]);
  view(`<p class="eyebrow">Write</p><h1 class="h1">Your articles</h1>
    <div class="row" style="margin-top:14px"><button class="btn gold" data-act="suggest">${icon('spark')} Suggest three topics</button><a class="btn ghost" href="#/sources">${icon('link')} Sources</a></div>
    ${h.topics.length ? `<section class="section"><div class="head"><h2 class="h2">Topic ideas</h2></div><div class="list">${h.topics.map(topicCard).join('')}</div></section>` : ''}
    <section class="section"><div class="head"><h2 class="h2">Open drafts</h2></div>${d.open.length ? `<div class="list">${d.open.map(draftCard).join('')}</div>` : '<div class="empty">No open drafts.</div>'}</section>
    ${d.briefings.length ? `<section class="section"><div class="head"><h2 class="h2">Private briefings</h2></div><div class="list">${d.briefings.map(draftCard).join('')}</div></section>` : ''}
    ${d.published.length ? `<section class="section"><div class="head"><h2 class="h2">Published</h2></div><div class="list">${d.published.map(draftCard).join('')}</div></section>` : ''}`, 'write');
}

async function draft(id) {
  const { draft: d } = await api('draft/' + id);
  const open = d.status === 'open';
  const statusPill = d.purpose === 'explainer' ? '<span class="pill">Private briefing, never published</span>'
    : d.status === 'published' ? '<span class="pill ok">Live</span>' : d.status === 'open' ? `<span class="pill gold">Draft · version ${d.version}</span>` : `<span class="pill">${esc(d.status)}</span>`;
  const m = view(`<button class="btn text" onclick="history.length>1?history.back():location.hash='#/write'">${icon('back')} Back</button>
    <div class="doc-head"><div class="row">${statusPill}${d.category ? `<span class="pill">${esc(d.category)}</span>` : ''}<span class="muted small">${d.words} words · ${ago(d.createdAt)}</span></div>
    <h1 class="h1">${esc(d.title)}</h1>
    ${d.updatesExisting ? '<p class="small muted" style="margin:8px 0 0">Publishing updates an existing article.</p>' : ''}
    ${d.newerId ? `<p class="small" style="margin:8px 0 0">There is a newer version. <a href="#/draft/${d.newerId}">Open it</a></p>` : ''}</div>
    ${d.status === 'published' ? `<div class="card sand" style="margin-bottom:18px"><strong>It is live.</strong><div class="row" style="margin-top:10px">${d.postUrl ? `<a class="btn small" href="${esc(d.postUrl)}" target="_blank" rel="noopener">${icon('ext')} English</a>` : ''}${d.arUrl ? `<a class="btn small ghost" href="${esc(d.arUrl)}" target="_blank" rel="noopener">${icon('ext')} Arabic</a>` : d.postId ? `<button class="btn small ghost" data-act="arabic" data-id="${d.postId}">Make the Arabic version</button>` : ''}</div></div>` : ''}
    <article class="article" id="article">${d.html}</article>
    ${d.factCheck ? `<div class="factcheck"><strong>Please check</strong>\n${esc(d.factCheck)}</div>` : ''}
    ${d.linkedin ? `<div class="li-box" id="linkedin"><p class="eyebrow">LinkedIn</p><strong>Suggested LinkedIn post</strong><pre id="li-text">${esc(d.linkedin)}</pre>
      <div class="row"><button class="btn" data-act="copy-li">${icon('copy')} Copy to clipboard</button><a class="btn ghost" href="https://www.linkedin.com/feed/?shareActive=true" target="_blank" rel="noopener">${icon('ext')} Open LinkedIn</a></div></div>` : ''}
    ${open ? `<div class="actionbar">
      ${d.purpose === 'article' ? `<button class="btn ok" data-act="publish" data-id="${d.id}">${icon('check')} Publish</button>` : ''}
      <button class="btn" data-act="change" data-id="${d.id}">${icon('edit')} Change</button>
      ${d.purpose === 'article' ? `<button class="btn ghost" data-act="rewrite" data-id="${d.id}">${icon('redo')} Rewrite</button>` : ''}
      <button class="btn danger" data-act="discard" data-id="${d.id}">${icon('x')} Discard</button></div>` : ''}`, 'write');
  m.dataset.draft = d.id;
}

async function radar() {
  const [h, src] = await Promise.all([loadHome(), api('sources')]);
  const q = h.radar;
  view(`<p class="eyebrow">Radar</p><h1 class="h1">What is happening in your field</h1>
    <p class="lead">Every Monday one question about current news from your sources. Your answers go into your memory and can become articles.</p>
    ${q ? `<section class="section"><div class="card dark"><div class="radar-src">${icon('radar')}<span>${esc(q.source || 'News')}</span>${q.url ? `· <a href="${esc(q.url)}" target="_blank" rel="noopener">${esc((q.title || 'Read').slice(0, 80))}</a>` : ''}</div>
      <p class="radar-q">${esc(q.question)}</p>
      <div style="background:#fff;border-radius:16px;padding:4px">${compose('ans', 'Your answer, one or two sentences are enough')}</div>
      <div class="row" style="margin-top:12px"><button class="btn gold" data-act="answer" data-id="${q.id}" data-kind="radar">${icon('send')} Send answer</button>
      ${q.itemId ? `<button class="btn line ghost" data-act="brief" data-id="${q.itemId}">Briefing</button><button class="btn ghost" data-act="article" data-id="${q.itemId}">Make an article</button>` : ''}
      <button class="btn text" style="color:#fff" data-act="skip" data-id="${q.id}">Not relevant</button></div></div></section>`
      : `<section class="section"><div class="empty">No open question right now.<div class="row" style="justify-content:center;margin-top:12px"><button class="btn" data-act="radar-next">Ask me one now</button></div></div></section>`}
    <section class="section"><div class="head"><h2 class="h2">Your sources</h2><span class="grow"></span><a href="#/sources">Manage</a></div>
      <p class="muted small" style="margin:0">${src.sources.length} news sites and searches${src.articles.length ? `, ${src.articles.length} shared articles` : ''}. The Monday question is based on what is new there.</p></section>`, 'radar');
}

async function sources() {
  const src = await api('sources');
  view(`<button class="btn text" onclick="location.hash='#/radar'">${icon('back')} Radar</button>
    <p class="eyebrow">Sources</p><h1 class="h1">What I read for you</h1>
    <p class="lead">A news site is read every week. A single article is read once and goes into your memory.</p>
    <div class="card" style="margin-top:16px"><div class="field" style="margin:0"><label for="srcurl">Add a link</label>
      <div class="row" style="flex-wrap:nowrap"><input class="input" id="srcurl" type="url" inputmode="url" placeholder="https://…"><button class="btn" data-act="add-source">Add</button></div></div></div>
    <section class="section"><div class="head"><h2 class="h2">News sites and searches</h2></div><div class="card">
      ${src.sources.map((s) => `<div class="setting" data-src="${s.id}"><div class="grow"><strong>${esc(s.name)}</strong><span class="muted small">${s.kind === 'hn' ? 'Hacker News search' : esc(s.url.replace(/^https?:\/\//, '').slice(0, 60))}${s.last_error ? ' · <span style="color:var(--bad)">not reachable</span>' : ''}</span></div><button class="btn small danger" data-act="rm-source" data-id="${s.id}">Remove</button></div>`).join('') || '<p class="muted">None yet.</p>'}</div></section>
    ${src.articles.length ? `<section class="section"><div class="head"><h2 class="h2">Articles you shared</h2></div><div class="card">${src.articles.map((a) => `<div class="setting" data-art="${a.id}"><div class="grow"><strong>${esc(a.title)}</strong><span class="muted small">${esc((a.url || '').replace(/^https?:\/\//, '').slice(0, 60))}</span></div><button class="btn small danger" data-act="rm-article" data-id="${a.id}">Remove</button></div>`).join('')}</div></section>` : ''}`, 'radar');
}

async function interview() {
  const iv = await api('interview');
  const pct = Math.round(iv.progress.answered / iv.progress.max * 100);
  const m = view(`<p class="eyebrow">Interview</p><h1 class="h1">So the articles sound like you</h1>
    <div class="row" style="margin:14px 0 6px"><span class="small muted">${iv.progress.answered} of ${iv.progress.max} answered</span></div><div class="progress"><i style="width:${pct}%"></i></div>
    <section class="section chat" id="chat">${iv.history.slice(-6).map((x) => `<div class="bubble q">${esc(x.question)}</div><div class="bubble a">${esc(x.answer)}</div>`).join('')}
      ${iv.open ? `<div class="bubble q">${esc(iv.open.text)}</div>` : ''}</section>
    <section class="section" id="ivbox">${iv.open ? compose('ivans', 'Your answer') + `<div class="row end" style="margin-top:10px"><button class="btn" data-act="answer" data-id="${iv.open.id}" data-kind="onboarding">${icon('send')} Send</button></div>`
      : iv.progress.answered >= iv.progress.max ? '<div class="empty">The interview is complete. Thank you! Your answers are in your memory.</div>'
      : `<div class="row"><button class="btn gold" data-act="iv-next">${iv.progress.answered ? 'Next question' : 'Start the interview'}</button></div>`}</section>`, 'memory');
  $('#chat').lastElementChild?.scrollIntoView({ block: 'center' });
  return m;
}

async function memory() {
  const mem = await api('memory');
  const p = mem.profile;
  const field = (k, label, hint) => `<div class="field"><label for="pf-${k}">${label}</label><textarea class="textarea" id="pf-${k}" data-pf="${k}" placeholder="${esc(hint)}">${esc(p[k])}</textarea></div>`;
  view(`<p class="eyebrow">Memory</p><h1 class="h1">What I know about you</h1>
    <p class="lead">Everything here shapes every draft. Correct it, delete it, or let me learn more.</p>
    <div class="kpis" style="margin-top:16px"><div class="kpi"><strong>${mem.counts.nodes}</strong><span>concepts</span></div><div class="kpi"><strong>${mem.counts.facts}</strong><span>entries</span></div><div class="kpi"><strong>${mem.interview.answered}/${mem.interview.max}</strong><span>interview</span></div><div class="kpi"><strong>${mem.counts.samples}</strong><span>style samples</span></div></div>
    <div class="row" style="margin-top:14px"><a class="btn gold" href="#/interview">${icon('mic')} Interview</a><button class="btn ghost" data-act="sample">Add a text of mine</button></div>
    <section class="section"><div class="head"><h2 class="h2">Author profile</h2><span class="grow"></span><button class="btn small ghost" data-act="refresh-profile">${icon('redo')} Rebuild</button></div>
      <div class="card">${field('positioning', 'How you are positioned', 'Who you are for your readers')}${field('style_guide', 'Your style', 'Rules for how you write')}${field('pillars', 'Your topics and stances', 'Topic pillars with your view')}${field('no_gos', 'No-gos', 'What you never want to read in your name')}
      <div class="row end"><button class="btn" data-act="save-profile">Save profile</button></div></div></section>
    <section class="section"><div class="head"><h2 class="h2">Concepts</h2></div>
      <input class="input search" id="memq" type="search" placeholder="Search ${mem.nodes.length} concepts">
      <div class="card" id="nodes">${mem.nodes.map((n) => `<div class="node" data-node="${n.id}" data-name="${esc(n.name.toLowerCase())}"><div class="node-head"><strong>${esc(n.name)}</strong>${n.level ? `<span class="pill">${esc(n.level)}</span>` : ''}<button class="x" title="Delete concept" data-act="rm-node" data-id="${n.id}">×</button></div>
        ${n.facts.slice(0, 6).map((f) => `<div class="fact" data-fact="${f.id}"><b>${esc(f.kind)}</b><span>${esc(f.content)}</span><button class="x" title="Delete" data-act="rm-fact" data-id="${f.id}">×</button></div>`).join('')}</div>`).join('') || '<p class="muted">Nothing yet. The interview fills this quickly.</p>'}</div></section>`, 'memory');
  $('#memq').oninput = (e) => { const q = e.target.value.toLowerCase(); $$('#nodes .node').forEach((n) => { n.hidden = q && !n.dataset.name.includes(q) && !n.textContent.toLowerCase().includes(q); }); };
}

async function stats(days = 7) {
  const s = await api('stats?days=' + days);
  const delta = (a, b) => { if (!b) return ''; const d = Math.round((a - b) / b * 100); return `<em class="${d >= 0 ? 'up' : 'down'}">${d >= 0 ? '+' : ''}${d} %</em>`; };
  const max = Math.max(1, ...s.daily.map((d) => d.visitors));
  const W = 600, H = 160, step = W / Math.max(1, s.daily.length - 1);
  const pts = s.daily.map((d, i) => [i * step, H - 18 - (d.visitors / max) * (H - 36)]);
  const line = pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join(' ');
  const area = line + ` L${W} ${H - 18} L0 ${H - 18} Z`;
  const bars = (rows, val, label) => { const m = Math.max(1, ...rows.map(val)); return `<div class="bars">${rows.map((r) => `<div class="barrow"><span class="lbl">${label(r)}</span><span class="val">${fmt(val(r))}</span><span class="track"><i style="width:${Math.max(3, val(r) / m * 100)}%"></i></span></div>`).join('')}</div>`; };
  view(`<p class="eyebrow">Statistics</p><div class="row"><h1 class="h1" style="flex:1">devisit.de</h1>
    <div class="seg" role="tablist">${[7, 30, 90].map((d) => `<button data-days="${d}" class="${d === s.days ? 'on' : ''}">${d} days</button>`).join('')}</div></div>
    <p class="monthline" style="margin-top:12px">${esc(s.month.label)} so far: ${fmt(s.month.visitors)} visitors · ${fmt(s.month.views)} page views</p>
    <div class="kpis"><div class="kpi"><strong>${fmt(s.visitors)}</strong><span>visitors</span> ${delta(s.visitors, s.prevVisitors)}</div><div class="kpi"><strong>${fmt(s.views)}</strong><span>page views</span> ${delta(s.views, s.prevViews)}</div>
    <div class="kpi"><strong>${s.mobilePct} %</strong><span>on mobile</span></div></div>
    <div class="card" style="margin-top:12px;padding:14px 10px 6px"><svg class="chart" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" role="img" aria-label="Visitors per day">
      <defs><linearGradient id="g" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#b48a49" stop-opacity=".35"/><stop offset="1" stop-color="#b48a49" stop-opacity="0"/></linearGradient></defs>
      <path d="${area}" fill="url(#g)"/><path d="${line}" fill="none" stroke="#10203a" stroke-width="2.2" vector-effect="non-scaling-stroke"/></svg>
      <div class="row small muted" style="justify-content:space-between;padding:0 6px"><span>${esc(s.daily[0]?.day || '')}</span><span>visitors per day</span><span>${esc(s.daily.at(-1)?.day || '')}</span></div></div>
    <section class="section"><div class="head"><h2 class="h2">Top pages</h2><span class="grow"></span><span class="small muted">visitors</span></div><div class="card">${s.pages.length ? bars(s.pages, (r) => r.visitors, (r) => esc(r.label)) : '<p class="muted">No visits yet.</p>'}</div></section>
    <section class="section"><div class="head"><h2 class="h2">Countries</h2></div><div class="card">${s.countries.length ? bars(s.countries, (r) => r.visitors, (r) => esc(r.flag + ' ' + r.name)) : '<p class="muted">None yet.</p>'}</div></section>
    <section class="section"><div class="head"><h2 class="h2">Came from</h2></div><div class="card">${s.referrers.length ? bars(s.referrers, (r) => r.visitors, (r) => esc(r.source)) : '<p class="muted">Mostly direct visits so far.</p>'}</div></section>
    <section class="section"><div class="head"><h2 class="h2">Google search terms</h2></div><div class="card">${s.queries && s.queries.length ? bars(s.queries, (r) => r.clicks || r.impressions, (r) => esc(r.query) + ` <span class="muted small">pos. ${r.position}</span>`) : `<p class="muted small" style="margin:0">${s.searchConsole ? 'No search data for this period yet.' : 'Search terms appear here once Google Search Console is connected. Google does not pass them to websites directly.'}</p>`}</div></section>`, 'stats');
  $$('.seg button').forEach((b) => b.onclick = () => stats(+b.dataset.days).catch(fail));
}

async function settings() {
  const [st, look] = await Promise.all([api('settings'), api('look')]);
  const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  const ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
  const pushOk = 'serviceWorker' in navigator && 'PushManager' in window;
  let subscribed = false;
  if (pushOk && !DEMO) { try { const reg = await navigator.serviceWorker.ready; subscribed = !!(await reg.pushManager.getSubscription()); } catch (e) { /* ignore */ } }
  view(`<p class="eyebrow">Settings</p><h1 class="h1">${esc(S.home?.author?.name || '')}</h1>
    <section class="section"><div class="head"><h2 class="h2">This device</h2></div><div class="card">
      ${!standalone ? `<div class="setting"><div class="grow"><strong>Install the Studio</strong><span class="muted small">${ios ? 'In Safari: tap Share, then “Add to Home Screen”.' : 'Your own icon, opens without the browser bar.'}</span></div>${S.installEvt ? '<button class="btn small" data-act="install">Install</button>' : ''}</div>` : ''}
      <div class="setting"><div class="grow"><strong>Notifications</strong><span class="muted small">${!pushOk ? (ios && !standalone ? 'On iPhone: install the Studio first (Add to Home Screen), then switch this on.' : 'Not supported in this browser.') : 'When a radar question or your weekly numbers arrive.'}</span></div>
        ${pushOk ? `<label class="switch"><input type="checkbox" id="push" ${subscribed ? 'checked' : ''}><span></span></label>` : ''}</div>
      ${subscribed ? '<div class="setting"><div class="grow"><span class="muted small">Check that it works:</span></div><button class="btn small ghost" data-act="push-test">Send a test</button></div>' : ''}
    </div></section>
    <section class="section"><div class="head"><h2 class="h2">Monday</h2></div><div class="card">
      <div class="setting"><div class="grow"><strong>Weekly radar question</strong><span class="muted small">One question about current news, every Monday.</span></div><label class="switch"><input type="checkbox" id="paused" ${st.paused ? '' : 'checked'}><span></span></label></div>
      <div class="field"><label for="email">Monday e-mail (optional)</label><div class="row" style="flex-wrap:nowrap"><input class="input" id="email" type="email" placeholder="you@example.com" value="${esc(st.email)}"><button class="btn small" data-act="save-email">Save</button></div><span class="muted small">A short note with a link when something new is waiting. Leave empty for none.</span></div>
    </div></section>
    <section class="section"><div class="head"><h2 class="h2">Your look</h2><span class="grow"></span><button class="btn small ghost" data-act="open-helper">${icon('spark')} Change it</button></div><div class="card">
      <div class="setting"><div class="grow"><strong>${esc(look.ui.note || 'Standard look')}</strong><span class="muted small">Tell the helper (✦ top right) what you would like, e.g. “bigger text”, “dark mode”, “radar first”.</span></div>
      ${look.ui.id ? '<button class="btn small ghost" data-act="look-undo">' + icon('undo') + ' One step back</button>' : ''}</div>
      ${look.history.length > 1 ? `<details><summary class="small muted" style="padding:10px 0;cursor:pointer">Earlier versions</summary>${look.history.map((v) => `<div class="setting"><div class="grow"><strong>${esc(v.note)}</strong><span class="muted small">${ago(v.createdAt)}${v.active ? ' · current' : ''}</span></div>${v.active ? '' : `<button class="btn small ghost" data-act="look-restore" data-id="${v.id}">Use</button>`}</div>`).join('')}
        <div class="setting"><div class="grow"><strong>Standard look</strong></div><button class="btn small ghost" data-act="look-reset">Use</button></div></details>` : ''}
      ${look.ideas.map((v) => `<div class="setting"><div class="grow"><strong>Idea from ${esc(v.from)}: ${esc(v.note)}</strong><span class="muted small">Try it with your own data.</span></div><button class="btn small ghost" data-act="look-preview" data-id="${v.id}">Preview</button><button class="btn small" data-act="look-restore" data-id="${v.id}">Use</button></div>`).join('')}
    </div></section>
    ${look.site.length ? `<section class="section"><div class="head"><h2 class="h2">Website text changes</h2></div><div class="card">${look.site.map((b) => `<div class="setting"><div class="grow"><strong>${b.blocks} text block${b.blocks > 1 ? 's' : ''} changed</strong><span class="muted small">${ago(b.at)}${b.undone ? ' · undone' : ''}</span></div>${b.undone ? '' : `<button class="btn small ghost" data-act="site-undo" data-batch="${esc(b.batch)}">${icon('undo')} Undo</button>`}</div>`).join('')}</div></section>` : ''}
    <section class="section"><div class="head"><h2 class="h2">Devices</h2><span class="grow"></span><button class="btn small" data-act="pair">Connect a device</button></div><div class="card">
      ${st.devices.map((d) => `<div class="setting"><div class="grow"><strong>${esc(d.label)}${d.current ? ' · this one' : ''}</strong><span class="muted small">last used ${ago(d.lastSeen)}</span></div>${d.current ? '' : `<button class="btn small danger" data-act="revoke" data-id="${d.id}">Sign out</button>`}</div>`).join('')}
      <p class="muted small" style="margin:10px 0 0">${st.telegram ? 'Your Telegram assistant works too; both share the same drafts and memory.' : ''}</p></div></section>
    <section class="section"><div class="card sand"><strong>Your data</strong><p class="muted small" style="margin:6px 0 0">Drafts, memory and statistics are stored on devisit.de. Only the writing requests go to the AI service (OpenAI, no training on your data). Voice recordings are turned into text and not kept. Statistics use no cookies.</p></div></section>
    <div class="row" style="margin:24px 0"><button class="btn danger" data-act="logout">Sign out on this device</button></div>`, '');
  $('#paused').onchange = (e) => api('settings', { body: { paused: !e.target.checked } }).then(() => toast(e.target.checked ? 'Weekly questions on' : 'Weekly questions paused')).catch(fail);
  $('#push') && ($('#push').onchange = (e) => (e.target.checked ? enablePush(st.pushKey) : disablePush()).then(() => settings()).catch((err) => { e.target.checked = !e.target.checked; fail(err); }));
}

async function enablePush(key) {
  if (DEMO) { toast('Notifications on (demo)'); return; }
  const perm = await Notification.requestPermission();
  if (perm !== 'granted') throw new Error('Notifications were not allowed. You can allow them in the browser settings.');
  const reg = await navigator.serviceWorker.ready;
  const raw = atob(key.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - key.length % 4) % 4));
  const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: Uint8Array.from(raw, (c) => c.charCodeAt(0)) });
  await api('push/subscribe', { body: { endpoint: sub.endpoint } });
  toast('Notifications on');
}
async function disablePush() {
  if (DEMO) return;
  const reg = await navigator.serviceWorker.ready;
  const sub = await reg.pushManager.getSubscription();
  if (sub) { await api('push/unsubscribe', { body: { endpoint: sub.endpoint } }); await sub.unsubscribe(); }
  toast('Notifications off');
}

function welcome() {
  const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  const ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
  view(`<div class="card hero"><p class="eyebrow" style="color:#d2ab6a">Welcome</p><h1 class="h1">You are in, ${esc(S.home?.author?.first || '')}.</h1><p>This device stays signed in. No password needed.</p></div>
    ${standalone ? '' : `<section class="section"><div class="head"><h2 class="h2">Put the Studio on your home screen</h2></div><div class="card"><ol class="steps">
      ${ios ? '<li>Tap the Share button in Safari (square with arrow).</li><li>Choose “Add to Home Screen”.</li><li>Open the Studio from its new icon. If it asks for a code, come back here and tap the button below.</li>'
        : '<li>Tap “Install” below or in the browser menu (“Install app” / “Add to Home screen”).</li><li>Open the Studio from its new icon.</li>'}</ol>
      <div class="row" style="margin-top:14px">${S.installEvt ? '<button class="btn" data-act="install">Install</button>' : ''}${ios ? '<button class="btn ghost" data-act="pair">Code for the home screen app</button>' : ''}</div></div></section>`}
    <section class="section"><div class="head"><h2 class="h2">Good first steps</h2></div><div class="list">
      <a class="card tap" href="#/interview" style="display:block;text-decoration:none;color:inherit"><h3>1. A short interview</h3><p class="muted small">A few questions so the articles sound like you. Speak instead of typing if you like.</p></a>
      <a class="card tap" href="#/write" style="display:block;text-decoration:none;color:inherit"><h3>2. Your first topic</h3><p class="muted small">Three ideas, tap one, read the draft 1–2 minutes later.</p></a>
      <a class="card tap" href="#/sources" style="display:block;text-decoration:none;color:inherit"><h3>3. Your sources</h3><p class="muted small">Add news sites you read; remove the ones you do not need.</p></a></div></section>`, 'home');
}

/* ---------------- sign-in gate ---------------- */
function renderGate(msg = '') {
  document.documentElement.classList.remove('dark');
  app.innerHTML = `<div class="gate"><div class="box">${MARK.replace('<svg', '<svg width="56" height="56"')}
    <h1>DeVisIT Studio</h1><p>Enter the code from a device where you are already signed in (Settings → Connect a device), or the code your Telegram assistant sends for /studio.</p>
    <div class="card" style="margin-top:18px"><label class="small" for="code" style="font-weight:700">Code</label>
      <input class="input code" id="code" maxlength="9" autocomplete="one-time-code" autocapitalize="characters" placeholder="XXXX-XXXX" style="margin:8px 0 12px">
      <button class="btn block" id="pairbtn">Sign in</button>${msg ? `<p class="small" style="color:var(--bad);margin:10px 0 0">${esc(msg)}</p>` : ''}</div>
    <p class="small" style="margin-top:16px">No code? Open the invitation link you received once more, or ask for a new one.</p></div></div>`;
  const inp = $('#code');
  inp.oninput = () => { let v = inp.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 8); if (v.length > 4) v = v.slice(0, 4) + '-' + v.slice(4); inp.value = v; };
  $('#pairbtn').onclick = async () => {
    try { await api('pair', { body: { code: inp.value } }); app.innerHTML = ''; location.hash = '#/welcome'; boot(); } catch (e) { if (e.message !== 'signed_out') renderGate(e.message); }
  };
}

/* ---------------- helper chat ---------------- */
function openHelper() {
  const chips = ['How do I publish?', 'Make the text bigger', 'Dark mode please', 'Show the radar first on Home', 'Change a text on the website'];
  sheet(`<div class="row"><strong style="flex:1;font-size:18px">${icon('spark', 'inl')} Ask the Studio</strong><button class="iconbtn" onclick="document.getElementById('scrim').click()" aria-label="Close">${icon('x')}</button></div>
    <p class="muted small" style="margin:6px 0 12px">Ask how something works, or say how you want your Studio to look. Changes to your look are yours alone and can be undone with one tap. Website texts are only changed after you confirm.</p>
    <div class="chat" id="hchat">${S.helper.map(helperBubble).join('')}</div>
    <div class="row" id="hchips" style="margin:12px 0">${S.helper.length ? '' : chips.map((c) => `<button class="btn small ghost" data-chip>${esc(c)}</button>`).join('')}</div>
    ${compose('hmsg', 'Write or speak your wish')}
    <div class="row end" style="margin-top:10px"><button class="btn" id="hsend">${icon('send')} Send</button></div>`, (el) => {
    $$('[data-chip]', el).forEach((b) => b.onclick = () => { $('#hmsg').value = b.textContent; sendHelper(); });
    $('#hsend', el).onclick = sendHelper;
    $('#hmsg', el).onkeydown = (e) => { if (e.key === 'Enter' && (e.metaKey || e.ctrlKey)) sendHelper(); };
    $('#hchat', el).lastElementChild?.scrollIntoView({ block: 'end' });
  });
}
function helperBubble(m) {
  if (m.role === 'me') return `<div class="bubble a">${esc(m.text)}</div>`;
  let extra = '';
  if (m.ui) extra = `<div class="row" style="margin-top:10px"><span class="pill ok">${icon('check', 'inl')} Applied: ${esc(m.ui.note)}</span><button class="btn small ghost" data-act="look-undo">${icon('undo')} Undo</button></div>`;
  if (m.changes) extra = `<div style="margin-top:10px">${m.changes.map((c) => `<div class="card" style="padding:12px;margin-top:8px"><span class="pill">${esc(c.page)} page</span><p class="small muted" style="margin:8px 0 4px;text-decoration:line-through">${esc(strip(c.old))}</p><p class="small" style="margin:0"><strong>${esc(strip(c.new))}</strong></p></div>`).join('')}
    ${m.applied ? `<div class="row" style="margin-top:10px"><span class="pill ok">Live on the website</span>${m.applied.urls.map((u) => `<a class="btn small ghost" target="_blank" rel="noopener" href="${esc(u)}">${icon('ext')} View</a>`).join('')}<button class="btn small ghost" data-act="site-undo" data-batch="${esc(m.applied.batch)}">${icon('undo')} Undo</button></div>`
      : m.dropped ? '<p class="small muted">Not applied.</p>' : `<div class="row" style="margin-top:10px"><button class="btn small ok" data-act="site-apply" data-msg="${m.i}">${icon('check')} Apply to the website</button><button class="btn small ghost" data-act="site-drop" data-msg="${m.i}">No, thanks</button></div>`}</div>`;
  if (m.route) extra = `<div class="row" style="margin-top:10px"><a class="btn small" href="${esc(m.route)}" onclick="document.getElementById('scrim').click()">Open</a></div>`;
  return `<div class="bubble q">${esc(m.text)}${extra}</div>`;
}
const strip = (h) => { const d = document.createElement('div'); d.innerHTML = h; return d.textContent; };
function redrawHelper() { const c = $('#hchat'); if (c) { c.innerHTML = S.helper.map(helperBubble).join(''); c.lastElementChild?.scrollIntoView({ block: 'end', behavior: 'smooth' }); } }
async function sendHelper() {
  const inp = $('#hmsg'); const text = inp.value.trim();
  if (!text) return;
  inp.value = ''; $('#hchips') && ($('#hchips').innerHTML = '');
  const history = S.helper.map((m) => ({ role: m.role, text: m.text }));
  S.helper.push({ role: 'me', text }); redrawHelper();
  try {
    const r = await job('helper', { message: text, history, route: location.hash || '#/' });
    const m = { role: 'helper', text: r.reply, i: S.helper.length };
    if (r.action === 'ui' && r.ui) { m.ui = r.ui; applyUi(r.ui); if ((location.hash || '#/') === '#/') home().catch(fail); }
    if (r.action === 'site') m.changes = r.changes;
    if (r.action === 'navigate') m.route = r.route;
    S.helper.push(m); redrawHelper();
  } catch (e) { S.helper.push({ role: 'helper', text: 'Sorry, that did not work: ' + e.message, i: S.helper.length }); redrawHelper(); }
}

/* ---------------- actions ---------------- */
document.addEventListener('click', async (e) => {
  const b = e.target.closest('[data-act]');
  if (!b) return;
  const act = b.dataset.act, id = b.dataset.id;
  e.preventDefault();
  try {
    switch (act) {
      case 'suggest': {
        const r = await job('topics/suggest');
        S.home && (S.home.topics = r.topics.map((t) => ({ id: t.id, title: t.title, angle: t.angle, reason: t.reason })));
        sheet(`<p class="eyebrow">Topic ideas</p><h2 class="h2" style="margin-bottom:12px">Pick one, the draft follows in 1–2 minutes</h2><div class="list">${S.home.topics.map(topicCard).join('')}</div>`);
        break;
      }
      case 'write': closeSheet(); onJobResult(await job('topics/write/' + id)); break;
      case 'publish':
        sheet(`<h2 class="h2">Publish this article?</h2><p class="muted">It goes live on devisit.de/aktuelles now.</p><div class="row" style="margin-top:14px"><button class="btn ok" data-act="publish-yes" data-id="${id}">${icon('check')} Yes, publish</button><button class="btn ghost" onclick="document.getElementById('scrim').click()">Not yet</button></div>`);
        break;
      case 'publish-yes': {
        closeSheet();
        const r = await job('draft/publish/' + id);
        await draft(id);
        toast('Live');
        $('#linkedin')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        break;
      }
      case 'change': {
        const sel = String(window.getSelection() || '').trim();
        sheet(`<h2 class="h2">What should change?</h2><p class="muted small">Write or speak it, for example “kürzere Einleitung, Beispiel aus einem Produktionsbetrieb ergänzen”.</p>
          ${sel ? `<div class="quote">“${esc(sel.slice(0, 300))}”</div>` : '<p class="muted small">Tip: select a passage in the article first, it will be quoted here.</p>'}
          ${compose('fb', 'Your change')}<div class="row end" style="margin-top:12px"><button class="btn" data-act="change-send" data-id="${id}">${icon('send')} Revise</button></div>`, (el) => { el.dataset.sel = sel; });
        break;
      }
      case 'change-send': {
        const sh = $('#sheet'); let fb = $('#fb').value.trim();
        if (!fb) { toast('Please say what should change.', true); return; }
        if (sh.dataset.sel) fb = `Regarding this passage: "${sh.dataset.sel.slice(0, 600)}"\n${fb}`;
        closeSheet(); onJobResult(await job('draft/revise/' + id, { feedback: fb }));
        break;
      }
      case 'rewrite': onJobResult(await job('draft/rewrite/' + id)); break;
      case 'discard':
        sheet(`<h2 class="h2">Discard this draft?</h2><div class="row" style="margin-top:14px"><button class="btn danger" data-act="discard-yes" data-id="${id}">Discard</button><button class="btn ghost" onclick="document.getElementById('scrim').click()">Keep</button></div>`);
        break;
      case 'discard-yes': closeSheet(); await api('draft/discard/' + id, { body: {} }); toast('Discarded'); go('#/write'); break;
      case 'copy-li': {
        const t = $('#li-text').textContent;
        try { await navigator.clipboard.writeText(t); } catch (err) { const ta = document.createElement('textarea'); ta.value = t; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove(); }
        b.innerHTML = icon('check') + ' Copied'; toast('Copied to clipboard'); setTimeout(() => { b.innerHTML = icon('copy') + ' Copy to clipboard'; }, 2500);
        break;
      }
      case 'answer': {
        const box = $('#ans') || $('#ivans'); const text = box.value.trim();
        if (!text) { toast('Please write or record an answer.', true); return; }
        const r = await job('interview/answer/' + id, { answer: text });
        if (b.dataset.kind === 'radar') {
          toast('Thanks, it is in your memory');
          if (r.itemId) sheet(`<h2 class="h2">Thanks!</h2><p class="muted">Your answer is in your memory. Should I write an article from it?</p><div class="row" style="margin-top:14px"><button class="btn gold" data-act="article" data-id="${r.itemId}">Make an article</button><button class="btn ghost" onclick="document.getElementById('scrim').click()">Not now</button></div>`);
          radar().catch(fail);
        } else { await job('interview/next'); interview().catch(fail); }
        break;
      }
      case 'iv-next': await job('interview/next'); await interview(); break;
      case 'skip': await job('radar/skip/' + id); toast('Noted, such topics get less weight'); radar().catch(fail); break;
      case 'brief': closeSheet(); onJobResult(await job('radar/brief/' + id)); break;
      case 'article': closeSheet(); onJobResult(await job('radar/article/' + id)); break;
      case 'radar-next': { const r = await job('radar/next'); if (!r.radar) toast('Nothing relevant right now. Sources are checked every Monday.'); radar().catch(fail); break; }
      case 'add-source': {
        const url = $('#srcurl').value.trim();
        if (!/^https?:\/\//i.test(url)) { toast('Please paste a full link starting with https://', true); return; }
        const r = await job('sources/add', { url });
        toast(r.type === 'source' ? 'Added: ' + r.name + ' (read every week)' : 'Read and added to your memory: ' + r.name);
        sources().catch(fail);
        break;
      }
      case 'rm-source': await api('sources/remove/' + id, { body: {} }); b.closest('.setting').remove(); toast('Removed'); break;
      case 'rm-article': await api('articles/remove/' + id, { body: {} }); b.closest('.setting').remove(); toast('Removed'); break;
      case 'sample':
        sheet(`<h2 class="h2">Add a text of yours</h2><p class="muted small">A LinkedIn post or an article you wrote. Drafts will follow its style.</p><textarea class="textarea" id="sampletext" style="min-height:200px" placeholder="Paste your text"></textarea><div class="row end" style="margin-top:12px"><button class="btn" data-act="sample-save">Save</button></div>`);
        break;
      case 'sample-save': await api('sample', { body: { text: $('#sampletext').value } }); closeSheet(); toast('Saved as a style sample'); memory().catch(fail); break;
      case 'save-profile': { const body = {}; $$('[data-pf]').forEach((t) => { body[t.dataset.pf] = t.value; }); await api('memory/profile', { body }); toast('Profile saved'); break; }
      case 'refresh-profile': await job('memory/refresh'); toast('Profile rebuilt from everything I know'); memory().catch(fail); break;
      case 'rm-fact': await api('memory/fact-delete/' + id, { body: {} }); b.closest('.fact').remove(); toast('Deleted'); break;
      case 'rm-node': await api('memory/node-delete/' + id, { body: {} }); b.closest('.node').remove(); toast('Deleted'); break;
      case 'save-email': await api('settings', { body: { email: $('#email').value } }); toast($('#email').value ? 'Monday e-mail on' : 'Monday e-mail off'); break;
      case 'push-test': await api('push/test', { body: {} }); toast('Test sent'); break;
      case 'install': if (S.installEvt) { S.installEvt.prompt(); S.installEvt = null; } break;
      case 'pair': {
        const r = await api('devices/code', { body: {} });
        sheet(`<h2 class="h2">Connect a device</h2><p class="muted">On the other device (or in the Studio app on your home screen), open devisit.de/studio and enter this code. It works once, for 30 minutes.</p><div class="bigcode">${esc(r.code)}</div>`);
        break;
      }
      case 'revoke': await api('devices/revoke/' + id, { body: {} }); toast('Signed out'); settings().catch(fail); break;
      case 'logout': await api('logout', { body: {} }); renderGate(); break;
      case 'open-helper': openHelper(); break;
      case 'look-undo': { const r = await api('look/undo', { body: {} }); applyUi(r.ui); toast('One step back: ' + (r.ui.note || 'standard look')); refreshLookViews(); break; }
      case 'look-reset': { const r = await api('look/reset', { body: {} }); applyUi(r.ui); toast('Standard look'); refreshLookViews(); break; }
      case 'look-restore': { const r = await api('look/restore/' + id, { body: {} }); applyUi(r.ui); toast('Applied: ' + r.ui.note); refreshLookViews(); break; }
      case 'look-preview': {
        const look = await api('look'); const idea = look.ideas.find((v) => String(v.id) === id);
        if (!idea) return;
        const mine = S.ui; applyUi(idea, true); go('#/');
        setTimeout(() => sheet(`<h2 class="h2">Preview: ${esc(idea.note)}</h2><p class="muted small">This is ${esc(idea.from)}'s look with your own data.</p><div class="row" style="margin-top:12px"><button class="btn" data-act="look-restore" data-id="${idea.id}">Keep it</button><button class="btn ghost" id="prevback">Back to mine</button></div>`, (el) => {
          $('#prevback', el).onclick = () => { applyUi(mine); closeSheet(); home().catch(fail); };
        }), 400);
        break;
      }
      case 'site-apply': {
        const m = S.helper[+b.dataset.msg];
        const r = await job('site/apply', { changes: m.changes.map((c) => ({ block: c.block, path: c.path, value: c.new })) });
        m.applied = r; redrawHelper();
        toast('Website updated');
        break;
      }
      case 'site-drop': S.helper[+b.dataset.msg].dropped = true; redrawHelper(); break;
      case 'site-undo': { const r = await api('site/undo', { body: { batch: b.dataset.batch } }); toast(r.undone ? 'Undone, the old texts are back' : 'Already undone'); S.helper.forEach((m) => { if (m.applied && m.applied.batch === b.dataset.batch) { m.applied = null; m.dropped = true; } }); redrawHelper(); if (location.hash === '#/settings') settings().catch(fail); break; }
    }
  } catch (err) { fail(err); }
});
function refreshLookViews() { const h = location.hash || '#/'; if (h === '#/settings') settings().catch(fail); else if (h === '#/') home().catch(fail); }

/* ---------------- router ---------------- */
async function route() {
  if (rec) rec.stop();
  const h = location.hash || '#/';
  const m = h.match(/^#\/draft\/(\d+)/);
  try {
    if (m) await draft(m[1]);
    else if (h === '#/write') await write();
    else if (h === '#/radar') await radar();
    else if (h === '#/sources') await sources();
    else if (h === '#/interview') await interview();
    else if (h === '#/memory') await memory();
    else if (h === '#/stats') await stats();
    else if (h === '#/settings') await settings();
    else if (h === '#/welcome') { S.home || await loadHome(); welcome(); }
    else await home();
  } catch (e) { fail(e); }
}
window.addEventListener('hashchange', route);
window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); S.installEvt = e; });

async function boot() {
  try { await loadHome(); } catch (e) { if (e.message !== 'signed_out') { app.innerHTML = `<div class="gate"><div class="box"><h1>DeVisIT Studio</h1><p>${esc(e.message)}</p><button class="btn gold" onclick="location.reload()">Try again</button></div></div>`; } return; }
  const start = S.ui?.layout?.startTab;
  if (!location.hash && start && start !== 'home') location.hash = '#/' + start;
  await route();
  if (TOUR) Demo.tour();
}
if ('serviceWorker' in navigator && !DEMO) navigator.serviceWorker.register('/studio/sw.js', { scope: '/studio' }).catch(() => {});

/* ---------------- demo (sample data, nothing saved) ---------------- */
const Demo = window.StudioDemo ? window.StudioDemo({ sleep, go, $, $$, toast, closeSheet }) : null;
boot();
})();
