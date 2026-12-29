<?php

require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/../models/CategoryModel.php');

class CategoryController
{
    private $db;
    private $category;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->category = new Category($this->db);
    }

    public function getAllCategories()
    {
        return $this->category->getAllWithHierarchy();
    }

    public function getById($id)
    {
        return $this->category->getById($id);
    }


    public function updateCategory($id, $data)
    {
        return $this->category->update($id, $data);
    }

    public function deleteCategory($id)
    {
        return $this->category->delete($id);
    }

    // public function getParentCategories()
    // {
    //     return $this->category->getParentCategories();
    // }

    // public function getSubcategories($parent_id)
    // {
    //     return $this->category->getSubcategories($parent_id);
    // }


    public function getAllCategoriesAPI()
    {
        try {
            $categories = $this->category->getAllWithHierarchy();
            return $categories; // Only return data, DO NOT echo response
        } catch (Exception $e) {
            return []; // or handle safely
        }
    }


    // Add these helper methods for consistent responses
    private function sendSuccessResponse($data = [], $message = 'Success')
    {
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
    }

    private function sendErrorResponse($error = 'An error occurred')
    {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $error
        ]);
        exit;
    }

    // Get Main Categories (Level 1)
    public function getMainCategories()
    {
        $sql = "SELECT * FROM categories WHERE level = 1 AND status = 'active' ORDER BY display_order, name";
        $result = $this->db->query($sql);

        $categories = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row;
            }
        }
        return $categories;
    }

    // Get Sub Categories (Level 2)
    public function getSubCategories($parent_id = null)
    {
        $sql = "SELECT * FROM categories WHERE level = 2 AND status = 'active'";

        if ($parent_id) {
            $sql .= " AND parent_id = " . (int) $parent_id;
        }

        $sql .= " ORDER BY display_order, name";

        $result = $this->db->query($sql);

        $categories = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row;
            }
        }
        return $categories;
    }

    // Get Sub Sub Categories (Level 3)
    // Get Sub Sub Categories by parent_id (Level 3)
    public function getSubSubCategories($parent_id = null)
    {
        if ($parent_id) {
            $parent_id = (int) $parent_id;
            $sql = "SELECT id, name, slug, parent_id FROM categories WHERE parent_id = $parent_id AND level = 3 AND status = 'active' ORDER BY display_order, name";
        } else {
            $sql = "SELECT id, name, slug, parent_id FROM categories WHERE level = 3 AND status = 'active' ORDER BY display_order, name";
        }

        $result = $this->db->query($sql);

        $categories = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row;
            }
        }
        return $categories;
    }

    // All active categories, any level, in ONE query — used to build the
    // full Main/Sub/Sub-Sub tree in-memory for the "All Menus" list.
    public function getAllActiveCategoriesFlat()
    {
        $sql = "SELECT * FROM categories WHERE status = 'active' ORDER BY display_order ASC, name ASC";
        $result = $this->db->query($sql);

        $categories = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row;
            }
        }
        return $categories;
    }

    public function getCategoryById($id)
    {
        return $this->category->getById((int)$id);
    }

    // Get category name by ID
    public function getCategoryName($id)
    {
        $category = $this->getCategoryById($id);
        return $category ? $category['name'] : '';
    }

    // Get All Parent Categories (for old form compatibility)
    public function getParentCategories()
    {
        $sql = "SELECT * FROM categories WHERE parent_id = 0 OR parent_id IS NULL ORDER BY display_order, name";
        $result = $this->db->query($sql);

        $categories = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row;
            }
        }
        return $categories;
    }

    // Create Category
    public function createCategory($data)
    {
        $e = fn($v) => $this->db->real_escape_string($v ?? '');

        if (empty($data['slug']) && !empty($data['name'])) {
            $baseSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['name']), '-'));
            $slug = $baseSlug;
            $c = 1;
            while ($this->checkCategoryExists('', $slug)) {
                $slug = $baseSlug . '-' . $c;
                $c++;
            }
            $data['slug'] = $slug;
        }

        $cols = ['name','slug','custom_url','description','parent_id','additional_parent_ids','image','icon','status','display_order','is_featured','level','page_target',
                 'desktop_menu_title','desktop_menu_status','desktop_menu_order','desktop_menu_view','desktop_menu_design','desktop_menu_tag','desktop_menu_tag_bg','desktop_menu_image',
                 'desktop_menu_image_2','desktop_menu_image_3','desktop_menu_title_1','desktop_menu_title_2','desktop_menu_title_3',
                 'desktop_menu_url_1','desktop_menu_url_2','desktop_menu_url_3',
                 'desktop_menu_order_1','desktop_menu_order_2','desktop_menu_order_3',
                 'desktop_menu_desc','desktop_menu_desc_status',
                 'desktop_home_show','desktop_home_design','desktop_home_format','desktop_home_order','desktop_home_tag','home_featured_product_ids','desktop_bg_color','desktop_bg_image','desktop_image',
                 'mobile_topbar_title','mobile_topbar_status','mobile_topbar_order','mobile_menu_view','mobile_menu_design','mobile_sidebar_status','mobile_sidebar_order',
                 'mobile_sidebar_title','mobile_sidebar_image',
                 'mobile_menu_desc','mobile_menu_desc_status',
                 'mobile_home_show','mobile_home_design','mobile_home_format','mobile_home_layout','mobile_home_order','mobile_bg_color','mobile_bg_image','mobile_image',
                 'meta_title','meta_keywords','meta_description'];

        $intCols = ['parent_id','display_order','is_featured','level',
                    'desktop_menu_order','desktop_home_order',
                    'desktop_menu_order_1','desktop_menu_order_2','desktop_menu_order_3',
                    'mobile_topbar_order','mobile_sidebar_order','mobile_home_order'];

        $setParts = [];
        $vals     = [];
        foreach ($cols as $col) {
            if (!array_key_exists($col, $data)) continue;
            $setParts[] = $col;
            $vals[]     = in_array($col, $intCols) ? (int)$data[$col] : "'" . $e($data[$col]) . "'";
        }

        $sql = "INSERT INTO categories (" . implode(',', $setParts) . ", created_at) VALUES (" . implode(',', $vals) . ", NOW())";
        if ($this->db->query($sql)) {
            return $this->db->insert_id ?: true;
        }
        return false;
    }

    // Check if category exists
    public function checkCategoryExists($name, $slug, $id = 0)
    {
        $name = $this->db->real_escape_string($name);
        $slug = $this->db->real_escape_string($slug);
        $id = (int) $id;

        $sql = "SELECT id FROM categories WHERE (name = '$name' OR slug = '$slug') AND id != $id";
        $result = $this->db->query($sql);

        return $result && $result->num_rows > 0;
    }

    // Next display_order for a new category: end of the list within its level/parent scope
    public function getNextDisplayOrder($level, $parentId = 0)
    {
        return $this->getNextOrderForColumn('display_order', $level, $parentId);
    }

    // Allowed order columns for safe dynamic queries.
    private function isAllowedOrderColumn(string $column): bool
    {
        $allowed = [
            'display_order',
            'desktop_menu_order',
            'desktop_home_order',
            'mobile_topbar_order',
            'mobile_sidebar_order',
            'mobile_home_order',
        ];
        return in_array($column, $allowed, true);
    }

    // Next sequential position (1..N+1) for any category order column.
    public function getNextOrderForColumn(string $column, int $level, int $parentId = 0): int
    {
        if (!$this->isAllowedOrderColumn($column)) {
            return 1;
        }
        $level = (int) $level;
        $parentId = (int) $parentId;
        $scope = ($level === 1) ? "level = 1" : "level = $level AND parent_id = $parentId";

        $sql = "SELECT COUNT(*) AS cnt, COALESCE(MAX(`$column`), 0) AS max_ord FROM categories WHERE $scope";
        $result = $this->db->query($sql);
        $row = $result ? $result->fetch_assoc() : null;
        if (!$row) {
            return 1;
        }
        return max((int) $row['cnt'], (int) $row['max_ord']) + 1;
    }

    // Current sibling ordering for UI preview (0s placed at the end using display_order).
    public function getOrderList(string $column, int $level, int $parentId = 0, int $excludeId = 0): array
    {
        if (!$this->isAllowedOrderColumn($column)) {
            return [];
        }
        $level = (int) $level;
        $parentId = (int) $parentId;
        $excludeId = (int) $excludeId;
        $scope = ($level === 1) ? "level = 1" : "level = $level AND parent_id = $parentId";
        if ($excludeId > 0) {
            $scope .= " AND id != $excludeId";
        }

        $sql = "SELECT id, name, `$column` AS sort_order, display_order
                FROM categories
                WHERE $scope
                ORDER BY CASE WHEN `$column` > 0 THEN `$column` ELSE 999999 END ASC, display_order ASC, id ASC";
        $result = $this->db->query($sql);
        $rows = [];
        $pos = 1;
        if ($result) {
            while ($r = $result->fetch_assoc()) {
                $rows[] = [
                    'id'         => (int) $r['id'],
                    'name'       => $r['name'],
                    'sort_order' => (int) $r['sort_order'],
                    'position'   => $pos++,
                ];
            }
        }
        return $rows;
    }

    // Check whether another sibling already holds this exact order value.
    public function hasOrderCollision(string $column, int $order, int $level, int $parentId = 0, int $excludeId = 0): bool
    {
        if (!$this->isAllowedOrderColumn($column) || $order <= 0) {
            return false;
        }
        $level = (int) $level;
        $parentId = (int) $parentId;
        $excludeId = (int) $excludeId;
        $scope = ($level === 1) ? "level = 1" : "level = $level AND parent_id = $parentId";

        $sql = "SELECT id FROM categories WHERE $scope AND `$column` = $order AND id != $excludeId LIMIT 1";
        $result = $this->db->query($sql);
        return $result && $result->num_rows > 0;
    }

    /**
     * Place $categoryId at 1-based position $desiredOrder within its level/parent scope
     * and atomically shift/renumber siblings to clean gap-free 1..N values.
     *
     * @return int The final clamped 1-based position assigned to $categoryId.
     */
    public function reorderField(string $column, int $categoryId, int $desiredOrder, int $level, int $parentId = 0): int
    {
        if (!$this->isAllowedOrderColumn($column) || $categoryId <= 0) {
            return $desiredOrder;
        }

        $siblings = $this->getOrderList($column, $level, $parentId, $categoryId);
        $total = count($siblings) + 1;

        // 0 or beyond list length -> append cleanly at the end
        if ($desiredOrder <= 0 || $desiredOrder > $total) {
            $targetPos = $total;
        } else {
            $targetPos = $desiredOrder;
        }

        $ordered = array_column($siblings, 'id');
        array_splice($ordered, $targetPos - 1, 0, [$categoryId]);

        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare("UPDATE categories SET `$column` = ? WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Failed to prepare reorder statement");
            }
            foreach ($ordered as $idx => $id) {
                $pos = $idx + 1;
                $cid = (int) $id;
                $stmt->bind_param("ii", $pos, $cid);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to update sort order for category #$cid");
                }
            }
            $stmt->close();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            return $desiredOrder;
        }

        return $targetPos;
    }

    // =========================================================================
    // home_sections Integration (Single source of truth for homepage sort order)
    // =========================================================================

    public function getHomeSectionsOrderList(string $target, int $excludeCategoryId = 0): array
    {
        $target = ($target === 'mobile') ? 'mobile' : 'desktop';
        $excludeKey = $excludeCategoryId > 0 ? "cat_home_{$target}_{$excludeCategoryId}" : '';
        $tEsc = $this->db->real_escape_string($target);
        $sql = "SELECT id, section_key, section_type, label, display_order, status
                FROM home_sections
                WHERE page_target = '$tEsc'"
                . ($excludeKey !== '' ? " AND section_key != '" . $this->db->real_escape_string($excludeKey) . "'" : "")
                . " ORDER BY display_order ASC, id ASC";
        $result = $this->db->query($sql);
        $rows = [];
        $pos = 1;
        if ($result) {
            while ($r = $result->fetch_assoc()) {
                $rows[] = [
                    'id'            => (int) $r['id'],
                    'section_key'   => $r['section_key'],
                    'section_type'  => $r['section_type'],
                    'label'         => $r['label'] ?: $r['section_key'],
                    'display_order' => (int) $r['display_order'],
                    'status'        => $r['status'],
                    'position'      => $pos++,
                ];
            }
        }
        return $rows;
    }

    public function getNextHomeSectionOrder(string $target): int
    {
        return count($this->getHomeSectionsOrderList($target)) + 1;
    }

    public function getCategoryHomeSectionOrder(int $categoryId, string $target): ?int
    {
        $target = ($target === 'mobile') ? 'mobile' : 'desktop';
        $key = "cat_home_{$target}_{$categoryId}";
        $stmt = $this->db->prepare("SELECT display_order FROM home_sections WHERE page_target = ? AND section_key = ? LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("ss", $target, $key);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? (int) $row['display_order'] : null;
    }

    /**
     * Insert/update this category's layout entry inside `home_sections` and
     * atomically shift sibling `home_sections.display_order` values into gap-free 1..N.
     *
     * @return int|null Final display_order in home_sections, or null if skipped (not shown & no row).
     */
    public function syncCategoryToHomeSections(int $categoryId, string $target, array $catRow, int $desiredOrder = 0): ?int
    {
        $target = ($target === 'mobile') ? 'mobile' : 'desktop';
        if ($categoryId <= 0) {
            return null;
        }

        $sectionKey = "cat_home_{$target}_{$categoryId}";
        $isCatActive = (($catRow['status'] ?? 'active') === 'active');
        $showOnHome = (($catRow["{$target}_home_show"] ?? 'no') === 'yes');
        $shouldBeActive = $isCatActive && $showOnHome;

        // Check if row already exists in home_sections
        $find = $this->db->prepare("SELECT id, display_order FROM home_sections WHERE page_target = ? AND section_key = ? LIMIT 1");
        if (!$find) {
            return null;
        }
        $find->bind_param("ss", $target, $sectionKey);
        $find->execute();
        $existing = $find->get_result()->fetch_assoc();
        $find->close();

        // Don't create noise rows for categories not shown on home
        if (!$existing && !$shouldBeActive) {
            return null;
        }

        $sectionType = 'category_home_section';
        $apiAction   = 'category_home';
        $label       = trim((string)($catRow['name'] ?? "Category #$categoryId"));
        $catIdsStr   = (string) $categoryId;
        $badgeText   = ($target === 'desktop') ? trim((string)($catRow['desktop_home_tag'] ?? '')) : '';
        $bgImgUrl    = ($target === 'desktop')
            ? trim((string)($catRow['desktop_image'] ?? ''))
            : trim((string)($catRow['mobile_image'] ?? ''));

        if ($target === 'desktop') {
            $deskDesign = $catRow['desktop_home_design'] ?? '';
            $deskFormat = $catRow['desktop_home_format'] ?? '3_col';
            $colsPerRow = ($deskFormat === '3_col') ? 3 : 2;
            $isSlider   = 0;
            // Items must fill every card in the row: boxes per card x number of cards (e.g. 4+4+4 = 12).
            $boxesPerCard = ($deskDesign === 'home_design_3') ? 3 : 4;
            $prodLimit  = ($deskDesign === 'home_design_1') ? 8 : $boxesPerCard * $colsPerRow;
        } else {
            $mobLayout  = $catRow['mobile_home_layout'] ?? 'vertical_stack';
            $colsPerRow = 2;
            $isSlider   = 0;
            $prodLimit  = max(1, (int)($catRow['mobile_home_format'] ?? 6));
        }

        $statusStr = $shouldBeActive ? 'active' : 'inactive';

        $this->db->begin_transaction();
        try {
            if ($existing) {
                $sectionId = (int) $existing['id'];
                $upd = $this->db->prepare(
                    "UPDATE home_sections SET
                     section_type = ?, label = ?, columns_per_row = ?, is_slider = ?,
                     api_action = ?, category_ids = ?, product_limit = ?, badge_text = ?,
                     background_image_url = ?, status = ?, updated_at = NOW()
                     WHERE id = ?"
                );
                if (!$upd) {
                    throw new Exception("Failed to prepare home_sections update");
                }
                $upd->bind_param(
                    "ssiississsi",
                    $sectionType, $label, $colsPerRow, $isSlider,
                    $apiAction, $catIdsStr, $prodLimit, $badgeText,
                    $bgImgUrl, $statusStr, $sectionId
                );
                if (!$upd->execute()) {
                    throw new Exception("Failed to update home_sections row");
                }
                $upd->close();
                $fallbackOrder = (int) $existing['display_order'];
            } else {
                $fallbackOrder = 0;
                $ins = $this->db->prepare(
                    "INSERT INTO home_sections
                     (page_target, section_type, section_key, label, columns_per_row, is_slider,
                      api_action, category_ids, product_limit, badge_text, background_image_url, display_order, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                if (!$ins) {
                    throw new Exception("Failed to prepare home_sections insert");
                }
                $tempOrder = 99999;
                $ins->bind_param(
                    "ssssiississis",
                    $target, $sectionType, $sectionKey, $label, $colsPerRow, $isSlider,
                    $apiAction, $catIdsStr, $prodLimit, $badgeText, $bgImgUrl, $tempOrder, $statusStr
                );
                if (!$ins->execute()) {
                    throw new Exception("Failed to insert home_sections row");
                }
                $sectionId = (int) $ins->insert_id;
                $ins->close();
            }

            // Reorder all home_sections for this page_target into gap-free 1..N
            $targetPos = $desiredOrder > 0 ? $desiredOrder : $fallbackOrder;
            $tEsc = $this->db->real_escape_string($target);
            $res = $this->db->query(
                "SELECT id FROM home_sections
                 WHERE page_target = '$tEsc' AND id != $sectionId
                 ORDER BY display_order ASC, id ASC"
            );
            $otherIds = [];
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $otherIds[] = (int) $r['id'];
                }
            }
            $total = count($otherIds) + 1;
            $clampedPos = ($targetPos <= 0 || $targetPos > $total) ? $total : $targetPos;

            array_splice($otherIds, $clampedPos - 1, 0, [$sectionId]);

            $ordStmt = $this->db->prepare("UPDATE home_sections SET display_order = ? WHERE id = ?");
            if (!$ordStmt) {
                throw new Exception("Failed to prepare home_sections reorder");
            }
            foreach ($otherIds as $idx => $sid) {
                $pos = $idx + 1;
                $ordStmt->bind_param("ii", $pos, $sid);
                if (!$ordStmt->execute()) {
                    throw new Exception("Failed to reorder home_sections #$sid");
                }
            }
            $ordStmt->close();

            // Mirror final display_order back onto categories.*_home_order
            $catCol = ($target === 'mobile') ? 'mobile_home_order' : 'desktop_home_order';
            $catUpd = $this->db->prepare("UPDATE categories SET `$catCol` = ? WHERE id = ?");
            if ($catUpd) {
                $catUpd->bind_param("ii", $clampedPos, $categoryId);
                $catUpd->execute();
                $catUpd->close();
            }

            $this->db->commit();
            return $clampedPos;
        } catch (Throwable $e) {
            $this->db->rollback();
            return null;
        }
    }

}
?>