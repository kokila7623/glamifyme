<?php
require __DIR__ . '/../src/bootstrap.php';

$q = trim((string)($_GET['q'] ?? ''));
$like = '%' . addcslashes($q, '%_\\') . '%';
$st = Database::pdo()->prepare('SELECT id, name, location, image FROM salons WHERE name LIKE ? OR location LIKE ? ORDER BY name');
$st->execute([$like, $like]);
$salons = $st->fetchAll();

$pageTitle = 'Salons';
$active = 'salons';
include ROOT . '/src/views/site_header.php';
?>
<section class="section">
  <h1 class="section-title">Salons</h1>
  <form class="search" method="get" action="<?= e(url('/salons.php')) ?>" role="search">
    <label class="sr-only" for="salon-search">Search by salon name or area</label>
    <input type="search" id="salon-search" name="q" value="<?= e($q) ?>" placeholder="Search by salon name or area..."
           autocomplete="off" data-api="<?= e(url('/api/salons.php')) ?>" data-base="<?= e(url('')) ?>">
    <button class="btn btn-primary" type="submit">Search</button>
  </form>

  <div class="cards" id="salon-results" aria-live="polite">
    <?php foreach ($salons as $s): ?>
      <article class="card">
        <img src="<?= e(url('/assets/images/salons/' . $s['image'])) ?>" alt="" loading="lazy" width="400" height="240">
        <div class="card-body">
          <h3><?= e($s['name']) ?></h3>
          <p class="muted"><strong>Area:</strong> <?= e($s['location']) ?></p>
          <div class="actions">
            <a class="btn btn-primary" href="<?= e(url('/book.php?salon_id=' . (int)$s['id'])) ?>">Book now</a>
            <a class="btn btn-dark" href="<?= e(url('/salon.php?id=' . (int)$s['id'])) ?>">Details</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <p class="center muted" id="no-results"<?= $salons ? ' hidden' : '' ?>>No salons match your search.</p>
</section>
<?php include ROOT . '/src/views/site_footer.php'; ?>
