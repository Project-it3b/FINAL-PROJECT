DROP DATABASE IF EXISTS canteen;
CREATE DATABASE canteen CHARACTER SET utf8mb4;
USE canteen;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(120) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    student_id VARCHAR(30) UNIQUE,
    role ENUM('student','admin','stall_owner') DEFAULT 'student',
    stall_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE stalls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stall_number INT UNIQUE NOT NULL,
    name VARCHAR(80) NOT NULL,
    description VARCHAR(255),
    is_open TINYINT(1) DEFAULT 1
);

CREATE TABLE time_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(50) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_active TINYINT(1) DEFAULT 1
);

CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stall_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    price DECIMAL(8,2) NOT NULL,
    daily_capacity INT NOT NULL DEFAULT 50,
    is_available TINYINT(1) DEFAULT 1,
    FOREIGN KEY (stall_id) REFERENCES stalls(id) ON DELETE CASCADE
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    slot_id INT NOT NULL,
    order_date DATE NOT NULL,
    pickup_code VARCHAR(64) UNIQUE NOT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method ENUM('cash','online') NOT NULL DEFAULT 'cash',
    is_paid TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('pending','ready','picked_up','cancelled','no_show') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_slot_date (user_id, slot_id, order_date),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (slot_id) REFERENCES time_slots(id)
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES menu_items(id)
);

CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NULL,
    actor_name VARCHAR(100),
    actor_role VARCHAR(20),
    action VARCHAR(100) NOT NULL,
    details TEXT,
    status ENUM('success','failed','warning') DEFAULT 'success',
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_name VARCHAR(100),
    user_role VARCHAR(20),
    browser VARCHAR(80),
    ip_address VARCHAR(45),
    last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

ALTER TABLE users
  ADD CONSTRAINT fk_users_stall FOREIGN KEY (stall_id) REFERENCES stalls(id) ON DELETE SET NULL;

INSERT INTO stalls (stall_number, name, description) VALUES
(1, 'Stall 1 · Rice Meals',  'Rice + viand combos'),
(2, 'Stall 2 · Noodles',     'Pancit, mami, lomi'),
(3, 'Stall 3 · Snacks',      'Sandwiches, siopao, burgers'),
(4, 'Stall 4 · Drinks',      'Juices, shakes, coffee'),
(5, 'Stall 5 · Vegetarian',  'Vegan-friendly meals'),
(6, 'Stall 6 · Desserts',    'Cakes, pastries, halo-halo');

INSERT INTO time_slots (label, start_time, end_time) VALUES
('11:00-11:15', '11:00:00', '11:15:00'),
('11:15-11:30', '11:15:00', '11:30:00'),
('11:30-11:45', '11:30:00', '11:45:00'),
('11:45-12:00', '11:45:00', '12:00:00'),
('12:00-12:15', '12:00:00', '12:15:00'),
('12:15-12:30', '12:15:00', '12:30:00');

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

INSERT INTO users (email, password_hash, full_name, role, stall_id) VALUES
('admin@school.edu',    '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Administrator',  'admin',       NULL),
('stall1@school.edu',   '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 1 Owner',  'stall_owner', 1),
('stall2@school.edu',   '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 2 Owner',  'stall_owner', 2),
('stall3@school.edu',   '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 3 Owner',  'stall_owner', 3),
('stall4@school.edu',   '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 4 Owner',  'stall_owner', 4),
('stall5@school.edu',   '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 5 Owner',  'stall_owner', 5),
('stall6@school.edu',   '$2y$10$sV86vabE7fx1M4QxUj6Grei7DJrd24RFKArzTZ8UgUtY.OBmNMh0i', 'Stall 6 Owner',  'stall_owner', 6);