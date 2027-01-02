<?php
require_once(__DIR__ . '/../config/database.php');

class CategoryLayoutModel {
    private $db;
    private $table = 'category_page_sections';

    public function __construct() {
        $this->db = new Database();
        $this->ensureTableAndSeed();
    }

    /**
     * Auto-create category_page_sections table and seed defaults if empty.
     */
    private function ensureTableAndSeed(): void {
        $conn = $this->db->getConnection();
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `page_target` ENUM('desktop', 'mobile') NOT NULL DEFAULT 'desktop',
            `section_type` VARCHAR(60) NOT NULL,
            `section_key` VARCHAR(100) NOT NULL,
            `label` VARCHAR(150) NOT NULL,
            `columns_per_row` INT NOT NULL DEFAULT 4,
            `is_slider` TINYINT(1) NOT NULL DEFAULT 0,
            `api_action` VARCHAR(150) DEFAULT NULL,
            `category_ids` TEXT DEFAULT NULL,
            `sub_category_ids` TEXT DEFAULT NULL,
            `product_ids` TEXT DEFAULT NULL,
            `product_limit` INT NOT NULL DEFAULT 8,
            `badge_text` VARCHAR(100) DEFAULT NULL,
            `background_image_url` VARCHAR(255) DEFAULT NULL,
            `banner_target_url` VARCHAR(255) DEFAULT NULL,
            `config_json` TEXT DEFAULT NULL,
            `display_order` INT NOT NULL DEFAULT 0,
            `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_target_key` (`page_target`, `section_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $conn->query($sql);

        $countRow = $this->db->fetch("SELECT COUNT(*) AS cnt FROM `{$this->table}`");
        if (!$countRow || (int)$countRow['cnt'] === 0) {
            $this->seedDefaults();
        }
    }

    /**
     * Default Desktop (15) & Mobile (26) sections matching CategoryPage.jsx 1:1.
     */
    public function getDefaultSections(): array {
        return [
            // ================= DESKTOP (15 sections) =================
            [
                'page_target' => 'desktop', 'section_type' => 'small_banner_carousel',
                'section_key' => 'cat_desk_small_banner_top', 'label' => 'Top Small Banner Carousel',
                'columns_per_row' => 1, 'is_slider' => 1, 'api_action' => 'category',
                'product_limit' => 8, 'config_json' => json_encode(['page' => 'category', 'height' => 140]), 'display_order' => 1, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'banner_small_pair',
                'section_key' => 'cat_desk_banner_small_1', 'label' => 'Small Banner Pair (Top)',
                'columns_per_row' => 2, 'is_slider' => 0, 'api_action' => 'banner_api.php',
                'product_limit' => 2, 'config_json' => json_encode(['sliceStart' => 0, 'sliceEnd' => 2]), 'display_order' => 2, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'before_after_slider',
                'section_key' => 'cat_desk_before_after', 'label' => 'Before / After Comparison Slider',
                'columns_per_row' => 1, 'is_slider' => 0,
                'config_json' => json_encode([
                    'beforeSrc' => 'uploads/category-banners/before-after/before_desktop.png',
                    'afterSrc' => 'uploads/category-banners/before-after/after_desktop.png',
                    'beforeLabel' => 'Without Printing', 'afterLabel' => 'With Printing', 'height' => '420px'
                ]), 'display_order' => 3, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'banner_small_pair',
                'section_key' => 'cat_desk_banner_small_2', 'label' => 'Small Banner Pair (Mid)',
                'columns_per_row' => 2, 'is_slider' => 0, 'api_action' => 'banner_api.php',
                'product_limit' => 2, 'config_json' => json_encode(['sliceStart' => 2, 'sliceEnd' => 4]), 'display_order' => 4, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'category_grid',
                'section_key' => 'cat_desk_category_grid', 'label' => 'Subcategories Grid Section',
                'columns_per_row' => 4, 'is_slider' => 0, 'product_limit' => 12,
                'display_order' => 5, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'product_carousel',
                'section_key' => 'cat_desk_new_arrivals', 'label' => 'New Arrivals',
                'columns_per_row' => 4, 'is_slider' => 1, 'api_action' => 'top_selection',
                'badge_text' => 'NEW ARRIVAL', 'product_limit' => 12, 'display_order' => 6, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'hero_carousel',
                'section_key' => 'cat_desk_hero_carousel', 'label' => 'Main Slider (Hero Carousel)',
                'columns_per_row' => 1, 'is_slider' => 1, 'api_action' => 'banner_api.php',
                'config_json' => json_encode(['carouselId' => 'catSmallCarousel']), 'display_order' => 7, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'product_carousel',
                'section_key' => 'cat_desk_best_sellers', 'label' => 'Best Sellers',
                'columns_per_row' => 4, 'is_slider' => 1, 'api_action' => 'top_deal',
                'badge_text' => 'BEST SELLER', 'product_limit' => 12, 'display_order' => 8, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'responsive_banner_set',
                'section_key' => 'banner_api7', 'label' => 'Responsive Banner Set',
                'columns_per_row' => 2, 'is_slider' => 0, 'api_action' => 'banner_api7',
                'display_order' => 9, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'personalized_gifts',
                'section_key' => 'cat_desk_personalized_gifts', 'label' => 'Personalized Gifts Section',
                'columns_per_row' => 4, 'is_slider' => 0, 'display_order' => 10, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'multi_column_banner',
                'section_key' => 'home_mid_section_2', 'label' => 'Four Image Banner Carousel',
                'columns_per_row' => 4, 'is_slider' => 1, 'api_action' => 'home_mid_section_2',
                'display_order' => 11, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'product_carousel',
                'section_key' => 'cat_desk_special_offers', 'label' => 'Special Offers',
                'columns_per_row' => 4, 'is_slider' => 1, 'api_action' => 'discount_for_you',
                'badge_text' => 'SPECIAL OFFER', 'product_limit' => 12, 'display_order' => 12, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'stats_banner',
                'section_key' => 'cat_desk_stats_banner', 'label' => 'Stats & Trust Banner',
                'columns_per_row' => 4, 'is_slider' => 0, 'display_order' => 13, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'customer_reviews',
                'section_key' => 'cat_desk_customer_reviews', 'label' => 'Customer Reviews Section',
                'columns_per_row' => 3, 'is_slider' => 1, 'display_order' => 14, 'status' => 'active'
            ],
            [
                'page_target' => 'desktop', 'section_type' => 'managed_carousels',
                'section_key' => 'cat_desk_managed_carousels', 'label' => 'Managed Carousels (Category)',
                'columns_per_row' => 4, 'is_slider' => 1, 'config_json' => json_encode(['page' => 'category']),
                'display_order' => 15, 'status' => 'active'
            ],

            // ================= MOBILE (28 sections) =================
            [
                'page_target' => 'mobile', 'section_type' => 'small_banner_carousel',
                'section_key' => 'cat_mob_small_banner_top', 'label' => 'Top Small Banner Carousel',
                'columns_per_row' => 1, 'is_slider' => 1, 'config_json' => json_encode(['page' => 'category']),
                'display_order' => 1, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_single',
                'section_key' => 'category_slider', 'label' => 'Top Single Banner Slider',
                'columns_per_row' => 1, 'is_slider' => 1, 'api_action' => 'category_slider',
                'display_order' => 2, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'before_after_slider',
                'section_key' => 'cat_mob_before_after', 'label' => 'Before / After Comparison Slider',
                'columns_per_row' => 1, 'is_slider' => 0,
                'config_json' => json_encode([
                    'beforeSrc' => 'uploads/category-banners/before-after/before_mobile.jpg',
                    'afterSrc' => 'uploads/category-banners/before-after/after_mobile.jpg',
                    'beforeLabel' => 'Without Printing', 'afterLabel' => 'With Printing', 'height' => '220px'
                ]), 'display_order' => 3, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_double',
                'section_key' => 'category_double', 'label' => 'Double Banner Carousel 1',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'category_double',
                'display_order' => 4, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_single',
                'section_key' => 'category_banner_slider', 'label' => 'Banner & Slider 1',
                'columns_per_row' => 1, 'is_slider' => 1, 'api_action' => 'category_banner_slider',
                'display_order' => 5, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'product_carousel',
                'section_key' => 'cat_mob_best_seller', 'label' => 'Best Seller (Carousel)',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'bestseller',
                'badge_text' => 'BEST SELLER', 'product_limit' => 10, 'display_order' => 6, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_single',
                'section_key' => 'category_banner_slider_2', 'label' => 'Banner & Slider 2',
                'columns_per_row' => 1, 'is_slider' => 1, 'api_action' => 'category_banner_slider_2',
                'display_order' => 7, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_category_grid',
                'section_key' => 'cat_mob_sub_grid_1', 'label' => 'Subcategory Grid 1 (3-Col)',
                'columns_per_row' => 3, 'is_slider' => 0, 'product_limit' => 9,
                'config_json' => json_encode(['slot' => 1, 'maxItems' => 9]), 'display_order' => 8, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_product_list',
                'section_key' => 'cat_mob_product_list_1', 'label' => '2-Column Product List 1',
                'columns_per_row' => 2, 'is_slider' => 0, 'api_action' => 'top_selection',
                'product_limit' => 6, 'display_order' => 9, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_double',
                'section_key' => 'category_double_2', 'label' => 'Double Banner Carousel 2',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'category_double_2',
                'display_order' => 10, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_offer_zone',
                'section_key' => 'cat_mob_offer_zone_1', 'label' => 'Top Discounts on Top Styles',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'top_deal',
                'badge_text' => '🔥 Offer Zone Activated', 'product_limit' => 8,
                'config_json' => json_encode(['offerGroup' => 'men']), 'display_order' => 11, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_single',
                'section_key' => 'category_banner_slider_3', 'label' => 'Banner & Slider 3',
                'columns_per_row' => 1, 'is_slider' => 1, 'api_action' => 'category_banner_slider_3',
                'display_order' => 12, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_category_grid',
                'section_key' => 'cat_mob_sub_grid_2', 'label' => 'Subcategory Grid 2 (3-Col)',
                'columns_per_row' => 3, 'is_slider' => 0, 'product_limit' => 9,
                'config_json' => json_encode(['slot' => 2, 'maxItems' => 9]), 'display_order' => 13, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_double',
                'section_key' => 'category_double_3', 'label' => 'Double Banner Carousel 3',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'category_double_3',
                'display_order' => 14, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_offer_zone',
                'section_key' => 'cat_mob_offer_zone_2', 'label' => 'Offer Zone Carousel 2',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'discount_for_you',
                'badge_text' => '🔥 Offer Zone Activated', 'product_limit' => 8,
                'config_json' => json_encode(['offerGroup' => 'women']), 'display_order' => 15, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_single',
                'section_key' => 'category_banner_slider_4', 'label' => 'Banner & Slider 4',
                'columns_per_row' => 1, 'is_slider' => 1, 'api_action' => 'category_banner_slider_4',
                'display_order' => 16, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_category_grid',
                'section_key' => 'cat_mob_sub_grid_3', 'label' => 'Subcategory Grid 3 (3-Col)',
                'columns_per_row' => 3, 'is_slider' => 0, 'product_limit' => 9,
                'config_json' => json_encode(['slot' => 3, 'maxItems' => 9]), 'display_order' => 17, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_double',
                'section_key' => 'category_double_4', 'label' => 'Double Banner Carousel 4',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'category_double_4',
                'display_order' => 18, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_offer_zone',
                'section_key' => 'cat_mob_offer_zone_3', 'label' => 'Offer Zone Carousel 3',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'top_selection',
                'badge_text' => '🔥 Offer Zone Activated', 'product_limit' => 8,
                'config_json' => json_encode(['offerGroup' => 'footwear']), 'display_order' => 19, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_single',
                'section_key' => 'category_banner_slider_5', 'label' => 'Banner & Slider 5',
                'columns_per_row' => 1, 'is_slider' => 1, 'api_action' => 'category_banner_slider_5',
                'display_order' => 20, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_category_grid_2col',
                'section_key' => 'cat_mob_sub_grid_4', 'label' => 'Subcategory Grid 4 (2-Col)',
                'columns_per_row' => 2, 'is_slider' => 0, 'product_limit' => 6,
                'config_json' => json_encode(['slot' => 4, 'maxItems' => 6]), 'display_order' => 21, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_banner_double',
                'section_key' => 'category_double_5', 'label' => 'Double Banner Carousel 5',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'category_double_5',
                'display_order' => 22, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_offer_zone',
                'section_key' => 'cat_mob_offer_zone_4', 'label' => 'Offer Zone Carousel 4',
                'columns_per_row' => 2, 'is_slider' => 1, 'api_action' => 'top_rated',
                'badge_text' => '🔥 Offer Zone Activated', 'product_limit' => 8,
                'config_json' => json_encode(['offerGroup' => 'kids']), 'display_order' => 23, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'mobile_product_list',
                'section_key' => 'cat_mob_product_list_2', 'label' => '2-Column Product List 2',
                'columns_per_row' => 2, 'is_slider' => 0, 'api_action' => 'top_deal',
                'product_limit' => 6, 'config_json' => json_encode(['offerGroup' => 'kids']),
                'display_order' => 24, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'about_category',
                'section_key' => 'cat_mob_about', 'label' => 'About this Category',
                'columns_per_row' => 1, 'is_slider' => 0, 'badge_text' => 'About this Category',
                'display_order' => 25, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'customer_reviews',
                'section_key' => 'cat_mob_customer_reviews', 'label' => 'Customer Reviews Section',
                'columns_per_row' => 1, 'is_slider' => 1, 'display_order' => 26, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'category_info_textfield',
                'section_key' => 'cat_mob_info_textfield', 'label' => 'Category Info Live Text Field',
                'columns_per_row' => 1, 'is_slider' => 0, 'display_order' => 27, 'status' => 'active'
            ],
            [
                'page_target' => 'mobile', 'section_type' => 'managed_carousels',
                'section_key' => 'cat_mob_managed_carousels', 'label' => 'Managed Carousels (Mobile)',
                'columns_per_row' => 2, 'is_slider' => 1, 'config_json' => json_encode(['page' => 'category']),
                'display_order' => 28, 'status' => 'active'
            ],
        ];
    }

    public function seedDefaults(?string $target = null): void {
        $conn = $this->db->getConnection();
        if ($target !== null && in_array($target, ['desktop', 'mobile'], true)) {
            $stmt = $conn->prepare("DELETE FROM `{$this->table}` WHERE `page_target` = ?");
            $stmt->bind_param('s', $target);
            $stmt->execute();
            $stmt->close();
        }

        foreach ($this->getDefaultSections() as $row) {
            if ($target !== null && $row['page_target'] !== $target) continue;
            $existing = $this->getSectionByKey($row['page_target'], $row['section_key']);
            if ($existing) continue;
            $this->createSection($row);
        }
    }

    public function getAllSections(string $target = 'desktop'): array {
        $target = in_array($target, ['desktop', 'mobile'], true) ? $target : 'desktop';
        return $this->db->fetchAll(
            "SELECT * FROM `{$this->table}` WHERE `page_target` = ? ORDER BY `display_order` ASC, `id` ASC",
            [$target]
        );
    }

    public function getActiveSections(string $target = 'desktop'): array {
        $target = in_array($target, ['desktop', 'mobile'], true) ? $target : 'desktop';
        return $this->db->fetchAll(
            "SELECT * FROM `{$this->table}` WHERE `page_target` = ? AND `status` = 'active' ORDER BY `display_order` ASC, `id` ASC",
            [$target]
        );
    }

    public function getSectionById(int $id): ?array {
        $row = $this->db->fetch("SELECT * FROM `{$this->table}` WHERE `id` = ?", [$id]);
        return $row ?: null;
    }

    public function getSectionByKey(string $target, string $key): ?array {
        $row = $this->db->fetch(
            "SELECT * FROM `{$this->table}` WHERE `page_target` = ? AND `section_key` = ?",
            [$target, $key]
        );
        return $row ?: null;
    }

    public function createSection(array $data): int {
        $target = in_array($data['page_target'] ?? '', ['desktop', 'mobile'], true) ? $data['page_target'] : 'desktop';
        if (!isset($data['display_order']) || (int)$data['display_order'] <= 0) {
            $maxRow = $this->db->fetch(
                "SELECT MAX(`display_order`) AS max_order FROM `{$this->table}` WHERE `page_target` = ?",
                [$target]
            );
            $data['display_order'] = ((int)($maxRow['max_order'] ?? 0)) + 1;
        }

        $sql = "INSERT INTO `{$this->table}` (
            `page_target`, `section_type`, `section_key`, `label`, `columns_per_row`,
            `is_slider`, `api_action`, `category_ids`, `sub_category_ids`, `product_ids`,
            `product_limit`, `badge_text`, `background_image_url`, `banner_target_url`,
            `config_json`, `display_order`, `status`
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return (int)$this->db->insert($sql, [
            $target,
            (string)$data['section_type'],
            (string)$data['section_key'],
            (string)$data['label'],
            (int)($data['columns_per_row'] ?? 4),
            (int)!empty($data['is_slider']),
            $data['api_action'] ?? null,
            $data['category_ids'] ?? null,
            $data['sub_category_ids'] ?? null,
            $data['product_ids'] ?? null,
            (int)($data['product_limit'] ?? 8),
            $data['badge_text'] ?? null,
            $data['background_image_url'] ?? null,
            $data['banner_target_url'] ?? null,
            $data['config_json'] ?? null,
            (int)$data['display_order'],
            in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active',
        ]);
    }

    public function updateSection(int $id, array $data): bool {
        $allowedFields = [
            'section_type', 'section_key', 'label', 'columns_per_row',
            'is_slider', 'api_action', 'category_ids', 'sub_category_ids',
            'product_ids', 'product_limit', 'badge_text', 'background_image_url',
            'banner_target_url', 'config_json', 'display_order', 'status'
        ];
        $sets = [];
        $types = '';
        $values = [];
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $sets[] = "`{$field}` = ?";
                $val = $data[$field];
                if (is_int($val)) {
                    $types .= 'i';
                } elseif (is_float($val)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
                $values[] = $val;
            }
        }
        if (empty($sets)) return false;

        $conn = $this->db->getConnection();
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $sets) . " WHERE `id` = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;
        $types .= 'i';
        $values[] = $id;
        $stmt->bind_param($types, ...$values);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool)$ok;
    }

    public function toggleSectionStatus(int $id, string $status): bool {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("UPDATE `{$this->table}` SET `status` = ? WHERE `id` = ?");
        if (!$stmt) return false;
        $stmt->bind_param('si', $status, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool)$ok;
    }

    public function updateSectionOrder(int $id, int $order): bool {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("UPDATE `{$this->table}` SET `display_order` = ? WHERE `id` = ?");
        if (!$stmt) return false;
        $stmt->bind_param('ii', $order, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool)$ok;
    }

    public function deleteSection(int $id): bool {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("DELETE FROM `{$this->table}` WHERE `id` = ?");
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool)$ok;
    }
}
