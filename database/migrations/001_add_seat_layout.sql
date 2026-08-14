-- Migration: Add seat_layout to buses table
-- Run in phpMyAdmin or: mysql -u root nepal_bus_ticket < database/migrations/001_add_seat_layout.sql

USE nepal_bus_ticket;

ALTER TABLE buses
ADD COLUMN seat_layout ENUM('30_seater', '42_seater', 'luxury') NOT NULL DEFAULT '42_seater'
AFTER total_seats;
