-- Migration 038: Add mobile_home_layout column for vertical mobile home formats
-- Example Design 1 (banner_top): top big image + 2-col × 3-row (6 cards) stacked vertically below.

ALTER TABLE `categories`
  ADD COLUMN IF NOT EXISTS `mobile_home_layout` VARCHAR(40) NOT NULL DEFAULT 'vertical_stack'
  COMMENT 'Mobile vertical layout (banner_top/banner_bottom/vertical_stack/vertical_banner_top/vertical_banner_bottom)'
  AFTER `mobile_home_format`;
