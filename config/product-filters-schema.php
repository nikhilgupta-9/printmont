<?php
/**
 * Product Filter Master Schema & Helpers
 * Reuses existing tables: product_filters, product_filter_values, product_filter_map.
 * Admin module: filter-master.php
 * Product form tab: product.php (Section 13 – Filters)
 * API: api/product-api.php & api/filters-api.php
 */

if (!function_exists('pfSlugify')) {
    function pfSlugify($text, $separator = '-') {
        $text = strtolower(trim((string) $text));
        $text = preg_replace('/[^a-z0-9]+/', $separator, $text);
        return trim($text, $separator);
    }
}

if (!function_exists('ensureProductFiltersSchema')) {
    function ensureProductFiltersSchema($db) {
        $db->query("CREATE TABLE IF NOT EXISTS `product_filters` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `filter_name` VARCHAR(100) NOT NULL,
            `filter_key` VARCHAR(100) NOT NULL,
            `filter_type` ENUM('single','multiple') DEFAULT 'multiple',
            `input_type` ENUM('choice','text','number','color','image') NOT NULL DEFAULT 'choice',
            `sort_order` INT(11) DEFAULT 0,
            `status` ENUM('active','inactive') DEFAULT 'active',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `filter_slug` VARCHAR(100) NOT NULL DEFAULT '',
            `filter_image` VARCHAR(255) DEFAULT NULL,
            `display_order` INT(11) DEFAULT 0,
            PRIMARY KEY (`id`),
            UNIQUE KEY `filter_key` (`filter_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `product_filter_values` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `filter_id` INT(11) NOT NULL,
            `value_name` VARCHAR(255) NOT NULL,
            `value_slug` VARCHAR(255) DEFAULT NULL,
            `sort_order` INT(11) DEFAULT 0,
            `status` ENUM('active','inactive') DEFAULT 'active',
            `value_data` VARCHAR(255) DEFAULT NULL,
            `value_image` VARCHAR(255) DEFAULT NULL,
            `display_order` INT(11) DEFAULT 0,
            PRIMARY KEY (`id`),
            KEY `filter_id` (`filter_id`),
            CONSTRAINT `product_filter_values_ibfk_1`
                FOREIGN KEY (`filter_id`) REFERENCES `product_filters` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->query("CREATE TABLE IF NOT EXISTS `product_filter_map` (
            `product_id` INT(11) NOT NULL,
            `filter_value_id` INT(11) NOT NULL,
            PRIMARY KEY (`product_id`, `filter_value_id`),
            KEY `filter_value_id` (`filter_value_id`),
            CONSTRAINT `product_filter_map_ibfk_1`
                FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
            CONSTRAINT `product_filter_map_ibfk_2`
                FOREIGN KEY (`filter_value_id`) REFERENCES `product_filter_values` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}

if (!function_exists('pfGetAllFilterGroups')) {
    function pfGetAllFilterGroups($db, $activeOnly = false) {
        ensureProductFiltersSchema($db);

        $whereGroup = $activeOnly ? "WHERE pf.status = 'active'" : "";
        $groups = [];
        $groupRes = $db->query("
            SELECT pf.*,
                   (SELECT COUNT(DISTINCT pfm.product_id)
                      FROM product_filter_map pfm
                      INNER JOIN product_filter_values pfv2 ON pfv2.id = pfm.filter_value_id
                     WHERE pfv2.filter_id = pf.id) AS mapped_product_count
            FROM product_filters pf
            {$whereGroup}
            ORDER BY pf.sort_order ASC, pf.id ASC
        ");

        if ($groupRes) {
            while ($row = $groupRes->fetch_assoc()) {
                $row['id'] = (int) $row['id'];
                $row['sort_order'] = (int) ($row['sort_order'] ?? 0);
                $row['display_order'] = (int) ($row['display_order'] ?? 0);
                $row['mapped_product_count'] = (int) ($row['mapped_product_count'] ?? 0);
                $row['filter_slug'] = $row['filter_slug'] ?: pfSlugify($row['filter_key'] ?: $row['filter_name']);
                $row['values'] = [];
                $groups[$row['id']] = $row;
            }
        }

        if (empty($groups)) {
            return [];
        }

        $whereVal = $activeOnly ? "WHERE pfv.status = 'active'" : "";
        $valRes = $db->query("
            SELECT pfv.*,
                   COUNT(DISTINCT pfm.product_id) AS product_count
            FROM product_filter_values pfv
            LEFT JOIN product_filter_map pfm ON pfm.filter_value_id = pfv.id
            {$whereVal}
            GROUP BY pfv.id
            ORDER BY pfv.filter_id ASC, pfv.sort_order ASC, pfv.id ASC
        ");

        if ($valRes) {
            while ($v = $valRes->fetch_assoc()) {
                $fid = (int) $v['filter_id'];
                if (!isset($groups[$fid])) continue;
                $v['id'] = (int) $v['id'];
                $v['filter_id'] = $fid;
                $v['sort_order'] = (int) ($v['sort_order'] ?? 0);
                $v['display_order'] = (int) ($v['display_order'] ?? 0);
                $v['product_count'] = (int) ($v['product_count'] ?? 0);
                $v['value_slug'] = $v['value_slug'] ?: pfSlugify($v['value_name']);
                $groups[$fid]['values'][] = $v;
            }
        }

        return array_values($groups);
    }
}

if (!function_exists('pfGetApiFilterGroups')) {
    /**
     * Clean public payload for storefront APIs (active groups that have >= 1 active value).
     */
    function pfGetApiFilterGroups($db) {
        $all = pfGetAllFilterGroups($db, true);
        $out = [];
        foreach ($all as $g) {
            if (empty($g['values'])) continue;
            $out[] = [
                'id'          => (int) $g['id'],
                'filter_name' => $g['filter_name'],
                'filter_key'  => $g['filter_key'],
                'filter_slug' => $g['filter_slug'],
                'filter_type' => $g['filter_type'],
                'input_type'  => $g['input_type'],
                'sort_order'  => (int) $g['sort_order'],
                'values'      => array_map(function ($v) {
                    return [
                        'id'            => (int) $v['id'],
                        'name'          => $v['value_name'],
                        'slug'          => $v['value_slug'],
                        'data'          => $v['value_data'] ?: null,
                        'image'         => $v['value_image'] ?: null,
                        'product_count' => (int) $v['product_count'],
                    ];
                }, $g['values']),
            ];
        }
        return $out;
    }
}

if (!function_exists('pfGetProductFilterValueIds')) {
    function pfGetProductFilterValueIds($db, $productId) {
        ensureProductFiltersSchema($db);
        $ids = [];
        $pid = (int) $productId;
        if ($pid <= 0) return $ids;

        $stmt = $db->prepare("SELECT filter_value_id FROM product_filter_map WHERE product_id = ?");
        $stmt->bind_param("i", $pid);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $ids[] = (int) $row['filter_value_id'];
        }
        return $ids;
    }
}

if (!function_exists('pfSaveProductFilters')) {
    function pfSaveProductFilters($db, $productId, $valueIds) {
        ensureProductFiltersSchema($db);
        $pid = (int) $productId;
        if ($pid <= 0) return false;

        $cleanIds = [];
        foreach ((array) $valueIds as $raw) {
            $vid = (int) $raw;
            if ($vid > 0) $cleanIds[$vid] = true;
        }
        $cleanIds = array_keys($cleanIds);

        // Validate value IDs exist and respect single-select filter groups server-side
        $validIds = [];
        if (!empty($cleanIds)) {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $types = str_repeat('i', count($cleanIds));
            $valStmt = $db->prepare("
                SELECT pfv.id, pfv.filter_id, pf.filter_type
                FROM product_filter_values pfv
                INNER JOIN product_filters pf ON pf.id = pfv.filter_id
                WHERE pfv.id IN ({$placeholders})
                ORDER BY pfv.filter_id ASC, pfv.sort_order ASC, pfv.id ASC
            ");
            $valStmt->bind_param($types, ...$cleanIds);
            $valStmt->execute();
            $valRes = $valStmt->get_result();
            $singleSeen = [];
            while ($valRes && ($row = $valRes->fetch_assoc())) {
                $fid = (int) $row['filter_id'];
                if ($row['filter_type'] === 'single') {
                    if (isset($singleSeen[$fid])) continue;
                    $singleSeen[$fid] = true;
                }
                $validIds[] = (int) $row['id'];
            }
        }

        // Atomic replace inside a transaction so a partial failure never wipes mappings
        $startedTx = false;
        try {
            if (method_exists($db, 'begin_transaction')) {
                $startedTx = $db->begin_transaction();
            }

            $del = $db->prepare("DELETE FROM product_filter_map WHERE product_id = ?");
            $del->bind_param("i", $pid);
            if (!$del->execute()) {
                throw new RuntimeException('Failed to clear existing filter mappings.');
            }

            if (!empty($validIds)) {
                $ins = $db->prepare("INSERT IGNORE INTO product_filter_map (product_id, filter_value_id) VALUES (?, ?)");
                foreach ($validIds as $vid) {
                    $ins->bind_param("ii", $pid, $vid);
                    if (!$ins->execute()) {
                        throw new RuntimeException('Failed to save filter mapping.');
                    }
                }
            }

            if ($startedTx && method_exists($db, 'commit')) {
                $db->commit();
            }
            return true;
        } catch (Throwable $e) {
            if ($startedTx && method_exists($db, 'rollback')) {
                $db->rollback();
            }
            error_log('pfSaveProductFilters error for product #' . $pid . ': ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('pfGetFilterMapForProducts')) {
    /**
     * Batch-loads filter assignments for a list of product IDs in a single query.
     * Returns [ product_id => [ 'filter_value_ids' => [...], 'filter_values' => [key => [names]], 'filters' => [...] ] ]
     */
    function pfGetFilterMapForProducts($db, array $productIds) {
        ensureProductFiltersSchema($db);
        $pids = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (empty($pids)) return [];

        $inList = implode(',', $pids);
        $sql = "
            SELECT pfm.product_id,
                   pf.id AS filter_id,
                   pf.filter_name,
                   pf.filter_key,
                   pf.sort_order AS group_sort,
                   pfv.id AS value_id,
                   pfv.value_name,
                   pfv.value_slug,
                   pfv.value_data
            FROM product_filter_map pfm
            INNER JOIN product_filter_values pfv ON pfv.id = pfm.filter_value_id AND pfv.status = 'active'
            INNER JOIN product_filters pf ON pf.id = pfv.filter_id AND pf.status = 'active'
            WHERE pfm.product_id IN ({$inList})
            ORDER BY pfm.product_id ASC, pf.sort_order ASC, pf.id ASC, pfv.sort_order ASC, pfv.id ASC
        ";
        $res = $db->query($sql);
        $grouped = [];

        while ($res && ($row = $res->fetch_assoc())) {
            $pid = (int) $row['product_id'];
            $fkey = $row['filter_key'];
            if (!isset($grouped[$pid])) {
                $grouped[$pid] = [
                    'filter_value_ids' => [],
                    'filter_values'    => [],
                    'filters_by_key'   => [],
                ];
            }
            $vid = (int) $row['value_id'];
            $grouped[$pid]['filter_value_ids'][] = $vid;
            $grouped[$pid]['filter_values'][$fkey][] = $row['value_name'];

            if (!isset($grouped[$pid]['filters_by_key'][$fkey])) {
                $grouped[$pid]['filters_by_key'][$fkey] = [
                    'filter_id'   => (int) $row['filter_id'],
                    'filter_key'  => $fkey,
                    'filter_name' => $row['filter_name'],
                    'values'      => [],
                ];
            }
            $grouped[$pid]['filters_by_key'][$fkey]['values'][] = [
                'id'   => $vid,
                'name' => $row['value_name'],
                'slug' => $row['value_slug'] ?: pfSlugify($row['value_name']),
                'data' => $row['value_data'] ?: null,
            ];
        }

        // Convert filters_by_key map to indexed array
        foreach ($grouped as $pid => $info) {
            $grouped[$pid]['filters'] = array_values($info['filters_by_key']);
            unset($grouped[$pid]['filters_by_key']);
        }
        return $grouped;
    }
}

if (!function_exists('pfAttachFiltersToProducts')) {
    function pfAttachFiltersToProducts($db, array &$products) {
        if (empty($products)) return;
        $ids = array_column($products, 'id');
        $map = pfGetFilterMapForProducts($db, $ids);
        foreach ($products as &$p) {
            $pid = (int) ($p['id'] ?? 0);
            if (isset($map[$pid])) {
                $p['filter_value_ids'] = $map[$pid]['filter_value_ids'];
                $p['filter_values']    = $map[$pid]['filter_values'];
                $p['filters']          = $map[$pid]['filters'];
            } else {
                $p['filter_value_ids'] = [];
                $p['filter_values']    = new stdClass();
                $p['filters']          = [];
            }
        }
        unset($p);
    }
}

if (!function_exists('pfSeedDummyFilters')) {
    /**
     * Idempotent seeder for Flipkart-style Filter Master groups, dummy values,
     * and realistic mappings across existing products.
     */
    function pfSeedDummyFilters($db, $assignProducts = true) {
        ensureProductFiltersSchema($db);

        // Fix empty filter_slug on existing rows
        $emptyRes = $db->query("SELECT id, filter_key, filter_name FROM product_filters WHERE filter_slug = '' OR filter_slug IS NULL");
        if ($emptyRes) {
            $updSlug = $db->prepare("UPDATE product_filters SET filter_slug = ? WHERE id = ?");
            while ($r = $emptyRes->fetch_assoc()) {
                $slug = pfSlugify($r['filter_key'] ?: $r['filter_name']);
                $id = (int) $r['id'];
                $updSlug->bind_param("si", $slug, $id);
                $updSlug->execute();
            }
        }

        $seedGroups = [
            [
                'key' => 'brand', 'name' => 'Brand', 'sort' => 1, 'input_type' => 'choice',
                'values' => [
                    'Printmont', 'Roadster', 'METRONAUT', 'WROGN', 'Highlander',
                    'U.S. Polo Assn.', 'Allen Solly', 'Jack & Jones', 'Peter England',
                    'Louis Philippe', 'Levi\'s', 'Puma', 'H&M', 'Zara',
                ],
            ],
            [
                'key' => 'color', 'name' => 'Color', 'sort' => 2, 'input_type' => 'color',
                'values' => [
                    ['White', '#FFFFFF'], ['Black', '#000000'], ['Navy Blue', '#001F3F'],
                    ['Royal Blue', '#4169E1'], ['Crimson Red', '#DC143C'], ['Charcoal Grey', '#36454F'],
                    ['Bottle Green', '#006A4E'], ['Heather Grey', '#D3D3D3'], ['Sunshine Yellow', '#FFD700'],
                    ['Maroon', '#800000'], ['Beige', '#D6C5A3'], ['Orange', '#D9531E'],
                    ['Pink', '#EC4899'], ['Purple', '#7C3AED'],
                ],
            ],
            [
                'key' => 'material', 'name' => 'Fabric', 'sort' => 3, 'input_type' => 'choice',
                'values' => [
                    'Cotton', 'Cotton Blend', 'Polyester', 'Dri-Fit Polyester',
                    'Fleece', 'Linen', 'Ceramic', 'Acrylic', 'Canvas', 'Synthetic Wood', 'Archival Paper', 'Paper',
                ],
            ],
            [
                'key' => 'pattern', 'name' => 'Pattern', 'sort' => 4, 'input_type' => 'choice',
                'values' => [
                    'Solid', 'Graphic Print', 'Customized', 'Striped', 'Colorblock',
                    'Floral Print', 'Typography', 'Embroidered', 'Checked', 'Abstract',
                ],
            ],
            [
                'key' => 'fit', 'name' => 'Fit', 'sort' => 5, 'input_type' => 'choice',
                'values' => [
                    'Regular Fit', 'Slim Fit', 'Oversized', 'Relaxed Fit', 'Boxy Fit', 'Athletic Fit',
                ],
            ],
            [
                'key' => 'size', 'name' => 'Size', 'sort' => 6, 'input_type' => 'choice',
                'values' => [
                    'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', 'Free Size',
                ],
            ],
            [
                'key' => 'gender', 'name' => 'Gender', 'sort' => 7, 'input_type' => 'choice',
                'values' => [
                    'Men', 'Women', 'Unisex', 'Kids',
                ],
            ],
            [
                'key' => 'occasion', 'name' => 'Occasion', 'sort' => 8, 'input_type' => 'choice',
                'values' => [
                    'Casual', 'Corporate', 'Festive', 'Party', 'Formal', 'Anniversary', 'Birthday', 'Sports', 'Gifting',
                ],
            ],
            [
                'key' => 'collar', 'name' => 'Collar', 'sort' => 9, 'input_type' => 'choice',
                'values' => [
                    'Round Neck', 'Polo Collar', 'V-Neck', 'Mandarin Collar', 'Hooded', 'Crew Neck', 'Henley',
                ],
            ],
            [
                'key' => 'pack_of', 'name' => 'Pack of', 'sort' => 10, 'input_type' => 'choice',
                'values' => [
                    'Pack of 1', 'Pack of 2', 'Pack of 3', 'Pack of 5', 'Pack of 10', 'Bulk (25+)',
                ],
            ],
            [
                'key' => 'sleeves', 'name' => 'Sleeves', 'sort' => 11, 'input_type' => 'choice',
                'values' => [
                    'Half Sleeve', 'Full Sleeve', 'Sleeveless', '3/4 Sleeve', 'Drop Shoulder',
                ],
            ],
            [
                'key' => 'type', 'name' => 'Type', 'sort' => 12, 'input_type' => 'choice',
                'values' => [
                    'T-Shirt', 'Polo T-Shirt', 'Hoodie', 'Sweatshirt', 'Coffee Mug',
                    'Photo Frame', 'Framed Wall Art', 'LED Lamp', 'Business Card', 'Corporate Gift',
                ],
            ],
        ];

        $stats = ['groups_added' => 0, 'values_added' => 0, 'mappings_added' => 0];
        $groupIdByKey = [];

        // Fetch existing groups
        $existingGroups = $db->query("SELECT id, filter_key FROM product_filters");
        while ($existingGroups && ($r = $existingGroups->fetch_assoc())) {
            $groupIdByKey[$r['filter_key']] = (int) $r['id'];
        }

        $insGroup = $db->prepare("
            INSERT INTO product_filters (filter_name, filter_key, filter_slug, filter_type, input_type, sort_order, display_order, status)
            VALUES (?, ?, ?, 'multiple', ?, ?, ?, 'active')
        ");
        $updGroupSort = $db->prepare("UPDATE product_filters SET sort_order = ?, display_order = ?, input_type = ?, filter_name = ?, status = 'active' WHERE id = ?");
        $insValue = $db->prepare("
            INSERT INTO product_filter_values (filter_id, value_name, value_slug, value_data, sort_order, display_order, status)
            VALUES (?, ?, ?, ?, ?, ?, 'active')
        ");

        $valueIdsByKey = [];
        foreach ($seedGroups as $g) {
            $key = $g['key'];
            $slug = pfSlugify($key);
            if (!isset($groupIdByKey[$key])) {
                $insGroup->bind_param("ssssii", $g['name'], $key, $slug, $g['input_type'], $g['sort'], $g['sort']);
                if ($insGroup->execute()) {
                    $groupIdByKey[$key] = (int) $insGroup->insert_id;
                    $stats['groups_added']++;
                }
            } else {
                // Keep sort order & input type aligned for the main storefront groups
                $gid = $groupIdByKey[$key];
                $updGroupSort->bind_param("iissi", $g['sort'], $g['sort'], $g['input_type'], $g['name'], $gid);
                $updGroupSort->execute();
            }

            $gid = $groupIdByKey[$key];
            $existingVals = [];
            $vRes = $db->query("SELECT id, LOWER(value_name) AS vname FROM product_filter_values WHERE filter_id = {$gid}");
            while ($vRes && ($vr = $vRes->fetch_assoc())) {
                $existingVals[$vr['vname']] = (int) $vr['id'];
            }

            $valueIdsByKey[$key] = [];
            foreach ($g['values'] as $idx => $item) {
                $vName = is_array($item) ? $item[0] : $item;
                $vData = is_array($item) ? ($item[1] ?? null) : null;
                $vSlug = pfSlugify($vName);
                $norm = strtolower($vName);

                if (isset($existingVals[$norm])) {
                    $valueIdsByKey[$key][] = $existingVals[$norm];
                } else {
                    $insValue->bind_param("isssii", $gid, $vName, $vSlug, $vData, $idx, $idx);
                    if ($insValue->execute()) {
                        $valueIdsByKey[$key][] = (int) $insValue->insert_id;
                        $stats['values_added']++;
                    }
                }
            }
        }

        // Assign realistic deterministic dummy filter mappings to existing products that have none yet
        if ($assignProducts) {
            $mappedProducts = [];
            $mRes = $db->query("SELECT DISTINCT product_id FROM product_filter_map");
            while ($mRes && ($mr = $mRes->fetch_assoc())) {
                $mappedProducts[(int) $mr['product_id']] = true;
            }

            $pRes = $db->query("SELECT id, name FROM products ORDER BY id ASC");
            $insMap = $db->prepare("INSERT IGNORE INTO product_filter_map (product_id, filter_value_id) VALUES (?, ?)");

            while ($pRes && ($prod = $pRes->fetch_assoc())) {
                $pid = (int) $prod['id'];
                if (isset($mappedProducts[$pid])) continue; // don't overwrite manually curated mappings

                $picks = [];
                foreach ($valueIdsByKey as $key => $vIds) {
                    if (empty($vIds)) continue;
                    $cnt = count($vIds);
                    if ($key === 'color') {
                        // 2–3 colors per product
                        $picks[] = $vIds[$pid % $cnt];
                        $picks[] = $vIds[($pid * 3 + 2) % $cnt];
                        if ($pid % 3 === 0) $picks[] = $vIds[($pid * 5 + 1) % $cnt];
                    } elseif ($key === 'size') {
                        // 3–4 sizes per product
                        $picks[] = $vIds[$pid % $cnt];
                        $picks[] = $vIds[($pid + 1) % $cnt];
                        $picks[] = $vIds[($pid + 2) % $cnt];
                        if ($pid % 2 === 0) $picks[] = $vIds[($pid + 3) % $cnt];
                    } elseif ($key === 'occasion') {
                        $picks[] = $vIds[$pid % $cnt];
                        if ($pid % 2 === 0) $picks[] = $vIds[($pid + 4) % $cnt];
                    } elseif ($key === 'brand') {
                        // ~30% Printmont, rest distributed across dummy brands
                        $picks[] = ($pid % 3 === 0) ? $vIds[0] : $vIds[($pid % ($cnt - 1)) + 1];
                    } else {
                        $picks[] = $vIds[($pid * 7 + strlen($key)) % $cnt];
                    }
                }

                $picks = array_unique($picks);
                foreach ($picks as $vid) {
                    $insMap->bind_param("ii", $pid, $vid);
                    if ($insMap->execute()) {
                        $stats['mappings_added']++;
                    }
                }
            }
        }

        return $stats;
    }
}
