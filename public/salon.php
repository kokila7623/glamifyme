<?php
require __DIR__ . '/../src/bootstrap.php';

$st = Database::pdo()->prepare('SELECT * FROM salons WHERE id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$salon = $st->fetch();
if (!$salon) {
    http_response_code(404);
    $pageTitle = 'Salon not found';
    $active = 'salons';
    include ROOT . '/src/views/site_header.php';
    echo '<section class="section narrow"><h1>Salon not found</h1><p><a href="' . e(url('/salons.php')) . '">Back to all salons</a></p></section>';
    include ROOT . '/src/views/site_footer.php';
    exit;
}

$pageTitle = $salon['name'];
$active = 'salons';
include ROOT . '/src/views/site_header.php';
?>
<section class="section narrow detail">
  <img class="detail-img" src="<?= e(url('/assets/images/salons/' . $salon['image'])) ?>" alt="" width="800" height="400">
  <h1><?= e($salon['name']) ?></h1>
  <dl class="facts">
    <dt>Area</dt><dd><?= e($salon['location']) ?></dd>
    <dt>Address</dt><dd><?= e($salon['address']) ?></dd>
    <?php if ($salon['phone']): ?><dt>Phone</dt><dd><?= e($salon['phone']) ?></dd><?php endif; ?>
    <dt>Booking hours</dt><dd>9:00 AM &ndash; 8:00 PM, every day</dd>
  </dl>
  <a class="btn btn-primary btn-lg" href="<?= e(url('/book.php?salon_id=' . (int)$salon['id'])) ?>">Book an appointment</a>
  <a class="btn btn-light" href="<?= e(url('/salons.php')) ?>">&larr; All salons</a>
</section>
<?php include ROOT . '/src/views/site_footer.php'; ?>
