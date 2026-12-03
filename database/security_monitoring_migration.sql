-- Run after database/securespace.sql. All dates stored in Philippine local time for the lab.
USE securespace_it107_db;
CREATE TABLE IF NOT EXISTS security_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 event_type VARCHAR(48) NOT NULL,
 username_typed VARCHAR(190) NOT NULL DEFAULT '',
 user_id BIGINT UNSIGNED NULL,
 ip_address VARCHAR(45) NOT NULL,
 user_agent VARCHAR(512) NOT NULL DEFAULT '',
 details VARCHAR(1000) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_event_time (event_type, created_at),
 INDEX idx_event_ip_time (ip_address, created_at),
 INDEX idx_event_user_time (username_typed, created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS security_flags (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 pattern VARCHAR(45) NOT NULL,
 target VARCHAR(190) NOT NULL,
 severity ENUM('HIGH','MED','LOW') NOT NULL,
 details VARCHAR(1000) NOT NULL DEFAULT '',
 flag_date DATE NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_daily_flag (pattern, target, flag_date)
) ENGINE=InnoDB;
