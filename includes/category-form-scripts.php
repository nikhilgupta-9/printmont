<script>
// Auto slug generator
const catName = document.getElementById('catName');
const catSlug = document.getElementById('catSlug');
const slugPreview = document.getElementById('slugPreview');
if (catName && catSlug) {
    const syncSlugPreview = () => {
        if (slugPreview) slugPreview.textContent = catSlug.value;
    };
    catName.addEventListener('input', function () {
        if (!catSlug.dataset.manual) {
            catSlug.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            syncSlugPreview();
        }
    });
    catSlug.addEventListener('input', function () {
        this.dataset.manual = this.value.trim() !== '' ? 'true' : '';
        syncSlugPreview();
    });
}

// Image previewer (used by tab partials)
function previewImg(input, targetId) {
    const preview = document.getElementById(targetId);
    if (!preview) return;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = '';
        preview.style.display = 'none';
    }
}

// Client-side tab switcher (keeps ?tab= in sync on edit page without reloading)
document.querySelectorAll('#categoryTabs .nav-link').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#categoryTabs .nav-link').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content > .tab-pane').forEach(p => p.classList.remove('show', 'active'));
        btn.classList.add('active');
        const target = document.getElementById(btn.dataset.tabTarget);
        if (target) target.classList.add('show', 'active');

        const tabKey = btn.dataset.tabKey;
        if (tabKey && window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            if (url.searchParams.has('id')) {
                url.searchParams.set('tab', tabKey);
                window.history.replaceState({}, '', url.toString());
            }
        }
    });
});

// Toggle Home Page design blocks based on Yes/No select
function bindHomeToggle(selectId, blockId) {
    const sel = document.getElementById(selectId);
    const block = document.getElementById(blockId);
    if (!sel || !block) return;
    const sync = () => {
        block.style.display = (sel.value === 'yes') ? 'block' : 'none';
    };
    sel.addEventListener('change', sync);
    sync();
}
bindHomeToggle('desktopHomeShowSelect', 'desktopHomeDesignFields');
bindHomeToggle('mobileHomeShowSelect', 'mobileHomeDesignFields');

// Show image upload box & update guidance based on selected design
function bindDesignUploadBox(selectId, boxId, labelId, hintId, defaultLabel) {
    const sel = document.getElementById(selectId);
    const box = document.getElementById(boxId);
    const lbl = document.getElementById(labelId);
    const hint = document.getElementById(hintId);
    if (!sel || !box) return;
    let designs = {};
    try {
        designs = JSON.parse(sel.dataset.designs || '{}');
    } catch (e) {
        designs = {};
    }
    const sync = () => {
        const key = sel.value;
        const hasExisting = box.dataset.hasExisting === '1';
        if (key && designs[key]) {
            box.style.display = 'block';
            if (lbl) lbl.textContent = designs[key].upload_label || defaultLabel;
            if (hint) hint.textContent = designs[key].hint || '';
        } else if (hasExisting) {
            box.style.display = 'block';
            if (lbl) lbl.textContent = defaultLabel;
            if (hint) hint.textContent = 'Select a homepage design to see recommended dimensions for this image.';
        } else {
            box.style.display = 'none';
        }
    };
    sel.addEventListener('change', sync);
    sync();
}
// Mobile Edit: Design -> Horizontal Layout (Top/Bottom Banner / Swipe Only) -> Conditional Banner Upload
(function () {
    const desSel = document.getElementById('mobileHomeDesignSelect');
    const laySel = document.getElementById('mobileHomeLayoutSelect');
    const layBox = document.getElementById('mobileHomeLayoutBox');
    const imgBox = document.getElementById('mobileHomeImageBox');
    const noNote = document.getElementById('editMobileNoBannerNote');
    const imgLbl = document.getElementById('mobileHomeImageLabel');
    const imgHint = document.getElementById('mobileHomeImageHint');
    const btnT = document.getElementById('editBtnMobTop');
    const btnB = document.getElementById('editBtnMobBottom');
    const posGrp = document.getElementById('editMobPosGroup');
    if (!desSel || !laySel || !imgBox) return;

    let designs = {};
    try { designs = JSON.parse(desSel.dataset.designs || '{}'); } catch (e) { designs = {}; }

    const syncUploadUI = () => {
        const info = designs[desSel.value];
        const opt = laySel.options[laySel.selectedIndex];
        const hasExisting = imgBox.dataset.hasExisting === '1';
        const hasBanner = opt && opt.dataset.hasBanner === '1';
        const pos = opt ? (opt.dataset.pos || 'none') : 'none';

        if (!info) {
            imgBox.style.display = hasExisting ? 'block' : 'none';
            if (noNote) noNote.style.display = 'none';
            if (posGrp) posGrp.style.display = 'none';
            return;
        }
        if (hasBanner) {
            imgBox.style.display = 'block';
            if (noNote) noNote.style.display = 'none';
            if (posGrp) posGrp.style.display = '';
            if (imgLbl) {
                imgLbl.textContent = pos === 'bottom'
                    ? (info.upload_bottom || 'Bottom Banner Image Upload (Mobile)')
                    : (info.upload_top || 'Top Banner Image Upload (Mobile)');
            }
            if (imgHint && info.hint) imgHint.textContent = info.hint;
            if (btnT && btnB) {
                btnT.className = pos === 'top' ? 'btn btn-info text-white active' : 'btn btn-outline-info';
                btnB.className = pos === 'bottom' ? 'btn btn-info text-white active' : 'btn btn-outline-info';
            }
        } else {
            imgBox.style.display = hasExisting ? 'block' : 'none';
            if (noNote) noNote.style.display = '';
            if (posGrp) posGrp.style.display = 'none';
            if (hasExisting && imgLbl) imgLbl.textContent = 'Existing Mobile Image (unused in Vertical Stack layout)';
        }
    };

    const syncLayouts = (userChanged) => {
        const info = designs[desSel.value];
        if (layBox) layBox.style.display = info ? '' : 'none';
        const allowed = (info && Array.isArray(info.layouts)) ? info.layouts : [];
        Array.from(laySel.options).forEach(opt => {
            const ok = allowed.length === 0 || allowed.includes(opt.value);
            opt.hidden = !ok;
            opt.disabled = !ok;
        });
        const curOpt = laySel.options[laySel.selectedIndex];
        if ((userChanged || !curOpt || curOpt.disabled) && info && info.default_layout) {
            laySel.value = info.default_layout;
        }
        syncUploadUI();
    };

    desSel.addEventListener('change', () => syncLayouts(true));
    laySel.addEventListener('change', syncUploadUI);
    document.querySelectorAll('[data-edit-mob-pos]').forEach(btn => {
        btn.addEventListener('click', () => {
            const pos = btn.dataset.editMobPos;
            const target = desSel.value === 'home_design_1'
                ? (pos === 'bottom' ? 'banner_bottom' : 'banner_top')
                : (pos === 'bottom' ? 'vertical_banner_bottom' : 'vertical_banner_top');
            laySel.value = target;
            syncUploadUI();
        });
    });
    syncLayouts(false);
})();

