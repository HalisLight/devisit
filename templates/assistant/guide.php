<?php
use App\Core\View;

/** Private onboarding page for one author's Telegram assistant. Vars: $author, $bot, $botUrl, $siteUrl, $authorUrl */
$f = View::e($author['first']);
$initials = implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $author['name']), 0, 2)));
$examples = [
    'topics' => ["1. ERP-Wechsel im Mittelstand\n   Erst die Prozesse, dann die Software", '2. KI im Büroalltag: wo sie heute schon trägt', '3. Digitaler Reifecheck: wo anfangen?'],
    'title' => 'ERP-Wechsel im Mittelstand: Erst die Prozesse, dann die Software',
    'slug' => 'erp-wechsel-mittelstand-prozesse',
    'lead' => 'Ein neues ERP-System löst keine Prozessprobleme. Es macht sie nur schneller sichtbar.',
    'para' => ['Viele Unternehmen starten den ERP-Wechsel mit der Softwareauswahl.', 'Tragfähiger ist der umgekehrte Weg: Abläufe verstehen, verschlanken und erst dann die passende Standardsoftware gezielt veredeln.', 'So bleibt das Projekt im Budget und das Team im Alltag handlungsfähig.'],
    'edit' => 'Kürzere Einleitung und ein Beispiel aus einem Produktionsbetrieb ergänzen.',
    'voice' => 'Im dritten Abschnitt deutlicher sagen, dass die Fachabteilungen von Anfang an dabei sein müssen.',
    'linkedin' => "Ein neues ERP-System löst keine Prozessprobleme.\n\nEs macht sie nur schneller sichtbar …",
    'radar' => "Radar (heise online): Mittelstand investiert stärker in KI-Automatisierung\n\nWelche Aufgabe würden Sie in einem mittelständischen Betrieb zuerst automatisieren?",
    'answer' => 'Die Auftragserfassung. Da steckt die meiste Handarbeit.',
    'source' => 'https://t3n.de/rss.xml',
    'sourceName' => 't3n',
];
$js = static fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Your editorial assistant · DeVisIT</title>
<link rel="icon" href="/assets/logos/devisit-x.png">
<style>
:root{--ink:#10203a;--gold:#b48a49;--sand:#f4ede0;--line:#e5dac6;--muted:#5f6878;--blue:#1e4c86;--paper:#fbf9f4}
*{box-sizing:border-box;min-width:0}
body{margin:0;font:17px/1.6 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;color:var(--ink);background:var(--paper);overflow-x:clip}
a{color:var(--blue)}
.band{padding:clamp(28px,4vw,64px) max(5vw,18px)}
.wrap{max-width:1200px;margin:0 auto}
.eyebrow{color:var(--gold);font-size:12px;font-weight:900;letter-spacing:.16em;text-transform:uppercase}
h1{font-size:clamp(34px,4.6vw,52px);line-height:1.03;letter-spacing:-.04em;margin:12px 0 14px}
h2{font-size:clamp(26px,3vw,34px);line-height:1.1;letter-spacing:-.03em;margin:0 0 18px}
h3{font-size:19px;margin:0 0 6px}
p{margin:0 0 12px;max-width:66ch}
.lead{font-size:19px;color:var(--muted)}
.btn{display:inline-block;background:var(--gold);color:#111;font-weight:800;border-radius:999px;padding:12px 22px;text-decoration:none}
.hero{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:clamp(24px,4vw,64px);align-items:center}
.chap{list-style:none;padding:0;margin:22px 0 0;display:grid;gap:6px}
.chap button{all:unset;box-sizing:border-box;display:grid;grid-template-columns:34px 1fr;align-items:center;gap:12px;width:100%;min-height:48px;padding:8px 12px;border:1px solid var(--line);border-radius:10px;background:#fff;cursor:pointer;font-weight:700;font-size:16px;line-height:1.25}
.chap .n{display:grid;place-items:center;width:30px;height:30px;border-radius:50%;border:2px solid var(--ink);font-size:14px}
.chap small{display:block;font-weight:400;font-size:14px;color:var(--muted)}
.chap button[aria-current=true]{background:var(--ink);color:#fff;border-color:var(--ink)}
.chap button[aria-current=true] .n{border-color:var(--gold);background:var(--gold);color:#111}
.chap button[aria-current=true] small{color:#c9d2de}
.chap button:focus-visible,.ctl button:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
.stage{display:grid;justify-items:center;gap:14px}
.phone{height:min(740px,84vh);min-height:540px;aspect-ratio:9/17.5;max-width:100%;background:#0b1120;border-radius:42px;padding:12px;box-shadow:0 30px 60px -30px #0009,inset 0 0 0 2px #283247}
.scr{position:relative;height:100%;border-radius:32px;overflow:hidden;display:grid;grid-template-rows:auto 1fr auto;background:#0e1621;color:#e9edf0;font:15px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.top{display:flex;gap:10px;align-items:center;padding:16px 16px 10px;background:#17212b}
.av{width:36px;height:36px;border-radius:50%;background:var(--ink);border:2px solid var(--gold);display:grid;place-items:center;font-weight:800;font-size:13px;color:var(--gold)}
.top b{display:block;font-size:15px}.top span{font-size:12px;color:#7f91a4}
.feed{overflow:hidden;padding:10px 10px 6px;display:flex;flex-direction:column;justify-content:flex-end;gap:6px}
.m{max-width:88%;padding:7px 11px;border-radius:14px;background:#182533;align-self:flex-start;white-space:pre-line;animation:pop .28s ease-out both;font-size:13.5px}
.m.me{align-self:flex-end;background:#2b5278}
.m.wait{color:#9fb0c0;font-style:italic}
.m a{color:#6ab3f3;text-decoration:underline;text-underline-offset:2px;border-radius:4px;transition:background .2s}
.m a.tap{background:#6ab3f355;outline:2px solid var(--gold)}
.m.removed{color:#9fb0c0}
.kb{align-self:flex-start;width:88%;display:grid;grid-template-columns:1fr 1fr;gap:4px;animation:pop .28s ease-out both}
.kb i{font-style:normal;display:grid;place-items:center;min-height:34px;padding:4px 6px;border-radius:8px;background:#2b3a4a;color:#fff;font-size:12.5px;font-weight:600;text-align:center;transition:transform .15s,filter .15s}
.kb i.full{grid-column:1/-1}
.kb i.ok{background:#3a9a5b}.kb i.pr{background:#3a77c2}.kb i.no{background:#b3372f}
.kb i.tap{transform:scale(.94);filter:brightness(1.35);outline:2px solid var(--gold)}
.voice{display:flex;align-items:center;gap:8px;min-width:180px}
.voice .pl{width:30px;height:30px;border-radius:50%;background:#fff;display:grid;place-items:center;flex:none}
.voice .pl:after{content:"";border-left:9px solid #2b5278;border-block:6px solid transparent;margin-left:3px}
.wave{display:flex;gap:2px;align-items:center;height:22px;flex:1}
.wave s{display:block;width:3px;background:#a9c6e3;border-radius:2px}
.bar{display:flex;align-items:center;gap:8px;padding:8px 10px 14px;background:#17212b}
.bar div{flex:1;height:36px;border-radius:18px;background:#0e1621;color:#6d7f90;padding:0 14px;display:flex;align-items:center;font-size:14px;overflow:hidden;white-space:nowrap}
.mic{width:36px;height:36px;border-radius:50%;background:#3a77c2;display:grid;place-items:center;flex:none}
.mic:before{content:"";width:8px;height:14px;border:2px solid #fff;border-radius:6px}
.mic.on{background:#b3372f;animation:pulse 1s infinite}
/* in-app browser for the preview link */
.web{position:absolute;inset:0;background:var(--paper);color:var(--ink);display:grid;grid-template-rows:auto 1fr;transform:translateX(102%);transition:transform .45s cubic-bezier(.2,.7,.2,1);z-index:3;font-family:Inter,system-ui,sans-serif}
.web.open{transform:none}
.wbar{display:flex;align-items:center;gap:8px;padding:16px 12px 10px;background:#fff;border-bottom:1px solid var(--line);font-size:12px}
.wbar .x{font-size:16px;color:var(--muted);width:24px;height:24px;display:grid;place-items:center;border-radius:50%;transition:transform .15s,background .15s}
.wbar .x.tap{transform:scale(.85);background:#b48a4944;color:var(--ink)}
.wbar .url{flex:1;background:#f1ece2;border-radius:10px;padding:6px 10px;color:#44505f;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.wview{overflow:hidden;position:relative}
.wpage{transition:transform 2.4s cubic-bezier(.45,.05,.3,1)}
.wnav{display:flex;justify-content:space-between;align-items:center;padding:10px 16px;background:var(--paper);border-bottom:1px solid var(--line);font-weight:800;font-size:13px;letter-spacing:.06em}
.wnav i{font-style:normal;color:var(--gold)}
.wnote{margin:0;background:#fff3cd;color:#6b5414;font-size:10.5px;text-align:center;padding:5px}
.whero{background:linear-gradient(135deg,#0b1120,#172033 60%,#1e4c86);color:#fff;padding:22px 20px 24px}
.whero h4{font:500 21px/1.12 Georgia,serif;margin:0 0 10px}
.whero p{font-size:11.5px;color:#cfd8e4;margin:0 0 10px}
.whero small{font-size:10.5px;text-decoration:underline}
.wbody{padding:16px 20px}
.wbody .chip{background:#fff3cd;border:1px solid #f0dfad;border-radius:6px;font-size:10px;padding:5px 8px;margin-bottom:12px;color:#6b5414}
.wbody p{font-size:11.5px;line-height:1.55;margin:0 0 10px}
.wbody h5{font-size:14px;margin:14px 0 6px}
.lines span{display:block;height:7px;border-radius:4px;background:#e4ddd0;margin:0 0 6px}
.wcheck{background:#fff;border:1px solid var(--line);border-radius:10px;padding:10px 12px;font-size:11px;margin:12px 0}
.wli{background:var(--sand);border:1px solid var(--line);border-radius:10px;padding:12px;margin:12px 0}
.wli .eb{font-size:9px;font-weight:900;letter-spacing:.14em;color:var(--gold)}
.wli h5{margin:4px 0 6px}
.wli pre{white-space:pre-wrap;font:11px/1.5 Inter,system-ui,sans-serif;margin:0 0 10px}
.wli b{display:inline-block;background:var(--ink);color:#fff;font-size:11px;border-radius:999px;padding:7px 12px;transition:transform .15s,background .2s}
.wli b.tap{transform:scale(.93);background:#2a8a55}
.wli em{display:inline-block;font-style:normal;font-size:11px;border:1px solid var(--line);border-radius:999px;padding:6px 10px;margin-left:4px;background:#fff}
.wauthor{display:flex;gap:10px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:10px;padding:10px;font-size:11px}
.wauthor span{width:34px;height:34px;border-radius:50%;background:var(--ink);color:var(--gold);display:grid;place-items:center;font-weight:800;flex:none}
.toast{position:absolute;left:50%;bottom:24px;transform:translate(-50%,20px);opacity:0;background:var(--ink);color:#fff;font-size:12px;padding:8px 14px;border-radius:999px;transition:.3s;z-index:4;white-space:nowrap}
.toast.on{opacity:1;transform:translate(-50%,0)}
.ctl{display:flex;gap:8px;align-items:center;width:min(380px,100%)}
.ctl button{all:unset;box-sizing:border-box;min-height:44px;padding:0 16px;border:2px solid var(--ink);border-radius:999px;font-weight:700;cursor:pointer;display:grid;place-items:center}
.ctl .prog{flex:1;height:6px;background:var(--line);border-radius:3px;overflow:hidden}
.ctl .prog span{display:block;height:100%;width:0;background:var(--gold)}
.cap{font-weight:700;font-size:17px;line-height:1.35;text-align:center;min-height:2.7em;max-width:380px}
.note{font-size:14px;color:var(--muted)}
@keyframes pop{from{opacity:0;transform:translateY(8px)}}
@keyframes pulse{50%{box-shadow:0 0 0 6px #b3372f55}}
.soft{background:#fff;border-block:1px solid var(--line)}
.steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.steps div{background:var(--sand);border-radius:12px;padding:16px 18px}
.steps em{display:block;font-style:normal;font-size:12px;font-weight:900;letter-spacing:.12em;text-transform:uppercase;color:var(--gold);margin-bottom:4px}
.steps p{font-size:15px;margin:0}
.btns{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.btns div{background:#fff;border:1px solid var(--line);border-radius:12px;padding:16px 18px;display:grid;grid-template-columns:auto 1fr;gap:4px 14px;align-items:start}
.btns b{grid-row:span 2;display:grid;place-items:center;min-width:130px;min-height:40px;padding:0 12px;border-radius:8px;color:#fff;font-size:15px}
.btns p{margin:0;font-size:15px}
.two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:clamp(24px,4vw,56px)}
.say{background:var(--ink);color:#fff;border-radius:12px;padding:14px 18px;margin:10px 0;font-size:16px}
.say small{display:block;font-size:12px;font-weight:900;letter-spacing:.12em;text-transform:uppercase;color:var(--gold);margin-bottom:2px}
.dark{background:linear-gradient(135deg,#0b1120,#172033 60%,#1e4c86);color:#fff}
.dark .lead{color:#c9d2de}
.dark li{margin-bottom:8px}
dl{display:grid;grid-template-columns:max-content 1fr;gap:8px 18px;margin:0}
dt{font-family:ui-monospace,Consolas,monospace;font-weight:700;color:var(--gold)}dd{margin:0;color:#dbe2ec}
footer{color:var(--muted);font-size:14px;text-align:center;padding:24px}
@media(max-width:900px){.hero,.two{grid-template-columns:minmax(0,1fr)}.steps{grid-template-columns:1fr 1fr}}
@media(max-width:560px){.btns,.steps{grid-template-columns:minmax(0,1fr)}.btns div{grid-template-columns:minmax(0,1fr)}.btns b{grid-row:auto;justify-self:start}dl{grid-template-columns:minmax(0,1fr)}dt{margin-top:8px}}
@media(prefers-reduced-motion:reduce){.m,.kb{animation:none}.mic.on{animation:none}.web,.wpage{transition:none}}
</style>
</head>
<body>

<section class="band">
  <div class="wrap hero">
    <div>
      <div class="eyebrow">DeVisIT Insights</div>
      <h1><?= $f ?>, your editorial assistant on Telegram</h1>
      <p class="lead">It suggests topics, writes articles in your voice, and publishes them on devisit.de in German, but only when you say so.</p>
      <p>The phone shows the main flows. Tap a chapter to play it on its own.</p>
      <ul class="chap" id="chap"></ul>
      <p style="margin-top:22px"><a class="btn" href="<?= View::e($botUrl) ?>">Open @<?= View::e($bot) ?></a></p>
    </div>
    <div class="stage">
      <div class="phone" aria-label="Animated demo of the chat">
        <div class="scr">
          <div class="top"><div class="av"><?= View::e($initials) ?></div><div><b>DeVisIT Editorial</b><span>bot</span></div></div>
          <div class="feed" id="feed" aria-live="polite"></div>
          <div class="bar"><div id="input">Message</div><span class="mic" id="mic"></span></div>
          <div class="web" id="web" aria-hidden="true">
            <div class="wbar"><span class="x" id="wclose">✕</span><span class="url">devisit.de/assistant/preview/…</span></div>
            <div class="wview"><div class="wpage" id="wpage">
              <div class="wnav">MENTAL<i>X</i><span style="font-weight:600;letter-spacing:0;color:#5f6878">Insights</span></div>
              <p class="wnote">Preview: this article is not published yet.</p>
              <div class="whero"><h4 id="wtitle"></h4><p id="wlead"></p><small><?= View::e($author['name']) ?></small></div>
              <div class="wbody">
                <div class="chip">Preview · version 1 · Draft, not published</div>
                <div id="wparas"></div>
                <h5>Why it matters now</h5>
                <div class="lines"><span></span><span style="width:92%"></span><span style="width:96%"></span><span style="width:70%"></span></div>
                <h5>Frequently asked questions</h5>
                <div class="lines"><span style="width:88%"></span><span></span><span style="width:64%"></span></div>
                <div class="wcheck"><b>Please check</b><br>No issues found in the fact check.</div>
                <div class="wli" id="wli"><div class="eb">LINKEDIN</div><h5>Suggested LinkedIn post</h5><pre id="wlitext"></pre><b id="wcopy">Copy to clipboard</b><em>Open LinkedIn</em></div>
                <div class="wauthor"><span><?= View::e($initials) ?></span><div><b><?= View::e($author['name']) ?></b><br><?= View::e($author['role']) ?></div></div>
                <div style="height:80px"></div>
              </div>
            </div></div>
            <div class="toast" id="toast">Copied to clipboard</div>
          </div>
        </div>
      </div>
      <div class="cap" id="cap"></div>
      <div class="ctl"><button id="play" type="button">Pause</button><div class="prog"><span id="prog"></span></div><button id="next" type="button">Next</button></div>
      <div class="note">Demo with example content</div>
    </div>
  </div>
</section>

<section class="band soft">
  <div class="wrap">
    <h2>What happens when</h2>
    <div class="steps">
      <div><em>Mondays, 8:00</em><h3>Radar question</h3><p>A current news item from your field with one question. Answer in a sentence or two, by text or voice. Your view feeds into future articles.</p></div>
      <div><em>Whenever you like</em><h3>/topics</h3><p>Three ideas that fit your topics and are not on the site yet. Tap one to start a draft.</p></div>
      <div><em>After 1–2 minutes</em><h3>Draft</h3><p>The start of the article, a link to the full preview, the fact check and a LinkedIn post with a copy button.</p></div>
      <div><em>Your decision</em><h3>Publish</h3><p>Only your tap on Publish puts it on devisit.de.</p></div>
    </div>
  </div>
</section>

<section class="band">
  <div class="wrap">
    <h2>Your buttons on a draft</h2>
    <div class="btns">
      <div><b style="background:#3a9a5b">✓ Publish</b><p>Live on devisit.de at once. You get the link and the LinkedIn post.</p></div>
      <div><b style="background:#3a77c2">✎ Change</b><p>Then write or say what should change. You get a new version (v2, v3, …).</p></div>
      <div><b style="background:#56616b">↻ Rewrite</b><p>A fresh start: new opening and structure, same core message.</p></div>
      <div><b style="background:#b3372f">✕ Discard</b><p>The draft is set aside and does not come back.</p></div>
    </div>
  </div>
</section>

<section class="band soft">
  <div class="wrap two">
    <div>
      <h2>The preview link</h2>
      <p>Every draft has a link to a private preview. It looks exactly like the article will look on devisit.de, with the author box at the end. Only people with the link can open it, and search engines ignore it.</p>
      <p>At the very bottom you find the <b>suggested LinkedIn post</b>. <b>Copy to clipboard</b> copies it in one tap; <b>Open LinkedIn</b> starts a new post where you paste it. Add the article link once it is published.</p>
      <h2 style="margin-top:28px">Change by text or voice</h2>
      <p>You never edit the text yourself. Say what should be different and the assistant writes a new version. Hold the microphone, speak, release: it shows what it understood first.</p>
    </div>
    <div>
      <div class="say"><small>Free description</small><?= View::e($examples['edit']) ?></div>
      <div class="say"><small>Exact instruction</small>Replace the first sentence with: “Trust is designed, not launched.”</div>
      <div class="say"><small>Tone</small>Fewer technical terms, this is for ministers and board members.</div>
      <p class="note">Examples</p>
    </div>
  </div>
</section>

<section class="band dark">
  <div class="wrap two">
    <div>
      <h2>Commands</h2>
      <p class="lead">Via the menu button at the bottom left of the chat, or just type them.</p>
      <dl>
        <dt>/topics</dt><dd>Three article ideas</dd>
        <dt>/drafts</dt><dd>Your open drafts with their buttons</dd>
        <dt>/interview</dt><dd>Questions so the texts match your voice</dd>
        <dt>/radar</dt><dd>This week's radar question now</dd>
        <dt>/source</dt><dd>Share a link: a news site becomes a radar source, an article goes into your knowledge graph</dd>
        <dt>/sources</dt><dd>All sources, one message each with its own Remove button</dd>
        <dt>/sample</dt><dd>Paste one of your texts as a style reference</dd>
        <dt>/seo</dt><dd>What people search for, and which article should answer it</dd>
        <dt>/stats</dt><dd>Website statistics of the last 7 days</dd>
        <dt>/knowledge</dt><dd>What the assistant knows about you</dd>
        <dt>/pause</dt><dd>Monday questions off, /pause again turns them on</dd>
        <dt>/help</dt><dd>Short help in the chat</dd>
      </dl>
    </div>
    <div>
      <h2>Good to know</h2>
      <ul style="padding-left:20px;margin:0">
        <li>Nothing appears on the website without your tap on Publish.</li>
        <li>Voice messages work everywhere: German or English.</li>
        <li>Send any link straight into the chat: the assistant files it as a radar source or as reading for your knowledge graph.</li>
        <li>Every Monday you also get the website statistics: visitors, top 10 pages, countries and search terms, each with the month so far.</li>
        <li>Your articles link to your author page: <a style="color:var(--gold)" href="<?= View::e($authorUrl) ?>"><?= View::e(preg_replace('#^https?://#', '', $authorUrl)) ?></a></li>
        <li>If you do nothing, nothing happens. Open drafts wait; /drafts shows them again.</li>
      </ul>
    </div>
  </div>
</section>
<footer>This page is private and not listed on the website. · <a href="<?= View::e($siteUrl) ?>">devisit.de</a></footer>

<script>
{
const EX=<?= $js($examples) ?>, SITE='devisit.de'
const $=id=>document.getElementById(id)
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c])

$('wtitle').textContent=EX.title
$('wlead').textContent=EX.lead
$('wparas').innerHTML=EX.para.map(p=>`<p>${esc(p)}</p>`).join('')
$('wlitext').textContent=EX.linkedin

const draft=v=>`Draft v${v}: ${EX.title}\n(1,240 words · category: Digitalisierung)\n\n${EX.para[0]} …\n\nFull article: <a>${SITE}/assistant/preview/…</a>\n\nFact check: no issues found`
const DRAFT_KB=[['✓  Publish','ok'],['✎  Change','pr'],['↻  Rewrite',''],['✕  Discard','no']]
// The preview walk-through: tap the link, read, scroll to the LinkedIn post, copy it, back to the chat.
const PREVIEW=[
  ['pause',1400,'Now you would tap the preview link …'],
  ['link',null,'… so let’s do that.'],
  ['web','open','The full article opens, exactly as it will look on devisit.de.'],
  ['pause',1800],
  ['scroll','mid','Scroll down: the whole text, the FAQ and the fact check.'],
  ['pause',1400],
  ['scroll','wli','At the very bottom: the suggested LinkedIn post.'],
  ['pause',1000],
  ['webtap','wcopy','One tap on “Copy to clipboard” …'],
  ['toast','Copied to clipboard','… and the post is ready to paste into LinkedIn.'],
  ['pause',1800],
  ['web','close','Close the preview: back in the chat.'],
  ['pause',1800,'Now decide with the four buttons.']]

const CH=[
 {t:'Choose a topic',s:'Ideas, draft, preview link',steps:[
  ['type','/topics','You type /topics.'],
  ['me','/topics'],
  ['wait','Looking for topics …'],
  ['bot',EX.topics.join('\n\n'),'Three ideas with a short reason.'],
  ['kb',[['✎  Topic 1','pr'],['✎  Topic 2','pr'],['✎  Topic 3','pr full']]],
  ['tap','✎  Topic 1','A tap on “Topic 1”.'],
  ['wait','Writing the draft (about 1–2 minutes) …','The assistant writes, this takes one to two minutes.'],
  ['bot',draft(1),'The draft arrives with a link to the full preview.'],
  ['kb',DRAFT_KB],
  ...PREVIEW]},
 {t:'Change by text',s:'Say what should change',steps:[
  ['bot',draft(1)],['kb',DRAFT_KB],
  ['tap','✎  Change','Tap “Change”.'],
  ['bot','What should I change? Just describe it, e.g. “shorter intro, add an example”.'],
  ['type',EX.edit,'You write what should be different.'],
  ['me',EX.edit],
  ['wait','Revising the draft …'],
  ['bot',draft(2),'Version 2, again with all buttons.'],['kb',DRAFT_KB],['pause',1800]]},
 {t:'Change by voice',s:'Hold the microphone, speak',steps:[
  ['bot',draft(2)],['kb',DRAFT_KB],
  ['tap','✎  Change','“Change” again, this time by voice.'],
  ['bot','What should I change? Just describe it …'],
  ['mic',2200,'Hold the microphone and speak.'],
  ['voice','0:08'],
  ['wait','Listening …'],
  ['bot',`Understood: “${EX.voice}”`,'It shows what it understood.'],
  ['wait','Revising the draft …'],
  ['bot',draft(3),'Version 3.'],['kb',DRAFT_KB],['pause',1800]]},
 {t:'Publish',s:'Live at once',steps:[
  ['bot',draft(3)],['kb',DRAFT_KB],
  ['tap','✓  Publish','Only this tap puts the article online.'],
  ['bot',`Live: <a>${SITE}/aktuelles/${EX.slug}</a>`,'The article is live at once.'],
  ['bot',`Suggested LinkedIn post:\n\n${EX.linkedin}`,'Plus the LinkedIn post to copy.'],
  ['pause',2600]]},
 {t:'Monday radar',s:'Answer briefly, that is all',steps:[
  ['bot',EX.radar+'\n\nJust reply, or ask for a short briefing below.','On Mondays: one question about current news.'],
  ['kb',[['≡  Briefing','pr'],['−  Not relevant','']]],
  ['type',EX.answer,'Reply in a sentence or two.'],
  ['me',EX.answer],
  ['wait','Thanks, noting that …'],
  ['bot','Thanks, it is in your knowledge graph.','Your answer is stored and used in future articles.'],
  ['kb',[['→  Turn into an article','pr full']]],
  ['pause',2400,'On request it becomes an article right away.']]},
 {t:'Share a source',s:'/source, /sources, remove',steps:[
  ['type','/source '+EX.source,'Found a good news site? Send it with /source.'],
  ['me','/source '+EX.source],
  ['wait','Checking the link …'],
  ['bot',`Added as radar source: ${EX.sourceName}\nIt is read every Monday.`,'News sites become radar sources; single articles go into your knowledge graph.'],
  ['type','/sources','/sources shows everything the radar reads.'],
  ['me','/sources'],
  ['bot','Radar sources (3). Each has its own button.'],
  ['bot',`1. ${EX.sourceName} · added by you\n<a>${EX.source.replace(/^https?:\/\//,'')}</a>`],
  ['kb',[['✕  Remove','no full']]],
  ['bot','2. Hacker News: identity · researched\n<a>hn.algolia.com/…</a>'],
  ['kb',[['✕  Remove','no full']]],
  ['tap','✕  Remove','One message per source, with a link and its own Remove button.'],
  ['removed','✕ Removed: Hacker News: identity','The message turns into “Removed”, the others stay.'],
  ['pause',2200]]},
 {t:'Weekly statistics',s:'Visitors, pages, countries, search',steps:[
  ['bot','DeVisIT website, week 07 Dec – 13 Dec 2026\n\nDecember so far: 412 visitors · 1,036 page views\nVisitors: 188 (+12 % vs. previous week)\nPage views: 471','Every Monday: the numbers, with the month so far on top.'],
  ['bot','December so far: 31 different pages viewed\nTop 10 pages (visitors · views)\n1. Home · 96 · 140\n2. '+EX.title.slice(0,30)+'… · 41 · 52\n3. Services · 27 · 33\n…','Then the top 10 pages.'],
  ['bot','December so far: visitors from 23 countries\n🇩🇪 Germany: 71\n🇦🇹 Austria: 9\n🇨🇭 Switzerland: 6\n…','Then the countries.'],
  ['bot','December so far: 64 visitors from search engines\nSearch terms (clicks · impressions)\n1. digital identity operating model · 6 · 120\n…','And what people searched for.'],
  ['pause',2600,'/stats shows the same at any time.']]},
]

$('chap').innerHTML=CH.map((c,i)=>`<li><button type="button" data-i="${i}"><span class="n">${i+1}</span><span>${esc(c.t)}<small>${esc(c.s)}</small></span></button></li>`).join('')

const feed=$('feed'),input=$('input'),mic=$('mic'),cap=$('cap'),prog=$('prog'),playB=$('play'),web=$('web'),wpage=$('wpage'),toast=$('toast')
const reduce=matchMedia('(prefers-reduced-motion: reduce)').matches
let ch=0,step=0,timer=null,playing=true

function add(html,cls){const d=document.createElement('div');d.className=cls;d.innerHTML=html;feed.append(d);while(feed.children.length>9)feed.firstChild.remove();return d}
const botHtml=t=>esc(t).replace(/&lt;a&gt;(.*?)&lt;\/a&gt;/g,'<a>$1</a>')
function resetPage(){wpage.style.transition='none';wpage.style.transform='';$('wcopy').textContent='Copy to clipboard';$('wcopy').classList.remove('tap');$('wclose').classList.remove('tap');wpage.offsetHeight;wpage.style.transition=''}
function resetWeb(){web.classList.remove('open');toast.classList.remove('on');resetPage()}

function run(s){
  const [k,p,c]=s
  if(c)cap.textContent=c
  switch(k){
    case 'me':input.textContent='Message';add(esc(p),'m me');return 700
    case 'bot':add(botHtml(p),'m');return 1300+Math.min(p.length*11,1600)
    case 'wait':add(esc(p),'m wait');return 1500
    case 'kb':add(p.map(([t,c])=>`<i class="${c}">${esc(t)}</i>`).join(''),'kb');return 900
    case 'tap':{const b=[...feed.querySelectorAll('.kb i')].reverse().find(x=>x.textContent===p);if(b)b.classList.add('tap');return 1100}
    case 'removed':{const k=[...feed.querySelectorAll('.kb')].at(-1);if(k){const msg=k.previousElementSibling;if(msg){msg.textContent=p;msg.classList.add('removed')}k.remove()}return 1400}
    case 'link':{const a=[...feed.querySelectorAll('.m a')].at(-1);if(a)a.classList.add('tap');return 900}
    case 'web':
      if(p==='open'){web.classList.add('open');return 900}
      $('wclose').classList.add('tap')
      setTimeout(()=>{web.classList.remove('open');feed.querySelectorAll('.m a.tap').forEach(a=>a.classList.remove('tap'))},350)
      setTimeout(resetPage,900)
      return 1000
    case 'scroll':{const view=wpage.parentElement.clientHeight,max=wpage.scrollHeight-view,y=p==='mid'?wpage.scrollHeight*.42:$(p).offsetTop-40;wpage.style.transform=`translateY(${-Math.max(0,Math.min(max,y))}px)`;return reduce?600:2500}
    case 'webtap':$(p).classList.add('tap');setTimeout(()=>{$(p).textContent='Copied ✓'},250);return 700
    case 'toast':toast.textContent=p;toast.classList.add('on');setTimeout(()=>toast.classList.remove('on'),1800);return 900
    case 'type':{if(reduce){input.textContent=p;return 900}let i=0;const t=setInterval(()=>{input.textContent=p.slice(0,++i);if(i>=p.length)clearInterval(t)},26);return p.length*26+500}
    case 'mic':mic.classList.add('on');input.textContent='Recording …';setTimeout(()=>{mic.classList.remove('on');input.textContent='Message'},p);return p+200
    case 'voice':add(`<div class="voice"><span class="pl"></span><span class="wave">${Array.from({length:24},(_,i)=>`<s style="height:${6+Math.round(Math.abs(Math.sin(i*1.7))*14)}px"></s>`).join('')}</span><span>${esc(p)}</span></div>`,'m me');return 900
    case 'pause':return p
  }
  return 600
}
function show(){
  document.querySelectorAll('#chap button').forEach((b,i)=>b.setAttribute('aria-current',i===ch))
  prog.style.width=((ch+step/CH[ch].steps.length)/CH.length*100)+'%'
}
function tick(){
  clearTimeout(timer)
  if(!playing)return
  if(step>=CH[ch].steps.length){start((ch+1)%CH.length);return}
  const d=run(CH[ch].steps[step++]);show()
  timer=setTimeout(tick,d)
}
function start(i){clearTimeout(timer);ch=i;step=0;feed.innerHTML='';input.textContent='Message';resetWeb();cap.textContent=CH[i].t;show();timer=setTimeout(tick,500)}

$('chap').addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;playing=true;playB.textContent='Pause';start(+b.dataset.i)})
playB.addEventListener('click',()=>{playing=!playing;playB.textContent=playing?'Pause':'Play';if(playing)tick();else clearTimeout(timer)})
$('next').addEventListener('click',()=>{playing=true;playB.textContent='Pause';start((ch+1)%CH.length)})
start(0)
}
</script>
</body>
</html>
