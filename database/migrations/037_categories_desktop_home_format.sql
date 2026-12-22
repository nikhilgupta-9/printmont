-- Migration 037: Add desktop_home_format column to categories
-- Supports row formats: banner_left, banner_right, 3_col, 2_col_banner_left, 2_col_banner_right.

ALTER TABLE `categories`
  ADD COLUMN IF NOT EXISTS `desktop_home_format` VARCHAR(30) NOT NULL DEFAULT '3_col'
  COMMENT 'Row format (banner_left/banner_right/3_col/2_col_banner_left/2_col_banner_right)'
  AFTER `desktop_home_design`;
