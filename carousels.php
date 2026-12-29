<?php
/**
 * All Carousels — Printmont Admin
 *
 * Displays BOTH:
 *  1. Custom Carousels (`carousels` table, synced to `home_sections` & other pages)
 *  2. Existing Built-in Home Carousels (`home_sections` table: product_carousel,
 *     multi_row_carousel, category_slide_row, banner_category_slider)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/includes/carousel-helpers.php';

$database = new Database();
$db = $database->getConnection();
$auth = new AuthController($db);

if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$message = $_SESSION['success_message'] ?? '';
$error = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle Delete Custom Carousel
if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    $delId = (int)$_GET['id'];
    $delStmt = $db->prepare("DELETE FROM carousels WHERE id = ?");
    $delStmt->bind_param('i', $delId);
    if ($delStmt->execute()) {
        deleteCarouselHomeSections($db, $delId);
        $message = "Carousel #$delId deleted and removed from Home Page layout!";
    } else {
        $error = "Failed to delete carousel: " . $delStmt->error;
    }
    $delStmt->close();
}

// Handle Toggle Custom Carousel Status (synced to home_sections)
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && !empty($_GET['id'])) {
    $toggleId = (int)$_GET['id'];
    $tStmt = $db->prepare("UPDATE carousels SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
    $tStmt->bind_param('i', $toggleId);
    if ($tStmt->execute()) {
        syncCarouselToHomeSections($db, $toggleId);
        $message = "Carousel #$toggleId status updated & synced!";
    }
    $tStmt->close();
}

// Handle Toggle Built-in Home Section Carousel / Category Grid Status
if (isset($_GET['action']) && $_GET['action'] === 'toggle_home_section' && !empty($_GET['id'])) {
    $hsId = (int)$_GET['id'];
    $tStmt = $db->prepare("UPDATE home_sections SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ? AND section_type IN ('product_carousel', 'multi_row_carousel', 'category_slide_row', 'banner_category_slider', 'compact_grid', 'compact_category_grid')");
    $tStmt->bind_param('i', $hsId);
    if ($tStmt->execute()) {
        $message = "Built-in Home Carousel #$hsId status updated!";
    }
    $tStmt->close();
}

// Fetch Custom Carousels
$query = "SELECT c.*,
    cat_desk.name as desktop_category_name,
    cat_mob.name as mobile_category_name,
    hs_d.display_order as synced_desktop_order,
    hs_m.display_order as synced_mobile_order,
    hs_d.label as desk_anchor_label,
    (SELECT COUNT(*) FROM home_products hp WHERE hp.desktop_home_carousel_id = c.id OR hp.home_carousel_id = c.id) as product_count
FROM carousels c
LEFT JOIN categories cat_desk ON c.desktop_home_category_id = cat_desk.id
LEFT JOIN categories cat_mob ON c.mobile_home_category_id = cat_mob.id
LEFT JOIN home_sections hs_d ON c.home_section_desktop_id = hs_d.id
LEFT JOIN home_sections hs_m ON c.home_section_mobile_id = hs_m.id
ORDER BY COALESCE(hs_d.display_order, c.desktop_sort_order) ASC, c.id DESC";
$carousels = [];
$res = $db->query($query);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $pickedP = count(pmParseIntCsv($row['product_ids'] ?? ''));
        $pickedC = count(pmParseIntCsv($row['category_ids'] ?? ''));
        $row['picked_count'] = ($row['carousel_type'] ?? 'product') === 'category'
            ? $pickedC
            : ($pickedP + (int)($row['product_count'] ?? 0));
        $carousels[] = $row;
    }
}

// Fetch Existing Built-in Home Carousels & Category Grids from `home_sections`
$homeCarousels = [];
$hcRes = $db->query("SELECT id, page_target, section_key, section_type, label, api_action, category_ids, sub_category_ids, product_limit, display_order, status
    FROM home_sections
    WHERE section_type IN ('product_carousel', 'multi_row_carousel', 'category_slide_row', 'banner_category_slider', 'compact_grid', 'compact_category_grid')
    ORDER BY page_target ASC, display_order ASC, id ASC");
if ($hcRes) {
    while ($hr = $hcRes->fetch_assoc()) {
        $homeCarousels[] = $hr;
    }
}

// Build combined stats
$customCount = count($carousels);
$builtinCount = count($homeCarousels);
$activeDesktop = 0;
$activeMobile = 0;
foreach ($carousels as $c) {
    if (($c['status'] ?? '') === 'active' && ($c['desktop_status'] ?? '') === 'active') $activeDesktop++;
    if (($c['status'] ?? '') === 'active' && ($c['mobile_status'] ?? '') === 'active') $activeMobile++;
}
foreach ($homeCarousels as $h) {
    if (($h['status'] ?? '') === 'active') {
        if ($h['page_target'] === 'desktop') $activeDesktop++;
        else $activeMobile++;
    }
}
$totalAll = $customCount + $builtinCount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>All Carousels | Printmont Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { opacity: 1 !important; font-family: 'Inter', sans-serif; background: #f4f6f9; color: #1e293b; }
        .badge-design {
            font-size: 10.5px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 4px;
            background: #e0f2fe;
            color: #0369a1;
            display: inline-block;
        }
        .status-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
        }
        .status-badge.active { background-color: #dcfce7; color: #15803d; }
        .status-badge.inactive { background-color: #fee2e2; color: #b91c1c; }
        .stat-card {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            padding: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .filter-pill-bar {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .filter-pill {
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #475569;
            font-size: 12.5px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .filter-pill:hover { border-color: #0b53a1; color: #0b53a1; }
        .filter-pill.active { background: #0b53a1; border-color: #0b53a1; color: #fff; }
        .source-badge-custom { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
        .source-badge-builtin { background: #ecfeff; color: #0e7490; border: 1px solid #cffafe; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include_once "includes/side-navbar.php"; ?>
        <div class="main">
            <?php include_once "includes/top-navbar.php"; ?>

            <main class="content">
                <div class="container-fluid p-0">

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h1 class="h3 fw-bold mb-1">All Carousels</h1>
                            <p class="text-muted small mb-0">Manage both Custom Carousels and existing Built-in Home Page Carousels across Desktop &amp; Mobile.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="add-carousel.php?type=product" class="btn btn-primary btn-sm px-3">
                                <i class="fas fa-plus me-1"></i> Add Product Carousel
                            </a>
                            <a href="add-carousel.php?type=category" class="btn btn-outline-primary btn-sm px-3">
                                <i class="fas fa-folder-plus me-1"></i> Add Category Carousel
                            </a>
                            <a href="add-carousel.php?type=product&target=dashboard" class="btn btn-outline-secondary btn-sm px-3">
                                <i class="fas fa-tachometer-alt me-1"></i> User Dashboard
                            </a>
                        </div>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- KPI Stats Row -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-xl-3">
                            <div class="stat-card d-flex align-items-center gap-3">
                                <div class="p-3 bg-primary bg-opacity-10 rounded text-primary fs-4"><i class="fas fa-layer-group"></i></div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?php echo $totalAll; ?></h4>
                                    <div class="text-muted small">Total Carousels</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-xl-3">
                            <div class="stat-card d-flex align-items-center gap-3">
                                <div class="p-3 rounded fs-4" style="background:#ede9fe;color:#6d28d9;"><i class="fas fa-sliders-h"></i></div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?php echo $customCount; ?></h4>
                                    <div class="text-muted small">Custom Created</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-xl-3">
                            <div class="stat-card d-flex align-items-center gap-3">
                                <div class="p-3 bg-success bg-opacity-10 rounded text-success fs-4"><i class="fas fa-desktop"></i></div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?php echo $activeDesktop; ?></h4>
                                    <div class="text-muted small">Active Desktop</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-xl-3">
                            <div class="stat-card d-flex align-items-center gap-3">
                                <div class="p-3 bg-info bg-opacity-10 rounded text-info fs-4"><i class="fas fa-mobile-alt"></i></div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?php echo $activeMobile; ?></h4>
                                    <div class="text-muted small">Active Mobile</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Bar -->
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="filter-pill-bar" id="carouselFilterBar">
                                <button type="button" class="filter-pill active" data-filter="all">All (<?php echo $totalAll; ?>)</button>
                                <button type="button" class="filter-pill" data-filter="custom">Custom (<?php echo $customCount; ?>)</button>
                                <button type="button" class="filter-pill" data-filter="builtin">Built-in Home (<?php echo $builtinCount; ?>)</button>
                                <button type="button" class="filter-pill" data-filter="desktop">Desktop</button>
                                <button type="button" class="filter-pill" data-filter="mobile">Mobile</button>
                            </div>
                            <input type="text" id="carouselSearchBox" class="form-control form-control-sm" style="max-width: 260px;" placeholder="Search by title, slug or API...">
                        </div>
                    </div>

                    <!-- Unified Carousels Table -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                            <h5 class="card-title mb-0 fw-bold">All Active &amp; Configured Carousels</h5>
                            <span class="badge bg-light text-dark border" id="visibleRowBadge"><?php echo $totalAll; ?> shown</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="allCarouselsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 65px;">ID</th>
                                            <th>Carousel Title &amp; Source</th>
                                            <th>Device / Layout</th>
                                            <th>Items / API</th>
                                            <th>Order</th>
                                            <th>Status</th>
                                            <th class="text-end" style="width: 130px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($carousels as $c):
                                            $deskOrder = $c['synced_desktop_order'] !== null ? (int)$c['synced_desktop_order'] : (int)$c['desktop_sort_order'];
                                            $mobOrder  = $c['synced_mobile_order'] !== null ? (int)$c['synced_mobile_order'] : (int)$c['mobile_sort_order'];
                                            $searchBlob = strtolower($c['title'] . ' ' . $c['slug'] . ' ' . ($c['carousel_type'] ?? '') . ' custom ' . ($c['target_page'] ?? ''));
                                            $hasDesk = ($c['desktop_status'] ?? 'active') === 'active';
                                            $hasMob  = ($c['mobile_status'] ?? 'active') === 'active';
                                        ?>
                                            <tr class="carousel-row"
                                                data-source="custom"
                                                data-desktop="<?php echo $hasDesk ? '1' : '0'; ?>"
                                                data-mobile="<?php echo $hasMob ? '1' : '0'; ?>"
                                                data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                                                <td><span class="text-muted fw-bold">#<?php echo (int)$c['id']; ?></span></td>
                                                <td>
                                                    <div class="fw-bold text-dark d-flex align-items-center gap-1 flex-wrap mb-1">
                                                        <span><?php echo htmlspecialchars($c['title']); ?></span>
                                                        <span class="badge source-badge-custom" style="font-size:10px;">Custom</span>
                                                        <span class="badge <?php echo ($c['carousel_type'] ?? 'product') === 'category' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-primary-subtle text-primary'; ?> border" style="font-size:10px;">
                                                            <?php echo ($c['carousel_type'] ?? 'product') === 'category' ? 'Category' : 'Products'; ?>
                                                        </span>
                                                        <?php if (!empty($c['desktop_anchor_type'])): ?>
                                                            <span class="badge bg-info-subtle text-info-emphasis border" style="font-size:10px;">
                                                                <i class="fas fa-arrows-alt-v fa-xs"></i> <?php echo ucfirst($c['desktop_anchor_position'] ?? 'after'); ?> <?php echo htmlspecialchars($c['desktop_anchor_type']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <small class="text-muted">slug: <?php echo htmlspecialchars($c['slug']); ?> &middot; target: <?php echo htmlspecialchars(str_replace('_', ' ', $c['target_page'] ?? 'home')); ?></small>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-wrap gap-1 mb-1">
                                                        <span class="badge-design">D: <?php echo strtoupper($c['desktop_home_design'] ?: 'DESIGN-1'); ?></span>
                                                        <span class="badge <?php echo $hasDesk ? 'bg-success' : 'bg-secondary'; ?>" style="font-size:10px;">Desk <?php echo $hasDesk ? 'ON' : 'OFF'; ?></span>
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-1">
                                                        <span class="badge-design">M: <?php echo strtoupper($c['mobile_home_design'] ?: 'DESIGN-1'); ?></span>
                                                        <span class="badge bg-light text-dark border" style="font-size:10px;">Fmt <?php echo htmlspecialchars($c['mobile_carousel_format'] ?? '2.5'); ?></span>
                                                        <span class="badge <?php echo $hasMob ? 'bg-success' : 'bg-secondary'; ?>" style="font-size:10px;">Mob <?php echo $hasMob ? 'ON' : 'OFF'; ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary rounded-pill">
                                                        <?php echo (int)$c['picked_count'] > 0 ? ((int)$c['picked_count'] . ' picked') : 'Auto fallback'; ?>
                                                    </span>
                                                    <?php if (!empty($c['desktop_category_name'])): ?>
                                                        <div class="small text-muted mt-1 text-truncate" style="max-width:150px;"><?php echo htmlspecialchars($c['desktop_category_name']); ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold">D: #<?php echo $deskOrder; ?></div>
                                                    <div class="small text-muted">M: #<?php echo $mobOrder; ?></div>
                                                </td>
                                                <td>
                                                    <a href="carousels.php?action=toggle&id=<?php echo (int)$c['id']; ?>" class="status-badge <?php echo $c['status']; ?>" title="Toggle & sync status">
                                                        <i class="fas fa-circle me-1" style="font-size: 7px;"></i><?php echo ucfirst($c['status']); ?>
                                                    </a>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a href="add-carousel.php?id=<?php echo (int)$c['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Carousel Settings">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if (!empty($c['home_section_desktop_id'])): ?>
                                                        <a href="home-layout-manager.php?target=desktop&edit_id=<?php echo (int)$c['home_section_desktop_id']; ?>" class="btn btn-sm btn-outline-secondary me-1" title="Open in Home Page Layout">
                                                            <i class="fas fa-layer-group"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="carousels.php?action=delete&id=<?php echo (int)$c['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this custom carousel and remove it from Home Page?');" title="Delete Carousel">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>

                                        <?php foreach ($homeCarousels as $hc):
                                            $hcTitle = trim((string)($hc['label'] ?? ''));
                                            if ($hcTitle === '') $hcTitle = ucwords(str_replace('_', ' ', $hc['section_key']));
                                            $isDesk = ($hc['page_target'] === 'desktop');
                                            $isCatRow = in_array($hc['section_type'], ['category_slide_row', 'banner_category_slider', 'compact_grid', 'compact_category_grid'], true);
                                            $isCatGrid = in_array($hc['section_type'], ['compact_grid', 'compact_category_grid'], true);
                                            $catTypeLabel = $isCatGrid ? 'Category Grid' : ($isCatRow ? 'Category Carousel' : 'Product Carousel');
                                            $searchBlob = strtolower($hcTitle . ' ' . $hc['section_key'] . ' ' . $hc['section_type'] . ' ' . ($hc['api_action'] ?? '') . ' ' . $catTypeLabel . ' builtin ' . $hc['page_target']);
                                        ?>
                                            <tr class="carousel-row"
                                                data-source="builtin"
                                                data-desktop="<?php echo $isDesk ? '1' : '0'; ?>"
                                                data-mobile="<?php echo !$isDesk ? '1' : '0'; ?>"
                                                data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                                                <td><span class="text-muted fw-semibold">HS#<?php echo (int)$hc['id']; ?></span></td>
                                                <td>
                                                    <div class="fw-bold text-dark d-flex align-items-center gap-1 flex-wrap mb-1">
                                                        <span><?php echo htmlspecialchars($hcTitle); ?></span>
                                                        <span class="badge source-badge-builtin" style="font-size:10px;">Built-in Home</span>
                                                        <span class="badge <?php echo $isCatRow ? 'bg-warning-subtle text-warning-emphasis' : 'bg-primary-subtle text-primary'; ?> border" style="font-size:10px;">
                                                            <?php echo $catTypeLabel; ?>
                                                        </span>
                                                    </div>
                                                    <small class="text-muted">key: <?php echo htmlspecialchars($hc['section_key']); ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo $isDesk ? 'bg-primary bg-opacity-10 text-primary' : 'bg-info bg-opacity-10 text-info'; ?> border">
                                                        <i class="fas <?php echo $isDesk ? 'fa-desktop' : 'fa-mobile-alt'; ?> me-1"></i><?php echo ucfirst($hc['page_target']); ?>
                                                    </span>
                                                    <div class="small text-muted mt-1"><?php echo htmlspecialchars(str_replace('_', ' ', $hc['section_type'])); ?></div>
                                                </td>
                                                <td>
                                                    <?php if ($isCatGrid && (!empty($hc['category_ids']) || !empty($hc['sub_category_ids']))): ?>
                                                        <span class="badge bg-success-subtle text-success-emphasis border">Categories linked</span>
                                                    <?php elseif (!empty($hc['api_action'])): ?>
                                                        <code class="small"><?php echo htmlspecialchars($hc['api_action']); ?></code>
                                                    <?php else: ?>
                                                        <span class="text-muted small">Categories</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($hc['product_limit'])): ?>
                                                        <div class="small text-muted">Limit: <?php echo (int)$hc['product_limit']; ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border">#<?php echo (int)$hc['display_order']; ?></span>
                                                </td>
                                                <td>
                                                    <a href="carousels.php?action=toggle_home_section&id=<?php echo (int)$hc['id']; ?>" class="status-badge <?php echo $hc['status']; ?>" title="Toggle Home Page visibility">
                                                        <i class="fas fa-circle me-1" style="font-size: 7px;"></i><?php echo ucfirst($hc['status']); ?>
                                                    </a>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a href="home-layout-manager.php?target=<?php echo urlencode($hc['page_target']); ?>&edit_id=<?php echo (int)$hc['id']; ?>" class="btn btn-sm btn-outline-primary" title="Directly Edit this Carousel in Home Page Layout">
                                                        <i class="fas fa-edit me-1"></i>Edit
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
            <?php include_once "includes/footer.php"; ?>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let activeFilter = 'all';
            const searchBox = document.getElementById('carouselSearchBox');
            const rows = Array.from(document.querySelectorAll('#allCarouselsTable tbody tr.carousel-row'));
            const badge = document.getElementById('visibleRowBadge');

            function applyFilters() {
                const q = (searchBox?.value || '').trim().toLowerCase();
                let visible = 0;
                rows.forEach(tr => {
                    const src = tr.dataset.source;
                    const isDesk = tr.dataset.desktop === '1';
                    const isMob = tr.dataset.mobile === '1';
                    const blob = tr.dataset.search || '';
                    let matchFilter = true;
                    if (activeFilter === 'custom') matchFilter = src === 'custom';
                    else if (activeFilter === 'builtin') matchFilter = src === 'builtin';
                    else if (activeFilter === 'desktop') matchFilter = isDesk;
                    else if (activeFilter === 'mobile') matchFilter = isMob;
                    const matchSearch = !q || blob.includes(q);
                    const show = matchFilter && matchSearch;
                    tr.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                if (badge) badge.textContent = `${visible} shown`;
            }

            document.querySelectorAll('#carouselFilterBar .filter-pill').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('#carouselFilterBar .filter-pill').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeFilter = btn.dataset.filter || 'all';
                    applyFilters();
                });
            });

            if (searchBox) searchBox.addEventListener('input', applyFilters);
        });
    </script>
</body>
</html>
