import React from "react";
import { Link } from "react-router-dom";
import { MdKeyboardArrowRight } from "react-icons/md";
import { resolveImageUrl } from "../../../config/apiEndpoints";
import { getCategoryUrl, getProductUrl } from "../../../utils/seo";

/**
 * Helper to detect dark background colors so header text stays legible.
 */
function isDarkColor(color) {
  if (!color || typeof color !== "string") return false;
  const c = color.trim();
  const hexMatch = c.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
  if (!hexMatch) return false;
  let hex = hexMatch[1];
  if (hex.length === 3) {
    hex = hex.split("").map((ch) => ch + ch).join("");
  }
  const r = parseInt(hex.slice(0, 2), 16);
  const g = parseInt(hex.slice(2, 4), 16);
  const b = parseInt(hex.slice(4, 6), 16);
  const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
  return luminance < 0.55;
}

function getItemLink(item) {
  if (!item) return "/products";
  if (item.url && typeof item.url === "string") return item.url;
  if (item.item_type === "product") return getProductUrl(item);
  return getCategoryUrl(item, item.name);
}

const GRID_GAP_STYLE = { "--bs-gutter-x": "4px", "--bs-gutter-y": "4px" };

function ItemTile({ item, compact = false, mosaicStyle = false }) {
  const name = item?.name || item?.title || "Item";
  const imgSrc = resolveImageUrl(item?.image || "");
  const offer = item?.offer_label || item?.tag || "";
  const link = getItemLink(item);
  const isProduct = item?.item_type === "product";
  const price = Number(item?.price || 0);
  const regPrice = Number(item?.regular_price || 0);

  return (
    <Link
      to={link}
      className={`cat-home-tile d-flex flex-column w-100 h-100 bg-white ${mosaicStyle ? "rounded-1" : "rounded-2"} border text-decoration-none overflow-hidden`}
      style={{
        minWidth: 0,
        borderColor: "rgba(0, 0, 0, 0.08)",
      }}
    >
      {/* Position-locked image slot -> ZERO layout shift, ZERO overflow/underflow */}
      <div
        className="position-relative w-100 bg-white overflow-hidden flex-shrink-0"
        style={
          mosaicStyle
            ? { aspectRatio: "4 / 3" }
            : { height: compact ? "94px" : "128px" }
        }
      >
        <img
          src={imgSrc}
          alt={name}
          decoding="async"
          className="cat-home-tile-img"
          style={{
            position: "absolute",
            inset: 0,
            width: "100%",
            height: "100%",
            maxWidth: "100%",
            maxHeight: "100%",
            padding: "6px",
            boxSizing: "border-box",
            objectFit: "contain",
            objectPosition: "center",
            display: "block",
          }}
          onError={(e) => {
            e.currentTarget.onerror = null;
            e.currentTarget.src = "/default-img.jpg";
          }}
        />
      </div>
      <div
        className={`text-center bg-white border-top flex-grow-1 d-flex flex-column justify-content-center ${mosaicStyle ? "p-2" : ""}`}
        style={
          mosaicStyle
            ? { borderColor: "#f1f5f9", minHeight: "52px" }
            : {
                borderColor: "#f1f5f9",
                padding: compact ? "5px 5px" : "6px 6px",
                minHeight: compact ? "38px" : "44px",
              }
        }
      >
        <div
          className="pm-cat-card-title fw-bold text-dark text-truncate"
          style={
            mosaicStyle
              ? { fontSize: "0.85rem", lineHeight: "1.25", marginBottom: offer ? "2px" : 0 }
              : { fontSize: compact ? "11px" : "11.5px", lineHeight: "1.2" }
          }
          title={name}
        >
          {name}
        </div>
        {isProduct && price > 0 ? (
          <div className="d-flex align-items-center justify-content-center gap-1 mt-0.5" style={{ fontSize: mosaicStyle ? "0.78rem" : (compact ? "10px" : "11px") }}>
            <span className="fw-bold text-dark">₹{Math.round(price)}</span>
            {regPrice > price && (
              <span className="text-muted text-decoration-line-through" style={{ fontSize: "0.7rem" }}>
                ₹{Math.round(regPrice)}
              </span>
            )}
            {offer && <span className="fw-bold text-success" style={{ fontSize: "0.7rem" }}>{offer}</span>}
          </div>
        ) : offer ? (
          <div
            className="pm-cat-card-offer fw-bold text-success text-truncate"
            style={
              mosaicStyle
                ? { fontSize: "0.75rem", color: "#16a34a" }
                : { fontSize: compact ? "10px" : "10.5px", lineHeight: "1.2", marginTop: "2px" }
            }
          >
            {offer}
          </div>
        ) : null}
      </div>
    </Link>
  );
}