// Desktop Edit: Design -> Row Format (3-col / 2-col + Left/Right) -> Conditional Large Image Upload
(function () {
    const desSel = document.getElementById('desktopHomeDesignSelect');
    const fmtSel = document.getElementById('desktopHomeFormatSelect');
    const fmtBox = document.getElementById('desktopHomeFormatBox');
    const imgBox = document.getElementById('desktopHomeImageBox');
    const noNote = document.getElementById('editDesktopNoSideNote');
    const imgLbl = document.getElementById('desktopHomeImageLabel');
    const imgHint = document.getElementById('desktopHomeImageHint');
    const btnL = document.getElementById('editBtnSideLeft');
    const btnR = document.getElementById('editBtnSideRight');
    const sideGrp = document.getElementById('editDeskSideGroup');
    if (!desSel || !fmtSel || !imgBox) return;

    let designs = {};
    try { designs = JSON.parse(desSel.dataset.designs || '{}'); } catch (e) { designs = {}; }

    const syncUploadUI = () => {
        const info = designs[desSel.value];
        const opt = fmtSel.options[fmtSel.selectedIndex];
        const hasExisting = imgBox.dataset.hasExisting === '1';
        const hasSide = opt && opt.dataset.hasSide === '1';
        const side = opt ? (opt.dataset.side || 'none') : 'none';

        if (!info) {
            imgBox.style.display = hasExisting ? 'block' : 'none';
            if (noNote) noNote.style.display = 'none';
            if (sideGrp) sideGrp.style.display = 'none';
            return;
        }
        if (hasSide) {
            imgBox.style.display = 'block';
            if (noNote) noNote.style.display = 'none';
            if (sideGrp) sideGrp.style.display = '';
            if (imgLbl) {
                imgLbl.textContent = side === 'right'
                    ? (info.upload_right || 'Right Side Large Image Upload')
                    : (info.upload_left || 'Left Side Large Image Upload');
            }
            if (imgHint && info.hint) imgHint.textContent = info.hint;
            if (btnL && btnR) {
                btnL.className = side === 'left' ? 'btn btn-primary active' : 'btn btn-outline-primary';
                btnR.className = side === 'right' ? 'btn btn-primary active' : 'btn btn-outline-primary';
            }
        } else {
            imgBox.style.display = hasExisting ? 'block' : 'none';
            if (noNote) noNote.style.display = '';
            if (sideGrp) sideGrp.style.display = 'none';
            if (hasExisting && imgLbl) imgLbl.textContent = 'Existing Desktop Image (unused in 3-Column format)';
        }
    };

    const syncFormats = (userChanged) => {
        const info = designs[desSel.value];
        if (fmtBox) fmtBox.style.display = info ? '' : 'none';
        const allowed = (info && Array.isArray(info.formats)) ? info.formats : [];
        const labelMap = desSel.value === 'home_design_3' ? {
            '3_col':              '3 Columns (3+3+3) — 3 spotlight cards (1 tall + 2 stacked each)',
            '2_col_banner_left':  'Img Left + 2 Col (3+3) — Large image Left + 2 spotlight cards Right',
            '2_col_banner_right': '2 Col (3+3) + Img Right — 2 spotlight cards Left + large image Right',
        } : desSel.value === 'home_design_2' ? {
            '3_col':              '3 Columns (4+4+4) — 3 quad cards (2×2 = 4 boxes each)',
            '2_col_banner_left':  'Img Left + 2 Col (4+4) — Large image Left + 2 quad cards Right',
            '2_col_banner_right': '2 Col (4+4) + Img Right — 2 quad cards Left + large image Right',
        } : {
            'banner_left':        'Large Image Left + Grid Right — 6/8 child boxes on Right',
            'banner_right':       'Grid Left + Large Image Right — 6/8 child boxes on Left',
        };
        Array.from(fmtSel.options).forEach(opt => {
            const ok = allowed.length === 0 || allowed.includes(opt.value);
            opt.hidden = !ok;
            opt.disabled = !ok;
            if (labelMap[opt.value]) opt.textContent = labelMap[opt.value];
        });
        const curOpt = fmtSel.options[fmtSel.selectedIndex];
        if ((userChanged || !curOpt || curOpt.disabled) && info && info.default_format) {
            fmtSel.value = info.default_format;
        }
        syncUploadUI();
    };

    desSel.addEventListener('change', () => syncFormats(true));
    fmtSel.addEventListener('change', syncUploadUI);
    document.querySelectorAll('[data-edit-side]').forEach(btn => {
        btn.addEventListener('click', () => {
            const side = btn.dataset.editSide;
            const target = desSel.value === 'home_design_1'
                ? (side === 'right' ? 'banner_right' : 'banner_left')
                : (side === 'right' ? '2_col_banner_right' : '2_col_banner_left');
            fmtSel.value = target;
            syncUploadUI();
        });
    });
    syncFormats(false);
})();

