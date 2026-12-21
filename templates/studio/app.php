<?php
$v = static fn (string $f): string => '/assets/studio/' . $f . '?v=' . @filemtime(dirname(__DIR__, 2) . '/public/assets/studio/' . $f);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#10203a">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Studio">
<title>DeVisIT Studio</title>
<link rel="manifest" href="/studio/manifest.webmanifest">
<link rel="icon" type="image/png" href="<?= $v('icon-192.png') ?>">
<link rel="apple-touch-icon" href="<?= $v('apple-touch-icon.png') ?>">
<link rel="stylesheet" href="<?= $v('studio.css') ?>">
</head>
<body>
<div id="app"><div class="gate"><div class="box"><p>Loading your Studio…</p></div></div></div>
<script src="<?= $v('studio.js') ?>"></script>
</body>
</html>
