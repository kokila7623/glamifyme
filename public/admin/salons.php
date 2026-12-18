<?php
require __DIR__ . '/../../src/bootstrap.php';
Auth::requireAdmin();

if (is_post()) {
    csrf_check();
    try {
        $st = Database::pdo()->prepare('DELETE FROM salons WHERE id = ?');
        $st->execute([(int)post('id')]);
        flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Salon deleted.' : 'Salon not found.');
    } catch (PDOException $ex) {
        if ($ex->getCode() !== '23000') {
            throw $ex;
        }
        flash('error', 'This salon has appointments, so it cannot be deleted. Cancel or remove those first.');
    }
    redirect('/admin/salons.php');
}

$salons = Database::pdo()->query('SELECT * FROM salons ORDER BY id')->fetchAll();
$pageTitle = 'Salons';
$active = 'salons';
include ROOT . '/src/views/admin_header.php';
?>
<p><a class="btn btn-primary" href="<?= e(url('/admin/salon_form.php')) ?>">+ Add salon</a></p>
<div class="table-wrap"><table class="table">
  <thead><tr><th>S.N.</th><th>Salon</th><th>Location</th><th>Phone</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($salons as $i => $s): ?>
    <tr>
      <td><?= $i + 1 ?></td><td><?= e($s['name']) ?></td><td><?= e($s['location']) ?></td><td><?= e($s['phone'] ?? '-') ?></td>
      <td class="actions">
        <a class="btn btn-dark btn-sm" href="<?= e(url('/admin/salon_form.php?id=' . (int)$s['id'])) ?>">Edit</a>
        <form method="post" data-confirm="Delete <?= e($s['name']) ?>?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <button class="btn btn-danger btn-sm" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php include ROOT . '/src/views/admin_footer.php'; ?>
