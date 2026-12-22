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

$database = new Database();
$conn = $database->getConnection();
$controller = new CategoryController();

$error   = '';
$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

// -------------------------------------------------------------
// AJAX API ENDPOINTS
// -------------------------------------------------------------
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    // Toggle Desktop / Mobile Home Show
    if ($action === 'toggle_home_show') {
        $catId = (int)($_POST['id'] ?? 0);
        $device = $_POST['device'] ?? 'desktop'; // desktop or mobile
        $col = ($device === 'mobile') ? 'mobile_home_show' : 'desktop_home_show';
        $newVal = (isset($_POST['show']) && $_POST['show'] === 'yes') ? 'yes' : 'no';

        if ($catId > 0) {
            $stmt = $conn->prepare("UPDATE categories SET `{$col}` = ? WHERE id = ?");
            $stmt->bind_param("si", $newVal, $catId);
            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'value' => $newVal,
                    'device' => $device,
                    'message' => ucfirst($device) . ' home page display updated to ' . strtoupper($newVal)
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
        }
        exit;
    }

    // Update Home Sort Order
    if ($action === 'update_home_order') {
        $catId = (int)($_POST['id'] ?? 0);
        $device = $_POST['device'] ?? 'desktop';
        $order = (int)($_POST['order'] ?? 0);
        $col = ($device === 'mobile') ? 'mobile_home_order' : 'desktop_home_order';

        if ($catId > 0) {
            $stmt = $conn->prepare("UPDATE categories SET `{$col}` = ? WHERE id = ?");
            $stmt->bind_param("ii", $order, $catId);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'order' => $order]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
        }
        exit;
    }

    // Update Home Design
    if ($action === 'update_home_design') {
        $catId = (int)($_POST['id'] ?? 0);
        $device = $_POST['device'] ?? 'desktop';
        $design = $_POST['design'] ?? 'home_design_1';
        $col = ($device === 'mobile') ? 'mobile_home_design' : 'desktop_home_design';

        if ($catId > 0 && in_array($design, ['home_design_1','home_design_2','home_design_3','home_design_4'])) {
            $stmt = $conn->prepare("UPDATE categories SET `{$col}` = ? WHERE id = ?");
            $stmt->bind_param("si", $design, $catId);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'design' => $design]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
        }
        exit;
    }

    // Update Mobile Format (4, 6, 8)
    if ($action === 'update_mobile_format') {
        $catId = (int)($_POST['id'] ?? 0);
        $format = $_POST['format'] ?? '4';
        if ($catId > 0 && in_array($format, ['4','6','8'])) {
            $stmt = $conn->prepare("UPDATE categories SET mobile_home_format = ? WHERE id = ?");
            $stmt->bind_param("si", $format, $catId);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'format' => $format]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
        }
        exit;
    }

    // Search Products for Extra Products Assignment
    if ($action === 'search_products') {
        $q = trim($_POST['q'] ?? '');
        $limit = 20;
        if (!empty($q)) {
            $like = "%{$q}%";
            $isNum = is_numeric($q) ? (int)$q : 0;
            $pSql = "SELECT id, name, sku, price, offer_price, thumbnail_image FROM products 
                     WHERE status = 'active' AND (name LIKE ? OR sku LIKE ? OR id = ?) 
                     ORDER BY (name LIKE ?) DESC, id DESC LIMIT ?";
            $stmt = $conn->prepare($pSql);
            $startLike = "{$q}%";
            $stmt->bind_param("ssisi", $like, $like, $isNum, $startLike, $limit);
        } else {
            $pSql = "SELECT id, name, sku, price, offer_price, thumbnail_image FROM products WHERE status = 'active' ORDER BY id DESC LIMIT ?";
            $stmt = $conn->prepare($pSql);
            $stmt->bind_param("i", $limit);
        }
        $stmt->execute();
        $prods = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'data' => $prods]);
        exit;
    }

    // Save Extra Products ("extra product ke liye")
    if ($action === 'save_extra_products') {
        $catId = (int)($_POST['category_id'] ?? 0);
        $rawIds = $_POST['product_ids'] ?? [];
        $pIds = [];
        if (is_array($rawIds)) {
            $pIds = array_filter(array_map('intval', $rawIds));
        } elseif (is_string($rawIds)) {
            $pIds = array_filter(array_map('intval', explode(',', $rawIds)));
        }
        $pIdsStr = !empty($pIds) ? implode(',', $pIds) : null;

        if ($catId > 0) {
            $stmt = $conn->prepare("UPDATE categories SET home_featured_product_ids = ? WHERE id = ?");
            $stmt->bind_param("si", $pIdsStr, $catId);
            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'count' => count($pIds),
                    'product_ids' => $pIdsStr,
                    'message' => count($pIds) . ' extra products saved for homepage showcase!'
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
        }
        exit;
    }

    // Get Extra Products Details for a Category
    if ($action === 'get_extra_products') {
        $catId = (int)($_POST['category_id'] ?? 0);
        if ($catId > 0) {
            $res = $conn->query("SELECT home_featured_product_ids FROM categories WHERE id = $catId");
            $row = $res ? $res->fetch_assoc() : null;
            $rawIds = $row['home_featured_product_ids'] ?? '';
            $ids = array_filter(array_map('intval', explode(',', $rawIds)));
            $products = [];
            if (!empty($ids)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $pSql = "SELECT id, name, sku, price, offer_price, thumbnail_image FROM products 
                         WHERE id IN ($placeholders) 
                         ORDER BY FIELD(id, " . implode(',', $ids) . ")";
                $stmt = $conn->prepare($pSql);
                $types = str_repeat('i', count($ids));
                $stmt->bind_param($types, ...$ids);
                $stmt->execute();
                $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            }
            echo json_encode(['success' => true, 'data' => $products, 'ids' => $rawIds]);
            exit;
        }
    }
}

// -------------------------------------------------------------
// FETCH ALL CATEGORIES FOR HOME PAGE DASHBOARD
// -------------------------------------------------------------
$allCatsSql = "SELECT c.*, p.name as parent_name,
               (SELECT COUNT(*) FROM products pr WHERE pr.category_id = c.id AND pr.status = 'active') as catalog_product_count
               FROM categories c 
               LEFT JOIN categories p ON c.parent_id = p.id 
               ORDER BY c.level ASC, 
                        CASE WHEN c.desktop_home_order > 0 THEN c.desktop_home_order ELSE 9999 END ASC, 
                        c.name ASC";
$allCatsRes = $conn->query($allCatsSql);
$categories = [];
$desktopHomeCount = 0;
$mobileHomeCount = 0;
$extraProductsCount = 0;

if ($allCatsRes) {
    while ($row = $allCatsRes->fetch_assoc()) {
        $categories[] = $row;
        if (($row['desktop_home_show'] ?? 'no') === 'yes') $desktopHomeCount++;
        if (($row['mobile_home_show'] ?? 'no') === 'yes') $mobileHomeCount++;
        if (!empty($row['home_featured_product_ids'])) {
            $extraProductsCount += count(explode(',', $row['home_featured_product_ids']));
        }
    }
}

