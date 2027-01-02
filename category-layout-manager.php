<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isAdmin = !empty($_SESSION['user_id']) || (!empty($_SESSION['logged_in']) && $_SESSION['logged_in'] === true);
if (!$isAdmin) {
    header("Location: index.php");
    exit();
}

require_once(__DIR__ . '/config/database.php');
require_once(__DIR__ . '/controllers/CategoryLayoutController.php');

$layoutCtrl = new CategoryLayoutController();
$activeTarget = (($_GET['target'] ?? 'desktop') === 'mobile') ? 'mobile' : 'desktop';
$sections = $layoutCtrl->getSections($activeTarget);
$desktopCount = count($layoutCtrl->getSections('desktop'));
$mobileCount = count($layoutCtrl->getSections('mobile'));

$totalCount = count($sections);
$activeCount = count(array_filter($sections, fn($s) => ($s['status'] ?? '') === 'active'));
$inactiveCount = $totalCount - $activeCount;
$carouselCount = count(array_filter($sections, fn($s) => str_contains($s['section_type'], 'carousel') || str_contains($s['section_type'], 'slider') || $s['section_type'] === 'mobile_offer_zone'));

$sectionTypeMeta = [
    'small_banner_carousel'     => ['label' => 'Small Banner Strip',       'badge' => 'pill-slider',   'icon' => 'fa-images',           'target' => 'both',    'desc' => 'Slim horizontal promo banner slider with dots'],
    'banner_small_pair'         => ['label' => '2-Banner Promo Row',       'badge' => 'pill-banner',   'icon' => 'fa-columns',          'target' => 'desktop', 'desc' => '2 side-by-side promo banners in one row'],
    'before_after_slider'       => ['label' => 'Before / After Slider',    'badge' => 'pill-core',     'icon' => 'fa-sliders',          'target' => 'both',    'desc' => 'Interactive split image with drag handle (Before vs After)'],
    'category_grid'             => ['label' => 'Subcategories Grid',       'badge' => 'pill-core',     'icon' => 'fa-th-large',         'target' => 'desktop', 'desc' => 'Round category icons arranged in a row/grid'],
    'product_carousel'          => ['label' => 'Product Carousel',         'badge' => 'pill-carousel', 'icon' => 'fa-box-open',         'target' => 'both',    'desc' => 'Horizontal scrolling product cards with arrows'],
    'hero_carousel'             => ['label' => 'Hero Banner Slider',       'badge' => 'pill-slider',   'icon' => 'fa-panorama',         'target' => 'desktop', 'desc' => 'Large full-width main banner slider with dots'],
    'responsive_banner_set'     => ['label' => 'Responsive Banner Set',    'badge' => 'pill-banner',   'icon' => 'fa-image',            'target' => 'desktop', 'desc' => 'Featured large + stacked side promo banners'],
    'personalized_gifts'        => ['label' => 'Personalized Gifts (3-Col)','badge' => 'pill-offers',  'icon' => 'fa-gift',             'target' => 'desktop', 'desc' => '3 colorful leaf-shaped gift category cards'],
    'multi_column_banner'       => ['label' => '4-Col Banner Carousel',    'badge' => 'pill-banner',   'icon' => 'fa-table-cells',      'target' => 'desktop', 'desc' => 'Row of 4 banner tiles with carousel arrows'],
    'stats_banner'              => ['label' => 'Stats & Trust Bar',        'badge' => 'pill-core',     'icon' => 'fa-chart-line',       'target' => 'desktop', 'desc' => '4 key metrics (customers, products, years) strip'],
    'customer_reviews'          => ['label' => 'Customer Reviews',         'badge' => 'pill-reviews',  'icon' => 'fa-star',             'target' => 'both',    'desc' => 'Customer review cards with rating stars & photos'],
    'managed_carousels'         => ['label' => 'Managed Carousels',        'badge' => 'pill-carousel', 'icon' => 'fa-layer-group',      'target' => 'both',    'desc' => 'Extra carousels synced from Carousel Manager'],
    'mobile_banner_single'      => ['label' => 'Mobile Single Banner',     'badge' => 'pill-slider',   'icon' => 'fa-mobile-screen',    'target' => 'mobile',  'desc' => '1 full-width swipeable banner slider with dots'],
    'mobile_banner_double'      => ['label' => 'Mobile Double Banner',     'badge' => 'pill-banner',   'icon' => 'fa-columns',          'target' => 'mobile',  'desc' => '2 side-by-side swipeable banners per row'],
    'mobile_category_grid'      => ['label' => 'Mobile 3-Col Cat Grid',    'badge' => 'pill-core',     'icon' => 'fa-grip',             'target' => 'mobile',  'desc' => '3×3 square subcategory image tiles + names'],
    'mobile_category_grid_2col' => ['label' => 'Mobile 2-Col Cat Grid',    'badge' => 'pill-core',     'icon' => 'fa-table-cells-large','target' => 'mobile',  'desc' => 'Header + View All button with 2-col image cards'],
    'mobile_product_list'       => ['label' => 'Mobile 2-Col Products',    'badge' => 'pill-carousel', 'icon' => 'fa-bag-shopping',     'target' => 'mobile',  'desc' => 'Vertical 2-column grid of product cards'],
    'mobile_offer_zone'         => ['label' => 'Mobile Offer Zone',        'badge' => 'pill-offers',   'icon' => 'fa-fire',             'target' => 'mobile',  'desc' => 'Blue header + orange badge + scrollable deal cards'],
    'about_category'            => ['label' => 'About Category Box',       'badge' => 'pill-core',     'icon' => 'fa-align-left',       'target' => 'mobile',  'desc' => 'Blue-tinted card with category text & tag pills'],
    'category_info_textfield'   => ['label' => 'Category Info Live Field', 'badge' => 'pill-core',     'icon' => 'fa-file-lines',       'target' => 'mobile',  'desc' => 'Editable category info card with Edit Info button'],
];

