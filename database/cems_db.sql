-- ============================================================
-- CEMS — Clubs and Events Management System
-- Database Schema  |  MySQL 8+  |  Alfaisal University
-- ============================================================

CREATE DATABASE IF NOT EXISTS cems_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cems_db;

-- ============================================================
-- TABLE: users
-- Stores all system users across all roles.
-- club_name is only populated when role = 'club_admin'.
-- club_code: short identifier e.g. 'AIC', 'GDC' (club_admin only)
-- club_status: approval lifecycle for club_admin accounts
--   pending  → admin has not yet approved
--   approved → club is live, visible to students
--   rejected → admin rejected the club
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(120)  NOT NULL,
    email       VARCHAR(180)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,           -- bcrypt hash
    role        ENUM('student','club_admin','event_organizer','system_admin') NOT NULL DEFAULT 'student',
    club_name   VARCHAR(120)  DEFAULT NULL,        -- only for club_admin
    club_code   VARCHAR(10)   DEFAULT NULL,        -- e.g. 'AIC', 'GDC' (club_admin only)
    club_status ENUM('pending','approved','rejected') DEFAULT NULL,  -- only for club_admin
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: events
-- Created by club_admin or event_organizer.
-- status lifecycle: pending → published | rejected
-- visibility: 'public' = anyone can RSVP, 'members_only' = club members only
-- media_path: optional uploaded image/banner
-- ============================================================
CREATE TABLE IF NOT EXISTS events (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(200)   NOT NULL,
    description  TEXT           DEFAULT NULL,
    location     VARCHAR(200)   NOT NULL,
    event_date   DATETIME       NOT NULL,
    capacity     SMALLINT UNSIGNED NOT NULL DEFAULT 50,
    organizer_id INT UNSIGNED   NOT NULL,
    status       ENUM('pending','published','rejected') NOT NULL DEFAULT 'pending',
    visibility   ENUM('public','members_only') NOT NULL DEFAULT 'members_only',
    media_path   VARCHAR(300)   DEFAULT NULL,      -- relative path e.g. uploads/events/banner.jpg
    created_at   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: registrations
-- RSVPs to published events (students, organizers, club managers).
-- Unique constraint prevents duplicate registrations.
-- ============================================================
CREATE TABLE IF NOT EXISTS registrations (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    event_id        INT UNSIGNED NOT NULL,
    registered_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_event (user_id, event_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: club_memberships
-- Tracks which students belong to which clubs.
-- status: pending (awaiting club manager approval) → approved | rejected
-- ============================================================
CREATE TABLE IF NOT EXISTS club_memberships (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id     INT UNSIGNED NOT NULL,
    club_admin_id  INT UNSIGNED NOT NULL,
    status         ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    requested_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at    TIMESTAMP    NULL DEFAULT NULL,
    UNIQUE KEY uq_student_club (student_id, club_admin_id),
    FOREIGN KEY (student_id)    REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (club_admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: announcements
-- Club managers post announcements to their club members.
-- ============================================================
CREATE TABLE IF NOT EXISTS announcements (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    club_admin_id INT UNSIGNED NOT NULL,
    title         VARCHAR(200) NOT NULL,
    body          TEXT         NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: event_feedback
-- Participants submit feedback after an event ends.
-- rating: 1-5 stars
-- ============================================================
CREATE TABLE IF NOT EXISTS event_feedback (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id    INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL DEFAULT 3,  -- 1 to 5
    comment     TEXT         DEFAULT NULL,
    submitted_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_feedback (event_id, user_id),       -- one per user per event
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: system_logs
-- Audit trail for key actions performed in the system.
-- ============================================================
CREATE TABLE IF NOT EXISTS system_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED  DEFAULT NULL,
    action      VARCHAR(100)  NOT NULL,
    detail      TEXT          DEFAULT NULL,
    ip_address  VARCHAR(45)   DEFAULT NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA — Demo accounts (passwords: "password123")
-- ============================================================
INSERT INTO users (full_name, email, password, role, club_name, club_code, club_status) VALUES
('System Admin',        'admin@alfaisal.edu',           '$2y$12$Rlq5lurm3uSFxVRH62J5q..FDyGuaRE3sqof079KPFEzyIap8QJs2', 'system_admin',    NULL,                     NULL,   NULL),
('Ahmad Ayman',         'ahmad@alfaisal.edu',           '$2y$12$Rlq5lurm3uSFxVRH62J5q..FDyGuaRE3sqof079KPFEzyIap8QJs2', 'student',         NULL,                     NULL,   NULL),
('Sara Al-Rashid',      'sara@alfaisal.edu',            '$2y$12$Rlq5lurm3uSFxVRH62J5q..FDyGuaRE3sqof079KPFEzyIap8QJs2', 'student',         NULL,                     NULL,   NULL),
('Khalid Organizer',    'khalid.org@alfaisal.edu',      '$2y$12$Rlq5lurm3uSFxVRH62J5q..FDyGuaRE3sqof079KPFEzyIap8QJs2', 'event_organizer', NULL,                     NULL,   NULL),
('Noura AI Club',       'ai.club@alfaisal.edu',         '$2y$12$Rlq5lurm3uSFxVRH62J5q..FDyGuaRE3sqof079KPFEzyIap8QJs2', 'club_admin',      'AI & Robotics Society',  'ARS',  'approved'),
('Faris CS Club',       'cs.club@alfaisal.edu',         '$2y$12$Rlq5lurm3uSFxVRH62J5q..FDyGuaRE3sqof079KPFEzyIap8QJs2', 'club_admin',      'Computer Science Club',  'CSC',  'approved');

-- ============================================================
-- NOTE: The password hash above corresponds to "password123"
-- Hash verified with bcrypt cost 12, compatible with PHP password_verify()
-- ============================================================
