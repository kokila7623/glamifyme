<?php
require __DIR__ . '/../../src/bootstrap.php';
Auth::requireAdmin();

$users = Database::pdo()->query(
    'SELECT u.id, u.username, u.email, u.created_at, COUNT(a.id) AS bookings
     FROM users u LEFT JOIN appointments a ON a.user_id = u.id
     GROUP BY u.id, u.username, u.email, u.created_at ORDER BY u.id'
)->fetchAll();

$pageTitle = 'Users';
$active = 'users';
include ROOT . '/src/views/admin_header.php';
?>
<div class="table-wrap"><table class="table">
  <thead><tr><th>#</th><th>Username</th><th>Email</th><th>Joined</th><th>Bookings</th></tr></thead>
  <tbody>
  <?php foreach ($users as $i => $u): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($u['username']) ?></td><td><?= e($u['email']) ?></td>
        <td><?= e(substr((string)$u['created_at'], 0, 10)) ?></td><td><?= (int)$u['bookings'] ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$users): ?><tr><td colspan="5" class="center muted">No users yet.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<p class="muted">Passwords are stored as one-way hashes and are never shown.</p>
<?php include ROOT . '/src/views/admin_footer.php'; ?>
