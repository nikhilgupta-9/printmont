import React from 'react';
import './PageSkeleton.css';

const RESERVED_NON_CATEGORY_SLUGS = new Set([
  'login', 'signup', 'register', 'forgot-password',
  'help-center', 'help', 'contact', 'contact-us', 'quick-links',
  'track-order', 'track', 'advertising', 'coins', 'app-download',
  'app', 'mobile-app', 'careers', 'about', 'about-us', 'faq',
  'security', 'notification-preference', 'support', 'printmont-coin',
  'business-solutions', 'become-a-seller', 'become-seller',
  'bulk-orders', 'bulk-order', 'franchise', 'franchises',
  'select-location', 'location', 'affiliate-program', 'affiliate',
  'sitemap', 'terms', 'privacy', 'shipping', 'returns', 'refund',
  'policy', 'policies', 'policy-info', 'terms-of-use',
  'terms-and-conditions', 'terms-conditions', 'privacy-policy',
  'shipping-policy', 'refund-policy', 'return-policy',
  'cancellation-policy', 'return-and-refund-policy', 'banner-preview',
]);

export function getSkeletonPageType(pathname = '/') {
  const path = (pathname || '/').toLowerCase().split('?')[0];

  if (path === '/' || path === '') return 'home';

  if (
    (path.startsWith('/product/') && !path.includes('/reviews')) ||
    path.startsWith('/customize/')
  ) {
    return 'product';
  }

  if (path.startsWith('/cart') || path.startsWith('/checkout')) {
    return 'cart';
  }

  if (
    path.startsWith('/allproducts') ||
    path.startsWith('/products') ||
    path.startsWith('/search') ||
    path === '/category' ||
    path.startsWith('/category/') ||
    path.startsWith('/categories') ||
    path.includes('/wishlist')
  ) {
    return 'listing';
  }

  if (path === '/blog' || path.startsWith('/blog/')) {
    return 'blog';
  }

  if (
    path.startsWith('/orders') ||
    path.startsWith('/order/') ||
    path.startsWith('/my-account') ||
    path.startsWith('/account') ||
    path.startsWith('/manage-address') ||
    path.startsWith('/user') ||
    path.startsWith('/wallet') ||
    path.startsWith('/my-wallet') ||
    path.includes('/profile') ||
    path.includes('/reviews')
  ) {
    return 'account';
  }

  const parts = path.split('/').filter(Boolean);
  if (parts.length === 1 && !RESERVED_NON_CATEGORY_SLUGS.has(parts[0])) {
    // Root-level dynamic category slug (resolved by RootSlugResolver -> CategoryPage)
    return 'listing';
  }

  return 'content';
}

const ProductGridSkeleton = ({ count = 8 }) => (
  <div className="pm-skel-grid">
    {Array.from({ length: count }).map((_, idx) => (
      <div key={idx} className={`pm-skel-card ${idx >= 4 ? 'pm-skel-desktop-only' : ''}`}>
        <div className="pm-skel-block pm-skel-card-img" />
        <div className="pm-skel-block pm-skel-line" style={{ width: '85%' }} />
        <div className="pm-skel-block pm-skel-line" style={{ width: '58%' }} />
        <div className="pm-skel-block pm-skel-line" style={{ width: '40%', height: '15px' }} />
      </div>
    ))}
  </div>
);

const HomeSkeleton = () => (
  <>
    <div className="pm-skel-block pm-skel-mobile-search pm-skel-mobile-only" />
    <div className="pm-skel-cats">
      {Array.from({ length: 8 }).map((_, idx) => (
        <div key={idx} className={`pm-skel-cat ${idx >= 5 ? 'pm-skel-desktop-only' : ''}`}>
          <div className="pm-skel-block pm-skel-cat-thumb" />
          <div className="pm-skel-block pm-skel-cat-label" />
        </div>
      ))}
    </div>
    <div className="pm-skel-block pm-skel-hero" />
    <div className="pm-skel-section-head">
      <div className="pm-skel-block pm-skel-heading" />
      <div className="pm-skel-block pm-skel-cta" />
    </div>
    <ProductGridSkeleton count={8} />
  </>
);

