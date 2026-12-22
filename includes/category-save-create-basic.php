<?php
// Saves the "Category & Top Menu" tab fields when creating a new main
// category. Mirrors includes/category-save-basic.php but inserts a new row
// instead of updating an existing one.
// Expects $controller (CategoryController) already set by the caller.

$name = trim($_POST['name'] ?? '');
$slug = trim($_POST['slug'] ?? '');
if ($slug === '') {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');
}

$data = [
    'page_target'          => in_array($_POST['page_target'] ?? '', ['home_page', 'other_pages', 'both']) ? $_POST['page_target'] : 'both',
    'name'                 => $name,
    'slug'                 => $slug,
    'parent_id'            => 0,
    'level'                => 1,
    'status'               => 'active',
    'desktop_menu_status'  => $_POST['desktop_menu_status'] ?? 'show',
    'desktop_menu_order'   => (int)($_POST['desktop_menu_order'] ?? 0),
    'desktop_menu_view'    => $_POST['desktop_menu_view'] ?? 'no',
];

if (empty($data['name'])) {
    $error = 'Category name is required.';
} elseif ($controller->checkCategoryExists($data['name'], $data['slug'])) {
    $error = 'A category with this name or slug already exists. Please choose a different name or slug.';
} else {
    $newId = $controller->createCategory($data);
    if ($newId) {
        $_SESSION['success_message'] = 'Main category created successfully! Now set up its desktop, mobile and SEO settings.';
        header('Location: edit-category.php?id=' . (int)$newId);
        exit;
    } else {
        $error = 'Failed to create category. Please try again.';
    }
}
