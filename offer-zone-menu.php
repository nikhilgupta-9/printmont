<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$configFile = __DIR__ . '/config/offer_zone_menu.json';
$defaults = [
    'enabled' => false,
    'label' => 'Offer Zone',
    'icon' => 'tag',
    'link' => '/allproducts?discount=1',
];

function readOfferZoneConfig(string $configFile, array $defaults): array {
    if (!file_exists($configFile)) {
        return $defaults;
    }
    $data = json_decode(file_get_contents($configFile), true);
    if (!is_array($data)) {
        return $defaults;
    }
    return array_merge($defaults, $data);
}

$settings = readOfferZoneConfig($configFile, $defaults);
$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

$iconOptions = [
    'tag' => 'Price Tag',
    'percent' => 'Percent Badge',
    'gift' => 'Gift Box',
    'fire' => 'Hot Deal (Flame)',
    'flash' => 'Flash Sale (Bolt)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $label = trim($_POST['label'] ?? 'Offer Zone');
    if ($label === '') $label = 'Offer Zone';

    $icon = $_POST['icon'] ?? 'tag';
    if (!array_key_exists($icon, $iconOptions)) $icon = 'tag';

    $link = trim($_POST['link'] ?? '/allproducts?discount=1');
    if ($link === '') $link = '/allproducts?discount=1';
    if ($link[0] !== '/' && !preg_match('#^https?://#i', $link)) {
        $link = '/' . ltrim($link, '/');
    }

    $newSettings = [
        'enabled' => isset($_POST['enabled']),
        'label' => $label,
        'icon' => $icon,
        'link' => $link,
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    file_put_contents($configFile, json_encode($newSettings, JSON_PRETTY_PRINT));
    $_SESSION['success_message'] = 'Offer Zone menu settings updated successfully!';
    header('Location: offer-zone-menu.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="img/icons/icon-48x48.png" />
    <title>Offer Zone Menu | Printmont</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <script src="js/settings.js"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f6f9; opacity: 0; }
        .card-executive { border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(0,0,0,0.03); }
        .oz-preview-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 999px;
            background: linear-gradient(135deg, #e8f1fb 0%, #dbeafe 100%);
            border: 1.5px solid #0b53a1;
            color: #0b53a1;
            font-weight: 700;
            font-size: 14px;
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

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                    <div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-1 text-muted small">
                                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                                <li class="breadcrumb-item">Inner Pages Menu</li>
                                <li class="breadcrumb-item active" aria-current="page">Offer Zone</li>
                            </ol>
                        </nav>
                        <h2 class="h3 fw-bold text-dark mb-1">
                            <i class="fas fa-tags text-primary me-2"></i> Offer Zone Menu Entry
                        </h2>
                        <p class="text-muted small mb-0">
                            Shows an "Offer Zone" link as the very first item in the mega menu / mobile sidebar,
                            before the product category list, on both Desktop and Mobile.
                        </p>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-1"></i> <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="card card-executive">
                            <div class="card-body p-4">
                                <form method="POST" action="offer-zone-menu.php">
                                    <div class="form-check form-switch mb-4">
                                        <input class="form-check-input" type="checkbox" role="switch" id="enabled" name="enabled" <?php echo $settings['enabled'] ? 'checked' : ''; ?> style="width: 3em; height: 1.5em;">
                                        <label class="form-check-label fw-semibold ms-2" for="enabled">
                                            Show "Offer Zone" in the menu (Desktop &amp; Mobile)
                                        </label>
                                    </div>

                                    <div class="mb-3">
                                        <label for="label" class="form-label fw-semibold">Menu Label</label>
                                        <input type="text" class="form-control" id="label" name="label" value="<?php echo htmlspecialchars($settings['label']); ?>" maxlength="30" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="icon" class="form-label fw-semibold">Icon</label>
                                        <select class="form-select" id="icon" name="icon">
                                            <?php foreach ($iconOptions as $value => $text): ?>
                                                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $settings['icon'] === $value ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($text); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label for="link" class="form-label fw-semibold">Target Page Link</label>
                                        <input type="text" class="form-control" id="link" name="link" value="<?php echo htmlspecialchars($settings['link']); ?>" placeholder="/allproducts?discount=1" required>
                                        <div class="form-text">Where the customer lands when they tap/click this menu item. Default: <code>/allproducts?discount=1</code></div>
                                    </div>

                                    <button type="submit" class="btn btn-primary fw-bold px-4">
                                        <i class="fas fa-check-circle me-1"></i> Save Settings
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card card-executive">
                            <div class="card-body p-4 text-center">
                                <h6 class="fw-bold text-muted mb-3">Live Preview</h6>
                                <span class="oz-preview-pill">
                                    <?php
                                        $iconClassMap = [
                                            'tag' => 'fa-tag',
                                            'percent' => 'fa-percent',
                                            'gift' => 'fa-gift',
                                            'fire' => 'fa-fire',
                                            'flash' => 'fa-bolt',
                                        ];
                                        $previewIconClass = $iconClassMap[$settings['icon']] ?? 'fa-tag';
                                    ?>
                                    <i class="fas <?php echo $previewIconClass; ?>"></i>
                                    <?php echo htmlspecialchars($settings['label']); ?>
                                </span>
                                <p class="text-muted small mt-3 mb-0">
                                    This is how the entry looks before the category list in the
                                    header mega menu (desktop) and sidebar drawer (mobile).
                                </p>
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
</body>
</html>
