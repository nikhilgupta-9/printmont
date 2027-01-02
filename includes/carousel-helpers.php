<?php
/**
 * Shared Carousel Helpers — Printmont Admin & Storefront API
 *
 * Handles:
 *  - Shared live item enrichment (products & categories) for both `get_carousels` API
 *    and `home_sections` (`section_type = 'custom_carousel'`).
 *  - Real `home_sections` anchor options grouped by Doc 8's 5 section types.
 *  - Atomic sync from `carousels` -> `home_sections` so Before/After + Sort Order
 *    places custom carousels at their exact position on Desktop & Mobile Home pages.
 */

if (!function_exists('pmCarouselQueryAll')) {
    function pmCarouselQueryAll($db, string $sql, array $params = []): array {
        // Supports both Database wrapper (`fetchAll`) and PdoMysqliWrapper (`prepare/bind_param`).
        if (is_object($db) && method_exists($db, 'fetchAll')) {
            return $db->fetchAll($sql, $params) ?: [];
        }
        if (empty($params)) {
            $res = $db->query($sql);
            $rows = [];
            if ($res) {
                while ($r = $res->fetch_assoc()) $rows[] = $r;
            }
            return $rows;
        }
        $stmt = $db->prepare($sql);
        if (!$stmt) return [];
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) $rows[] = $r;
        }
        $stmt->close();
        return $rows;
    }
}

if (!function_exists('pmCarouselQueryOne')) {
    function pmCarouselQueryOne($db, string $sql, array $params = []): ?array {
        $rows = pmCarouselQueryAll($db, $sql, $params);
        return $rows[0] ?? null;
    }
}

