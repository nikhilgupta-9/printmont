<?php
// Shared helpers for the category add/edit pages.
// Houses upload/remove logic, template lookups, the 3 home designs, and the
// row-format options (3-col, 2-col + Left/Right large image, Banner Left/Right).

if (!function_exists('uploadEditImg')) {
    function uploadEditImg($fileKey, $subdir, $existing = '') {
        if (empty($_FILES[$fileKey]['name']) || ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $existing;
        }
        $file = $_FILES[$fileKey];
        $allowed = ['jpg','jpeg','png','gif','webp','svg'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true) || $file['size'] > 5 * 1024 * 1024) {
            return $existing;
        }
        $subdir = trim($subdir, '/');
        $prefix = $subdir !== '' ? "{$subdir}/" : '';
        $dir = __DIR__ . "/../uploads/category/{$prefix}";
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if ($existing && file_exists(__DIR__ . '/../' . $existing)) {
            @unlink(__DIR__ . '/../' . $existing);
        }
        $fn = uniqid('', true) . '_' . time() . '.' . $ext;
        return move_uploaded_file($file['tmp_name'], $dir . $fn) ? "uploads/category/{$prefix}{$fn}" : $existing;
    }
}

if (!function_exists('removeImg')) {
    function removeImg($col, $category) {
        if (!empty($category[$col]) && file_exists(__DIR__ . '/../' . $category[$col])) {
            @unlink(__DIR__ . '/../' . $category[$col]);
        }
        return '';
    }
}

// Level-aware description of what renders inside the home-page design boxes.
if (!function_exists('getCategoryInnerContentMeta')) {
    function getCategoryInnerContentMeta($level = 1) {
        $level = (int)$level;
        if ($level === 2) {
            return ['type' => 'subsubcategories', 'label' => 'Sub-Sub Categories', 'note' => 'Boxes auto-populate with this Sub-Category\'s Sub-Sub Categories.'];
        }
        if ($level === 3) {
            return ['type' => 'products', 'label' => 'Products', 'note' => 'Boxes auto-populate with this Sub-Sub Category\'s Products.'];
        }
        return ['type' => 'subcategories', 'label' => 'Sub-Categories', 'note' => 'Boxes auto-populate with this Main Category\'s Sub-Categories.'];
    }
}

// Derive large side image position ('left' | 'right' | null) from format key.
if (!function_exists('getFormatImagePosition')) {
    function getFormatImagePosition($format) {
        $format = (string)$format;
        if ($format === 'banner_left' || $format === '2_col_banner_left' || $format === 'left') {
            return 'left';
        }
        if ($format === 'banner_right' || $format === '2_col_banner_right' || $format === 'right') {
            return 'right';
        }
        return null;
    }
}

// Format options shown AFTER selecting a Design.
if (!function_exists('getCategoryHomeFormats')) {
    function getCategoryHomeFormats() {
        return [
            'banner_left' => [
                'label'          => 'Large Image Left + Grid Right',
                'short'          => 'Img Left + Grid',
                'desc'           => 'Large image on Left side, 6/8 child boxes on Right',
                'has_side_image' => true,
                'side'           => 'left',
                'wf'             => 'hero-left',
            ],
            'banner_right' => [
                'label'          => 'Grid Left + Large Image Right',
                'short'          => 'Grid + Img Right',
                'desc'           => '6/8 child boxes on Left, large image on Right side',
                'has_side_image' => true,
                'side'           => 'right',
                'wf'             => 'hero-right',
            ],
            '3_col' => [
                'label'          => '3 Columns (No Side Image)',
                'short'          => '3 Columns',
                'desc'           => '3 equal category cards side-by-side in one row',
                'has_side_image' => false,
                'side'           => 'none',
                'wf'             => '3-col',
            ],
            '2_col_banner_left' => [
                'label'          => 'Large Image Left + 2 Columns',
                'short'          => 'Img Left + 2 Col',
                'desc'           => 'Large image on Left + 2 category card columns on Right',
                'has_side_image' => true,
                'side'           => 'left',
                'wf'             => '2col-left',
            ],
            '2_col_banner_right' => [
                'label'          => '2 Columns + Large Image Right',
                'short'          => '2 Col + Img Right',
                'desc'           => '2 category card columns on Left + large image on Right',
                'has_side_image' => true,
                'side'           => 'right',
                'wf'             => '2col-right',
            ],
        ];
    }
}