/**
 * Position-locked BannerCard:
 * Uses `position: absolute; inset: 0` inside a container whose height is governed strictly
 * by the sibling grid rows (desktop) or fixed height (mobile). That prevents tall/portrait
 * images (e.g. 560x598 webp) from expanding the row mid-scroll and causing scroll jumps.
 */
function BannerCard({ imageUrl, alt, to, isMobile, position }) {
  if (!imageUrl) return null;
  const resolved = resolveImageUrl(imageUrl);
  return (
    <Link
      to={to}
      className="cat-home-banner position-relative d-block w-100 rounded-3 overflow-hidden bg-white border shadow-sm text-decoration-none"
      style={{
        borderColor: "rgba(15, 23, 42, 0.08)",
        height: isMobile ? "200px" : "100%",
        minHeight: isMobile ? "200px" : "240px",
      }}
    >
      <img
        src={resolved}
        alt={alt}
        decoding="async"
        data-banner-position={position || "default"}
        className="cat-home-banner-img"
        style={{
          position: "absolute",
          inset: 0,
          width: "100%",
          height: "100%",
          objectFit: "cover",
          objectPosition: "center",
          display: "block",
        }}
        onError={(e) => {
          e.currentTarget.onerror = null;
          e.currentTarget.src = "/default-img.jpg";
        }}
      />
    </Link>
  );
}

function EmptyItemsPanel({ name, slogan, viewAllUrl, isMobile }) {
  return (
    <div
      className="w-100 h-100 bg-white rounded-3 border d-flex flex-column align-items-center justify-content-center text-center p-4"
      style={{
        borderColor: "rgba(15, 23, 42, 0.08)",
        minHeight: isMobile ? "140px" : "260px",
      }}
    >
      <div className="fw-bold text-dark mb-1" style={{ fontSize: isMobile ? "15px" : "18px" }}>
        {name}
      </div>
      <div className="text-muted small mb-3">
        {slogan || "Explore our latest collection and custom options."}
      </div>
      <Link
        to={viewAllUrl}
        className="btn btn-primary btn-sm px-3 fw-semibold d-inline-flex align-items-center gap-1"
      >
        Explore {name} <MdKeyboardArrowRight size={16} />
      </Link>
    </div>
  );
}

function QuadCard({ items = [], compact = false }) {
  const slice = items.slice(0, 4);
  if (slice.length === 0) return null;
  return (
    <div className="bg-white rounded-3 border p-2 w-100 h-100 shadow-sm" style={{ borderColor: "rgba(15, 23, 42, 0.08)" }}>
      <div className="row g-2 h-100" style={GRID_GAP_STYLE}>
        {slice.map((item, idx) => (
          <div className="col-6 d-flex" key={item.id || idx}>
            <ItemTile item={item} compact={compact} />
          </div>
        ))}
      </div>
    </div>
  );
}

