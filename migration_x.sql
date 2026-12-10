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
