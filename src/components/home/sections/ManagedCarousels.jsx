import React, { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { MdKeyboardArrowRight } from "react-icons/md";
import { API_ENDPOINTS, resolveImageUrl } from "../../../config/apiEndpoints";
import { getCategoryUrl, getProductUrl } from "../../../utils/seo";
import ProductCard from "../products/ProductCard";

function isDarkHex(color) {
  if (!color || typeof color !== "string") return false;
  const m = color.trim().match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
  if (!m) return false;
  let hex = m[1];
  if (hex.length === 3) hex = hex.split("").map((c) => c + c).join("");
  const r = parseInt(hex.slice(0, 2), 16);
  const g = parseInt(hex.slice(2, 4), 16);
  const b = parseInt(hex.slice(4, 6), 16);
  return (0.299 * r + 0.587 * g + 0.114 * b) / 255 < 0.55;
}

function getReviewBadgeText(showReview, reviewDesign) {
  if (!showReview) return undefined;
  if (reviewDesign === "stars") return "★★★★★ 4.9";
  if (reviewDesign === "testimonial") return "Top Rated";
  return "4.8 ★";
}

function getOfferLabel(item, showOffer, offerDesign) {
  const base = item.tag || item.discount || (showOffer ? "Special Offer" : "");
  if (!base) return "";
  if (offerDesign === "percentage_tag") return base.includes("%") ? base : `Up to 40% Off`;
  if (offerDesign === "flat_badge") return base.includes("Flat") ? base : `Flat Deal • ${base}`;
  return base;
}

function LockedImage({ src, alt, aspectRatio = "1 / 1", padding = "6px", objectFit = "contain" }) {
  return (
    <div
      className="position-relative w-100 bg-white overflow-hidden flex-shrink-0"
      style={{ aspectRatio }}
    >
      <img
        src={resolveImageUrl(src || "")}
        alt={alt || ""}
        decoding="async"
        style={{
          position: "absolute",
          inset: 0,
          width: "100%",
          height: "100%",
          padding,
          boxSizing: "border-box",
          objectFit,
          objectPosition: "center",
        }}
        onError={(e) => {
          e.currentTarget.onerror = null;
          e.currentTarget.src = "/default-img.jpg";
        }}
      />
    </div>
  );
}

function CategoryTile({ item, aspectRatio = "1 / 1", showOffer, offerDesign }) {
  const offerText = getOfferLabel(item, showOffer, offerDesign);
  return (
    <Link
      to={item.url || getCategoryUrl(item, item.name)}
      className="cat-home-tile pm-managed-carousel-card d-flex flex-column w-100 h-100 bg-white border text-decoration-none overflow-hidden position-relative"
      style={{ borderColor: "rgba(0,0,0,0.08)", borderRadius: "8px" }}
    >
      {showOffer && offerDesign === "ribbon" && offerText && (
        <span
          className="position-absolute top-0 end-0 badge bg-danger"
          style={{ zIndex: 3, borderRadius: "0 0 0 6px", fontSize: "10px" }}
        >
          {offerText}
        </span>
      )}
      <LockedImage src={item.image} alt={item.name} aspectRatio={aspectRatio} />
      <div className="p-2 text-center border-top bg-white mt-auto" style={{ borderColor: "#f1f5f9" }}>
        <div className="pm-cat-card-title fw-bold text-dark text-truncate" style={{ fontSize: "0.82rem" }}>
          {item.name}
        </div>
        {offerText && offerDesign !== "ribbon" && (
          <div className="pm-cat-card-offer fw-bold text-success text-truncate" style={{ fontSize: "0.72rem" }}>
            {offerText}
          </div>
        )}
      </div>
    </Link>
  );
}

function ListStackRow({ item, isCategory, showReview, reviewDesign, showOffer, offerDesign }) {
  const href = isCategory ? (item.url || getCategoryUrl(item, item.name)) : getProductUrl(item);
  const title = item.title || item.name;
  const offerText = isCategory ? getOfferLabel(item, showOffer, offerDesign) : item.discount;
  const reviewBadge = !isCategory ? getReviewBadgeText(showReview, reviewDesign) : null;
  const salePrice = !isCategory ? Math.round(Number(item.price || 0)) : 0;
  const mrpPrice = !isCategory ? Math.round(Number(item.originalPrice || 0)) : 0;

  return (
    <Link
      to={href}
      className="d-flex align-items-center gap-3 bg-white rounded-2 border p-2 text-decoration-none text-dark overflow-hidden"
      style={{ borderColor: "#e2e8f0" }}
    >
      <div style={{ width: "80px", flexShrink: 0 }} className="rounded-2 overflow-hidden border bg-white">
        <LockedImage src={item.image} alt={title} aspectRatio="1 / 1" padding="4px" />
      </div>
      <div className="flex-grow-1 min-w-0">
        <div className="fw-semibold text-dark text-truncate" style={{ fontSize: "0.9rem" }}>
          {title}
        </div>
        {!isCategory && salePrice > 0 && (
          <div className="d-flex align-items-baseline gap-2 mt-1 flex-wrap">
            <span className="fw-bold text-dark" style={{ fontSize: "0.95rem" }}>₹{salePrice}</span>
            {mrpPrice > salePrice && (
              <span className="text-muted text-decoration-line-through" style={{ fontSize: "0.75rem" }}>₹{mrpPrice}</span>
            )}
            {offerText && (
              <span className="text-success fw-bold" style={{ fontSize: "0.75rem" }}>{offerText}</span>
            )}
          </div>
        )}
        {isCategory && offerText && (
          <div className="text-success fw-semibold mt-1" style={{ fontSize: "0.76rem" }}>{offerText}</div>
        )}
        {reviewBadge && (
          <span className="badge bg-success-subtle text-success border mt-1" style={{ fontSize: "10px" }}>
            {reviewBadge}
          </span>
        )}
      </div>
      <MdKeyboardArrowRight size={20} className="text-muted flex-shrink-0" />
    </Link>
  );
}

/**
 * CarouselDesignRenderer — shared renderer for Doc 8 Manage Carousels
 * (used both inside `SectionRenderer` for exact `home_sections` placement
 * and inside `ManagedCarousels` for Other Pages & User Dashboard).
 */
export function CarouselDesignRenderer({ carousel, isMobile = false }) {
  if (!carousel || !Array.isArray(carousel.items) || carousel.items.length === 0) {
    return null;
  }

  const c = carousel;
  const isMob = Boolean(isMobile);
  const isCategory = c.carousel_type === "category";
  const bgColor = isMob ? (c.mobile_bg_color || "#ffffff") : (c.desktop_bg_color || "#ffffff");
  const bgImg = isMob ? c.mobile_bg_image : c.desktop_bg_image;
  const dark = Boolean(bgImg) || isDarkHex(bgColor);

  const showTitle = c.show_title === undefined ? true : Number(c.show_title) !== 0;
  const showSlogan = Number(c.show_slogan) === 1 && Boolean(c.slogan);
  const viewAllUrl = c.view_all_url || (isCategory ? "/category" : "/products/bestsellers");

  const showReview = isMob ? Number(c.mobile_show_in_review) === 1 : Number(c.show_in_review) === 1;
  const reviewDesign = isMob ? (c.mobile_review_design_type || "") : (c.review_design_type || "");
  const showOffer = isMob ? Number(c.mobile_show_in_offer) === 1 : Number(c.show_in_offer) === 1;
  const offerDesign = isMob ? (c.mobile_offer_design_type || "") : (c.offer_design_type || "");
  const reviewBadge = getReviewBadgeText(showReview, reviewDesign);

  const design = isMob ? (c.mobile_home_design || "design-1") : (c.desktop_home_design || "design-1");
  const mobFormat = c.mobile_carousel_format || "2.5";

  const renderCard = (item, idx, extraProps = {}) => {
    if (isCategory) {
      return (
        <CategoryTile
          item={item}
          aspectRatio={extraProps.aspectRatio || (mobFormat === "5.2" && isMob ? "5 / 2" : "1 / 1")}
          showOffer={showOffer}
          offerDesign={offerDesign}
        />
      );
    }
    const badgeVal = extraProps.highlightBadge || reviewBadge || (item.discount ? item.discount : undefined);
    return (
      <ProductCard
        product={{
          ...item,
          slug: item.slug,
          url: getProductUrl(item),
          badge: badgeVal,
        }}
        variant={extraProps.variant || "carousel"}
        index={idx}
        style={{ width: "100%" }}
      />
    );
  };

  let body = null;

  if (isMob) {
    if (design === "design-3") {
      // Mobile Design 3: Vertical List Stack
      body = (
        <div className="d-flex flex-column" style={{ gap: "8px" }}>
          {c.items.slice(0, 6).map((item, idx) => (
            <ListStackRow
              key={item.id || idx}
              item={item}
              isCategory={isCategory}
              showReview={showReview}
              reviewDesign={reviewDesign}
              showOffer={showOffer}
              offerDesign={offerDesign}
            />
          ))}
        </div>
      );
    } else if (design === "design-2") {
      // Mobile Design 2: Single Card / Format Swiper (1.1 / 5.2 / 2.5)
      const flexBasis = mobFormat === "1.1" ? "88%" : (mobFormat === "5.2" ? "76%" : "42%");
      body = (
        <div
          className="pm-managed-carousel-grid d-flex flex-nowrap overflow-x-auto pb-1"
          style={{ gap: isMob ? "4px" : "8px", scrollSnapType: "x mandatory", scrollbarWidth: "none", WebkitOverflowScrolling: "touch" }}
        >
          {c.items.map((item, idx) => (
            <div
              key={item.id || idx}
              className="d-flex"
              style={{ flex: `0 0 ${flexBasis}`, minWidth: flexBasis, scrollSnapAlign: "start" }}
            >
              {renderCard(item, idx, { aspectRatio: mobFormat === "5.2" ? "5 / 2" : "1 / 1" })}
            </div>
          ))}
        </div>
      );
    } else {
      // Mobile Design 1: 2-Column Grid
      body = (
        <div
          className="pm-managed-carousel-grid"
          style={{
            display: "grid",
            gridTemplateColumns: "repeat(2, minmax(0, 1fr))",
            gap: "4px",
          }}
        >
          {c.items.slice(0, 6).map((item, idx) => (
            <div key={item.id || idx} className="d-flex min-w-0">
              {renderCard(item, idx, { aspectRatio: mobFormat === "5.2" ? "5 / 2" : "1 / 1" })}
            </div>
          ))}
        </div>
      );
    }
  } else {
    // Desktop
    if (design === "design-1") {
      // Desktop Design 1: Classic 4-Box Grid
      body = (
        <div
          style={{
            display: "grid",
            gridTemplateColumns: "repeat(4, minmax(0, 1fr))",
            gap: "10px",
          }}
        >
          {c.items.slice(0, 8).map((item, idx) => (
            <div key={item.id || idx} className="d-flex min-w-0">
              {renderCard(item, idx)}
            </div>
          ))}
        </div>
      );
    } else if (design === "design-3") {
      // Desktop Design 3: Cards & Badges (prominent rating/discount pills, 5-up grid)
      body = (
        <div
          style={{
            display: "grid",
            gridTemplateColumns: "repeat(5, minmax(0, 1fr))",
            gap: "10px",
          }}
        >
          {c.items.slice(0, 10).map((item, idx) => (
            <div key={item.id || idx} className="d-flex min-w-0">
              {renderCard(item, idx, {
                highlightBadge: item.discount || reviewBadge || "HOT PICK",
              })}
            </div>
          ))}
        </div>
      );
    } else if (design === "design-4") {
      // Desktop Design 4: Hero Highlight (1 large card left + 3/6 compact cards right)
      const [hero, ...rest] = c.items;
      const sideItems = rest.slice(0, 3);
      body = (
        <div
          style={{
            display: "grid",
            gridTemplateColumns: "minmax(0, 1.35fr) minmax(0, 2fr)",
            gap: "10px",
            alignItems: "stretch",
          }}
        >
          <div className="d-flex min-w-0">
            {renderCard(hero, 0, {
              aspectRatio: "4 / 4",
              highlightBadge: reviewBadge || "FEATURED",
            })}
          </div>
          <div
            style={{
              display: "grid",
              gridTemplateColumns: `repeat(${Math.max(1, Math.min(3, sideItems.length))}, minmax(0, 1fr))`,
              gap: "10px",
            }}
          >
            {sideItems.map((item, idx) => (
              <div key={item.id || idx} className="d-flex min-w-0">
                {renderCard(item, idx + 1)}
              </div>
            ))}
          </div>
        </div>
      );
    } else {
      // Desktop Design 2: Horizontal Scroll Carousel
      body = (
        <div
          className="d-flex flex-nowrap overflow-x-auto pb-1"
          style={{ gap: "10px", scrollSnapType: "x mandatory", scrollbarWidth: "none", WebkitOverflowScrolling: "touch" }}
        >
          {c.items.map((item, idx) => (
            <div
              key={item.id || idx}
              className="d-flex"
              style={{ flex: "0 0 19.2%", minWidth: "185px", scrollSnapAlign: "start" }}
            >
              {renderCard(item, idx)}
            </div>
          ))}
        </div>
      );
    }
  }

  return (
    <section
      className="pm-managed-carousel-section w-100 shadow-sm"
      style={{
        backgroundColor: bgColor,
        backgroundImage: bgImg ? `url(${resolveImageUrl(bgImg)})` : undefined,
        backgroundSize: bgImg ? "cover" : undefined,
        backgroundPosition: bgImg ? "center" : undefined,
        border: "1px solid #e2e8f0",
        borderRadius: isMob ? "0" : "12px",
        padding: isMob ? "10px 4px" : "12px",
        overflow: "hidden",
        contain: "layout style",
      }}
    >
      {(showTitle || showSlogan) && (
        <div className="pm-home-section-header mb-2 px-0">
          <div className="d-flex align-items-center gap-2 flex-wrap min-w-0">
            {showTitle && (
              <h3
                className="pm-home-section-title mb-0"
                style={{ color: dark ? "#fff" : "#0f172a", fontSize: isMob ? "1rem" : undefined }}
              >
                {c.title}
              </h3>
            )}
            {showSlogan && (
              <span
                className="badge rounded-pill fw-semibold"
                style={{
                  fontSize: "11px",
                  backgroundColor: dark ? "rgba(255,255,255,0.2)" : "rgba(13,110,253,0.10)",
                  color: dark ? "#fff" : "#0d6efd",
                }}
              >
                {c.slogan}
              </span>
            )}
          </div>
          <Link
            to={viewAllUrl}
            className={dark ? "pm-home-view-all-pill" : "pm-home-view-all-btn"}
            style={{ whiteSpace: "nowrap" }}
          >
            View All <MdKeyboardArrowRight size={16} />
          </Link>
        </div>
      )}
      {body}
    </section>
  );
}

/**
 * ManagedCarousels — fetches and renders active Product & Category carousels
 * for Other Pages & User Dashboard (Home Page carousels now render at their
 * exact `Before / After` position inside `home_sections` via `SectionRenderer`).
 */
export default function ManagedCarousels({ device, page = "home", className = "" }) {
  const [resolvedDevice, setResolvedDevice] = useState(() => {
    if (device === "desktop" || device === "mobile") return device;
    if (typeof window === "undefined") return "desktop";
    return window.matchMedia("(min-width: 992px)").matches ? "desktop" : "mobile";
  });
  const [carousels, setCarousels] = useState([]);

  useEffect(() => {
    if (device === "desktop" || device === "mobile") {
      setResolvedDevice(device);
      return;
    }
    if (typeof window === "undefined") return;
    const mq = window.matchMedia("(min-width: 992px)");
    const sync = () => setResolvedDevice(mq.matches ? "desktop" : "mobile");
    sync();
    mq.addEventListener?.("change", sync);
    return () => mq.removeEventListener?.("change", sync);
  }, [device]);

  useEffect(() => {
    let active = true;
    const isDesktopViewport = typeof window !== "undefined" && window.matchMedia("(min-width: 992px)").matches;
    if ((resolvedDevice === "desktop" && !isDesktopViewport) || (resolvedDevice === "mobile" && isDesktopViewport)) {
      return;
    }

    fetch(`${API_ENDPOINTS.CAROUSELS(resolvedDevice, page)}&_t=${Date.now()}`, { cache: "no-store" })
      .then((res) => (res.ok ? res.json() : null))
      .then((json) => {
        if (!active || !json?.success || !Array.isArray(json.data)) return;
        setCarousels(json.data.filter((c) => Array.isArray(c.items) && c.items.length > 0));
      })
      .catch(() => {});

    return () => {
      active = false;
    };
  }, [resolvedDevice, page]);

  if (carousels.length === 0) return null;

  return (
    <div className={`d-flex flex-column gap-3 ${className}`}>
      {carousels.map((c) => (
        <CarouselDesignRenderer
          key={c.id}
          carousel={c}
          isMobile={resolvedDevice === "mobile"}
        />
      ))}
    </div>
  );
}
