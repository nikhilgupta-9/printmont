<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once(__DIR__ . '/config/database.php');
require_once(__DIR__ . '/controllers/CategoryController.php');

$controller = new CategoryController();
$database = new Database();
$conn = $database->getConnection();

// AJAX: cascading dropdown data
if (isset($_GET['get_subs']) && isset($_GET['parent_id'])) {
    header('Content-Type: application/json');
    echo json_encode($controller->getSubCategories((int)$_GET['parent_id']));
    exit;
}
if (isset($_GET['get_subsubs']) && isset($_GET['parent_id'])) {
    header('Content-Type: application/json');
    echo json_encode($controller->getSubSubCategories((int)$_GET['parent_id']));
    exit;
}

// Handle AJAX Status Toggle
if (isset($_POST['action']) && $_POST['action'] === 'toggle_menu_page_status') {
    header('Content-Type: application/json');
    $catId = (int)($_POST['id'] ?? 0);
    $newStatus = (isset($_POST['status']) && $_POST['status'] === 'show') ? 'show' : 'hide';

    if ($catId > 0) {
        $stmt = $conn->prepare("UPDATE categories SET desktop_menu_status = ?, mobile_topbar_status = ? WHERE id = ?");
        $stmt->bind_param("ssi", $newStatus, $newStatus, $catId);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'status' => $newStatus]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
    }
    exit;
}

// Helper: resolve admin preview image URL safely (handles frontend /card/... paths too)
function resolveAdminCatImg(?string $path): string {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) return $path;
    if (str_starts_with($path, 'uploads/') || str_starts_with($path, 'img/')) return $path;
    if (str_starts_with($path, '/')) {
        $rel = ltrim($path, '/');
        if (file_exists(__DIR__ . '/' . $rel)) return $rel;
        if (file_exists(__DIR__ . '/../frontend/public/' . $rel)) return '../frontend/public/' . $rel;
        return $path;
    }
    if (file_exists(__DIR__ . '/' . $path)) return $path;
    if (file_exists(__DIR__ . '/../frontend/public/' . $path)) return '../frontend/public/' . $path;
    return $path;
}

// Helper: load category context (ancestors, children, prev/next siblings)
function buildCategoryContext(CategoryController $controller, mysqli $conn, int $selectedId): ?array {
    if ($selectedId <= 0) return null;
    $selected = $controller->getCategoryById($selectedId);
    if (!$selected) return null;

    $mainId = 0; $subId = 0; $subSubId = 0;
    $ancestors = [];
    if ((int)$selected['level'] === 3) {
        $subSubId = (int)$selected['id'];
        $subCat   = $controller->getCategoryById((int)$selected['parent_id']);
        $subId    = $subCat ? (int)$subCat['id'] : 0;
        $mainCat  = $subCat ? $controller->getCategoryById((int)$subCat['parent_id']) : null;
        $mainId   = $mainCat ? (int)$mainCat['id'] : 0;
        if ($mainCat) $ancestors[] = ['id' => (int)$mainCat['id'], 'name' => $mainCat['name']];
        if ($subCat)  $ancestors[] = ['id' => (int)$subCat['id'], 'name' => $subCat['name']];
    } elseif ((int)$selected['level'] === 2) {
        $subId   = (int)$selected['id'];
        $mainCat = $controller->getCategoryById((int)$selected['parent_id']);
        $mainId  = $mainCat ? (int)$mainCat['id'] : 0;
        if ($mainCat) $ancestors[] = ['id' => (int)$mainCat['id'], 'name' => $mainCat['name']];
    } else {
        $mainId = (int)$selected['id'];
    }

    $subCategories    = $mainId ? $controller->getSubCategories($mainId) : [];
    $subSubCategories = $subId  ? $controller->getSubSubCategories($subId) : [];

    $prevCat = null;
    $nextCat = null;
    $parentFilter = (int)$selected['parent_id'];
    $levelFilter  = (int)$selected['level'];
    $sibStmt = $conn->prepare("SELECT id, name, level, parent_id FROM categories WHERE parent_id = ? AND level = ? ORDER BY CASE WHEN desktop_menu_order > 0 THEN desktop_menu_order ELSE display_order END ASC, name ASC");
    if ($sibStmt) {
        $sibStmt->bind_param("ii", $parentFilter, $levelFilter);
        $sibStmt->execute();
        $sibRes = $sibStmt->get_result();
        $sibList = [];
        $currIdx = -1;
        while ($r = $sibRes->fetch_assoc()) {
            $sibList[] = $r;
        }
        $sibStmt->close();
        foreach ($sibList as $idx => $sItem) {
            if ((int)$sItem['id'] === $selectedId) {
                $currIdx = $idx;
                break;
            }
        }
        if ($currIdx > 0) $prevCat = ['id' => (int)$sibList[$currIdx - 1]['id'], 'name' => $sibList[$currIdx - 1]['name']];
        if ($currIdx >= 0 && $currIdx < count($sibList) - 1) $nextCat = ['id' => (int)$sibList[$currIdx + 1]['id'], 'name' => $sibList[$currIdx + 1]['name']];
    }

    $defaultCategoryUrl = '/' . ltrim($selected['slug'], '/');
    $currentUrlValue = !empty($selected['custom_url']) ? $selected['custom_url'] : $defaultCategoryUrl;
    $heroImg = resolveAdminCatImg($selected['desktop_menu_image'] ?: ($selected['desktop_image'] ?: ($selected['image'] ?? '')));

    return [
        'selected' => $selected,
        'mainId' => $mainId,
        'subId' => $subId,
        'subSubId' => $subSubId,
        'ancestors' => $ancestors,
        'subCategories' => $subCategories,
        'subSubCategories' => $subSubCategories,
        'prevCat' => $prevCat,
        'nextCat' => $nextCat,
        'defaultCategoryUrl' => $defaultCategoryUrl,
        'currentUrlValue' => $currentUrlValue,
        'heroImg' => $heroImg,
    ];
}

// Helper: paginated inside menu table query
function fetchInsideMenuPage(mysqli $conn, int $page, int $perPage = 15): array {
    $perPage = max(5, min(50, $perPage));
    $totalRes = $conn->query("SELECT COUNT(*) FROM categories WHERE level IN (2, 3)");
    $total = $totalRes ? (int)$totalRes->fetch_row()[0] : 0;
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($totalPages, $page));
    $offset = ($page - 1) * $perPage;

    $stmt = $conn->prepare("SELECT c.id, c.name, c.slug, c.level, c.custom_url, c.image,
            c.desktop_menu_title, c.desktop_menu_design, c.desktop_menu_order, c.desktop_menu_status,
            c.desktop_menu_image, c.desktop_menu_image_2, c.desktop_menu_image_3,
            p.name AS parent_name
        FROM categories c
        LEFT JOIN categories p ON c.parent_id = p.id
        WHERE c.level IN (2, 3)
        ORDER BY c.level ASC, CASE WHEN c.desktop_menu_order > 0 THEN c.desktop_menu_order ELSE c.display_order END ASC, c.name ASC
        LIMIT ? OFFSET ?");
    $items = [];
    if ($stmt) {
        $stmt->bind_param("ii", $perPage, $offset);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();
    }

    return [
        'items' => $items,
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
    ];
}

// AJAX: Load single category for Previous / Next stepper without page reload
if (isset($_GET['ajax_category']) && isset($_GET['category_id'])) {
    header('Content-Type: application/json');
    $ctx = buildCategoryContext($controller, $conn, (int)$_GET['category_id']);
    if (!$ctx) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Category not found']);
        exit;
    }
    $sel = $ctx['selected'];
    echo json_encode([
        'success' => true,
        'category' => [
            'id' => (int)$sel['id'],
            'name' => $sel['name'],
            'slug' => $sel['slug'],
            'level' => (int)$sel['level'],
            'desktop_menu_title' => $sel['desktop_menu_title'] ?? '',
            'desktop_menu_design' => $sel['desktop_menu_design'] ?? 'design1',
            'desktop_menu_order' => (int)($sel['desktop_menu_order'] ?? 0),
            'desktop_menu_status' => $sel['desktop_menu_status'] ?? 'show',
            'desktop_menu_image' => $sel['desktop_menu_image'] ?? '',
            'desktop_menu_image_2' => $sel['desktop_menu_image_2'] ?? '',
            'desktop_menu_title_1' => $sel['desktop_menu_title_1'] ?? '',
            'desktop_menu_url_1' => $sel['desktop_menu_url_1'] ?? '',
            'desktop_menu_order_1' => (int)($sel['desktop_menu_order_1'] ?? 1),
            'desktop_menu_title_2' => $sel['desktop_menu_title_2'] ?? '',
            'desktop_menu_url_2' => $sel['desktop_menu_url_2'] ?? '',
            'desktop_menu_order_2' => (int)($sel['desktop_menu_order_2'] ?? 2),
            'custom_url' => $sel['custom_url'] ?? '',
            'hero_img' => $ctx['heroImg'],
            'default_url' => $ctx['defaultCategoryUrl'],
            'current_url' => $ctx['currentUrlValue'],
        ],
        'mainId' => $ctx['mainId'],
        'subId' => $ctx['subId'],
        'subSubId' => $ctx['subSubId'],
        'ancestors' => $ctx['ancestors'],
        'subCategories' => array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name']], $ctx['subCategories']),
        'subSubCategories' => array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name']], $ctx['subSubCategories']),
        'prevCat' => $ctx['prevCat'],
        'nextCat' => $ctx['nextCat'],
    ]);
    exit;
}

// AJAX: Paginated table list
if (isset($_GET['ajax_list'])) {
    header('Content-Type: application/json');
    $reqPage = (int)($_GET['page'] ?? 1);
    $reqPerPage = (int)($_GET['per_page'] ?? 15);
    $pageData = fetchInsideMenuPage($conn, $reqPage, $reqPerPage);
    echo json_encode(array_merge(['success' => true], $pageData));
    exit;
}

$mainCategories = $controller->getMainCategories();
$error   = '';
$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

$selectedId = (int)($_POST['category_id'] ?? $_GET['category_id'] ?? 0);
$selected   = $selectedId ? $controller->getCategoryById($selectedId) : null;

