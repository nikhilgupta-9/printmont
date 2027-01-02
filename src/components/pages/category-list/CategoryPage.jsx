import React from "react";
import { Link, useParams } from "react-router-dom";
import { API_ENDPOINTS, ROOT_URL, BASE_URL, ASSET_URL, getChildCategoriesUrl, resolveImageUrl } from "../../../config/apiEndpoints";
import AllProducts from "../../products/AllProducts";
import PageSkeleton from "../../common/PageSkeleton";

// ── Migrated homepage components ──────────
import {
  ResponsiveHeroCarousel,
  ProductCarousel,
  MultiColumnBannerCarousel,
  ResponsiveBannerSet,
  MobileProductList,
  ManagedCarousels
} from "../../home";
import TwoImgCarousel   from "../carousel/TwoImgCarousel";
import BannerSmall      from "../sections/BannerSmall";
import SmallBannerCarousel from "../../home/banners/SmallBannerCarousel";
import BeforeAfterSlider   from "./BeforeAfterSlider";
import CategoryGridSection  from "./CategoryGridSection";
import MobileBannerCarousel from "./MobileBannerCarousel";
import PersonalizedGifts  from "./PersonalizedGifts";
import StatsBanner        from "../sections/StatsBanner";
import TestimonialCarousel from "../sections/TestimonialCarousel";
import CustomerReviewsSection from "../sections/CustomerReviewsSection";

// ── Static data ───────────────────────────────────────────────────
import {
  categoryPageData,
  newArrivalProducts, bestSellerProducts, specialOfferProducts,
  menSubcategories, womenSubcategories, footwearSubcategories, kidsSubcategories,
  menOfferProducts, womenOfferProducts, footwearOfferProducts, kidsOfferProducts,
  mobileCategoryLinks, categoryReviews, heroBanners,
} from "../../../../data/categoryPageData";
import { categoriesData } from "../../../../data/categoriesdata";
import { sampleItems } from "../../../../data/data";

import "./CategoryPage.css";

/* ─────────────────────────────────────────────────────────────────
   SUB-COMPONENT: Mobile 3-col Category Grid  (Image 1 style)
   Props:
     title      – section heading e.g. "Men's Clothing"
     items      – array of { name, img, url }
     maxItems   – how many to show (default 9)
───────────────────────────────────────────────────────────────── */
const MobileCategoryGrid = ({ title, items = [], maxItems = 9 }) => {
  const visible = items.slice(0, maxItems);
  return (
    <div className="mob-cat-grid-section bg-white">
      {title && (
        <h2 className="mob-cat-grid-title">{title}</h2>
      )}
      <div className="mob-cat-grid-3col">
        {visible.map((item, i) => (
          <Link
            key={i}
            to={item.url || "#"}
            className="mob-cat-grid-item text-decoration-none"
          >
            <div className="mob-cat-grid-img-wrap">
              <img
                src={item.img && item.img.startsWith("./") ? item.img.substring(1) : item.img}
                alt={item.name}
                className="mob-cat-grid-img"
                loading="lazy"
              />
            </div>
            <span className="mob-cat-grid-label">{item.name}</span>
          </Link>
        ))}
      </div>
    </div>
  );
};

/* ─────────────────────────────────────────────────────────────────
   SUB-COMPONENT: Mobile 2-col Category Grid with "View all" link
   Props:
     title      – section heading e.g. "Kids"
     viewAllUrl – link to full listing
     items      – array of { name, img, url }
     maxItems   – how many to show (default 6)
───────────────────────────────────────────────────────────────── */
const MobileCategoryGrid2Col = ({ title, viewAllUrl = "#", items = [], maxItems = 6 }) => {
  const visible = items.slice(0, maxItems);
  return (
    <div className="mob-cat-grid-section bg-white">
      <div className="d-flex justify-content-between align-items-center mb-2 gap-2">
        {title && <h2 className="mob-cat-grid-title m-0 p-0">{title}</h2>}
        <Link
          to={viewAllUrl}
          className="mob-view-all-btn text-decoration-none"
        >
          View all
        </Link>
      </div>
      <div className="mob-cat-grid-2col">
        {visible.map((item, i) => (
          <Link
            key={i}
            to={item.url || "#"}
            className="mob-cat-grid-item-2col text-decoration-none"
          >
            <div className="mob-cat-grid-img-wrap-2col">
              <img
                src={item.img && item.img.startsWith("./") ? item.img.substring(1) : item.img}
                alt={item.name}
                className="mob-cat-grid-img"
                loading="lazy"
              />
            </div>
            <span className="mob-cat-grid-label mt-1">{item.name}</span>
          </Link>
        ))}
      </div>
    </div>
  );
};

