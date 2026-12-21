<?php
/** @var array $author @var array $others */
$e = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$first = $author['first'];
$demo = '/studio?demo=1&tour=1&author=' . rawurlencode($author['key']);
$css = '/assets/studio/studio.css?v=' . @filemtime(dirname(__DIR__, 2) . '/public/assets/studio/studio.css');
$colleague = $others[0] ?? 'your colleague';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#10203a">
<title>Your DeVisIT Studio · <?= $e($first) ?></title>
<link rel="icon" type="image/png" href="/assets/studio/icon-192.png">
<link rel="stylesheet" href="<?= $e($css) ?>">
<style>
body{background:var(--paper)}
.g-hero{background:radial-gradient(circle at 85% 0%,rgba(180,138,73,.35),transparent 42%),linear-gradient(135deg,#0d1a30,#16294a 60%,#1e4c86);color:#fff}
.g-wrap{max-width:1180px;margin:0 auto;padding:56px 24px}
.g-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:56px;align-items:center}
.g-hero h1{font-size:clamp(36px,5vw,60px);line-height:1.02;letter-spacing:-.045em;margin:14px 0 16px}
.g-hero p{font-size:19px;color:rgba(255,255,255,.8);max-width:560px}
.g-hero .eyebrow{color:#d2ab6a}
.g-pills{display:flex;flex-wrap:wrap;gap:8px;margin-top:22px}
.g-pills span{padding:7px 12px;border-radius:99px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);font-size:14px;font-weight:650}
.phone{position:relative;width:min(380px,100%);aspect-ratio:9/18.6;margin:0 auto;border-radius:46px;background:#0a0f1a;padding:12px;box-shadow:0 40px 90px rgba(0,0,0,.45),inset 0 0 0 2px rgba(255,255,255,.08)}
.phone:before{content:"";position:absolute;top:20px;left:50%;transform:translateX(-50%);width:96px;height:26px;border-radius:20px;background:#0a0f1a;z-index:2}
.phone iframe{width:100%;height:100%;border:0;border-radius:36px;background:#fbf9f4}
.phone-note{text-align:center;font-size:13px;color:rgba(255,255,255,.65);margin-top:14px}
.g-sec{max-width:880px;margin:0 auto;padding:56px 24px 8px}
.g-sec h2{font-size:clamp(28px,3.4vw,40px);letter-spacing:-.035em;margin:8px 0 14px}
.g-sec>p{font-size:18px;color:var(--muted);margin:0 0 18px}
.g-cards{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}
.g-cards .card h3{font-size:18px}
.g-cards .card p{color:var(--muted);font-size:15.5px}
.g-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 14px}
.g-tabs button{border:1px solid var(--line);background:var(--white);border-radius:99px;padding:9px 16px;font-weight:750;cursor:pointer}
.g-tabs button.on{background:var(--ink);color:#fff;border-color:var(--ink)}
.g-steps li{font-size:16.5px}
.g-mem{display:grid;gap:10px;margin:0;padding:0;list-style:none}
.g-mem li{display:flex;gap:12px;align-items:flex-start;background:var(--white);border:1px solid var(--line);border-radius:14px;padding:12px 14px}
.g-mem code{font:700 14px ui-monospace,Consolas,monospace;color:var(--gold2);background:#f5ead6;border-radius:8px;padding:2px 7px;white-space:nowrap}
.g-faq details{background:var(--white);border:1px solid var(--line);border-radius:14px;padding:14px 16px;margin:0 0 10px}
.g-faq summary{font-weight:750;cursor:pointer}
.g-faq p{color:var(--muted);margin:10px 0 0}
.g-foot{max-width:880px;margin:40px auto 0;padding:28px 24px 60px;color:var(--muted);font-size:14px;border-top:1px solid var(--line)}
.mobile-demo{display:none}
.g-ex{margin:6px 0 0;padding-left:18px;color:var(--ink2);line-height:1.7;font-size:15.5px}
@media(max-width:900px){.g-grid{grid-template-columns:1fr}.g-cards{grid-template-columns:1fr}.phone-col{display:none}.mobile-demo{display:inline-flex}}
</style>
</head>
<body>
<header class="g-hero"><div class="g-wrap g-grid">
  <div>
    <p class="eyebrow">DeVisIT Studio · for <?= $e($first) ?></p>
    <h1>Your editorial assistant, as an app on your phone.</h1>
    <p>The same assistant as the Telegram bot, without Telegram: topics, drafts in your voice, your weekly radar question and your website numbers. Installed with two taps, no password, and your data stays on devisit.de.</p>
    <div class="g-pills"><span>No login</span><span>Voice everywhere</span><span>German articles</span><span>Nothing goes live without your tap</span></div>
    <p style="margin-top:22px"><a class="btn gold mobile-demo" href="<?= $e($demo) ?>">▶ Watch the demo</a></p>
  </div>
  <div class="phone-col"><div class="phone"><iframe src="<?= $e($demo) ?>" title="DeVisIT Studio demo" loading="lazy"></iframe></div>
    <p class="phone-note">Live demo with sample data. It plays by itself; you can also tap around.</p></div>
</div></header>

<section class="g-sec">
  <p class="eyebrow">Getting started</p>
  <h2>One link, one tap, done.</h2>
  <p>You received a personal access link. Open it once <strong>on each device</strong> you want to use (phone, tablet, computer); after that you never need it again, because each device stays signed in for a year (until you sign out). Put the Studio on your home screen like this:</p>
  <div class="g-tabs" role="tablist"><button class="on" data-os="ios">iPhone</button><button data-os="android">Android</button><button data-os="pc">Computer</button></div>
  <div class="card" data-pane="ios"><ol class="steps g-steps"><li>Open the link in <strong>Safari</strong>, but do <strong>not</strong> tap the button yet.</li><li>Tap <strong>Share</strong> (square with an arrow), then <strong>“Add to Home Screen”</strong>.</li><li>Open the new <strong>Studio</strong> icon and tap “Open my Studio” there. The app is now signed in. (The iPhone keeps home screen apps separate from Safari, so this order matters.)</li><li>In the app, Settings → <strong>Notifications</strong> on, so you see the Monday question.</li></ol></div>
  <div class="card" data-pane="android" hidden><ol class="steps g-steps"><li>Open the link in <strong>Chrome</strong> and tap “Open my Studio”.</li><li>Tap <strong>“Install”</strong> when Chrome offers it, or menu ⋮ → <strong>“Install app”</strong>.</li><li>Open the Studio from its icon and switch on Notifications in Settings.</li></ol></div>
  <div class="card" data-pane="pc" hidden><ol class="steps g-steps"><li>Open your access link on the computer and click “Open my Studio”.</li><li>Link not at hand? In the Studio on your phone: Settings → <strong>“Connect a device”</strong> shows a code; type it on <strong>devisit.de/studio</strong>.</li><li>In Chrome or Edge, the install icon in the address bar puts it on your desktop. Reading and changing drafts is most comfortable here.</li></ol></div>
</section>

<section class="g-sec">
  <p class="eyebrow">What you can do</p>
  <h2>Everything from the bot, with more room.</h2>
  <div class="g-cards">
    <div class="card"><h3>Topics and drafts</h3><p>“New topic ideas” gives three suggestions that fit your field. Tap one and the draft arrives after 1–2 minutes, laid out like the real article.</p></div>
    <div class="card"><h3>Change by voice</h3><p>Select a passage, tap Change and say what should be different. Every text box has a microphone: German or English.</p></div>
    <div class="card"><h3>Publish with one tap</h3><p>It goes live on devisit.de/aktuelles at once. Your LinkedIn post is ready to copy. Nothing appears without your tap.</p></div>
    <div class="card"><h3>Monday radar</h3><p>One question about current news from your sources. One or two sentences are enough; ask for a private briefing or turn it into an article.</p></div>
    <div class="card"><h3>Your website numbers</h3><p>Visitors, top pages, countries and where visitors came from, as charts. 7, 30 or 90 days, with this month so far.</p></div>
    <div class="card"><h3>Sources</h3><p>Add a news site or a single article with its link. Remove any source with one tap. The Monday question follows what is new there.</p></div>
  </div>
</section>

<section class="g-sec">
  <p class="eyebrow">How it learns</p>
  <h2>A memory that you can see and correct.</h2>
  <p>The Studio builds a memory of your field and your views, and every article draws on it. It grows through:</p>
  <ul class="g-mem">
    <li><code>Interview</code><span>a few questions about your positions, your readers and your way of writing</span></li>
    <li><code>Radar</code><span>your answers to the Monday question</span></li>
    <li><code>Sources</code><span>the news sites and articles you share</span></li>
    <li><code>Your texts</code><span>LinkedIn posts or articles you paste as style samples</span></li>
    <li><code>Published</code><span>every article you approve</span></li>
  </ul>
  <p style="margin-top:16px">Under <strong>Memory</strong> you see all of it: your author profile, every concept with your stance and experience. Correct a line or delete it, and the next draft follows.</p>
</section>

<section class="g-sec">
  <p class="eyebrow">✦ Ask the Studio</p>
  <h2>Make it yours, just by saying it.</h2>
  <div class="g-cards">
    <div class="card"><h3>Explains everything</h3><p>The ✦ button at the top opens a small chat. Ask “how do I publish?” or “where are my sources?” and it explains or takes you there.</p></div>
    <div class="card"><h3>Your own look</h3><p>“Bigger text”, “dark mode”, “radar question first”: it changes your Studio at once. Only you see it, and <strong>one tap undoes it</strong>; earlier versions stay available.</p></div>
    <div class="card"><h3>Ideas from <?= $e($colleague) ?></h3><p>When <?= $e($colleague) ?> changes the look of the Studio, it appears as an idea in your Settings. Preview it with your own data, keep it or go back.</p></div>
    <div class="card"><h3>Website texts</h3><p>“Make the home page intro shorter”: it shows old and new text side by side. Only after you tap Apply does it go live. Undo brings the old text back.</p></div>
  </div>
</section>

<section class="g-sec">
  <p class="eyebrow">Try saying</p>
  <h2>Examples for the ✦ button</h2>
  <p>Tap ✦, then type or speak. Changes to your look apply at once and come back with one tap; website texts only change after you tap Apply.</p>
  <div class="g-cards">
    <div class="card"><h3>Your look</h3><ul class="g-ex"><li>“Make the text bigger.”</li><li>“Dark mode, please.”</li><li>“Put the radar question first on Home.”</li><li>“Hide the interview card.”</li><li>“Open the Studio on the Write tab.”</li><li>“Use a blue accent instead of gold.”</li><li>“Go back to how it was.”</li></ul></div>
    <div class="card"><h3>Website texts</h3><ul class="g-ex"><li>“Make the intro on the home page shorter.”</li><li>“Rewrite the about text more personally.”</li><li>“Mention Dortmund in the services intro.”</li><li>“Fix the typo in the contact page heading.”</li></ul><p class="small" style="margin-top:8px">English goes live after Apply, Arabic follows automatically. Design and layout stay as they are.</p></div>
    <div class="card"><h3>How does it work?</h3><ul class="g-ex"><li>“How do I publish?”</li><li>“Where are my sources?”</li><li>“How do I connect my laptop?”</li><li>“What do you know about me?”</li></ul></div>
    <div class="card"><h3>Good to know</h3><ul class="g-ex"><li>Your look is only yours; your colleague sees it as an idea.</li><li>Every look is saved: Settings → Your look → earlier versions.</li><li>Every website change can be undone in Settings.</li></ul></div>
  </div>
</section>

<section class="g-sec">
  <p class="eyebrow">Your data</p>
  <h2>Why the Studio, if you do not want Telegram.</h2>
  <div class="card"><ul style="margin:0;padding-left:20px;color:var(--ink2);line-height:1.7">
    <li>Drafts, memory and statistics are stored on devisit.de, not with a messenger.</li>
    <li>Only the writing requests go to the AI service (OpenAI; data sent through its API is not used for training).</li>
    <li>Voice recordings become text and are not kept.</li>
    <li>Notifications carry no content: your phone only learns that something is new and fetches it from devisit.de.</li>
    <li>No password to leak: each device has its own sign-in, and you can sign out any device from Settings.</li>
  </ul></div>
</section>

<section class="g-sec g-faq">
  <p class="eyebrow">Questions</p>
  <h2>Good to know</h2>
  <details><summary>Can I use Telegram and the Studio together?</summary><p>Yes. Both are the same assistant with the same drafts and memory. In Telegram, /studio sends you a link to the Studio.</p></details>
  <details><summary>How long does a device stay signed in?</summary><p>A year, or until you sign out. Then a new code or link is enough.</p></details>
  <details><summary>I have a new phone.</summary><p>On a device that is still signed in: Settings → “Connect a device” gives a code for the new one. Or simply open your access link there.</p></details>
  <details><summary>I lost my phone.</summary><p>Sign it out from another device (Settings → Devices → Sign out), or ask for it to be signed out.</p></details>
  <details><summary>Can my assistant help me?</summary><p>Yes, with their own sign-in. They can prepare drafts; you decide what goes live.</p></details>
  <details><summary>Something looks wrong after I changed my look.</summary><p>Settings → Your look → “One step back”, or “Standard look”.</p></details>
</section>

<footer class="g-foot">DeVisIT Studio · private page for <?= $e($author['name']) ?> · not indexed</footer>
<script>
document.querySelectorAll('[data-os]').forEach(function (b) {
  b.onclick = function () {
    document.querySelectorAll('[data-os]').forEach(function (x) { x.classList.toggle('on', x === b); });
    document.querySelectorAll('[data-pane]').forEach(function (p) { p.hidden = p.dataset.pane !== b.dataset.os; });
  };
});
if (/android/i.test(navigator.userAgent)) document.querySelector('[data-os="android"]').click();
else if (!/iphone|ipad|ipod/i.test(navigator.userAgent) && window.innerWidth > 900) document.querySelector('[data-os="pc"]').click();
</script>
</body>
</html>
