<?php
require_once(__DIR__ . '/../models/ApiMenuModel.php');
require_once(__DIR__ . '/../config/database.php');

class ApiMenuController {
    private ApiMenuModel $model;

    public function __construct() {
        $this->model = new ApiMenuModel();
    }

    // ----------------------------------------------------------------
    // GET /api/menu_api.php?type=home                  → tree, both desktop + mobile
    // GET /api/menu_api.php?type=home&device=desktop    → tree, desktop only
    // GET /api/menu_api.php?type=home&device=mobile     → tree, mobile only
    // The FULL 3-level category tree (Main → Sub → Sub-Sub), same as
    // ?type=inner and the admin "All Menus" tree. Every node carries
    // shown_on_home so the caller can decide what to actually render —
    // nothing is pruned, so the tree shape is always visible even when
    // few categories are flagged.
    // ----------------------------------------------------------------
    public function getHomeMenu(): void {
        $device = strtolower(trim($_GET['device'] ?? ''));
        if (!in_array($device, ['desktop', 'mobile'], true)) {
            $device = '';
        }

        $flat = $this->model->getAllActiveFlat();

        if ($device === '') {
            $this->ok([
                'desktop' => $this->buildHomeTree($flat, 0, 'desktop'),
                'mobile'  => $this->buildHomeTree($flat, 0, 'mobile'),
            ], ['total_categories' => count($flat)]);
        } else {
            $tree = $this->buildHomeTree($flat, 0, $device);
            $this->ok($tree, ['device' => $device, 'total_categories' => count($flat)]);
        }
    }

    // ----------------------------------------------------------------
    // GET /api/menu_api.php?type=inner
    // The persistent top-menu / header navigation, as a 3-level tree.
    // Nodes hidden on BOTH desktop and mobile are pruned out entirely.
    // ----------------------------------------------------------------
    public function getInnerMenu(): void {
        $flat = $this->model->getAllActiveFlat();
        $tree = $this->buildMenuTree($flat, 0);
        $this->ok($tree, ['total_categories' => count($flat)]);
    }

