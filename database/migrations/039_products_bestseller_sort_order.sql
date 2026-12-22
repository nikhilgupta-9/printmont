-- Migration 039: Add dedicated bestseller_sort_order column for bestseller product ordering
-- Keeps general catalog products.sort_order untouched.

ALTER TABLE `products`
  ADD COLUMN IF NOT EXISTS `bestseller_sort_order` INT(11) NOT NULL DEFAULT 0
  AFTER `our_bestseller`;

-- Initialize existing bestsellers sequentially (1..N) ordered by created_at DESC, id ASC
SET @bs_rank := 0;
UPDATE `products` p
JOIN (
    SELECT id, (@bs_rank := @bs_rank + 1) AS new_order
    FROM `products`
    WHERE `our_bestseller` = 1
    ORDER BY `created_at` DESC, `id` ASC
) ranked ON p.id = ranked.id
SET p.bestseller_sort_order = ranked.new_order;
