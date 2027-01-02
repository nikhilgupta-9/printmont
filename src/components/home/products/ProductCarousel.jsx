import React, { useRef } from "react";
import { Link } from "react-router-dom";
import { IoIosArrowBack, IoIosArrowForward } from "react-icons/io";
import { MdKeyboardArrowRight } from "react-icons/md";
import useHomeProducts from "../hooks/useHomeProducts";
import useHorizontalScroll from "../hooks/useHorizontalScroll";
import useBreakpoint from "../hooks/useBreakpoint";
import ProductCard from "./ProductCard";
import { getViewAllUrl } from "../../../utils/seo";

/**
 * Replaces SecondCarousel. Displays a horizontally scrollable list of products.
 * @param {string} [apiUrl] API endpoint to fetch products from.
 * @param {Array} [products] Initial or static products.
 * @param {string} [title="Products"] Carousel section title.
 * @param {string} [badgeText=""] Custom badge text for product cards (e.g. 'Customizable')
 */
function isValidBgImageUrl(url) {
  if (!url || typeof url !== "string") return false;
  const trimmed = url.trim();
  if (!trimmed) return false;
  if (trimmed.startsWith("data:image/")) return true;
  return /\.(png|jpe?g|webp|gif|svg|avif)(\?.*)?$/i.test(trimmed);
}

export default function ProductCarousel({
  apiUrl,
  products: initialProducts = [],
  title = "Products",
  badgeText = "",
  backgroundImageUrl,
  cardsToShowDesktop,
  cardsToShowMobile = 2.25,
  limit,
  viewAllUrl
}) {
  const scrollRef = useRef(null);
  const { products: rawProducts, loading, error } = useHomeProducts(apiUrl, initialProducts);
  const products = Number(limit) > 0 ? rawProducts.slice(0, Number(limit)) : rawProducts;
  const { canScrollLeft, canScrollRight, scroll } = useHorizontalScroll(scrollRef, [products]);
  const breakpoint = useBreakpoint();
  const safeBgImageUrl = isValidBgImageUrl(backgroundImageUrl) ? backgroundImageUrl.trim() : null;

  const computedViewAllUrl = React.useMemo(() => {
    return getViewAllUrl({ viewAllUrl, apiUrl, title });
  }, [viewAllUrl, title, apiUrl]);

  const getResponsiveCardStyle = (size) => {
    const deskCount = Number(cardsToShowDesktop);
    const hasDesk = Number.isFinite(deskCount) && deskCount >= 1;
    const effectiveDesk = hasDesk ? Math.max(4.5, deskCount) : 4.5;
    const mobCount = Number(cardsToShowMobile);
    const hasMob = Number.isFinite(mobCount) && mobCount >= 1;
    let cardsToShow;
    switch (size) {
      case "xl": cardsToShow = effectiveDesk; break;
      case "lg": cardsToShow = effectiveDesk; break;
      case "md": cardsToShow = Math.min(effectiveDesk, 3.5); break;
      default: cardsToShow = hasMob ? mobCount : 2.25; break;
    }
    return {
      width: `calc((100% - (var(--home-card-gap, 8px) * (${cardsToShow} - 1))) / ${cardsToShow})`,
      flexShrink: 0
    };
  };

  if (loading && products.length === 0) {
    return (
      <div className="horizontal-scroll-wrapper bg-white m-0">
        <div className="pm-home-section-header">
          <h3 className="pm-home-section-title">{title}</h3>
        </div>
        <div 
          className="d-flex flex-nowrap overflow-x-hidden py-1"
          style={{ gap: "var(--home-card-gap, 8px)" }}
        >
          {Array.from({ length: 5 }).map((_, item) => (
            <div
              key={item}
              className="scroll-card border d-flex flex-column p-1 h-100 m-0"
              style={getResponsiveCardStyle(breakpoint)}
            >
              <div className="shimmer-bg skeleton-img w-100" />
              <div className="shimmer-bg skeleton-title w-75 mx-auto" />
              <div className="shimmer-bg skeleton-price w-50 mx-auto" />
            </div>
          ))}
        </div>
      </div>
    );
  }

  if (error && products.length === 0) {
    return <div className="text-center text-danger p-5">Error: {error}</div>;
  }

  if (products.length === 0) return null;

  return (
    <div
      className={`horizontal-scroll-wrapper position-relative m-0 p-0 product-carousel-wrapper ${
        safeBgImageUrl ? "custom-bg-image" : ""
      }`}
      style={{
        backgroundImage: safeBgImageUrl ? `url(${safeBgImageUrl})` : "none",
        backgroundColor: safeBgImageUrl ? "transparent" : "white",
        backgroundSize: "cover",
        backgroundRepeat: "no-repeat",
        border: "none",
        padding: 0,
        contain: "layout style"
      }}
    >
      <div className="pm-home-section-header">
        <h3 className="pm-home-section-title">{title}</h3>

        {/* View All Button */}
        <Link
          to={computedViewAllUrl}
          className="pm-home-view-all-btn"
        >
          View All <MdKeyboardArrowRight size={16} />
        </Link>
      </div>

      {/* Scroll Arrows */}
      {canScrollLeft && (
        <button
          className="scroll-arrow left"
          onClick={() => scroll("left", 350)}
          aria-label="Scroll left"
        >
          <span className="left-arr-carousel text-black bg-white ms-3">
            <IoIosArrowBack />
          </span>
        </button>
      )}
      {canScrollRight && (
        <button
          className="scroll-arrow right d-sm-none d-lg-flex align-items-center justify-content-end"
          onClick={() => scroll("right", 350)}
          aria-label="Scroll right"
        >
          <span className="right-arr-carousel text-black bg-white">
            <IoIosArrowForward />
          </span>
        </button>
      )}

      {/* Scrollable Container */}
      <div
        className="scroll-container d-flex flex-nowrap align-items-stretch overflow-x-scroll m-0 py-1"
        ref={scrollRef}
        style={{ 
          scrollbarWidth: "none", 
          msOverflowStyle: "none",
          gap: "var(--home-card-gap, 8px)"
        }}
      >
        {products.map((product, index) => {
          // Override badge to Priemium for the first two products to match Figma mockup
          const mappedProduct = (title.toLowerCase().includes("arivel") || title.toLowerCase().includes("arrival") || title.toLowerCase().includes("bestseller")) && (index === 0 || index === 1)
            ? { ...product, badge: "Priemium" }
            : product;
            
          return (
            <ProductCard
              key={product.id || index}
              index={index}
              product={mappedProduct}
              variant="carousel"
              badgeText={badgeText}
              style={getResponsiveCardStyle(breakpoint)}
            />
          );
        })}
        <div style={{ width: "10px", flexShrink: 0 }}></div>
      </div>
    </div>
  );
}
