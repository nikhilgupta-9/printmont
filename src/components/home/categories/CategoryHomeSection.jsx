import React from "react";
import { Link } from "react-router-dom";
import { MdKeyboardArrowRight } from "react-icons/md";
import { resolveImageUrl } from "../../../config/apiEndpoints";
import "./CategoryHomeSection.css";

const FALLBACK_IMAGE = "/default-img.jpg";

const onImageError = (e) => {
  e.target.onerror = null;
  e.target.src = FALLBACK_IMAGE;
};

const chunk = (list, size) => {
  const out = [];
  for (let i = 0; i < list.length; i += size) out.push(list.slice(i, i + size));
  return out;
};

const formatPrice = (value) => `₹${Number(value).toLocaleString("en-IN", { maximumFractionDigits: 2 })}`;

function ItemBox({ item }) {
  const isProduct = item.item_type === "product";
  const hasPrice = isProduct && Number(item.price) > 0;
  const showRegular = hasPrice && Number(item.regular_price) > Number(item.price);

  return (
    <Link to={item.url || "#"} className="pm-cat-home__box">
      <span className="pm-cat-home__thumb">
        <img
          src={item.image ? resolveImageUrl(item.image) : FALLBACK_IMAGE}
          alt={item.name || ""}
          loading="lazy"
          onError={onImageError}
        />
      </span>
      <span className="pm-cat-home__name">{item.name}</span>
      {hasPrice && (
        <span className="pm-cat-home__price">
          {formatPrice(item.price)}
          {showRegular && <del>{formatPrice(item.regular_price)}</del>}
        </span>
      )}
      {item.offer_label && <span className="pm-cat-home__offer">{item.offer_label}</span>}
    </Link>
  );
}

/**
 * Home page section for one category, designed in the admin (category -> Desktop / Mobile tab).
 *
 * Designs: home_design_1 = plain grid, home_design_2 = 2x2 cards, home_design_3 = 1 tall + 2 stacked cards.
 * The large image goes left/right on desktop and top/bottom on mobile.
 *
 * @param {object} props
 * @param {object} props.layout - `category_layout` from home-layout-api.php.
 * @param {string} [props.title] - Section heading; falls back to the category name.
 * @param {boolean} [props.isMobile=false]
 */
export default function CategoryHomeSection({ layout, title, isMobile = false }) {
  const items = Array.isArray(layout?.items) ? layout.items : [];
  if (items.length === 0) return null;

  const { design, image, image_position: imagePosition, bg_color: bgColor, bg_image: bgImage, slogan, url } = layout;
  const heading = title || layout.name;
  const viewAllUrl = url || "/category";
  const showImage = Boolean(image && imagePosition);

  const isSpotlight = design === "home_design_3";
  const isQuad = design === "home_design_2";
  const cards = isSpotlight ? chunk(items, 3) : isQuad ? chunk(items, 4) : null;

  const style = {
    ...(bgColor ? { backgroundColor: bgColor } : {}),
    ...(bgImage ? { backgroundImage: `url("${resolveImageUrl(bgImage)}")` } : {}),
  };

  const isSquareBanner = layout.slug === "city-business-consulting";

  const classes = [
    "pm-cat-home",
    isMobile ? "pm-cat-home--mobile" : "pm-cat-home--desktop",
    showImage ? `pm-cat-home--image-${imagePosition}` : "",
    isSquareBanner ? "pm-cat-home--square-banner" : "",
  ].filter(Boolean).join(" ");

  return (
    <section className={classes} style={style} aria-label={heading}>
      <div className="pm-home-section-header">
        <div className="pm-cat-home__heading">
          <h3 className="pm-home-section-title">{heading}</h3>
          {slogan && <p className="pm-cat-home__slogan">{slogan}</p>}
        </div>
        <Link to={viewAllUrl} className="pm-home-view-all-btn">
          View All <MdKeyboardArrowRight size={14} />
        </Link>
      </div>

      <div className="pm-cat-home__body">
        {showImage && (
          <Link to={viewAllUrl} className="pm-cat-home__banner">
            <img src={resolveImageUrl(image)} alt={heading} loading="lazy" onError={onImageError} />
          </Link>
        )}

        {cards ? (
          <div className="pm-cat-home__cards" style={{ "--pm-cat-cards": isMobile ? 1 : cards.length }}>
            {cards.map((group, index) => (
              <div
                key={group[0].id || index}
                className={`pm-cat-home__card pm-cat-home__card--${isSpotlight ? "spotlight" : "quad"} pm-cat-home__card--n${group.length}`}
              >
                {group.map((item) => <ItemBox key={item.id} item={item} />)}
              </div>
            ))}
          </div>
        ) : (
          <div
            className="pm-cat-home__grid"
            style={{ "--pm-cat-cols": isSquareBanner ? 3 : (isMobile ? 2 : Math.min(4, items.length)) }}
          >
            {items.map((item) => <ItemBox key={item.id} item={item} />)}
          </div>
        )}
      </div>
    </section>
  );
}
