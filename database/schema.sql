-- Chạy file này trước. CẢNH BÁO: chạy lại sẽ xóa dữ liệu cũ của 5 bảng.
CREATE DATABASE IF NOT EXISTS quanly_sukien
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quanly_sukien;
SET NAMES utf8mb4;

DROP TABLE IF EXISTS announcements, registrations, events, users, clubs;

CREATE TABLE clubs (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL UNIQUE,
  leader      VARCHAR(100) NOT NULL,
  description TEXT,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_code  VARCHAR(20)  NOT NULL UNIQUE,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('member','organizer','admin') NOT NULL DEFAULT 'member',
  club_id       INT UNSIGNED NULL,          -- CLB mà ban tổ chức phụ trách
  is_locked     TINYINT(1) NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (club_id) REFERENCES clubs(id)
) ENGINE=InnoDB;

CREATE TABLE events (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  club_id           INT UNSIGNED NOT NULL,
  created_by        INT UNSIGNED NOT NULL,
  title             VARCHAR(200) NOT NULL,
  description       TEXT,
  location          VARCHAR(200) NOT NULL,
  start_at          DATETIME NOT NULL,
  end_at            DATETIME NOT NULL,
  register_deadline DATETIME NOT NULL,
  capacity          INT UNSIGNED NOT NULL DEFAULT 0,   -- 0 = không giới hạn
  status            ENUM('open','closed','cancelled') NOT NULL DEFAULT 'open',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (club_id)    REFERENCES clubs(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  CHECK (end_at > start_at),
  CHECK (register_deadline <= start_at),
  INDEX idx_events_filter (club_id, status, start_at),
  INDEX idx_events_start (start_at)
) ENGINE=InnoDB;

CREATE TABLE registrations (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id      INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NOT NULL,
  status        ENUM('registered','cancelled') NOT NULL DEFAULT 'registered',
  registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at  DATETIME NULL,
  attended_at   DATETIME NULL,               -- NULL = chưa điểm danh
  checked_by    INT UNSIGNED NULL,           -- người điểm danh
  UNIQUE KEY uq_event_user (event_id, user_id),   -- chống đăng ký trùng
  FOREIGN KEY (event_id)   REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id),
  FOREIGN KEY (checked_by) REFERENCES users(id),
  CHECK (attended_at IS NULL OR status = 'registered')
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  club_id    INT UNSIGNED NULL,              -- NULL = thông báo toàn hệ thống
  created_by INT UNSIGNED NOT NULL,
  title      VARCHAR(200) NOT NULL,
  content    TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (club_id)    REFERENCES clubs(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;