$activeTab = $_GET['tab'] ?? 'desktop';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Home Page Categories | PrintMont Admin</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="css/header-admin-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="js/settings.js"></script>

    <style>
        /* Base page styling matching pages-clients-2.html */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
            background-color: #f5f7fb !important;
            color: #495057;
        }
        .content {
            background-color: #f5f7fb;
        }
        .card {
            border: 0;
            box-shadow: 0 0 .875rem 0 rgba(33,37,41,.05);
            border-radius: .35rem;
            margin-bottom: 1.5rem;
            background: #fff;
        }
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #edf2f9;
            padding: 1rem 1.25rem;
        }
        .card-title {
            font-size: .95rem;
            font-weight: 600;
            color: #343a40;
            margin-bottom: 0;
        }
        .card-actions a {
            color: #6c757d;
            text-decoration: none;
            padding: 0 .25rem;
        }
        .card-actions a:hover {
            color: #0A54A0;
        }

        /* Nav Pills matching AdminKit */
        .nav-pills .nav-link {
            font-weight: 500;
            color: #495057;
            border-radius: .25rem;
            padding: .5rem 1rem;
            font-size: .875rem;
        }
        .nav-pills .nav-link.active {
            background-color: #0A54A0;
            color: #fff;
            font-weight: 600;
        }

        /* Table styling matching pages-clients-2.html */
        .table-clients th {
            font-size: .75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .03em;
            color: #939ba2;
            border-top: 0;
            border-bottom: 1px solid #edf2f9;
            padding: .75rem 1rem;
            background: #fff;
        }
        .table-clients td {
            padding: .75rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f4f8;
            font-size: .875rem;
        }
        .table-clients tbody tr {
            cursor: pointer;
            transition: background-color .15s ease-in-out;
        }
        .table-clients tbody tr:hover {
            background-color: #f8fafc;
        }
        .table-clients tbody tr.table-active-row {
            background-color: #e8f1fb !important;
            border-left: 3px solid #0A54A0;
        }

        /* Category Thumbnails & Avatars */
        .cat-avatar {
            width: 34px;
            height: 34px;
            border-radius: 6px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .cat-avatar-lg {
            width: 68px;
            height: 68px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid #e2e8f0;
            background: #f8fafc;
        }

        /* Badges */
        .badge-soft-primary { background-color: #e0f2fe; color: #0284c7; }
        .badge-soft-success { background-color: #dcfce7; color: #15803d; }
        .badge-soft-warning { background-color: #fef3c7; color: #b45309; }
        .badge-soft-info { background-color: #e0f2fe; color: #0284c7; }
        .badge-soft-secondary { background-color: #f1f5f9; color: #64748b; }

        /* KPI Cards */
        .kpi-card {
            background: #fff;
            border-radius: .35rem;
            padding: 1.1rem 1.25rem;
            box-shadow: 0 0 .875rem 0 rgba(33,37,41,.05);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .kpi-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        /* Sticky Inspector Panel */
        .inspector-panel {
            position: -webkit-sticky;
            position: sticky;
            top: 1.5rem;
            z-index: 10;
        }

        /* Layout Wireframe Mockup Preview */
        .mockup-preview-card {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 12px;
            margin-top: 10px;
            font-size: 11px;
        }
        .mockup-grid-box {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px;
            text-align: center;
            color: #64748b;
            font-size: 10px;
        }

        /* Timeline in Inspector (AdminKit native) */
        .timeline {
            list-style: none;
            padding-left: 0;
            position: relative;
        }
        .timeline:before {
            background-color: #edf2f9;
            bottom: 0;
            content: " ";
            left: 9px;
            position: absolute;
            top: 0;
            width: 2px;
        }
        .timeline-item {
            margin-bottom: 1rem;
            position: relative;
            padding-left: 26px;
        }
        .timeline-item:before {
            background: #fff;
            border: 3px solid #0A54A0;
            border-radius: 50%;
            content: " ";
            height: 16px;
            left: 2px;
            position: absolute;
            top: 2px;
            width: 16px;
        }

        /* Chips for modal */
        .extra-product-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 20px;
            font-size: 12px;
            margin: 2px;
        }
        .extra-product-chip img {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            object-fit: cover;
        }
        .extra-product-chip .remove-p {
            cursor: pointer;
            color: #ef4444;
            font-weight: bold;
        }

        /* Filter Toolbar */
        .filter-toolbar {
            background: #fdfdfd;
            border-bottom: 1px solid #edf2f9;
            padding: .75rem 1.25rem;
        }

        /* Custom switch toggle */
        .form-check-input:checked {
            background-color: #0A54A0;
            border-color: #0A54A0;
        }

        .cat-order-input {
            width: 68px;
            text-align: center;
            font-weight: 600;
            font-size: .85rem;
            padding: .25rem .4rem;
        }

        /* ==================================================================
           MOBILE / TABLET RESPONSIVE (theme-matched: #0A54A0 brand blue)
           ================================================================== */
        @media (max-width: 991.98px) {
            /* Sticky inspector only makes sense beside the table on desktop;
               on mobile the master list and inspector stack vertically. */
            .inspector-panel {
                position: static;
                top: auto;
            }

            /* Page header actions wrap and go full-width so buttons never clip */
            .btn.btn-sm {
                font-size: .8rem;
            }

            /* Nav pills (tab switcher): horizontal scroll instead of wrapping
               into a cramped multi-line block on narrow screens */
            #homeCatTabs {
                flex-wrap: nowrap;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                padding-bottom: 4px;
            }
            #homeCatTabs::-webkit-scrollbar { height: 0; }
            #homeCatTabs .nav-item {
                flex-shrink: 0;
            }
            .nav-pills .nav-link {
                font-size: .8rem;
                padding: .5rem .75rem;
                white-space: nowrap;
            }

            /* KPI cards: tighter padding, smaller icon box so 2-per-row stays comfortable */
            .kpi-card {
                padding: .85rem 1rem;
                gap: .75rem;
            }
            .kpi-icon-box {
                width: 38px;
                height: 38px;
                font-size: 1rem;
            }
            .kpi-card .fs-5 {
                font-size: 1rem !important;
            }

            /* Table: compact padding + smaller text so the scrollable area
               shows more at once; table-responsive (already on the wrapper)
               handles the horizontal scroll itself. */
            .table-clients th {
                padding: .6rem .65rem;
                font-size: .65rem;
                white-space: nowrap;
            }
            .table-clients td {
                padding: .6rem .65rem;
                font-size: .8rem;
            }
            .cat-avatar {
                width: 28px;
                height: 28px;
            }
            .cat-order-input {
                width: 56px;
                font-size: .8rem;
            }

            /* Filter toolbar stacks its search/level/status controls full-width */
            .filter-toolbar .row > div {
                margin-bottom: 6px;
            }
            .filter-toolbar .row > div:last-child {
                margin-bottom: 0;
            }

            /* Card body padding trimmed so the table isn't squeezed further */
            .card-body.p-0 .table-responsive {
                margin: 0;
            }
        }

        @media (max-width: 575.98px) {
            h1.h3 {
                font-size: 1.15rem;
            }
            .kpi-card {
                flex-direction: row;
                padding: .7rem .85rem;
            }
            .card-header {
                padding: .85rem 1rem;
            }
            .filter-toolbar {
                padding: .6rem .85rem;
            }
            /* Extra-products modal goes near full-screen on phones */
            #extraProductsModal .modal-dialog {
                margin: .5rem;
                max-width: calc(100% - 1rem);
            }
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

                <!-- Page Header Title (Matching pages-clients-2.html) -->
                <div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h1 class="h3 d-inline align-middle fw-bold text-dark">Home Page Categories</h1>
                        <span class="badge bg-primary ms-2">
                            <i class="align-middle me-1" data-feather="home"></i> Desktop &amp; Mobile Builder
                        </span>
                        <p class="text-muted small mt-1 mb-0">
                            Configure which categories appear on the Home Page, select layout designs (4 Types), mobile display formats (4/6/8), and assign extra featured showcase products.
                        </p>
                        <p class="text-warning small mt-1 mb-0">
                            <i class="fas fa-circle-info me-1"></i>
                            Only <strong>Main (Level 1)</strong> categories can appear on the homepage strip. Sub &amp; Sub-sub categories are listed below for reference only — their "Home Show" toggle is disabled.
                        </p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="add-main-category.php" class="btn btn-primary btn-sm">
                            <i class="align-middle me-1" data-feather="plus"></i> Add Category
                        </a>
                        <a href="view-categories.php" class="btn btn-outline-secondary btn-sm">
                            <i class="align-middle me-1" data-feather="list"></i> All Categories
                        </a>
                        <a href="http://localhost:5174/" target="_blank" class="btn btn-outline-info btn-sm">
                            <i class="align-middle me-1" data-feather="external-link"></i> Live Website
                        </a>
                    </div>
                </div>

                <!-- Module Navigation Pills (7 items of Manage Categories) -->
                <!-- KPI Metric Cards (Matching AdminKit metrics) -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="kpi-card">
                            <div class="kpi-icon-box bg-primary-subtle text-primary">
                                <i class="fas fa-desktop"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold">Desktop Home Live</div>
                                <div class="fs-5 fw-bold text-dark"><span id="desktopHomeCountVal"><?php echo $desktopHomeCount; ?></span> Categories</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-card">
                            <div class="kpi-icon-box bg-success-subtle text-success">
                                <i class="fas fa-mobile-screen"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold">Mobile Home Live</div>
                                <div class="fs-5 fw-bold text-dark"><span id="mobileHomeCountVal"><?php echo $mobileHomeCount; ?></span> Categories</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-card">
                            <div class="kpi-icon-box bg-warning-subtle text-warning">
                                <i class="fas fa-star"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold">Extra Products Attached</div>
                                <div class="fs-5 fw-bold text-dark"><?php echo $extraProductsCount; ?> Products</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="kpi-card">
                            <div class="kpi-icon-box bg-info-subtle text-info">
                                <i class="fas fa-layer-group"></i>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold">Total Categories</div>
                                <div class="fs-5 fw-bold text-dark"><?php echo count($categories); ?> Items</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NAVIGATION TABS -->
                <ul class="nav nav-pills mb-3" id="homeCatTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-bold px-3 py-2" id="desktop-tab" data-bs-toggle="tab" data-bs-target="#desktopTabPane" type="button">
                            <i class="align-middle me-1" data-feather="monitor"></i> 1. Desktop Home Categories (<span id="desktopTabCount"><?php echo $desktopHomeCount; ?></span>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-bold px-3 py-2" id="mobile-tab" data-bs-toggle="tab" data-bs-target="#mobileTabPane" type="button">
                            <i class="align-middle me-1" data-feather="smartphone"></i> 2. Mobile Home Categories (<span id="mobileTabCount"><?php echo $mobileHomeCount; ?></span>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-bold px-3 py-2" id="extra-tab" data-bs-toggle="tab" data-bs-target="#extraTabPane" type="button">
                            <i class="align-middle me-1" data-feather="star"></i> 3. Extra Product Assignment ("extra product ke liye")
                        </button>
                    </li>
                </ul>

                <!-- TAB CONTENT -->
                <div class="tab-content" id="homeCatTabContent">

                    <!-- ============================================================== -->
                    <!-- TAB 1: DESKTOP HOME CATEGORIES (MASTER-DETAIL SPLIT LAYOUT)     -->
                    <!-- ============================================================== -->
                    <div class="tab-pane fade show active" id="desktopTabPane" role="tabpanel">
                        <div class="row">
                            
                            <!-- MASTER LIST (col-xl-8) -->
                            <div class="col-xl-8 col-lg-7">
                                <div class="card">
                                    <div class="card-header pb-0">
                                        <div class="card-actions float-end">
                                            <div class="dropdown position-relative">
                                                <a href="#" data-bs-toggle="dropdown" data-bs-display="static">
                                                    <i class="align-middle" data-feather="more-horizontal"></i>
                                                </a>
                                                <div class="dropdown-menu dropdown-menu-end">
                                                    <a class="dropdown-item" href="javascript:void(0)" onclick="resetFilters('desk')">
                                                        <i class="align-middle me-1" data-feather="rotate-ccw"></i> Reset Filters
                                                    </a>
                                                    <a class="dropdown-item" href="javascript:void(0)" onclick="location.reload()">
                                                        <i class="align-middle me-1" data-feather="refresh-cw"></i> Refresh Data
                                                    </a>
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item" href="http://localhost:5174/" target="_blank">
                                                        <i class="align-middle me-1" data-feather="external-link"></i> Open Frontend Home
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <h5 class="card-title mb-0">Desktop Home Categories</h5>
                                        <p class="text-muted small mt-1 mb-0">Click any category row to inspect details and live preview on the right panel.</p>
                                    </div>

                                    <!-- Filter Toolbar matching AdminKit -->
                                    <div class="filter-toolbar">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-5">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                                                    <input type="text" id="deskSearchInput" class="form-control border-start-0" 
                                                           placeholder="Search category, slug, or parent..." onkeyup="filterCategoriesTable('desk')">
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <select id="deskLevelFilter" class="form-select form-select-sm" onchange="filterCategoriesTable('desk')">
                                                    <option value="">All Levels</option>
                                                    <option value="1">Level 1 (Main)</option>
                                                    <option value="2">Level 2 (Sub)</option>
                                                    <option value="3">Level 3 (Sub-Sub)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <select id="deskStatusFilter" class="form-select form-select-sm" onchange="filterCategoriesTable('desk')">
                                                    <option value="">All Statuses</option>
                                                    <option value="show">Live on Desktop Home</option>
                                                    <option value="hide">Hidden from Home</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Table Body (matching pages-clients-2.html) -->
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-hover table-striped table-clients mb-0" id="deskTable">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 48px;">#</th>
                                                        <th>Category &amp; Hierarchy</th>
                                                        <th style="width: 140px;">Home Show</th>
                                                        <th style="width: 90px;">Order</th>
                                                        <th style="width: 160px;">View Design</th>
                                                        <th style="width: 110px;">Extra</th>
                                                        <th class="text-end" style="width: 70px;">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($categories as $index => $cat):
                                                        $isDeskShow = ($cat['desktop_home_show'] ?? 'no') === 'yes';
                                                        $deskDesign = $cat['desktop_home_design'] ?: 'home_design_1';
                                                        $img = $cat['desktop_image'] ?: ($cat['image'] ?: 'img/placeholder.png');
                                                        $extraIds = array_filter(explode(',', $cat['home_featured_product_ids'] ?? ''));
                                                        $extraCount = count($extraIds);
                                                        $isMainCat = (int)$cat['level'] === 1;
                                                    ?>
                                                        <tr id="row_desk_<?php echo $cat['id']; ?>"
                                                            class="category-row-clickable <?php echo $index === 0 ? 'table-active-row' : ''; ?> <?php echo $isMainCat ? '' : 'opacity-75'; ?>"
                                                            data-id="<?php echo $cat['id']; ?>"
                                                            data-level="<?php echo $cat['level']; ?>"
                                                            data-status="<?php echo $isDeskShow ? 'show' : 'hide'; ?>"
                                                            data-search="<?php echo strtolower(htmlspecialchars($cat['name'] . ' ' . $cat['slug'] . ' ' . ($cat['parent_name'] ?? ''))); ?>"
                                                            onclick="selectCategory(<?php echo $cat['id']; ?>, 'desktop')">
                                                            <td>
                                                                <img src="<?php echo htmlspecialchars($img); ?>" class="cat-avatar" alt="" onerror="this.src='https://placehold.co/34x34?text=CAT'" <?php echo $isMainCat ? '' : 'style="filter: grayscale(60%);"'; ?>>
                                                            </td>
                                                            <td>
                                                                <div class="d-flex align-items-center gap-1">
                                                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($cat['name']); ?></span>
                                                                    <span class="badge <?php echo $cat['level'] == 1 ? 'badge-soft-primary' : ($cat['level'] == 2 ? 'badge-soft-info' : 'badge-soft-secondary'); ?> py-1 px-2" style="font-size: 10px;">
                                                                        L<?php echo $cat['level']; ?>
                                                                    </span>
                                                                </div>
                                                                <div class="small text-muted" style="font-size: 11px;">
                                                                    <?php if (!empty($cat['parent_name'])): ?>
                                                                        <span>&lsaquo; <?php echo htmlspecialchars($cat['parent_name']); ?> &bull;</span>
                                                                    <?php endif; ?>
                                                                    <code><?php echo htmlspecialchars($cat['slug']); ?></code>
                                                                </div>
                                                                <?php if (!$isMainCat): ?>
                                                                    <div class="small text-warning mt-1" style="font-size: 10.5px;">
                                                                        <i class="fas fa-triangle-exclamation me-1"></i>Not eligible for homepage (sub-category)
                                                                    </div>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <div class="form-check form-switch d-inline-flex align-items-center gap-1 mb-0" <?php echo $isMainCat ? '' : 'title="Only main (Level 1) categories can show on the homepage"'; ?>>
                                                                    <input class="form-check-input" type="checkbox" role="switch" id="toggle_desk_<?php echo $cat['id']; ?>"
                                                                           <?php echo $isDeskShow ? 'checked' : ''; ?>
                                                                           <?php echo $isMainCat ? '' : 'disabled'; ?>
                                                                           onchange="toggleHomeShow(<?php echo $cat['id']; ?>, 'desktop', this.checked)">
                                                                    <label class="form-check-label small fw-semibold" for="toggle_desk_<?php echo $cat['id']; ?>">
                                                                        <?php echo $isMainCat ? ($isDeskShow ? '<span class="badge badge-soft-success">Live</span>' : '<span class="badge badge-soft-secondary">Hide</span>') : '<span class="badge badge-soft-secondary">N/A</span>'; ?>
                                                                    </label>
                                                                </div>
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <input type="number" class="form-control form-control-sm cat-order-input"
                                                                       value="<?php echo (int)($cat['desktop_home_order'] ?? 0); ?>" min="0"
                                                                       <?php echo $isMainCat ? '' : 'disabled title="Only main categories are ordered on the homepage"'; ?>
                                                                       onchange="updateHomeOrder(<?php echo $cat['id']; ?>, 'desktop', this.value)">
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <select class="form-select form-select-sm" style="font-size: 11px;"
                                                                        <?php echo $isMainCat ? '' : 'disabled title="Only main categories use a homepage design"'; ?>
                                                                        onchange="updateHomeDesign(<?php echo $cat['id']; ?>, 'desktop', this.value)">
                                                                    <option value="home_design_1" <?php echo $deskDesign === 'home_design_1' ? 'selected' : ''; ?>>Design 1 (Mosaic Grid)</option>
                                                                    <option value="home_design_2" <?php echo $deskDesign === 'home_design_2' ? 'selected' : ''; ?>>Design 2 (Slide Carousel)</option>
                                                                    <option value="home_design_3" <?php echo $deskDesign === 'home_design_3' ? 'selected' : ''; ?>>Design 3 (Product Matrix)</option>
                                                                    <option value="home_design_4" <?php echo $deskDesign === 'home_design_4' ? 'selected' : ''; ?>>Design 4 (Banner Strip)</option>
                                                                </select>
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <button type="button" class="btn btn-xs <?php echo $extraCount > 0 ? 'btn-warning text-dark' : 'btn-outline-secondary'; ?> py-1 px-2" 
                                                                        style="font-size: 11px;" onclick="openExtraProductsModal(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['name']); ?>')">
                                                                    <i class="fas fa-star me-1"></i><?php echo $extraCount; ?> Extra
                                                                </button>
                                                            </td>
                                                            <td class="text-end" onclick="event.stopPropagation()">
                                                                <button type="button" class="btn btn-sm btn-link text-primary p-0 me-1" title="Inspect" onclick="selectCategory(<?php echo $cat['id']; ?>, 'desktop')">
                                                                    <i class="fas fa-eye"></i>
                                                                </button>
                                                                <a href="edit-category.php?id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-link text-muted p-0" title="Edit Settings">
                                                                    <i class="fas fa-cog"></i>
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-top" id="deskPagination">
                                            <small class="text-muted" id="deskPaginationInfo" aria-live="polite"></small>
                                            <nav aria-label="Desktop category pages">
                                                <ul class="pagination pagination-sm mb-0" id="deskPaginationControls"></ul>
                                            </nav>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- DETAIL INSPECTOR PANEL (col-xl-4 matching Angelica Ramos card in pages-clients-2.html) -->
                            <div class="col-xl-4 col-lg-5">
                                <div class="card inspector-panel">
                                    <div class="card-header pb-0">
                                        <div class="card-actions float-end">
                                            <a id="deskInspSiteLink" href="http://localhost:5174/" target="_blank" title="View Category on Website" class="me-1">
                                                <i class="align-middle" data-feather="external-link"></i>
                                            </a>
                                            <a id="deskInspEditLink" href="view-categories.php" title="Edit Category Settings">
                                                <i class="align-middle" data-feather="settings"></i>
                                            </a>
                                        </div>
                                        <h5 class="card-title mb-0" id="deskInspTitle">Category Inspector</h5>
                                    </div>
                                    <div class="card-body">
                                        
                                        <!-- Profile Header Block -->
                                        <div class="row g-0 align-items-center mb-3">
                                            <div class="col-sm-4 col-xl-12 col-xxl-4 text-center">
                                                <img id="deskInspAvatar" src="img/placeholder.png" class="cat-avatar-lg mt-1" alt="Category Avatar" onerror="this.src='https://placehold.co/68x68?text=CAT'">
                                            </div>
                                            <div class="col-sm-8 col-xl-12 col-xxl-8 ps-2 pt-2 pt-xxl-0">
                                                <div class="d-flex align-items-center gap-1 mb-1">
                                                    <h5 class="fw-bold text-dark mb-0" id="deskInspName">-</h5>
                                                    <span id="deskInspLevelBadge" class="badge badge-soft-primary">L1</span>
                                                </div>
                                                <div class="text-muted small mb-1" id="deskInspParentPath">Root Category</div>
                                                <code id="deskInspSlug" class="small">slug-name</code>
                                            </div>
                                        </div>

                                        <!-- Quick Specs Table (matching pages-clients-2.html) -->
                                        <table class="table table-sm mt-2 mb-3">
                                            <tbody>
                                                <tr>
                                                    <th style="width: 45%;">Desktop Display</th>
                                                    <td><span id="deskInspStatusBadge" class="badge badge-soft-success">Live</span></td>
                                                </tr>
                                                <tr>
                                                    <th>Sort Sequence</th>
                                                    <td><strong id="deskInspOrderVal">0</strong> (Top Priority)</td>
                                                </tr>
                                                <tr>
                                                    <th>View Design</th>
                                                    <td><span id="deskInspDesignText" class="fw-semibold text-primary">Design 1 (Mosaic Grid)</span></td>
                                                </tr>
                                                <tr>
                                                    <th>Extra Showcase</th>
                                                    <td>
                                                        <span id="deskInspExtraBadge" class="badge badge-soft-warning">0 Products</span>
                                                        <button type="button" class="btn btn-xs btn-link p-0 ms-1" id="deskInspManageExtraBtn" onclick="">Manage</button>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Catalog Products</th>
                                                    <td><span id="deskInspCatalogCount" class="text-muted">0 items</span></td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        <!-- Interactive Wireframe Layout Preview -->
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="small text-dark">Layout Wireframe Preview</strong>
                                                <span class="badge bg-light text-muted border" id="deskInspWireframeLabel">Mosaic Grid</span>
                                            </div>
                                            <div class="mockup-preview-card" id="deskInspWireframeBox">
                                                <!-- Dynamic wireframe loaded by JS -->
                                            </div>
                                        </div>

                                        <!-- Activity Timeline (matching pages-clients-2.html) -->
                                        <strong class="small text-dark d-block mb-2">Live Session Activity</strong>
                                        <ul class="timeline mt-2 mb-0" id="deskInspTimeline">
                                            <li class="timeline-item">
                                                <strong>Inspector initialized</strong>
                                                <span class="float-end text-muted text-sm">Just now</span>
                                                <p class="small text-muted mb-0">Ready to configure desktop &amp; mobile home category placement.</p>
                                            </li>
                                        </ul>

                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- ============================================================== -->
                    <!-- TAB 2: MOBILE HOME CATEGORIES (MASTER-DETAIL SPLIT LAYOUT)      -->
                    <!-- ============================================================== -->
                    <div class="tab-pane fade" id="mobileTabPane" role="tabpanel">
                        <div class="row">
                            
                            <!-- MASTER LIST (col-xl-8) -->
                            <div class="col-xl-8 col-lg-7">
                                <div class="card">
                                    <div class="card-header pb-0">
                                        <div class="card-actions float-end">
                                            <div class="dropdown position-relative">
                                                <a href="#" data-bs-toggle="dropdown" data-bs-display="static">
                                                    <i class="align-middle" data-feather="more-horizontal"></i>
                                                </a>
                                                <div class="dropdown-menu dropdown-menu-end">
                                                    <a class="dropdown-item" href="javascript:void(0)" onclick="resetFilters('mob')">
                                                        <i class="align-middle me-1" data-feather="rotate-ccw"></i> Reset Filters
                                                    </a>
                                                    <a class="dropdown-item" href="javascript:void(0)" onclick="location.reload()">
                                                        <i class="align-middle me-1" data-feather="refresh-cw"></i> Refresh Data
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <h5 class="card-title mb-0">Mobile Home Categories</h5>
                                        <p class="text-muted small mt-1 mb-0">Manage mobile app/browser layout, format (4/6/8 grid), and sort order.</p>
                                    </div>

                                    <!-- Filter Toolbar -->
                                    <div class="filter-toolbar">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-5">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                                                    <input type="text" id="mobSearchInput" class="form-control border-start-0" 
                                                           placeholder="Search mobile category, slug..." onkeyup="filterCategoriesTable('mob')">
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <select id="mobLevelFilter" class="form-select form-select-sm" onchange="filterCategoriesTable('mob')">
                                                    <option value="">All Levels</option>
                                                    <option value="1">Level 1 (Main)</option>
                                                    <option value="2">Level 2 (Sub)</option>
                                                    <option value="3">Level 3 (Sub-Sub)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <select id="mobStatusFilter" class="form-select form-select-sm" onchange="filterCategoriesTable('mob')">
                                                    <option value="">All Statuses</option>
                                                    <option value="show">Live on Mobile</option>
                                                    <option value="hide">Hidden from Mobile</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Table Body -->
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-hover table-striped table-clients mb-0" id="mobTable">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 48px;">#</th>
                                                        <th>Category &amp; Topbar</th>
                                                        <th style="width: 140px;">Mobile Show</th>
                                                        <th style="width: 85px;">Order</th>
                                                        <th style="width: 130px;">Format</th>
                                                        <th style="width: 150px;">Mobile Design</th>
                                                        <th style="width: 100px;">Extra</th>
                                                        <th class="text-end" style="width: 60px;">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($categories as $index => $cat):
                                                        $isMobShow = ($cat['mobile_home_show'] ?? 'no') === 'yes';
                                                        $mobDesign = $cat['mobile_home_design'] ?: 'home_design_1';
                                                        $mobFormat = $cat['mobile_home_format'] ?: '4';
                                                        $img = $cat['mobile_image'] ?: ($cat['desktop_image'] ?: ($cat['image'] ?: 'img/placeholder.png'));
                                                        $extraIds = array_filter(explode(',', $cat['home_featured_product_ids'] ?? ''));
                                                        $extraCount = count($extraIds);
                                                        $isMainCat = (int)$cat['level'] === 1;
                                                    ?>
                                                        <tr id="row_mob_<?php echo $cat['id']; ?>"
                                                            class="category-row-clickable <?php echo $index === 0 ? 'table-active-row' : ''; ?> <?php echo $isMainCat ? '' : 'opacity-75'; ?>"
                                                            data-id="<?php echo $cat['id']; ?>"
                                                            data-level="<?php echo $cat['level']; ?>"
                                                            data-status="<?php echo $isMobShow ? 'show' : 'hide'; ?>"
                                                            data-search="<?php echo strtolower(htmlspecialchars($cat['name'] . ' ' . $cat['slug'] . ' ' . ($cat['parent_name'] ?? ''))); ?>"
                                                            onclick="selectCategory(<?php echo $cat['id']; ?>, 'mobile')">
                                                            <td>
                                                                <img src="<?php echo htmlspecialchars($img); ?>" class="cat-avatar" alt="" onerror="this.src='https://placehold.co/34x34?text=CAT'" <?php echo $isMainCat ? '' : 'style="filter: grayscale(60%);"'; ?>>
                                                            </td>
                                                            <td>
                                                                <div class="d-flex align-items-center gap-1">
                                                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($cat['name']); ?></span>
                                                                    <span class="badge <?php echo $cat['level'] == 1 ? 'badge-soft-primary' : ($cat['level'] == 2 ? 'badge-soft-info' : 'badge-soft-secondary'); ?> py-1 px-2" style="font-size: 10px;">
                                                                        L<?php echo $cat['level']; ?>
                                                                    </span>
                                                                </div>
                                                                <div class="small text-muted" style="font-size: 11px;">
                                                                    Topbar: <strong><?php echo strtoupper($cat['mobile_topbar_status'] ?? 'show'); ?></strong> &bull; <code><?php echo htmlspecialchars($cat['slug']); ?></code>
                                                                </div>
                                                                <?php if (!$isMainCat): ?>
                                                                    <div class="small text-warning mt-1" style="font-size: 10.5px;">
                                                                        <i class="fas fa-triangle-exclamation me-1"></i>Not eligible for homepage (sub-category)
                                                                    </div>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <div class="form-check form-switch d-inline-flex align-items-center gap-1 mb-0" <?php echo $isMainCat ? '' : 'title="Only main (Level 1) categories can show on the homepage"'; ?>>
                                                                    <input class="form-check-input" type="checkbox" role="switch" id="toggle_mob_<?php echo $cat['id']; ?>"
                                                                           <?php echo $isMobShow ? 'checked' : ''; ?>
                                                                           <?php echo $isMainCat ? '' : 'disabled'; ?>
                                                                           onchange="toggleHomeShow(<?php echo $cat['id']; ?>, 'mobile', this.checked)">
                                                                    <label class="form-check-label small fw-semibold" for="toggle_mob_<?php echo $cat['id']; ?>">
                                                                        <?php echo $isMainCat ? ($isMobShow ? '<span class="badge badge-soft-success">Live</span>' : '<span class="badge badge-soft-secondary">Hide</span>') : '<span class="badge badge-soft-secondary">N/A</span>'; ?>
                                                                    </label>
                                                                </div>
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <input type="number" class="form-control form-control-sm cat-order-input"
                                                                       value="<?php echo (int)($cat['mobile_home_order'] ?? 0); ?>" min="0"
                                                                       <?php echo $isMainCat ? '' : 'disabled title="Only main categories are ordered on the homepage"'; ?>
                                                                       onchange="updateHomeOrder(<?php echo $cat['id']; ?>, 'mobile', this.value)">
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <select class="form-select form-select-sm" style="font-size: 11px;"
                                                                        <?php echo $isMainCat ? '' : 'disabled title="Only main categories use a homepage format"'; ?>
                                                                        onchange="updateMobileFormat(<?php echo $cat['id']; ?>, this.value)">
                                                                    <option value="4" <?php echo $mobFormat === '4' ? 'selected' : ''; ?>>4 Box (2x2)</option>
                                                                    <option value="6" <?php echo $mobFormat === '6' ? 'selected' : ''; ?>>6 Box (2x3)</option>
                                                                    <option value="8" <?php echo $mobFormat === '8' ? 'selected' : ''; ?>>8 Box (2x4)</option>
                                                                </select>
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <select class="form-select form-select-sm" style="font-size: 11px;"
                                                                        <?php echo $isMainCat ? '' : 'disabled title="Only main categories use a homepage design"'; ?>
                                                                        onchange="updateHomeDesign(<?php echo $cat['id']; ?>, 'mobile', this.value)">
                                                                    <option value="home_design_1" <?php echo $mobDesign === 'home_design_1' ? 'selected' : ''; ?>>Design 1 (Split)</option>
                                                                    <option value="home_design_2" <?php echo $mobDesign === 'home_design_2' ? 'selected' : ''; ?>>Design 2 (Carousel)</option>
                                                                    <option value="home_design_3" <?php echo $mobDesign === 'home_design_3' ? 'selected' : ''; ?>>Design 3 (Matrix)</option>
                                                                    <option value="home_design_4" <?php echo $mobDesign === 'home_design_4' ? 'selected' : ''; ?>>Design 4 (Banner)</option>
                                                                </select>
                                                            </td>
                                                            <td onclick="event.stopPropagation()">
                                                                <button type="button" class="btn btn-xs <?php echo $extraCount > 0 ? 'btn-warning text-dark' : 'btn-outline-secondary'; ?> py-1 px-2" 
                                                                        style="font-size: 11px;" onclick="openExtraProductsModal(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['name']); ?>')">
                                                                    <i class="fas fa-star me-1"></i><?php echo $extraCount; ?>
                                                                </button>
                                                            </td>
                                                            <td class="text-end" onclick="event.stopPropagation()">
                                                                <button type="button" class="btn btn-sm btn-link text-primary p-0" title="Inspect" onclick="selectCategory(<?php echo $cat['id']; ?>, 'mobile')">
                                                                    <i class="fas fa-eye"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- MOBILE INSPECTOR PANEL (col-xl-4) -->
                            <div class="col-xl-4 col-lg-5">
                                <div class="card inspector-panel">
                                    <div class="card-header pb-0">
                                        <div class="card-actions float-end">
                                            <a id="mobInspSiteLink" href="http://localhost:5174/" target="_blank" title="View on site">
                                                <i class="align-middle" data-feather="external-link"></i>
                                            </a>
                                        </div>
                                        <h5 class="card-title mb-0" id="mobInspTitle">Mobile Preview Inspector</h5>
                                    </div>
                                    <div class="card-body">
                                        
                                        <!-- Profile Header Block -->
                                        <div class="row g-0 align-items-center mb-3">
                                            <div class="col-sm-4 col-xl-12 col-xxl-4 text-center">
                                                <img id="mobInspAvatar" src="img/placeholder.png" class="cat-avatar-lg mt-1" alt="Category Avatar" onerror="this.src='https://placehold.co/68x68?text=CAT'">
                                            </div>
                                            <div class="col-sm-8 col-xl-12 col-xxl-8 ps-2 pt-2 pt-xxl-0">
                                                <div class="d-flex align-items-center gap-1 mb-1">
                                                    <h5 class="fw-bold text-dark mb-0" id="mobInspName">-</h5>
                                                    <span id="mobInspLevelBadge" class="badge badge-soft-primary">L1</span>
                                                </div>
                                                <code id="mobInspSlug" class="small">slug-name</code>
                                            </div>
                                        </div>

                                        <!-- Quick Specs Table -->
                                        <table class="table table-sm mt-2 mb-3">
                                            <tbody>
                                                <tr>
                                                    <th style="width: 45%;">Mobile Display</th>
                                                    <td><span id="mobInspStatusBadge" class="badge badge-soft-success">Live</span></td>
                                                </tr>
                                                <tr>
                                                    <th>Sort Sequence</th>
                                                    <td><strong id="mobInspOrderVal">0</strong></td>
                                                </tr>
                                                <tr>
                                                    <th>Grid Format</th>
                                                    <td><span id="mobInspFormatText" class="badge bg-primary">4 Product Box</span></td>
                                                </tr>
                                                <tr>
                                                    <th>Mobile Design</th>
                                                    <td><span id="mobInspDesignText" class="fw-semibold text-primary">Design 1</span></td>
                                                </tr>
                                                <tr>
                                                    <th>Extra Showcase</th>
                                                    <td>
                                                        <span id="mobInspExtraBadge" class="badge badge-soft-warning">0 Products</span>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        <!-- Phone Frame Layout Wireframe Preview -->
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="small text-dark">Mobile Wireframe Mockup</strong>
                                                <span class="badge bg-light text-muted border" id="mobInspFormatBadge">4 Grid</span>
                                            </div>
                                            <div class="mockup-preview-card" id="mobInspWireframeBox" style="background: #ffffff; border: 2px solid #e2e8f0; border-radius: 14px; padding: 10px;">
                                                <!-- Dynamic mobile wireframe loaded by JS -->
                                            </div>
                                        </div>

                                        <!-- Activity Timeline -->
                                        <strong class="small text-dark d-block mb-2">Live Session Activity</strong>
                                        <ul class="timeline mt-2 mb-0" id="mobInspTimeline">
                                            <li class="timeline-item">
                                                <strong>Mobile Inspector initialized</strong>
                                                <span class="float-end text-muted text-sm">Just now</span>
                                                <p class="small text-muted mb-0">Select any category to view layout &amp; format simulation.</p>
                                            </li>
                                        </ul>

                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- ============================================================== -->
                    <!-- TAB 3: EXTRA PRODUCT ASSIGNMENT ("extra product ke liye")      -->
                    <!-- ============================================================== -->
                    <div class="tab-pane fade" id="extraTabPane" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div>
                                        <h5 class="card-title mb-1 text-dark">
                                            <i class="align-middle me-1 text-warning" data-feather="star"></i> "Extra Product Ke Liye" &bull; Featured Product Showcase Assignment
                                        </h5>
                                        <p class="text-muted small mb-0">Select any category to assign extra high-converting featured products that display directly inside its Home Page layout.</p>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 w-100" style="max-width: 320px;">
                                        <select id="quickCatSelector" class="form-select form-select-sm" onchange="if(this.value) loadCategoryExtraProducts(this.value)">
                                            <option value="">-- Choose Category to Manage --</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>">
                                                    <?php echo htmlspecialchars($cat['name']); ?> (Level <?php echo $cat['level']; ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="card-body">
                                <div id="extraProductsManagerArea" style="display: none;">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h6 class="fw-bold text-dark mb-0">Currently Attached Extra Products for: <span id="targetCatName" class="text-primary"></span></h6>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="openProductSearchPicker()">
                                            <i class="align-middle me-1" data-feather="plus"></i> Search &amp; Add More Products
                                        </button>
                                    </div>

                                    <div id="attachedProductsContainer" class="p-3 bg-light border rounded mb-3" style="min-height: 120px;">
                                        <!-- Chips loaded via JS -->
                                    </div>

                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-success fw-bold px-4" onclick="saveAttachedProducts()">
                                            <i class="align-middle me-1" data-feather="check"></i> Save Extra Products Changes
                                        </button>
                                    </div>
                                </div>

                                <div id="emptySelectNotice" class="text-center py-5 text-muted">
                                    <div class="avatar avatar-lg bg-light rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                        <i class="fas fa-hand-pointer fs-3 text-secondary opacity-75"></i>
                                    </div>
                                    <h5 class="fw-bold text-dark">Select a category from the dropdown above</h5>
                                    <p class="small text-muted mb-0">Extra products will appear in the chosen Home View Design (e.g. Design 1 split grid, Design 3 matrix, etc.).</p>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </main>

        <?php include_once "includes/footer.php"; ?>
    </div>
</div>

<!-- EXTRA PRODUCTS PICKER MODAL -->
<div class="modal fade" id="extraProductsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-box-open me-2"></i> Assign Extra Products to: <span id="modalCatTitle"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="modalActiveCatId">

                <!-- Selected products container -->
                <div class="mb-3 p-2 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-bold text-dark">Selected Extra Products (<span id="modalSelectedCount">0</span>):</span>
                        <span class="text-muted" style="font-size: 11px;">Click &times; to remove</span>
                    </div>
                    <div id="modalSelectedPills" class="d-flex flex-wrap gap-1">
                        <!-- Pills loaded dynamically -->
                    </div>
                </div>

                <!-- Product search bar -->
                <div class="input-group input-group-sm mb-3">
                    <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                    <input type="text" id="modalProductSearchInput" class="form-control" placeholder="Search catalog products by name, SKU or ID..." onkeyup="debounceModalSearch()">
                </div>

                <!-- Products search results table -->
                <div class="table-responsive border rounded" style="max-height: 320px;">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 40px;">Select</th>
                                <th style="width: 50px;">Thumb</th>
                                <th>Product Name</th>
                                <th>SKU</th>
                                <th>Price</th>
                            </tr>
                        </thead>
                        <tbody id="modalSearchResultsBody">
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="fas fa-spinner fa-spin me-1"></i> Loading catalog products...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success btn-sm fw-bold px-3" onclick="commitModalSelection()">
                    <i class="fas fa-check me-1"></i> Save Extra Products
                </button>
            </div>
        </div>
    </div>
</div>

<script src="js/app.js"></script>
<script>
// JSON catalog data for instant inspection with 0 latency
const ALL_CATEGORIES = <?php echo json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const categoriesMap = new Map();
ALL_CATEGORIES.forEach(c => categoriesMap.set(Number(c.id), c));

let currentSelectedCatIdDesk = ALL_CATEGORIES.length > 0 ? Number(ALL_CATEGORIES[0].id) : null;
let currentSelectedCatIdMob = ALL_CATEGORIES.length > 0 ? Number(ALL_CATEGORIES[0].id) : null;
let modalSelectedMap = new Map();
let searchDebounceTimer = null;
let currentActiveCatId = null;
const DESK_ROWS_PER_PAGE = 10;
let deskCurrentPage = 1;

// Initialize on DOM ready
document.addEventListener("DOMContentLoaded", function() {
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
    // Select first category by default
    if (currentSelectedCatIdDesk) {
        selectCategory(currentSelectedCatIdDesk, 'desktop');
        selectCategory(currentSelectedCatIdMob, 'mobile');
    }
    filterCategoriesTable('desk');
});

// Category Row Selection (Master-Detail matching pages-clients-2.html)
function selectCategory(id, device) {
    const cat = categoriesMap.get(Number(id));
    if (!cat) return;

    if (device === 'desktop') {
        currentSelectedCatIdDesk = Number(id);
        // Highlight row
        document.querySelectorAll('#deskTable tbody tr').forEach(r => r.classList.remove('table-active-row'));
        const row = document.getElementById('row_desk_' + id);
        if (row) row.classList.add('table-active-row');

        // Populate Inspector Card
        document.getElementById('deskInspTitle').textContent = cat.name;
        document.getElementById('deskInspName').textContent = cat.name;
        document.getElementById('deskInspSlug').textContent = '/category/' + cat.slug;
        document.getElementById('deskInspLevelBadge').textContent = 'Level ' + cat.level;
        document.getElementById('deskInspParentPath').textContent = cat.parent_name ? ('Subcategory of ' + cat.parent_name) : 'Top Level Main Category';

        const img = cat.desktop_image || cat.image || 'img/placeholder.png';
        document.getElementById('deskInspAvatar').src = img;

        const isLive = (cat.desktop_home_show || 'no') === 'yes';
        document.getElementById('deskInspStatusBadge').className = isLive ? 'badge badge-soft-success' : 'badge badge-soft-secondary';
        document.getElementById('deskInspStatusBadge').textContent = isLive ? 'Live on Desktop' : 'Hidden from Home';

        document.getElementById('deskInspOrderVal').textContent = cat.desktop_home_order || 0;
        
        const designNames = {
            'home_design_1': 'Design 1 (Mosaic Grid)',
            'home_design_2': 'Design 2 (Slide Carousel)',
            'home_design_3': 'Design 3 (Product Matrix)',
            'home_design_4': 'Design 4 (Banner Strip)'
        };
        const currentDesign = cat.desktop_home_design || 'home_design_1';
        document.getElementById('deskInspDesignText').textContent = designNames[currentDesign] || currentDesign;
        document.getElementById('deskInspWireframeLabel').textContent = designNames[currentDesign] || currentDesign;

        const extraIds = (cat.home_featured_product_ids || '').split(',').filter(x => x.trim() !== '');
        document.getElementById('deskInspExtraBadge').textContent = extraIds.length + ' Products';
        document.getElementById('deskInspManageExtraBtn').setAttribute('onclick', `openExtraProductsModal(${cat.id}, '${escapeJsQuotes(cat.name)}')`);

        document.getElementById('deskInspCatalogCount').textContent = (cat.catalog_product_count || 0) + ' active items';

        document.getElementById('deskInspSiteLink').href = 'http://localhost:5174/category/' + cat.slug;
        document.getElementById('deskInspEditLink').href = 'edit-category.php?id=' + cat.id;

        // Render visual wireframe schematic
        renderDeskWireframe(currentDesign);

        // Add timeline activity
        addTimelineEntry('deskInspTimeline', 'Inspected ' + cat.name, 'Category selected in master table.');
    } else {
        currentSelectedCatIdMob = Number(id);
        // Highlight row
        document.querySelectorAll('#mobTable tbody tr').forEach(r => r.classList.remove('table-active-row'));
        const row = document.getElementById('row_mob_' + id);
        if (row) row.classList.add('table-active-row');

        // Populate Mobile Inspector
        document.getElementById('mobInspTitle').textContent = cat.name;
        document.getElementById('mobInspName').textContent = cat.name;
        document.getElementById('mobInspSlug').textContent = '/category/' + cat.slug;
        document.getElementById('mobInspLevelBadge').textContent = 'Level ' + cat.level;

        const img = cat.mobile_image || cat.desktop_image || cat.image || 'img/placeholder.png';
        document.getElementById('mobInspAvatar').src = img;

        const isLive = (cat.mobile_home_show || 'no') === 'yes';
        document.getElementById('mobInspStatusBadge').className = isLive ? 'badge badge-soft-success' : 'badge badge-soft-secondary';
        document.getElementById('mobInspStatusBadge').textContent = isLive ? 'Live on Mobile' : 'Hidden from Mobile';

        document.getElementById('mobInspOrderVal').textContent = cat.mobile_home_order || 0;
        
        const format = cat.mobile_home_format || '4';
        document.getElementById('mobInspFormatText').textContent = format + ' Product Box (' + (format==='4'?'2x2':(format==='6'?'2x3':'2x4')) + ')';
        document.getElementById('mobInspFormatBadge').textContent = format + ' Box Grid';

        const designNames = {
            'home_design_1': 'Design 1 (Featured Split)',
            'home_design_2': 'Design 2 (Icon Carousel)',
            'home_design_3': 'Design 3 (Product Matrix)',
            'home_design_4': 'Design 4 (Mini Banner Strip)'
        };
        document.getElementById('mobInspDesignText').textContent = designNames[cat.mobile_home_design] || (cat.mobile_home_design || 'Design 1');

        const extraIds = (cat.home_featured_product_ids || '').split(',').filter(x => x.trim() !== '');
        document.getElementById('mobInspExtraBadge').textContent = extraIds.length + ' Products';

        document.getElementById('mobInspSiteLink').href = 'http://localhost:5174/category/' + cat.slug;

        // Render mobile wireframe
        renderMobWireframe(format);

        addTimelineEntry('mobInspTimeline', 'Inspected ' + cat.name, 'Mobile layout preview updated.');
    }
}

// Render Desktop Wireframe Schematic Mockup
function renderDeskWireframe(design) {
    const box = document.getElementById('deskInspWireframeBox');
    if (!box) return;

    if (design === 'home_design_1') {
        // Mosaic Grid
        box.innerHTML = `
            <div class="row g-1">
                <div class="col-5">
                    <div class="mockup-grid-box" style="height: 72px; display:flex; align-items:center; justify-content:center; background:#e0f2fe; color:#0284c7; font-weight:bold;">
                        Featured Hero
                    </div>
                </div>
                <div class="col-7">
                    <div class="row g-1">
                        <div class="col-6"><div class="mockup-grid-box">Tile 1</div></div>
                        <div class="col-6"><div class="mockup-grid-box">Tile 2</div></div>
                        <div class="col-6"><div class="mockup-grid-box">Tile 3</div></div>
                        <div class="col-6"><div class="mockup-grid-box">Tile 4</div></div>
                    </div>
                </div>
            </div>
            <div class="text-center text-muted mt-2" style="font-size:10px;">Mosaic Split: 1 Large Hero Banner + 4 Product Showcase Tiles</div>
        `;
    } else if (design === 'home_design_2') {
        // Slide Carousel
        box.innerHTML = `
            <div class="d-flex gap-1 overflow-hidden">
                <div class="mockup-grid-box flex-fill">Card 1</div>
                <div class="mockup-grid-box flex-fill">Card 2</div>
                <div class="mockup-grid-box flex-fill">Card 3</div>
                <div class="mockup-grid-box flex-fill" style="opacity: 0.5;">Card 4 &rsaquo;</div>
            </div>
            <div class="text-center text-muted mt-2" style="font-size:10px;">Horizontal Sliding Carousel with Autoplay &amp; Arrows</div>
        `;
    } else if (design === 'home_design_3') {
        // Product Matrix
        box.innerHTML = `
            <div class="row g-1">
                <div class="col-3"><div class="mockup-grid-box">P1</div></div>
                <div class="col-3"><div class="mockup-grid-box">P2</div></div>
                <div class="col-3"><div class="mockup-grid-box">P3</div></div>
                <div class="col-3"><div class="mockup-grid-box">P4</div></div>
                <div class="col-3"><div class="mockup-grid-box">P5</div></div>
                <div class="col-3"><div class="mockup-grid-box">P6</div></div>
                <div class="col-3"><div class="mockup-grid-box">P7</div></div>
                <div class="col-3"><div class="mockup-grid-box">P8</div></div>
            </div>
            <div class="text-center text-muted mt-2" style="font-size:10px;">4 &times; 2 Product Matrix: 8 Featured Products Grid</div>
        `;
    } else {
        // Banner Strip
        box.innerHTML = `
            <div class="mockup-grid-box" style="height: 52px; display:flex; align-items:center; justify-content:center; background:#fef3c7; color:#b45309; font-weight:bold;">
                Full-Width Category Banner Strip + Direct CTA
            </div>
            <div class="text-center text-muted mt-2" style="font-size:10px;">Panoramic Promo Banner with direct link</div>
        `;
    }
}

// Render Mobile Wireframe Schematic Mockup
function renderMobWireframe(format) {
    const box = document.getElementById('mobInspWireframeBox');
    if (!box) return;

    const count = parseInt(format) || 4;
    let tilesHtml = '';
    for (let i = 1; i <= count; i++) {
        tilesHtml += `<div class="col-6"><div class="mockup-grid-box py-2" style="background:#f1f5f9;">Box ${i}</div></div>`;
    }

    box.innerHTML = `
        <div class="mx-auto" style="max-width: 180px;">
            <div class="row g-1">
                ${tilesHtml}
            </div>
            <div class="text-center text-muted mt-2" style="font-size:10px;">${format} Product Box Grid Layout on Mobile</div>
        </div>
    `;
}

// Activity Timeline entry helper
function addTimelineEntry(containerId, title, desc) {
    const container = document.getElementById(containerId);
    if (!container) return;

    const li = document.createElement('li');
    li.className = 'timeline-item';
    li.innerHTML = `
        <strong>${escapeHtml(title)}</strong>
        <span class="float-end text-muted text-sm">Just now</span>
        <p class="small text-muted mb-0">${escapeHtml(desc)}</p>
    `;
    container.insertBefore(li, container.firstChild);

    // Keep max 4 entries
    while (container.children.length > 4) {
        container.removeChild(container.lastChild);
    }
}

// Client-side Real-time Live Filter
function filterCategoriesTable(device, resetPage = true) {
    const tableId = device === 'mobile' ? 'mobTable' : 'deskTable';
    const searchVal = document.getElementById(device === 'mobile' ? 'mobSearchInput' : 'deskSearchInput').value.toLowerCase().trim();
    const levelVal = document.getElementById(device === 'mobile' ? 'mobLevelFilter' : 'deskLevelFilter').value;
    const statusVal = document.getElementById(device === 'mobile' ? 'mobStatusFilter' : 'deskStatusFilter').value;

    const rows = Array.from(document.querySelectorAll(`#${tableId} tbody tr`));
    const matchingRows = [];
    if (device === 'desk' && resetPage) deskCurrentPage = 1;
    rows.forEach(row => {
        const rowSearch = row.getAttribute('data-search') || '';
        const rowLevel = row.getAttribute('data-level') || '';
        const rowStatus = row.getAttribute('data-status') || '';

        const matchSearch = !searchVal || rowSearch.includes(searchVal);
        const matchLevel = !levelVal || rowLevel === levelVal;
        const matchStatus = !statusVal || rowStatus === statusVal;

        if (matchSearch && matchLevel && matchStatus) matchingRows.push(row);
    });

    if (device === 'desk') {
        const pageCount = Math.max(1, Math.ceil(matchingRows.length / DESK_ROWS_PER_PAGE));
        deskCurrentPage = Math.min(deskCurrentPage, pageCount);
        const start = (deskCurrentPage - 1) * DESK_ROWS_PER_PAGE;
        const visibleRows = new Set(matchingRows.slice(start, start + DESK_ROWS_PER_PAGE));
        rows.forEach(row => { row.style.display = visibleRows.has(row) ? '' : 'none'; });
        renderDesktopPagination(matchingRows.length, pageCount);
    } else {
        rows.forEach(row => { row.style.display = matchingRows.includes(row) ? '' : 'none'; });
    }
}

function renderDesktopPagination(totalRows, pageCount) {
    const info = document.getElementById('deskPaginationInfo');
    const controls = document.getElementById('deskPaginationControls');
    if (!info || !controls) return;

    const start = totalRows ? (deskCurrentPage - 1) * DESK_ROWS_PER_PAGE + 1 : 0;
    const end = Math.min(deskCurrentPage * DESK_ROWS_PER_PAGE, totalRows);
    info.textContent = totalRows ? `Showing ${start}–${end} of ${totalRows} categories` : 'No categories match these filters';

    const addPageButton = (label, page, disabled, active = false, ariaLabel = label) => {
        const item = document.createElement('li');
        item.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'page-link';
        button.textContent = label;
        button.setAttribute('aria-label', ariaLabel);
        if (active) button.setAttribute('aria-current', 'page');
        button.disabled = disabled;
        button.addEventListener('click', () => {
            if (page === deskCurrentPage || page < 1 || page > pageCount) return;
            deskCurrentPage = page;
            filterCategoriesTable('desk', false);
        });
        item.appendChild(button);
        controls.appendChild(item);
    };

    controls.replaceChildren();
    addPageButton('‹', deskCurrentPage - 1, deskCurrentPage === 1, false, 'Previous page');

    const addEllipsis = () => {
        const item = document.createElement('li');
        item.className = 'page-item disabled';
        const span = document.createElement('span');
        span.className = 'page-link px-2';
        span.textContent = '…';
        item.appendChild(span);
        controls.appendChild(item);
    };

    const pages = new Set([1, pageCount]);
    for (let page = deskCurrentPage - 1; page <= deskCurrentPage + 1; page++) {
        if (page >= 1 && page <= pageCount) pages.add(page);
    }
    const visiblePages = Array.from(pages).sort((a, b) => a - b);
    let previousPage = 0;
    visiblePages.forEach(page => {
        if (previousPage && page - previousPage > 1) addEllipsis();
        addPageButton(String(page), page, false, page === deskCurrentPage, `Page ${page}`);
        previousPage = page;
    });

    addPageButton('›', deskCurrentPage + 1, deskCurrentPage === pageCount, false, 'Next page');
}

function resetFilters(device) {
    document.getElementById(device === 'mobile' ? 'mobSearchInput' : 'deskSearchInput').value = '';
    document.getElementById(device === 'mobile' ? 'mobLevelFilter' : 'deskLevelFilter').value = '';
    document.getElementById(device === 'mobile' ? 'mobStatusFilter' : 'deskStatusFilter').value = '';
    filterCategoriesTable(device);
}

// AJAX: Toggle Home Show
function toggleHomeShow(id, device, isChecked) {
    const val = isChecked ? 'yes' : 'no';
    const fd = new FormData();
    fd.append('action', 'toggle_home_show');
    fd.append('id', id);
    fd.append('device', device);
    fd.append('show', val);

    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // update table label and data-status
                const row = document.getElementById(`row_${device==='mobile'?'mob':'desk'}_${id}`);
                if (row) {
                    row.setAttribute('data-status', isChecked ? 'show' : 'hide');
                }
                const label = document.querySelector(`label[for="toggle_${device==='mobile'?'mob':'desk'}_${id}"]`);
                if (label) {
                    label.innerHTML = isChecked ? '<span class="badge badge-soft-success">Live</span>' : '<span class="badge badge-soft-secondary">Hide</span>';
                }

                // Update category in map
                const cat = categoriesMap.get(Number(id));
                if (cat) {
                    if (device === 'mobile') cat.mobile_home_show = val;
                    else cat.desktop_home_show = val;
                }

                // If currently inspected, update inspector
                const activeId = device === 'mobile' ? currentSelectedCatIdMob : currentSelectedCatIdDesk;
                if (activeId === Number(id)) {
                    const badge = document.getElementById(device === 'mobile' ? 'mobInspStatusBadge' : 'deskInspStatusBadge');
                    if (badge) {
                        badge.className = isChecked ? 'badge badge-soft-success' : 'badge badge-soft-secondary';
                        badge.textContent = isChecked ? (device==='mobile'?'Live on Mobile':'Live on Desktop') : 'Hidden';
                    }
                }

                // live update counter
                const diff = isChecked ? 1 : -1;
                const kpiId = device === 'mobile' ? 'mobileHomeCountVal' : 'desktopHomeCountVal';
                const tabId = device === 'mobile' ? 'mobileTabCount' : 'desktopTabCount';
                const kpiEl = document.getElementById(kpiId);
                const tabEl = document.getElementById(tabId);
                if (kpiEl) {
                    const current = parseInt(kpiEl.textContent) || 0;
                    kpiEl.textContent = Math.max(0, current + diff);
                }
                if (tabEl) {
                    const current = parseInt(tabEl.textContent) || 0;
                    tabEl.textContent = Math.max(0, current + diff);
                }

                // Timeline
                const catName = cat ? cat.name : 'Category #' + id;
                addTimelineEntry(device === 'mobile' ? 'mobInspTimeline' : 'deskInspTimeline', 'Display Status Updated', `Set ${catName} to ${isChecked ? 'LIVE' : 'HIDDEN'} on ${device}.`);
            } else {
                alert('Error: ' + (data.error || 'Failed to update'));
            }
        });
}

// AJAX: Update Home Order
function updateHomeOrder(id, device, order) {
    const fd = new FormData();
    fd.append('action', 'update_home_order');
    fd.append('id', id);
    fd.append('device', device);
    fd.append('order', order);
    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const cat = categoriesMap.get(Number(id));
                if (cat) {
                    if (device === 'mobile') cat.mobile_home_order = order;
                    else cat.desktop_home_order = order;
                }
                const activeId = device === 'mobile' ? currentSelectedCatIdMob : currentSelectedCatIdDesk;
                if (activeId === Number(id)) {
                    const orderEl = document.getElementById(device === 'mobile' ? 'mobInspOrderVal' : 'deskInspOrderVal');
                    if (orderEl) orderEl.textContent = order;
                }
                addTimelineEntry(device === 'mobile' ? 'mobInspTimeline' : 'deskInspTimeline', 'Sort Sequence Updated', `Sequence order set to #${order}.`);
            }
        });
}

// AJAX: Update Home Design
function updateHomeDesign(id, device, design) {
    const fd = new FormData();
    fd.append('action', 'update_home_design');
    fd.append('id', id);
    fd.append('device', device);
    fd.append('design', design);
    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const cat = categoriesMap.get(Number(id));
                if (cat) {
                    if (device === 'mobile') cat.mobile_home_design = design;
                    else cat.desktop_home_design = design;
                }
                const activeId = device === 'mobile' ? currentSelectedCatIdMob : currentSelectedCatIdDesk;
                if (activeId === Number(id)) {
                    if (device === 'desktop') {
                        const designNames = {
                            'home_design_1': 'Design 1 (Mosaic Grid)',
                            'home_design_2': 'Design 2 (Slide Carousel)',
                            'home_design_3': 'Design 3 (Product Matrix)',
                            'home_design_4': 'Design 4 (Banner Strip)'
                        };
                        document.getElementById('deskInspDesignText').textContent = designNames[design] || design;
                        document.getElementById('deskInspWireframeLabel').textContent = designNames[design] || design;
                        renderDeskWireframe(design);
                    }
                }
                addTimelineEntry(device === 'mobile' ? 'mobInspTimeline' : 'deskInspTimeline', 'View Design Changed', `Layout wireframe updated to ${design}.`);
            }
        });
}