const ProductSkeleton = () => (
  <>
    <div className="pm-skel-block pm-skel-breadcrumb pm-skel-desktop-only" />
    <div className="pm-skel-product">
      <div>
        <div className="pm-skel-product-gallery">
          <div className="pm-skel-thumbs pm-skel-desktop-only">
            {Array.from({ length: 4 }).map((_, idx) => (
              <div key={idx} className="pm-skel-block pm-skel-thumb" />
            ))}
          </div>
          <div className="pm-skel-block pm-skel-main-img" />
        </div>
        <div className="pm-skel-dots pm-skel-mobile-only" style={{ display: 'flex', marginTop: '10px' }}>
          <div className="pm-skel-block pm-skel-dot" style={{ width: '18px', borderRadius: '99px' }} />
          <div className="pm-skel-block pm-skel-dot" />
          <div className="pm-skel-block pm-skel-dot" />
          <div className="pm-skel-block pm-skel-dot" />
        </div>
      </div>

      <div className="pm-skel-product-info">
        <div className="pm-skel-block pm-skel-line-sm" style={{ width: '32%' }} />
        <div className="pm-skel-block pm-skel-line-lg" style={{ width: '92%' }} />
        <div className="pm-skel-block pm-skel-line-lg" style={{ width: '68%' }} />

        <div className="pm-skel-price-row">
          <div className="pm-skel-block" style={{ width: '66px', height: '24px', borderRadius: '6px' }} />
          <div className="pm-skel-block pm-skel-line" style={{ width: '110px' }} />
        </div>

        <div className="pm-skel-price-row" style={{ marginTop: '4px' }}>
          <div className="pm-skel-block" style={{ width: '110px', height: '32px', borderRadius: '8px' }} />
          <div className="pm-skel-block pm-skel-line" style={{ width: '70px' }} />
          <div className="pm-skel-block pm-skel-line" style={{ width: '58px' }} />
        </div>

        <div className="pm-skel-line-sm pm-skel-block" style={{ width: '28%', marginTop: '6px' }} />
        <div className="pm-skel-swatches">
          {Array.from({ length: 4 }).map((_, idx) => (
            <div key={idx} className="pm-skel-block pm-skel-swatch" />
          ))}
        </div>

        <div className="pm-skel-card" style={{ marginTop: '6px' }}>
          <div className="pm-skel-block pm-skel-line" style={{ width: '48%' }} />
          <div className="pm-skel-block pm-skel-line-sm" style={{ width: '82%' }} />
          <div className="pm-skel-block pm-skel-line-sm" style={{ width: '64%' }} />
        </div>

        <div className="pm-skel-btn-row pm-skel-desktop-only">
          <div className="pm-skel-block pm-skel-btn" />
          <div className="pm-skel-block pm-skel-btn" />
        </div>
      </div>
    </div>

    <div className="pm-skel-sticky-bar pm-skel-mobile-only">
      <div className="pm-skel-block pm-skel-btn" />
      <div className="pm-skel-block pm-skel-btn" />
    </div>
  </>
);

const ListingSkeleton = () => (
  <>
    <div className="pm-skel-block pm-skel-breadcrumb pm-skel-desktop-only" />
    <div className="pm-skel-mobile-toolbar pm-skel-mobile-only">
      <div className="pm-skel-block" style={{ height: '38px', borderRadius: '10px' }} />
      <div className="pm-skel-block" style={{ height: '38px', borderRadius: '10px' }} />
    </div>
    <div className="pm-skel-listing">
      <div className="pm-skel-sidebar pm-skel-desktop-only">
        <div className="pm-skel-block pm-skel-line" style={{ width: '55%' }} />
        {Array.from({ length: 5 }).map((_, idx) => (
          <div key={idx} className="pm-skel-block pm-skel-line-sm" style={{ width: `${70 + (idx % 3) * 10}%` }} />
        ))}
        <div className="pm-skel-block" style={{ width: '100%', height: '32px', marginTop: '6px' }} />
        <div className="pm-skel-block pm-skel-line" style={{ width: '48%', marginTop: '6px' }} />
        {Array.from({ length: 4 }).map((_, idx) => (
          <div key={idx} className="pm-skel-block pm-skel-line-sm" style={{ width: `${65 + (idx % 2) * 20}%` }} />
        ))}
      </div>
      <div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
        <div className="pm-skel-sort-bar pm-skel-desktop-only">
          <div className="pm-skel-block pm-skel-heading" />
          <div className="pm-skel-block" style={{ width: '180px', height: '34px', borderRadius: '8px' }} />
        </div>
        <ProductGridSkeleton count={8} />
      </div>
    </div>
  </>
);

