<?php
/**
 * Home Page Extra Product Category (Desktop & Mobile) — Printmont Admin
 *
 * Dedicated "Manage Categories" page for the "extra product ke liye" showcase
 * assignment. Reuses the existing AJAX endpoints already implemented in
 * home-page-categories.php (search_products / get_extra_products /
 * save_extra_products) — same `categories.home_featured_product_ids` column —
 * so there is a single source of truth for this feature.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once(__DIR__ . '/config/database.php');

$database = new Database();
$conn = $database->getConnection();

$allCatsSql = "SELECT c.*, p.name as parent_name
               FROM categories c
               LEFT JOIN categories p ON c.parent_id = p.id
               ORDER BY c.level ASC, c.name ASC";
$allCatsRes = $conn->query($allCatsSql);
$categories = [];
$extraProductsCount = 0;

if ($allCatsRes) {
    while ($row = $allCatsRes->fetch_assoc()) {
        $categories[] = $row;
        if (!empty($row['home_featured_product_ids'])) {
            $extraProductsCount += count(array_filter(explode(',', $row['home_featured_product_ids'])));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Home Page Extra Product Category | Manage Categories</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/settings.js"></script>
    <style>
        body { opacity: 1 !important; font-family: 'Inter', sans-serif; background-color: #f4f6f9; }
        .extra-product-chip {
            display: inline-flex; align-items: center; gap: 6px;
            background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 20px;
            padding: 3px 8px 3px 4px; font-size: 12px; color: #1e293b;
        }
        .extra-product-chip img { width: 20px; height: 20px; border-radius: 50%; object-fit: cover; }
        .extra-product-chip .remove-p { cursor: pointer; color: #dc3545; font-weight: 700; padding: 0 2px; }

        @media (max-width: 767.98px) {
            .page-header-row { flex-direction: column; align-items: stretch !important; }
            .page-header-row .page-header-actions { margin-top: 14px; }
            .table-responsive { font-size: 13px; }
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

                <div class="d-flex align-items-center justify-content-between mb-4 page-header-row">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary px-2 py-1">Manage Categories &gt; Home Page Extra Product Category</span>
                        </div>
                        <h2 class="h3 fw-bold mb-1 mt-1">Home Page Extra Product Category (Desktop &amp; Mobile)</h2>
                        <p class="text-muted small mb-0">Assign extra high-converting featured products to any category's Home Page showcase (shared by desktop &amp; mobile).</p>
                    </div>
                    <div class="page-header-actions">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fw-semibold">
                            <i class="fas fa-box-open me-1"></i> <?php echo $extraProductsCount; ?> Extra Products Attached
                        </span>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">All Categories</h5>
                        <h6 class="card-subtitle text-muted">Click "Manage Extra Products" to search &amp; attach products for a category's home page showcase.</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Category</th>
                                        <th>Level</th>
                                        <th class="text-center">Desktop Home</th>
                                        <th class="text-center">Mobile Home</th>
                                        <th class="text-center">Extra Products</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($categories)): ?>
                                        <tr><td colspan="6" class="text-center text-muted py-4">No categories found.</td></tr>
                                    <?php else: foreach ($categories as $cat):
                                        $count = !empty($cat['home_featured_product_ids'])
                                            ? count(array_filter(explode(',', $cat['home_featured_product_ids'])))
                                            : 0;
                                    ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($cat['name']); ?></div>
                                                <?php if (!empty($cat['parent_name'])): ?>
                                                    <small class="text-muted">Subcategory of <?php echo htmlspecialchars($cat['parent_name']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge bg-secondary bg-opacity-10 text-secondary border">Level <?php echo (int)$cat['level']; ?></span></td>
                                            <td class="text-center">
                                                <?php if (($cat['desktop_home_show'] ?? 'no') === 'yes'): ?>
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border">Shown</span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">Hidden</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if (($cat['mobile_home_show'] ?? 'no') === 'yes'): ?>
                                                    <span class="badge bg-info bg-opacity-10 text-info border">Shown</span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">Hidden</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center fw-bold"><?php echo $count; ?></td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-primary"
                                                        onclick='openExtraProductsModal(<?php echo (int)$cat["id"]; ?>, <?php echo json_encode(htmlspecialchars($cat["name"]), JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                                    <i class="fas fa-box-open me-1"></i> Manage Extra Products
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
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

                <div class="mb-3 p-2 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-bold text-dark">Selected Extra Products (<span id="modalSelectedCount">0</span>):</span>
                        <span class="text-muted" style="font-size: 11px;">Click &times; to remove</span>
                    </div>
                    <div id="modalSelectedPills" class="d-flex flex-wrap gap-1">
                        <!-- Pills loaded dynamically -->
                    </div>
                </div>

                <div class="input-group input-group-sm mb-3">
                    <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                    <input type="text" id="modalProductSearchInput" class="form-control" placeholder="Search catalog products by name, SKU or ID..." onkeyup="debounceModalSearch()">
                </div>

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
let modalSelectedMap = new Map();
let searchDebounceTimer = null;

function openExtraProductsModal(catId, catName) {
    document.getElementById('modalActiveCatId').value = catId;
    document.getElementById('modalCatTitle').textContent = catName;
    modalSelectedMap.clear();

    const myModal = new bootstrap.Modal(document.getElementById('extraProductsModal'));
    myModal.show();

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
    searchDebounceTimer = setTimeout(performModalSearch, 300);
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

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function escapeJsonStr(json) {
    return json.replace(/"/g, '&quot;');
}
</script>
</body>
</html>
