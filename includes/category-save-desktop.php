<?php
// Saves only the "Desktop Home Page" tab's fields (level-aware per doc spec).
// Expects $categoryController, $categoryId, $category already set by the caller.

$catLevel           = (int)($category['level'] ?? 1);
$allowedDesigns     = getAllowedCategoryDesigns('desktop');
$allowedFormats     = getAllowedDesktopFormats();
$postedDesign       = $_POST['desktop_home_design'] ?? ($category['desktop_home_design'] ?? '');
$desktopDesign      = in_array($postedDesign, $allowedDesigns, true) ? $postedDesign : ($category['desktop_home_design'] ?? '');
$deskMetaList       = getCategoryHomeDesigns('desktop');
$defaultDeskFormat  = $deskMetaList[$desktopDesign]['default_format'] ?? 'left';
$postedFormat       = $_POST['desktop_home_format'] ?? ($category['desktop_home_format'] ?? $defaultDeskFormat);
$desktopFormat      = in_array($postedFormat, $allowedFormats, true) ? $postedFormat : $defaultDeskFormat;

$desktop_image = isset($_POST['remove_desktop_image'])
    ? removeImg('desktop_image', $category)
    : uploadEditImg('desktop_image', 'home', $category['desktop_image'] ?? '');

$data = [
    'desktop_home_show'   => in_array($_POST['desktop_home_show'] ?? '', ['yes', 'no'], true)
                                ? $_POST['desktop_home_show']
                                : ($category['desktop_home_show'] ?? 'no'),
    'desktop_home_design' => $desktopDesign,
    'desktop_home_format' => $desktopFormat,
    'desktop_image'       => $desktop_image,
    'desktop_bg_color'    => trim($_POST['desktop_bg_color'] ?? ($category['desktop_bg_color'] ?? '')),
    'desktop_home_order'  => (int)($_POST['desktop_home_order'] ?? ($category['desktop_home_order'] ?? 0)),
];
if (empty($category['image']) && !empty($desktop_image)) {
    $data['image'] = $desktop_image;
}

if ($catLevel === 1) {
    $data['desktop_home_tag'] = trim($_POST['desktop_home_tag'] ?? ($category['desktop_home_tag'] ?? ''));
} else {
    $data['desktop_bg_image'] = isset($_POST['remove_desktop_bg_image'])
        ? removeImg('desktop_bg_image', $category)
        : uploadEditImg('desktop_bg_image', 'bg', $category['desktop_bg_image'] ?? '');
}

if ($categoryController->updateCategory($categoryId, $data)) {
    $freshCat = $categoryController->getCategoryById($categoryId) ?: array_merge($category, $data);
    $desiredPos = (int)$data['desktop_home_order'];
    $finalPos = $categoryController->syncCategoryToHomeSections($categoryId, 'desktop', $freshCat, $desiredPos);
    $orderMsg = '';
    if ($data['desktop_home_show'] === 'yes' && $finalPos !== null) {
        $orderMsg = ' Synced to home_sections at position #' . $finalPos . ' (other sections shifted automatically).';
    } elseif ($data['desktop_home_show'] === 'no' && $finalPos !== null) {
        $orderMsg = ' Hidden from live homepage (home_sections set to inactive).';
    }
    $_SESSION['success_message'] = 'Desktop Home Page settings updated successfully!' . $orderMsg;
    header('Location: edit-category.php?id=' . $categoryId . '&tab=desktop');
    exit;
} else {
    $error = 'Failed to update desktop home page settings. Please try again.';
}
