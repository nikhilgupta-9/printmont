-- Migration 040: Fill Doc 8 (Manage Carousels) gaps
-- Adds User Dashboard visibility flag + independent Mobile Review/Offer fields.

ALTER TABLE `carousels`
  ADD COLUMN IF NOT EXISTS `show_on_user_dashboard` ENUM('yes','no') NOT NULL DEFAULT 'no' AFTER `show_on_about_us`,
  ADD COLUMN IF NOT EXISTS `mobile_show_in_review` TINYINT(1) NOT NULL DEFAULT 0 AFTER `offer_design_type`,
  ADD COLUMN IF NOT EXISTS `mobile_review_design_type` VARCHAR(50) NOT NULL DEFAULT '' AFTER `mobile_show_in_review`,
  ADD COLUMN IF NOT EXISTS `mobile_show_in_offer` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mobile_review_design_type`,
  ADD COLUMN IF NOT EXISTS `mobile_offer_design_type` VARCHAR(50) NOT NULL DEFAULT '' AFTER `mobile_show_in_offer`;

-- Sync existing rows' mobile review/offer defaults from shared columns
UPDATE `carousels`
SET `mobile_show_in_review` = `show_in_review`,
    `mobile_review_design_type` = COALESCE(`review_design_type`, ''),
    `mobile_show_in_offer` = `show_in_offer`,
    `mobile_offer_design_type` = COALESCE(`offer_design_type`, '')
WHERE `mobile_show_in_review` = 0 AND `mobile_show_in_offer` = 0;
