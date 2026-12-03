-- SecureSpace | PHP + MySQL for XAMPP
-- Import this file into phpMyAdmin. No default administrator/password is bundled.
CREATE DATABASE IF NOT EXISTS securespace_it107_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE securespace_it107_db;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  username VARCHAR(32) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  role ENUM('member','approver','admin') NOT NULL DEFAULT 'member',
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_username (username),
  KEY idx_user_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS facilities (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(110) NOT NULL,
  code VARCHAR(24) NOT NULL,
  category ENUM('Classroom','Laboratory','Meeting Room','Auditorium','Sports','Other') NOT NULL DEFAULT 'Other',
  location VARCHAR(160) NOT NULL,
  capacity SMALLINT UNSIGNED NOT NULL,
  description TEXT NULL,
  amenities VARCHAR(300) NULL,
  opens_at TIME NOT NULL DEFAULT '07:00:00',
  closes_at TIME NOT NULL DEFAULT '21:00:00',
  status ENUM('available','maintenance','inactive') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_facility_code (code),
  KEY idx_facilities_status_category (status, category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  facility_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  purpose TEXT NOT NULL,
  attendee_count SMALLINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  status ENUM('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
  review_note VARCHAR(700) NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  cancelled_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_res_user FOREIGN KEY(user_id) REFERENCES users(id),
  CONSTRAINT fk_res_facility FOREIGN KEY(facility_id) REFERENCES facilities(id),
  CONSTRAINT fk_res_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_res_window CHECK (ends_at > starts_at),
  KEY idx_res_facility_time (facility_id, status, starts_at, ends_at),
  KEY idx_res_user_created (user_id, created_at),
  KEY idx_res_status_created (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  target_page VARCHAR(40) NOT NULL DEFAULT 'notifications',
  target_id BIGINT UNSIGNED NULL,
  read_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notice_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  KEY idx_notice_user (user_id, read_at, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  actor_id BIGINT UNSIGNED NULL,
  event VARCHAR(60) NOT NULL,
  entity_type VARCHAR(40) NOT NULL DEFAULT '',
  entity_id BIGINT UNSIGNED NULL,
  summary VARCHAR(255) NOT NULL DEFAULT '',
  ip_address VARCHAR(45) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL,
  KEY idx_audit_created (created_at),
  KEY idx_audit_actor (actor_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempt_account (identifier, attempted_at),
  KEY idx_attempt_ip (ip_address, attempted_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO facilities (name, code, category, location, capacity, description, amenities, opens_at, closes_at, status) VALUES
('Innovation Computer Lab', 'LAB-101', 'Laboratory', 'Technology Hall · 1st Floor', 38, 'Modern computer laboratory for supervised activities, workshops and hands-on instruction.', 'Computers, Projector, Air Conditioning, Wi-Fi', '07:00:00', '20:00:00', 'available'),
('Collaborative Meeting Suite', 'MEET-202', 'Meeting Room', 'Administration Building · 2nd Floor', 16, 'Comfortable and quiet meeting space for planning sessions and collaborative work.', 'Video Conferencing, Display, Whiteboard', '08:00:00', '19:00:00', 'available'),
('Grand Multipurpose Hall', 'HALL-001', 'Auditorium', 'Central Campus · Ground Floor', 180, 'Flexible event venue for seminars, forums, assemblies and formal programs.', 'Sound System, Stage, Projector', '07:00:00', '21:00:00', 'available'),
('Learning Studio A', 'ROOM-305', 'Classroom', 'Academic Block · 3rd Floor', 45, 'Bright learning room suited to lectures, workshops and academic consultation.', 'Projector, Smart Display, Whiteboard', '07:00:00', '20:00:00', 'available'),
('Indoor Activity Court', 'SPORT-01', 'Sports', 'Recreation Center', 90, 'Covered multi-purpose space for sports, team-building and wellness activities.', 'Bleachers, Lighting, Sound System', '07:00:00', '21:00:00', 'available'),
('Creative Media Studio', 'LAB-204', 'Laboratory', 'Technology Hall · 2nd Floor', 24, 'Digital content creation and production lab for supervised project activities.', 'Editing Workstations, Green Screen, Wi-Fi', '08:00:00', '18:00:00', 'available');
