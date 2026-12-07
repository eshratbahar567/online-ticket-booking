-- Online Bus & Train Ticket Booking and Reservation System
-- Compatible with MySQL / MariaDB (XAMPP)

CREATE DATABASE IF NOT EXISTS ticket_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticket_booking;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    origin VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    distance_km INT NOT NULL,
    estimated_duration VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE buses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_name VARCHAR(100) NOT NULL,
    bus_number VARCHAR(50) NOT NULL UNIQUE,
    bus_type ENUM('AC', 'Non-AC', 'Sleeper') NOT NULL DEFAULT 'AC',
    total_seats INT NOT NULL DEFAULT 40
) ENGINE=InnoDB;

CREATE TABLE trains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    train_name VARCHAR(100) NOT NULL,
    train_number VARCHAR(50) NOT NULL UNIQUE,
    train_class ENUM('AC Chair', 'First Class', 'Sleeper', 'Shovon') NOT NULL DEFAULT 'AC Chair',
    total_seats INT NOT NULL DEFAULT 60
) ENGINE=InnoDB;

CREATE TABLE schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transport_type ENUM('bus', 'train') NOT NULL,
    bus_id INT NULL,
    train_id INT NULL,
    route_id INT NOT NULL,
    travel_date DATE NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    fare DECIMAL(10, 2) NOT NULL,
    status ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
    FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE CASCADE,
    FOREIGN KEY (train_id) REFERENCES trains(id) ON DELETE CASCADE,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    seat_numbers VARCHAR(150) NOT NULL,
    seat_count INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Prevents double booking of the same seat on the same schedule
CREATE TABLE booked_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    booking_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    UNIQUE KEY uq_schedule_seat (schedule_id, seat_number),
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    payment_method ENUM('Card', 'bKash', 'Nagad', 'Rocket') NOT NULL,
    transaction_id VARCHAR(60) NOT NULL UNIQUE,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('paid', 'pending', 'refunded') NOT NULL DEFAULT 'paid',
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Sample Users (admin@ticket.com / admin123, user@ticket.com / user123)
INSERT INTO users (name, email, phone, password, role) VALUES
('System Admin', 'admin@ticket.com', '01700000001', '$2y$12$j/O5J2NAJ6HGtZOFa08DoODdG5I2wF5spF0K311qQmNxqyyWoVdrO', 'admin'),
('Ayesha Rahman', 'user@ticket.com', '01711223344', '$2y$12$m2/0B1uDfgB7wK//XG41vOKvMP5oOJkeD.KR5D2ZXmN3FiVm6vrK2', 'customer');

-- Sample Routes
INSERT INTO routes (origin, destination, distance_km, estimated_duration) VALUES
('Dhaka', 'Chattogram', 250, '5h 30m'),
('Dhaka', 'Sylhet', 240, '5h 00m'),
('Dhaka', 'Coxs Bazar', 400, '8h 30m'),
('Dhaka', 'Rajshahi', 255, '5h 45m');

-- Sample Buses
INSERT INTO buses (bus_name, bus_number, bus_type, total_seats) VALUES
('Green Line Express', 'DHK-B-101', 'AC', 32),
('Hanif Enterprise', 'DHK-B-202', 'Non-AC', 36),
('Shohagh Sleeper', 'DHK-B-303', 'Sleeper', 24);

-- Sample Trains
INSERT INTO trains (train_name, train_number, train_class, total_seats) VALUES
('Suborno Express', 'TRN-701', 'AC Chair', 40),
('Parabat Express', 'TRN-709', 'First Class', 40),
('Silk City Express', 'TRN-753', 'Shovon', 48);

-- Sample Upcoming Schedules (relative to today so search always finds trips)
INSERT INTO schedules (transport_type, bus_id, train_id, route_id, travel_date, departure_time, arrival_time, fare) VALUES
('bus', 1, NULL, 1, CURDATE() + INTERVAL 1 DAY, '08:00:00', '13:30:00', 1200.00),
('bus', 2, NULL, 2, CURDATE() + INTERVAL 1 DAY, '09:30:00', '14:30:00', 750.00),
('bus', 3, NULL, 3, CURDATE() + INTERVAL 2 DAY, '22:00:00', '06:30:00', 1800.00),
('train', NULL, 1, 1, CURDATE() + INTERVAL 1 DAY, '07:00:00', '12:15:00', 850.00),
('train', NULL, 2, 2, CURDATE() + INTERVAL 1 DAY, '06:30:00', '11:45:00', 650.00),
('train', NULL, 3, 4, CURDATE() + INTERVAL 2 DAY, '14:30:00', '20:15:00', 500.00);
