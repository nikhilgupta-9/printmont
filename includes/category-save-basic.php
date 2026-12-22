<?php
// Saves only the "Category & Top Menu" tab's fields (level-aware per doc spec).
// Expects $categoryController, $categoryId, $category already set by the caller.

$catLevel = (int)($category['level'] ?? 1);
$name = trim($_POST['name'] ?? '');
$slug = trim($_POST['slug'] ?? '');
if ($slug === '') {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');
}

$data = [
    'page_target'         => in_array($_POST['page_target'] ?? '', ['home_page', 'other_pages', 'both'], true)
                                ? $_POST['page_target']
                                : ($category['page_target'] ?? 'both'),
    'name'                => $name,
    'slug'                => $slug,
    'desktop_menu_status' => in_array($_POST['desktop_menu_status'] ?? '', ['show', 'hide'], true)
                                ? $_POST['desktop_menu_status']
                                : ($category['desktop_menu_status'] ?? 'show'),
    'desktop_menu_order'  => (int)($_POST['desktop_menu_order'] ?? ($category['desktop_menu_order'] ?? 0)),
];

if ($catLevel === 1) {
    // Do NOT pass parent_id here: CategoryModel::update() resets level to 0 when parent_id === 0.
    $data['desktop_menu_view'] = in_array($_POST['desktop_menu_view'] ?? '', ['yes', 'no'], true)
        ? $_POST['desktop_menu_view']
        : ($category['desktop_menu_view'] ?? 'no');
} else {
    $parentId = (int)($_POST['parent_id'] ?? ($category['parent_id'] ?? 0));
    if ($parentId <= 0) {
        $error = $catLevel === 2
            ? 'Please select a primary main category.'
            : 'Please select a primary sub category.';
    }
    $extraIds = array_values(array_filter(
        parseIdList($_POST['additional_parent_ids'] ?? []),
        fn($pid) => $pid !== $parentId && $pid !== $categoryId
    ));
    $data['parent_id']             = $parentId;
    $data['additional_parent_ids'] = !empty($extraIds) ? implode(',', $extraIds) : null;
    $data['desktop_menu_tag']      = trim($_POST['desktop_menu_tag'] ?? ($category['desktop_menu_tag'] ?? ''));
    $data['desktop_menu_tag_bg']   = trim($_POST['desktop_menu_tag_bg'] ?? ($category['desktop_menu_tag_bg'] ?? ''));
}

if ($error !== '') {
    // Validation error already set above.
} elseif (empty($data['name'])) {
    $error = 'Category name is required.';
} elseif ($categoryController->checkCategoryExists($data['name'], $data['slug'], $categoryId)) {
    $error = 'A category with this name or slug already exists. Please choose a different name or slug.';
} elseif ($categoryController->updateCategory($categoryId, $data)) {
    $parentIdScope = ($catLevel === 1) ? 0 : (int)($data['parent_id'] ?? ($category['parent_id'] ?? 0));
    $oldMenuOrder  = (int)($category['desktop_menu_order'] ?? 0);
    $newMenuOrder  = (int)$data['desktop_menu_order'];
    $orderMsg = '';
    if (
        $newMenuOrder !== $oldMenuOrder ||
        $newMenuOrder <= 0 ||
        $categoryController->hasOrderCollision('desktop_menu_order', $newMenuOrder, $catLevel, $parentIdScope, $categoryId)
    ) {
        $finalPos = $categoryController->reorderField('desktop_menu_order', $categoryId, $newMenuOrder, $catLevel, $parentIdScope);
        $orderMsg = ' Top Menu position set to #' . $finalPos . ' (siblings shifted automatically).';
    }
    // Keep any existing home_sections label synced when category name changes
    $freshCat = $categoryController->getCategoryById($categoryId);
    if ($freshCat) {
        if ($categoryController->getCategoryHomeSectionOrder($categoryId, 'desktop') !== null) {
            $categoryController->syncCategoryToHomeSections($categoryId, 'desktop', $freshCat, 0);
        }
        if ($categoryController->getCategoryHomeSectionOrder($categoryId, 'mobile') !== null) {
            $categoryController->syncCategoryToHomeSections($categoryId, 'mobile', $freshCat, 0);
        }
    }
    $_SESSION['success_message'] = 'Category & Top Menu settings updated successfully!' . $orderMsg;
    header('Location: edit-category.php?id=' . $categoryId . '&tab=basic');
    exit;
} else {
    $error = 'Failed to update category. Please try again.';
}
