<?php
require __DIR__ . '/../../src/bootstrap.php';
Auth::requireAdmin();

$stats = Appointments::stats();
$recent = array_slice(Appointments::all(), 0, 5);
$total = max(1, $stats['appointments']);
$maxSalon = max(1, ...array_map('intval', array_column($stats['top_salons'], 'n')) ?: [1]);

$pageTitle = 'Dashboard';
$active = 'dashboard';
include ROOT . '/src/views/admin_header.php';
?>
<div class="stat-grid">
  <div class="stat"><span><?= (int)$stats['users'] ?></span>Total users</div>
  <div class="stat"><span><?= (int)$stats['salons'] ?></span>Total salons</div>
  <div class="stat"><span><?= (int)$stats['appointments'] ?></span>Total appointments</div>
  <div class="stat warn"><span><?= (int)$stats['pending'] ?></span>Waiting for confirmation</div>
</div>

<div class="panels">
  <section class="panel">
    <h2>Appointments by status</h2>
    <?php foreach (Appointments::STATUSES as $status): $n = (int)($stats['by_status'][$status] ?? 0); ?>
      <div class="bar-row">
        <label for="s-<?= e($status) ?>"><?= e(ucfirst($status)) ?> (<?= $n ?>)</label>
        <progress id="s-<?= e($status) ?>" class="bar bar-<?= e($status) ?>" value="<?= $n ?>" max="<?= (int)$total ?>"></progress>
      </div>
    <?php endforeach; ?>
  </section>
  <section class="panel">
    <h2>Most booked salons</h2>
    <?php foreach ($stats['top_salons'] as $s): ?>
      <div class="bar-row">
        <label><?= e($s['name']) ?> (<?= (int)$s['n'] ?>)</label>
        <progress class="bar" value="<?= (int)$s['n'] ?>" max="<?= (int)$maxSalon ?>"></progress>
      </div>
    <?php endforeach; ?>
  </section>
</div>

<h2>Latest appointments</h2>
<?php if (!$recent): ?><p class="muted">No appointments yet.</p><?php else: ?>
<div class="table-wrap"><table class="table">
  <thead><tr><th>#</th><th>Customer</th><th>Salon</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($recent as $a): ?>
    <tr><td><?= (int)$a['id'] ?></td><td><?= e($a['customer_name']) ?></td><td><?= e($a['salon_name']) ?></td>
        <td><?= e(format_date($a['appt_date'])) ?></td><td><?= e(format_time($a['appt_time'])) ?></td>
        <td><span class="badge badge-<?= e($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php include ROOT . '/src/views/admin_footer.php'; ?>