// Mobile VERTICAL layout options (shown after selecting Mobile Design).
// Example Design 1 (Top Banner): full-width big image on top + 2-col × 3-row (6 cards) stacked below.
if (!function_exists('getMobileHomeLayouts')) {
    function getMobileHomeLayouts() {
        return [
            'banner_top' => [
                'label'      => 'Top Big Image + 6 Cards (2×3 Below)',
                'short'      => 'Top Image + 2×3',
                'desc'       => 'Big image on top, 2-2 cards ke 3 vertical rows below',
                'has_banner' => true,
                'pos'        => 'top',
                'wf'         => 'm-banner-top',
            ],
            'banner_bottom' => [
                'label'      => '6 Cards (2×3 Above) + Bottom Big Image',
                'short'      => '2×3 + Bottom Image',
                'desc'       => '2-2 cards ke 3 vertical rows on top, big image below',
                'has_banner' => true,
                'pos'        => 'bottom',
                'wf'         => 'm-banner-bottom',
            ],
            'vertical_stack' => [
                'label'      => 'Vertical Stack (No Banner)',
                'short'      => 'Vertical Stack',
                'desc'       => 'Full-width cards stacked vertically top-to-bottom',
                'has_banner' => false,
                'pos'        => 'none',
                'wf'         => 'm-vstack',
            ],
            'vertical_banner_top' => [
                'label'      => 'Top Banner + Vertical Cards',
                'short'      => 'Top Banner + Stack',
                'desc'       => 'Big banner on top + vertical cards below',
                'has_banner' => true,
                'pos'        => 'top',
                'wf'         => 'm-vstack-top',
            ],
            'vertical_banner_bottom' => [
                'label'      => 'Vertical Cards + Bottom Banner',
                'short'      => 'Stack + Bottom Banner',
                'desc'       => 'Vertical cards on top + big banner below',
                'has_banner' => true,
                'pos'        => 'bottom',
                'wf'         => 'm-vstack-bottom',
            ],
        ];
    }
}

if (!function_exists('getAllowedMobileLayouts')) {
    function getAllowedMobileLayouts() {
        return array_keys(getMobileHomeLayouts());
    }
}

if (!function_exists('renderMobileLayoutWireframeHtml')) {
    function renderMobileLayoutWireframeHtml($wf, $cardType = 'quad-4') {
        $vCard = $cardType === 'spotlight'
            ? '<div class="mwf-vcard mwf-spot"><span class="mwf-tall"></span><div class="mwf-stk"><span></span><span></span></div></div>'
            : '<div class="mwf-vcard mwf-quad"><span></span><span></span><span></span><span></span></div>';
        // 2 columns × 3 rows = 6 vertical cards
        $vGrid6 = '<div class="mwf-vgrid6"><span></span><span></span><span></span><span></span><span></span><span></span></div>';
        switch ($wf) {
            case 'm-banner-top':
                return '<div class="mwf mwf-v"><span class="mwf-banner"></span>' . $vGrid6 . '</div>';
            case 'm-banner-bottom':
                return '<div class="mwf mwf-v">' . $vGrid6 . '<span class="mwf-banner"></span></div>';
            case 'm-vstack':
                return '<div class="mwf mwf-v mwf-center">' . $vCard . '</div>';
            case 'm-vstack-top':
                return '<div class="mwf mwf-v"><span class="mwf-banner"></span>' . $vCard . '</div>';
            case 'm-vstack-bottom':
                return '<div class="mwf mwf-v">' . $vCard . '<span class="mwf-banner"></span></div>';
            default:
                return '<div class="mwf mwf-v mwf-center">' . $vCard . '</div>';
        }
    }
}

