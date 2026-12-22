<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ProductController.php';

$database = new Database();
$db = $database->getConnection();

$auth = new AuthController($db);
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$productController = new ProductController($db);

$productId   = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$productSlug = trim($_GET['slug'] ?? '');

if ($productId <= 0 && $productSlug !== '') {
    $found = $database->fetch("SELECT id FROM products WHERE product_slug = ? LIMIT 1", [$productSlug]);
    if ($found) {
        $productId = (int)$found['id'];
    }
}

// Default to the latest active product when neither id nor slug is supplied
if ($productId <= 0) {
    $firstProd = $database->fetch("SELECT id FROM products WHERE status = 'active' ORDER BY id DESC LIMIT 1")
        ?: $database->fetch("SELECT id FROM products ORDER BY id DESC LIMIT 1");
    if ($firstProd) {
        $productId = (int)$firstProd['id'];
    }
}

$product = $productId > 0 ? $productController->getProductById($productId) : null;

// Load ALL products for the quick switcher (previously truncated at LIMIT 100)
$allProductsList = $database->fetchAll("SELECT id, name, sku, product_slug, status FROM products ORDER BY name ASC") ?: [];

$slug = $product ? trim((string)($product['product_slug'] ?? '')) : '';
$frontendBase = rtrim(FRONTEND_URL, '/');
$liveProductUrl = $slug !== '' ? ($frontendBase . '/product/' . rawurlencode($slug)) : '';
$status = strtolower((string)($product['status'] ?? 'active'));

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="favicon.png" />
    <title><?php echo $product ? htmlspecialchars($product['name']) : 'Single Product Preview'; ?> | Live Frontend Preview</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/settings.js"></script>
    <style>
        body { opacity: 1 !important; font-family: 'Inter', sans-serif; background: #f4f6f9; }
        .preview-toolbar {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .url-bar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 6px 12px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 8px;
            overflow: hidden;
        }
        .url-bar .url-text {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex: 1;
        }
        .preview-stage {
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 14px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 760px;
            position: relative;
            overflow-x: auto;
        }
        .iframe-shell {
            width: 100%;
            height: 78vh;
            min-height: 720px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
            overflow: hidden;
            position: relative;
            transition: width 0.25s ease;
        }
        .iframe-shell.vp-desktop { width: 100%; }
        .iframe-shell.vp-tablet  { width: 768px; max-width: 100%; }
        .iframe-shell.vp-mobile  { width: 390px; max-width: 100%; }
        .iframe-shell iframe {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
            background: #fff;
        }
        .iframe-loader {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.92);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            z-index: 5;
            transition: opacity 0.2s ease;
        }
        .iframe-loader.hidden {
            opacity: 0;
            pointer-events: none;
        }
        .switcher-wrap {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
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

                <!-- Header -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-primary">Live Storefront Preview</span>
                            <?php if ($product): ?>
                                <span class="badge <?php echo $status === 'active' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                    <?php echo strtoupper(htmlspecialchars($status)); ?>
                                </span>
                                <span class="badge bg-light text-dark border">ID #<?php echo (int)$product['id']; ?></span>
                            <?php endif; ?>
                        </div>
                        <h2 class="h3 fw-bold mb-0"><?php echo $product ? htmlspecialchars($product['name']) : 'Single Product Preview'; ?></h2>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="view-products.php" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-list me-1"></i> All Products
                        </a>
                        <?php if ($product): ?>
                            <a href="product.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-pen me-1"></i> Edit Product
                            </a>
                        <?php endif; ?>
                        <?php if ($liveProductUrl): ?>
                            <a href="<?php echo htmlspecialchars($liveProductUrl); ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                                <i class="fas fa-external-link-alt me-1"></i> Open Live Page
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show"><?php echo htmlspecialchars($success_message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($error_message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>

                <?php if (!$product): ?>
                    <div class="card p-5 text-center border-0 shadow-sm">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        <h4>No Product Found</h4>
                        <p class="text-muted">Please add a product or pick one from All Products.</p>
                        <div><a href="product.php" class="btn btn-primary">Add New Product</a></div>
                    </div>
                <?php else: ?>

                    <?php if ($status !== 'active'): ?>
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            This product is currently <strong><?php echo htmlspecialchars($status); ?></strong>. The live storefront only displays active products.
                        </div>
                    <?php endif; ?>

                    <?php if ($liveProductUrl === ''): ?>
                        <div class="alert alert-danger py-2 px-3 small mb-3">
                            <i class="fas fa-unlink me-1"></i>
                            This product has no <code>product_slug</code> yet. <a href="product.php?id=<?php echo (int)$product['id']; ?>">Edit it</a> to generate a URL slug before previewing.
                        </div>
                    <?php else: ?>

                        <!-- Preview Controls Toolbar -->
                        <div class="preview-toolbar mb-3">
                            <div class="row g-2 align-items-center mb-2">
                                <!-- Product Search + Switcher (All Products, no LIMIT 100) -->
                                <div class="col-lg-6">
                                    <div class="switcher-wrap">
                                        <input type="search" id="productFilterInput" class="form-control form-control-sm" placeholder="Filter <?php echo count($allProductsList); ?> products..." style="max-width:170px;">
                                        <select id="productSwitcher" class="form-select form-select-sm flex-grow-1" style="min-width:200px;" onchange="if(this.value) location.href='single-product-version.php?id=' + this.value;">
                                            <?php foreach ($allProductsList as $pItem): ?>
                                                <option value="<?php echo (int)$pItem['id']; ?>" data-search="<?php echo htmlspecialchars(strtolower(($pItem['name'] ?? '') . ' ' . ($pItem['sku'] ?? '') . ' ' . ($pItem['product_slug'] ?? ''))); ?>" <?php echo ($productId === (int)$pItem['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars(mb_strimwidth($pItem['name'], 0, 42, '...')); ?> (SKU: <?php echo htmlspecialchars($pItem['sku'] ?: 'N/A'); ?>)<?php echo ($pItem['status'] ?? 'active') !== 'active' ? ' [' . strtoupper($pItem['status']) . ']' : ''; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Viewport Switcher + Reload -->
                                <div class="col-lg-6 d-flex flex-wrap justify-content-lg-end gap-2 align-items-center">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Viewport size">
                                        <button type="button" class="btn btn-primary active" data-vp="vp-desktop"><i class="fas fa-desktop me-1"></i>Desktop</button>
                                        <button type="button" class="btn btn-outline-primary" data-vp="vp-tablet"><i class="fas fa-tablet-alt me-1"></i>Tablet</button>
                                        <button type="button" class="btn btn-outline-primary" data-vp="vp-mobile"><i class="fas fa-mobile-alt me-1"></i>Mobile</button>
                                    </div>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="reloadPreviewBtn" title="Reload iframe">
                                        <i class="fas fa-sync-alt me-1"></i>Reload
                                    </button>
                                </div>
                            </div>

                            <!-- Embedded URL bar -->
                            <div class="url-bar">
                                <i class="fas fa-lock text-success"></i>
                                <span class="url-text" id="previewUrlText"><?php echo htmlspecialchars($liveProductUrl); ?></span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="copyUrlBtn" title="Copy URL">
                                    <i class="fas fa-copy me-1"></i>Copy
                                </button>
                            </div>
                        </div>

                        <!-- Live Frontend Iframe Stage -->
                        <div class="preview-stage">
                            <div class="iframe-shell vp-desktop" id="iframeShell">
                                <div class="iframe-loader" id="iframeLoader">
                                    <div class="spinner-border text-primary" role="status"></div>
                                    <div class="small text-muted fw-semibold">Loading live storefront page...</div>
                                    <div class="small text-muted d-none text-center px-3" id="iframeSlowHint">
                                        Taking longer than expected? Make sure your frontend server is running at
                                        <code><?php echo htmlspecialchars($frontendBase); ?></code> or
                                        <a href="<?php echo htmlspecialchars($liveProductUrl); ?>" target="_blank" rel="noopener">open the page directly</a>.
                                    </div>
                                </div>
                                <iframe
                                    id="liveProductIframe"
                                    src="<?php echo htmlspecialchars($liveProductUrl); ?>"
                                    title="Live Frontend Product Preview: <?php echo htmlspecialchars($product['name']); ?>"
                                    loading="eager"
                                    allowfullscreen>
                                </iframe>
                            </div>
                        </div>

                    <?php endif; ?>
                <?php endif; ?>

            </div>
        </main>
        <?php include_once "includes/footer.php"; ?>
    </div>
</div>

<script src="js/app.js"></script>
<script>
(function () {
    const iframe = document.getElementById('liveProductIframe');
    const loader = document.getElementById('iframeLoader');
    const slowHint = document.getElementById('iframeSlowHint');
    const shell = document.getElementById('iframeShell');
    const reloadBtn = document.getElementById('reloadPreviewBtn');
    const copyBtn = document.getElementById('copyUrlBtn');
    const urlText = document.getElementById('previewUrlText');
    const filterInput = document.getElementById('productFilterInput');
    const switcher = document.getElementById('productSwitcher');

    // Iframe load handling
    let slowTimer = null;
    const startLoad = () => {
        if (!loader) return;
        loader.classList.remove('hidden');
        if (slowHint) slowHint.classList.add('d-none');
        clearTimeout(slowTimer);
        slowTimer = setTimeout(() => {
            if (slowHint) slowHint.classList.remove('d-none');
        }, 4500);
    };
    if (iframe) {
        startLoad();
        iframe.addEventListener('load', () => {
            clearTimeout(slowTimer);
            if (loader) loader.classList.add('hidden');
        });
    }

    // Reload button
    if (reloadBtn && iframe) {
        reloadBtn.addEventListener('click', () => {
            startLoad();
            const base = iframe.getAttribute('src').split('?')[0];
            iframe.setAttribute('src', base + '?_pv=' + Date.now());
        });
    }

    // Viewport toggle (Desktop / Tablet / Mobile)
    document.querySelectorAll('[data-vp]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-vp]').forEach(b => {
                b.classList.remove('btn-primary', 'active');
                b.classList.add('btn-outline-primary');
            });
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-primary', 'active');
            if (shell) {
                shell.classList.remove('vp-desktop', 'vp-tablet', 'vp-mobile');
                shell.classList.add(btn.dataset.vp);
            }
        });
    });

    // Copy URL button
    if (copyBtn && urlText) {
        copyBtn.addEventListener('click', () => {
            navigator.clipboard?.writeText(urlText.textContent.trim()).then(() => {
                const orig = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="fas fa-check me-1 text-success"></i>Copied';
                setTimeout(() => { copyBtn.innerHTML = orig; }, 1400);
            });
        });
    }

    // Quick search filter for all products dropdown
    if (filterInput && switcher) {
        filterInput.addEventListener('input', () => {
            const q = filterInput.value.trim().toLowerCase();
            Array.from(switcher.options).forEach(opt => {
                const hay = opt.dataset.search || opt.textContent.toLowerCase();
                opt.hidden = q !== '' && !hay.includes(q) && !opt.selected;
            });
        });
    }
})();
</script>
</body>
</html>