if (!function_exists('pmCarouselExec')) {
    function pmCarouselExec($db, string $sql, array $params = []): bool {
        $conn = (is_object($db) && method_exists($db, 'getConnection')) ? $db->getConnection() : $db;
        if (empty($params)) {
            return (bool)$conn->query($sql);
        }
        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $stmt->bind_param($types, ...$params);
        $ok = (bool)$stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('pmResolveCarouselAssetUrl')) {
    function pmResolveCarouselAssetUrl(?string $path): ?string {
        if (empty($path)) return null;
        $p = trim($path);
        if ($p === '') return null;
        if (preg_match('/^(https?:)?\/\//i', $p) || str_starts_with($p, 'data:')) {
            return $p;
        }
        $base = defined('BASE_URL') ? BASE_URL : '/printmont/printmont-backend/';
        return rtrim($base, '/') . '/' . ltrim($p, '/');
    }
}

if (!function_exists('pmParseIntCsv')) {
    function pmParseIntCsv($val): array {
        if (is_array($val)) {
            $arr = array_map('intval', $val);
        } else {
            $arr = array_map('intval', explode(',', (string)$val));
        }
        return array_values(array_unique(array_filter($arr, fn($v) => $v > 0)));
    }
}

if (!function_exists('buildCarouselItems')) {
    /**
     * Build live product or category items array for a carousel.
     * Priority:
     *  - product: handpicked `product_ids` CSV -> `home_products` pivot -> `category_ids` / device category -> active bestsellers.
     *  - category: handpicked `category_ids` CSV -> children of device category -> L1 active categories.
     */
    function buildCarouselItems($db, array $carousel, string $device = 'desktop', int $limit = 12): array {
        $cId = (int)($carousel['id'] ?? 0);
        $cType = ($carousel['carousel_type'] ?? 'product') === 'category' ? 'category' : 'product';
        $isMob = ($device === 'mobile');
        $pickedCats = pmParseIntCsv($carousel['category_ids'] ?? '');
        $pickedProds = pmParseIntCsv($carousel['product_ids'] ?? '');
        $catRefId = $isMob
            ? (int)(($carousel['mobile_home_category_id'] ?? 0) ?: ($carousel['desktop_home_category_id'] ?? 0))
            : (int)($carousel['desktop_home_category_id'] ?? 0);

        if ($cType === 'category') {
            $cItems = [];
            if (!empty($pickedCats)) {
                $placeholders = implode(',', array_fill(0, count($pickedCats), '?'));
                $fieldList = implode(',', $pickedCats);
                $cItems = pmCarouselQueryAll(
                    $db,
                    "SELECT id, name, slug, image, desktop_image, mobile_image, desktop_home_tag AS tag
                     FROM categories
                     WHERE status = 'active' AND id IN ($placeholders)
                     ORDER BY FIELD(id, $fieldList)
                     LIMIT $limit",
                    $pickedCats
                );
            }
            if (empty($cItems) && $catRefId > 0) {
                $cItems = pmCarouselQueryAll(
                    $db,
                    "SELECT id, name, slug, image, desktop_image, mobile_image, desktop_home_tag AS tag
                     FROM categories
                     WHERE status = 'active' AND (parent_id = ? OR FIND_IN_SET(?, COALESCE(additional_parent_ids, '')))
                     ORDER BY display_order ASC, id ASC LIMIT $limit",
                    [$catRefId, (string)$catRefId]
                );
            }
            if (empty($cItems)) {
                $cItems = pmCarouselQueryAll(
                    $db,
                    "SELECT id, name, slug, image, desktop_image, mobile_image, desktop_home_tag AS tag
                     FROM categories
                     WHERE status = 'active' AND level = 1
                     ORDER BY display_order ASC, id ASC LIMIT $limit"
                );
            }
            foreach ($cItems as &$ci) {
                $pick = $isMob
                    ? ($ci['mobile_image'] ?: ($ci['image'] ?: $ci['desktop_image']))
                    : ($ci['desktop_image'] ?: ($ci['image'] ?: $ci['mobile_image']));
                $ci['item_type'] = 'category';
                $ci['url'] = '/' . ltrim($ci['slug'], '/');
                $ci['image'] = pmResolveCarouselAssetUrl($pick);
            }
            unset($ci);
            return $cItems;
        }

        // Product carousel
        $pItems = [];
        if (!empty($pickedProds)) {
            $placeholders = implode(',', array_fill(0, count($pickedProds), '?'));
            $fieldList = implode(',', $pickedProds);
            $pItems = pmCarouselQueryAll(
                $db,
                "SELECT id, name, product_slug AS slug, thumbnail_image AS image,
                        price, regular_price, offer_price, discount_price, our_bestseller
                 FROM products
                 WHERE status = 'active' AND id IN ($placeholders)
                 ORDER BY FIELD(id, $fieldList)
                 LIMIT $limit",
                $pickedProds
            );
        }
        if (empty($pItems) && $cId > 0) {
            $pItems = pmCarouselQueryAll(
                $db,
                "SELECT p.id, p.name, p.product_slug AS slug, p.thumbnail_image AS image,
                        p.price, p.regular_price, p.offer_price, p.discount_price, p.our_bestseller
                 FROM home_products hp
                 JOIN products p ON hp.product_id = p.id
                 WHERE hp.status = 'active' AND p.status = 'active'
                   AND (hp.desktop_home_carousel_id = ? OR hp.home_carousel_id = ?)
                 ORDER BY hp.sort_order ASC, hp.id DESC LIMIT $limit",
                [$cId, $cId]
            );
        }
        if (empty($pItems) && (!empty($pickedCats) || $catRefId > 0)) {
            $catFilter = !empty($pickedCats) ? $pickedCats : [$catRefId];
            $ph = implode(',', array_fill(0, count($catFilter), '?'));
            $pItems = pmCarouselQueryAll(
                $db,
                "SELECT id, name, product_slug AS slug, thumbnail_image AS image,
                        price, regular_price, offer_price, discount_price, our_bestseller
                 FROM products
                 WHERE status = 'active'
                   AND (category_id IN ($ph) OR sub_category_id IN ($ph) OR sub_sub_category_id IN ($ph))
                 ORDER BY sort_order ASC, id DESC LIMIT $limit",
                array_merge($catFilter, $catFilter, $catFilter)
            );
        }
        if (empty($pItems)) {
            $pItems = pmCarouselQueryAll(
                $db,
                "SELECT id, name, product_slug AS slug, thumbnail_image AS image,
                        price, regular_price, offer_price, discount_price, our_bestseller
                 FROM products
                 WHERE status = 'active' AND our_bestseller = 1
                 ORDER BY CASE WHEN bestseller_sort_order > 0 THEN bestseller_sort_order ELSE 999999 END ASC, id DESC LIMIT $limit"
            );
        }
        foreach ($pItems as &$pi) {
            $reg = (float)($pi['regular_price'] ?? 0);
            $sale = (float)($pi['offer_price'] ?: ($pi['discount_price'] ?: ($pi['price'] ?? 0)));
            $pct = ($reg > 0 && $sale > 0 && $sale < $reg) ? (int)round((($reg - $sale) / $reg) * 100) : 0;
            $pi['item_type'] = 'product';
            $pi['title'] = $pi['name'];
            $pi['price'] = $sale;
            $pi['originalPrice'] = $reg;
            $pi['discount'] = $pct > 0 ? ($pct . '% off') : '';
            $pi['discount_percent'] = $pct;
            $pi['url'] = '/product/' . ($pi['slug'] ?: $pi['id']);
            $pi['image'] = pmResolveCarouselAssetUrl($pi['image'] ?? null);
        }
        unset($pi);
        return $pItems;
    }
}

if (!function_exists('getCarouselAnchorTypes')) {
    function getCarouselAnchorTypes(): array {
        return [
            'category'          => 'Category',
            'product_carousel'  => 'Products Carousel',
            'category_carousel' => 'Category Carousel',
            'banner'            => 'Banner',
            'banner_carousel'   => 'Banner Carousel',
        ];
    }
}

if (!function_exists('getHomeSectionAnchorOptions')) {
    /**
     * Loads real `home_sections` rows grouped by Doc 8's 5 section types so selecting
     * "Before / After" actually positions the carousel inside the live homepage flow.
     */
    function getHomeSectionAnchorOptions($db, string $device): array {
        $dev = ($device === 'mobile') ? 'mobile' : 'desktop';
        $groups = [
            'category'          => [],
            'product_carousel'  => [],
            'category_carousel' => [],
            'banner'            => [],
            'banner_carousel'   => [],
        ];
        $rows = pmCarouselQueryAll(
            $db,
            "SELECT id, section_key, section_type, label, display_order, status
             FROM home_sections
             WHERE page_target = ? AND section_type != 'custom_carousel'
             ORDER BY display_order ASC, id ASC",
            [$dev]
        );
        foreach ($rows as $r) {
            $t = $r['section_type'] ?? '';
            $lbl = trim((string)($r['label'] ?? ''));
            if ($lbl === '') $lbl = ucwords(str_replace('_', ' ', (string)($r['section_key'] ?? 'Section')));
            $opt = [
                'id'         => (int)$r['id'],
                'label'      => $lbl . ' (Order #' . (int)$r['display_order'] . ')',
                'sort_order' => (int)$r['display_order'],
                'status'     => $r['status'] ?? 'active',
            ];
            if (in_array($t, ['category_home_section', 'category_mosaic', 'compact_grid', 'compact_category_grid', 'featured_grid', 'category_strip'], true)) {
                $groups['category'][] = $opt;
            } elseif (in_array($t, ['product_carousel', 'multi_row_carousel', 'mobile_list', 'compact_product_grid'], true)) {
                $groups['product_carousel'][] = $opt;
            } elseif (in_array($t, ['category_slide_row', 'banner_category_slider'], true)) {
                $groups['category_carousel'][] = $opt;
            } elseif ($t === 'banner') {
                $groups['banner'][] = $opt;
            } elseif (in_array($t, ['slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel', 'one_and_half_carousel', 'peeking_slider'], true)) {
                $groups['banner_carousel'][] = $opt;
            }
        }
        return $groups;
    }
}

if (!function_exists('pmNormalizeHomeSectionOrder')) {
    function pmNormalizeHomeSectionOrder($db, string $device): void {
        $dev = ($device === 'mobile') ? 'mobile' : 'desktop';
        $rows = pmCarouselQueryAll(
            $db,
            "SELECT id, display_order FROM home_sections WHERE page_target = ? ORDER BY display_order ASC, id ASC",
            [$dev]
        );
        $i = 1;
        foreach ($rows as $r) {
            if ((int)$r['display_order'] !== $i) {
                pmCarouselExec($db, "UPDATE home_sections SET display_order = ? WHERE id = ?", [$i, (int)$r['id']]);
            }
            $i++;
        }
    }
}

if (!function_exists('syncCarouselToHomeSections')) {
    /**
     * Upserts desktop & mobile `home_sections` rows for a custom carousel and places them
     * at the exact `Before / After` anchor position (or explicit `sort_order`).
     */
    function syncCarouselToHomeSections($db, int $carouselId, ?array $row = null): void {
        if ($carouselId <= 0) return;
        if ($row === null) {
            $row = pmCarouselQueryOne($db, "SELECT * FROM carousels WHERE id = ? LIMIT 1", [$carouselId]);
        }
        if (!$row) return;

        $masterActive = ($row['status'] ?? 'active') === 'active';
        $title = trim((string)($row['title'] ?? 'Custom Carousel'));
        $targetPage = trim((string)($row['target_page'] ?? 'home'));
        $pageTargetScope = trim((string)($row['page_target'] ?? 'both'));
        $includesHome = ($targetPage === '' || $targetPage === 'home' || $targetPage === 'both' || $pageTargetScope === 'home_page' || $pageTargetScope === 'both');

        $productIds = implode(',', pmParseIntCsv($row['product_ids'] ?? ''));
        $catIdsCsv = implode(',', pmParseIntCsv($row['category_ids'] ?? ''));
        if ($catIdsCsv === '' && !empty($row['desktop_home_category_id'])) {
            $catIdsCsv = (string)(int)$row['desktop_home_category_id'];
        }

        foreach (['desktop', 'mobile'] as $device) {
            $secKey = "custom_carousel_{$device}_{$carouselId}";
            $devShow = ($row["{$device}_home_show"] ?? 'yes') === 'yes';
            $devActive = ($row["{$device}_status"] ?? 'active') === 'active';
            $isActive = ($masterActive && $devActive && $devShow && $includesHome);
            $statusVal = $isActive ? 'active' : 'inactive';

            $anchorId = !empty($row["{$device}_anchor_id"]) ? (int)$row["{$device}_anchor_id"] : 0;
            $anchorPos = ($row["{$device}_anchor_position"] ?? 'after') === 'before' ? 'before' : 'after';
            $explicitOrder = (int)round((float)($row["{$device}_sort_order"] ?? 0));

            $devCatIds = $catIdsCsv;
            if ($device === 'mobile' && !empty($row['mobile_home_category_id'])) {
                $mobPicked = pmParseIntCsv($row['category_ids'] ?? '');
                $devCatIds = !empty($mobPicked) ? implode(',', $mobPicked) : (string)(int)$row['mobile_home_category_id'];
            }

            $existing = pmCarouselQueryOne(
                $db,
                "SELECT id, display_order FROM home_sections WHERE page_target = ? AND section_key = ? LIMIT 1",
                [$device, $secKey]
            );
            $existingId = $existing ? (int)$existing['id'] : 0;

            // Compute desired display_order
            $desiredOrder = null;
            if ($anchorId > 0) {
                $anchorRow = pmCarouselQueryOne(
                    $db,
                    "SELECT id, display_order FROM home_sections WHERE id = ? AND page_target = ? LIMIT 1",
                    [$anchorId, $device]
                );
                if ($anchorRow) {
                    $anchorOrd = (int)$anchorRow['display_order'];
                    $desiredOrder = ($anchorPos === 'before') ? max(1, $anchorOrd) : ($anchorOrd + 1);
                }
            }
            if ($desiredOrder === null) {
                if ($explicitOrder > 0) {
                    $desiredOrder = $explicitOrder;
                } elseif ($existing) {
                    $desiredOrder = (int)$existing['display_order'];
                } else {
                    $maxRow = pmCarouselQueryOne(
                        $db,
                        "SELECT COALESCE(MAX(display_order), 0) AS m FROM home_sections WHERE page_target = ?",
                        [$device]
                    );
                    $desiredOrder = ((int)($maxRow['m'] ?? 0)) + 1;
                }
            }

            // Temporarily move self out of the way, shift siblings at/after desiredOrder, then place self.
            if ($existingId > 0) {
                pmCarouselExec($db, "UPDATE home_sections SET display_order = 999999 WHERE id = ?", [$existingId]);
            }
            pmCarouselExec(
                $db,
                "UPDATE home_sections SET display_order = display_order + 1 WHERE page_target = ? AND display_order >= ? AND id != ?",
                [$device, $desiredOrder, $existingId]
            );

            $isSlider = 1;
            $cols = $device === 'mobile' ? 2 : 4;
            $bgColor = trim((string)($row["{$device}_bg_color"] ?? ''));
            $apiAction = ($row['carousel_type'] ?? 'product') === 'category' ? 'custom_category_carousel' : 'custom_product_carousel';

            if ($existingId > 0) {
                pmCarouselExec(
                    $db,
                    "UPDATE home_sections
                     SET section_type = 'custom_carousel',
                         label = ?,
                         columns_per_row = ?,
                         is_slider = ?,
                         api_action = ?,
                         category_ids = ?,
                         product_ids = ?,
                         product_limit = 12,
                         background_image_url = ?,
                         display_order = ?,
                         status = ?
                     WHERE id = ?",
                    [$title, $cols, $isSlider, $apiAction, $devCatIds, $productIds, $bgColor ?: null, $desiredOrder, $statusVal, $existingId]
                );
                $hsId = $existingId;
            } else {
                $conn = (is_object($db) && method_exists($db, 'getConnection')) ? $db->getConnection() : $db;
                $stmt = $conn->prepare(
                    "INSERT INTO home_sections
                     (page_target, section_type, section_key, label, columns_per_row, is_slider, api_action, category_ids, product_ids, product_limit, background_image_url, display_order, status)
                     VALUES (?, 'custom_carousel', ?, ?, ?, ?, ?, ?, ?, 12, ?, ?, ?)"
                );
                $bgArg = $bgColor ?: null;
                $stmt->bind_param('sssiissssis', $device, $secKey, $title, $cols, $isSlider, $apiAction, $devCatIds, $productIds, $bgArg, $desiredOrder, $statusVal);
                $stmt->execute();
                $hsId = (int)$stmt->insert_id;
                $stmt->close();
            }

            // Normalize gap-free 1..N order for this device
            pmNormalizeHomeSectionOrder($db, $device);

            // Store foreign key back on carousels
            $fkCol = $device === 'mobile' ? 'home_section_mobile_id' : 'home_section_desktop_id';
            if ($hsId > 0) {
                pmCarouselExec($db, "UPDATE carousels SET $fkCol = ? WHERE id = ?", [$hsId, $carouselId]);
            }
        }
    }
}

if (!function_exists('deleteCarouselHomeSections')) {
    function deleteCarouselHomeSections($db, int $carouselId): void {
        if ($carouselId <= 0) return;
        foreach (['desktop', 'mobile'] as $device) {
            $secKey = "custom_carousel_{$device}_{$carouselId}";
            pmCarouselExec($db, "DELETE FROM home_sections WHERE page_target = ? AND section_key = ?", [$device, $secKey]);
            pmNormalizeHomeSectionOrder($db, $device);
        }
    }
}

if (!function_exists('enrichCustomCarouselPayload')) {
    function enrichCustomCarouselPayload($db, array $cRow, string $device = 'desktop'): array {
        $cType = ($cRow['carousel_type'] ?? 'product') === 'category' ? 'category' : 'product';
        $items = buildCarouselItems($db, $cRow, $device, 12);
        $catSlug = $device === 'mobile'
            ? ($cRow['mobile_category_slug'] ?? ($cRow['category_slug'] ?? ''))
            : ($cRow['category_slug'] ?? '');
        $viewAllUrl = !empty($catSlug)
            ? '/' . ltrim($catSlug, '/')
            : ($cType === 'category' ? '/categories' : '/products/bestsellers');

        $cRow['show_title'] = isset($cRow['show_title']) ? (int)$cRow['show_title'] : 1;
        $cRow['show_slogan'] = isset($cRow['show_slogan']) ? (int)$cRow['show_slogan'] : 0;
        $cRow['desktop_bg_image'] = pmResolveCarouselAssetUrl($cRow['desktop_bg_image'] ?? null);
        $cRow['mobile_bg_image'] = pmResolveCarouselAssetUrl($cRow['mobile_bg_image'] ?? null);
        $cRow['desktop_placement_rules'] = !empty($cRow['desktop_placement_rules'])
            ? (is_array($cRow['desktop_placement_rules']) ? $cRow['desktop_placement_rules'] : (json_decode($cRow['desktop_placement_rules'], true) ?: []))
            : [];
        $cRow['mobile_placement_rules'] = !empty($cRow['mobile_placement_rules'])
            ? (is_array($cRow['mobile_placement_rules']) ? $cRow['mobile_placement_rules'] : (json_decode($cRow['mobile_placement_rules'], true) ?: []))
            : [];
        $cRow['items'] = $items;
        $cRow['view_all_url'] = $viewAllUrl;
        return $cRow;
    }
}