/* ─────────────────────────────────────────────────────────────────
   SUB-COMPONENT: Mobile Offer Zone  (Image 3 style)
   Props:
     badge      – top pill text  e.g. "🔥 Offer Zone Activated"
     title      – heading        e.g. "Top Discounts on Top Styles"
     products   – fallback static products
     apiUrl     – real-time products API endpoint
───────────────────────────────────────────────────────────────── */
const MobileOfferZone = ({
  badge = "🔥 Offer Zone Activated",
  title = "Top Discounts on Top Styles",
  products: staticProducts = [],
  apiUrl,
  limit = 8
}) => {
  const [items, setItems] = React.useState(staticProducts);

  React.useEffect(() => {
    if (!apiUrl) return;
    let isMounted = true;
    fetch(apiUrl)
      .then((res) => res.json())
      .then((data) => {
        if (isMounted && data?.success && Array.isArray(data.data) && data.data.length > 0) {
          const mapped = data.data.map((p) => {
            const rawImg =
              p.image ||
              p.primary_image ||
              (Array.isArray(p.images) ? p.images[0]?.image_url || p.images[0] : "") ||
              "/default-img.jpg";
            const price = parseFloat(p.price || p.discount_price || 0);
            const orig = parseFloat(p.original_price || p.originalPrice || 0);
            const disc =
              orig > price && price > 0
                ? `${Math.round(((orig - price) / orig) * 100)}% Off`
                : p.discount || "";
            return {
              id: p.id,
              slug: p.slug || p.product_slug,
              brand: p.brand || p.name || p.title,
              image: resolveImageUrl(rawImg),
              discountedPrice: price,
              originalPrice: orig,
              discountPercent: disc ? parseInt(disc, 10) : p.discountPercent || 35
            };
          });
          setItems(mapped);
        }
      })
      .catch(() => {});

    return () => {
      isMounted = false;
    };
  }, [apiUrl]);

  const rawDisplayList = items && items.length > 0 ? items : staticProducts;
  const displayList = Number(limit) > 0 ? rawDisplayList.slice(0, Number(limit)) : rawDisplayList;

  return (
    <div className="mob-offer-zone">
      {/* Header */}
      <div className="mob-offer-zone-header">
        <span className="mob-offer-zone-badge">{badge}</span>
        <p className="mob-offer-zone-title">{title}</p>
      </div>

      {/* Horizontal product carousel */}
      <div className="mob-offer-zone-track">
        {displayList.map((p, i) => {
          const img = Array.isArray(p.image) ? p.image[0] : p.image;
          const targetLink = p.slug ? `/product/${p.slug}` : `/product/${p.id || i}`;
          return (
            <Link key={p.id || i} to={targetLink} className="mob-offer-zone-card text-decoration-none">
              <div className="mob-offer-zone-img-wrap">
                <img src={img} alt={p.brand || "product"} className="mob-offer-zone-img" loading="lazy" />
              </div>
              <p className="mob-offer-zone-name">{p.brand || "Product name....."}</p>
              {p.discountPercent && (
                <p className="mob-offer-zone-disc">{p.discountPercent}% Off</p>
              )}
            </Link>
          );
        })}
      </div>
    </div>
  );
};

