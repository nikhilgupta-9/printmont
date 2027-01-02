import { useState, useEffect, useMemo } from 'react';
import { useLocation } from 'react-router-dom';
import { API_ENDPOINTS } from '../../config/apiEndpoints';

// Module-level cache so we only fetch rules once per session / window reload
let cachedRules = null;
let cachedMenuDesign = 'design1';
let cachedHeaderConfig = null;
let cachedSearchSettings = null;
let fetchPromise = null;
const searchSettingsListeners = new Set();

export const subscribeSearchSettings = (listener) => {
  searchSettingsListeners.add(listener);
  return () => searchSettingsListeners.delete(listener);
};

export const getSearchSettingsSnapshot = () => cachedSearchSettings;

export const fetchHeaderSettingsOnce = () => {
  if (cachedSearchSettings) return Promise.resolve(cachedSearchSettings);
  if (fetchPromise) return fetchPromise;
  const cacheBuster = `_t=${Date.now()}`;
  const url = API_ENDPOINTS.HEADER_SETTINGS.includes('?')
    ? `${API_ENDPOINTS.HEADER_SETTINGS}&${cacheBuster}`
    : `${API_ENDPOINTS.HEADER_SETTINGS}?${cacheBuster}`;
  fetchPromise = fetch(url, { cache: 'no-store' })
    .then((res) => res.json())
    .then((json) => {
      if (json?.success && json.data) {
        if (Array.isArray(json.data.rules)) cachedRules = json.data.rules;
        if (json.data.menu_design) cachedMenuDesign = json.data.menu_design;
        if (json.data.header_config) cachedHeaderConfig = json.data.header_config;
        if (json.data.search_settings) {
          cachedSearchSettings = json.data.search_settings;
          searchSettingsListeners.forEach((fn) => fn(cachedSearchSettings));
        }
      }
      return cachedSearchSettings;
    })
    .catch(() => null)
    .finally(() => {
      fetchPromise = null;
    });
  return fetchPromise;
};

