<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once(__DIR__ . '/../controllers/HomeLayoutController.php');
require_once(__DIR__ . '/../includes/carousel-helpers.php');
$controller = new HomeLayoutController();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'search_products') {
        $q = trim($_GET['q'] ?? '');
        $db = new Database();
        if (empty($q)) {
            $products = $db->fetchAll(
                "SELECT id, name, sku, product_slug, regular_price, offer_price, price, thumbnail_image 
                 FROM products WHERE status = 'active' ORDER BY id DESC LIMIT 15"
            );
        } else {
            $like = "%{$q}%";
            $isNum = is_numeric($q) ? (int)$q : 0;
            $products = $db->fetchAll(
                "SELECT id, name, sku, product_slug, regular_price, offer_price, price, thumbnail_image 
                 FROM products 
                 WHERE status = 'active' AND (name LIKE ? OR sku LIKE ? OR id = ?) 
                 ORDER BY (name LIKE ?) DESC, id DESC LIMIT 20",
                [$like, $like, $isNum, "{$q}%"]
            );
        }
        echo json_encode(['success' => true, 'data' => $products]);
        exit;
    }

    if ($action === 'get_products_by_ids') {
        $idsStr = trim($_GET['ids'] ?? '');
        $ids = array_filter(array_map('intval', explode(',', $idsStr)));
        if (empty($ids)) {
            echo json_encode(['success' => true, 'data' => []]);
            exit;
        }
        $db = new Database();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $products = $db->fetchAll(
            "SELECT id, name, sku, product_slug, regular_price, offer_price, price, thumbnail_image 
             FROM products WHERE id IN ($placeholders) 
             ORDER BY FIELD(id, " . implode(',', $ids) . ")",
            $ids
        );
        echo json_encode(['success' => true, 'data' => $products]);
        exit;
    }

    if ($action === 'get_home_categories') {
        $device = $_GET['device'] ?? 'all'; // 'desktop', 'mobile', or 'all'
        $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
        $db = new Database();
        
        $where = "status = 'active' AND (page_target IN ('home_page', 'both') OR page_target IS NULL)";
        $params = [];

        if ($categoryId > 0) {
            $where .= " AND id = ?";
            $params[] = $categoryId;
        }

        if ($device === 'desktop') {
            $where .= " AND desktop_home_show = 'yes'";
            $orderBy = "desktop_home_order ASC, display_order ASC, id ASC";
        } elseif ($device === 'mobile') {
            $where .= " AND mobile_home_show = 'yes'";
            $orderBy = "mobile_home_order ASC, display_order ASC, id ASC";
        } else {
            $where .= " AND (desktop_home_show = 'yes' OR mobile_home_show = 'yes')";
            $orderBy = "desktop_home_order ASC, mobile_home_order ASC, id ASC";
        }
        
        $categories = $db->fetchAll(
            "SELECT id, name, slug, level, parent_id, additional_parent_ids, page_target,
                    desktop_home_show, desktop_home_design, desktop_home_order, desktop_home_tag,
                    desktop_bg_color, desktop_bg_image, desktop_image,
                    mobile_topbar_status, mobile_topbar_order, mobile_sidebar_status, mobile_sidebar_order,
                    mobile_home_show, mobile_home_design, mobile_home_format, mobile_home_order,
                    mobile_bg_color, mobile_bg_image, mobile_image,
                    home_featured_product_ids, description, image
             FROM categories 
             WHERE $where 
             ORDER BY $orderBy",
            $params
        );
        
        // Enrich each category with featured products and direct subcategories
        foreach ($categories as &$cat) {
            $productIdsStr = trim($cat['home_featured_product_ids'] ?? '');
            $cat['featured_products'] = [];
            if (!empty($productIdsStr)) {
                $pids = array_filter(array_map('intval', explode(',', $productIdsStr)));
                if (!empty($pids)) {
                    $placeholders = implode(',', array_fill(0, count($pids), '?'));
                    $cat['featured_products'] = $db->fetchAll(
                        "SELECT id, name, sku, regular_price, offer_price, price, thumbnail_image, product_slug 
                         FROM products 
                         WHERE status = 'active' AND id IN ($placeholders) 
                         ORDER BY FIELD(id, " . implode(',', $pids) . ")",
                        $pids
                    );
                }
            }

            // Fetch subcategories for pills/tabs if level 1
            if ((int)$cat['level'] === 1) {
                $catId = (int)$cat['id'];
                $cat['subcategories'] = $db->fetchAll(
                    "SELECT id, name, slug, image, desktop_menu_tag 
                     FROM categories 
                     WHERE status = 'active' AND (parent_id = ? OR FIND_IN_SET(?, additional_parent_ids))
                     ORDER BY display_order ASC, name ASC LIMIT 10",
                    [$catId, (string)$catId]
                );
            } else {
                $cat['subcategories'] = [];
            }
        }
        unset($cat);
        
        echo json_encode(['success' => true, 'data' => $categories]);
        exit;
    }

    if ($action === 'get_home_services') {
        $db = new Database();
        $services = $db->fetchAll(
            "SELECT id, title, description, icon, image, button_text, button_url, background_color, text_color, order_number 
             FROM home_services 
             WHERE status = 'active' 
             ORDER BY order_number ASC, id ASC"
        );
        echo json_encode(['success' => true, 'data' => $services]);
        exit;
    }

    // Helper to resolve page visibility across target_page & other_pages_display
    $buildPageCondition = function(string $reqPage, string $tablePrefix = '') {
        $p = $tablePrefix ? "{$tablePrefix}." : '';
        $safePage = strtolower(trim($reqPage));
        if (empty($safePage) || $safePage === 'all') {
            return '1=1';
        }
        if ($safePage === 'home' || $safePage === 'home_page') {
            return "({$p}target_page = 'home' OR {$p}target_page = 'both' OR {$p}target_page IS NULL OR {$p}target_page = '' OR {$p}page_target = 'home_page' OR {$p}page_target = 'both')";
        }
        // Strict allowlist sanitization to prevent SQL injection
        $safePage = preg_replace('/[^a-z0-9_-]/', '', $safePage);
        if ($safePage === '') {
            return '1=0';
        }
        $colMap = [
            'category'           => 'show_on_category',
            'product'            => 'show_on_product',
            'product_detail'     => 'show_on_product_detail',
            'franchise'          => 'show_on_franchise',
            'affiliate_program'  => 'show_on_affiliate',
            'career'             => 'show_on_career',
            'business_solutions' => 'show_on_business_solutions',
            'advertising'        => 'show_on_advertising',
            'about_us'           => 'show_on_about_us',
            'user_dashboard'     => 'show_on_user_dashboard',
            'dashboard'          => 'show_on_user_dashboard',
        ];
        $col = $colMap[$safePage] ?? '';
        if ($col) {
            return "({$p}target_page = '{$safePage}' OR {$p}target_page = 'both' OR {$p}{$col} = 'yes' OR {$p}other_pages_display LIKE '%{$safePage}%')";
        }
        return "({$p}target_page = '{$safePage}' OR {$p}target_page = 'both' OR {$p}other_pages_display LIKE '%{$safePage}%')";
    };

    if ($action === 'get_carousels') {
        $device = $_GET['device'] ?? 'all';
        $carouselType = $_GET['type'] ?? '';
        $reqPage = $_GET['page'] ?? ($_GET['page_target'] ?? 'all');
        $db = new Database();

        $where = "c.status = 'active'";
        $params = [];

        if ($reqPage !== 'all') {
            $where .= " AND " . $buildPageCondition($reqPage, 'c');
        }

        if (!empty($carouselType)) {
            $where .= " AND c.carousel_type = ?";
            $params[] = $carouselType;
        }

        if ($device === 'mobile') {
            $where .= " AND c.mobile_status = 'active'";
            $orderBy = "c.mobile_sort_order ASC, c.id DESC";
        } elseif ($device === 'desktop') {
            $where .= " AND c.desktop_status = 'active'";
            $orderBy = "c.desktop_sort_order ASC, c.id DESC";
        } else {
            $orderBy = "c.desktop_sort_order ASC, c.mobile_sort_order ASC, c.id DESC";
        }

        $carousels = $db->fetchAll(
            "SELECT c.*,
                    cat.name as category_name, cat.slug as category_slug,
                    mcat.name as mobile_category_name, mcat.slug as mobile_category_slug
             FROM carousels c
             LEFT JOIN categories cat ON c.desktop_home_category_id = cat.id
             LEFT JOIN categories mcat ON c.mobile_home_category_id = mcat.id
             WHERE $where
             ORDER BY $orderBy",
            $params
        );
        // Filter by home_show flag when fetching home page carousels
        if ($reqPage === 'home' || $reqPage === 'home_page') {
            $carousels = array_values(array_filter($carousels, function($row) use ($device) {
                if ($device === 'mobile') return ($row['mobile_home_show'] ?? 'yes') === 'yes';
                if ($device === 'desktop') return ($row['desktop_home_show'] ?? 'yes') === 'yes';
                return true;
            }));
        }
        // Enrich each carousel with live items (products or categories) using shared helper
        $resolveDevice = ($device === 'mobile') ? 'mobile' : 'desktop';
        foreach ($carousels as &$cRow) {
            $cRow = enrichCustomCarouselPayload($db, $cRow, $resolveDevice);
        }
        unset($cRow);
        echo json_encode(['success' => true, 'data' => $carousels]);
        exit;
    }

    if ($action === 'get_banners') {
        $device = $_GET['device'] ?? 'desktop';
        $reqPage = $_GET['page'] ?? ($_GET['page_target'] ?? 'all');
        $subtype = $_GET['subtype'] ?? '';
        $db = new Database();

        $where = "status = 'active'";
        $params = [];

        if ($reqPage !== 'all') {
            $where .= " AND " . $buildPageCondition($reqPage);
        }

        if (!empty($subtype)) {
            $where .= " AND banner_subtype = ?";
            $params[] = $subtype;
        }

        if ($device === 'mobile') {
            $where .= " AND (mobile_status = 'active' OR mobile_same_design = 'yes')";
            $orderBy = "mobile_sort_order ASC, display_order ASC, id ASC";
        } else {
            $where .= " AND desktop_status = 'active'";
            $orderBy = "desktop_sort_order ASC, display_order ASC, id ASC";
        }

        $banners = $db->fetchAll(
            "SELECT * FROM banners WHERE $where 
             AND (start_date IS NULL OR start_date <= CURDATE())
             AND (end_date IS NULL OR end_date >= CURDATE())
             ORDER BY $orderBy",
            $params
        );
        echo json_encode(['success' => true, 'data' => $banners]);
        exit;
    }

    if ($action === 'get_banner_carousels') {
        $device = $_GET['device'] ?? 'desktop';
        $subtype = $_GET['type'] ?? '';
        $reqPage = $_GET['page'] ?? 'all';
        $db = new Database();

        $where = "status = 'active'";
        $params = [];

        if (!empty($subtype)) {
            $where .= " AND slider_subtype = ?";
            $params[] = $subtype;
        }

        if ($device === 'mobile') {
            $where .= " AND mobile_status = 'active'";
            $orderBy = "mobile_sort_order ASC, id DESC";
        } else {
            $where .= " AND desktop_status = 'active'";
            $orderBy = "desktop_sort_order ASC, id DESC";
        }

        if ($reqPage !== 'all') {
            $where .= " AND " . $buildPageCondition($reqPage);
        }

        $carousels = $db->fetchAll(
            "SELECT * FROM banner_carousels WHERE $where 
             AND (desktop_start_date IS NULL OR desktop_start_date <= CURDATE())
             AND (desktop_end_date IS NULL OR desktop_end_date >= CURDATE())
             ORDER BY $orderBy",
            $params
        );
        echo json_encode(['success' => true, 'data' => $carousels]);
        exit;
    }

    if ($action === 'get_home_products') {
        $carouselId = (int)($_GET['carousel_id'] ?? 0);
        $db = new Database();
        $where = "hp.status = 'active' AND p.status = 'active'";
        $params = [];
        if ($carouselId > 0) {
            $where .= " AND (hp.home_carousel_id = ? OR hp.desktop_home_carousel_id = ?)";
            $params = [$carouselId, $carouselId];
        }
        $products = $db->fetchAll(
            "SELECT hp.*, p.name, p.product_slug as slug, p.price, p.offer_price, p.regular_price, p.thumbnail_image, p.sku 
             FROM home_products hp 
             JOIN products p ON hp.product_id = p.id 
             WHERE $where 
             ORDER BY hp.sort_order ASC, hp.id DESC",
            $params
        );
        echo json_encode(['success' => true, 'data' => $products]);
        exit;
    }

    if ($action === 'get_live_orders') {
        $db = new Database();
        $orders = $db->fetchAll(
            "SELECT o.id, o.customer_name, o.created_at, p.id as product_id, p.name as product_name, p.product_slug as slug, p.thumbnail_image, p.price, p.offer_price
             FROM order_items oi
             JOIN orders o ON oi.order_id = o.id
             JOIN products p ON oi.product_id = p.id
             WHERE p.status = 'active'
             ORDER BY o.id DESC LIMIT 15"
        );
        $cities = ['New Delhi', 'Mumbai', 'Bengaluru', 'Pune', 'Hyderabad', 'Chennai', 'Kolkata', 'Ahmedabad', 'Jaipur', 'Chandigarh', 'Gurugram', 'Noida'];
        $firstNames = ['Rahul', 'Pooja', 'Aman', 'Sneha', 'Vikram', 'Ananya', 'Rohan', 'Kavita', 'Aditya', 'Ritu', 'Manish', 'Neha'];
        $timeDeltas = [2, 4, 7, 11, 15, 22, 31, 45, 58, 75];

        $results = [];
        if (empty($orders)) {
            $prods = $db->fetchAll("SELECT id as product_id, name as product_name, product_slug as slug, thumbnail_image, price, offer_price FROM products WHERE status = 'active' ORDER BY id DESC LIMIT 12");
            foreach ($prods as $idx => $p) {
                $city = $cities[$idx % count($cities)];
                $name = $firstNames[$idx % count($firstNames)];
                $mins = $timeDeltas[$idx % count($timeDeltas)];
                $results[] = [
                    'id' => $idx + 1,
                    'customer_name' => $name,
                    'city' => $city,
                    'product_id' => $p['product_id'],
                    'product_name' => $p['product_name'],
                    'product_slug' => $p['slug'],
                    'thumbnail_image' => $p['thumbnail_image'],
                    'price' => $p['offer_price'] ?: $p['price'],
                    'time_ago' => $mins . ' minutes ago'
                ];
            }
        } else {
            foreach ($orders as $idx => $o) {
                $city = $cities[$idx % count($cities)];
                $rawName = trim($o['customer_name'] ?? '');
                $nameParts = explode(' ', $rawName);
                $name = !empty($nameParts[0]) ? $nameParts[0] : $firstNames[$idx % count($firstNames)];
                $mins = $timeDeltas[$idx % count($timeDeltas)];
                $results[] = [
                    'id' => $o['id'],
                    'customer_name' => $name,
                    'city' => $city,
                    'product_id' => $o['product_id'],
                    'product_name' => $o['product_name'],
                    'product_slug' => $o['slug'],
                    'thumbnail_image' => $o['thumbnail_image'],
                    'price' => $o['offer_price'] ?: $o['price'],
                    'time_ago' => $mins . ' minutes ago'
                ];
            }
        }
        echo json_encode(['success' => true, 'data' => $results]);
        exit;
    }

    if ($action === 'search_reviews') {
        $q = trim($_GET['q'] ?? '');
        $db = new Database();
        if (empty($q)) {
            $reviews = $db->fetchAll(
                "SELECT r.id, r.customer_name, r.rating, r.title, r.comment, r.occasion, r.city, r.created_at,
                        p.name as product_name, p.thumbnail_image as product_image
                 FROM product_reviews r
                 LEFT JOIN products p ON r.product_id = p.id
                 WHERE r.status = 'approved'
                 ORDER BY r.rating DESC, r.created_at DESC LIMIT 20"
            );
        } else {
            $like = "%{$q}%";
            $isNum = is_numeric($q) ? (int)$q : 0;
            $reviews = $db->fetchAll(
                "SELECT r.id, r.customer_name, r.rating, r.title, r.comment, r.occasion, r.city, r.created_at,
                        p.name as product_name, p.thumbnail_image as product_image
                 FROM product_reviews r
                 LEFT JOIN products p ON r.product_id = p.id
                 WHERE r.status = 'approved' AND (r.customer_name LIKE ? OR r.comment LIKE ? OR r.title LIKE ? OR r.occasion LIKE ? OR p.name LIKE ? OR r.id = ?)
                 ORDER BY (r.customer_name LIKE ?) DESC, r.rating DESC, r.id DESC LIMIT 25",
                [$like, $like, $like, $like, $like, $isNum, "{$q}%"]
            );
        }
        echo json_encode(['success' => true, 'data' => $reviews]);
        exit;
    }

    if ($action === 'get_reviews_by_ids') {
        $idsStr = trim($_GET['ids'] ?? '');
        $ids = array_filter(array_map('intval', explode(',', $idsStr)));
        if (empty($ids)) {
            echo json_encode(['success' => true, 'data' => []]);
            exit;
        }
        $db = new Database();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $reviews = $db->fetchAll(
            "SELECT r.id, r.customer_name, r.rating, r.title, r.comment, r.occasion, r.city, r.created_at,
                    p.name as product_name, p.thumbnail_image as product_image
             FROM product_reviews r
             LEFT JOIN products p ON r.product_id = p.id
             WHERE r.id IN ($placeholders)
             ORDER BY FIELD(r.id, " . implode(',', $ids) . ")",
            $ids
        );
        echo json_encode(['success' => true, 'data' => $reviews]);
        exit;
    }

    if ($action === 'get_category_config') {
        $catId = (int)($_GET['category_id'] ?? 0);
        if ($catId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid category_id']);
            exit;
        }
        $db = new Database();
        $cat = $db->fetch(
            "SELECT id, name, slug, level, image, desktop_home_show, desktop_home_design, desktop_home_format,
                    desktop_home_order, desktop_home_tag, desktop_bg_color, desktop_bg_image, desktop_image,
                    mobile_home_show, mobile_home_design, mobile_home_format, mobile_home_layout,
                    mobile_home_order, mobile_bg_color, mobile_bg_image, mobile_image
             FROM categories WHERE id = ? LIMIT 1",
            [$catId]
        );
        echo json_encode($cat ? ['success' => true, 'data' => $cat] : ['success' => false, 'error' => 'Category not found']);
        exit;
    }

    if ($action === 'get_subcategories') {
        $parentId = (int)($_GET['parent_id'] ?? 0);
        $idsStr = trim($_GET['ids'] ?? '');
        $db = new Database();

        if (!empty($idsStr)) {
            $ids = array_filter(array_map('intval', explode(',', $idsStr)));
            if (!empty($ids)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $subs = $db->fetchAll(
                    "SELECT id, name, slug, COALESCE(NULLIF(desktop_image, ''), NULLIF(mobile_image, ''), NULLIF(mobile_sidebar_image, ''), NULLIF(image, ''), '') as image_url, parent_id, level 
                     FROM categories 
                     WHERE id IN ($placeholders) AND status = 'active' 
                     ORDER BY FIELD(id, " . implode(',', $ids) . ")",
                    $ids
                );
                echo json_encode(['success' => true, 'data' => $subs]);
                exit;
            }
        }

        if ($parentId > 0) {
            $subs = $db->fetchAll(
                "SELECT id, name, slug, COALESCE(NULLIF(desktop_image, ''), NULLIF(mobile_image, ''), NULLIF(mobile_sidebar_image, ''), NULLIF(image, ''), '') as image_url, parent_id, level 
                 FROM categories 
                 WHERE parent_id = ? AND status = 'active' 
                 ORDER BY name ASC",
                [$parentId]
            );
            if (!empty($subs)) {
                $childIds = array_column($subs, 'id');
                $placeholders = implode(',', array_fill(0, count($childIds), '?'));
                $subSubs = $db->fetchAll(
                    "SELECT id, name, slug, COALESCE(NULLIF(desktop_image, ''), NULLIF(mobile_image, ''), NULLIF(mobile_sidebar_image, ''), NULLIF(image, ''), '') as image_url, parent_id, level 
                     FROM categories 
                     WHERE parent_id IN ($placeholders) AND status = 'active' 
                     ORDER BY name ASC",
                    $childIds
                );
                if (!empty($subSubs)) {
                    $subs = array_merge($subs, $subSubs);
                }
            }
        } else {
            $subs = $db->fetchAll(
                "SELECT id, name, slug, COALESCE(NULLIF(desktop_image, ''), NULLIF(mobile_image, ''), NULLIF(mobile_sidebar_image, ''), NULLIF(image, ''), '') as image_url, parent_id, level 
                 FROM categories 
                 WHERE level >= 2 AND status = 'active' 
                 ORDER BY name ASC"
            );
        }
        echo json_encode(['success' => true, 'data' => $subs]);
        exit;
    }

    $target = $_GET['target'] ?? 'desktop';
    if (!in_array($target, ['desktop', 'mobile'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid target.']);
        exit;
    }

    // For public frontend API, only fetch active sections
    $db = new Database();
    $layoutModel = new HomeLayoutModel();
    $sections = $layoutModel->getActiveSections($target);

    // Helper functions for reviews formatting
    $timeAgoHelper = function($datetime) {
        $timestamp = is_numeric($datetime) ? (int)$datetime : strtotime($datetime);
        if (!$timestamp) return 'Recently';
        $diff = time() - $timestamp;
        if ($diff < 60) return 'Just now';
        if ($diff < 3600) return round($diff / 60) . ' mins ago';
        if ($diff < 86400) return round($diff / 3600) . ' hours ago';
        if ($diff < 604800) return round($diff / 86400) . ' days ago';
        if ($diff < 2592000) return round($diff / 604800) . ' weeks ago';
        return round($diff / 2592000) . ' months ago';
    };

    $initialsHelper = function($name) {
        $clean = trim(preg_replace('/[^a-zA-Z0-9\s]/', '', $name ?? ''));
        if (empty($clean)) return 'PM';
        $parts = preg_split('/\s+/', $clean);
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1));
        }
        return strtoupper(substr($parts[0], 0, 2));
    };

    // Fetch banners and dynamic content for sections
    $bannerModel = new BannerModel();
    foreach ($sections as &$section) {
        if ($section['section_key'] === 'home_hero' || $section['section_key'] === 'mobile_hero_slider') {
            $heroSliders = $db->fetchAll(
                "SELECT id, title, '' as description,
                        desktop_image as large, mobile_image as small,
                        desktop_image as image_url_desktop, mobile_image as image_url_mobile,
                        desktop_url as target, mobile_url,
                        desktop_sort_order as display_order, auto_play_speed, desktop_design, mobile_design
                 FROM sliders
                 WHERE slider_type = 'main' AND status = 'active'
                   AND (start_date IS NULL OR start_date <= CURDATE())
                   AND (end_date IS NULL OR end_date >= CURDATE())
                 ORDER BY desktop_sort_order ASC, id ASC"
            );
            $section['banners'] = $heroSliders;
        } elseif ($section['section_type'] === 'small_banner_carousel' || $section['section_type'] === 'small_banner_slider' || $section['section_type'] === 'small_height_carousel' || strpos($section['section_key'], 'small_banner') !== false) {
            $secKey = $section['section_key'];
            $allSmallSliders = $db->fetchAll(
                "SELECT id, title, '' as description,
                        desktop_image as large, mobile_image as small,
                        desktop_image as image_url_desktop, mobile_image as image_url_mobile,
                        desktop_url as target, mobile_url,
                        desktop_sort_order as display_order, auto_play_speed, desktop_design, mobile_design,
                        desktop_status, mobile_status, target_section, placement_rules
                 FROM sliders
                 WHERE slider_type = 'small' AND status = 'active'
                   AND (start_date IS NULL OR start_date <= CURDATE())
                   AND (end_date IS NULL OR end_date >= CURDATE())
                 ORDER BY desktop_sort_order ASC, id ASC"
            );

            // Filter sliders specifically assigned to this section key
            $matchedSliders = array_filter($allSmallSliders, function($sl) use ($secKey) {
                $target = $sl['target_section'] ?? '';
                $rules = $sl['placement_rules'] ?? '';
                if ($target === $secKey || stripos($target, $secKey) !== false || stripos($rules, $secKey) !== false) {
                    return true;
                }
                return false;
            });

            // If no custom slider is bound to this copy key, fallback to default small sliders
            if (empty($matchedSliders)) {
                $matchedSliders = array_filter($allSmallSliders, function($sl) {
                    $target = $sl['target_section'] ?? '';
                    return empty($target) || $target === 'small_banner_slider' || $target === 'home_hero';
                });
            }

            $section['banners'] = array_values($matchedSliders);
        } elseif (in_array($section['section_type'], ['slider', 'banner', 'banner_category_slider', 'one_and_half_carousel', 'peeking_slider', 'small_banner_carousel', 'small_banner_slider', 'small_height_carousel'])) {
            $sectionDbRow = $db->fetch(
                "SELECT id FROM banner_sections WHERE section_key = ? LIMIT 1",
                [$section['section_key']]
            );
            if ($sectionDbRow) {
                // Return formatted banner objects
                $banners = $bannerModel->getBannersBySection((int)$sectionDbRow['id']);
                $formattedBanners = [];
                foreach ($banners as $b) {
                    $formattedBanners[] = [
                        'id' => (int)$b['id'],
                        'title' => $b['title'],
                        'description' => $b['description'],
                        'large' => $b['image_url_desktop'],
                        'small' => $b['image_url_mobile'],
                        'target' => $b['target_url'],
                        'display_order' => (int)$b['display_order']
                    ];
                }
                $section['banners'] = $formattedBanners;
            } else {
                $section['banners'] = [];
            }
        } elseif (in_array($section['section_type'], ['customer_reviews', 'reviews', 'customer_review_carousel'])) {
            // Load reviews for customer reviews section
            $reviewLimit = !empty($section['product_limit']) ? (int)$section['product_limit'] : 5;
            $customIds = array_filter(array_map('intval', explode(',', $section['product_ids'] ?? '')));
            
            $loadedReviews = [];
            if (!empty($customIds)) {
                $placeholders = implode(',', array_fill(0, count($customIds), '?'));
                $loadedReviews = $db->fetchAll(
                    "SELECT r.id, r.customer_name, r.rating, r.title, r.comment, r.occasion, r.city, r.created_at,
                            p.name as product_name, p.thumbnail_image as product_image
                     FROM product_reviews r
                     LEFT JOIN products p ON r.product_id = p.id
                     WHERE r.status = 'approved' AND r.id IN ($placeholders)
                     ORDER BY FIELD(r.id, " . implode(',', $customIds) . ")",
                    $customIds
                );
            }
            
            // Fallback to top 4-5 rated reviews if no handpicked reviews or empty result
            if (empty($loadedReviews)) {
                $loadedReviews = $db->fetchAll(
                    "SELECT r.id, r.customer_name, r.rating, r.title, r.comment, r.occasion, r.city, r.created_at,
                            p.name as product_name, p.thumbnail_image as product_image
                     FROM product_reviews r
                     LEFT JOIN products p ON r.product_id = p.id
                     WHERE r.status = 'approved' AND r.rating >= 4
                     ORDER BY r.rating DESC, r.created_at DESC
                     LIMIT " . (int)$reviewLimit
                );
            }

            foreach ($loadedReviews as &$rev) {
                $rev['initials'] = $initialsHelper($rev['customer_name']);
                $rev['time_ago'] = $timeAgoHelper($rev['created_at']);
                $rev['rating'] = (float)($rev['rating'] ?? 5);
                $rev['occasion'] = $rev['occasion'] ?: 'Personalized';
                $rev['city'] = $rev['city'] ?: 'Delhi';
            }

            $section['reviews'] = $loadedReviews;
            $section['banners'] = [];
        } elseif ($section['section_type'] === 'category_home_section' && !empty($section['category_ids'])) {
            $catId = (int)explode(',', (string)$section['category_ids'])[0];
            $catRow = $catId > 0 ? $db->fetch("SELECT * FROM categories WHERE id = ? LIMIT 1", [$catId]) : null;
            if ($catRow) {
                $level = (int)($catRow['level'] ?? 1);
                $limit = max(1, (int)($section['product_limit'] ?? 8));
                $isMob = ($target === 'mobile');
                $design = $isMob ? ($catRow['mobile_home_design'] ?? '') : ($catRow['desktop_home_design'] ?? '');
                $format = $isMob ? ($catRow['mobile_home_format'] ?? '4') : ($catRow['desktop_home_format'] ?? '3_col');
                $layout = $isMob ? ($catRow['mobile_home_layout'] ?? 'vertical_stack') : null;
                $rawImg = $isMob ? ($catRow['mobile_image'] ?? '') : ($catRow['desktop_image'] ?? '');
                $rawBgImg = $isMob ? ($catRow['mobile_bg_image'] ?? '') : ($catRow['desktop_bg_image'] ?? '');
                $imgUrl = $rawImg ? (preg_match('/^https?:\/\//i', $rawImg) ? $rawImg : (BASE_URL . ltrim($rawImg, '/'))) : null;
                $bgImgUrl = $rawBgImg ? (preg_match('/^https?:\/\//i', $rawBgImg) ? $rawBgImg : (BASE_URL . ltrim($rawBgImg, '/'))) : null;

                $imgPos = null;
                if ($isMob) {
                    if ($layout === 'banner_top' || $layout === 'vertical_banner_top') $imgPos = 'top';
                    elseif ($layout === 'banner_bottom' || $layout === 'vertical_banner_bottom') $imgPos = 'bottom';
                } else {
                    if ($format === 'banner_left' || $format === '2_col_banner_left' || $format === 'left') $imgPos = 'left';
                    elseif ($format === 'banner_right' || $format === '2_col_banner_right' || $format === 'right') $imgPos = 'right';
                }

                // Auto-populate child items: Main -> Sub-Cats | Sub -> Sub-Sub | Sub-Sub -> Products
                if ($level === 1) {
                    $innerType = 'subcategories';
                    $items = $db->fetchAll(
                        "SELECT id, name, slug, image, desktop_image, mobile_image, desktop_home_tag AS tag, display_order
                         FROM categories
                         WHERE level = 2 AND status = 'active'
                           AND (parent_id = ? OR FIND_IN_SET(?, COALESCE(additional_parent_ids, '')))
                         ORDER BY display_order ASC, id ASC LIMIT $limit",
                        [$catId, $catId]
                    );
                    foreach ($items as &$it) {
                        $pick = $isMob
                            ? ($it['mobile_image'] ?: ($it['image'] ?: $it['desktop_image']))
                            : ($it['desktop_image'] ?: ($it['image'] ?: $it['mobile_image']));
                        $it['item_type'] = 'category';
                        $it['url'] = '/' . ltrim($it['slug'], '/');
                        $it['offer_label'] = $it['tag'] ?: '';
                        $it['image'] = $pick ? (preg_match('/^https?:\/\//i', $pick) ? $pick : (BASE_URL . ltrim($pick, '/'))) : null;
                    }
                    unset($it);
                } elseif ($level === 2) {
                    $innerType = 'subsubcategories';
                    $items = $db->fetchAll(
                        "SELECT id, name, slug, image, desktop_image, mobile_image, desktop_home_tag AS tag, display_order
                         FROM categories
                         WHERE level = 3 AND status = 'active'
                           AND (parent_id = ? OR FIND_IN_SET(?, COALESCE(additional_parent_ids, '')))
                         ORDER BY display_order ASC, id ASC LIMIT $limit",
                        [$catId, $catId]
                    );
                    foreach ($items as &$it) {
                        $pick = $isMob
                            ? ($it['mobile_image'] ?: ($it['image'] ?: $it['desktop_image']))
                            : ($it['desktop_image'] ?: ($it['image'] ?: $it['mobile_image']));
                        $it['item_type'] = 'category';
                        $it['url'] = '/' . ltrim($it['slug'], '/');
                        $it['offer_label'] = $it['tag'] ?: '';
                        $it['image'] = $pick ? (preg_match('/^https?:\/\//i', $pick) ? $pick : (BASE_URL . ltrim($pick, '/'))) : null;
                    }
                    unset($it);
                } else {
                    $innerType = 'products';
                    $items = $db->fetchAll(
                        "SELECT DISTINCT p.id, p.name, p.product_slug AS slug, p.thumbnail_image AS image,
                                p.price, p.discount_price, p.regular_price, p.offer_price,
                                p.enable_customizer, p.show_customization_label, p.sort_order
                         FROM products p
                         LEFT JOIN product_categories pc ON pc.product_id = p.id
                         WHERE p.status = 'active'
                           AND (
                               p.sub_sub_category_id = ?
                               OR FIND_IN_SET(?, COALESCE(p.additional_sub_sub_category_ids, ''))
                               OR p.category_id = ?
                               OR pc.category_id = ?
                           )
                         ORDER BY p.sort_order ASC, p.id DESC LIMIT $limit",
                        [$catId, $catId, $catId, $catId]
                    );
                    foreach ($items as &$it) {
                        $reg  = (float)($it['regular_price'] ?? 0);
                        $sale = (float)($it['offer_price'] ?: ($it['discount_price'] ?: ($it['price'] ?? 0)));
                        $pct  = ($reg > 0 && $sale > 0 && $sale < $reg) ? (int)round((($reg - $sale) / $reg) * 100) : 0;
                        $it['item_type']        = 'product';
                        $it['url']              = '/product/' . ($it['slug'] ?: $it['id']);
                        $it['price']            = $sale;
                        $it['regular_price']    = $reg;
                        $it['discount_percent'] = $pct;
                        $it['offer_label']      = $pct > 0 ? ($pct . '% Off') : 'Top Offer';
                        $it['customizable']     = ((int)($it['enable_customizer'] ?? 0) === 1 || (int)($it['show_customization_label'] ?? 0) === 1);
                        if (!empty($it['image']) && !preg_match('/^https?:\/\//i', $it['image'])) {
                            $it['image'] = BASE_URL . ltrim($it['image'], '/');
                        }
                    }
                    unset($it);
                }

                $section['category_layout'] = [
                    'category_id'        => $catId,
                    'name'               => $catRow['name'],
                    'slug'               => $catRow['slug'],
                    'url'                => '/' . ltrim($catRow['slug'], '/'),
                    'level'              => $level,
                    'inner_content_type' => $innerType,
                    'design'             => $design,
                    'format'             => $format,
                    'layout'             => $layout,
                    'image_position'     => $imgPos,
                    'image'              => $imgUrl,
                    'bg_color'           => $isMob ? ($catRow['mobile_bg_color'] ?? '') : ($catRow['desktop_bg_color'] ?? ''),
                    'bg_image'           => $bgImgUrl,
                    'slogan'             => $isMob ? '' : ($catRow['desktop_home_tag'] ?? ''),
                    'items'              => $items,
                ];
            }
            $section['banners'] = [];
        } elseif ($section['section_type'] === 'custom_carousel') {
            $cId = 0;
            if (preg_match('/custom_carousel_(?:desktop|mobile)_(\d+)$/', $section['section_key'] ?? '', $m)) {
                $cId = (int)$m[1];
            }
            $cRow = $cId > 0
                ? $db->fetch(
                    "SELECT c.*,
                            cat.name as category_name, cat.slug as category_slug,
                            mcat.name as mobile_category_name, mcat.slug as mobile_category_slug
                     FROM carousels c
                     LEFT JOIN categories cat ON c.desktop_home_category_id = cat.id
                     LEFT JOIN categories mcat ON c.mobile_home_category_id = mcat.id
                     WHERE c.id = ? AND c.status = 'active' LIMIT 1",
                    [$cId]
                )
                : null;
            if ($cRow) {
                $section['carousel_data'] = enrichCustomCarouselPayload($db, $cRow, $target);
                if (empty($section['view_all_url']) && !empty($section['carousel_data']['view_all_url'])) {
                    $section['view_all_url'] = $section['carousel_data']['view_all_url'];
                }
            }
            $section['banners'] = [];
        } else {
            $section['banners'] = [];
        }

        // Enrich category_mosaic, featured_grid, compact_grid & compact_category_grid with live DB items & bg_color
        if (in_array($section['section_type'], ['category_mosaic', 'featured_grid', 'compact_grid', 'compact_category_grid'], true)) {
            $bgRaw = trim((string)($section['background_image_url'] ?? ''));
            if ($bgRaw !== '' && (str_starts_with($bgRaw, '#') || str_starts_with(strtolower($bgRaw), 'rgb'))) {
                $section['bg_color'] = $bgRaw;
            }
            $isMob = ($target === 'mobile');
            $subIdsList = array_values(array_filter(array_map('intval', explode(',', (string)($section['sub_category_ids'] ?? '')))));
            $parentCatId = (int)explode(',', (string)($section['category_ids'] ?? ''))[0];
            $catItems = [];
            if (!empty($subIdsList)) {
                $ph = implode(',', array_fill(0, count($subIdsList), '?'));
                $catItems = $db->fetchAll(
                    "SELECT id, name, slug, image, desktop_image, mobile_image, desktop_home_tag AS tag, level, parent_id
                     FROM categories WHERE id IN ($ph) AND status = 'active'
                     ORDER BY FIELD(id, " . implode(',', $subIdsList) . ")",
                    $subIdsList
                );
            } elseif ($parentCatId > 0) {
                $catItems = $db->fetchAll(
                    "SELECT id, name, slug, image, desktop_image, mobile_image, desktop_home_tag AS tag, level, parent_id
                     FROM categories WHERE parent_id = ? AND status = 'active'
                     ORDER BY display_order ASC, id ASC LIMIT " . max(1, (int)($section['product_limit'] ?? 8)),
                    [$parentCatId]
                );
            }
            foreach ($catItems as &$ci) {
                $pick = $isMob
                    ? ($ci['mobile_image'] ?: ($ci['image'] ?: $ci['desktop_image']))
                    : ($ci['desktop_image'] ?: ($ci['image'] ?: $ci['mobile_image']));
                $ci['image_url'] = $pick ? (preg_match('/^https?:\/\//i', $pick) ? $pick : (BASE_URL . ltrim($pick, '/'))) : null;
                $ci['url'] = '/' . ltrim($ci['slug'], '/');
                $ci['offer'] = $ci['tag'] ?: ($section['badge_text'] ?: 'Min. 30% off');
            }
            unset($ci);
            $section['category_items'] = $catItems;
            if ($parentCatId > 0) {
                $catCfg = $db->fetch(
                    "SELECT id, name, slug, level, image, desktop_home_design, desktop_home_format, desktop_home_tag,
                            desktop_bg_color, desktop_bg_image, desktop_image,
                            mobile_home_design, mobile_home_format, mobile_home_layout,
                            mobile_bg_color, mobile_bg_image, mobile_image
                     FROM categories WHERE id = ? LIMIT 1",
                    [$parentCatId]
                );
                if ($catCfg) {
                    $section['category_config'] = $catCfg;
                    if (empty($section['bg_color'])) {
                        $catBg = $isMob ? ($catCfg['mobile_bg_color'] ?? '') : ($catCfg['desktop_bg_color'] ?? '');
                        if (!empty($catBg)) $section['bg_color'] = $catBg;
                    }
                }
            }
        }

        // Attach SEO-friendly category slug & view_all_url for sections referencing categories
        if (!empty($section['category_ids']) && empty($section['category_slug'])) {
            $primaryCatId = (int)explode(',', (string)$section['category_ids'])[0];
            if ($primaryCatId > 0) {
                $catMeta = $db->fetch(
                    "SELECT id, name, slug FROM categories WHERE id = ? LIMIT 1",
                    [$primaryCatId]
                );
                if ($catMeta && !empty($catMeta['slug'])) {
                    $section['category_slug'] = $catMeta['slug'];
                    $section['category_name'] = $catMeta['name'];
                    $section['view_all_url']  = '/' . ltrim($catMeta['slug'], '/');
                }
            }
        }
        if (empty($section['view_all_url']) && !empty($section['category_layout']['url'])) {
            $section['category_slug'] = $section['category_layout']['slug'] ?? null;
            $section['view_all_url']  = $section['category_layout']['url'];
        }
    }

    echo json_encode(['success' => true, 'data' => $sections]);
    exit;
}