/* ── Mobile quick-link grid ──────────────────────────────────────── */
const MobileQuickLinks = ({ links }) => (
  <div className="mob-quicklinks">
    {links.map((l, i) => (
      <Link key={i} to={l.url} className="mob-quicklink-item">{l.name}</Link>
    ))}
  </div>
);

const CategoryInfoTextField = ({ initialText, title = "Category Information Text" }) => {
  const [text, setText] = React.useState(
    initialText ||
    "Discover our premium selection of custom printed apparel, corporate merchandise, and high-quality clothing. We use state-of-the-art sublimation and embroidery techniques to deliver vibrant, durable prints tailored for your business or personal needs."
  );
  const [isEditing, setIsEditing] = React.useState(false);

  return (
    <div className="mob-section-gap">
      <div className="cp-info-card">
        <div className="d-flex justify-content-between align-items-center mb-2 gap-2">
          <h4 className="cp-info-title m-0">
            {title}
          </h4>
          <button
            type="button"
            onClick={() => setIsEditing(!isEditing)}
            className="cp-info-btn"
          >
            {isEditing ? "Save" : "Edit Info"}
          </button>
        </div>

        {isEditing ? (
          <textarea
            className="form-control form-control-sm"
            rows="4"
            value={text}
            onChange={(e) => setText(e.target.value)}
            style={{ fontSize: "13px" }}
          />
        ) : (
          <p className="cp-info-text mb-0">
            {text}
          </p>
        )}
      </div>
    </div>
  );
};