$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Category Page Layout Manager | Printmont Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/header-admin-theme.css">
    <style>
        body { opacity: 1 !important; }
        .clm-kpi {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.9rem 1.05rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .clm-kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .clm-target-tabs {
            display: inline-flex;
            background: #eef2f6;
            padding: 4px;
            border-radius: 10px;
            gap: 4px;
        }
        .clm-target-tab {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.5rem 1rem;
            border-radius: 7px;
            font-size: 0.84rem;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .clm-target-tab:hover { color: #0f172a; }
        .clm-target-tab.active {
            background: #0b53a1;
            color: #fff;
            box-shadow: 0 2px 8px rgba(11, 83, 161, 0.22);
        }
        .clm-row {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #0b53a1;
            border-radius: 10px;
            padding: 0.8rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.9rem;
            transition: box-shadow 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
        }
        .clm-row:hover {
            border-color: #cbd5e1;
            border-left-color: #0b53a1;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
        }
        .clm-row.is-inactive {
            opacity: 0.66;
            border-left-color: #94a3b8;
            background: #f8fafc;
        }
        .clm-row.sortable-ghost {
            opacity: 0.4;
            border: 2px dashed #0b53a1;
            background: #eff6ff;
        }
        .drag-handle {
            cursor: grab;
            color: #94a3b8;
            padding: 0.35rem 0.5rem;
            border-radius: 6px;
        }
        .drag-handle:hover { background: #eff6ff; color: #0b53a1; }
        .drag-handle:active { cursor: grabbing; }
        .order-badge {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #f1f5f9;
            color: #334155;
            font-weight: 700;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .type-pill {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.22rem 0.6rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            white-space: nowrap;
        }
        .pill-carousel { background: #fff7ed; color: #c2410c; border: 1px solid #ffedd5; }
        .pill-banner   { background: #f0fdf4; color: #15803d; border: 1px solid #dcfce7; }
        .pill-slider   { background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe; }
        .pill-core     { background: #f8fafc; color: #334155; border: 1px solid #e2e8f0; }
        .pill-reviews  { background: #fdf2f8; color: #be185d; border: 1px solid #fce7f3; }
        .pill-offers   { background: #fefce8; color: #a16207; border: 1px solid #fef08a; }

        .pm-toast {
            position: fixed;
            bottom: 22px;
            right: 22px;
            z-index: 1090;
            background: #0f172a;
            color: #fff;
            padding: 0.65rem 1rem;
            border-radius: 9px;
            font-size: 0.82rem;
            font-weight: 600;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.22);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            opacity: 0;
            transform: translateY(10px);
            pointer-events: none;
            transition: all 0.2s ease;
        }
        .pm-toast.show { opacity: 1; transform: translateY(0); }

        /* ── Visual Section Type Wireframe Picker ── */
        .clm-selected-layout {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 0.7rem 0.9rem;
            border: 1.5px solid #0b53a1;
            border-radius: 10px;
            background: #f1f8fc;
        }
        .clm-selected-wf {
            width: 112px;
            flex-shrink: 0;
        }
        .clm-layout-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(185px, 1fr));
            gap: 0.65rem;
            max-height: 360px;
            overflow-y: auto;
            padding: 0.55rem;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            margin-top: 0.55rem;
        }
        .clm-layout-card {
            position: relative;
            background: #fff;
            border: 1.5px solid #e2e8f0;
            border-radius: 9px;
            padding: 0.55rem;
            text-align: left;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        }
        .clm-layout-card:hover {
            border-color: #0b53a1;
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(11, 83, 161, 0.12);
        }
        .clm-layout-card.is-selected {
            border-color: #0b53a1;
            background: #eff6ff;
            box-shadow: 0 0 0 2px rgba(11, 83, 161, 0.22);
        }
        .clm-layout-check {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #0b53a1;
            color: #fff;
            font-size: 0.62rem;
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2;
        }
        .clm-layout-card.is-selected .clm-layout-check { display: inline-flex; }
        .clm-layout-name { font-size: 0.76rem; font-weight: 700; color: #1e293b; line-height: 1.25; }
        .clm-layout-desc { font-size: 0.66rem; color: #64748b; line-height: 1.3; }
        .clm-layout-tag {
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 1px 6px;
            border-radius: 999px;
            width: fit-content;
            background: #e2e8f0;
            color: #334155;
        }
        .clm-layout-tag.is-mobile  { background: #fff7ed; color: #c2410c; }
        .clm-layout-tag.is-desktop { background: #eff6ff; color: #0b53a1; }
        .clm-layout-tag.is-both    { background: #dcfce7; color: #15803d; }

        /* Pure CSS Wireframe Canvas */
        .clm-wf {
            width: 100%;
            height: 58px;
            border-radius: 6px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 5px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 3px;
            overflow: hidden;
            position: relative;
        }
        .wf-row { display: flex; gap: 3px; align-items: stretch; flex: 1; width: 100%; }
        .wf-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 3px; flex: 1; width: 100%; }
        .wf-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 3px; flex: 1; width: 100%; }
        .wf-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 3px; flex: 1; width: 100%; }
        .wf-grid-5 { display: grid; grid-template-columns: repeat(5, 1fr); gap: 3px; align-items: center; flex: 1; width: 100%; }
        .wf-box {
            flex: 1;
            background: #dbeafe;
            border: 1px solid #93c5fd;
            border-radius: 3px;
        }
        .wf-box.blue { background: #0b53a1; border-color: #0b53a1; }
        .wf-box.orange { background: #d9531e; border-color: #d9531e; }
        .wf-box.soft { background: #f1f5f9; border-color: #cbd5e1; }
        .wf-box.tint { background: #f1f8fc; border-color: #bfdbfe; }
        .wf-box.pink { background: #fce7f3; border-color: #f9a8d4; }
        .wf-box.amber { background: #fef3c7; border-color: #fcd34d; }
        .wf-circle {
            aspect-ratio: 1 / 1;
            width: 100%;
            max-width: 18px;
            border-radius: 50%;
            background: #dbeafe;
            border: 1px solid #93c5fd;
            margin: 0 auto;
        }
        .wf-dots { display: flex; justify-content: center; gap: 3px; flex-shrink: 0; }
        .wf-dots span { width: 4px; height: 4px; border-radius: 50%; background: #cbd5e1; }
        .wf-dots span.on { width: 10px; border-radius: 3px; background: #0b53a1; }
        .wf-bar { height: 5px; border-radius: 2px; background: #cbd5e1; }
        .wf-bar.dark { background: #334155; width: 55%; }
        .wf-bar.orange { background: #d9531e; width: 38%; height: 6px; border-radius: 999px; margin: 0 auto; }
        .wf-bar.blue { background: #0b53a1; width: 28%; height: 6px; border-radius: 2px; }
        .wf-split {
            position: relative;
            flex: 1;
            display: flex;
            border-radius: 3px;
            overflow: hidden;
            border: 1px solid #cbd5e1;
        }
        .wf-split-l { flex: 1; background: #e2e8f0; }
        .wf-split-r { flex: 1; background: #0b53a1; opacity: 0.78; }
        .wf-split-handle {
            position: absolute;
            top: 0; bottom: 0; left: 50%;
            width: 2px; background: #fff;
            transform: translateX(-50%);
            display: flex; align-items: center; justify-content: center;
        }
        .wf-split-knob {
            width: 13px; height: 13px; border-radius: 50%;
            background: #fff; border: 2px solid #d9531e;
            box-shadow: 0 1px 3px rgba(0,0,0,0.25);
        }
        .wf-hdr {
            display: flex; align-items: center; justify-content: space-between;
            gap: 4px; flex-shrink: 0;
        }
        .wf-offer-hdr {
            background: #0b53a1; border-radius: 3px; padding: 3px;
            display: flex; flex-direction: column; align-items: center; gap: 2px;
        }
        .wf-leaf { border-radius: 3px 10px 3px 10px; }
        .wf-prod {
            border: 1px solid #e2e8f0; border-radius: 3px; background: #f8fafc;
            display: flex; flex-direction: column; overflow: hidden; min-height: 0;
        }
        .wf-prod-img { flex: 1; background: #dbeafe; min-height: 6px; }
        .wf-prod-cap { height: 7px; background: #fff; border-top: 1px solid #e2e8f0; display: flex; align-items: center; padding: 0 2px; }
        .wf-prod-cap i { display: block; height: 2px; width: 70%; background: #94a3b8; border-radius: 1px; }
        .wf-arrow {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 9px; height: 14px; border-radius: 2px;
            background: rgba(15, 23, 42, 0.25); color: #fff;
            font-size: 7px; display: flex; align-items: center; justify-content: center;
        }
        .wf-arrow.l { left: 2px; }
        .wf-arrow.r { right: 2px; }

        @media (max-width: 767.98px) {
            .clm-row { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body data-theme="default" data-layout="fluid" data-sidebar-position="left" data-sidebar-layout="default">
<div class="wrapper">
    <?php include_once "includes/side-navbar.php"; ?>
    <div class="main">
        <?php include_once "includes/top-navbar.php"; ?>
        <main class="content p-3 p-md-4">
            <div class="container-fluid p-0">

                <!-- Header -->
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                    <div>
                        <h2 class="h3 mb-1">
                            <i class="fas fa-grip text-primary me-2"></i>Category Page Layout Manager
                        </h2>
                        <p class="text-muted mb-0">
                            Drag to reorder, show/hide, or edit sections for Category pages (e.g. <code>/bulk-printing-service</code>) across Desktop &amp; Mobile.
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary" onclick="openAddModal()">
                            <i class="fas fa-plus me-1"></i> Add Section
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="resetDefaults()">
                            <i class="fas fa-rotate-left me-1"></i> Reset Defaults
                        </button>
                    </div>
                </div>

                <!-- Target Switcher -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div class="clm-target-tabs">
                        <a href="?target=desktop" class="clm-target-tab <?php echo $activeTarget === 'desktop' ? 'active' : ''; ?>">
                            <i class="fas fa-desktop"></i> Desktop Layout
                            <span class="badge <?php echo $activeTarget === 'desktop' ? 'bg-white text-primary' : 'bg-secondary-subtle text-dark'; ?>"><?php echo $desktopCount; ?></span>
                        </a>
                        <a href="?target=mobile" class="clm-target-tab <?php echo $activeTarget === 'mobile' ? 'active' : ''; ?>">
                            <i class="fas fa-mobile-screen"></i> Mobile Layout
                            <span class="badge <?php echo $activeTarget === 'mobile' ? 'bg-white text-primary' : 'bg-secondary-subtle text-dark'; ?>"><?php echo $mobileCount; ?></span>
                        </a>
                    </div>
                    <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-2">
                        <i class="fas fa-hand-pointer me-1"></i> Drag handle to reorder — saves automatically
                    </span>
                </div>

                <!-- KPI Strip -->
                <div class="row g-3 mb-3">
                    <div class="col-6 col-xl-3">
                        <div class="clm-kpi">
                            <div class="clm-kpi-icon bg-primary-subtle text-primary"><i class="fas fa-layer-group"></i></div>
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;">Total Sections</div>
                                <div class="fs-4 fw-bold text-dark lh-1" id="kpiTotal"><?php echo $totalCount; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="clm-kpi">
                            <div class="clm-kpi-icon bg-success-subtle text-success"><i class="fas fa-eye"></i></div>
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;">Active (Shown)</div>
                                <div class="fs-4 fw-bold text-success lh-1" id="kpiActive"><?php echo $activeCount; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="clm-kpi">
                            <div class="clm-kpi-icon bg-secondary-subtle text-secondary"><i class="fas fa-eye-slash"></i></div>
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;">Hidden</div>
                                <div class="fs-4 fw-bold text-secondary lh-1" id="kpiInactive"><?php echo $inactiveCount; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="clm-kpi">
                            <div class="clm-kpi-icon bg-warning-subtle text-warning"><i class="fas fa-sliders"></i></div>
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;">Sliders &amp; Carousels</div>
                                <div class="fs-4 fw-bold text-dark lh-1"><?php echo $carouselCount; ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search & Filter Bar -->
                <div class="card border shadow-sm mb-3">
                    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="input-group input-group-sm" style="max-width: 340px;">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="search" id="sectionSearch" class="form-control border-start-0" placeholder="Search label, type or key..." oninput="filterSections()">
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-sm btn-primary status-filter-btn" data-status="all" onclick="setStatusFilter('all', this)">All</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary status-filter-btn" data-status="active" onclick="setStatusFilter('active', this)">Active</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary status-filter-btn" data-status="inactive" onclick="setStatusFilter('inactive', this)">Hidden</button>
                        </div>
                    </div>
                </div>

                <!-- Sortable Section List -->
                <div class="d-flex flex-column gap-2" id="sectionList">
                    <?php foreach ($sections as $idx => $sec):
                        $meta = $sectionTypeMeta[$sec['section_type']] ?? ['label' => $sec['section_type'], 'badge' => 'pill-core', 'icon' => 'fa-cube'];
                        $isActive = ($sec['status'] ?? '') === 'active';
                        $searchText = strtolower(trim($sec['label'] . ' ' . $sec['section_type'] . ' ' . $sec['section_key'] . ' ' . ($sec['api_action'] ?? '')));
                    ?>
                        <div class="clm-row <?php echo $isActive ? '' : 'is-inactive'; ?>"
                             data-id="<?php echo (int)$sec['id']; ?>"
                             data-status="<?php echo $isActive ? 'active' : 'inactive'; ?>"
                             data-search="<?php echo htmlspecialchars($searchText); ?>">
                            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                <span class="drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></span>
                                <span class="order-badge"><?php echo $idx + 1; ?></span>
                                <div class="min-w-0">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($sec['label']); ?></span>
                                        <span class="type-pill <?php echo $meta['badge']; ?>">
                                            <i class="fas <?php echo $meta['icon']; ?>"></i>
                                            <?php echo htmlspecialchars($meta['label']); ?>
                                        </span>
                                        <?php if (!empty($sec['badge_text'])): ?>
                                            <span class="badge bg-light text-dark border" style="font-size:0.68rem;"><?php echo htmlspecialchars($sec['badge_text']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted d-flex flex-wrap gap-3">
                                        <span>Key: <code><?php echo htmlspecialchars($sec['section_key']); ?></code></span>
                                        <?php if (!empty($sec['api_action'])): ?>
                                            <span>Source: <code><?php echo htmlspecialchars($sec['api_action']); ?></code></span>
                                        <?php endif; ?>
                                        <span>Cols: <strong><?php echo (int)$sec['columns_per_row']; ?></strong></span>
                                        <?php if ((int)$sec['product_limit'] > 0): ?>
                                            <span>Limit: <strong><?php echo (int)$sec['product_limit']; ?></strong></span>
                                        <?php endif; ?>
                                        <?php if ($sec['section_type'] === 'before_after_slider'):
                                            $baCfg = $sec['config'] ?? [];
                                            $baThumbFn = function($p) {
                                                $p = trim((string)$p);
                                                if ($p === '') return '';
                                                if (preg_match('#^https?://#i', $p)) return $p;
                                                if (str_starts_with($p, '/before.') || str_starts_with($p, '/after.')) return '../frontend/public' . $p;
                                                return ltrim($p, '/');
                                            };
                                            $bThumb = $baThumbFn($baCfg['beforeSrc'] ?? '');
                                            $aThumb = $baThumbFn($baCfg['afterSrc'] ?? '');
                                        ?>
                                            <?php if ($bThumb || $aThumb): ?>
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <?php if ($bThumb): ?><img src="<?php echo htmlspecialchars($bThumb); ?>" alt="Before" style="width:36px;height:22px;object-fit:cover;border-radius:3px;border:1px solid #cbd5e1;" onerror="this.style.display='none'"><?php endif; ?>
                                                    <i class="fas fa-arrow-right-arrow-left text-muted" style="font-size:0.65rem;"></i>
                                                    <?php if ($aThumb): ?><img src="<?php echo htmlspecialchars($aThumb); ?>" alt="After" style="width:36px;height:22px;object-fit:cover;border-radius:3px;border:1px solid #cbd5e1;" onerror="this.style.display='none'"><?php endif; ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-end gap-2 flex-shrink-0">
                                <div class="form-check form-switch mb-0 me-1">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           id="sw_<?php echo (int)$sec['id']; ?>"
                                           <?php echo $isActive ? 'checked' : ''; ?>
                                           onchange="toggleSectionStatus(<?php echo (int)$sec['id']; ?>, this)">
                                    <label class="form-check-label small fw-semibold <?php echo $isActive ? 'text-success' : 'text-muted'; ?>"
                                           id="lbl_<?php echo (int)$sec['id']; ?>"
                                           for="sw_<?php echo (int)$sec['id']; ?>">
                                        <?php echo $isActive ? 'Shown' : 'Hidden'; ?>
                                    </label>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                        onclick='openEditModal(<?php echo json_encode($sec, $jsonFlags); ?>)'>
                                    <i class="fas fa-pen me-1"></i> Edit
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        onclick='deleteSection(<?php echo (int)$sec['id']; ?>, <?php echo json_encode($sec['label'], $jsonFlags); ?>)'
                                        title="Delete section">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="emptyState" class="text-center py-5 text-muted bg-white border rounded mt-2" style="display: none;">
                    <i class="fas fa-search fs-3 mb-2 d-block opacity-50"></i>
                    No sections match your current search/filter.
                </div>

            </div>
        </main>
        <?php include_once "includes/footer.php"; ?>
    </div>
</div>

<!-- Add / Edit Section Modal -->
<div class="modal fade" id="sectionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="sectionForm" onsubmit="return saveSection(event)">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="sectionModalTitle">Add Section</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="secId" value="">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Section Title / Label *</label>
                        <input type="text" class="form-control" id="secLabel" required placeholder="e.g. Best Sellers">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">API Action / Banner Key</label>
                        <input type="text" class="form-control" id="secApiAction" placeholder="e.g. top_deal, bestseller, banner_api7">
                    </div>
                    <div class="col-12">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                            <label class="form-label fw-bold mb-0">Section Design / Layout Type *</label>
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-primary" id="wfFilterTab" onclick="setLayoutFilter('tab', this)">
                                    <?php echo $activeTarget === 'mobile' ? 'Mobile Layouts' : 'Desktop Layouts'; ?>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="wfFilterAll" onclick="setLayoutFilter('all', this)">All Designs</button>
                            </div>
                        </div>

                        <!-- Hidden select kept in sync for form logic -->
                        <select class="d-none" id="secType" required onchange="onSecTypeChange()">
                            <?php foreach ($sectionTypeMeta as $tKey => $tMeta): ?>
                                <option value="<?php echo htmlspecialchars($tKey); ?>"><?php echo htmlspecialchars($tMeta['label']); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <!-- Selected Layout Preview Card -->
                        <div class="clm-selected-layout" id="selectedLayoutPreview">
                            <div class="clm-selected-wf" id="selectedLayoutWf"></div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-bold text-dark" id="selectedLayoutTitle">Product Carousel</span>
                                    <code class="small" id="selectedLayoutCode">product_carousel</code>
                                    <span class="clm-layout-tag is-both" id="selectedLayoutTag">Both</span>
                                </div>
                                <div class="small text-muted mt-1" id="selectedLayoutDesc">Horizontal scrolling product cards with arrows</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0" id="toggleLayoutGridBtn" onclick="toggleLayoutPickerGrid()">
                                <i class="fas fa-th-large me-1"></i> Change Layout
                            </button>
                        </div>

                        <!-- Visual Wireframe Picker Grid -->
                        <div class="clm-layout-grid" id="layoutPickerGrid" style="display: none;">
                            <?php foreach ($sectionTypeMeta as $tKey => $tMeta):
                                $tScope = $tMeta['target'] ?? 'both';
                                $scopeLabel = $tScope === 'mobile' ? 'Mobile' : ($tScope === 'desktop' ? 'Desktop' : 'Both');
                                $scopeCls = $tScope === 'mobile' ? 'is-mobile' : ($tScope === 'desktop' ? 'is-desktop' : 'is-both');
                            ?>
                                <button type="button"
                                        class="clm-layout-card"
                                        data-type="<?php echo htmlspecialchars($tKey); ?>"
                                        data-target="<?php echo htmlspecialchars($tScope); ?>"
                                        onclick="selectLayoutType(<?php echo json_encode($tKey, $jsonFlags); ?>)">
                                    <span class="clm-layout-check"><i class="fas fa-check"></i></span>
                                    <div class="clm-wf-slot" data-wf="<?php echo htmlspecialchars($tKey); ?>"></div>
                                    <div class="d-flex align-items-center justify-content-between gap-1 mt-1">
                                        <span class="clm-layout-name"><?php echo htmlspecialchars($tMeta['label']); ?></span>
                                        <span class="clm-layout-tag <?php echo $scopeCls; ?>"><?php echo $scopeLabel; ?></span>
                                    </div>
                                    <span class="clm-layout-desc"><?php echo htmlspecialchars($tMeta['desc']); ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Section Key</label>
                        <input type="text" class="form-control" id="secKey" placeholder="Auto-generated if empty">
                        <div class="form-text">Also used as banner section key for sliders/banners.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Badge Text</label>
                        <input type="text" class="form-control" id="secBadge" placeholder="e.g. BEST SELLER">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Columns</label>
                        <input type="number" class="form-control" id="secCols" min="1" max="6" value="4">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Product Limit</label>
                        <input type="number" class="form-control" id="secLimit" min="1" max="50" value="12">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select class="form-select" id="secStatus">
                            <option value="active">Active</option>
                            <option value="inactive">Hidden</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="secIsSlider">
                            <label class="form-check-label" for="secIsSlider">Enable Slider / Carousel Mode</label>
                        </div>
                    </div>
                    <!-- Dedicated visual editor for Before / After Comparison Slider -->
                    <div class="col-12" id="beforeAfterPanel" style="display: none;">
                        <div class="border rounded p-3 bg-light">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold text-primary small text-uppercase"><i class="fas fa-sliders me-1"></i> Before / After Images &amp; Labels</span>
                                <span class="text-muted" style="font-size:0.72rem;">Recommended: Mobile <code>1000×600</code> (no edge text), Desktop <code>1440×640</code></span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Before Image</label>
                                    <div class="border rounded bg-white p-1 mb-2 text-center" style="height:110px;display:flex;align-items:center;justify-content:center;overflow:hidden;">
                                        <img id="baBeforePreview" src="" alt="Before preview" style="max-width:100%;max-height:100%;object-fit:contain;display:none;">
                                        <span id="baBeforeEmpty" class="text-muted small">No image</span>
                                    </div>
                                    <input type="text" class="form-control form-control-sm mb-1" id="baBeforeSrc" placeholder="uploads/category-banners/before-after/before_mobile.jpg" oninput="updateBaPreview('before')">
                                    <input type="file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" onchange="uploadBaImage('before', this)">
                                    <input type="text" class="form-control form-control-sm mt-2" id="baBeforeLabel" placeholder="Before label (e.g. Without Printing)">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">After Image</label>
                                    <div class="border rounded bg-white p-1 mb-2 text-center" style="height:110px;display:flex;align-items:center;justify-content:center;overflow:hidden;">
                                        <img id="baAfterPreview" src="" alt="After preview" style="max-width:100%;max-height:100%;object-fit:contain;display:none;">
                                        <span id="baAfterEmpty" class="text-muted small">No image</span>
                                    </div>
                                    <input type="text" class="form-control form-control-sm mb-1" id="baAfterSrc" placeholder="uploads/category-banners/before-after/after_mobile.jpg" oninput="updateBaPreview('after')">
                                    <input type="file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" onchange="uploadBaImage('after', this)">
                                    <input type="text" class="form-control form-control-sm mt-2" id="baAfterLabel" placeholder="After label (e.g. With Printing)">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Slider Height</label>
                                    <input type="text" class="form-control form-control-sm" id="baHeight" placeholder="420px (desktop) / 220px (mobile)">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Extra Settings (JSON — optional)</label>
                        <textarea class="form-control font-monospace" id="secConfigJson" rows="3" placeholder='{"sliceStart": 0, "sliceEnd": 2}'></textarea>
                        <div class="form-text">Examples: <code>{"sliceStart":0,"sliceEnd":2}</code>, <code>{"page":"category","height":140}</code>, <code>{"slot":1,"maxItems":9}</code></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="secSaveBtn">
                    <i class="fas fa-save me-1"></i> Save Section
                </button>
            </div>
        </form>
    </div>
</div>

<div class="pm-toast" id="pmToast"><i class="fas fa-check-circle text-success"></i><span id="pmToastMsg">Saved</span></div>

<script src="js/app.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
const API_URL = 'api/category-layout-api.php';
const ACTIVE_TARGET = <?php echo json_encode($activeTarget); ?>;
const SECTION_TYPE_META = <?php echo json_encode($sectionTypeMeta, $jsonFlags); ?>;
let currentStatusFilter = 'all';
let currentLayoutFilter = 'tab';
let sectionModal = null;

function buildWireframeHtml(type) {
    const prod = '<div class="wf-prod"><div class="wf-prod-img"></div><div class="wf-prod-cap"><i></i></div></div>';
    switch (type) {
        case 'small_banner_carousel':
            return '<div class="clm-wf" style="justify-content:center;gap:4px;"><div class="wf-box blue" style="height:20px;flex:none;opacity:0.88;"></div><div class="wf-dots"><span class="on"></span><span></span><span></span></div></div>';
        case 'banner_small_pair':
        case 'mobile_banner_double':
            return '<div class="clm-wf"><div class="wf-grid-2"><div class="wf-box blue" style="opacity:0.78;"></div><div class="wf-box orange" style="opacity:0.78;"></div></div><div class="wf-dots"><span class="on"></span><span></span></div></div>';
        case 'before_after_slider':
            return '<div class="clm-wf"><div class="wf-split"><div class="wf-split-l"></div><div class="wf-split-r"></div><div class="wf-split-handle"><span class="wf-split-knob"></span></div></div></div>';
        case 'category_grid':
            return '<div class="clm-wf"><div class="wf-grid-5"><div class="wf-circle"></div><div class="wf-circle"></div><div class="wf-circle"></div><div class="wf-circle"></div><div class="wf-circle"></div></div><div class="wf-grid-5" style="flex:none;height:4px;"><div class="wf-bar"></div><div class="wf-bar"></div><div class="wf-bar"></div><div class="wf-bar"></div><div class="wf-bar"></div></div></div>';
        case 'product_carousel':
            return `<div class="clm-wf"><div class="wf-hdr"><div class="wf-bar dark" style="width:40%;"></div><div class="wf-bar blue" style="width:18%;"></div></div><div class="wf-grid-4">${prod}${prod}${prod}${prod}</div><span class="wf-arrow l">&lsaquo;</span><span class="wf-arrow r">&rsaquo;</span></div>`;
        case 'hero_carousel':
            return '<div class="clm-wf"><div class="wf-box blue" style="opacity:0.85;"></div><div class="wf-dots"><span class="on"></span><span></span><span></span><span></span></div><span class="wf-arrow l">&lsaquo;</span><span class="wf-arrow r">&rsaquo;</span></div>';
        case 'mobile_banner_single':
            return '<div class="clm-wf"><div class="wf-box blue" style="opacity:0.8;"></div><div class="wf-dots"><span class="on"></span><span></span><span></span></div></div>';
        case 'responsive_banner_set':
            return '<div class="clm-wf"><div class="wf-row"><div class="wf-box blue" style="flex:1.6;opacity:0.82;"></div><div style="flex:1;display:flex;flex-direction:column;gap:3px;"><div class="wf-box orange" style="opacity:0.75;"></div><div class="wf-box"></div></div></div></div>';
        case 'personalized_gifts':
            return '<div class="clm-wf"><div class="wf-bar dark" style="width:42%;flex:none;"></div><div class="wf-grid-3"><div class="wf-box wf-leaf"></div><div class="wf-box pink wf-leaf"></div><div class="wf-box amber wf-leaf"></div></div></div>';
        case 'multi_column_banner':
            return '<div class="clm-wf"><div class="wf-grid-4"><div class="wf-box blue" style="opacity:0.7;"></div><div class="wf-box orange" style="opacity:0.7;"></div><div class="wf-box"></div><div class="wf-box soft"></div></div><span class="wf-arrow l">&lsaquo;</span><span class="wf-arrow r">&rsaquo;</span></div>';
        case 'stats_banner':
            return '<div class="clm-wf"><div class="wf-row" style="border:1.5px solid #0b53a1;border-radius:4px;padding:3px;background:#f1f8fc;align-items:center;"><div style="flex:1;display:flex;flex-direction:column;gap:2px;"><div class="wf-bar dark" style="width:85%;"></div><div class="wf-bar" style="width:60%;"></div></div><div style="flex:1;display:flex;flex-direction:column;gap:2px;align-items:center;"><div class="wf-bar blue" style="width:60%;"></div><div class="wf-bar" style="width:70%;"></div></div><div style="flex:1;display:flex;flex-direction:column;gap:2px;align-items:center;"><div class="wf-bar blue" style="width:60%;"></div><div class="wf-bar" style="width:70%;"></div></div><div style="flex:1;display:flex;flex-direction:column;gap:2px;align-items:center;"><div class="wf-bar blue" style="width:60%;"></div><div class="wf-bar" style="width:70%;"></div></div></div></div>';
        case 'customer_reviews':
            return '<div class="clm-wf"><div class="wf-bar dark" style="width:36%;flex:none;margin:0 auto;"></div><div class="wf-grid-3"><div class="wf-box soft" style="padding:2px;display:flex;flex-direction:column;gap:2px;"><div class="wf-bar dark" style="width:55%;height:3px;"></div><div class="wf-bar" style="width:90%;height:3px;"></div><div class="wf-bar" style="width:70%;height:3px;"></div></div><div class="wf-box soft" style="padding:2px;display:flex;flex-direction:column;gap:2px;"><div class="wf-bar dark" style="width:55%;height:3px;"></div><div class="wf-bar" style="width:90%;height:3px;"></div><div class="wf-bar" style="width:70%;height:3px;"></div></div><div class="wf-box soft" style="padding:2px;display:flex;flex-direction:column;gap:2px;"><div class="wf-bar dark" style="width:55%;height:3px;"></div><div class="wf-bar" style="width:90%;height:3px;"></div><div class="wf-bar" style="width:70%;height:3px;"></div></div></div></div>';
        case 'managed_carousels':
            return `<div class="clm-wf"><div class="wf-hdr"><div class="wf-bar dark" style="width:34%;"></div><div class="wf-bar orange" style="margin:0;width:24%;height:5px;"></div></div><div class="wf-grid-3">${prod}${prod}${prod}</div></div>`;
        case 'mobile_category_grid':
            return '<div class="clm-wf"><div class="wf-grid-3"><div class="wf-box"></div><div class="wf-box soft"></div><div class="wf-box"></div></div><div class="wf-grid-3"><div class="wf-box soft"></div><div class="wf-box"></div><div class="wf-box soft"></div></div></div>';
        case 'mobile_category_grid_2col':
            return '<div class="clm-wf"><div class="wf-hdr"><div class="wf-bar dark" style="width:38%;"></div><div class="wf-bar blue" style="width:22%;height:5px;"></div></div><div class="wf-grid-2"><div class="wf-box"></div><div class="wf-box soft"></div></div><div class="wf-grid-2"><div class="wf-box soft"></div><div class="wf-box"></div></div></div>';
        case 'mobile_product_list':
            return `<div class="clm-wf"><div class="wf-grid-2">${prod}${prod}</div><div class="wf-grid-2">${prod}${prod}</div></div>`;
        case 'mobile_offer_zone':
            return `<div class="clm-wf" style="gap:2px;"><div class="wf-offer-hdr" style="flex:none;padding:2px 3px;"><div class="wf-bar orange" style="width:44%;height:4px;"></div><div class="wf-bar" style="width:60%;height:2px;background:#fff;opacity:0.9;"></div></div><div class="wf-grid-3" style="min-height:0;">${prod}${prod}${prod}</div></div>`;
        case 'about_category':
            return '<div class="clm-wf" style="background:#f1f8fc;gap:3px;"><div class="wf-bar blue" style="width:32%;height:5px;"></div><div class="wf-bar dark" style="width:52%;height:4px;"></div><div class="wf-bar" style="width:88%;height:3px;"></div><div class="wf-row" style="flex:none;gap:3px;"><span style="width:22%;height:6px;border:1px solid #0b53a1;border-radius:999px;background:#fff;"></span><span style="width:26%;height:6px;border:1px solid #0b53a1;border-radius:999px;background:#fff;"></span><span style="width:20%;height:6px;border:1px solid #0b53a1;border-radius:999px;background:#fff;"></span></div></div>';
        case 'category_info_textfield':
            return '<div class="clm-wf" style="background:#f1f8fc;gap:4px;"><div class="wf-hdr"><div class="wf-bar blue" style="width:46%;height:5px;"></div><span style="width:24%;height:7px;border:1px solid #0b53a1;border-radius:2px;background:#fff;"></span></div><div class="wf-bar" style="width:95%;height:3px;"></div><div class="wf-bar" style="width:85%;height:3px;"></div><div class="wf-bar" style="width:65%;height:3px;"></div></div>';
        default:
            return '<div class="clm-wf"><div class="wf-box soft"></div></div>';
    }
}

function hydrateLayoutWireframes() {
    document.querySelectorAll('.clm-wf-slot[data-wf]').forEach(slot => {
        slot.innerHTML = buildWireframeHtml(slot.getAttribute('data-wf'));
    });
}

function updateSelectedLayoutPreview(type) {
    const meta = SECTION_TYPE_META[type] || { label: type, desc: '', target: 'both' };
    const wf = document.getElementById('selectedLayoutWf');
    const title = document.getElementById('selectedLayoutTitle');
    const code = document.getElementById('selectedLayoutCode');
    const desc = document.getElementById('selectedLayoutDesc');
    const tag = document.getElementById('selectedLayoutTag');
    if (wf) wf.innerHTML = buildWireframeHtml(type);
    if (title) title.textContent = meta.label;
    if (code) code.textContent = type;
    if (desc) desc.textContent = meta.desc || '';
    if (tag) {
        const sc = meta.target || 'both';
        tag.textContent = sc === 'mobile' ? 'Mobile' : (sc === 'desktop' ? 'Desktop' : 'Both');
        tag.className = 'clm-layout-tag ' + (sc === 'mobile' ? 'is-mobile' : (sc === 'desktop' ? 'is-desktop' : 'is-both'));
    }
    document.querySelectorAll('#layoutPickerGrid .clm-layout-card').forEach(card => {
        card.classList.toggle('is-selected', card.getAttribute('data-type') === type);
    });
}

function applyLayoutFilter() {
    document.querySelectorAll('#layoutPickerGrid .clm-layout-card').forEach(card => {
        const tScope = card.getAttribute('data-target') || 'both';
        const show = currentLayoutFilter === 'all' || tScope === 'both' || tScope === ACTIVE_TARGET || card.classList.contains('is-selected');
        card.style.display = show ? '' : 'none';
    });
}

function setLayoutFilter(mode, btn) {
    currentLayoutFilter = mode;
    ['wfFilterTab', 'wfFilterAll'].forEach(id => {
        const b = document.getElementById(id);
        if (!b) return;
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline-secondary');
    });
    if (btn) {
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-primary');
    }
    const grid = document.getElementById('layoutPickerGrid');
    if (grid) grid.style.display = 'grid';
    const tBtn = document.getElementById('toggleLayoutGridBtn');
    if (tBtn) tBtn.innerHTML = '<i class="fas fa-chevron-up me-1"></i> Hide Layouts';
    applyLayoutFilter();
}

function toggleLayoutPickerGrid(forceOpen = null) {
    const grid = document.getElementById('layoutPickerGrid');
    const btn = document.getElementById('toggleLayoutGridBtn');
    if (!grid) return;
    const isOpen = forceOpen !== null ? forceOpen : grid.style.display === 'none';
    grid.style.display = isOpen ? 'grid' : 'none';
    if (btn) {
        btn.innerHTML = isOpen
            ? '<i class="fas fa-chevron-up me-1"></i> Hide Layouts'
            : '<i class="fas fa-th-large me-1"></i> Change Layout';
    }
    if (isOpen) applyLayoutFilter();
}

function selectLayoutType(type) {
    const sel = document.getElementById('secType');
    if (sel) {
        sel.value = type;
        onSecTypeChange();
    }
    toggleLayoutPickerGrid(false);
}

function onSecTypeChange() {
    const type = document.getElementById('secType')?.value || 'product_carousel';
    updateSelectedLayoutPreview(type);
    toggleBeforeAfterPanel();
}

function showToast(msg, isError = false) {
    const t = document.getElementById('pmToast');
    const txt = document.getElementById('pmToastMsg');
    if (!t || !txt) return;
    t.querySelector('i').className = isError ? 'fas fa-circle-exclamation text-danger' : 'fas fa-check-circle text-success';
    txt.textContent = msg;
    t.classList.add('show');
    clearTimeout(window._clmToastTimer);
    window._clmToastTimer = setTimeout(() => t.classList.remove('show'), 2400);
}

function updateOrderBadgesAndKpis() {
    const rows = Array.from(document.querySelectorAll('#sectionList .clm-row'));
    let active = 0;
    rows.forEach((row, i) => {
        const badge = row.querySelector('.order-badge');
        if (badge) badge.textContent = String(i + 1);
        if (row.getAttribute('data-status') === 'active') active++;
    });
    const kT = document.getElementById('kpiTotal');
    const kA = document.getElementById('kpiActive');
    const kI = document.getElementById('kpiInactive');
    if (kT) kT.textContent = String(rows.length);
    if (kA) kA.textContent = String(active);
    if (kI) kI.textContent = String(rows.length - active);
}

function setStatusFilter(status, btn) {
    currentStatusFilter = status;
    document.querySelectorAll('.status-filter-btn').forEach(b => {
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline-secondary');
    });
    if (btn) {
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-primary');
    }
    filterSections();
}

function filterSections() {
    const q = (document.getElementById('sectionSearch')?.value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#sectionList .clm-row');
    let visible = 0;
    rows.forEach(row => {
        const matchText = !q || (row.getAttribute('data-search') || '').includes(q);
        const matchStatus = currentStatusFilter === 'all' || row.getAttribute('data-status') === currentStatusFilter;
        const show = matchText && matchStatus;
        row.classList.toggle('d-none', !show);
        if (show) visible++;
    });
    const empty = document.getElementById('emptyState');
    if (empty) empty.style.display = visible === 0 ? '' : 'none';
}

function toggleSectionStatus(id, checkbox) {
    const newStatus = checkbox.checked ? 'active' : 'inactive';
    const row = checkbox.closest('.clm-row');
    const lbl = document.getElementById('lbl_' + id);
    checkbox.disabled = true;

    fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'toggle_status', id: id, status: newStatus })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) throw new Error(data.error || 'Update failed');
        if (row) {
            row.classList.toggle('is-inactive', newStatus !== 'active');
            row.setAttribute('data-status', newStatus);
        }
        if (lbl) {
            lbl.textContent = newStatus === 'active' ? 'Shown' : 'Hidden';
            lbl.className = 'form-check-label small fw-semibold ' + (newStatus === 'active' ? 'text-success' : 'text-muted');
        }
        updateOrderBadgesAndKpis();
        filterSections();
        showToast('Section ' + (newStatus === 'active' ? 'shown' : 'hidden'));
    })
    .catch(err => {
        checkbox.checked = !checkbox.checked;
        showToast(err.message || 'Failed to update status', true);
    })
    .finally(() => {
        checkbox.disabled = false;
    });
}

function resolveAdminBaUrl(p) {
    p = (p || '').trim();
    if (!p) return '';
    if (/^https?:\/\//i.test(p)) return p;
    if (p.startsWith('/before.') || p.startsWith('/after.')) return '../frontend/public' + p;
    return p.replace(/^\/+/, '');
}

function updateBaPreview(slot) {
    const isBefore = slot === 'before';
    const src = (document.getElementById(isBefore ? 'baBeforeSrc' : 'baAfterSrc')?.value || '').trim();
    const img = document.getElementById(isBefore ? 'baBeforePreview' : 'baAfterPreview');
    const empty = document.getElementById(isBefore ? 'baBeforeEmpty' : 'baAfterEmpty');
    if (!img || !empty) return;
    if (src) {
        img.src = resolveAdminBaUrl(src);
        img.style.display = 'block';
        empty.style.display = 'none';
    } else {
        img.style.display = 'none';
        empty.style.display = 'inline';
    }
}

function uploadBaImage(slot, inputEl) {
    const file = inputEl.files && inputEl.files[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('action', 'upload_image');
    fd.append('slot', slot + '_' + ACTIVE_TARGET);
    fd.append('image', file);
    inputEl.disabled = true;
    fetch(API_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) throw new Error(data.error || 'Upload failed');
            document.getElementById(slot === 'before' ? 'baBeforeSrc' : 'baAfterSrc').value = data.url;
            updateBaPreview(slot);
            syncBaToJson();
            showToast((slot === 'before' ? 'Before' : 'After') + ' image uploaded');
        })
        .catch(err => showToast(err.message || 'Upload failed', true))
        .finally(() => {
            inputEl.disabled = false;
            inputEl.value = '';
        });
}

function toggleBeforeAfterPanel() {
    const isBa = document.getElementById('secType')?.value === 'before_after_slider';
    const panel = document.getElementById('beforeAfterPanel');
    if (panel) panel.style.display = isBa ? '' : 'none';
}

function syncBaToJson() {
    if (document.getElementById('secType')?.value !== 'before_after_slider') return;
    let obj = {};
    const raw = (document.getElementById('secConfigJson')?.value || '').trim();
    if (raw) { try { obj = JSON.parse(raw) || {}; } catch { obj = {}; } }
    const bSrc = document.getElementById('baBeforeSrc').value.trim();
    const aSrc = document.getElementById('baAfterSrc').value.trim();
    const bLbl = document.getElementById('baBeforeLabel').value.trim();
    const aLbl = document.getElementById('baAfterLabel').value.trim();
    const h = document.getElementById('baHeight').value.trim();
    if (bSrc) obj.beforeSrc = bSrc;
    if (aSrc) obj.afterSrc = aSrc;
    obj.beforeLabel = bLbl || 'Without Printing';
    obj.afterLabel = aLbl || 'With Printing';
    obj.height = h || (ACTIVE_TARGET === 'mobile' ? '220px' : '420px');
    document.getElementById('secConfigJson').value = JSON.stringify(obj, null, 2);
}

function openAddModal() {
    document.getElementById('sectionModalTitle').textContent = 'Add ' + (ACTIVE_TARGET === 'mobile' ? 'Mobile' : 'Desktop') + ' Category Section';
    document.getElementById('secId').value = '';
    document.getElementById('secLabel').value = '';
    document.getElementById('secType').value = ACTIVE_TARGET === 'mobile' ? 'mobile_banner_single' : 'product_carousel';
    onSecTypeChange();
    toggleLayoutPickerGrid(true);
    document.getElementById('secKey').value = '';
    document.getElementById('secApiAction').value = '';
    document.getElementById('secBadge').value = '';
    document.getElementById('secCols').value = ACTIVE_TARGET === 'mobile' ? 2 : 4;
    document.getElementById('secLimit').value = 12;
    document.getElementById('secStatus').value = 'active';
    document.getElementById('secIsSlider').checked = true;
    document.getElementById('secConfigJson').value = '';
    document.getElementById('baBeforeSrc').value = '';
    document.getElementById('baAfterSrc').value = '';
    document.getElementById('baBeforeLabel').value = 'Without Printing';
    document.getElementById('baAfterLabel').value = 'With Printing';
    document.getElementById('baHeight').value = ACTIVE_TARGET === 'mobile' ? '220px' : '420px';
    updateBaPreview('before');
    updateBaPreview('after');
    toggleBeforeAfterPanel();
    sectionModal.show();
}

function openEditModal(sec) {
    document.getElementById('sectionModalTitle').textContent = 'Edit Section: ' + sec.label;
    document.getElementById('secId').value = sec.id;
    document.getElementById('secLabel').value = sec.label || '';
    document.getElementById('secType').value = sec.section_type || 'product_carousel';
    onSecTypeChange();
    toggleLayoutPickerGrid(false);
    document.getElementById('secKey').value = sec.section_key || '';
    document.getElementById('secApiAction').value = sec.api_action || '';
    document.getElementById('secBadge').value = sec.badge_text || '';
    document.getElementById('secCols').value = sec.columns_per_row || 4;
    document.getElementById('secLimit').value = sec.product_limit || 12;
    document.getElementById('secStatus').value = sec.status === 'inactive' ? 'inactive' : 'active';
    document.getElementById('secIsSlider').checked = Number(sec.is_slider) === 1;
    document.getElementById('secConfigJson').value = sec.config_json || '';
    const cfg = sec.config || {};
    document.getElementById('baBeforeSrc').value = cfg.beforeSrc || '';
    document.getElementById('baAfterSrc').value = cfg.afterSrc || '';
    document.getElementById('baBeforeLabel').value = cfg.beforeLabel || 'Without Printing';
    document.getElementById('baAfterLabel').value = cfg.afterLabel || 'With Printing';
    document.getElementById('baHeight').value = cfg.height || (ACTIVE_TARGET === 'mobile' ? '220px' : '420px');
    updateBaPreview('before');
    updateBaPreview('after');
    toggleBeforeAfterPanel();
    sectionModal.show();
}

function saveSection(ev) {
    ev.preventDefault();
    syncBaToJson();
    const id = document.getElementById('secId').value;
    const cfgRaw = document.getElementById('secConfigJson').value.trim();
    if (cfgRaw) {
        try { JSON.parse(cfgRaw); }
        catch { showToast('Invalid JSON in Extra Settings', true); return false; }
    }

    const payload = {
        action: id ? 'update' : 'create',
        page_target: ACTIVE_TARGET,
        label: document.getElementById('secLabel').value.trim(),
        section_type: document.getElementById('secType').value,
        section_key: document.getElementById('secKey').value.trim(),
        api_action: document.getElementById('secApiAction').value.trim(),
        badge_text: document.getElementById('secBadge').value.trim(),
        columns_per_row: Number(document.getElementById('secCols').value) || 4,
        product_limit: Number(document.getElementById('secLimit').value) || 12,
        status: document.getElementById('secStatus').value,
        is_slider: document.getElementById('secIsSlider').checked ? 1 : 0,
        config_json: cfgRaw
    };
    if (id) payload.id = Number(id);

    const btn = document.getElementById('secSaveBtn');
    btn.disabled = true;
    fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) throw new Error(data.error || 'Save failed');
        window.location.reload();
    })
    .catch(err => {
        showToast(err.message || 'Save failed', true);
    })
    .finally(() => { btn.disabled = false; });
    return false;
}

function deleteSection(id, label) {
    if (!confirm('Delete section "' + label + '"?')) return;
    fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', id: id })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) throw new Error(data.error || 'Delete failed');
        const row = document.querySelector(`.clm-row[data-id="${id}"]`);
        if (row) row.remove();
        updateOrderBadgesAndKpis();
        filterSections();
        showToast('Section deleted');
    })
    .catch(err => showToast(err.message || 'Delete failed', true));
}

function resetDefaults() {
    if (!confirm('Reset ' + ACTIVE_TARGET + ' category page layout back to default sections?')) return;
    fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'reset_defaults', target: ACTIVE_TARGET })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) throw new Error(data.error || 'Reset failed');
        window.location.reload();
    })
    .catch(err => showToast(err.message || 'Reset failed', true));
}

document.addEventListener('DOMContentLoaded', function () {
    hydrateLayoutWireframes();
    updateSelectedLayoutPreview(document.getElementById('secType')?.value || 'product_carousel');
    const modalEl = document.getElementById('sectionModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        sectionModal = new bootstrap.Modal(modalEl);
    }

    const listEl = document.getElementById('sectionList');
    if (listEl && typeof Sortable !== 'undefined') {
        Sortable.create(listEl, {
            handle: '.drag-handle',
            animation: 180,
            ghostClass: 'sortable-ghost',
            onEnd: function () {
                const ids = Array.from(listEl.querySelectorAll('.clm-row')).map(el => Number(el.getAttribute('data-id')));
                fetch(API_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'reorder', section_ids: ids })
                })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) throw new Error(data.error || 'Reorder failed');
                    updateOrderBadgesAndKpis();
                    showToast('Layout order saved');
                })
                .catch(err => showToast(err.message || 'Reorder failed', true));
            }
        });
    }
});
</script>
</body>
</html>