// SEO character counters
function bindCharCount(inputId, countId) {
    const el = document.getElementById(inputId);
    const cnt = document.getElementById(countId);
    if (!el || !cnt) return;
    const sync = () => { cnt.textContent = el.value.length; };
    el.addEventListener('input', sync);
    sync();
}
bindCharCount('metaTitleInput', 'metaTitleCount');
bindCharCount('metaDescInput', 'metaDescCount');

// Level 3: filter sub-category options by selected main category checkboxes
const l3MainChecks = document.querySelectorAll('.l3-main-filter');
if (l3MainChecks.length > 0) {
    const primarySub = document.getElementById('l3PrimarySub');
    const subItems = document.querySelectorAll('.l3-sub-item');
    const filterL3Subs = () => {
        const chosen = Array.from(l3MainChecks).filter(c => c.checked).map(c => c.value);
        subItems.forEach(item => {
            const show = chosen.length === 0 || chosen.includes(item.dataset.mainId) || item.querySelector('input:checked');
            item.style.display = show ? '' : 'none';
        });
        if (primarySub) {
            Array.from(primarySub.options).forEach(opt => {
                if (!opt.value) return;
                const show = chosen.length === 0 || chosen.includes(opt.dataset.mainId) || opt.selected;
                opt.hidden = !show;
            });
        }
    };
    l3MainChecks.forEach(c => c.addEventListener('change', filterL3Subs));
    filterL3Subs();
}

// Keep color picker inputs synced when typing hex codes directly
function bindHexSync(textId, pickerId) {
    const txt = document.getElementById(textId);
    const pick = document.getElementById(pickerId);
    if (!txt || !pick) return;
    txt.addEventListener('input', () => {
        if (/^#[0-9a-fA-F]{6}$/.test(txt.value.trim())) {
            pick.value = txt.value.trim();
        }
    });
}
bindHexSync('menuTagBgText', 'menuTagBgPicker');
bindHexSync('desktopBgColorText', 'desktopBgColorPicker');
bindHexSync('mobileBgColorText', 'mobileBgColorPicker');
</script>