// AJAX: Update Mobile Format
function updateMobileFormat(id, format) {
    const fd = new FormData();
    fd.append('action', 'update_mobile_format');
    fd.append('id', id);
    fd.append('format', format);
    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const cat = categoriesMap.get(Number(id));
                if (cat) cat.mobile_home_format = format;
                if (currentSelectedCatIdMob === Number(id)) {
                    document.getElementById('mobInspFormatText').textContent = format + ' Product Box (' + (format==='4'?'2x2':(format==='6'?'2x3':'2x4')) + ')';
                    document.getElementById('mobInspFormatBadge').textContent = format + ' Box Grid';
                    renderMobWireframe(format);
                }
                addTimelineEntry('mobInspTimeline', 'Mobile Format Updated', `Format set to ${format} Product Box grid.`);
            }
        });
}

// Modal Extra Products Management
function openExtraProductsModal(catId, catName) {
    currentActiveCatId = catId;
    document.getElementById('modalActiveCatId').value = catId;
    document.getElementById('modalCatTitle').textContent = catName;
    modalSelectedMap.clear();

    const myModal = new bootstrap.Modal(document.getElementById('extraProductsModal'));
    myModal.show();

    // Fetch existing attached products
    const fd = new FormData();
    fd.append('action', 'get_extra_products');
    fd.append('category_id', catId);

    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.data) {
                data.data.forEach(p => modalSelectedMap.set(Number(p.id), p));
            }
            renderModalSelectedPills();
            performModalSearch();
        });
}