// 3 confirmed Home Page Designs:
//   home_design_1 -> 6/8-Box Grid + Large Image (Left/Right on desktop, Top/Bottom + 2×3 vertical rows on mobile)
//   home_design_2 -> 4-Box Quad Card (3-col or 2-col+Img on desktop, vertical stack on mobile)
//   home_design_3 -> 3-Box Spotlight 1+2 (3-col or 2-col+Img on desktop, vertical stack on mobile)
if (!function_exists('getCategoryHomeDesigns')) {
    function getCategoryHomeDesigns($device = 'desktop') {
        $isMobile = ($device === 'mobile');
        return [
            'home_design_1' => [
                'label'          => 'Design 1: 6-Card Grid + Image',
                'sub'            => $isMobile ? 'Top/Bottom image + 2×3 vertical' : '6/8 boxes + large side image',
                'formats'        => ['banner_left', 'banner_right'],
                'default_format' => 'banner_left',
                'layouts'        => ['banner_top', 'banner_bottom'],
                'default_layout' => 'banner_top',
                'upload_label'   => $isMobile ? 'Mobile Big Image Upload' : 'Large Side Banner Image',
                'upload_left'    => 'Left Side Large Image Upload',
                'upload_right'   => 'Right Side Large Image Upload',
                'upload_top'     => 'Top Big Image Upload (Mobile)',
                'upload_bottom'  => 'Bottom Big Image Upload (Mobile)',
                'hint'           => $isMobile
                    ? 'Full-width big image above or below the 2-2 cards ke 3 vertical rows (recommended 750×400px).'
                    : 'Large vertical banner shown Left or Right beside the 6/8-box grid (recommended 420×600px).',
                'wf'             => 'hero-grid',
                'card_cells'     => '6',
            ],
            'home_design_2' => [
                'label'          => 'Design 2: 4-Card Quad (2×2)',
                'sub'            => $isMobile ? 'Vertical 2×2 quad card' : '4 boxes per card (3-col / 2-col + Img)',
                'formats'        => ['3_col', '2_col_banner_left', '2_col_banner_right'],
                'default_format' => '3_col',
                'layouts'        => ['vertical_stack', 'vertical_banner_top', 'vertical_banner_bottom'],
                'default_layout' => 'vertical_stack',
                'upload_label'   => $isMobile ? 'Mobile Banner Image Upload' : 'Large Side Image Upload',
                'upload_left'    => 'Left Side Large Image Upload',
                'upload_right'   => 'Right Side Large Image Upload',
                'upload_top'     => 'Top Banner Image Upload (Mobile)',
                'upload_bottom'  => 'Bottom Banner Image Upload (Mobile)',
                'hint'           => $isMobile
                    ? 'Full-width banner above or below the vertical 4-card (2×2) block (recommended 750×360px).'
                    : 'Large vertical promo image displayed beside the two 4-card columns (recommended 460×600px).',
                'wf'             => 'quad-4',
                'card_cells'     => '4',
            ],
            'home_design_3' => [
                'label'          => 'Design 3: 3-Card Spotlight (1+2)',
                'sub'            => $isMobile ? 'Vertical 1+2 spotlight card' : '3 boxes per card (3-col / 2-col + Img)',
                'formats'        => ['3_col', '2_col_banner_left', '2_col_banner_right'],
                'default_format' => '3_col',
                'layouts'        => ['vertical_stack', 'vertical_banner_top', 'vertical_banner_bottom'],
                'default_layout' => 'vertical_stack',
                'upload_label'   => $isMobile ? 'Mobile Banner Image Upload' : 'Large Side Image Upload',
                'upload_left'    => 'Left Side Large Image Upload',
                'upload_right'   => 'Right Side Large Image Upload',
                'upload_top'     => 'Top Banner Image Upload (Mobile)',
                'upload_bottom'  => 'Bottom Banner Image Upload (Mobile)',
                'hint'           => $isMobile
                    ? 'Full-width banner above or below the vertical 1+2 spotlight card (recommended 750×360px).'
                    : 'Large vertical promo image displayed beside the two 3-card spotlight columns (recommended 460×600px).',
                'wf'             => 'spotlight',
                'card_cells'     => '3',
            ],
        ];
    }
}

if (!function_exists('getAllowedCategoryDesigns')) {
    function getAllowedCategoryDesigns($device = 'desktop') {
        return array_merge([''], array_keys(getCategoryHomeDesigns($device)));
    }
}

if (!function_exists('getAllowedDesktopFormats')) {
    function getAllowedDesktopFormats() {
        return array_keys(getCategoryHomeFormats());
    }
}

if (!function_exists('renderDesignWireframeHtml')) {
    function renderDesignWireframeHtml($wf) {
        switch ($wf) {
            case 'hero-grid':
                return '<div class="dwf dwf-hero-left"><span class="dwf-tall"></span><div class="dwf-subgrid"><span></span><span></span><span></span><span></span><span></span><span></span></div></div>';
            case 'quad-4':
                return '<div class="dwf dwf-quad4"><span></span><span></span><span></span><span></span></div>';
            case 'spotlight':
                return '<div class="dwf dwf-spot"><span class="dwf-tall"></span><div class="dwf-stack"><span></span><span></span></div></div>';
            default:
                return '<div class="dwf dwf-quad4"><span></span><span></span><span></span><span></span></div>';
        }
    }
}