// Resolve ancestor chain for cascading dropdown prefill & breadcrumbs
$mainId = 0; $subId = 0; $subSubId = 0;
$ancestors = [];
if ($selected) {
    if ((int)$selected['level'] === 3) {
        $subSubId = (int)$selected['id'];
        $subCat   = $controller->getCategoryById((int)$selected['parent_id']);
        $subId    = $subCat ? (int)$subCat['id'] : 0;
        $mainCat  = $subCat ? $controller->getCategoryById((int)$subCat['parent_id']) : null;
        $mainId   = $mainCat ? (int)$mainCat['id'] : 0;
        if ($mainCat) $ancestors[] = $mainCat;
        if ($subCat)  $ancestors[] = $subCat;
    } elseif ((int)$selected['level'] === 2) {
        $subId   = (int)$selected['id'];
        $mainCat = $controller->getCategoryById((int)$selected['parent_id']);
        $mainId  = $mainCat ? (int)$mainCat['id'] : 0;
        if ($mainCat) $ancestors[] = $mainCat;
    } else {
        $mainId = (int)$selected['id'];
    }
}
$subCategories    = $mainId ? $controller->getSubCategories($mainId) : [];
$subSubCategories = $subId  ? $controller->getSubSubCategories($subId) : [];

// Next/Prev Stepper among siblings (e.g. within same level & parent)
$prevCat = null;
$nextCat = null;
if ($selected) {
    $parentFilter = (int)$selected['parent_id'];
    $levelFilter  = (int)$selected['level'];
    $sibRes = $conn->query("SELECT id, name, level, parent_id FROM categories WHERE parent_id = {$parentFilter} AND level = {$levelFilter} ORDER BY CASE WHEN desktop_menu_order > 0 THEN desktop_menu_order ELSE display_order END ASC, name ASC");
    if ($sibRes) {
        $sibList = [];
        $currIdx = -1;
        while ($r = $sibRes->fetch_assoc()) {
            $sibList[] = $r;
        }
        foreach ($sibList as $idx => $sItem) {
            if ((int)$sItem['id'] === $selectedId) {
                $currIdx = $idx;
                break;
            }
        }
        if ($currIdx > 0) $prevCat = $sibList[$currIdx - 1];
        if ($currIdx >= 0 && $currIdx < count($sibList) - 1) $nextCat = $sibList[$currIdx + 1];
    }
}

// KPI Metrics for top header stats
$totalCategoriesCount = $conn->query("SELECT COUNT(*) FROM categories")->fetch_row()[0] ?? 0;
$mainCatsCount        = $conn->query("SELECT COUNT(*) FROM categories WHERE level = 1")->fetch_row()[0] ?? 0;
$subCatsCount         = $conn->query("SELECT COUNT(*) FROM categories WHERE level = 2")->fetch_row()[0] ?? 0;
$subSubCatsCount      = $conn->query("SELECT COUNT(*) FROM categories WHERE level = 3")->fetch_row()[0] ?? 0;
$activeInsideCount    = $conn->query("SELECT COUNT(*) FROM categories WHERE desktop_menu_status = 'show'")->fetch_row()[0] ?? 0;

$designOptions = [
    'design1' => ['fa-th-large', 'Design 1 (Grid Cards)', 'Grid cards with thumbnail & title layout'],
    'design2' => ['fa-image', 'Design 2 (Banner Overlay)', 'Wide banner with overlay text & highlight'],
    'design3' => ['fa-list-ul', 'Design 3 (Clean List)', 'Clean vertical grouped list layout'],
    'design4' => ['fa-gem', 'Design 4 (Featured Badge)', 'Featured card with badge highlight & accents'],
];

function uploadInsideImg($fileKey, $subdir, $existing = '') {
    if (empty($_FILES[$fileKey]['name'])) return $existing;
    $file = $_FILES[$fileKey];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif','webp','svg']) || $file['size'] > 5*1024*1024) return $existing;
    $dir = __DIR__ . "/uploads/category/{$subdir}/";
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if ($existing && file_exists(__DIR__ . '/' . $existing) && strpos($existing, 'http') === false) @unlink(__DIR__ . '/' . $existing);
    $fn = uniqid() . '_' . time() . '.' . $ext;
    return move_uploaded_file($file['tmp_name'], $dir . $fn) ? "uploads/category/{$subdir}/{$fn}" : $existing;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    if (!$selectedId || !$selected) {
        $error = 'Please select a category first.';
    } else {
        $customUrl = trim($_POST['custom_url'] ?? '');
        $status = $_POST['desktop_menu_status'] ?? 'show';
        $order = (int)($_POST['desktop_menu_order'] ?? 0);
        $design = $_POST['desktop_menu_design'] ?? 'design1';

        $titleName = trim($_POST['name'] ?? '');

        // Inside Image 1
        $img1 = $selected['desktop_menu_image'] ?? '';
        if (!empty($_POST['remove_image_1'])) {
            if ($img1 && file_exists(__DIR__ . '/' . $img1) && strpos($img1, 'http') === false) @unlink(__DIR__ . '/' . $img1);
            $img1 = null;
        } else {
            $uploaded1 = uploadInsideImg('desktop_menu_image', 'menu', $img1);
            if ($uploaded1) $img1 = $uploaded1;
        }

        // Inside Image 2
        $img2 = $selected['desktop_menu_image_2'] ?? '';
        if (!empty($_POST['remove_image_2'])) {
            if ($img2 && file_exists(__DIR__ . '/' . $img2) && strpos($img2, 'http') === false) @unlink(__DIR__ . '/' . $img2);
            $img2 = null;
        } else {
            $uploaded2 = uploadInsideImg('desktop_menu_image_2', 'menu', $img2);
            if ($uploaded2) $img2 = $uploaded2;
        }

        // Inside Image 3
        $img3 = $selected['desktop_menu_image_3'] ?? '';
        if (!empty($_POST['remove_image_3'])) {
            if ($img3 && file_exists(__DIR__ . '/' . $img3) && strpos($img3, 'http') === false) @unlink(__DIR__ . '/' . $img3);
            $img3 = null;
        } else {
            $uploaded3 = uploadInsideImg('desktop_menu_image_3', 'menu', $img3);
            if ($uploaded3) $img3 = $uploaded3;
        }

        $title1 = trim($_POST['desktop_menu_title_1'] ?? '');
        $url1   = trim($_POST['desktop_menu_url_1'] ?? '');
        $order1 = (int)($_POST['desktop_menu_order_1'] ?? 1);

        $title2 = trim($_POST['desktop_menu_title_2'] ?? '');
        $url2   = trim($_POST['desktop_menu_url_2'] ?? '');
        $order2 = (int)($_POST['desktop_menu_order_2'] ?? 2);

        $title3 = trim($_POST['desktop_menu_title_3'] ?? '');
        $url3   = trim($_POST['desktop_menu_url_3'] ?? '');
        $order3 = (int)($_POST['desktop_menu_order_3'] ?? 3);

        $data = [
            'desktop_menu_title'   => $titleName ?: null,
            'desktop_menu_design'  => $design,
            'desktop_menu_image'   => $img1 ?: null,
            'desktop_menu_image_2' => $img2 ?: null,
            'desktop_menu_image_3' => $img3 ?: null,
            'desktop_menu_title_1' => $title1 ?: null,
            'desktop_menu_url_1'   => $url1 ?: null,
            'desktop_menu_order_1' => $order1,
            'desktop_menu_title_2' => $title2 ?: null,
            'desktop_menu_url_2'   => $url2 ?: null,
            'desktop_menu_order_2' => $order2,
            'desktop_menu_title_3' => $title3 ?: null,
            'desktop_menu_url_3'   => $url3 ?: null,
            'desktop_menu_order_3' => $order3,
            'desktop_menu_order'   => $order,
            'desktop_menu_status'  => $status,
            'custom_url'           => $customUrl ?: null,
            'mobile_topbar_status' => $status,
            'mobile_topbar_order'  => $order,
            'mobile_sidebar_order' => $order,
        ];

        if (empty($titleName)) {
            $error = 'Title Name is required.';
        } else {
            $controller->updateCategory($selectedId, $data);
            $_SESSION['success_message'] = 'Top menu inside page settings updated successfully for "' . htmlspecialchars($titleName) . '" (Category catalog unaffected).';
            header('Location: add-menu-page.php?category_id=' . $selectedId);
            exit;
        }
        $selected = $controller->getCategoryById($selectedId);
    }
}

// Current Design Mode (1 Image, 2 Images, 3 Images per Google Doc)
$rawDesign = $selected['desktop_menu_design'] ?? '1_image';
if ($rawDesign === '3_image' || !empty($selected['desktop_menu_image_3'])) {
    $currentDesignMode = '3_image';
} elseif ($rawDesign === '2_image' || !empty($selected['desktop_menu_image_2'])) {
    $currentDesignMode = '2_image';
} else {
    $currentDesignMode = '1_image';
}

// Default URL calculation
$defaultCategoryUrl = $selected ? ('/' . ltrim($selected['slug'], '/')) : '';
$currentUrlValue = ($selected && !empty($selected['custom_url'])) ? $selected['custom_url'] : $defaultCategoryUrl;

