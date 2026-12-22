<?php
// Shared API-ready Category Add Builder for Level 2 (Sub Category) & Level 3 (Sub-Sub Category).
// Matches the exact design, flow, and home_sections integration of add-main-category.php.
$bLevel        = (int)($builderLevel ?? 2);
$isSubSub      = ($bLevel === 3);
$levelTitle    = $isSubSub ? 'Sub-Sub Category' : 'Sub Category';
$levelBadgeCls = $isSubSub ? 'bg-warning text-dark' : 'bg-success';
$accentText    = $isSubSub ? 'text-warning' : 'text-success';
$innerMeta     = getCategoryInnerContentMeta($bLevel);

$nextOrder          = (int)$controller->getNextDisplayOrder($bLevel, (int)($preselectParentId ?? 0));
$deskHomeSecList    = $controller->getHomeSectionsOrderList('desktop');
$mobHomeSecList     = $controller->getHomeSectionsOrderList('mobile');
$nextDeskHomeSecOrd = count($deskHomeSecList) + 1;
$nextMobHomeSecOrd  = count($mobHomeSecList) + 1;
$deskDesigns        = getCategoryHomeDesigns('desktop');
$mobDesigns         = getCategoryHomeDesigns('mobile');
$homeFormats        = getCategoryHomeFormats();
$mobileLayouts      = getMobileHomeLayouts();

