<?php
use App\Auth\Csrf;
use App\Core\Url;
use App\Core\View;
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin login | DeVisIT</title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="<?= Url::asset('logos/devisit-x.png') ?>">
<link rel="stylesheet" href="<?= Url::asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= Url::asset('css/admin.css') ?>">
</head>
<body class="admin-auth">
<div class="admin-auth-wrap">
  <div class="contact-card admin-login-card">
    <img src="<?= Url::asset('logos/devisit-logo.png') ?>" alt="DeVisIT" style="height:40px;margin-bottom:18px">
    <h1>Admin sign in</h1>
    <?php if (!empty($error)): ?><p class="notice"><?= View::e($error) ?></p><?php endif; ?>
    <form class="form" method="post" action="/admin/login" autocomplete="off">
      <?= Csrf::field() ?>
      <label>Email
        <input type="email" name="email" required autofocus autocomplete="username">
      </label>
      <label>Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button class="btn olive" type="submit">Sign in</button>
    </form>
  </div>
</div>
</body>
</html>
