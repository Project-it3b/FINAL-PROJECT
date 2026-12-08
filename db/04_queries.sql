-- LOGIN: called when a user submits the login form
SELECT * FROM users WHERE email = ?;

-- REGISTER: creates a new student account
INSERT INTO users (email, password_hash, full_name, student_id, user_auth_provider)
VALUES (?, ?, ?, ?, 'local');

-- SESSION START: records the login event in the sessions table
INSERT INTO sessions (user_id, user_name, user_role, browser, ip_address)
VALUES (?, ?, ?, ?, ?);

-- ACTIVITY LOG: called after every meaningful action
INSERT INTO activity_logs (actor_id, actor_name, actor_role, action, details, status, ip_address)
VALUES (?, ?, ?, ?, ?, ?, ?);

-- LOGOUT: mark the session as ended
UPDATE sessions SET is_active = 0 WHERE user_id = ?;


-- ============================================================
-- GOOGLE OAUTH (google_callback.php)
-- ============================================================

-- 1. Try to find a returning Google user by their unique sub ID
SELECT * FROM users WHERE user_google_id = ?;

-- 2. If not found, try matching an existing local account by email
SELECT * FROM users WHERE email = ?;

-- 3. If a local account exists, link it to Google
UPDATE users
SET user_google_id = ?, user_auth_provider = 'google', user_avatar_url = ?
WHERE id = ?;

-- 4. If no account exists, create a new student
INSERT INTO users (email, password_hash, full_name, role, user_google_id, user_auth_provider, user_avatar_url)
VALUES (?, NULL, ?, 'student', ?, 'google', ?);


-- ============================================================
-- STUDENT — BROWSE MENU (dashboard.php)
-- ============================================================

-- List only stalls that are currently open
SELECT * FROM stalls WHERE is_open = 1 ORDER BY stall_number;

-- List items for a specific stall, optionally filtered by a search term
SELECT * FROM menu_items
WHERE stall_id = ? AND is_available = 1
  AND (name LIKE ? OR description LIKE ?)
ORDER BY name;

-- Check remaining stock for one item on a given date
SELECT m.daily_capacity - COALESCE(SUM(oi.quantity), 0) AS remaining
FROM menu_items m
LEFT JOIN order_items oi ON oi.item_id = m.id
LEFT JOIN orders o ON o.id = oi.order_id
     AND o.order_date = ? AND o.status IN ('pending', 'ready', 'picked_up')
WHERE m.id = ?
GROUP BY m.id;


-- ============================================================
-- STUDENT — PLACE ORDER (cart.php)
-- ============================================================

-- Pickup time slots available for selection
SELECT * FROM time_slots WHERE is_active = 1 ORDER BY start_time;

-- Stock lock before committing the order (prevents overselling)
SELECT m.daily_capacity - COALESCE(SUM(oi.quantity), 0) AS remaining
FROM menu_items m
LEFT JOIN order_items oi ON oi.item_id = m.id
LEFT JOIN orders o ON o.id = oi.order_id
     AND o.order_date = ? AND o.status IN ('pending', 'ready', 'picked_up')
WHERE m.id = ?
GROUP BY m.id
FOR UPDATE;

-- Insert the order header
INSERT INTO orders (user_id, slot_id, order_date, pickup_code, total, payment_method)
VALUES (?, ?, ?, ?, ?, ?);

-- Insert each line item
INSERT INTO order_items (order_id, item_id, quantity, unit_price)
VALUES (?, ?, ?, ?);


-- ============================================================
-- STUDENT — VIEW / CANCEL ORDERS (my_orders.php, cancel.php)
-- ============================================================

-- List all orders for the current student
SELECT o.*, s.label AS slot_label
FROM orders o
JOIN time_slots s ON s.id = o.slot_id
WHERE o.user_id = ?
ORDER BY o.order_date DESC, o.created_at DESC;

-- List line items for those orders
SELECT oi.*, m.name, st.stall_number
FROM order_items oi
JOIN menu_items m ON m.id = oi.item_id
JOIN stalls st ON st.id = m.stall_id
WHERE oi.order_id IN (...);

-- Cancel an order (only if still pending and owned by the student)
UPDATE orders
SET status = 'cancelled'
WHERE id = ? AND user_id = ? AND status = 'pending';


-- ============================================================
-- STALL OWNER — ORDERS (owner/index.php)
-- ============================================================

-- Load the owner's stall details
SELECT * FROM stalls WHERE id = ?;

-- Fetch all orders for this stall on a given date
SELECT DISTINCT o.*, u.full_name, ts.label AS slot_label
FROM orders o
JOIN users u ON u.id = o.user_id
JOIN time_slots ts ON ts.id = o.slot_id
JOIN order_items oi ON oi.order_id = o.id
JOIN menu_items m ON m.id = oi.item_id
WHERE o.order_date = ? AND m.stall_id = ?
ORDER BY ts.start_time, o.created_at;

