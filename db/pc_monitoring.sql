-- Создание базы данных
CREATE DATABASE IF NOT EXISTS pc_monitoring CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pc_monitoring;

-- Таблица залов
CREATE TABLE IF NOT EXISTS halls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица компьютеров
CREATE TABLE IF NOT EXISTS computers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hall_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45),
    mac_address VARCHAR(17) UNIQUE,
    status ENUM('online', 'offline', 'away', 'rebooting', 'maintenance') DEFAULT 'offline',
    last_seen TIMESTAMP NULL,
    rdp_enabled TINYINT(1) DEFAULT 0,
    rdp_port INT DEFAULT 3389,
    rdp_updated_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hall_id) REFERENCES halls(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_last_seen (last_seen),
    INDEX idx_mac (mac_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица системных данных (расширенная)
CREATE TABLE IF NOT EXISTS system_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    computer_id INT NOT NULL,

    -- CPU
    cpu_load DECIMAL(5,2) DEFAULT 0,
    cpu_temp DECIMAL(5,2) DEFAULT NULL,
    cpu_model VARCHAR(255) DEFAULT NULL,
    cpu_cores INT DEFAULT NULL,

    -- RAM
    ram_used DECIMAL(10,2) DEFAULT 0,
    ram_total DECIMAL(10,2) DEFAULT 0,
    ram_percent DECIMAL(5,2) DEFAULT 0,
    ram_type VARCHAR(50) DEFAULT NULL,
    ram_speed INT DEFAULT NULL,

    -- Disk
    disk_used DECIMAL(10,2) DEFAULT 0,
    disk_total DECIMAL(10,2) DEFAULT 0,
    disk_percent DECIMAL(5,2) DEFAULT 0,
    disk_type VARCHAR(50) DEFAULT NULL,

    -- GPU
    gpu_name VARCHAR(255) DEFAULT NULL,
    gpu_load DECIMAL(5,2) DEFAULT NULL,
    gpu_temp DECIMAL(5,2) DEFAULT NULL,
    gpu_memory VARCHAR(50) DEFAULT NULL,

    -- System
    motherboard VARCHAR(255) DEFAULT NULL,
    os VARCHAR(255) DEFAULT NULL,

    -- Activity
    activity_level VARCHAR(20) DEFAULT 'idle',
    activity_text VARCHAR(100) DEFAULT NULL,

    -- Other
    processes INT DEFAULT 0,
    uptime INT DEFAULT 0,
    network_speed DECIMAL(10,2) DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (computer_id) REFERENCES computers(id) ON DELETE CASCADE,
    INDEX idx_computer_created (computer_id, created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица пользователей
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin', 'engineer', 'operator') DEFAULT 'operator',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Добавляем тестовые данные (только если таблицы пустые)
INSERT IGNORE INTO halls (name, description) VALUES
('Общий зал', 'Основной зал для посетителей'),
('VIP комната', 'Премиум зона'),
('Будка', 'Индивидуальные места');

-- Пароль в этом сиде: 123456 (для всех трех пользователей)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Главный администратор', 'admin'),
('engineer', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Инженер Иванов', 'engineer'),
('operator', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Оператор Петров', 'operator')
ON DUPLICATE KEY UPDATE
password = VALUES(password),
full_name = VALUES(full_name),
role = VALUES(role);

-- Очистка старых данных (старше 7 дней)
CREATE EVENT IF NOT EXISTS cleanup_old_data
ON SCHEDULE EVERY 1 DAY
DO
DELETE FROM system_data WHERE created_at < DATE_SUB(NOW(), INTERVAL 7 DAY);

CREATE TABLE IF NOT EXISTS agent_commands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    computer_id INT NOT NULL,
    command VARCHAR(32) NOT NULL,
    status ENUM('pending', 'running', 'done', 'failed') DEFAULT 'pending',
    payload JSON NULL,
    result TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    picked_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (computer_id) REFERENCES computers(id) ON DELETE CASCADE,
    INDEX idx_agent_commands_pending (computer_id, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