function debounceModalSearch() {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
        performModalSearch();
    }, 300);
}

function performModalSearch() {
    const q = document.getElementById('modalProductSearchInput').value.trim();
    const tbody = document.getElementById('modalSearchResultsBody');
    tbody.innerHTML = `<tr><td colspan="5" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Searching catalog products...</td></tr>`;

    const fd = new FormData();
    fd.append('action', 'search_products');
    fd.append('q', q);

    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.data && data.data.length > 0) {
                tbody.innerHTML = data.data.map(p => {
                    const isChecked = modalSelectedMap.has(Number(p.id));
                    const img = p.thumbnail_image ? (p.thumbnail_image.startsWith('http') ? p.thumbnail_image : '/' + p.thumbnail_image) : 'https://placehold.co/36x36?text=P';
                    return `
                        <tr>
                            <td>
                                <input type="checkbox" class="form-check-input" ${isChecked ? 'checked' : ''} 
                                       onchange="toggleModalProductSelection(${p.id}, ${escapeJsonStr(JSON.stringify(p))}, this.checked)">
                            </td>
                            <td><img src="${img}" style="width:34px;height:34px;object-fit:cover;border-radius:4px;" onerror="this.src='https://placehold.co/34x34?text=P'"></td>
                            <td>
                                <div class="fw-semibold text-dark">${escapeHtml(p.name)}</div>
                                <small class="text-muted">ID #${p.id}</small>
                            </td>
                            <td><code>${escapeHtml(p.sku || 'N/A')}</code></td>
                            <td><span class="fw-bold text-success">₹${p.offer_price || p.price || 0}</span></td>
                        </tr>
                    `;
                }).join('');
            } else {
                tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted">No products found matching "${escapeHtml(q)}".</td></tr>`;
            }
        });
}

