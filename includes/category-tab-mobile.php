<?php
// TAB: MOBILE FORMAT (Yes/No gate -> Horizontal Mobile Design -> Layout -> Banner Upload -> Sort Order)
// Supports $level = 1 (Main), 2 (Sub), 3 (Sub-Sub) and $formMode = 'edit' | 'create'.
$isEditMode   = ($formMode ?? 'edit') === 'edit';
$catLevel     = (int)($level ?? ($category['level'] ?? 1));
$isActive     = ($activeTab ?? '') === 'mobile';
$paneTag      = $isEditMode ? 'form' : 'div';
$formAttrs    = $isEditMode ? ' method="POST" enctype="multipart/form-data"' : '';
$mobDesigns   = getCategoryHomeDesigns('mobile');
$mobLayouts   = getMobileHomeLayouts();
$curMobDes    = $_POST['mobile_home_design'] ?? ($category['mobile_home_design'] ?? '');
$curMobLayout = $_POST['mobile_home_layout'] ?? ($category['mobile_home_layout'] ?? ($mobDesigns[$curMobDes]['default_layout'] ?? 'vertical_stack'));
$hasMobImg    = !empty($category['mobile_image']);
$mobMetaJson  = htmlspecialchars(json_encode($mobDesigns), ENT_QUOTES, 'UTF-8');