const CategoryPage = ({ slugOverride } = {}) => {
  // Supports both root-level `/:slug` (via RootSlugResolver slugOverride)
  // and legacy `/category/:id` routes.
  const { id: paramCategorySlug } = useParams();
  const categorySlug = slugOverride || paramCategorySlug;

  // A category with no subcategories is a leaf (e.g. "Bamboo Bottles") — those
  // render the shared AllProducts listing scoped to the category.
  const [categoryInfo, setCategoryInfo] = React.useState(null);
  const [subcategoriesList, setSubcategoriesList] = React.useState([]);
  const [isLeafCategory, setIsLeafCategory] = React.useState(false);
  const [isResolvingCategory, setIsResolvingCategory] = React.useState(!!categorySlug);
  const [desktopLayout, setDesktopLayout] = React.useState([]);
  const [mobileLayout, setMobileLayout] = React.useState([]);

  // Enable scroll-hide/show effect for MobileBottomNav on category pages (including clean /:slug URLs)
  React.useEffect(() => {
    document.body.classList.add("pm-scroll-hide-bottom-nav");
    return () => {
      document.body.classList.remove("pm-scroll-hide-bottom-nav");
    };
  }, []);

  // Fetch DB-managed category page layouts (desktop & mobile) from category-layout-api.php
  React.useEffect(() => {
    let cancelled = false;
    const loadLayouts = () => {
      const ts = `_t=${Date.now()}`;
      Promise.all([
        fetch(`${API_ENDPOINTS.CATEGORY_LAYOUT('desktop')}&${ts}`, { cache: 'no-store' }).then((r) => r.json()).catch(() => null),
        fetch(`${API_ENDPOINTS.CATEGORY_LAYOUT('mobile')}&${ts}`, { cache: 'no-store' }).then((r) => r.json()).catch(() => null),
      ]).then(([deskJson, mobJson]) => {
        if (cancelled) return;
        if (deskJson?.success && Array.isArray(deskJson.data)) setDesktopLayout(deskJson.data);
        if (mobJson?.success && Array.isArray(mobJson.data)) setMobileLayout(mobJson.data);
      });
    };
    loadLayouts();

    const handleSync = () => {
      if (document.visibilityState === 'visible') loadLayouts();
    };
    window.addEventListener('focus', handleSync);
    document.addEventListener('visibilitychange', handleSync);
    return () => {
      cancelled = true;
      window.removeEventListener('focus', handleSync);
      document.removeEventListener('visibilitychange', handleSync);
    };
  }, []);

  React.useEffect(() => {
    if (!categorySlug) {
      setCategoryInfo(null);
      setSubcategoriesList([]);
      setIsLeafCategory(false);
      setIsResolvingCategory(false);
      return;
    }

    let cancelled = false;
    setIsResolvingCategory(true);

    (async () => {
      try {
        const catRes = await fetch(API_ENDPOINTS.CATEGORY_BY_SLUG(categorySlug));
        const catData = await catRes.json();
        if (cancelled) return;

        if (!catData?.success || !catData.data?.id) {
          setCategoryInfo(null);
          setSubcategoriesList([]);
          setIsLeafCategory(false);
          return;
        }

        const category = catData.data;
        const childrenUrl = getChildCategoriesUrl(category.id, category.level);

        let hasChildren = false;
        let loadedSubs = [];
        if (childrenUrl) {
          const subRes = await fetch(childrenUrl);
          const subData = await subRes.json();
          if (cancelled) return;
          if (subData?.success && Array.isArray(subData.data) && subData.data.length > 0) {
            hasChildren = true;
            loadedSubs = await Promise.all(
              subData.data.map(async (sub) => {
                const subChildUrl = getChildCategoriesUrl(sub.id, sub.level);
                let items = [];
                if (subChildUrl) {
                  try {
                    const r = await fetch(subChildUrl);
                    const d = await r.json();
                    if (d?.success && Array.isArray(d.data)) {
                      items = d.data.map((c) => ({
                        name: c.name,
                        url: `/${c.slug}`,
                        img: resolveImageUrl(c.images?.image || c.images?.desktop || c.image || "")
                      }));
                    }
                  } catch (e) {}
                }
                return {
                  id: sub.id,
                  name: sub.name,
                  slug: sub.slug,
                  url: `/${sub.slug}`,
                  img: resolveImageUrl(sub.images?.image || sub.images?.desktop || sub.image || ""),
                  items: items
                };
              })
            );
          }
        }

        setCategoryInfo({ id: category.id, name: category.name, description: category.description });
        setSubcategoriesList(loadedSubs);
        setIsLeafCategory(!hasChildren);
      } catch (error) {
        if (!cancelled) {
          setCategoryInfo(null);
          setSubcategoriesList([]);
          setIsLeafCategory(false);
        }
      } finally {
        if (!cancelled) setIsResolvingCategory(false);
      }
    })();

    return () => { cancelled = true; };
  }, [categorySlug]);

  if (isResolvingCategory) {
    return <PageSkeleton variant="listing" includeChrome={false} />;
  }

  if (isLeafCategory && categoryInfo) {
    return <AllProducts categoryScope={{ id: categoryInfo.id, name: categoryInfo.name }} />;
  }

  // Dynamic Subcategory references with fallbacks
  const sub1 = subcategoriesList[0] || null;
  const sub2 = subcategoriesList[1] || null;
  const sub3 = subcategoriesList[2] || null;
  const sub4 = subcategoriesList[3] || null;

  const sub1Items = (sub1?.items && sub1.items.length > 0) ? sub1.items : categoriesData.slice(0, 9);
  const sub2Items = (sub2?.items && sub2.items.length > 0) ? sub2.items : categoriesData.slice(0, 9);
  const sub3Items = (sub3?.items && sub3.items.length > 0) ? sub3.items : categoriesData.slice(2, 11);
  const sub4Items = (sub4?.items && sub4.items.length > 0) ? sub4.items : categoriesData.slice(0, 6);

  const subSlots = [
    { sub: sub1, items: sub1Items, fallbackTitle: categoryInfo ? `${categoryInfo.name} Collection` : "Men's Clothing", maxItems: 9 },
    { sub: sub2, items: sub2Items, fallbackTitle: "Women's Clothing", maxItems: 9 },
    { sub: sub3, items: sub3Items, fallbackTitle: "Footwears", maxItems: 9 },
    { sub: sub4, items: sub4Items, fallbackTitle: "Kids", maxItems: 6 },
  ];

  const offerProductMap = {
    men: menOfferProducts,
    women: womenOfferProducts,
    footwear: footwearOfferProducts,
    kids: kidsOfferProducts,
  };

  const resolveCompareImg = (src, fallback) => {
    const val = (src || '').trim();
    if (!val) return fallback;
    if (/^https?:\/\//i.test(val) || val.startsWith('/before.') || val.startsWith('/after.')) return val;
    return resolveImageUrl(val);
  };

  // Database-managed desktop section renderer (driven by category-layout-manager.php)
  const renderDesktopSection = (sec, idx) => {
    const key = sec.section_key || `desk-${idx}`;
    const cfg = sec.config || {};
    switch (sec.section_type) {
      case 'small_banner_carousel':
        return (
          <div key={key} style={{ margin: 0, padding: 0 }}>
            <SmallBannerCarousel page={cfg.page || 'category'} isMobile={false} height={Number(cfg.height) || 140} />
          </div>
        );
      case 'banner_small_pair':
        return (
          <div key={key} className="cp-card-section">
            <BannerSmall
              apiUrl={`${BASE_URL}/${sec.api_action || 'banner_api.php'}`}
              sliceStart={Number.isFinite(cfg.sliceStart) ? cfg.sliceStart : 0}
              sliceEnd={Number.isFinite(cfg.sliceEnd) ? cfg.sliceEnd : 2}
            />
          </div>
        );
      case 'before_after_slider':
        return (
          <div key={key} className="cp-card-section cp-compare-wrap">
            <BeforeAfterSlider
              beforeSrc={resolveCompareImg(cfg.beforeSrc, '/before.png')}
              afterSrc={resolveCompareImg(cfg.afterSrc, '/after.png')}
              beforeLabel={cfg.beforeLabel || 'Without Printing'}
              afterLabel={cfg.afterLabel || 'With Printing'}
              height={cfg.height || '420px'}
            />
          </div>
        );
      case 'category_grid':
        return (
          <div key={key} className="cp-card-section">
            <CategoryGridSection categorySlug={categorySlug} />
          </div>
        );
      case 'product_carousel':
        return (
          <div key={key} className="cp-card-section">
            <ProductCarousel
              apiUrl={`${BASE_URL}/products/products.php?action=${encodeURIComponent(sec.api_action || 'top_selection')}`}
              title={sec.label || 'Featured Products'}
              badgeText={sec.badge_text || ''}
            />
          </div>
        );
      case 'hero_carousel':
        return (
          <div key={key} className="cp-card-section">
            <ResponsiveHeroCarousel
              apiUrl={`${BASE_URL}/${sec.api_action || 'banner_api.php'}`}
              basePath={`${BASE_URL}uploads/banners/`}
              carouselId={cfg.carouselId || key}
            />
          </div>
        );
      case 'responsive_banner_set':
        return (
          <div key={key} className="cp-card-section">
            <ResponsiveBannerSet apiUrl={`${BASE_URL}/banner_api.php?section=${encodeURIComponent(sec.api_action || sec.section_key || 'banner_api7')}`} />
          </div>
        );
      case 'personalized_gifts':
        return (
          <div key={key} className="cp-card-section">
            <PersonalizedGifts />
          </div>
        );
      case 'multi_column_banner':
        return (
          <div key={key} className="cp-card-section">
            <MultiColumnBannerCarousel
              apiUrl={`${BASE_URL}/banner_api.php`}
              columns={Number(sec.columns_per_row) || 4}
              sectionKey={sec.api_action || sec.section_key || 'home_mid_section_2'}
            />
          </div>
        );
      case 'stats_banner':
        return (
          <div key={key} className="cp-card-section">
            <StatsBanner />
          </div>
        );
      case 'customer_reviews':
        return (
          <div key={key} className="cp-card-section">
            <CustomerReviewsSection categorySlug={categorySlug} categoryId={categoryInfo?.id} />
          </div>
        );
      case 'managed_carousels':
        return (
          <ManagedCarousels key={key} device="desktop" page={cfg.page || 'category'} className="cp-card-section" />
        );
      default:
        return null;
    }
  };

  // Database-managed mobile section renderer (driven by category-layout-manager.php)
  const renderMobileSection = (sec, idx) => {
    const key = sec.section_key || `mob-${idx}`;
    const cfg = sec.config || {};
    const slotIdx = Math.max(0, Math.min(3, (Number(cfg.slot) || 1) - 1));
    const slotData = subSlots[slotIdx];
    const offerProducts = offerProductMap[cfg.offerGroup] || menOfferProducts;

    switch (sec.section_type) {
      case 'small_banner_carousel':
        return (
          <div key={key} style={{ margin: 0, padding: 0 }}>
            <SmallBannerCarousel page={cfg.page || 'category'} isMobile={true} height={cfg.height ? Number(cfg.height) : undefined} />
          </div>
        );
      case 'before_after_slider':
        return (
          <div key={key} className="cp-mobile-compare-wrap" style={{ margin: 0, padding: 0 }}>
            <BeforeAfterSlider
              beforeSrc={resolveCompareImg(cfg.beforeSrc, '/before.png')}
              afterSrc={resolveCompareImg(cfg.afterSrc, '/after.png')}
              beforeLabel={cfg.beforeLabel || 'Without Printing'}
              afterLabel={cfg.afterLabel || 'With Printing'}
              height={cfg.height || '220px'}
            />
          </div>
        );
      case 'mobile_banner_single':
        return (
          <div key={key} className={idx === 0 ? '' : 'mob-section-gap'}>
            <MobileBannerCarousel
              apiUrl={`${BASE_URL}/banner_api.php?section=${encodeURIComponent(sec.api_action || sec.section_key)}`}
              type="single"
              height={cfg.height || undefined}
            />
          </div>
        );
      case 'mobile_banner_double':
        return (
          <div key={key} className="mob-section-gap">
            <MobileBannerCarousel
              apiUrl={`${BASE_URL}/banner_api.php?section=${encodeURIComponent(sec.api_action || sec.section_key)}`}
              type="double"
              height={cfg.height || undefined}
            />
          </div>
        );
      case 'product_carousel':
        return (
          <div key={key} className="mob-section-gap">
            <ProductCarousel
              apiUrl={`${BASE_URL}/products/products.php?action=${encodeURIComponent(sec.api_action || 'bestseller')}`}
              title={sec.label || 'Best Seller'}
              badgeText={sec.badge_text || ''}
              limit={Number(sec.product_limit) || undefined}
              cardsToShowMobile={cfg.cardsToShowMobile ? Number(cfg.cardsToShowMobile) : undefined}
            />
          </div>
        );
      case 'mobile_category_grid':
        return (
          <div key={key} className="mob-section-gap">
            <MobileCategoryGrid
              title={slotData.sub?.name || slotData.fallbackTitle}
              items={slotData.items}
              maxItems={Number(cfg.maxItems || sec.product_limit) || slotData.maxItems}
            />
          </div>
        );
      case 'mobile_category_grid_2col':
        return (
          <div key={key} className="mob-section-gap">
            <MobileCategoryGrid2Col
              title={slotData.sub?.name || slotData.fallbackTitle}
              viewAllUrl={slotData.sub?.url || '/allproducts'}
              items={slotData.items}
              maxItems={Number(cfg.maxItems || sec.product_limit) || 6}
            />
          </div>
        );
      case 'mobile_product_list':
        return (
          <div key={key} className="mob-section-gap">
            <MobileProductList
              apiUrl={`${BASE_URL}/products/products.php?action=${encodeURIComponent(sec.api_action || 'top_selection')}`}
              products={offerProducts}
              limit={Number(sec.product_limit) || 6}
              columns={Number(sec.columns_per_row) || 2}
              badgeText={sec.badge_text || ''}
              title={cfg.showTitle ? sec.label : undefined}
            />
          </div>
        );
      case 'mobile_offer_zone':
        return (
          <div key={key} className="mob-section-gap">
            <MobileOfferZone
              apiUrl={`${BASE_URL}/products/products.php?action=${encodeURIComponent(sec.api_action || 'top_deal')}`}
              badge={sec.badge_text || '🔥 Offer Zone Activated'}
              title={sec.label || 'Top Discounts on Top Styles'}
              products={offerProducts}
              limit={Number(sec.product_limit) || 8}
            />
          </div>
        );
      case 'about_category':
        return (
          <div key={key} className="mob-about-section">
            <div className="mob-about-inner">
              <span className="mob-about-tag">{sec.badge_text || 'About this Category'}</span>
              <h3 className="mob-about-title">{categoryInfo?.name || categoryPageData.name}</h3>
              <p className="mob-about-desc">{categoryInfo?.description || categoryPageData.description}</p>
              {subcategoriesList.length > 0 && (
                <div className="mob-about-tags">
                  {subcategoriesList.map((sub, i) => (
                    <Link key={i} to={sub.url} className="mob-about-pill">{sub.name}</Link>
                  ))}
                </div>
              )}
            </div>
          </div>
        );
      case 'customer_reviews':
        return (
          <div key={key} className="mob-section-gap">
            <CustomerReviewsSection categorySlug={categorySlug} categoryId={categoryInfo?.id} />
          </div>
        );
      case 'category_info_textfield':
        return (
          <CategoryInfoTextField
            key={key}
            title={sec.label || 'Category Information Text'}
            initialText={categoryInfo?.description || categoryPageData.description}
          />
        );
      case 'managed_carousels':
        return (
          <div key={key} className="mob-section-gap">
            <ManagedCarousels device="mobile" page={cfg.page || 'category'} />
          </div>
        );
      default:
        return null;
    }
  };

  return (
    <div className="category-page">

      {/* ════ DESKTOP LAYOUT (≥ lg) — DB Controlled via category-layout-manager.php ════ */}
      <div className="d-none d-lg-block custom-bg w-100">
        <div className="cp-desktop-inner mx-auto home-desktop-wrapper">
          {desktopLayout.length > 0 ? desktopLayout.map((sec, idx) => renderDesktopSection(sec, idx)) : (
            <>
              <div style={{ margin: 0, padding: 0 }}>
                <SmallBannerCarousel page="category" isMobile={false} />
              </div>
              <div className="cp-card-section">
                <CategoryGridSection categorySlug={categorySlug} />
              </div>
              <div className="cp-card-section">
                <ProductCarousel
                  apiUrl={`${BASE_URL}/products/products.php?action=top_selection`}
                  title="New Arrivals"
                  badgeText="NEW ARRIVAL"
                />
              </div>
              <div className="cp-card-section">
                <CustomerReviewsSection categorySlug={categorySlug} categoryId={categoryInfo?.id} />
              </div>
              <ManagedCarousels device="desktop" page="category" className="cp-card-section" />
            </>
          )}
        </div>
      </div>

      {/* ════ MOBILE LAYOUT (< lg) — DB Controlled via category-layout-manager.php ════ */}
      <div className="d-flex d-lg-none w-100 home-mobile-content">
        {mobileLayout.length > 0 ? mobileLayout.map((sec, idx) => renderMobileSection(sec, idx)) : (
          <>
            <div style={{ margin: 0, padding: 0 }}>
              <SmallBannerCarousel page="category" isMobile={true} />
            </div>
            <div className="mob-section-gap">
              <ProductCarousel
                apiUrl={`${BASE_URL}/products/products.php?action=bestseller`}
                title="Best Seller"
                badgeText="BEST SELLER"
              />
            </div>
            <div className="mob-section-gap">
              <CustomerReviewsSection categorySlug={categorySlug} categoryId={categoryInfo?.id} />
            </div>
            <div className="mob-section-gap">
              <ManagedCarousels device="mobile" page="category" />
            </div>
          </>
        )}
      </div>
    </div>
  );
};

export default CategoryPage;
