<?php
// TAB: DESKTOP HOME PAGE (3 designs -> Row Format -> Conditional Left/Right Large Image)
// Supports $level = 1 (Main), 2 (Sub), 3 (Sub-Sub) and $formMode = 'edit' | 'create'.
$isEditMode   = ($formMode ?? 'edit') === 'edit';
$catLevel     = (int)($level ?? ($category['level'] ?? 1));
$isActive     = ($activeTab ?? '') === 'desktop';
$paneTag      = $isEditMode ? 'form' : 'div';
$formAttrs    = $isEditMode ? ' method="POST" enctype="multipart/form-data"' : '';
$deskDesigns  = getCategoryHomeDesigns('desktop');
$homeFormats  = getCategoryHomeFormats();
$innerMeta    = getCategoryInnerContentMeta($catLevel);
$curDeskDes   = $_POST['desktop_home_design'] ?? ($category['desktop_home_design'] ?? '');
$curDeskFmt   = $_POST['desktop_home_format'] ?? ($category['desktop_home_format'] ?? ($deskDesigns[$curDeskDes]['default_format'] ?? '3_col'));
// Backward-map legacy format keys ('left', 'right', 'grid_4')
$legacyMap = [
    'grid_4' => '3_col',
    'left'   => ($curDeskDes === 'home_design_1' ? 'banner_left' : '2_col_banner_left'),
    'right'  => ($curDeskDes === 'home_design_1' ? 'banner_right' : '2_col_banner_right'),
];
if (isset($legacyMap[$curDeskFmt])) {
    $curDeskFmt = $legacyMap[$curDeskFmt];
}
$hasDeskImg   = !empty($category['desktop_image']);
$deskMetaJson = htmlspecialchars(json_encode($deskDesigns), ENT_QUOTES, 'UTF-8');
$fmtMetaJson  = htmlspecialchars(json_encode($homeFormats), ENT_QUOTES, 'UTF-8');