    public function handleOptions(): void {
        $this->setHeaders();
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function buildMenuTree(array $categories, int $parentId): array {
        $branch = [];
        foreach ($categories as $c) {
            if ((int) $c['parent_id'] !== $parentId) continue;
            if (isset($c['status']) && ($c['status'] === 'inactive' || $c['status'] === 'disabled')) continue;
            if (isset($c['desktop_menu_status']) && isset($c['mobile_topbar_status'])) {
                if ($c['desktop_menu_status'] === 'hide' && $c['mobile_topbar_status'] === 'hide') continue;
            }

            $node = $this->formatMenuNode($c);
            $children = $this->buildMenuTree($categories, (int) $c['id']);
            if ($children) $node['children'] = $children;
            $branch[] = $node;
        }

        usort($branch, function($a, $b) {
            $orderA = ($a['desktop']['order'] > 0) ? $a['desktop']['order'] : (($a['display_order'] > 0) ? $a['display_order'] : 999999);
            $orderB = ($b['desktop']['order'] > 0) ? $b['desktop']['order'] : (($b['display_order'] > 0) ? $b['display_order'] : 999999);
            if ($orderA !== $orderB) return $orderA <=> $orderB;
            return strcmp($a['name'], $b['name']);
        });

        return $branch;
    }

    private function buildHomeTree(array $categories, int $parentId, string $device): array {
        $homeShowCol = ($device === 'mobile') ? 'mobile_home_show' : 'desktop_home_show';
        $branch = [];

        foreach ($categories as $c) {
            if (isset($c['status']) && ($c['status'] === 'inactive' || $c['status'] === 'disabled')) continue;

            $isHomeShow = (isset($c[$homeShowCol]) && strtolower($c[$homeShowCol]) === 'yes');

            if ($parentId === 0) {
                // At root level: only true MAIN categories (level 1) ever appear in the
                // home category strip. A sub/sub-sub category flagged home_show = 'yes'
                // (toggled by mistake in admin, which lists every level) must never float
                // up to the top row — it only ever appears nested inside its parent's dropdown.
                if ((int)($c['level'] ?? 0) !== 1) {
                    continue;
                }
                if (!$isHomeShow) {
                    continue;
                }
            } else {
                // In children: match parent_id
                if ((int)($c['parent_id'] ?? 0) !== $parentId) continue;
                $menuStatusCol = ($device === 'mobile') ? 'mobile_topbar_status' : 'desktop_menu_status';
                if (isset($c[$menuStatusCol]) && $c[$menuStatusCol] === 'hide') continue;
            }

            $node = $this->formatHomeItem($c, $device);
            $node['shown_on_home'] = $isHomeShow;

            $children = $this->buildHomeTree($categories, (int)$c['id'], $device);
            if ($children) $node['children'] = $children;
            $branch[] = $node;
        }

        usort($branch, function($a, $b) {
            $orderA = ($a['order'] > 0) ? $a['order'] : 999999;
            $orderB = ($b['order'] > 0) ? $b['order'] : 999999;
            if ($orderA !== $orderB) return $orderA <=> $orderB;
            return strcmp($a['name'], $b['name']);
        });

        return $branch;
    }

    private function formatHomeItem(array $c, string $device): array {
        $img = fn($path) => $path ? (preg_match('/^https?:\/\//i', $path) ? $path : $this->baseUrl() . ltrim($path, '/')) : null;

        $desktopName = !empty($c['desktop_menu_title']) ? $c['desktop_menu_title'] : $c['name'];
        $mobileName  = !empty($c['mobile_topbar_title']) ? $c['mobile_topbar_title'] : (!empty($c['desktop_menu_title']) ? $c['desktop_menu_title'] : $c['name']);
        $displayName = ($device === 'mobile') ? $mobileName : $desktopName;

        $desktopHomeImg = !empty($c['desktop_image']) ? $c['desktop_image'] : (!empty($c['desktop_menu_image']) ? $c['desktop_menu_image'] : ($c['image'] ?? ''));
        $mobileHomeImg  = !empty($c['mobile_image']) ? $c['mobile_image'] : (!empty($c['mobile_sidebar_image']) ? $c['mobile_sidebar_image'] : ($c['image'] ?? ''));

        $desktopHomeOrder = (int)($c['desktop_home_order'] ?? 0);
        $desktopSortOrder = ($desktopHomeOrder > 0) ? $desktopHomeOrder : (($c['desktop_menu_order'] > 0) ? (int)$c['desktop_menu_order'] : (int)($c['display_order'] ?? 0));
        $isDesktopHomeShow = ($c['desktop_home_show'] ?? 'no') === 'yes';

        $mobileHomeOrder = (int)($c['mobile_home_order'] ?? 0);
        $mobileSortOrder = ($mobileHomeOrder > 0) ? $mobileHomeOrder : (($c['mobile_topbar_order'] > 0) ? (int)$c['mobile_topbar_order'] : (int)($c['display_order'] ?? 0));
        $isMobileHomeShow = ($c['mobile_home_show'] ?? 'no') === 'yes';

        $base = [
            'id'                  => (int) $c['id'],
            'name'                => $displayName,
            'category_name'       => $c['name'],
            'desktop_menu_title'  => $desktopName,
            'mobile_topbar_title' => $mobileName,
            'slug'                => $c['slug'],
            'level'               => (int) $c['level'],
            'inner_content_type'  => ((int) $c['level'] === 1 ? 'subcategories' : ((int) $c['level'] === 2 ? 'subsubcategories' : 'products')),
            'parent_id'           => (int) ($c['parent_id'] ?? 0),
            'display_order'       => (int) ($c['display_order'] ?? 0),
            'url'                 => !empty($c['custom_url']) ? $c['custom_url'] : ('/' . ltrim($c['slug'], '/')),
            'custom_url'          => $c['custom_url'] ?? null,
            'desktop' => [
                'title'               => $desktopName,
                'status'              => $isDesktopHomeShow ? 'show' : 'hide',
                'order'               => $desktopSortOrder,
                'image'               => $img($desktopHomeImg),
                'menu_image'          => $img($c['desktop_menu_image'] ?: ($c['image'] ?? '')),
                'tag'                 => $c['desktop_menu_tag'] ?? '',
                'tag_bg'              => $c['desktop_menu_tag_bg'] ?? '',
                'description'         => $c['desktop_menu_desc'] ?? '',
                'description_status'  => $c['desktop_menu_desc_status'] ?? 'show',
                'home_show'           => $isDesktopHomeShow,
                'home_design'         => $c['desktop_home_design'] ?? '',
                'home_format'         => $c['desktop_home_format'] ?? '3_col',
                'home_image_position' => $this->imagePosition($c['desktop_home_format'] ?? ''),
                'home_order'          => $desktopHomeOrder,
                'home_tag'            => $c['desktop_home_tag'] ?? '',
                'bg_color'            => $c['desktop_bg_color'] ?? '',
                'bg_image'            => $img($c['desktop_bg_image'] ?? ''),
                'home_image'          => $img($desktopHomeImg),
            ],
            'mobile' => [
                'title'               => $mobileName,
                'status'              => $isMobileHomeShow ? 'show' : 'hide',
                'order'               => $mobileSortOrder,
                'image'               => $img($mobileHomeImg),
                'sidebar_status'      => $c['mobile_sidebar_status'] ?? 'yes',
                'sidebar_title'       => !empty($c['mobile_sidebar_title']) ? $c['mobile_sidebar_title'] : $mobileName,
                'sidebar_image'       => $img($c['mobile_sidebar_image'] ?? ''),
                'description'         => $c['mobile_menu_desc'] ?? '',
                'description_status'  => $c['mobile_menu_desc_status'] ?? 'show',
                'home_show'           => $isMobileHomeShow,
                'home_design'         => $c['mobile_home_design'] ?? '',
                'home_format'         => $c['mobile_home_format'] ?? '4',
                'home_layout'         => $c['mobile_home_layout'] ?? 'vertical_stack',
                'home_order'          => $mobileHomeOrder,
                'bg_color'            => $c['mobile_bg_color'] ?? '',
                'bg_image'            => $img($c['mobile_bg_image'] ?? ''),
                'home_image'          => $img($mobileHomeImg),
            ],
        ];

        if ($device === 'mobile') {
            return array_merge($base, [
                'name'                 => $mobileName,
                'order'                => $mobileSortOrder,
                'image'                => $img($mobileHomeImg),
                'home_image'           => $img($mobileHomeImg),
                'mobile_topbar_order'  => (int) ($c['mobile_topbar_order'] ?? 0),
                'mobile_sidebar_order' => (int) ($c['mobile_sidebar_order'] ?? 0),
                'status'               => $isMobileHomeShow ? 'show' : 'hide',
                'home_show'            => $isMobileHomeShow,
                'shown_on_home'        => $isMobileHomeShow,
                'mobile_home_show'     => $c['mobile_home_show'] ?? 'no',
                'mobile_home_order'    => $mobileHomeOrder,
                'mobile_home_design'   => $c['mobile_home_design'] ?? '',
                'mobile_home_format'   => $c['mobile_home_format'] ?? '4',
                'mobile_home_layout'   => $c['mobile_home_layout'] ?? 'vertical_stack',
            ]);
        }

        return array_merge($base, [
            'name'               => $desktopName,
            'order'              => $desktopSortOrder,
            'image'              => $img($desktopHomeImg),
            'home_image'         => $img($desktopHomeImg),
            'menu_image'         => $img($c['desktop_menu_image'] ?: ($c['image'] ?? '')),
            'desktop_menu_order' => (int) ($c['desktop_menu_order'] ?? 0),
            'status'             => $isDesktopHomeShow ? 'show' : 'hide',
            'home_show'          => $isDesktopHomeShow,
            'shown_on_home'      => $isDesktopHomeShow,
            'desktop_home_show'   => $c['desktop_home_show'] ?? 'no',
            'desktop_home_order'  => $desktopHomeOrder,
            'desktop_home_design' => $c['desktop_home_design'] ?? '',
            'desktop_home_format'         => $c['desktop_home_format'] ?? '3_col',
            'desktop_home_image_position' => $this->imagePosition($c['desktop_home_format'] ?? ''),
        ]);
    }

    private function formatMenuNode(array $c): array {
        $img = fn($path) => $path ? (preg_match('/^https?:\/\//i', $path) ? $path : $this->baseUrl() . ltrim($path, '/')) : null;

        $desktopName = !empty($c['desktop_menu_title']) ? $c['desktop_menu_title'] : $c['name'];
        $mobileName  = !empty($c['mobile_topbar_title']) ? $c['mobile_topbar_title'] : $desktopName;

        $banners = [];
        for ($i = 1; $i <= 3; $i++) {
            $colImg = ($i === 1) ? ($c['desktop_menu_image'] ?? null) : ($c["desktop_menu_image_{$i}"] ?? null);
            $colTitle = $c["desktop_menu_title_{$i}"] ?? null;
            $colUrl = $c["desktop_menu_url_{$i}"] ?? null;
            $colOrder = (int)($c["desktop_menu_order_{$i}"] ?? $i);
            if (!empty($colImg)) {
                $banners[] = [
                    'image' => $img($colImg),
                    'title' => $colTitle ?: $desktopName,
                    'url'   => !empty($colUrl) ? $colUrl : (!empty($c['custom_url']) ? $c['custom_url'] : ('/' . ltrim($c['slug'], '/'))),
                    'order' => $colOrder,
                ];
            }
        }
        usort($banners, fn($a, $b) => $a['order'] <=> $b['order']);

        return [
            'id'            => (int) $c['id'],
            'name'          => $desktopName,
            'category_name' => $c['name'],
            'slug'          => $c['slug'],
            'level'         => (int) $c['level'],
            'display_order' => (int) ($c['display_order'] ?? 0),
            'url'           => !empty($c['custom_url']) ? $c['custom_url'] : ('/' . ltrim($c['slug'], '/')),
            'custom_url'    => $c['custom_url'] ?? null,
            'image'         => $img($c['image'] ?? ''),
            'menu_image'    => $img(!empty($c['desktop_menu_image']) ? $c['desktop_menu_image'] : ($c['image'] ?? '')),
            'desktop_menu_image' => $img($c['desktop_menu_image'] ?? ''),
            'desktop_menu_image_2' => $img($c['desktop_menu_image_2'] ?? null),
            'desktop_menu_image_3' => $img($c['desktop_menu_image_3'] ?? null),
            'showcase_banners'   => $banners,
            'desktop' => [
                'title'               => $desktopName,
                'status'              => $c['desktop_menu_status'] ?? 'show',
                'order'               => (int) (($c['desktop_menu_order'] ?? 0) > 0 ? $c['desktop_menu_order'] : ($c['display_order'] ?? 0)),
                'view_design_enabled' => ($c['desktop_menu_view'] ?? '') === 'yes',
                'design'              => $c['desktop_menu_design'] ?? '',
                'tag'                 => $c['desktop_menu_tag'] ?? '',
                'tag_bg'              => $c['desktop_menu_tag_bg'] ?? '',
                'description'         => $c['desktop_menu_desc'] ?? '',
                'description_status'  => $c['desktop_menu_desc_status'] ?? 'show',
                'image'               => $img($c['image'] ?? ''),
                'menu_image'          => $img(!empty($c['desktop_menu_image']) ? $c['desktop_menu_image'] : ($c['image'] ?? '')),
                'showcase_banners'    => $banners,
                'home_show'           => ($c['desktop_home_show'] ?? 'no') === 'yes',
                'home_design'         => $c['desktop_home_design'] ?? '',
                'home_format'         => $c['desktop_home_format'] ?? '3_col',
                'home_image_position' => $this->imagePosition($c['desktop_home_format'] ?? ''),
                'home_order'          => (int) ($c['desktop_home_order'] ?? 0),
                'home_tag'            => $c['desktop_home_tag'] ?? '',
                'bg_color'            => $c['desktop_bg_color'] ?? '',
                'bg_image'            => $img($c['desktop_bg_image'] ?? ''),
                'home_image'          => $img($c['desktop_image'] ?? ''),
            ],
            'mobile' => [
                'title'               => $mobileName,
                'status'              => $c['mobile_topbar_status'] ?? 'show',
                'order'               => (int) (($c['mobile_topbar_order'] ?? 0) > 0 ? $c['mobile_topbar_order'] : ($c['display_order'] ?? 0)),
                'view_design_enabled' => ($c['mobile_menu_view'] ?? '') === 'yes',
                'design'              => $c['mobile_menu_design'] ?? '',
                'sidebar_status'      => $c['mobile_sidebar_status'] ?? 'yes',
                'sidebar_title'       => !empty($c['mobile_sidebar_title']) ? $c['mobile_sidebar_title'] : $mobileName,
                'sidebar_image'       => $img($c['mobile_sidebar_image'] ?? ''),
                'sidebar_order'       => (int) (($c['mobile_sidebar_order'] ?? 0) > 0 ? $c['mobile_sidebar_order'] : ($c['display_order'] ?? 0)),
                'description'         => $c['mobile_menu_desc'] ?? '',
                'description_status'  => $c['mobile_menu_desc_status'] ?? 'show',
                'image'               => $img($c['image'] ?? ''),
                'home_show'           => ($c['mobile_home_show'] ?? 'no') === 'yes',
                'home_design'         => $c['mobile_home_design'] ?? '',
                'home_format'         => $c['mobile_home_format'] ?? '4',
                'home_layout'         => $c['mobile_home_layout'] ?? 'vertical_stack',
                'home_order'          => (int) ($c['mobile_home_order'] ?? 0),
                'bg_color'            => $c['mobile_bg_color'] ?? '',
                'bg_image'            => $img($c['mobile_bg_image'] ?? ''),
                'home_image'          => $img($c['mobile_image'] ?? ''),
            ],
        ];
    }

    private function ok($data, array $meta = []): void {
        $this->setHeaders();
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data'    => $data,
            'meta'    => array_merge(['timestamp' => date('c')], $meta),
        ]);
        exit;
    }

    private function error(string $message, int $code = 500): void {
        $this->setHeaders();
        http_response_code($code);
        echo json_encode(['success' => false, 'error' => $message]);
        exit;
    }

    private function setHeaders(): void {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Cache-Control, Pragma');
        header('Access-Control-Max-Age: 86400');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    private function imagePosition(string $format): ?string {
        if ($format === 'banner_left' || $format === '2_col_banner_left' || $format === 'left') return 'left';
        if ($format === 'banner_right' || $format === '2_col_banner_right' || $format === 'right') return 'right';
        return null;
    }

    private function baseUrl(): string {
        $proto = BASE_URL;
        return $proto;
    }
}
?>
