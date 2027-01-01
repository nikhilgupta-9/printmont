import React, { useState, useEffect } from "react";
import { Link } from "react-router-dom";
import { FaChevronRight } from "react-icons/fa";
import { getCategoryUrl, getProductUrl, getViewAllUrl } from "../../../utils/seo";
import { API_ENDPOINTS, resolveImageUrl } from "../../../config/apiEndpoints";

/**
 * FeaturedProductGrid Component
 * - On Mobile: Displays 3 products (Left large + Right 2 stacked with equal image sizes matching the left).
 * - On Desktop: Displays standard 3-column category grid blocks.
 * @param {Array} data List of categories with mainItem and sideItems.
 * @param {Object} [section] Layout section object from home_sections.
 * @param {boolean} [isMobile=false] Whether rendering on mobile view.
 */
export default function FeaturedProductGrid({ data = [], section, isMobile = false }) {
  const [gridData, setGridData] = useState(data);

  useEffect(() => {
    const fetchDynamicData = async () => {
      if (!section) {
        if (data && data.length > 0) setGridData(data);
        return;
      }

      // 0. If live category_items were already enriched by home-layout-api.php
      if (Array.isArray(section.category_items) && section.category_items.length >= 2) {
        const subs = section.category_items;
        const offer = section.badge_text || "Min. 30% off";
        setGridData([{
          title: section.label || "Top Selection (Category)",
          mainItem: {
            name: subs[0].name,
            img: subs[0].image_url || subs[0].image || "/default-img.jpg",
            offer: subs[0].offer || offer,
            slug: subs[0].slug || subs[0].id
          },
          sideItems: subs.slice(1, 3).map(s => ({
            name: s.name,
            img: s.image_url || s.image || "/default-img.jpg",
            offer: s.offer || offer,
            slug: s.slug || s.id
          }))
        }]);
        return;
      }

      // 1. If sub_category_ids are specified
      if (section.sub_category_ids && typeof section.sub_category_ids === 'string' && section.sub_category_ids.trim() !== '') {
        try {
          const res = await fetch(API_ENDPOINTS.LAYOUT_SUBCATEGORIES(0, section.sub_category_ids.trim()));
          const json = await res.json();
          if (json && json.success && Array.isArray(json.data) && json.data.length >= 2) {
            const subs = json.data;
            const offer = section.badge_text || "Min. 30% off";
            const main = {
              name: subs[0].name,
              img: subs[0].image_url || "/default-img.jpg",
              offer: offer,
              slug: subs[0].slug || subs[0].id
            };
            const side = subs.slice(1, 3).map(s => ({
              name: s.name,
              img: s.image_url || "/default-img.jpg",
              offer: offer,
              slug: s.slug || s.id
            }));
            setGridData([{
              title: section.label || "Top Selection (Category)",
              mainItem: main,
              sideItems: side
            }]);
            return;
          }
        } catch (e) {
          console.warn("FeaturedProductGrid subcategories fetch failed:", e);
        }
      }

      // 2. If product_ids are specified
      if (section.product_ids && typeof section.product_ids === 'string' && section.product_ids.trim() !== '') {
        try {
          const res = await fetch(`${API_ENDPOINTS.HOME_LAYOUT_API || 'http://localhost/printmont/printmont-backend/api/home-layout-api.php'}?action=get_products_by_ids&ids=${encodeURIComponent(section.product_ids.trim())}`);
          const json = await res.json();
          if (json && json.success && Array.isArray(json.data) && json.data.length >= 2) {
            const prods = json.data;
            const offer = section.badge_text || "Min. 30% off";
            const side = prods.slice(1, 3).map(p => ({
              name: p.name,
              img: p.thumbnail_image || "/default-img.jpg",
              offer: offer,
              id: p.id,
              slug: p.product_slug || p.slug || ""
            }));
            setGridData([{
              title: section.label || "Top Selection (Category)",
              mainItem: {
                name: prods[0].name,
                img: prods[0].thumbnail_image || "/default-img.jpg",
                offer: offer,
                id: prods[0].id,
                slug: prods[0].product_slug || prods[0].slug || ""
              },
              sideItems: side
            }]);
            return;
          }
        } catch (e) {
          console.warn("FeaturedProductGrid products fetch failed:", e);
        }
      }

      if (data && data.length > 0) {
        setGridData(data);
      }
    };

    fetchDynamicData();
  }, [section, data]);

  if (!gridData || gridData.length === 0) return null;

  const getSafeLink = (item) => {
    if (!item) return "/products";
    if (item.item_type === "category" || (item.slug && !item.id)) {
      return getCategoryUrl(item.slug, item.name || item.title);
    }
    const url = getProductUrl(item);
    return url && url !== "#" ? url : "/products";
  };

  const getSectionViewAllUrl = (catTitle) => {
    return getViewAllUrl({
      viewAllUrl: section?.view_all_url,
      categorySlug: section?.category_slug,
      apiAction: section?.api_action,
      title: catTitle || section?.label || ""
    });
  };

  const isMobileView = isMobile || (typeof window !== 'undefined' && window.innerWidth < 992);

  // --- MOBILE VIEW LAYOUT ---
  if (isMobileView) {
    return (
      <div className="pm-mob-full-bleed m-0 p-0">
        <div 
          className="d-flex flex-column m-0 p-0"
          style={{ gap: "var(--home-gap, 10px)" }}
        >
          {gridData.map((cat, idx) => {
            const mainItem = cat.mainItem || (cat.items && cat.items[0]);
            const sideItems = (cat.sideItems && cat.sideItems.length > 0) 
              ? cat.sideItems.slice(0, 2) 
              : ((cat.items && cat.items.slice(1, 3)) || []);

            return (
              <div key={idx} className="col-12 p-0">
                <div 
                  className="pm-mob-full-bleed border bg-white rounded-3 d-flex flex-column shadow-sm p-1"
                  style={{ overflow: "hidden" }}
                >
                  {/* Header */}
                  <div 
                    className="d-flex justify-content-between align-items-center border-bottom"
                    style={{ padding: "8px 10px" }}
                  >
                    <h4 
                      className="pm-home-section-title m-0 section-title" 
                    >
                      {cat.title || section?.label || "Top Selection (Category)"}
                    </h4>
                    <Link 
                      to={getSectionViewAllUrl(cat.title)}
                      className="pm-home-view-all-btn"
                      aria-label="View all items"
                    >
                      View All <span className="ms-1" style={{ fontSize: "12px", lineHeight: "1" }}>›</span>
                    </Link>
                  </div>

                  {/* Content: 3 Products with Equal Image Dimensions */}
                  <div className="d-flex align-items-stretch m-0 p-0 flex-grow-1">
                    <div className="row w-100 m-0 p-0 align-items-stretch">
                      {/* Left Column: Main Product Card */}
                      <div className="col-6 p-2 d-flex flex-column justify-content-center align-items-center">
                        {mainItem && (
                          <Link
                            to={getSafeLink(mainItem)}
                            className="d-flex flex-column justify-content-center align-items-center text-decoration-none text-dark w-100 p-0 m-0"
                          >
                            <div 
                              className="w-100 position-relative m-0 p-0 d-flex justify-content-center align-items-center" 
                              style={{ minWidth: 0, aspectRatio: '1/1', maxHeight: '160px' }}
                            >
                              <img
                                src={resolveImageUrl(mainItem.img || mainItem.thumbnail_image || mainItem.image_url)}
                                alt={mainItem.name || mainItem.title || ""}
                                className="zoom-hover m-0 p-0"
                                loading="lazy"
                                style={{ 
                                  objectFit: "contain", 
                                  width: "100%", 
                                  height: "100%", 
                                  maxHeight: "155px",
                                  padding: "4px"
                                }}
                              />
                            </div>
                            <div className="w-100 text-center mt-2">
                              <p 
                                className="m-0 p-0 pri fw-semibold text-truncate w-100"
                                style={{ fontSize: '12px', color: '#1f2937', lineHeight: '1.25' }}
                                title={mainItem.name || mainItem.title}
                              >
                                {mainItem.name || mainItem.title}
                              </p>
                              <p 
                                className="m-0 p-0 offer fw-bold text-center w-100 mt-0.5"
                                style={{ fontSize: '12px', color: '#059669' }}
                              >
                                {mainItem.offer || section?.badge_text || "Min. 30% off"}
                              </p>
                            </div>
                          </Link>
                        )}
                      </div>

                      {/* Right Column: 2 Stacked Product Cards with Equal Image Dimensions */}
                      <div className="col-6 p-0 border-start d-flex flex-column justify-content-between">
                        {sideItems.map((item, i) => (
                          <div 
                            key={i}
                            className={`p-2 d-flex flex-column justify-content-center align-items-center ${i > 0 ? "border-top" : ""}`}
                          >
                            <Link
                              to={getSafeLink(item)}
                              className="d-flex flex-column justify-content-center align-items-center text-decoration-none text-dark w-100 p-0 m-0"
                            >
                              <div 
                                className="w-100 position-relative m-0 p-0 d-flex justify-content-center align-items-center" 
                                style={{ minWidth: 0, aspectRatio: '1/1', maxHeight: '160px' }}
                              >
                                <img
                                  src={resolveImageUrl(item.img || item.thumbnail_image || item.image_url)}
                                  alt={item.name || item.title || ""}
                                  className="zoom-hover m-0 p-0"
                                  loading="lazy"
                                  style={{ 
                                    objectFit: "contain", 
                                    width: "100%", 
                                    height: "100%", 
                                    maxHeight: "155px",
                                    padding: "4px"
                                  }}
                                />
                              </div>
                              <div className="w-100 text-center mt-2">
                                <p 
                                  className="m-0 p-0 pri text-center fw-semibold text-truncate w-100" 
                                  style={{ fontSize: '12px', color: '#1f2937', lineHeight: '1.25' }}
                                  title={item.name || item.title}
                                >
                                  {item.name || item.title}
                                </p>
                                <p 
                                  className="m-0 p-0 offer fw-bold text-center w-100 mt-0.5"
                                  style={{ fontSize: '12px', color: '#059669' }}
                                >
                                  {item.offer || section?.badge_text || "Min. 30% off"}
                                </p>
                              </div>
                            </Link>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      </div>
    );
  }

  // --- DESKTOP VIEW LAYOUT (Spotlight 1+2 cards + optional Left/Right Big Banner) ---
  const catCfg = section?.category_config || {};
  const deskFmt = String(catCfg.desktop_home_format || section?.layout_format || "").trim();
  const sideBannerRaw = catCfg.desktop_image || "";
  const hasSideBanner =
    Boolean(sideBannerRaw) &&
    ["banner_left", "banner_right", "2_col_banner_left", "2_col_banner_right", "left", "right"].includes(deskFmt);
  const bannerPos = hasSideBanner
    ? (deskFmt.includes("right") ? "right" : "left")
    : null;
  const sideBannerSrc = hasSideBanner ? resolveImageUrl(sideBannerRaw) : null;
  const isSingleCard = gridData.length === 1;
  const sectionBgColor =
    section?.bg_color ||
    (section?.background_image_url && (section.background_image_url.startsWith("#") || section.background_image_url.toLowerCase().startsWith("rgb"))
      ? section.background_image_url
      : null);

  const renderDesktopBanner = () => (
    <Link
      to={getSectionViewAllUrl(gridData[0]?.title)}
      className="fg-desktop-banner-link d-block w-100 h-100 overflow-hidden bg-white border position-relative text-decoration-none"
    >
      <img
        src={sideBannerSrc}
        alt={gridData[0]?.title || section?.label || "Featured Collection"}
        className="fg-desktop-banner-img w-100 h-100"
        loading="lazy"
      />
    </Link>
  );

  return (
    <div
      className={`fg-desktop-shell w-100 m-0 p-0 ${bannerPos ? `fg-has-banner fg-banner-${bannerPos}` : ""}`}
    >
      <div
        className={`fg-desktop-row ${isSingleCard && !bannerPos ? "fg-single" : ""}`}
        data-count={gridData.length}
        data-banner={bannerPos || "none"}
      >
        {bannerPos === "left" && (
          <div className="fg-desktop-banner-col">{renderDesktopBanner()}</div>
        )}

        <div className={`fg-desktop-cards-wrap ${isSingleCard ? "fg-wrap-single" : ""}`} data-count={gridData.length}>
          {gridData.map((cat, idx) => (
            <div key={idx} className="fg-desktop-col">
              <div
                className="fg-desktop-card border bg-white h-100 d-flex flex-column"
                style={sectionBgColor ? { backgroundColor: sectionBgColor } : undefined}
              >
                {/* Header */}
                <div className="fg-desktop-card-header d-flex justify-content-between align-items-center">
                  <h4 className="m-0 pm-home-section-title">{cat.title}</h4>
                  <Link
                    to={getSectionViewAllUrl(cat.title)}
                    className="border-0 bg-primary text-white rounded-circle d-flex justify-content-center align-items-center text-decoration-none shadow-sm flex-shrink-0"
                    style={{ width: "26px", height: "26px" }}
                    aria-label="View category"
                  >
                    <FaChevronRight size={13} />
                  </Link>
                </div>

                {/* Content: 1 Main (Left) + 2 Stacked (Right) */}
                <div className="fg-desktop-spotlight border-top flex-grow-1">
                  {/* Main Item */}
                  <div className="fg-spot-main d-flex flex-column justify-content-center">
                    {cat.mainItem && (
                      <Link
                        to={getSafeLink(cat.mainItem)}
                        className="fg-spot-tile d-flex flex-column justify-content-center align-items-center text-decoration-none text-dark w-100 h-100"
                      >
                        <div className="fg-spot-img-box w-100 position-relative overflow-hidden bg-white">
                          <img
                            src={resolveImageUrl(cat.mainItem.img)}
                            alt={cat.mainItem.name}
                            className="fg-spot-img zoom-hover"
                            loading="lazy"
                          />
                        </div>
                        <p className="fg-spot-title m-0 text-center fw-semibold text-truncate w-100">
                          {cat.mainItem.name}
                        </p>
                        <p className="fg-spot-offer m-0 text-success fw-semibold text-center w-100">
                          {cat.mainItem.offer || section?.badge_text || "Min. 30% off"}
                        </p>
                      </Link>
                    )}
                  </div>

                  {/* Side 2 Stacked Items */}
                  <div className="fg-spot-side border-start d-flex flex-column justify-content-between">
                    {(cat.sideItems || []).slice(0, 2).map((item, i) => (
                      <Link
                        key={i}
                        to={getSafeLink(item)}
                        className={`fg-spot-tile d-flex flex-column justify-content-center align-items-center text-decoration-none text-dark w-100 flex-grow-1 ${i > 0 ? "border-top" : ""}`}
                      >
                        <div className="fg-spot-img-box w-100 position-relative overflow-hidden bg-white">
                          <img
                            src={resolveImageUrl(item.img)}
                            alt={item.name}
                            className="fg-spot-img zoom-hover"
                            loading="lazy"
                          />
                        </div>
                        <p className="fg-spot-title m-0 text-center fw-semibold text-truncate w-100">
                          {item.name}
                        </p>
                        <span className="fg-spot-offer m-0 text-success fw-semibold text-center w-100">
                          {item.offer || section?.badge_text || "Top offer"}
                        </span>
                      </Link>
                    ))}
                  </div>
                </div>
              </div>
            </div>
          ))}
        </div>

        {bannerPos === "right" && (
          <div className="fg-desktop-banner-col">{renderDesktopBanner()}</div>
        )}
      </div>
    </div>
  );
}