const CartSkeleton = () => (
  <>
    <div className="pm-skel-block" style={{ width: '100%', height: '54px', borderRadius: '12px' }} />
    <div className="pm-skel-cart">
      <div className="pm-skel-cart-list">
        {Array.from({ length: 3 }).map((_, idx) => (
          <div key={idx} className="pm-skel-cart-item">
            <div className="pm-skel-block pm-skel-cart-thumb" />
            <div className="pm-skel-cart-meta">
              <div className="pm-skel-block pm-skel-line" style={{ width: '82%' }} />
              <div className="pm-skel-block pm-skel-line-sm" style={{ width: '45%' }} />
              <div className="pm-skel-price-row">
                <div className="pm-skel-block" style={{ width: '74px', height: '28px', borderRadius: '8px' }} />
                <div className="pm-skel-block pm-skel-line" style={{ width: '68px' }} />
              </div>
            </div>
          </div>
        ))}
      </div>

      <div className="pm-skel-card pm-skel-desktop-only">
        <div className="pm-skel-block pm-skel-line" style={{ width: '52%' }} />
        <div className="pm-skel-block pm-skel-line-sm" style={{ width: '100%' }} />
        <div className="pm-skel-block pm-skel-line-sm" style={{ width: '100%' }} />
        <div className="pm-skel-block pm-skel-line-sm" style={{ width: '88%' }} />
        <div className="pm-skel-block pm-skel-btn" style={{ width: '100%', marginTop: '8px' }} />
      </div>
    </div>

    <div className="pm-skel-sticky-bar pm-skel-mobile-only">
      <div style={{ display: 'flex', flexDirection: 'column', gap: '6px', justifyContent: 'center' }}>
        <div className="pm-skel-block pm-skel-line" style={{ width: '65%' }} />
        <div className="pm-skel-block pm-skel-line-sm" style={{ width: '45%' }} />
      </div>
      <div className="pm-skel-block pm-skel-btn" />
    </div>
  </>
);

const AccountSkeleton = () => (
  <div className="pm-skel-account">
    <div className="pm-skel-sidebar">
      <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
        <div className="pm-skel-block" style={{ width: '48px', height: '48px', borderRadius: '50%', flexShrink: 0 }} />
        <div style={{ flex: 1, display: 'flex', flexDirection: 'column', gap: '8px' }}>
          <div className="pm-skel-block pm-skel-line" style={{ width: '75%' }} />
          <div className="pm-skel-block pm-skel-line-sm" style={{ width: '52%' }} />
        </div>
      </div>
      {Array.from({ length: 4 }).map((_, idx) => (
        <div key={idx} className="pm-skel-block pm-skel-line pm-skel-desktop-only" style={{ width: `${65 + (idx % 2) * 18}%` }} />
      ))}
    </div>
    <div className="pm-skel-cart-list">
      {Array.from({ length: 4 }).map((_, idx) => (
        <div key={idx} className="pm-skel-row-card">
          <div className="pm-skel-block" style={{ width: '56px', height: '56px', borderRadius: '10px', flexShrink: 0 }} />
          <div style={{ flex: 1, display: 'flex', flexDirection: 'column', gap: '8px' }}>
            <div className="pm-skel-block pm-skel-line" style={{ width: '72%' }} />
            <div className="pm-skel-block pm-skel-line-sm" style={{ width: '46%' }} />
          </div>
        </div>
      ))}
    </div>
  </div>
);

