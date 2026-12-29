<?php
// Creates a new Category (Level 1 Main, Level 2 Sub, or Level 3 Sub-Sub)
// saving all Identity, Parent Links, Desktop, Mobile, SEO fields and syncing
// directly into `home_sections` when Show on Home is enabled.
// Expects $controller (CategoryController) and optional $createLevel (default 1).

$createLevel = (int)($createLevel ?? 1);
if (!in_array($createLevel, [1, 2, 3], true)) {
    $createLevel = 1;
}
$levelName = $createLevel === 1 ? 'Main category' : ($createLevel === 2 ? 'Sub category' : 'Sub-sub category');
$selfPage  = $createLevel === 1 ? 'add-main-category.php' : ($createLevel === 2 ? 'add-sub-category.php' : 'add-sub-sub-category.php');

$name = trim($_POST['name'] ?? '');
$slug = trim($_POST['slug'] ?? '');
if ($slug === '') {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');
}

$parentId = 0;
$additionalParentIds = null;
if ($createLevel >= 2) {
    $parentId = (int)($_POST['parent_id'] ?? ($_POST['sub_parent_id'] ?? 0));
    if ($parentId <= 0) {
        $error = $createLevel === 2
            ? 'Please select a primary Main Category.'
            : 'Please select a primary Sub Category.';
    }
    $extraArr = array_values(array_filter(
        parseIdList($_POST['additional_parent_ids'] ?? []),
        fn($pid) => $pid !== $parentId
    ));
    $additionalParentIds = !empty($extraArr) ? implode(',', $extraArr) : null;
}

$allowedDeskDesigns = getAllowedCategoryDesigns('desktop');
$allowedMobDesigns  = getAllowedCategoryDesigns('mobile');
$allowedDeskFormats = getAllowedDesktopFormats();
$allowedMobLayouts  = getAllowedMobileLayouts();

$desktopDesign     = in_array($_POST['desktop_home_design'] ?? '', $allowedDeskDesigns, true) ? $_POST['desktop_home_design'] : '';
$mobileDesign      = in_array($_POST['mobile_home_design'] ?? '', $allowedMobDesigns, true) ? $_POST['mobile_home_design'] : '';

$deskMetaList      = getCategoryHomeDesigns('desktop');
$defaultDeskFormat = $deskMetaList[$desktopDesign]['default_format'] ?? '3_col';
$postedDeskFormat  = $_POST['desktop_home_format'] ?? $defaultDeskFormat;
$desktopFormat     = in_array($postedDeskFormat, $allowedDeskFormats, true) ? $postedDeskFormat : $defaultDeskFormat;

$mobMetaList       = getCategoryHomeDesigns('mobile');
$defaultMobLayout  = $mobMetaList[$mobileDesign]['default_layout'] ?? 'vertical_stack';
$postedMobLayout   = $_POST['mobile_home_layout'] ?? $defaultMobLayout;
$mobileLayout      = in_array($postedMobLayout, $allowedMobLayouts, true) ? $postedMobLayout : $defaultMobLayout;

$defaultOrder = $controller->getNextDisplayOrder($createLevel, $parentId);
$displayOrder = (isset($_POST['display_order']) && $_POST['display_order'] !== '')
    ? max(0, (int)$_POST['display_order'])
    : $defaultOrder;

$status = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

$data = [
    // Identity & Scope
    'page_target'           => in_array($_POST['page_target'] ?? '', ['home_page', 'other_pages', 'both'], true) ? $_POST['page_target'] : 'both',
    'name'                  => $name,
    'slug'                  => $slug,
    'parent_id'             => $parentId,
    'additional_parent_ids' => $additionalParentIds,
    'level'                 => $createLevel,
    'status'                => $status,
    'display_order'         => $displayOrder,
    // Desktop Top Menu
    'desktop_menu_status'   => in_array($_POST['desktop_menu_status'] ?? '', ['show', 'hide'], true) ? $_POST['desktop_menu_status'] : 'show',
    'desktop_menu_order'    => max(0, (int)($_POST['desktop_menu_order'] ?? 0)),
    'desktop_menu_view'     => ($createLevel === 1 && in_array($_POST['desktop_menu_view'] ?? '', ['yes', 'no'], true)) ? $_POST['desktop_menu_view'] : 'no',
    'desktop_menu_tag'      => $createLevel >= 2 ? trim($_POST['desktop_menu_tag'] ?? '') : '',
    'desktop_menu_tag_bg'   => $createLevel >= 2 ? trim($_POST['desktop_menu_tag_bg'] ?? '') : '',
    // Desktop Home Page
    'desktop_home_show'     => in_array($_POST['desktop_home_show'] ?? '', ['yes', 'no'], true) ? $_POST['desktop_home_show'] : 'no',
    'desktop_home_design'   => $desktopDesign,
    'desktop_home_format'   => $desktopFormat,
    'desktop_bg_color'      => trim($_POST['desktop_bg_color'] ?? ''),
    'desktop_home_order'    => max(0, (int)($_POST['desktop_home_order'] ?? 0)),
    'desktop_home_tag'      => $createLevel === 1 ? trim($_POST['desktop_home_tag'] ?? '') : '',
    // Mobile Menu & Sidebar
    'mobile_topbar_status'  => in_array($_POST['mobile_topbar_status'] ?? '', ['show', 'hide'], true) ? $_POST['mobile_topbar_status'] : 'show',
    'mobile_topbar_order'   => max(0, (int)($_POST['mobile_topbar_order'] ?? 0)),
    'mobile_menu_view'      => ($createLevel === 1 && in_array($_POST['mobile_menu_view'] ?? '', ['yes', 'no'], true)) ? $_POST['mobile_menu_view'] : 'no',
    'mobile_sidebar_status' => in_array($_POST['mobile_sidebar_status'] ?? '', ['yes', 'no'], true) ? $_POST['mobile_sidebar_status'] : 'yes',
    'mobile_sidebar_order'  => max(0, (int)($_POST['mobile_sidebar_order'] ?? 0)),
    // Mobile Home Page
    'mobile_home_show'      => in_array($_POST['mobile_home_show'] ?? '', ['yes', 'no'], true) ? $_POST['mobile_home_show'] : 'no',
    'mobile_home_design'    => $mobileDesign,
    'mobile_home_format'    => in_array($_POST['mobile_home_format'] ?? '', ['4', '6', '8'], true) ? $_POST['mobile_home_format'] : '4',
    'mobile_home_layout'    => $mobileLayout,
    'mobile_bg_color'       => trim($_POST['mobile_bg_color'] ?? ''),
    'mobile_home_order'     => max(0, (int)($_POST['mobile_home_order'] ?? 0)),
    // SEO
    'meta_title'            => trim($_POST['meta_title'] ?? ''),
    'meta_description'      => trim($_POST['meta_description'] ?? ''),
    'meta_keywords'         => trim($_POST['meta_keywords'] ?? ''),
];