function toggleModalProductSelection(id, pObj, isChecked) {
    if (isChecked) {
        modalSelectedMap.set(Number(id), pObj);
    } else {
        modalSelectedMap.delete(Number(id));
    }
    renderModalSelectedPills();
}

function renderModalSelectedPills() {
    const container = document.getElementById('modalSelectedPills');
    const countSpan = document.getElementById('modalSelectedCount');
    countSpan.textContent = modalSelectedMap.size;

    if (modalSelectedMap.size === 0) {
        container.innerHTML = '<span class="text-muted small">No extra products selected yet.</span>';
        return;
    }

    let html = '';
    modalSelectedMap.forEach((p, id) => {
        const img = p.thumbnail_image ? (p.thumbnail_image.startsWith('http') ? p.thumbnail_image : '/' + p.thumbnail_image) : 'https://placehold.co/20x20?text=P';
        html += `
            <span class="extra-product-chip">
                <img src="${img}" alt="" onerror="this.src='https://placehold.co/20x20?text=P'">
                <span>${escapeHtml(p.name)}</span>
                <span class="remove-p" onclick="removeModalSelected(${id})">&times;</span>
            </span>
        `;
    });
    container.innerHTML = html;
}

function removeModalSelected(id) {
    modalSelectedMap.delete(Number(id));
    renderModalSelectedPills();
    performModalSearch();
}

