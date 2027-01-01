<?php
require_once(__DIR__ . '/../models/HomeLayoutModel.php');
require_once(__DIR__ . '/../models/BannerModel.php');
require_once(__DIR__ . '/../includes/image-upload-helper.php');
require_once(__DIR__ . '/../includes/category-edit-helpers.php');

class HomeLayoutController {
    private HomeLayoutModel $layoutModel;
    private BannerModel $bannerModel;
    private Database $db;

    public function __construct() {
        $this->layoutModel = new HomeLayoutModel();
        $this->bannerModel = new BannerModel();
        $this->db = new Database();
    }

    /**
     * Check whether a section is served from the `sliders` table instead of `banners`/`banner_sections`.
     */
    private function isSliderTableSection(string $sectionType, string $sectionKey): bool {
        return in_array($sectionKey, ['home_hero', 'mobile_hero_slider'], true)
            || in_array($sectionType, ['small_banner_carousel', 'small_banner_slider', 'small_height_carousel'], true)
            || strpos($sectionKey, 'small_banner') !== false;
    }

    /**
     * Fetch matching live rows from the `sliders` table (mirrors api/home-layout-api.php).
     */
    private function getSliderTableBanners(string $sectionType, string $sectionKey): array {
        if ($sectionKey === 'home_hero' || $sectionKey === 'mobile_hero_slider') {
            return $this->db->fetchAll(
                "SELECT id, title, '' as description,
                        desktop_image as image_url_desktop, mobile_image as image_url_mobile,
                        desktop_image as large, mobile_image as small,
                        desktop_url as target_url, mobile_url,
                        desktop_sort_order as display_order, status
                 FROM sliders
                 WHERE slider_type = 'main' AND status = 'active'
                   AND (start_date IS NULL OR start_date <= CURDATE())
                   AND (end_date IS NULL OR end_date >= CURDATE())
                 ORDER BY desktop_sort_order ASC, id ASC"
            );
        }

        $allSmall = $this->db->fetchAll(
            "SELECT id, title, '' as description,
                    desktop_image as image_url_desktop, mobile_image as image_url_mobile,
                    desktop_image as large, mobile_image as small,
                    desktop_url as target_url, mobile_url,
                    desktop_sort_order as display_order, status,
                    target_section, placement_rules
             FROM sliders
             WHERE slider_type = 'small' AND status = 'active'
               AND (start_date IS NULL OR start_date <= CURDATE())
               AND (end_date IS NULL OR end_date >= CURDATE())
             ORDER BY desktop_sort_order ASC, id ASC"
        );
        $matched = array_filter($allSmall, function($sl) use ($sectionKey) {
            $t = $sl['target_section'] ?? '';
            $r = $sl['placement_rules'] ?? '';
            return $t === $sectionKey || ($t !== '' && stripos($t, $sectionKey) !== false) || ($r !== '' && stripos($r, $sectionKey) !== false);
        });
        if (empty($matched)) {
            $matched = array_filter($allSmall, function($sl) {
                $t = $sl['target_section'] ?? '';
                return empty($t) || $t === 'small_banner_slider' || $t === 'home_hero';
            });
        }
        return array_values($matched);
    }

    /**
     * Get sections for the layout manager (both active and inactive).
     */
    public function getSections(string $target): array {
        $sections = $this->layoutModel->getAllSections($target);
        
        // For banner/slider sections, fetch their associated banner images (matching api/home-layout-api.php).
        // For category-linked sections, attach live category_config from `categories` table.
        $catSectionTypes = ['category_home_section', 'compact_grid', 'compact_category_grid', 'category_mosaic', 'category_slide_row', 'featured_grid'];
        foreach ($sections as &$section) {
            $secType = (string)($section['section_type'] ?? '');
            $secKey = (string)($section['section_key'] ?? '');
            $isBannerType = in_array($secType, ['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel'], true);

            if ($isBannerType && $this->isSliderTableSection($secType, $secKey)) {
                $section['banner_source'] = 'sliders';
                $section['banners'] = $this->getSliderTableBanners($secType, $secKey);
            } elseif ($isBannerType) {
                $section['banner_source'] = 'banners';
                $sectionDbRow = $this->db->fetch(
                    "SELECT id FROM banner_sections WHERE section_key = ? LIMIT 1",
                    [$secKey]
                );
                if ($sectionDbRow) {
                    $section['banners'] = $this->bannerModel->getBannersBySection((int)$sectionDbRow['id']);
                } else {
                    $section['banners'] = [];
                }
            } else {
                $section['banner_source'] = '';
                $section['banners'] = [];
            }

            if (in_array($secType, $catSectionTypes, true) && !empty($section['category_ids'])) {
                $catId = (int)explode(',', (string)$section['category_ids'])[0];
                if ($catId > 0) {
                    $catRow = $this->db->fetch(
                        "SELECT id, name, slug, level, image, desktop_home_show, desktop_home_design, desktop_home_format,
                                desktop_home_order, desktop_home_tag, desktop_bg_color, desktop_bg_image, desktop_image,
                                mobile_home_show, mobile_home_design, mobile_home_format, mobile_home_layout,
                                mobile_home_order, mobile_bg_color, mobile_bg_image, mobile_image
                         FROM categories WHERE id = ? LIMIT 1",
                        [$catId]
                    );
                    if ($catRow) {
                        $section['category_config'] = $catRow;
                    }
                }
            }
        }
        unset($section);
        return $sections;
    }