$curDeskDes    = $_POST['desktop_home_design'] ?? '';
$curDeskFormat = $_POST['desktop_home_format'] ?? '';
$curMobDes     = $_POST['mobile_home_design'] ?? '';
$curMobLayout  = $_POST['mobile_home_layout'] ?? '';
$curDeskShow   = $_POST['desktop_home_show'] ?? 'no';
$curMobShow    = $_POST['mobile_home_show'] ?? 'no';
$curAfter      = $_POST['after_save'] ?? 'edit';
$selectedPrimaryParent = (int)($_POST['parent_id'] ?? ($preselectParentId ?? 0));
$selectedExtraParents  = parseIdList($_POST['additional_parent_ids'] ?? []);
$selectedMainFilters   = parseIdList($_POST['main_category_ids'] ?? []);
$swatches = ['#ffffff', '#f8fafc', '#eff6ff', '#f0fdf4', '#fefce8', '#fff1f2', '#f5f3ff', '#1e293b'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="shortcut icon" href="favicon.png" />
    <link rel="icon" type="image/png" href="favicon.png" />
    <title>Add New <?php echo $levelTitle; ?> | Manage Categories</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link class="js-stylesheet" href="css/light.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/settings.js"></script>
    <style>
        body { opacity: 1 !important; font-family: 'Inter', sans-serif; background-color: #f4f6f9; color: #1e293b; }
        .required-field::after { content: " *"; color: #dc3545; }
        .module-nav-pills { display: flex; gap: 6px; flex-wrap: wrap; background: #fff; padding: 6px; border-radius: 10px; border: 1px solid #e2e8f0; }
        .module-nav-link { padding: 7px 13px; font-size: 12.5px; font-weight: 600; color: #475569; text-decoration: none; border-radius: 7px; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s ease; }
        .module-nav-link:hover { color: #0d6efd; background: #eff6ff; }
        .module-nav-link.active { color: #fff; background: #0d6efd; }
        .step-jump-bar { position: sticky; top: 0; z-index: 20; background: rgba(244, 246, 249, 0.94); backdrop-filter: blur(8px); padding: 8px 0 12px; margin-bottom: 6px; }
        .step-jump-inner { display: flex; gap: 6px; flex-wrap: wrap; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 6px; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04); }
        .step-pill { flex: 1 1 auto; display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 8px 12px; border-radius: 7px; font-size: 12.5px; font-weight: 600; color: #475569; text-decoration: none; transition: all 0.15s ease; white-space: nowrap; }
        .step-pill:hover { background: #f1f5f9; color: #0f172a; }
        .step-pill.active { background: #0d6efd; color: #fff; }
        .step-pill .step-dot { width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; background: #e2e8f0; color: #334155; }
        .step-pill.active .step-dot { background: rgba(255,255,255,0.22); color: #fff; }
        .builder-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04); scroll-margin-top: 76px; }
        .builder-card-header { padding: 16px 22px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .builder-card-header .step-icon { width: 36px; height: 36px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0; }
        .builder-card-body { padding: 22px; }
        .api-chip { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 11px; font-weight: 600; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; padding: 3px 8px; border-radius: 6px; }
        .sub-section-box { border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; background: #fafcff; }
        .sub-section-box + .sub-section-box { margin-top: 16px; }
        .sub-section-title { font-size: 13px; font-weight: 700; color: #0f172a; display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; flex-wrap: wrap; }
        .choice-card-input { display: none; }
        .choice-card { display: block; height: 100%; cursor: pointer; border: 1.5px solid #e2e8f0; border-radius: 9px; padding: 12px 14px; background: #fff; transition: all 0.15s ease; position: relative; }
        .choice-card:hover { border-color: #93c5fd; background: #f8fbff; }
        .choice-card-input:checked + .choice-card { border-color: #0d6efd; background: #eff6ff; box-shadow: 0 0 0 1px #0d6efd; }
        .choice-card-input:checked + .choice-card.accent-info { border-color: #0891b2; background: #ecfeff; box-shadow: 0 0 0 1px #0891b2; }
        .design-card { display: block; height: 100%; cursor: pointer; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 10px; background: #fff; transition: all 0.15s ease; position: relative; }
        .design-card:hover { border-color: #93c5fd; transform: translateY(-1px); }
        .choice-card-input:checked + .design-card { border-color: #0d6efd; background: #eff6ff; box-shadow: 0 0 0 1px #0d6efd; }
        .choice-card-input:checked + .design-card.accent-info { border-color: #0891b2; background: #ecfeff; box-shadow: 0 0 0 1px #0891b2; }
        .design-check { position: absolute; top: 8px; right: 8px; font-size: 14px; color: #0d6efd; display: none; }
        .design-card.accent-info .design-check { color: #0891b2; }
        .choice-card-input:checked + .design-card .design-check { display: block; }
        .dwf { height: 68px; background: #f1f5f9; border-radius: 7px; padding: 5px; display: grid; gap: 4px; margin-bottom: 8px; overflow: hidden; }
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
        .choice-card-input:checked + .design-card .dwf span, .choice-card-input:checked + .choice-card .dwf span { background: #93c5fd; }
        .choice-card-input:checked + .design-card .dwf .dwf-tall, .choice-card-input:checked + .choice-card .dwf .dwf-tall, .choice-card-input:checked + .choice-card .dwf-card .dwf-c-tall { background: #2563eb; }
        .choice-card-input:checked + .choice-card .dwf-card { background: #dbeafe; }
        .choice-card-input:checked + .design-card.accent-info .dwf span { background: #67e8f9; }
        .choice-card-input:checked + .design-card.accent-info .dwf .dwf-tall { background: #0891b2; }
        .mwf { height: 86px; background: #f1f5f9; border-radius: 8px; padding: 6px; display: flex; flex-direction: column; gap: 4px; margin: 0 auto 7px; max-width: 96px; overflow: hidden; justify-content: space-between; border: 1px solid #e2e8f0; }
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
        .choice-card-input:checked + .choice-card.accent-info .mwf-banner, .choice-card-input:checked + .choice-card.accent-info .mwf-vcard.mwf-spot .mwf-tall { background: #0891b2; }
        .choice-card-input:checked + .choice-card.accent-info .mwf-vgrid6 span, .choice-card-input:checked + .choice-card.accent-info .mwf-vcard.mwf-quad span, .choice-card-input:checked + .choice-card.accent-info .mwf-stk span { background: #67e8f9; }
        .choice-card-input:checked + .choice-card.accent-info .mwf-vcard { background: #cffafe; }
        .format-grid-preview { display: grid; gap: 2px; width: 32px; margin: 0 auto 4px; }
        .format-grid-preview span { height: 7px; border-radius: 1.5px; background: #cbd5e1; display: block; }
        .choice-card-input:checked + .choice-card .format-grid-preview span { background: #0891b2; }
        .swatch-btn { width: 24px; height: 24px; border-radius: 6px; border: 1px solid #cbd5e1; padding: 0; cursor: pointer; }
        .upload-zone { border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 16px; background: #fff; }
        .image-preview-box { max-height: 120px; border-radius: 6px; display: none; border: 1px solid #e2e8f0; object-fit: cover; }
        .serp-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; }
        .serp-url { font-size: 12px; color: #202124; }
        .serp-title { font-size: 17px; color: #1a0dab; font-weight: 500; line-height: 1.3; margin: 2px 0; }
        .serp-desc { font-size: 13px; color: #4d5156; line-height: 1.45; }
        .sidebar-sticky { position: sticky; top: 14px; }
        .api-status-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-bottom: 1px dashed #e2e8f0; font-size: 12.5px; }
        .api-status-row:last-child { border-bottom: none; padding-bottom: 0; }
        .api-status-row .ep { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 11px; color: #475569; }
        .json-preview { background: #0f172a; color: #e2e8f0; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 11px; line-height: 1.5; padding: 12px; border-radius: 8px; max-height: 300px; overflow: auto; margin: 0; white-space: pre; }
        .mini-tile-preview { border-radius: 10px; border: 1px solid #e2e8f0; padding: 14px; min-height: 110px; display: flex; flex-direction: column; justify-content: space-between; gap: 8px; }
        .mini-tile-img { width: 100%; height: 90px; object-fit: cover; border-radius: 7px; border: 1px solid rgba(0,0,0,0.08); display: none; }
        .char-meter { height: 4px; border-radius: 4px; background: #e2e8f0; overflow: hidden; margin-top: 5px; }
        .char-meter > div { height: 100%; width: 0; transition: width 0.15s ease, background-color 0.15s ease; }
        .fmt-pill-hidden { display: none !important; }
        .field-num-badge { display: inline-flex; align-items: center; justify-content: center; background: #e2e8f0; color: #334155; font-size: 10.5px; font-weight: 700; min-width: 19px; height: 19px; padding: 0 5px; border-radius: 5px; margin-right: 6px; }
        @media (max-width: 1199.98px) { .sidebar-sticky { position: static; } }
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
                    <a href="view-categories.php?level=1" class="module-nav-link"><i class="fas fa-layer-group"></i> 2. All Main</a>
                    <a href="add-sub-category.php" class="module-nav-link <?php echo $bLevel === 2 ? 'active' : ''; ?>"><i class="fas fa-folder-plus"></i> 3. Add Sub</a>
                    <a href="view-categories.php?level=2" class="module-nav-link"><i class="fas fa-sitemap"></i> 4. All Sub</a>
                    <a href="add-sub-sub-category.php" class="module-nav-link <?php echo $bLevel === 3 ? 'active' : ''; ?>"><i class="fas fa-plus"></i> 5. Add Sub-Sub</a>
                    <a href="view-categories.php?level=3" class="module-nav-link"><i class="fas fa-list-ul"></i> 6. All Sub-Sub</a>
                    <a href="home-page-categories.php" class="module-nav-link"><i class="fas fa-home"></i> 7. Home Categories</a>
                </div>

                <!-- Header -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge <?php echo $levelBadgeCls; ?>">Level <?php echo $bLevel; ?> &bull; <?php echo $levelTitle; ?></span>
                            <span class="badge bg-light text-dark border">Inside Boxes: <?php echo htmlspecialchars($innerMeta['label']); ?></span>
                        </div>
                        <h2 class="h3 fw-bold mb-1">Add New <?php echo $levelTitle; ?></h2>
                        <p class="text-muted small mb-0"><?php echo htmlspecialchars($innerMeta['note']); ?> Syncs directly with <code>home_sections</code> &amp; frontend APIs.</p>
                    </div>
                    <a href="view-categories.php?level=<?php echo $bLevel; ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> All <?php echo $levelTitle; ?>s
                    </a>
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

                <form method="POST" enctype="multipart/form-data" id="catBuilderForm">
                    <div class="row g-4">
                        <div class="col-xl-8">

                            <!-- Step Jump Bar -->
                            <div class="step-jump-bar">
                                <div class="step-jump-inner">
                                    <a href="#sec-identity" class="step-pill active" data-step="sec-identity"><span class="step-dot">1</span> Parents &amp; Identity</a>
                                    <a href="#sec-desktop" class="step-pill" data-step="sec-desktop"><span class="step-dot">2</span> Desktop</a>
                                    <a href="#sec-mobile" class="step-pill" data-step="sec-mobile"><span class="step-dot">3</span> Mobile (Vertical)</a>
                                    <a href="#sec-seo" class="step-pill" data-step="sec-seo"><span class="step-dot">4</span> SEO</a>
                                </div>
                            </div>

                            <!-- STEP 1: PARENTS, IDENTITY & SCOPE -->
                            <section class="builder-card" id="sec-identity">
                                <div class="builder-card-header">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="step-icon bg-primary bg-opacity-10 <?php echo $accentText; ?>"><i class="fas fa-sitemap"></i></span>
                                        <div>
                                            <h5 class="fw-bold mb-0">1. Parents, Identity &amp; Scope</h5>
                                            <div class="text-muted small">Choose parent categories, page scope, name &amp; URL slug.</div>
                                        </div>
                                    </div>
                                    <span class="api-chip">category_api.php</span>
                                </div>
                                <div class="builder-card-body">
                                    <!-- Page Scope -->
                                    <div class="mb-4">
                                        <label class="form-label fw-bold mb-2">Where will this <?php echo strtolower($levelTitle); ?> be used?</label>
                                        <div class="row g-2">
                                            <?php foreach ([
                                                'both' => ['fa-layer-group', 'Both Pages', 'Home page & all inner pages'],
                                                'home_page' => ['fa-home', 'Home Pages', 'Homepage showcase sections'],
                                                'other_pages' => ['fa-compass', 'Other Pages', 'Header menu & category pages'],
                                            ] as $sVal => [$sIcon, $sTitle, $sDesc]): ?>
                                                <div class="col-md-4">
                                                    <input type="radio" class="choice-card-input api-watch" name="page_target" id="pt_<?php echo $sVal; ?>" value="<?php echo $sVal; ?>" <?php echo curRadio('page_target', $sVal, 'both'); ?>>
                                                    <label class="choice-card" for="pt_<?php echo $sVal; ?>">
                                                        <div class="d-flex align-items-center gap-2 mb-1"><i class="fas <?php echo $sIcon; ?> text-primary"></i><span class="fw-bold small"><?php echo $sTitle; ?></span></div>
                                                        <div class="text-muted" style="font-size:11.5px;"><?php echo $sDesc; ?></div>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <?php if (!$isSubSub): ?>
                                        <!-- Level 2: Main Category Primary + Multiple Select -->
                                        <div class="mb-4 p-3 bg-light border rounded">
                                            <label class="form-label required-field fw-bold mb-2" for="primaryParentSel">
                                                <span class="field-num-badge">1</span>Main Category (Primary &amp; Multiple Select)
                                            </label>
                                            <select name="parent_id" id="primaryParentSel" class="form-select mb-2 api-watch" required>
                                                <option value="">-- Select Primary Main Category --</option>
                                                <?php foreach ($mainCategories as $main): ?>
                                                    <option value="<?php echo (int)$main['id']; ?>" <?php echo $selectedPrimaryParent === (int)$main['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($main['name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="small fw-semibold text-muted mb-1">Also associate with additional Main Categories (multiple):</div>
                                            <div class="row g-1" style="max-height:130px;overflow-y:auto;">
                                                <?php foreach ($mainCategories as $main): $mid = (int)$main['id']; ?>
                                                    <div class="col-md-4 col-6">
                                                        <div class="form-check small">
                                                            <input class="form-check-input" type="checkbox" name="additional_parent_ids[]" value="<?php echo $mid; ?>" id="add_main_<?php echo $mid; ?>" <?php echo in_array($mid, $selectedExtraParents, true) ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="add_main_<?php echo $mid; ?>"><?php echo htmlspecialchars($main['name']); ?></label>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <!-- Level 3: Main Filter (Multiple) + Sub Primary & Multiple Select -->
                                        <div class="mb-3 p-3 bg-light border rounded">
                                            <label class="form-label fw-bold mb-1">
                                                <span class="field-num-badge">1</span>Main Category Filter (Multiple Select)
                                            </label>
                                            <div class="small text-muted mb-2">Check one or more Main Categories to filter the Sub Categories below.</div>
                                            <div class="row g-1" style="max-height:120px;overflow-y:auto;">
                                                <?php foreach ($mainCategories as $main): $mid = (int)$main['id']; ?>
                                                    <div class="col-md-4 col-6">
                                                        <div class="form-check small">
                                                            <input class="form-check-input l3-main-filter" type="checkbox" name="main_category_ids[]" value="<?php echo $mid; ?>" id="l3_main_<?php echo $mid; ?>" <?php echo in_array($mid, $selectedMainFilters, true) ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="l3_main_<?php echo $mid; ?>"><?php echo htmlspecialchars($main['name']); ?></label>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <div class="mb-4 p-3 bg-light border rounded">
                                            <label class="form-label required-field fw-bold mb-2" for="l3PrimarySub">
                                                <span class="field-num-badge">2</span>Sub Category (Primary &amp; Multiple Select)
                                            </label>
                                            <select name="parent_id" id="l3PrimarySub" class="form-select mb-2 api-watch" required>
                                                <option value="">-- Select Primary Sub Category --</option>
                                                <?php foreach ($subCategories as $sub): $sid = (int)$sub['id']; $spid = (int)($sub['parent_id'] ?? 0); ?>
                                                    <option value="<?php echo $sid; ?>" data-main-id="<?php echo $spid; ?>" <?php echo $selectedPrimaryParent === $sid ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($sub['name']); ?><?php if (!empty($sub['parent_name'])): ?> (<?php echo htmlspecialchars($sub['parent_name']); ?>)<?php endif; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="small fw-semibold text-muted mb-1">Also associate with additional Sub Categories (multiple):</div>
                                            <div class="row g-1" id="l3AdditionalSubs" style="max-height:140px;overflow-y:auto;">
                                                <?php foreach ($subCategories as $sub): $sid = (int)$sub['id']; $spid = (int)($sub['parent_id'] ?? 0); ?>
                                                    <div class="col-md-4 col-6 l3-sub-item" data-main-id="<?php echo $spid; ?>">
                                                        <div class="form-check small">
                                                            <input class="form-check-input" type="checkbox" name="additional_parent_ids[]" value="<?php echo $sid; ?>" id="add_sub_<?php echo $sid; ?>" <?php echo in_array($sid, $selectedExtraParents, true) ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="add_sub_<?php echo $sid; ?>"><?php echo htmlspecialchars($sub['name']); ?></label>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Name & Slug -->
                                    <?php $nBase = $isSubSub ? 3 : 2; ?>
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label required-field fw-bold" for="catName">
                                                <span class="field-num-badge"><?php echo $nBase; ?></span><?php echo $levelTitle; ?> Name
                                            </label>
                                            <input type="text" class="form-control form-control-lg api-watch" name="name" id="catName" required value="<?php echo curVal('name'); ?>" placeholder="<?php echo $isSubSub ? 'e.g. Leather Diaries' : 'e.g. Diaries & Notebooks'; ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label required-field fw-bold d-flex justify-content-between" for="catSlug">
                                                <span><span class="field-num-badge"><?php echo $nBase + 1; ?></span>URL Slug</span>
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="resetSlugBtn" style="font-size:11.5px;"><i class="fas fa-sync-alt me-1"></i>Auto</button>
                                            </label>
                                            <input type="text" class="form-control form-control-lg api-watch" name="slug" id="catSlug" required value="<?php echo curVal('slug'); ?>" placeholder="auto-generated-slug"<?php echo !empty($_POST['slug']) ? ' data-manual="true"' : ''; ?>>
                                            <div class="text-muted mt-1" style="font-size:11.5px;"><i class="fas fa-link me-1"></i>/category/<span class="fw-semibold text-dark" id="slugPreview"><?php echo curVal('slug', 'your-slug'); ?></span></div>
                                        </div>
                                    </div>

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
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- STEP 2: DESKTOP EXPERIENCE -->
                            <section class="builder-card" id="sec-desktop">
                                <div class="builder-card-header">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="step-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-desktop"></i></span>
                                        <div>
                                            <h5 class="fw-bold mb-0">2. Desktop Experience</h5>
                                            <div class="text-muted small">Top Menu inside settings + Desktop Home Page card layout.</div>
                                        </div>
                                    </div>
                                    <span class="api-chip">menu_api.php?device=desktop</span>
                                </div>
                                <div class="builder-card-body">

                                    <!-- 2A: Top Menu Inside -->
                                    <div class="sub-section-box">
                                        <div class="sub-section-title">
                                            <span><i class="fas fa-bars text-primary me-2"></i>Top Menu Inside Settings</span>
                                            <span class="api-chip">type=inner</span>
                                        </div>
                                        <?php $tm = $isSubSub ? 5 : 4; ?>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge"><?php echo $tm++; ?></span>Status</label>
                                                <select name="desktop_menu_status" id="desktopMenuStatus" class="form-select api-watch">
                                                    <option value="show" <?php echo curSel('desktop_menu_status', 'show', 'show'); ?>>Show</option>
                                                    <option value="hide" <?php echo curSel('desktop_menu_status', 'hide'); ?>>Hide</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge"><?php echo $tm++; ?></span>Sort Order</label>
                                                <input type="number" class="form-control api-watch" name="desktop_menu_order" id="desktopMenuOrder" value="<?php echo curVal('desktop_menu_order', $nextOrder); ?>" min="1">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge"><?php echo $tm++; ?></span>Text Tag</label>
                                                <input type="text" class="form-control api-watch" name="desktop_menu_tag" id="desktopMenuTag" value="<?php echo curVal('desktop_menu_tag'); ?>" placeholder="e.g. Hot, New">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge"><?php echo $tm++; ?></span>Tag BG Color</label>
                                                <div class="input-group">
                                                    <input type="color" class="form-control form-control-color api-watch" id="menuTagBgPicker" value="<?php echo curVal('desktop_menu_tag_bg', '#e11d48'); ?>">
                                                    <input type="text" class="form-control api-watch" name="desktop_menu_tag_bg" id="menuTagBgText" value="<?php echo curVal('desktop_menu_tag_bg'); ?>" placeholder="#e11d48">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2B: Desktop Home Page Section -->
                                    <div class="sub-section-box">
                                        <div class="sub-section-title">
                                            <span><i class="fas fa-home text-primary me-2"></i>Desktop Home Page Section</span>
                                            <span class="api-chip">home_sections (desktop)</span>
                                        </div>
                                        <?php $dh = $isSubSub ? 9 : 8; ?>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold" for="desktopHomeShowSelect">
                                                <span class="field-num-badge"><?php echo $dh++; ?></span>Show on Home Pages Design
                                            </label>
                                            <select name="desktop_home_show" class="form-select api-watch" id="desktopHomeShowSelect" style="max-width:380px;">
                                                <option value="no"  <?php echo curSel('desktop_home_show', 'no', 'no'); ?>>No &mdash; Hide from Home Page</option>
                                                <option value="yes" <?php echo curSel('desktop_home_show', 'yes'); ?>>Yes &mdash; Display on Home Page</option>
                                            </select>
                                        </div>

                                        <div id="desktopHomeDesignFields" style="<?php echo $curDeskShow === 'yes' ? '' : 'display:none;'; ?>">
                                            <div class="alert <?php echo $isSubSub ? 'alert-warning' : 'alert-light border'; ?> py-2 px-3 mb-3 small">
                                                <i class="fas <?php echo $isSubSub ? 'fa-box-open' : 'fa-sitemap'; ?> me-1"></i>
                                                <strong>Inside Boxes:</strong> <?php echo htmlspecialchars($innerMeta['label']); ?> &mdash; <?php echo htmlspecialchars($innerMeta['note']); ?>
                                            </div>

                                            <!-- 3 Confirmed Designs -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold mb-2">
                                                    <span class="field-num-badge"><?php echo $dh++; ?></span>Select Desktop Home Design (3 Types)
                                                </label>
                                                <div class="row g-2" id="desktopDesignCards">
                                                    <?php foreach ($deskDesigns as $dKey => $dInfo): ?>
                                                        <div class="col-md-4">
                                                            <input type="radio" class="choice-card-input api-watch" name="desktop_home_design" id="dhd_<?php echo $dKey; ?>" value="<?php echo $dKey; ?>"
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

                                            <!-- Row Format (3-Col / 2-Col + Large Image Left/Right) -->
                                            <div class="mb-3" id="desktopHomeFormatBox" style="<?php echo $curDeskDes !== '' ? '' : 'display:none;'; ?>">
                                                <label class="form-label fw-bold mb-2">
                                                    <span class="field-num-badge"><?php echo ($dh - 1); ?>B</span>Select Row Format (Columns &amp; Large Image Position)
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

                                            <!-- Conditional Large Side Image Upload (Left/Right) -->
                                            <div class="mb-3 upload-zone" id="desktopHomeImageBox" style="display:none;">
                                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                                    <label class="form-label fw-bold mb-0"><span class="field-num-badge"><?php echo $dh++; ?></span><span id="desktopHomeImageLabel">Large Side Image Upload</span></label>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <button type="button" class="btn btn-outline-primary" id="btnDeskSideLeft" data-set-side="left"><i class="fas fa-align-left me-1"></i>Left</button>
                                                        <button type="button" class="btn btn-outline-primary" id="btnDeskSideRight" data-set-side="right">Right<i class="fas fa-align-right ms-1"></i></button>
                                                    </div>
                                                </div>
                                                <div class="text-muted small mb-2" id="desktopHomeImageHint">Upload the large featured image shown beside your columns.</div>
                                                <input type="file" class="form-control" name="desktop_image" id="desktopImageInput" accept="image/*">
                                                <img id="prevDeskHomeImg" class="image-preview-box mt-2" alt="Desktop home preview">
                                            </div>
                                            <div class="alert alert-secondary py-2 px-3 mb-3 small" id="desktopNoSideImgNote" style="display:none;">
                                                <i class="fas fa-columns me-1"></i><strong>3-Column Format selected:</strong> No side image slot used.
                                            </div>

                                            <!-- Background Colour & Upload -->
                                            <div class="mb-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge"><?php echo $dh++; ?></span>Background Colour &amp; Background Image</label>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                    <div class="input-group" style="max-width:240px;">
                                                        <input type="color" class="form-control form-control-color api-watch" id="desktopBgColorPicker" value="<?php echo curVal('desktop_bg_color', '#f8fafc'); ?>">
                                                        <input type="text" class="form-control api-watch" name="desktop_bg_color" id="desktopBgColorText" value="<?php echo curVal('desktop_bg_color'); ?>" placeholder="#f8fafc">
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-1">
                                                        <?php foreach ($swatches as $hex): ?>
                                                            <button type="button" class="swatch-btn" style="background:<?php echo $hex; ?>;" data-target-text="desktopBgColorText" data-target-picker="desktopBgColorPicker" data-color="<?php echo $hex; ?>"></button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                                <input type="file" class="form-control" name="desktop_bg_image" id="desktopBgImageInput" accept="image/*">
                                                <img id="prevDeskBgImg" class="image-preview-box mt-2" alt="Desktop background preview">
                                            </div>

                                            <!-- Home Sort Order (home_sections) -->
                                            <div class="pt-2 border-top">
                                                <label class="form-label fw-bold" for="desktopHomeOrder"><span class="field-num-badge"><?php echo $dh++; ?></span>Home Sort Order <span class="text-muted fw-normal small">(home_sections)</span></label>
                                                <input type="number" class="form-control api-watch" name="desktop_home_order" id="desktopHomeOrder" value="<?php echo curVal('desktop_home_order', $nextDeskHomeSecOrd); ?>" min="1" max="<?php echo $nextDeskHomeSecOrd; ?>" style="max-width:240px;">
                                                <div class="text-muted mt-1 mb-2" style="font-size:11px;">Position 1&ndash;<?php echo $nextDeskHomeSecOrd; ?> in Desktop homepage layout</div>
                                                <?php if (!empty($deskHomeSecList)): ?>
                                                    <div class="bg-white border rounded px-3 py-2" style="font-size:11.5px;">
                                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                                            <span class="fw-semibold text-dark"><i class="fas fa-layer-group me-1 text-primary"></i>Live Desktop <code>home_sections</code> Order (<?php echo count($deskHomeSecList); ?>)</span>
                                                            <span class="badge bg-primary bg-opacity-10 text-primary" id="deskHomeSecPreview"></span>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1" id="deskHomeSecChips" style="max-height:90px;overflow-y:auto;">
                                                            <?php foreach ($deskHomeSecList as $hs): ?>
                                                                <span class="badge bg-light text-dark border fw-normal" data-pos="<?php echo (int)$hs['position']; ?>" style="font-size:10.5px;"><strong><?php echo (int)$hs['position']; ?>.</strong> <?php echo htmlspecialchars($hs['label']); ?></span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- STEP 3: MOBILE EXPERIENCE (VERTICAL) -->
                            <section class="builder-card" id="sec-mobile">
                                <div class="builder-card-header">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="step-icon bg-info bg-opacity-10 text-info"><i class="fas fa-mobile-alt"></i></span>
                                        <div>
                                            <h5 class="fw-bold mb-0">3. Mobile Experience (Vertical Layout)</h5>
                                            <div class="text-muted small">Mobile top bar/sidebar + vertical card layout for Mobile Home.</div>
                                        </div>
                                    </div>
                                    <span class="api-chip">menu_api.php?device=mobile</span>
                                </div>
                                <div class="builder-card-body">
                                    <div class="sub-section-box">
                                        <div class="sub-section-title"><span><i class="fas fa-bars text-info me-2"></i>Top Bar &amp; Sidebar Menu</span><span class="api-chip">type=inner</span></div>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge">1</span>Top Bar Status</label>
                                                <select name="mobile_topbar_status" id="mobileTopbarStatus" class="form-select api-watch">
                                                    <option value="show" <?php echo curSel('mobile_topbar_status', 'show', 'show'); ?>>Show</option>
                                                    <option value="hide" <?php echo curSel('mobile_topbar_status', 'hide'); ?>>Hide</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge">2</span>Top Bar Order</label>
                                                <input type="number" class="form-control api-watch" name="mobile_topbar_order" id="mobileTopbarOrder" value="<?php echo curVal('mobile_topbar_order', $nextOrder); ?>" min="0">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge">3</span>Sidebar Status</label>
                                                <select name="mobile_sidebar_status" id="mobileSidebarStatus" class="form-select api-watch">
                                                    <option value="yes" <?php echo curSel('mobile_sidebar_status', 'yes', 'yes'); ?>>Show</option>
                                                    <option value="no"  <?php echo curSel('mobile_sidebar_status', 'no'); ?>>Hide</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge">4</span>Sidebar Order</label>
                                                <input type="number" class="form-control api-watch" name="mobile_sidebar_order" id="mobileSidebarOrder" value="<?php echo curVal('mobile_sidebar_order', $nextOrder); ?>" min="0">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="sub-section-box">
                                        <div class="sub-section-title"><span><i class="fas fa-arrows-alt-v text-info me-2"></i>Mobile Home View (Vertical)</span><span class="api-chip">home_sections (mobile)</span></div>

                                        <div class="mb-3 p-3 bg-white border rounded">
                                            <label class="form-label fw-bold mb-1" for="mobileHomeShowSelect"><span class="field-num-badge">5</span>Kya aap Mobile Home View design karna chahte hain?</label>
                                            <select name="mobile_home_show" class="form-select api-watch" id="mobileHomeShowSelect" style="max-width:380px;">
                                                <option value="no"  <?php echo curSel('mobile_home_show', 'no', 'no'); ?>>No &mdash; Skip Mobile Home View</option>
                                                <option value="yes" <?php echo curSel('mobile_home_show', 'yes'); ?>>Yes &mdash; Design Mobile Home View</option>
                                            </select>
                                        </div>

                                        <div id="mobileHomeDesignFields" style="<?php echo $curMobShow === 'yes' ? '' : 'display:none;'; ?>">
                                            <div class="alert alert-info py-2 px-3 mb-3 small">
                                                <i class="fas fa-arrows-alt-v me-1"></i><strong>Vertical Mobile View:</strong> Design 1 = upar 1 badi image + neeche <strong>2-2 cards ke 3 rows (6 cards)</strong>. Inside boxes: <strong><?php echo htmlspecialchars($innerMeta['label']); ?></strong>.
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold mb-2"><span class="field-num-badge">6</span>Select Mobile Home Design (3 Types)</label>
                                                <div class="row g-2" id="mobileDesignCards">
                                                    <?php foreach ($mobDesigns as $dKey => $dInfo): ?>
                                                        <div class="col-md-4">
                                                            <input type="radio" class="choice-card-input api-watch" name="mobile_home_design" id="mhd_<?php echo $dKey; ?>" value="<?php echo $dKey; ?>"
                                                                   data-layouts="<?php echo htmlspecialchars(implode(',', $dInfo['layouts'])); ?>"
                                                                   data-default-layout="<?php echo htmlspecialchars($dInfo['default_layout']); ?>"
                                                                   data-upload-top="<?php echo htmlspecialchars($dInfo['upload_top']); ?>"
                                                                   data-upload-bottom="<?php echo htmlspecialchars($dInfo['upload_bottom']); ?>"
                                                                   data-hint="<?php echo htmlspecialchars($dInfo['hint']); ?>"
                                                                   <?php echo ($curMobDes === $dKey) ? 'checked' : ''; ?>>
                                                            <label class="design-card accent-info" for="mhd_<?php echo $dKey; ?>">
                                                                <i class="fas fa-check-circle design-check"></i>
                                                                <?php echo renderDesignWireframeHtml($dInfo['wf']); ?>
                                                                <div class="fw-bold" style="font-size:12px;"><?php echo htmlspecialchars($dInfo['label']); ?></div>
                                                                <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($dInfo['sub']); ?></div>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <div class="mb-3" id="mobileHomeLayoutBox" style="<?php echo $curMobDes !== '' ? '' : 'display:none;'; ?>">
                                                <label class="form-label fw-bold mb-2"><span class="field-num-badge">6B</span>Select Mobile Vertical Layout (Top / Bottom Image)</label>
                                                <div class="row g-2" id="mobileLayoutCards">
                                                    <?php foreach ($mobileLayouts as $lKey => $lInfo): ?>
                                                        <div class="col-md-4 mlay-opt" data-layout="<?php echo $lKey; ?>">
                                                            <input type="radio" class="choice-card-input api-watch" name="mobile_home_layout" id="mlay_<?php echo $lKey; ?>" value="<?php echo $lKey; ?>"
                                                                   data-has-banner="<?php echo $lInfo['has_banner'] ? '1' : '0'; ?>"
                                                                   data-pos="<?php echo htmlspecialchars($lInfo['pos']); ?>"
                                                                   <?php echo ($curMobLayout === $lKey) ? 'checked' : ''; ?>>
                                                            <label class="choice-card accent-info text-center py-2 px-2" for="mlay_<?php echo $lKey; ?>">
                                                                <div class="mlay-wf-slot" data-mlay-wf="<?php echo htmlspecialchars($lInfo['wf']); ?>"><?php echo renderMobileLayoutWireframeHtml($lInfo['wf'], ($curMobDes === 'home_design_3' ? 'spotlight' : 'quad-4')); ?></div>
                                                                <div class="fw-bold" style="font-size:11.5px;"><?php echo htmlspecialchars($lInfo['short']); ?></div>
                                                                <div class="text-muted" style="font-size:10.5px;"><?php echo htmlspecialchars($lInfo['desc']); ?></div>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold mb-2"><span class="field-num-badge">7</span>Product / Item Box Count</label>
                                                <div class="row g-2">
                                                    <?php foreach (['4' => '4 Image Box', '6' => '6 Image Box', '8' => '8 Image Box'] as $fmt => $fmtLabel): ?>
                                                        <div class="col-4">
                                                            <input type="radio" class="choice-card-input api-watch" name="mobile_home_format" id="mfmt_<?php echo $fmt; ?>" value="<?php echo $fmt; ?>" <?php echo curRadio('mobile_home_format', $fmt, '6'); ?>>
                                                            <label class="choice-card accent-info text-center py-2" for="mfmt_<?php echo $fmt; ?>">
                                                                <div class="format-grid-preview" style="grid-template-columns:repeat(2,1fr);width:26px;">
                                                                    <?php for ($i = 0; $i < (int)$fmt; $i++): ?><span></span><?php endfor; ?>
                                                                </div>
                                                                <div class="fw-bold" style="font-size:12px;"><?php echo $fmtLabel; ?></div>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold"><span class="field-num-badge">8</span>Background Colour &amp; Background Image</label>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                    <div class="input-group" style="max-width:240px;">
                                                        <input type="color" class="form-control form-control-color api-watch" id="mobileBgColorPicker" value="<?php echo curVal('mobile_bg_color', '#f8fafc'); ?>">
                                                        <input type="text" class="form-control api-watch" name="mobile_bg_color" id="mobileBgColorText" value="<?php echo curVal('mobile_bg_color'); ?>" placeholder="#f8fafc">
                                                    </div>
                                                </div>
                                                <input type="file" class="form-control" name="mobile_bg_image" id="mobileBgImageInput" accept="image/*">
                                                <img id="prevMobBgImg" class="image-preview-box mt-2" alt="Mobile bg preview">
                                            </div>

                                            <div class="mb-3 upload-zone" id="mobileHomeImageBox" style="display:none;">
                                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                                    <label class="form-label fw-bold mb-0"><span class="field-num-badge">9</span><span id="mobileHomeImageLabel">Mobile Big Image Upload</span></label>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <button type="button" class="btn btn-outline-info" id="btnMobPosTop" data-set-mob-pos="top"><i class="fas fa-arrow-up me-1"></i>Top</button>
                                                        <button type="button" class="btn btn-outline-info" id="btnMobPosBottom" data-set-mob-pos="bottom">Bottom<i class="fas fa-arrow-down ms-1"></i></button>
                                                    </div>
                                                </div>
                                                <div class="text-muted small mb-2" id="mobileHomeImageHint">Upload full-width mobile banner image.</div>
                                                <input type="file" class="form-control" name="mobile_image" id="mobileImageInput" accept="image/*">
                                                <img id="prevMobHomeImg" class="image-preview-box mt-2" alt="Mobile home preview">
                                            </div>
                                            <div class="alert alert-secondary py-2 px-3 mb-3 small" id="mobileNoBannerNote" style="display:none;">
                                                <i class="fas fa-arrows-alt-v me-1"></i><strong>Vertical Stack Only selected:</strong> No banner image slot used.
                                            </div>

                                            <div class="pt-2 border-top">
                                                <label class="form-label fw-bold" for="mobileHomeOrder"><span class="field-num-badge">10</span>Mobile Home Sort Order <span class="text-muted fw-normal small">(home_sections)</span></label>
                                                <input type="number" class="form-control api-watch" name="mobile_home_order" id="mobileHomeOrder" value="<?php echo curVal('mobile_home_order', $nextMobHomeSecOrd); ?>" min="1" max="<?php echo $nextMobHomeSecOrd; ?>" style="max-width:240px;">
                                                <div class="text-muted mt-1 mb-2" style="font-size:11px;">Position 1&ndash;<?php echo $nextMobHomeSecOrd; ?> in Mobile homepage layout</div>
                                                <?php if (!empty($mobHomeSecList)): ?>
                                                    <div class="bg-white border rounded px-3 py-2" style="font-size:11.5px;">
                                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                                            <span class="fw-semibold text-dark"><i class="fas fa-mobile-alt me-1 text-info"></i>Live Mobile <code>home_sections</code> Order (<?php echo count($mobHomeSecList); ?>)</span>
                                                            <span class="badge bg-info bg-opacity-10 text-info" id="mobHomeSecPreview"></span>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1" id="mobHomeSecChips" style="max-height:90px;overflow-y:auto;">
                                                            <?php foreach ($mobHomeSecList as $hs): ?>
                                                                <span class="badge bg-light text-dark border fw-normal" data-pos="<?php echo (int)$hs['position']; ?>" style="font-size:10.5px;"><strong><?php echo (int)$hs['position']; ?>.</strong> <?php echo htmlspecialchars($hs['label']); ?></span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- STEP 4: SEO -->
                            <section class="builder-card" id="sec-seo">
                                <div class="builder-card-header">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="step-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-search"></i></span>
                                        <div>
                                            <h5 class="fw-bold mb-0">4. SEO &amp; Search Preview</h5>
                                            <div class="text-muted small">Meta tags returned in the category API.</div>
                                        </div>
                                    </div>
                                    <span class="api-chip">category_api.php?slug=...</span>
                                </div>
                                <div class="builder-card-body">
                                    <div class="serp-box mb-4">
                                        <div class="serp-url">printmont.com &rsaquo; category &rsaquo; <span id="serpSlug">your-slug</span></div>
                                        <div class="serp-title" id="serpTitle"><?php echo $levelTitle; ?> | Printmont</div>
                                        <div class="serp-desc" id="serpDesc">Add a compelling meta description (150–160 chars).</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold d-flex justify-content-between"><span class="field-num-badge">11</span>Meta Title Name <small class="text-muted fw-normal"><span id="metaTitleCount">0</span>/60</small></label>
                                        <input type="text" class="form-control api-watch" name="meta_title" id="metaTitleInput" value="<?php echo curVal('meta_title'); ?>">
                                        <div class="char-meter"><div id="metaTitleBar"></div></div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold d-flex justify-content-between"><span class="field-num-badge">12</span>Meta Description <small class="text-muted fw-normal"><span id="metaDescCount">0</span>/160</small></label>
                                        <textarea class="form-control api-watch" name="meta_description" id="metaDescInput" rows="3"><?php echo curVal('meta_description'); ?></textarea>
                                        <div class="char-meter"><div id="metaDescBar"></div></div>
                                    </div>
                                    <div>
                                        <label class="form-label fw-bold"><span class="field-num-badge">13</span>Meta Keywords</label>
                                        <input type="text" class="form-control api-watch" name="meta_keywords" id="metaKeywordsInput" value="<?php echo curVal('meta_keywords'); ?>">
                                    </div>
                                </div>
                            </section>
                        </div>

                        <!-- STICKY RIGHT SIDEBAR -->
                        <div class="col-xl-4">
                            <div class="sidebar-sticky">
                                <div class="builder-card">
                                    <div class="builder-card-body">
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold text-muted mb-1" for="afterSaveSelect">After creating</label>
                                            <select name="after_save" id="afterSaveSelect" class="form-select form-select-sm">
                                                <option value="edit" <?php echo $curAfter === 'edit' ? 'selected' : ''; ?>>Open Edit Page (verify API)</option>
                                                <option value="new"  <?php echo $curAfter === 'new' ? 'selected' : ''; ?>>Add Another <?php echo $levelTitle; ?></option>
                                                <option value="list" <?php echo $curAfter === 'list' ? 'selected' : ''; ?>>Go to All <?php echo $levelTitle; ?>s</option>
                                            </select>
                                        </div>
                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-primary btn-lg fw-semibold"><i class="fas fa-check-circle me-1"></i> Create <?php echo $levelTitle; ?></button>
                                            <a href="view-categories.php?level=<?php echo $bLevel; ?>" class="btn btn-outline-secondary btn-sm">Cancel</a>
                                        </div>
                                    </div>
                                </div>

                                <div class="builder-card">
                                    <div class="builder-card-header py-3">
                                        <h6 class="fw-bold mb-0"><i class="fas fa-eye me-1 text-primary"></i>Live Card Preview</h6>
                                        <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($innerMeta['label']); ?></span>
                                    </div>
                                    <div class="builder-card-body py-3">
                                        <div class="mini-tile-preview" id="miniTileBox" style="background:#f8fafc;">
                                            <div class="d-flex align-items-center justify-content-between gap-2">
                                                <div class="fw-bold text-dark" id="miniTileName"><?php echo $levelTitle; ?> Name</div>
                                                <span class="badge" id="miniMenuTag" style="display:none;"></span>
                                            </div>
                                            <img id="miniTileImg" class="mini-tile-img" alt="Preview">
                                            <div class="d-flex align-items-center justify-content-between" style="font-size:11px;">
                                                <span class="text-muted" id="miniTileSlug">/category/slug</span>
                                                <span class="badge bg-dark bg-opacity-75" id="miniTileDesign">No design</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="builder-card">
                                    <div class="builder-card-header py-3"><h6 class="fw-bold mb-0"><i class="fas fa-plug me-1 text-success"></i>API Payload (<code><?php echo $innerMeta['type']; ?></code>)</h6><button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" id="copyJsonBtn" style="font-size:11px;"><i class="fas fa-copy me-1"></i>Copy</button></div>
                                    <div class="builder-card-body py-3"><pre class="json-preview" id="jsonPayloadPreview">{}</pre></div>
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
    const LEVEL = <?php echo $bLevel; ?>;
    const INNER_TYPE = <?php echo json_encode($innerMeta['type']); ?>;
    let hasDeskImgFile = false, hasMobImgFile = false, previewReady = false;

    const toSlug = s => s.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    const catName = $('catName'), catSlug = $('catSlug'), slugPreview = $('slugPreview');
    catName.addEventListener('input', () => {
        if (!catSlug.dataset.manual) catSlug.value = toSlug(catName.value);
        slugPreview.textContent = catSlug.value || 'your-slug';
        refreshPreview();
    });
    catSlug.addEventListener('input', () => {
        catSlug.dataset.manual = catSlug.value.trim() !== '' ? 'true' : '';
        slugPreview.textContent = catSlug.value || 'your-slug';
        refreshPreview();
    });
    $('resetSlugBtn').addEventListener('click', () => {
        catSlug.dataset.manual = '';
        catSlug.value = toSlug(catName.value);
        slugPreview.textContent = catSlug.value || 'your-slug';
        refreshPreview();
    });

    // Level 3: Main Category multi-select filter for Sub Categories
    const l3Mains = document.querySelectorAll('.l3-main-filter');
    if (l3Mains.length > 0) {
        const primSub = $('l3PrimarySub');
        const subItems = document.querySelectorAll('.l3-sub-item');
        const filterSubs = () => {
            const chosen = Array.from(l3Mains).filter(c => c.checked).map(c => c.value);
            subItems.forEach(item => {
                const ok = chosen.length === 0 || chosen.includes(item.dataset.mainId) || item.querySelector('input:checked');
                item.style.display = ok ? '' : 'none';
            });
            if (primSub) {
                Array.from(primSub.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.hidden = !(chosen.length === 0 || chosen.includes(opt.dataset.mainId) || opt.selected);
                });
            }
        };
        l3Mains.forEach(c => c.addEventListener('change', filterSubs));
        filterSubs();
    }

    // Home section toggles
    const toggleSection = (selId, boxId) => {
        const sel = $(selId), box = $(boxId);
        if (!sel || !box) return;
        const sync = () => { box.style.display = sel.value === 'yes' ? '' : 'none'; refreshPreview(); };
        sel.addEventListener('change', sync); sync();
    };
    toggleSection('desktopHomeShowSelect', 'desktopHomeDesignFields');
    toggleSection('mobileHomeShowSelect', 'mobileHomeDesignFields');

    // Desktop Design -> Row Format -> Left/Right Image Upload
    const buildMiniCardHtml = (t) => t === 'spotlight'
        ? '<div class="dwf-card dwf-spot"><span class="dwf-c-tall"></span><div class="dwf-stack"><span></span><span></span></div></div>'
        : '<div class="dwf-card dwf-quad4"><span></span><span></span><span></span><span></span></div>';

    const syncDesktopUploadUI = (des) => {
        const imgBox = $('desktopHomeImageBox'), noNote = $('desktopNoSideImgNote'), lbl = $('desktopHomeImageLabel'), hint = $('desktopHomeImageHint');
        const fmtRadio = document.querySelector('input[name="desktop_home_format"]:checked');
        if (!des || !fmtRadio) { imgBox.style.display = 'none'; noNote.style.display = 'none'; return; }
        const hasSide = fmtRadio.dataset.hasSide === '1', side = fmtRadio.dataset.side || 'none';
        if (hasSide) {
            imgBox.style.display = ''; noNote.style.display = 'none';
            lbl.textContent = side === 'right' ? des.dataset.uploadRight : des.dataset.uploadLeft;
            hint.textContent = des.dataset.hint || '';
            $('btnDeskSideLeft').className = side === 'left' ? 'btn btn-primary active' : 'btn btn-outline-primary';
            $('btnDeskSideRight').className = side === 'right' ? 'btn btn-primary active' : 'btn btn-outline-primary';
        } else {
            imgBox.style.display = 'none'; noNote.style.display = '';
        }
    };

    const syncFormatVisuals = (dk) => {
        const isSpot = dk === 'home_design_3';
        const ct = isSpot ? 'spotlight' : 'quad-4';
        const copyMap = isSpot ? {
            '3_col': ['3 Columns (3+3+3)', '3 spotlight cards (1 tall + 2 stacked)'],
            '2_col_banner_left': ['Img Left + 2 Col (3+3)', 'Large image Left + 2 spotlight cards'],
            '2_col_banner_right': ['2 Col (3+3) + Img Right', '2 spotlight cards + large image Right'],
        } : dk === 'home_design_2' ? {
            '3_col': ['3 Columns (4+4+4)', '3 quad cards (2×2 = 4 boxes each)'],
            '2_col_banner_left': ['Img Left + 2 Col (4+4)', 'Large image Left + 2 quad cards'],
            '2_col_banner_right': ['2 Col (4+4) + Img Right', '2 quad cards + large image Right'],
        } : {
            'banner_left': ['Img Left + Grid Right', 'Large image Left, 6/8 boxes Right'],
            'banner_right': ['Grid Left + Img Right', '6/8 boxes Left, large image Right'],
        };
        document.querySelectorAll('#desktopFormatCards .fmt-opt').forEach(card => {
            const slot = card.querySelector('.fmt-wf-slot');
            if (slot) {
                const wf = slot.dataset.fmtWf;
                if (wf === '3-col') slot.innerHTML = `<div class="dwf dwf-mini dwf-3col">${buildMiniCardHtml(ct)}${buildMiniCardHtml(ct)}${buildMiniCardHtml(ct)}</div>`;
                else if (wf === '2col-left') slot.innerHTML = `<div class="dwf dwf-mini dwf-2col-left"><span class="dwf-tall"></span>${buildMiniCardHtml(ct)}${buildMiniCardHtml(ct)}</div>`;
                else if (wf === '2col-right') slot.innerHTML = `<div class="dwf dwf-mini dwf-2col-right">${buildMiniCardHtml(ct)}${buildMiniCardHtml(ct)}<span class="dwf-tall"></span></div>`;
            }
            if (copyMap[card.dataset.fmt]) {
                card.querySelector('.fmt-title').textContent = copyMap[card.dataset.fmt][0];
                card.querySelector('.fmt-desc').textContent = copyMap[card.dataset.fmt][1];
            }
        });
    };

    const syncDesktopFormats = (des, changed) => {
        const box = $('desktopHomeFormatBox');
        if (!des) { box.style.display = 'none'; syncDesktopUploadUI(null); return; }
        box.style.display = '';
        syncFormatVisuals(des.value);
        const allowed = (des.dataset.formats || '').split(',').filter(Boolean);
        document.querySelectorAll('#desktopFormatCards .fmt-opt').forEach(c => c.classList.toggle('fmt-pill-hidden', !allowed.includes(c.dataset.fmt)));
        const cur = document.querySelector('input[name="desktop_home_format"]:checked');
        if ((changed || !cur || !allowed.includes(cur.value)) && des.dataset.defaultFormat) {
            const r = $('dfmt_' + des.dataset.defaultFormat); if (r) r.checked = true;
        }
        syncDesktopUploadUI(des);
    };

    document.querySelectorAll('input[name="desktop_home_design"]').forEach(r => r.addEventListener('change', () => { syncDesktopFormats(r, true); refreshPreview(); }));
    document.querySelectorAll('input[name="desktop_home_format"]').forEach(r => r.addEventListener('change', () => { syncDesktopUploadUI(document.querySelector('input[name="desktop_home_design"]:checked')); refreshPreview(); }));
    document.querySelectorAll('[data-set-side]').forEach(b => b.addEventListener('click', () => {
        const des = document.querySelector('input[name="desktop_home_design"]:checked'); if (!des) return;
        const k = des.value === 'home_design_1' ? (b.dataset.setSide === 'right' ? 'banner_right' : 'banner_left') : (b.dataset.setSide === 'right' ? '2_col_banner_right' : '2_col_banner_left');
        const r = $('dfmt_' + k); if (r) { r.checked = true; syncDesktopUploadUI(des); refreshPreview(); }
    }));
    syncDesktopFormats(document.querySelector('input[name="desktop_home_design"]:checked'), false);

    // Mobile Design -> Vertical Layout -> Top/Bottom Banner Upload
    const syncMobileUploadUI = (des) => {
        const imgBox = $('mobileHomeImageBox'), noNote = $('mobileNoBannerNote'), lbl = $('mobileHomeImageLabel'), hint = $('mobileHomeImageHint');
        const layRadio = document.querySelector('input[name="mobile_home_layout"]:checked');
        if (!des || !layRadio) { imgBox.style.display = 'none'; noNote.style.display = 'none'; return; }
        const hasBanner = layRadio.dataset.hasBanner === '1', pos = layRadio.dataset.pos || 'none';
        if (hasBanner) {
            imgBox.style.display = ''; noNote.style.display = 'none';
            lbl.textContent = pos === 'bottom' ? des.dataset.uploadBottom : des.dataset.uploadTop;
            hint.textContent = des.dataset.hint || '';
            $('btnMobPosTop').className = pos === 'top' ? 'btn btn-info text-white active' : 'btn btn-outline-info';
            $('btnMobPosBottom').className = pos === 'bottom' ? 'btn btn-info text-white active' : 'btn btn-outline-info';
        } else {
            imgBox.style.display = 'none'; noNote.style.display = '';
        }
    };

    const syncMobileLayouts = (des, changed) => {
        const box = $('mobileHomeLayoutBox');
        if (!des) { box.style.display = 'none'; syncMobileUploadUI(null); return; }
        box.style.display = '';
        const isSpot = des.value === 'home_design_3';
        const vCard = isSpot ? '<div class="mwf-vcard mwf-spot"><span class="mwf-tall"></span><div class="mwf-stk"><span></span><span></span></div></div>' : '<div class="mwf-vcard mwf-quad"><span></span><span></span><span></span><span></span></div>';
        document.querySelectorAll('#mobileLayoutCards .mlay-opt').forEach(c => {
            const slot = c.querySelector('.mlay-wf-slot');
            if (slot) {
                const wf = slot.dataset.mlayWf;
                if (wf === 'm-vstack') slot.innerHTML = `<div class="mwf mwf-v mwf-center">${vCard}</div>`;
                else if (wf === 'm-vstack-top') slot.innerHTML = `<div class="mwf mwf-v"><span class="mwf-banner"></span>${vCard}</div>`;
                else if (wf === 'm-vstack-bottom') slot.innerHTML = `<div class="mwf mwf-v">${vCard}<span class="mwf-banner"></span></div>`;
            }
        });
        const allowed = (des.dataset.layouts || '').split(',').filter(Boolean);
        document.querySelectorAll('#mobileLayoutCards .mlay-opt').forEach(c => c.classList.toggle('fmt-pill-hidden', !allowed.includes(c.dataset.layout)));
        const cur = document.querySelector('input[name="mobile_home_layout"]:checked');
        if ((changed || !cur || !allowed.includes(cur.value)) && des.dataset.defaultLayout) {
            const r = $('mlay_' + des.dataset.defaultLayout); if (r) r.checked = true;
        }
        syncMobileUploadUI(des);
    };

    document.querySelectorAll('input[name="mobile_home_design"]').forEach(r => r.addEventListener('change', () => { syncMobileLayouts(r, true); refreshPreview(); }));
    document.querySelectorAll('input[name="mobile_home_layout"]').forEach(r => r.addEventListener('change', () => { syncMobileUploadUI(document.querySelector('input[name="mobile_home_design"]:checked')); refreshPreview(); }));
    document.querySelectorAll('[data-set-mob-pos]').forEach(b => b.addEventListener('click', () => {
        const des = document.querySelector('input[name="mobile_home_design"]:checked'); if (!des) return;
        const k = des.value === 'home_design_1' ? (b.dataset.setMobPos === 'bottom' ? 'banner_bottom' : 'banner_top') : (b.dataset.setMobPos === 'bottom' ? 'vertical_banner_bottom' : 'vertical_banner_top');
        const r = $('mlay_' + k); if (r) { r.checked = true; syncMobileUploadUI(des); refreshPreview(); }
    }));
    syncMobileLayouts(document.querySelector('input[name="mobile_home_design"]:checked'), false);

    // Colors, swatches, file previews
    const syncColor = (p, t) => {
        $(p).addEventListener('input', () => { $(t).value = $(p).value; refreshPreview(); });
        $(t).addEventListener('input', () => { if (/^#[0-9a-fA-F]{6}$/.test($(t).value.trim())) $(p).value = $(t).value.trim(); refreshPreview(); });
    };
    syncColor('menuTagBgPicker', 'menuTagBgText');
    syncColor('desktopBgColorPicker', 'desktopBgColorText');
    syncColor('mobileBgColorPicker', 'mobileBgColorText');
    document.querySelectorAll('.swatch-btn').forEach(b => b.addEventListener('click', () => {
        $(b.dataset.targetText).value = b.dataset.color; $(b.dataset.targetPicker).value = b.dataset.color; refreshPreview();
    }));

    const bindPreview = (inpId, imgId, cb) => {
        $(inpId).addEventListener('change', () => {
            const f = $(inpId).files && $(inpId).files[0];
            if (f) { const rd = new FileReader(); rd.onload = e => { $(imgId).src = e.target.result; $(imgId).style.display = 'block'; if (cb) cb(e.target.result); }; rd.readAsDataURL(f); }
            else { $(imgId).src = ''; $(imgId).style.display = 'none'; if (cb) cb(''); }
        });
    };
    bindPreview('desktopImageInput', 'prevDeskHomeImg', s => { hasDeskImgFile = !!s; $('miniTileImg').src = s; $('miniTileImg').style.display = s ? 'block' : 'none'; refreshPreview(); });
    bindPreview('desktopBgImageInput', 'prevDeskBgImg');
    bindPreview('mobileBgImageInput', 'prevMobBgImg');
    bindPreview('mobileImageInput', 'prevMobHomeImg', s => { hasMobImgFile = !!s; refreshPreview(); });

    // Live home_sections shift previews
    const bindHomeSecPreview = (inpId, msgId, chipsId, list) => {
        const inp = $(inpId), msg = $(msgId); if (!inp || !msg || !Array.isArray(list)) return;
        const upd = () => {
            const total = list.length + 1;
            let p = parseInt(inp.value || '0', 10); if (isNaN(p) || p <= 0 || p > total) p = total;
            msg.textContent = p >= total ? `Appends at #${total}` : `Inserts at #${p} — "${list[p - 1].label}" → #${p + 1} (${list.length - (p - 1)} shifted)`;
            document.querySelectorAll(`#${chipsId} [data-pos]`).forEach(c => {
                c.className = parseInt(c.dataset.pos, 10) >= p ? 'badge bg-warning bg-opacity-25 text-dark border border-warning fw-normal' : 'badge bg-light text-dark border fw-normal';
            });
        };
        inp.addEventListener('input', upd); inp.addEventListener('change', upd); upd();
    };
    bindHomeSecPreview('desktopHomeOrder', 'deskHomeSecPreview', 'deskHomeSecChips', <?php echo json_encode($deskHomeSecList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
    bindHomeSecPreview('mobileHomeOrder', 'mobHomeSecPreview', 'mobHomeSecChips', <?php echo json_encode($mobHomeSecList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);

    const updateMeter = (len, min, max, cid, bid) => {
        $(cid).textContent = len; const bar = $(bid); bar.style.width = Math.min(100, Math.round(len / max * 100)) + '%';
        bar.style.backgroundColor = len === 0 ? '#cbd5e1' : (len >= min && len <= max ? '#16a34a' : (len > max ? '#dc2626' : '#f59e0b'));
    };

    function refreshPreview() {
        if (!previewReady) return;
        const name = catName.value.trim(), slug = catSlug.value.trim();
        const scope = document.querySelector('input[name="page_target"]:checked')?.value || 'both';
        const tag = $('desktopMenuTag').value.trim(), tagBg = $('menuTagBgText').value.trim() || '#e11d48';
        const deskFmtR = document.querySelector('input[name="desktop_home_format"]:checked');
        const deskDes = document.querySelector('input[name="desktop_home_design"]:checked')?.value || '';
        const deskFmt = deskFmtR?.value || '3_col';
        const deskPos = deskFmtR?.dataset.hasSide === '1' ? deskFmtR.dataset.side : null;
        const mobDes = document.querySelector('input[name="mobile_home_design"]:checked')?.value || '';
        const mobLay = document.querySelector('input[name="mobile_home_layout"]:checked')?.value || 'vertical_stack';
        const mobFmt = document.querySelector('input[name="mobile_home_format"]:checked')?.value || '6';
        const mt = $('metaTitleInput').value.trim(), md = $('metaDescInput').value.trim();

        $('miniTileName').textContent = name || '<?php echo $levelTitle; ?> Name';
        $('miniTileSlug').textContent = '/category/' + (slug || 'slug');
        $('miniTileDesign').textContent = deskDes ? deskDes.replace('home_design_', 'D') + ' • ' + deskFmt : 'No design';
        $('miniTileBox').style.backgroundColor = /^#[0-9a-fA-F]{3,6}$/.test($('desktopBgColorText').value.trim()) ? $('desktopBgColorText').value.trim() : '#f8fafc';
        const tagEl = $('miniMenuTag');
        if (tag) { tagEl.textContent = tag; tagEl.style.backgroundColor = tagBg; tagEl.style.color = '#fff'; tagEl.style.display = 'inline-block'; }
        else tagEl.style.display = 'none';

        $('serpSlug').textContent = slug || 'your-slug';
        $('serpTitle').textContent = mt || (name ? name + ' | Printmont' : '<?php echo $levelTitle; ?> | Printmont');
        $('serpDesc').textContent = md || 'Add a compelling meta description (150–160 chars).';
        updateMeter(mt.length, 45, 60, 'metaTitleCount', 'metaTitleBar');
        updateMeter(md.length, 120, 160, 'metaDescCount', 'metaDescBar');

        const payload = {
            name: name || null, slug: slug || null, level: LEVEL, inner_content_type: INNER_TYPE,
            parent_id: parseInt((LEVEL === 3 ? $('l3PrimarySub') : $('primaryParentSel'))?.value || '0', 10),
            page_target: scope, status: $('catStatus').value,
            desktop_menu: { status: $('desktopMenuStatus').value, order: parseInt($('desktopMenuOrder').value || '0', 10), tag, tag_bg: tagBg, home_show: $('desktopHomeShowSelect').value === 'yes', home_design: deskDes, home_format: deskFmt, home_image_position: deskPos, home_order: parseInt($('desktopHomeOrder').value || '0', 10), bg_color: $('desktopBgColorText').value.trim(), home_image: hasDeskImgFile ? '(file)' : null },
            mobile_menu: { topbar_status: $('mobileTopbarStatus').value, sidebar_status: $('mobileSidebarStatus').value, home_show: $('mobileHomeShowSelect').value === 'yes', home_design: mobDes, home_layout: mobLay, home_format: mobFmt, home_order: parseInt($('mobileHomeOrder').value || '0', 10), bg_color: $('mobileBgColorText').value.trim(), home_image: hasMobImgFile ? '(file)' : null },
            seo: { meta_title: mt, meta_description: md, meta_keywords: $('metaKeywordsInput').value.trim() }
        };
        $('jsonPayloadPreview').textContent = JSON.stringify(payload, null, 2);
    }

    document.querySelectorAll('.api-watch').forEach(el => { el.addEventListener('input', refreshPreview); el.addEventListener('change', refreshPreview); });
    previewReady = true; refreshPreview();

    $('copyJsonBtn').addEventListener('click', () => {
        navigator.clipboard?.writeText($('jsonPayloadPreview').textContent).then(() => {
            const b = $('copyJsonBtn'), o = b.innerHTML; b.innerHTML = '<i class="fas fa-check me-1"></i>Copied'; setTimeout(() => b.innerHTML = o, 1400);
        });
    });

    const pills = document.querySelectorAll('.step-pill'), secs = Array.from(document.querySelectorAll('section.builder-card[id]'));
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(es => {
            const v = es.filter(e => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
            if (v.length) pills.forEach(p => p.classList.toggle('active', p.dataset.step === v[0].target.id));
        }, { rootMargin: '-20% 0px -65% 0px' });
        secs.forEach(s => io.observe(s));
    }
})();
</script>
</body>
</html>
