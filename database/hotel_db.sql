-- ============================================================
--  Hotel and Resort Reservation System - Database
--  Import this file in phpMyAdmin (it creates `hotel_db`).
--  Default accounts:
--    admin        / admin123       (Admin)
--    frontdesk    / frontdesk123   (Front Desk)
-- ============================================================

DROP DATABASE IF EXISTS hotel_db;
CREATE DATABASE hotel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_db;

-- ---------- System users (people who log in) ----------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,    -- User number
  fullname    VARCHAR(100) NOT NULL,             -- Full name
  username    VARCHAR(50)  NOT NULL UNIQUE,      -- Login name
  password    VARCHAR(255) NOT NULL,             -- Hashed password
  role        VARCHAR(30)  NOT NULL,             -- Role that decides which pages the user can open
  status      ENUM('Active','Inactive') NOT NULL DEFAULT 'Active', -- Inactive users cannot log in
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP -- Date created
) ENGINE=InnoDB;

-- ---------- Settings (name / value pairs) ----------
CREATE TABLE settings (
  name   VARCHAR(50) PRIMARY KEY,                -- Setting name
  value  TEXT                                    -- Setting value
) ENGINE=InnoDB;

-- ---------- Audit log ----------
CREATE TABLE audit_log (
  id          INT AUTO_INCREMENT PRIMARY KEY,    -- Log number
  user_id     INT NULL,                          -- User who did the action
  action      VARCHAR(255) NOT NULL,             -- What was done
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- When it was done
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Room types ----------
CREATE TABLE room_types (
  id           INT AUTO_INCREMENT PRIMARY KEY,    -- Room type number
  name         VARCHAR(100) NOT NULL UNIQUE,      -- e.g. Deluxe Room, Family Cottage
  description  TEXT NULL,                         -- Features shown on the booking page
  capacity     INT NOT NULL,                      -- Maximum number of guests
  rate         DECIMAL(10,2) NOT NULL             -- Rate per night
) ENGINE=InnoDB;

-- ---------- Rooms ----------
CREATE TABLE rooms (
  id            INT AUTO_INCREMENT PRIMARY KEY,   -- Room number (internal)
  room_no       VARCHAR(10) NOT NULL UNIQUE,      -- Room number / name on the door
  room_type_id  INT NOT NULL,                     -- Room type
  status        ENUM('Available','Maintenance') NOT NULL DEFAULT 'Available', -- Rooms under maintenance cannot be booked
  CONSTRAINT fk_room_type FOREIGN KEY (room_type_id) REFERENCES room_types(id)
) ENGINE=InnoDB;

-- ---------- Reservations ----------
CREATE TABLE reservations (
  id                INT AUTO_INCREMENT PRIMARY KEY, -- Reservation number
  ref_no            VARCHAR(12) NOT NULL UNIQUE,   -- Booking reference given to the guest
  room_type_id      INT NOT NULL,                  -- Room type booked
  room_id           INT NULL,                      -- Room assigned at check-in
  guest_name        VARCHAR(150) NOT NULL,         -- Guest full name
  email             VARCHAR(100) NOT NULL,         -- Guest email (used to look up the booking)
  phone             VARCHAR(20)  NOT NULL,         -- Guest mobile number
  check_in          DATE NOT NULL,                 -- Arrival date
  check_out         DATE NOT NULL,                 -- Departure date
  adults            INT NOT NULL,                  -- Number of adults
  children          INT NOT NULL DEFAULT 0,        -- Number of children
  nights            INT NOT NULL,                  -- check_out - check_in
  rate              DECIMAL(10,2) NOT NULL,        -- Rate per night at the time of booking
  room_total        DECIMAL(10,2) NOT NULL,        -- nights x rate
  special_requests  VARCHAR(255) NULL,             -- Notes from the guest
  source            ENUM('Online','Walk-in','Phone') NOT NULL DEFAULT 'Online', -- How the booking was made
  status            ENUM('Pending','Confirmed','Checked In','Checked Out','Cancelled','No-show') NOT NULL DEFAULT 'Pending', -- Booking status
  created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Date booked
  CONSTRAINT fk_res_type FOREIGN KEY (room_type_id) REFERENCES room_types(id),
  CONSTRAINT fk_res_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Extra charges (meals, extra bed, tours) ----------
CREATE TABLE charges (
  id              INT AUTO_INCREMENT PRIMARY KEY, -- Charge number
  reservation_id  INT NOT NULL,                   -- Reservation
  description     VARCHAR(150) NOT NULL,          -- What was charged
  amount          DECIMAL(10,2) NOT NULL,         -- Amount
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Date charged
  user_id         INT NULL,                       -- Staff who added it
  CONSTRAINT fk_chg_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  CONSTRAINT fk_chg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Payments ----------
CREATE TABLE payments (
  id              INT AUTO_INCREMENT PRIMARY KEY, -- Payment number
  reservation_id  INT NOT NULL,                   -- Reservation
  amount          DECIMAL(10,2) NOT NULL,         -- Amount paid
  method          ENUM('Cash','GCash','Card','Bank Transfer') NOT NULL, -- Payment method
  reference       VARCHAR(50) NULL,               -- GCash / bank / card reference number
  paid_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Date paid
  user_id         INT NULL,                       -- Staff who received it
  CONSTRAINT fk_pay_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
--  Sample data
-- ============================================================
INSERT INTO users (fullname, username, password, role) VALUES
('Hotel Manager', 'admin', '$2y$10$8janmHkHRzY/UQZ/HKj8O.rfmclzAcfzW48dhhtEYwmdQKKHh7wPO', 'Admin'),
('Kim Navarro', 'frontdesk', '$2y$10$LxltctiySOpyWnf0BRzUiOIZPOuvfEeOc7qBvZZWkq8b/vavCGejW', 'Front Desk');

INSERT INTO settings (name, value) VALUES
('system_name', 'Sample Beach Resort'),
('hotel_address', 'Brgy. Sabang, Puerto Galera, Oriental Mindoro'),
('hotel_phone', '0917 123 4567'),
('check_in_time', '2:00 PM'),
('check_out_time', '12:00 NN'),
('downpayment_pct', '30');

INSERT INTO room_types (name, description, capacity, rate) VALUES
('Standard Room',  'Queen bed, air-conditioned, private bathroom, Wi-Fi. Garden view.', 2, 2500.00),
('Deluxe Room',    'King bed, air-conditioned, balcony with sea view, mini-fridge, Wi-Fi, breakfast for two.', 3, 4200.00),
('Family Cottage', 'Two queen beds and a sofa bed, kitchenette, veranda, near the pool. Good for families.', 6, 6500.00);

INSERT INTO rooms (room_no, room_type_id, status) VALUES
('101', 1, 'Available'), ('102', 1, 'Available'), ('103', 1, 'Maintenance'),
('201', 2, 'Available'), ('202', 2, 'Available'),
('C1', 3, 'Available');

INSERT INTO reservations (ref_no, room_type_id, room_id, guest_name, email, phone, check_in, check_out, adults, children, nights, rate, room_total, source, status, special_requests) VALUES
('HB-7K2Q9M', 2, 4, 'Paolo Ramos', 'paolo@example.com', '09171234567', CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 2 DAY, 2, 0, 3, 4200.00, 12600.00, 'Online', 'Checked In', 'Late check-out if possible'),
('HB-3XW8PL', 3, NULL, 'Cruz Family', 'cruz@example.com', '09181234567', CURDATE() + INTERVAL 3 DAY, CURDATE() + INTERVAL 5 DAY, 4, 2, 2, 6500.00, 13000.00, 'Online', 'Confirmed', NULL),
('HB-9RT4BN', 1, NULL, 'Liza Tan', 'liza@example.com', '09191234567', CURDATE() + INTERVAL 1 DAY, CURDATE() + INTERVAL 3 DAY, 2, 0, 2, 2500.00, 5000.00, 'Online', 'Pending', 'Ground floor please'),
('HB-5MD6QA', 1, 1, 'Mark Lee', 'mark@example.com', '09201234567', CURDATE() - INTERVAL 6 DAY, CURDATE() - INTERVAL 4 DAY, 1, 0, 2, 2500.00, 5000.00, 'Walk-in', 'Checked Out', NULL);

INSERT INTO charges (reservation_id, description, amount, user_id) VALUES
(1, 'Island hopping tour (2 pax)', 3000.00, 2), (4, 'Breakfast (2)', 700.00, 2);
INSERT INTO payments (reservation_id, amount, method, reference, user_id) VALUES
(1, 3780.00, 'GCash', '1023456789', 2), (1, 5000.00, 'Cash', NULL, 2),
(2, 3900.00, 'Bank Transfer', 'BDO-88123', 2),
(4, 5700.00, 'Cash', NULL, 2);

