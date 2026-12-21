<?php
/** @var ?array $author @var bool $signedIn @var string $token */
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#10203a">
<title>DeVisIT Studio</title>
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Studio">
<link rel="apple-touch-icon" href="/assets/studio/apple-touch-icon.png">
<link rel="stylesheet" href="/assets/studio/studio.css?v=<?= @filemtime(dirname(__DIR__, 2) . '/public/assets/studio/studio.css') ?>">
</head>
<body>
<div class="gate"><div class="box">
  <svg width="56" height="56" viewBox="0 0 128 128" aria-hidden="true"><rect width="128" height="128" rx="30" fill="#10203a" stroke="rgba(255,255,255,.25)"/><path d="M38 88 78 40h17L55 88z" fill="#d2ab6a"/><path d="M90 88 50 40h17l40 48z" fill="#b48a49"/></svg>
<?php if ($signedIn): ?>
  <h1>You are already signed in.</h1>
  <p>This device is connected. Open the Studio from its icon or here.</p>
  <p style="margin-top:18px"><a class="btn gold" href="/studio">Open my Studio</a></p>
<?php elseif ($author): ?>
  <h1>Welcome, <?= htmlspecialchars($author['first']) ?>.</h1>
  <p>This is your private Studio for devisit.de: topics, drafts in your voice, your weekly radar question and your website numbers. No password, no account to create.</p>
  <form method="post" action="/studio/join/<?= htmlspecialchars(rawurlencode($token)) ?>" class="card" style="margin-top:18px">
    <p style="margin:0 0 14px;color:var(--muted)">Tap once to open it. This device then stays signed in.</p>
    <button class="btn gold block" type="submit">Open my Studio</button>
  </form>
  <p class="small ios-hint" hidden style="margin-top:14px;background:rgba(255,255,255,.1);border-radius:12px;padding:12px 14px;text-align:left">On iPhone: <strong>first</strong> tap Share → “Add to Home Screen”, open the new Studio icon and tap the button there. The app then stays signed in.</p>
  <script>if (/iphone|ipad|ipod/i.test(navigator.userAgent) && !navigator.standalone) document.querySelector('.ios-hint').hidden = false;</script>
  <p class="small" style="margin-top:14px">Use this link on each of your devices (phone, tablet, computer). Keep it to yourself.</p>
<?php else: ?>
  <h1>This link has expired.</h1>
  <p>If you already opened the Studio on another device, get a code there (Settings → Connect a device) and enter it here.</p>
  <p style="margin-top:18px"><a class="btn gold" href="/studio">Enter a code</a></p>
<?php endif; ?>
</div></div>
</body>
</html>