$n = 1;
?>
<<?php echo $paneTag; ?><?php echo $formAttrs; ?> class="tab-pane fade <?php echo $isActive ? 'show active' : ''; ?>" id="tab-mobile" role="tabpanel">

    <div class="row">
        <!-- Top bar category status show/hide -->
        <div class="col-md-6 mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 1 ? 'Top Bar Category Status' : 'Top Bar Inside Category Status'; ?>
            </label>
            <select name="mobile_topbar_status" class="form-select">
                <option value="show" <?php echo curSel('mobile_topbar_status', 'show', 'show'); ?>>Show</option>
                <option value="hide" <?php echo curSel('mobile_topbar_status', 'hide'); ?>>Hide</option>
            </select>
        </div>

        <!-- Top bar category sort order number -->
        <div class="col-md-6 mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 1 ? 'Top Bar Category Sort Order Number' : 'Top Bar Inside Sort Order Number'; ?>
            </label>
            <input type="number" class="form-control" name="mobile_topbar_order" value="<?php echo curVal('mobile_topbar_order', 0); ?>" min="0">
        </div>
    </div>

    <?php if ($catLevel === 1): ?>
        <!-- Level 1 only: Top menu main category view design show/hide -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Top Menu Main Category View Design
            </label>
            <select name="mobile_menu_view" class="form-select">
                <option value="yes" <?php echo curSel('mobile_menu_view', 'yes'); ?>>Show</option>
                <option value="no"  <?php echo curSel('mobile_menu_view', 'no', 'no'); ?>>Hide</option>
            </select>
            <small class="text-muted">Show or hide the main category view design in the mobile top menu.</small>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Sidebar category status yes/no -->
        <div class="col-md-6 mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 1 ? 'Top Menu Sidebar Category Status' : 'Side Category Menu Bar Status'; ?>
            </label>
            <select name="mobile_sidebar_status" class="form-select">
                <option value="yes" <?php echo curSel('mobile_sidebar_status', 'yes', 'yes'); ?>><?php echo $catLevel === 1 ? 'Yes (Show)' : 'Show'; ?></option>
                <option value="no"  <?php echo curSel('mobile_sidebar_status', 'no'); ?>><?php echo $catLevel === 1 ? 'No (Hide)' : 'Hide'; ?></option>
            </select>
        </div>

        <!-- Sidebar category sort order number -->
        <div class="col-md-6 mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 1 ? 'Top Menu Sidebar Sort Order Number' : 'Side Category Menu Bar Sort Order Number'; ?>
            </label>
            <input type="number" class="form-control" name="mobile_sidebar_order" value="<?php echo curVal('mobile_sidebar_order', 0); ?>" min="0">
        </div>
    </div>

    <!-- Gate: Kya aap Mobile Home View design karna chahte hain? -->
    <div class="mb-3 p-3 bg-light border rounded">
        <label class="form-label fw-bold mb-1" for="mobileHomeShowSelect">
            <span class="field-num-badge"><?php echo $n++; ?></span>Kya aap Mobile Home View design karna chahte hain?
        </label>
        <div class="small text-muted mb-2">Choose <strong>Yes</strong> to open vertical mobile designs, layouts, banner upload &amp; sort order.</div>
        <select name="mobile_home_show" class="form-select" id="mobileHomeShowSelect" style="max-width:380px;">
            <option value="no"  <?php echo curSel('mobile_home_show', 'no', 'no'); ?>>No &mdash; Skip Mobile Home View</option>
            <option value="yes" <?php echo curSel('mobile_home_show', 'yes'); ?>>Yes &mdash; Design Mobile Home View</option>
        </select>
    </div>

    <div id="mobileHomeDesignFields">
        <div class="alert alert-info py-2 px-3 mb-3 small">
            <i class="fas fa-arrows-alt-v me-1"></i><strong>Mobile Vertical View:</strong> Cards stack <strong>vertically</strong> (e.g. Design 1: top big image + <strong>2-2 cards ke 3 vertical rows = 6 cards</strong> below).
        </div>

        <!-- Mobile Design (3 Types) -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Select Mobile Home Design (3 Types)
            </label>
            <select name="mobile_home_design" class="form-select" id="mobileHomeDesignSelect" data-designs="<?php echo $mobMetaJson; ?>">
                <option value="">-- Select Design --</option>
                <?php foreach ($mobDesigns as $dKey => $dInfo): ?>
                    <option value="<?php echo $dKey; ?>" <?php echo curSel('mobile_home_design', $dKey); ?>>
                        <?php echo htmlspecialchars($dInfo['label'] . ' — ' . $dInfo['sub']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Mobile Vertical Layout (Top/Bottom Big Image + 2×3 Grid / Vertical Stack) -->
        <div class="mb-3" id="mobileHomeLayoutBox" style="<?php echo $curMobDes !== '' ? '' : 'display:none;'; ?>">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo ($n - 1); ?>B</span>Select Mobile Vertical Layout (Image Position: Top / Bottom)
            </label>
            <select name="mobile_home_layout" class="form-select" id="mobileHomeLayoutSelect">
                <?php foreach ($mobLayouts as $lKey => $lInfo): ?>
                    <option value="<?php echo $lKey; ?>" data-has-banner="<?php echo $lInfo['has_banner'] ? '1' : '0'; ?>" data-pos="<?php echo htmlspecialchars($lInfo['pos']); ?>" <?php echo ((string)$curMobLayout === (string)$lKey) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($lInfo['label'] . ' — ' . $lInfo['desc']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Box Count Format (4 / 6 / 8 image product box) -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Product / Item Box Count
            </label>
            <select name="mobile_home_format" class="form-select" style="max-width:260px;">
                <option value="4" <?php echo curSel('mobile_home_format', '4', '4'); ?>>4 Image Product Box</option>
                <option value="6" <?php echo curSel('mobile_home_format', '6'); ?>>6 Image Product Box</option>
                <option value="8" <?php echo curSel('mobile_home_format', '8'); ?>>8 Image Product Box</option>
            </select>
        </div>

        <!-- Background Colour & Background Image -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Home Pages Category Background Colour (Add &amp; Upload)
            </label>
            <div class="input-group mb-2">
                <input type="color" class="form-control form-control-color" id="mobileBgColorPicker" value="<?php echo curVal('mobile_bg_color', '#ffffff'); ?>" oninput="document.getElementById('mobileBgColorText').value=this.value">
                <input type="text" class="form-control" name="mobile_bg_color" id="mobileBgColorText" value="<?php echo curVal('mobile_bg_color'); ?>" placeholder="#hex color (e.g. #f8fafc)">
            </div>
            <?php currentImgBlock('mobile_bg_image', 'Mobile Background Image', $category); ?>
            <input type="file" class="form-control" name="mobile_bg_image" accept="image/*" onchange="previewImg(this,'prevMobBgImg')">
            <small class="text-muted">Choose a colour, or upload a background image instead.</small>
            <img id="prevMobBgImg" class="image-preview-box mt-2" alt="Mobile background preview">
        </div>

        <!-- Conditional Mobile Banner Image Upload (Top / Bottom) -->
        <div class="mb-3 p-3 border rounded bg-light" id="mobileHomeImageBox" data-has-existing="<?php echo $hasMobImg ? '1' : '0'; ?>" style="display:none;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                <label class="form-label fw-bold mb-0">
                    <span class="field-num-badge"><?php echo $n++; ?></span><span id="mobileHomeImageLabel">Mobile Banner Image Upload</span>
                </label>
                <div class="btn-group btn-group-sm" role="group" aria-label="Mobile Banner Position" id="editMobPosGroup">
                    <button type="button" class="btn btn-outline-info" id="editBtnMobTop" data-edit-mob-pos="top"><i class="fas fa-arrow-up me-1"></i>Top</button>
                    <button type="button" class="btn btn-outline-info" id="editBtnMobBottom" data-edit-mob-pos="bottom">Bottom<i class="fas fa-arrow-down ms-1"></i></button>
                </div>
            </div>
            <div class="small text-muted mb-2" id="mobileHomeImageHint">
                <?php echo htmlspecialchars($mobDesigns[$curMobDes]['hint'] ?? 'Full-width big image displayed vertically above or below your mobile cards.'); ?>
            </div>
            <?php currentImgBlock('mobile_image', 'Mobile Home Image', $category); ?>
            <input type="file" class="form-control" name="mobile_image" accept="image/*" onchange="previewImg(this,'prevMobHomeImg')">
            <img id="prevMobHomeImg" class="image-preview-box mt-2" alt="Mobile home preview">
        </div>

        <div class="alert alert-secondary py-2 px-3 mb-3 small" id="editMobileNoBannerNote" style="display:none;">
            <i class="fas fa-arrows-alt-v me-1"></i><strong>Vertical Stack Only selected:</strong> No banner image slot is used. Choose a <em>Top Banner</em> or <em>Bottom Banner</em> layout above to upload a banner.
        </div>

        <!-- Mobile Home Sort Order (below #10, synced with home_sections.display_order) -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Home Pages Category Sort Order Number <span class="text-muted fw-normal small">(home_sections)</span>
            </label>
            <input type="number" class="form-control" name="mobile_home_order" id="editMobHomeOrder" value="<?php echo htmlspecialchars((string)($_POST['mobile_home_order'] ?? ($curMobHomeSecOrd ?? ($category['mobile_home_order'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?>" min="1"<?php echo !empty($mobHomeSecList ?? []) ? ' max="' . (count($mobHomeSecList) + 1) . '"' : ''; ?> style="max-width:240px;">
            <?php if (!empty($mobHomeSecList ?? [])): ?>
                <div class="text-muted small mt-1 mb-2">Position 1&ndash;<?php echo count($mobHomeSecList) + 1; ?> in Mobile <code>home_sections</code>; saving inserts/shifts automatically.</div>
                <div class="bg-light border rounded px-3 py-2" style="font-size:11.5px;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                        <span class="fw-semibold text-dark"><i class="fas fa-mobile-alt me-1 text-info"></i>Other Sections in Mobile <code>home_sections</code> (<?php echo count($mobHomeSecList); ?>)</span>
                        <span class="badge bg-info bg-opacity-10 text-info" id="editMobSecPreview"></span>
                    </div>
                    <div class="d-flex flex-wrap gap-1" id="editMobSecChips" style="max-height:96px;overflow-y:auto;">
                        <?php foreach ($mobHomeSecList as $hs): ?>
                            <span class="badge bg-white text-dark border fw-normal" data-pos="<?php echo (int)$hs['position']; ?>" style="font-size:10.5px;">
                                <strong><?php echo (int)$hs['position']; ?>.</strong> <?php echo htmlspecialchars($hs['label']); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <script>
                (function () {
                    const list = <?php echo json_encode($mobHomeSecList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                    const inp = document.getElementById('editMobHomeOrder');
                    const msg = document.getElementById('editMobSecPreview');
                    if (!inp || !msg) return;
                    const update = () => {
                        const total = list.length + 1;
                        let p = parseInt(inp.value || '0', 10);
                        if (isNaN(p) || p <= 0 || p > total) p = total;
                        if (p >= total) msg.textContent = 'Moves to #' + total + ' (end)';
                        else msg.textContent = 'Inserts at #' + p + ' — "' + list[p - 1].label + '" → #' + (p + 1) + ' (' + (list.length - (p - 1)) + ' shifted)';
                        document.querySelectorAll('#editMobSecChips [data-pos]').forEach(c => {
                            c.className = parseInt(c.dataset.pos, 10) >= p
                                ? 'badge bg-warning bg-opacity-25 text-dark border border-warning fw-normal'
                                : 'badge bg-white text-dark border fw-normal';
                        });
                    };
                    inp.addEventListener('input', update);
                    inp.addEventListener('change', update);
                    update();
                })();
                </script>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isEditMode): ?>
        <input type="hidden" name="save_section" value="mobile">
        <button type="submit" class="btn btn-primary px-4 fw-semibold">
            <i class="fas fa-save me-1"></i> Save Mobile Settings
        </button>
    <?php endif; ?>
</<?php echo $paneTag; ?>>
