<?php
require __DIR__ . '/../../src/bootstrap.php';
Auth::requireAdmin();

$pdo = Database::pdo();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$salon = ['name' => '', 'location' => '', 'address' => '', 'phone' => '', 'image' => 'default.webp'];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM salons WHERE id = ?');
    $st->execute([$id]);
    $salon = $st->fetch();
    if (!$salon) {
        flash('error', 'Salon not found.');
        redirect('/admin/salons.php');
    }
}
$images = salon_images();
$errors = [];

if (is_post()) {
    csrf_check();
    $salon = [
        'name' => post('name'), 'location' => post('location'), 'address' => post('address'),
        'phone' => post('phone'), 'image' => post('image'),
    ];
    if (str_len($salon['name']) < 2 || str_len($salon['name']) > 100) {
        $errors[] = 'Salon name must be 2-100 characters.';
    }
    if (str_len($salon['location']) < 2 || str_len($salon['location']) > 60) {
        $errors[] = 'Area must be 2-60 characters.';
    }
    if (str_len($salon['address']) > 255) {
        $errors[] = 'Address is too long.';
    }
    if ($salon['phone'] !== '' && !preg_match('/^[0-9 +()-]{6,20}$/', $salon['phone'])) {
        $errors[] = 'Phone may contain digits, spaces, + ( ) - only.';
    }
    if (!in_array($salon['image'], $images, true)) {
        $errors[] = 'Please choose one of the available images.';
    }

    if (!$errors) {
        $phone = $salon['phone'] === '' ? null : $salon['phone'];
        try {
            if ($id) {
                $pdo->prepare('UPDATE salons SET name=?, location=?, address=?, phone=?, image=? WHERE id=?')
                    ->execute([$salon['name'], $salon['location'], $salon['address'], $phone, $salon['image'], $id]);
            } else {
                $pdo->prepare('INSERT INTO salons (name, location, address, phone, image) VALUES (?,?,?,?,?)')
                    ->execute([$salon['name'], $salon['location'], $salon['address'], $phone, $salon['image']]);
            }
            flash('success', $id ? 'Salon updated.' : 'Salon added.');
            redirect('/admin/salons.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors[] = 'A salon with that name already exists.';
        }
    }
}

$pageTitle = $id ? 'Edit salon' : 'Add salon';
$active = 'salons';
include ROOT . '/src/views/admin_header.php';
?>
<?php foreach ($errors as $err): ?><div class="flash flash-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="panel form-narrow">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <label>Salon name<input type="text" name="name" value="<?= e($salon['name']) ?>" required maxlength="100"></label>
  <label>Area / location<input type="text" name="location" value="<?= e($salon['location']) ?>" required maxlength="60"></label>
  <label>Full address<input type="text" name="address" value="<?= e($salon['address']) ?>" maxlength="255"></label>
  <label>Phone (optional)<input type="text" name="phone" value="<?= e($salon['phone']) ?>" maxlength="20"></label>
  <label>Image
    <select name="image">
      <?php foreach ($images as $img): ?>
        <option value="<?= e($img) ?>"<?= $salon['image'] === $img ? ' selected' : '' ?>><?= e($img) ?></option>
      <?php endforeach; ?>
    </select></label>
  <button class="btn btn-primary" type="submit">Save</button>
  <a class="btn btn-light" href="<?= e(url('/admin/salons.php')) ?>">Cancel</a>
</form>
<?php include ROOT . '/src/views/admin_footer.php'; ?>