if ($error !== '') {
    // Parent validation error already set
} elseif (empty($data['name'])) {
    $error = $levelName . ' name is required.';
} elseif (empty($data['slug'])) {
    $error = 'Category slug could not be generated. Please enter a valid slug.';
} elseif ($controller->checkCategoryExists($data['name'], $data['slug'])) {
    $error = 'A category with this name or slug already exists. Please choose a different name or slug.';
} else {
    $data['desktop_image']   = uploadEditImg('desktop_image', 'home', '');
    $data['desktop_bg_image'] = ($createLevel >= 2) ? uploadEditImg('desktop_bg_image', 'bg', '') : '';
    $data['mobile_bg_image'] = uploadEditImg('mobile_bg_image', 'bg', '');
    $data['mobile_image']    = uploadEditImg('mobile_image', 'home', '');
    if (empty($data['image'])) {
        $data['image'] = !empty($data['desktop_image']) ? $data['desktop_image'] : $data['mobile_image'];
    }

    $newId = $controller->createCategory($data);
    if ($newId) {
        $newIdInt = (int)$newId;
        $shiftedNotes = [];
        $finalMenuOrder = $controller->reorderField('desktop_menu_order', $newIdInt, $data['desktop_menu_order'], $createLevel, $parentId);
        $shiftedNotes[] = 'Top Menu #' . $finalMenuOrder;
        $controller->reorderField('display_order', $newIdInt, $data['display_order'], $createLevel, $parentId);
        $controller->reorderField('mobile_topbar_order', $newIdInt, $data['mobile_topbar_order'], $createLevel, $parentId);
        $controller->reorderField('mobile_sidebar_order', $newIdInt, $data['mobile_sidebar_order'], $createLevel, $parentId);

        if ($data['desktop_home_show'] === 'yes') {
            $deskSecPos = $controller->syncCategoryToHomeSections($newIdInt, 'desktop', $data, $data['desktop_home_order']);
            if ($deskSecPos !== null) {
                $shiftedNotes[] = 'Desktop Home #' . $deskSecPos;
            }
        }
        if ($data['mobile_home_show'] === 'yes') {
            $mobSecPos = $controller->syncCategoryToHomeSections($newIdInt, 'mobile', $data, $data['mobile_home_order']);
            if ($mobSecPos !== null) {
                $shiftedNotes[] = 'Mobile Home #' . $mobSecPos;
            }
        }
        $noteSuffix = ' (' . implode(', ', $shiftedNotes) . ')';

        $afterSave = $_POST['after_save'] ?? 'edit';
        if ($afterSave === 'new') {
            $_SESSION['success_message'] = $levelName . ' "' . $data['name'] . '" created (ID #' . $newIdInt . ')' . $noteSuffix . '. Ready to add another!';
            header('Location: ' . $selfPage);
        } elseif ($afterSave === 'list') {
            $_SESSION['success_message'] = $levelName . ' "' . $data['name'] . '" created (ID #' . $newIdInt . ')' . $noteSuffix . '.';
            header('Location: view-categories.php?level=' . $createLevel);
        } else {
            $_SESSION['success_message'] = $levelName . ' "' . $data['name'] . '" created' . $noteSuffix . '! Other sections were automatically shifted.';
            header('Location: edit-category.php?id=' . $newIdInt);
        }
        exit;
    } else {
        $error = 'Failed to create ' . strtolower($levelName) . '. Please try again.';
    }
}
