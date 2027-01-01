-- Migration 042: Add fractional layout_format column to home_sections
-- Supports visual card-per-row formats like 1, 1.5, 2, 2.5, 3, 3.5, 4, 4.5, 5, 5.25
-- for both Desktop and Mobile views without breaking integer columns_per_row.

ALTER TABLE home_sections
    ADD COLUMN IF NOT EXISTS layout_format VARCHAR(20) NULL DEFAULT NULL AFTER columns_per_row;
