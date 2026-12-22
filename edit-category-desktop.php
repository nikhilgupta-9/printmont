<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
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

// Image upload/remove helpers (shared with edit-category.php and
// edit-category-mobile.php)
require_once 'includes/category-edit-helpers.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle images: remove > upload > keep
    $desktop_menu_image = isset($_POST['remove_desktop_menu_image']) ? removeImg('desktop_menu_image', $category) : uploadEditImg('desktop_menu_image', 'menu', $category['desktop_menu_image'] ?? '');
    $desktop_bg_image   = isset($_POST['remove_desktop_bg_image'])   ? removeImg('desktop_bg_image',   $category) : uploadEditImg('desktop_bg_image',   'bg',   $category['desktop_bg_image'] ?? '');
    $desktop_image      = isset($_POST['remove_desktop_image'])      ? removeImg('desktop_image',      $category) : uploadEditImg('desktop_image',      'home', $category['desktop_image'] ?? '');

    // Only desktop-related columns are saved from this page; every other
    // column (basic fields, mobile fields, SEO) is left untouched.
    $data = [
        // Desktop Top Menu Settings
        'desktop_menu_status'  => $_POST['desktop_menu_status'] ?? ($category['desktop_menu_status'] ?? 'show'),
        'desktop_menu_order'   => (int)($_POST['desktop_menu_order'] ?? ($category['desktop_menu_order'] ?? 0)),
        'desktop_menu_view'    => $_POST['desktop_menu_view'] ?? ($category['desktop_menu_view'] ?? 'yes'),
        'desktop_menu_design'  => $_POST['desktop_menu_design'] ?? ($category['desktop_menu_design'] ?? 'design_dm1'),
        'desktop_menu_tag'     => trim($_POST['desktop_menu_tag'] ?? ($category['desktop_menu_tag'] ?? '')),
        'desktop_menu_tag_bg'  => trim($_POST['desktop_menu_tag_bg'] ?? ($category['desktop_menu_tag_bg'] ?? '')),
        'desktop_menu_image'   => $desktop_menu_image,

        // Desktop Home Page Settings (points 7, 8, 9)
        'desktop_home_show'    => $_POST['desktop_home_show'] ?? ($category['desktop_home_show'] ?? 'no'),
        'desktop_home_design'  => $_POST['desktop_home_design'] ?? ($category['desktop_home_design'] ?? 'home_design_1'),
        'desktop_home_order'   => (int)($_POST['desktop_home_order'] ?? ($category['desktop_home_order'] ?? 0)),
        'desktop_home_tag'     => trim($_POST['desktop_home_tag'] ?? ($category['desktop_home_tag'] ?? '')),
        'desktop_bg_color'     => trim($_POST['desktop_bg_color'] ?? ($category['desktop_bg_color'] ?? '')),
        'desktop_bg_image'     => $desktop_bg_image,
        'desktop_image'        => $desktop_image,
        'home_featured_product_ids' => trim($_POST['home_featured_product_ids'] ?? ($category['home_featured_product_ids'] ?? '')),
    ];

    if ($categoryController->updateCategory($categoryId, $data)) {
        $_SESSION['success_message'] = 'Desktop settings updated successfully!';
        header('Location: edit-category-desktop.php?id=' . $categoryId);
        exit;
    } else {
        $error = 'Failed to update desktop settings. Please try again.';
    }

    $category = $categoryController->getCategoryById($categoryId);
}

$level = (int)($category['level'] ?? 1);

