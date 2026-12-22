<?php
// TAB: SEO & METADATA (doc items: Meta Title, Meta Descriptions, Meta Keyword)
// Supports $level = 1 (Main), 2 (Sub), 3 (Sub-Sub) and $formMode = 'edit' | 'create'.
$isEditMode = ($formMode ?? 'edit') === 'edit';
$catLevel   = (int)($level ?? ($category['level'] ?? 1));
$isActive   = ($activeTab ?? '') === 'seo';
$paneTag    = $isEditMode ? 'form' : 'div';
$formAttrs  = $isEditMode ? ' method="POST"' : '';

// Continues Mobile section numbering per doc (Main: 12-14 | Sub & Sub-Sub: 11-13)
$n = $catLevel === 1 ? 12 : 11;
?>
<<?php echo $paneTag; ?><?php echo $formAttrs; ?> class="tab-pane fade <?php echo $isActive ? 'show active' : ''; ?>" id="tab-seo" role="tabpanel">

    <div class="p-3 mb-3 bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded">
        <div class="fw-bold text-dark"><i class="fas fa-search me-2 text-warning"></i>SEO &amp; Meta Information</div>
        <div class="small text-muted">Configure Meta Title, Meta Description, and Meta Keywords for search engines.</div>
    </div>

    <!-- Meta Title Name -->
    <div class="mb-3">
        <label class="form-label fw-bold d-flex justify-content-between align-items-center">
            <span><span class="field-num-badge"><?php echo $n++; ?></span>Meta Title Name</span>
            <small class="text-muted fw-normal"><span id="metaTitleCount">0</span> / 60 chars</small>
        </label>
        <input type="text" class="form-control" name="meta_title" id="metaTitleInput" value="<?php echo curVal('meta_title'); ?>" placeholder="e.g. Custom Corporate Gifts Online | Printmont">
        <small class="text-muted">Recommended length: 50–60 characters.</small>
    </div>

    <!-- Meta Descriptions -->
    <div class="mb-3">
        <label class="form-label fw-bold d-flex justify-content-between align-items-center">
            <span><span class="field-num-badge"><?php echo $n++; ?></span>Meta Descriptions</span>
            <small class="text-muted fw-normal"><span id="metaDescCount">0</span> / 160 chars</small>
        </label>
        <textarea class="form-control" name="meta_description" id="metaDescInput" rows="4" placeholder="Brief search engine meta snippet description..."><?php echo curVal('meta_description'); ?></textarea>
        <small class="text-muted">Recommended length: 150–160 characters.</small>
    </div>

    <!-- Meta Keyword -->
    <div class="mb-3">
        <label class="form-label fw-bold">
            <span class="field-num-badge"><?php echo $n++; ?></span>Meta Keyword
        </label>
        <input type="text" class="form-control" name="meta_keywords" value="<?php echo curVal('meta_keywords'); ?>" placeholder="e.g. custom gifts, corporate mugs, engraved pens">
        <small class="text-muted">Comma-separated keywords.</small>
    </div>

    <?php if ($isEditMode): ?>
        <input type="hidden" name="save_section" value="seo">
        <button type="submit" class="btn btn-primary px-4 fw-semibold">
            <i class="fas fa-save me-1"></i> Save SEO Settings
        </button>
    <?php endif; ?>
</<?php echo $paneTag; ?>>
