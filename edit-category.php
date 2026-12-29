<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/constants.php';
require_once 'controllers/CategoryController.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "Invalid category ID!";
    header("Location: view-categories.php");
    exit();
}

$categoryId = (int)$_GET['id'];
$categoryController = new CategoryController();
$category = $categoryController->getCategoryById($categoryId);

if (!$category) {
    $_SESSION['error_message'] = "Category not found!";
    header("Location: view-categories.php");
    exit();
}

require_once 'includes/category-edit-helpers.php';

$error       = '';
$allowedTabs = ['basic', 'desktop', 'mobile', 'seo'];
$reqTab      = $_GET['tab'] ?? 'basic';
$activeTab   = in_array($reqTab, $allowedTabs, true) ? $reqTab : 'basic';
$formMode    = 'edit';

// Dispatch to the save routine for whichever tab's form was submitted.
// Each save-*.php file updates only its own tab's DB columns.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $section = $_POST['save_section'] ?? '';
    switch ($section) {
        case 'basic':
            $activeTab = 'basic';
            require 'includes/category-save-basic.php';
            break;
        case 'desktop':
            $activeTab = 'desktop';
            require 'includes/category-save-desktop.php';
            break;
        case 'mobile':
            $activeTab = 'mobile';
            require 'includes/category-save-mobile.php';
            break;
        case 'seo':
            $activeTab = 'seo';
            require 'includes/category-save-seo.php';
            break;
        default:
            $error = 'Unknown form section submitted.';
    }
    $category = $categoryController->getCategoryById($categoryId);
}

$level = (int)($category['level'] ?? 1);
$levelLabel = $level === 1 ? 'Main Category' : ($level === 2 ? 'Sub Category' : 'Sub-Sub Category');
$levelBadgeClass = $level === 1 ? 'bg-primary' : ($level === 2 ? 'bg-success' : 'bg-warning text-dark');
$orderParentScope = ($level === 1) ? 0 : (int)($category['parent_id'] ?? 0);
$topMenuOrderList = $categoryController->getOrderList('desktop_menu_order', $level, $orderParentScope, $categoryId);
$deskHomeSecList  = $categoryController->getHomeSectionsOrderList('desktop', $categoryId);
$mobHomeSecList   = $categoryController->getHomeSectionsOrderList('mobile', $categoryId);
$curDeskHomeSecOrd = $categoryController->getCategoryHomeSectionOrder($categoryId, 'desktop') ?? (count($deskHomeSecList) + 1);
$curMobHomeSecOrd  = $categoryController->getCategoryHomeSectionOrder($categoryId, 'mobile') ?? (count($mobHomeSecList) + 1);

// Load parent category options for Level 2 / Level 3 editing
$mainCategories = [];
$subCategories  = [];
if ($level >= 2) {
    $mainCategories = $categoryController->getMainCategories();
}
if ($level === 3) {
    $mainMap = [];
    foreach ($mainCategories as $mc) {
        $mainMap[(int)$mc['id']] = $mc['name'];
    }
    $rawSubs = $categoryController->getSubCategories();
    foreach ($rawSubs as $sc) {
        $sc['parent_name'] = $mainMap[(int)($sc['parent_id'] ?? 0)] ?? '';
        $subCategories[] = $sc;
    }
}

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

// Summary sidebar metadata
$heroThumb = !empty($category['desktop_menu_image'])
    ? $category['desktop_menu_image']
    : (!empty($category['image'])
        ? $category['image']
        : (!empty($category['desktop_image'])
            ? $category['desktop_image']
            : (!empty($category['mobile_image']) ? $category['mobile_image'] : '')));
$deskDesignsMap = getCategoryHomeDesigns('desktop');
$deskFormatsMap = getCategoryHomeFormats();
$mobLayoutsMap  = getMobileHomeLayouts();

$deskShowVal   = $category['desktop_home_show'] ?? 'no';
$deskDesKey    = $category['desktop_home_design'] ?? '';
$deskFmtKey    = $category['desktop_home_format'] ?? '';
$deskDesLabel  = $deskDesignsMap[$deskDesKey]['label'] ?? 'Not selected';
$deskFmtLabel  = $deskFormatsMap[$deskFmtKey]['label'] ?? ($deskFmtKey ?: 'Default');
$deskBgColor   = trim($category['desktop_bg_color'] ?? '');

