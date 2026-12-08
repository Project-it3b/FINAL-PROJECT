USE canteen;

-- 1. Users (students, admins, stall owners)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(120) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NULL,
    full_name VARCHAR(100) NOT NULL,
    student_id VARCHAR(30) UNIQUE,
    role ENUM('student','admin','stall_owner') DEFAULT 'student',
    stall_id INT NULL,
    user_google_id VARCHAR(255) UNIQUE NULL,
    user_auth_provider ENUM('local','google') NOT NULL DEFAULT 'local',
    user_avatar_url VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Stalls (the 6 canteen stalls)
CREATE TABLE stalls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stall_number INT UNIQUE NOT NULL,
    name VARCHAR(80) NOT NULL,
    description VARCHAR(255),
    is_open TINYINT(1) DEFAULT 1
);

-- 3. Pickup time slots
CREATE TABLE time_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(50) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_active TINYINT(1) DEFAULT 1
);

-- 4. Menu items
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

-- 5. Orders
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

-- 6. Order items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES menu_items(id)
);

-- 7. Activity logs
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

-- 8. Sessions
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

-- 9. Foreign key: users.stall_id → stalls.id
ALTER TABLE users
  ADD CONSTRAINT fk_users_stall
  FOREIGN KEY (stall_id) REFERENCES stalls(id) ON DELETE SET NULL;