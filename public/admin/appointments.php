<?php
require __DIR__ . '/../../src/bootstrap.php';
Auth::requireAdmin();

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    $status = post('status');
    if (Appointments::setStatus($id, $status)) {
        flash('success', 'Appointment #' . $id . ' marked as ' . $status . '.');
        $a = Appointments::find($id);
        if ($a && $status === 'confirmed') {
            Notifier::sms($a['phone'], sprintf('Hi %s, your GlamifyMe booking #%d at %s on %s at %s is confirmed.',
                $a['customer_name'], $a['id'], $a['salon_name'], format_date($a['appt_date']), format_time($a['appt_time'])));
        }
    } else {
        flash('error', 'Could not update that appointment.');
    }
    redirect('/admin/appointments.php' . (in_array(post('filter'), Appointments::STATUSES, true) ? '?status=' . post('filter') : ''));
}

$filter = (string)($_GET['status'] ?? '');
$filter = in_array($filter, Appointments::STATUSES, true) ? $filter : null;
$items = Appointments::all($filter);

$pageTitle = 'Appointments';
$active = 'appointments';
include ROOT . '/src/views/admin_header.php';
?>
<p class="filters">
  <a class="btn btn-sm <?= $filter === null ? 'btn-dark' : 'btn-light' ?>" href="<?= e(url('/admin/appointments.php')) ?>">All</a>
  <?php foreach (Appointments::STATUSES as $s): ?>
    <a class="btn btn-sm <?= $filter === $s ? 'btn-dark' : 'btn-light' ?>" href="<?= e(url('/admin/appointments.php?status=' . $s)) ?>"><?= e(ucfirst($s)) ?></a>
  <?php endforeach; ?>
</p>
<div class="table-wrap"><table class="table">
  <thead><tr><th>#</th><th>Customer</th><th>Phone</th><th>Date</th><th>Time</th><th>People</th><th>Service</th><th>Salon</th><th>Status</th><th>Change</th></tr></thead>
  <tbody>
  <?php foreach ($items as $a): ?>
    <tr>
      <td><?= (int)$a['id'] ?></td><td><?= e($a['customer_name']) ?><br><small class="muted">@<?= e($a['username']) ?></small></td>
      <td><?= e($a['phone']) ?></td><td><?= e(format_date($a['appt_date'])) ?></td><td><?= e(format_time($a['appt_time'])) ?></td>
      <td><?= (int)$a['people'] ?></td><td><?= e($a['service_name']) ?></td><td><?= e($a['salon_name']) ?></td>
      <td><span class="badge badge-<?= e($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
      <td>
        <form method="post" class="inline-form">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="filter" value="<?= e($filter) ?>">
          <select name="status" aria-label="New status">
            <?php foreach (Appointments::STATUSES as $s): ?>
              <option value="<?= e($s) ?>"<?= $a['status'] === $s ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-dark btn-sm" type="submit">Save</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="10" class="center muted">No appointments found.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php include ROOT . '/src/views/admin_footer.php'; ?>