function commitModalSelection() {
    const catId = document.getElementById('modalActiveCatId').value;
    const selectedIds = Array.from(modalSelectedMap.keys());

    const fd = new FormData();
    fd.append('action', 'save_extra_products');
    fd.append('category_id', catId);
    selectedIds.forEach(id => fd.append('product_ids[]', id));

    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('extraProductsModal'));
                if (modal) modal.hide();
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Failed to save'));
            }
        });
}

// Tab 3 Dedicated Extra Products Area
function loadCategoryExtraProducts(catId) {
    const selector = document.getElementById('quickCatSelector');
    const selectedText = selector.options[selector.selectedIndex].text;
    document.getElementById('targetCatName').textContent = selectedText;
    document.getElementById('emptySelectNotice').style.display = 'none';
    document.getElementById('extraProductsManagerArea').style.display = 'block';
    currentActiveCatId = catId;

    const fd = new FormData();
    fd.append('action', 'get_extra_products');
    fd.append('category_id', catId);

    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            modalSelectedMap.clear();
            if (data.success && data.data) {
                data.data.forEach(p => modalSelectedMap.set(Number(p.id), p));
            }
            renderAttachedTabProducts();
        });
}

function renderAttachedTabProducts() {
    const container = document.getElementById('attachedProductsContainer');
    if (modalSelectedMap.size === 0) {
        container.innerHTML = `
            <div class="text-center py-4 text-muted">
                <i class="fas fa-box-open fs-2 text-warning mb-2 d-block"></i>
                <div>No extra products attached to this category yet.</div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="openProductSearchPicker()">
                    <i class="fas fa-plus me-1"></i> Add Extra Products Now
                </button>
            </div>
        `;
        return;
    }

    let html = '<div class="row g-2">';
    modalSelectedMap.forEach((p, id) => {
        const img = p.thumbnail_image ? (p.thumbnail_image.startsWith('http') ? p.thumbnail_image : '/' + p.thumbnail_image) : 'https://placehold.co/40x40?text=P';
        html += `
            <div class="col-md-4 col-sm-6">
                <div class="card p-2 d-flex flex-row align-items-center gap-2 border shadow-none mb-0">
                    <img src="${img}" style="width:40px;height:40px;object-fit:cover;border-radius:6px;" onerror="this.src='https://placehold.co/40x40?text=P'">
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="fw-bold small text-truncate text-dark" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</div>
                        <div class="small text-muted">₹${p.offer_price || p.price || 0} &bull; SKU: ${escapeHtml(p.sku || '')}</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger border-0 p-1" onclick="removeAttachedTabProduct(${id})">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            </div>
        `;
    });
    html += '</div>';
    container.innerHTML = html;
}

function removeAttachedTabProduct(id) {
    modalSelectedMap.delete(Number(id));
    renderAttachedTabProducts();
}

function openProductSearchPicker() {
    const catName = document.getElementById('targetCatName').textContent;
    openExtraProductsModal(currentActiveCatId, catName);
}

function saveAttachedProducts() {
    const selectedIds = Array.from(modalSelectedMap.keys());
    const fd = new FormData();
    fd.append('action', 'save_extra_products');
    fd.append('category_id', currentActiveCatId);
    selectedIds.forEach(id => fd.append('product_ids[]', id));

    fetch('home-page-categories.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('Success: ' + data.message);
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Failed to save'));
            }
        });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function escapeJsQuotes(str) {
    return (str || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function escapeJsonStr(json) {
    return json.replace(/"/g, '&quot;');
}
</script>
</body>
</html>
