import React, { useEffect, useMemo, useRef, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { IoArrowBack, IoSearchOutline, IoArrowDownOutline, IoArrowUpOutline, IoChevronForward } from "react-icons/io5";
import { BsCart3 } from "react-icons/bs";
import { HiOutlineShoppingBag, HiOutlineSparkles } from "react-icons/hi2";
import { RiPriceTag3Line } from "react-icons/ri";
import SearchBar from "../../search/SearchBar";
import { API_ENDPOINTS, resolveImageUrl } from "../../../config/apiEndpoints";
import { useCheckout } from "../../../context/CheckoutContext";
import "./AllCategoriesPage.css";

const FOR_YOU_ID = "__for_you__";
const COLLAPSED_L3_LIMIT = 5;

const getArray = (data) => {
  if (!data) return [];
  if (Array.isArray(data)) return data;
  if (typeof data === "object") return Object.values(data);
  return [];
};

const getOrder = (cat) => {
  if (!cat) return 999999;
  const ord = Number(
    cat.mobile?.sidebar_order ??
      cat.mobile_sidebar_order ??
      cat.mobile?.order ??
      cat.mobile_topbar_order ??
      cat.display_order ??
      cat.order ??
      0
  );
  return ord > 0 ? ord : 999999;
};

const isVisible = (cat) => {
  if (!cat) return false;
  if (cat.status && (cat.status === "inactive" || cat.status === "deactive" || cat.status === "disabled")) {
    return false;
  }
  if (cat.mobile?.sidebar_status === "no" || cat.mobile_sidebar_status === "no") return false;
  const mobStatus = cat.mobile?.status ?? cat.mobile_topbar_status;
  if (mobStatus === "hide") return false;
  return true;
};

const sortCats = (list) =>
  list
    .filter(isVisible)
    .slice()
    .sort((a, b) => {
      const diff = getOrder(a) - getOrder(b);
      if (diff !== 0) return diff;
      return (a.name || "").localeCompare(b.name || "");
    });

const getCatImage = (node) => {
  if (!node) return null;
  const raw =
    node.mobile?.sidebar_image ||
    node.mobile_sidebar_image ||
    node.images?.image ||
    node.images?.desktop ||
    node.image ||
    node.icon;
  if (!raw || typeof raw !== "string" || raw.startsWith("fa")) return null;
  return resolveImageUrl(raw);
};

const CatTileImage = ({ node, className = "" }) => {
  const imgUrl = getCatImage(node);
  return (
    <div className={`ac-tile-media ${className}`}>
      {imgUrl ? (
        <img
          src={imgUrl}
          alt={node?.name || ""}
          loading="lazy"
          decoding="async"
          className="ac-tile-img"
          onError={(e) => {
            e.currentTarget.style.display = "none";
            const fallback = e.currentTarget.nextElementSibling;
            if (fallback) fallback.style.display = "inline-flex";
          }}
        />
      ) : null}
      <span
        className="ac-tile-fallback"
        style={{ display: imgUrl ? "none" : "inline-flex" }}
        aria-hidden="true"
      >
        <RiPriceTag3Line size={20} />
      </span>
    </div>
  );
};

const AllCategoriesPage = () => {
  const navigate = useNavigate();
  const checkoutContext = useCheckout();
  const cartItems = checkoutContext?.cartItems || [];
  const cartCount = cartItems.reduce((sum, item) => sum + (item.quantity || 1), 0);

  const [categoriesData, setCategoriesData] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(false);
  const [selectedId, setSelectedId] = useState(FOR_YOU_ID);
  const [expandedGroups, setExpandedGroups] = useState({});
  const [showAllForYou, setShowAllForYou] = useState(false);
  const [isSearchOpen, setIsSearchOpen] = useState(false);

  const rightPanelRef = useRef(null);
  const railItemRefs = useRef({});

  const fetchCategories = async () => {
    setLoading(true);
    setError(false);
    try {
      const cacheBuster = `_t=${Date.now()}`;
      const url = API_ENDPOINTS.CATEGORIES.includes("?")
        ? `${API_ENDPOINTS.CATEGORIES}&${cacheBuster}`
        : `${API_ENDPOINTS.CATEGORIES}?${cacheBuster}`;
      const response = await fetch(url, { cache: "no-store" });
      if (!response.ok) throw new Error("Failed to fetch categories");
      const data = await response.json();

      let catList = [];
      if (data && data.success && data.data) {
        catList = getArray(data.data);
      } else if (Array.isArray(data)) {
        catList = data;
      } else if (data && data.categories) {
        catList = getArray(data.categories);
      }
      setCategoriesData(catList);
    } catch (err) {
      console.error("Error fetching categories in AllCategoriesPage:", err);
      setError(true);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchCategories();
  }, []);

  const categories = useMemo(() => sortCats(getArray(categoriesData)), [categoriesData]);

  // "For You" curated sections derived strictly from live backend categories
  const popularStoreItems = useMemo(() => {
    const featured = categories.filter((c) => String(c.is_featured) === "1");
    const source = featured.length >= 3 ? featured : categories;
    return source.slice(0, 3).map((cat, idx) => ({
      ...cat,
      badge: idx === 2 ? "TRENDING" : null,
    }));
  }, [categories]);

  const trendingSubItems = useMemo(() => {
    const collected = [];
    const seen = new Set();
    categories.forEach((cat) => {
      const subs = sortCats(getArray(cat.children || cat.subcategories));
      subs.forEach((sub, idx) => {
        if (seen.has(sub.id || sub.slug)) return;
        seen.add(sub.id || sub.slug);
        collected.push({
          ...sub,
          parentName: cat.name,
          badge:
            /same\s*day/i.test(cat.name) || /same\s*day/i.test(sub.name)
              ? "SAME DAY"
              : /best\s*sell/i.test(sub.name)
              ? "BESTSELLER"
              : /new\s*launch/i.test(sub.name)
              ? "NEW LAUNCH"
              : idx === 0
              ? "POPULAR"
              : "SHOP NOW",
        });
      });
    });
    return collected;
  }, [categories]);

  const selectedCategory = useMemo(() => {
    if (selectedId === FOR_YOU_ID) return null;
    return categories.find((c) => String(c.id) === String(selectedId)) || categories[0] || null;
  }, [categories, selectedId]);

  const selectedSubcategories = useMemo(() => {
    if (!selectedCategory) return [];
    return sortCats(getArray(selectedCategory.children || selectedCategory.subcategories)).map((sub) => ({
      ...sub,
      items: sortCats(getArray(sub.children || sub.subcategories)),
    }));
  }, [selectedCategory]);

  const handleSelectCategory = (id) => {
    setSelectedId(id);
    if (rightPanelRef.current) {
      rightPanelRef.current.scrollTo({ top: 0, behavior: "smooth" });
    }
    const el = railItemRefs.current[id];
    if (el && typeof el.scrollIntoView === "function") {
      el.scrollIntoView({ block: "nearest", behavior: "smooth" });
    }
  };

  const toggleGroupExpand = (groupKey) => {
    setExpandedGroups((prev) => ({
      ...prev,
      [groupKey]: !prev[groupKey],
    }));
  };

  const handleBack = () => {
    if (isSearchOpen) {
      setIsSearchOpen(false);
      return;
    }
    const hasHistory =
      window.history.state &&
      typeof window.history.state.idx === "number" &&
      window.history.state.idx > 0;
    if (hasHistory) {
      navigate(-1);
    } else {
      navigate("/");
    }
  };

  const visibleTrending = showAllForYou
    ? trendingSubItems.slice(0, 18)
    : trendingSubItems.slice(0, 10);

  return (
    <div className="ac-page">
      {/* Top Flipkart-style App Bar (Mobile only; desktop uses HeaderManager) */}
      <header className="ac-topbar d-lg-none">
        {isSearchOpen ? (
          <div className="ac-search-bar-wrap">
            <button
              type="button"
              className="ac-icon-btn"
              onClick={() => setIsSearchOpen(false)}
              aria-label="Close search"
            >
              <IoArrowBack size={22} />
            </button>
            <div className="ac-search-input-flex">
              <SearchBar isMobileOverlay={true} onCloseMobile={() => setIsSearchOpen(false)} />
            </div>
          </div>
        ) : (
          <>
            <div className="ac-topbar-left">
              <button
                type="button"
                className="ac-icon-btn"
                onClick={handleBack}
                aria-label="Go back"
              >
                <IoArrowBack size={22} />
              </button>
              <h1 className="ac-topbar-title">All Categories</h1>
            </div>
            <div className="ac-topbar-right">
              <button
                type="button"
                className="ac-icon-btn"
                onClick={() => setIsSearchOpen(true)}
                aria-label="Search products and categories"
              >
                <IoSearchOutline size={22} />
              </button>
              <Link to="/cart" className="ac-icon-btn ac-cart-btn" aria-label="Cart">
                <BsCart3 size={20} />
                {cartCount > 0 && <span className="ac-cart-badge">{cartCount}</span>}
              </Link>
            </div>
          </>
        )}
      </header>

      {/* Main Split-Pane Layout */}
      <div className="ac-shell">
        {/* Left Vertical Category Rail */}
        <aside className="ac-rail" aria-label="Main categories">
          {/* Pinned "For You" Tab */}
          <button
            type="button"
            ref={(el) => {
              railItemRefs.current[FOR_YOU_ID] = el;
            }}
            className={`ac-rail-item${selectedId === FOR_YOU_ID ? " is-active" : ""}`}
            onClick={() => handleSelectCategory(FOR_YOU_ID)}
            aria-current={selectedId === FOR_YOU_ID ? "true" : undefined}
          >
            <span className="ac-rail-thumb ac-rail-thumb--foryou" aria-hidden="true">
              <HiOutlineShoppingBag size={26} />
              <span className="ac-foryou-spark">
                <HiOutlineSparkles size={11} />
              </span>
            </span>
            <span className="ac-rail-label">For You</span>
          </button>

          {loading ? (
            Array.from({ length: 7 }).map((_, i) => (
              <div className="ac-rail-skeleton" key={i} aria-hidden="true">
                <span className="ac-skel-box ac-skel-rail-img" />
                <span className="ac-skel-box ac-skel-rail-txt" />
              </div>
            ))
          ) : (
            categories.map((cat) => {
              const active = String(selectedId) === String(cat.id);
              return (
                <button
                  type="button"
                  key={cat.id}
                  ref={(el) => {
                    railItemRefs.current[cat.id] = el;
                  }}
                  className={`ac-rail-item${active ? " is-active" : ""}`}
                  onClick={() => handleSelectCategory(cat.id)}
                  aria-current={active ? "true" : undefined}
                >
                  <span className="ac-rail-thumb">
                    <CatTileImage node={cat} />
                  </span>
                  <span className="ac-rail-label">{cat.name}</span>
                </button>
              );
            })
          )}
        </aside>

        {/* Right Content Panel */}
        <main className="ac-panel" ref={rightPanelRef}>
          {loading ? (
            <div className="ac-panel-inner" aria-busy="true">
              <div className="ac-skel-box ac-skel-heading" />
              <div className="ac-grid">
                {Array.from({ length: 9 }).map((_, i) => (
                  <div className="ac-skel-card" key={i}>
                    <div className="ac-skel-box ac-skel-tile" />
                    <div className="ac-skel-box ac-skel-caption" />
                  </div>
                ))}
              </div>
            </div>
          ) : error ? (
            <div className="ac-state">
              <p className="ac-state-text">Unable to load categories right now.</p>
              <button type="button" className="ac-retry-btn" onClick={fetchCategories}>
                Retry
              </button>
            </div>
          ) : selectedId === FOR_YOU_ID ? (
            <div className="ac-panel-inner">
              {/* Section 1: Popular Store / Top Categories */}
              {popularStoreItems.length > 0 && (
                <section className="ac-section">
                  <div className="ac-section-head">
                    <h2 className="ac-section-title">Popular Store</h2>
                  </div>
                  <div className="ac-grid">
                    {popularStoreItems.map((cat) => (
                      <Link
                        key={cat.id}
                        to={`/category/${cat.slug || cat.id}`}
                        className="ac-card"
                      >
                        <div className="ac-card-img-wrap">
                          <CatTileImage node={cat} />
                          {cat.badge && <span className="ac-card-badge">{cat.badge}</span>}
                        </div>
                        <span className="ac-card-label">{cat.name}</span>
                      </Link>
                    ))}
                  </div>
                </section>
              )}

              {/* Section 2: Trending / Featured Subcategories */}
              {trendingSubItems.length > 0 && (
                <section className="ac-section">
                  <div className="ac-section-head">
                    <h2 className="ac-section-title">Trending &amp; Bestsellers</h2>
                  </div>
                  <div className="ac-grid">
                    {visibleTrending.map((sub) => (
                      <Link
                        key={`fy-${sub.id || sub.slug}`}
                        to={`/category/${sub.slug || sub.id}`}
                        className="ac-card"
                      >
                        <div className="ac-card-img-wrap">
                          <CatTileImage node={sub} />
                          {sub.badge && <span className="ac-card-badge">{sub.badge}</span>}
                        </div>
                        <span className="ac-card-label">{sub.name}</span>
                      </Link>
                    ))}

                    {trendingSubItems.length > 10 && (
                      <button
                        type="button"
                        className="ac-card ac-viewall-card"
                        onClick={() => setShowAllForYou((prev) => !prev)}
                      >
                        <span className="ac-viewall-circle" aria-hidden="true">
                          {showAllForYou ? (
                            <IoArrowUpOutline size={24} />
                          ) : (
                            <IoArrowDownOutline size={24} />
                          )}
                        </span>
                        <span className="ac-card-label">
                          {showAllForYou ? "Show Less" : "View All"}
                        </span>
                      </button>
                    )}
                  </div>
                </section>
              )}
            </div>
          ) : selectedCategory ? (
            <div className="ac-panel-inner">
              {/* Active Category Banner Header */}
              <div className="ac-cat-header">
                <h2 className="ac-cat-header-title">{selectedCategory.name}</h2>
                <Link
                  to={`/category/${selectedCategory.slug || selectedCategory.id}`}
                  className="ac-cat-header-link"
                >
                  View All <IoChevronForward size={13} />
                </Link>
              </div>

              {selectedSubcategories.length === 0 ? (
                <div className="ac-state">
                  <p className="ac-state-text">Explore all products in {selectedCategory.name}.</p>
                  <Link
                    to={`/category/${selectedCategory.slug || selectedCategory.id}`}
                    className="ac-retry-btn text-decoration-none"
                  >
                    Browse Products
                  </Link>
                </div>
              ) : (
                <>
                  {/* Subcategories that have L3 children get their own titled 3-col grid */}
                  {selectedSubcategories
                    .filter((sub) => sub.items.length > 0)
                    .map((sub) => {
                      const groupKey = `${selectedCategory.id}-${sub.id}`;
                      const isExpanded = !!expandedGroups[groupKey];
                      const hasMore = sub.items.length > COLLAPSED_L3_LIMIT;
                      const displayedItems =
                        hasMore && !isExpanded
                          ? sub.items.slice(0, COLLAPSED_L3_LIMIT)
                          : sub.items;

                      return (
                        <section className="ac-section" key={groupKey}>
                          <div className="ac-section-head">
                            <Link
                              to={`/category/${sub.slug || sub.id}`}
                              className="ac-section-title text-decoration-none"
                            >
                              {sub.name}
                            </Link>
                            <Link
                              to={`/category/${sub.slug || sub.id}`}
                              className="ac-section-more"
                            >
                              See all <IoChevronForward size={12} />
                            </Link>
                          </div>

                          <div className="ac-grid">
                            {displayedItems.map((subSub) => (
                              <Link
                                key={subSub.id || subSub.slug}
                                to={`/category/${subSub.slug || subSub.id}`}
                                className="ac-card"
                              >
                                <div className="ac-card-img-wrap">
                                  <CatTileImage node={subSub} />
                                </div>
                                <span className="ac-card-label">{subSub.name}</span>
                              </Link>
                            ))}

                            {hasMore && (
                              <button
                                type="button"
                                className="ac-card ac-viewall-card"
                                onClick={() => toggleGroupExpand(groupKey)}
                              >
                                <span className="ac-viewall-circle" aria-hidden="true">
                                  {isExpanded ? (
                                    <IoArrowUpOutline size={22} />
                                  ) : (
                                    <IoArrowDownOutline size={22} />
                                  )}
                                </span>
                                <span className="ac-card-label">
                                  {isExpanded ? "Show Less" : "View All"}
                                </span>
                              </button>
                            )}
                          </div>
                        </section>
                      );
                    })}

                  {/* Leaf subcategories (no L3 children) grouped cleanly together */}
                  {selectedSubcategories.some((sub) => sub.items.length === 0) && (
                    <section className="ac-section">
                      <div className="ac-section-head">
                        <h3 className="ac-section-title">More in {selectedCategory.name}</h3>
                      </div>
                      <div className="ac-grid">
                        {selectedSubcategories
                          .filter((sub) => sub.items.length === 0)
                          .map((sub) => (
                            <Link
                              key={sub.id || sub.slug}
                              to={`/category/${sub.slug || sub.id}`}
                              className="ac-card"
                            >
                              <div className="ac-card-img-wrap">
                                <CatTileImage node={sub} />
                              </div>
                              <span className="ac-card-label">{sub.name}</span>
                            </Link>
                          ))}
                      </div>
                    </section>
                  )}
                </>
              )}
            </div>
          ) : null}
        </main>
      </div>
    </div>
  );
};

export default AllCategoriesPage;