const DEFAULT_RULES = [
  {
    page_key: 'home',
    route_patterns: '^/$',
    header_type: 'full',
    show_category_bar: 0,
    category_bar_mode: 'with_images',
    is_sticky: 0,
    custom_bg: '#ffffff',
    custom_text_color: '#212121',
    sort_order: 1,
    is_active: 1
  },
  {
    page_key: 'shop_products',
    route_patterns: '/allproducts,/search,/products,/products/.*',
    header_type: 'full',
    show_category_bar: 1,
    category_bar_mode: 'text_only',
    is_sticky: 1,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 2,
    is_active: 1
  },
  {
    page_key: 'categories_page',
    route_patterns: '/category,/category/.*',
    header_type: 'full',
    show_category_bar: 1,
    category_bar_mode: 'text_only',
    is_sticky: 1,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 3,
    is_active: 1
  },
  {
    page_key: 'product_details',
    route_patterns: '/product/.*,/[a-z0-9\\-]+-p[0-9]+',
    header_type: 'full',
    show_category_bar: 1,
    category_bar_mode: 'text_only',
    is_sticky: 1,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 4,
    is_active: 1
  },
  {
    page_key: 'cart_checkout',
    route_patterns: '/cart,/checkout',
    header_type: 'inner',
    show_category_bar: 0,
    category_bar_mode: 'text_only',
    is_sticky: 0,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 5,
    is_active: 1
  },
  {
    page_key: 'blog_pages',
    route_patterns: '/blog,/blog/.*',
    header_type: 'inner',
    show_category_bar: 1,
    category_bar_mode: 'text_only',
    is_sticky: 1,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 6,
    is_active: 1
  },
  {
    page_key: 'affiliate_program',
    route_patterns: '/affiliate-program,/affiliate',
    header_type: 'inner',
    show_category_bar: 1,
    category_bar_mode: 'text_only',
    is_sticky: 1,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 6.5,
    is_active: 1
  },
  {
    page_key: 'company_about',
    route_patterns: '/about,/careers,/careers/.*,/franchise,/franchises,/become-a-seller,/business-solutions,/bulk-order,/bulk-orders',
    header_type: 'inner',
    show_category_bar: 0,
    category_bar_mode: 'text_only',
    is_sticky: 0,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 7,
    is_active: 1
  },
  {
    page_key: 'contact_us',
    route_patterns: '/contact',
    header_type: 'inner',
    show_category_bar: 1,
    category_bar_mode: 'text_only',
    is_sticky: 1,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 8,
    is_active: 1
  },
  {
    page_key: 'help_center',
    route_patterns: '/help,/help-center',
    header_type: 'inner',
    show_category_bar: 1,
    category_bar_mode: 'text_only',
    is_sticky: 0,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 7.9,
    is_active: 1
  },
  {
    page_key: 'support_help',
    route_patterns: '/faq,/support,/track-order,/quick-links',
    header_type: 'inner',
    show_category_bar: 0,
    category_bar_mode: 'text_only',
    is_sticky: 0,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 8,
    is_active: 1
  },
  {
    page_key: 'info_security_sitemap',
    route_patterns: '/sitemap,/security',
    header_type: 'inner',
    show_category_bar: 0,
    category_bar_mode: 'text_only',
    is_sticky: 0,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 8.8,
    is_active: 1
  },
  {
    page_key: 'policies_legal',
    route_patterns: '/policy/.*,/privacy-policy,/terms-of-use,/terms-and-conditions,/shipping-policy,/refund-policy,/return-policy',
    header_type: 'inner',
    show_category_bar: 1,
    category_bar_mode: 'text_only',
    is_sticky: 1,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 9,
    is_active: 1
  },
  {
    page_key: 'default_fallback',
    route_patterns: '.*',
    header_type: 'full',
    show_category_bar: 0,
    category_bar_mode: 'text_only',
    is_sticky: 1,
    custom_bg: 'rgb(11, 83, 161)',
    custom_text_color: '#ffffff',
    sort_order: 99,
    is_active: 1
  }
];

