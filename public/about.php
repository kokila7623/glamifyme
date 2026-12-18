<?php
require __DIR__ . '/../src/bootstrap.php';
$pageTitle = 'About us';
$active = 'about';
include ROOT . '/src/views/site_header.php';
?>
<section class="section narrow">
  <h1>About GlamifyMe</h1>
  <p>GlamifyMe connects people with small, local beauty salons. Instead of calling around, you can compare salons in your area,
     check what they offer and book an appointment online in a few clicks.</p>
  <p>For salon owners and managers, GlamifyMe provides a simple dashboard to see who is coming, confirm or cancel bookings
     and keep the salon list up to date.</p>
  <h2>What you can do</h2>
  <ul class="list">
    <li>Search salons by name or location</li>
    <li>Book hair, skin care, nail, makeup, massage and spa services</li>
    <li>See which time slots are already taken before you book</li>
    <li>Review and cancel your upcoming appointments</li>
    <li>Get an SMS confirmation when the salon enables notifications</li>
  </ul>
</section>
<?php include ROOT . '/src/views/site_footer.php'; ?>
