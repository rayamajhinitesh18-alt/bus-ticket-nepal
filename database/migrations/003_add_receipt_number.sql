-- Migration 003: Receipt number for approved payments
-- Run: mysql -u root nepal_bus_ticket < database/migrations/003_add_receipt_number.sql

USE nepal_bus_ticket;

SET @db = DATABASE();

SET @exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'receipt_number'
);
SET @sql = IF(@exists = 0,
    'ALTER TABLE payments ADD COLUMN receipt_number VARCHAR(30) NULL DEFAULT NULL COMMENT ''Generated when payment is approved'' AFTER verification_notes',
    'SELECT ''receipt_number already exists'' AS info'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Unique index (allows multiple NULLs)
SET @idx = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'payments' AND INDEX_NAME = 'uniq_payments_receipt'
);
SET @sql = IF(@idx = 0,
    'CREATE UNIQUE INDEX uniq_payments_receipt ON payments (receipt_number)',
    'SELECT ''uniq_payments_receipt already exists'' AS info'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
