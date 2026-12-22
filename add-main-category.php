<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/includes/category-edit-helpers.php';

$controller  = new CategoryController();
$error       = '';
$category    = [];
$nextOrder           = (int)$controller->getNextDisplayOrder(1, 0);
$topMenuOrderList    = $controller->getOrderList('desktop_menu_order', 1, 0);
$deskHomeSecList     = $controller->getHomeSectionsOrderList('desktop');
$mobHomeSecList      = $controller->getHomeSectionsOrderList('mobile');
$nextDeskHomeSecOrd  = count($deskHomeSecList) + 1;
$nextMobHomeSecOrd   = count($mobHomeSecList) + 1;
$deskDesigns         = getCategoryHomeDesigns('desktop');
$mobDesigns    = getCategoryHomeDesigns('mobile');
$homeFormats   = getCategoryHomeFormats();
$mobileLayouts = getMobileHomeLayouts();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/category-save-create.php';
}

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

$curDeskDes    = $_POST['desktop_home_design'] ?? '';
$curDeskFormat = $_POST['desktop_home_format'] ?? '';
$curMobDes     = $_POST['mobile_home_design'] ?? '';
$curMobLayout  = $_POST['mobile_home_layout'] ?? '';
$curDeskShow   = $_POST['desktop_home_show'] ?? 'no';
$curMobShow    = $_POST['mobile_home_show'] ?? 'no';
$curAfter      = $_POST['after_save'] ?? 'edit';
$swatches    = ['#ffffff', '#f8fafc', '#eff6ff', '#f0fdf4', '#fefce8', '#fff1f2', '#f5f3ff', '#1e293b'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Add New Main Category | Manage Categories</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/settings.js"></script>
    <style>
        body { opacity: 1 !important; font-family: 'Inter', sans-serif; background-color: #f4f6f9; color: #1e293b; }
        .required-field::after { content: " *"; color: #dc3545; }

        /* Module Navigation Strip */
        .module-nav-pills {
            display: flex; gap: 6px; flex-wrap: wrap;
            background: #fff; padding: 6px; border-radius: 10px;
            border: 1px solid #e2e8f0;
        }
        .module-nav-link {
            padding: 7px 13px; font-size: 12.5px; font-weight: 600;
            color: #475569; text-decoration: none; border-radius: 7px;
            display: inline-flex; align-items: center; gap: 6px;
            transition: all 0.15s ease;
        }
        .module-nav-link:hover { color: #0d6efd; background: #eff6ff; }
        .module-nav-link.active { color: #fff; background: #0d6efd; }

        /* Sticky Step Jump Bar */
        .step-jump-bar {
            position: sticky; top: 0; z-index: 20;
            background: rgba(244, 246, 249, 0.94);
            backdrop-filter: blur(8px);
            padding: 8px 0 12px;
            margin-bottom: 6px;
        }
        .step-jump-inner {
            display: flex; gap: 6px; flex-wrap: wrap;
            background: #fff; border: 1px solid #e2e8f0;
            border-radius: 10px; padding: 6px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .step-pill {
            flex: 1 1 auto;
            display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            padding: 8px 12px; border-radius: 7px;
            font-size: 12.5px; font-weight: 600; color: #475569;
            text-decoration: none; transition: all 0.15s ease;
            white-space: nowrap;
        }
        .step-pill:hover { background: #f1f5f9; color: #0f172a; }
        .step-pill.active { background: #0d6efd; color: #fff; }
        .step-pill .step-dot {
            width: 20px; height: 20px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700;
            background: #e2e8f0; color: #334155;
        }
        .step-pill.active .step-dot { background: rgba(255,255,255,0.22); color: #fff; }

        /* Section Cards */
        .builder-card {
            background: #fff; border: 1px solid #e2e8f0;
            border-radius: 12px; overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            scroll-margin-top: 76px;
        }
        .builder-card-header {
            padding: 16px 22px;
            border-bottom: 1px solid #f1f5f9;
            display: flex; align-items: flex-start; justify-content: space-between;
            gap: 12px; flex-wrap: wrap;
        }
        .builder-card-header .step-icon {
            width: 36px; height: 36px; border-radius: 9px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 15px; flex-shrink: 0;
        }
        .builder-card-body { padding: 22px; }
        .api-chip {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11px; font-weight: 600;
            background: #f8fafc; color: #475569;
            border: 1px solid #e2e8f0;
            padding: 3px 8px; border-radius: 6px;
        }
        .sub-section-box {
            border: 1px solid #e2e8f0; border-radius: 10px;
            padding: 18px; background: #fafcff;
        }
        .sub-section-box + .sub-section-box { margin-top: 16px; }
        .sub-section-title {
            font-size: 13px; font-weight: 700; color: #0f172a;
            display: flex; align-items: center; justify-content: space-between;
            gap: 10px; margin-bottom: 14px; flex-wrap: wrap;
        }

        /* Scope / Choice Cards */
        .choice-card-input { display: none; }
        .choice-card {
            display: block; height: 100%; cursor: pointer;
            border: 1.5px solid #e2e8f0; border-radius: 9px;
            padding: 12px 14px; background: #fff;
            transition: all 0.15s ease; position: relative;
        }
        .choice-card:hover { border-color: #93c5fd; background: #f8fbff; }
        .choice-card-input:checked + .choice-card {
            border-color: #0d6efd; background: #eff6ff;
            box-shadow: 0 0 0 1px #0d6efd;
        }
        .choice-card-input:checked + .choice-card.accent-info {
            border-color: #0891b2; background: #ecfeff;
            box-shadow: 0 0 0 1px #0891b2;
        }

        /* Design Wireframe Cards */
        .design-card {
            display: block; height: 100%; cursor: pointer;
            border: 1.5px solid #e2e8f0; border-radius: 10px;
            padding: 10px; background: #fff;
            transition: all 0.15s ease; position: relative;
        }
        .design-card:hover { border-color: #93c5fd; transform: translateY(-1px); }
        .choice-card-input:checked + .design-card {
            border-color: #0d6efd; background: #eff6ff;
            box-shadow: 0 0 0 1px #0d6efd;
        }
        .choice-card-input:checked + .design-card.accent-info {
            border-color: #0891b2; background: #ecfeff;
            box-shadow: 0 0 0 1px #0891b2;
        }
        .design-check {
            position: absolute; top: 8px; right: 8px;
            font-size: 14px; color: #0d6efd; display: none;
        }
        .design-card.accent-info .design-check { color: #0891b2; }
        .choice-card-input:checked + .design-card .design-check { display: block; }
        .dwf {
            height: 68px; background: #f1f5f9; border-radius: 7px;
            padding: 5px; display: grid; gap: 4px; margin-bottom: 8px;
            overflow: hidden;
        }
        .dwf span { background: #cbd5e1; border-radius: 3px; display: block; min-height: 0; }
        .dwf .dwf-tall { background: #94a3b8; }
        .dwf-subgrid { display: grid; grid-template-columns: repeat(3, 1fr); grid-template-rows: 1fr 1fr; gap: 3px; min-height: 0; }
        .dwf-stack { display: grid; grid-template-rows: 1fr 1fr; gap: 3px; min-height: 0; }
        .dwf-hero-left { grid-template-columns: 1.05fr 1.95fr; }
        .dwf-hero-right { grid-template-columns: 1.95fr 1.05fr; }
        .dwf-quad4 { grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; }
        .dwf-spot { grid-template-columns: 1.15fr 1fr; }
        .dwf-3col { grid-template-columns: repeat(3, 1fr); }
        .dwf-2col-left { grid-template-columns: 0.95fr 1fr 1fr; }
        .dwf-2col-right { grid-template-columns: 1fr 1fr 0.95fr; }
        .dwf-card { display: grid; gap: 2px; background: #e2e8f0; padding: 2px; border-radius: 3px; min-height: 0; height: 100%; }
        .dwf-card.dwf-spot { height: 100%; margin: 0; padding: 2px; gap: 2px; background: #e2e8f0; border-radius: 3px; grid-template-columns: 1.15fr 1fr; }
        .dwf-card.dwf-quad4 { height: 100%; margin: 0; padding: 2px; gap: 2px; background: #e2e8f0; border-radius: 3px; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; }
        .dwf-card span { background: #cbd5e1; border-radius: 2px; min-height: 0; }
        .dwf-card .dwf-c-tall { background: #94a3b8; border-radius: 2px; min-height: 0; height: 100%; }
        .dwf-card .dwf-stack { display: grid; grid-template-rows: 1fr 1fr; gap: 2px; min-height: 0; height: 100%; }
        .dwf-mini { height: 48px; margin-bottom: 6px; padding: 4px; }
        .choice-card-input:checked + .design-card .dwf span,
        .choice-card-input:checked + .choice-card .dwf span { background: #93c5fd; }
        .choice-card-input:checked + .design-card .dwf .dwf-tall,
        .choice-card-input:checked + .choice-card .dwf .dwf-tall,
        .choice-card-input:checked + .choice-card .dwf-card .dwf-c-tall { background: #2563eb; }
        .choice-card-input:checked + .choice-card .dwf-card { background: #dbeafe; }
        .choice-card-input:checked + .design-card.accent-info .dwf span { background: #67e8f9; }
        .choice-card-input:checked + .design-card.accent-info .dwf .dwf-tall { background: #0891b2; }
        /* Mobile VERTICAL Wireframes (Design 1: Big Image + 2×3 = 6 vertical cards) */
        .mwf {
            height: 86px; background: #f1f5f9; border-radius: 8px;
            padding: 6px; display: flex; flex-direction: column; gap: 4px;
            margin: 0 auto 7px; max-width: 96px; overflow: hidden;
            justify-content: space-between; border: 1px solid #e2e8f0;
        }
        .mwf.mwf-center { justify-content: center; }
        .mwf-banner { height: 22px; background: #94a3b8; border-radius: 3px; display: block; flex-shrink: 0; }
        .mwf-vgrid6 { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: repeat(3, 1fr); gap: 3px; flex: 1; min-height: 0; }
        .mwf-vgrid6 span { background: #cbd5e1; border-radius: 2px; display: block; min-height: 0; }
        .mwf-vcard { display: grid; gap: 3px; background: #e2e8f0; padding: 3px; border-radius: 4px; flex: 1; min-height: 0; }
        .mwf-vcard.mwf-quad { grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; }
        .mwf-vcard.mwf-quad span { background: #cbd5e1; border-radius: 2px; display: block; }
        .mwf-vcard.mwf-spot { grid-template-columns: 1.15fr 1fr; }
        .mwf-vcard.mwf-spot .mwf-tall { background: #94a3b8; border-radius: 2px; display: block; }
        .mwf-stk { display: grid; grid-template-rows: 1fr 1fr; gap: 2px; min-height: 0; }
        .mwf-stk span { background: #cbd5e1; border-radius: 2px; display: block; }
        .choice-card-input:checked + .choice-card.accent-info .mwf { border-color: #0891b2; background: #ecfeff; }
        .choice-card-input:checked + .choice-card.accent-info .mwf-banner,
        .choice-card-input:checked + .choice-card.accent-info .mwf-vcard.mwf-spot .mwf-tall { background: #0891b2; }
        .choice-card-input:checked + .choice-card.accent-info .mwf-vgrid6 span,
        .choice-card-input:checked + .choice-card.accent-info .mwf-vcard.mwf-quad span,
        .choice-card-input:checked + .choice-card.accent-info .mwf-stk span { background: #67e8f9; }
        .choice-card-input:checked + .choice-card.accent-info .mwf-vcard { background: #cffafe; }
        .fmt-pill-hidden { display: none !important; }

        /* Format Pill Grid Mini-Icons */
        .format-grid-preview {
            display: grid; gap: 2px; width: 32px; margin: 0 auto 4px;
        }
        .format-grid-preview span {
            height: 7px; border-radius: 1.5px; background: #cbd5e1; display: block;
        }
        .choice-card-input:checked + .choice-card .format-grid-preview span { background: #0891b2; }

        /* Color Swatches */
        .swatch-btn {
            width: 24px; height: 24px; border-radius: 6px;
            border: 1px solid #cbd5e1; padding: 0; cursor: pointer;
            transition: transform 0.1s ease;
        }
        .swatch-btn:hover { transform: scale(1.12); border-color: #64748b; }

        /* Upload Box */
        .upload-zone {
            border: 1.5px dashed #cbd5e1; border-radius: 10px;
            padding: 16px; background: #fff;
            transition: border-color 0.15s ease;
        }
        .upload-zone:hover { border-color: #0d6efd; }
        .image-preview-box {
            max-height: 120px; border-radius: 6px;
            display: none; border: 1px solid #e2e8f0;
            object-fit: cover;
        }

        /* Google SERP Preview */
        .serp-box {
            background: #fff; border: 1px solid #e2e8f0;
            border-radius: 10px; padding: 14px 16px;
        }
        .serp-url { font-size: 12px; color: #202124; }
        .serp-title { font-size: 17px; color: #1a0dab; font-weight: 500; line-height: 1.3; margin: 2px 0; }
        .serp-desc { font-size: 13px; color: #4d5156; line-height: 1.45; }

        /* Sticky Right Sidebar */
        .sidebar-sticky { position: sticky; top: 14px; }
        .api-status-row {
            display: flex; align-items: center; justify-content: space-between;
            gap: 10px; padding: 9px 0;
            border-bottom: 1px dashed #e2e8f0; font-size: 12.5px;
        }
        .api-status-row:last-child { border-bottom: none; padding-bottom: 0; }
        .api-status-row .ep {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11px; color: #475569;
        }
        .json-preview {
            background: #0f172a; color: #e2e8f0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11px; line-height: 1.5;
            padding: 12px; border-radius: 8px;
            max-height: 300px; overflow: auto;
            margin: 0; white-space: pre;
        }
        .mini-tile-preview {
            border-radius: 10px; border: 1px solid #e2e8f0;
            padding: 14px; transition: background-color 0.2s ease;
            min-height: 110px; display: flex; flex-direction: column;
            justify-content: space-between; gap: 8px;
        }
        .mini-tile-img {
            width: 100%; height: 90px; object-fit: cover;
            border-radius: 7px; border: 1px solid rgba(0,0,0,0.08);
            display: none;
        }

        /* Char meter */
        .char-meter { height: 4px; border-radius: 4px; background: #e2e8f0; overflow: hidden; margin-top: 5px; }
        .char-meter > div { height: 100%; width: 0; transition: width 0.15s ease, background-color 0.15s ease; }

        /* Mobile sticky submit bar */
        @media (max-width: 1199.98px) {
            .sidebar-sticky { position: static; }
        }
        .field-num-badge {
            display: inline-flex; align-items: center; justify-content: center;
            background: #e2e8f0; color: #334155;
            font-size: 10.5px; font-weight: 700;
            min-width: 19px; height: 19px; padding: 0 5px;
            border-radius: 5px; margin-right: 6px;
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

                <!-- Module Nav Strip -->
                <div class="module-nav-pills mb-3">
                    <a href="add-main-category.php" class="module-nav-link active"><i class="fas fa-plus-circle"></i> 1. Add Main</a>
                    <a href="view-categories.php?level=1" class="module-nav-link"><i class="fas fa-layer-group"></i> 2. All Main</a>
                    <a href="add-sub-category.php" class="module-nav-link"><i class="fas fa-folder-plus"></i> 3. Add Sub</a>
                    <a href="view-categories.php?level=2" class="module-nav-link"><i class="fas fa-sitemap"></i> 4. All Sub</a>
                    <a href="add-sub-sub-category.php" class="module-nav-link"><i class="fas fa-plus"></i> 5. Add Sub-Sub</a>
                    <a href="view-categories.php?level=3" class="module-nav-link"><i class="fas fa-list-ul"></i> 6. All Sub-Sub</a>
                    <a href="home-page-categories.php" class="module-nav-link"><i class="fas fa-home"></i> 7. Home Categories</a>
                </div>

                <!-- Page Header -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-primary">Level 1 &bull; Main Category</span>
                            <span class="badge bg-light text-dark border">Next Order #<?php echo $nextOrder; ?></span>
                        </div>
                        <h2 class="h3 fw-bold mb-1">Add New Main Category</h2>
                        <p class="text-muted small mb-0">Structured around the storefront APIs &mdash; configure Identity, Desktop, Mobile, and SEO in one flow.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="view-categories.php?level=1" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Back to List
                        </a>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-1"></i><?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="mainCategoryForm">
                    <div class="row g-4">

                        <!-- LEFT: Logical 4-Step Builder Flow -->
                        <div class="col-xl-8">

                            <!-- Quick Jump Stepper -->
                            <div class="step-jump-bar">
                                <div class="step-jump-inner">
                                    <a href="#sec-identity" class="step-pill active" data-step="sec-identity">
                                        <span class="step-dot">1</span> Identity &amp; Scope
                                    </a>
                                    <a href="#sec-desktop" class="step-pill" data-step="sec-desktop">
                                        <span class="step-dot">2</span> Desktop
                                    </a>
                                    <a href="#sec-mobile" class="step-pill" data-step="sec-mobile">
                                        <span class="step-dot">3</span> Mobile
                                    </a>
                                    <a href="#sec-seo" class="step-pill" data-step="sec-seo">
                                        <span class="step-dot">4</span> SEO
                                    </a>
                                </div>
                            </div>

                            <!-- ================================================= -->
                            <!-- STEP 1: IDENTITY & SCOPE                          -->
                            <!-- ================================================= -->
                            <section class="builder-card" id="sec-identity">
                                <div class="builder-card-header">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="step-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-tag"></i></span>
                                        <div>
                                            <h5 class="fw-bold mb-0">1. Identity &amp; Page Scope</h5>
                                            <div class="text-muted small">Core category fields returned by every frontend endpoint.</div>
                                        </div>
                                    </div>
                                    <span class="api-chip">category_api.php</span>
                                </div>
                                <div class="builder-card-body">

                                    <!-- Scope Selection -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold mb-2">Where will this category be used?</label>
                                        <div class="row g-2">
                                            <?php
                                            $scopes = [
                                                'both'        => ['icon' => 'fa-layer-group', 'title' => 'Both Pages', 'desc' => 'Home page & all inner pages'],
                                                'home_page'   => ['icon' => 'fa-home',        'title' => 'Home Pages', 'desc' => 'Homepage showcase sections'],
                                                'other_pages' => ['icon' => 'fa-compass',     'title' => 'Other Pages', 'desc' => 'Header menu & category pages'],
                                            ];
                                            foreach ($scopes as $sVal => $sInfo): ?>
                                                <div class="col-md-4">
                                                    <input type="radio" class="choice-card-input api-watch" name="page_target" id="pt_<?php echo $sVal; ?>" value="<?php echo $sVal; ?>" <?php echo curRadio('page_target', $sVal, 'both'); ?>>
                                                    <label class="choice-card" for="pt_<?php echo $sVal; ?>">
                                                        <div class="d-flex align-items-center gap-2 mb-1">
                                                            <i class="fas <?php echo $sInfo['icon']; ?> text-primary"></i>
                                                            <span class="fw-bold small"><?php echo $sInfo['title']; ?></span>
                                                        </div>
                                                        <div class="text-muted" style="font-size:11.5px;"><?php echo $sInfo['desc']; ?></div>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <!-- Name & Slug -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label required-field fw-bold" for="catName">
                                                <span class="field-num-badge">1</span>Category Name
                                            </label>
                                            <input type="text" class="form-control form-control-lg api-watch" name="name" id="catName" required value="<?php echo curVal('name'); ?>" placeholder="e.g. Corporate Gifts">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label required-field fw-bold d-flex justify-content-between" for="catSlug">
                                                <span><span class="field-num-badge">2</span>URL Slug</span>
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="resetSlugBtn" style="font-size:11.5px;">
                                                    <i class="fas fa-sync-alt me-1"></i>Auto
                                                </button>
                                            </label>
                                            <input type="text" class="form-control form-control-lg api-watch" name="slug" id="catSlug" required value="<?php echo curVal('slug'); ?>" placeholder="corporate-gifts"<?php echo !empty($_POST['slug']) ? ' data-manual="true"' : ''; ?>>
                                            <div class="text-muted mt-1" style="font-size:11.5px;">
                                                <i class="fas fa-link me-1"></i>/category/<span class="fw-semibold text-dark" id="slugPreview"><?php echo curVal('slug', 'your-category-slug'); ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Publish Status & Display Order -->
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold" for="catStatus">API Publish Status</label>
                                            <select name="status" id="catStatus" class="form-select api-watch">
                                                <option value="active" <?php echo curSel('status', 'active', 'active'); ?>>Active &mdash; Live in Frontend APIs</option>
                                                <option value="inactive" <?php echo curSel('status', 'inactive'); ?>>Inactive &mdash; Draft (Hidden from APIs)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold" for="displayOrder">Base Display Order</label>
                                            <input type="number" name="display_order" id="displayOrder" class="form-control api-watch" min="0" value="<?php echo curVal('display_order', $nextOrder); ?>">
                                            <div class="text-muted mt-1" style="font-size:11.5px;">Fallback sort order if menu/home order is 0.</div>
                                        </div>
                                    </div>

                                </div>
                            </section>

                            <!-- ================================================= -->
                            <!-- STEP 2: DESKTOP EXPERIENCE                        -->
                            <!-- ================================================= -->
                            <section class="builder-card" id="sec-desktop">
                                <div class="builder-card-header">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="step-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-desktop"></i></span>
                                        <div>
                                            <h5 class="fw-bold mb-0">2. Desktop Experience</h5>
                                            <div class="text-muted small">Separate controls for the persistent Top Menu and Home Page section.</div>
                                        </div>
                                    </div>
                                    <span class="api-chip">menu_api.php?device=desktop</span>
                                </div>
                                <div class="builder-card-body">

                                    <!-- 2A: Desktop Top Menu -->
                                    <div class="sub-section-box">
                                        <div class="sub-section-title">
                                            <span><i class="fas fa-bars text-primary me-2"></i>Top Navigation Bar</span>
                                            <span class="api-chip">type=inner</span>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">3</span>Top Menu Status
                                                </label>
                                                <select name="desktop_menu_status" id="desktopMenuStatus" class="form-select api-watch">
                                                    <option value="show" <?php echo curSel('desktop_menu_status', 'show', 'show'); ?>>Yes (Show)</option>
                                                    <option value="hide" <?php echo curSel('desktop_menu_status', 'hide'); ?>>No (Hide)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold" for="desktopMenuOrder">
                                                    <span class="field-num-badge">4</span>Top Menu Sort Order
                                                </label>
                                                <input type="number" class="form-control api-watch" name="desktop_menu_order" id="desktopMenuOrder" value="<?php echo curVal('desktop_menu_order', $nextOrder); ?>" min="1" max="<?php echo count($topMenuOrderList) + 1; ?>">
                                                <div class="text-muted mt-1" style="font-size:11px;" id="desktopMenuOrderHint">
                                                    Range 1&ndash;<?php echo count($topMenuOrderList) + 1; ?> (auto-shifts others)
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">5</span>Category View Design
                                                </label>
                                                <select name="desktop_menu_view" id="desktopMenuView" class="form-select api-watch">
                                                    <option value="yes" <?php echo curSel('desktop_menu_view', 'yes'); ?>>Show</option>
                                                    <option value="no"  <?php echo curSel('desktop_menu_view', 'no', 'no'); ?>>Hide</option>
                                                </select>
                                            </div>
                                            <?php if (!empty($topMenuOrderList)): ?>
                                                <div class="col-12">
                                                    <div class="bg-white border rounded px-3 py-2" style="font-size:11.5px;">
                                                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-1">
                                                            <span class="fw-semibold text-dark"><i class="fas fa-sort-numeric-down me-1 text-primary"></i>Current Top Menu Order (<?php echo count($topMenuOrderList); ?> items)</span>
                                                            <span class="badge bg-primary bg-opacity-10 text-primary" id="desktopMenuShiftPreview"></span>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1" id="desktopMenuOrderChips">
                                                            <?php foreach ($topMenuOrderList as $item): ?>
                                                                <span class="badge bg-light text-dark border fw-normal" data-pos="<?php echo (int)$item['position']; ?>" style="font-size:11px;">
                                                                    <strong><?php echo (int)$item['position']; ?>.</strong> <?php echo htmlspecialchars($item['name']); ?>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- 2B: Desktop Home Page Section -->
                                    <div class="sub-section-box">
                                        <div class="sub-section-title">
                                            <span><i class="fas fa-home text-primary me-2"></i>Desktop Home Page Section</span>
                                            <span class="api-chip">type=home&amp;device=desktop</span>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-bold" for="desktopHomeShowSelect">
                                                <span class="field-num-badge">6</span>Show on Home Pages Design
                                            </label>
                                            <select name="desktop_home_show" class="form-select api-watch" id="desktopHomeShowSelect" style="max-width:380px;">
                                                <option value="no"  <?php echo curSel('desktop_home_show', 'no', 'no'); ?>>No &mdash; Hide from Home Page</option>
                                                <option value="yes" <?php echo curSel('desktop_home_show', 'yes'); ?>>Yes &mdash; Display on Home Page</option>
                                            </select>
                                        </div>

                                        <div id="desktopHomeDesignFields" style="<?php echo $curDeskShow === 'yes' ? '' : 'display:none;'; ?>">
                                            <!-- Child items rule notice -->
                                            <div class="alert alert-light border py-2 px-3 mb-3 d-flex align-items-center gap-2" style="font-size:12px;">
                                                <i class="fas fa-sitemap text-primary"></i>
                                                <span><strong>Auto-Content Rule:</strong> Main Category &rarr; shows its <strong>Sub-Categories</strong> inside &bull; Sub-Category &rarr; shows <strong>Sub-Sub Categories</strong> &bull; Sub-Sub Category &rarr; shows <strong>Products</strong>.</span>
                                            </div>

                                            <!-- 3 Confirmed Design Cards -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold mb-2">
                                                    <span class="field-num-badge">7</span>Select Desktop Home Design (3 Types)
                                                </label>
                                                <div class="row g-2" id="desktopDesignCards">
                                                    <?php foreach ($deskDesigns as $dKey => $dInfo): ?>
                                                        <div class="col-md-4">
                                                            <input type="radio" class="choice-card-input api-watch" name="desktop_home_design" id="dhd_<?php echo $dKey; ?>" value="<?php echo $dKey; ?>"
                                                                   data-wf="<?php echo htmlspecialchars($dInfo['wf']); ?>"
                                                                   data-upload-label="<?php echo htmlspecialchars($dInfo['upload_label']); ?>"
                                                                   data-upload-left="<?php echo htmlspecialchars($dInfo['upload_left']); ?>"
                                                                   data-upload-right="<?php echo htmlspecialchars($dInfo['upload_right']); ?>"
                                                                   data-hint="<?php echo htmlspecialchars($dInfo['hint']); ?>"
                                                                   data-formats="<?php echo htmlspecialchars(implode(',', $dInfo['formats'])); ?>"
                                                                   data-default-format="<?php echo htmlspecialchars($dInfo['default_format']); ?>"
                                                                   <?php echo ($curDeskDes === $dKey) ? 'checked' : ''; ?>>
                                                            <label class="design-card" for="dhd_<?php echo $dKey; ?>">
                                                                <i class="fas fa-check-circle design-check"></i>
                                                                <?php echo renderDesignWireframeHtml($dInfo['wf']); ?>
                                                                <div class="fw-bold" style="font-size:12px;line-height:1.25;"><?php echo htmlspecialchars($dInfo['label']); ?></div>
                                                                <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($dInfo['sub']); ?></div>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Format Step: Row Layout (3-Col / 2-Col + Large Image Left or Right) -->
                                            <div class="mb-3" id="desktopHomeFormatBox" style="<?php echo $curDeskDes !== '' ? '' : 'display:none;'; ?>">
                                                <label class="form-label fw-bold mb-2">
                                                    <span class="field-num-badge">7B</span>Select Row Format (Columns &amp; Large Image Position)
                                                </label>
                                                <div class="row g-2" id="desktopFormatCards">
                                                    <?php foreach ($homeFormats as $fKey => $fInfo): ?>
                                                        <div class="col-md-4 fmt-opt" data-fmt="<?php echo $fKey; ?>">
                                                            <input type="radio" class="choice-card-input api-watch" name="desktop_home_format" id="dfmt_<?php echo $fKey; ?>" value="<?php echo $fKey; ?>"
                                                                   data-has-side="<?php echo $fInfo['has_side_image'] ? '1' : '0'; ?>"
                                                                   data-side="<?php echo htmlspecialchars($fInfo['side']); ?>"
                                                                   <?php echo ($curDeskFormat === $fKey) ? 'checked' : ''; ?>>
                                                            <label class="choice-card text-center py-2 px-2" for="dfmt_<?php echo $fKey; ?>">
                                                                <div class="fmt-wf-slot" data-fmt-wf="<?php echo htmlspecialchars($fInfo['wf']); ?>"><?php echo renderFormatWireframeHtml($fInfo['wf'], ($curDeskDes === 'home_design_3' ? 'spotlight' : 'quad-4')); ?></div>
                                                                <div class="fw-bold fmt-title" style="font-size:11.5px;"><?php echo htmlspecialchars($fInfo['short']); ?></div>
                                                                <div class="text-muted fmt-desc" style="font-size:10.5px;line-height:1.25;"><?php echo htmlspecialchars($fInfo['desc']); ?></div>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Conditional Large Side Image Upload (Left / Right) -->
                                            <div class="mb-3 upload-zone" id="desktopHomeImageBox" style="display:none;">
                                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                                    <label class="form-label fw-bold mb-0">
                                                        <span class="field-num-badge">8</span><span id="desktopHomeImageLabel">Large Side Image Upload</span>
                                                    </label>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="btn-group btn-group-sm" role="group" aria-label="Image Side Toggle" id="deskSideToggleGroup">
                                                            <button type="button" class="btn btn-outline-primary" id="btnDeskSideLeft" data-set-side="left"><i class="fas fa-align-left me-1"></i>Left</button>
                                                            <button type="button" class="btn btn-outline-primary" id="btnDeskSideRight" data-set-side="right">Right<i class="fas fa-align-right ms-1"></i></button>
                                                        </div>
                                                        <span class="badge bg-primary bg-opacity-10 text-primary">Max 5 MB</span>
                                                    </div>
                                                </div>
                                                <div class="text-muted small mb-2" id="desktopHomeImageHint">
                                                    Upload the large featured image shown beside your category columns.
                                                </div>
                                                <input type="file" class="form-control" name="desktop_image" id="desktopImageInput" accept="image/*">
                                                <img id="prevDeskHomeImg" class="image-preview-box mt-2" alt="Desktop home preview">
                                            </div>

                                            <div class="alert alert-secondary py-2 px-3 mb-3 small" id="desktopNoSideImgNote" style="display:none;">
                                                <i class="fas fa-columns me-1"></i><strong>3-Column Format selected:</strong> No large side image slot is used &mdash; all 3 columns display category cards side-by-side. Switch to a <em>2 Columns + Image</em> format above to upload a Left or Right large image.
                                            </div>

                                            <!-- 9. Background Colour -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">9</span>Background Colour Design
                                                </label>
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <div class="input-group" style="max-width:240px;">
                                                        <input type="color" class="form-control form-control-color api-watch" id="desktopBgColorPicker" value="<?php echo curVal('desktop_bg_color', '#f8fafc'); ?>">
                                                        <input type="text" class="form-control api-watch" name="desktop_bg_color" id="desktopBgColorText" value="<?php echo curVal('desktop_bg_color'); ?>" placeholder="#f8fafc">
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-1">
                                                        <?php foreach ($swatches as $hex): ?>
                                                            <button type="button" class="swatch-btn" style="background:<?php echo $hex; ?>;" title="<?php echo $hex; ?>" data-target-text="desktopBgColorText" data-target-picker="desktopBgColorPicker" data-color="<?php echo $hex; ?>"></button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- 10. Home Sort Order (home_sections) & 11. Home Category Slogan -->
                                            <div class="row g-3 pt-2 border-top">
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold" for="desktopHomeOrder">
                                                        <span class="field-num-badge">10</span>Home Sort Order <span class="text-muted fw-normal small">(home_sections)</span>
                                                    </label>
                                                    <input type="number" class="form-control api-watch" name="desktop_home_order" id="desktopHomeOrder" value="<?php echo curVal('desktop_home_order', $nextDeskHomeSecOrd); ?>" min="1" max="<?php echo $nextDeskHomeSecOrd; ?>">
                                                    <div class="text-muted mt-1" style="font-size:11px;">Position 1&ndash;<?php echo $nextDeskHomeSecOrd; ?> in Desktop homepage layout</div>
                                                </div>
                                                <div class="col-md-8">
                                                    <label class="form-label fw-bold" for="desktopHomeTag">
                                                        <span class="field-num-badge">11</span>Home Category Slogan
                                                    </label>
                                                    <input type="text" class="form-control api-watch" name="desktop_home_tag" id="desktopHomeTag" value="<?php echo curVal('desktop_home_tag'); ?>" placeholder="e.g. Up to 40% Off | Best Corporate Picks">
                                                </div>
                                                <?php if (!empty($deskHomeSecList)): ?>
                                                    <div class="col-12">
                                                        <div class="bg-white border rounded px-3 py-2" style="font-size:11.5px;">
                                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                                                <span class="fw-semibold text-dark"><i class="fas fa-layer-group me-1 text-primary"></i>Live Desktop <code>home_sections</code> Order (<?php echo count($deskHomeSecList); ?> sections)</span>
                                                                <span class="badge bg-primary bg-opacity-10 text-primary" id="deskHomeSecPreview"></span>
                                                            </div>
                                                            <div class="d-flex flex-wrap gap-1" id="deskHomeSecChips" style="max-height:96px;overflow-y:auto;">
                                                                <?php foreach ($deskHomeSecList as $hs): ?>
                                                                    <span class="badge <?php echo $hs['status'] === 'active' ? 'bg-light text-dark border' : 'bg-secondary bg-opacity-10 text-muted border'; ?> fw-normal" data-pos="<?php echo (int)$hs['position']; ?>" style="font-size:10.5px;">
                                                                        <strong><?php echo (int)$hs['position']; ?>.</strong> <?php echo htmlspecialchars($hs['label']); ?>
                                                                    </span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                    </div>

                                </div>
                            </section>

                            <!-- ================================================= -->
                            <!-- STEP 3: MOBILE EXPERIENCE                         -->
                            <!-- ================================================= -->
                            <section class="builder-card" id="sec-mobile">
                                <div class="builder-card-header">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="step-icon bg-info bg-opacity-10 text-info"><i class="fas fa-mobile-alt"></i></span>
                                        <div>
                                            <h5 class="fw-bold mb-0">3. Mobile Experience</h5>
                                            <div class="text-muted small">Controls for Mobile Top Bar, Sidebar Drawer, and Home Page cards.</div>
                                        </div>
                                    </div>
                                    <span class="api-chip">menu_api.php?device=mobile</span>
                                </div>
                                <div class="builder-card-body">

                                    <!-- 3A: Mobile Navigation -->
                                    <div class="sub-section-box">
                                        <div class="sub-section-title">
                                            <span><i class="fas fa-bars text-info me-2"></i>Top Bar &amp; Sidebar Menu</span>
                                            <span class="api-chip">type=inner</span>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">1</span>Top Bar Status
                                                </label>
                                                <select name="mobile_topbar_status" id="mobileTopbarStatus" class="form-select api-watch">
                                                    <option value="show" <?php echo curSel('mobile_topbar_status', 'show', 'show'); ?>>Show</option>
                                                    <option value="hide" <?php echo curSel('mobile_topbar_status', 'hide'); ?>>Hide</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">2</span>Top Bar Sort Order
                                                </label>
                                                <input type="number" class="form-control api-watch" name="mobile_topbar_order" id="mobileTopbarOrder" value="<?php echo curVal('mobile_topbar_order', $nextOrder); ?>" min="0">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">3</span>Main View Design
                                                </label>
                                                <select name="mobile_menu_view" id="mobileMenuView" class="form-select api-watch">
                                                    <option value="yes" <?php echo curSel('mobile_menu_view', 'yes'); ?>>Show</option>
                                                    <option value="no"  <?php echo curSel('mobile_menu_view', 'no', 'no'); ?>>Hide</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">4</span>Sidebar Category Status
                                                </label>
                                                <select name="mobile_sidebar_status" id="mobileSidebarStatus" class="form-select api-watch">
                                                    <option value="yes" <?php echo curSel('mobile_sidebar_status', 'yes', 'yes'); ?>>Yes (Show)</option>
                                                    <option value="no"  <?php echo curSel('mobile_sidebar_status', 'no'); ?>>No (Hide)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">5</span>Sidebar Sort Order
                                                </label>
                                                <input type="number" class="form-control api-watch" name="mobile_sidebar_order" id="mobileSidebarOrder" value="<?php echo curVal('mobile_sidebar_order', $nextOrder); ?>" min="0">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 3B: Mobile Home Page Section -->
                                    <div class="sub-section-box">
                                        <div class="sub-section-title">
                                            <span><i class="fas fa-th-large text-info me-2"></i>Mobile Home Page Section</span>
                                            <span class="api-chip">type=home&amp;device=mobile</span>
                                        </div>

                                        <!-- Gate: Ask first whether to design Mobile Home View -->
                                        <div class="mb-3 p-3 bg-white border rounded">
                                            <label class="form-label fw-bold mb-1" for="mobileHomeShowSelect">
                                                <span class="field-num-badge">6</span>Kya aap Mobile Home View design karna chahte hain?
                                            </label>
                                            <div class="small text-muted mb-2">Choose <strong>Yes</strong> to open vertical mobile designs, layouts, banner upload &amp; sort order.</div>
                                            <select name="mobile_home_show" class="form-select api-watch" id="mobileHomeShowSelect" style="max-width:380px;">
                                                <option value="no"  <?php echo curSel('mobile_home_show', 'no', 'no'); ?>>No &mdash; Skip Mobile Home View</option>
                                                <option value="yes" <?php echo curSel('mobile_home_show', 'yes'); ?>>Yes &mdash; Design Mobile Home View</option>
                                            </select>
                                        </div>

                                        <div id="mobileHomeDesignFields" style="<?php echo $curMobShow === 'yes' ? '' : 'display:none;'; ?>">
                                            <!-- Vertical Mobile rule notice -->
                                            <div class="alert alert-info py-2 px-3 mb-3 d-flex align-items-center gap-2" style="font-size:12px;">
                                                <i class="fas fa-arrows-alt-v"></i>
                                                <span><strong>Mobile Vertical View:</strong> Cards stack <strong>vertically</strong> (e.g. Design 1: upar 1 badi image + neeche <strong>2-2 cards ke 3 rows = 6 cards</strong>). Inside boxes: <strong>Sub-Categories</strong> (Main) &bull; <strong>Sub-Sub</strong> (Sub) &bull; <strong>Products</strong> (Sub-Sub).</span>
                                            </div>

                                            <!-- 7. Mobile Design Cards (3 Types) -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold mb-2">
                                                    <span class="field-num-badge">7</span>Select Mobile Home Design (3 Types)
                                                </label>
                                                <div class="row g-2" id="mobileDesignCards">
                                                    <?php foreach ($mobDesigns as $dKey => $dInfo): ?>
                                                        <div class="col-md-4">
                                                            <input type="radio" class="choice-card-input api-watch" name="mobile_home_design" id="mhd_<?php echo $dKey; ?>" value="<?php echo $dKey; ?>"
                                                                   data-layouts="<?php echo htmlspecialchars(implode(',', $dInfo['layouts'])); ?>"
                                                                   data-default-layout="<?php echo htmlspecialchars($dInfo['default_layout']); ?>"
                                                                   data-upload-label="<?php echo htmlspecialchars($dInfo['upload_label']); ?>"
                                                                   data-upload-top="<?php echo htmlspecialchars($dInfo['upload_top']); ?>"
                                                                   data-upload-bottom="<?php echo htmlspecialchars($dInfo['upload_bottom']); ?>"
                                                                   data-hint="<?php echo htmlspecialchars($dInfo['hint']); ?>"
                                                                   <?php echo ($curMobDes === $dKey) ? 'checked' : ''; ?>>
                                                            <label class="design-card accent-info" for="mhd_<?php echo $dKey; ?>">
                                                                <i class="fas fa-check-circle design-check"></i>
                                                                <?php echo renderDesignWireframeHtml($dInfo['wf']); ?>
                                                                <div class="fw-bold" style="font-size:12px;line-height:1.25;"><?php echo htmlspecialchars($dInfo['label']); ?></div>
                                                                <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($dInfo['sub']); ?></div>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- 7B. Mobile Vertical Layout (Top/Bottom Big Image + 2×3 Grid / Vertical Stack) -->
                                            <div class="mb-3" id="mobileHomeLayoutBox" style="<?php echo $curMobDes !== '' ? '' : 'display:none;'; ?>">
                                                <label class="form-label fw-bold mb-2">
                                                    <span class="field-num-badge">7B</span>Select Mobile Vertical Layout (Image Position: Top / Bottom)
                                                </label>
                                                <div class="row g-2" id="mobileLayoutCards">
                                                    <?php foreach ($mobileLayouts as $lKey => $lInfo): ?>
                                                        <div class="col-md-4 mlay-opt" data-layout="<?php echo $lKey; ?>">
                                                            <input type="radio" class="choice-card-input api-watch" name="mobile_home_layout" id="mlay_<?php echo $lKey; ?>" value="<?php echo $lKey; ?>"
                                                                   data-has-banner="<?php echo $lInfo['has_banner'] ? '1' : '0'; ?>"
                                                                   data-pos="<?php echo htmlspecialchars($lInfo['pos']); ?>"
                                                                   <?php echo ($curMobLayout === $lKey) ? 'checked' : ''; ?>>
                                                            <label class="choice-card accent-info text-center py-2 px-2" for="mlay_<?php echo $lKey; ?>">
                                                                <div class="mlay-wf-slot" data-mlay-wf="<?php echo htmlspecialchars($lInfo['wf']); ?>"><?php echo renderMobileLayoutWireframeHtml($lInfo['wf'], ($curMobDes === 'home_design_3' ? 'spotlight' : 'quad-4')); ?></div>
                                                                <div class="fw-bold mlay-title" style="font-size:11.5px;"><?php echo htmlspecialchars($lInfo['short']); ?></div>
                                                                <div class="text-muted mlay-desc" style="font-size:10.5px;line-height:1.25;"><?php echo htmlspecialchars($lInfo['desc']); ?></div>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- 8. Product Box Format (4 / 6 / 8) -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold mb-2">
                                                    <span class="field-num-badge">8</span>Product / Item Box Count
                                                </label>
                                                <div class="row g-2">
                                                    <?php foreach (['4' => '4 Image Box', '6' => '6 Image Box', '8' => '8 Image Box'] as $fmt => $fmtLabel): ?>
                                                        <div class="col-4">
                                                            <input type="radio" class="choice-card-input api-watch" name="mobile_home_format" id="mfmt_<?php echo $fmt; ?>" value="<?php echo $fmt; ?>" <?php echo curRadio('mobile_home_format', $fmt, '4'); ?>>
                                                            <label class="choice-card accent-info text-center py-2" for="mfmt_<?php echo $fmt; ?>">
                                                                <div class="format-grid-preview" style="grid-template-columns:repeat(<?php echo (int)$fmt / 2; ?>,1fr);width:<?php echo ((int)$fmt / 2) * 11; ?>px;">
                                                                    <?php for ($i = 0; $i < (int)$fmt; $i++): ?><span></span><?php endfor; ?>
                                                                </div>
                                                                <div class="fw-bold" style="font-size:12px;"><?php echo $fmtLabel; ?></div>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- 9. Background Colour & Image -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">
                                                    <span class="field-num-badge">9</span>Background Colour &amp; Background Image
                                                </label>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                    <div class="input-group" style="max-width:240px;">
                                                        <input type="color" class="form-control form-control-color api-watch" id="mobileBgColorPicker" value="<?php echo curVal('mobile_bg_color', '#f8fafc'); ?>">
                                                        <input type="text" class="form-control api-watch" name="mobile_bg_color" id="mobileBgColorText" value="<?php echo curVal('mobile_bg_color'); ?>" placeholder="#f8fafc">
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-1">
                                                        <?php foreach ($swatches as $hex): ?>
                                                            <button type="button" class="swatch-btn" style="background:<?php echo $hex; ?>;" title="<?php echo $hex; ?>" data-target-text="mobileBgColorText" data-target-picker="mobileBgColorPicker" data-color="<?php echo $hex; ?>"></button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                                <input type="file" class="form-control" name="mobile_bg_image" id="mobileBgImageInput" accept="image/*">
                                                <div class="text-muted mt-1" style="font-size:11.5px;">Optional background image overrides the solid colour.</div>
                                                <img id="prevMobBgImg" class="image-preview-box mt-2" alt="Mobile background preview">
                                            </div>

                                            <!-- 10. Conditional Mobile Banner Image Upload (Top / Bottom) -->
                                            <div class="mb-3 upload-zone" id="mobileHomeImageBox" style="display:none;">
                                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                                    <label class="form-label fw-bold mb-0">
                                                        <span class="field-num-badge">10</span><span id="mobileHomeImageLabel">Mobile Banner Image Upload</span>
                                                    </label>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="btn-group btn-group-sm" role="group" aria-label="Mobile Banner Position">
                                                            <button type="button" class="btn btn-outline-info" id="btnMobPosTop" data-set-mob-pos="top"><i class="fas fa-arrow-up me-1"></i>Top</button>
                                                            <button type="button" class="btn btn-outline-info" id="btnMobPosBottom" data-set-mob-pos="bottom">Bottom<i class="fas fa-arrow-down ms-1"></i></button>
                                                        </div>
                                                        <span class="badge bg-info bg-opacity-10 text-info">Max 5 MB</span>
                                                    </div>
                                                </div>
                                                <div class="text-muted small mb-2" id="mobileHomeImageHint">
                                                    Full-width big image displayed vertically above or below your mobile cards.
                                                </div>
                                                <input type="file" class="form-control" name="mobile_image" id="mobileImageInput" accept="image/*">
                                                <img id="prevMobHomeImg" class="image-preview-box mt-2" alt="Mobile home preview">
                                            </div>

                                            <div class="alert alert-secondary py-2 px-3 mb-3 small" id="mobileNoBannerNote" style="display:none;">
                                                <i class="fas fa-arrows-alt-v me-1"></i><strong>Vertical Stack Only selected:</strong> No banner image slot is used. Choose a <em>Top Banner</em> or <em>Bottom Banner</em> layout above to upload a banner.
                                            </div>

                                            <!-- 11. Mobile Home Sort Order (home_sections, below #10) -->
                                            <div class="pt-2 border-top">
                                                <label class="form-label fw-bold" for="mobileHomeOrder">
                                                    <span class="field-num-badge">11</span>Mobile Home Sort Order <span class="text-muted fw-normal small">(home_sections)</span>
                                                </label>
                                                <input type="number" class="form-control api-watch" name="mobile_home_order" id="mobileHomeOrder" value="<?php echo curVal('mobile_home_order', $nextMobHomeSecOrd); ?>" min="1" max="<?php echo $nextMobHomeSecOrd; ?>" style="max-width:240px;">
                                                <div class="text-muted mt-1 mb-2" style="font-size:11px;">Position 1&ndash;<?php echo $nextMobHomeSecOrd; ?> in Mobile homepage layout</div>
                                                <?php if (!empty($mobHomeSecList)): ?>
                                                    <div class="bg-white border rounded px-3 py-2" style="font-size:11.5px;">
                                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                                            <span class="fw-semibold text-dark"><i class="fas fa-mobile-alt me-1 text-info"></i>Live Mobile <code>home_sections</code> Order (<?php echo count($mobHomeSecList); ?> sections)</span>
                                                            <span class="badge bg-info bg-opacity-10 text-info" id="mobHomeSecPreview"></span>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1" id="mobHomeSecChips" style="max-height:96px;overflow-y:auto;">
                                                            <?php foreach ($mobHomeSecList as $hs): ?>
                                                                <span class="badge <?php echo $hs['status'] === 'active' ? 'bg-light text-dark border' : 'bg-secondary bg-opacity-10 text-muted border'; ?> fw-normal" data-pos="<?php echo (int)$hs['position']; ?>" style="font-size:10.5px;">
                                                                    <strong><?php echo (int)$hs['position']; ?>.</strong> <?php echo htmlspecialchars($hs['label']); ?>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                    </div>

                                </div>
                            </section>

                            <!-- ================================================= -->
                            <!-- STEP 4: SEO & SEARCH PREVIEW                      -->
                            <!-- ================================================= -->
                            <section class="builder-card" id="sec-seo">
                                <div class="builder-card-header">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="step-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-search"></i></span>
                                        <div>
                                            <h5 class="fw-bold mb-0">4. SEO &amp; Search Preview</h5>
                                            <div class="text-muted small">Meta tags returned under the <code>seo</code> object in the category API.</div>
                                        </div>
                                    </div>
                                    <span class="api-chip">category_api.php?slug=...</span>
                                </div>
                                <div class="builder-card-body">

                                    <!-- Live Google SERP Preview -->
                                    <div class="serp-box mb-4">
                                        <div class="small text-muted fw-semibold mb-2"><i class="fab fa-google me-1"></i>Live Search Snippet Preview</div>
                                        <div class="serp-url">printmont.com &rsaquo; category &rsaquo; <span id="serpSlug">your-category-slug</span></div>
                                        <div class="serp-title" id="serpTitle">Category Title | Printmont</div>
                                        <div class="serp-desc" id="serpDesc">Add a compelling meta description (150–160 chars) to improve search click-through rate.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold d-flex justify-content-between align-items-center" for="metaTitleInput">
                                            <span><span class="field-num-badge">12</span>Meta Title Name</span>
                                            <small class="text-muted fw-normal"><span id="metaTitleCount">0</span> / 60 chars</small>
                                        </label>
                                        <input type="text" class="form-control api-watch" name="meta_title" id="metaTitleInput" value="<?php echo curVal('meta_title'); ?>" placeholder="e.g. Custom Corporate Gifts Online | Printmont">
                                        <div class="char-meter"><div id="metaTitleBar"></div></div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold d-flex justify-content-between align-items-center" for="metaDescInput">
                                            <span><span class="field-num-badge">13</span>Meta Description</span>
                                            <small class="text-muted fw-normal"><span id="metaDescCount">0</span> / 160 chars</small>
                                        </label>
                                        <textarea class="form-control api-watch" name="meta_description" id="metaDescInput" rows="3" placeholder="Brief search engine snippet describing products in this category..."><?php echo curVal('meta_description'); ?></textarea>
                                        <div class="char-meter"><div id="metaDescBar"></div></div>
                                    </div>

                                    <div>
                                        <label class="form-label fw-bold" for="metaKeywordsInput">
                                            <span class="field-num-badge">14</span>Meta Keywords
                                        </label>
                                        <input type="text" class="form-control api-watch" name="meta_keywords" id="metaKeywordsInput" value="<?php echo curVal('meta_keywords'); ?>" placeholder="e.g. corporate gifts, custom mugs, engraved pens">
                                        <div class="text-muted mt-1" style="font-size:11.5px;">Comma-separated keywords.</div>
                                    </div>

                                </div>
                            </section>

                        </div>

                        <!-- RIGHT: Sticky Live API Readiness & Payload Panel -->
                        <div class="col-xl-4">
                            <div class="sidebar-sticky">

                                <!-- Action & Publish Card -->
                                <div class="builder-card">
                                    <div class="builder-card-body">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold small text-uppercase text-muted">Publish &amp; Save</span>
                                            <span class="badge bg-light text-dark border" id="readinessBadge">0% Ready</span>
                                        </div>
                                        <div class="progress mb-3" style="height:6px;">
                                            <div class="progress-bar bg-primary" id="readinessBar" style="width:0%;"></div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold text-muted mb-1" for="afterSaveSelect">After creating</label>
                                            <select name="after_save" id="afterSaveSelect" class="form-select form-select-sm">
                                                <option value="edit" <?php echo $curAfter === 'edit' ? 'selected' : ''; ?>>Open Edit Page (verify API fields)</option>
                                                <option value="new"  <?php echo $curAfter === 'new' ? 'selected' : ''; ?>>Add Another Main Category</option>
                                                <option value="list" <?php echo $curAfter === 'list' ? 'selected' : ''; ?>>Go to All Main Categories</option>
                                            </select>
                                        </div>

                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                                                <i class="fas fa-check-circle me-1"></i> Create Main Category
                                            </button>
                                            <a href="view-categories.php?level=1" class="btn btn-outline-secondary btn-sm">
                                                Cancel
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <!-- Live Home Card Mini Preview -->
                                <div class="builder-card">
                                    <div class="builder-card-header py-3">
                                        <h6 class="fw-bold mb-0"><i class="fas fa-eye me-1 text-primary"></i>Live Card Preview</h6>
                                        <span class="badge bg-light text-dark border" id="previewScopeBadge">Both</span>
                                    </div>
                                    <div class="builder-card-body py-3">
                                        <div class="mini-tile-preview" id="miniTileBox" style="background:#f8fafc;">
                                            <div>
                                                <div class="fw-bold text-dark" id="miniTileName">Category Name</div>
                                                <div class="text-muted small" id="miniTileSlogan">Your home slogan appears here</div>
                                            </div>
                                            <img id="miniTileImg" class="mini-tile-img" alt="Category card preview">
                                            <div class="d-flex align-items-center justify-content-between" style="font-size:11px;">
                                                <span class="text-muted" id="miniTileSlug">/category/slug</span>
                                                <span class="badge bg-dark bg-opacity-75" id="miniTileDesign">No design</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Frontend API Visibility Checklist -->
                                <div class="builder-card">
                                    <div class="builder-card-header py-3">
                                        <h6 class="fw-bold mb-0"><i class="fas fa-plug me-1 text-success"></i>Frontend API Visibility</h6>
                                    </div>
                                    <div class="builder-card-body py-3">
                                        <div class="api-status-row">
                                            <div>
                                                <div class="fw-semibold">Categories API</div>
                                                <div class="ep">category_api.php?action=categories</div>
                                            </div>
                                            <span class="badge bg-secondary" id="apiCatBadge">Need Name</span>
                                        </div>
                                        <div class="api-status-row">
                                            <div>
                                                <div class="fw-semibold">Header Top Menu</div>
                                                <div class="ep">menu_api.php?type=inner</div>
                                            </div>
                                            <span class="badge bg-success" id="apiInnerBadge">Visible</span>
                                        </div>
                                        <div class="api-status-row">
                                            <div>
                                                <div class="fw-semibold">Desktop Home</div>
                                                <div class="ep">type=home&amp;device=desktop</div>
                                            </div>
                                            <span class="badge bg-secondary" id="apiDeskHomeBadge">Hidden</span>
                                        </div>
                                        <div class="api-status-row">
                                            <div>
                                                <div class="fw-semibold">Mobile Home</div>
                                                <div class="ep">type=home&amp;device=mobile</div>
                                            </div>
                                            <span class="badge bg-secondary" id="apiMobHomeBadge">Hidden</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Live API JSON Payload Preview -->
                                <div class="builder-card">
                                    <div class="builder-card-header py-3">
                                        <h6 class="fw-bold mb-0"><i class="fas fa-code me-1 text-secondary"></i>API JSON Payload</h6>
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" id="copyJsonBtn" style="font-size:11px;">
                                            <i class="fas fa-copy me-1"></i>Copy
                                        </button>
                                    </div>
                                    <div class="builder-card-body py-3">
                                        <pre class="json-preview" id="jsonPayloadPreview">{}</pre>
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
(function () {
    const $ = id => document.getElementById(id);

    // State & small UI helpers (declared before any event listener calls refreshPreview)
    let hasDeskImgFile = false;
    let hasMobImgFile = false;
    let previewReady = false;

    const setBadge = (id, text, cls) => {
        const el = $(id);
        if (!el) return;
        el.textContent = text;
        el.className = 'badge ' + cls;
    };

    const updateMeter = (len, idealMin, idealMax, countId, barId) => {
        const cnt = $(countId);
        const bar = $(barId);
        if (!cnt || !bar) return;
        cnt.textContent = len;
        const pct = Math.min(100, Math.round((len / idealMax) * 100));
        bar.style.width = pct + '%';
        if (len === 0) bar.style.backgroundColor = '#cbd5e1';
        else if (len >= idealMin && len <= idealMax) bar.style.backgroundColor = '#16a34a';
        else if (len > idealMax) bar.style.backgroundColor = '#dc2626';
        else bar.style.backgroundColor = '#f59e0b';
    };

    // Slug generator
    const catName = $('catName');
    const catSlug = $('catSlug');
    const slugPreview = $('slugPreview');
    const resetSlugBtn = $('resetSlugBtn');
    const toSlug = s => s.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

    catName.addEventListener('input', () => {
        if (!catSlug.dataset.manual) {
            catSlug.value = toSlug(catName.value);
        }
        slugPreview.textContent = catSlug.value || 'your-category-slug';
        refreshPreview();
    });
    catSlug.addEventListener('input', () => {
        catSlug.dataset.manual = catSlug.value.trim() !== '' ? 'true' : '';
        slugPreview.textContent = catSlug.value || 'your-category-slug';
        refreshPreview();
    });
    resetSlugBtn.addEventListener('click', () => {
        catSlug.dataset.manual = '';
        catSlug.value = toSlug(catName.value);
        slugPreview.textContent = catSlug.value || 'your-category-slug';
        refreshPreview();
    });

    // Home section show/hide toggles
    const toggleSection = (selId, boxId) => {
        const sel = $(selId), box = $(boxId);
        if (!sel || !box) return;
        const sync = () => { box.style.display = sel.value === 'yes' ? '' : 'none'; refreshPreview(); };
        sel.addEventListener('change', sync);
        sync();
    };
    toggleSection('desktopHomeShowSelect', 'desktopHomeDesignFields');
    toggleSection('mobileHomeShowSelect', 'mobileHomeDesignFields');

    // Design -> Format (3-col / 2-col + Left/Right Large Image) -> Upload Box syncing
    const syncDesktopUploadUI = (designInput) => {
        const imgBox = $('desktopHomeImageBox');
        const noImgNote = $('desktopNoSideImgNote');
        const lbl = $('desktopHomeImageLabel');
        const hint = $('desktopHomeImageHint');
        const btnL = $('btnDeskSideLeft');
        const btnR = $('btnDeskSideRight');
        if (!imgBox) return;

        const fmtRadio = document.querySelector('input[name="desktop_home_format"]:checked');
        if (!designInput || !fmtRadio) {
            imgBox.style.display = 'none';
            if (noImgNote) noImgNote.style.display = 'none';
            return;
        }
        const hasSide = fmtRadio.dataset.hasSide === '1';
        const side = fmtRadio.dataset.side || 'none';
        if (hasSide) {
            imgBox.style.display = '';
            if (noImgNote) noImgNote.style.display = 'none';
            if (lbl) {
                lbl.textContent = side === 'right'
                    ? (designInput.dataset.uploadRight || 'Right Side Large Image Upload')
                    : (designInput.dataset.uploadLeft || 'Left Side Large Image Upload');
            }
            if (hint && designInput.dataset.hint) hint.textContent = designInput.dataset.hint;
            if (btnL && btnR) {
                btnL.className = side === 'left' ? 'btn btn-primary active' : 'btn btn-outline-primary';
                btnR.className = side === 'right' ? 'btn btn-primary active' : 'btn btn-outline-primary';
            }
        } else {
            imgBox.style.display = 'none';
            if (noImgNote) noImgNote.style.display = '';
        }
    };

    const buildMiniCardHtml = (cardType) => cardType === 'spotlight'
        ? '<div class="dwf-card dwf-spot"><span class="dwf-c-tall"></span><div class="dwf-stack"><span></span><span></span></div></div>'
        : '<div class="dwf-card dwf-quad4"><span></span><span></span><span></span><span></span></div>';

    const syncFormatVisuals = (designKey) => {
        const isSpot = designKey === 'home_design_3';
        const cardType = isSpot ? 'spotlight' : 'quad-4';
        const copyMap = isSpot ? {
            '3_col':              ['3 Columns (3+3+3)',     '3 spotlight cards (1 tall + 2 stacked each)'],
            '2_col_banner_left':  ['Img Left + 2 Col (3+3)', 'Large image Left + 2 spotlight cards Right'],
            '2_col_banner_right': ['2 Col (3+3) + Img Right','2 spotlight cards Left + large image Right'],
        } : designKey === 'home_design_2' ? {
            '3_col':              ['3 Columns (4+4+4)',     '3 quad cards (2×2 = 4 boxes each)'],
            '2_col_banner_left':  ['Img Left + 2 Col (4+4)', 'Large image Left + 2 quad cards Right'],
            '2_col_banner_right': ['2 Col (4+4) + Img Right','2 quad cards Left + large image Right'],
        } : {
            'banner_left':        ['Img Left + Grid Right', 'Large image on Left, 6/8 child boxes on Right'],
            'banner_right':       ['Grid Left + Img Right', '6/8 child boxes on Left, large image on Right'],
        };

        document.querySelectorAll('#desktopFormatCards .fmt-opt').forEach(card => {
            const fmt = card.dataset.fmt;
            const slot = card.querySelector('.fmt-wf-slot');
            if (slot) {
                const wf = slot.dataset.fmtWf;
                if (wf === '3-col') {
                    slot.innerHTML = `<div class="dwf dwf-mini dwf-3col">${buildMiniCardHtml(cardType)}${buildMiniCardHtml(cardType)}${buildMiniCardHtml(cardType)}</div>`;
                } else if (wf === '2col-left') {
                    slot.innerHTML = `<div class="dwf dwf-mini dwf-2col-left"><span class="dwf-tall"></span>${buildMiniCardHtml(cardType)}${buildMiniCardHtml(cardType)}</div>`;
                } else if (wf === '2col-right') {
                    slot.innerHTML = `<div class="dwf dwf-mini dwf-2col-right">${buildMiniCardHtml(cardType)}${buildMiniCardHtml(cardType)}<span class="dwf-tall"></span></div>`;
                }
            }
            if (copyMap[fmt]) {
                const titleEl = card.querySelector('.fmt-title');
                const descEl = card.querySelector('.fmt-desc');
                if (titleEl) titleEl.textContent = copyMap[fmt][0];
                if (descEl) descEl.textContent = copyMap[fmt][1];
            }
        });
    };

    const syncDesktopFormats = (designInput, userChanged) => {
        const box = $('desktopHomeFormatBox');
        const cards = document.querySelectorAll('#desktopFormatCards .fmt-opt');
        if (!box || !cards.length) return;
        if (!designInput) {
            box.style.display = 'none';
            syncDesktopUploadUI(null);
            return;
        }
        box.style.display = '';
        syncFormatVisuals(designInput.value);
        const allowed = designInput.dataset.formats
            ? designInput.dataset.formats.split(',').filter(Boolean)
            : [];
        cards.forEach(card => {
            const visible = allowed.length === 0 || allowed.includes(card.dataset.fmt);
            card.classList.toggle('fmt-pill-hidden', !visible);
        });
        const checkedFmt = document.querySelector('input[name="desktop_home_format"]:checked');
        const curAllowed = checkedFmt && (allowed.length === 0 || allowed.includes(checkedFmt.value));
        if ((userChanged || !curAllowed) && designInput.dataset.defaultFormat) {
            const defRadio = document.getElementById('dfmt_' + designInput.dataset.defaultFormat);
            if (defRadio) defRadio.checked = true;
        }
        syncDesktopUploadUI(designInput);
    };

    document.querySelectorAll('input[name="desktop_home_format"]').forEach(r => {
        r.addEventListener('change', () => {
            const des = document.querySelector('input[name="desktop_home_design"]:checked');
            syncDesktopUploadUI(des);
            refreshPreview();
        });
    });

    // Quick Left / Right side buttons inside the upload box
    document.querySelectorAll('[data-set-side]').forEach(btn => {
        btn.addEventListener('click', () => {
            const des = document.querySelector('input[name="desktop_home_design"]:checked');
            if (!des) return;
            const side = btn.dataset.setSide;
            const targetKey = des.value === 'home_design_1'
                ? (side === 'right' ? 'banner_right' : 'banner_left')
                : (side === 'right' ? '2_col_banner_right' : '2_col_banner_left');
            const targetRadio = document.getElementById('dfmt_' + targetKey);
            if (targetRadio) {
                targetRadio.checked = true;
                syncDesktopUploadUI(des);
                refreshPreview();
            }
        });
    });

    const bindDesignRadios = (name, boxId, labelId, hintId, onSync) => {
        const radios = document.querySelectorAll(`input[name="${name}"]`);
        const box = $(boxId), lbl = $(labelId), hint = $(hintId);
        const sync = (userChanged) => {
            const checked = document.querySelector(`input[name="${name}"]:checked`);
            if (onSync) {
                onSync(checked, userChanged === true);
            } else if (box) {
                if (checked) {
                    box.style.display = '';
                    if (lbl) lbl.textContent = checked.dataset.uploadLabel || 'Home Category Image';
                    if (hint) hint.textContent = checked.dataset.hint || '';
                } else {
                    box.style.display = 'none';
                }
            }
            refreshPreview();
        };
        radios.forEach(r => r.addEventListener('change', () => sync(true)));
        sync(false);
    };
    bindDesignRadios('desktop_home_design', 'desktopHomeImageBox', 'desktopHomeImageLabel', 'desktopHomeImageHint', syncDesktopFormats);

    // Mobile: Design -> Horizontal Layout (Top/Bottom Banner / Swipe Only) -> Conditional Banner Upload
    const syncMobileUploadUI = (designInput) => {
        const imgBox = $('mobileHomeImageBox');
        const noNote = $('mobileNoBannerNote');
        const lbl = $('mobileHomeImageLabel');
        const hint = $('mobileHomeImageHint');
        const btnT = $('btnMobPosTop');
        const btnB = $('btnMobPosBottom');
        if (!imgBox) return;

        const layRadio = document.querySelector('input[name="mobile_home_layout"]:checked');
        if (!designInput || !layRadio) {
            imgBox.style.display = 'none';
            if (noNote) noNote.style.display = 'none';
            return;
        }
        const hasBanner = layRadio.dataset.hasBanner === '1';
        const pos = layRadio.dataset.pos || 'none';
        if (hasBanner) {
            imgBox.style.display = '';
            if (noNote) noNote.style.display = 'none';
            if (lbl) {
                lbl.textContent = pos === 'bottom'
                    ? (designInput.dataset.uploadBottom || 'Bottom Banner Image Upload (Mobile)')
                    : (designInput.dataset.uploadTop || 'Top Banner Image Upload (Mobile)');
            }
            if (hint && designInput.dataset.hint) hint.textContent = designInput.dataset.hint;
            if (btnT && btnB) {
                btnT.className = pos === 'top' ? 'btn btn-info text-white active' : 'btn btn-outline-info';
                btnB.className = pos === 'bottom' ? 'btn btn-info text-white active' : 'btn btn-outline-info';
            }
        } else {
            imgBox.style.display = 'none';
            if (noNote) noNote.style.display = '';
        }
    };

    const syncMobileLayoutVisuals = (designKey) => {
        const isSpot = designKey === 'home_design_3';
        const vCard = isSpot
            ? '<div class="mwf-vcard mwf-spot"><span class="mwf-tall"></span><div class="mwf-stk"><span></span><span></span></div></div>'
            : '<div class="mwf-vcard mwf-quad"><span></span><span></span><span></span><span></span></div>';
        document.querySelectorAll('#mobileLayoutCards .mlay-opt').forEach(card => {
            const slot = card.querySelector('.mlay-wf-slot');
            if (!slot) return;
            const wf = slot.dataset.mlayWf;
            if (wf === 'm-vstack') slot.innerHTML = `<div class="mwf mwf-v mwf-center">${vCard}</div>`;
            else if (wf === 'm-vstack-top') slot.innerHTML = `<div class="mwf mwf-v"><span class="mwf-banner"></span>${vCard}</div>`;
            else if (wf === 'm-vstack-bottom') slot.innerHTML = `<div class="mwf mwf-v">${vCard}<span class="mwf-banner"></span></div>`;
        });
    };

    const syncMobileLayouts = (designInput, userChanged) => {
        const box = $('mobileHomeLayoutBox');
        const cards = document.querySelectorAll('#mobileLayoutCards .mlay-opt');
        if (!box || !cards.length) return;
        if (!designInput) {
            box.style.display = 'none';
            syncMobileUploadUI(null);
            return;
        }
        box.style.display = '';
        syncMobileLayoutVisuals(designInput.value);
        const allowed = designInput.dataset.layouts ? designInput.dataset.layouts.split(',').filter(Boolean) : [];
        cards.forEach(card => {
            const visible = allowed.length === 0 || allowed.includes(card.dataset.layout);
            card.classList.toggle('fmt-pill-hidden', !visible);
        });
        const checkedLay = document.querySelector('input[name="mobile_home_layout"]:checked');
        const curAllowed = checkedLay && (allowed.length === 0 || allowed.includes(checkedLay.value));
        if ((userChanged || !curAllowed) && designInput.dataset.defaultLayout) {
            const defRadio = document.getElementById('mlay_' + designInput.dataset.defaultLayout);
            if (defRadio) defRadio.checked = true;
        }
        syncMobileUploadUI(designInput);
    };

    document.querySelectorAll('input[name="mobile_home_layout"]').forEach(r => {
        r.addEventListener('change', () => {
            syncMobileUploadUI(document.querySelector('input[name="mobile_home_design"]:checked'));
            refreshPreview();
        });
    });
    document.querySelectorAll('[data-set-mob-pos]').forEach(btn => {
        btn.addEventListener('click', () => {
            const des = document.querySelector('input[name="mobile_home_design"]:checked');
            if (!des) return;
            const pos = btn.dataset.setMobPos;
            const targetKey = des.value === 'home_design_1'
                ? (pos === 'bottom' ? 'banner_bottom' : 'banner_top')
                : (pos === 'bottom' ? 'vertical_banner_bottom' : 'vertical_banner_top');
            const targetRadio = document.getElementById('mlay_' + targetKey);
            if (targetRadio) {
                targetRadio.checked = true;
                syncMobileUploadUI(des);
                refreshPreview();
            }
        });
    });

    bindDesignRadios('mobile_home_design', 'mobileHomeImageBox', 'mobileHomeImageLabel', 'mobileHomeImageHint', syncMobileLayouts);

    // Color picker + hex + preset swatches sync
    const syncColorPair = (pickerId, textId) => {
        const picker = $(pickerId), txt = $(textId);
        picker.addEventListener('input', () => { txt.value = picker.value; refreshPreview(); });
        txt.addEventListener('input', () => {
            if (/^#[0-9a-fA-F]{6}$/.test(txt.value.trim())) picker.value = txt.value.trim();
            refreshPreview();
        });
    };
    syncColorPair('desktopBgColorPicker', 'desktopBgColorText');
    syncColorPair('mobileBgColorPicker', 'mobileBgColorText');

    document.querySelectorAll('.swatch-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const txt = $(btn.dataset.targetText);
            const pick = $(btn.dataset.targetPicker);
            txt.value = btn.dataset.color;
            pick.value = btn.dataset.color;
            refreshPreview();
        });
    });

    // Image previews (also updates mini card preview for desktop image)
    const bindFilePreview = (inputId, imgId, cb) => {
        const inp = $(inputId), img = $(imgId);
        inp.addEventListener('change', () => {
            if (inp.files && inp.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    img.src = e.target.result;
                    img.style.display = 'block';
                    if (cb) cb(e.target.result);
                };
                reader.readAsDataURL(inp.files[0]);
            } else {
                img.src = '';
                img.style.display = 'none';
                if (cb) cb('');
            }
        });
    };
    bindFilePreview('desktopImageInput', 'prevDeskHomeImg', src => {
        hasDeskImgFile = !!src;
        const mini = $('miniTileImg');
        mini.src = src;
        mini.style.display = src ? 'block' : 'none';
        refreshPreview();
    });
    bindFilePreview('mobileBgImageInput', 'prevMobBgImg');
    bindFilePreview('mobileImageInput', 'prevMobHomeImg', src => {
        hasMobImgFile = !!src;
        refreshPreview();
    });

    // Refresh Live Preview, API Readiness & JSON Payload
    function refreshPreview() {
        if (!previewReady) return;
        const name = catName.value.trim();
        const slug = catSlug.value.trim();
        const scope = document.querySelector('input[name="page_target"]:checked')?.value || 'both';
        const status = $('catStatus').value;
        const displayOrder = parseInt($('displayOrder').value || '0', 10);

        const deskMenuStatus = $('desktopMenuStatus').value;
        const deskMenuOrder = parseInt($('desktopMenuOrder').value || '0', 10);
        const deskMenuView = $('desktopMenuView').value === 'yes';

        const deskHomeShow = $('desktopHomeShowSelect').value === 'yes';
        const deskHomeOrder = parseInt($('desktopHomeOrder').value || '0', 10);
        const deskHomeTag = $('desktopHomeTag').value.trim();
        const deskHomeDesign = document.querySelector('input[name="desktop_home_design"]:checked')?.value || '';
        const deskFmtRadio = document.querySelector('input[name="desktop_home_format"]:checked');
        const deskHomeFormat = deskFmtRadio?.value || '3_col';
        const deskImgPos = deskFmtRadio?.dataset.hasSide === '1' ? (deskFmtRadio.dataset.side || null) : null;
        const deskBgColor = $('desktopBgColorText').value.trim();

        const mobTopStatus = $('mobileTopbarStatus').value;
        const mobTopOrder = parseInt($('mobileTopbarOrder').value || '0', 10);
        const mobMenuView = $('mobileMenuView').value === 'yes';
        const mobSideStatus = $('mobileSidebarStatus').value;
        const mobSideOrder = parseInt($('mobileSidebarOrder').value || '0', 10);

        const mobHomeShow = $('mobileHomeShowSelect').value === 'yes';
        const mobHomeOrder = parseInt($('mobileHomeOrder').value || '0', 10);
        const mobHomeDesign = document.querySelector('input[name="mobile_home_design"]:checked')?.value || '';
        const mobHomeFormat = document.querySelector('input[name="mobile_home_format"]:checked')?.value || '4';
        const mobHomeLayout = document.querySelector('input[name="mobile_home_layout"]:checked')?.value || 'vertical_stack';
        const mobBgColor = $('mobileBgColorText').value.trim();

        const metaTitle = $('metaTitleInput').value.trim();
        const metaDesc = $('metaDescInput').value.trim();
        const metaKeywords = $('metaKeywordsInput').value.trim();

        // Update SERP snippet + char meters
        $('serpSlug').textContent = slug || 'your-category-slug';
        $('serpTitle').textContent = metaTitle || (name ? name + ' | Printmont' : 'Category Title | Printmont');
        $('serpDesc').textContent = metaDesc || 'Add a compelling meta description (150–160 chars) to improve search click-through rate.';
        updateMeter(metaTitle.length, 45, 60, 'metaTitleCount', 'metaTitleBar');
        updateMeter(metaDesc.length, 120, 160, 'metaDescCount', 'metaDescBar');

        // Update Mini Card
        const scopeMap = { both: 'Both', home_page: 'Home Only', other_pages: 'Other Pages' };
        $('previewScopeBadge').textContent = scopeMap[scope] || 'Both';
        $('miniTileName').textContent = name || 'Category Name';
        $('miniTileSlogan').textContent = deskHomeTag || 'Your home slogan appears here';
        $('miniTileSlug').textContent = '/category/' + (slug || 'slug');
        const fmtShortMap = { banner_left: 'Img-L', banner_right: 'Img-R', '3_col': '3-Col', '2_col_banner_left': '2C+Img-L', '2_col_banner_right': '2C+Img-R' };
        const deskFmtShort = fmtShortMap[deskHomeFormat] || deskHomeFormat;
        $('miniTileDesign').textContent = deskHomeDesign
            ? deskHomeDesign.replace('home_design_', 'D') + ' • ' + deskFmtShort
            : 'No design';
        $('miniTileBox').style.backgroundColor = /^#[0-9a-fA-F]{3,6}$/.test(deskBgColor) ? deskBgColor : '#f8fafc';

        // API Visibility Indicators (matches ApiCategoryController & ApiMenuController rules)
        const isActive = status === 'active';
        if (!name || !slug) setBadge('apiCatBadge', 'Need Name/Slug', 'bg-danger');
        else if (!isActive) setBadge('apiCatBadge', 'Draft (Hidden)', 'bg-warning text-dark');
        else setBadge('apiCatBadge', 'Live', 'bg-success');

        const innerVisible = isActive && !(deskMenuStatus === 'hide' && mobTopStatus === 'hide');
        if (!isActive) setBadge('apiInnerBadge', 'Draft (Hidden)', 'bg-warning text-dark');
        else if (innerVisible) setBadge('apiInnerBadge', 'Visible', 'bg-success');
        else setBadge('apiInnerBadge', 'Hidden', 'bg-secondary');

        if (!isActive || !deskHomeShow) setBadge('apiDeskHomeBadge', 'Hidden', 'bg-secondary');
        else if (!deskHomeDesign) setBadge('apiDeskHomeBadge', 'Pick Design', 'bg-warning text-dark');
        else setBadge('apiDeskHomeBadge', 'Live • D' + deskHomeDesign.replace('home_design_', '') + '/' + deskFmtShort, 'bg-success');

        if (!isActive || !mobHomeShow) setBadge('apiMobHomeBadge', 'Hidden', 'bg-secondary');
        else if (!mobHomeDesign) setBadge('apiMobHomeBadge', 'Pick Design', 'bg-warning text-dark');
        else setBadge('apiMobHomeBadge', 'Live • D' + mobHomeDesign.replace('home_design_', '') + '/' + mobHomeFormat + 'x', 'bg-success');

        // Readiness Score
        let score = 0;
        if (name) score += 25;
        if (slug) score += 15;
        if (isActive) score += 10;
        if (!deskHomeShow || (deskHomeDesign && hasDeskImgFile)) score += 15;
        else if (deskHomeDesign) score += 8;
        if (!mobHomeShow || (mobHomeDesign && hasMobImgFile)) score += 15;
        else if (mobHomeDesign) score += 8;
        if (metaTitle) score += 10;
        if (metaDesc) score += 10;
        $('readinessBadge').textContent = score + '% Ready';
        $('readinessBar').style.width = score + '%';
        $('readinessBar').className = 'progress-bar ' + (score >= 80 ? 'bg-success' : (score >= 45 ? 'bg-primary' : 'bg-warning'));

        // Live JSON Payload (mirrors ApiCategoryController::formatCategory)
        const payload = {
            name: name || null,
            slug: slug || null,
            level: 1,
            parent_id: 0,
            inner_content_type: 'subcategories',
            page_target: scope,
            status,
            display_order: displayOrder,
            desktop_menu: {
                status: deskMenuStatus,
                order: deskMenuOrder,
                view_design_enabled: deskMenuView,
                home_show: deskHomeShow,
                home_design: deskHomeDesign,
                home_format: deskHomeFormat,
                home_image_position: deskImgPos,
                home_order: deskHomeOrder,
                home_tag: deskHomeTag,
                bg_color: deskBgColor,
                home_image: hasDeskImgFile ? '(file selected)' : null
            },
            mobile_menu: {
                topbar_status: mobTopStatus,
                topbar_order: mobTopOrder,
                view_design_enabled: mobMenuView,
                sidebar_status: mobSideStatus,
                sidebar_order: mobSideOrder,
                home_show: mobHomeShow,
                home_design: mobHomeDesign,
                home_format: mobHomeFormat,
                home_layout: mobHomeLayout,
                home_order: mobHomeOrder,
                bg_color: mobBgColor,
                home_image: hasMobImgFile ? '(file selected)' : null
            },
            seo: {
                meta_title: metaTitle,
                meta_description: metaDesc,
                meta_keywords: metaKeywords
            }
        };
        $('jsonPayloadPreview').textContent = JSON.stringify(payload, null, 2);
    }

    document.querySelectorAll('.api-watch').forEach(el => {
        el.addEventListener('input', refreshPreview);
        el.addEventListener('change', refreshPreview);
    });
    previewReady = true;
    refreshPreview();

    // Live Top Menu Sort Order shift preview
    const topMenuSiblings = <?php echo json_encode($topMenuOrderList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const updateOrderShiftPreview = () => {
        const inp = $('desktopMenuOrder');
        const msg = $('desktopMenuShiftPreview');
        if (!inp || !msg) return;
        const total = topMenuSiblings.length + 1;
        let raw = parseInt(inp.value || '0', 10);
        if (isNaN(raw) || raw <= 0 || raw > total) raw = total;
        if (raw >= total) {
            const last = topMenuSiblings[topMenuSiblings.length - 1];
            msg.textContent = last ? `Appends at #${total} (after "${last.name}")` : `First item (#1)`;
        } else {
            const displaced = topMenuSiblings[raw - 1];
            const shiftCount = topMenuSiblings.length - (raw - 1);
            msg.textContent = `Inserts at #${raw} — "${displaced.name}" → #${raw + 1} (${shiftCount} shifted)`;
        }
        document.querySelectorAll('#desktopMenuOrderChips [data-pos]').forEach(chip => {
            const p = parseInt(chip.dataset.pos, 10);
            chip.className = p >= raw
                ? 'badge bg-warning bg-opacity-25 text-dark border border-warning fw-normal'
                : 'badge bg-light text-dark border fw-normal';
        });
    };
    if ($('desktopMenuOrder')) {
        $('desktopMenuOrder').addEventListener('input', updateOrderShiftPreview);
        $('desktopMenuOrder').addEventListener('change', updateOrderShiftPreview);
        updateOrderShiftPreview();
    }

    // Live home_sections shift previews (Desktop & Mobile)
    const bindHomeSecPreview = (inputId, previewId, chipsId, list) => {
        const inp = $(inputId), msg = $(previewId);
        if (!inp || !msg || !Array.isArray(list)) return;
        const update = () => {
            const total = list.length + 1;
            let raw = parseInt(inp.value || '0', 10);
            if (isNaN(raw) || raw <= 0 || raw > total) raw = total;
            if (raw >= total) {
                const last = list[list.length - 1];
                msg.textContent = last ? `Appends at #${total} (after "${last.label}")` : 'First section (#1)';
            } else {
                const displaced = list[raw - 1];
                const shifted = list.length - (raw - 1);
                msg.textContent = `Inserts at #${raw} — "${displaced.label}" → #${raw + 1} (${shifted} shifted)`;
            }
            document.querySelectorAll(`#${chipsId} [data-pos]`).forEach(chip => {
                const p = parseInt(chip.dataset.pos, 10);
                chip.className = p >= raw
                    ? 'badge bg-warning bg-opacity-25 text-dark border border-warning fw-normal'
                    : 'badge bg-light text-dark border fw-normal';
            });
        };
        inp.addEventListener('input', update);
        inp.addEventListener('change', update);
        update();
    };
    bindHomeSecPreview('desktopHomeOrder', 'deskHomeSecPreview', 'deskHomeSecChips', <?php echo json_encode($deskHomeSecList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
    bindHomeSecPreview('mobileHomeOrder', 'mobHomeSecPreview', 'mobHomeSecChips', <?php echo json_encode($mobHomeSecList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);

    // Copy JSON button
    $('copyJsonBtn').addEventListener('click', () => {
        const text = $('jsonPayloadPreview').textContent;
        navigator.clipboard?.writeText(text).then(() => {
            const btn = $('copyJsonBtn');
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check me-1"></i>Copied';
            setTimeout(() => { btn.innerHTML = orig; }, 1400);
        });
    });

    // Smooth step highlight on scroll
    const pills = document.querySelectorAll('.step-pill');
    const sections = Array.from(document.querySelectorAll('section.builder-card[id]'));
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(entries => {
            const visible = entries.filter(e => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
            if (visible.length) {
                const id = visible[0].target.id;
                pills.forEach(p => p.classList.toggle('active', p.dataset.step === id));
            }
        }, { rootMargin: '-20% 0px -65% 0px' });
        sections.forEach(s => io.observe(s));
    }
    pills.forEach(p => {
        p.addEventListener('click', () => {
            pills.forEach(x => x.classList.remove('active'));
            p.classList.add('active');
        });
    });
})();
</script>
</body>
</html>
