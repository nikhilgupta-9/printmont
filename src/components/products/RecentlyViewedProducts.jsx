import React, { useState, useEffect, useRef } from "react";
import { Link } from "react-router-dom";
import { FaChevronRight, FaChevronLeft } from "react-icons/fa";
import { MdKeyboardArrowRight } from "react-icons/md";
import { resolveImageUrl, API_ENDPOINTS, BASE_URL } from "../../config/apiEndpoints";
import ProductCard from "../home/products/ProductCard";
import "./RecentlyViewedProducts.css";

/**
 * Standalone Product Carousel & Recently Viewed Component
 * Used for all product carousels on the Mobile Product Details Page (and site-wide):
 * - Similar Products
 * - Discount on Similar Products
 * - You might be interested
 * - Your Recently viewed
 * 
 * Uses the shared homepage ProductCard so cards stay consistent across the store.
 */
export default function RecentlyViewedProducts({
  currentProductId = null,
  title = "Recently Viewed Products",
  limit = 10,
  apiUrl = null,
  isRecentlyViewed = false,
  showViewAll = true,
  viewAllUrl = "/products/popular"
}) {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const scrollRef = useRef(null);

  useEffect(() => {
    let isMounted = true;

    const loadProducts = async () => {
      // 1. Pure Recently Viewed mode (pulls from localStorage)
      if (isRecentlyViewed || (!apiUrl && title.toLowerCase().includes("recent"))) {
        let localItems = [];
        try {
          const stored = JSON.parse(localStorage.getItem("pm_recently_viewed") || "[]");
          if (Array.isArray(stored)) {
            localItems = stored.filter(
              (p) => !currentProductId || String(p.id) !== String(currentProductId)
            );
          }
        } catch (err) {
          console.error("Error reading pm_recently_viewed:", err);
        }

        if (localItems.length >= 4) {
          if (isMounted) {
            setProducts(localItems.slice(0, limit));
            setLoading(false);
          }
          return;
        }

        // Fallback fetch if not enough stored
        try {
          const fallbackUrl = apiUrl || API_ENDPOINTS.TOP_RATED || `${BASE_URL}/products/products.php?action=top_rated&limit=8`;
          const res = await fetch(fallbackUrl);
          const data = await res.json();
          let fetchedList = [];
          if (data && data.success && Array.isArray(data.data)) {
            fetchedList = data.data;
          } else if (Array.isArray(data)) {
            fetchedList = data;
          }
          const localIds = new Set(localItems.map((p) => String(p.id)));
          const additional = fetchedList.filter(
            (p) => (!currentProductId || String(p.id) !== String(currentProductId)) && !localIds.has(String(p.id))
          );
          if (isMounted) {
            setProducts([...localItems, ...additional].slice(0, limit));
            setLoading(false);
          }
        } catch (e) {
          if (isMounted) {
            setProducts(localItems);
            setLoading(false);
          }
        }
        return;
      }

      // 2. Dynamic API Carousel mode (Similar Products, Discount, You Might Like, etc.)
      try {
        const targetUrl = apiUrl || API_ENDPOINTS.TOP_RATED;
        const res = await fetch(targetUrl);
        const data = await res.json();
        let fetchedList = [];
        if (data && data.success && Array.isArray(data.data)) {
          fetchedList = data.data;
        } else if (Array.isArray(data)) {
          fetchedList = data;
        }
        const filtered = fetchedList.filter(
          (p) => !currentProductId || String(p.id) !== String(currentProductId)
        );
        if (isMounted) {
          setProducts(filtered.slice(0, limit));
          setLoading(false);
        }
      } catch (err) {
        console.error("Error fetching carousel products:", err);
        if (isMounted) {
          setLoading(false);
        }
      }
    };

    loadProducts();

    return () => {
      isMounted = false;
    };
  }, [currentProductId, limit, apiUrl, isRecentlyViewed, title]);

  const scroll = (direction) => {
    if (scrollRef.current) {
      const scrollAmount = scrollRef.current.clientWidth * 0.75;
      scrollRef.current.scrollBy({
        left: direction === "left" ? -scrollAmount : scrollAmount,
        behavior: "smooth"
      });
    }
  };

  if (loading && products.length === 0) {
    return (
      <div className="rv-section-container">
        <div className="rv-header">
          <h3 className="rv-title">{title}</h3>
        </div>
        <div className="rv-slider-track">
          {[1, 2, 3, 4].map((n) => (
            <div key={n} className="rv-card shimmer-bg" style={{ height: "240px", borderRadius: "8px" }} />
          ))}
        </div>
      </div>
    );
  }

  if (products.length === 0) {
    return null;
  }

  return (
    <div className="rv-section-container">
      {/* Header */}
      <div className="rv-header">
        <h3 className="rv-title">{title}</h3>
        {showViewAll && (
          <Link to={viewAllUrl} className="pm-home-view-all-btn">
            View All <MdKeyboardArrowRight size={16} />
          </Link>
        )}
      </div>

      {/* Slider Container */}
      <div className="rv-slider-container">
        <button
          type="button"
          className="rv-nav-btn rv-nav-btn-prev d-none d-md-flex"
          onClick={() => scroll("left")}
          aria-label="Previous products"
        >
          <FaChevronLeft size={12} />
        </button>

        <div className="rv-slider-track" ref={scrollRef}>
          {products.map((product, index) => {
            const rawImg =
              product.image ||
              product.primary_image ||
              product.thumbnail_image ||
              product.thumbnail ||
              (Array.isArray(product.images) ? product.images[0] : "") ||
              "/default-img.jpg";
            const imgSrc = resolveImageUrl(rawImg);
            const productTitle = product.title || product.name || "Custom Printed Product";

            const sellingPrice = Math.round(
              Number(
                product.discount_price ??
                product.selling_price ??
                product.offer_price ??
                product.perPiecePrice ??
                product.price ??
                499
              )
            );

            let originalPrice = Math.round(
              Number(
                product.originalPrice ??
                product.regular_price ??
                product.mrp ??
                (product.price > sellingPrice ? product.price : sellingPrice * 1.5)
              )
            );

            if (originalPrice <= sellingPrice) {
              originalPrice = Math.round(sellingPrice * 1.5);
            }

            let discountPct = 0;
            if (product.discount) {
              const parsed = parseInt(String(product.discount), 10);
              discountPct = !isNaN(parsed) && parsed > 0 ? parsed : Math.round(((originalPrice - sellingPrice) / originalPrice) * 100);
            } else if (originalPrice > sellingPrice) {
              discountPct = Math.round(((originalPrice - sellingPrice) / originalPrice) * 100);
            }

            const showBestseller =
              product.badge === "Bestseller" ||
              product.is_bestseller ||
              index % 2 === 0;

            const customLabel =
              product.customizationLabel ||
              product.customization_label ||
              "CUSTOMIZABLE";

            const standardProduct = {
              ...product,
              id: product.id,
              title: productTitle,
              image: imgSrc,
              price: sellingPrice,
              originalPrice,
              discount: discountPct ? `${discountPct}% off` : "",
              badge: showBestseller ? "Bestseller" : (product.badge || ""),
              customizationLabel: customLabel
            };

            return (
              <div key={product.id || index} className="rv-card rv-standard-card">
                <ProductCard product={standardProduct} variant="recently-viewed" index={index} />
              </div>
            );
          })}
        </div>

        <button
          type="button"
          className="rv-nav-btn rv-nav-btn-next d-none d-md-flex"
          onClick={() => scroll("right")}
          aria-label="Next products"
        >
          <FaChevronRight size={12} />
        </button>
      </div>
    </div>
  );
}
