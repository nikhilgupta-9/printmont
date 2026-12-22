<?php
// Saves only the "Mobile" tab's fields (level-aware per doc spec).
// Expects $categoryController, $categoryId, $category already set by the caller.

$catLevel = (int)($category['level'] ?? 1);
$allowedDesigns = getAllowedCategoryDesigns('mobile');
$allowedLayouts = getAllowedMobileLayouts();
$postedDesign   = $_POST['mobile_home_design'] ?? ($category['mobile_home_design'] ?? '');
$mobileDesign   = in_array($postedDesign, $allowedDesigns, true) ? $postedDesign : ($category['mobile_home_design'] ?? '');
$mobMetaList    = getCategoryHomeDesigns('mobile');
$defaultLayout  = $mobMetaList[$mobileDesign]['default_layout'] ?? 'vertical_stack';
$postedLayout   = $_POST['mobile_home_layout'] ?? ($category['mobile_home_layout'] ?? $defaultLayout);
$mobileLayout   = in_array($postedLayout, $allowedLayouts, true) ? $postedLayout : $defaultLayout;

$mobile_bg_image = isset($_POST['remove_mobile_bg_image'])
    ? removeImg('mobile_bg_image', $category)
    : uploadEditImg('mobile_bg_image', 'bg', $category['mobile_bg_image'] ?? '');

$mobile_image = isset($_POST['remove_mobile_image'])
    ? removeImg('mobile_image', $category)
    : uploadEditImg('mobile_image', 'home', $category['mobile_image'] ?? '');

$data = [
    'mobile_topbar_status'  => in_array($_POST['mobile_topbar_status'] ?? '', ['show', 'hide'], true)
                                ? $_POST['mobile_topbar_status']
                                : ($category['mobile_topbar_status'] ?? 'show'),
    'mobile_topbar_order'   => (int)($_POST['mobile_topbar_order'] ?? ($category['mobile_topbar_order'] ?? 0)),
    'mobile_sidebar_status' => in_array($_POST['mobile_sidebar_status'] ?? '', ['yes', 'no'], true)
                                ? $_POST['mobile_sidebar_status']
                                : ($category['mobile_sidebar_status'] ?? 'yes'),
    'mobile_sidebar_order'  => (int)($_POST['mobile_sidebar_order'] ?? ($category['mobile_sidebar_order'] ?? 0)),
    'mobile_home_show'      => in_array($_POST['mobile_home_show'] ?? '', ['yes', 'no'], true)
                                ? $_POST['mobile_home_show']
                                : ($category['mobile_home_show'] ?? 'no'),
    'mobile_home_design'    => $mobileDesign,
    'mobile_home_format'    => in_array($_POST['mobile_home_format'] ?? '', ['4', '6', '8'], true)
                                ? $_POST['mobile_home_format']
                                : ($category['mobile_home_format'] ?? '4'),
    'mobile_home_layout'    => $mobileLayout,
    'mobile_bg_color'       => trim($_POST['mobile_bg_color'] ?? ($category['mobile_bg_color'] ?? '')),
    'mobile_bg_image'       => $mobile_bg_image,
    'mobile_image'          => $mobile_image,
    'mobile_home_order'     => (int)($_POST['mobile_home_order'] ?? ($category['mobile_home_order'] ?? 0)),
];

if ($catLevel === 1) {
    $data['mobile_menu_view'] = in_array($_POST['mobile_menu_view'] ?? '', ['yes', 'no'], true)
        ? $_POST['mobile_menu_view']
        : ($category['mobile_menu_view'] ?? 'no');
}

if ($categoryController->updateCategory($categoryId, $data)) {
    $parentIdScope = ($catLevel === 1) ? 0 : (int)($category['parent_id'] ?? 0);
    $shiftedNotes = [];
    foreach (['mobile_topbar_order' => 'Top Bar', 'mobile_sidebar_order' => 'Sidebar'] as $col => $lbl) {
        $oldOrd = (int)($category[$col] ?? 0);
        $newOrd = (int)$data[$col];
        if (
            $newOrd !== $oldOrd ||
            $newOrd <= 0 ||
            $categoryController->hasOrderCollision($col, $newOrd, $catLevel, $parentIdScope, $categoryId)
        ) {
            $pos = $categoryController->reorderField($col, $categoryId, $newOrd, $catLevel, $parentIdScope);
            $shiftedNotes[] = "$lbl #$pos";
        }
    }
    $freshCat = $categoryController->getCategoryById($categoryId) ?: array_merge($category, $data);
    $mobHomePos = $categoryController->syncCategoryToHomeSections($categoryId, 'mobile', $freshCat, (int)$data['mobile_home_order']);
    if ($data['mobile_home_show'] === 'yes' && $mobHomePos !== null) {
        $shiftedNotes[] = "Mobile Home #$mobHomePos (home_sections)";
    } elseif ($data['mobile_home_show'] === 'no' && $mobHomePos !== null) {
        $shiftedNotes[] = "Mobile Home hidden";
    }
    $orderMsg = !empty($shiftedNotes) ? ' Updated positions: ' . implode(', ', $shiftedNotes) . ' (siblings shifted automatically).' : '';
    $_SESSION['success_message'] = 'Mobile settings updated successfully!' . $orderMsg;
    header('Location: edit-category.php?id=' . $categoryId . '&tab=mobile');
    exit;
} else {
    $error = 'Failed to update mobile settings. Please try again.';
}
