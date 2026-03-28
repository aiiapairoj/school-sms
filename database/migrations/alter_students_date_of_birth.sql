-- Fix: Allow NULL for date_of_birth column
-- Date: 2026-03-28
-- Issue: Form allows empty date_of_birth but database has NOT NULL constraint

USE `school_management`;

ALTER TABLE `students` MODIFY COLUMN `date_of_birth` DATE DEFAULT NULL COMMENT 'วันเกิด';
