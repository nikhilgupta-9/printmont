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

$error   = '';
$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

// Handle AJAX Status Toggle (Desktop or Mobile Description)
if (isset($_POST['action']) && $_POST['action'] === 'toggle_desc_status') {
    header('Content-Type: application/json');
    $catId = (int)($_POST['id'] ?? 0);
    $device = $_POST['device'] ?? 'desktop';
    $newStatus = (isset($_POST['status']) && $_POST['status'] === 'show') ? 'show' : 'hide';

    if ($catId > 0) {
        $col = ($device === 'mobile') ? 'mobile_menu_desc_status' : 'desktop_menu_desc_status';
        $stmt = $conn->prepare("UPDATE categories SET `{$col}` = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $catId);
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'status' => $newStatus,
                'device' => $device,
                'message' => ucfirst($device) . ' category description status updated to ' . strtoupper($newStatus)
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
    }
    exit;
}

$selectedId = (int)($_POST['category_id'] ?? $_GET['category_id'] ?? 0);
$selected = ($selectedId > 0) ? $controller->getCategoryById($selectedId) : null;

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_description'])) {
    if (!$selectedId || !$selected) {
        $error = 'Please select a category first.';
    } else {
        $deskDesc       = trim($_POST['desktop_menu_desc'] ?? '');
        $deskDescStatus = ($_POST['desktop_menu_desc_status'] ?? 'show') === 'hide' ? 'hide' : 'show';

        $mobDesc        = trim($_POST['mobile_menu_desc'] ?? '');
        $mobDescStatus  = ($_POST['mobile_menu_desc_status'] ?? 'show') === 'hide' ? 'hide' : 'show';

        $updateData = [
            'desktop_menu_desc'        => $deskDesc ?: null,
            'desktop_menu_desc_status' => $deskDescStatus,
            'mobile_menu_desc'         => $mobDesc ?: null,
            'mobile_menu_desc_status'  => $mobDescStatus,
        ];

        $controller->updateCategory($selectedId, $updateData);
        $_SESSION['success_message'] = 'Menu description saved for "' . $selected['name'] . '".';
        header('Location: category-menu-description.php?category_id=' . $selectedId);
        exit;
    }
}

// Fetch all categories
$allCatsRes = $conn->query("SELECT c.*, p.name as parent_name FROM categories c LEFT JOIN categories p ON c.parent_id = p.id ORDER BY c.level ASC, CASE WHEN c.desktop_menu_order > 0 THEN c.desktop_menu_order ELSE c.display_order END ASC, c.name ASC");
$allCategories = [];
$level1Categories = [];
$deskDescActiveCount = 0;
$mobDescActiveCount = 0;
$deskDescFilledCount = 0;
$mobDescFilledCount = 0;

if ($allCatsRes) {
    while ($row = $allCatsRes->fetch_assoc()) {
        $allCategories[] = $row;
        if ((int)$row['level'] === 1) {
            $level1Categories[] = $row;
        }
        if (!empty($row['desktop_menu_desc'])) {
            $deskDescFilledCount++;
            if (($row['desktop_menu_desc_status'] ?? 'show') === 'show') $deskDescActiveCount++;
        }
        if (!empty($row['mobile_menu_desc'])) {
            $mobDescFilledCount++;
            if (($row['mobile_menu_desc_status'] ?? 'show') === 'show') $mobDescActiveCount++;
        }
    }
}

// Resolve image URL safely for admin previews (handles frontend /card/... paths too)
function descThumbUrl(?string $path): string {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, 'data:')) return $path;
    $rel = ltrim($path, '/');
    if (file_exists(__DIR__ . '/' . $rel)) return $rel;
    if (file_exists(__DIR__ . '/../frontend/public/' . $rel)) return '../frontend/public/' . $rel;
    return $rel;
}

// Stepper Prev/Next within same level list
$prevCat = null;
$nextCat = null;
if ($selectedId > 0 && !empty($allCategories)) {
    foreach ($allCategories as $idx => $cItem) {
        if ((int)$cItem['id'] === $selectedId) {
            $prevCat = $allCategories[$idx - 1] ?? null;
            $nextCat = $allCategories[$idx + 1] ?? null;
            break;
        }
    }
}

