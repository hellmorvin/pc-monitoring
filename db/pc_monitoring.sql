-- Создание базы данных
CREATE DATABASE IF NOT EXISTS pc_monitoring;
USE pc_monitoring;

-- Таблица залов
CREATE TABLE halls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Таблица компьютеров
CREATE TABLE computers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hall_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45),
    mac_address VARCHAR(17) UNIQUE,
    status ENUM('online', 'offline', 'rebooting', 'maintenance') DEFAULT 'offline',
    last_seen TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hall_id) REFERENCES halls(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_last_seen (last_seen)
);

-- Таблица системных данных
CREATE TABLE system_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    computer_id INT NOT NULL,
    cpu_load DECIMAL(5,2),
    cpu_temp DECIMAL(5,2),
    ram_used DECIMAL(10,2),
    ram_total DECIMAL(10,2),
    ram_percent DECIMAL(5,2),
    disk_used DECIMAL(10,2),
    disk_total DECIMAL(10,2),
    disk_percent DECIMAL(5,2),
    network_speed DECIMAL(10,2),
    processes INT,
    uptime INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (computer_id) REFERENCES computers(id) ON DELETE CASCADE,
    INDEX idx_computer_created (computer_id, created_at)
);

-- Таблица пользователей
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin', 'engineer', 'operator') DEFAULT 'operator',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Добавляем тестовые данные
INSERT INTO halls (name, description) VALUES 
('Общий зал', 'Основной зал для посетителей'),
('VIP комната', 'Премиум зона'),
('Будка', 'Индивидуальные места');

INSERT INTO computers (hall_id, name, ip_address, mac_address, status) VALUES 
(1, 'ПК-01', '192.168.1.101', '00:1A:2B:3C:4D:01', 'online'),
(1, 'ПК-02', '192.168.1.102', '00:1A:2B:3C:4D:02', 'online'),
(1, 'ПК-03', '192.168.1.103', '00:1A:2B:3C:4D:03', 'offline'),
(2, 'VIP-01', '192.168.1.201', '00:1A:2B:3C:4D:04', 'online'),
(2, 'VIP-02', '192.168.1.202', '00:1A:2B:3C:4D:05', 'rebooting'),
(3, 'Будка-01', '192.168.1.301', '00:1A:2B:3C:4D:06', 'maintenance');

-- Пароль для всех: 123456
INSERT INTO users (username, password, full_name, role) VALUES 
('admin', '$2y$10$YourHashedPasswordHere', 'Главный администратор', 'admin'),
('engineer', '$2y$10$YourHashedPasswordHere', 'Инженер Иванов', 'engineer'),
('operator', '$2y$10$YourHashedPasswordHere', 'Оператор Петров', 'operator');