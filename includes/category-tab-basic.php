<?php
// TAB: CATEGORY & TOP MENU
// Supports $level = 1 (Main), 2 (Sub), 3 (Sub-Sub) and $formMode = 'edit' | 'create'.
$isEditMode = ($formMode ?? 'edit') === 'edit';
$catLevel   = (int)($level ?? ($category['level'] ?? 1));
$isActive   = ($activeTab ?? 'basic') === 'basic';
$paneTag    = $isEditMode ? 'form' : 'div';
$formAttrs  = $isEditMode ? ' method="POST" enctype="multipart/form-data"' : '';

$selectedParentId = (int)($_POST['parent_id'] ?? ($category['parent_id'] ?? 0));
$selectedExtraIds = isset($_POST['additional_parent_ids'])
    ? parseIdList($_POST['additional_parent_ids'])
    : parseIdList($category['additional_parent_ids'] ?? '');

// For level 3, derive which main categories own the currently selected sub-categories
$selectedMainIds = isset($_POST['main_category_ids']) ? parseIdList($_POST['main_category_ids']) : [];
if ($catLevel === 3 && empty($selectedMainIds) && !empty($subCategories ?? [])) {
    $allSelSubs = array_values(array_unique(array_filter(array_merge([$selectedParentId], $selectedExtraIds))));
    foreach ($subCategories as $sc) {
        if (in_array((int)$sc['id'], $allSelSubs, true) && !empty($sc['parent_id'])) {
            $selectedMainIds[] = (int)$sc['parent_id'];
        }
    }
    $selectedMainIds = array_values(array_unique($selectedMainIds));
}