$selectedDeskDesc = $selected['desktop_menu_desc'] ?? '';
$selectedDeskStatus = ($selected['desktop_menu_desc_status'] ?? 'show') === 'hide' ? 'hide' : 'show';
$selectedMobDesc = $selected['mobile_menu_desc'] ?? '';
$selectedMobStatus = ($selected['mobile_menu_desc_status'] ?? 'show') === 'hide' ? 'hide' : 'show';
$selectedThumb = $selected ? descThumbUrl($selected['desktop_image'] ?: ($selected['image'] ?? '')) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Menu Descriptions &bull; Inner Pages Menu | PrintMont Admin</title>

    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/header-admin-theme.css">
    <script src="js/settings.js"></script>

    <style>
        .desc-page-header {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .desc-breadcrumb {
            font-size: 0.78rem;
            margin-bottom: 0.25rem;
        }
        .desc-breadcrumb a {
            color: #6c757d;
            text-decoration: none;
        }
        .desc-breadcrumb a:hover {
            color: var(--bs-primary, #3b7ddd);
        }

        /* KPI Strip */
        .desc-kpi-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.9rem 1.05rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            height: 100%;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .desc-kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .desc-kpi-label {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            line-height: 1.2;
            margin-bottom: 0.2rem;
        }
        .desc-kpi-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.1;
        }

        /* Cards */
        .desc-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.25rem;
            overflow: hidden;
        }
        .desc-card-header {
            padding: 0.95rem 1.25rem;
            border-bottom: 1px solid #eef2f6;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            background: #fff;
        }
        .desc-card-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .desc-card-body {
            padding: 1.25rem;
        }

        /* Quick Category Chips (L1) */
        .cat-chip-strip {
            display: flex;
            gap: 0.6rem;
            overflow-x: auto;
            padding: 0.25rem 0.1rem 0.55rem;
            scrollbar-width: thin;
        }
        .cat-chip-strip::-webkit-scrollbar { height: 5px; }
        .cat-chip-strip::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 99px; }

        .cat-chip {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.45rem 0.75rem 0.45rem 0.45rem;
            border-radius: 999px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .cat-chip:hover {
            border-color: #93c5fd;
            background: #eff6ff;
            color: #0b53a1;
        }
        .cat-chip.active {
            border-color: #0b53a1;
            background: #0b53a1;
            color: #fff;
            box-shadow: 0 3px 10px rgba(11, 83, 161, 0.22);
        }
        .cat-chip-thumb {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            flex-shrink: 0;
        }
        .cat-chip-fallback {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #475569;
            font-size: 0.7rem;
            flex-shrink: 0;
        }
        .cat-chip.active .cat-chip-fallback {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        /* Active Category Hero Banner */
        .active-cat-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            background: linear-gradient(135deg, #0b53a1 0%, #094280 100%);
            color: #fff;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            margin-bottom: 1.25rem;
            box-shadow: 0 6px 18px rgba(11, 83, 161, 0.16);
        }
        .active-cat-avatar {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            object-fit: cover;
            background: #fff;
            border: 2px solid rgba(255, 255, 255, 0.85);
            flex-shrink: 0;
        }
        .active-cat-avatar-ph {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.16);
            color: #fff;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .stepper-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.4rem 0.75rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: #fff;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 8px;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .stepper-btn:hover {
            background: rgba(255, 255, 255, 0.26);
            color: #fff;
        }

        /* Device Tabs */
        .device-tabs {
            display: flex;
            background: #eef2f6;
            padding: 4px;
            border-radius: 10px;
            gap: 4px;
            margin-bottom: 1rem;
        }
        .device-tab-btn {
            flex: 1;
            border: none;
            background: transparent;
            color: #475569;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 0.6rem 0.85rem;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .device-tab-btn:hover {
            color: #0f172a;
        }
        .device-tab-btn.active.desktop {
            background: #0b53a1;
            color: #fff;
            box-shadow: 0 2px 8px rgba(11, 83, 161, 0.22);
        }
        .device-tab-btn.active.mobile {
            background: #059669;
            color: #fff;
            box-shadow: 0 2px 8px rgba(5, 150, 105, 0.22);
        }

        /* Editor Accent */
        .editor-card-desktop { border-top: 3px solid #0b53a1; }
        .editor-card-mobile  { border-top: 3px solid #059669; }
        .active-cat-bar > .d-flex:first-child {
            min-width: 0;
            flex: 1 1 240px;
        }
        .desc-textarea {
            min-height: 128px;
            resize: vertical;
            line-height: 1.5;
        }
        .char-counter {
            font-size: 0.74rem;
            color: #64748b;
            font-variant-numeric: tabular-nums;
        }

        /* Save Bar */
        .save-bar {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.9rem 1.15rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
        }

        /* Preview Panel */
        .preview-card {
            position: sticky;
            top: 1.25rem;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }
        .preview-card-top {
            background: #0f172a;
            color: #fff;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .preview-stage {
            padding: 1.15rem;
            background: #f8fafc;
        }
        .mega-mock {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
        }
        .mega-mock-nav {
            background: #0b53a1;
            color: #fff;
            padding: 0.5rem 0.9rem;
            font-size: 0.78rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .mega-mock-desc {
            background: linear-gradient(90deg, #eff6ff 0%, #f8fafc 100%);
            border-bottom: 1px solid #dbeafe;
            color: #1e3a8a;
            font-size: 0.8rem;
            line-height: 1.45;
            padding: 0.65rem 0.9rem;
        }
        .mega-mock-desc.is-hidden,
        .mob-mock-desc.is-hidden {
            background: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
            font-style: italic;
        }
        .mega-mock-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.5rem;
            padding: 0.85rem 0.9rem;
            font-size: 0.72rem;
            color: #64748b;
        }
        .mob-mock {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            max-width: 340px;
            margin: 0 auto;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
        }
        .mob-mock-header {
            background: #0b53a1;
            color: #fff;
            padding: 0.5rem 0.85rem;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .mob-mock-row {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.85rem;
        }
        .mob-mock-desc {
            font-size: 0.73rem;
            color: #64748b;
            line-height: 1.3;
            margin-top: 2px;
            padding: 2px 6px;
            border-radius: 4px;
        }

        /* Status Buttons */
        .status-pill-btn {
            border: 1px solid transparent;
            border-radius: 999px;
            padding: 0.28rem 0.7rem;
            font-size: 0.74rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .status-pill-btn.is-show {
            background: #dcfce7;
            color: #166534;
            border-color: #bbf7d0;
        }
        .status-pill-btn.is-show:hover {
            background: #bbf7d0;
        }
        .status-pill-btn.is-hide {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }
        .status-pill-btn.is-hide:hover {
            background: #fecaca;
        }
        .status-pill-btn:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        /* Filter Pills */
        .level-filter-pills {
            display: inline-flex;
            background: #f1f5f9;
            border-radius: 8px;
            padding: 3px;
            gap: 2px;
        }
        .level-filter-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.3rem 0.65rem;
            border-radius: 6px;
            cursor: pointer;
            white-space: nowrap;
        }
        .level-filter-btn.active {
            background: #fff;
            color: #0b53a1;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
        }

        /* Table Highlight */
        .desc-table tbody tr.is-editing {
            background-color: #eff6ff !important;
        }
        .desc-table tbody tr.is-editing td:first-child {
            box-shadow: inset 3px 0 0 #0b53a1;
        }
        .desc-table th {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 700;
            white-space: nowrap;
            border-bottom-width: 1px;
        }
        .desc-table td {
            vertical-align: middle;
        }
        .desc-preview-cell {
            max-width: 240px;
            font-size: 0.8rem;
        }

        /* Toast */
        .pm-toast {
            position: fixed;
            bottom: 22px;
            right: 22px;
            z-index: 1080;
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
        .pm-toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        @media (max-width: 991.98px) {
            .preview-card { position: static; }
        }
        @media (max-width: 575.98px) {
            .desc-card-header, .desc-card-body { padding: 0.9rem; }
            .active-cat-bar { padding: 0.85rem; }
            .save-bar .btn { width: 100%; }
            .mega-mock-grid { grid-template-columns: repeat(2, 1fr); }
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

                <!-- Page Header -->
                <div class="desc-page-header">
                    <div>
                        <nav class="desc-breadcrumb" aria-label="breadcrumb">
                            <a href="dashboard.php">Dashboard</a>
                            <span class="mx-1 text-muted">/</span>
                            <span class="text-muted">Inner Pages Menu</span>
                            <span class="mx-1 text-muted">/</span>
                            <span class="text-primary fw-semibold">Descriptions</span>
                        </nav>
                        <h2 class="h3 mb-1">
                            <i class="fas fa-align-left text-primary me-2"></i>Menu Descriptions
                        </h2>
                        <p class="text-muted mb-0">
                            Short text banner shown inside Desktop Mega Menu dropdowns and Mobile Sidebar drawer.
                        </p>
                    </div>
                </div>

                <!-- Module Nav Pills -->
                <div class="module-nav-pills mb-3">
                    <a href="add-top-icon.php" class="module-nav-link">
                        <i class="fas fa-star text-warning"></i> Top Icons
                    </a>
                    <a href="add-menu-page.php" class="module-nav-link">
                        <i class="fas fa-file-alt text-info"></i> Mega Menu
                    </a>
                    <a href="header-menu-design.php" class="module-nav-link">
                        <i class="fas fa-palette text-primary"></i> Menu Style
                    </a>
                    <a href="category-menu-description.php" class="module-nav-link active">
                        <i class="fas fa-align-left"></i> Descriptions
                    </a>
                    <a href="header-search-settings.php" class="module-nav-link">
                        <i class="fas fa-search text-success"></i> Search Text
                    </a>
                    <a href="header-menu-list.php" class="module-nav-link">
                        <i class="fas fa-layer-group text-secondary"></i> All Links
                    </a>
                    <a href="header-settings.php" class="module-nav-link">
                        <i class="fas fa-sliders-h text-dark"></i> Page Rules
                    </a>
                </div>

                <!-- KPI Strip -->
                <div class="row g-3 mb-3">
                    <div class="col-6 col-xl-3">
                        <div class="desc-kpi-card">
                            <div class="desc-kpi-icon bg-primary-subtle text-primary">
                                <i class="fas fa-folder"></i>
                            </div>
                            <div>
                                <div class="desc-kpi-label">Total Categories</div>
                                <div class="desc-kpi-value"><?php echo count($allCategories); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="desc-kpi-card">
                            <div class="desc-kpi-icon bg-info-subtle text-info">
                                <i class="fas fa-desktop"></i>
                            </div>
                            <div>
                                <div class="desc-kpi-label">Desktop Live</div>
                                <div class="desc-kpi-value" id="kpiDeskLive"><?php echo $deskDescActiveCount; ?><span class="fs-6 text-muted fw-normal"> / <?php echo $deskDescFilledCount; ?></span></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="desc-kpi-card">
                            <div class="desc-kpi-icon bg-success-subtle text-success">
                                <i class="fas fa-mobile-screen"></i>
                            </div>
                            <div>
                                <div class="desc-kpi-label">Mobile Live</div>
                                <div class="desc-kpi-value" id="kpiMobLive"><?php echo $mobDescActiveCount; ?><span class="fs-6 text-muted fw-normal"> / <?php echo $mobDescFilledCount; ?></span></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="desc-kpi-card">
                            <div class="desc-kpi-icon bg-warning-subtle text-warning">
                                <i class="fas fa-layer-group"></i>
                            </div>
                            <div>
                                <div class="desc-kpi-label">Main Menus (L1)</div>
                                <div class="desc-kpi-value"><?php echo count($level1Categories); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feedback Alerts -->
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Step 1: Category Picker -->
                <div class="desc-card">
                    <div class="desc-card-header">
                        <h4 class="desc-card-title">
                            <i class="fas fa-folder-open text-primary"></i>
                            Select Category
                        </h4>
                        <?php if ($selected): ?>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                Editing: <?php echo htmlspecialchars($selected['name']); ?> (L<?php echo (int)$selected['level']; ?>)
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="desc-card-body">
                        <div class="row g-3 align-items-end mb-3">
                            <div class="col-md-8 col-lg-7">
                                <label class="form-label" for="catSelectDropdown">Jump to any category (Level 1 / 2 / 3)</label>
                                <select id="catSelectDropdown" class="form-select" onchange="if(this.value) location.href='category-menu-description.php?category_id='+this.value">
                                    <option value="">— Choose a category —</option>
                                    <?php foreach ($allCategories as $c): ?>
                                        <option value="<?php echo (int)$c['id']; ?>" <?php echo ($selectedId === (int)$c['id']) ? 'selected' : ''; ?>>
                                            [L<?php echo (int)$c['level']; ?>] <?php echo htmlspecialchars($c['name']); ?><?php echo !empty($c['parent_name']) ? ' — ' . htmlspecialchars($c['parent_name']) : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 col-lg-5">
                                <div class="d-flex align-items-center gap-2 text-muted small bg-light border rounded px-3 py-2">
                                    <i class="fas fa-lightbulb text-warning flex-shrink-0"></i>
                                    <span>Quick-pick a main menu pill below or filter the full table.</span>
                                </div>
                            </div>
                        </div>

                        <div class="cat-chip-strip">
                            <?php foreach ($level1Categories as $c):
                                $isSelected = ($selectedId === (int)$c['id']);
                                $cImg = descThumbUrl($c['desktop_image'] ?: ($c['image'] ?? ''));
                            ?>
                                <a href="category-menu-description.php?category_id=<?php echo (int)$c['id']; ?>" class="cat-chip <?php echo $isSelected ? 'active' : ''; ?>">
                                    <?php if ($cImg !== ''): ?>
                                        <img src="<?php echo htmlspecialchars($cImg); ?>" class="cat-chip-thumb" alt="" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                        <span class="cat-chip-fallback" style="display:none;"><i class="fas fa-folder"></i></span>
                                    <?php else: ?>
                                        <span class="cat-chip-fallback"><i class="fas fa-folder"></i></span>
                                    <?php endif; ?>
                                    <span><?php echo htmlspecialchars($c['name']); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <?php if ($selected): ?>

                <!-- Selected Category Hero Bar -->
                <div class="active-cat-bar">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <?php if ($selectedThumb !== ''): ?>
                            <img src="<?php echo htmlspecialchars($selectedThumb); ?>" class="active-cat-avatar" alt="<?php echo htmlspecialchars($selected['name']); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                            <span class="active-cat-avatar-ph" style="display:none;"><i class="fas fa-folder"></i></span>
                        <?php else: ?>
                            <span class="active-cat-avatar-ph"><i class="fas fa-folder"></i></span>
                        <?php endif; ?>
                        <div class="min-w-0" style="min-width: 0; flex: 1 1 220px;">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h4 class="mb-0 fw-bold text-white"><?php echo htmlspecialchars($selected['desktop_menu_title'] ?: $selected['name']); ?></h4>
                                <span class="badge bg-white text-primary fw-semibold">Level <?php echo (int)$selected['level']; ?></span>
                                <span class="badge bg-light text-dark bg-opacity-75">#<?php echo (int)$selected['id']; ?></span>
                            </div>
                            <div class="small text-white-50 d-flex flex-wrap align-items-center gap-2">
                                <span>Route: <code class="text-white">/<?php echo htmlspecialchars($selected['slug']); ?></code></span>
                                <span>&bull; Desktop: <strong class="text-white"><?php echo strtoupper($selectedDeskStatus); ?></strong></span>
                                <span>&bull; Mobile: <strong class="text-white"><?php echo strtoupper($selectedMobStatus); ?></strong></span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <?php if ($prevCat): ?>
                            <a href="category-menu-description.php?category_id=<?php echo (int)$prevCat['id']; ?>" class="stepper-btn" title="<?php echo htmlspecialchars($prevCat['name']); ?>">
                                <i class="fas fa-chevron-left"></i> Prev
                            </a>
                        <?php endif; ?>
                        <?php if ($nextCat): ?>
                            <a href="category-menu-description.php?category_id=<?php echo (int)$nextCat['id']; ?>" class="stepper-btn" title="<?php echo htmlspecialchars($nextCat['name']); ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Editor & Live Preview -->
                <form method="POST" id="descForm">
                    <input type="hidden" name="category_id" value="<?php echo (int)$selectedId; ?>">
                    <input type="hidden" name="save_description" value="1">

                    <div class="row g-3 g-lg-4 mb-4">
                        <!-- Left: Editor -->
                        <div class="col-lg-7">
                            <div class="device-tabs">
                                <button type="button" class="device-tab-btn active desktop" id="segDeskBtn" onclick="switchDescTab('desktop')">
                                    <i class="fas fa-desktop"></i>
                                    <span>Desktop Mega Menu</span>
                                </button>
                                <button type="button" class="device-tab-btn" id="segMobBtn" onclick="switchDescTab('mobile')">
                                    <i class="fas fa-mobile-screen"></i>
                                    <span>Mobile Sidebar Drawer</span>
                                </button>
                            </div>

                            <!-- Desktop Panel -->
                            <div id="desktopDescPanel">
                                <div class="desc-card editor-card-desktop">
                                    <div class="desc-card-header">
                                        <h5 class="desc-card-title">
                                            <i class="fas fa-desktop text-primary"></i>
                                            Desktop Menu Description
                                        </h5>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Mega Menu Banner</span>
                                    </div>
                                    <div class="desc-card-body">
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label mb-0" for="desktop_menu_desc">Description / Tagline Text</label>
                                                <span class="char-counter" id="deskCharCount"><?php echo mb_strlen($selectedDeskDesc); ?> chars</span>
                                            </div>
                                            <textarea class="form-control desc-textarea"
                                                      id="desktop_menu_desc"
                                                      name="desktop_menu_desc"
                                                      placeholder="e.g. Premium customizable corporate gifts, bulk branded stationery, and fast delivery across India."
                                                      oninput="updateLiveDescPreview()"><?php echo htmlspecialchars($selectedDeskDesc); ?></textarea>
                                            <small class="text-muted d-block mt-1">
                                                Shown as a subtle highlight strip at the top of the Desktop Mega Menu dropdown.
                                            </small>
                                        </div>

                                        <div class="row g-3 align-items-end">
                                            <div class="col-sm-6">
                                                <label class="form-label">Display Status</label>
                                                <div class="btn-group w-100" role="group">
                                                    <input type="radio" class="btn-check" name="desktop_menu_desc_status" id="desk_desc_show" value="show"
                                                           <?php echo $selectedDeskStatus === 'show' ? 'checked' : ''; ?>
                                                           onchange="updateLiveDescPreview()">
                                                    <label class="btn btn-outline-success fw-semibold" for="desk_desc_show">
                                                        <i class="fas fa-eye me-1"></i> Show
                                                    </label>

                                                    <input type="radio" class="btn-check" name="desktop_menu_desc_status" id="desk_desc_hide" value="hide"
                                                           <?php echo $selectedDeskStatus === 'hide' ? 'checked' : ''; ?>
                                                           onchange="updateLiveDescPreview()">
                                                    <label class="btn btn-outline-danger fw-semibold" for="desk_desc_hide">
                                                        <i class="fas fa-eye-slash me-1"></i> Hide
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-outline-secondary flex-grow-1" onclick="copyCatalogDesc('desktop')">
                                                        <i class="fas fa-copy me-1"></i> Use Catalog Desc
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger" title="Clear text" onclick="clearDesc('desktop')">
                                                        <i class="fas fa-eraser"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Mobile Panel -->
                            <div id="mobileDescPanel" style="display: none;">
                                <div class="desc-card editor-card-mobile">
                                    <div class="desc-card-header">
                                        <h5 class="desc-card-title">
                                            <i class="fas fa-mobile-screen text-success"></i>
                                            Mobile Drawer Description
                                        </h5>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Sidebar Subtitle</span>
                                    </div>
                                    <div class="desc-card-body">
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label mb-0" for="mobile_menu_desc">Compact Subtitle Text</label>
                                                <span class="char-counter" id="mobCharCount"><?php echo mb_strlen($selectedMobDesc); ?> chars</span>
                                            </div>
                                            <textarea class="form-control desc-textarea"
                                                      id="mobile_menu_desc"
                                                      name="mobile_menu_desc"
                                                      placeholder="e.g. Custom apparel, mugs & fast corporate gifting."
                                                      oninput="updateLiveDescPreview()"><?php echo htmlspecialchars($selectedMobDesc); ?></textarea>
                                            <small class="text-muted d-block mt-1">
                                                Shown as a single-line subtitle under the category name in the Mobile Sidebar Drawer.
                                            </small>
                                        </div>

                                        <div class="row g-3 align-items-end">
                                            <div class="col-sm-6">
                                                <label class="form-label">Display Status</label>
                                                <div class="btn-group w-100" role="group">
                                                    <input type="radio" class="btn-check" name="mobile_menu_desc_status" id="mob_desc_show" value="show"
                                                           <?php echo $selectedMobStatus === 'show' ? 'checked' : ''; ?>
                                                           onchange="updateLiveDescPreview()">
                                                    <label class="btn btn-outline-success fw-semibold" for="mob_desc_show">
                                                        <i class="fas fa-eye me-1"></i> Show
                                                    </label>

                                                    <input type="radio" class="btn-check" name="mobile_menu_desc_status" id="mob_desc_hide" value="hide"
                                                           <?php echo $selectedMobStatus === 'hide' ? 'checked' : ''; ?>
                                                           onchange="updateLiveDescPreview()">
                                                    <label class="btn btn-outline-danger fw-semibold" for="mob_desc_hide">
                                                        <i class="fas fa-eye-slash me-1"></i> Hide
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-outline-secondary flex-grow-1" onclick="copyCatalogDesc('mobile')">
                                                        <i class="fas fa-copy me-1"></i> Use Catalog Desc
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger" title="Clear text" onclick="clearDesc('mobile')">
                                                        <i class="fas fa-eraser"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Save Bar -->
                            <div class="save-bar">
                                <span class="text-muted small">
                                    <i class="fas fa-shield-halved text-success me-1"></i>
                                    Only updates menu descriptions — products stay safe.
                                </span>
                                <button type="submit" class="btn btn-primary px-4 fw-semibold flex-shrink-0">
                                    <i class="fas fa-save me-1"></i> Save Description
                                </button>
                            </div>
                        </div>

                        <!-- Right: Live Preview -->
                        <div class="col-lg-5">
                            <div class="preview-card">
                                <div class="preview-card-top">
                                    <span><i class="fas fa-eye text-warning me-1"></i> Live Storefront Preview</span>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-outline-light active py-1 px-2" id="btnDeskPrv" onclick="switchPreview('desktop')">Desktop</button>
                                        <button type="button" class="btn btn-outline-light py-1 px-2" id="btnMobPrv" onclick="switchPreview('mobile')">Mobile</button>
                                    </div>
                                </div>
                                <div class="preview-stage">
                                    <!-- Desktop Mega Menu Mock -->
                                    <div id="prvDeskWrap">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="small fw-semibold text-muted text-uppercase">Mega Menu Dropdown</span>
                                            <span class="badge <?php echo $selectedDeskStatus === 'show' ? 'bg-success' : 'bg-danger'; ?>" id="deskStatusPrvBadge">
                                                <?php echo $selectedDeskStatus === 'show' ? 'SHOW' : 'HIDDEN'; ?>
                                            </span>
                                        </div>
                                        <div class="mega-mock">
                                            <div class="mega-mock-nav">
                                                <span><?php echo htmlspecialchars($selected['desktop_menu_title'] ?: $selected['name']); ?> <i class="fas fa-chevron-down ms-1" style="font-size:10px;"></i></span>
                                            </div>
                                            <div class="mega-mock-desc <?php echo $selectedDeskStatus === 'hide' ? 'is-hidden' : ''; ?>" id="liveDeskDescWrap">
                                                <span id="liveDeskDescText"><?php echo htmlspecialchars($selectedDeskDesc !== '' ? $selectedDeskDesc : 'No desktop description entered yet — banner stays hidden until you add text.'); ?></span>
                                            </div>
                                            <div class="mega-mock-grid">
                                                <div><strong class="text-dark d-block mb-1">Subcategory 1</strong>Link A<br>Link B</div>
                                                <div><strong class="text-dark d-block mb-1">Subcategory 2</strong>Link C<br>Link D</div>
                                                <div class="bg-light rounded d-flex align-items-center justify-content-center text-center p-2 border border-dashed" style="font-size:10px;">
                                                    Showcase<br>Banner
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Mobile Drawer Mock -->
                                    <div id="prvMobWrap" style="display: none;">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="small fw-semibold text-muted text-uppercase">Mobile Sidebar Drawer</span>
                                            <span class="badge <?php echo $selectedMobStatus === 'show' ? 'bg-success' : 'bg-danger'; ?>" id="mobStatusPrvBadge">
                                                <?php echo $selectedMobStatus === 'show' ? 'SHOW' : 'HIDDEN'; ?>
                                            </span>
                                        </div>
                                        <div class="mob-mock">
                                            <div class="mob-mock-header">
                                                <i class="fas fa-bars me-2"></i> Menu
                                            </div>
                                            <div class="mob-mock-row">
                                                <span class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:34px;height:34px;">
                                                    <i class="fas fa-folder text-primary" style="font-size:13px;"></i>
                                                </span>
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="fw-semibold text-dark text-truncate" style="font-size:0.86rem;"><?php echo htmlspecialchars($selected['mobile_sidebar_title'] ?: ($selected['mobile_topbar_title'] ?: $selected['name'])); ?></div>
                                                    <div class="mob-mock-desc text-truncate <?php echo $selectedMobStatus === 'hide' ? 'is-hidden' : ''; ?>" id="liveMobDescText">
                                                        <?php echo htmlspecialchars($selectedMobDesc !== '' ? $selectedMobDesc : 'No mobile description entered yet.'); ?>
                                                    </div>
                                                </div>
                                                <i class="fas fa-plus text-muted" style="font-size:12px;"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <?php endif; ?>

                <!-- All Categories Table -->
                <div class="desc-card mb-0">
                    <div class="desc-card-header">
                        <div>
                            <h4 class="desc-card-title">
                                <i class="fas fa-table text-primary"></i>
                                All Categories Overview
                            </h4>
                            <small class="text-muted">Showing <span id="visibleRowCount"><?php echo count($allCategories); ?></span> of <?php echo count($allCategories); ?> categories</small>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="level-filter-pills" role="group" aria-label="Filter by level">
                                <button type="button" class="level-filter-btn active" data-filter="all" onclick="setTableFilter('all', this)">All</button>
                                <button type="button" class="level-filter-btn" data-filter="1" onclick="setTableFilter('1', this)">L1</button>
                                <button type="button" class="level-filter-btn" data-filter="2" onclick="setTableFilter('2', this)">L2</button>
                                <button type="button" class="level-filter-btn" data-filter="3" onclick="setTableFilter('3', this)">L3</button>
                                <button type="button" class="level-filter-btn" data-filter="configured" onclick="setTableFilter('configured', this)">Has Text</button>
                            </div>
                            <div class="input-group input-group-sm" style="width: 240px;">
                                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                                <input type="search" id="filterInput" class="form-control border-start-0" placeholder="Search category or parent..." oninput="filterTable()">
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover desc-table mb-0" id="descTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Category</th>
                                    <th style="width: 72px;">Level</th>
                                    <th>Desktop Text</th>
                                    <th style="width: 110px;">Desktop</th>
                                    <th>Mobile Text</th>
                                    <th style="width: 110px;">Mobile</th>
                                    <th style="width: 90px;" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allCategories as $item):
                                    $deskHas = !empty($item['desktop_menu_desc']);
                                    $mobHas = !empty($item['mobile_menu_desc']);
                                    $isDeskShow = ($item['desktop_menu_desc_status'] ?? 'show') === 'show';
                                    $isMobShow = ($item['mobile_menu_desc_status'] ?? 'show') === 'show';
                                    $isEditing = ($selected && (int)$selected['id'] === (int)$item['id']);
                                    $searchBlob = strtolower(trim($item['name'] . ' ' . ($item['parent_name'] ?? '')));
                                ?>
                                    <tr class="desc-row <?php echo $isEditing ? 'is-editing' : ''; ?>"
                                        data-name="<?php echo htmlspecialchars($searchBlob); ?>"
                                        data-level="<?php echo (int)$item['level']; ?>"
                                        data-configured="<?php echo ($deskHas || $mobHas) ? '1' : '0'; ?>"
                                        data-desk-has="<?php echo $deskHas ? '1' : '0'; ?>"
                                        data-mob-has="<?php echo $mobHas ? '1' : '0'; ?>">
                                        <td>
                                            <a href="category-menu-description.php?category_id=<?php echo (int)$item['id']; ?>" class="fw-semibold text-dark text-decoration-none">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </a>
                                            <?php if (!empty($item['parent_name'])): ?>
                                                <small class="text-muted d-block">&lsaquo; <?php echo htmlspecialchars($item['parent_name']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">L<?php echo (int)$item['level']; ?></span>
                                        </td>
                                        <td class="desc-preview-cell">
                                            <?php if ($deskHas): ?>
                                                <span class="text-dark" title="<?php echo htmlspecialchars($item['desktop_menu_desc']); ?>"><?php echo htmlspecialchars(mb_strimwidth($item['desktop_menu_desc'], 0, 52, '…')); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted fst-italic">Not set</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button type="button"
                                                    class="status-pill-btn <?php echo $isDeskShow ? 'is-show' : 'is-hide'; ?>"
                                                    data-device="desktop"
                                                    data-has="<?php echo $deskHas ? '1' : '0'; ?>"
                                                    onclick="toggleDescStatusAjax(<?php echo (int)$item['id']; ?>, 'desktop', '<?php echo $isDeskShow ? 'hide' : 'show'; ?>', this)">
                                                <i class="fas <?php echo $isDeskShow ? 'fa-eye' : 'fa-eye-slash'; ?>"></i>
                                                <span><?php echo $isDeskShow ? 'Show' : 'Hide'; ?></span>
                                            </button>
                                        </td>
                                        <td class="desc-preview-cell">
                                            <?php if ($mobHas): ?>
                                                <span class="text-dark" title="<?php echo htmlspecialchars($item['mobile_menu_desc']); ?>"><?php echo htmlspecialchars(mb_strimwidth($item['mobile_menu_desc'], 0, 52, '…')); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted fst-italic">Not set</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button type="button"
                                                    class="status-pill-btn <?php echo $isMobShow ? 'is-show' : 'is-hide'; ?>"
                                                    data-device="mobile"
                                                    data-has="<?php echo $mobHas ? '1' : '0'; ?>"
                                                    onclick="toggleDescStatusAjax(<?php echo (int)$item['id']; ?>, 'mobile', '<?php echo $isMobShow ? 'hide' : 'show'; ?>', this)">
                                                <i class="fas <?php echo $isMobShow ? 'fa-eye' : 'fa-eye-slash'; ?>"></i>
                                                <span><?php echo $isMobShow ? 'Show' : 'Hide'; ?></span>
                                            </button>
                                        </td>
                                        <td class="text-end">
                                            <a href="category-menu-description.php?category_id=<?php echo (int)$item['id']; ?>" class="btn btn-sm <?php echo $isEditing ? 'btn-primary' : 'btn-outline-primary'; ?> text-nowrap">
                                                <i class="fas fa-pen me-1"></i><?php echo $isEditing ? 'Active' : 'Edit'; ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="emptySearchRow" style="display: none;">
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="fas fa-search me-1"></i> No categories match your current filter.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
        <?php include_once "includes/footer.php"; ?>
    </div>
</div>

<div class="pm-toast" id="pmToast"><i class="fas fa-check-circle text-success"></i><span id="pmToastMsg">Saved</span></div>

<script src="js/app.js"></script>
<script>
const CATALOG_DESC = <?php echo json_encode((string)($selected['description'] ?? '')); ?>;
let activeTableFilter = 'all';

function showToast(msg, isError = false) {
    const toast = document.getElementById('pmToast');
    const txt = document.getElementById('pmToastMsg');
    if (!toast || !txt) return;
    toast.querySelector('i').className = isError ? 'fas fa-circle-exclamation text-danger' : 'fas fa-check-circle text-success';
    txt.textContent = msg;
    toast.classList.add('show');
    clearTimeout(window._pmToastTimer);
    window._pmToastTimer = setTimeout(() => toast.classList.remove('show'), 2200);
}

function switchDescTab(tab) {
    const dPanel = document.getElementById('desktopDescPanel');
    const mPanel = document.getElementById('mobileDescPanel');
    if (dPanel) dPanel.style.display = (tab === 'desktop') ? 'block' : 'none';
    if (mPanel) mPanel.style.display = (tab === 'mobile') ? 'block' : 'none';

    const deskBtn = document.getElementById('segDeskBtn');
    const mobBtn = document.getElementById('segMobBtn');
    if (deskBtn) deskBtn.className = 'device-tab-btn' + (tab === 'desktop' ? ' active desktop' : '');
    if (mobBtn) mobBtn.className = 'device-tab-btn' + (tab === 'mobile' ? ' active mobile' : '');

    switchPreview(tab);
}

function switchPreview(mode) {
    const dWrap = document.getElementById('prvDeskWrap');
    const mWrap = document.getElementById('prvMobWrap');
    if (dWrap) dWrap.style.display = (mode === 'desktop') ? 'block' : 'none';
    if (mWrap) mWrap.style.display = (mode === 'mobile') ? 'block' : 'none';

    document.getElementById('btnDeskPrv')?.classList.toggle('active', mode === 'desktop');
    document.getElementById('btnMobPrv')?.classList.toggle('active', mode === 'mobile');
}

function copyCatalogDesc(target) {
    if (!CATALOG_DESC.trim()) {
        showToast('No catalog description found for this category.', true);
        return;
    }
    const el = document.getElementById(target === 'desktop' ? 'desktop_menu_desc' : 'mobile_menu_desc');
    if (el) {
        el.value = CATALOG_DESC.trim();
        updateLiveDescPreview();
        showToast('Copied catalog description to ' + target + '.');
    }
}

function clearDesc(target) {
    const el = document.getElementById(target === 'desktop' ? 'desktop_menu_desc' : 'mobile_menu_desc');
    if (el) {
        el.value = '';
        updateLiveDescPreview();
    }
}

function updateLiveDescPreview() {
    const dVal = document.getElementById('desktop_menu_desc')?.value || '';
    const mVal = document.getElementById('mobile_menu_desc')?.value || '';
    const dTrim = dVal.trim();
    const mTrim = mVal.trim();

    const dCount = document.getElementById('deskCharCount');
    const mCount = document.getElementById('mobCharCount');
    if (dCount) dCount.textContent = dTrim.length + ' chars';
    if (mCount) mCount.textContent = mTrim.length + ' chars';

    const dStatus = document.querySelector('input[name="desktop_menu_desc_status"]:checked')?.value || 'show';
    const mStatus = document.querySelector('input[name="mobile_menu_desc_status"]:checked')?.value || 'show';

    const dText = document.getElementById('liveDeskDescText');
    const dWrap = document.getElementById('liveDeskDescWrap');
    const dBadge = document.getElementById('deskStatusPrvBadge');
    if (dText) {
        dText.textContent = dStatus === 'hide'
            ? 'Hidden on storefront (status set to Hide).'
            : (dTrim || 'No desktop description entered yet — banner stays hidden until you add text.');
    }
    if (dWrap) dWrap.classList.toggle('is-hidden', dStatus === 'hide');
    if (dBadge) {
        dBadge.textContent = dStatus === 'show' ? 'SHOW' : 'HIDDEN';
        dBadge.className = 'badge ' + (dStatus === 'show' ? 'bg-success' : 'bg-danger');
    }

    const mText = document.getElementById('liveMobDescText');
    const mBadge = document.getElementById('mobStatusPrvBadge');
    if (mText) {
        mText.textContent = mStatus === 'hide'
            ? 'Hidden in mobile drawer.'
            : (mTrim || 'No mobile description entered yet.');
        mText.classList.toggle('is-hidden', mStatus === 'hide');
    }
    if (mBadge) {
        mBadge.textContent = mStatus === 'show' ? 'SHOW' : 'HIDDEN';
        mBadge.className = 'badge ' + (mStatus === 'show' ? 'bg-success' : 'bg-danger');
    }
}

function toggleDescStatusAjax(id, device, newStatus, btn) {
    const formData = new FormData();
    formData.append('action', 'toggle_desc_status');
    formData.append('id', id);
    formData.append('device', device);
    formData.append('status', newStatus);

    btn.disabled = true;
    fetch('category-menu-description.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.success) {
            const isShow = data.status === 'show';
            btn.className = 'status-pill-btn ' + (isShow ? 'is-show' : 'is-hide');
            btn.innerHTML = `<i class="fas ${isShow ? 'fa-eye' : 'fa-eye-slash'}"></i> <span>${isShow ? 'Show' : 'Hide'}</span>`;
            btn.setAttribute('onclick', `toggleDescStatusAjax(${id}, '${device}', '${isShow ? 'hide' : 'show'}', this)`);

            if (btn.getAttribute('data-has') === '1') {
                const kpiEl = document.getElementById(device === 'desktop' ? 'kpiDeskLive' : 'kpiMobLive');
                if (kpiEl && kpiEl.firstChild) {
                    const current = parseInt(kpiEl.firstChild.nodeValue, 10) || 0;
                    kpiEl.firstChild.nodeValue = String(Math.max(0, current + (isShow ? 1 : -1)));
                }
            }
            showToast((device === 'desktop' ? 'Desktop' : 'Mobile') + ' description set to ' + (isShow ? 'SHOW' : 'HIDE'));
        } else {
            showToast(data.error || 'Failed to update status', true);
        }
    })
    .catch(() => {
        btn.disabled = false;
        showToast('Server request failed.', true);
    });
}

function setTableFilter(filter, el) {
    activeTableFilter = filter;
    document.querySelectorAll('.level-filter-btn').forEach(b => b.classList.remove('active'));
    if (el) el.classList.add('active');
    filterTable();
}

function filterTable() {
    const q = (document.getElementById('filterInput')?.value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#descTable tbody tr.desc-row');
    let visible = 0;

    rows.forEach(r => {
        const name = r.getAttribute('data-name') || '';
        const level = r.getAttribute('data-level') || '';
        const configured = r.getAttribute('data-configured') === '1';

        const matchesSearch = !q || name.includes(q);
        const matchesFilter = activeTableFilter === 'all'
            || (activeTableFilter === 'configured' && configured)
            || activeTableFilter === level;

        const show = matchesSearch && matchesFilter;
        r.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    const countEl = document.getElementById('visibleRowCount');
    if (countEl) countEl.textContent = String(visible);
    const emptyEl = document.getElementById('emptySearchRow');
    if (emptyEl) emptyEl.style.display = visible === 0 ? '' : 'none';
}

document.addEventListener('DOMContentLoaded', updateLiveDescPreview);
</script>
</body>
</html>