// Fetch paginated inside subcategories and sub-subcategories for table
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$paginationData = fetchInsideMenuPage($conn, $currentPage, $perPage);
$insideMenuList = $paginationData['items'];
$currentPage = $paginationData['page'];
$totalInsideMenus = $paginationData['total'];
$totalPages = $paginationData['total_pages'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <!-- Dynamic Brand Favicon -->
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Inside Page Mega Menu Manager &bull; PrintMont Executive CRM</title>
    
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="js/settings.js"></script>
    
    <style>
        :root {
            --pm-primary: var(--bs-primary, #3b7ddd);
            --pm-primary-dark: #2f64b1;
            --pm-primary-light: #d8e5f8;
            --pm-accent: var(--bs-info, #17a2b8);
            --pm-success: var(--bs-success, #1cbb8c);
            --pm-warning: var(--bs-warning, #fcb92c);
            --pm-danger: var(--bs-danger, #dc3545);
            --pm-dark: #343a40;
            --pm-border: #dee2e6;
            --pm-bg-subtle: #f8f9fa;
        }

        body {
            font-family: var(--bs-body-font-family);
            background-color: var(--bs-body-bg);
            color: var(--bs-body-color);
            opacity: 1 !important;
        }

        /* Top Module Header Navigation */
        .module-nav-pills {
            display: inline-flex;
            gap: 6px;
            background: #ffffff;
            padding: 5px;
            border-radius: 12px;
            border: 1px solid var(--pm-border);
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }

        .module-nav-link {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .module-nav-link:hover {
            color: var(--pm-primary);
            background: var(--pm-bg-subtle);
        }

        .module-nav-link.active {
            background: var(--pm-primary);
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(11, 83, 161, 0.25);
        }

        /* KPI Quick Metric Cards */
        .kpi-card {
            background: #ffffff;
            border: 1px solid var(--pm-border);
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
            transition: transform 0.2s ease;
        }
        .kpi-card:hover {
            transform: translateY(-2px);
        }
        .kpi-icon-box {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        /* Executive Category Hero Banner */
        .category-hero-banner {
            background: linear-gradient(135deg, #0b53a1 0%, #073b75 60%, #031b33 100%);
            border-radius: 16px;
            padding: 22px 26px;
            color: #ffffff;
            margin-bottom: 1.5rem;
            box-shadow: 0 8px 24px rgba(11, 83, 161, 0.18);
            position: relative;
            overflow: hidden;
        }
        .category-hero-banner::after {
            content: "";
            position: absolute;
            top: -50px;
            right: -50px;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.25) 0%, rgba(14, 165, 233, 0) 70%);
            pointer-events: none;
        }
        .hero-cat-avatar {
            width: 68px;
            height: 68px;
            border-radius: 12px;
            object-fit: cover;
            border: 3px solid #ffffff;
            box-shadow: 0 4px 16px rgba(0,0,0,0.25);
            background: #ffffff;
        }
        .stepper-nav-btn {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 8px;
            padding: 6px 14px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            backdrop-filter: blur(8px);
        }
        .stepper-nav-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.45);
            transform: translateY(-1px);
        }

        /* Modern Box Container */
        .config-box {
            background: #ffffff;
            border: 1px solid var(--pm-border);
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            margin-bottom: 1.5rem;
            overflow: hidden;
            transition: border-color 0.2s ease;
        }
        .config-box-header {
            padding: 14px 20px;
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .config-box-title {
            font-size: 14.5px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }
        .config-box-body {
            padding: 20px;
        }

        /* Professional CRM Tabs */
        .crm-nav-tabs {
            border-bottom: 1px solid var(--pm-border);
            gap: 4px;
            background: #f8fafc;
            padding: 8px 16px 0 16px;
            border-radius: 14px 14px 0 0;
        }
        .crm-nav-tabs .nav-link {
            border: none;
            color: #64748b;
            font-weight: 600;
            font-size: 13.5px;
            padding: 10px 18px;
            border-radius: 8px 8px 0 0;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .crm-nav-tabs .nav-link:hover {
            color: var(--pm-primary);
            background: rgba(255,255,255,0.7);
        }
        .crm-nav-tabs .nav-link.active {
            color: var(--pm-primary);
            background: #ffffff;
            border-bottom: 2px solid var(--pm-primary);
            box-shadow: 0 -2px 6px rgba(0,0,0,0.02);
        }

        /* Design layout cards */
        .design-option {
            border: 2px solid var(--pm-border);
            border-radius: 10px;
            padding: 12px 10px;
            text-align: center;
            transition: all .2s ease-in-out;
            cursor: pointer;
            background: #ffffff;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .design-option:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59,130,246,0.15);
        }
        input[type=radio]:checked + .design-option {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 0 0 2px rgba(37,99,235,0.2);
        }

        /* Showcase Banner Upload Card */
        .showcase-upload-card {
            border: 1.5px dashed var(--pm-border);
            border-radius: 12px;
            padding: 16px;
            background: #f8fafc;
            transition: all 0.2s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .showcase-upload-card:hover {
            border-color: var(--pm-primary);
            background: #ffffff;
            box-shadow: 0 4px 14px rgba(0,0,0,0.04);
        }
        .banner-preview-box {
            width: 100%;
            height: 140px;
            background: #ffffff;
            border: 1px solid var(--pm-border);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 12px;
            position: relative;
        }
        .banner-preview-img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        /* Live Mega Menu Dropdown Mockup Preview */
        .mega-preview-window {
            background: #ffffff;
            border: 1px solid var(--pm-border);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .mega-preview-bar {
            background: #0b53a1;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
        }
        .mega-preview-body {
            display: flex;
            min-height: 220px;
        }
        .mega-preview-cols {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            padding: 14px;
            gap: 12px;
            background: #ffffff;
            border-right: 1px solid #f1f5f9;
        }
        .mega-preview-showcase {
            flex: 0 0 200px;
            padding: 12px;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: center;
            justify-content: center;
        }

        .badge-status { font-size: 11.5px; padding: 4px 8px; border-radius: 6px; font-weight: 600; }
        .badge-show { background-color: #dcfce7; color: #15803d; }
        .badge-hide { background-color: #fee2e2; color: #b91c1c; }
        .icon-thumb { width: 38px; height: 38px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; background: #fff; }
        .required-field::after { content: " *"; color: #dc3545; }

        /* AdminKit theme alignment */
        .content { background: var(--bs-body-bg); }
        .content > .container-fluid { max-width: 1600px; }
        .content h2, .content h3, .content h4, .content h5 { font-family: var(--bs-body-font-family); }
        .content h3 { font-size: 1.3rem; font-weight: 600 !important; }
        .content h4 { font-size: 1rem; }
        .content p { font-size: .875rem; }
        .content .small, .content small { font-size: .8125rem; }
        .content .text-muted { color: #6c757d !important; }

        .module-nav-pills { display: flex; flex-wrap: wrap; gap: 4px; max-width: 100%; padding: 4px; border: 1px solid var(--bs-border-color); border-radius: .3rem; box-shadow: none; }
        .module-nav-link { padding: .45rem .65rem; border-radius: .25rem; font-size: .8125rem; font-weight: 500; white-space: nowrap; }
        .module-nav-link.active { box-shadow: none; }
        .kpi-card { border-color: var(--bs-border-color); border-radius: .3rem; padding: .75rem 1rem; box-shadow: 0 .1rem .2rem rgba(0,0,0,.05); }
        .kpi-card:hover { transform: none; }
        .kpi-icon-box { width: 36px; height: 36px; border-radius: .3rem; }

        .config-box, .mega-preview-window { border: 1px solid var(--bs-border-color); border-radius: .3rem; box-shadow: 0 .1rem .2rem rgba(0,0,0,.05); }
        .config-box-header { padding: .85rem 1rem; background: #fff; }
        .config-box-title { font-size: .95rem; font-weight: 600; color: #343a40; gap: .65rem; }
        .config-box-body { padding: 1rem; }
        .category-hero-banner { padding: 1rem 1.25rem; color: #495057; background: #fff; border: 1px solid var(--bs-border-color); border-left: 3px solid var(--bs-primary); border-radius: .3rem; box-shadow: 0 .1rem .2rem rgba(0,0,0,.05); }
        .category-hero-banner::after { display: none; }
        .category-hero-banner .text-white { color: #343a40 !important; }
        .category-hero-banner .text-white-50 { color: #6c757d !important; }
        .hero-cat-avatar { width: 56px; height: 56px; border: 1px solid #dee2e6; border-radius: .3rem; box-shadow: none; }
        .category-hero-banner code { color: #6c757d; }
        .stepper-nav-btn { padding: .4rem .65rem; color: #495057; background: #fff; border-color: #dee2e6; border-radius: .25rem; font-size: .8125rem; backdrop-filter: none; }
        .stepper-nav-btn:hover { color: var(--bs-primary); background: #f8f9fa; border-color: #ced4da; transform: none; }

        .crm-nav-tabs { display: flex; flex-wrap: wrap; gap: .25rem; padding: .5rem .75rem 0; background: #f8f9fa; border-color: var(--bs-border-color); border-radius: .3rem .3rem 0 0; }
        .crm-nav-tabs .nav-link { padding: .55rem .75rem; border: 1px solid transparent; border-radius: .25rem .25rem 0 0; color: #6c757d; font-size: .8125rem; font-weight: 500; }
        .crm-nav-tabs .nav-link:hover { color: var(--bs-primary); background: #fff; }
        .crm-nav-tabs .nav-link.active { color: var(--bs-primary); background: #fff; border-color: var(--bs-border-color) var(--bs-border-color) #fff; box-shadow: none; }

        .content .form-label { margin-bottom: .35rem; font-size: .8125rem; font-weight: 600 !important; color: #495057 !important; }
        .content .form-control, .content .form-select, .content .input-group-text { min-height: 38px; padding: .45rem .7rem; border-color: #ced4da; border-radius: .25rem; font-family: var(--bs-body-font-family); font-size: .875rem; line-height: 1.4; }
        .content .form-control-sm, .content .form-select-sm { min-height: 32px; padding: .3rem .55rem; font-size: .8125rem; }
        .content .form-control-lg, .content .form-select-lg { min-height: 42px; padding: .5rem .75rem; font-size: .9rem; }
        .content .form-control:focus, .content .form-select:focus { border-color: #9dbce9; box-shadow: 0 0 0 .2rem rgba(59,125,221,.15); }
        .content .btn { border-radius: .25rem; font-family: var(--bs-body-font-family); font-size: .8125rem; font-weight: 500; line-height: 1.4; }
        .content .btn-sm { padding: .3rem .55rem; font-size: .75rem; }
        .content .btn-lg { padding: .55rem .9rem; font-size: .9rem; }
        .content .badge { font-weight: 500; }
        .design-option { border-color: #dee2e6; border-radius: .3rem; }
        .design-option:hover { border-color: var(--bs-primary); transform: none; box-shadow: 0 .2rem .4rem rgba(0,0,0,.08); }
        input[type=radio]:checked + .design-option { border-color: var(--bs-primary); background: var(--bs-primary-bg-subtle); box-shadow: inset 0 0 0 1px var(--bs-primary); }
        .showcase-upload-card { border-color: #ced4da; border-radius: .3rem; background: #f8f9fa; }
        .showcase-upload-card:hover { box-shadow: 0 .2rem .5rem rgba(0,0,0,.08); }
        .banner-preview-box { border-color: #dee2e6; border-radius: .25rem; }
        .mega-preview-window { overflow: hidden; }
        .mega-preview-bar { background: #343a40; padding: .65rem .85rem; font-size: .8125rem; }
        .mega-preview-cols { gap: .75rem; padding: .85rem; border-color: #dee2e6; }
        .mega-preview-showcase { flex-basis: 190px; }
        .badge-status { min-height: 30px; padding: .3rem .55rem; border-radius: .25rem; font-size: .75rem; font-weight: 500; }
        .badge-show { background: #d1e7dd; color: #146c43; }
        .badge-hide { background: #f8d7da; color: #b02a37; }
        .icon-thumb { border-color: #dee2e6; border-radius: .25rem; }
        .table { font-size: .8125rem; }
        .table > :not(caption) > * > * { padding: .65rem .75rem; }

        @media (max-width: 991.98px) {
            .content > .container-fluid { padding-right: .75rem !important; padding-left: .75rem !important; }
            .module-nav-pills { width: 100%; flex-wrap: nowrap; overflow-x: auto; }
            .module-nav-link { flex: 0 0 auto; }
            .crm-nav-tabs { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: thin; }
            .crm-nav-tabs .nav-item, .crm-nav-tabs .nav-link { flex: 0 0 auto; }
            .category-hero-banner { padding: .85rem; }
            .mega-preview-body { flex-direction: column; }
            .mega-preview-cols { grid-template-columns: repeat(2, minmax(0, 1fr)); border-right: 0; }
            .mega-preview-showcase { flex: 0 0 auto; width: 100%; }
        }
        @media (max-width: 575.98px) {
            .content h3 { font-size: 1.1rem; }
            .content > .container-fluid { padding-right: .5rem !important; padding-left: .5rem !important; }
            .config-box-header { align-items: flex-start; gap: .5rem; padding: .75rem; }
            .config-box-body { padding: .75rem; }
            .config-box-title { font-size: .875rem; }
            .kpi-card { gap: .55rem; padding: .65rem; }
            .kpi-icon-box { width: 32px; height: 32px; }
            .category-hero-banner { padding: .75rem; }
            .hero-cat-avatar { width: 44px; height: 44px; }
            .category-hero-banner h4 { font-size: .95rem; }
            .category-hero-banner .d-flex.align-items-center.gap-2.mb-1 { flex-wrap: wrap; }
            .stepper-nav-btn { padding: .35rem .5rem; font-size: .75rem; }
            .crm-nav-tabs { padding: .35rem .4rem 0; }
            .crm-nav-tabs .nav-link { padding: .5rem .6rem; font-size: .75rem; }
            .mega-preview-cols { grid-template-columns: minmax(0, 1fr); }
            .table-responsive { border-top: 1px solid #dee2e6; }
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

                <!-- Top Executive Header -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h3 class="mb-0 fw-bold text-dark">Inside Page Mega Menu Manager</h3>
                        <span class="badge bg-primary text-white" style="font-size:11px;">Desktop &bull; Level 2 &amp; 3</span>
                    </div>
                    <p class="text-muted small mb-0">Configure Desktop Top Bar Category Dropdown, Multi-Column Subcategories &amp; Showcase Banners</p>
                </div>

                <!-- KPI Quick Metric Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="kpi-card">
                            <div class="kpi-icon-box bg-primary-subtle text-primary">
                                <i class="fas fa-folder"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold">Main Categories</div>
                                <div class="fs-5 fw-bold text-dark"><?php echo $mainCatsCount; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-card">
                            <div class="kpi-icon-box bg-info-subtle text-info">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold">Sub Categories</div>
                                <div class="fs-5 fw-bold text-dark"><?php echo $subCatsCount; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-card">
                            <div class="kpi-icon-box bg-warning-subtle text-warning">
                                <i class="fas fa-tags"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold">Sub-Sub Items</div>
                                <div class="fs-5 fw-bold text-dark"><?php echo $subSubCatsCount; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-card">
                            <div class="kpi-icon-box bg-success-subtle text-success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold">Live in Top Navbar</div>
                                <div class="fs-5 fw-bold text-dark"><?php echo $activeInsideCount; ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Step 1: Category Select Name Add > Box (Clean Cascading Picker) -->
                <div class="config-box">
                    <div class="config-box-header">
                        <h4 class="config-box-title">
                            <i class="fas fa-sitemap text-primary"></i>
                            Category Select Name Add &gt; Box
                        </h4>
                        <?php if ($selected): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">
                                Currently Editing: <?php echo htmlspecialchars($selected['name']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="config-box-body">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted text-uppercase mb-1 required-field">Main Category (Level 1)</label>
                                <select id="mainCatSelect" class="form-select form-select-md">
                                    <option value="">— Choose Main Category —</option>
                                    <?php foreach ($mainCategories as $mc): ?>
                                        <option value="<?php echo $mc['id']; ?>" <?php echo $mainId == $mc['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($mc['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-auto text-muted d-none d-md-block pb-2">
                                <i class="fas fa-chevron-right text-black-50"></i>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted text-uppercase mb-1">Sub Category (Level 2)</label>
                                <select id="subCatSelect" class="form-select form-select-md" <?php echo $mainId ? '' : 'disabled'; ?>>
                                    <option value="">— Optional: Sub Category —</option>
                                    <?php foreach ($subCategories as $sc): ?>
                                        <option value="<?php echo $sc['id']; ?>" <?php echo $subId == $sc['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($sc['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-auto text-muted d-none d-md-block pb-2">
                                <i class="fas fa-chevron-right text-black-50"></i>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted text-uppercase mb-1">Sub-Sub Category (Level 3)</label>
                                <select id="subSubCatSelect" class="form-select form-select-md" <?php echo $subId ? '' : 'disabled'; ?>>
                                    <option value="">— Optional: Sub-Sub Category —</option>
                                    <?php foreach ($subSubCategories as $ssc): ?>
                                        <option value="<?php echo $ssc['id']; ?>" <?php echo $subSubId == $ssc['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($ssc['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="button" id="configureSubBtn" class="btn btn-primary w-100 py-2" <?php echo ($mainId || $subId) ? '' : 'disabled'; ?>>
                                    <i class="fas fa-sliders-h me-1"></i> Configure
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($selected): ?>
                <!-- Category Executive Hero Banner with AJAX Prev/Next Steppers -->
                <div class="category-hero-banner" id="heroBanner">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span id="heroAvatarWrap">
                            <?php 
                                $heroImg = resolveAdminCatImg($selected['desktop_menu_image'] ?: ($selected['desktop_image'] ?: ($selected['image'] ?? '')));
                            ?>
                            <?php if ($heroImg): ?>
                                <img src="<?php echo htmlspecialchars($heroImg); ?>" class="hero-cat-avatar" alt="Cat Avatar" onerror="this.onerror=null;this.src='../frontend/public/default-img.jpg'">
                            <?php else: ?>
                                <div class="hero-cat-avatar d-flex align-items-center justify-content-center text-primary fs-3">
                                    <i class="fas fa-folder"></i>
                                </div>
                            <?php endif; ?>
                            </span>
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <h4 class="mb-0 fw-bold text-white" id="heroTitle"><?php echo htmlspecialchars($selected['desktop_menu_title'] ?: $selected['name']); ?></h4>
                                    <span class="badge bg-white text-primary fw-bold" id="heroLevelBadge" style="font-size:11px;">
                                        Level <?php echo (int)$selected['level']; ?>
                                    </span>
                                    <span class="badge bg-<?php echo ($selected['desktop_menu_status'] ?? 'show') === 'show' ? 'success' : 'danger'; ?>" id="heroStatusBadge" style="font-size:11px;">
                                        <?php echo ($selected['desktop_menu_status'] ?? 'show') === 'show' ? 'Navbar: Active' : 'Navbar: Hidden'; ?>
                                    </span>
                                </div>
                                <div class="small text-white-50" id="heroMetaLine">
                                    Catalog Original: <strong><?php echo htmlspecialchars($selected['name']); ?></strong> 
                                    <?php if (!empty($ancestors)): ?>
                                        &bull; Path: 
                                        <?php foreach ($ancestors as $aIdx => $anc): ?>
                                            <span><?php echo htmlspecialchars($anc['name']); ?> &rsaquo; </span>
                                        <?php endforeach; ?>
                                        <strong><?php echo htmlspecialchars($selected['name']); ?></strong>
                                    <?php endif; ?>
                                    &bull; Slug: <code><?php echo htmlspecialchars($selected['slug']); ?></code>
                                </div>
                            </div>
                        </div>

                        <!-- Stepper Controls (AJAX Quick Prev/Next between items) -->
                        <div class="d-flex align-items-center gap-2" id="heroStepperWrap">
                            <?php if ($prevCat): ?>
                                <button type="button" class="stepper-nav-btn" data-cat-id="<?php echo (int)$prevCat['id']; ?>" onclick="loadCategoryAjax(<?php echo (int)$prevCat['id']; ?>)" title="Previous: <?php echo htmlspecialchars($prevCat['name']); ?>">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </button>
                            <?php endif; ?>
                            <?php if ($nextCat): ?>
                                <button type="button" class="stepper-nav-btn" data-cat-id="<?php echo (int)$nextCat['id']; ?>" onclick="loadCategoryAjax(<?php echo (int)$nextCat['id']; ?>)" title="Next: <?php echo htmlspecialchars($nextCat['name']); ?>">
                                    Next <i class="fas fa-chevron-right"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Settings Form Divided into Clean Structured Tabs -->
                <form method="POST" enctype="multipart/form-data" id="menuSettingsForm">
                    <input type="hidden" name="category_id" id="hiddenCategoryId" value="<?php echo $selectedId; ?>">
                    <input type="hidden" name="save" value="1">

                    <div class="config-box">
                        <!-- CRM Navigation Tabs Header -->
                        <ul class="nav nav-tabs crm-nav-tabs" id="menuSettingsTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="tab-basic-btn" data-bs-toggle="tab" data-bs-target="#tab-basic" type="button" role="tab">
                                    <i class="fas fa-edit"></i> 1. Basic &amp; Routing
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-showcase-btn" data-bs-toggle="tab" data-bs-target="#tab-showcase" type="button" role="tab">
                                    <i class="fas fa-images text-danger"></i> 2. Column 5: Showcase Image
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-design-btn" data-bs-toggle="tab" data-bs-target="#tab-design" type="button" role="tab">
                                    <i class="fas fa-palette text-purple"></i> 3. Layout Design
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-preview-btn" data-bs-toggle="tab" data-bs-target="#tab-preview" type="button" role="tab">
                                    <i class="fas fa-desktop text-success"></i> 4. Live Mega Menu Preview
                                </button>
                            </li>
                        </ul>

                        <!-- Tab Content -->
                        <div class="tab-content config-box-body" id="menuSettingsTabContent">
                            
                            <!-- TAB 1: Basic & Routing Settings -->
                            <div class="tab-pane fade show active" id="tab-basic" role="tabpanel">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold required-field">
                                            <i class="fas fa-heading text-primary me-1"></i> Title Name Add &gt; Box
                                        </label>
                                        <input type="text" class="form-control form-control-lg" name="name" required
                                               placeholder="e.g. <?php echo htmlspecialchars($selected['name']); ?>"
                                               value="<?php echo htmlspecialchars($selected['desktop_menu_title'] ?: $selected['name']); ?>">
                                        <small class="text-muted d-block mt-1">
                                            <i class="fas fa-shield-alt text-success me-1"></i>Overrides navbar title only. Original catalog name (<code><?php echo htmlspecialchars($selected['name']); ?></code>) stays 100% untouched.
                                        </small>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">
                                            <i class="fas fa-link text-info me-1"></i> URL Add &gt; Box
                                        </label>
                                        <input type="text" class="form-control form-control-lg" name="custom_url"
                                               placeholder="<?php echo htmlspecialchars($defaultCategoryUrl); ?>"
                                               value="<?php echo htmlspecialchars($currentUrlValue); ?>">
                                        <small class="text-muted d-block mt-1">
                                            Target link in header (default: <code><?php echo htmlspecialchars($defaultCategoryUrl); ?></code>).
                                        </small>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">
                                            <i class="fas fa-sort-numeric-down text-secondary me-1"></i> Short Order Number Add &gt; Box
                                        </label>
                                        <input type="number" class="form-control" name="desktop_menu_order" min="0"
                                               placeholder="0"
                                               value="<?php echo (int)($selected['desktop_menu_order'] ?? 0); ?>">
                                        <small class="text-muted">Display sequence order inside the desktop top menu (1, 2, 3...).</small>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">
                                            <i class="fas fa-eye text-success me-1"></i> Status Show and Hide Add &gt; Box
                                        </label>
                                        <select name="desktop_menu_status" class="form-select">
                                            <option value="show" <?php echo (($selected['desktop_menu_status'] ?? 'show') === 'show') ? 'selected' : ''; ?>>
                                                Show
                                            </option>
                                            <option value="hide" <?php echo (($selected['desktop_menu_status'] ?? '') === 'hide') ? 'selected' : ''; ?>>
                                                Hide
                                            </option>
                                        </select>
                                        <small class="text-muted">Show or Hide this item inside the top mega menu panel.</small>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 2: Showcase Images (fixed 6-column mega menu layout: 4 menu columns + 2 image columns) -->
                            <div class="tab-pane fade" id="tab-showcase" role="tabpanel">
                                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                    <div>
                                        <h5 class="mb-0 fw-bold text-dark">Mega Menu Showcase Images (Column 5 &amp; 6)</h5>
                                        <p class="text-muted small mb-0">The mega menu has 6 columns: the first 4 show subcategories, the last 2 are these images.</p>
                                    </div>
                                    <span class="badge bg-light text-primary border px-3 py-2">
                                        <i class="fas fa-magic me-1"></i> 2 Images (fixed)
                                    </span>
                                </div>
                                <input type="hidden" name="desktop_menu_design" value="2_image">

                                <div class="row g-3" id="bannerCardsContainer">
                                    <!-- Banner Column 1 (Primary) -->
                                    <div class="col-md-6" id="bannerCol1Wrap">
                                        <div class="showcase-upload-card h-100">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <span class="badge bg-primary px-2 py-1">Column 5 Image</span>
                                                <?php if (!empty($selected['desktop_menu_image'])): ?>
                                                    <span class="badge bg-success-subtle text-success small"><i class="fas fa-check"></i> Active</span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="banner-preview-box">
                                                <?php if (!empty($selected['desktop_menu_image'])): ?>
                                                    <img id="prvInsideImg1" src="<?php echo htmlspecialchars($selected['desktop_menu_image']); ?>" class="banner-preview-img" alt="Banner 1">
                                                <?php else: ?>
                                                    <img id="prvInsideImg1" class="banner-preview-img" style="display:none;" alt="Preview 1">
                                                    <div id="phInsideImg1" class="text-muted text-center p-2">
                                                        <i class="fas fa-cloud-upload-alt fs-2 text-primary opacity-50 mb-1 d-block"></i>
                                                        <span class="small">No Banner Uploaded</span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <?php if (!empty($selected['desktop_menu_image'])): ?>
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="checkbox" name="remove_image_1" value="1" id="remImg1">
                                                    <label class="form-check-label text-danger small fw-semibold" for="remImg1">Delete Banner 1</label>
                                                </div>
                                            <?php endif; ?>

                                            <!-- 4. Inside Image Upload Add > Box -->
                                            <label class="form-label small fw-bold mb-1">
                                                <i class="fas fa-cloud-arrow-up text-primary me-1"></i> 4. Inside Image Upload Add &gt; Box (1)
                                            </label>
                                            <input type="file" class="form-control form-control-sm mb-2" name="desktop_menu_image" accept="image/*" onchange="previewBannerImg(this, 'prvInsideImg1', 'phInsideImg1')">
                                            <small class="text-muted d-block mb-2">
                                                <i class="fas fa-ruler-combined me-1"></i> Recommended size: <strong>300 &times; 400 px</strong> (portrait), max 500KB
                                            </small>

                                            <!-- 7. URL Add > Add tab Box -->
                                            <label class="form-label small fw-bold mb-1">
                                                <i class="fas fa-link text-info me-1"></i> 7. URL Add &gt; Box (1)
                                            </label>
                                            <input type="text" class="form-control form-control-sm mb-2" name="desktop_menu_url_1" placeholder="/..." value="<?php echo htmlspecialchars($selected['desktop_menu_url_1'] ?? ''); ?>">

                                            <!-- 5. Short Order Number Add > Box -->
                                            <label class="form-label small fw-bold mb-1">
                                                <i class="fas fa-sort-numeric-down text-secondary me-1"></i> 5. Short Order Number Add &gt; Box (1)
                                            </label>
                                            <input type="number" class="form-control form-control-sm mb-2" name="desktop_menu_order_1" min="1" placeholder="1" value="<?php echo (int)($selected['desktop_menu_order_1'] ?? 1); ?>">

                                            <label class="form-label small fw-bold mb-1">Banner 1 Footer Label</label>
                                            <input type="text" class="form-control form-control-sm" name="desktop_menu_title_1" placeholder="e.g. <?php echo htmlspecialchars($selected['name']); ?>" value="<?php echo htmlspecialchars($selected['desktop_menu_title_1'] ?? ''); ?>">
                                        </div>
                                    </div>

                                    <!-- Banner Column 2 -->
                                    <div class="col-md-6" id="bannerCol2Wrap">
                                        <div class="showcase-upload-card h-100">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <span class="badge bg-secondary px-2 py-1">Column 6 Image</span>
                                                <?php if (!empty($selected['desktop_menu_image_2'])): ?>
                                                    <span class="badge bg-success-subtle text-success small"><i class="fas fa-check"></i> Active</span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="banner-preview-box">
                                                <?php if (!empty($selected['desktop_menu_image_2'])): ?>
                                                    <img id="prvInsideImg2" src="<?php echo htmlspecialchars($selected['desktop_menu_image_2']); ?>" class="banner-preview-img" alt="Banner 2">
                                                <?php else: ?>
                                                    <img id="prvInsideImg2" class="banner-preview-img" style="display:none;" alt="Preview 2">
                                                    <div id="phInsideImg2" class="text-muted text-center p-2">
                                                        <i class="fas fa-cloud-upload-alt fs-2 text-secondary opacity-50 mb-1 d-block"></i>
                                                        <span class="small">No Banner Uploaded</span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <?php if (!empty($selected['desktop_menu_image_2'])): ?>
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="checkbox" name="remove_image_2" value="1" id="remImg2">
                                                    <label class="form-check-label text-danger small fw-semibold" for="remImg2">Delete Banner 2</label>
                                                </div>
                                            <?php endif; ?>

                                            <!-- 4. Inside Image Upload Add > Box -->
                                            <label class="form-label small fw-bold mb-1">
                                                <i class="fas fa-cloud-arrow-up text-primary me-1"></i> 4. Inside Image Upload Add &gt; Box (2)
                                            </label>
                                            <input type="file" class="form-control form-control-sm mb-2" name="desktop_menu_image_2" accept="image/*" onchange="previewBannerImg(this, 'prvInsideImg2', 'phInsideImg2')">
                                            <small class="text-muted d-block mb-2">
                                                <i class="fas fa-ruler-combined me-1"></i> Recommended size: <strong>300 &times; 400 px</strong> (portrait), max 500KB
                                            </small>

                                            <!-- 7. URL Add > Add tab Box -->
                                            <label class="form-label small fw-bold mb-1">
                                                <i class="fas fa-link text-info me-1"></i> 7. URL Add &gt; Box (2)
                                            </label>
                                            <input type="text" class="form-control form-control-sm mb-2" name="desktop_menu_url_2" placeholder="/..." value="<?php echo htmlspecialchars($selected['desktop_menu_url_2'] ?? ''); ?>">

                                            <!-- 5. Short Order Number Add > Box -->
                                            <label class="form-label small fw-bold mb-1">
                                                <i class="fas fa-sort-numeric-down text-secondary me-1"></i> 5. Short Order Number Add &gt; Box (2)
                                            </label>
                                            <input type="number" class="form-control form-control-sm mb-2" name="desktop_menu_order_2" min="1" placeholder="2" value="<?php echo (int)($selected['desktop_menu_order_2'] ?? 2); ?>">

                                            <label class="form-label small fw-bold mb-1">Banner 2 Footer Label</label>
                                            <input type="text" class="form-control form-control-sm" name="desktop_menu_title_2" placeholder="e.g. Featured Products" value="<?php echo htmlspecialchars($selected['desktop_menu_title_2'] ?? ''); ?>">
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- TAB 3: Layout Design -->
                            <div class="tab-pane fade" id="tab-design" role="tabpanel">
                                <label class="form-label fw-bold mb-2">
                                    <i class="fas fa-layer-group text-purple me-1"></i> Select Mega Menu Presentation Layout
                                </label>
                                <div class="row g-3">
                                    <?php foreach ($designOptions as $val => [$iconClass, $lbl, $desc]): ?>
                                        <div class="col-6 col-md-3">
                                            <input type="radio" name="desktop_menu_design" value="<?php echo $val; ?>" id="dmd_<?php echo $val; ?>" class="d-none"
                                                   <?php echo ($selected['desktop_menu_design'] ?? 'design1') == $val ? 'checked' : ''; ?>>
                                            <label for="dmd_<?php echo $val; ?>" class="design-option">
                                                <div class="bg-light rounded mb-2 text-primary w-100" style="height:48px;display:flex;align-items:center;justify-content:center;font-size:20px">
                                                    <i class="fas <?php echo $iconClass; ?>"></i>
                                                </div>
                                                <strong class="d-block text-dark small mb-1"><?php echo $lbl; ?></strong>
                                                <span class="text-muted d-block" style="font-size:11px;line-height:1.2;"><?php echo $desc; ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- TAB 4: Live Mega Menu Preview Mockup -->
                            <div class="tab-pane fade" id="tab-preview" role="tabpanel">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h5 class="mb-0 fw-bold text-dark">Live Mega Menu Dropdown Mockup</h5>
                                    <span class="badge bg-primary">Matches Storefront Rendering</span>
                                </div>

                                <div class="mega-preview-window">
                                    <div class="mega-preview-bar">
                                        <div class="d-flex align-items-center gap-2">
                                            <span><?php echo htmlspecialchars($selected['desktop_menu_title'] ?: $selected['name']); ?></span>
                                            <i class="fas fa-chevron-down" style="font-size:10px;"></i>
                                        </div>
                                        <span class="badge bg-white text-primary" style="font-size:10px;">Dropdown Active View</span>
                                    </div>
                                    <div class="mega-preview-body" id="megaPreviewBody">
                                        <div class="mega-preview-cols" id="megaPreviewCols">
                                            <?php 
                                                // Preview children of selected or dummy list
                                                $prevSubs = !empty($subCategories) ? $subCategories : $subSubCategories;
                                                if (empty($prevSubs)) {
                                                    $prevSubs = [
                                                        ['name' => 'Popular Products', 'slug' => 'sample-1'],
                                                        ['name' => 'Trending Collections', 'slug' => 'sample-2'],
                                                        ['name' => 'Custom Branding', 'slug' => 'sample-3'],
                                                    ];
                                                }
                                            ?>
                                            <?php foreach (array_slice($prevSubs, 0, 3) as $ps): ?>
                                                <div>
                                                    <div class="fw-bold text-dark small mb-2 border-bottom pb-1"><?php echo htmlspecialchars($ps['name']); ?></div>
                                                    <div class="text-muted small mb-1">&bull; Standard Item A</div>
                                                    <div class="text-muted small mb-1">&bull; Premium Item B <span class="badge bg-danger" style="font-size:8px;">New</span></div>
                                                    <div class="text-muted small">&bull; Eco-friendly Item C</div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="mega-preview-showcase" id="megaPreviewShowcase">
                                            <?php if (!empty($selected['desktop_menu_image'])): ?>
                                                <img src="<?php echo htmlspecialchars($selected['desktop_menu_image']); ?>" style="max-height:120px;max-width:100%;object-fit:contain;border-radius:6px;" alt="Banner 1">
                                                <div class="badge bg-danger w-100 py-1" style="font-size:11px;">
                                                    <?php echo htmlspecialchars($selected['desktop_menu_title_1'] ?: ($selected['desktop_menu_title'] ?: $selected['name'])); ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="text-muted small text-center p-3">
                                                    <i class="fas fa-image fs-3 opacity-25 d-block mb-1"></i>
                                                    No Showcase Banner
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Sticky Clean Footer Actions -->
                        <div class="p-3 bg-light border-top d-flex align-items-center justify-content-between">
                            <span class="text-muted small">
                                <i class="fas fa-lock text-success me-1"></i> Changes auto-sync immediately to frontend storefront (<code>http://localhost:5175/</code>).
                            </span>
                            <div class="d-flex gap-2">
                                <a href="header-menu-list.php" class="btn btn-outline-secondary px-3">Cancel</a>
                                <button type="submit" class="btn btn-primary px-4 fw-bold">
                                    <i class="fas fa-save me-1"></i> Save Menu Settings
                                </button>
                            </div>
                        </div>

                    </div>
                </form>
                <?php else: ?>
                    <!-- Empty State Prompt -->
                    <div class="config-box p-5 text-center">
                        <div class="avatar-lg bg-primary-subtle text-primary rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px;">
                            <i class="fas fa-hand-pointer fs-2"></i>
                        </div>
                        <h4 class="fw-bold text-dark">Please Select a Category Above</h4>
                        <p class="text-muted mb-0" style="max-width:480px;margin:0 auto;">
                            Main Category, Sub Category ya Sub-Sub Category select karein aur <strong>"Configure"</strong> button par click karein. Aap category ka title, routing, aur 3 showcase image banners set kar sakenge.
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Table of Configured Inside Page Menu Items (Paginated AJAX View) -->
                <div class="config-box" id="insideMenusCard">
                    <div class="config-box-header flex-wrap gap-2">
                        <h4 class="config-box-title">
                            <i class="fas fa-table text-primary"></i>
                            Inside Page Category Menus
                            <span class="badge bg-primary text-white ms-1" id="insideMenusTotalBadge"><?php echo (int)$totalInsideMenus; ?> Total</span>
                        </h4>
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-muted small" id="paginationSummary">
                                <?php
                                    $rangeStart = $totalInsideMenus > 0 ? (($currentPage - 1) * $perPage + 1) : 0;
                                    $rangeEnd = min($totalInsideMenus, $currentPage * $perPage);
                                    echo "Showing {$rangeStart}–{$rangeEnd} of {$totalInsideMenus}";
                                ?>
                            </span>
                            <a href="header-menu-list.php" class="btn btn-sm btn-outline-primary">
                                Full Registry <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>

                    <div class="table-responsive position-relative">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:70px">Banners</th>
                                    <th>Title Name</th>
                                    <th>Parent Category</th>
                                    <th>Design</th>
                                    <th style="width:80px">Order</th>
                                    <th style="width:110px">Status</th>
                                    <th>URL Route</th>
                                    <th style="width:100px" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="insideMenuTableBody">
                                <?php if (empty($insideMenuList)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">No inside page category menus found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($insideMenuList as $item): ?>
                                        <?php 
                                            $isShow = ($item['desktop_menu_status'] ?? 'show') === 'show'; 
                                            $isCurrentlyEditing = ($selected && (int)$selected['id'] === (int)$item['id']);
                                            $itemUrl = !empty($item['custom_url']) ? $item['custom_url'] : ('/' . ltrim($item['slug'], '/'));
                                        ?>
                                        <tr data-row-id="<?php echo (int)$item['id']; ?>" class="<?php echo $isCurrentlyEditing ? 'table-primary' : ''; ?>">
                                            <td>
                                                <div class="d-flex align-items-center gap-1">
                                                    <?php 
                                                        $tImgs = array_filter([$item['desktop_menu_image'] ?? null, $item['desktop_menu_image_2'] ?? null, $item['desktop_menu_image_3'] ?? null]);
                                                        if (empty($tImgs) && !empty($item['image'])) $tImgs[] = $item['image'];
                                                    ?>
                                                    <?php if (!empty($tImgs)): ?>
                                                        <?php foreach ($tImgs as $ti): ?>
                                                            <img src="<?php echo htmlspecialchars(resolveAdminCatImg($ti)); ?>" class="icon-thumb" alt="Banner" onerror="this.onerror=null;this.src='../frontend/public/default-img.jpg'">
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <div class="icon-thumb d-flex align-items-center justify-content-center text-muted">
                                                            <i class="fas fa-image"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($item['desktop_menu_title'] ?: $item['name']); ?></div>
                                                <span class="badge bg-<?php echo (int)$item['level'] == 3 ? 'warning' : 'secondary'; ?> text-dark" style="font-size:10px">
                                                    Level <?php echo (int)$item['level']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted fw-semibold"><?php echo htmlspecialchars($item['parent_name'] ?? '—'); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-primary border">
                                                    <?php echo htmlspecialchars(ucfirst($item['desktop_menu_design'] ?? 'design1')); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo (int)($item['desktop_menu_order'] ?? 0); ?></span>
                                            </td>
                                            <td>
                                                <button type="button" 
                                                        class="btn btn-sm badge-status <?php echo $isShow ? 'badge-show' : 'badge-hide'; ?> border-0"
                                                        onclick="toggleInsideMenuStatus(<?php echo (int)$item['id']; ?>, '<?php echo $isShow ? 'hide' : 'show'; ?>', this)">
                                                    <i class="fas <?php echo $isShow ? 'fa-check' : 'fa-times'; ?> me-1"></i>
                                                    <?php echo $isShow ? 'Show' : 'Hide'; ?>
                                                </button>
                                            </td>
                                            <td>
                                                <small class="text-muted text-truncate d-inline-block" style="max-width:180px" title="<?php echo htmlspecialchars($itemUrl); ?>">
                                                    <code><?php echo htmlspecialchars($itemUrl); ?></code>
                                                </small>
                                            </td>
                                            <td class="text-end">
                                                <a href="add-menu-page.php?category_id=<?php echo (int)$item['id']; ?>"
                                                   class="btn btn-sm btn-outline-primary"
                                                   onclick="return handleTableEditClick(event, <?php echo (int)$item['id']; ?>)">
                                                    <i class="fas fa-edit me-1"></i> Edit
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Bar -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-3 bg-light border-top">
                        <small class="text-muted" id="paginationPageLabel">Page <?php echo (int)$currentPage; ?> of <?php echo (int)$totalPages; ?></small>
                        <nav aria-label="Inside page menus pagination">
                            <ul class="pagination pagination-sm mb-0" id="insideMenuPagination"></ul>
                        </nav>
                    </div>
                </div>

            </div>
        </main>
        <?php include_once "includes/footer.php"; ?>
    </div>
</div>
<script src="js/app.js"></script>
<script>
const mainSel        = document.getElementById('mainCatSelect');
const subSel         = document.getElementById('subCatSelect');
const subSubSel      = document.getElementById('subSubCatSelect');
const configureBtn   = document.getElementById('configureSubBtn');

mainSel.addEventListener('change', function () {
    const pId = this.value;
    subSel.innerHTML = '<option value="">— Select Sub Category —</option>';
    subSubSel.innerHTML = '<option value="">— None —</option>';
    subSel.disabled = true;
    subSubSel.disabled = true;
    configureBtn.disabled = !pId;

    if (!pId) return;
    fetch('add-menu-page.php?get_subs=1&parent_id=' + pId)
        .then(r => r.json())
        .then(data => {
            if (data.length) {
                data.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = s.name;
                    subSel.appendChild(opt);
                });
                subSel.disabled = false;
            }
        });
});

subSel.addEventListener('change', function () {
    const pId = this.value;
    subSubSel.innerHTML = '<option value="">— None (Edit Sub Category) —</option>';
    subSubSel.disabled = true;
    configureBtn.disabled = !pId && !mainSel.value;

    if (!pId) return;
    fetch('add-menu-page.php?get_subsubs=1&parent_id=' + pId)
        .then(r => r.json())
        .then(data => {
            if (data.length) {
                data.forEach(ss => {
                    const opt = document.createElement('option');
                    opt.value = ss.id;
                    opt.textContent = ss.name;
                    subSubSel.appendChild(opt);
                });
                subSubSel.disabled = false;
            }
        });
});

subSubSel.addEventListener('change', function () {
    configureBtn.disabled = !subSubSel.value && !subSel.value && !mainSel.value;
});

configureBtn.addEventListener('click', function () {
    const targetId = subSubSel.value || subSel.value || mainSel.value;
    if (targetId) {
        window.location.href = 'add-menu-page.php?category_id=' + targetId;
    }
});

function previewBannerImg(input, imgId, phId) {
    const img = document.getElementById(imgId);
    const ph = phId ? document.getElementById(phId) : null;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            img.style.display = 'block';
            if (ph) ph.style.display = 'none';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Dynamic Design Image Switcher (1 Image, 2 Images, 3 Images per Google Doc)
function switchDesignImages(mode) {
    const col1 = document.getElementById('bannerCol1Wrap');
    const col2 = document.getElementById('bannerCol2Wrap');
    const col3 = document.getElementById('bannerCol3Wrap');
    const badge = document.getElementById('activeDesignBadge');

    if (mode === '1_image') {
        if (col1) { col1.className = 'col-md-12'; col1.style.display = 'block'; }
        if (col2) col2.style.display = 'none';
        if (col3) col3.style.display = 'none';
        if (badge) badge.innerText = 'Active: 1 Image';
    } else if (mode === '2_image') {
        if (col1) { col1.className = 'col-md-6'; col1.style.display = 'block'; }
        if (col2) { col2.className = 'col-md-6'; col2.style.display = 'block'; }
        if (col3) col3.style.display = 'none';
        if (badge) badge.innerText = 'Active: 2 Images';
    } else if (mode === '3_image') {
        if (col1) { col1.className = 'col-md-4'; col1.style.display = 'block'; }
        if (col2) { col2.className = 'col-md-4'; col2.style.display = 'block'; }
        if (col3) { col3.className = 'col-md-4'; col3.style.display = 'block'; }
        if (badge) badge.innerText = 'Active: 3 Images';
    }
}

function toggleInsideMenuStatus(id, newStatus, btn) {
    const formData = new FormData();
    formData.append('action', 'toggle_menu_page_status');
    formData.append('id', id);
    formData.append('status', newStatus);

    btn.disabled = true;
    fetch('add-menu-page.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.success) {
            if (data.status === 'show') {
                btn.className = 'btn btn-sm badge-status badge-show border-0';
                btn.innerHTML = '<i class="fas fa-check me-1"></i> Show';
                btn.setAttribute('onclick', `toggleInsideMenuStatus(${id}, 'hide', this)`);
            } else {
                btn.className = 'btn btn-sm badge-status badge-hide border-0';
                btn.innerHTML = '<i class="fas fa-times me-1"></i> Hide';
                btn.setAttribute('onclick', `toggleInsideMenuStatus(${id}, 'show', this)`);
            }
        } else {
            alert('Error updating status: ' + (data.error || 'Unknown error'));
        }
    })
        .catch(err => {
            btn.disabled = false;
            alert('Server request failed.');
        });
}

// ---------- AJAX Previous / Next Category Stepper + Table Pagination ----------
const INITIAL_SELECTED_ID = <?php echo (int)$selectedId; ?>;
const INITIAL_PAGE = <?php echo (int)$currentPage; ?>;
const INITIAL_TOTAL_PAGES = <?php echo (int)$totalPages; ?>;
const INITIAL_PER_PAGE = <?php echo (int)$perPage; ?>;
let activeSelectedId = INITIAL_SELECTED_ID;
let currentListPage = INITIAL_PAGE;
let isLoadingCategory = false;

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function setBannerSlot(slotNum, imgUrl, title, url, order) {
    const prvImg = document.getElementById('prvInsideImg' + slotNum);
    const phDiv = document.getElementById('phInsideImg' + slotNum);
    const wrap = document.getElementById('bannerCol' + slotNum + 'Wrap');
    const urlInput = document.querySelector(`input[name="desktop_menu_url_${slotNum}"]`);
    const orderInput = document.querySelector(`input[name="desktop_menu_order_${slotNum}"]`);
    const titleInput = document.querySelector(`input[name="desktop_menu_title_${slotNum}"]`);
    const fileName = slotNum === 1 ? 'desktop_menu_image' : `desktop_menu_image_${slotNum}`;
    const fileInput = document.querySelector(`input[name="${fileName}"]`);

    if (prvImg) {
        if (imgUrl) {
            prvImg.src = imgUrl;
            prvImg.style.display = 'block';
            if (phDiv) phDiv.style.display = 'none';
        } else {
            prvImg.removeAttribute('src');
            prvImg.style.display = 'none';
            if (phDiv) phDiv.style.display = '';
        }
    }
    if (fileInput) fileInput.value = '';
    if (urlInput) urlInput.value = url || '';
    if (orderInput) orderInput.value = order || slotNum;
    if (titleInput) titleInput.value = title || '';

    // Sync remove checkbox visibility
    if (wrap) {
        let chk = document.getElementById('remImg' + slotNum);
        const chkWrap = chk ? chk.closest('.form-check') : null;
        if (imgUrl) {
            if (chk) {
                chk.checked = false;
                if (chkWrap) chkWrap.style.display = '';
            } else {
                const box = wrap.querySelector('.banner-preview-box');
                if (box) {
                    const div = document.createElement('div');
                    div.className = 'form-check mb-2';
                    div.innerHTML = `<input class="form-check-input" type="checkbox" name="remove_image_${slotNum}" value="1" id="remImg${slotNum}">
                        <label class="form-check-label text-danger small fw-semibold" for="remImg${slotNum}">Delete Banner ${slotNum}</label>`;
                    box.insertAdjacentElement('afterend', div);
                }
            }
        } else if (chkWrap) {
            chkWrap.style.display = 'none';
            if (chk) chk.checked = false;
        }
    }
}

function populateSelectOptions(selectEl, placeholder, items, selectedVal) {
    if (!selectEl) return;
    selectEl.innerHTML = `<option value="">${placeholder}</option>`;
    if (Array.isArray(items) && items.length > 0) {
        items.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.id;
            opt.textContent = item.name;
            if (Number(item.id) === Number(selectedVal)) opt.selected = true;
            selectEl.appendChild(opt);
        });
        selectEl.disabled = false;
    } else {
        selectEl.disabled = true;
    }
}

function renderHeroStepper(prevCat, nextCat) {
    const wrap = document.getElementById('heroStepperWrap');
    if (!wrap) return;
    let html = '';
    if (prevCat) {
        html += `<button type="button" class="stepper-nav-btn" data-cat-id="${prevCat.id}" onclick="loadCategoryAjax(${prevCat.id})" title="Previous: ${escapeHtml(prevCat.name)}">
            <i class="fas fa-chevron-left"></i> Previous
        </button>`;
    }
    if (nextCat) {
        html += `<button type="button" class="stepper-nav-btn" data-cat-id="${nextCat.id}" onclick="loadCategoryAjax(${nextCat.id})" title="Next: ${escapeHtml(nextCat.name)}">
            Next <i class="fas fa-chevron-right"></i>
        </button>`;
    }
    wrap.innerHTML = html;
}

function updateActiveTableRow(catId) {
    document.querySelectorAll('#insideMenuTableBody tr[data-row-id]').forEach(tr => {
        const isActive = Number(tr.getAttribute('data-row-id')) === Number(catId);
        tr.classList.toggle('table-primary', isActive);
    });
}

function handleTableEditClick(ev, catId) {
    const form = document.getElementById('menuSettingsForm');
    if (!form) return true; // No editor mounted yet — allow normal navigation
    ev.preventDefault();
    loadCategoryAjax(catId, true, true);
    return false;
}

function loadCategoryAjax(catId, pushHistory = true, scrollTop = false) {
    if (!catId || isLoadingCategory) return;
    const form = document.getElementById('menuSettingsForm');
    if (!form) {
        window.location.href = 'add-menu-page.php?category_id=' + catId;
        return;
    }

    isLoadingCategory = true;
    const hero = document.getElementById('heroBanner');
    if (hero) hero.style.opacity = '0.65';
    document.querySelectorAll('#heroStepperWrap button').forEach(b => b.disabled = true);

    fetch('add-menu-page.php?ajax_category=1&category_id=' + encodeURIComponent(catId), { cache: 'no-store' })
        .then(r => r.json())
        .then(data => {
            if (!data || !data.success || !data.category) {
                throw new Error(data?.error || 'Failed to load category');
            }
            const c = data.category;
            activeSelectedId = c.id;

            // Update Hero Banner
            const avatarWrap = document.getElementById('heroAvatarWrap');
            if (avatarWrap) {
                avatarWrap.innerHTML = c.hero_img
                    ? `<img src="${escapeHtml(c.hero_img)}" class="hero-cat-avatar" alt="Cat Avatar" onerror="this.onerror=null;this.src='../frontend/public/default-img.jpg'">`
                    : `<div class="hero-cat-avatar d-flex align-items-center justify-content-center text-primary fs-3"><i class="fas fa-folder"></i></div>`;
            }
            const titleEl = document.getElementById('heroTitle');
            if (titleEl) titleEl.textContent = c.desktop_menu_title || c.name;
            const lvlEl = document.getElementById('heroLevelBadge');
            if (lvlEl) lvlEl.textContent = 'Level ' + c.level;
            const statusEl = document.getElementById('heroStatusBadge');
            if (statusEl) {
                const isShow = c.desktop_menu_status === 'show';
                statusEl.className = 'badge bg-' + (isShow ? 'success' : 'danger');
                statusEl.textContent = isShow ? 'Navbar: Active' : 'Navbar: Hidden';
            }
            const metaEl = document.getElementById('heroMetaLine');
            if (metaEl) {
                let pathHtml = '';
                if (Array.isArray(data.ancestors) && data.ancestors.length > 0) {
                    pathHtml = ' &bull; Path: ' + data.ancestors.map(a => `<span>${escapeHtml(a.name)} &rsaquo; </span>`).join('') + `<strong>${escapeHtml(c.name)}</strong>`;
                }
                metaEl.innerHTML = `Catalog Original: <strong>${escapeHtml(c.name)}</strong>${pathHtml} &bull; Slug: <code>${escapeHtml(c.slug)}</code>`;
            }
            renderHeroStepper(data.prevCat, data.nextCat);

            // Sync cascading dropdowns
            if (mainSel) mainSel.value = data.mainId || '';
            populateSelectOptions(subSel, '— Optional: Sub Category —', data.subCategories, data.subId);
            populateSelectOptions(subSubSel, '— Optional: Sub-Sub Category —', data.subSubCategories, data.subSubId);
            if (configureBtn) configureBtn.disabled = false;

            // Update Form Inputs
            const hidId = document.getElementById('hiddenCategoryId');
            if (hidId) hidId.value = c.id;
            const nameInput = form.querySelector('input[name="name"]');
            if (nameInput) {
                nameInput.value = c.desktop_menu_title || c.name;
                nameInput.placeholder = 'e.g. ' + c.name;
            }
            const urlInput = form.querySelector('input[name="custom_url"]');
            if (urlInput) {
                urlInput.value = c.current_url || c.default_url;
                urlInput.placeholder = c.default_url;
            }
            const ordInput = form.querySelector('input[name="desktop_menu_order"]');
            if (ordInput) ordInput.value = c.desktop_menu_order || 0;
            const stSelect = form.querySelector('select[name="desktop_menu_status"]');
            if (stSelect) stSelect.value = c.desktop_menu_status === 'hide' ? 'hide' : 'show';

            // Update Showcase Banner Slots
            setBannerSlot(1, c.desktop_menu_image, c.desktop_menu_title_1, c.desktop_menu_url_1, c.desktop_menu_order_1 || 1);
            setBannerSlot(2, c.desktop_menu_image_2, c.desktop_menu_title_2, c.desktop_menu_url_2, c.desktop_menu_order_2 || 2);

            // Update Layout Design Radio
            if (c.desktop_menu_design) {
                const rad = form.querySelector(`input[name="desktop_menu_design"][value="${c.desktop_menu_design}"]`);
                if (rad) rad.checked = true;
            }

            // Update Live Preview
            const prevCols = document.getElementById('megaPreviewCols');
            if (prevCols) {
                const subs = (data.subCategories && data.subCategories.length)
                    ? data.subCategories
                    : ((data.subSubCategories && data.subSubCategories.length)
                        ? data.subSubCategories
                        : [{ name: 'Popular Products' }, { name: 'Trending Collections' }, { name: 'Custom Branding' }]);
                prevCols.innerHTML = subs.slice(0, 3).map(ps => `
                    <div>
                        <div class="fw-bold text-dark small mb-2 border-bottom pb-1">${escapeHtml(ps.name)}</div>
                        <div class="text-muted small mb-1">&bull; Standard Item A</div>
                        <div class="text-muted small mb-1">&bull; Premium Item B <span class="badge bg-danger" style="font-size:8px;">New</span></div>
                        <div class="text-muted small">&bull; Eco-friendly Item C</div>
                    </div>`).join('');
            }
            const prevShow = document.getElementById('megaPreviewShowcase');
            if (prevShow) {
                prevShow.innerHTML = c.desktop_menu_image
                    ? `<img src="${escapeHtml(c.desktop_menu_image)}" style="max-height:120px;max-width:100%;object-fit:contain;border-radius:6px;" alt="Banner 1">
                       <div class="badge bg-danger w-100 py-1" style="font-size:11px;">${escapeHtml(c.desktop_menu_title_1 || c.desktop_menu_title || c.name)}</div>`
                    : `<div class="text-muted small text-center p-3"><i class="fas fa-image fs-3 opacity-25 d-block mb-1"></i>No Showcase Banner</div>`;
            }

            // Highlight matching row in table & update browser URL
            updateActiveTableRow(c.id);
            if (pushHistory && window.history && window.history.pushState) {
                const u = new URL(window.location.href);
                u.searchParams.set('category_id', c.id);
                window.history.pushState({ category_id: c.id }, '', u.toString());
            }
            if (scrollTop && hero) {
                hero.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        })
        .catch(err => {
            alert('Error loading category: ' + (err.message || 'Server error'));
        })
        .finally(() => {
            isLoadingCategory = false;
            if (hero) hero.style.opacity = '1';
            document.querySelectorAll('#heroStepperWrap button').forEach(b => b.disabled = false);
        });
}

window.addEventListener('popstate', function (e) {
    const urlId = new URLSearchParams(window.location.search).get('category_id');
    const targetId = (e.state && e.state.category_id) ? e.state.category_id : (urlId ? Number(urlId) : 0);
    if (targetId && document.getElementById('menuSettingsForm')) {
        loadCategoryAjax(targetId, false);
    }
});

function renderPaginationControls(page, totalPages, total, perPage) {
    const ul = document.getElementById('insideMenuPagination');
    const summary = document.getElementById('paginationSummary');
    const label = document.getElementById('paginationPageLabel');
    const totalBadge = document.getElementById('insideMenusTotalBadge');

    if (totalBadge) totalBadge.textContent = total + ' Total';
    if (label) label.textContent = `Page ${page} of ${totalPages}`;
    if (summary) {
        const start = total > 0 ? ((page - 1) * perPage + 1) : 0;
        const end = Math.min(total, page * perPage);
        summary.textContent = `Showing ${start}–${end} of ${total}`;
    }
    if (!ul) return;

    if (totalPages <= 1) {
        ul.innerHTML = '';
        return;
    }

    const pages = [];
    const addPage = (p) => { if (!pages.includes(p)) pages.push(p); };
    addPage(1);
    for (let i = Math.max(2, page - 2); i <= Math.min(totalPages - 1, page + 2); i++) addPage(i);
    if (totalPages > 1) addPage(totalPages);
    pages.sort((a, b) => a - b);

    let html = `<li class="page-item ${page <= 1 ? 'disabled' : ''}">
        <button type="button" class="page-link" onclick="loadMenuListPage(${page - 1})" ${page <= 1 ? 'disabled' : ''}>
            <i class="fas fa-chevron-left"></i> Prev
        </button>
    </li>`;

    let prev = 0;
    pages.forEach(p => {
        if (prev && p - prev > 1) {
            html += `<li class="page-item disabled"><span class="page-link">&hellip;</span></li>`;
        }
        html += `<li class="page-item ${p === page ? 'active' : ''}">
            <button type="button" class="page-link" onclick="loadMenuListPage(${p})">${p}</button>
        </li>`;
        prev = p;
    });

    html += `<li class="page-item ${page >= totalPages ? 'disabled' : ''}">
        <button type="button" class="page-link" onclick="loadMenuListPage(${page + 1})" ${page >= totalPages ? 'disabled' : ''}>
            Next <i class="fas fa-chevron-right"></i>
        </button>
    </li>`;

    ul.innerHTML = html;
}

function loadMenuListPage(page) {
    if (!page || page < 1) return;
    const tbody = document.getElementById('insideMenuTableBody');
    if (tbody) tbody.style.opacity = '0.5';

    fetch(`add-menu-page.php?ajax_list=1&page=${page}&per_page=${INITIAL_PER_PAGE}`, { cache: 'no-store' })
        .then(r => r.json())
        .then(data => {
            if (!data || !data.success) throw new Error('Failed to load page');
            currentListPage = data.page;

            if (tbody) {
                if (!data.items || data.items.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No inside page category menus found.</td></tr>';
                } else {
                    tbody.innerHTML = data.items.map(item => {
                        const isShow = (item.desktop_menu_status || 'show') === 'show';
                        const isEditing = Number(item.id) === Number(activeSelectedId);
                        const itemUrl = item.custom_url ? item.custom_url : ('/' + String(item.slug || '').replace(/^\/+/, ''));
                        let imgs = [item.desktop_menu_image, item.desktop_menu_image_2, item.desktop_menu_image_3].filter(Boolean);
                        if (!imgs.length && item.image) imgs = [item.image];
                        const resolveTblImg = (src) => {
                            if (!src) return '';
                            if (/^(https?:)?\/\//i.test(src) || src.startsWith('data:') || src.startsWith('uploads/') || src.startsWith('../')) return src;
                            if (src.startsWith('/')) return '../frontend/public' + src;
                            return src;
                        };
                        const imgHtml = imgs.length
                            ? imgs.map(src => `<img src="${escapeHtml(resolveTblImg(src))}" class="icon-thumb" alt="Banner" onerror="this.onerror=null;this.src='../frontend/public/default-img.jpg'">`).join('')
                            : `<div class="icon-thumb d-flex align-items-center justify-content-center text-muted"><i class="fas fa-image"></i></div>`;
                        const lvlClass = Number(item.level) === 3 ? 'warning' : 'secondary';
                        const designLbl = (item.desktop_menu_design || 'design1');
                        const designCap = designLbl.charAt(0).toUpperCase() + designLbl.slice(1);

                        return `<tr data-row-id="${item.id}" class="${isEditing ? 'table-primary' : ''}">
                            <td><div class="d-flex align-items-center gap-1">${imgHtml}</div></td>
                            <td>
                                <div class="fw-bold text-dark">${escapeHtml(item.desktop_menu_title || item.name)}</div>
                                <span class="badge bg-${lvlClass} text-dark" style="font-size:10px">Level ${item.level}</span>
                            </td>
                            <td><small class="text-muted fw-semibold">${escapeHtml(item.parent_name || '—')}</small></td>
                            <td><span class="badge bg-light text-primary border">${escapeHtml(designCap)}</span></td>
                            <td><span class="badge bg-secondary">${Number(item.desktop_menu_order || 0)}</span></td>
                            <td>
                                <button type="button" class="btn btn-sm badge-status ${isShow ? 'badge-show' : 'badge-hide'} border-0"
                                    onclick="toggleInsideMenuStatus(${item.id}, '${isShow ? 'hide' : 'show'}', this)">
                                    <i class="fas ${isShow ? 'fa-check' : 'fa-times'} me-1"></i>
                                    ${isShow ? 'Show' : 'Hide'}
                                </button>
                            </td>
                            <td><small class="text-muted text-truncate d-inline-block" style="max-width:180px" title="${escapeHtml(itemUrl)}"><code>${escapeHtml(itemUrl)}</code></small></td>
                            <td class="text-end">
                                <a href="add-menu-page.php?category_id=${item.id}" class="btn btn-sm btn-outline-primary" onclick="return handleTableEditClick(event, ${item.id})">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </a>
                            </td>
                        </tr>`;
                    }).join('');
                }
            }

            renderPaginationControls(data.page, data.total_pages, data.total, data.per_page);
            const u = new URL(window.location.href);
            u.searchParams.set('page', data.page);
            if (window.history && window.history.replaceState) {
                window.history.replaceState({ category_id: activeSelectedId, page: data.page }, '', u.toString());
            }
        })
        .catch(() => {
            alert('Failed to load table page.');
        })
        .finally(() => {
            if (tbody) tbody.style.opacity = '1';
        });
}

document.addEventListener('DOMContentLoaded', function () {
    renderPaginationControls(INITIAL_PAGE, INITIAL_TOTAL_PAGES, <?php echo (int)$totalInsideMenus; ?>, INITIAL_PER_PAGE);
});
</script>
</body>
</html>