    /**
     * Toggle the status of a section.
     */
    public function toggleSection(int $id, string $status): array {
        if (!in_array($status, ['active', 'inactive'])) {
            return ['success' => false, 'error' => 'Invalid status.'];
        }
        $success = $this->layoutModel->toggleSectionStatus($id, $status);
        if ($success) {
            return ['success' => true, 'message' => 'Section status updated successfully.'];
        }
        return ['success' => false, 'error' => 'Failed to update section status.'];
    }

    /**
     * Update order of multiple sections.
     */
    public function reorderSections(array $sectionIds): array {
        foreach ($sectionIds as $index => $id) {
            $this->layoutModel->updateSectionOrder((int)$id, $index + 1);
        }
        return ['success' => true, 'message' => 'Sections reordered successfully.'];
    }

    /**
     * Delete a section.
     */
    public function deleteSection(int $id): array {
        $section = $this->layoutModel->getSectionById($id);
        if (!$section) {
            return ['success' => false, 'error' => 'Section not found.'];
        }

        // If it's a banner/slider section, clean up associated banners and files
        // ONLY when no other home_sections row (e.g., the opposite device) shares this section_key.
        $isBannerType = in_array($section['section_type'], ['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel']);
        if ($isBannerType) {
            $sharedRef = $this->db->fetch(
                "SELECT id FROM home_sections WHERE section_key = ? AND id != ? LIMIT 1",
                [$section['section_key'], $id]
            );
            if (!$sharedRef) {
                $sectionDbRow = $this->db->fetch(
                    "SELECT id FROM banner_sections WHERE section_key = ? LIMIT 1",
                    [$section['section_key']]
                );
                if ($sectionDbRow) {
                    $sectionId = (int)$sectionDbRow['id'];
                    $banners = $this->bannerModel->getBannersBySection($sectionId);
                    $uploadsRoot = realpath(__DIR__ . '/../uploads');
                    foreach ($banners as $b) {
                        $this->bannerModel->deleteBanner((int)$b['id']);
                        foreach (['image_url_desktop', 'image_url_mobile'] as $col) {
                            $relPath = ltrim((string)($b[$col] ?? ''), '/');
                            if ($relPath === '' || preg_match('/^https?:\/\//i', $relPath)) continue;
                            $stillUsed = $this->db->fetch(
                                "SELECT id FROM banners WHERE image_url_desktop = ? OR image_url_mobile = ? LIMIT 1",
                                [$b[$col], $b[$col]]
                            );
                            if ($stillUsed) continue;
                            $absPath = realpath(__DIR__ . '/../' . $relPath);
                            if ($absPath && $uploadsRoot && str_starts_with($absPath, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($absPath)) {
                                @unlink($absPath);
                            }
                        }
                    }
                    // Delete banner section
                    $this->db->execute(
                        "DELETE FROM banner_sections WHERE id = ?",
                        [$sectionId]
                    );
                }
            }
        }

        $success = $this->layoutModel->deleteSection($id);
        if ($success) {
            return ['success' => true, 'message' => 'Section deleted successfully.'];
        }
        return ['success' => false, 'error' => 'Failed to delete section.'];
    }

    /**
     * Duplicate a section structure.
     */
    public function duplicateSection(int $id): array {
        $section = $this->layoutModel->getSectionById($id);
        if (!$section) {
            return ['success' => false, 'error' => 'Section not found.'];
        }

        $newKey = $section['section_key'] . '_copy_' . time();
        $baseLabel = !empty(trim($section['label'] ?? '')) ? trim($section['label']) : ucwords(str_replace(['_', '-'], ' ', $section['section_key']));
        $newLabel = $baseLabel . ' (Copy)';

        // Position directly below the source section
        $targetOrder = (int)$section['display_order'] + 1;
        $this->db->execute(
            "UPDATE home_sections SET display_order = display_order + 1 WHERE page_target = ? AND display_order >= ?",
            [$section['page_target'], $targetOrder]
        );

        $data = [
            'page_target' => $section['page_target'],
            'section_type' => $section['section_type'],
            'section_key' => $newKey,
            'label' => $newLabel,
            'columns_per_row' => $section['columns_per_row'],
            'layout_format' => $section['layout_format'] ?? null,
            'is_slider' => $section['is_slider'],
            'api_action' => $section['api_action'],
            'category_ids' => $section['category_ids'] ?? null,
            'sub_category_ids' => $section['sub_category_ids'] ?? null,
            'product_ids' => $section['product_ids'] ?? null,
            'product_limit' => $section['product_limit'],
            'badge_text' => $section['badge_text'],
            'background_image_url' => $section['background_image_url'],
            'display_order' => $targetOrder,
            'status' => $section['status'] ?? 'active'
        ];

        $newId = $this->layoutModel->createSection($data);
        if (!$newId) {
            return ['success' => false, 'error' => 'Failed to duplicate section.'];
        }

        // If it's a banner/slider type, duplicate banner_sections and banner images
        $isBannerType = in_array($section['section_type'], ['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel']);
        if ($isBannerType) {
            $origBannerSec = $this->db->fetch(
                "SELECT id FROM banner_sections WHERE section_key = ? LIMIT 1",
                [$section['section_key']]
            );
            if ($origBannerSec) {
                $newBannerSectionId = $this->db->insert(
                    "INSERT INTO banner_sections (page, section_key, label, columns_per_row, is_slider, status) 
                     VALUES (?, ?, ?, ?, ?, 'active')",
                    [$section['page_target'], $newKey, $newLabel, $section['columns_per_row'], $section['is_slider']]
                );

                if ($newBannerSectionId) {
                    $originalBanners = $this->bannerModel->getBannersBySection((int)$origBannerSec['id']);
                    foreach ($originalBanners as $b) {
                        $this->bannerModel->createBanner([
                            'title' => $b['title'] ?? 'Banner',
                            'description' => $b['description'] ?? '',
                            'image_url_desktop' => $b['image_url_desktop'] ?? '',
                            'image_url_mobile' => $b['image_url_mobile'] ?? '',
                            'target_url' => $b['target_url'] ?? '',
                            'section_id' => $newBannerSectionId,
                            'display_order' => $b['display_order'] ?? 1,
                            'status' => 'active',
                            'start_date' => $b['start_date'] ?? null,
                            'end_date' => $b['end_date'] ?? null
                        ]);
                    }
                }
            }
        }

        return [
            'success' => true,
            'message' => 'Section duplicated successfully!',
            'id' => $newId,
            'display_order' => $targetOrder,
            'page_target' => $section['page_target']
        ];
    }

    /**
     * Create a layout section (Banners, Sliders, or Products).
     */
    public function createSection(array $post, array $files): array {
        $pageTarget = in_array(($post['page_target'] ?? 'desktop'), ['desktop', 'mobile'], true) ? $post['page_target'] : 'desktop';
        $sectionType = trim((string)($post['section_type'] ?? ''));
        $label = trim((string)($post['label'] ?? ''));
        $rawStatus = $post['status'] ?? 'active';
        $status = in_array($rawStatus, ['active', 'inactive'], true) ? $rawStatus : 'active';

        if (empty($sectionType)) {
            return ['success' => false, 'error' => 'Section type is required.'];
        }

        // Determine unique section key
        $sectionKey = trim((string)($post['section_key'] ?? ''));
        if (empty($sectionKey)) {
            $keyBase = !empty($label) ? $label : $sectionType;
            $sectionKey = 'sec_' . trim(preg_replace('/_+/', '_', strtolower(preg_replace('/[^A-Za-z0-9]/', '_', $keyBase))), '_') . '_' . time();
        }
        $existingKey = $this->layoutModel->getSectionByKey($pageTarget, $sectionKey);
        if ($existingKey) {
            return ['success' => false, 'error' => "Section key '{$sectionKey}' already exists on {$pageTarget}. Use a unique key or leave it blank to auto-generate."];
        }

        $maxOrder = $this->layoutModel->getMaxOrder($pageTarget);

        $isSlider = in_array($sectionType, ['slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel']) ? 1 : 0;
        $isBannerType = in_array($sectionType, ['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel']);

        $layoutFormat = $this->normalizeLayoutFormat($post['layout_format'] ?? null, $pageTarget, $sectionType);

        if ($isBannerType) {
            $columnsPerRow = ($layoutFormat !== null && is_numeric($layoutFormat)) ? max(1, (int)round((float)$layoutFormat)) : max(1, (int)($post['columns_per_row'] ?? 1));
            $uploadErrors = [];

            if (!$this->isSliderTableSection($sectionType, $sectionKey)) {
                // Reuse existing banner_sections row only if not already owned by another section
                $existingBs = $this->db->fetch("SELECT id FROM banner_sections WHERE section_key = ? LIMIT 1", [$sectionKey]);
                if ($existingBs) {
                    $bannerSectionId = (int)$existingBs['id'];
                    $this->db->execute(
                        "UPDATE banner_sections SET page = ?, label = ?, columns_per_row = ?, is_slider = ?, status = 'active', updated_at = NOW() WHERE id = ?",
                        [$pageTarget, $label, $columnsPerRow, $isSlider, $bannerSectionId]
                    );
                } else {
                    $bannerSectionId = $this->db->insert(
                        "INSERT INTO banner_sections (page, section_key, label, columns_per_row, is_slider, status) 
                         VALUES (?, ?, ?, ?, ?, 'active')",
                        [$pageTarget, $sectionKey, $label, $columnsPerRow, $isSlider]
                    );
                }

                if (!$bannerSectionId) {
                    return ['success' => false, 'error' => 'Failed to create banner section database record.'];
                }

                // Upload and create individual banners (if any were provided)
                $uploadErrors = $this->saveBannersForSection((int)$bannerSectionId, $post, $files);
            }

            // Create entry in home_sections
            $data = [
                'page_target' => $pageTarget,
                'section_type' => $sectionType,
                'section_key' => $sectionKey,
                'label' => $label,
                'columns_per_row' => $columnsPerRow,
                'layout_format' => $layoutFormat,
                'is_slider' => $isSlider,
                'display_order' => $maxOrder + 1,
                'status' => $status
            ];
            
            $id = $this->layoutModel->createSection($data);
            if ($id) {
                if (!empty($uploadErrors)) {
                    return ['success' => false, 'error' => 'Section created, but some images failed to upload: ' . implode(' | ', $uploadErrors), 'id' => $id];
                }
                return ['success' => true, 'message' => ucfirst($sectionType) . ' section created successfully!', 'id' => $id];
            }
        } else {
            // Product, Category, or Custom Section Creation
            $isProductType = in_array($sectionType, ['product_carousel', 'mobile_list', 'compact_grid', 'compact_product_grid', 'featured_grid']);
            $isCatType = in_array($sectionType, ['category_home_section', 'compact_grid', 'compact_category_grid', 'category_mosaic', 'category_slide_row', 'featured_grid']);
            $apiAction = !empty($post['api_action']) ? $post['api_action'] : ($sectionType === 'category_home_section' ? 'category_home' : ($isProductType ? 'bestseller' : null));
            $colsValue = ($layoutFormat !== null && is_numeric($layoutFormat)) ? max(1, (int)round((float)$layoutFormat)) : max(1, (int)($post['columns_per_row'] ?? 2));

            $bgValue = !empty($post['background_image_url']) ? trim($post['background_image_url']) : null;
            if ($isCatType && !empty($post['cat_bg_color']) && trim($post['cat_bg_color']) !== '') {
                $bgValue = trim($post['cat_bg_color']);
            }

            $data = [
                'page_target' => $pageTarget,
                'section_type' => $sectionType,
                'section_key' => $sectionKey,
                'label' => $label,
                'columns_per_row' => $colsValue,
                'layout_format' => $layoutFormat,
                'api_action' => $apiAction,
                'category_ids' => !empty($post['category_ids']) ? $post['category_ids'] : null,
                'sub_category_ids' => !empty($post['sub_category_ids']) ? $post['sub_category_ids'] : null,
                'product_ids' => !empty($post['product_ids']) ? $post['product_ids'] : null,
                'product_limit' => !empty($post['product_limit']) ? (int)$post['product_limit'] : 10,
                'badge_text' => !empty($post['badge_text']) ? $post['badge_text'] : null,
                'background_image_url' => $bgValue,
                'display_order' => $maxOrder + 1,
                'status' => $status
            ];

            $id = $this->layoutModel->createSection($data);
            if ($id) {
                if ($isCatType && !empty($post['category_ids'])) {
                    $syncedBg = $this->syncCategoryCustomization((int)explode(',', (string)$post['category_ids'])[0], $pageTarget, $post, $files);
                    if (!empty($syncedBg)) {
                        $this->layoutModel->updateSection($id, array_merge($data, ['background_image_url' => $syncedBg]));
                    }
                }
                return ['success' => true, 'message' => 'Section created successfully!', 'id' => $id];
            }
        }

        return ['success' => false, 'error' => 'Failed to create section.'];
    }

    /**
     * Update layout section configurations or banners.
     */
    public function updateSection(int $id, array $post, array $files): array {
        $section = $this->layoutModel->getSectionById($id);
        if (!$section) {
            return ['success' => false, 'error' => 'Section not found.'];
        }

        $post['page_target'] = in_array(($post['page_target'] ?? ''), ['desktop', 'mobile'], true)
            ? $post['page_target']
            : ($section['page_target'] ?? 'desktop');

        $label = isset($post['label']) ? trim($post['label']) : ($section['label'] ?? '');

        $sectionType = trim((string)($post['section_type'] ?? ''));
        if ($sectionType === '') {
            $sectionType = $section['section_type'];
        }
        $layoutFormat = $section['layout_format'] ?? null;
        if (array_key_exists('layout_format', $post)) {
            $layoutFormat = $this->normalizeLayoutFormat($post['layout_format'], $post['page_target'], $sectionType);
        }
        $columnsPerRow = ($layoutFormat !== null && is_numeric($layoutFormat))
            ? max(1, (int)round((float)$layoutFormat))
            : max(1, (int)($post['columns_per_row'] ?? ($section['columns_per_row'] ?: 1)));
        $isSlider = in_array($sectionType, ['slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel']) ? 1 : 0;
        $isBannerType = in_array($sectionType, ['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel']);

        $uploadErrors = [];
        $bannersSubmitted = (($post['banners_submitted'] ?? '') === '1') || isset($post['banner_titles']);
        $isSliderTable = $this->isSliderTableSection($sectionType, (string)$section['section_key']);

        if ($isBannerType && !$isSliderTable) {
            $sectionDbRow = $this->db->fetch(
                "SELECT id FROM banner_sections WHERE section_key = ? LIMIT 1",
                [$section['section_key']]
            );

            if ($sectionDbRow) {
                $bannerSectionId = (int)$sectionDbRow['id'];
                $this->db->execute(
                    "UPDATE banner_sections SET label = ?, columns_per_row = ?, is_slider = ?, updated_at = NOW() WHERE id = ?",
                    [$label, $columnsPerRow, $isSlider, $bannerSectionId]
                );

                // Only rewrite banners when banner slots were actually submitted by the form
                if ($bannersSubmitted) {
                    $uploadErrors = $this->saveBannersForSection($bannerSectionId, $post, $files);
                }
            } else {
                $bannerSectionId = $this->db->insert(
                    "INSERT INTO banner_sections (page, section_key, label, columns_per_row, is_slider, status) 
                     VALUES (?, ?, ?, ?, ?, 'active')",
                    [$section['page_target'], $section['section_key'], $label, $columnsPerRow, $isSlider]
                );
                if ($bannerSectionId && $bannersSubmitted) {
                    $uploadErrors = $this->saveBannersForSection((int)$bannerSectionId, $post, $files);
                }
            }
        }

        $isProductType = in_array($sectionType, ['product_carousel', 'mobile_list', 'compact_grid', 'compact_product_grid', 'featured_grid']);
        $isCatType = in_array($sectionType, ['category_home_section', 'compact_grid', 'compact_category_grid', 'category_mosaic', 'category_slide_row', 'featured_grid']);

        // Preserve existing DB columns when the corresponding option panel is disabled/omitted from POST
        $apiAction = array_key_exists('api_action', $post)
            ? (trim((string)$post['api_action']) !== '' ? trim((string)$post['api_action']) : null)
            : ($section['api_action'] ?? ($sectionType === 'category_home_section' ? 'category_home' : ($isProductType ? 'bestseller' : null)));

        $categoryIds = array_key_exists('category_ids', $post)
            ? (trim((string)$post['category_ids']) !== '' ? trim((string)$post['category_ids']) : null)
            : ($section['category_ids'] ?? null);

        $subCategoryIds = array_key_exists('sub_category_ids', $post)
            ? (trim((string)$post['sub_category_ids']) !== '' ? trim((string)$post['sub_category_ids']) : null)
            : ($section['sub_category_ids'] ?? null);

        $productIds = array_key_exists('product_ids', $post)
            ? (trim((string)$post['product_ids']) !== '' ? trim((string)$post['product_ids']) : null)
            : ($section['product_ids'] ?? null);

        $productLimit = array_key_exists('product_limit', $post) && (int)$post['product_limit'] > 0
            ? (int)$post['product_limit']
            : (int)($section['product_limit'] ?? 10);

        $badgeText = array_key_exists('badge_text', $post)
            ? (trim((string)$post['badge_text']) !== '' ? trim((string)$post['badge_text']) : null)
            : ($section['badge_text'] ?? null);

        $bgValue = array_key_exists('background_image_url', $post)
            ? (trim((string)$post['background_image_url']) !== '' ? trim((string)$post['background_image_url']) : null)
            : ($section['background_image_url'] ?? null);

        if ($isCatType && !empty($post['cat_bg_color']) && trim($post['cat_bg_color']) !== '') {
            $bgValue = trim($post['cat_bg_color']);
        }
        if ($isCatType && !empty($categoryIds) && !empty($post['sync_category_config'])) {
            $syncedBg = $this->syncCategoryCustomization((int)explode(',', (string)$categoryIds)[0], $post['page_target'], $post, $files);
            if (!empty($syncedBg)) {
                $bgValue = $syncedBg;
            }
        }

        $rawStatusVal = $post['status'] ?? '';
        $statusVal = in_array($rawStatusVal, ['active', 'inactive'], true)
            ? $rawStatusVal
            : ($section['status'] ?? 'active');

        $data = [
            'section_type' => $sectionType,
            'label' => $label,
            'columns_per_row' => $columnsPerRow,
            'layout_format' => $layoutFormat,
            'is_slider' => $isSlider,
            'api_action' => $apiAction,
            'category_ids' => $categoryIds,
            'sub_category_ids' => $subCategoryIds,
            'product_ids' => $productIds,
            'product_limit' => $productLimit,
            'badge_text' => $badgeText,
            'background_image_url' => $bgValue,
            'status' => $statusVal
        ];

        $success = $this->layoutModel->updateSection($id, $data);

        if ($success) {
            if (!empty($uploadErrors)) {
                return ['success' => false, 'error' => 'Section updated, but some images failed to upload: ' . implode(' | ', $uploadErrors)];
            }
            return ['success' => true, 'message' => 'Section updated successfully!'];
        }
        return ['success' => false, 'error' => 'Failed to update section settings.'];
    }

    /**
     * Process banner files and save them to the database (handles create, update, and deletions).
     * Returns an array of upload error strings (empty if all uploads succeeded).
     */
    private function saveBannersForSection(int $bannerSectionId, array $post, array $files): array {
        $errors = [];
        $bannersSubmitted = (($post['banners_submitted'] ?? '') === '1') || isset($post['banner_titles']);
        if (!$bannersSubmitted) {
            return $errors;
        }

        // Delete all banner database records for this section before re-inserting submitted slots
        $this->db->execute("DELETE FROM banners WHERE section_id = ?", [$bannerSectionId]);

        $pageTarget = $post['page_target'] ?? 'desktop';

        // Iterate through all slots submitted in the post
        if (!empty($post['banner_titles']) && is_array($post['banner_titles'])) {
            foreach ($post['banner_titles'] as $index => $title) {
                $desktopPath = trim((string)($post['existing_desktop'][$index] ?? ''));
                $mobilePath = trim((string)($post['existing_mobile'][$index] ?? ''));

                $newDesktopUploaded = false;
                $newMobileUploaded = false;

                // Check if a new desktop image was uploaded
                if (!empty($files['images_desktop']['name'][$index])) {
                    $fileDesktop = [
                        'name' => $files['images_desktop']['name'][$index],
                        'type' => $files['images_desktop']['type'][$index] ?? '',
                        'tmp_name' => $files['images_desktop']['tmp_name'][$index],
                        'error' => $files['images_desktop']['error'][$index] ?? 0,
                        'size' => $files['images_desktop']['size'][$index] ?? 0
                    ];
                    $uploadRes = $this->uploadImageFile($fileDesktop, 'desktop');
                    if (is_string($uploadRes) && !empty($uploadRes)) {
                        $desktopPath = $uploadRes;
                        $newDesktopUploaded = true;
                    } elseif (is_array($uploadRes) && !empty($uploadRes['error'])) {
                        $errors[] = "Slot #" . ((int)$index + 1) . " (desktop): " . $uploadRes['error'];
                    }
                }

                // Check if a new mobile image was uploaded
                if (!empty($files['images_mobile']['name'][$index])) {
                    $fileMobile = [
                        'name' => $files['images_mobile']['name'][$index],
                        'type' => $files['images_mobile']['type'][$index] ?? '',
                        'tmp_name' => $files['images_mobile']['tmp_name'][$index],
                        'error' => $files['images_mobile']['error'][$index] ?? 0,
                        'size' => $files['images_mobile']['size'][$index] ?? 0
                    ];
                    $uploadRes = $this->uploadImageFile($fileMobile, 'mobile');
                    if (is_string($uploadRes) && !empty($uploadRes)) {
                        $mobilePath = $uploadRes;
                        $newMobileUploaded = true;
                    } elseif (is_array($uploadRes) && !empty($uploadRes['error'])) {
                        $errors[] = "Slot #" . ((int)$index + 1) . " (mobile): " . $uploadRes['error'];
                    }
                }

                if ($pageTarget === 'mobile') {
                    // Mobile section: preserve existing desktop path if shared between devices
                    $img = $newMobileUploaded ? $mobilePath : ($newDesktopUploaded ? $desktopPath : ($mobilePath ?: $desktopPath));
                    if (empty($img)) {
                        continue;
                    }
                    $mobilePath = $img;
                    if (empty($desktopPath)) {
                        $desktopPath = $img;
                    }
                } else {
                    // Desktop section: Clean desktop handling with optional mobile override
                    if ($newDesktopUploaded && !$newMobileUploaded && empty($mobilePath)) {
                        $mobilePath = $desktopPath;
                    }
                    if (empty($desktopPath)) {
                        $desktopPath = $mobilePath;
                    }
                    if (empty($desktopPath)) {
                        continue;
                    }
                }

                // Create banner record
                $bannerData = [
                    'title' => !empty($title) ? trim($title) : 'Banner ' . ((int)$index + 1),
                    'description' => '',
                    'image_url_desktop' => $desktopPath,
                    'image_url_mobile' => $mobilePath ?: $desktopPath,
                    'target_url' => !empty($post['banner_targets'][$index]) ? trim($post['banner_targets'][$index]) : '',
                    'section_id' => $bannerSectionId,
                    'display_order' => (int)$index + 1,
                    'status' => 'active',
                    'start_date' => null,
                    'end_date' => null
                ];

                $this->bannerModel->createBanner($bannerData);
            }
        }
        return $errors;
    }

    private function normalizeLayoutFormat($raw, string $pageTarget, string $sectionType): ?string {
        if ($raw === null) return null;
        $rawFmt = trim((string)$raw);
        if ($rawFmt === '') return null;
        // Preserve named grid & category formats (e.g. 2x2, 2x3, 3x3, 1x1, banner_left, 3_col)
        $allowedNamed = [
            '1x1', '2x2', '2x3', '2x4', '2x6', '2x8', '3x2', '3x3',
            'banner_left', 'banner_right', '3_col', '2_col_banner_left', '2_col_banner_right',
            'banner_top', 'banner_bottom', 'vertical_stack', 'vertical_banner_top', 'vertical_banner_bottom',
        ];
        if (in_array($rawFmt, $allowedNamed, true)) {
            return $rawFmt;
        }
        if (is_numeric($rawFmt) && (float)$rawFmt >= 1 && (float)$rawFmt <= 8) {
            $fmtNum = (float)$rawFmt;
            // Only product carousels enforce desktop >= 4.5 cards/row; banner sliders use 1-4 columns.
            $isProductCarousel = in_array($sectionType, ['product_carousel', 'compact_product_grid'], true);
            if ($isProductCarousel && $pageTarget === 'desktop' && $fmtNum < 4.5) {
                $fmtNum = 4.5;
            }
            return rtrim(rtrim(number_format($fmtNum, 2, '.', ''), '0'), '.');
        }
        return null;
    }

    /**
     * Sync category home customization fields (design, format, layout, bg color, bg image, side banner image, tag)
     * directly back to the `categories` table so Home Layout Manager & Edit Category stay 100% aligned.
     */
    private function syncCategoryCustomization(int $catId, string $pageTarget, array $post, array $files): ?string {
        if ($catId <= 0 || empty($post['sync_category_config'])) {
            return null;
        }
        $cat = $this->db->fetch("SELECT * FROM categories WHERE id = ? LIMIT 1", [$catId]);
        if (!$cat) {
            return null;
        }

        $isMob = ($pageTarget === 'mobile');
        $prefix = $isMob ? 'mobile' : 'desktop';
        $updates = [];
        $params = [];

        $allowedDesigns = getAllowedCategoryDesigns($prefix);
        if (isset($post['cat_home_design']) && in_array($post['cat_home_design'], $allowedDesigns, true)) {
            $updates[] = "{$prefix}_home_design = ?";
            $params[] = $post['cat_home_design'];
        }

        if ($isMob) {
            $allowedLayouts = getAllowedMobileLayouts();
            if (isset($post['cat_mobile_layout']) && in_array($post['cat_mobile_layout'], $allowedLayouts, true)) {
                $updates[] = "mobile_home_layout = ?";
                $params[] = $post['cat_mobile_layout'];
            }
            if (isset($post['cat_mobile_format']) && in_array((string)$post['cat_mobile_format'], ['4', '6', '8'], true)) {
                $updates[] = "mobile_home_format = ?";
                $params[] = (string)$post['cat_mobile_format'];
            }
        } else {
            $allowedFormats = getAllowedDesktopFormats();
            if (isset($post['cat_desktop_format']) && in_array($post['cat_desktop_format'], $allowedFormats, true)) {
                $updates[] = "desktop_home_format = ?";
                $params[] = $post['cat_desktop_format'];
            }
            if (array_key_exists('cat_home_tag', $post)) {
                $updates[] = "desktop_home_tag = ?";
                $params[] = trim((string)$post['cat_home_tag']);
            }
        }

        $chosenBgColor = null;
        if (array_key_exists('cat_bg_color', $post)) {
            $chosenBgColor = trim((string)$post['cat_bg_color']);
            $updates[] = "{$prefix}_bg_color = ?";
            $params[] = $chosenBgColor;
        }

        // Upload or remove category side/big banner image
        $sideImgCol = "{$prefix}_image";
        $sideImgVal = $cat[$sideImgCol] ?? '';
        if (!empty($post['remove_cat_side_image'])) {
            $sideImgVal = removeImg($sideImgCol, $cat);
        } elseif (!empty($files['cat_side_image']['name'])) {
            $_FILES['cat_side_image'] = $files['cat_side_image'];
            $sideImgVal = uploadEditImg('cat_side_image', 'home', $sideImgVal);
        }
        $updates[] = "{$sideImgCol} = ?";
        $params[] = $sideImgVal;

        // Upload or remove category background image
        $bgImgCol = "{$prefix}_bg_image";
        $bgImgVal = $cat[$bgImgCol] ?? '';
        if (!empty($post['remove_cat_bg_image'])) {
            $bgImgVal = removeImg($bgImgCol, $cat);
        } elseif (!empty($files['cat_bg_image']['name'])) {
            $_FILES['cat_bg_image'] = $files['cat_bg_image'];
            $bgImgVal = uploadEditImg('cat_bg_image', 'bg', $bgImgVal);
        }
        $updates[] = "{$bgImgCol} = ?";
        $params[] = $bgImgVal;

        if (!empty($updates)) {
            $params[] = $catId;
            $this->db->execute("UPDATE categories SET " . implode(', ', $updates) . " WHERE id = ?", $params);
        }

        return !empty($chosenBgColor) ? $chosenBgColor : (!empty($bgImgVal) ? $bgImgVal : null);
    }

    /**
     * File upload helper.
     */
    private function uploadImageFile(array $file, string $type): string|array {
        if (empty($file) || empty($file['name'])) {
            return '';
        }

        if (isset($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'File upload error code: ' . $file['error']];
        }

        $dir = __DIR__ . "/../uploads/banners/{$type}/";
        $result = saveUploadedImageAsWebp($file, $dir, "uploads/banners/{$type}");
        return $result['success'] ? $result['path'] : ['success' => false, 'error' => $result['error']];
    }
}
?>
