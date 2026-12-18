<?php
require __DIR__ . '/../src/bootstrap.php';

$user = Auth::requireUser();

if (is_post()) {
    csrf_check();
    if (Appointments::cancelForUser((int)post('id'), (int)$user['id'])) {
        flash('success', 'Your appointment has been cancelled.');
    } else {
        flash('error', 'That appointment could not be cancelled.');
    }
    redirect('/my-appointments.php');
}

$items = Appointments::forUser((int)$user['id']);
$today = date('Y-m-d');
$pageTitle = 'My bookings';
$active = 'mine';
include ROOT . '/src/views/site_header.php';
?>
<section class="section">
  <h1 class="section-title">My bookings</h1>
  <?php if (!$items): ?>
    <p class="center">You have no bookings yet. <a href="<?= e(url('/salons.php')) ?>">Find a salon</a> to get started.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>#</th><th>Salon</th><th>Service</th><th>Date</th><th>Time</th><th>People</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $a): ?>
          <tr>
            <td><?= (int)$a['id'] ?></td>
            <td><?= e($a['salon_name']) ?><br><small class="muted"><?= e($a['location']) ?></small></td>
            <td><?= e($a['service_name']) ?></td>
            <td><?= e(format_date($a['appt_date'])) ?></td>
            <td><?= e(format_time($a['appt_time'])) ?></td>
            <td><?= (int)$a['people'] ?></td>
            <td><span class="badge badge-<?= e($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
            <td>
              <?php if ($a['status'] !== 'cancelled' && $a['appt_date'] >= $today): ?>
                <form method="post" data-confirm="Cancel this appointment?">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                  <button class="btn btn-danger btn-sm" type="submit">Cancel</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php include ROOT . '/src/views/site_footer.php'; ?>