$n = $catLevel === 1 ? 6 : ($catLevel === 2 ? 8 : 9);
?>
<<?php echo $paneTag; ?><?php echo $formAttrs; ?> class="tab-pane fade <?php echo $isActive ? 'show active' : ''; ?>" id="tab-desktop" role="tabpanel">

    <!-- Show on home pages Design yes/no -->
    <div class="mb-3">
        <label class="form-label fw-bold">
            <span class="field-num-badge"><?php echo $n++; ?></span>Show on Home Pages Design
        </label>
        <select name="desktop_home_show" class="form-select" id="desktopHomeShowSelect">
            <option value="yes" <?php echo curSel('desktop_home_show', 'yes'); ?>>Yes</option>
            <option value="no"  <?php echo curSel('desktop_home_show', 'no', 'no'); ?>>No</option>
        </select>
    </div>

    <div id="desktopHomeDesignFields">
        <!-- Auto-content rule based on category level -->
        <div class="alert alert-light border py-2 px-3 mb-3 small">
            <i class="fas fa-sitemap text-primary me-1"></i>
            <strong>Inside Boxes:</strong> <?php echo htmlspecialchars($innerMeta['label']); ?> &mdash; <?php echo htmlspecialchars($innerMeta['note']); ?>
        </div>

        <!-- Step 1: Select Design (3 Types) -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Home Page Category View Design (3 Types)
            </label>
            <select name="desktop_home_design" class="form-select" id="desktopHomeDesignSelect" data-designs="<?php echo $deskMetaJson; ?>">
                <option value="">-- Select Design --</option>
                <?php foreach ($deskDesigns as $dKey => $dInfo): ?>
                    <option value="<?php echo $dKey; ?>" <?php echo curSel('desktop_home_design', $dKey); ?>>
                        <?php echo htmlspecialchars($dInfo['label'] . ' — ' . $dInfo['sub']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="text-muted">First pick the card design; then choose the row format (3 columns, or 2 columns + Left/Right large image).</small>
        </div>

        <!-- Step 2: Select Row Format (3 Columns / 2 Columns + Large Image Left or Right) -->
        <div class="mb-3" id="desktopHomeFormatBox" style="<?php echo $curDeskDes !== '' ? '' : 'display:none;'; ?>">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo ($n - 1); ?>B</span>Select Row Format (Columns &amp; Large Image Position)
            </label>
            <select name="desktop_home_format" class="form-select" id="desktopHomeFormatSelect" data-formats="<?php echo $fmtMetaJson; ?>">
                <?php foreach ($homeFormats as $fKey => $fInfo): ?>
                    <option value="<?php echo $fKey; ?>" data-has-side="<?php echo $fInfo['has_side_image'] ? '1' : '0'; ?>" data-side="<?php echo htmlspecialchars($fInfo['side']); ?>" <?php echo ((string)$curDeskFmt === (string)$fKey) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($fInfo['label'] . ' — ' . $fInfo['desc']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Step 3: Conditional Large Side Image Upload (shown when format has Left/Right image, or existing image exists) -->
        <div class="mb-3 p-3 border rounded bg-light" id="desktopHomeImageBox" data-has-existing="<?php echo $hasDeskImg ? '1' : '0'; ?>" style="display:none;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                <label class="form-label fw-bold mb-0">
                    <span class="field-num-badge"><?php echo $n++; ?></span><span id="desktopHomeImageLabel">Large Side Image Upload</span>
                </label>
                <div class="btn-group btn-group-sm" role="group" aria-label="Image Side Toggle" id="editDeskSideGroup">
                    <button type="button" class="btn btn-outline-primary" id="editBtnSideLeft" data-edit-side="left"><i class="fas fa-align-left me-1"></i>Left</button>
                    <button type="button" class="btn btn-outline-primary" id="editBtnSideRight" data-edit-side="right">Right<i class="fas fa-align-right ms-1"></i></button>
                </div>
            </div>
            <div class="small text-muted mb-2" id="desktopHomeImageHint">
                <?php echo htmlspecialchars($deskDesigns[$curDeskDes]['hint'] ?? 'Upload the large featured image shown beside your category columns.'); ?>
            </div>
            <?php currentImgBlock('desktop_image', 'Desktop Large Image', $category); ?>
            <input type="file" class="form-control" name="desktop_image" accept="image/*" onchange="previewImg(this,'prevDeskHomeImg')">
            <img id="prevDeskHomeImg" class="image-preview-box mt-2" alt="Desktop home preview">
        </div>

        <div class="alert alert-secondary py-2 px-3 mb-3 small" id="editDesktopNoSideNote" style="display:none;">
            <i class="fas fa-columns me-1"></i><strong>3-Column Format selected:</strong> No large side image slot is used &mdash; switch to a <em>2 Columns + Large Image</em> format above to upload a Left or Right image.
        </div>

        <!-- Select background colour design (and upload for Sub / Sub-Sub per doc) -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Background Colour Design<?php echo $catLevel >= 2 ? ' (Add &amp; Upload)' : ''; ?>
            </label>
            <div class="input-group<?php echo $catLevel >= 2 ? ' mb-2' : ''; ?>">
                <input type="color" class="form-control form-control-color" id="desktopBgColorPicker" value="<?php echo curVal('desktop_bg_color', '#ffffff'); ?>" oninput="document.getElementById('desktopBgColorText').value=this.value">
                <input type="text" class="form-control" name="desktop_bg_color" id="desktopBgColorText" value="<?php echo curVal('desktop_bg_color'); ?>" placeholder="#hex color (e.g. #f8fafc)">
            </div>
            <?php if ($catLevel >= 2): ?>
                <?php currentImgBlock('desktop_bg_image', 'Desktop Background Image', $category); ?>
                <input type="file" class="form-control" name="desktop_bg_image" accept="image/*" onchange="previewImg(this,'prevDeskBgImg')">
                <small class="text-muted">Choose a colour, or upload a background image instead.</small>
                <img id="prevDeskBgImg" class="image-preview-box mt-2" alt="Desktop background preview">
            <?php endif; ?>
        </div>

        <!-- Show on Home page sort order number (synced with home_sections.display_order) -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Home Page Sort Order Number <span class="text-muted fw-normal small">(home_sections)</span>
            </label>
            <input type="number" class="form-control" name="desktop_home_order" id="editDeskHomeOrder" value="<?php echo htmlspecialchars((string)($_POST['desktop_home_order'] ?? ($curDeskHomeSecOrd ?? ($category['desktop_home_order'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?>" min="1"<?php echo !empty($deskHomeSecList ?? []) ? ' max="' . (count($deskHomeSecList) + 1) . '"' : ''; ?> style="max-width:240px;">
            <?php if (!empty($deskHomeSecList ?? [])): ?>
                <div class="text-muted small mt-1 mb-2">Position 1&ndash;<?php echo count($deskHomeSecList) + 1; ?> in Desktop <code>home_sections</code>; saving inserts/shifts automatically.</div>
                <div class="bg-light border rounded px-3 py-2" style="font-size:11.5px;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                        <span class="fw-semibold text-dark"><i class="fas fa-layer-group me-1 text-primary"></i>Other Sections in Desktop <code>home_sections</code> (<?php echo count($deskHomeSecList); ?>)</span>
                        <span class="badge bg-primary bg-opacity-10 text-primary" id="editDeskSecPreview"></span>
                    </div>
                    <div class="d-flex flex-wrap gap-1" id="editDeskSecChips" style="max-height:96px;overflow-y:auto;">
                        <?php foreach ($deskHomeSecList as $hs): ?>
                            <span class="badge bg-white text-dark border fw-normal" data-pos="<?php echo (int)$hs['position']; ?>" style="font-size:10.5px;">
                                <strong><?php echo (int)$hs['position']; ?>.</strong> <?php echo htmlspecialchars($hs['label']); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <script>
                (function () {
                    const list = <?php echo json_encode($deskHomeSecList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                    const inp = document.getElementById('editDeskHomeOrder');
                    const msg = document.getElementById('editDeskSecPreview');
                    if (!inp || !msg) return;
                    const update = () => {
                        const total = list.length + 1;
                        let p = parseInt(inp.value || '0', 10);
                        if (isNaN(p) || p <= 0 || p > total) p = total;
                        if (p >= total) msg.textContent = 'Moves to #' + total + ' (end)';
                        else msg.textContent = 'Inserts at #' + p + ' — "' + list[p - 1].label + '" → #' + (p + 1) + ' (' + (list.length - (p - 1)) + ' shifted)';
                        document.querySelectorAll('#editDeskSecChips [data-pos]').forEach(c => {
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

        <?php if ($catLevel === 1): ?>
            <!-- Level 1 only: Show on Home category text slogan -->
            <div class="mb-3">
                <label class="form-label fw-bold">
                    <span class="field-num-badge"><?php echo $n++; ?></span>Home Category Text Slogan
                </label>
                <input type="text" class="form-control" name="desktop_home_tag" value="<?php echo curVal('desktop_home_tag'); ?>" placeholder="e.g. Up to 40% Off | Best Corporate Picks">
            </div>
        <?php endif; ?>
    </div>

    <?php if ($isEditMode): ?>
        <input type="hidden" name="save_section" value="desktop">
        <button type="submit" class="btn btn-primary px-4 fw-semibold">
            <i class="fas fa-save me-1"></i> Save Desktop Home Page
        </button>
    <?php endif; ?>
</<?php echo $paneTag; ?>>
