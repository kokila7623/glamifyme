-- Starting data. Safe to run more than once (INSERT IGNORE + unique names).

INSERT IGNORE INTO services (name) VALUES
  ('Hair Services'), ('Skin Care'), ('Nail Services'), ('Makeup Services'),
  ('Massage Therapy'), ('Specialized Services'), ('Spa Treatments');

INSERT IGNORE INTO salons (name, location, address, phone, image) VALUES
  ('Naturals Salon', 'Basavanagudi',
   'No 148, 1st Floor, Om Shree Plaza, DVG Gundappa Rd, Gandhi Bazaar, Basavanagudi, Bengaluru, Karnataka 560004',
   '080 4128 8477', 'naturals.webp'),
  ('Spin Unisex Salon', 'Basavanagudi', 'Basavanagudi, Bengaluru', NULL, 'spin.webp'),
  ('Diya Beauty Parlour', 'Basavanagudi', 'Basavanagudi, Bengaluru', NULL, 'diya.webp'),
  ('Ramya Beauty Parlour', 'Basavanagudi', 'Basavanagudi, Bengaluru', NULL, 'ramya.webp'),
  ('Get Gorgeous Beauty Bar', 'Jayanagar', 'Jayanagar, Bengaluru', NULL, 'gorgeous.webp'),
  ('YLG Salon', 'Jayanagar', 'Jayanagar, Bengaluru', NULL, 'ylg.webp'),
  ('Limelite Salon & Spa', 'Jayanagar', 'Jayanagar, Bengaluru', NULL, 'limelite.webp'),
  ('Sense Of Style Salon', 'Malleshwaram', 'Malleshwaram, Bengaluru', NULL, 'sense.webp');
