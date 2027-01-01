-- Migration 041: Full Doc 8 Manage Carousels Gaps
-- Adds show_title, direct product_ids/category_ids pickers, multi-checkbox placement rules,
-- and home_sections sync foreign keys for exact Before/After placement on live Home Page.

ALTER TABLE carousels
    ADD COLUMN IF NOT EXISTS show_title TINYINT(1) NOT NULL DEFAULT 1 AFTER title,
    ADD COLUMN IF NOT EXISTS product_ids TEXT NULL AFTER extra_product_id,
    ADD COLUMN IF NOT EXISTS category_ids VARCHAR(500) NULL AFTER desktop_home_category_id,
    ADD COLUMN IF NOT EXISTS desktop_placement_rules TEXT NULL AFTER desktop_anchor_position,
    ADD COLUMN IF NOT EXISTS mobile_placement_rules TEXT NULL AFTER mobile_anchor_position,
    ADD COLUMN IF NOT EXISTS home_section_desktop_id INT(11) NULL AFTER desktop_status,
    ADD COLUMN IF NOT EXISTS home_section_mobile_id INT(11) NULL AFTER mobile_status;
