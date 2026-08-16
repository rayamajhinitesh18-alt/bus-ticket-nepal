-- Migration 002: Payment verification columns
-- Run: mysql -u root nepal_bus_ticket < database/migrations/002_add_payment_columns.sql
-- Safe to re-run: skips columns that already exist (MySQL 8+ / MariaDB 10.0.2+)

USE nepal_bus_ticket;

SET @db = DATABASE();

-- payment_proof (canonical upload path; screenshot_path kept for backward compatibility)
SET @exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'payment_proof'
);
SET @sql = IF(@exists = 0,
    'ALTER TABLE payments ADD COLUMN payment_proof VARCHAR(255) NULL DEFAULT NULL COMMENT ''Uploaded payment proof image path'' AFTER screenshot_path',
    'SELECT ''payment_proof already exists'' AS info'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- verification_notes
SET @exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'verification_notes'
);
SET @sql = IF(@exists = 0,
    'ALTER TABLE payments ADD COLUMN verification_notes TEXT NULL DEFAULT NULL COMMENT ''Admin notes on verification decision'' AFTER verified_at',
    'SELECT ''verification_notes already exists'' AS info'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Backfill payment_proof from legacy screenshot_path
UPDATE payments
SET payment_proof = screenshot_path
WHERE (payment_proof IS NULL OR payment_proof = '')
  AND screenshot_path IS NOT NULL
  AND screenshot_path != '';
