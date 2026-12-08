-- Migration: 006_add_password_reset_to_users.sql
-- Description: Add reset_token and reset_token_expires_at columns for password reset flow

ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255);
ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token_expires_at TIMESTAMP;

CREATE INDEX IF NOT EXISTS idx_users_reset_token ON users(reset_token);
