<?php
require __DIR__ . '/../src/bootstrap.php';

$pageTitle = 'Book salons near you';
$active = 'home';
$bodyClass = 'home';
$featured = Database::pdo()->query('SELECT id, name, location, image FROM salons ORDER BY id LIMIT 3')->fetchAll();

include ROOT . '/src/views/site_header.php';
?>
<section class="hero">
  <video autoplay muted loop playsinline preload="metadata" poster="<?= e(url('/assets/images/hero-poster.webp')) ?>">
    <source src="<?= e(url('/assets/video/hero.mp4')) ?>" type="video/mp4">
  </video>
  <div class="hero-content">
    <h1>Welcome to GlamifyMe</h1>
    <p>Discover local salons in your neighbourhood and book your appointment in under a minute.</p>
    <a class="btn btn-primary btn-lg" href="<?= e(url('/salons.php')) ?>">Book now</a>
  </div>
</section>

<section class="section">
  <h2 class="section-title">Our services</h2>
  <p class="section-sub">Hover or tap a card to see what each category includes.</p>
  <div class="flip-grid">
    <?php foreach (service_catalog() as $name => $svc): ?>
      <div class="flip-card" tabindex="0">
        <div class="flip-inner">
          <div class="flip-front">
            <img src="<?= e(url('/assets/images/services/' . $svc['image'])) ?>" alt="" loading="lazy" width="300" height="300">
            <span class="flip-label"><?= e($name) ?></span>
          </div>
          <div class="flip-back">
            <h3><?= e($name) ?></h3>
            <ul>
              <?php foreach ($svc['items'] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
            </ul>
            <a class="btn btn-light" href="<?= e(url('/salons.php')) ?>">Find a salon</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section alt">
  <h2 class="section-title">Popular salons</h2>
  <div class="cards">
    <?php foreach ($featured as $s): ?>
      <article class="card">
        <img src="<?= e(url('/assets/images/salons/' . $s['image'])) ?>" alt="" loading="lazy" width="400" height="240">
        <div class="card-body">
          <h3><?= e($s['name']) ?></h3>
          <p class="muted"><?= e($s['location']) ?></p>
          <a class="btn btn-primary" href="<?= e(url('/book.php?salon_id=' . (int)$s['id'])) ?>">Book now</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <p class="center"><a href="<?= e(url('/salons.php')) ?>">See all salons &rarr;</a></p>
</section>

<section class="section">
  <h2 class="section-title">How it works</h2>
  <ol class="steps">
    <li><strong>Search</strong> for a salon by name or area.</li>
    <li><strong>Pick</strong> a service, date and time that suits you.</li>
    <li><strong>Relax</strong> - the salon confirms and you can manage bookings anytime.</li>
  </ol>
</section>
<?php include ROOT . '/src/views/site_footer.php'; ?>