// For POST actions, verify admin session
$isAdmin = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
if (!$isAdmin) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized. Admin login required.']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'reorder') {
    $input = json_decode(file_get_contents('php://input'), true);
    $rawIds = is_array($input['ids'] ?? null) ? $input['ids'] : [];
    $ids = array_values(array_filter(array_map('intval', $rawIds), fn($v) => $v > 0));
    if (empty($ids)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No valid IDs provided for reordering.']);
        exit;
    }
    $res = $controller->reorderSections($ids);
    echo json_encode($res);
    exit;
}

if ($action === 'toggle') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = (int)($input['id'] ?? 0);
    $status = $input['status'] ?? '';
    if (!$id || empty($status)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID and status are required.']);
        exit;
    }
    $res = $controller->toggleSection($id, $status);
    echo json_encode($res);
    exit;
}

if ($action === 'delete') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = (int)($input['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Section ID is required for deletion.']);
        exit;
    }
    $res = $controller->deleteSection($id);
    echo json_encode($res);
    exit;
}

if ($action === 'duplicate') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = (int)($input['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Section ID is required for duplication.']);
        exit;
    }
    $res = $controller->duplicateSection($id);
    echo json_encode($res);
    exit;
}

if ($action === 'create') {
    // Multi-part form post
    $res = $controller->createSection($_POST, $_FILES);
    echo json_encode($res);
    exit;
}

if ($action === 'update') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Section ID is required for update.']);
        exit;
    }
    $res = $controller->updateSection($id, $_POST, $_FILES);
    echo json_encode($res);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action.']);
exit;
?>