if (!function_exists('renderFormatWireframeHtml')) {
    function renderFormatWireframeHtml($wf, $cardType = 'quad-4') {
        $miniCard = function () use ($cardType) {
            if ($cardType === 'spotlight') {
                return '<div class="dwf-card dwf-spot"><span class="dwf-c-tall"></span><div class="dwf-stack"><span></span><span></span></div></div>';
            }
            return '<div class="dwf-card dwf-quad4"><span></span><span></span><span></span><span></span></div>';
        };
        switch ($wf) {
            case 'hero-left':
                return '<div class="dwf dwf-mini dwf-hero-left"><span class="dwf-tall"></span><div class="dwf-subgrid"><span></span><span></span><span></span><span></span><span></span><span></span></div></div>';
            case 'hero-right':
                return '<div class="dwf dwf-mini dwf-hero-right"><div class="dwf-subgrid"><span></span><span></span><span></span><span></span><span></span><span></span></div><span class="dwf-tall"></span></div>';
            case '3-col':
                return '<div class="dwf dwf-mini dwf-3col">' . $miniCard() . $miniCard() . $miniCard() . '</div>';
            case '2col-left':
                return '<div class="dwf dwf-mini dwf-2col-left"><span class="dwf-tall"></span>' . $miniCard() . $miniCard() . '</div>';
            case '2col-right':
                return '<div class="dwf dwf-mini dwf-2col-right">' . $miniCard() . $miniCard() . '<span class="dwf-tall"></span></div>';
            default:
                return '<div class="dwf dwf-mini dwf-3col">' . $miniCard() . $miniCard() . $miniCard() . '</div>';
        }
    }
}

if (!function_exists('curVal')) {
    function curVal($key, $default = '') {
        global $category;
        return htmlspecialchars((string)($_POST[$key] ?? $category[$key] ?? $default), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('curSel')) {
    function curSel($key, $val, $default = '') {
        global $category;
        $current = $_POST[$key] ?? $category[$key] ?? $default;
        return ((string)$current === (string)$val) ? 'selected' : '';
    }
}

if (!function_exists('curRadio')) {
    function curRadio($key, $val, $default = '') {
        global $category;
        $current = $_POST[$key] ?? $category[$key] ?? $default;
        return ((string)$current === (string)$val) ? 'checked' : '';
    }
}

// Show current image preview with a "remove on save" checkbox.
if (!function_exists('currentImgBlock')) {
    function currentImgBlock($col, $label, $category) {
        $path = $category[$col] ?? '';
        if (!$path) return;
        $base = defined('BASE_URL') ? BASE_URL : '';
        $url = preg_match('/^https?:\/\//i', $path) ? $path : ($base . ltrim($path, '/'));
        echo '<div class="d-flex align-items-center gap-2 p-2 mb-2 bg-light border rounded">';
        echo '<img src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '" style="max-height:55px;max-width:85px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;">';
        echo '<div class="small flex-grow-1">';
        echo '<div class="fw-bold text-dark">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</div>';
        echo '<div class="text-muted" style="font-size:11px;">' . htmlspecialchars(basename($path), ENT_QUOTES, 'UTF-8') . '</div>';
        echo '<div class="form-check form-check-inline mt-1 mb-0">';
        echo '<input class="form-check-input" type="checkbox" name="remove_' . htmlspecialchars($col, ENT_QUOTES, 'UTF-8') . '" id="rem_' . htmlspecialchars($col, ENT_QUOTES, 'UTF-8') . '" value="1">';
        echo '<label class="form-check-label text-danger small" for="rem_' . htmlspecialchars($col, ENT_QUOTES, 'UTF-8') . '"><i class="fas fa-trash-alt me-1"></i>Remove on save</label>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
}

if (!function_exists('parseIdList')) {
    function parseIdList($value) {
        if (is_array($value)) {
            return array_values(array_unique(array_filter(array_map('intval', $value))));
        }
        if (!is_string($value) || trim($value) === '') {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('intval', explode(',', $value)))));
    }
}
