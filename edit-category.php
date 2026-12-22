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

$error     = '';
$allowedTabs = ['basic', 'desktop', 'mobile', 'seo'];
$reqTab      = $_GET['tab'] ?? 'basic';
$activeTab   = in_array($reqTab, $allowedTabs, true) ? $reqTab : 'basic';
$formMode  = 'edit';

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
        body { opacity: 1 !important; font-family: 'Inter', sans-serif; background-color: #f4f6f9; }
        .required-field::after { content: " *"; color: #dc3545; }
        .nav-tabs .nav-link {
            font-size: 14px;
            font-weight: 600;
            padding: 12px 20px;
            color: #4b5563;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
            border: 1px solid transparent;
        }
        .nav-tabs .nav-link:hover {
            color: #0d6efd;
            background-color: #f8fafc;
        }
        .nav-tabs .nav-link.active {
            color: #0d6efd !important;
            border-color: #dee2e6 #dee2e6 #ffffff !important;
            background-color: #ffffff !important;
            font-weight: 700;
        }
        .tab-content {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 26px;
        }
        .field-num-badge {
            display: inline-block;
            background: #e2e8f0;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 4px;
            margin-right: 5px;
        }
        .image-preview-box {
            max-height: 130px;
            border-radius: 6px;
            margin-top: 8px;
            display: none;
            border: 1px solid #dee2e6;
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
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="badge bg-primary px-2 py-1">Manage Categories &gt; Edit <?php echo $levelLabel; ?></span>
                            <span class="badge bg-secondary px-2 py-1">Level <?php echo $level; ?></span>
                            <span class="badge bg-light text-dark border px-2 py-1">ID #<?php echo $categoryId; ?></span>
                        </div>
                        <h2 class="h3 fw-bold mb-1 mt-1">Edit: <?php echo htmlspecialchars($category['name']); ?></h2>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="view-categories.php?level=<?php echo $level; ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> All <?php echo $levelLabel; ?>s
                        </a>
                        <?php if ($level === 1): ?>
                            <a href="add-main-category.php" class="btn btn-outline-primary">
                                <i class="fas fa-plus me-1"></i> Add Main
                            </a>
                        <?php elseif ($level === 2): ?>
                            <a href="add-sub-category.php" class="btn btn-outline-success">
                                <i class="fas fa-plus me-1"></i> Add Sub
                            </a>
                        <?php else: ?>
                            <a href="add-sub-sub-category.php" class="btn btn-outline-warning">
                                <i class="fas fa-plus me-1"></i> Add Sub-Sub
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><button class="btn-close" data-bs-dismiss="alert"></button><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show"><button class="btn-close" data-bs-dismiss="alert"></button><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <!-- TAB NAVIGATION -->
                <ul class="nav nav-tabs" id="categoryTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'basic' ? 'active' : ''; ?>" data-tab-target="tab-basic" data-tab-key="basic" type="button" role="tab">
                            <i class="fas fa-folder me-1 text-primary"></i> Category &amp; Top Menu
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'desktop' ? 'active' : ''; ?>" data-tab-target="tab-desktop" data-tab-key="desktop" type="button" role="tab">
                            <i class="fas fa-desktop me-1 text-primary"></i> Desktop Home Page
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'mobile' ? 'active' : ''; ?>" data-tab-target="tab-mobile" data-tab-key="mobile" type="button" role="tab">
                            <i class="fas fa-mobile-alt me-1 text-info"></i> Mobile
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $activeTab === 'seo' ? 'active' : ''; ?>" data-tab-target="tab-seo" data-tab-key="seo" type="button" role="tab">
                            <i class="fas fa-search me-1 text-warning"></i> SEO
                        </button>
                    </li>
                </ul>

                <div class="tab-content shadow-sm mb-4">
                    <?php require 'includes/category-tab-basic.php'; ?>
                    <?php require 'includes/category-tab-desktop.php'; ?>
                    <?php require 'includes/category-tab-mobile.php'; ?>
                    <?php require 'includes/category-tab-seo.php'; ?>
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