const BlogSkeleton = () => (
  <div className="pm-skel-article">
    <div className="pm-skel-block pm-skel-hero" />
    <div className="pm-skel-block pm-skel-line-lg" style={{ width: '78%' }} />
    <div className="pm-skel-block pm-skel-line-sm" style={{ width: '36%' }} />
    {Array.from({ length: 5 }).map((_, idx) => (
      <div key={idx} className="pm-skel-block pm-skel-line" style={{ width: `${idx === 4 ? 62 : 98}%` }} />
    ))}
  </div>
);

const ContentSkeleton = () => (
  <div className="pm-skel-article">
    <div className="pm-skel-block" style={{ width: '100%', height: '120px', borderRadius: '14px' }} />
    <div className="pm-skel-card">
      <div className="pm-skel-block pm-skel-line-lg" style={{ width: '48%' }} />
      {Array.from({ length: 5 }).map((_, idx) => (
        <div key={idx} className="pm-skel-block pm-skel-line" style={{ width: `${idx === 4 ? 58 : 94}%` }} />
      ))}
    </div>
  </div>
);

export default function PageSkeleton({
  variant = 'home',
  includeChrome = false,
  bgColor = '#ffffff',
  accentColor = '#0B53A1',
  secondaryColor = '#f8991d',
  blurBackdrop = true,
  loadingText = '',
  showText = false,
}) {
  const showBack = variant !== 'home';
  const hasStickyFooter = variant === 'product' || variant === 'cart';

  const renderBody = () => {
    switch (variant) {
      case 'product':
        return <ProductSkeleton />;
      case 'listing':
        return <ListingSkeleton />;
      case 'cart':
        return <CartSkeleton />;
      case 'account':
        return <AccountSkeleton />;
      case 'blog':
        return <BlogSkeleton />;
      case 'content':
        return <ContentSkeleton />;
      case 'home':
      default:
        return <HomeSkeleton />;
    }
  };

  if (!includeChrome) {
    return (
      <div className="pm-skel-inline" role="status" aria-label={loadingText || 'Loading'}>
        <div className="pm-skel-shell">
          {renderBody()}
        </div>
      </div>
    );
  }

  return (
    <div
      className="pm-skel-overlay"
      style={{
        backgroundColor: bgColor,
        backdropFilter: blurBackdrop ? 'blur(8px)' : 'none',
        WebkitBackdropFilter: blurBackdrop ? 'blur(8px)' : 'none',
      }}
      role="status"
      aria-label={loadingText || 'Loading page'}
    >
      <div
        className="pm-skel-progress"
        style={{
          background: `linear-gradient(90deg, ${accentColor}, ${secondaryColor}, ${accentColor})`,
          backgroundSize: '200% 100%',
        }}
      />

      <div className="pm-skel-shell">
        <div className="pm-skel-header">
          <div className="pm-skel-header-left">
            {showBack && <div className="pm-skel-block pm-skel-back pm-skel-mobile-only" />}
            <div className="pm-skel-block pm-skel-logo" />
          </div>
          <div className="pm-skel-block pm-skel-search pm-skel-desktop-only" />
          <div className="pm-skel-actions">
            <div className="pm-skel-block pm-skel-icon" />
            <div className="pm-skel-block pm-skel-icon" />
            <div className="pm-skel-block pm-skel-icon" />
          </div>
        </div>

        {renderBody()}
      </div>

      {showText && loadingText && (
        <div
          className={`pm-skel-status-pill ${hasStickyFooter ? 'pm-skel-status-pill--raised' : ''}`}
          style={{ borderColor: `${accentColor}33` }}
        >
          <span className="pm-skel-status-dot" style={{ backgroundColor: accentColor }} />
          <span>{loadingText}</span>
        </div>
      )}
    </div>
  );
}