$mobShowVal    = $category['mobile_home_show'] ?? 'no';
$mobDesKey     = $category['mobile_home_design'] ?? '';
$mobLayKey     = $category['mobile_home_layout'] ?? '';
$mobDesLabel   = $deskDesignsMap[$mobDesKey]['label'] ?? 'Not selected';
$mobLayLabel   = $mobLayoutsMap[$mobLayKey]['short'] ?? ($mobLayKey ?: 'Vertical Stack');
$mobBgColor    = trim($category['mobile_bg_color'] ?? '');

$hasMetaTitle = trim($category['meta_title'] ?? '') !== '';
$hasMetaDesc  = trim($category['meta_description'] ?? '') !== '';
$hasMetaKey   = trim($category['meta_keywords'] ?? '') !== '';
$seoScore     = (int)$hasMetaTitle + (int)$hasMetaDesc + (int)$hasMetaKey;

$frontendBase = defined('FRONTEND_URL') ? rtrim(FRONTEND_URL, '/') : 'http://localhost:5173';
$liveCatUrl   = $frontendBase . '/category/' . urlencode($category['slug'] ?? '');
$liveHomeUrl  = $frontendBase . '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Edit <?php echo $levelLabel; ?>: <?php echo htmlspecialchars($category['name']); ?> | Manage Categories</title>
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
        .required-field::after { content: " *"; color: #dc3545; }

        /* Module Navigation Strip (matches add-main-category.php, scrollable on mobile) */
        .module-nav-pills {
            display: flex;
            gap: 6px;
            flex-wrap: nowrap;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            background: #fff;
            padding: 6px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            scrollbar-width: none;
        }
        .module-nav-pills::-webkit-scrollbar { display: none; }
        .module-nav-link {
            padding: 7px 13px;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            flex-shrink: 0;
            transition: all 0.15s ease;
        }
        .module-nav-link:hover { color: #0d6efd; background: #eff6ff; }
        .module-nav-link.active { color: #fff; background: #0d6efd; }

        /* Hero Header Card */
        .edit-hero-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 22px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .edit-hero-thumb {
            width: 58px;
            height: 58px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            flex-shrink: 0;
        }
        .edit-hero-thumb-placeholder {
            width: 58px;
            height: 58px;
            border-radius: 10px;
            background: #eff6ff;
            color: #0d6efd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            border: 1px solid #dbeafe;
            flex-shrink: 0;
        }

        /* Responsive Pill Tab Bar (matches add-main-category.php step bar) */
        .step-tab-bar {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 6px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            margin-bottom: 16px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .step-tab-bar::-webkit-scrollbar { display: none; }
        .step-tab-bar .nav-tabs {
            border-bottom: none;
            display: flex;
            flex-wrap: nowrap;
            gap: 6px;
            margin: 0;
        }
        .step-tab-bar .nav-item {
            flex: 1 1 auto;
            min-width: max-content;
        }
        .step-tab-bar .nav-link {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 14px;
            border-radius: 7px;
            border: 1px solid transparent;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            background: transparent;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .step-tab-bar .nav-link:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .step-tab-bar .nav-link.active {
            background: #0d6efd !important;
            color: #fff !important;
            border-color: #0d6efd !important;
            box-shadow: 0 2px 8px rgba(13, 110, 253, 0.22);
        }
        .step-tab-bar .nav-link.active i { color: #fff !important; }
        .step-tab-bar .step-dot {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            background: #e2e8f0;
            color: #334155;
            flex-shrink: 0;
        }
        .step-tab-bar .nav-link.active .step-dot {
            background: rgba(255, 255, 255, 0.24);
            color: #fff;
        }

        /* Builder Card wrapping existing tab panes */
        .builder-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        #editCategoryCard .tab-content {
            background: #fff;
            border: none;
            border-radius: 0;
            padding: 24px;
            box-shadow: none;
        }
        #editCategoryCard .tab-pane .form-label {
            font-size: 13px;
            color: #0f172a;
            margin-bottom: 6px;
        }
        #editCategoryCard .tab-pane .form-control,
        #editCategoryCard .tab-pane .form-select {
            border-color: #cbd5e1;
            border-radius: 8px;
            font-size: 13.5px;
        }
        #editCategoryCard .tab-pane .form-control:focus,
        #editCategoryCard .tab-pane .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
        }
        #editCategoryCard .tab-pane .bg-light.border.rounded,
        #editCategoryCard .tab-pane .p-3.border.rounded.bg-light {
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
            border-radius: 10px !important;
        }
        #editCategoryCard .tab-pane button[type="submit"] {
            margin-top: 8px;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(13, 110, 253, 0.18);
        }

        .field-num-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #334155;
            font-size: 10.5px;
            font-weight: 700;
            min-width: 20px;
            height: 20px;
            padding: 0 5px;
            border-radius: 5px;
            margin-right: 6px;
        }
        .image-preview-box {
            max-height: 130px;
            max-width: 100%;
            border-radius: 8px;
            margin-top: 8px;
            display: none;
            border: 1px solid #e2e8f0;
            object-fit: cover;
        }

        /* Sticky Right Sidebar */
        .sidebar-sticky { position: sticky; top: 16px; }
        .summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 12.5px;
        }
        .summary-row:last-child { border-bottom: none; padding-bottom: 0; }
        .color-dot {
            display: inline-block;
            width: 14px;
            height: 14px;
            border-radius: 4px;
            border: 1px solid rgba(15, 23, 42, 0.18);
            vertical-align: middle;
        }
        .preview-mini-img {
            width: 100%;
            height: 110px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        /* Responsive Tuning */
        @media (max-width: 1199.98px) {
            .sidebar-sticky { position: static; }
        }
        @media (max-width: 767.98px) {
            .edit-hero-card { padding: 14px; }
            .edit-hero-thumb,
            .edit-hero-thumb-placeholder { width: 46px; height: 46px; font-size: 18px; }
            .edit-hero-actions { width: 100%; }
            .edit-hero-actions .btn { flex: 1 1 auto; font-size: 12.5px; padding: 7px 10px; }
            #editCategoryCard .tab-content { padding: 16px; }
            #editCategoryCard .tab-pane button[type="submit"] { width: 100%; }
            #editCategoryCard .tab-pane input[type="number"] { max-width: 100% !important; }
            #editCategoryCard .tab-pane select.form-select { max-width: 100% !important; }
            .step-tab-bar .nav-link { padding: 8px 12px; font-size: 12.5px; }
        }

        /* Save-result banner: more breathing room + solid tint so it stands out */
        #editCategoryResultAlert {
            padding: 16px 20px;
        }
        #editCategoryResultAlert.alert-success {
            background-color: #d1e7dd;
            border-color: #a3cfbb;
            color: #0f5132;
        }
        #editCategoryResultAlert.alert-danger {
            background-color: #f8d7da;
            border-color: #f1aeb5;
            color: #842029;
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
                    <a href="add-main-category.php" class="module-nav-link"><i class="fas fa-plus-circle"></i> 1. Add Main</a>
                    <a href="view-categories.php?level=1" class="module-nav-link <?php echo $level === 1 ? 'active' : ''; ?>"><i class="fas fa-layer-group"></i> 2. All Main</a>
                    <a href="add-sub-category.php" class="module-nav-link"><i class="fas fa-folder-plus"></i> 3. Add Sub</a>
                    <a href="view-categories.php?level=2" class="module-nav-link <?php echo $level === 2 ? 'active' : ''; ?>"><i class="fas fa-sitemap"></i> 4. All Sub</a>
                    <a href="add-sub-sub-category.php" class="module-nav-link"><i class="fas fa-plus"></i> 5. Add Sub-Sub</a>
                    <a href="view-categories.php?level=3" class="module-nav-link <?php echo $level === 3 ? 'active' : ''; ?>"><i class="fas fa-list-ul"></i> 6. All Sub-Sub</a>
                    <a href="home-page-categories.php" class="module-nav-link"><i class="fas fa-home"></i> 7. Home Categories</a>
                </div>

                <!-- Hero Header Card -->
                <div class="edit-hero-card mb-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <?php if ($heroThumb): ?>
                                <img src="<?php echo htmlspecialchars($heroThumb); ?>" class="edit-hero-thumb" alt="<?php echo htmlspecialchars($category['name']); ?>" onerror="this.src='img/icons/icon-48x48.png';">
                            <?php else: ?>
                                <div class="edit-hero-thumb-placeholder"><i class="fas fa-folder-open"></i></div>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                                    <span class="badge <?php echo $levelBadgeClass; ?>">Level <?php echo $level; ?> &bull; <?php echo $levelLabel; ?></span>
                                    <span class="badge bg-light text-dark border">ID #<?php echo $categoryId; ?></span>
                                    <?php if (($category['status'] ?? 'active') === 'active'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">Inactive</span>
                                    <?php endif; ?>
                                </div>
                                <h2 class="h4 fw-bold mb-0 text-truncate"><?php echo htmlspecialchars($category['name']); ?></h2>
                                <div class="small text-muted mt-1 text-truncate">
                                    <code class="bg-light px-1 rounded text-primary">/category/<?php echo htmlspecialchars($category['slug'] ?? ''); ?></code>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 edit-hero-actions">
                            <a href="<?php echo htmlspecialchars($liveHomeUrl); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-external-link-alt me-1"></i> Live Home
                            </a>
                            <a href="view-categories.php?level=<?php echo $level; ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Back to List
                            </a>
                            <?php if ($level === 1): ?>
                                <a href="add-main-category.php" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus me-1"></i> Add Main
                                </a>
                            <?php elseif ($level === 2): ?>
                                <a href="add-sub-category.php" class="btn btn-sm btn-success">
                                    <i class="fas fa-plus me-1"></i> Add Sub
                                </a>
                            <?php else: ?>
                                <a href="add-sub-sub-category.php" class="btn btn-sm btn-warning text-dark">
                                    <i class="fas fa-plus me-1"></i> Add Sub-Sub
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div id="editCategoryResultAlert" class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm">
                        <i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div id="editCategoryResultAlert" class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm">
                        <i class="fas fa-check-circle me-1"></i><?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4 align-items-start">
                    <!-- Main Edit Builder Column -->
                    <div class="col-12 col-xl-8">

                        <!-- Responsive Pill Tab Bar -->
                        <div class="step-tab-bar">
                            <ul class="nav nav-tabs" id="categoryTabs" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link <?php echo $activeTab === 'basic' ? 'active' : ''; ?>" data-tab-target="tab-basic" data-tab-key="basic" type="button" role="tab">
                                        <span class="step-dot">1</span>
                                        <i class="fas fa-folder text-primary"></i>
                                        <span>Category &amp; Menu</span>
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link <?php echo $activeTab === 'desktop' ? 'active' : ''; ?>" data-tab-target="tab-desktop" data-tab-key="desktop" type="button" role="tab">
                                        <span class="step-dot">2</span>
                                        <i class="fas fa-desktop text-primary"></i>
                                        <span>Desktop Home</span>
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link <?php echo $activeTab === 'mobile' ? 'active' : ''; ?>" data-tab-target="tab-mobile" data-tab-key="mobile" type="button" role="tab">
                                        <span class="step-dot">3</span>
                                        <i class="fas fa-mobile-alt text-info"></i>
                                        <span>Mobile View</span>
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link <?php echo $activeTab === 'seo' ? 'active' : ''; ?>" data-tab-target="tab-seo" data-tab-key="seo" type="button" role="tab">
                                        <span class="step-dot">4</span>
                                        <i class="fas fa-search text-warning"></i>
                                        <span>SEO &amp; Meta</span>
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <!-- Active Tab Form Card -->
                        <div class="builder-card mb-4" id="editCategoryCard">
                            <div class="tab-content">
                                <?php require 'includes/category-tab-basic.php'; ?>
                                <?php require 'includes/category-tab-desktop.php'; ?>
                                <?php require 'includes/category-tab-mobile.php'; ?>
                                <?php require 'includes/category-tab-seo.php'; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sticky Right Summary Sidebar -->
                    <div class="col-12 col-xl-4">
                        <div class="sidebar-sticky d-flex flex-column gap-3">

                            <!-- Live Storefront Summary -->
                            <div class="builder-card">
                                <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                                    <h6 class="mb-0 fw-bold"><i class="fas fa-bolt text-primary me-2"></i>Storefront Sync Summary</h6>
                                    <span class="badge bg-primary bg-opacity-10 text-primary">home_sections</span>
                                </div>
                                <div class="p-3">
                                    <?php if (!empty($category['desktop_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($category['desktop_image']); ?>" class="preview-mini-img mb-3" alt="Desktop banner preview" onerror="this.style.display='none';">
                                    <?php endif; ?>

                                    <div class="summary-row">
                                        <span class="text-muted">Desktop Home</span>
                                        <?php if ($deskShowVal === 'yes'): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Visible &bull; #<?php echo (int)$curDeskHomeSecOrd; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary">Hidden</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="summary-row">
                                        <span class="text-muted">Desktop Design</span>
                                        <span class="fw-semibold text-end" style="max-width:60%;"><?php echo htmlspecialchars($deskDesLabel); ?></span>
                                    </div>
                                    <div class="summary-row">
                                        <span class="text-muted">Desktop Format</span>
                                        <span class="text-end" style="max-width:60%;">
                                            <?php echo htmlspecialchars($deskFmtLabel); ?>
                                            <?php if ($deskBgColor): ?>
                                                <span class="color-dot ms-1" style="background:<?php echo htmlspecialchars($deskBgColor); ?>;" title="<?php echo htmlspecialchars($deskBgColor); ?>"></span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <div class="summary-row">
                                        <span class="text-muted">Mobile Home</span>
                                        <?php if ($mobShowVal === 'yes'): ?>
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">Visible &bull; #<?php echo (int)$curMobHomeSecOrd; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary">Hidden</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="summary-row">
                                        <span class="text-muted">Mobile Layout</span>
                                        <span class="text-end" style="max-width:60%;">
                                            <?php echo htmlspecialchars($mobLayLabel); ?>
                                            <?php if ($mobBgColor): ?>
                                                <span class="color-dot ms-1" style="background:<?php echo htmlspecialchars($mobBgColor); ?>;" title="<?php echo htmlspecialchars($mobBgColor); ?>"></span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <div class="summary-row">
                                        <span class="text-muted">SEO Health</span>
                                        <span class="badge <?php echo $seoScore === 3 ? 'bg-success' : ($seoScore > 0 ? 'bg-warning text-dark' : 'bg-secondary'); ?>"><?php echo $seoScore; ?> / 3 Filled</span>
                                    </div>

                                    <div class="d-grid gap-2 mt-3">
                                        <a href="<?php echo htmlspecialchars($liveCatUrl); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-globe me-1"></i> Open Category Page
                                        </a>
                                        <a href="<?php echo htmlspecialchars($liveHomeUrl); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                                            <i class="fas fa-home me-1"></i> View on Live Home
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Info Tip -->
                            <div class="builder-card">
                                <div class="p-3">
                                    <div class="fw-bold small mb-2"><i class="fas fa-info-circle text-info me-1"></i> How Live Homepage Works</div>
                                    <ul class="small text-muted ps-3 mb-0">
                                        <li class="mb-1">Each tab saves independently to the database.</li>
                                        <li class="mb-1">When <strong>Show on Home</strong> is <strong>Yes</strong>, it syncs directly into <code>home_sections</code> at your chosen sort order.</li>
                                        <li>Level 1 shows its Sub-Categories inside the cards, Level 2 shows Sub-Sub Categories, and Level 3 shows Products.</li>
                                    </ul>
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

<script src="js/app.js"></script>
<?php require 'includes/category-form-scripts.php'; ?>
</body>
</html>
