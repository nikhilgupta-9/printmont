/**
 * Convert arbitrary text into a clean, lowercase, hyphenated URL slug.
 */
export const slugify = (value = '') => {
  return String(value || '')
    .toLowerCase()
    .trim()
    .replace(/['’]+/g, '')
    .replace(/\s*\((carousel|category|2-col|1-col|flat|reverse|copy)\)\s*/gi, ' ')
    .replace(/&/g, ' and ')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)+/g, '');
};

/**
 * Helper to generate clean SEO-friendly URLs for product detail pages.
 * Prefers the canonical database `slug` / `product_slug` without numeric `-p{id}` suffixes.
 */
export const getProductUrl = (product) => {
  if (!product) return '/products';

  const dbSlug = (product.slug || product.product_slug || '').toString().trim().replace(/^\/+|\/+$/g, '');
  if (dbSlug) {
    return `/product/${dbSlug}`;
  }

  const id = product.id || product.productId || product.item_id;
  const name = product.title || product.name || '';
  const cleanSlug = slugify(name);

  if (cleanSlug) {
    return `/product/${cleanSlug}`;
  }

  if (id) {
    return `/product/${id}`;
  }

  return '/products';
};

/**
 * Map API actions / collection filter names to canonical SEO-friendly listing slugs.
 */
const COLLECTION_SLUG_MAP = {
  bestseller: 'bestsellers',
  bestsellers: 'bestsellers',
  our_bestseller: 'bestsellers',
  our_bestsellers: 'bestsellers',
  top_rated: 'top-rated',
  toprated: 'top-rated',
  'top-rated': 'top-rated',
  top_deal: 'top-deals',
  top_deals: 'top-deals',
  deals: 'top-deals',
  'top-deals': 'top-deals',
  top_selection: 'top-selection',
  'top-selection': 'top-selection',
  discount: 'special-offers',
  discounts: 'special-offers',
  discount_for_you: 'special-offers',
  special_offer: 'special-offers',
  special_offers: 'special-offers',
  'special-offers': 'special-offers',
  flash_sale: 'special-offers',
  'flash-sale': 'special-offers',
  featured: 'featured',
  new_arrival: 'new-arrivals',
  new_arrivals: 'new-arrivals',
  'new-arrivals': 'new-arrivals',
  newest: 'new-arrivals',
  popular: 'popular',
  popularity: 'popular',
  recently_viewed: 'popular',
  'recently-viewed': 'popular',
};

/**
 * Build a clean SEO-friendly collection URL like `/products/bestsellers`.
 */
export const getCollectionUrl = (actionOrFilter = '') => {
  const key = String(actionOrFilter || '').toLowerCase().trim();
  if (!key) return '/products';
  if (COLLECTION_SLUG_MAP[key]) {
    return `/products/${COLLECTION_SLUG_MAP[key]}`;
  }
  const clean = slugify(key.replace(/_/g, '-'));
  return clean ? `/products/${clean}` : '/products';
};

/**
 * Build a clean SEO-friendly category URL like `/home-decor` (no `/category/` prefix).
 * Never puts numeric IDs into the URL when a slug or name is available.
 */