if (!function_exists('curVal')) {
function curVal($key, $default = '') {
    global $category;
    return htmlspecialchars($_POST[$key] ?? $category[$key] ?? $default);
}
}
if (!function_exists('curSel')) {
function curSel($key, $val, $default = '') {
    global $category;
    $current = $_POST[$key] ?? $category[$key] ?? $default;
    return ((string)$current === (string)$val) ? 'selected' : '';
}
}
if (!function_exists('curRadio')) {
function curRadio($key, $val, $default = '') {
    global $category;
    $current = $_POST[$key] ?? $category[$key] ?? $default;
    return ((string)$current === (string)$val) ? 'checked' : '';
}
}
if (!function_exists('currentImgBlock')) {
function currentImgBlock($col, $label, $category) {
    $path = $category[$col] ?? '';
    if (!$path) return;
    $url = preg_match('/^https?:\/\//i', $path) ? $path : (BASE_URL . ltrim($path, '/'));
    echo '<div class="d-flex align-items-center gap-2 p-2 mb-2 bg-light border rounded">';
    echo '<img src="' . htmlspecialchars($url) . '" alt="' . htmlspecialchars($label) . '" style="max-height:55px;max-width:85px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;">';
    echo '<div class="small flex-grow-1">';
    echo '<div class="fw-bold text-dark">' . htmlspecialchars($label) . '</div>';
    echo '<div class="text-muted" style="font-size:11px;">' . htmlspecialchars(basename($path)) . '</div>';
    echo '<div class="form-check form-check-inline mt-1 mb-0">';
    echo '<input class="form-check-input" type="checkbox" name="remove_' . htmlspecialchars($col) . '" id="rem_' . htmlspecialchars($col) . '" value="1">';
    echo '<label class="form-check-label text-danger small" for="rem_' . htmlspecialchars($col) . '"><i class="fas fa-trash-alt me-1"></i>Remove on save</label>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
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
    <title>Edit Category (Desktop): <?php echo htmlspecialchars($category['name']); ?> | Manage Categories</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/settings.js"></script>
    <style>
        body { opacity: 1 !important; font-family: 'Inter', sans-serif; background-color: #f4f6f9; }
        .tab-content {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 26px;
        }
        .section-header-box {
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 22px;
        }
        .sub-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 18px;
            background: #ffffff;
            margin-bottom: 20px;
        }
        .sub-card-title {
            font-size: 14.5px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 8px;
            border-bottom: 1px dashed #e2e8f0;
        }
        .design-option-card {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
            text-align: left;
            transition: all .25s ease-in-out;
            cursor: pointer;
            background: #ffffff;
            height: 100%;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .design-option-card:hover {
            border-color: #0d6efd;
            transform: translateY(-2px);
            box-shadow: 0 4px 14px rgba(13, 110, 253, 0.12);
        }
        input[type=radio]:checked + .design-option-card {
            border-color: #0d6efd;
            background: #f0f7ff;
            box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.25);
        }
        .design-option-card .check-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            display: none;
            font-size: 16px;
            color: #0d6efd;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
            z-index: 2;
        }
        input[type=radio]:checked + .design-option-card .check-badge {
            display: block;
        }
        .design-tag {
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 2px 6px;
            border-radius: 4px;
            display: inline-block;
        }
        .design-title {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 3px;
        }
        .design-desc {
            font-size: 11px;
            color: #64748b;
            line-height: 1.35;
            margin-top: auto;
            margin-bottom: 0;
        }
        .image-preview-box {
            max-height: 130px;
            border-radius: 6px;
            margin-top: 8px;
            display: none;
            border: 1px solid #dee2e6;
        }
        .layout-wireframe {
            height: 70px;
            background: #f8fafc;
            border-radius: 6px;
            padding: 6px;
            margin-bottom: 10px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            position: relative;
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
        .cat-section-nav { display: flex; gap: 8px; flex-wrap: wrap; background: #fff; padding: 6px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 16px; }
        .cat-section-nav a { padding: 8px 14px; font-size: 13px; font-weight: 600; color: #475569; text-decoration: none; border-radius: 7px; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; }
        .cat-section-nav a:hover { color: #0d6efd; background: #e0edff; }
        .cat-section-nav a.active { color: #fff; background: #0d6efd; }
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
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary px-2 py-1">Manage Categories &gt; Edit Category &gt; Desktop</span>
                            <span class="badge bg-secondary px-2 py-1">Level <?php echo $level; ?></span>
                            <span class="badge bg-light text-dark border px-2 py-1">ID #<?php echo $categoryId; ?></span>
                        </div>
                        <h2 class="h3 fw-bold mb-1 mt-1">Edit (Desktop): <?php echo htmlspecialchars($category['name']); ?></h2>
                        <p class="text-muted small mb-0">Desktop top menu dropdown design and desktop home page design, format &amp; background.</p>
                    </div>
                    <div>
                        <a href="view-categories.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i> All Categories
                        </a>
                        <button type="submit" form="categoryDesktopForm" class="btn btn-primary px-4 fw-semibold">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </div>

                <!-- Section navigation: links between the basic/desktop/mobile edit pages -->
                <nav class="cat-section-nav">
                    <a href="edit-category.php?id=<?php echo $categoryId; ?>">
                        <i class="fas fa-folder text-primary"></i> Basic Details &amp; SEO
                    </a>
                    <a href="edit-category-desktop.php?id=<?php echo $categoryId; ?>" class="active">
                        <i class="fas fa-desktop"></i> Desktop Settings
                    </a>
                    <a href="edit-category-mobile.php?id=<?php echo $categoryId; ?>">
                        <i class="fas fa-mobile-alt text-info"></i> Mobile Settings
                    </a>
                </nav>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><button class="btn-close" data-bs-dismiss="alert"></button><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show"><button class="btn-close" data-bs-dismiss="alert"></button><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="categoryDesktopForm">
                    <div class="tab-content shadow-sm mb-4">

                        <div class="section-header-box bg-primary bg-opacity-10 border border-primary border-opacity-25">
                            <h5 class="fw-bold mb-1 text-primary"><i class="fas fa-desktop me-2"></i>Desktop Top Menu Settings</h5>
                            <p class="text-muted small mb-0">Configure top navigation menu visibility, sorting sequence, mega dropdown design, badge tags, and showcase banners.</p>
                        </div>

                        <div class="sub-card">
                            <div class="sub-card-title">
                                <span><i class="fas fa-bars me-2 text-primary"></i>Desktop Top Menu Settings</span>
                                <span class="badge bg-primary bg-opacity-10 text-primary border">Top Menu</span>
                            </div>

                            <div class="row">
                                <!-- Desktop Top menu category status: Show and Hide -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <span class="field-num-badge">3</span>Desktop Top Menu Category Status
                                    </label>
                                    <select name="desktop_menu_status" class="form-select">
                                        <option value="show" <?php echo curSel('desktop_menu_status','show','show'); ?>>Show in Desktop Top Menu</option>
                                        <option value="hide" <?php echo curSel('desktop_menu_status','hide'); ?>>Hide from Desktop Top Menu</option>
                                    </select>
                                </div>

                                <!-- Desktop Top menu category sort order number -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <span class="field-num-badge">4</span>Desktop Top Menu Sort Order Number
                                    </label>
                                    <input type="number" class="form-control" name="desktop_menu_order" value="<?php echo curVal('desktop_menu_order', 0); ?>" min="0">
                                    <small class="text-muted">Left-to-right sequence in top navbar.</small>
                                </div>

                                <!-- Desktop Top menu main category view design selects yes and no -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <span class="field-num-badge">5</span>Desktop Top Menu View Design Select
                                    </label>
                                    <select name="desktop_menu_view" class="form-select" id="desktopMenuViewSelect">
                                        <option value="yes" <?php echo curSel('desktop_menu_view','yes','yes'); ?>>Yes — Enable Mega Menu View Design</option>
                                        <option value="no"  <?php echo curSel('desktop_menu_view','no'); ?>>No — Direct Text Link (No Dropdown)</option>
                                    </select>
                                    <small class="text-muted">Top menu main category ka view design enable/disable.</small>
                                </div>
                            </div>

                            <!-- Desktop Menu View Design Choices (Conditioned on Yes) -->
                            <div id="desktopMenuViewDesignBlock" class="p-3 bg-light rounded-3 border mt-2">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div>
                                        <h6 class="fw-bold mb-1 text-dark"><i class="fas fa-palette me-1 text-primary"></i> Top Menu Main Category View Designs</h6>
                                        <p class="text-muted small mb-0">Select which dropdown layout format is rendered when users hover this category in desktop top menu.</p>
                                    </div>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border">4 Dropdown Designs</span>
                                </div>

                                <div class="row g-3 mb-3">
                                    <!-- DM Design 1 -->
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <input type="radio" name="desktop_menu_design" value="design_dm1" id="dmd_design_dm1" class="d-none"
                                               <?php echo curRadio('desktop_menu_design', 'design_dm1', 'design_dm1'); ?>>
                                        <label for="dmd_design_dm1" class="design-option-card">
                                            <span class="check-badge"><i class="fas fa-check-circle"></i></span>
                                            <div class="layout-wireframe">
                                                <div style="height:7px;background:#0d6efd;border-radius:2px;margin-bottom:3px;"></div>
                                                <div class="d-flex gap-1 flex-grow-1 overflow-hidden" style="background:#fff;border:1px solid #cbd5e1;border-radius:2px;padding:2px;">
                                                    <div style="flex:1;background:#fff;border-right:1px solid #e2e8f0;padding:1px;">
                                                        <div style="height:3px;width:70%;background:#0d6efd;margin-bottom:2px;"></div>
                                                        <div style="height:2px;width:50%;background:#cbd5e1;"></div>
                                                    </div>
                                                    <div style="flex:1;background:#f8fafc;border-right:1px solid #e2e8f0;padding:1px;">
                                                        <div style="height:3px;width:70%;background:#0d6efd;margin-bottom:2px;"></div>
                                                        <div style="height:2px;width:50%;background:#cbd5e1;"></div>
                                                    </div>
                                                    <div style="width:20px;background:#e0f2fe;border-radius:2px;display:flex;align-items:center;justify-content:center;font-size:7px;color:#0284c7;font-weight:700;">IMG</div>
                                                </div>
                                            </div>
                                            <span class="design-tag bg-primary bg-opacity-10 text-primary mb-1">Mega Menu</span>
                                            <div class="design-title">5-Column Mega Menu</div>
                                            <p class="design-desc">Multi-column layout with right showcase poster banner.</p>
                                        </label>
                                    </div>

                                    <!-- DM Design 2 -->
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <input type="radio" name="desktop_menu_design" value="design_dm2" id="dmd_design_dm2" class="d-none"
                                               <?php echo curRadio('desktop_menu_design', 'design_dm2'); ?>>
                                        <label for="dmd_design_dm2" class="design-option-card">
                                            <span class="check-badge"><i class="fas fa-check-circle"></i></span>
                                            <div class="layout-wireframe">
                                                <div class="d-flex gap-1 h-100">
                                                    <div style="width:40%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;padding:2px;">
                                                        <div style="height:3px;background:#0d6efd;margin-bottom:2px;"></div>
                                                        <div style="height:2px;background:#cbd5e1;"></div>
                                                    </div>
                                                    <div style="flex-grow:1;background:#f0f9ff;border:1px solid #bae6fd;border-radius:2px;padding:3px;">
                                                        <div style="height:3px;width:60%;background:#0284c7;margin-bottom:2px;"></div>
                                                        <div style="height:2px;width:80%;background:#94a3b8;"></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="design-tag bg-info bg-opacity-10 text-info mb-1">Sidebar Flyout</span>
                                            <div class="design-title">2-Column Flyout</div>
                                            <p class="design-desc">Left column subcategories with hover flyout on right.</p>
                                        </label>
                                    </div>

                                    <!-- DM Design 3 -->
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <input type="radio" name="desktop_menu_design" value="design_dm3" id="dmd_design_dm3" class="d-none"
                                               <?php echo curRadio('desktop_menu_design', 'design_dm3'); ?>>
                                        <label for="dmd_design_dm3" class="design-option-card">
                                            <span class="check-badge"><i class="fas fa-check-circle"></i></span>
                                            <div class="layout-wireframe">
                                                <div class="d-flex flex-wrap gap-1 h-100 justify-content-between align-content-between">
                                                    <div style="width:23%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;padding:2px;">
                                                        <div style="height:12px;background:#e2e8f0;margin-bottom:1px;"></div>
                                                        <div style="height:2px;background:#d97706;"></div>
                                                    </div>
                                                    <div style="width:23%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;padding:2px;">
                                                        <div style="height:12px;background:#e2e8f0;margin-bottom:1px;"></div>
                                                        <div style="height:2px;background:#d97706;"></div>
                                                    </div>
                                                    <div style="width:23%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;padding:2px;">
                                                        <div style="height:12px;background:#e2e8f0;margin-bottom:1px;"></div>
                                                        <div style="height:2px;background:#d97706;"></div>
                                                    </div>
                                                    <div style="width:23%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;padding:2px;">
                                                        <div style="height:12px;background:#e2e8f0;margin-bottom:1px;"></div>
                                                        <div style="height:2px;background:#d97706;"></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="design-tag bg-warning bg-opacity-10 text-dark mb-1">Visual Tiles</span>
                                            <div class="design-title">Subcategory Photo Grid</div>
                                            <p class="design-desc">Visual grid of category photos and icons.</p>
                                        </label>
                                    </div>

                                    <!-- DM Design 4 -->
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <input type="radio" name="desktop_menu_design" value="design_dm4" id="dmd_design_dm4" class="d-none"
                                               <?php echo curRadio('desktop_menu_design', 'design_dm4'); ?>>
                                        <label for="dmd_design_dm4" class="design-option-card">
                                            <span class="check-badge"><i class="fas fa-check-circle"></i></span>
                                            <div class="layout-wireframe">
                                                <div class="d-flex gap-1 h-100">
                                                    <div style="flex:1;background:#fff;border:1px solid #cbd5e1;border-radius:2px;padding:2px;">
                                                        <div style="height:3px;background:#0d6efd;margin-bottom:2px;"></div>
                                                        <div style="height:2px;width:70%;background:#94a3b8;"></div>
                                                    </div>
                                                    <div style="width:40%;background:linear-gradient(135deg, #475569, #1e293b);border-radius:2px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:7px;font-weight:700;">
                                                        PROMO
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="design-tag bg-dark bg-opacity-10 text-dark mb-1">Feature Strip</span>
                                            <div class="design-title">Links + Feature Banner</div>
                                            <p class="design-desc">Quick links alongside a custom promotional card.</p>
                                        </label>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-2">
                                        <label class="form-label fw-semibold small">Desktop Menu Badge Tag (Pill)</label>
                                        <input type="text" class="form-control" name="desktop_menu_tag" value="<?php echo curVal('desktop_menu_tag'); ?>" placeholder="e.g. New, Hot, 20% Off">
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <label class="form-label fw-semibold small">Badge Tag Background Color</label>
                                        <div class="input-group">
                                            <input type="color" class="form-control form-control-color" id="tagBgPicker" value="<?php echo curVal('desktop_menu_tag_bg', '#e11d48'); ?>" onchange="document.getElementById('tagBgText').value=this.value">
                                            <input type="text" class="form-control" name="desktop_menu_tag_bg" id="tagBgText" value="<?php echo curVal('desktop_menu_tag_bg'); ?>" placeholder="#e11d48">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <label class="form-label fw-semibold small">Dropdown Showcase Poster Image</label>
                                        <?php currentImgBlock('desktop_menu_image', 'Mega Menu Showcase Poster', $category); ?>
                                        <input type="file" class="form-control" name="desktop_menu_image" accept="image/*" onchange="previewImg(this,'prevMegaImg')">
                                        <img id="prevMegaImg" class="image-preview-box mt-2">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SUB-CARD: DESKTOP HOME PAGE CATEGORY SETTINGS (points 7, 8, 9) -->
                        <div class="sub-card mt-4">
                            <div class="sub-card-title">
                                <span><i class="fas fa-home me-2 text-primary"></i>Desktop Home Page Category Settings</span>
                                <span class="badge bg-primary bg-opacity-10 text-primary border">Home Page Display</span>
                            </div>

                            <div class="row">
                                <!-- 6. Show on home pages Design yes and no -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <span class="field-num-badge">6</span>Show on Home Pages Design
                                    </label>
                                    <select name="desktop_home_show" class="form-select" id="desktopHomeShowSelect">
                                        <option value="yes" <?php echo curSel('desktop_home_show','yes'); ?>>Yes — Show on Desktop Home Page</option>
                                        <option value="no"  <?php echo curSel('desktop_home_show','no','no'); ?>>No — Do Not Show on Home Page</option>
                                    </select>
                                </div>

                                <!-- 10. Show on home pages shorts order number -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <span class="field-num-badge">10</span>Home Page Sort Order Number
                                    </label>
                                    <input type="number" class="form-control" name="desktop_home_order" value="<?php echo curVal('desktop_home_order', 0); ?>" min="0">
                                    <small class="text-muted">Display sequence on desktop home page.</small>
                                </div>

                                <!-- 11. Show on home Category Text slog -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-bold">
                                        <span class="field-num-badge">11</span>Home Category Text Slug / Slogan
                                    </label>
                                    <input type="text" class="form-control" name="desktop_home_tag" value="<?php echo curVal('desktop_home_tag'); ?>" placeholder="e.g. Up to 40% Off | Best Corporate Picks">
                                </div>
                            </div>

                            <!-- 7. Show in Home page category View Design select (4 Types Design) -->
                            <div id="desktopHomeDesignBlock" class="p-3 bg-light rounded-3 border mt-2">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div>
                                        <h6 class="fw-bold mb-1 text-dark"><i class="fas fa-th-large me-1 text-primary"></i> Home Page Category View Design (4 Types)</h6>
                                        <p class="text-muted small mb-0">Select which layout design format is rendered for this category section on desktop home page.</p>
                                    </div>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border">4 Home Designs</span>
                                </div>

                                <div class="row g-3 mb-3">
                                    <!-- Design 1 -->
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <input type="radio" name="desktop_home_design" value="home_design_1" id="dhd_design_1" class="d-none"
                                               <?php echo curRadio('desktop_home_design', 'home_design_1', 'home_design_1'); ?>>
                                        <label for="dhd_design_1" class="design-option-card">
                                            <span class="check-badge"><i class="fas fa-check-circle"></i></span>
                                            <div class="layout-wireframe">
                                                <div class="d-flex gap-1 h-100">
                                                    <div style="width:40%;background:#0d6efd;border-radius:2px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:7px;font-weight:700;">FEATURED</div>
                                                    <div class="d-flex flex-wrap gap-1 flex-grow-1">
                                                        <div style="width:47%;height:45%;background:#e2e8f0;border-radius:2px;"></div>
                                                        <div style="width:47%;height:45%;background:#e2e8f0;border-radius:2px;"></div>
                                                        <div style="width:47%;height:45%;background:#e2e8f0;border-radius:2px;"></div>
                                                        <div style="width:47%;height:45%;background:#e2e8f0;border-radius:2px;"></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="design-tag bg-primary bg-opacity-10 text-primary mb-1">Design 1</span>
                                            <div class="design-title">Mosaic Split Grid</div>
                                            <p class="design-desc">Left featured highlight card + right product tile matrix.</p>
                                        </label>
                                    </div>

                                    <!-- Design 2 -->
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <input type="radio" name="desktop_home_design" value="home_design_2" id="dhd_design_2" class="d-none"
                                               <?php echo curRadio('desktop_home_design', 'home_design_2'); ?>>
                                        <label for="dhd_design_2" class="design-option-card">
                                            <span class="check-badge"><i class="fas fa-check-circle"></i></span>
                                            <div class="layout-wireframe">
                                                <div class="d-flex align-items-center justify-content-between h-100 px-1 gap-1">
                                                    <div style="width:22%;height:80%;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:4px;display:flex;flex-direction:column;align-items:center;justify-content:center;"><div style="width:12px;height:12px;border-radius:50%;background:#0284c7;margin-bottom:2px;"></div><div style="width:14px;height:2px;background:#94a3b8;"></div></div>
                                                    <div style="width:22%;height:80%;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:4px;display:flex;flex-direction:column;align-items:center;justify-content:center;"><div style="width:12px;height:12px;border-radius:50%;background:#0284c7;margin-bottom:2px;"></div><div style="width:14px;height:2px;background:#94a3b8;"></div></div>
                                                    <div style="width:22%;height:80%;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:4px;display:flex;flex-direction:column;align-items:center;justify-content:center;"><div style="width:12px;height:12px;border-radius:50%;background:#0284c7;margin-bottom:2px;"></div><div style="width:14px;height:2px;background:#94a3b8;"></div></div>
                                                    <div style="width:22%;height:80%;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:4px;display:flex;flex-direction:column;align-items:center;justify-content:center;"><div style="width:12px;height:12px;border-radius:50%;background:#0284c7;margin-bottom:2px;"></div><div style="width:14px;height:2px;background:#94a3b8;"></div></div>
                                                </div>
                                            </div>
                                            <span class="design-tag bg-info bg-opacity-10 text-info mb-1">Design 2</span>
                                            <div class="design-title">Horizontal Slide Carousel</div>
                                            <p class="design-desc">Side-scrolling circular icons or product cards carousel.</p>
                                        </label>
                                    </div>

                                    <!-- Design 3 -->
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <input type="radio" name="desktop_home_design" value="home_design_3" id="dhd_design_3" class="d-none"
                                               <?php echo curRadio('desktop_home_design', 'home_design_3'); ?>>
                                        <label for="dhd_design_3" class="design-option-card">
                                            <span class="check-badge"><i class="fas fa-check-circle"></i></span>
                                            <div class="layout-wireframe">
                                                <div class="d-flex flex-wrap gap-1 h-100 justify-content-between p-1">
                                                    <div style="width:30%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                    <div style="width:30%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                    <div style="width:30%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                    <div style="width:30%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                    <div style="width:30%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                    <div style="width:30%;height:45%;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                </div>
                                            </div>
                                            <span class="design-tag bg-warning bg-opacity-10 text-dark mb-1">Design 3</span>
                                            <div class="design-title">Compact Product Tile Grid</div>
                                            <p class="design-desc">Dense clean product tile grid with price &amp; offer tag.</p>
                                        </label>
                                    </div>

                                    <!-- Design 4 -->
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <input type="radio" name="desktop_home_design" value="home_design_4" id="dhd_design_4" class="d-none"
                                               <?php echo curRadio('desktop_home_design', 'home_design_4'); ?>>
                                        <label for="dhd_design_4" class="design-option-card">
                                            <span class="check-badge"><i class="fas fa-check-circle"></i></span>
                                            <div class="layout-wireframe">
                                                <div style="height:35%;background:linear-gradient(135deg, #0f172a, #334155);border-radius:2px;margin-bottom:3px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:7px;">HERO STRIP</div>
                                                <div class="d-flex gap-1 h-50">
                                                    <div style="flex:1;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                    <div style="flex:1;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                    <div style="flex:1;background:#fff;border:1px solid #cbd5e1;border-radius:2px;"></div>
                                                </div>
                                            </div>
                                            <span class="design-tag bg-dark bg-opacity-10 text-dark mb-1">Design 4</span>
                                            <div class="design-title">Banner + Showcase Strip</div>
                                            <p class="design-desc">Category header banner with curated bottom products.</p>
                                        </label>
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- 8. Home pages uploading image Add > Box -->
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">
                                            <span class="field-num-badge">8</span>Home Page Category Image
                                        </label>
                                        <?php currentImgBlock('desktop_image', 'Desktop Home Image', $category); ?>
                                        <input type="file" class="form-control" name="desktop_image" accept="image/*" onchange="previewImg(this,'prevDeskHomeImg')">
                                        <small class="text-muted">Featured/card image displayed in selected home design.</small>
                                        <img id="prevDeskHomeImg" class="image-preview-box mt-2">
                                    </div>

                                    <!-- 9. Select background colour design add > box -->
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">
                                            <span class="field-num-badge">9</span>Background Colour Design
                                        </label>
                                        <div class="input-group">
                                            <input type="color" class="form-control form-control-color" id="desktopBgColorPicker" value="<?php echo curVal('desktop_bg_color', '#ffffff'); ?>" onchange="document.getElementById('desktopBgColorText').value=this.value">
                                            <input type="text" class="form-control" name="desktop_bg_color" id="desktopBgColorText" value="<?php echo curVal('desktop_bg_color'); ?>" placeholder="#hex color (e.g. #f8fafc)">
                                        </div>
                                        <small class="text-muted">Custom background color for category row on homepage.</small>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">Upload Background Image</label>
                                        <?php currentImgBlock('desktop_bg_image', 'Desktop Background Image', $category); ?>
                                        <input type="file" class="form-control" name="desktop_bg_image" accept="image/*" onchange="previewImg(this,'prevDeskBgImg')">
                                        <small class="text-muted">Optional subtle patterned background texture/banner.</small>
                                        <img id="prevDeskBgImg" class="image-preview-box mt-2">
                                    </div>
                                </div>

                                <!-- Extra product ke liye -->
                                <div class="row mt-2">
                                    <div class="col-md-12 mb-2">
                                        <label class="form-label fw-bold">
                                            <i class="fas fa-cubes text-primary me-1"></i> Home Featured Extra Products (extra product ke liye)
                                        </label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="home_featured_product_ids" id="deskHomeProdIds" value="<?php echo curVal('home_featured_product_ids'); ?>" placeholder="e.g. 101, 104, 109">
                                            <a href="home-page-categories.php" target="_blank" class="btn btn-outline-primary">
                                                <i class="fas fa-th-list me-1"></i> Visual Product Picker Modal
                                            </a>
                                        </div>
                                        <small class="text-muted">Comma-separated product IDs to highlight in this category's desktop &amp; mobile home showcase designs. You can also pick products visually from the <b>Home page Category (Desktop &amp; Mobile)</b> page.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Bottom Action Buttons -->
                    <div class="d-flex align-items-center justify-content-between p-3 bg-white rounded border shadow-sm">
                        <a href="view-categories.php" class="btn btn-secondary px-3">
                            <i class="fas fa-times me-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>

                </form>

            </div>
        </main>
        <?php include_once "includes/footer.php"; ?>
    </div>
</div>

<script src="js/app.js"></script>
<script>
// Image previewer
function previewImg(input, targetId) {
    const preview = document.getElementById(targetId);
    if (!preview) return;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = '';
        preview.style.display = 'none';
    }
}

// Dynamic Conditional Display for Yes/No selects
function toggleConditionalBlocks() {
    const dMenuSelect = document.getElementById('desktopMenuViewSelect');
    const dMenuBlock  = document.getElementById('desktopMenuViewDesignBlock');
    if (dMenuSelect && dMenuBlock) {
        dMenuBlock.style.display = (dMenuSelect.value === 'yes') ? 'block' : 'none';
    }
}

document.getElementById('desktopMenuViewSelect')?.addEventListener('change', toggleConditionalBlocks);
toggleConditionalBlocks();
</script>
</body>
</html>