export const useHeaderSettings = () => {
  const location = useLocation();
  const currentPath = location.pathname;

  const [rules, setRules] = useState(cachedRules || DEFAULT_RULES);
  const [menuDesign, setMenuDesign] = useState(cachedMenuDesign);
  const [homeDesktopDesign, setHomeDesktopDesign] = useState('design1');
  const [homeMobileDesign, setHomeMobileDesign] = useState('design1');
  const [innerDesktopDesign, setInnerDesktopDesign] = useState('design1');
  const [innerMobileDesign, setInnerMobileDesign] = useState('design1');
  const [categoryImageShape, setCategoryImageShape] = useState(cachedHeaderConfig?.category_image_shape || 'circle');
  const [categoryImageSize, setCategoryImageSize] = useState(Number(cachedHeaderConfig?.category_image_size) || 56);
  const [headerConfig, setHeaderConfig] = useState(cachedHeaderConfig);
  const [searchSettings, setSearchSettings] = useState(cachedSearchSettings);
  const [loading, setLoading] = useState(!cachedRules);

  useEffect(() => {
    const loadSettings = () => {
      const cacheBuster = `_t=${Date.now()}`;
      const url = API_ENDPOINTS.HEADER_SETTINGS.includes('?')
        ? `${API_ENDPOINTS.HEADER_SETTINGS}&${cacheBuster}`
        : `${API_ENDPOINTS.HEADER_SETTINGS}?${cacheBuster}`;

      fetch(url, { cache: 'no-store' })
        .then((res) => res.json())
        .then((json) => {
          if (json?.success && json.data?.rules && Array.isArray(json.data.rules)) {
            cachedRules = json.data.rules;
            cachedMenuDesign = json.data.menu_design || 'design1';
            cachedHeaderConfig = json.data.header_config || null;
            if (json.data.search_settings) {
              cachedSearchSettings = json.data.search_settings;
              setSearchSettings(cachedSearchSettings);
              searchSettingsListeners.forEach((fn) => fn(cachedSearchSettings));
            }
            setRules(cachedRules);
            setMenuDesign(cachedMenuDesign);
            setHeaderConfig(cachedHeaderConfig);
            setHomeDesktopDesign(json.data.home_desktop_design || 'design1');
            setHomeMobileDesign(json.data.home_mobile_design || 'design1');
            setInnerDesktopDesign(json.data.inner_desktop_design || 'design1');
            setInnerMobileDesign(json.data.inner_mobile_design || 'design1');
            setCategoryImageShape(json.data.category_image_shape || json.data.header_config?.category_image_shape || 'circle');
            setCategoryImageSize(Number(json.data.category_image_size || json.data.header_config?.category_image_size) || 56);
          }
        })
        .catch((err) => {
          console.warn('Failed to load header settings from API, using defaults:', err);
        })
        .finally(() => {
          setLoading(false);
        });
    };

    loadSettings();

    // Re-fetch automatically when window regains focus or becomes visible
    const handleSync = () => {
      if (document.visibilityState === 'visible') {
        loadSettings();
      }
    };
    window.addEventListener('focus', handleSync);
    document.addEventListener('visibilitychange', handleSync);

    // Periodic sync every 5 seconds so layout changes reflect immediately
    const syncInterval = setInterval(() => {
      if (document.visibilityState === 'visible') {
        loadSettings();
      }
    }, 5000);

    return () => {
      window.removeEventListener('focus', handleSync);
      document.removeEventListener('visibilitychange', handleSync);
      clearInterval(syncInterval);
    };
  }, [currentPath]);

  // Match the current pathname against active rules
  const activeRule = useMemo(() => {
    const activeRules = rules.filter((r) => r && (r.is_active === 1 || r.is_active === "1" || r.is_active === true));

    for (const rule of activeRules) {
      if (!rule.route_patterns) continue;
      const patterns = rule.route_patterns.split(',').map((p) => p.trim()).filter(Boolean);

      for (const pattern of patterns) {
        try {
          if (pattern.startsWith('^') || pattern.endsWith('$')) {
            const re = new RegExp(pattern, 'i');
            if (re.test(currentPath)) return rule;
          } else if (pattern.includes('.*')) {
            const re = new RegExp(`^${pattern}$`, 'i');
            if (re.test(currentPath)) return rule;
          } else if (currentPath === pattern || currentPath.startsWith(pattern + '/')) {
            return rule;
          }
        } catch {
          if (currentPath === pattern) return rule;
        }
      }
    }

    // Fallback rule if no patterns match
    return (
      activeRules.find((r) => r.page_key === 'default_fallback') || {
        header_type: currentPath === '/' ? 'full' : 'inner',
        show_category_bar: 0,
        category_bar_mode: 'text_only',
        is_sticky: 1,
        custom_bg: 'rgb(11, 83, 161)',
        custom_text_color: 'white',
      }
    );
  }, [rules, currentPath]);

  return {
    headerType: activeRule?.header_type || 'inner',
    showCategoryBar: activeRule ? parseInt(activeRule.show_category_bar, 10) === 1 : false,
    categoryBarMode: activeRule?.category_bar_mode || 'text_only',
    isSticky: activeRule ? parseInt(activeRule.is_sticky, 10) === 1 : true,
    customBg: activeRule?.custom_bg || 'rgb(11, 83, 161)',
    customTextColor: activeRule?.custom_text_color || 'white',
    menuDesign,
    homeDesktopDesign,
    homeMobileDesign,
    innerDesktopDesign,
    innerMobileDesign,
    categoryImageShape,
    categoryImageSize,
    headerConfig,
    searchSettings,
    loading,
    activeRule,
    rules
  };
};

export default useHeaderSettings;
