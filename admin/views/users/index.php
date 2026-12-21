<?php
use App\Auth\Csrf;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<h1>Administrators</h1>

<div class="admin-card">
  <h3 style="margin-top:0">Change my password</h3>
  <form class="admin-form" method="post" action="/admin/users/change-password" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
    <?= Csrf::field() ?>
    <label style="flex:1;min-width:160px;margin:0">Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
    <label style="flex:1;min-width:160px;margin:0">New password (min. 10 characters)<input type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>
    <label style="flex:1;min-width:160px;margin:0">Confirm new password<input type="password" name="confirm_password" required minlength="10" autocomplete="new-password"></label>
    <button type="submit" class="btn olive" style="height:48px">Update password</button>
  </form>
</div>

<div class="admin-card">
  <h3 style="margin-top:0">Add administrator</h3>
  <form class="admin-form" method="post" action="/admin/users" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
    <?= Csrf::field() ?>
    <label style="flex:1;min-width:160px;margin:0">Name<input type="text" name="name" required></label>
    <label style="flex:1;min-width:200px;margin:0">Email<input type="email" name="email" required></label>
    <label style="flex:1;min-width:200px;margin:0">Password (min. 10 characters)<input type="password" name="password" required minlength="10"></label>
    <button type="submit" class="btn olive" style="height:48px">Add</button>
  </form>
</div>

<table class="admin-table">
  <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last login</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $user): ?>
    <tr>
      <td><?= View::e($user['name']) ?></td>
      <td><?= View::e($user['email']) ?></td>
      <td><?= View::e($user['role']) ?></td>
      <td><?= View::e($user['last_login_at'] ?? 'Never') ?></td>
      <td>
        <?php if ($user['id'] !== ($currentUser['id'] ?? null)): ?>
        <form method="post" action="/admin/users/<?= (int) $user['id'] ?>/delete" onsubmit="return confirm('Remove this administrator?');">
          <?= Csrf::field() ?>
          <button type="submit" class="admin-btn-danger">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