export const getCategoryUrl = (categoryOrSlug, fallbackName = '') => {
  if (!categoryOrSlug && !fallbackName) return '/categories';

  if (typeof categoryOrSlug === 'object') {
    const rawSlug = (categoryOrSlug.slug || '').toString().trim().replace(/^\/+|\/+$/g, '');
    if (rawSlug && !/^\d+$/.test(rawSlug)) {
      return `/${rawSlug}`;
    }
    const nameSlug = slugify(categoryOrSlug.name || categoryOrSlug.title || fallbackName);
    if (nameSlug) return `/${nameSlug}`;
    return categoryOrSlug.id ? `/${categoryOrSlug.id}` : '/categories';
  }

  const raw = String(categoryOrSlug || '').trim().replace(/^\/+category\//i, '').replace(/^\/+|\/+$/g, '');
  if (raw && !/^\d+$/.test(raw)) {
    return `/${slugify(raw)}`;
  }

  const fallbackSlug = slugify(fallbackName);
  if (fallbackSlug) return `/${fallbackSlug}`;

  return '/categories';
};

/**
 * Strip legacy `/category/` prefix from any category URL (keeps `/category/:slug/reviews` intact).
 */
export const stripCategoryPrefix = (url = '') => {
  if (!url || typeof url !== 'string') return url;
  const trimmed = url.trim();
  const m = trimmed.match(/^\/category\/([^/?#]+)(\?[^#]*)?(#.*)?$/i);
  if (m) {
    return `/${m[1]}${m[2] || ''}${m[3] || ''}`;
  }
  return trimmed;
};

/**
 * Convert a legacy `/allproducts?...` or `/category/<slug>` URL into a clean SEO URL.
 */
export const normalizeSeoUrl = (url = '') => {
  if (!url || typeof url !== 'string') return '/products';
  const trimmed = url.trim();
  if (/^\/category\/[^/?#]+(\?[^#]*)?(#.*)?$/i.test(trimmed)) {
    return stripCategoryPrefix(trimmed);
  }
  if (!trimmed.startsWith('/allproducts')) return trimmed;

  const qIndex = trimmed.indexOf('?');
  if (qIndex === -1) return '/products';

  const params = new URLSearchParams(trimmed.slice(qIndex + 1));
  const filter = params.get('filter') || params.get('collection') || params.get('action');
  if (filter) return getCollectionUrl(filter);

  const sort = (params.get('sort') || '').toLowerCase();
  if (sort === 'popularity') return '/products/popular';
  if (sort === 'discount') return '/products/special-offers';
  if (sort.includes('newest')) return '/products/new-arrivals';

  const cat = params.get('category');
  if (cat && !/^\d+$/.test(cat)) return `/${slugify(cat)}`;

  const q = params.get('q') || params.get('search');
  if (q) return `/products/${slugify(q)}`;

  return '/products';
};

/**
 * Resolve the cleanest SEO-friendly "View All" destination for any homepage section.
 */
export const getViewAllUrl = ({
  viewAllUrl = '',
  categorySlug = '',
  apiAction = '',
  apiUrl = '',
  title = '',
} = {}) => {
  if (viewAllUrl) {
    return normalizeSeoUrl(viewAllUrl);
  }

  if (categorySlug && !/^\d+$/.test(String(categorySlug).trim())) {
    return `/${String(categorySlug).trim()}`;
  }

  if (apiAction) {
    const cleanAction = String(apiAction).toLowerCase().trim();
    if (COLLECTION_SLUG_MAP[cleanAction]) {
      return getCollectionUrl(cleanAction);
    }
  }

  if (apiUrl) {
    const match = String(apiUrl).match(/[?&]action=([^&]+)/i);
    if (match && match[1]) {
      const actionKey = decodeURIComponent(match[1]).toLowerCase().trim();
      if (COLLECTION_SLUG_MAP[actionKey]) {
        return getCollectionUrl(actionKey);
      }
      if (actionKey.includes('women')) return '/products/womens-fashion';
      if (actionKey.includes('men')) return '/products/mens-fashion';
    }
  }

  const lowerTitle = String(title || '').toLowerCase().trim();
  if (lowerTitle.includes('bestseller') || lowerTitle.includes('best seller')) {
    return '/products/bestsellers';
  }
  if (lowerTitle.includes('top rated') || lowerTitle.includes('top-rated')) {
    return '/products/top-rated';
  }
  if (lowerTitle.includes('top deal') || lowerTitle.includes('deals')) {
    return '/products/top-deals';
  }
  if (lowerTitle.includes('top selection')) {
    return '/products/top-selection';
  }
  if (lowerTitle.includes('discount') || lowerTitle.includes('special offer') || lowerTitle.includes('flash sale') || lowerTitle.includes('end of season')) {
    return '/products/special-offers';
  }
  if (lowerTitle.includes('new arrival')) {
    return '/products/new-arrivals';
  }
  if (lowerTitle.includes('recently viewed')) {
    return '/products/popular';
  }
  if (lowerTitle.includes('featured')) {
    return '/products/featured';
  }
  if (lowerTitle.includes('home decor')) {
    return '/home-decor';
  }
  if (lowerTitle.includes('personalised') || lowerTitle.includes('personalized') || lowerTitle.includes('photo gift')) {
    return '/photo-gifts-2';
  }
  if (lowerTitle.includes('stationery')) {
    return '/stationery-2';
  }
  if (lowerTitle.includes('packaging') || lowerTitle.includes('label')) {
    return '/packaging-materials-2';
  }

  const titleSlug = slugify(title);
  return titleSlug ? `/products/${titleSlug}` : '/products';
};

/**
 * Set page dynamic SEO metadata (Title, Description, Keywords, OG, Twitter Cards, Canonical)
 * Compliant with Rule 3 in rule.md
 */
export const updatePageSEO = ({
  title = 'Printmont - Custom Printing & Corporate Gifting Solutions',
  description = 'Discover customized printing, corporate employee kits, personalized occasion gifts, and branding solutions with Printmont.',
  keywords = 'custom printing, corporate gifts, personalized gifts, branded merchandise, printmont',
  image = '/PrintLogo.png',
  url = typeof window !== 'undefined' ? window.location.href : '',
  type = 'website',
} = {}) => {
  // 1. Page Title
  const formattedTitle = title.includes('Printmont') ? title : `${title} | Printmont`;
  document.title = formattedTitle;

  // Helper to set or create meta tag
  const setMetaTag = (attrName, attrValue, content) => {
    if (!content) return;
    let element = document.querySelector(`meta[${attrName}="${attrValue}"]`);
    if (!element) {
      element = document.createElement('meta');
      element.setAttribute(attrName, attrValue);
      document.head.appendChild(element);
    }
    element.setAttribute('content', content);
  };

  // 2. Standard Meta
  setMetaTag('name', 'description', description);
  setMetaTag('name', 'keywords', keywords);

  // 3. OpenGraph Meta
  setMetaTag('property', 'og:title', formattedTitle);
  setMetaTag('property', 'og:description', description);
  setMetaTag('property', 'og:type', type);
  setMetaTag('property', 'og:url', url);
  if (image) {
    const fullImageUrl = image.startsWith('http')
      ? image
      : `${window.location.origin}${image.startsWith('/') ? '' : '/'}${image}`;
    setMetaTag('property', 'og:image', fullImageUrl);
  }

  // 4. Twitter Cards
  setMetaTag('name', 'twitter:card', 'summary_large_image');
  setMetaTag('name', 'twitter:title', formattedTitle);
  setMetaTag('name', 'twitter:description', description);
  if (image) {
    const fullImageUrl = image.startsWith('http')
      ? image
      : `${window.location.origin}${image.startsWith('/') ? '' : '/'}${image}`;
    setMetaTag('name', 'twitter:image', fullImageUrl);
  }

  // 5. Canonical Link
  let canonicalLink = document.querySelector("link[rel='canonical']");
  if (!canonicalLink) {
    canonicalLink = document.createElement('link');
    canonicalLink.setAttribute('rel', 'canonical');
    document.head.appendChild(canonicalLink);
  }
  canonicalLink.setAttribute('href', url);
};