-- Fetch line items from this stall within a given order
SELECT oi.*, m.name
FROM order_items oi
JOIN menu_items m ON m.id = oi.item_id
WHERE oi.order_id = ? AND m.stall_id = ?;

-- Revenue and portions summary for the day
SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue,
       COALESCE(SUM(oi.quantity), 0) AS portions
FROM order_items oi
JOIN orders o ON o.id = oi.order_id
JOIN menu_items m ON m.id = oi.item_id
WHERE m.stall_id = ? AND o.order_date = ?
  AND o.status IN ('pending', 'ready', 'picked_up');

-- Advance status: pending → ready
UPDATE orders SET status = 'ready' WHERE id = ? AND status = 'pending';

-- Verify pickup: ready → picked_up (pickup code must match)
UPDATE orders SET status = 'picked_up' WHERE id = ?;

-- Mark order as paid
UPDATE orders SET is_paid = 1 WHERE id = ?;

-- Pause / resume the stall
UPDATE stalls SET is_open = 1 - is_open WHERE id = ?;


-- ============================================================
-- STALL OWNER — MENU MANAGEMENT (owner/menu.php)
-- ============================================================

-- List items for the owner's stall
SELECT * FROM menu_items WHERE stall_id = ? ORDER BY name;

-- Add a new item
INSERT INTO menu_items (stall_id, name, description, price, daily_capacity)
VALUES (?, ?, ?, ?, ?);

-- Update an existing item (scoped to the owner's stall)
UPDATE menu_items
SET name = ?, description = ?, price = ?, daily_capacity = ?, is_available = ?
WHERE id = ? AND stall_id = ?;

-- Remove an item
DELETE FROM menu_items WHERE id = ? AND stall_id = ?;


-- ============================================================
-- STALL OWNER — SALES SUMMARY (owner/sales.php)
-- ============================================================

SELECT o.id, o.pickup_code, o.payment_method, o.is_paid, o.status,
       COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS stall_total,
       COALESCE(SUM(oi.quantity), 0) AS portions
FROM orders o
JOIN order_items oi ON oi.order_id = o.id
JOIN menu_items m ON m.id = oi.item_id
WHERE m.stall_id = ? AND o.order_date = ?
  AND o.status IN ('pending', 'ready', 'picked_up')
GROUP BY o.id
ORDER BY o.created_at DESC;


-- ============================================================
-- STALL OWNER — VERIFY PICKUP (owner/verify.php)
-- ============================================================

-- Look up an order by pickup code, only if it contains this stall's items
SELECT o.id, o.pickup_code, o.status
FROM orders o
WHERE o.pickup_code = ?
  AND EXISTS (
    SELECT 1 FROM order_items oi
    JOIN menu_items m ON m.id = oi.item_id
    WHERE oi.order_id = o.id AND m.stall_id = ?
  );


-- ============================================================
-- ADMIN — STATS OVERVIEW (admin/index.php)
-- ============================================================

-- Aggregate KPIs
SELECT
  (SELECT COUNT(*) FROM orders WHERE order_date = CURDATE() AND status IN ('pending','ready')) AS open_today,
  (SELECT COUNT(*) FROM orders WHERE status = 'picked_up') AS picked_total,
  (SELECT COUNT(*) FROM orders WHERE status = 'picked_up' AND order_date = CURDATE()) AS picked_today,
  (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
  (SELECT COUNT(*) FROM users WHERE role = 'stall_owner') AS owners;

-- Revenue and portions for today
SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue,
       COALESCE(SUM(oi.quantity), 0) AS portions
FROM order_items oi
JOIN orders o ON o.id = oi.order_id
WHERE o.order_date = ? AND o.status IN ('pending', 'ready', 'picked_up');

-- Per-stall breakdown for today (for the table on the overview page)
SELECT s.stall_number, s.name,
       COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue,
       COALESCE(SUM(oi.quantity), 0) AS portions,
       COUNT(DISTINCT o.id) AS orders
FROM stalls s
LEFT JOIN menu_items m ON m.stall_id = s.id
LEFT JOIN order_items oi ON oi.item_id = m.id
LEFT JOIN orders o ON o.id = oi.order_id
     AND o.order_date = ? AND o.status IN ('pending', 'ready', 'picked_up')
GROUP BY s.id
ORDER BY s.stall_number;

-- 7-day revenue trend (for the bar graph)
SELECT o.order_date, COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue
FROM orders o
LEFT JOIN order_items oi ON oi.order_id = o.id
WHERE o.order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
  AND o.status IN ('pending', 'ready', 'picked_up')
GROUP BY o.order_date;


-- ============================================================
-- ADMIN — ACTIVITY LOGS & SESSIONS (admin/activity.php)
-- ============================================================

-- Recent audit entries
SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 200;

-- Active sessions
SELECT * FROM sessions WHERE is_active = 1 ORDER BY last_active DESC LIMIT 50;

-- Revoke a specific session
UPDATE sessions SET is_active = 0 WHERE id = ?;