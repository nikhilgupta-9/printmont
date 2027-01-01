-- Columns used by the carousel and home layout admin pages. Only adds nullable/defaulted columns.
ALTER TABLE `home_sections`
  ADD COLUMN IF NOT EXISTS `layout_format` VARCHAR(50) NULL DEFAULT NULL AFTER `columns_per_row`;

ALTER TABLE `carousels`
  ADD COLUMN IF NOT EXISTS `show_title` TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `product_ids` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `category_ids` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `desktop_placement_rules` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `mobile_placement_rules` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `mobile_show_in_review` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `mobile_review_design_type` VARCHAR(50) NULL,
  ADD COLUMN IF NOT EXISTS `mobile_show_in_offer` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `mobile_offer_design_type` VARCHAR(50) NULL,
  ADD COLUMN IF NOT EXISTS `show_on_user_dashboard` ENUM('yes','no') NOT NULL DEFAULT 'no',
  ADD COLUMN IF NOT EXISTS `home_section_mobile_id` INT(11) NULL,
  ADD COLUMN IF NOT EXISTS `home_section_desktop_id` INT(11) NULL;
