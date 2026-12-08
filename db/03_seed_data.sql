USE canteen;

-- ---------- 6 Stalls ----------
INSERT INTO stalls (stall_number, name, description) VALUES
(1, 'Stall 1 · Rice Meals',  'Rice + viand combos'),
(2, 'Stall 2 · Noodles',     'Pancit, mami, lomi'),
(3, 'Stall 3 · Snacks',      'Sandwiches, siopao, burgers'),
(4, 'Stall 4 · Drinks',      'Juices, shakes, coffee'),
(5, 'Stall 5 · Vegetarian',  'Vegan-friendly meals'),
(6, 'Stall 6 · Desserts',    'Cakes, pastries, halo-halo');

-- ---------- 6 Pickup Time Slots ----------
INSERT INTO time_slots (label, start_time, end_time) VALUES
('11:00-11:15', '11:00:00', '11:15:00'),
('11:15-11:30', '11:15:00', '11:30:00'),
('11:30-11:45', '11:30:00', '11:45:00'),
('11:45-12:00', '11:45:00', '12:00:00'),
('12:00-12:15', '12:00:00', '12:15:00'),
('12:15-12:30', '12:15:00', '12:30:00');

-- ---------- Sample Menu Items (2 per stall) ----------
INSERT INTO menu_items (stall_id, name, description, price, daily_capacity) VALUES
(1, 'Chicken Rice',      'Steamed rice + fried chicken',   45.00, 30),
(1, 'Pork Sisig Rice',   'Sisig over rice',                55.00, 20),
(2, 'Pancit Bihon',      'Stir-fried rice noodles',        35.00, 40),
(2, 'Lomi',              'Thick noodle soup',              45.00, 25),
(3, 'Siopao (Pork)',     'Steamed bun',                    25.00, 60),
(3, 'Chicken Sandwich',  'Grilled chicken sandwich',       40.00, 30),
(4, 'Buko Juice',        'Fresh coconut juice',            30.00, 50),
(4, 'Iced Coffee',       'House blend',                    35.00, 50),
(5, 'Veggie Bowl',       'Seasonal vegetables',            50.00, 15),
(5, 'Tofu Stir-Fry',     'Tofu + veg over rice',           55.00, 15),
(6, 'Halo-Halo',         'Shaved ice dessert',             55.00, 25),
(6, 'Leche Flan',        'Caramel custard',                35.00, 30);

-- ---------- Accounts ----------
-- Password for ALL accounts below: admin123
-- Hash verified with: password_verify('admin123', hash) === true

INSERT INTO users (email, password_hash, full_name, role, stall_id) VALUES
('admin@school.edu',  '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Administrator', 'admin',       NULL),
('stall1@school.edu', '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 1 Owner', 'stall_owner', 1),
('stall2@school.edu', '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 2 Owner', 'stall_owner', 2),
('stall3@school.edu', '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 3 Owner', 'stall_owner', 3),
('stall4@school.edu', '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 4 Owner', 'stall_owner', 4),
('stall5@school.edu', '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 5 Owner', 'stall_owner', 5),
('stall6@school.edu', '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 6 Owner', 'stall_owner', 6);