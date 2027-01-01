<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/config/database.php');
require_once(__DIR__ . '/config/product-filters-schema.php');
require_once(__DIR__ . '/controllers/AuthController.php');

$database = new Database();
$db = $database->getConnection();

$auth = new AuthController($db);
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit();
}

ensureProductFiltersSchema($db);

function fmRedirect($anchor = '') {
    $url = 'filter-master.php' . ($anchor ? '#' . $anchor : '');
    header('Location: ' . $url);
    exit();
}

// -------------------------------------------------------------
// POST ACTIONS
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_group_status') {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json');
        $id = (int) ($_POST['id'] ?? 0);
        $status = (($_POST['status'] ?? '') === 'active') ? 'active' : 'inactive';
        $stmt = $db->prepare("UPDATE product_filters SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        echo json_encode(['success' => $stmt->execute()]);
        exit;
    }

    if ($action === 'toggle_value_status') {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json');
        $id = (int) ($_POST['id'] ?? 0);
        $status = (($_POST['status'] ?? '') === 'active') ? 'active' : 'inactive';
        $stmt = $db->prepare("UPDATE product_filter_values SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        echo json_encode(['success' => $stmt->execute()]);
        exit;
    }

    if ($action === 'save_group') {
        $id          = (int) ($_POST['id'] ?? 0);
        $filterName  = mb_substr(trim($_POST['filter_name'] ?? ''), 0, 100);
        $rawKey      = trim($_POST['filter_key'] ?? '');
        $filterKey   = pfSlugify($rawKey !== '' ? $rawKey : $filterName, '_');
        $filterSlug  = pfSlugify($filterKey, '-');
        $filterType  = (($_POST['filter_type'] ?? 'multiple') === 'single') ? 'single' : 'multiple';
        $inputType   = $_POST['input_type'] ?? 'choice';
        if (!in_array($inputType, ['choice', 'color', 'image', 'text', 'number'], true)) {
            $inputType = 'choice';
        }
        $sortOrder   = (int) ($_POST['sort_order'] ?? 0);
        $status      = (($_POST['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';

        if ($filterName === '' || $filterKey === '') {
            $_SESSION['error_message'] = 'Filter group name is required.';
            fmRedirect();
        }

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE product_filters SET filter_name = ?, filter_key = ?, filter_slug = ?, filter_type = ?, input_type = ?, sort_order = ?, display_order = ?, status = ? WHERE id = ?");
            $stmt->bind_param("sssssiisi", $filterName, $filterKey, $filterSlug, $filterType, $inputType, $sortOrder, $sortOrder, $status, $id);
            $ok = $stmt->execute();
            $_SESSION[$ok ? 'success_message' : 'error_message'] = $ok ? 'Filter group updated.' : 'Could not update group (check duplicate key).';
            fmRedirect('group-' . $id);
        } else {
            $stmt = $db->prepare("INSERT INTO product_filters (filter_name, filter_key, filter_slug, filter_type, input_type, sort_order, display_order, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssiis", $filterName, $filterKey, $filterSlug, $filterType, $inputType, $sortOrder, $sortOrder, $status);
            $ok = $stmt->execute();
            $newId = $ok ? (int) $stmt->insert_id : 0;
            $_SESSION[$ok ? 'success_message' : 'error_message'] = $ok ? 'Filter group added.' : 'Could not add group (key may already exist).';
            fmRedirect($newId ? 'group-' . $newId : '');
        }
    }

    if ($action === 'delete_group') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM product_filters WHERE id = ?");
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $_SESSION[$ok ? 'success_message' : 'error_message'] = $ok ? 'Filter group deleted.' : 'Could not delete group.';
        fmRedirect();
    }

    if ($action === 'save_value') {
        $id        = (int) ($_POST['id'] ?? 0);
        $filterId  = (int) ($_POST['filter_id'] ?? 0);
        $valueName = mb_substr(trim($_POST['value_name'] ?? ''), 0, 255);
        $valueSlug = pfSlugify($valueName, '-');
        $valueData = trim($_POST['value_data'] ?? '');
        $valueData = ($valueData !== '') ? mb_substr($valueData, 0, 255) : null;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $status    = (($_POST['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';

        if ($filterId <= 0 || $valueName === '') {
            $_SESSION['error_message'] = 'Value name and filter group are required.';
            fmRedirect($filterId ? 'group-' . $filterId : '');
        }

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE product_filter_values SET value_name = ?, value_slug = ?, value_data = ?, sort_order = ?, display_order = ?, status = ? WHERE id = ? AND filter_id = ?");
            $stmt->bind_param("sssiisii", $valueName, $valueSlug, $valueData, $sortOrder, $sortOrder, $status, $id, $filterId);
            $ok = $stmt->execute();
            $_SESSION[$ok ? 'success_message' : 'error_message'] = $ok ? 'Filter value updated.' : 'Could not update value.';
        } else {
            // Support comma-separated quick add when adding new values
            $parts = (strpos($valueName, ',') !== false && !$valueData)
                ? array_filter(array_map('trim', explode(',', $valueName)))
                : [$valueName];
            $added = 0;
            $ins = $db->prepare("INSERT INTO product_filter_values (filter_id, value_name, value_slug, value_data, sort_order, display_order, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($parts as $idx => $part) {
                if ($part === '') continue;
                $pSlug = pfSlugify($part, '-');
                $pOrder = $sortOrder + $idx;
                $ins->bind_param("isssiis", $filterId, $part, $pSlug, $valueData, $pOrder, $pOrder, $status);
                if ($ins->execute()) $added++;
            }
            $_SESSION[$added > 0 ? 'success_message' : 'error_message'] = $added > 0 ? ($added > 1 ? "{$added} filter values added." : 'Filter value added.') : 'Could not add value.';
        }
        fmRedirect('group-' . $filterId);
    }

    if ($action === 'delete_value') {
        $id = (int) ($_POST['id'] ?? 0);
        $filterId = (int) ($_POST['filter_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM product_filter_values WHERE id = ?");
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $_SESSION[$ok ? 'success_message' : 'error_message'] = $ok ? 'Filter value deleted.' : 'Could not delete value.';
        fmRedirect($filterId ? 'group-' . $filterId : '');
    }

    if ($action === 'seed_dummy') {
        $stats = pfSeedDummyFilters($db, true);
        $_SESSION['success_message'] = "Dummy filters synced! Groups added: {$stats['groups_added']}, Values added: {$stats['values_added']}, Product mappings added: {$stats['mappings_added']}.";
        fmRedirect();
    }
}

// -------------------------------------------------------------
// FETCH DATA
// -------------------------------------------------------------
$groups = pfGetAllFilterGroups($db, false);

$totalGroups = count($groups);
$totalValues = 0;
$activeValues = 0;
foreach ($groups as $g) {
    $totalValues += count($g['values']);
    foreach ($g['values'] as $v) {
        if ($v['status'] === 'active') $activeValues++;
    }
}

$mappedRow = $db->query("SELECT COUNT(DISTINCT product_id) AS mp, COUNT(*) AS tm FROM product_filter_map")->fetch_assoc();
$mappedProducts = (int) ($mappedRow['mp'] ?? 0);
$totalMappings  = (int) ($mappedRow['tm'] ?? 0);

$success_message = $_SESSION['success_message'] ?? '';
$error_message   = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="img/icons/icon-48x48.png" />
    <title>Product Filter Master | Printmont Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/settings.js"></script>
    <style>
        body { opacity: 0; }
        .fm-stat-card { border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; padding: 16px 18px; }
        .fm-stat-num { font-size: 24px; font-weight: 700; color: #0f172a; line-height: 1.1; }
        .fm-stat-label { font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: .4px; margin-top: 4px; }
        .fm-group-card { border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; margin-bottom: 14px; overflow: hidden; }
        .fm-group-header { padding: 14px 18px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .fm-group-body { padding: 16px 18px; }
        .fm-chip { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border: 1px solid #e2e8f0; border-radius: 18px; background: #fff; font-size: 12.5px; color: #1e293b; }
        .fm-chip.is-inactive { opacity: .55; background: #f8fafc; text-decoration: line-through; }
        .fm-swatch { width: 13px; height: 13px; border-radius: 50%; border: 1px solid rgba(0,0,0,.2); flex-shrink: 0; }
        .fm-chip-count { font-size: 11px; color: #64748b; background: #f1f5f9; border-radius: 10px; padding: 1px 6px; }
        .fm-chip-btn { border: none; background: transparent; padding: 0 2px; color: #64748b; cursor: pointer; font-size: 11px; line-height: 1; }
        .fm-chip-btn:hover { color: #0b53a1; }
        .fm-chip-btn.del:hover { color: #dc2626; }
        .action-icon-btn { width: 30px; height: 30px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; background: #fff; color: #64748b; font-size: 12px; }
        .action-icon-btn.btn-edit:hover { background: #e0f2fe; color: #0284c7; border-color: #bae6fd; }
        .action-icon-btn.btn-del:hover { background: #fee2e2; color: #dc2626; border-color: #fecaca; }
        .fm-key-badge { font-family: monospace; font-size: 11.5px; background: #eef2ff; color: #3730a3; padding: 2px 7px; border-radius: 4px; }
    </style>
</head>
<body data-theme="default" data-layout="fluid" data-sidebar-position="left" data-sidebar-layout="default">
    <div class="wrapper">
        <?php include_once "includes/side-navbar.php"; ?>
        <div class="main">
            <?php include_once "includes/top-navbar.php"; ?>
            <main class="content">
                <div class="container-fluid p-0">

                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <div>
                            <h3 class="mb-0"><strong>Product Filter</strong> Master</h3>
                            <small class="text-muted">Manage filter groups and values shown on the storefront (<code>/allproducts</code>) and in Add/Edit Product → Section 13 (Filters).</small>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <form method="post" onsubmit="return confirm('Seed dummy filter groups, values, and map unmapped products? Existing data will not be overwritten.');">
                                <input type="hidden" name="action" value="seed_dummy">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="fas fa-database me-1"></i> Seed Dummy Data
                                </button>
                            </form>
                            <button type="button" class="btn btn-primary" onclick="openGroupModal()">
                                <i class="fas fa-plus me-1"></i> Add Filter Group
                            </button>
                        </div>
                    </div>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <div class="alert-message"><?php echo htmlspecialchars($success_message); ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <div class="alert-message"><?php echo htmlspecialchars($error_message); ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Stats -->
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="fm-stat-card">
                                <div class="fm-stat-num"><?php echo $totalGroups; ?></div>
                                <div class="fm-stat-label">Filter Groups</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="fm-stat-card">
                                <div class="fm-stat-num"><?php echo $activeValues; ?> <small class="text-muted fs-6 fw-normal">/ <?php echo $totalValues; ?></small></div>
                                <div class="fm-stat-label">Active Values</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="fm-stat-card">
                                <div class="fm-stat-num"><?php echo $mappedProducts; ?></div>
                                <div class="fm-stat-label">Mapped Products</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="fm-stat-card">
                                <div class="fm-stat-num"><?php echo number_format($totalMappings); ?></div>
                                <div class="fm-stat-label">Total Filter Links</div>
                            </div>
                        </div>
                    </div>

                    <!-- Search Bar -->
                    <div class="card mb-3">
                        <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between gap-2 flex-wrap">
                            <div class="input-group input-group-sm" style="max-width: 360px;">
                                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" id="fmSearchInput" class="form-control border-start-0" placeholder="Search filter group or value...">
                            </div>
                            <div class="small text-muted">
                                Storefront API: <a href="api/filters-api.php" target="_blank" class="text-decoration-none"><code>api/filters-api.php</code></a>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Group Cards -->
                    <?php if (empty($groups)): ?>
                        <div class="card">
                            <div class="card-body text-center py-5 text-muted">
                                No filter groups yet. Click <strong>Seed Dummy Data</strong> or <strong>Add Filter Group</strong>.
                            </div>
                        </div>
                    <?php endif; ?>

                    <div id="fmGroupsContainer">
                        <?php foreach ($groups as $g):
                            $searchBlob = strtolower($g['filter_name'] . ' ' . $g['filter_key'] . ' ' . implode(' ', array_column($g['values'], 'value_name')));
                            $isColorGroup = ($g['input_type'] === 'color' || $g['filter_key'] === 'color');
                        ?>
                            <div class="fm-group-card" id="group-<?php echo $g['id']; ?>" data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                                <div class="fm-group-header">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="badge bg-secondary-subtle text-secondary">#<?php echo $g['sort_order']; ?></span>
                                        <strong class="fs-5 text-dark"><?php echo htmlspecialchars($g['filter_name']); ?></strong>
                                        <span class="fm-key-badge"><?php echo htmlspecialchars($g['filter_key']); ?></span>
                                        <span class="badge bg-light text-dark border"><?php echo htmlspecialchars(ucfirst($g['input_type'])); ?></span>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle"><?php echo count($g['values']); ?> values</span>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo $g['mapped_product_count']; ?> products</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch mb-0" title="Active / Inactive">
                                            <input class="form-check-input" type="checkbox" <?php echo $g['status'] === 'active' ? 'checked' : ''; ?>
                                                   onchange="toggleGroupStatus(<?php echo $g['id']; ?>, this.checked)">
                                        </div>
                                        <button type="button" class="action-icon-btn btn-edit" title="Edit group"
                                                onclick='openGroupModal(<?php echo json_encode([
                                                    "id" => $g["id"],
                                                    "filter_name" => $g["filter_name"],
                                                    "filter_key" => $g["filter_key"],
                                                    "filter_type" => $g["filter_type"],
                                                    "input_type" => $g["input_type"],
                                                    "sort_order" => $g["sort_order"],
                                                    "status" => $g["status"],
                                                ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete filter group &quot;<?php echo htmlspecialchars($g['filter_name'], ENT_QUOTES); ?>&quot; and all its values?');">
                                            <input type="hidden" name="action" value="delete_group">
                                            <input type="hidden" name="id" value="<?php echo $g['id']; ?>">
                                            <button type="submit" class="action-icon-btn btn-del" title="Delete group">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="fm-group-body">
                                    <!-- Existing Values -->
                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        <?php if (empty($g['values'])): ?>
                                            <span class="text-muted small">No values added yet. Use the quick-add box below.</span>
                                        <?php else: ?>
                                            <?php foreach ($g['values'] as $v): ?>
                                                <span class="fm-chip <?php echo $v['status'] !== 'active' ? 'is-inactive' : ''; ?>">
                                                    <?php if (!empty($v['value_data']) && preg_match('/^#[0-9a-fA-F]{3,6}$/', $v['value_data'])): ?>
                                                        <span class="fm-swatch" style="background: <?php echo htmlspecialchars($v['value_data']); ?>"></span>
                                                    <?php endif; ?>
                                                    <span><?php echo htmlspecialchars($v['value_name']); ?></span>
                                                    <span class="fm-chip-count" title="Products using this value"><?php echo $v['product_count']; ?></span>
                                                    <button type="button" class="fm-chip-btn" title="Edit value"
                                                            onclick='openValueModal(<?php echo json_encode([
                                                                "id" => $v["id"],
                                                                "filter_id" => $g["id"],
                                                                "group_name" => $g["filter_name"],
                                                                "is_color" => $isColorGroup,
                                                                "value_name" => $v["value_name"],
                                                                "value_data" => $v["value_data"] ?? "",
                                                                "sort_order" => $v["sort_order"],
                                                                "status" => $v["status"],
                                                            ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete value &quot;<?php echo htmlspecialchars($v['value_name'], ENT_QUOTES); ?>&quot;?');">
                                                        <input type="hidden" name="action" value="delete_value">
                                                        <input type="hidden" name="id" value="<?php echo $v['id']; ?>">
                                                        <input type="hidden" name="filter_id" value="<?php echo $g['id']; ?>">
                                                        <button type="submit" class="fm-chip-btn del" title="Delete value">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Quick Add Value Form -->
                                    <form method="post" class="row g-2 align-items-center pt-2 border-top">
                                        <input type="hidden" name="action" value="save_value">
                                        <input type="hidden" name="filter_id" value="<?php echo $g['id']; ?>">
                                        <input type="hidden" name="sort_order" value="<?php echo count($g['values']); ?>">
                                        <div class="col-12 col-md-5">
                                            <input type="text" name="value_name" class="form-control form-control-sm" required
                                                   placeholder="Add value (or comma-separated: S, M, L)">
                                        </div>
                                        <?php if ($isColorGroup): ?>
                                            <div class="col-auto d-flex align-items-center gap-1">
                                                <input type="color" name="value_data" class="form-control form-control-color form-control-sm" value="#0b53a1" title="Color hex swatch">
                                            </div>
                                        <?php endif; ?>
                                        <div class="col-auto">
                                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-plus me-1"></i> Add Value
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>
            </main>
            <?php include_once "includes/footer.php"; ?>
        </div>
    </div>

    <!-- Add/Edit Group Modal -->
    <div class="modal fade" id="groupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" class="modal-content">
                <input type="hidden" name="action" value="save_group">
                <input type="hidden" name="id" id="grp_id" value="0">
                <div class="modal-header">
                    <h5 class="modal-title" id="groupModalTitle">Add Filter Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Filter Name <span class="text-danger">*</span></label>
                        <input type="text" name="filter_name" id="grp_name" class="form-control" required placeholder="e.g. Collar, Pack of, Sleeves">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Filter Key (URL parameter)</label>
                        <input type="text" name="filter_key" id="grp_key" class="form-control" placeholder="Auto-generated if left blank (e.g. pack_of)">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Selection Type</label>
                            <select name="filter_type" id="grp_type" class="form-select">
                                <option value="multiple">Multiple (Checkboxes)</option>
                                <option value="single">Single Select</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Input Type</label>
                            <select name="input_type" id="grp_input" class="form-select">
                                <option value="choice">Choice / Text List</option>
                                <option value="color">Color (with swatch)</option>
                                <option value="image">Image</option>
                                <option value="text">Text</option>
                                <option value="number">Number</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" id="grp_sort" class="form-control" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="grp_status" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Group</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Value Modal -->
    <div class="modal fade" id="valueModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <form method="post" class="modal-content">
                <input type="hidden" name="action" value="save_value">
                <input type="hidden" name="id" id="val_id" value="0">
                <input type="hidden" name="filter_id" id="val_filter_id" value="0">
                <div class="modal-header">
                    <h5 class="modal-title" id="valueModalTitle">Edit Value</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Value Name <span class="text-danger">*</span></label>
                        <input type="text" name="value_name" id="val_name" class="form-control" required>
                    </div>
                    <div class="mb-2" id="valColorWrap">
                        <label class="form-label">Color Hex / Extra Data</label>
                        <input type="text" name="value_data" id="val_data" class="form-control" placeholder="#0b53a1">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Order</label>
                            <input type="number" name="sort_order" id="val_sort" class="form-control" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="val_status" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script>
        let groupModalInstance = null;
        let valueModalInstance = null;

        function openGroupModal(data = null) {
            if (!groupModalInstance) groupModalInstance = new bootstrap.Modal(document.getElementById('groupModal'));
            document.getElementById('groupModalTitle').textContent = data ? 'Edit Filter Group' : 'Add Filter Group';
            document.getElementById('grp_id').value = data ? data.id : 0;
            document.getElementById('grp_name').value = data ? data.filter_name : '';
            document.getElementById('grp_key').value = data ? data.filter_key : '';
            document.getElementById('grp_type').value = data ? data.filter_type : 'multiple';
            document.getElementById('grp_input').value = data ? data.input_type : 'choice';
            document.getElementById('grp_sort').value = data ? data.sort_order : 0;
            document.getElementById('grp_status').value = data ? data.status : 'active';
            groupModalInstance.show();
        }

        function openValueModal(data) {
            if (!valueModalInstance) valueModalInstance = new bootstrap.Modal(document.getElementById('valueModal'));
            document.getElementById('valueModalTitle').textContent = 'Edit ' + (data.group_name || 'Value');
            document.getElementById('val_id').value = data.id;
            document.getElementById('val_filter_id').value = data.filter_id;
            document.getElementById('val_name').value = data.value_name || '';
            document.getElementById('val_data').value = data.value_data || '';
            document.getElementById('val_sort').value = data.sort_order || 0;
            document.getElementById('val_status').value = data.status || 'active';
            valueModalInstance.show();
        }

        function toggleGroupStatus(id, isChecked) {
            const body = new URLSearchParams({
                action: 'toggle_group_status',
                id: String(id),
                status: isChecked ? 'active' : 'inactive',
            });
            fetch('filter-master.php', { method: 'POST', body })
                .then(r => r.json())
                .catch(() => {});
        }

        document.getElementById('fmSearchInput').addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('#fmGroupsContainer .fm-group-card').forEach(card => {
                const hay = card.getAttribute('data-search') || '';
                card.style.display = (!q || hay.includes(q)) ? '' : 'none';
            });
        });
    </script>
</body>
</html>
