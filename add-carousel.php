<?php
require_once __DIR__ . '/includes/image-upload-helper.php';
/**
 * Add / Edit Product Carousel — Printmont Admin
 * 
 * Manages desktop and mobile product carousel sections on Home and Other pages.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/includes/banner-helpers.php';
require_once __DIR__ . '/includes/carousel-helpers.php';

$database = new Database();
$db = $database->getConnection();
$auth = new AuthController($db);

if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = $id > 0;
$error = '';
$success = '';

// Load real `home_sections` anchor options grouped by Doc 8's 5 section types so
// Before / After placement actually positions the carousel inside the live homepage.
$anchorSectionTypes = getCarouselAnchorTypes();
$anchorOptionsByDevice = [
    'desktop' => getHomeSectionAnchorOptions($db, 'desktop'),
    'mobile'  => getHomeSectionAnchorOptions($db, 'mobile'),
];

// Load categories for dropdowns & direct multi-select picker
$categories = [];
$catRes = $db->query("SELECT id, name, slug, level FROM categories WHERE status = 'active' ORDER BY level ASC, name ASC");
if ($catRes) {
    while ($row = $catRes->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Load products for Extra Featured Product & direct multi-select picker
$productList = [];
$prodRes = $db->query("SELECT id, name, sku FROM products WHERE status = 'active' ORDER BY name ASC LIMIT 300");
if ($prodRes) {
    while ($p = $prodRes->fetch_assoc()) {
        $productList[] = $p;
    }
}

// Default values
$requestedType = isset($_GET['type']) && $_GET['type'] === 'category' ? 'category' : 'product';
$isDashboardTarget = (($_GET['target'] ?? '') === 'dashboard');

$item = [
    'title'                     => '',
    'show_title'                => 1,
    'carousel_type'             => $requestedType,
    'page_target'               => 'both',
    'slogan'                    => '',
    'show_slogan'               => 1,
    'slug'                      => '',
    'extra_product_id'          => '',
    'product_ids'               => '',
    'category_ids'              => '',
    'desktop_home_category_id'  => '',
    'desktop_home_show'         => 'yes',
    'desktop_home_design'       => 'design-1',
    'desktop_bg_color'          => '#ffffff',
    'desktop_bg_image'          => '',
    'desktop_show_other_pages'  => 'no',
    'desktop_other_category_id' => '',
    'desktop_sort_order'        => 0,
    'desktop_anchor_type'       => '',
    'desktop_anchor_id'         => '',
    'desktop_anchor_position'   => 'after',
    'desktop_placement_rules'   => '[]',
    'desktop_status'            => 'active',
    'mobile_home_show'          => 'yes',
    'mobile_home_category_id'   => '',
    'mobile_home_design'        => 'design-1',
    'mobile_carousel_format'    => '2.5',
    'mobile_bg_color'           => '#ffffff',
    'mobile_bg_image'           => '',
    'mobile_show_other_pages'   => 'no',
    'mobile_other_category_id'  => '',
    'mobile_sort_order'         => 0,
    'mobile_anchor_type'        => '',
    'mobile_anchor_id'          => '',
    'mobile_anchor_position'    => 'after',
    'mobile_placement_rules'    => '[]',
    'mobile_status'             => 'active',
    'show_in_review'            => 0,
    'review_design_type'        => '',
    'show_in_offer'             => 0,
    'offer_design_type'         => '',
    'mobile_show_in_review'     => 0,
    'mobile_review_design_type' => '',
    'mobile_show_in_offer'      => 0,
    'mobile_offer_design_type'  => '',
    'alt_text'                  => '',
    'description'               => '',
    'target_page'               => $isDashboardTarget ? 'user_dashboard' : 'home',
    'other_pages_display'       => $isDashboardTarget ? '["user_dashboard"]' : '[]',
    'show_on_category'          => 'no',
    'show_on_product'           => 'no',
    'show_on_product_detail'    => 'no',
    'show_on_franchise'         => 'no',
    'show_on_affiliate'         => 'no',
    'show_on_career'            => 'no',
    'show_on_business_solutions'=> 'no',
    'show_on_advertising'       => 'no',
    'show_on_about_us'          => 'no',
    'show_on_user_dashboard'    => $isDashboardTarget ? 'yes' : 'no',
    'meta_title'                => '',
    'meta_keywords'             => '',
    'meta_description'          => '',
    'status'                    => 'active'
];

// If editing, load existing carousel
if ($is_edit) {
    $stmt = $db->prepare("SELECT * FROM carousels WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $item = array_merge($item, $row);
    } else {
        $_SESSION['error_message'] = "Carousel #$id not found.";
        header('Location: carousels.php');
        exit();
    }
    $stmt->close();
}

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $show_title = isset($_POST['show_title']) ? 1 : 0;
    $carousel_type = ($_POST['carousel_type'] ?? 'product') === 'category' ? 'category' : 'product';
    $page_target   = in_array($_POST['page_target'] ?? '', ['home_page', 'other_pages', 'both']) ? $_POST['page_target'] : 'both';
    $slogan = trim($_POST['slogan'] ?? '');
    $show_slogan = isset($_POST['show_slogan']) ? 1 : 0;
    $slug = trim($_POST['slug'] ?? '');
    if (empty($slug)) {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));
        $slug = trim($slug, '-');
    }
    $extra_product_id          = !empty($_POST['extra_product_id']) ? (int)$_POST['extra_product_id'] : null;
    $product_ids               = implode(',', pmParseIntCsv($_POST['product_ids'] ?? []));
    $category_ids              = implode(',', pmParseIntCsv($_POST['category_ids'] ?? []));

    // Multi-checkbox placement rules (Doc 8: Category, Products Carousel, Category Carousel, Banner, Banner Carousel)
    $buildPlacementRules = function(string $prefix) use ($anchorSectionTypes): array {
        $rules = [];
        $checked = $_POST["{$prefix}_place_types"] ?? [];
        $positions = $_POST["{$prefix}_place_pos"] ?? [];
        $sections = $_POST["{$prefix}_place_section"] ?? [];
        if (is_array($checked)) {
            foreach ($checked as $typeKey) {
                if (!isset($anchorSectionTypes[$typeKey])) continue;
                $pos = (($positions[$typeKey] ?? 'after') === 'before') ? 'before' : 'after';
                $secId = !empty($sections[$typeKey]) ? (int)$sections[$typeKey] : null;
                $rules[] = ['type' => $typeKey, 'id' => $secId, 'position' => $pos];
            }
        }
        return $rules;
    };
    $desktopRulesArr = $buildPlacementRules('desktop');
    $mobileRulesArr  = $buildPlacementRules('mobile');
    $desktop_placement_rules = json_encode($desktopRulesArr);
    $mobile_placement_rules  = json_encode($mobileRulesArr);

    $desktop_home_show         = ($_POST['desktop_home_show'] ?? 'yes') === 'no' ? 'no' : 'yes';
    $desktop_home_category_id  = !empty($_POST['desktop_home_category_id']) ? (int)$_POST['desktop_home_category_id'] : null;
    $desktop_home_design       = $_POST['desktop_home_design'] ?? 'design-1';
    $desktop_bg_color          = trim($_POST['desktop_bg_color'] ?? '#ffffff');
    $desktop_show_other_pages  = ($_POST['desktop_show_other_pages'] ?? 'no') === 'yes' ? 'yes' : 'no';
    $desktop_other_category_id = !empty($_POST['desktop_other_category_id']) ? (int)$_POST['desktop_other_category_id'] : null;
    $desktop_sort_order        = is_numeric($_POST['desktop_sort_order'] ?? null) ? (float)$_POST['desktop_sort_order'] : 0;
    $desktop_anchor_type       = trim($_POST['desktop_anchor_type'] ?? '');
    $desktop_anchor_id         = !empty($_POST['desktop_anchor_id']) ? (int)$_POST['desktop_anchor_id'] : null;
    $desktop_anchor_position   = ($_POST['desktop_anchor_position'] ?? 'after') === 'before' ? 'before' : 'after';
    if (empty($desktop_anchor_id) && !empty($desktopRulesArr)) {
        foreach ($desktopRulesArr as $dr) {
            if (!empty($dr['id'])) {
                $desktop_anchor_type = $dr['type'];
                $desktop_anchor_id = (int)$dr['id'];
                $desktop_anchor_position = $dr['position'];
                break;
            }
        }
    }
    $desktop_status            = ($_POST['desktop_status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    $mobile_home_show          = ($_POST['mobile_home_show'] ?? 'yes') === 'no' ? 'no' : 'yes';
    $mobile_home_category_id   = !empty($_POST['mobile_home_category_id']) ? (int)$_POST['mobile_home_category_id'] : null;
    $mobile_home_design        = $_POST['mobile_home_design'] ?? 'design-1';
    $mobile_carousel_format    = in_array($_POST['mobile_carousel_format'] ?? '', ['1.1', '5.2', '2.5']) ? $_POST['mobile_carousel_format'] : '2.5';
    $mobile_bg_color           = trim($_POST['mobile_bg_color'] ?? '#ffffff');
    $mobile_show_other_pages   = ($_POST['mobile_show_other_pages'] ?? 'no') === 'yes' ? 'yes' : 'no';
    $mobile_other_category_id  = !empty($_POST['mobile_other_category_id']) ? (int)$_POST['mobile_other_category_id'] : null;
    $mobile_sort_order         = is_numeric($_POST['mobile_sort_order'] ?? null) ? (float)$_POST['mobile_sort_order'] : 0;
    $mobile_anchor_type        = trim($_POST['mobile_anchor_type'] ?? '');
    $mobile_anchor_id          = !empty($_POST['mobile_anchor_id']) ? (int)$_POST['mobile_anchor_id'] : null;
    $mobile_anchor_position    = ($_POST['mobile_anchor_position'] ?? 'after') === 'before' ? 'before' : 'after';
    if (empty($mobile_anchor_id) && !empty($mobileRulesArr)) {
        foreach ($mobileRulesArr as $mr) {
            if (!empty($mr['id'])) {
                $mobile_anchor_type = $mr['type'];
                $mobile_anchor_id = (int)$mr['id'];
                $mobile_anchor_position = $mr['position'];
                break;
            }
        }
    }
    $mobile_status             = ($_POST['mobile_status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    $show_in_review            = isset($_POST['show_in_review']) ? 1 : 0;
    $review_design_type        = trim($_POST['review_design_type'] ?? '');
    $show_in_offer             = isset($_POST['show_in_offer']) ? 1 : 0;
    $offer_design_type         = trim($_POST['offer_design_type'] ?? '');

    $mobile_show_in_review     = isset($_POST['mobile_show_in_review']) ? 1 : 0;
    $mobile_review_design_type = trim($_POST['mobile_review_design_type'] ?? '');
    $mobile_show_in_offer      = isset($_POST['mobile_show_in_offer']) ? 1 : 0;
    $mobile_offer_design_type  = trim($_POST['mobile_offer_design_type'] ?? '');

    $meta_title                = trim($_POST['meta_title'] ?? '');
    $meta_keywords             = trim($_POST['meta_keywords'] ?? '');
    $meta_description          = trim($_POST['meta_description'] ?? '');
    $status                    = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    $alt_text                  = trim($_POST['alt_text'] ?? '');
    $description               = trim($_POST['description'] ?? '');
    $target_page               = trim($_POST['target_page'] ?? 'home');
    if (empty($target_page)) $target_page = 'home';

    $show_on_category          = (!empty($_POST['show_on_category']) && $_POST['show_on_category'] !== 'no') ? 'yes' : 'no';
    $show_on_product           = (!empty($_POST['show_on_product']) && $_POST['show_on_product'] !== 'no') ? 'yes' : 'no';
    $show_on_product_detail    = (!empty($_POST['show_on_product_detail']) && $_POST['show_on_product_detail'] !== 'no') ? 'yes' : 'no';
    $show_on_franchise         = (!empty($_POST['show_on_franchise']) && $_POST['show_on_franchise'] !== 'no') ? 'yes' : 'no';
    $show_on_affiliate         = (!empty($_POST['show_on_affiliate']) || !empty($_POST['show_on_affiliate_program'])) ? 'yes' : 'no';
    $show_on_career            = (!empty($_POST['show_on_career']) && $_POST['show_on_career'] !== 'no') ? 'yes' : 'no';
    $show_on_business_solutions= (!empty($_POST['show_on_business_solutions']) && $_POST['show_on_business_solutions'] !== 'no') ? 'yes' : 'no';
    $show_on_advertising       = (!empty($_POST['show_on_advertising']) && $_POST['show_on_advertising'] !== 'no') ? 'yes' : 'no';
    $show_on_about_us          = (!empty($_POST['show_on_about_us']) && $_POST['show_on_about_us'] !== 'no') ? 'yes' : 'no';
    $show_on_user_dashboard    = (!empty($_POST['show_on_user_dashboard']) && $_POST['show_on_user_dashboard'] !== 'no') ? 'yes' : 'no';

    $opList = [];
    if ($show_on_category === 'yes') $opList[] = 'category';
    if ($show_on_product === 'yes') $opList[] = 'product';
    if ($show_on_product_detail === 'yes') $opList[] = 'product_detail';
    if ($show_on_franchise === 'yes') $opList[] = 'franchise';
    if ($show_on_affiliate === 'yes') $opList[] = 'affiliate_program';
    if ($show_on_career === 'yes') $opList[] = 'career';
    if ($show_on_business_solutions === 'yes') $opList[] = 'business_solutions';
    if ($show_on_advertising === 'yes') $opList[] = 'advertising';
    if ($show_on_about_us === 'yes') $opList[] = 'about_us';
    if ($show_on_user_dashboard === 'yes') $opList[] = 'user_dashboard';
    $other_pages_display = json_encode($opList);

    // File upload helper
    $uploadDir = __DIR__ . '/uploads/carousels/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $desktop_bg_image = $item['desktop_bg_image'];
    if (!empty($_FILES['desktop_bg_image']['name'])) {
        $file = $_FILES['desktop_bg_image'];
        $result = saveUploadedImageAsWebp($file, $uploadDir, 'uploads/carousels');
        if ($result['success']) {
            $desktop_bg_image = $result['path'];
        }
    }

    $mobile_bg_image = $item['mobile_bg_image'];
    if (!empty($_FILES['mobile_bg_image']['name'])) {
        $file = $_FILES['mobile_bg_image'];
        $result = saveUploadedImageAsWebp($file, $uploadDir, 'uploads/carousels');
        if ($result['success']) {
            $mobile_bg_image = $result['path'];
        }
    }

    // [column => [value, mysqli bind type]] — built as a list so the bind_param type string
    // and argument order can never drift apart (this table has grown to 40+ columns).
    $fields = [
        'title'                     => [$title, 's'],
        'show_title'                => [$show_title, 'i'],
        'carousel_type'             => [$carousel_type, 's'],
        'page_target'               => [$page_target, 's'],
        'slogan'                    => [$slogan, 's'],
        'show_slogan'               => [$show_slogan, 'i'],
        'slug'                      => [$slug, 's'],
        'extra_product_id'          => [$extra_product_id, 'i'],
        'product_ids'               => [$product_ids ?: null, 's'],
        'category_ids'              => [$category_ids ?: null, 's'],
        'desktop_home_category_id'  => [$desktop_home_category_id, 'i'],
        'desktop_home_show'         => [$desktop_home_show, 's'],
        'desktop_home_design'       => [$desktop_home_design, 's'],
        'desktop_bg_color'          => [$desktop_bg_color, 's'],
        'desktop_bg_image'          => [$desktop_bg_image, 's'],
        'desktop_show_other_pages'  => [$desktop_show_other_pages, 's'],
        'desktop_other_pages'       => [$desktop_show_other_pages, 's'],
        'desktop_other_category_id' => [$desktop_other_category_id, 'i'],
        'desktop_sort_order'        => [$desktop_sort_order, 'd'],
        'desktop_anchor_type'       => [$desktop_anchor_type, 's'],
        'desktop_anchor_id'         => [$desktop_anchor_id, 'i'],
        'desktop_anchor_position'   => [$desktop_anchor_position, 's'],
        'desktop_placement_rules'   => [$desktop_placement_rules, 's'],
        'desktop_status'            => [$desktop_status, 's'],
        'mobile_home_show'          => [$mobile_home_show, 's'],
        'mobile_home_category_id'   => [$mobile_home_category_id, 'i'],
        'mobile_home_design'        => [$mobile_home_design, 's'],
        'mobile_carousel_format'    => [$mobile_carousel_format, 's'],
        'mobile_bg_color'           => [$mobile_bg_color, 's'],
        'mobile_bg_image'           => [$mobile_bg_image, 's'],
        'mobile_show_other_pages'   => [$mobile_show_other_pages, 's'],
        'mobile_other_pages'        => [$mobile_show_other_pages, 's'],
        'mobile_other_category_id'  => [$mobile_other_category_id, 'i'],
        'mobile_sort_order'         => [$mobile_sort_order, 'd'],
        'mobile_anchor_type'        => [$mobile_anchor_type, 's'],
        'mobile_anchor_id'          => [$mobile_anchor_id, 'i'],
        'mobile_anchor_position'    => [$mobile_anchor_position, 's'],
        'mobile_placement_rules'    => [$mobile_placement_rules, 's'],
        'mobile_status'             => [$mobile_status, 's'],
        'show_in_review'            => [$show_in_review, 'i'],
        'review_design_type'        => [$review_design_type, 's'],
        'show_in_offer'             => [$show_in_offer, 'i'],
        'offer_design_type'         => [$offer_design_type, 's'],
        'mobile_show_in_review'     => [$mobile_show_in_review, 'i'],
        'mobile_review_design_type' => [$mobile_review_design_type, 's'],
        'mobile_show_in_offer'      => [$mobile_show_in_offer, 'i'],
        'mobile_offer_design_type'  => [$mobile_offer_design_type, 's'],
        'meta_title'                => [$meta_title, 's'],
        'meta_keywords'             => [$meta_keywords, 's'],
        'meta_description'          => [$meta_description, 's'],
        'alt_text'                  => [$alt_text, 's'],
        'description'               => [$description, 's'],
        'target_page'               => [$target_page, 's'],
        'other_pages_display'       => [$other_pages_display, 's'],
        'show_on_category'          => [$show_on_category, 's'],
        'show_on_product'           => [$show_on_product, 's'],
        'show_on_product_detail'    => [$show_on_product_detail, 's'],
        'show_on_franchise'         => [$show_on_franchise, 's'],
        'show_on_affiliate'         => [$show_on_affiliate, 's'],
        'show_on_career'            => [$show_on_career, 's'],
        'show_on_business_solutions'=> [$show_on_business_solutions, 's'],
        'show_on_advertising'       => [$show_on_advertising, 's'],
        'show_on_about_us'          => [$show_on_about_us, 's'],
        'show_on_user_dashboard'    => [$show_on_user_dashboard, 's'],
        'status'                    => [$status, 's'],
    ];

    if (empty($title)) {
        $error = "Carousel Title is required.";
    } else {
        $columns = array_keys($fields);
        $types = implode('', array_column($fields, 1));
        $values = array_column($fields, 0);

        if ($is_edit) {
            $setClause = implode(', ', array_map(fn($c) => "$c = ?", $columns));
            $stmt = $db->prepare("UPDATE carousels SET $setClause, updated_at = NOW() WHERE id = ?");
            $updateValues = [...$values, $id];
            $stmt->bind_param($types . 'i', ...$updateValues);

            if ($stmt->execute()) {
                syncCarouselToHomeSections($db, $id);
                $_SESSION['success_message'] = "Carousel updated & synced to Home Page layout!";
                header('Location: carousels.php');
                exit();
            } else {
                $error = "Database Error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $columnList = implode(', ', $columns);
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $db->prepare("INSERT INTO carousels ($columnList, created_at) VALUES ($placeholders, NOW())");
            $stmt->bind_param($types, ...$values);

            if ($stmt->execute()) {
                $newId = (int)$stmt->insert_id;
                if ($newId > 0) {
                    syncCarouselToHomeSections($db, $newId);
                }
                $_SESSION['success_message'] = "Carousel added & synced to Home Page layout!";
                header('Location: carousels.php');
                exit();
            } else {
                $error = "Database Error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo $is_edit ? 'Edit Carousel' : 'Add Carousel'; ?> | Manage Carousels</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/settings.js"></script>
    <style>
        body {
            opacity: 1 !important;
            font-family: 'Inter', sans-serif;
            background-color: #f4f6f9;
            color: #1e293b;
        }
        /* Scrollable Module Top Nav removed per user request */

        /* Sticky Step Jump Bar */
        .step-jump-bar {
            position: sticky;
            top: 0;
            z-index: 15;
            background: rgba(244, 246, 249, 0.94);
            backdrop-filter: blur(8px);
            padding: 6px 0 10px;
            margin-bottom: 6px;
        }
        .step-jump-inner {
            display: flex;
            gap: 6px;
            flex-wrap: nowrap;
            overflow-x: auto;
            scrollbar-width: none;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 6px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .step-jump-inner::-webkit-scrollbar { display: none; }
        .step-pill {
            flex: 1 1 auto;
            min-width: max-content;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 7px;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .step-pill:hover { background: #f1f5f9; color: #0f172a; }
        .step-pill.active { background: #0b53a1; color: #fff; }
        .step-dot {
            width: 19px;
            height: 19px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10.5px;
            font-weight: 700;
            background: #e2e8f0;
            color: #334155;
        }
        .step-pill.active .step-dot { background: rgba(255,255,255,0.24); color: #fff; }

        /* Builder Cards */
        .builder-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 18px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            scroll-margin-top: 72px;
        }
        .builder-card-header {
            padding: 15px 20px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .builder-step-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        .builder-card-body { padding: 20px; }

        .form-label { font-size: 13px; color: #0f172a; margin-bottom: 5px; }
        .form-control, .form-select {
            border-color: #cbd5e1;
            border-radius: 8px;
            font-size: 13.5px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #0b53a1;
            box-shadow: 0 0 0 3px rgba(11, 83, 161, 0.12);
        }

        /* Sub-panel boxes inside cards */
        .sub-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 15px;
        }

        /* Page Visibility Switch Cards */
        .page-check-card {
            display: block;
            height: 100%;
            padding: 11px 13px;
            border: 1.5px solid #e2e8f0;
            border-radius: 9px;
            background: #fff;
            transition: all 0.15s ease;
            cursor: pointer;
            margin: 0;
        }
        .page-check-card:hover { border-color: #93c5fd; background: #f8fbff; }
        .page-check-card.is-highlighted { background: #eff6ff; border-color: #bfdbfe; }

        /* Design Choice Cards — block flex so label fills 100% height cleanly */
        .design-choice-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 10px;
            text-align: center;
            cursor: pointer;
            background: #fff;
            transition: all 0.15s ease;
            margin: 0;
        }
        .design-choice-card:hover { border-color: #0b53a1; background: #f8fbff; transform: translateY(-1px); }
        .design-choice-card input[type="radio"] { display: none; }
        .design-choice-card.selected {
            border-color: #0b53a1;
            background: #eff6ff;
            box-shadow: 0 0 0 1px #0b53a1;
        }
        .design-choice-card.accent-info.selected {
            border-color: #0891b2;
            background: #ecfeff;
            box-shadow: 0 0 0 1px #0891b2;
        }
        .design-choice-card .badge-icon {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: #0b53a1;
            background: #e8f1fb;
            margin-bottom: 8px;
        }
        .design-choice-card.accent-info .badge-icon {
            color: #0891b2;
            background: #cffafe;
        }

        /* Image Preview */
        .preview-thumb {
            max-width: 100%;
            max-height: 90px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            object-fit: cover;
            margin-top: 8px;
            display: block;
        }

        /* Sticky Right Summary Sidebar */
        .sidebar-sticky { position: sticky; top: 72px; }
        .summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 12.5px;
        }
        .summary-row:last-child { border-bottom: none; padding-bottom: 0; }
        .color-dot {
            display: inline-block;
            width: 14px;
            height: 14px;
            border-radius: 4px;
            border: 1px solid rgba(15, 23, 42, 0.2);
            vertical-align: middle;
        }
        /* Direct item picker scroll box */
        .item-picker-box {
            max-height: 210px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
            padding: 8px;
        }
        .item-picker-row {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 5px 7px;
            border-radius: 6px;
            font-size: 12.5px;
            cursor: pointer;
            margin: 0;
        }
        .item-picker-row:hover { background: #eff6ff; }
        .place-rule-row {
            display: grid;
            grid-template-columns: minmax(150px, 1.2fr) 105px minmax(160px, 1.5fr);
            gap: 8px;
            align-items: center;
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #fff;
        }
        @media (max-width: 767.98px) {
            .place-rule-row { grid-template-columns: 1fr; }
        }

        /* Google SERP Preview */
        .serp-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            padding: 12px 15px;
        }
        .serp-url { font-size: 12px; color: #334155; }
        .serp-title { font-size: 16px; color: #1a0dab; font-weight: 500; line-height: 1.3; margin: 2px 0; }
        .serp-desc { font-size: 12.5px; color: #475569; line-height: 1.4; }

        @media (max-width: 1199.98px) {
            .sidebar-sticky { position: static; }
        }
        @media (max-width: 767.98px) {
            .builder-card-body { padding: 15px; }
            .builder-card-header { padding: 12px 15px; }
            .mobile-full-actions { width: 100%; }
            .mobile-full-actions .btn { flex: 1 1 auto; }
        }
    </style>
</head>
<body data-theme="default" data-layout="fluid" data-sidebar-position="left" data-sidebar-layout="default">
    <div class="wrapper">
        <?php include_once "includes/side-navbar.php"; ?>
        <div class="main">
            <?php include_once "includes/top-navbar.php"; ?>

            <main class="content">
                <div class="container-fluid p-0">

                    <!-- Page Header -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <span class="badge bg-primary">Manage Carousels</span>
                                <span class="badge bg-light text-dark border" id="heroTypeBadge">
                                    <?php echo $item['carousel_type'] === 'category' ? 'Category Carousel' : 'Products Carousel'; ?>
                                </span>
                                <?php if ($is_edit): ?>
                                    <span class="badge bg-secondary">ID #<?php echo (int)$id; ?></span>
                                <?php endif; ?>
                            </div>
                            <h1 class="h3 fw-bold mb-1">
                                <?php echo $is_edit ? 'Edit' : 'Add New'; ?>
                                <?php echo $item['carousel_type'] === 'category' ? 'Category' : 'Products'; ?> Carousel
                            </h1>
                            <p class="text-muted small mb-0">Configure General Details, Multi-Page Visibility, Desktop &amp; Mobile layouts, and SEO in one flow.</p>
                        </div>
                        <div class="d-flex gap-2 mobile-full-actions">
                            <a href="carousels.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Back to List
                            </a>
                        </div>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Sticky Step Jump Bar -->
                    <div class="step-jump-bar">
                        <div class="step-jump-inner">
                            <a href="#sec-general" class="step-pill active"><span class="step-dot">1</span> General</a>
                            <a href="#sec-pages" class="step-pill"><span class="step-dot">2</span> Pages</a>
                            <a href="#sec-desktop" class="step-pill"><span class="step-dot">3</span> Desktop</a>
                            <a href="#sec-mobile" class="step-pill"><span class="step-dot">4</span> Mobile</a>
                            <a href="#sec-seo" class="step-pill"><span class="step-dot">5</span> SEO</a>
                        </div>
                    </div>

                    <form method="POST" enctype="multipart/form-data" id="carouselForm">
                        <div class="row g-4 align-items-start">
                            <!-- Left Main Form Column -->
                            <div class="col-12 col-xl-8">

                                <!-- 1. General Details -->
                                <div class="builder-card" id="sec-general">
                                    <div class="builder-card-header">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="builder-step-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-info-circle"></i></span>
                                            <div>
                                                <h5 class="mb-0 fw-bold">1. Carousel General Details</h5>
                                                <small class="text-muted">Identity, type, slogan &amp; master status</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="builder-card-body">
                                        <div class="row g-3">
                                            <div class="col-12 col-md-4">
                                                <label class="form-label fw-bold">Carousel Type <span class="text-danger">*</span></label>
                                                <select name="carousel_type" id="carouselTypeSelect" class="form-select" onchange="toggleCarouselTypeFields(this.value)">
                                                    <option value="product" <?php echo $item['carousel_type'] === 'product' ? 'selected' : ''; ?>>Products Carousel</option>
                                                    <option value="category" <?php echo $item['carousel_type'] === 'category' ? 'selected' : ''; ?>>Category Carousel</option>
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-5">
                                                <label class="form-label fw-bold">Primary Target Page <span class="text-danger">*</span></label>
                                                <?php $ctp = $item['target_page'] ?? 'home'; ?>
                                                <select name="target_page" id="targetPageSelect" class="form-select">
                                                    <option value="home" <?php echo ($ctp === 'home' || empty($ctp)) ? 'selected' : ''; ?>>Home Page (Main Storefront)</option>
                                                    <option value="category" <?php echo ($ctp === 'category') ? 'selected' : ''; ?>>Category Page</option>
                                                    <option value="product" <?php echo ($ctp === 'product') ? 'selected' : ''; ?>>Product Page</option>
                                                    <option value="product_detail" <?php echo ($ctp === 'product_detail') ? 'selected' : ''; ?>>Product Detail Page</option>
                                                    <option value="franchise" <?php echo ($ctp === 'franchise') ? 'selected' : ''; ?>>Franchise Page</option>
                                                    <option value="affiliate_program" <?php echo ($ctp === 'affiliate_program') ? 'selected' : ''; ?>>Affiliate Program Page</option>
                                                    <option value="career" <?php echo ($ctp === 'career') ? 'selected' : ''; ?>>Career Page</option>
                                                    <option value="business_solutions" <?php echo ($ctp === 'business_solutions') ? 'selected' : ''; ?>>Business Solutions Page</option>
                                                    <option value="advertising" <?php echo ($ctp === 'advertising') ? 'selected' : ''; ?>>Advertising Page</option>
                                                    <option value="user_dashboard" <?php echo ($ctp === 'user_dashboard') ? 'selected' : ''; ?>>User Dashboard (Product &amp; Category Carousel)</option>
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-3">
                                                <label class="form-label fw-bold">Master Status</label>
                                                <select name="status" id="masterStatusSelect" class="form-select">
                                                    <option value="active" <?php echo $item['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="inactive" <?php echo $item['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <label class="form-label fw-bold">Carousel Title <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input type="text" name="title" id="carouselTitleInput" class="form-control" placeholder="e.g. Trending Corporate Gifts" value="<?php echo htmlspecialchars($item['title']); ?>" required>
                                                    <div class="input-group-text bg-light" title="Show Carousel Title on Storefront">
                                                        <div class="form-check form-switch mb-0">
                                                            <input class="form-check-input" type="checkbox" role="switch" name="show_title" id="showTitle" value="1" <?php echo (!isset($item['show_title']) || (int)$item['show_title'] === 1) ? 'checked' : ''; ?>>
                                                            <label class="form-check-label small ms-1" for="showTitle">Show</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label fw-bold">Carousel Slogan</label>
                                                <div class="input-group">
                                                    <input type="text" name="slogan" class="form-control" placeholder="e.g. Handpicked for your brand" value="<?php echo htmlspecialchars($item['slogan'] ?? ''); ?>">
                                                    <div class="input-group-text bg-light" title="Show Slogan on Storefront">
                                                        <div class="form-check form-switch mb-0">
                                                            <input class="form-check-input" type="checkbox" role="switch" name="show_slogan" id="showSlogan" value="1" <?php echo !empty($item['show_slogan']) ? 'checked' : ''; ?>>
                                                            <label class="form-check-label small ms-1" for="showSlogan">Show</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-5">
                                                <label class="form-label fw-bold">URL Slug (Auto if empty)</label>
                                                <input type="text" name="slug" id="carouselSlugInput" class="form-control" placeholder="trending-corporate-gifts" value="<?php echo htmlspecialchars($item['slug']); ?>">
                                            </div>
                                            <div class="col-12 col-md-7">
                                                <label class="form-label fw-bold">Image Alt Text (SEO &amp; Accessibility)</label>
                                                <input type="text" name="alt_text" class="form-control" placeholder="e.g. Trending Corporate Gifts Collection" value="<?php echo htmlspecialchars($item['alt_text'] ?? ''); ?>">
                                            </div>

                                            <div class="col-12 col-md-7">
                                                <label class="form-label fw-bold">Carousel Description</label>
                                                <textarea name="description" class="form-control" rows="2" placeholder="Brief subtitle copy or internal notes..."><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>
                                            </div>
                                            <div class="col-12 col-md-5">
                                                <label class="form-label fw-bold">Extra Featured Product (Optional)</label>
                                                <select name="extra_product_id" class="form-select">
                                                    <option value="">— None —</option>
                                                    <?php foreach ($productList as $p): ?>
                                                        <option value="<?php echo (int)$p['id']; ?>" <?php echo ((int)$item['extra_product_id'] === (int)$p['id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($p['name'] . (!empty($p['sku']) ? ' (' . $p['sku'] . ')' : '')); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <small class="text-muted">Optional anchor link for extra featured product.</small>
                                            </div>

                                            <?php
                                            $selectedProdIds = pmParseIntCsv($item['product_ids'] ?? '');
                                            $selectedCatIds = pmParseIntCsv($item['category_ids'] ?? '');
                                            ?>
                                            <!-- Direct Products Picker (shown when Carousel Type = product) -->
                                            <div class="col-12" id="directProductPickerBox" style="<?php echo $item['carousel_type'] === 'category' ? 'display:none;' : ''; ?>">
                                                <div class="sub-box">
                                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                        <div>
                                                            <div class="fw-bold small"><i class="fas fa-boxes text-primary me-1"></i> Pick Products Directly for this Carousel</div>
                                                            <small class="text-muted">If none selected, falls back to category or active bestsellers automatically.</small>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="badge bg-primary" id="pickedProdCount"><?php echo count($selectedProdIds); ?> selected</span>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="clearPicker('prod-pick-chk', 'pickedProdCount')">Clear</button>
                                                        </div>
                                                    </div>
                                                    <input type="text" class="form-control form-control-sm mb-2" placeholder="Search products by name or SKU..." oninput="filterPicker(this.value, 'prodPickerList')">
                                                    <div class="item-picker-box" id="prodPickerList">
                                                        <div class="row g-1">
                                                            <?php foreach ($productList as $p):
                                                                $pChecked = in_array((int)$p['id'], $selectedProdIds, true);
                                                            ?>
                                                                <div class="col-12 col-md-6 picker-entry" data-search="<?php echo htmlspecialchars(strtolower($p['name'] . ' ' . ($p['sku'] ?? ''))); ?>">
                                                                    <label class="item-picker-row">
                                                                        <input type="checkbox" class="form-check-input m-0 prod-pick-chk" name="product_ids[]" value="<?php echo (int)$p['id']; ?>" <?php echo $pChecked ? 'checked' : ''; ?> onchange="updatePickerCount('prod-pick-chk', 'pickedProdCount')">
                                                                        <span class="text-truncate"><?php echo htmlspecialchars($p['name']); ?></span>
                                                                        <?php if (!empty($p['sku'])): ?><small class="text-muted ms-auto flex-shrink-0"><?php echo htmlspecialchars($p['sku']); ?></small><?php endif; ?>
                                                                    </label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Direct Categories Picker (shown when Carousel Type = category) -->
                                            <div class="col-12" id="directCategoryPickerBox" style="<?php echo $item['carousel_type'] === 'product' ? 'display:none;' : ''; ?>">
                                                <div class="sub-box">
                                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                        <div>
                                                            <div class="fw-bold small"><i class="fas fa-folder-open text-warning me-1"></i> Pick Categories Directly for this Carousel</div>
                                                            <small class="text-muted">If none selected, falls back to child categories or main categories automatically.</small>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="badge bg-warning text-dark" id="pickedCatCount"><?php echo count($selectedCatIds); ?> selected</span>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="clearPicker('cat-pick-chk', 'pickedCatCount')">Clear</button>
                                                        </div>
                                                    </div>
                                                    <input type="text" class="form-control form-control-sm mb-2" placeholder="Search categories..." oninput="filterPicker(this.value, 'catPickerList')">
                                                    <div class="item-picker-box" id="catPickerList">
                                                        <div class="row g-1">
                                                            <?php foreach ($categories as $cat):
                                                                $cChecked = in_array((int)$cat['id'], $selectedCatIds, true);
                                                            ?>
                                                                <div class="col-12 col-md-6 picker-entry" data-search="<?php echo htmlspecialchars(strtolower($cat['name'] . ' ' . ($cat['slug'] ?? ''))); ?>">
                                                                    <label class="item-picker-row">
                                                                        <input type="checkbox" class="form-check-input m-0 cat-pick-chk" name="category_ids[]" value="<?php echo (int)$cat['id']; ?>" <?php echo $cChecked ? 'checked' : ''; ?> onchange="updatePickerCount('cat-pick-chk', 'pickedCatCount')">
                                                                        <span class="text-truncate"><?php echo htmlspecialchars($cat['name']); ?></span>
                                                                        <span class="badge bg-light text-muted border ms-auto flex-shrink-0" style="font-size:10px;">L<?php echo (int)($cat['level'] ?? 1); ?></span>
                                                                    </label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. Multi-Page Visibility (Exact 2×5 Grid = 10 Pages, zero orphans) -->
                                <?php
                                $copd = [];
                                if (!empty($item['other_pages_display'])) {
                                    $decoded = json_decode($item['other_pages_display'], true);
                                    if (is_array($decoded)) $copd = $decoded;
                                }
                                $otherPageItems = [
                                    ['name' => 'show_on_category',           'id' => 'cChkCat',      'key' => 'category',           'icon' => 'fa-th-large text-primary',   'label' => 'Category Page',      'desc' => 'Shop category pages'],
                                    ['name' => 'show_on_product',            'id' => 'cChkProd',     'key' => 'product',            'icon' => 'fa-box text-success',        'label' => 'Product Page',       'desc' => 'All products listing'],
                                    ['name' => 'show_on_product_detail',     'id' => 'cChkPDet',     'key' => 'product_detail',     'icon' => 'fa-tag text-info',           'label' => 'Product Detail',     'desc' => 'Single product page'],
                                    ['name' => 'show_on_franchise',          'id' => 'cChkFran',     'key' => 'franchise',          'icon' => 'fa-store text-warning',      'label' => 'Franchise Page',     'desc' => 'Franchise portal'],
                                    ['name' => 'show_on_affiliate',          'id' => 'cChkAff',      'key' => 'affiliate_program',  'icon' => 'fa-handshake text-primary',  'label' => 'Affiliate Program',  'desc' => 'Affiliate landing'],
                                    ['name' => 'show_on_career',             'id' => 'cChkCar',      'key' => 'career',             'icon' => 'fa-user-tie text-danger',    'label' => 'Career Page',        'desc' => 'Jobs & careers'],
                                    ['name' => 'show_on_business_solutions', 'id' => 'cChkBiz',      'key' => 'business_solutions', 'icon' => 'fa-briefcase text-primary',  'label' => 'Business Solutions', 'desc' => 'Corporate / B2B'],
                                    ['name' => 'show_on_advertising',        'id' => 'cChkAdv',      'key' => 'advertising',        'icon' => 'fa-bullhorn text-secondary', 'label' => 'Advertising Page',   'desc' => 'Brand ads & promo'],
                                    ['name' => 'show_on_about_us',           'id' => 'cChkAbout',    'key' => 'about_us',           'icon' => 'fa-info-circle text-info',   'label' => 'About Us Page',      'desc' => 'About Printmont'],
                                    ['name' => 'show_on_user_dashboard',     'id' => 'cChkUserDash', 'key' => 'user_dashboard',     'icon' => 'fa-tachometer-alt text-primary', 'label' => 'User Dashboard', 'desc' => 'Customer account dashboard', 'highlight' => true],
                                ];
                                ?>
                                <div class="builder-card" id="sec-pages">
                                    <div class="builder-card-header">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="builder-step-icon bg-info bg-opacity-10 text-info"><i class="fas fa-layer-group"></i></span>
                                            <div>
                                                <h5 class="mb-0 fw-bold">2. Show on Other Pages</h5>
                                                <small class="text-muted">Toggle additional storefront pages where this carousel should appear</small>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary bg-opacity-10 text-primary">10 Pages</span>
                                    </div>
                                    <div class="builder-card-body">
                                        <div class="row g-2">
                                            <?php foreach ($otherPageItems as $pg):
                                                $isChecked = (($item[$pg['name']] ?? '') === 'yes' || in_array($pg['key'], $copd) || ($pg['key'] === 'user_dashboard' && ($item['target_page'] ?? '') === 'user_dashboard'));
                                            ?>
                                                <div class="col-12 col-sm-6">
                                                    <label class="page-check-card <?php echo !empty($pg['highlight']) ? 'is-highlighted' : ''; ?>" for="<?php echo $pg['id']; ?>">
                                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                                <i class="fas <?php echo $pg['icon']; ?>"></i>
                                                                <div class="min-w-0">
                                                                    <div class="fw-bold text-dark small text-truncate"><?php echo $pg['label']; ?></div>
                                                                    <small class="text-muted d-block text-truncate"><?php echo $pg['desc']; ?></small>
                                                                </div>
                                                            </div>
                                                            <div class="form-check form-switch m-0 flex-shrink-0">
                                                                <input class="form-check-input page-vis-chk" type="checkbox" role="switch" name="<?php echo $pg['name']; ?>" id="<?php echo $pg['id']; ?>" value="yes" <?php echo $isChecked ? 'checked' : ''; ?>>
                                                            </div>
                                                        </div>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. Desktop View Settings -->
                                <div class="builder-card" id="sec-desktop">
                                    <div class="builder-card-header">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="builder-step-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-desktop"></i></span>
                                            <div>
                                                <h5 class="mb-0 fw-bold">3. Desktop View Settings</h5>
                                                <small class="text-muted">Category source, anchor placement, design pattern, background &amp; badge</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="builder-card-body">
                                        <div class="row g-3 mb-3">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label fw-bold">Desktop Home Category</label>
                                                <select name="desktop_home_category_id" class="form-select">
                                                    <option value="">-- Choose Category (Optional) --</option>
                                                    <?php foreach ($categories as $cat): ?>
                                                        <option value="<?php echo $cat['id']; ?>" <?php echo (int)$item['desktop_home_category_id'] === (int)$cat['id'] ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($cat['name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label fw-bold">Show on Home?</label>
                                                <select name="desktop_home_show" id="deskHomeShowSel" class="form-select">
                                                    <option value="yes" <?php echo $item['desktop_home_show'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                                                    <option value="no" <?php echo $item['desktop_home_show'] === 'no' ? 'selected' : ''; ?>>No</option>
                                                </select>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label fw-bold">Desktop Status</label>
                                                <select name="desktop_status" class="form-select">
                                                    <option value="active" <?php echo $item['desktop_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="inactive" <?php echo $item['desktop_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Balanced Single-Row Anchor Placement (Desktop) -->
                                        <?php
                                        $deskRulesMap = [];
                                        $rawDR = json_decode($item['desktop_placement_rules'] ?? '[]', true);
                                        if (is_array($rawDR)) {
                                            foreach ($rawDR as $r) {
                                                if (!empty($r['type'])) $deskRulesMap[$r['type']] = $r;
                                            }
                                        }
                                        ?>
                                        <div class="sub-box mb-3">
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                <div class="fw-bold small"><i class="fas fa-arrows-alt-v text-primary me-1"></i> Placement Checkboxes (Before / After Live Home Sections)</div>
                                                <small class="text-muted">Synced directly to <code>home_sections</code> on save</small>
                                            </div>
                                            <div class="d-flex flex-column gap-2 mb-3">
                                                <?php foreach ($anchorSectionTypes as $aKey => $aLabel):
                                                    $rule = $deskRulesMap[$aKey] ?? null;
                                                    $rChecked = $rule !== null || ($item['desktop_anchor_type'] === $aKey && !empty($item['desktop_anchor_id']));
                                                    $rPos = $rule['position'] ?? (($item['desktop_anchor_type'] === $aKey) ? $item['desktop_anchor_position'] : 'after');
                                                    $rSecId = (int)($rule['id'] ?? (($item['desktop_anchor_type'] === $aKey) ? $item['desktop_anchor_id'] : 0));
                                                    $opts = $anchorOptionsByDevice['desktop'][$aKey] ?? [];
                                                ?>
                                                    <div class="place-rule-row">
                                                        <label class="form-check m-0 d-flex align-items-center gap-2">
                                                            <input type="checkbox" class="form-check-input m-0" name="desktop_place_types[]" value="<?php echo $aKey; ?>" <?php echo $rChecked ? 'checked' : ''; ?> onchange="syncPrimaryAnchorFromRule('desktop', '<?php echo $aKey; ?>')">
                                                            <span class="small fw-semibold"><?php echo htmlspecialchars($aLabel); ?></span>
                                                        </label>
                                                        <select name="desktop_place_pos[<?php echo $aKey; ?>]" class="form-select form-select-sm" onchange="syncPrimaryAnchorFromRule('desktop', '<?php echo $aKey; ?>')">
                                                            <option value="before" <?php echo $rPos === 'before' ? 'selected' : ''; ?>>Before</option>
                                                            <option value="after" <?php echo $rPos === 'after' ? 'selected' : ''; ?>>After</option>
                                                        </select>
                                                        <select name="desktop_place_section[<?php echo $aKey; ?>]" class="form-select form-select-sm" onchange="syncPrimaryAnchorFromRule('desktop', '<?php echo $aKey; ?>')">
                                                            <option value="">-- Any / Pick Section --</option>
                                                            <?php foreach ($opts as $opt): ?>
                                                                <option value="<?php echo (int)$opt['id']; ?>" data-order="<?php echo (int)$opt['sort_order']; ?>" <?php echo $rSecId === (int)$opt['id'] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($opt['label']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="row g-2 align-items-end pt-2 border-top">
                                                <div class="col-12 col-sm-6 col-md-3">
                                                    <label class="form-label small fw-semibold">Primary Type</label>
                                                    <select class="form-select form-select-sm anchor-type-select" data-device="desktop" onchange="pmOnAnchorTypeChange('desktop', this.value)">
                                                        <option value="">-- None --</option>
                                                        <?php foreach ($anchorSectionTypes as $aKey => $aLabel): ?>
                                                            <option value="<?php echo $aKey; ?>" <?php echo $item['desktop_anchor_type'] === $aKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($aLabel); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-sm-6 col-md-4">
                                                    <label class="form-label small fw-semibold">Primary Section</label>
                                                    <select name="desktop_anchor_id" id="desktopAnchorSection" class="form-select form-select-sm" onchange="pmApplyAnchorOrder('desktop')">
                                                        <option value="">-- Select type first --</option>
                                                    </select>
                                                    <input type="hidden" name="desktop_anchor_type" id="desktopAnchorType" value="<?php echo htmlspecialchars($item['desktop_anchor_type'] ?? ''); ?>">
                                                </div>
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small fw-semibold">Position</label>
                                                    <select name="desktop_anchor_position" id="desktopAnchorPosition" class="form-select form-select-sm" onchange="pmApplyAnchorOrder('desktop')">
                                                        <option value="before" <?php echo $item['desktop_anchor_position'] === 'before' ? 'selected' : ''; ?>>Before</option>
                                                        <option value="after" <?php echo $item['desktop_anchor_position'] === 'after' ? 'selected' : ''; ?>>After</option>
                                                    </select>
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="form-label small fw-bold">Sort Order</label>
                                                    <input type="number" step="0.01" name="desktop_sort_order" id="desktopSortOrder" class="form-control form-control-sm" value="<?php echo htmlspecialchars((string)$item['desktop_sort_order']); ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Desktop Design Patterns -->
                                        <div class="mb-3">
                                            <label class="form-label fw-bold d-block">Desktop Home Design Pattern (4 Types)</label>
                                            <div class="row g-2">
                                                <?php
                                                $deskDesigns = [
                                                    'design-1' => ['name' => 'Grid 4 Box', 'icon' => 'fa-th-large', 'desc' => 'Classic 4-column grid'],
                                                    'design-2' => ['name' => 'Scroll Carousel', 'icon' => 'fa-sliders-h', 'desc' => 'Horizontal scroll row'],
                                                    'design-3' => ['name' => 'Cards & Badges', 'icon' => 'fa-id-badge', 'desc' => 'Discount & rating pills'],
                                                    'design-4' => ['name' => 'Hero Highlight', 'icon' => 'fa-star', 'desc' => '1 large + 3 compact'],
                                                ];
                                                foreach ($deskDesigns as $dKey => $dInfo):
                                                    $isSelected = ($item['desktop_home_design'] === $dKey);
                                                ?>
                                                    <div class="col-6 col-md-3 d-flex">
                                                        <label class="design-choice-card <?php echo $isSelected ? 'selected' : ''; ?>" onclick="selectDesign(this, 'desktop_home_design')">
                                                            <input type="radio" name="desktop_home_design" value="<?php echo $dKey; ?>" <?php echo $isSelected ? 'checked' : ''; ?>>
                                                            <span class="badge-icon"><i class="fas <?php echo $dInfo['icon']; ?>"></i></span>
                                                            <span class="fw-bold small d-block"><?php echo $dInfo['name']; ?></span>
                                                            <span class="text-muted" style="font-size:11px;"><?php echo $dInfo['desc']; ?></span>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <!-- Desktop Background & Other Pages -->
                                        <div class="row g-3 mb-3">
                                            <div class="col-12 col-md-4">
                                                <label class="form-label fw-bold">Background Color</label>
                                                <div class="input-group">
                                                    <input type="color" class="form-control form-control-color" id="desk_bg_picker" value="<?php echo htmlspecialchars($item['desktop_bg_color'] ?: '#ffffff'); ?>" oninput="document.getElementById('desk_bg_hex').value = this.value; updateCarouselSummary();">
                                                    <input type="text" id="desk_bg_hex" name="desktop_bg_color" class="form-control" value="<?php echo htmlspecialchars($item['desktop_bg_color'] ?: '#ffffff'); ?>" placeholder="#ffffff" oninput="if(/^#[0-9a-f]{6}$/i.test(this.value)){document.getElementById('desk_bg_picker').value=this.value;} updateCarouselSummary();">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-5">
                                                <label class="form-label fw-bold">Background Image</label>
                                                <input type="file" name="desktop_bg_image" class="form-control" accept="image/*" onchange="previewCarouselImg(this, 'deskBgPreview')">
                                                <img id="deskBgPreview" src="<?php echo !empty($item['desktop_bg_image']) ? htmlspecialchars($item['desktop_bg_image']) : ''; ?>" class="preview-thumb" style="<?php echo !empty($item['desktop_bg_image']) ? '' : 'display:none;'; ?>" alt="Desktop BG">
                                            </div>
                                            <div class="col-12 col-md-3">
                                                <label class="form-label fw-bold">Other Pages?</label>
                                                <select name="desktop_show_other_pages" class="form-select">
                                                    <option value="no" <?php echo $item['desktop_show_other_pages'] === 'no' ? 'selected' : ''; ?>>No</option>
                                                    <option value="yes" <?php echo $item['desktop_show_other_pages'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Integrated Desktop Review / Offer Badge -->
                                        <div class="sub-box">
                                            <div class="fw-bold small text-uppercase text-muted mb-2"><i class="fas fa-star text-warning me-1"></i> Desktop Review / Offer Badge</div>
                                            <div class="row g-3 align-items-center" id="productReviewFields" style="<?php echo $item['carousel_type'] === 'category' ? 'display:none;' : ''; ?>">
                                                <div class="col-12 col-md-4">
                                                    <div class="form-check form-switch mb-0">
                                                        <input class="form-check-input" type="checkbox" role="switch" name="show_in_review" id="showInReview" value="1" <?php echo !empty($item['show_in_review']) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="showInReview">Show in Review</label>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-8">
                                                    <select name="review_design_type" class="form-select form-select-sm">
                                                        <option value="">-- Review Type Design (None) --</option>
                                                        <option value="stars" <?php echo $item['review_design_type'] === 'stars' ? 'selected' : ''; ?>>Star Rating Strip</option>
                                                        <option value="testimonial" <?php echo $item['review_design_type'] === 'testimonial' ? 'selected' : ''; ?>>Testimonial Card</option>
                                                        <option value="badge" <?php echo $item['review_design_type'] === 'badge' ? 'selected' : ''; ?>>Rating Badge</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row g-3 align-items-center" id="categoryOfferFields" style="<?php echo $item['carousel_type'] === 'product' ? 'display:none;' : ''; ?>">
                                                <div class="col-12 col-md-4">
                                                    <div class="form-check form-switch mb-0">
                                                        <input class="form-check-input" type="checkbox" role="switch" name="show_in_offer" id="showInOffer" value="1" <?php echo !empty($item['show_in_offer']) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="showInOffer">Show in Offer</label>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-8">
                                                    <select name="offer_design_type" class="form-select form-select-sm">
                                                        <option value="">-- Offer Type Design (None) --</option>
                                                        <option value="percentage_tag" <?php echo $item['offer_design_type'] === 'percentage_tag' ? 'selected' : ''; ?>>Percentage Off Tag</option>
                                                        <option value="flat_badge" <?php echo $item['offer_design_type'] === 'flat_badge' ? 'selected' : ''; ?>>Flat Discount Badge</option>
                                                        <option value="ribbon" <?php echo $item['offer_design_type'] === 'ribbon' ? 'selected' : ''; ?>>Corner Ribbon</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 4. Mobile View Settings -->
                                <div class="builder-card" id="sec-mobile">
                                    <div class="builder-card-header">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="builder-step-icon bg-info bg-opacity-10 text-info"><i class="fas fa-mobile-alt"></i></span>
                                            <div>
                                                <h5 class="mb-0 fw-bold">4. Mobile View Settings</h5>
                                                <small class="text-muted">Mobile category, anchor placement, design, 1:1 / 5:2 / 2.5 format &amp; badge</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="builder-card-body">
                                        <!-- Fixed exact 12-col row -->
                                        <div class="row g-3 mb-3">
                                            <div class="col-6 col-md-3">
                                                <label class="form-label fw-bold">Show on Home?</label>
                                                <select name="mobile_home_show" id="mobHomeShowSel" class="form-select">
                                                    <option value="yes" <?php echo $item['mobile_home_show'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                                                    <option value="no" <?php echo $item['mobile_home_show'] === 'no' ? 'selected' : ''; ?>>No</option>
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label fw-bold">Mobile Home Category</label>
                                                <select name="mobile_home_category_id" class="form-select">
                                                    <option value="">-- Choose Category (Optional) --</option>
                                                    <?php foreach ($categories as $cat): ?>
                                                        <option value="<?php echo $cat['id']; ?>" <?php echo (int)$item['mobile_home_category_id'] === (int)$cat['id'] ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($cat['name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label fw-bold">Mobile Status</label>
                                                <select name="mobile_status" class="form-select">
                                                    <option value="active" <?php echo $item['mobile_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="inactive" <?php echo $item['mobile_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Balanced Single-Row Anchor Placement (Mobile) -->
                                        <?php
                                        $mobRulesMap = [];
                                        $rawMR = json_decode($item['mobile_placement_rules'] ?? '[]', true);
                                        if (is_array($rawMR)) {
                                            foreach ($rawMR as $r) {
                                                if (!empty($r['type'])) $mobRulesMap[$r['type']] = $r;
                                            }
                                        }
                                        ?>
                                        <div class="sub-box mb-3">
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                <div class="fw-bold small"><i class="fas fa-arrows-alt-v text-info me-1"></i> Mobile Placement Checkboxes (Before / After Live Sections)</div>
                                                <small class="text-muted">Synced directly to mobile <code>home_sections</code></small>
                                            </div>
                                            <div class="d-flex flex-column gap-2 mb-3">
                                                <?php foreach ($anchorSectionTypes as $aKey => $aLabel):
                                                    $rule = $mobRulesMap[$aKey] ?? null;
                                                    $rChecked = $rule !== null || ($item['mobile_anchor_type'] === $aKey && !empty($item['mobile_anchor_id']));
                                                    $rPos = $rule['position'] ?? (($item['mobile_anchor_type'] === $aKey) ? $item['mobile_anchor_position'] : 'after');
                                                    $rSecId = (int)($rule['id'] ?? (($item['mobile_anchor_type'] === $aKey) ? $item['mobile_anchor_id'] : 0));
                                                    $opts = $anchorOptionsByDevice['mobile'][$aKey] ?? [];
                                                ?>
                                                    <div class="place-rule-row">
                                                        <label class="form-check m-0 d-flex align-items-center gap-2">
                                                            <input type="checkbox" class="form-check-input m-0" name="mobile_place_types[]" value="<?php echo $aKey; ?>" <?php echo $rChecked ? 'checked' : ''; ?> onchange="syncPrimaryAnchorFromRule('mobile', '<?php echo $aKey; ?>')">
                                                            <span class="small fw-semibold"><?php echo htmlspecialchars($aLabel); ?></span>
                                                        </label>
                                                        <select name="mobile_place_pos[<?php echo $aKey; ?>]" class="form-select form-select-sm" onchange="syncPrimaryAnchorFromRule('mobile', '<?php echo $aKey; ?>')">
                                                            <option value="before" <?php echo $rPos === 'before' ? 'selected' : ''; ?>>Before</option>
                                                            <option value="after" <?php echo $rPos === 'after' ? 'selected' : ''; ?>>After</option>
                                                        </select>
                                                        <select name="mobile_place_section[<?php echo $aKey; ?>]" class="form-select form-select-sm" onchange="syncPrimaryAnchorFromRule('mobile', '<?php echo $aKey; ?>')">
                                                            <option value="">-- Any / Pick Section --</option>
                                                            <?php foreach ($opts as $opt): ?>
                                                                <option value="<?php echo (int)$opt['id']; ?>" data-order="<?php echo (int)$opt['sort_order']; ?>" <?php echo $rSecId === (int)$opt['id'] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($opt['label']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="row g-2 align-items-end pt-2 border-top">
                                                <div class="col-12 col-sm-6 col-md-3">
                                                    <label class="form-label small fw-semibold">Primary Type</label>
                                                    <select class="form-select form-select-sm anchor-type-select" data-device="mobile" onchange="pmOnAnchorTypeChange('mobile', this.value)">
                                                        <option value="">-- None --</option>
                                                        <?php foreach ($anchorSectionTypes as $aKey => $aLabel): ?>
                                                            <option value="<?php echo $aKey; ?>" <?php echo $item['mobile_anchor_type'] === $aKey ? 'selected' : ''; ?>><?php echo htmlspecialchars($aLabel); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-sm-6 col-md-4">
                                                    <label class="form-label small fw-semibold">Primary Section</label>
                                                    <select name="mobile_anchor_id" id="mobileAnchorSection" class="form-select form-select-sm" onchange="pmApplyAnchorOrder('mobile')">
                                                        <option value="">-- Select type first --</option>
                                                    </select>
                                                    <input type="hidden" name="mobile_anchor_type" id="mobileAnchorType" value="<?php echo htmlspecialchars($item['mobile_anchor_type'] ?? ''); ?>">
                                                </div>
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small fw-semibold">Position</label>
                                                    <select name="mobile_anchor_position" id="mobileAnchorPosition" class="form-select form-select-sm" onchange="pmApplyAnchorOrder('mobile')">
                                                        <option value="before" <?php echo $item['mobile_anchor_position'] === 'before' ? 'selected' : ''; ?>>Before</option>
                                                        <option value="after" <?php echo $item['mobile_anchor_position'] === 'after' ? 'selected' : ''; ?>>After</option>
                                                    </select>
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="form-label small fw-bold">Sort Order</label>
                                                    <input type="number" step="0.01" name="mobile_sort_order" id="mobileSortOrder" class="form-control form-control-sm" value="<?php echo htmlspecialchars((string)$item['mobile_sort_order']); ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Mobile Design Patterns -->
                                        <div class="mb-3">
                                            <label class="form-label fw-bold d-block">Mobile Home Design Pattern (3 Types)</label>
                                            <div class="row g-2">
                                                <?php
                                                $mobDesigns = [
                                                    'design-1' => ['name' => '2-Column Grid', 'icon' => 'fa-columns', 'desc' => 'Dual column touch cards'],
                                                    'design-2' => ['name' => 'Single Card Swiper', 'icon' => 'fa-arrows-alt-h', 'desc' => 'Snap-scroll carousel'],
                                                    'design-3' => ['name' => 'List Stack', 'icon' => 'fa-list-ul', 'desc' => 'Vertical stacked rows'],
                                                ];
                                                foreach ($mobDesigns as $dKey => $dInfo):
                                                    $isSelected = ($item['mobile_home_design'] === $dKey);
                                                ?>
                                                    <div class="col-12 col-md-4 d-flex">
                                                        <label class="design-choice-card accent-info <?php echo $isSelected ? 'selected' : ''; ?>" onclick="selectDesign(this, 'mobile_home_design')">
                                                            <input type="radio" name="mobile_home_design" value="<?php echo $dKey; ?>" <?php echo $isSelected ? 'checked' : ''; ?>>
                                                            <span class="badge-icon"><i class="fas <?php echo $dInfo['icon']; ?>"></i></span>
                                                            <span class="fw-bold small d-block"><?php echo $dInfo['name']; ?></span>
                                                            <span class="text-muted" style="font-size:11px;"><?php echo $dInfo['desc']; ?></span>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <!-- Mobile Carousel Format Design -->
                                        <div class="mb-3">
                                            <label class="form-label fw-bold d-block">Mobile Format Design (1:1 / 5:2 / 2.5 Slider)</label>
                                            <div class="row g-2">
                                                <?php
                                                $formats = [
                                                    '1.1' => ['name' => '1:1 Square Card', 'icon' => 'fa-square', 'desc' => 'Square card aspect ratio'],
                                                    '5.2' => ['name' => '5:2 Panoramic', 'icon' => 'fa-clone', 'desc' => 'Wide panoramic card'],
                                                    '2.5' => ['name' => '2.5 Slider', 'icon' => 'fa-layer-group', 'desc' => '2 full + half peek card'],
                                                ];
                                                foreach ($formats as $fKey => $fInfo):
                                                    $isFmtSelected = (($item['mobile_carousel_format'] ?? '2.5') === $fKey);
                                                ?>
                                                    <div class="col-12 col-md-4 d-flex">
                                                        <label class="design-choice-card accent-info <?php echo $isFmtSelected ? 'selected' : ''; ?>" onclick="selectDesign(this, 'mobile_carousel_format')">
                                                            <input type="radio" name="mobile_carousel_format" value="<?php echo $fKey; ?>" <?php echo $isFmtSelected ? 'checked' : ''; ?>>
                                                            <span class="badge-icon"><i class="fas <?php echo $fInfo['icon']; ?>"></i></span>
                                                            <span class="fw-bold small d-block"><?php echo $fInfo['name']; ?></span>
                                                            <span class="text-muted" style="font-size:11px;"><?php echo $fInfo['desc']; ?></span>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <!-- Mobile BG & Other Pages -->
                                        <div class="row g-3 mb-3">
                                            <div class="col-12 col-md-4">
                                                <label class="form-label fw-bold">Background Color</label>
                                                <div class="input-group">
                                                    <input type="color" class="form-control form-control-color" id="mob_bg_picker" value="<?php echo htmlspecialchars($item['mobile_bg_color'] ?: '#ffffff'); ?>" oninput="document.getElementById('mob_bg_hex').value = this.value; updateCarouselSummary();">
                                                    <input type="text" id="mob_bg_hex" name="mobile_bg_color" class="form-control" value="<?php echo htmlspecialchars($item['mobile_bg_color'] ?: '#ffffff'); ?>" placeholder="#ffffff" oninput="if(/^#[0-9a-f]{6}$/i.test(this.value)){document.getElementById('mob_bg_picker').value=this.value;} updateCarouselSummary();">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-5">
                                                <label class="form-label fw-bold">Background Image</label>
                                                <input type="file" name="mobile_bg_image" class="form-control" accept="image/*" onchange="previewCarouselImg(this, 'mobBgPreview')">
                                                <img id="mobBgPreview" src="<?php echo !empty($item['mobile_bg_image']) ? htmlspecialchars($item['mobile_bg_image']) : ''; ?>" class="preview-thumb" style="<?php echo !empty($item['mobile_bg_image']) ? '' : 'display:none;'; ?>" alt="Mobile BG">
                                            </div>
                                            <div class="col-12 col-md-3">
                                                <label class="form-label fw-bold">Other Pages?</label>
                                                <select name="mobile_show_other_pages" class="form-select">
                                                    <option value="no" <?php echo $item['mobile_show_other_pages'] === 'no' ? 'selected' : ''; ?>>No</option>
                                                    <option value="yes" <?php echo $item['mobile_show_other_pages'] === 'yes' ? 'selected' : ''; ?>>Yes</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Integrated Mobile Review / Offer Badge -->
                                        <div class="sub-box">
                                            <div class="fw-bold small text-uppercase text-muted mb-2"><i class="fas fa-star text-info me-1"></i> Mobile Review / Offer Badge</div>
                                            <div class="row g-3 align-items-center" id="mobileProductReviewFields" style="<?php echo $item['carousel_type'] === 'category' ? 'display:none;' : ''; ?>">
                                                <div class="col-12 col-md-4">
                                                    <div class="form-check form-switch mb-0">
                                                        <input class="form-check-input" type="checkbox" role="switch" name="mobile_show_in_review" id="mobShowInReview" value="1" <?php echo !empty($item['mobile_show_in_review']) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="mobShowInReview">Show in Review</label>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-8">
                                                    <select name="mobile_review_design_type" class="form-select form-select-sm">
                                                        <option value="">-- Mobile Review Design (None) --</option>
                                                        <option value="stars" <?php echo ($item['mobile_review_design_type'] ?? '') === 'stars' ? 'selected' : ''; ?>>Star Rating Strip</option>
                                                        <option value="testimonial" <?php echo ($item['mobile_review_design_type'] ?? '') === 'testimonial' ? 'selected' : ''; ?>>Testimonial Card</option>
                                                        <option value="badge" <?php echo ($item['mobile_review_design_type'] ?? '') === 'badge' ? 'selected' : ''; ?>>Rating Badge</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row g-3 align-items-center" id="mobileCategoryOfferFields" style="<?php echo $item['carousel_type'] === 'product' ? 'display:none;' : ''; ?>">
                                                <div class="col-12 col-md-4">
                                                    <div class="form-check form-switch mb-0">
                                                        <input class="form-check-input" type="checkbox" role="switch" name="mobile_show_in_offer" id="mobShowInOffer" value="1" <?php echo !empty($item['mobile_show_in_offer']) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="mobShowInOffer">Show in Offer</label>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-8">
                                                    <select name="mobile_offer_design_type" class="form-select form-select-sm">
                                                        <option value="">-- Mobile Offer Design (None) --</option>
                                                        <option value="percentage_tag" <?php echo ($item['mobile_offer_design_type'] ?? '') === 'percentage_tag' ? 'selected' : ''; ?>>Percentage Off Tag</option>
                                                        <option value="flat_badge" <?php echo ($item['mobile_offer_design_type'] ?? '') === 'flat_badge' ? 'selected' : ''; ?>>Flat Discount Badge</option>
                                                        <option value="ribbon" <?php echo ($item['mobile_offer_design_type'] ?? '') === 'ribbon' ? 'selected' : ''; ?>>Corner Ribbon</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 5. SEO Metadata -->
                                <div class="builder-card" id="sec-seo">
                                    <div class="builder-card-header">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="builder-step-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-search"></i></span>
                                            <div>
                                                <h5 class="mb-0 fw-bold">5. SEO Meta Information</h5>
                                                <small class="text-muted">Meta title, keywords, description &amp; search preview</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="builder-card-body">
                                        <div class="row g-3 mb-3">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label fw-bold">Meta Title</label>
                                                <input type="text" name="meta_title" id="metaTitleInput" class="form-control" placeholder="Meta Title for search engines" value="<?php echo htmlspecialchars($item['meta_title'] ?? ''); ?>" oninput="updateSerpPreview()">
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label fw-bold">Meta Keywords</label>
                                                <input type="text" name="meta_keywords" class="form-control" placeholder="keyword1, keyword2, keyword3" value="<?php echo htmlspecialchars($item['meta_keywords'] ?? ''); ?>">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-bold">Meta Description</label>
                                                <textarea name="meta_description" id="metaDescInput" class="form-control" rows="2" placeholder="Brief SEO description" oninput="updateSerpPreview()"><?php echo htmlspecialchars($item['meta_description'] ?? ''); ?></textarea>
                                            </div>
                                        </div>
                                        <div class="serp-box">
                                            <div class="serp-url">printmont.com/products/<span id="serpSlug"><?php echo htmlspecialchars($item['slug'] ?: 'carousel-slug'); ?></span></div>
                                            <div class="serp-title" id="serpTitle"><?php echo htmlspecialchars($item['meta_title'] ?: ($item['title'] ?: 'Carousel Title | Printmont')); ?></div>
                                            <div class="serp-desc" id="serpDesc"><?php echo htmlspecialchars($item['meta_description'] ?: 'Add a meta description to preview how this carousel appears in Google search results.'); ?></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bottom Action Bar -->
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 mobile-full-actions">
                                    <a href="carousels.php" class="btn btn-outline-secondary px-4">Cancel</a>
                                    <button type="submit" class="btn btn-primary px-5 fw-bold">
                                        <i class="fas fa-save me-1"></i> <?php echo $is_edit ? 'Update Carousel' : 'Create Carousel'; ?>
                                    </button>
                                </div>
                            </div>

                            <!-- Sticky Right Summary Sidebar -->
                            <div class="col-12 col-xl-4">
                                <div class="sidebar-sticky d-flex flex-column gap-3">
                                    <div class="builder-card mb-0">
                                        <div class="builder-card-header py-3">
                                            <h6 class="mb-0 fw-bold"><i class="fas fa-sliders-h text-primary me-2"></i>Live Carousel Summary</h6>
                                        </div>
                                        <div class="builder-card-body py-3">
                                            <div class="summary-row">
                                                <span class="text-muted">Type</span>
                                                <span class="fw-bold" id="sumType"><?php echo $item['carousel_type'] === 'category' ? 'Category' : 'Products'; ?></span>
                                            </div>
                                            <div class="summary-row">
                                                <span class="text-muted">Primary Page</span>
                                                <span class="badge bg-primary bg-opacity-10 text-primary" id="sumTarget"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $item['target_page'] ?: 'home'))); ?></span>
                                            </div>
                                            <div class="summary-row">
                                                <span class="text-muted">Other Pages</span>
                                                <span class="fw-semibold" id="sumPagesCount">0 selected</span>
                                            </div>
                                            <div class="summary-row">
                                                <span class="text-muted">Desktop Home</span>
                                                <span id="sumDeskShow" class="badge bg-success bg-opacity-10 text-success">Yes</span>
                                            </div>
                                            <div class="summary-row">
                                                <span class="text-muted">Desktop BG</span>
                                                <span><span class="color-dot me-1" id="sumDeskDot" style="background:<?php echo htmlspecialchars($item['desktop_bg_color'] ?: '#ffffff'); ?>"></span><code class="small" id="sumDeskHex"><?php echo htmlspecialchars($item['desktop_bg_color'] ?: '#ffffff'); ?></code></span>
                                            </div>
                                            <div class="summary-row">
                                                <span class="text-muted">Mobile Home</span>
                                                <span id="sumMobShow" class="badge bg-info bg-opacity-10 text-info">Yes</span>
                                            </div>
                                            <div class="summary-row">
                                                <span class="text-muted">Mobile BG</span>
                                                <span><span class="color-dot me-1" id="sumMobDot" style="background:<?php echo htmlspecialchars($item['mobile_bg_color'] ?: '#ffffff'); ?>"></span><code class="small" id="sumMobHex"><?php echo htmlspecialchars($item['mobile_bg_color'] ?: '#ffffff'); ?></code></span>
                                            </div>
                                            <div class="summary-row">
                                                <span class="text-muted">Master Status</span>
                                                <span id="sumStatus" class="badge bg-success">Active</span>
                                            </div>

                                            <div class="d-grid gap-2 mt-3">
                                                <button type="submit" class="btn btn-primary fw-bold">
                                                    <i class="fas fa-save me-1"></i> <?php echo $is_edit ? 'Update Carousel' : 'Create Carousel'; ?>
                                                </button>
                                                <a href="carousels.php" class="btn btn-outline-secondary btn-sm">Back to All Carousels</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </main>
            <?php include_once "includes/footer.php"; ?>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        function selectDesign(labelEl, radioName) {
            document.querySelectorAll(`input[name="${radioName}"]`).forEach(input => {
                const parent = input.closest('.design-choice-card');
                if (parent) parent.classList.remove('selected');
            });
            const radio = labelEl.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                labelEl.classList.add('selected');
            }
        }

        function previewCarouselImg(input, targetId) {
            const img = document.getElementById(targetId);
            if (!img) return;
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    img.src = e.target.result;
                    img.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function toggleCarouselTypeFields(type) {
            const isCat = type === 'category';
            document.getElementById('productReviewFields').style.display = isCat ? 'none' : '';
            document.getElementById('categoryOfferFields').style.display = isCat ? '' : 'none';
            const mobRev = document.getElementById('mobileProductReviewFields');
            const mobOff = document.getElementById('mobileCategoryOfferFields');
            if (mobRev) mobRev.style.display = isCat ? 'none' : '';
            if (mobOff) mobOff.style.display = isCat ? '' : 'none';
            const prodPick = document.getElementById('directProductPickerBox');
            const catPick = document.getElementById('directCategoryPickerBox');
            if (prodPick) prodPick.style.display = isCat ? 'none' : '';
            if (catPick) catPick.style.display = isCat ? '' : 'none';
            const badge = document.getElementById('heroTypeBadge');
            if (badge) badge.textContent = isCat ? 'Category Carousel' : 'Products Carousel';
            updateCarouselSummary();
        }

        function filterPicker(query, listId) {
            const q = (query || '').trim().toLowerCase();
            const box = document.getElementById(listId);
            if (!box) return;
            box.querySelectorAll('.picker-entry').forEach(el => {
                const text = el.dataset.search || '';
                el.style.display = (!q || text.includes(q)) ? '' : 'none';
            });
        }

        function updatePickerCount(chkClass, badgeId) {
            const cnt = document.querySelectorAll(`.${chkClass}:checked`).length;
            const badge = document.getElementById(badgeId);
            if (badge) badge.textContent = `${cnt} selected`;
        }

        function clearPicker(chkClass, badgeId) {
            document.querySelectorAll(`.${chkClass}`).forEach(chk => { chk.checked = false; });
            updatePickerCount(chkClass, badgeId);
        }

        function syncPrimaryAnchorFromRule(device, typeKey) {
            const chk = document.querySelector(`input[name="${device}_place_types[]"][value="${typeKey}"]`);
            const posSel = document.querySelector(`select[name="${device}_place_pos[${typeKey}]"]`);
            const secSel = document.querySelector(`select[name="${device}_place_section[${typeKey}]"]`);
            if (!chk || !chk.checked || !secSel || !secSel.value) return;
            const typeSel = document.querySelector(`.anchor-type-select[data-device="${device}"]`);
            if (typeSel) typeSel.value = typeKey;
            pmOnAnchorTypeChange(device, typeKey);
            const primarySec = document.getElementById(`${device}AnchorSection`);
            if (primarySec) primarySec.value = secSel.value;
            const primaryPos = document.getElementById(`${device}AnchorPosition`);
            if (primaryPos && posSel) primaryPos.value = posSel.value;
            pmApplyAnchorOrder(device);
        }

        function updateSerpPreview() {
            const title = (document.getElementById('metaTitleInput')?.value || document.getElementById('carouselTitleInput')?.value || 'Carousel Title | Printmont').trim();
            const desc = (document.getElementById('metaDescInput')?.value || 'Add a meta description to preview how this carousel appears in Google search results.').trim();
            const slug = (document.getElementById('carouselSlugInput')?.value || 'carousel-slug').trim();
            const tEl = document.getElementById('serpTitle');
            const dEl = document.getElementById('serpDesc');
            const sEl = document.getElementById('serpSlug');
            if (tEl) tEl.textContent = title;
            if (dEl) dEl.textContent = desc;
            if (sEl) sEl.textContent = slug;
        }

        function updateCarouselSummary() {
            const typeSel = document.getElementById('carouselTypeSelect');
            const targetSel = document.getElementById('targetPageSelect');
            const statusSel = document.getElementById('masterStatusSelect');
            const deskShow = document.getElementById('deskHomeShowSel');
            const mobShow = document.getElementById('mobHomeShowSel');
            const deskHex = document.getElementById('desk_bg_hex')?.value || '#ffffff';
            const mobHex = document.getElementById('mob_bg_hex')?.value || '#ffffff';

            if (typeSel) document.getElementById('sumType').textContent = typeSel.value === 'category' ? 'Category' : 'Products';
            if (targetSel) {
                const txt = targetSel.options[targetSel.selectedIndex]?.text || 'Home';
                document.getElementById('sumTarget').textContent = txt.split('(')[0].trim();
            }
            const checkedPages = document.querySelectorAll('.page-vis-chk:checked').length;
            document.getElementById('sumPagesCount').textContent = `${checkedPages} selected`;

            if (deskShow) {
                const el = document.getElementById('sumDeskShow');
                el.textContent = deskShow.value === 'yes' ? 'Yes' : 'No';
                el.className = deskShow.value === 'yes' ? 'badge bg-success bg-opacity-10 text-success' : 'badge bg-secondary bg-opacity-10 text-secondary';
            }
            if (mobShow) {
                const el = document.getElementById('sumMobShow');
                el.textContent = mobShow.value === 'yes' ? 'Yes' : 'No';
                el.className = mobShow.value === 'yes' ? 'badge bg-info bg-opacity-10 text-info' : 'badge bg-secondary bg-opacity-10 text-secondary';
            }
            document.getElementById('sumDeskDot').style.background = deskHex;
            document.getElementById('sumDeskHex').textContent = deskHex;
            document.getElementById('sumMobDot').style.background = mobHex;
            document.getElementById('sumMobHex').textContent = mobHex;

            if (statusSel) {
                const el = document.getElementById('sumStatus');
                el.textContent = statusSel.value === 'active' ? 'Active' : 'Inactive';
                el.className = statusSel.value === 'active' ? 'badge bg-success' : 'badge bg-danger';
            }
        }

        const PM_ANCHOR_OPTIONS = <?php echo json_encode($anchorOptionsByDevice, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const PM_CURRENT_ANCHOR = {
            desktop: { type: <?php echo json_encode($item['desktop_anchor_type']); ?>, id: <?php echo json_encode($item['desktop_anchor_id']); ?> },
            mobile:  { type: <?php echo json_encode($item['mobile_anchor_type']); ?>, id: <?php echo json_encode($item['mobile_anchor_id']); ?> }
        };

        function pmOnAnchorTypeChange(device, anchorType) {
            document.getElementById(`${device}AnchorType`).value = anchorType;
            const sectionSelect = document.getElementById(`${device}AnchorSection`);
            const options = (PM_ANCHOR_OPTIONS[device] && PM_ANCHOR_OPTIONS[device][anchorType]) || [];
            sectionSelect.innerHTML = '<option value="">-- Select --</option>' +
                options.map(o => `<option value="${o.id}">${o.label.replace(/</g, '&lt;')}</option>`).join('');
            pmApplyAnchorOrder(device);
        }

        function pmApplyAnchorOrder(device) {
            const anchorType = document.getElementById(`${device}AnchorType`).value;
            const anchorId = document.getElementById(`${device}AnchorSection`).value;
            if (!anchorType || !anchorId) return;
            const position = document.getElementById(`${device}AnchorPosition`).value;
            const options = (PM_ANCHOR_OPTIONS[device] && PM_ANCHOR_OPTIONS[device][anchorType]) || [];
            const idx = options.findIndex(o => String(o.id) === String(anchorId));
            if (idx === -1) return;
            const anchorOrder = parseFloat(options[idx].sort_order) || 0;
            let suggested;
            if (position === 'before') {
                const prevOrder = idx > 0 ? parseFloat(options[idx - 1].sort_order) || 0 : null;
                suggested = prevOrder !== null ? (prevOrder + anchorOrder) / 2 : anchorOrder - 1;
            } else {
                const nextOrder = idx < options.length - 1 ? parseFloat(options[idx + 1].sort_order) || 0 : null;
                suggested = nextOrder !== null ? (anchorOrder + nextOrder) / 2 : anchorOrder + 1;
            }
            document.getElementById(`${device}SortOrder`).value = suggested.toFixed(2);
        }

        // Smooth active step pill highlighting
        document.querySelectorAll('.step-jump-inner .step-pill').forEach(pill => {
            pill.addEventListener('click', function () {
                document.querySelectorAll('.step-jump-inner .step-pill').forEach(p => p.classList.remove('active'));
                this.classList.add('active');
            });
        });

        document.addEventListener('DOMContentLoaded', () => {
            // Auto-slug from title when slug is empty/not manually edited
            const titleInput = document.getElementById('carouselTitleInput');
            const slugInput = document.getElementById('carouselSlugInput');
            if (titleInput && slugInput) {
                slugInput.dataset.manual = slugInput.value.trim() ? '1' : '';
                titleInput.addEventListener('input', () => {
                    if (!slugInput.dataset.manual) {
                        slugInput.value = titleInput.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                    }
                    updateSerpPreview();
                });
                slugInput.addEventListener('input', () => {
                    slugInput.dataset.manual = slugInput.value.trim() ? '1' : '';
                    updateSerpPreview();
                });
            }

            // Live summary bindings
            ['targetPageSelect', 'masterStatusSelect', 'deskHomeShowSel', 'mobHomeShowSel'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.addEventListener('change', updateCarouselSummary);
            });
            document.querySelectorAll('.page-vis-chk').forEach(chk => {
                chk.addEventListener('change', updateCarouselSummary);
            });

            // Restore anchor dropdowns on edit
            ['desktop', 'mobile'].forEach(device => {
                const current = PM_CURRENT_ANCHOR[device];
                if (!current.type) return;
                const typeSelect = document.querySelector(`.anchor-type-select[data-device="${device}"]`);
                if (typeSelect) typeSelect.value = current.type;
                const sectionSelect = document.getElementById(`${device}AnchorSection`);
                const options = (PM_ANCHOR_OPTIONS[device] && PM_ANCHOR_OPTIONS[device][current.type]) || [];
                sectionSelect.innerHTML = '<option value="">-- Select --</option>' +
                    options.map(o => `<option value="${o.id}" ${String(o.id) === String(current.id) ? 'selected' : ''}>${o.label.replace(/</g, '&lt;')}</option>`).join('');
            });

            updateCarouselSummary();
            updateSerpPreview();
        });
    </script>
</body>
</html>
