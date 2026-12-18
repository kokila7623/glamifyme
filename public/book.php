<?php
require __DIR__ . '/../src/bootstrap.php';

$user = Auth::requireUser();
$pdo = Database::pdo();
$salons = $pdo->query('SELECT id, name, location FROM salons ORDER BY name')->fetchAll();
$services = $pdo->query('SELECT id, name FROM services ORDER BY id')->fetchAll();
$slots = Validator::slots();

$salonId = (int)($_POST['salon_id'] ?? $_GET['salon_id'] ?? 0);
$errors = [];

if (is_post()) {
    csrf_check();
    $name = post('name');
    $phone = post('phone');
    $date = post('date');
    $slot = post('time');
    $people = post('people');
    $serviceId = (int)post('service_id');

    $salonIds = array_map('intval', array_column($salons, 'id'));
    $serviceIds = array_map('intval', array_column($services, 'id'));
    if (!in_array($salonId, $salonIds, true)) {
        $errors[] = 'Please choose a salon.';
    }
    if (!in_array($serviceId, $serviceIds, true)) {
        $errors[] = 'Please choose a service.';
    }
    foreach ([Validator::personName($name), Validator::phone($phone), Validator::date($date),
              Validator::slot($slot), Validator::people($people)] as $err) {
        if ($err) {
            $errors[] = $err;
        }
    }
    if (!$errors && ($err = Validator::notInPast($date, $slot))) {
        $errors[] = $err;
    }

    if (!$errors) {
        try {
            $id = Appointments::book((int)$user['id'], $salonId, $serviceId, $name, $phone, $date, $slot, (int)$people);
            $salonName = $salons[array_search($salonId, $salonIds, true)]['name'];
            Notifier::sms($phone, sprintf('Hi %s, your GlamifyMe booking #%d at %s on %s at %s is received. We will confirm shortly.',
                $name, $id, $salonName, format_date($date), format_time($slot)));
            flash('success', 'Appointment booked! Booking #' . $id . ' is pending confirmation.');
            redirect('/my-appointments.php');
        } catch (SlotTakenException | RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
}

$pageTitle = 'Book an appointment';
$active = 'salons';
$bodyClass = 'auth-page';
include ROOT . '/src/views/site_header.php';
$today = new DateTimeImmutable('today');
?>
<section class="auth-card wide">
  <h1>Book your appointment</h1>
  <?php foreach ($errors as $err): ?><div class="flash flash-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" id="book-form" data-api="<?= e(url('/api/availability.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="grid-2">
      <label>Your name<input type="text" name="name" value="<?= old('name') ?>" required maxlength="60" autocomplete="name"></label>
      <label>Mobile number<input type="tel" name="phone" value="<?= old('phone') ?>" required inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" autocomplete="tel-national"></label>
      <label>Salon
        <select name="salon_id" id="salon_id" required>
          <option value="">Choose a salon</option>
          <?php foreach ($salons as $s): ?>
            <option value="<?= (int)$s['id'] ?>"<?= $salonId === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['location']) ?>)</option>
          <?php endforeach; ?>
        </select></label>
      <label>Service
        <select name="service_id" required>
          <option value="">Choose a service</option>
          <?php foreach ($services as $sv): ?>
            <option value="<?= (int)$sv['id'] ?>"<?= (int)post('service_id') === (int)$sv['id'] ? ' selected' : '' ?>><?= e($sv['name']) ?></option>
          <?php endforeach; ?>
        </select></label>
      <label>Date<input type="date" name="date" id="date" value="<?= old('date') ?>" required
             min="<?= e($today->format('Y-m-d')) ?>" max="<?= e($today->modify('+' . Validator::MAX_DAYS_AHEAD . ' days')->format('Y-m-d')) ?>"></label>
      <label>Time
        <select name="time" id="time" required>
          <option value="">Choose a time</option>
          <?php foreach ($slots as $slot): ?>
            <option value="<?= e($slot) ?>"<?= post('time') === $slot ? ' selected' : '' ?>><?= e(format_time($slot)) ?></option>
          <?php endforeach; ?>
        </select>
        <small id="slot-hint">Pick a salon and date to see free slots.</small></label>
      <label>Number of people
        <select name="people" required>
          <?php for ($i = 1; $i <= 10; $i++): ?>
            <option value="<?= $i ?>"<?= (int)post('people') === $i ? ' selected' : '' ?>><?= $i ?></option>
          <?php endfor; ?>
        </select></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Book appointment</button>
  </form>
</section>
<?php include ROOT . '/src/views/site_footer.php'; ?>
