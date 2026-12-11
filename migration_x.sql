-- Run once in phpMyAdmin before turning on posting to X.

-- Tracks each activity's X post so a poster is never posted twice.
ALTER TABLE spiritual_activities
    ADD COLUMN x_status ENUM('posting', 'posted', 'failed') NULL,
    ADD COLUMN x_post_id VARCHAR(32) NULL,
    ADD COLUMN x_posted_at DATETIME NULL,
    ADD COLUMN x_error TEXT NULL;

-- The connected X account's tokens (one row). X replaces the refresh token
-- every time the 2-hour access token is renewed, so it lives here, not in
-- the config file.
CREATE TABLE x_auth (
    id TINYINT PRIMARY KEY,
    username VARCHAR(50) NOT NULL DEFAULT '',
    access_token TEXT NOT NULL,
    refresh_token TEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) DEFAULT CHARSET = utf8mb4;

-- Daily quotes and festival wishes that go straight to X (added 2026-12-11).
-- Run this part on its own if the lines above were run already.
CREATE TABLE x_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kind VARCHAR(20) NOT NULL,
    caption TEXT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    image_hash CHAR(64) NOT NULL UNIQUE,
    submitted_by VARCHAR(255) NULL,
    x_status ENUM('posting', 'posted', 'failed') NULL,
    x_post_id VARCHAR(32) NULL,
    x_posted_at DATETIME NULL,
    x_error TEXT NULL,
    created_at DATETIME NOT NULL
) DEFAULT CHARSET = utf8mb4;

-- Quotes and wishes wait for approval (added 2026-12-11). Run on its own
-- if the x_messages table already exists.
ALTER TABLE x_messages
    MODIFY x_status ENUM('posting', 'posted', 'failed', 'rejected') NULL,
    ADD COLUMN reviewed_by VARCHAR(100) NULL;
