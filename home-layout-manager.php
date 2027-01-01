<?php
session_start();
require_once(__DIR__ . '/config/database.php');
require_once(__DIR__ . '/controllers/HomeLayoutController.php');
require_once(__DIR__ . '/includes/category-edit-helpers.php');

$deskDesignsList = getCategoryHomeDesigns('desktop');
$mobDesignsList  = getCategoryHomeDesigns('mobile');
$deskFormatsList = getCategoryHomeFormats();
$mobLayoutsList  = getMobileHomeLayouts();

$isAdmin = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
if (!$isAdmin) {
    header("Location: index.php");
    exit();
}

$db = new Database();
$layoutController = new HomeLayoutController();
$desktopSections = $layoutController->getSections('desktop');
$mobileSections = $layoutController->getSections('mobile');

// Fetch active categories with parent info
$allCategories = $db->fetchAll("
    SELECT c.id, c.name, c.slug, c.parent_id, c.level, p.name as parent_name 
    FROM categories c 
    LEFT JOIN categories p ON c.parent_id = p.id 
    WHERE c.status = 'active' 
    ORDER BY c.level ASC, c.name ASC
");
$level1Categories = array_filter($allCategories, fn($c) => (int)($c['level'] ?? 0) === 1 || (int)($c['parent_id'] ?? 0) === 0);
$level2Categories = array_filter($allCategories, fn($c) => (int)($c['level'] ?? 0) === 2 && (int)($c['parent_id'] ?? 0) > 0);
$mainCategories = $level1Categories;

// Calculate stats
$desktopCount = count($desktopSections);
$mobileCount = count($mobileSections);
$activeDesktop = count(array_filter($desktopSections, fn($s) => $s['status'] === 'active'));
$activeMobile = count(array_filter($mobileSections, fn($s) => $s['status'] === 'active'));
$totalBanners = $db->fetch("SELECT COUNT(*) as count FROM banners WHERE status = 'active'")['count'] ?? 0;
$totalBannerSections = $db->fetch("SELECT COUNT(*) as count FROM banner_sections WHERE status = 'active'")['count'] ?? 0;

$activeTabParam = $_GET['tab'] ?? ($_GET['target'] ?? '');
$isMobileActive = ($activeTabParam === 'mobile');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <!-- Dynamic Brand Favicon (Rule 1) -->
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Homepage Layout & Product Manager | Printmont Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --hlm-primary: #0A54A0; --hlm-primary-dark: #08427D; }
        body {
            opacity: 1 !important;
            background-color: #f1f5f9;
            font-family: 'Inter', sans-serif;
        }

        .stat-card {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .drag-handle {
            cursor: grab;
            padding: 8px 12px;
            color: #94a3b8;
            border-radius: 6px;
            transition: all 0.2s;
        }
        .drag-handle:hover {
            color: #3b82f6;
            background-color: #eff6ff;
        }
        .drag-handle:active {
            cursor: grabbing;
        }

        .sortable-item {
            transition: all 0.2s ease;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #64748b;
            border-radius: 8px;
        }
        .sortable-item:hover {
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
            border-color: #cbd5e1;
        }
        .sortable-item.sortable-ghost {
            opacity: 0.35;
            background: #e2e8f0;
            border: 2px dashed #3b82f6;
        }

        .type-pill {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .pill-carousel { background-color: #fff7ed; color: #c2410c; border: 1px solid #ffedd5; }
        .pill-list { background-color: #faf5ff; color: #7e22ce; border: 1px solid #f3e8ff; }
        .pill-grid { background-color: #ecfdf5; color: #047857; border: 1px solid #d1fae5; }
        .pill-banner { background-color: #f0fdf4; color: #15803d; border: 1px solid #dcfce7; }
        .pill-slider { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe; }
        .pill-mosaic { background-color: #fdf2f8; color: #be185d; border: 1px solid #fce7f3; }
        .pill-widget { background-color: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }
        .pill-reviews { background-color: #fefce8; color: #a16207; border: 1px solid #fef08a; }

        .meta-tag {
            font-size: 0.78rem;
            padding: 2px 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .preview-img-thumbnail {
            width: 54px;
            height: 38px;
            border-radius: 4px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            transition: transform 0.2s;
        }
        .preview-img-thumbnail:hover {
            transform: scale(1.3);
            z-index: 5;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider-switch {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #cbd5e1;
            transition: .3s;
            border-radius: 34px;
        }
        .slider-switch:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }
        input:checked + .slider-switch {
            background-color: #10b981;
        }
        input:checked + .slider-switch:before {
            transform: translateX(20px);
        }

        .preset-badge-btn {
            font-size: 0.78rem;
            padding: 4px 10px;
            border-radius: 15px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            transition: all 0.15s;
        }
        .preset-badge-btn:hover {
            background: #3b82f6;
            color: #ffffff;
            border-color: #3b82f6;
        }

        .slot-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 12px;
            position: relative;
        }

        .order-badge {
            width: 32px;
            height: 32px;
            background: #f1f5f9;
            color: #475569;
            font-weight: 700;
            font-size: 0.85rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e2e8f0;
        }

        /* Product Search & Picker Styles */
        .product-search-wrapper {
            position: relative;
        }
        .product-search-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
            max-height: 280px;
            overflow-y: auto;
            z-index: 1060;
            display: none;
        }
        .product-search-item {
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
            transition: background 0.15s;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .product-search-item:hover {
            background-color: #eff6ff;
        }
        .product-search-item:last-child {
            border-bottom: none;
        }
        .prod-thumb-mini {
            width: 40px;
            height: 40px;
            border-radius: 4px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .selected-prod-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 10px;
            max-height: 360px;
            overflow-y: auto;
            padding: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        .selected-prod-item {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .selected-prod-item .prod-thumb {
            width: 44px;
            height: 44px;
            border-radius: 4px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            flex-shrink: 0;
        }
        .selected-prod-item .prod-info {
            flex-grow: 1;
            min-width: 0;
        }
        .selected-prod-item .prod-name {
            font-size: 0.8rem;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .selected-prod-item .prod-meta {
            font-size: 0.72rem;
            color: #64748b;
        }
        .selected-prod-item .prod-actions {
            display: flex;
            flex-direction: column;
            gap: 2px;
            flex-shrink: 0;
        }

        /* Source Strategy Tabs */
        .source-tab-btn {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            font-weight: 600;
            font-size: 0.82rem;
            padding: 6px 14px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s;
        }
        .source-tab-btn.active {
            background: #3b82f6;
            color: #ffffff;
            border-color: #3b82f6;
        }

        /* Subcategory Selector Chips & Color Presets */
        .subcat-chips-container {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            max-height: 240px;
            overflow-y: auto;
            padding: 12px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
        }
        .subcat-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
            margin-bottom: 0;
        }
        .subcat-chip:hover {
            border-color: #3b82f6;
            background: #eff6ff;
        }
        .subcat-chip.selected {
            background: #3b82f6;
            color: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 2px 6px rgba(59, 130, 246, 0.3);
        }
        .subcat-chip input[type="checkbox"] {
            display: none;
        }
        .color-preset-btn {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 1px #cbd5e1;
            cursor: pointer;
            transition: transform 0.15s;
        }
        .color-preset-btn:hover {
            transform: scale(1.15);
        }

        /* Floating Toast */
        .toast-container-custom {
            position: fixed;
            bottom: 25px;
            right: 25px;
            z-index: 9999;
        }

        .home-layout-page-header .dropdown-menu {
            width: min(360px, calc(100vw - 24px));
            max-height: min(70vh, 520px) !important;
            overflow-y: auto;
        }
        .drag-handle:hover,
        .source-tab-btn.active,
        .subcat-chip.selected {
            background-color: var(--hlm-primary);
            border-color: var(--hlm-primary);
        }
        .drag-handle:hover { color: #fff; }
        .sortable-item.sortable-ghost { border-color: var(--hlm-primary); }
        .layout-tab-help { max-width: 720px; }
        .layout-tab-summary { white-space: nowrap; }

        @media (max-width: 767.98px) {
            main.content { padding: 12px !important; }
            .home-layout-page-header { align-items: stretch !important; margin-bottom: 16px !important; }
            .home-layout-page-header h1 { font-size: 1.35rem; line-height: 1.25; }
            .home-layout-page-header p { font-size: 0.88rem; line-height: 1.5; }
            .home-layout-actions { display: grid !important; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 8px !important; }
            .home-layout-actions > .dropdown { grid-column: 1 / -1; }
            .home-layout-actions > .dropdown > .btn,
            .home-layout-actions > a { width: 100%; min-height: 44px; justify-content: center; }
            .home-layout-actions > a { grid-column: 1 / -1; }
            .home-layout-page-header .dropdown-menu { min-width: 0 !important; width: min(360px, calc(100vw - 24px)); }

            .quick-preset-toolbar .card-body { padding: 12px !important; }
            .quick-preset-toolbar .card-body > .d-flex:first-child { align-items: flex-start !important; flex-direction: column; gap: 6px; }
            .quick-preset-toolbar .card-body > .d-flex:last-child { gap: 6px !important; }
            .quick-preset-toolbar .card-body > .d-flex:last-child .btn { flex: 1 1 auto; min-height: 38px; }

            .layout-manager-card > .card-header { padding: 12px !important; }
            .layout-manager-card > .card-header .row { --bs-gutter-y: 8px; }
            #layoutTabs { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
            #layoutTabs .nav-item { margin: 0 !important; min-width: 0; }
            #layoutTabs .nav-link { width: 100%; padding: 9px 6px !important; font-size: 0.8rem; }
            #layoutTabs .nav-link i { margin-right: 4px !important; }
            .layout-manager-card > .card-body { padding: 12px !important; }
            .layout-tab-intro { align-items: flex-start !important; flex-direction: column; gap: 8px; }
            .layout-tab-summary { white-space: normal; }

            .sortable-item { align-items: stretch !important; gap: 10px; padding: 12px !important; }
            .sortable-item > div:first-child { align-items: flex-start !important; width: 100%; margin: 0 !important; gap: 8px !important; }
            .sortable-item > div:first-child > .drag-handle { padding: 10px 8px; margin: 0 !important; flex: 0 0 auto; }
            .sortable-item > div:first-child > .order-badge { width: 28px; height: 28px; margin: 6px 0 0 !important; flex: 0 0 auto; }
            .sortable-item > div:first-child > .flex-grow-1 { min-width: 0; }
            .sortable-item > div:first-child .fs-5 { font-size: 1rem !important; overflow-wrap: anywhere; }
            .sortable-item > div:last-child { width: 100%; flex-wrap: wrap; justify-content: flex-end; gap: 6px !important; padding-top: 10px; border-top: 1px solid #e2e8f0; }
            .sortable-item > div:last-child .switch { margin-right: auto !important; }
            .sortable-item > div:last-child .btn { min-height: 38px; }
            .meta-tag { max-width: 100%; white-space: normal; overflow-wrap: anywhere; }
            .meta-tag code { overflow-wrap: anywhere; }

            .modal-dialog { margin: 8px; max-width: calc(100% - 16px); }
            .modal-content { max-height: calc(100dvh - 16px); }
            .modal-header, .modal-footer { padding: 12px; }
            .modal-body { overflow-y: auto; padding: 12px !important; }
            .toast-container-custom { left: 12px; right: 12px; bottom: 12px; }
        }

        @media (min-width: 768px) and (max-width: 991.98px) {
            main.content { padding: 16px !important; }
            .sortable-item { align-items: flex-start !important; gap: 12px; }
            .sortable-item > div:first-child { min-width: 0; }
            .sortable-item > div:last-child { flex-wrap: wrap; justify-content: flex-end; }
        }
        /* Visual Layout Format Selector (1, 1.5, 2, 2.5, 3, 3.5, 4, 4.5, 5, 5.25) */
        .layout-fmt-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(92px, 1fr));
            gap: 8px;
        }
        .layout-fmt-card {
            border: 1.5px solid #cbd5e1;
            border-radius: 9px;
            background: #fff;
            padding: 8px 6px 7px;
            text-align: center;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }
        .layout-fmt-card:hover {
            border-color: #0A54A0;
            background: #f0f7ff;
            transform: translateY(-1px);
        }
        .layout-fmt-card.active {
            border-color: #0A54A0;
            background: #eff6ff;
            box-shadow: 0 0 0 1px #0A54A0;
        }
        .layout-fmt-preview {
            display: flex;
            align-items: stretch;
            gap: 3px;
            height: 26px;
            margin-bottom: 5px;
            overflow: hidden;
            border-radius: 4px;
            background: #f8fafc;
            padding: 2px;
            border: 1px solid #e2e8f0;
        }
        .layout-fmt-bar {
            height: 100%;
            border-radius: 2px;
            background: #94a3b8;
            flex-shrink: 0;
        }
        .layout-fmt-card.active .layout-fmt-bar {
            background: #0A54A0;
        }
        .layout-fmt-bar.is-peek {
            background: #cbd5e1;
            border: 1px dashed #64748b;
        }
        .layout-fmt-card.active .layout-fmt-bar.is-peek {
            background: #93c5fd;
            border-color: #0A54A0;
        }
        .layout-fmt-label {
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }
        .layout-fmt-card.active .layout-fmt-label {
            color: #0A54A0;
        }
        .layout-fmt-sub {
            font-size: 10px;
            color: #64748b;
            line-height: 1.2;
            margin-top: 1px;
        }
    </style>
</head>

<body data-theme="default" data-layout="fluid" data-sidebar-position="left" data-sidebar-layout="default">
    <div class="wrapper">
        <?php include_once "includes/side-navbar.php"; ?>

        <div class="main">
            <?php include_once "includes/top-navbar.php"; ?>

            <main class="content p-4">
                <div class="container-fluid p-0">
                    
                    <!-- Page Header & Actions -->
                    <div class="home-layout-page-header d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold text-dark">
                                <i class="fas fa-layer-group text-primary me-2"></i>Homepage Layout & Product Manager
                            </h1>
                            <p class="text-muted mb-0">
                                Complete CMS control over desktop and mobile sections: rearrange order, switch between Carousel / Vertical Grid, handpick products, and manage banner slots.
                            </p>
                        </div>
                        <div class="home-layout-actions d-flex gap-2">
                            <div class="dropdown">
                                <button class="btn btn-primary px-3 shadow-sm dropdown-toggle fw-semibold" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-plus me-1"></i> Add Section / Banner
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-lg" style="min-width: 340px; max-height: 480px; overflow-y: auto;">
                                    <li><h6 class="dropdown-header text-uppercase fw-bold text-success"><i class="fas fa-image me-1"></i> Static Banners</h6></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('banner', '1 Full-Width Banner', 1)"><i class="fas fa-image text-success me-2"></i><strong>1 Single Full-Width Banner</strong> <small class="text-muted d-block ms-4">1 Wide banner across the row</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('banner', '2 Square Banners in One Row', 2)"><i class="fas fa-table-cells-large text-success me-2"></i><strong>2 Square Banners in One Row</strong> <small class="text-muted d-block ms-4">Side-by-side 1:1 square banners</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('banner', '3 Banners in One Row', 3)"><i class="fas fa-table-columns text-success me-2"></i><strong>3 Banners in One Row (Grid)</strong> <small class="text-muted d-block ms-4">3 Columns equal banner cards</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('banner', '4 Banners in One Row', 4)"><i class="fas fa-border-all text-success me-2"></i><strong>4 Banners in One Row (Grid)</strong> <small class="text-muted d-block ms-4">4 Columns equal banner cards</small></a></li>
                                    
                                    <li><hr class="dropdown-divider"></li>
                                    <li><h6 class="dropdown-header text-uppercase fw-bold text-primary"><i class="fas fa-sliders me-1"></i> Carousels &amp; Sliders</h6></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('slider', 'Main Hero Banner Slider', 1)"><i class="fas fa-tv text-danger me-2"></i><strong>Main Hero Banner Slider</strong> <small class="text-muted d-block ms-4">Top full-width sliding carousel</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('one_and_half_carousel', '1.5 Peeking Banner Carousel', 1)"><i class="fas fa-arrows-split-up-and-left text-primary me-2"></i><strong>1.5 Peeking Banner Carousel</strong> <small class="text-muted d-block ms-4">1 Slide + 50% next banner peek</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('small_banner_carousel', 'Small Banner Carousel', 1)"><i class="fas fa-film text-info me-2"></i><strong>Small Height Banner Strip Carousel</strong> <small class="text-muted d-block ms-4">Compact height promo slider</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('slider', '3-Card Banner Carousel', 3)"><i class="fas fa-sliders text-primary me-2"></i><strong>3-Card Banner Carousel (Sliding)</strong> <small class="text-muted d-block ms-4">3 Cards visible sliding carousel</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('slider', '4-Card Banner Carousel', 4)"><i class="fas fa-sliders text-primary me-2"></i><strong>4-Card Banner Carousel (Sliding)</strong> <small class="text-muted d-block ms-4">4 Cards visible sliding carousel</small></a></li>

                                    <li><hr class="dropdown-divider"></li>
                                    <li><h6 class="dropdown-header text-uppercase fw-bold text-warning"><i class="fas fa-boxes-stacked me-1"></i> Products &amp; Owl Carousels</h6></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('product_carousel', 'Product Owl Carousel')"><i class="fas fa-sliders-h text-warning me-2"></i><strong>Product Owl Carousel (Sliding)</strong> <small class="text-muted d-block ms-4">Horizontal sliding product carousel</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('compact_product_grid', 'Bestsellers (4-Row Owl Carousel)', 4)"><i class="fas fa-fire text-danger me-2"></i><strong>4-Row Bestseller Owl Carousel</strong> <small class="text-muted d-block ms-4">Multi-row sliding cards</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('mobile_list', 'Vertical 2-Col Product Grid', 2)"><i class="fas fa-th-large text-purple me-2"></i><strong>Vertical 2-Col Product Grid</strong> <small class="text-muted d-block ms-4">2-Column responsive product grid</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('featured_grid', 'Top Selection (Category)', 2, 3)"><i class="fas fa-table-cells text-primary me-2"></i><strong>Top Selection (1 Large + 2 Stacked)</strong> <small class="text-muted d-block ms-4">1 Large featured item + 2 stacked side items</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('featured_grid', 'Featured Product Grid', 3)"><i class="fas fa-th text-info me-2"></i><strong>3-Col Featured Product Grid</strong> <small class="text-muted d-block ms-4">Compact 3-column grid</small></a></li>

                                    <li><hr class="dropdown-divider"></li>
                                    <li><h6 class="dropdown-header text-uppercase fw-bold text-success"><i class="fas fa-folder-tree me-1"></i> Categories &amp; Sub-Categories</h6></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (2x2)', 2, 4)"><i class="fas fa-table-cells text-success me-2"></i><strong>Category Grid (2x2 - 4 Items)</strong> <small class="text-muted d-block ms-4">Pick Main Category + 4 Sub-Categories</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (2x4)', 2, 8)"><i class="fas fa-table-cells-large text-success me-2"></i><strong>Category Grid (2x4 - 8 Items)</strong> <small class="text-muted d-block ms-4">Pick Main Category + 8 Sub-Categories</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (2x6)', 2, 12)"><i class="fas fa-table-columns text-success me-2"></i><strong>Category Grid (2x6 - 12 Items)</strong> <small class="text-muted d-block ms-4">Pick Main Category + 12 Sub-Categories</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (2x8)', 2, 16)"><i class="fas fa-border-all text-success me-2"></i><strong>Category Grid (2x8 - 16 Items)</strong> <small class="text-muted d-block ms-4">Pick Main Category + 16 Sub-Categories</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (3x3)', 3, 9)"><i class="fas fa-th text-success me-2"></i><strong>Category Grid (3x3 - 9 Items)</strong> <small class="text-muted d-block ms-4">Pick Main Category + 9 Sub-Categories</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('category_slide_row', 'Category Slide Strip', 1, 8)"><i class="fas fa-circle-notch text-info me-2"></i><strong>Category Circles Slide Strip</strong> <small class="text-muted d-block ms-4">Circular icons category slider</small></a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('category_mosaic', 'Category Product Mosaic', 2, 8)"><i class="fas fa-puzzle-piece text-danger me-2"></i><strong>Category Product Mosaic</strong> <small class="text-muted d-block ms-4">Grouped categories with products</small></a></li>

                                    <li><hr class="dropdown-divider"></li>
                                    <li><h6 class="dropdown-header text-uppercase fw-bold text-warning"><i class="fas fa-star me-1"></i> Customer Reviews</h6></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openPresetModal('customer_reviews', 'Customer Reviews Carousel', 1)"><i class="fas fa-star text-warning me-2"></i><strong>Customer Reviews Carousel</strong> <small class="text-muted d-block ms-4">Top Rated 4-5★ / Handpicked Reviews</small></a></li>

                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="openCreateModal()"><i class="fas fa-cog text-secondary me-2"></i><strong>Custom Blank Section...</strong></a></li>
                                </ul>
                            </div>
                            <a href="view-banner.php" class="btn btn-outline-secondary px-3">
                                <i class="fas fa-image me-1"></i> All Banners
                            </a>
                        </div>
                    </div>

                    <!-- Quick Preset Cards Toolbar -->
                    <div class="quick-preset-toolbar card border-0 shadow-sm rounded-3 mb-4 bg-white">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="fw-bold text-dark small">
                                    <i class="fas fa-bolt text-warning me-1"></i> 1-Click Quick Add Sections to Homepage:
                                </div>
                                <span class="badge bg-light text-secondary border">Desktop &amp; Mobile Independent</span>
                            </div>
                            <div class="d-flex gap-2 flex-wrap">
                                <!-- Banners -->
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('banner', '1 Full-Width Banner', 1)" title="1 Full-Width Banner">
                                    <i class="fas fa-image me-1"></i> 1 Full Banner
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('banner', '2 Square Banners Row', 2)" title="2 Square Banners in One Row">
                                    <i class="fas fa-table-cells-large me-1"></i> 2 Square Banners
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('banner', '3 Banners in 1 Row', 3)" title="3 Banners in 1 Row">
                                    <i class="fas fa-table-columns me-1"></i> 3 Banners
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('banner', '4 Banners in 1 Row', 4)" title="4 Banners in 1 Row">
                                    <i class="fas fa-border-all me-1"></i> 4 Banners
                                </button>
                                
                                <!-- Carousels -->
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="openPresetModal('slider', 'Main Hero Slider', 1)" title="Hero Banner Slider">
                                    <i class="fas fa-tv me-1"></i> Hero Slider
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="openPresetModal('one_and_half_carousel', '1.5 Peeking Carousel', 1)" title="1.5 Peeking Banner Carousel">
                                    <i class="fas fa-arrows-split-up-and-left me-1"></i> 1.5 Peeking Carousel
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-info fw-semibold" onclick="openPresetModal('small_banner_carousel', 'Small Banner Carousel', 1)" title="Small Height Banner Carousel">
                                    <i class="fas fa-film me-1"></i> Small Banner Carousel
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="openPresetModal('slider', '3-Card Banner Carousel', 3)" title="3-Card Banner Carousel">
                                    <i class="fas fa-sliders me-1"></i> 3-Card Carousel
                                </button>

                                <!-- Products & Owl Carousels -->
                                <button type="button" class="btn btn-sm btn-outline-warning fw-semibold text-dark" onclick="openPresetModal('product_carousel', 'Product Owl Carousel')" title="Product Owl Carousel">
                                    <i class="fas fa-sliders-h me-1 text-warning"></i> Product Owl Carousel
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" onclick="openPresetModal('compact_product_grid', '4-Row Bestseller Carousel', 4, 16)" title="4-Row Bestseller Carousel">
                                    <i class="fas fa-fire me-1"></i> 4-Row Bestsellers
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-purple fw-semibold" onclick="openPresetModal('mobile_list', 'Vertical Product Grid', 2, 8)" title="Vertical 2-Col Product Grid">
                                    <i class="fas fa-th-large me-1"></i> 2-Col Product Grid
                                </button>

                                <!-- Category & Subcategories -->
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (2x2)', 2, 4)" title="Category & Subcategories (2x2)">
                                    <i class="fas fa-table-cells me-1"></i> Category 2x2
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (2x4)', 2, 8)" title="Category & Subcategories (2x4)">
                                    <i class="fas fa-table-cells-large me-1"></i> Category 2x4
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (2x6)', 2, 12)" title="Category & Subcategories (2x6)">
                                    <i class="fas fa-table-columns me-1"></i> Category 2x6
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (2x8)', 2, 16)" title="Category & Subcategories (2x8)">
                                    <i class="fas fa-border-all me-1"></i> Category 2x8
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="openPresetModal('compact_grid', 'Category & Subcategories Grid (3x3)', 3, 9)" title="Category & Subcategories (3x3)">
                                    <i class="fas fa-th me-1"></i> Category 3x3
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-info fw-semibold" onclick="openPresetModal('category_slide_row', 'Category Slide Strip', 1, 8)" title="Category Slide Strip">
                                    <i class="fas fa-circle-notch me-1"></i> Category Circles
                                </button>

                                <!-- Reviews -->
                                <button type="button" class="btn btn-sm btn-outline-warning fw-semibold text-dark" onclick="openPresetModal('customer_reviews', 'Customer Reviews Carousel')" title="Customer Reviews Carousel">
                                    <i class="fas fa-star text-warning me-1"></i> Customer Reviews
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Overview Stats -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-6">
                            <div class="stat-card p-3 d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Desktop Sections</div>
                                    <div class="fs-4 fw-bold text-dark mt-1"><?php echo $desktopCount; ?> <span class="text-success fs-6 fw-normal">(<?php echo $activeDesktop; ?> Active)</span></div>
                                </div>
                                <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                                    <i class="fas fa-desktop fa-lg"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-card p-3 d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Mobile Sections</div>
                                    <div class="fs-4 fw-bold text-dark mt-1"><?php echo $mobileCount; ?> <span class="text-success fs-6 fw-normal">(<?php echo $activeMobile; ?> Active)</span></div>
                                </div>
                                <div class="p-3 bg-success-subtle text-success rounded-circle">
                                    <i class="fas fa-mobile-alt fa-lg"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-card p-3 d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Active Banner Sections</div>
                                    <div class="fs-4 fw-bold text-dark mt-1"><?php echo $totalBannerSections; ?></div>
                                </div>
                                <div class="p-3 bg-info-subtle text-info rounded-circle">
                                    <i class="fas fa-images fa-lg"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="stat-card p-3 d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Live Banners Uploaded</div>
                                    <div class="fs-4 fw-bold text-dark mt-1"><?php echo $totalBanners; ?></div>
                                </div>
                                <div class="p-3 bg-warning-subtle text-warning rounded-circle">
                                    <i class="fas fa-photo-film fa-lg"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Layout Manager Card with Tabs & Live Search -->
                    <div class="layout-manager-card card shadow-sm border-0 rounded-3">
                        <div class="card-header bg-white border-bottom p-3">
                            <div class="row g-3 align-items-center">
                                <!-- Layout Tabs -->
                                <div class="col-lg-5 col-12">
                                    <ul class="nav nav-pills" id="layoutTabs" role="tablist">
                                        <li class="nav-item me-2" role="presentation">
                                            <button class="nav-link <?php echo !$isMobileActive ? 'active' : ''; ?> px-4 py-2 fw-semibold" id="desktop-tab"
                                                data-bs-toggle="tab" data-bs-target="#desktop-pane" type="button"
                                                role="tab">
                                                <i class="fas fa-desktop me-2"></i>Desktop Homepage (<?php echo $desktopCount; ?>)
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link <?php echo $isMobileActive ? 'active' : ''; ?> px-4 py-2 fw-semibold" id="mobile-tab" data-bs-toggle="tab"
                                                data-bs-target="#mobile-pane" type="button" role="tab">
                                                <i class="fas fa-mobile-alt me-2"></i>Mobile Homepage (<?php echo $mobileCount; ?>)
                                            </button>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Live Search Bar -->
                                <div class="col-lg-4 col-md-7 col-12">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                                        <input type="text" id="sectionSearchInput" class="form-control border-start-0 bg-light"
                                            placeholder="Search sections by name, key, action..." oninput="filterSections()" onsearch="filterSections()" onkeydown="if(event.key==='Escape'){clearSearch();}">
                                        <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()" title="Clear search">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Type Filter -->
                                <div class="col-lg-3 col-md-5 col-12">
                                    <select id="typeFilterSelect" class="form-select bg-light" onchange="filterSections()">
                                        <option value="">All Section Types</option>
                                        <option value="product">🛍️ Product Carousels &amp; Grids</option>
                                        <option value="banner">🖼️ Banner &amp; Slider Sections</option>
                                        <option value="category">📂 Categories &amp; Mosaics</option>
                                        <option value="reviews">⭐ Customer Reviews</option>
                                        <option value="widget">🧩 Widgets (Gift Finder, Bulk, etc.)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <div class="tab-content" id="layoutTabContent">
                                
                                <!-- ================= DESKTOP TAB PANE ================= -->
                                <div class="tab-pane fade <?php echo !$isMobileActive ? 'show active' : ''; ?>" id="desktop-pane" role="tabpanel">
                                    <div class="layout-tab-intro d-flex justify-content-between align-items-center mb-3">
                                        <div class="layout-tab-help text-muted small">
                                            <i class="fas fa-arrows-up-down me-1 text-primary"></i>
                                            Drag & drop using the handle <i class="fas fa-grip-vertical text-muted"></i> to reorder. Changes save instantly.
                                        </div>
                                        <div class="layout-tab-summary badge bg-light text-dark border px-3 py-2">
                                            Showing <span id="desktop-count"><?php echo $desktopCount; ?></span> sections
                                        </div>
                                    </div>

                                    <div id="desktop-list" class="list-group">
                                        <?php foreach ($desktopSections as $index => $sec): ?>
                                            <?php renderSectionItem($sec, $index + 1); ?>
                                        <?php endforeach; ?>
                                        <?php if (empty($desktopSections)): ?>
                                            <div class="layout-empty-state text-center p-4 border rounded-3 bg-white">
                                                <i class="fas fa-layer-group text-primary fs-3 mb-2"></i>
                                                <div class="fw-semibold text-dark">No desktop sections yet</div>
                                                <div class="text-muted small mb-3">Add a banner, product row, or category section to start building the desktop homepage.</div>
                                                <button type="button" class="btn btn-primary btn-sm" onclick="openCreateModal()"><i class="fas fa-plus me-1"></i>Add first section</button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- ================= MOBILE TAB PANE ================= -->
                                <div class="tab-pane fade <?php echo $isMobileActive ? 'show active' : ''; ?>" id="mobile-pane" role="tabpanel">
                                    <div class="layout-tab-intro d-flex justify-content-between align-items-center mb-3">
                                        <div class="layout-tab-help text-muted small">
                                            <i class="fas fa-arrows-up-down me-1 text-success"></i>
                                            Drag & drop using the handle <i class="fas fa-grip-vertical text-muted"></i> to reorder. Changes save instantly.
                                        </div>
                                        <div class="layout-tab-summary badge bg-light text-dark border px-3 py-2">
                                            Showing <span id="mobile-count"><?php echo $mobileCount; ?></span> sections
                                        </div>
                                    </div>

                                    <div id="mobile-list" class="list-group">
                                        <?php foreach ($mobileSections as $index => $sec): ?>
                                            <?php renderSectionItem($sec, $index + 1); ?>
                                        <?php endforeach; ?>
                                        <?php if (empty($mobileSections)): ?>
                                            <div class="layout-empty-state text-center p-4 border rounded-3 bg-white">
                                                <i class="fas fa-mobile-alt text-primary fs-3 mb-2"></i>
                                                <div class="fw-semibold text-dark">No mobile sections yet</div>
                                                <div class="text-muted small mb-3">Add a mobile banner, product row, or category section to start building the mobile homepage.</div>
                                                <button type="button" class="btn btn-primary btn-sm" onclick="openCreateModal()"><i class="fas fa-plus me-1"></i>Add first section</button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- ================= ADD/EDIT SECTION MODAL ================= -->
    <div class="modal fade" id="sectionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <form id="sectionForm" onsubmit="saveSection(event)" enctype="multipart/form-data">
                    <input type="hidden" id="section-id" name="id">
                    <input type="hidden" id="section-page-target" name="page_target" value="desktop">
                    <input type="hidden" id="product-specific-ids" name="product_ids" value="">
                    <input type="hidden" id="banners-submitted" name="banners_submitted" value="0">

                    <div class="modal-header bg-light border-bottom py-3">
                        <h5 class="modal-title fw-bold text-dark" id="modalTitle">
                            <i class="fas fa-sliders-h text-primary me-2"></i>Configure Section
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4">
                        
                        <!-- Core Settings -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Section Label (Display Title) <span class="text-muted small fw-normal">(Optional)</span></label>
                                <input type="text" class="form-control" id="section-label" name="label"
                                    placeholder="e.g. Top Selection / Bestseller (Leave empty if no title needed)">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Section Type / Layout Format <span class="text-danger">*</span></label>
                                <select class="form-select" id="section-type" name="section_type" onchange="handleTypeChange(this.value)">
                                    <optgroup label="🖼️ Static Banners">
                                        <option value="banner">Static Banner Grid (1 Full, 2 Square, 3-Col, 4-Col Grid)</option>
                                    </optgroup>
                                    <optgroup label="🎠 Carousels &amp; Sliders">
                                        <option value="slider">Hero / Multi-Slide Banner Carousel (1, 2, 3, or 4 visible)</option>
                                        <option value="one_and_half_carousel">1.5 Peeking Banner Carousel (1 Banner + 50% Next Peek)</option>
                                        <option value="small_banner_carousel">Small Height Banner Strip Carousel</option>
                                        <option value="banner_category_slider">Banner &amp; Category Slider</option>
                                    </optgroup>
                                    <optgroup label="🛍️ Product Sections &amp; Grids">
                                        <option value="mobile_list">Vertical 2-Column Product Grid (Responsive List)</option>
                                        <option value="featured_grid">Featured Product Grid (3-Col)</option>
                                    </optgroup>
                                    <optgroup label="🦉 Product Owl Carousels">
                                        <option value="product_carousel">Product Owl Carousel (Horizontal Sliding)</option>
                                        <option value="compact_product_grid">Multi-Row Bestseller Carousel (4 Rows / Owl Carousel)</option>
                                    </optgroup>
                                    <optgroup label="📂 Categories &amp; Sub-Categories">
                                        <option value="compact_grid">Category &amp; Subcategories Grid (2x2 or 3x3 with Main Cat)</option>
                                        <option value="category_home_section">Category Home Section (Synced with Edit Category)</option>
                                        <option value="category_slide_row">Category Circles Slide Strip</option>
                                        <option value="category_mosaic">Category Product Mosaic (Grouped/Flat)</option>
                                    </optgroup>
                                    <optgroup label="⭐ Customer Reviews">
                                        <option value="customer_reviews">Customer Reviews Carousel (Top Rated / Handpicked)</option>
                                    </optgroup>
                                    <optgroup label="🧩 Widgets &amp; Special Sections">
                                        <option value="custom_carousel">Custom Carousel (Synced from Manage Carousels)</option>
                                        <option value="gift_finder">Gift Finder Widget</option>
                                        <option value="bulk_widget">Bulk Order Widget</option>
                                        <option value="brand_directory">Brand Directory Section</option>
                                        <option value="why_us">Why Us Section</option>
                                        <option value="footer">Footer Section</option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>

                        <!-- Visual Visible-Cards / Layout Format Picker (Desktop & Mobile) -->
                        <div class="mb-4 p-3 rounded-3 border bg-light" id="layout-format-box">
                            <input type="hidden" id="section-layout-format" name="layout_format" value="">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div>
                                    <label class="form-label fw-bold mb-0 small text-dark">
                                        <i class="fas fa-columns text-primary me-1"></i> Cards Per Row / Carousel Format
                                    </label>
                                    <div class="text-muted" style="font-size: 11px;">
                                        Desktop: minimum <strong>4.5</strong> cards (4.5–7). Mobile: choose <strong>1–4.5</strong> cards (including peek like 1.5, 2.5, 3.5).
                                    </div>
                                </div>
                                <span class="badge bg-primary" id="layoutFormatDeviceBadge">Desktop View</span>
                            </div>
                            <div class="layout-fmt-grid" id="layoutFormatGrid"></div>
                        </div>

                        <div class="row g-3 mb-4" id="section-key-container">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Section Key Identifier</label>
                                <input type="text" class="form-control font-monospace" id="section-key" name="section_key"
                                    placeholder="e.g. mobile_top_selection_custom">
                                <div class="form-text text-muted">Internal system key used to fetch banners and sync state.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Status</label>
                                <select class="form-select" id="section-status" name="status">
                                    <option value="active">Active (Visible)</option>
                                    <option value="inactive">Inactive (Hidden)</option>
                                </select>
                            </div>
                        </div>

                        <hr class="my-4 text-muted">

                        <!-- ================= PRODUCT SECTION CONFIGURATIONS ================= -->
                        <div id="product-options" style="display: none;">
                            <h6 class="fw-bold text-dark mb-3">
                                <i class="fas fa-boxes-stacked text-warning me-2"></i>Product Display & Source Settings
                            </h6>

                            <!-- Product Limit & Badge Text (Card layout format is controlled once at the top visual picker) -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">
                                        Product Count <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group mb-2">
                                        <input type="number" class="form-control fw-bold fs-5 text-primary" id="product-limit" name="product_limit"
                                            value="8" min="1" max="50" oninput="updateRequiredCountDisplay()">
                                        <span class="input-group-text bg-light">Items</span>
                                    </div>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <span class="text-muted small me-1 align-self-center">Presets:</span>
                                        <button type="button" class="preset-badge-btn" onclick="setProductLimit(4)">4</button>
                                        <button type="button" class="preset-badge-btn" onclick="setProductLimit(6)">6</button>
                                        <button type="button" class="preset-badge-btn" onclick="setProductLimit(8)">8</button>
                                        <button type="button" class="preset-badge-btn" onclick="setProductLimit(10)">10</button>
                                        <button type="button" class="preset-badge-btn" onclick="setProductLimit(12)">12</button>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Badge Text (Top Card Tag)</label>
                                    <input type="text" class="form-control" id="product-badge-text" name="badge_text"
                                        placeholder="e.g. CUSTOMIZABLE, BESTSELLER">
                                    <div class="d-flex gap-1 flex-wrap mt-2">
                                        <span class="text-muted small me-1 align-self-center">Presets:</span>
                                        <button type="button" class="preset-badge-btn" onclick="setBadge('CUSTOMIZABLE')">CUSTOMIZABLE</button>
                                        <button type="button" class="preset-badge-btn" onclick="setBadge('BESTSELLER')">BESTSELLER</button>
                                        <button type="button" class="preset-badge-btn" onclick="setBadge('MIN 30% OFF')">MIN 30% OFF</button>
                                        <button type="button" class="preset-badge-btn" onclick="setBadge('TRENDING')">TRENDING</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Source Strategy Switcher -->
                            <div class="card bg-light border p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <label class="form-label fw-bold text-dark mb-0">
                                        <i class="fas fa-filter text-primary me-1"></i> Product Source Strategy
                                    </label>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="source-tab-btn active" id="btn-mode-auto" onclick="setProductSourceMode('auto')">
                                            <i class="fas fa-bolt text-warning me-1"></i> Auto-Filter (By Tag/Category)
                                        </button>
                                        <button type="button" class="source-tab-btn" id="btn-mode-handpicked" onclick="setProductSourceMode('handpicked')">
                                            <i class="fas fa-hand-pointer text-success me-1"></i> Handpicked Products (Curated)
                                        </button>
                                    </div>
                                </div>

                                <!-- Mode A: Auto-Filter Fields -->
                                <div id="source-mode-auto-fields">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Filter Tag / Action</label>
                                            <select class="form-select" id="product-api-action" name="api_action">
                                                <option value="bestseller">Bestseller Products</option>
                                                <option value="top_selection">Top Selection Products</option>
                                                <option value="discount_for_you">Discount For You / Deals</option>
                                                <option value="top_rated">Top Rated Products</option>
                                                <option value="top_deal">Top Deals by Categories</option>
                                                <option value="new_arrivals">New Arrivals</option>
                                                <option value="grouped_categories">Grouped Categories</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Category Filter (Optional)</label>
                                            <select class="form-select" id="product-category-id" name="category_ids">
                                                <option value="">-- All Categories (Default) --</option>
                                                <optgroup label="🌟 Main Categories (Level 1)">
                                                    <?php foreach ($level1Categories as $cat): ?>
                                                        <option value="<?php echo $cat['id']; ?>">
                                                            <?php echo htmlspecialchars($cat['name']); ?> (ID: <?php echo $cat['id']; ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                                <optgroup label="📂 Sub-Parent Categories (Level 2)">
                                                    <?php foreach ($level2Categories as $cat): ?>
                                                        <option value="<?php echo $cat['id']; ?>">
                                                            <?php echo htmlspecialchars($cat['name']); ?><?php echo !empty($cat['parent_name']) ? ' &bull; [' . htmlspecialchars($cat['parent_name']) . ']' : ''; ?> (ID: <?php echo $cat['id']; ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Mode B: Handpicked Search & Multi-Select Picker -->
                                <div id="source-mode-handpicked-fields" style="display: none;">
                                    <div class="alert alert-info py-2 px-3 mb-3 small d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-info-circle me-1"></i>
                                            Type product name, SKU or ID to search. Click on a product to add it.
                                        </div>
                                        <div class="fw-bold" id="selectionStatusBadge">
                                            Selected: <span id="selectedCountText" class="text-primary">0</span> / <span id="requiredCountText">8</span>
                                        </div>
                                    </div>

                                    <!-- Search Input with Dropdown -->
                                    <div class="product-search-wrapper mb-3">
                                        <div class="input-group">
                                            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                            <input type="text" class="form-control" id="productPickerSearch"
                                                placeholder="Search product by title, SKU, or ID (e.g. Mug, T-Shirt, 102)..."
                                                autocomplete="off"
                                                oninput="onProductSearchInput(this.value)"
                                                onfocus="onProductSearchFocus()">
                                            <button class="btn btn-outline-secondary" type="button" onclick="clearProductSearch()">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>

                                        <!-- Results Dropdown -->
                                        <div id="productSearchResults" class="product-search-dropdown shadow">
                                            <!-- Dynamically populated via AJAX -->
                                        </div>
                                    </div>

                                    <!-- Selected Products Tray -->
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold small text-dark">
                                            <i class="fas fa-check-double text-success me-1"></i> Selected Products Tray
                                        </span>
                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 small" onclick="clearAllSelectedProducts()">
                                            <i class="fas fa-trash me-1"></i> Clear All
                                        </button>
                                    </div>

                                    <div id="selectedProductsContainer" class="selected-prod-grid">
                                        <div class="text-center text-muted p-4 w-100" id="emptySelectedNotice">
                                            <i class="fas fa-box-open fa-2x mb-2 text-muted"></i>
                                            <div>No products selected yet. Search above to handpick products!</div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold">Background Image URL (Optional)</label>
                                    <input type="text" class="form-control" id="product-bg-image" name="background_image_url"
                                        placeholder="e.g. ./bg/flashsale.png">
                                </div>
                            </div>
                        </div>

                        <!-- ================= BANNER & SLIDER CONFIGURATIONS ================= -->
                        <div id="banner-slider-options" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold text-dark mb-0">
                                    <i class="fas fa-images text-success me-2"></i>Banner Grid & Carousel Slots
                                </h6>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="add-slide-btn" onclick="addNewSlideSlot()">
                                    <i class="fas fa-plus me-1"></i> Add New Slide / Banner Slot
                                </button>
                            </div>

                            <div class="row g-3 mb-3" id="banner-columns-row">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" id="columns-label">Columns Per Row (Layout Grid)</label>
                                    <select class="form-select" id="section-columns" name="columns_per_row">
                                        <option value="1">1 Column (Full Width Single Banner)</option>
                                        <option value="2">2 Columns (Square 1:1 Side-by-Side Banners)</option>
                                        <option value="3">3 Columns (3 Banners Grid)</option>
                                        <option value="4">4 Columns (4 Columns Grid)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <div class="alert alert-info py-2 px-3 mb-0 small">
                                        <i class="fas fa-info-circle me-1"></i>
                                        For <strong>2 Square Banners in One Row</strong>, set <strong>2 Columns</strong>. Desktop and Mobile images can be uploaded individually.
                                    </div>
                                </div>
                            </div>

                            <div class="fw-semibold text-muted small mb-2" id="slots-header-text">Banner Slots & Uploaded Images:</div>
                            <div id="slots-container">
                                <!-- Dynamically generated slots -->
                            </div>
                        </div>

                        <!-- ================= CUSTOMER REVIEWS CONFIGURATIONS ================= -->
                        <div id="review-options" style="display: none;">
                            <h6 class="fw-bold text-dark mb-3">
                                <i class="fas fa-star text-warning me-2"></i>Customer Reviews Settings
                            </h6>

                            <!-- Review Limit -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">
                                        Number of Reviews to Display <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group mb-2">
                                        <input type="number" class="form-control fw-bold fs-5 text-warning" id="review-limit" name="review_limit_input"
                                            value="5" min="1" max="20" oninput="updateRequiredReviewCountDisplay()">
                                        <span class="input-group-text bg-light">Reviews</span>
                                    </div>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <span class="text-muted small me-1 align-self-center">Presets:</span>
                                        <button type="button" class="preset-badge-btn" onclick="setReviewLimit(4)">4</button>
                                        <button type="button" class="preset-badge-btn" onclick="setReviewLimit(5)">5 (Default)</button>
                                        <button type="button" class="preset-badge-btn" onclick="setReviewLimit(6)">6</button>
                                        <button type="button" class="preset-badge-btn" onclick="setReviewLimit(8)">8</button>
                                        <button type="button" class="preset-badge-btn" onclick="setReviewLimit(10)">10</button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="alert alert-info py-2 px-3 mb-0 small">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Mobile view me ek row me <strong>2 customer reviews</strong> side-by-side show hote hain. 4 ya 5-6 reviews recommend kiya jata he.
                                    </div>
                                </div>
                            </div>

                            <!-- Review Source Strategy Switcher -->
                            <div class="card bg-light border p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <label class="form-label fw-bold text-dark mb-0">
                                        <i class="fas fa-filter text-primary me-1"></i> Reviews Source Strategy
                                    </label>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="source-tab-btn active" id="btn-review-mode-auto" onclick="setReviewSourceMode('auto')">
                                            <i class="fas fa-bolt text-warning me-1"></i> Top 4-5 Rated (Default Auto)
                                        </button>
                                        <button type="button" class="source-tab-btn" id="btn-review-mode-handpicked" onclick="setReviewSourceMode('handpicked')">
                                            <i class="fas fa-hand-pointer text-success me-1"></i> Select Specific Reviews
                                        </button>
                                    </div>
                                </div>

                                <!-- Mode A: Auto Top Rated Notice -->
                                <div id="review-source-mode-auto-fields">
                                    <div class="alert alert-success py-3 px-3 mb-0">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <i class="fas fa-check-circle text-success fs-5"></i>
                                            <strong class="text-dark">Top Rated 4-5 Star Approved Reviews Mode (Active)</strong>
                                        </div>
                                        <div class="small text-muted">
                                            Backend automatically highest-rated (5-star & 4-star) verified customer reviews ko fetch karke home page pr display karega.
                                        </div>
                                    </div>
                                </div>

                                <!-- Mode B: Handpicked Search & Multi-Select Picker -->
                                <div id="review-source-mode-handpicked-fields" style="display: none;">
                                    <div class="alert alert-info py-2 px-3 mb-3 small d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-info-circle me-1"></i>
                                            Customer name, review comment ya product search karein aur home page pr dikhane ke liye add karein.
                                        </div>
                                        <div class="fw-bold" id="reviewSelectionStatusBadge">
                                            Selected: <span id="selectedReviewCountText" class="text-primary">0</span> / <span id="requiredReviewCountText">5</span>
                                        </div>
                                    </div>

                                    <!-- Search Input with Dropdown -->
                                    <div class="product-search-wrapper mb-3">
                                        <div class="input-group">
                                            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                            <input type="text" class="form-control" id="reviewPickerSearch"
                                                placeholder="Search review by customer name, rating, product or text (e.g. Ankur, Fast delivery, 5)..."
                                                autocomplete="off"
                                                oninput="onReviewSearchInput(this.value)"
                                                onfocus="onReviewSearchFocus()">
                                            <button class="btn btn-outline-secondary" type="button" onclick="clearReviewSearch()">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>

                                        <!-- Results Dropdown -->
                                        <div id="reviewSearchResults" class="product-search-dropdown shadow">
                                            <!-- Dynamically populated via AJAX -->
                                        </div>
                                    </div>

                                    <!-- Selected Reviews Tray -->
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold small text-dark">
                                            <i class="fas fa-check-double text-success me-1"></i> Selected Reviews Tray (Custom Sequence)
                                        </span>
                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 small" onclick="clearAllSelectedReviews()">
                                            <i class="fas fa-trash me-1"></i> Clear All
                                        </button>
                                    </div>

                                    <div id="selectedReviewsContainer" class="selected-prod-grid">
                                        <div class="text-center text-muted p-4 w-100" id="emptySelectedReviewsNotice">
                                            <i class="fas fa-comments fa-2x mb-2 text-muted"></i>
                                            <div>No specific reviews selected yet. Search above to handpick reviews!</div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- ================= CATEGORY & SUBCATEGORY CONFIGURATIONS ================= -->
                        <div id="category-options" style="display: none;">
                            <h6 class="fw-bold text-dark mb-3">
                                <i class="fas fa-folder-tree text-success me-2"></i>Category &amp; Sub-Category Settings
                            </h6>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">
                                        <i class="fas fa-folder-open text-primary me-1"></i> Main Parent Category <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select fw-semibold" id="category-main-select" name="category_ids" onchange="onMainCategoryChange(this.value)">
                                        <option value="">-- Choose Main Category --</option>
                                        <optgroup label="🌟 Main Parent Categories (Level 1)">
                                            <?php foreach ($level1Categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>">
                                                    <?php echo htmlspecialchars($cat['name']); ?> (ID: <?php echo $cat['id']; ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                        <optgroup label="📂 Sub-Parent Categories (Level 2)">
                                            <?php foreach ($level2Categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>">
                                                    <?php echo htmlspecialchars($cat['name']); ?><?php echo !empty($cat['parent_name']) ? ' &bull; [' . htmlspecialchars($cat['parent_name']) . ']' : ''; ?> (ID: <?php echo $cat['id']; ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    </select>
                                    <div class="form-text text-muted">Is main category ke sabhi subcategories automatically neeche load honge.</div>
                                </div>

                                <div class="col-md-3 col-6">
                                    <label class="form-label fw-semibold">Layout Format</label>
                                    <select class="form-select fw-semibold" id="category-grid-columns" onchange="syncCategoryColumns(this.value)">
                                        <option value="2x2">2x2 Grid (4 Items)</option>
                                        <option value="2x3">2x3 Grid (6 Items)</option>
                                        <option value="2x4">2x4 Grid (8 Items)</option>
                                        <option value="2x6">2x6 Grid (12 Items)</option>
                                        <option value="2x8">2x8 Grid (16 Items)</option>
                                        <option value="3x2">3x2 Grid (6 Items)</option>
                                        <option value="3x3">3x3 Grid (9 Items)</option>
                                        <option value="1x1">1 Row (Circles Slide Strip)</option>
                                    </select>
                                </div>

                                <div class="col-md-3 col-6">
                                    <label class="form-label fw-semibold">Offer / Badge Tag</label>
                                    <input type="text" class="form-control" id="category-offer-text" name="badge_text" placeholder="e.g. Min. 30% off">
                                    <div class="d-flex gap-1 flex-wrap mt-1">
                                        <button type="button" class="preset-badge-btn" onclick="setCategoryOffer('Min. 30% off')">Min 30%</button>
                                        <button type="button" class="preset-badge-btn" onclick="setCategoryOffer('Up to 50% off')">Up to 50%</button>
                                        <button type="button" class="preset-badge-btn" onclick="setCategoryOffer('Flat 40% off')">Flat 40%</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Subcategories Multi-Selector -->
                            <div class="card bg-light border p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-bold text-dark mb-0">
                                        <i class="fas fa-sitemap text-primary me-1"></i> Select Sub-Categories to Display
                                    </label>
                                    <div class="d-flex gap-2 align-items-center">
                                        <span class="badge bg-primary px-2 py-1" id="subcatSelectedCountBadge">Selected: 0</span>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="selectAllSubcategories(true)">Select All</button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="selectAllSubcategories(false)">Deselect All</button>
                                    </div>
                                </div>
                                <input type="hidden" id="category-sub-ids" name="sub_category_ids" value="">
                                <div id="subcategoriesContainer" class="subcat-chips-container">
                                    <div class="text-muted small p-3 text-center w-100">
                                        <i class="fas fa-info-circle me-1"></i> Upar Main Category choose karein to sub-categories load honge.
                                    </div>
                                </div>
                            </div>

                            <!-- Category Home Design, Format & Styling (Synced with Add/Edit Category) -->
                            <div class="card border-primary border-opacity-25 bg-white shadow-sm p-3 mb-3" id="cat-design-sync-card">
                                <input type="hidden" name="sync_category_config" id="sync-category-config" value="1">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                                    <div>
                                        <span class="fw-bold text-dark">
                                            <i class="fas fa-palette text-primary me-1"></i> Category Home Design, Format &amp; Background
                                        </span>
                                        <div class="small text-muted">Same options as Add/Edit Category — yahan save karne par category table bhi sync hota hai.</div>
                                    </div>
                                    <a href="#" target="_blank" id="cat-full-editor-link" class="btn btn-sm btn-outline-primary fw-semibold" style="display: none;">
                                        <i class="fas fa-external-link-alt me-1"></i> Open Full Category Editor
                                    </a>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">Home Design</label>
                                        <select class="form-select form-select-sm fw-semibold" id="cat-home-design" name="cat_home_design">
                                            <option value="">-- Default / None --</option>
                                            <?php foreach ($deskDesignsList as $dKey => $dMeta): ?>
                                                <option value="<?php echo htmlspecialchars($dKey); ?>">
                                                    <?php echo htmlspecialchars($dMeta['label']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text small" id="cat-design-hint">Select Design 1 (6-Card + Img), Design 2 (4-Card Quad), or Design 3 (Spotlight 1+2).</div>
                                    </div>

                                    <!-- Desktop Format Picker -->
                                    <div class="col-md-4" id="cat-desktop-format-wrap">
                                        <label class="form-label fw-semibold small">Desktop Row Format</label>
                                        <select class="form-select form-select-sm fw-semibold" id="cat-desktop-format" name="cat_desktop_format">
                                            <?php foreach ($deskFormatsList as $fKey => $fMeta): ?>
                                                <option value="<?php echo htmlspecialchars($fKey); ?>">
                                                    <?php echo htmlspecialchars($fMeta['label']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text small">Large side image Left/Right or 3 Columns.</div>
                                    </div>

                                    <!-- Mobile Layout Picker -->
                                    <div class="col-md-4" id="cat-mobile-layout-wrap" style="display: none;">
                                        <label class="form-label fw-semibold small">Mobile Vertical Layout</label>
                                        <select class="form-select form-select-sm fw-semibold" id="cat-mobile-layout" name="cat_mobile_layout">
                                            <?php foreach ($mobLayoutsList as $lKey => $lMeta): ?>
                                                <option value="<?php echo htmlspecialchars($lKey); ?>">
                                                    <?php echo htmlspecialchars($lMeta['label']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-2" id="cat-mobile-count-wrap" style="display: none;">
                                        <label class="form-label fw-semibold small">Mobile Cards</label>
                                        <select class="form-select form-select-sm fw-semibold" id="cat-mobile-format" name="cat_mobile_format">
                                            <option value="4">4 Cards</option>
                                            <option value="6">6 Cards</option>
                                            <option value="8">8 Cards</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4" id="cat-home-tag-wrap">
                                        <label class="form-label fw-semibold small">Home Tag / Slogan</label>
                                        <input type="text" class="form-control form-control-sm" id="cat-home-tag" name="cat_home_tag" placeholder="e.g. Trending Now / Min. 30% Off">
                                        <div class="form-text small">Shown on desktop category section header.</div>
                                    </div>
                                </div>

                                <!-- Media Uploads: Side/Big Banner Image + Background Image -->
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><i class="fas fa-image text-primary me-1"></i>Side / Big Banner Image</label>
                                        <div id="cat-side-img-preview" class="mb-2"></div>
                                        <input type="file" class="form-control form-control-sm" id="cat-side-image-file" name="cat_side_image" accept="image/*">
                                        <div class="form-check mt-1" id="cat-side-remove-wrap" style="display: none;">
                                            <input class="form-check-input" type="checkbox" id="remove-cat-side-image" name="remove_cat_side_image" value="1">
                                            <label class="form-check-label small text-danger" for="remove-cat-side-image">Remove current side image on save</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><i class="fas fa-fill-drip text-success me-1"></i>Section Background Image (Optional)</label>
                                        <div id="cat-bg-img-preview" class="mb-2"></div>
                                        <input type="file" class="form-control form-control-sm" id="cat-bg-image-file" name="cat_bg_image" accept="image/*">
                                        <div class="form-check mt-1" id="cat-bg-remove-wrap" style="display: none;">
                                            <input class="form-check-input" type="checkbox" id="remove-cat-bg-image" name="remove_cat_bg_image" value="1">
                                            <label class="form-check-label small text-danger" for="remove-cat-bg-image">Remove current background image on save</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Background Styling -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Card Background Color Code / Preset</label>
                                    <div class="input-group mb-2">
                                        <input type="text" class="form-control font-monospace" id="category-bg-color" name="cat_bg_color" placeholder="#00a8ec or color code" oninput="syncCategoryColorPicker(this.value)">
                                        <input type="color" class="form-control form-control-color" id="category-color-picker" value="#00a8ec" title="Choose color" onchange="setCategoryBgColor(this.value)">
                                    </div>
                                    <div class="d-flex gap-1 flex-wrap align-items-center">
                                        <span class="text-muted small me-1">Presets:</span>
                                        <button type="button" class="color-preset-btn" style="background:#00a8ec;" onclick="setCategoryBgColor('#00a8ec')" title="Blue"></button>
                                        <button type="button" class="color-preset-btn" style="background:#4ba3b0;" onclick="setCategoryBgColor('#4ba3b0')" title="Teal"></button>
                                        <button type="button" class="color-preset-btn" style="background:#c3bfdb;" onclick="setCategoryBgColor('#c3bfdb')" title="Purple"></button>
                                        <button type="button" class="color-preset-btn" style="background:#668bbd;" onclick="setCategoryBgColor('#668bbd')" title="Slate"></button>
                                        <button type="button" class="color-preset-btn" style="background:#f4b3eb;" onclick="setCategoryBgColor('#f4b3eb')" title="Pastel Pink"></button>
                                        <button type="button" class="color-preset-btn" style="background:#f59e0b;" onclick="setCategoryBgColor('#f59e0b')" title="Amber"></button>
                                        <button type="button" class="color-preset-btn" style="background:#10b981;" onclick="setCategoryBgColor('#10b981')" title="Green"></button>
                                        <button type="button" class="color-preset-btn" style="background:#f8fafc;" onclick="setCategoryBgColor('#f8fafc')" title="Light Gray"></button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="alert alert-info py-2 px-3 mb-0 small">
                                        <i class="fas fa-info-circle me-1"></i>
                                        <strong>2x2 Grid</strong> me 4 sub-categories and <strong>3x3 Grid</strong> me 9 sub-categories display hote hain. Agar custom sub-categories select nahi karenge to default sub-categories automatically display hongi.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ================= WIDGET CONFIGURATIONS ================= -->
                        <div id="widget-options" style="display: none;">
                            <div class="alert alert-primary py-3 px-3 mb-0">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fas fa-cube text-primary fs-5"></i>
                                    <strong class="text-dark">Dynamic Interactive Widget Section</strong>
                                </div>
                                <div class="small text-muted">
                                    Yeh section homepage pr dynamic widget component ke roop me render hota he. Iska title aur status upar se change kiya ja sakta he.
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="modal-footer bg-light border-top py-3">
                        <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4 fw-semibold" id="saveBtn">
                            <i class="fas fa-save me-1"></i> Save Layout Section
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div class="toast-container-custom">
        <div id="liveToast" class="toast align-items-center text-white bg-dark border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body fs-6 py-2 px-3" id="toastMessage">
                    Action executed successfully.
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        let slideIndexCounter = 0;
        let selectedProducts = [];
        let productSourceMode = 'auto'; // 'auto' or 'handpicked'
        let searchDebounceTimer = null;

        let selectedReviews = [];
        let reviewSourceMode = 'auto'; // 'auto' or 'handpicked'
        let reviewSearchDebounceTimer = null;

        document.addEventListener("DOMContentLoaded", function () {
            // Initialize Sortable for Desktop and Mobile Lists
            const desktopList = document.getElementById('desktop-list');
            const mobileList = document.getElementById('mobile-list');

            if (desktopList) {
                new Sortable(desktopList, {
                    handle: '.drag-handle',
                    animation: 200,
                    ghostClass: 'sortable-ghost',
                    delay: 120,
                    delayOnTouchOnly: true,
                    touchStartThreshold: 5,
                    onEnd: function () {
                        saveOrder('desktop');
                        updateOrderBadges('desktop-list');
                    }
                });
            }

            if (mobileList) {
                new Sortable(mobileList, {
                    handle: '.drag-handle',
                    animation: 200,
                    ghostClass: 'sortable-ghost',
                    delay: 120,
                    delayOnTouchOnly: true,
                    touchStartThreshold: 5,
                    onEnd: function () {
                        saveOrder('mobile');
                        updateOrderBadges('mobile-list');
                    }
                });
            }

            // Sync page target and persist active tab on tab switch
            const tabElList = document.querySelectorAll('#layoutTabs button[data-bs-toggle="tab"]');
            tabElList.forEach(tabEl => {
                tabEl.addEventListener('shown.bs.tab', event => {
                    const targetId = event.target.id;
                    const pageTarget = targetId.includes('mobile') ? 'mobile' : 'desktop';
                    document.getElementById('section-page-target').value = pageTarget;
                    localStorage.setItem('pm_active_layout_tab', pageTarget);
                    if (window.history && window.history.replaceState) {
                        const nextUrl = new URL(window.location.href);
                        nextUrl.searchParams.set('tab', pageTarget);
                        window.history.replaceState(null, '', nextUrl.toString());
                    }
                    filterSections();
                });
            });

            // Restore active tab from localStorage if not specified in URL (`?tab=` or `?target=`)
            const urlParams = new URLSearchParams(window.location.search);
            const urlTab = urlParams.get('tab') || urlParams.get('target');
            if (!urlTab) {
                const savedTab = localStorage.getItem('pm_active_layout_tab');
                if (savedTab === 'mobile') {
                    const mobBtn = document.getElementById('mobile-tab');
                    if (mobBtn && !mobBtn.classList.contains('active')) {
                        const tab = new bootstrap.Tab(mobBtn);
                        tab.show();
                    }
                }
            }

            // Close search dropdowns on outside click
            document.addEventListener('click', function(e) {
                const prodWrapper = document.querySelector('#product-options .product-search-wrapper');
                if (prodWrapper && !prodWrapper.contains(e.target)) {
                    const res = document.getElementById('productSearchResults');
                    if (res) res.style.display = 'none';
                }
                const revWrapper = document.querySelector('#review-options .product-search-wrapper');
                if (revWrapper && !revWrapper.contains(e.target)) {
                    const revRes = document.getElementById('reviewSearchResults');
                    if (revRes) revRes.style.display = 'none';
                }
            });

            // Highlight newly created or duplicated section
            const highlightId = sessionStorage.getItem('pm_highlight_section');
            if (highlightId) {
                sessionStorage.removeItem('pm_highlight_section');
                setTimeout(() => {
                    const item = document.querySelector(`[data-id="${highlightId}"]`);
                    if (item) {
                        item.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        item.style.transition = 'all 0.4s ease';
                        item.style.boxShadow = '0 0 0 3px #10b981, 0 8px 24px rgba(16, 185, 129, 0.25)';
                        item.style.borderColor = '#10b981';
                        showToast('Section duplicated and placed right below successfully!');
                        setTimeout(() => {
                            item.style.boxShadow = '';
                            item.style.borderColor = '';
                        }, 3500);
                    }
                }, 300);
            }

            // Deep-link direct Edit modal from Manage Carousels (`?target=desktop&edit_id=5`)
            const editIdParam = urlParams.get('edit_id');
            if (editIdParam) {
                const targetCard = document.querySelector(`[data-id="${CSS.escape(editIdParam)}"]`);
                if (targetCard) {
                    const inMobile = Boolean(targetCard.closest('#mobile-pane'));
                    const tabBtn = document.getElementById(inMobile ? 'mobile-tab' : 'desktop-tab');
                    if (tabBtn && !tabBtn.classList.contains('active')) {
                        new bootstrap.Tab(tabBtn).show();
                    }
                    setTimeout(() => {
                        targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        targetCard.style.transition = 'all 0.35s ease';
                        targetCard.style.boxShadow = '0 0 0 3px #0A54A0, 0 8px 24px rgba(10, 84, 160, 0.22)';
                        targetCard.style.borderColor = '#0A54A0';
                        const editBtn = targetCard.querySelector(`[data-edit-section-id="${CSS.escape(editIdParam)}"]`);
                        if (editBtn) editBtn.click();
                        setTimeout(() => {
                            targetCard.style.boxShadow = '';
                            targetCard.style.borderColor = '';
                        }, 3000);
                    }, 250);
                }
            }

            document.body.style.opacity = '1';
        });

        // Escape HTML special characters to prevent broken attributes / XSS
        function escapeHtml(val) {
            return String(val ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // Show toast notification
        function showToast(message, isSuccess = true) {
            const toastEl = document.getElementById('liveToast');
            const toastMessage = document.getElementById('toastMessage');
            toastEl.className = `toast align-items-center text-white ${isSuccess ? 'bg-success' : 'bg-danger'} border-0 shadow-lg`;
            toastMessage.innerHTML = `<i class="fas ${isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle'} me-2"></i> ${escapeHtml(message)}`;
            const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
            toast.show();
        }

        // Live search and filter sections
        function filterSections() {
            const searchInput = document.getElementById('sectionSearchInput');
            const typeSelect = document.getElementById('typeFilterSelect');
            const activeTabEl = document.querySelector('#layoutTabs .nav-link.active');
            if (!activeTabEl) return;

            const query = (searchInput?.value || '').toLowerCase().trim();
            const typeFilter = typeSelect?.value || '';
            const activeTab = activeTabEl.id;
            const listId = activeTab.includes('desktop') ? 'desktop-list' : 'mobile-list';
            const countId = activeTab.includes('desktop') ? 'desktop-count' : 'mobile-count';
            const listEl = document.getElementById(listId);
            if (!listEl) return;

            const items = listEl.querySelectorAll('.sortable-item');
            let visibleCount = 0;

            items.forEach(item => {
                const text = (
                    item.textContent + ' ' +
                    (item.dataset.type || '') + ' ' +
                    (item.dataset.key || '') + ' ' +
                    (item.dataset.action || '')
                ).toLowerCase();
                const type = (item.dataset.type || '').toLowerCase();
                const action = (item.dataset.action || '').toLowerCase();

                const matchesQuery = query === '' || text.includes(query);
                let matchesType = true;

                if (typeFilter === 'product') {
                    matchesType = ['product_carousel', 'mobile_list', 'compact_product_grid', 'featured_grid'].includes(type)
                        || (type === 'custom_carousel' && !action.includes('category'));
                } else if (typeFilter === 'banner') {
                    matchesType = ['banner', 'slider', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel'].includes(type);
                } else if (typeFilter === 'category') {
                    matchesType = ['compact_grid', 'compact_category_grid', 'category_home_section', 'category_mosaic', 'category_slide_row', 'category_strip'].includes(type)
                        || (type === 'custom_carousel' && action.includes('category'));
                } else if (typeFilter === 'reviews') {
                    matchesType = ['customer_reviews', 'reviews', 'customer_review_carousel'].includes(type);
                } else if (typeFilter === 'widget') {
                    matchesType = ['gift_finder', 'bulk_widget', 'brand_directory', 'why_us', 'footer'].includes(type);
                }

                // IMPORTANT: .sortable-item uses Bootstrap .d-flex (display: flex !important),
                // so inline style.display = 'none' is ignored — toggle d-none / d-flex classes instead.
                if (matchesQuery && matchesType) {
                    item.classList.remove('d-none');
                    item.classList.add('d-flex');
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.classList.remove('d-flex');
                    item.classList.add('d-none');
                    item.style.display = '';
                }
            });

            // Show helpful empty state when search/filter yields 0 results
            let emptySearchEl = listEl.querySelector('.js-search-empty-state');
            if (items.length > 0 && visibleCount === 0) {
                if (!emptySearchEl) {
                    emptySearchEl = document.createElement('div');
                    emptySearchEl.className = 'js-search-empty-state text-center p-4 border rounded-3 bg-white text-muted';
                    listEl.appendChild(emptySearchEl);
                }
                emptySearchEl.innerHTML = `<i class="fas fa-search fa-lg mb-2 text-secondary d-block"></i>
                    <div class="fw-semibold text-dark">No sections found</div>
                    <div class="small mb-2">No sections match <strong>${escapeHtml(query || typeFilter)}</strong>.</div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="clearSearch()"><i class="fas fa-times me-1"></i>Clear Search</button>`;
                emptySearchEl.classList.remove('d-none');
            } else if (emptySearchEl) {
                emptySearchEl.classList.add('d-none');
            }

            const countEl = document.getElementById(countId);
            if (countEl) countEl.textContent = visibleCount;
        }

        function clearSearch() {
            document.getElementById('sectionSearchInput').value = '';
            document.getElementById('typeFilterSelect').value = '';
            filterSections();
        }

        function updateOrderBadges(listId) {
            const items = document.querySelectorAll(`#${listId} .sortable-item`);
            items.forEach((item, index) => {
                const badge = item.querySelector('.order-badge');
                if (badge) {
                    badge.textContent = `#${index + 1}`;
                }
            });
        }

        function saveOrder(target) {
            const listId = target === 'desktop' ? 'desktop-list' : 'mobile-list';
            const ids = Array.from(document.querySelectorAll(`#${listId} [data-id]`)).map(el => el.dataset.id);

            fetch('api/home-layout-api.php?action=reorder', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: ids })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('Section order reordered successfully!');
                } else {
                    showToast(data.error || 'Failed to reorder sections', false);
                }
            })
            .catch(err => {
                showToast('Network error while reordering', false);
            });
        }

        function toggleSection(id, checked, inputEl) {
            const status = checked ? 'active' : 'inactive';
            const card = document.querySelector(`.sortable-item[data-id="${id}"]`);
            fetch('api/home-layout-api.php?action=toggle', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id, status: status })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(`Section is now ${status}`);
                    if (card) {
                        const existingBadge = card.querySelector('.inactive-status-badge');
                        if (status === 'inactive' && !existingBadge) {
                            const pill = card.querySelector('.type-pill');
                            if (pill) {
                                pill.insertAdjacentHTML('afterend', '<span class="badge bg-secondary text-white inactive-status-badge">Hidden / Inactive</span>');
                            }
                        } else if (status === 'active' && existingBadge) {
                            existingBadge.remove();
                        }
                    }
                } else {
                    if (inputEl) inputEl.checked = !checked;
                    showToast(data.error || 'Failed to toggle status', false);
                }
            })
            .catch(() => {
                if (inputEl) inputEl.checked = !checked;
                showToast('Error toggling status', false);
            });
        }

        function duplicateSection(id) {
            if (confirm('Duplicate this section structure?')) {
                fetch('api/home-layout-api.php?action=duplicate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const activeTab = document.querySelector('#layoutTabs button.active')?.id || 'desktop-tab';
                        const target = data.page_target || (activeTab.includes('mobile') ? 'mobile' : 'desktop');
                        localStorage.setItem('pm_active_layout_tab', target);
                        if (data.id) {
                            sessionStorage.setItem('pm_highlight_section', data.id);
                        }
                        const nextUrl = new URL(window.location.href);
                        nextUrl.searchParams.set('tab', target);
                        window.location.href = nextUrl.toString();
                    } else {
                        showToast(data.error || 'Failed to duplicate section', false);
                    }
                })
                .catch(err => showToast('Error duplicating section', false));
            }
        }

        function deleteSection(id) {
            if (confirm('Are you sure you want to delete this section? All associated layout configs will be removed.')) {
                fetch('api/home-layout-api.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const activeTab = document.querySelector('#layoutTabs button.active')?.id || 'desktop-tab';
                        const target = activeTab.includes('mobile') ? 'mobile' : 'desktop';
                        localStorage.setItem('pm_active_layout_tab', target);
                        const nextUrl = new URL(window.location.href);
                        nextUrl.searchParams.set('tab', target);
                        window.location.href = nextUrl.toString();
                    } else {
                        showToast(data.error || 'Failed to delete section', false);
                    }
                })
                .catch(err => showToast('Error deleting section', false));
            }
        }

        function setPanelInputsEnabled(panelEl, enabled) {
            if (!panelEl) return;
            panelEl.querySelectorAll('input, select, textarea').forEach(el => {
                // Prevent hidden duplicate field names (badge_text, category_ids, background_image_url)
                // from overwriting the visible active panel on FormData submit.
                el.disabled = !enabled;
            });
        }

        function handleTypeChange(type) {
            const isBannerOrSlider = ['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel'].includes(type);
            const isProduct = ['product_carousel', 'compact_product_grid', 'mobile_list'].includes(type);
            const isCategory = ['compact_grid', 'compact_category_grid', 'category_slide_row', 'category_mosaic', 'category_home_section', 'featured_grid'].includes(type);
            const isReview = ['customer_reviews', 'reviews', 'customer_review_carousel'].includes(type);
            const isWidget = ['gift_finder', 'bulk_widget', 'brand_directory', 'why_us', 'footer'].includes(type);

            const bannerOpts = document.getElementById('banner-slider-options');
            if (bannerOpts) {
                bannerOpts.style.display = isBannerOrSlider ? 'block' : 'none';
                setPanelInputsEnabled(bannerOpts, isBannerOrSlider);
            }

            const productOpts = document.getElementById('product-options');
            if (productOpts) {
                productOpts.style.display = isProduct ? 'block' : 'none';
                setPanelInputsEnabled(productOpts, isProduct);
            }

            const catOpts = document.getElementById('category-options');
            if (catOpts) {
                catOpts.style.display = isCategory ? 'block' : 'none';
                setPanelInputsEnabled(catOpts, isCategory);
            }

            const reviewOpts = document.getElementById('review-options');
            if (reviewOpts) {
                reviewOpts.style.display = isReview ? 'block' : 'none';
                setPanelInputsEnabled(reviewOpts, isReview);
            }

            const widgetOpts = document.getElementById('widget-options');
            if (widgetOpts) {
                widgetOpts.style.display = isWidget ? 'block' : 'none';
                setPanelInputsEnabled(widgetOpts, isWidget);
            }

            // Show the 4.5-7 Cards/Row visual format picker ONLY for product carousels.
            // Banner sliders & static banner grids use the 1-4 columns selector so hero/3-col/4-col sliders aren't clobbered to 5.
            const showFmtPicker = ['product_carousel', 'compact_product_grid'].includes(type);
            const fmtBox = document.getElementById('layout-format-box');
            if (fmtBox) {
                fmtBox.style.display = showFmtPicker ? 'block' : 'none';
                const fmtInput = document.getElementById('section-layout-format');
                if (fmtInput) {
                    fmtInput.disabled = !showFmtPicker;
                    if (!showFmtPicker && isBannerOrSlider) fmtInput.value = '';
                }
                if (showFmtPicker) {
                    const targetDev = document.getElementById('section-page-target')?.value || 'desktop';
                    renderLayoutFormatPicker(targetDev, fmtInput?.value || '');
                }
            }

            // Show legacy banner columns dropdown (1-4 columns) for all banner/slider sections
            const bannerColsRow = document.getElementById('banner-columns-row');
            if (bannerColsRow) {
                bannerColsRow.style.display = isBannerOrSlider ? '' : 'none';
            }

            const bannersSubmittedEl = document.getElementById('banners-submitted');
            if (bannersSubmittedEl && !isBannerOrSlider) {
                bannersSubmittedEl.value = '0';
            }

            const addSlideBtn = document.getElementById('add-slide-btn');
            const columnsLabel = document.getElementById('columns-label');
            const slotsHeaderText = document.getElementById('slots-header-text');

            if (type === 'slider' || type === 'one_and_half_carousel' || type === 'peeking_slider' || type === 'small_banner_carousel' || type === 'small_banner_slider' || type === 'small_height_carousel') {
                if (addSlideBtn) addSlideBtn.style.display = 'inline-block';
                if (columnsLabel) columnsLabel.textContent = 'Visible Slides / Layout';
                if (slotsHeaderText) slotsHeaderText.textContent = 'Upload Carousel / Slider Slide Images:';
            } else if (type === 'banner') {
                if (addSlideBtn) addSlideBtn.style.display = 'none';
                if (columnsLabel) columnsLabel.textContent = 'Grid Columns Per Row';
                if (slotsHeaderText) slotsHeaderText.textContent = 'Upload Banner Images (Equal to Column count):';

                const cols = document.getElementById('section-columns').value;
                const currentSlots = document.querySelectorAll('#slots-container .slot-card').length;
                if (currentSlots === 0) {
                    generateSlotsForBanner(cols);
                }
            } else if (isCategory) {
                const targetDev = document.getElementById('section-page-target')?.value || 'desktop';
                toggleCategoryDeviceControls(targetDev);
                const currentMainCat = document.getElementById('category-main-select')?.value;
                if (currentMainCat) {
                    loadSubcategories(currentMainCat, document.getElementById('category-sub-ids')?.value || '');
                }
            }
        }

        const LAYOUT_FORMAT_OPTIONS = {
            mobile: [
                { val: '1',    label: '1',    sub: 'Full Card' },
                { val: '1.5',  label: '1.5',  sub: '1 + Peek' },
                { val: '2',    label: '2',    sub: '2 Cards' },
                { val: '2.5',  label: '2.5',  sub: '2 + Peek' },
                { val: '3',    label: '3',    sub: '3 Cards' },
                { val: '3.5',  label: '3.5',  sub: '3 + Peek' },
                { val: '4',    label: '4',    sub: '4 Cards' },
                { val: '4.5',  label: '4.5',  sub: '4 + Peek' },
            ],
            desktop: [
                { val: '4.5',  label: '4.5',  sub: 'Min Default' },
                { val: '5',    label: '5',    sub: '5 Cards' },
                { val: '5.25', label: '5.25', sub: '5 + Peek' },
                { val: '5.5',  label: '5.5',  sub: '5 + Half' },
                { val: '6',    label: '6',    sub: '6 Cards' },
                { val: '6.5',  label: '6.5',  sub: '6 + Half' },
                { val: '7',    label: '7',    sub: '7 Cards' },
            ]
        };

        function buildFormatPreviewBars(val) {
            const num = parseFloat(val) || 1;
            const full = Math.floor(num);
            const frac = num - full;
            const totalUnits = full + (frac > 0 ? frac : 0);
            let html = '';
            for (let i = 0; i < full; i++) {
                const pct = ((1 / totalUnits) * 100).toFixed(2);
                html += `<span class="layout-fmt-bar" style="width:${pct}%"></span>`;
            }
            if (frac > 0.05) {
                const pct = ((frac / totalUnits) * 100).toFixed(2);
                html += `<span class="layout-fmt-bar is-peek" style="width:${pct}%"></span>`;
            }
            return html;
        }

        function renderLayoutFormatPicker(device, selectedVal) {
            const isMob = device === 'mobile';
            const badge = document.getElementById('layoutFormatDeviceBadge');
            if (badge) {
                badge.textContent = isMob ? 'Mobile View' : 'Desktop View';
                badge.className = isMob ? 'badge bg-info text-dark' : 'badge bg-primary';
            }
            const grid = document.getElementById('layoutFormatGrid');
            if (!grid) return;
            const opts = isMob ? LAYOUT_FORMAT_OPTIONS.mobile : LAYOUT_FORMAT_OPTIONS.desktop;
            const normalizedSelected = selectedVal ? String(parseFloat(selectedVal)) : '';
            grid.innerHTML = opts.map(opt => {
                const active = (normalizedSelected !== '' && normalizedSelected === String(parseFloat(opt.val))) ? 'active' : '';
                return `<button type="button" class="layout-fmt-card ${active}" data-fmt="${opt.val}" onclick="selectLayoutFormat('${opt.val}')">
                    <div class="layout-fmt-preview">${buildFormatPreviewBars(opt.val)}</div>
                    <div class="layout-fmt-label">${opt.label}</div>
                    <div class="layout-fmt-sub">${opt.sub}</div>
                </button>`;
            }).join('');
        }

        function selectLayoutFormat(val) {
            const hidden = document.getElementById('section-layout-format');
            if (hidden) hidden.value = val;
            document.querySelectorAll('#layoutFormatGrid .layout-fmt-card').forEach(btn => {
                btn.classList.toggle('active', String(parseFloat(btn.dataset.fmt)) === String(parseFloat(val)));
            });
            const rounded = Math.max(1, Math.min(4, Math.round(parseFloat(val) || 1)));
            const secCols = document.getElementById('section-columns');
            if (secCols && secCols.querySelector(`option[value="${rounded}"]`)) secCols.value = String(rounded);
        }

        document.getElementById('section-columns').addEventListener('change', function () {
            const type = document.getElementById('section-type').value;
            if (type === 'banner') {
                generateSlotsForBanner(this.value);
            }
        });

        function generateSlotsForBanner(count) {
            const pageTarget = document.getElementById('section-page-target')?.value || 'desktop';
            const container = document.getElementById('slots-container');
            const targetCount = Math.max(1, parseInt(count) || 1);

            // Preserve any existing slot values/images when resizing column count
            const existingCards = Array.from(container.querySelectorAll('.slot-card'));
            const saved = existingCards.map(card => ({
                title: card.querySelector('input[name^="banner_titles"]')?.value || '',
                target_url: card.querySelector('input[name^="banner_targets"]')?.value || '',
                image_url_desktop: card.querySelector('input[name^="existing_desktop"]')?.value || '',
                image_url_mobile: card.querySelector('input[name^="existing_mobile"]')?.value || ''
            }));

            container.innerHTML = '';
            slideIndexCounter = 0;

            for (let i = 0; i < targetCount; i++) {
                appendSlotHTML(i, `Banner Image #${i + 1}`, false, false, saved[i] || {}, pageTarget);
            }
            slideIndexCounter = targetCount;
            const bs = document.getElementById('banners-submitted');
            if (bs) bs.value = '1';
        }

        function generateSlotsForSlider(count) {
            const pageTarget = document.getElementById('section-page-target')?.value || 'desktop';
            const container = document.getElementById('slots-container');
            container.innerHTML = '';
            slideIndexCounter = 0;

            for (let i = 0; i < count; i++) {
                appendSlotHTML(i, `Slide #${i + 1}`, false, true, {}, pageTarget);
            }
            slideIndexCounter = count;
            const bs = document.getElementById('banners-submitted');
            if (bs) bs.value = '1';
        }

        function addNewSlideSlot() {
            const pageTarget = document.getElementById('section-page-target')?.value || 'desktop';
            appendSlotHTML(slideIndexCounter, `Slide #${slideIndexCounter + 1}`, false, true, {}, pageTarget);
            slideIndexCounter++;
            const bs = document.getElementById('banners-submitted');
            if (bs) bs.value = '1';
        }

        function removeSlideSlot(elementId) {
            const slotEl = document.getElementById(elementId);
            if (slotEl) slotEl.remove();
            const bs = document.getElementById('banners-submitted');
            if (bs) bs.value = '1';
        }

        function appendSlotHTML(index, labelText, isRequired, isDeletable, banner = {}, pageTarget = 'desktop') {
            const container = document.getElementById('slots-container');
            const elementId = `slot-card-${index}`;

            let deleteBtnHtml = '';
            if (isDeletable) {
                deleteBtnHtml = `
                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="removeSlideSlot('${elementId}')">
                        <i class="fas fa-times me-1"></i> Remove
                    </button>
                `;
            }

            const existingDesktop = banner.image_url_desktop || banner.large || '';
            const existingMobile = banner.image_url_mobile || banner.small || '';
            const currentImg = (pageTarget === 'mobile') ? (existingMobile || existingDesktop) : (existingDesktop || existingMobile);
            const safeDesk = escapeHtml(existingDesktop);
            const safeMob = escapeHtml(existingMobile);
            const safeCurrent = escapeHtml(currentImg);
            const safeTitle = escapeHtml(banner.title || '');
            const safeTarget = escapeHtml(banner.target_url || banner.target || '');

            const previewImg = currentImg 
                ? `<img src="${safeCurrent}" class="preview-img-thumbnail ms-2" id="${elementId}-preview-img" alt="preview">` 
                : `<img src="" class="preview-img-thumbnail ms-2 d-none" id="${elementId}-preview-img" alt="preview">`;

            let imageUploadInputs = '';
            if (pageTarget === 'mobile') {
                imageUploadInputs = `
                    <input type="hidden" name="existing_mobile[${index}]" value="${safeMob || safeDesk}">
                    <input type="hidden" name="existing_desktop[${index}]" value="${safeDesk || safeMob}">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">
                            <i class="fas fa-mobile-alt text-primary me-1"></i> Upload Mobile Banner Image
                            ${currentImg ? '<span class="badge bg-success ms-1">Saved</span>' : ''}
                        </label>
                        <input type="file" class="form-control form-control-sm" name="images_mobile[${index}]" accept="image/*" onchange="previewSlotFile(this, '${elementId}-preview-img')">
                    </div>
                `;
            } else {
                imageUploadInputs = `
                    <input type="hidden" name="existing_desktop[${index}]" value="${safeDesk}">
                    <input type="hidden" name="existing_mobile[${index}]" value="${safeMob}">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">
                            <i class="fas fa-desktop text-primary me-1"></i> Upload Desktop Image
                            ${existingDesktop ? '<span class="badge bg-success ms-1">Saved</span>' : ''}
                        </label>
                        <input type="file" class="form-control form-control-sm" name="images_desktop[${index}]" accept="image/*" onchange="previewSlotFile(this, '${elementId}-preview-img')">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">
                            <i class="fas fa-mobile-alt text-secondary me-1"></i> Upload Mobile Image (Optional)
                            ${existingMobile ? '<span class="badge bg-info ms-1">Saved</span>' : ''}
                        </label>
                        <input type="file" class="form-control form-control-sm" name="images_mobile[${index}]" accept="image/*">
                    </div>
                `;
            }

            const slotHtml = `
                <div class="slot-card shadow-sm border p-3 mb-2 rounded bg-light" id="${elementId}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold text-dark d-flex align-items-center">
                            ${escapeHtml(labelText)}
                            ${previewImg}
                        </div>
                        ${deleteBtnHtml}
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Title / Caption</label>
                            <input type="text" class="form-control form-control-sm" name="banner_titles[${index}]" value="${safeTitle}" placeholder="Banner Title">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Target URL / Redirect Link</label>
                            <input type="text" class="form-control form-control-sm" name="banner_targets[${index}]" value="${safeTarget}" placeholder="e.g. /allproducts?category=gifts">
                        </div>
                    </div>
                    <div class="row g-2 mt-2">
                        ${imageUploadInputs}
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', slotHtml);
        }

        function previewSlotFile(input, imgElementId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById(imgElementId);
                    if (img) {
                        img.src = e.target.result;
                        img.classList.remove('d-none');
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // ================= PRODUCT PICKER & SOURCE MANAGEMENT =================
        function setProductSourceMode(mode) {
            productSourceMode = mode;
            const btnAuto = document.getElementById('btn-mode-auto');
            const btnHandpicked = document.getElementById('btn-mode-handpicked');
            const fieldsAuto = document.getElementById('source-mode-auto-fields');
            const fieldsHandpicked = document.getElementById('source-mode-handpicked-fields');

            if (mode === 'handpicked') {
                btnHandpicked.classList.add('active');
                btnAuto.classList.remove('active');
                fieldsHandpicked.style.display = 'block';
                fieldsAuto.style.display = 'none';
                updateRequiredCountDisplay();
            } else {
                btnAuto.classList.add('active');
                btnHandpicked.classList.remove('active');
                fieldsAuto.style.display = 'block';
                fieldsHandpicked.style.display = 'none';
            }
        }

        function setProductLimit(limit) {
            document.getElementById('product-limit').value = limit;
            updateRequiredCountDisplay();
        }

        function setBadge(text) {
            document.getElementById('product-badge-text').value = text;
        }

        function updateRequiredCountDisplay() {
            const limit = parseInt(document.getElementById('product-limit').value) || 0;
            const reqEl = document.getElementById('requiredCountText');
            if (reqEl) reqEl.textContent = limit;
            
            const selEl = document.getElementById('selectedCountText');
            if (selEl) selEl.textContent = selectedProducts.length;

            const badge = document.getElementById('selectionStatusBadge');
            if (badge) {
                if (selectedProducts.length >= limit && limit > 0) {
                    badge.className = 'fw-bold text-success';
                } else {
                    badge.className = 'fw-bold text-danger';
                }
            }
        }

        function onProductSearchFocus() {
            const val = document.getElementById('productPickerSearch').value;
            fetchProductSearchResults(val);
        }

        function onProductSearchInput(val) {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                fetchProductSearchResults(val);
            }, 250);
        }

        function clearProductSearch() {
            document.getElementById('productPickerSearch').value = '';
            document.getElementById('productSearchResults').style.display = 'none';
        }

        function fetchProductSearchResults(query) {
            const resContainer = document.getElementById('productSearchResults');
            resContainer.innerHTML = '<div class="p-3 text-center text-muted small"><i class="fas fa-spinner fa-spin me-1"></i> Searching products...</div>';
            resContainer.style.display = 'block';

            fetch(`api/home-layout-api.php?action=search_products&q=${encodeURIComponent(query)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data && data.data.length > 0) {
                        renderProductSearchResults(data.data);
                    } else {
                        resContainer.innerHTML = '<div class="p-3 text-center text-muted small">No products found matching query.</div>';
                    }
                })
                .catch(err => {
                    resContainer.innerHTML = '<div class="p-3 text-center text-danger small">Error searching products.</div>';
                });
        }

        function renderProductSearchResults(products) {
            const resContainer = document.getElementById('productSearchResults');
            resContainer.innerHTML = '';

            products.forEach(p => {
                const isSelected = selectedProducts.some(sp => sp.id == p.id);
                const item = document.createElement('div');
                item.className = 'product-search-item';
                
                const thumb = escapeHtml(p.thumbnail_image || 'img/icons/icon-48x48.png');
                const price = escapeHtml(p.offer_price || p.price || '0.00');
                const name = escapeHtml(p.name || 'Unnamed Product');
                const sku = escapeHtml(p.sku || 'N/A');
                
                item.innerHTML = `
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <img src="${thumb}" class="prod-thumb-mini" alt="${name}" onerror="this.src='img/icons/icon-48x48.png'">
                        <div class="min-w-0">
                            <div class="fw-semibold text-dark text-truncate" style="max-width: 320px;">${name}</div>
                            <div class="small text-muted">ID: #${escapeHtml(p.id)} | SKU: ${sku} | ₹${price}</div>
                        </div>
                    </div>
                    <div class="prod-pick-action"></div>
                `;
                const actionWrap = item.querySelector('.prod-pick-action');
                const btn = document.createElement('button');
                btn.type = 'button';
                if (isSelected) {
                    btn.className = 'btn btn-sm btn-success py-0 px-2';
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-check"></i> Added';
                } else {
                    btn.className = 'btn btn-sm btn-primary py-0 px-2';
                    btn.innerHTML = '<i class="fas fa-plus"></i> Add';
                    btn.addEventListener('click', () => addProductToSelection(p));
                }
                actionWrap.appendChild(btn);
                resContainer.appendChild(item);
            });
        }

        function addProductToSelection(p) {
            if (!selectedProducts.some(sp => sp.id == p.id)) {
                selectedProducts.push(p);
                renderSelectedProductsTray();
                syncProductIdsHidden();
                fetchProductSearchResults(document.getElementById('productPickerSearch').value);
                showToast(`Added: ${p.name}`);
            }
        }

        function removeSelectedProduct(id) {
            selectedProducts = selectedProducts.filter(sp => sp.id != id);
            renderSelectedProductsTray();
            syncProductIdsHidden();
            fetchProductSearchResults(document.getElementById('productPickerSearch').value);
        }

        function clearAllSelectedProducts() {
            if (confirm('Clear all handpicked products from this section?')) {
                selectedProducts = [];
                renderSelectedProductsTray();
                syncProductIdsHidden();
            }
        }

        function moveSelectedProduct(index, direction) {
            const newIndex = index + direction;
            if (newIndex >= 0 && newIndex < selectedProducts.length) {
                const temp = selectedProducts[index];
                selectedProducts[index] = selectedProducts[newIndex];
                selectedProducts[newIndex] = temp;
                renderSelectedProductsTray();
                syncProductIdsHidden();
            }
        }

        function renderSelectedProductsTray() {
            const container = document.getElementById('selectedProductsContainer');
            container.innerHTML = '';

            if (selectedProducts.length === 0) {
                container.innerHTML = `
                    <div class="text-center text-muted p-4 w-100" id="emptySelectedNotice">
                        <i class="fas fa-box-open fa-2x mb-2 text-muted"></i>
                        <div>No products selected yet. Search above to handpick products!</div>
                    </div>
                `;
                updateRequiredCountDisplay();
                return;
            }

            selectedProducts.forEach((p, idx) => {
                const thumb = escapeHtml(p.thumbnail_image || p.image || 'img/icons/icon-48x48.png');
                const price = escapeHtml(p.offer_price || p.selling_price || p.price || '0.00');
                const name = escapeHtml(p.name || 'Unnamed Product');
                const card = document.createElement('div');
                card.className = 'selected-prod-item';

                const canMoveLeft = idx > 0;
                const canMoveRight = idx < selectedProducts.length - 1;

                card.innerHTML = `
                    <span class="badge bg-primary position-absolute top-0 start-0 m-1" style="font-size: 0.65rem;">#${idx + 1}</span>
                    <img src="${thumb}" class="prod-thumb" alt="${name}" onerror="this.src='img/icons/icon-48x48.png'">
                    <div class="prod-info">
                        <div class="prod-name" title="${name}">${name}</div>
                        <div class="prod-meta">ID: #${escapeHtml(p.id)} | ₹${price}</div>
                    </div>
                    <div class="prod-actions">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light py-0 px-1" title="Move earlier" onclick="moveSelectedProduct(${idx}, -1)" ${canMoveLeft ? '' : 'disabled'}>
                                <i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i>
                            </button>
                            <button type="button" class="btn btn-light py-0 px-1" title="Move later" onclick="moveSelectedProduct(${idx}, 1)" ${canMoveRight ? '' : 'disabled'}>
                                <i class="fas fa-chevron-right" style="font-size: 0.7rem;"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 mt-1" title="Remove" onclick="removeSelectedProduct(${parseInt(p.id, 10)})">
                            <i class="fas fa-times" style="font-size: 0.75rem;"></i>
                        </button>
                    </div>
                `;
                container.appendChild(card);
            });

            updateRequiredCountDisplay();
        }

        function syncProductIdsHidden() {
            const hidden = document.getElementById('product-specific-ids');
            const secType = document.getElementById('section-type').value;
            const isReview = ['customer_reviews', 'reviews', 'customer_review_carousel'].includes(secType);

            if (isReview) {
                if (reviewSourceMode === 'handpicked') {
                    hidden.value = selectedReviews.map(r => r.id).join(',');
                } else {
                    hidden.value = '';
                }
            } else {
                if (productSourceMode === 'handpicked') {
                    hidden.value = selectedProducts.map(p => p.id).join(',');
                } else {
                    hidden.value = '';
                }
            }
        }

        // ================= REVIEW PICKER & SOURCE MANAGEMENT =================
        function setReviewSourceMode(mode) {
            reviewSourceMode = mode;
            const btnAuto = document.getElementById('btn-review-mode-auto');
            const btnHandpicked = document.getElementById('btn-review-mode-handpicked');
            const fieldsAuto = document.getElementById('review-source-mode-auto-fields');
            const fieldsHandpicked = document.getElementById('review-source-mode-handpicked-fields');

            if (mode === 'handpicked') {
                btnHandpicked.classList.add('active');
                btnAuto.classList.remove('active');
                fieldsHandpicked.style.display = 'block';
                fieldsAuto.style.display = 'none';
                updateRequiredReviewCountDisplay();
            } else {
                btnAuto.classList.add('active');
                btnHandpicked.classList.remove('active');
                fieldsAuto.style.display = 'block';
                fieldsHandpicked.style.display = 'none';
            }
            syncProductIdsHidden();
        }

        function setReviewLimit(limit) {
            document.getElementById('review-limit').value = limit;
            document.getElementById('product-limit').value = limit;
            updateRequiredReviewCountDisplay();
        }

        function updateRequiredReviewCountDisplay() {
            const limit = parseInt(document.getElementById('review-limit').value) || 0;
            const reqEl = document.getElementById('requiredReviewCountText');
            if (reqEl) reqEl.textContent = limit;
            
            const selEl = document.getElementById('selectedReviewCountText');
            if (selEl) selEl.textContent = selectedReviews.length;

            const badge = document.getElementById('reviewSelectionStatusBadge');
            if (badge) {
                if (selectedReviews.length >= limit && limit > 0) {
                    badge.className = 'fw-bold text-success';
                } else {
                    badge.className = 'fw-bold text-danger';
                }
            }
        }

        function onReviewSearchFocus() {
            const val = document.getElementById('reviewPickerSearch').value;
            fetchReviewSearchResults(val);
        }

        function onReviewSearchInput(val) {
            clearTimeout(reviewSearchDebounceTimer);
            reviewSearchDebounceTimer = setTimeout(() => {
                fetchReviewSearchResults(val);
            }, 250);
        }

        function clearReviewSearch() {
            document.getElementById('reviewPickerSearch').value = '';
            document.getElementById('reviewSearchResults').style.display = 'none';
        }

        function fetchReviewSearchResults(query) {
            const resContainer = document.getElementById('reviewSearchResults');
            resContainer.innerHTML = '<div class="p-3 text-center text-muted small"><i class="fas fa-spinner fa-spin me-1"></i> Searching reviews...</div>';
            resContainer.style.display = 'block';

            fetch(`api/home-layout-api.php?action=search_reviews&q=${encodeURIComponent(query)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data && data.data.length > 0) {
                        renderReviewSearchResults(data.data);
                    } else {
                        resContainer.innerHTML = '<div class="p-3 text-center text-muted small">No reviews found matching query.</div>';
                    }
                })
                .catch(err => {
                    resContainer.innerHTML = '<div class="p-3 text-center text-danger small">Error searching reviews.</div>';
                });
        }

        function renderReviewSearchResults(reviews) {
            const resContainer = document.getElementById('reviewSearchResults');
            resContainer.innerHTML = '';

            reviews.forEach(r => {
                const isSelected = selectedReviews.some(sr => sr.id == r.id);
                const item = document.createElement('div');
                item.className = 'product-search-item';
                
                const ratingNum = Math.max(0, Math.min(5, Math.round(r.rating || 5)));
                const ratingStars = '★'.repeat(ratingNum) + '☆'.repeat(5 - ratingNum);
                const custName = escapeHtml(r.customer_name || 'Customer');
                const commentPreview = escapeHtml(r.comment || r.title || '');
                const prodName = r.product_name ? `<span class="badge bg-light text-dark border ms-1">${escapeHtml(r.product_name)}</span>` : '';
                const initials = escapeHtml((r.customer_name || 'C').substring(0, 2).toUpperCase());
                
                item.innerHTML = `
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center" style="width:36px; height:36px; font-size: 0.8rem; flex-shrink: 0;">
                            ${initials}
                        </div>
                        <div class="min-w-0">
                            <div class="fw-semibold text-dark text-truncate" style="max-width: 320px;">
                                ${custName} <span class="text-warning small">${ratingStars}</span> ${prodName}
                            </div>
                            <div class="small text-muted text-truncate" style="max-width: 320px;">
                                "${commentPreview}" ${r.city ? `• ${escapeHtml(r.city)}` : ''}
                            </div>
                        </div>
                    </div>
                    <div class="rev-pick-action"></div>
                `;
                const actionWrap = item.querySelector('.rev-pick-action');
                const btn = document.createElement('button');
                btn.type = 'button';
                if (isSelected) {
                    btn.className = 'btn btn-sm btn-success py-0 px-2';
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-check"></i> Added';
                } else {
                    btn.className = 'btn btn-sm btn-warning py-0 px-2 text-dark fw-semibold';
                    btn.innerHTML = '<i class="fas fa-plus"></i> Add';
                    btn.addEventListener('click', () => addReviewToSelection(r));
                }
                actionWrap.appendChild(btn);
                resContainer.appendChild(item);
            });
        }

        function addReviewToSelection(r) {
            if (!selectedReviews.some(sr => sr.id == r.id)) {
                selectedReviews.push(r);
                renderSelectedReviewsTray();
                syncProductIdsHidden();
                fetchReviewSearchResults(document.getElementById('reviewPickerSearch').value);
                showToast(`Added review from: ${r.customer_name}`);
            }
        }

        function removeSelectedReview(id) {
            selectedReviews = selectedReviews.filter(sr => sr.id != id);
            renderSelectedReviewsTray();
            syncProductIdsHidden();
            fetchReviewSearchResults(document.getElementById('reviewPickerSearch').value);
        }

        function clearAllSelectedReviews() {
            if (confirm('Clear all handpicked reviews from this section?')) {
                selectedReviews = [];
                renderSelectedReviewsTray();
                syncProductIdsHidden();
            }
        }

        function moveSelectedReview(index, direction) {
            const newIndex = index + direction;
            if (newIndex >= 0 && newIndex < selectedReviews.length) {
                const temp = selectedReviews[index];
                selectedReviews[index] = selectedReviews[newIndex];
                selectedReviews[newIndex] = temp;
                renderSelectedReviewsTray();
                syncProductIdsHidden();
            }
        }

        function renderSelectedReviewsTray() {
            const container = document.getElementById('selectedReviewsContainer');
            container.innerHTML = '';

            if (selectedReviews.length === 0) {
                container.innerHTML = `
                    <div class="text-center text-muted p-4 w-100" id="emptySelectedReviewsNotice">
                        <i class="fas fa-comments fa-2x mb-2 text-muted"></i>
                        <div>No specific reviews selected yet. Search above to handpick reviews!</div>
                    </div>
                `;
                updateRequiredReviewCountDisplay();
                return;
            }

            selectedReviews.forEach((r, idx) => {
                const card = document.createElement('div');
                card.className = 'selected-prod-item';

                const canMoveLeft = idx > 0;
                const canMoveRight = idx < selectedReviews.length - 1;
                const ratingStars = '★'.repeat(Math.max(0, Math.min(5, Math.round(r.rating || 5))));
                const custName = escapeHtml(r.customer_name || 'Customer');
                const commentSafe = escapeHtml(r.comment || r.title || '');
                const initials = escapeHtml((r.customer_name || 'C').substring(0, 2).toUpperCase());

                card.innerHTML = `
                    <span class="badge bg-warning text-dark position-absolute top-0 start-0 m-1 fw-bold" style="font-size: 0.65rem;">#${idx + 1}</span>
                    <div class="rounded-circle bg-warning bg-opacity-25 text-dark fw-bold d-flex align-items-center justify-content-center" style="width:36px; height:36px; font-size: 0.75rem; flex-shrink: 0;">
                        ${initials}
                    </div>
                    <div class="prod-info">
                        <div class="prod-name" title="${custName}">
                            ${custName} <span class="text-warning small">${ratingStars}</span>
                        </div>
                        <div class="prod-meta text-truncate" title="${commentSafe}">
                            "${commentSafe}"
                        </div>
                    </div>
                    <div class="prod-actions">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light py-0 px-1" title="Move earlier" onclick="moveSelectedReview(${idx}, -1)" ${canMoveLeft ? '' : 'disabled'}>
                                <i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i>
                            </button>
                            <button type="button" class="btn btn-light py-0 px-1" title="Move later" onclick="moveSelectedReview(${idx}, 1)" ${canMoveRight ? '' : 'disabled'}>
                                <i class="fas fa-chevron-right" style="font-size: 0.7rem;"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 mt-1" title="Remove" onclick="removeSelectedReview(${parseInt(r.id, 10)})">
                            <i class="fas fa-times" style="font-size: 0.75rem;"></i>
                        </button>
                    </div>
                `;
                container.appendChild(card);
            });

            updateRequiredReviewCountDisplay();
        }

        // ================= CATEGORY & SUBCATEGORY HELPERS =================
        let currentSubcategories = [];

        function onMainCategoryChange(parentId) {
            loadSubcategories(parentId, '');
            loadCategoryConfig(parentId);
        }

        function toggleCategoryDeviceControls(device) {
            const isMob = (device === 'mobile');
            const dWrap = document.getElementById('cat-desktop-format-wrap');
            const mWrap = document.getElementById('cat-mobile-layout-wrap');
            const mcWrap = document.getElementById('cat-mobile-count-wrap');
            const tagWrap = document.getElementById('cat-home-tag-wrap');
            const hint = document.getElementById('cat-design-hint');
            if (dWrap) dWrap.style.display = isMob ? 'none' : '';
            if (mWrap) mWrap.style.display = isMob ? '' : 'none';
            if (mcWrap) mcWrap.style.display = isMob ? '' : 'none';
            if (tagWrap) tagWrap.style.display = isMob ? 'none' : '';
            if (hint) {
                hint.textContent = isMob
                    ? 'Mobile vertical layout: Design 1 (Top/Bottom img + 2×3), Design 2 (4-Card Quad), or Design 3 (Spotlight 1+2).'
                    : 'Select Design 1 (6-Card + Img), Design 2 (4-Card Quad), or Design 3 (Spotlight 1+2).';
            }
        }

        function renderCatImgPreview(containerId, removeWrapId, removeCbId, imgPath, label) {
            const wrap = document.getElementById(containerId);
            const remWrap = document.getElementById(removeWrapId);
            const remCb = document.getElementById(removeCbId);
            if (remCb) remCb.checked = false;
            if (!wrap) return;
            if (!imgPath) {
                wrap.innerHTML = '';
                if (remWrap) remWrap.style.display = 'none';
                return;
            }
            const src = /^https?:\/\//i.test(imgPath) ? imgPath : imgPath.replace(/^\/+/, '');
            wrap.innerHTML = `<div class="d-flex align-items-center gap-2 p-2 bg-light border rounded">
                <img src="${src}" alt="${label}" style="max-height:48px;max-width:78px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;" onerror="this.style.display='none'">
                <span class="small text-muted text-truncate">${src.split('/').pop()}</span>
            </div>`;
            if (remWrap) remWrap.style.display = 'block';
        }

        function populateCategoryConfig(catCfg, device, fallbackBg = '') {
            toggleCategoryDeviceControls(device);
            const isMob = (device === 'mobile');
            const prefix = isMob ? 'mobile' : 'desktop';
            const link = document.getElementById('cat-full-editor-link');
            const sideFile = document.getElementById('cat-side-image-file');
            const bgFile = document.getElementById('cat-bg-image-file');
            if (sideFile) sideFile.value = '';
            if (bgFile) bgFile.value = '';

            if (!catCfg || !catCfg.id) {
                if (link) link.style.display = 'none';
                document.getElementById('cat-home-design').value = '';
                document.getElementById('cat-desktop-format').value = 'banner_left';
                document.getElementById('cat-mobile-layout').value = 'vertical_stack';
                document.getElementById('cat-mobile-format').value = '4';
                document.getElementById('cat-home-tag').value = '';
                renderCatImgPreview('cat-side-img-preview', 'cat-side-remove-wrap', 'remove-cat-side-image', '', 'Side image');
                renderCatImgPreview('cat-bg-img-preview', 'cat-bg-remove-wrap', 'remove-cat-bg-image', '', 'BG image');
                const bgFallback = (fallbackBg && fallbackBg.startsWith('#')) ? fallbackBg : '';
                if (bgFallback) setCategoryBgColor(bgFallback);
                return;
            }

            if (link) {
                link.href = `edit-category.php?id=${encodeURIComponent(catCfg.id)}&tab=${isMob ? 'mobile' : 'desktop'}`;
                link.style.display = 'inline-block';
            }

            document.getElementById('cat-home-design').value = catCfg[`${prefix}_home_design`] || '';
            if (isMob) {
                document.getElementById('cat-mobile-layout').value = catCfg.mobile_home_layout || 'vertical_stack';
                document.getElementById('cat-mobile-format').value = catCfg.mobile_home_format || '4';
            } else {
                document.getElementById('cat-desktop-format').value = catCfg.desktop_home_format || 'banner_left';
                document.getElementById('cat-home-tag').value = catCfg.desktop_home_tag || '';
            }

            const cfgBg = catCfg[`${prefix}_bg_color`] || fallbackBg || '';
            if (cfgBg && cfgBg.startsWith('#')) {
                setCategoryBgColor(cfgBg);
            } else if (cfgBg) {
                document.getElementById('category-bg-color').value = cfgBg;
            }

            renderCatImgPreview('cat-side-img-preview', 'cat-side-remove-wrap', 'remove-cat-side-image', catCfg[`${prefix}_image`] || '', 'Side image');
            renderCatImgPreview('cat-bg-img-preview', 'cat-bg-remove-wrap', 'remove-cat-bg-image', catCfg[`${prefix}_bg_image`] || '', 'BG image');
        }

        function loadCategoryConfig(catId) {
            const device = document.getElementById('section-page-target')?.value || 'desktop';
            if (!catId) {
                populateCategoryConfig(null, device, '');
                return;
            }
            fetch(`api/home-layout-api.php?action=get_category_config&category_id=${encodeURIComponent(catId)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data) {
                        populateCategoryConfig(data.data, device, document.getElementById('category-bg-color')?.value || '');
                    } else {
                        populateCategoryConfig(null, device, '');
                    }
                })
                .catch(() => populateCategoryConfig(null, device, ''));
        }

        function syncCategoryColorPicker(val) {
            if (val && /^#[0-9a-fA-F]{6}$/.test(val.trim())) {
                document.getElementById('category-color-picker').value = val.trim();
            }
        }

        function loadSubcategories(parentId, preselectedIdsStr = '') {
            const container = document.getElementById('subcategoriesContainer');
            if (!parentId) {
                container.innerHTML = '<div class="text-muted small p-3 text-center w-100"><i class="fas fa-info-circle me-1"></i> Upar Main Category choose karein to sub-categories load honge.</div>';
                document.getElementById('category-sub-ids').value = '';
                updateSubcatCountBadge();
                return;
            }

            container.innerHTML = '<div class="text-muted small p-3 text-center w-100"><i class="fas fa-spinner fa-spin me-1"></i> Sub-categories loading...</div>';

            fetch(`api/home-layout-api.php?action=get_subcategories&parent_id=${encodeURIComponent(parentId)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && Array.isArray(data.data) && data.data.length > 0) {
                        currentSubcategories = data.data;
                        renderSubcategoryChips(currentSubcategories, preselectedIdsStr);
                    } else {
                        container.innerHTML = '<div class="text-muted small p-3 text-center w-100">No sub-categories found for this parent category.</div>';
                        document.getElementById('category-sub-ids').value = '';
                        updateSubcatCountBadge();
                    }
                })
                .catch(err => {
                    container.innerHTML = '<div class="text-danger small p-3 text-center w-100">Error loading sub-categories.</div>';
                });
        }

        function renderSubcategoryChips(subcats, preselectedIdsStr) {
            const container = document.getElementById('subcategoriesContainer');
            container.innerHTML = '';

            const selectedIds = preselectedIdsStr ? preselectedIdsStr.split(',').map(s => s.trim()) : [];

            subcats.forEach(sub => {
                const isChecked = selectedIds.includes(String(sub.id));
                const chip = document.createElement('label');
                chip.className = `subcat-chip ${isChecked ? 'selected' : ''}`;
                chip.innerHTML = `
                    <input type="checkbox" value="${escapeHtml(sub.id)}" ${isChecked ? 'checked' : ''} onchange="toggleSubcatChip(this)">
                    <i class="fas ${isChecked ? 'fa-check-circle' : 'fa-circle-notch'}"></i>
                    <span>${escapeHtml(sub.name)}</span>
                `;
                container.appendChild(chip);
            });

            syncSubcatHidden();
        }

        function toggleSubcatChip(checkbox) {
            const chip = checkbox.closest('.subcat-chip');
            if (checkbox.checked) {
                chip.classList.add('selected');
                chip.querySelector('i').className = 'fas fa-check-circle';
            } else {
                chip.classList.remove('selected');
                chip.querySelector('i').className = 'fas fa-circle-notch';
            }
            syncSubcatHidden();
        }

        function selectAllSubcategories(select) {
            const checkboxes = document.querySelectorAll('#subcategoriesContainer input[type="checkbox"]');
            checkboxes.forEach(cb => {
                cb.checked = select;
                const chip = cb.closest('.subcat-chip');
                if (select) {
                    chip.classList.add('selected');
                    chip.querySelector('i').className = 'fas fa-check-circle';
                } else {
                    chip.classList.remove('selected');
                    chip.querySelector('i').className = 'fas fa-circle-notch';
                }
            });
            syncSubcatHidden();
        }

        function syncSubcatHidden() {
            const checked = Array.from(document.querySelectorAll('#subcategoriesContainer input[type="checkbox"]:checked')).map(cb => cb.value);
            document.getElementById('category-sub-ids').value = checked.join(',');
            updateSubcatCountBadge();
        }

        function updateSubcatCountBadge() {
            const count = document.querySelectorAll('#subcategoriesContainer input[type="checkbox"]:checked').length;
            const badge = document.getElementById('subcatSelectedCountBadge');
            if (badge) {
                badge.textContent = `Selected: ${count}`;
                badge.className = count > 0 ? 'badge bg-success px-2 py-1' : 'badge bg-secondary px-2 py-1';
            }
        }

        function syncCategoryColumns(format) {
            let cols = 2;
            let limit = 4;
            if (format === '2x2') { cols = 2; limit = 4; }
            else if (format === '2x3') { cols = 2; limit = 6; }
            else if (format === '2x4') { cols = 2; limit = 8; }
            else if (format === '2x6') { cols = 2; limit = 12; }
            else if (format === '2x8') { cols = 2; limit = 16; }
            else if (format === '3x2') { cols = 3; limit = 6; }
            else if (format === '3x3') { cols = 3; limit = 9; }
            else if (format === '1x1') { cols = 1; limit = 8; }
            else {
                cols = parseInt(format) || 2;
                limit = (cols === 3) ? 9 : 4;
            }
            document.getElementById('section-columns').value = cols;
            document.getElementById('product-limit').value = limit;
        }

        function setCategoryOffer(text) {
            document.getElementById('category-offer-text').value = text;
            document.getElementById('product-badge-text').value = text;
        }

        function setCategoryBgColor(color) {
            document.getElementById('category-bg-color').value = color;
            document.getElementById('category-color-picker').value = color.startsWith('#') ? color : '#00a8ec';
            document.getElementById('product-bg-image').value = color;
        }

        function copyKey(key) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(key).then(() => {
                    showToast(`Copied key: ${key}`);
                }).catch(() => fallbackCopyText(key));
            } else {
                fallbackCopyText(key);
            }
        }

        function fallbackCopyText(text) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                showToast(`Copied key: ${text}`);
            } catch (e) {
                showToast(`Key: ${text}`, false);
            }
            document.body.removeChild(ta);
        }

        function openPresetModal(type, defaultLabel, defaultCols = 1, defaultLimit = null) {
            openCreateModal();
            document.getElementById('section-type').value = type;
            document.getElementById('section-label').value = defaultLabel;
            document.getElementById('section-columns').value = defaultCols;

            if (['compact_grid', 'compact_category_grid'].includes(type)) {
                const catCols = document.getElementById('category-grid-columns');
                let catFormat = '2x2';
                if (defaultCols === 2 && defaultLimit === 8) catFormat = '2x4';
                else if (defaultCols === 2 && defaultLimit === 12) catFormat = '2x6';
                else if (defaultCols === 2 && defaultLimit === 16) catFormat = '2x8';
                else if (defaultCols === 3 && defaultLimit === 9) catFormat = '3x3';
                else if (defaultCols === 1) catFormat = '1x1';
                else if (defaultCols === 2) catFormat = '2x2';

                if (catCols) catCols.value = catFormat;
                syncCategoryColumns(catFormat);
                document.getElementById('category-offer-text').value = 'Min. 30% off';
                document.getElementById('category-bg-color').value = '#00a8ec';
                document.getElementById('category-color-picker').value = '#00a8ec';

                // Preselect first main category if available
                const mainSelect = document.getElementById('category-main-select');
                if (mainSelect && mainSelect.options.length > 1) {
                    mainSelect.selectedIndex = 1;
                    loadSubcategories(mainSelect.value, '');
                    loadCategoryConfig(mainSelect.value);
                }
            } else if (type === 'compact_product_grid') {
                document.getElementById('product-limit').value = defaultLimit || 16;
                document.getElementById('product-badge-text').value = 'BESTSELLER';
            } else if (type === 'product_carousel') {
                document.getElementById('product-limit').value = defaultLimit || 8;
                document.getElementById('product-badge-text').value = 'CUSTOMIZABLE';
            }

            handleTypeChange(type);
            if (type === 'banner') {
                generateSlotsForBanner(defaultCols);
            } else if (['slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel'].includes(type)) {
                generateSlotsForSlider(Math.max(2, defaultCols));
            }
        }

        function syncColumnsField(val) {
            const num = parseInt(val) || 1;
            const secCols = document.getElementById('section-columns');
            if (secCols) secCols.value = num;

            const type = document.getElementById('section-type').value;
            if (type === 'banner') {
                generateSlotsForBanner(num);
            }
        }

        function openCreateModal() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus text-primary me-2"></i>Add New Section';
            document.getElementById('section-id').value = '';
            document.getElementById('section-label').value = '';
            document.getElementById('section-key').value = '';
            document.getElementById('section-key').readOnly = false;
            document.getElementById('section-type').value = 'product_carousel';
            document.getElementById('section-status').value = 'active';
            document.getElementById('banners-submitted').value = '0';

            syncColumnsField(2);

            const activeTab = document.querySelector('#layoutTabs .nav-link.active').id;
            const createDev = activeTab.includes('desktop') ? 'desktop' : 'mobile';
            document.getElementById('section-page-target').value = createDev;
            const defaultFmt = createDev === 'mobile' ? '2.5' : '4.5';
            document.getElementById('section-layout-format').value = defaultFmt;

            // Reset product fields so prior edits don't leak into new sections
            document.getElementById('product-limit').value = 8;
            document.getElementById('product-badge-text').value = '';
            document.getElementById('product-api-action').value = 'bestseller';
            document.getElementById('product-category-id').value = '';
            document.getElementById('product-bg-image').value = '';
            const prodSearch = document.getElementById('productPickerSearch');
            if (prodSearch) prodSearch.value = '';
            const prodResults = document.getElementById('productSearchResults');
            if (prodResults) prodResults.style.display = 'none';

            selectedProducts = [];
            setProductSourceMode('auto');
            renderSelectedProductsTray();

            // Reset review fields
            document.getElementById('review-limit').value = 5;
            const revSearch = document.getElementById('reviewPickerSearch');
            if (revSearch) revSearch.value = '';
            const revResults = document.getElementById('reviewSearchResults');
            if (revResults) revResults.style.display = 'none';
            selectedReviews = [];
            setReviewSourceMode('auto');
            renderSelectedReviewsTray();

            // Reset category fields & media previews
            document.getElementById('category-main-select').value = '';
            document.getElementById('category-sub-ids').value = '';
            document.getElementById('subcategoriesContainer').innerHTML = '<div class="text-muted small p-3 text-center w-100"><i class="fas fa-info-circle me-1"></i> Upar Main Category choose karein to sub-categories load honge.</div>';
            updateSubcatCountBadge();
            document.getElementById('category-bg-color').value = '#00a8ec';
            document.getElementById('category-color-picker').value = '#00a8ec';
            document.getElementById('category-offer-text').value = 'Min. 30% off';
            populateCategoryConfig(null, createDev, '#00a8ec');

            syncProductIdsHidden();

            handleTypeChange('product_carousel');
            document.getElementById('slots-container').innerHTML = '';

            const modal = new bootstrap.Modal(document.getElementById('sectionModal'));
            modal.show();
        }

        function openEditModal(sec) {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit text-primary me-2"></i>Edit Section Configurations';
            document.getElementById('section-id').value = sec.id;
            document.getElementById('section-page-target').value = sec.page_target;
            document.getElementById('section-label').value = sec.label || '';
            document.getElementById('section-key').value = sec.section_key;
            document.getElementById('section-key').readOnly = true;
            document.getElementById('section-type').value = sec.section_type;
            document.getElementById('section-status').value = sec.status || 'active';
            document.getElementById('banners-submitted').value = '0';

            const cols = parseInt(sec.columns_per_row) || (['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider'].includes(sec.section_type) ? 1 : 2);
            syncColumnsField(cols);

            const isMobSec = (sec.page_target === 'mobile');
            const isProductCarousel = ['product_carousel', 'compact_product_grid'].includes(sec.section_type);
            let savedFmt = (sec.layout_format !== null && sec.layout_format !== undefined && String(sec.layout_format).trim() !== '')
                ? String(sec.layout_format).trim()
                : '';
            if (isProductCarousel) {
                if (!savedFmt) savedFmt = isMobSec ? '2.5' : '4.5';
                else if (!isMobSec && parseFloat(savedFmt) < 4.5) savedFmt = '4.5';
            }
            const fmtHidden = document.getElementById('section-layout-format');
            if (fmtHidden) fmtHidden.value = isProductCarousel ? savedFmt : '';

            handleTypeChange(sec.section_type);
            if (isProductCarousel) {
                renderLayoutFormatPicker(isMobSec ? 'mobile' : 'desktop', savedFmt);
            }

            if (['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel'].includes(sec.section_type)) {
                generateSlotsForEdit(sec.banners || [], sec.banner_source || '');
            } else if (['customer_reviews', 'reviews', 'customer_review_carousel'].includes(sec.section_type)) {
                const limit = sec.product_limit || 5;
                document.getElementById('review-limit').value = limit;
                document.getElementById('product-limit').value = limit;

                selectedReviews = [];

                if (sec.product_ids && sec.product_ids.trim() !== '') {
                    setReviewSourceMode('handpicked');
                    // Fetch reviews details
                    fetch(`api/home-layout-api.php?action=get_reviews_by_ids&ids=${encodeURIComponent(sec.product_ids.trim())}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.success && Array.isArray(data.data)) {
                                selectedReviews = data.data;
                                renderSelectedReviewsTray();
                                syncProductIdsHidden();
                            }
                        })
                        .catch(() => {
                            renderSelectedReviewsTray();
                        });
                } else {
                    setReviewSourceMode('auto');
                    renderSelectedReviewsTray();
                    syncProductIdsHidden();
                }
            } else if (['compact_grid', 'compact_category_grid', 'category_slide_row', 'category_mosaic', 'category_home_section', 'featured_grid'].includes(sec.section_type)) {
                const mainCatId = sec.category_ids ? String(sec.category_ids).split(',')[0].trim() : '';
                document.getElementById('category-main-select').value = mainCatId;
                
                const secCols = parseInt(sec.columns_per_row) || 2;
                const secLimit = parseInt(sec.product_limit) || 4;
                let detectedFormat = sec.layout_format && ['2x2','2x3','2x4','2x6','2x8','3x2','3x3','1x1'].includes(String(sec.layout_format))
                    ? String(sec.layout_format)
                    : '2x2';
                if (!sec.layout_format) {
                    if (secCols === 2 && secLimit === 4) detectedFormat = '2x2';
                    else if (secCols === 2 && secLimit === 6) detectedFormat = '2x3';
                    else if (secCols === 2 && secLimit === 8) detectedFormat = '2x4';
                    else if (secCols === 2 && secLimit === 12) detectedFormat = '2x6';
                    else if (secCols === 2 && secLimit === 16) detectedFormat = '2x8';
                    else if (secCols === 3 && secLimit === 6) detectedFormat = '3x2';
                    else if (secCols === 3 && secLimit === 9) detectedFormat = '3x3';
                    else if (secCols === 1) detectedFormat = '1x1';
                    else detectedFormat = (secCols === 3) ? '3x3' : '2x2';
                }

                document.getElementById('category-grid-columns').value = detectedFormat;
                document.getElementById('section-columns').value = secCols;
                document.getElementById('product-limit').value = secLimit;

                document.getElementById('category-offer-text').value = sec.badge_text || '';
                const bgVal = sec.background_image_url || '';
                document.getElementById('category-bg-color').value = (bgVal && bgVal.startsWith('#')) ? bgVal : (sec.category_config?.[`${isMobSec ? 'mobile' : 'desktop'}_bg_color`] || '#f8fafc');
                document.getElementById('category-color-picker').value = (document.getElementById('category-bg-color').value && /^#[0-9a-fA-F]{6}$/.test(document.getElementById('category-bg-color').value)) ? document.getElementById('category-bg-color').value : '#00a8ec';
                document.getElementById('category-sub-ids').value = sec.sub_category_ids || '';

                if (sec.category_config) {
                    populateCategoryConfig(sec.category_config, isMobSec ? 'mobile' : 'desktop', bgVal);
                } else if (mainCatId) {
                    loadCategoryConfig(mainCatId);
                } else {
                    populateCategoryConfig(null, isMobSec ? 'mobile' : 'desktop', bgVal);
                }

                loadSubcategories(mainCatId, sec.sub_category_ids || '');
            } else {
                document.getElementById('product-api-action').value = sec.api_action || 'bestseller';
                document.getElementById('product-limit').value = sec.product_limit || 8;
                document.getElementById('product-badge-text').value = sec.badge_text || '';
                document.getElementById('product-category-id').value = sec.category_ids || '';
                document.getElementById('product-bg-image').value = sec.background_image_url || '';

                selectedProducts = [];

                if (sec.product_ids && sec.product_ids.trim() !== '') {
                    setProductSourceMode('handpicked');
                    // Fetch products details
                    fetch(`api/home-layout-api.php?action=get_products_by_ids&ids=${encodeURIComponent(sec.product_ids.trim())}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.success && Array.isArray(data.data)) {
                                selectedProducts = data.data;
                                renderSelectedProductsTray();
                                syncProductIdsHidden();
                            }
                        })
                        .catch(() => {
                            renderSelectedProductsTray();
                        });
                } else {
                    setProductSourceMode('auto');
                    renderSelectedProductsTray();
                    syncProductIdsHidden();
                }
            }

            const modal = new bootstrap.Modal(document.getElementById('sectionModal'));
            modal.show();
        }

        function generateSlotsForEdit(banners, bannerSource = '') {
            const pageTarget = document.getElementById('section-page-target')?.value || 'desktop';
            const secKey = document.getElementById('section-key')?.value || '';
            const container = document.getElementById('slots-container');
            container.innerHTML = '';
            const type = document.getElementById('section-type').value;
            const isSlider = (type === 'slider' || type === 'one_and_half_carousel' || type === 'peeking_slider' || type === 'small_banner_carousel' || type === 'small_banner_slider' || type === 'small_height_carousel');
            const isSmallBanner = (type === 'small_banner_carousel' || type === 'small_banner_slider' || type === 'small_height_carousel' || secKey.includes('small_banner'));
            const isHeroSlider = (secKey === 'home_hero' || secKey === 'mobile_hero_slider');
            const addSlideBtn = document.getElementById('add-slide-btn');
            const bsInput = document.getElementById('banners-submitted');

            // Sections served directly from `sliders` table (home_hero, mobile_hero_slider, small_banner_*)
            if (bannerSource === 'sliders' || isSmallBanner || isHeroSlider) {
                if (bsInput) bsInput.value = '0';
                if (addSlideBtn) addSlideBtn.style.display = 'none';
                const mgrUrl = isSmallBanner
                    ? `small-banner-slider.php?tab=${encodeURIComponent(pageTarget)}&section=${encodeURIComponent(secKey)}`
                    : `slider.php?tab=${encodeURIComponent(pageTarget)}`;
                const mgrLabel = isSmallBanner ? 'Open Small Banner Manager' : 'Open Hero Slider Manager';
                const mgrTitle = isSmallBanner ? 'Small Banner Carousel Manager' : 'Main Hero Slider Manager';

                const redirectCard = document.createElement('div');
                redirectCard.className = 'alert alert-info border-info d-flex flex-wrap gap-2 align-items-center justify-content-between p-3 mb-3 shadow-sm rounded-3';
                redirectCard.innerHTML = `
                    <div>
                        <h6 class="fw-bold mb-1 text-dark"><i class="fas fa-layer-group text-primary me-2"></i>${mgrTitle}</h6>
                        <p class="mb-0 small text-muted">Is section ke slides <strong>sliders</strong> table se live aate hain. Images/links add or edit karne ke liye dedicated manager open karein.</p>
                    </div>
                    <a href="${mgrUrl}" class="btn btn-primary btn-sm fw-bold shadow-sm">
                        <i class="fas fa-external-link-alt me-1"></i> ${mgrLabel}
                    </a>
                `;
                container.appendChild(redirectCard);

                if (banners.length > 0) {
                    const previewWrap = document.createElement('div');
                    previewWrap.className = 'row g-2';
                    banners.forEach((b, i) => {
                        const imgSrc = (pageTarget === 'mobile') ? (b.image_url_mobile || b.small || b.image_url_desktop || b.large || '') : (b.image_url_desktop || b.large || b.image_url_mobile || b.small || '');
                        const col = document.createElement('div');
                        col.className = 'col-md-4 col-6';
                        col.innerHTML = `
                            <div class="border rounded bg-white p-2 h-100">
                                ${imgSrc ? `<img src="${escapeHtml(imgSrc)}" class="w-100 rounded mb-1" style="height:70px;object-fit:cover;" alt="${escapeHtml(b.title || '')}" onerror="this.style.display='none'">` : ''}
                                <div class="small fw-semibold text-truncate" title="${escapeHtml(b.title || '')}">#${i + 1} ${escapeHtml(b.title || 'Untitled Slide')}</div>
                            </div>
                        `;
                        previewWrap.appendChild(col);
                    });
                    container.appendChild(previewWrap);
                } else {
                    const empty = document.createElement('div');
                    empty.className = 'text-muted small text-center p-3 border rounded bg-light';
                    empty.textContent = 'No active slides found in the sliders table for this section.';
                    container.appendChild(empty);
                }
                slideIndexCounter = 0;
                return;
            }

            if (bsInput) bsInput.value = '1';

            if (banners.length === 0) {
                const cols = parseInt(document.getElementById('section-columns').value) || 1;
                if (isSlider) {
                    generateSlotsForSlider(Math.max(2, cols));
                } else {
                    generateSlotsForBanner(cols);
                }
                return;
            }

            banners.forEach((banner, i) => {
                appendSlotHTML(i, `${isSlider ? 'Slide' : 'Banner'} #${i + 1}`, false, isSlider, banner, pageTarget);
            });

            slideIndexCounter = banners.length;
        }

        function saveSection(e) {
            e.preventDefault();

            const secType = document.getElementById('section-type').value;
            const isProduct = ['product_carousel', 'mobile_list', 'compact_product_grid'].includes(secType);
            const isReview = ['customer_reviews', 'reviews', 'customer_review_carousel'].includes(secType);

            // Strict Validation for Handpicked Products Count
            if (isProduct && productSourceMode === 'handpicked') {
                const productLimit = parseInt(document.getElementById('product-limit').value) || 0;
                const currentSelectedCount = selectedProducts.length;

                if (currentSelectedCount === 0) {
                    alert(`⚠️ Alert: Aapne "Handpicked Products" mode select kiya hai lekin koi bhi product add nahi kiya hai.\n\nKripya search bar me product search karke poore ${productLimit} products add karein!`);
                    document.getElementById('productPickerSearch').focus();
                    return false;
                }

                if (currentSelectedCount < productLimit) {
                    const remaining = productLimit - currentSelectedCount;
                    const confirmAdjust = confirm(
                        `⚠️ Validation Alert: Product Limit ${productLimit} set kiya hai lekin sirf ${currentSelectedCount} products select kiye hain (${remaining} products baki hain).\n\n` +
                        `• "OK" dabayein agar aap Product Limit ko ${currentSelectedCount} par auto-adjust karke save karna chahte hain.\n` +
                        `• "Cancel" dabayein agar aap baki ${remaining} products ko search karke add karna chahte hain.`
                    );

                    if (confirmAdjust) {
                        document.getElementById('product-limit').value = currentSelectedCount;
                    } else {
                        document.getElementById('productPickerSearch').focus();
                        return false;
                    }
                }
            }

            // Strict Validation for Handpicked Reviews Count
            if (isReview) {
                const reviewLimit = parseInt(document.getElementById('review-limit').value) || 5;
                document.getElementById('product-limit').value = reviewLimit;

                if (reviewSourceMode === 'handpicked') {
                    const currentSelectedCount = selectedReviews.length;
                    if (currentSelectedCount === 0) {
                        alert(`⚠️ Alert: Aapne "Select Specific Reviews" mode select kiya hai lekin koi bhi review add nahi kiya hai.\n\nKripya search bar se reviews select karein ya default "Top 4-5 Rated" mode select karein!`);
                        document.getElementById('reviewPickerSearch').focus();
                        return false;
                    }
                }
            }

            syncProductIdsHidden();

            const form = document.getElementById('sectionForm');
            const formData = new FormData(form);
            // Because hidden option panels are disabled to avoid duplicate field names,
            // explicitly attach cross-panel summary fields for Review & Category sections.
            if (isReview) {
                formData.set('product_limit', String(parseInt(document.getElementById('review-limit')?.value) || 5));
            }
            if (['compact_grid', 'compact_category_grid', 'category_slide_row', 'category_mosaic', 'category_home_section', 'featured_grid'].includes(secType)) {
                formData.set('columns_per_row', String(document.getElementById('section-columns')?.value || 2));
                formData.set('product_limit', String(document.getElementById('product-limit')?.value || 6));
                formData.set('layout_format', String(document.getElementById('category-grid-columns')?.value || '2x2'));
                const catBgCol = (document.getElementById('category-bg-color')?.value || '').trim();
                if (catBgCol) {
                    formData.set('cat_bg_color', catBgCol);
                    formData.set('background_image_url', catBgCol);
                }
            }
            // Clear product_ids only when the product or review picker panel is active; preserve for other types
            const isProductPanel = ['product_carousel', 'mobile_list', 'compact_product_grid'].includes(secType);
            if (!isProductPanel && !isReview) {
                formData.delete('product_ids');
            }
            const fmtBox = document.getElementById('layout-format-box');
            const fmtVal = document.getElementById('section-layout-format')?.value || '';
            if (fmtBox && fmtBox.style.display !== 'none' && fmtVal) {
                formData.set('layout_format', fmtVal);
                formData.set('columns_per_row', String(Math.max(1, Math.round(parseFloat(fmtVal) || 1))));
            }
            const isEdit = document.getElementById('section-id').value !== '';
            const url = isEdit ? 'api/home-layout-api.php?action=update' : 'api/home-layout-api.php?action=create';

            const saveBtn = document.getElementById('saveBtn');
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...';

            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(async res => {
                const text = await res.text();
                try {
                    return JSON.parse(text);
                } catch (e) {
                    throw new Error(`Invalid server response (${res.status}): ${text.substring(0, 120)}`);
                }
            })
            .then(data => {
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Layout Section';

                if (data.success) {
                    const currentTarget = document.getElementById('section-page-target').value || 'desktop';
                    localStorage.setItem('pm_active_layout_tab', currentTarget);
                    const nextUrl = new URL(window.location.href);
                    nextUrl.searchParams.set('tab', currentTarget);
                    nextUrl.searchParams.delete('target');
                    nextUrl.searchParams.delete('edit_id');
                    window.location.href = nextUrl.toString();
                } else {
                    showToast(data.error || 'Failed to save section', false);
                }
            })
            .catch(err => {
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Layout Section';
                showToast(err.message || 'Error saving section', false);
            });
        }
    </script>
</body>
</html>

<?php
/**
 * Renders a single draggable section card in the list.
 */
function renderSectionItem($sec, $orderNum) {
    $type = $sec['section_type'];
    $pillClass = 'pill-widget';
    $icon = 'fa-cube';
    $typeLabel = str_replace('_', ' ', $type);

    switch ($type) {
        case 'product_carousel':
            $pillClass = 'pill-carousel';
            $icon = 'fa-sliders-h';
            $typeLabel = 'Product Carousel (Horizontal)';
            break;
        case 'mobile_list':
            $pillClass = 'pill-list';
            $icon = 'fa-th-large';
            $typeLabel = 'Vertical Product Grid (2-Col)';
            break;
        case 'compact_grid':
        case 'compact_product_grid':
            $pillClass = 'pill-grid';
            $icon = 'fa-table-cells';
            $typeLabel = 'Compact Grid (' . ($sec['columns_per_row'] ?? 2) . '-Col)';
            break;
        case 'banner':
            $cols = (int)($sec['columns_per_row'] ?? 1);
            $pillClass = 'pill-banner';
            $icon = ($cols == 2) ? 'fa-table-cells-large' : 'fa-image';
            $typeLabel = ($cols == 2) ? '2 Square Banners in 1 Row' : (($cols == 1) ? '1 Full-Width Banner' : ($cols . ' Banners in 1 Row'));
            break;
        case 'slider':
            $cols = (int)($sec['columns_per_row'] ?? 1);
            $pillClass = 'pill-slider';
            $icon = 'fa-sliders';
            $typeLabel = ($cols > 1) ? ($cols . '-Card Banner Carousel') : 'Hero / Slider Carousel';
            break;
        case 'one_and_half_carousel':
        case 'peeking_slider':
            $pillClass = 'pill-slider';
            $icon = 'fa-arrows-split-up-and-left';
            $typeLabel = '1.5 Peeking Banner Carousel';
            break;
        case 'small_banner_carousel':
        case 'small_banner_slider':
        case 'small_height_carousel':
            $pillClass = 'pill-slider';
            $icon = 'fa-film';
            $typeLabel = 'Small Banner Carousel';
            break;
        case 'banner_category_slider':
            $pillClass = 'pill-carousel';
            $icon = 'fa-layer-group';
            $typeLabel = 'Banner & Category Slider';
            break;
        case 'category_mosaic':
            $pillClass = 'pill-mosaic';
            $icon = 'fa-puzzle-piece';
            $typeLabel = 'Category Mosaic';
            break;
        case 'category_slide_row':
            $pillClass = 'pill-carousel';
            $icon = 'fa-circle-notch';
            $typeLabel = 'Category Slide Strip';
            break;
        case 'gift_finder':
            $pillClass = 'pill-widget';
            $icon = 'fa-gift';
            $typeLabel = 'Gift Finder Widget';
            break;
        case 'bulk_widget':
            $pillClass = 'pill-widget';
            $icon = 'fa-truck-fast';
            $typeLabel = 'Bulk Order Widget';
            break;
        case 'customer_reviews':
        case 'reviews':
        case 'customer_review_carousel':
            $pillClass = 'pill-reviews';
            $icon = 'fa-star';
            $typeLabel = 'Customer Reviews';
            break;
        case 'featured_grid':
            $pillClass = 'pill-grid';
            $icon = 'fa-table-cells';
            $typeLabel = 'Featured 1+2 Grid (1 Large + 2 Stacked)';
            break;
    }

    $borderColor = getBorderColor($type);
    ?>
    <div class="list-group-item sortable-item d-flex align-items-center justify-content-between p-3 mb-2 shadow-sm"
        data-id="<?php echo $sec['id']; ?>"
        data-type="<?php echo htmlspecialchars($type); ?>"
        data-key="<?php echo htmlspecialchars($sec['section_key'] ?? ''); ?>"
        data-action="<?php echo htmlspecialchars($sec['api_action'] ?? ''); ?>"
        style="border-left-color: <?php echo $borderColor; ?>;">
        
        <div class="d-flex align-items-center flex-grow-1 me-3">
            <div class="drag-handle me-2" title="Drag to reorder"><i class="fas fa-grip-vertical fa-lg"></i></div>
            
            <div class="order-badge me-3">
                #<?php echo $orderNum; ?>
            </div>

            <div class="flex-grow-1">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-bold fs-5 text-dark">
                        <?php echo htmlspecialchars($sec['label'] ?: 'Untitled Section'); ?>
                    </span>
                    <span class="type-pill <?php echo $pillClass; ?>">
                        <i class="fas <?php echo $icon; ?>"></i> <?php echo $typeLabel; ?>
                    </span>
                    <?php if ($sec['status'] === 'inactive'): ?>
                        <span class="badge bg-secondary text-white inactive-status-badge">Hidden / Inactive</span>
                    <?php endif; ?>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap mt-2">
                    <span class="meta-tag cursor-pointer" onclick="copyKey('<?php echo htmlspecialchars($sec['section_key']); ?>')" title="Click to copy key">
                        <i class="fas fa-key text-muted"></i> <code><?php echo htmlspecialchars($sec['section_key']); ?></code>
                    </span>

                    <?php if (in_array($type, ['customer_reviews', 'reviews', 'customer_review_carousel'])): ?>
                        <?php if (!empty($sec['product_ids'])): ?>
                            <span class="meta-tag" style="background-color: #fefce8; border-color: #fef08a; color: #854d0e;">
                                <i class="fas fa-hand-pointer text-warning"></i> Handpicked: <strong><?php echo count(explode(',', $sec['product_ids'])); ?> Reviews</strong>
                            </span>
                        <?php else: ?>
                            <span class="meta-tag" style="background-color: #f0fdf4; border-color: #bbf7d0; color: #15803d;">
                                <i class="fas fa-bolt text-success"></i> Source: <strong>Top Rated 4-5★ (Default)</strong>
                            </span>
                        <?php endif; ?>
                        <span class="meta-tag">
                            <i class="fas fa-list-ol text-primary"></i> Limit: <strong><?php echo $sec['product_limit'] ?: 5; ?> Reviews</strong>
                        </span>
                    <?php else: ?>
                        <?php if (!empty($sec['product_ids'])): ?>
                            <span class="meta-tag" style="background-color: #f0fdf4; border-color: #bbf7d0; color: #15803d;">
                                <i class="fas fa-hand-pointer text-success"></i> Handpicked: <strong><?php echo count(explode(',', $sec['product_ids'])); ?> Products</strong>
                            </span>
                        <?php elseif ($sec['api_action']): ?>
                            <span class="meta-tag">
                                <i class="fas fa-bolt text-warning"></i> Action: <strong><?php echo htmlspecialchars($sec['api_action']); ?></strong>
                            </span>
                        <?php endif; ?>

                        <?php if ($sec['product_limit']): ?>
                            <span class="meta-tag">
                                <i class="fas fa-box text-primary"></i> Limit: <strong><?php echo $sec['product_limit']; ?> Products</strong>
                            </span>
                        <?php endif; ?>

                        <?php if ($sec['badge_text']): ?>
                            <span class="meta-tag">
                                <i class="fas fa-tag text-danger"></i> Badge: "<strong><?php echo htmlspecialchars($sec['badge_text']); ?></strong>"
                            </span>
                        <?php endif; ?>

                        <?php if (!empty($sec['category_config'])): 
                            $cc = $sec['category_config'];
                            $ccPrefix = ($sec['page_target'] ?? 'desktop') === 'mobile' ? 'mobile' : 'desktop';
                            $ccDesign = $cc["{$ccPrefix}_home_design"] ?? '';
                            $ccFmt = $ccPrefix === 'mobile' ? ($cc['mobile_home_layout'] ?? '') : ($cc['desktop_home_format'] ?? '');
                            $ccBg = $cc["{$ccPrefix}_bg_color"] ?? '';
                        ?>
                            <?php if ($ccDesign): ?>
                                <span class="meta-tag" style="background:#f0fdf4;border-color:#bbf7d0;color:#15803d;">
                                    <i class="fas fa-palette"></i> <?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($ccDesign))); ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($ccFmt): ?>
                                <span class="meta-tag" style="background:#eef2ff;border-color:#c7d2fe;color:#4338ca;">
                                    <i class="fas fa-th-large"></i> <?php echo htmlspecialchars(str_replace('_', ' ', $ccFmt)); ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($ccBg && str_starts_with($ccBg, '#')): ?>
                                <span class="meta-tag">
                                    <span style="display:inline-block;width:11px;height:11px;border-radius:2px;background:<?php echo htmlspecialchars($ccBg); ?>;border:1px solid #cbd5e1;vertical-align:middle;margin-right:3px;"></span>
                                    <?php echo htmlspecialchars($ccBg); ?>
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!empty($sec['layout_format'])): ?>
                            <span class="meta-tag" style="background:#eff6ff;border-color:#bfdbfe;color:#1d4ed8;">
                                <i class="fas fa-columns"></i> Format: <strong><?php echo htmlspecialchars($sec['layout_format']); ?> Cards/Row</strong>
                            </span>
                        <?php elseif ($sec['columns_per_row'] > 1): ?>
                            <span class="meta-tag">
                                <i class="fas fa-columns text-info"></i> <?php echo $sec['columns_per_row']; ?> Columns
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <?php if (!empty($sec['banners'])): ?>
                <div class="d-none d-lg-flex align-items-center gap-1 me-2">
                    <?php foreach (array_slice($sec['banners'], 0, 3) as $banner): 
                        $thumbSrc = ($sec['page_target'] === 'mobile')
                            ? (!empty($banner['image_url_mobile']) ? $banner['image_url_mobile'] : ($banner['image_url_desktop'] ?? $banner['large'] ?? ''))
                            : (!empty($banner['image_url_desktop']) ? $banner['image_url_desktop'] : ($banner['image_url_mobile'] ?? $banner['large'] ?? ''));
                    ?>
                        <img src="<?php echo htmlspecialchars($thumbSrc); ?>"
                            class="preview-img-thumbnail" alt="thumbnail"
                            title="<?php echo htmlspecialchars($banner['title'] ?? ''); ?>">
                    <?php endforeach; ?>
                    <?php if (count($sec['banners']) > 3): ?>
                        <span class="badge bg-secondary text-white">+<?php echo count($sec['banners']) - 3; ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Active / Inactive Switch -->
            <label class="switch m-0" title="Toggle Active / Inactive">
                <input type="checkbox"
                    onchange="toggleSection(<?php echo (int)$sec['id']; ?>, this.checked, this)"
                    <?php echo $sec['status'] === 'active' ? 'checked' : ''; ?>>
                <span class="slider-switch"></span>
            </label>

            <!-- Direct Hero Slider Manager link for home_hero / mobile_hero_slider -->
            <?php if (in_array($sec['section_key'] ?? '', ['home_hero', 'mobile_hero_slider'], true)): ?>
                <a href="slider.php?tab=<?php echo urlencode($sec['page_target'] ?? 'desktop'); ?>"
                   class="btn btn-sm btn-outline-primary px-2 fw-semibold"
                   title="Open & Manage Hero Sliders">
                    <i class="fas fa-tv me-1"></i> Sliders
                </a>
            <?php endif; ?>

            <!-- Direct Small Banner Manager link for small banner carousel sections -->
            <?php if (in_array($sec['section_type'], ['small_banner_carousel', 'small_banner_slider', 'small_height_carousel']) || strpos($sec['section_key'], 'small_banner') !== false): ?>
                <a href="small-banner-slider.php?tab=<?php echo urlencode($sec['page_target'] ?? 'mobile'); ?>&section=<?php echo urlencode($sec['section_key']); ?>" 
                   class="btn btn-sm btn-info text-white px-2 fw-semibold shadow-sm" 
                   title="Open & Manage Small Banners for this section">
                    <i class="fas fa-sliders-h me-1"></i> Small Banners
                </a>
            <?php endif; ?>

            <!-- Direct Manage Carousels link for synced custom_carousel sections -->
            <?php if (($sec['section_type'] ?? '') === 'custom_carousel' && preg_match('/custom_carousel_(?:desktop|mobile)_(\d+)$/', $sec['section_key'] ?? '', $cm)): ?>
                <a href="add-carousel.php?id=<?php echo (int)$cm[1]; ?>"
                   class="btn btn-sm btn-outline-info px-2 fw-semibold"
                   title="Open full settings in Manage Carousels">
                    <i class="fas fa-sliders-h me-1"></i> Carousel
                </a>
            <?php endif; ?>

            <!-- Direct Edit Category link for category-linked sections -->
            <?php if (in_array($sec['section_type'] ?? '', ['category_home_section', 'compact_grid', 'compact_category_grid', 'category_mosaic', 'featured_grid'], true) && !empty($sec['category_ids'])):
                $linkCatId = (int)explode(',', (string)$sec['category_ids'])[0];
                $linkTab = ($sec['page_target'] ?? 'desktop') === 'mobile' ? 'mobile' : 'desktop';
                if ($linkCatId > 0):
            ?>
                <a href="edit-category.php?id=<?php echo $linkCatId; ?>&tab=<?php echo $linkTab; ?>"
                   class="btn btn-sm btn-outline-success px-2 fw-semibold"
                   title="Open full category design/format editor">
                    <i class="fas fa-palette me-1"></i> Category
                </a>
            <?php endif; endif; ?>

            <!-- Edit Button -->
            <button type="button" class="btn btn-sm btn-outline-primary px-3 fw-semibold"
                data-edit-section-id="<?php echo (int)$sec['id']; ?>"
                aria-label="Edit <?php echo htmlspecialchars($sec['label'] ?: 'Untitled Section', ENT_QUOTES, 'UTF-8'); ?>"
                onclick="openEditModal(<?php echo htmlspecialchars(json_encode($sec, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8'); ?>)">
                <i class="fas fa-edit me-1"></i> Edit
            </button>

            <!-- Duplicate Button -->
            <button type="button" class="btn btn-sm btn-outline-secondary px-2"
                aria-label="Duplicate <?php echo htmlspecialchars($sec['label'] ?: 'Untitled Section'); ?>"
                onclick="duplicateSection(<?php echo $sec['id']; ?>)" title="Duplicate / Clone Section">
                <i class="fas fa-copy"></i>
            </button>

            <!-- Delete Button -->
            <button type="button" class="btn btn-sm btn-outline-danger px-2"
                aria-label="Delete <?php echo htmlspecialchars($sec['label'] ?: 'Untitled Section'); ?>"
                onclick="deleteSection(<?php echo $sec['id']; ?>)" title="Delete Section">
                <i class="fas fa-trash-alt"></i>
            </button>
        </div>

    </div>
    <?php
}

function getBorderColor($type) {
    switch ($type) {
        case 'product_carousel': return '#ea580c';
        case 'mobile_list': return '#9333ea';
        case 'compact_grid':
        case 'compact_product_grid': return '#059669';
        case 'banner': return '#16a34a';
        case 'slider':
        case 'one_and_half_carousel':
        case 'peeking_slider': return '#2563eb';
        case 'category_mosaic': return '#db2777';
        case 'category_slide_row': return '#0891b2';
        case 'gift_finder': return '#4f46e5';
        case 'customer_reviews':
        case 'reviews':
        case 'customer_review_carousel': return '#eab308';
        case 'featured_grid': return '#0284c7';
        default: return '#64748b';
    }
}
?>