$n = 1;
?>
<<?php echo $paneTag; ?><?php echo $formAttrs; ?> class="tab-pane fade <?php echo $isActive ? 'show active' : ''; ?>" id="tab-basic" role="tabpanel">

    <!-- Page scope selector: Home Pages / Other Pages -->
    <div class="mb-3 p-3 bg-light border rounded">
        <label class="form-label fw-bold mb-1">
            <i class="fas fa-layer-group me-1 text-primary"></i>Select Pages (Home Pages / Other Pages)
        </label>
        <div class="small text-muted mb-2">Choose where this category applies before configuring its details.</div>
        <div class="d-flex flex-wrap gap-3">
            <?php foreach (['both' => 'Both (Home Pages & Other Pages)', 'home_page' => 'Home Pages', 'other_pages' => 'Other Pages'] as $ptVal => $ptLabel): ?>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="page_target" id="pt_<?php echo $ptVal; ?>" value="<?php echo $ptVal; ?>" <?php echo curRadio('page_target', $ptVal, 'both'); ?>>
                    <label class="form-check-label fw-semibold" for="pt_<?php echo $ptVal; ?>"><?php echo $ptLabel; ?></label>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($catLevel === 2): ?>
        <!-- Level 2 — 1. Main category select (multiple) -->
        <div class="mb-3">
            <label class="form-label required-field fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Main Category (Primary &amp; Multiple Select)
            </label>
            <select name="parent_id" class="form-select mb-2" required>
                <option value="">-- Select Primary Main Category --</option>
                <?php foreach (($mainCategories ?? []) as $main): ?>
                    <option value="<?php echo (int)$main['id']; ?>" <?php echo $selectedParentId === (int)$main['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($main['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="border rounded p-2 bg-light">
                <div class="small fw-semibold text-muted mb-1">Also associate with additional Main Categories (multiple select):</div>
                <div class="row g-1" style="max-height:140px;overflow-y:auto;">
                    <?php foreach (($mainCategories ?? []) as $main): ?>
                        <?php $mid = (int)$main['id']; ?>
                        <div class="col-md-4 col-6">
                            <div class="form-check small">
                                <input class="form-check-input" type="checkbox" name="additional_parent_ids[]" value="<?php echo $mid; ?>" id="add_main_<?php echo $mid; ?>" <?php echo in_array($mid, $selectedExtraIds, true) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="add_main_<?php echo $mid; ?>"><?php echo htmlspecialchars($main['name']); ?></label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php elseif ($catLevel === 3): ?>
        <!-- Level 3 — 1. Main category select (multiple filter) -->
        <div class="mb-3">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Main Category (Multiple Select Filter)
            </label>
            <div class="border rounded p-2 bg-light">
                <div class="row g-1" style="max-height:130px;overflow-y:auto;">
                    <?php foreach (($mainCategories ?? []) as $main): ?>
                        <?php $mid = (int)$main['id']; ?>
                        <div class="col-md-4 col-6">
                            <div class="form-check small">
                                <input class="form-check-input l3-main-filter" type="checkbox" name="main_category_ids[]" value="<?php echo $mid; ?>" id="l3_main_<?php echo $mid; ?>" <?php echo in_array($mid, $selectedMainIds, true) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="l3_main_<?php echo $mid; ?>"><?php echo htmlspecialchars($main['name']); ?></label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <small class="text-muted">Selecting main categories filters the sub-category options below.</small>
        </div>

        <!-- Level 3 — 2. Sub category select (multiple) -->
        <div class="mb-3">
            <label class="form-label required-field fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span>Sub Category (Primary &amp; Multiple Select)
            </label>
            <select name="parent_id" id="l3PrimarySub" class="form-select mb-2" required>
                <option value="">-- Select Primary Sub Category --</option>
                <?php foreach (($subCategories ?? []) as $sub): ?>
                    <?php $sid = (int)$sub['id']; $spid = (int)($sub['parent_id'] ?? 0); ?>
                    <option value="<?php echo $sid; ?>" data-main-id="<?php echo $spid; ?>" <?php echo $selectedParentId === $sid ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($sub['name']); ?>
                        <?php if (!empty($sub['parent_name'])): ?>(<?php echo htmlspecialchars($sub['parent_name']); ?>)<?php endif; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="border rounded p-2 bg-light">
                <div class="small fw-semibold text-muted mb-1">Also associate with additional Sub Categories (multiple select):</div>
                <div class="row g-1" id="l3AdditionalSubs" style="max-height:150px;overflow-y:auto;">
                    <?php foreach (($subCategories ?? []) as $sub): ?>
                        <?php $sid = (int)$sub['id']; $spid = (int)($sub['parent_id'] ?? 0); ?>
                        <div class="col-md-4 col-6 l3-sub-item" data-main-id="<?php echo $spid; ?>">
                            <div class="form-check small">
                                <input class="form-check-input" type="checkbox" name="additional_parent_ids[]" value="<?php echo $sid; ?>" id="add_sub_<?php echo $sid; ?>" <?php echo in_array($sid, $selectedExtraIds, true) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="add_sub_<?php echo $sid; ?>">
                                    <?php echo htmlspecialchars($sub['name']); ?>
                                    <?php if (!empty($sub['parent_name'])): ?><span class="text-muted">(<?php echo htmlspecialchars($sub['parent_name']); ?>)</span><?php endif; ?>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Category Name -->
        <div class="mb-3 col-md-6">
            <label class="form-label required-field fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 1 ? 'Category Name' : ($catLevel === 2 ? 'Sub Category Name' : 'Sub-Sub Category Name'); ?>
            </label>
            <input type="text" class="form-control" name="name" id="catName" required value="<?php echo curVal('name'); ?>" placeholder="Enter category name">
        </div>
        <!-- Slug -->
        <div class="mb-3 col-md-6">
            <label class="form-label required-field fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 1 ? 'Category Name Slug' : ($catLevel === 2 ? 'Sub Category Name Slug' : 'Sub-Sub Category Name Slug'); ?>
            </label>
            <input type="text" class="form-control" name="slug" id="catSlug" value="<?php echo curVal('slug'); ?>" placeholder="auto-generated-slug"<?php echo $isEditMode ? ' data-manual="true"' : ''; ?>>
            <small class="text-muted">/category/<span id="slugPreview"><?php echo curVal('slug'); ?></span></small>
        </div>
    </div>

    <div class="row">
        <!-- Top menu status -->
        <div class="mb-3 col-md-<?php echo $catLevel === 1 ? '4' : '6'; ?>">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 1 ? 'Top Menu Status (Show/Hide)' : 'Top Menu Inside Status (Show/Hide)'; ?>
            </label>
            <select name="desktop_menu_status" class="form-select">
                <option value="show" <?php echo curSel('desktop_menu_status', 'show', 'show'); ?>>Yes (Show)</option>
                <option value="hide" <?php echo curSel('desktop_menu_status', 'hide'); ?>>No (Hide)</option>
            </select>
        </div>

        <!-- Top menu sort order -->
        <div class="mb-3 col-md-<?php echo $catLevel === 1 ? '4' : '6'; ?>">
            <label class="form-label fw-bold">
                <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 1 ? 'Top Menu Sort Order Number' : 'Top Menu Inside Sort Order Number'; ?>
            </label>
            <input type="number" class="form-control" name="desktop_menu_order" id="editDesktopMenuOrder" value="<?php echo curVal('desktop_menu_order', 0); ?>" min="1"<?php echo !empty($topMenuOrderList ?? []) ? ' max="' . (count($topMenuOrderList) + 1) . '"' : ''; ?>>
            <?php if (!empty($topMenuOrderList ?? [])): ?>
                <small class="text-muted">Position 1&ndash;<?php echo count($topMenuOrderList) + 1; ?>; saving auto-shifts other items.</small>
            <?php endif; ?>
        </div>

        <?php if ($catLevel === 1): ?>
            <!-- Level 1 only: Top menu category view design show/hide -->
            <div class="mb-3 col-md-4">
                <label class="form-label fw-bold">
                    <span class="field-num-badge"><?php echo $n++; ?></span>Top Menu Category View Design
                </label>
                <select name="desktop_menu_view" class="form-select">
                    <option value="yes" <?php echo curSel('desktop_menu_view', 'yes'); ?>>Show</option>
                    <option value="no"  <?php echo curSel('desktop_menu_view', 'no', 'no'); ?>>Hide</option>
                </select>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($topMenuOrderList ?? [])): ?>
        <div class="mb-3 bg-light border rounded px-3 py-2" style="font-size:12px;">
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-1">
                <span class="fw-semibold text-dark"><i class="fas fa-sort-numeric-down me-1 text-primary"></i>Other Categories in Top Menu (auto-shifts on save)</span>
                <span class="badge bg-primary bg-opacity-10 text-primary" id="editMenuShiftPreview"></span>
            </div>
            <div class="d-flex flex-wrap gap-1" id="editMenuOrderChips">
                <?php foreach ($topMenuOrderList as $item): ?>
                    <span class="badge bg-white text-dark border fw-normal" data-pos="<?php echo (int)$item['position']; ?>" style="font-size:11px;">
                        <strong><?php echo (int)$item['position']; ?>.</strong> <?php echo htmlspecialchars($item['name']); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <script>
        (function () {
            const siblings = <?php echo json_encode($topMenuOrderList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
            const inp = document.getElementById('editDesktopMenuOrder');
            const msg = document.getElementById('editMenuShiftPreview');
            if (!inp || !msg) return;
            const update = () => {
                const total = siblings.length + 1;
                let pos = parseInt(inp.value || '0', 10);
                if (isNaN(pos) || pos <= 0 || pos > total) pos = total;
                if (pos >= total) {
                    const last = siblings[siblings.length - 1];
                    msg.textContent = last ? 'Moves to #' + total + ' (after "' + last.name + '")' : 'Position #1';
                } else {
                    const displaced = siblings[pos - 1];
                    const shifted = siblings.length - (pos - 1);
                    msg.textContent = 'Moves to #' + pos + ' — "' + displaced.name + '" → #' + (pos + 1) + ' (' + shifted + ' shifted)';
                }
                document.querySelectorAll('#editMenuOrderChips [data-pos]').forEach(chip => {
                    const p = parseInt(chip.dataset.pos, 10);
                    chip.className = p >= pos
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

    <?php if ($catLevel >= 2): ?>
        <div class="row">
            <!-- Sub / Sub-Sub: Top menu text tag -->
            <div class="mb-3 col-md-6">
                <label class="form-label fw-bold">
                    <span class="field-num-badge"><?php echo $n++; ?></span><?php echo $catLevel === 2 ? 'Top Menu Category Inside Text Tag' : 'Top Menu Sub-Sub Category Text / Tag'; ?>
                </label>
                <input type="text" class="form-control" name="desktop_menu_tag" value="<?php echo curVal('desktop_menu_tag'); ?>" placeholder="e.g. New, Hot, Best Seller">
            </div>

            <!-- Sub / Sub-Sub: Text tag background colour -->
            <div class="mb-3 col-md-6">
                <label class="form-label fw-bold">
                    <span class="field-num-badge"><?php echo $n++; ?></span>Top Menu Text Tag Background Colour
                </label>
                <div class="input-group">
                    <input type="color" class="form-control form-control-color" id="menuTagBgPicker" value="<?php echo curVal('desktop_menu_tag_bg', '#e11d48'); ?>" oninput="document.getElementById('menuTagBgText').value=this.value">
                    <input type="text" class="form-control" name="desktop_menu_tag_bg" id="menuTagBgText" value="<?php echo curVal('desktop_menu_tag_bg'); ?>" placeholder="#e11d48">
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isEditMode): ?>
        <input type="hidden" name="save_section" value="basic">
        <button type="submit" class="btn btn-primary px-4 fw-semibold">
            <i class="fas fa-save me-1"></i> Save Category &amp; Top Menu
        </button>
    <?php endif; ?>
</<?php echo $paneTag; ?>>