function SpotlightCard({ items = [], compact = false }) {
  const main = items[0];
  const side = items.slice(1, 3);
  if (!main) return null;
  return (
    <div className="bg-white rounded-3 border p-2 w-100 h-100 shadow-sm" style={{ borderColor: "rgba(15, 23, 42, 0.08)" }}>
      <div className="row g-2 h-100 align-items-stretch" style={GRID_GAP_STYLE}>
        <div className={side.length > 0 ? "col-6 d-flex" : "col-12 d-flex"}>
          <ItemTile item={main} compact={compact} />
        </div>
        {side.length > 0 && (
          <div className="col-6 d-flex flex-column gap-2">
            {side.map((item, idx) => (
              <div className="flex-grow-1 d-flex" key={item.id || idx}>
                <ItemTile item={item} compact={true} />
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}

/**
 * CategoryHomeSection
 * Renders categories added/configured from Admin (`add-main-category.php` / `edit-category.php`)
 * that are synced to `home_sections` with `section_type = 'category_home_section'`.
 */
function CategoryHomeSection({ section = {}, isMobile = false }) {
  const layout = section.category_layout;
  if (!layout) return null;

  const {
    name = section.label || "Featured Category",
    slug = "",
    url = "",
    design = "home_design_1",
    format = "banner_left",
    layout: mobileLayout = "banner_top",
    image_position = null,
    image = "",
    bg_color = "",
    bg_image = "",
    slogan = "",
    items = [],
  } = layout;

  const viewAllUrl = url || getCategoryUrl(slug, name);
  const bgColor = (bg_color || "").trim();
  const hasBgImage = Boolean(bg_image);
  const darkHeader = hasBgImage || isDarkColor(bgColor);

  const containerStyle = {
    backgroundColor: bgColor || "#ffffff",
    backgroundImage: hasBgImage ? `url(${resolveImageUrl(bg_image)})` : undefined,
    backgroundSize: hasBgImage ? "cover" : undefined,
    backgroundPosition: hasBgImage ? "center" : undefined,
    border: bgColor || hasBgImage ? "1px solid rgba(15, 23, 42, 0.06)" : "1px solid #e2e8f0",
    padding: isMobile ? "10px" : "12px",
    overflow: "hidden",
    contain: "layout style",
  };

  const effectivePos = (() => {
    if (image_position) return image_position;
    if (isMobile) {
      if (mobileLayout === "banner_bottom" || mobileLayout === "vertical_banner_bottom") return "bottom";
      if (mobileLayout === "banner_top" || mobileLayout === "vertical_banner_top") return "top";
      return null;
    }
    if (format === "banner_right" || format === "2_col_banner_right" || format === "right") return "right";
    if (format === "banner_left" || format === "2_col_banner_left" || format === "left") return "left";
    return null;
  })();

  const showBanner = Boolean(image) && effectivePos !== null;

  const header = (
    <div className="pm-home-section-header mb-2 px-0">
      <div className="d-flex align-items-center gap-2 flex-wrap min-w-0">
        <h3
          className="pm-home-section-title mb-0"
          style={{
            color: darkHeader ? "#ffffff" : "#0f172a",
            fontSize: isMobile ? "1rem" : undefined,
          }}
        >
          {name}
        </h3>
        {slogan && (
          <span
            className="badge rounded-pill fw-semibold"
            style={{
              fontSize: "11px",
              backgroundColor: darkHeader ? "rgba(255,255,255,0.2)" : "rgba(13,110,253,0.10)",
              color: darkHeader ? "#ffffff" : "#0d6efd",
            }}
          >
            {slogan}
          </span>
        )}
      </div>
      <Link
        to={viewAllUrl}
        className={darkHeader ? "pm-home-view-all-pill" : "pm-home-view-all-btn"}
        style={{ whiteSpace: "nowrap" }}
      >
        View All <MdKeyboardArrowRight size={16} />
      </Link>
    </div>
  );

  // ---------------- MOBILE VERTICAL LAYOUT ----------------
  if (isMobile) {
    const mobileLimit = format === "4" ? 4 : format === "8" ? 8 : 6;
    const mobileItems = items.slice(0, mobileLimit);

    let cardsBlock = null;
    if (items.length === 0) {
      cardsBlock = <EmptyItemsPanel name={name} slogan={slogan} viewAllUrl={viewAllUrl} isMobile={true} />;
    } else if (design === "home_design_2") {
      cardsBlock = <QuadCard items={mobileItems} compact={true} />;
    } else if (design === "home_design_3") {
      cardsBlock = <SpotlightCard items={mobileItems} compact={true} />;
    } else {
      cardsBlock = (
        <div className="row g-2" style={GRID_GAP_STYLE}>
          {mobileItems.map((item, idx) => (
            <div className="col-6 d-flex" key={item.id || idx}>
              <ItemTile item={item} compact={true} />
            </div>
          ))}
        </div>
      );
    }

    const bannerEl = showBanner ? (
      <BannerCard imageUrl={image} alt={name} to={viewAllUrl} isMobile={true} position={effectivePos} />
    ) : null;

    return (
      <section className="pm-mob-full-bleed w-100 rounded-3 shadow-sm" style={containerStyle}>
        {header}
        <div className="d-flex flex-column gap-2">
          {effectivePos === "top" && bannerEl}
          {cardsBlock}
          {effectivePos === "bottom" && bannerEl}
        </div>
      </section>
    );
  }

  // ---------------- DESKTOP LAYOUT (matches Men's Mosaic Flat proportions) ----------------
  const isRightBanner = effectivePos === "right";
  const bannerCol = showBanner ? (
    <div className="col-12 col-md-4 col-lg-3 cat-mosaic-banner-col d-flex">
      <BannerCard imageUrl={image} alt={name} to={viewAllUrl} isMobile={false} position={effectivePos} />
    </div>
  ) : null;

  let contentBlock = null;
  if (items.length === 0) {
    contentBlock = <EmptyItemsPanel name={name} slogan={slogan} viewAllUrl={viewAllUrl} isMobile={false} />;
  } else if (design === "home_design_2") {
    const is3Col = format === "3_col" || !showBanner;
    const perCard = 4;
    const cardCount = is3Col ? 3 : 2;
    const groups = [];
    for (let i = 0; i < cardCount; i++) {
      const slice = items.slice(i * perCard, (i + 1) * perCard);
      if (slice.length > 0) groups.push(slice);
    }
    const colClass = groups.length >= 3 ? "col-12 col-md-6 col-lg-4" : groups.length === 2 ? "col-12 col-md-6" : "col-12";
    contentBlock = (
      <div className="row g-2 h-100" style={GRID_GAP_STYLE}>
        {groups.map((grp, i) => (
          <div className={`${colClass} d-flex`} key={i}>
            <QuadCard items={grp} />
          </div>
        ))}
      </div>
    );
  } else if (design === "home_design_3") {
    const is3Col = format === "3_col" || !showBanner;
    const perCard = 3;
    const cardCount = is3Col ? 3 : 2;
    const groups = [];
    for (let i = 0; i < cardCount; i++) {
      const slice = items.slice(i * perCard, (i + 1) * perCard);
      if (slice.length > 0) groups.push(slice);
    }
    const colClass = groups.length >= 3 ? "col-12 col-md-6 col-lg-4" : groups.length === 2 ? "col-12 col-md-6" : "col-12";
    contentBlock = (
      <div className="row g-2 h-100" style={GRID_GAP_STYLE}>
        {groups.map((grp, i) => (
          <div className={`${colClass} d-flex`} key={i}>
            <SpotlightCard items={grp} />
          </div>
        ))}
      </div>
    );
  } else {
    // Design 1 Desktop: 1 main image + 6 cards (2 rows × 3 columns)
    const desktopItems = items.slice(0, 6);
    contentBlock = (
      <div className="row g-2 h-100" style={GRID_GAP_STYLE}>
        {desktopItems.map((item, idx) => (
          <div className="col-6 col-sm-6 col-md-4 d-flex" key={item.id || idx}>
            <ItemTile item={item} mosaicStyle={true} />
          </div>
        ))}
      </div>
    );
  }

  return (
    <section className="w-100 rounded-3 shadow-sm" style={containerStyle}>
      {header}
      <div className="row g-2 align-items-stretch" style={GRID_GAP_STYLE}>
        {!isRightBanner && bannerCol}
        <div className={showBanner ? "col-12 col-md-8 col-lg-9 cat-mosaic-grid-col d-flex" : "col-12 d-flex"}>
          <div className="w-100 h-100">{contentBlock}</div>
        </div>
        {isRightBanner && bannerCol}
      </div>
    </section>
  );
}

export default React.memo(CategoryHomeSection);
