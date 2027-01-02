import React, { useEffect, useRef, useState } from 'react';
import { GiHamburgerMenu } from "react-icons/gi";
import { FaShoppingBag, FaRegUserCircle } from 'react-icons/fa';
import { IoLocationOutline, IoChevronForward } from "react-icons/io5";
import { AiOutlineClose } from "react-icons/ai";
import {
  RiUser3Line,
  RiShoppingBag3Line,
  RiTruckLine,
  RiWallet3Line,
  RiCustomerService2Line,
  RiBuilding4Line,
  RiStore3Line,
  RiPriceTag3Line
} from "react-icons/ri";
import { Link, useNavigate } from 'react-router-dom';
import SearchBar from '../search/SearchBar';
import { API_ENDPOINTS, ASSET_URL, resolveImageUrl, assetUrl } from '../../config/apiEndpoints';
import { useCheckout } from '../../context/CheckoutContext';
import { useWishlist } from '../../context/WishlistContext';
import { useAuth } from '../../context/AuthContext';
import useAccountNavigation from '../../hooks/useAccountNavigation';
import { useLocationContext } from '../../context/LocationContext';
import useOfferZoneSettings from './useOfferZoneSettings';
import OfferZoneIcon from './OfferZoneIcon';
import "./MobileHeader.css";

const MobileHeader = () => {
  const navigate = useNavigate();
  const checkoutContext = useCheckout();
  const { wishlistCount } = useWishlist();
  const { user } = useAuth();
  const { accountPath, goToAccount } = useAccountNavigation();
  const { location, openLocationModal } = useLocationContext();
  const offerZone = useOfferZoneSettings();
  const cartItems = checkoutContext?.cartItems || [];
  const cartCount = cartItems.reduce((sum, item) => sum + (item.quantity || 1), 0);
  const [dropdowns, setDropdowns] = useState({});
  const [logo, setLogo] = useState("/PrintLogo.png");
  const [categoriesData, setCategoriesData] = useState([]);
  const [showAllCategories, setShowAllCategories] = useState(false);
  const [hideTopBar, setHideTopBar] = useState(false);
  const [isDrawerOpen, setIsDrawerOpen] = useState(false);
  const [topBarHeight, setTopBarHeight] = useState(null);
  const headerRef = useRef();
  const topBarInnerRef = useRef();
  const lastScrollYRef = useRef(0);
  const scrollFrameRef = useRef(null);
  const isDrawerOpenRef = useRef(false);

  // Measure the actual height of rows 1 & 2 so the collapse animates to/from
  // a real pixel value instead of relying on a CSS-only height trick.
  useEffect(() => {
    if (!topBarInnerRef.current) return;
    const updateTopBarHeight = () => {
      if (!topBarInnerRef.current) return;
      setTopBarHeight(topBarInnerRef.current.getBoundingClientRect().height);
    };
    updateTopBarHeight();
    const resizeObserver = new ResizeObserver(updateTopBarHeight);
    resizeObserver.observe(topBarInnerRef.current);
    return () => resizeObserver.disconnect();
  }, []);

  // Keep a ref in sync so the scroll/resize handlers (registered once) always
  // see the latest drawer state without needing to re-subscribe.
  useEffect(() => {
    isDrawerOpenRef.current = isDrawerOpen;
  }, [isDrawerOpen]);

  // The offcanvas sidebar locks body scroll while open, which can make the
  // browser report spurious scroll/resize ticks underneath it. Freeze the
  // collapsing header and height measurement for that duration so the
  // search bar doesn't jitter behind the open drawer.
  useEffect(() => {
    const offcanvasEl = document.getElementById("offcanvasNavbar");
    if (!offcanvasEl) return;

    const handleShow = () => {
      setIsDrawerOpen(true);
      setHideTopBar(false);
    };
    const handleHidden = () => {
      setIsDrawerOpen(false);
      lastScrollYRef.current = window.scrollY;
    };

    offcanvasEl.addEventListener("show.bs.offcanvas", handleShow);
    offcanvasEl.addEventListener("hidden.bs.offcanvas", handleHidden);

    // Safety net: if the drawer is ever closed by a path that skips
    // bootstrap's own event (backdrop click/swipe on an older/partial
    // bootstrap build), catch the "show" class coming off the element
    // directly so the scroll freeze can never get stuck on indefinitely.
    const classObserver = new MutationObserver(() => {
      if (!offcanvasEl.classList.contains("show")) {
        handleHidden();
      }
    });
    classObserver.observe(offcanvasEl, { attributes: true, attributeFilter: ["class"] });

    return () => {
      offcanvasEl.removeEventListener("show.bs.offcanvas", handleShow);
      offcanvasEl.removeEventListener("hidden.bs.offcanvas", handleHidden);
      classObserver.disconnect();
    };
  }, []);

  // Flipkart-style collapse: scrolling down past a small threshold hides the
  // logo/wishlist/cart/location rows, keeping only the search bar. Scrolling
  // up even slightly brings them back.
  useEffect(() => {
    let resizeGuardUntil = 0;

    const handleScroll = () => {
      if (scrollFrameRef.current || isDrawerOpenRef.current) return;
      // The mobile browser's own URL bar hiding/showing fires a burst of
      // scroll+resize events with no real user intent behind them — treat
      // scrolls right after a resize as noise, not a direction change.
      if (Date.now() < resizeGuardUntil) return;

      scrollFrameRef.current = window.requestAnimationFrame(() => {
        const currentScrollY = window.scrollY;
        const threshold = 60;
        // Ignore sub-pixel/momentum jitter (rubber-band bounce, trackpad
        // micro-deltas) so the bar doesn't flicker up/down on tiny wobbles —
        // only a deliberate scroll of more than this moves the needle.
        const minDelta = 6;
        const delta = currentScrollY - lastScrollYRef.current;

        if (currentScrollY <= 10) {
          setHideTopBar(false);
          lastScrollYRef.current = currentScrollY;
        } else if (Math.abs(delta) >= minDelta) {
          if (delta > 0 && currentScrollY > threshold) {
            setHideTopBar(true);
          } else if (delta < 0) {
            setHideTopBar(false);
          }
          lastScrollYRef.current = currentScrollY;
        }

        scrollFrameRef.current = null;
      });
    };

    const handleResize = () => {
      resizeGuardUntil = Date.now() + 300;
      lastScrollYRef.current = window.scrollY;
    };

    lastScrollYRef.current = window.scrollY;
    window.addEventListener("scroll", handleScroll, { passive: true });
    window.addEventListener("resize", handleResize, { passive: true });
    return () => {
      window.removeEventListener("scroll", handleScroll);
      window.removeEventListener("resize", handleResize);
      if (scrollFrameRef.current) {
        window.cancelAnimationFrame(scrollFrameRef.current);
      }
    };
  }, []);

  // Measure and set --site-header-height CSS variable for mobile
  useEffect(() => {
    if (!headerRef.current) return;

    const updateHeaderHeight = () => {
      if (!headerRef.current || isDrawerOpenRef.current) return;
      document.documentElement.style.setProperty(
        "--site-header-height",
        `${headerRef.current.getBoundingClientRect().height}px`
      );
    };

    updateHeaderHeight();
    const resizeObserver = new ResizeObserver(updateHeaderHeight);
    resizeObserver.observe(headerRef.current);

    return () => {
      resizeObserver.disconnect();
    };
  }, []);

  useEffect(() => {
    const fetchLogo = async () => {
      try {
        const response = await fetch(API_ENDPOINTS.LOGO);
        const data = await response.json();
        if (data.success && Array.isArray(data.data) && data.data.length > 0) {
          let logoData = data.data.find(l => l.asset_type === "mobile_logo" && (l.is_active == 1 || l.is_active === "1"));
          if (!logoData) {
            logoData = data.data.find(l => (l.asset_type === "desktop_logo" || l.asset_type === "header_logo") && (l.is_active == 1 || l.is_active === "1"));
          }
          if (!logoData) {
            logoData = data.data.find(l => l.is_active == 1 || l.is_active === "1") || data.data[0];
          }
          if (logoData) {
            const filePath = logoData.file_path.startsWith('/') ? logoData.file_path.substring(1) : logoData.file_path;
            setLogo(assetUrl(filePath + logoData.file_name));
          }
        }
      } catch (error) {
        console.error("Error fetching mobile logo:", error);
      }
    };
    fetchLogo();
  }, []);

  // Fetch Categories for Sidebar
  useEffect(() => {
    const fetchCategories = async () => {
      try {
        const cacheBuster = `_t=${Date.now()}`;
        const url = API_ENDPOINTS.CATEGORIES.includes('?')
          ? `${API_ENDPOINTS.CATEGORIES}&${cacheBuster}`
          : `${API_ENDPOINTS.CATEGORIES}?${cacheBuster}`;

        const response = await fetch(url, { cache: 'no-store' });
        const data = await response.json();
        let catList = [];
        if (data && data.success && data.data) {
          catList = Array.isArray(data.data) ? data.data : (typeof data.data === 'object' ? Object.values(data.data) : []);
        } else if (Array.isArray(data)) {
          catList = data;
        } else if (data && data.categories) {
          catList = Array.isArray(data.categories) ? data.categories : (typeof data.categories === 'object' ? Object.values(data.categories) : []);
        } else if (data && typeof data === 'object' && !data.error) {
          catList = Object.values(data);
        }

        if (catList.length > 0) {
          setCategoriesData(catList);
        }
      } catch (error) {
        console.error("Error fetching categories in MobileHeader:", error);
      }
    };
    fetchCategories();

    const handleSync = () => {
      if (document.visibilityState === 'visible') {
        fetchCategories();
      }
    };
    window.addEventListener('focus', handleSync);
    document.addEventListener('visibilitychange', handleSync);
    return () => {
      window.removeEventListener('focus', handleSync);
      document.removeEventListener('visibilitychange', handleSync);
    };
  }, []);

  const getArray = (data) => {
    if (!data) return [];
    if (Array.isArray(data)) return data;
    if (typeof data === 'object') return Object.values(data);
    return [];
  };

  const getSidebarOrder = (cat) => {
    if (!cat) return 999999;
    const ord = Number(cat.mobile?.sidebar_order ?? cat.mobile_sidebar_order ?? cat.mobile?.order ?? cat.mobile_topbar_order ?? cat.display_order ?? cat.order ?? 0);
    return ord > 0 ? ord : 999999;
  };

  const isSidebarVisible = (cat) => {
    if (!cat) return false;
    if (cat.status && (cat.status === 'inactive' || cat.status === 'deactive' || cat.status === 'disabled')) return false;
    if (cat.mobile?.sidebar_status === 'no' || cat.mobile_sidebar_status === 'no') return false;
    const mobStatus = cat.mobile?.status ?? cat.mobile_topbar_status;
    if (mobStatus === 'hide') return false;
    return true;
  };

  const safeCategories = getArray(categoriesData)
    .filter(isSidebarVisible)
    .slice()
    .sort((a, b) => {
      const diff = getSidebarOrder(a) - getSidebarOrder(b);
      if (diff !== 0) return diff;
      return (a.name || '').localeCompare(b.name || '');
    });

  const visibleCategories = showAllCategories ? safeCategories : safeCategories.slice(0, 12);

  const getCatImage = (node) => {
    if (!node) return null;
    const raw =
      node.mobile?.sidebar_image ||
      node.mobile_sidebar_image ||
      node.images?.image ||
      node.images?.desktop ||
      node.image ||
      node.icon;
    if (!raw || typeof raw !== 'string' || raw.startsWith('fa')) return null;
    return resolveImageUrl(raw);
  };

  const renderCatThumb = (node, sizeClass) => {
    const imgUrl = getCatImage(node);
    const iconSize = sizeClass === 'l1' ? 14 : sizeClass === 'l2' ? 12 : 10;
    return (
      <span className={`mob-sidebar-thumb mob-sidebar-thumb--${sizeClass}`} aria-hidden="true">
        {imgUrl ? (
          <img
            src={imgUrl}
            alt=""
            loading="lazy"
            decoding="async"
            className="mob-sidebar-thumb-img"
            onError={(e) => {
              e.currentTarget.style.display = 'none';
              const fallback = e.currentTarget.nextElementSibling;
              if (fallback) fallback.style.display = 'inline-flex';
            }}
          />
        ) : null}
        <span
          className="mob-sidebar-thumb-fallback"
          style={{ display: imgUrl ? 'none' : 'inline-flex' }}
        >
          <RiPriceTag3Line size={iconSize} />
        </span>
      </span>
    );
  };

  const viewAllLabel = (name = '') => {
    const trimmed = name.trim();
    return /^all\s+/i.test(trimmed) ? trimmed : `All ${trimmed}`;
  };

  const toggleDropdown = (key) => {
    setDropdowns((prev) => ({
      ...prev,
      [key]: !prev[key],
    }));
  };

  // Close offcanvas menu programmatically
  const closeOffcanvas = () => {
    const offcanvasEl = document.getElementById("offcanvasNavbar");
    if (offcanvasEl) {
      if (window.bootstrap && window.bootstrap.Offcanvas) {
        const instance = window.bootstrap.Offcanvas.getInstance(offcanvasEl) || new window.bootstrap.Offcanvas(offcanvasEl);
        if (instance) instance.hide();
      } else {
        offcanvasEl.classList.remove('show');
      }
    }
    // Remove lingering backdrop overlays
    document.querySelectorAll('.offcanvas-backdrop').forEach(el => el.remove());
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
    // Not every close path reliably fires bootstrap's "hidden.bs.offcanvas"
    // (e.g. the no-bootstrap-JS fallback above) — unfreeze the scroll
    // hide/show behaviour directly here too, so it never stays stuck.
    setIsDrawerOpen(false);
    lastScrollYRef.current = window.scrollY;
  };

  const userName = user ? (user.firstName || user.name || 'Customer') : 'Guest';

  return (
    <>
      <div ref={headerRef} className="site-header bg-white shadow-sm w-100">
        {/* === ROWS 1 & 2 collapse away on scroll-down, reappear on scroll-up === */}
        <div
          className="site-header-top"
          style={{
            height: hideTopBar ? "0px" : (topBarHeight != null ? `${topBarHeight}px` : "auto"),
            opacity: hideTopBar ? 0 : 1
          }}
        >
        <div className="site-header-top-inner" ref={topBarInnerRef}>
        {/* === ROW 1: HAMBURGER + LOGO + WISHLIST + CART + LOGIN === */}
        <div className="d-flex justify-content-between align-items-center px-1 pt-2 pb-1.5">
          {/* Left: Hamburger + Logo */}
          <div className="d-flex align-items-center gap-2.5">
            <button 
              className="btn p-1 border-0 flex-shrink-0 d-flex align-items-center justify-content-center" 
              type="button" 
              data-bs-toggle="offcanvas" 
              data-bs-target="#offcanvasNavbar"
              aria-controls="offcanvasNavbar"
              aria-label="Open navigation menu"
              style={{ borderRadius: '8px', marginRight: '10px' }}
            >
              <svg width="22" height="19" viewBox="0 0 22 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M1 1.5H21M1 9H11M1 16.5H21" stroke="#0b53a1" strokeWidth="3.6" strokeLinecap="round"/>
              </svg>
            </button>
            <Link to="/" className="d-inline-flex align-items-center">
              <img 
                src={logo || "/PrintLogo.png"} 
                alt="Printmont Logo" 
                style={{ height: "40px", maxWidth: "160px", objectFit: "contain" }} 
                onError={(e) => { e.target.src = "/PrintLogo.png"; }} 
              />
            </Link>
          </div>

          {/* Right: Wishlist + Cart + Login */}
          <div className="d-flex align-items-center mob-header-icons-row">
            {/* Wishlist */}
            <Link
              to="/wishlist"
              className="mob-header-icon-link mob-header-icon-btn"
              aria-label="Wishlist"
            >
              <svg
                className="mob-header-icon mob-header-icon--glyph"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.95"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
              >
                <path d="M12 20.4c-.3 0-.6-.1-.8-.3l-7-6.8C2.4 11.5 2.4 8.5 4.2 6.7c1.8-1.8 4.8-1.8 6.6 0l1.2 1.2 1.2-1.2c1.8-1.8 4.8-1.8 6.6 0 1.8 1.8 1.8 4.8 0 6.6l-7 6.8c-.2.2-.5.3-.8.3z" />
              </svg>
              <span className="mob-header-icon-badge">
                {wishlistCount || 0}
              </span>
            </Link>

            {/* Cart */}
            <Link
              to="/cart"
              className="mob-header-icon-link mob-header-icon-btn"
              aria-label="Cart"
            >
              <svg
                className="mob-header-icon mob-header-icon--glyph"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.95"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
              >
                <circle cx="9.2" cy="19.8" r="1.45" fill="currentColor" stroke="none" />
                <circle cx="17.8" cy="19.8" r="1.45" fill="currentColor" stroke="none" />
                <path d="M2.5 3.8h2.6l2.3 10.6a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 1.9-1.5l1.4-6.4H6.1" />
              </svg>
              <span className="mob-header-icon-badge">
                {cartCount || 0}
              </span>
            </Link>

            {/* Login / User */}
            <Link
              to={accountPath}
              onClick={goToAccount}
              className="mob-header-icon-link mob-header-account-link"
              aria-label={user ? "Account" : "Login"}
            >
              <svg
                className="mob-header-icon mob-header-icon--user"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.95"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
              >
                <circle cx="12" cy="12" r="9.4" />
                <circle cx="12" cy="9.4" r="3" />
                <path d="M6.8 18.6a5.8 5.8 0 0 1 10.4 0" />
              </svg>
              <span className="mob-header-account-label">
                {user
                  ? (user.first_name || user.firstName || (user.name || '').trim().split(/\s+/)[0] || (user.email ? user.email.split('@')[0] : '') || 'Account')
                  : 'Login'}
              </span>
            </Link>
          </div>
        </div>

        {/* === ROW 2: LOCATION STRIP === */}
        <div className="px-1 pb-1 pt-0.5">
          <div 
            className="d-flex align-items-center px-1 py-1.5 cursor-pointer rounded-2" 
            onClick={openLocationModal}
            style={{ 
              cursor: "pointer", 
              fontSize: "12px",
            }}
            title="Click to select delivery location"
          >
            <div className="d-inline-flex align-items-center gap-1 mw-100">
              <IoLocationOutline size={15} color="#00529b" className="flex-shrink-0" />
              {location?.is_set ? (
                <span className="text-dark text-truncate" style={{ fontSize: "12px" }}>
                  Deliver to <strong style={{ color: "#00529b" }}>{location.city_name} {location.pincode}</strong>
                </span>
              ) : (
                <span className="text-secondary text-truncate" style={{ fontSize: "12px" }}>
                  Deliver to <span style={{ color: "#00529b", fontWeight: 600 }}>Select City &amp; Pincode</span>
                </span>
              )}
              <IoChevronForward size={13} color="#00529b" className="flex-shrink-0" />
            </div>
          </div>
        </div>
        </div>
        </div>

        {/* === ROW 3: SEARCHBAR === */}
        <div className="navbar-search px-1 pb-1 pt-1 position-relative" style={{ zIndex: "4" }}>
          <SearchBar isMobileOverlay={true} />
        </div>
      </div>
      <div className="site-header-spacer" aria-hidden="true" />

      {/* =========================================================================
          OFFCANVAS SIDEBAR (Matches provided wireframe layout precisely)
          ========================================================================= */}
      <div
        className="offcanvas offcanvas-start mob-sidebar-offcanvas"
        tabIndex="-1"
        id="offcanvasNavbar"
        aria-labelledby="offcanvasNavbarLabel"
      >
        {/* 1. Header (Deep Blue with User Avatar & Close button) */}
        <div className="mob-sidebar-header">
          <div className="mob-sidebar-user-row">
            <div className="d-flex align-items-center gap-2.5">
              <div className="mob-sidebar-user-avatar">
                <FaRegUserCircle size={24} />
              </div>
              <h5 className="mob-sidebar-user-name px-1">Hi {userName}</h5>
            </div>
            <button
              type="button"
              className="mob-sidebar-close-btn"
              onClick={closeOffcanvas}
              aria-label="Close menu"
            >
              <AiOutlineClose size={16} />
            </button>
          </div>

          {/* 1.1 Action Bar underneath user (Track your order | Login & Signup) */}
          <div className="mob-sidebar-actions-row">
            <Link
              to="/track-order"
              className="mob-sidebar-action-link"
              onClick={closeOffcanvas}
            >
              Track your order
            </Link>
            <div className="mob-sidebar-action-divider" />
            {user ? (
              <Link
                to={accountPath}
                className="mob-sidebar-action-link"
                onClick={(e) => { closeOffcanvas(); goToAccount(e); }}
              >
                My Account
              </Link>
            ) : (
              <Link
                to="/login"
                className="mob-sidebar-action-link"
                onClick={closeOffcanvas}
              >
                Login &amp; Signup
              </Link>
            )}
          </div>
        </div>

        {/* 2. Middle Category Accordion List (White Background) */}
        <div className="mob-sidebar-body">
          <ul className="mob-sidebar-cat-list">
            {offerZone.enabled && (
              <li className="mob-sidebar-cat-item offer-zone-sidebar-item">
                <Link
                  to={offerZone.link}
                  className="mob-sidebar-cat-row offer-zone-sidebar-link"
                  onClick={closeOffcanvas}
                >
                  <span className="mob-sidebar-cat-left">
                    <span className="offer-zone-sidebar-icon">
                      <OfferZoneIcon icon={offerZone.icon} size={18} />
                    </span>
                    <span className="mob-sidebar-cat-title offer-zone-sidebar-title">{offerZone.label}</span>
                  </span>
                </Link>
              </li>
            )}
            {visibleCategories.map((item, index) => {
              const itemChildren = getArray(item.children || item.subcategories)
                .filter(isSidebarVisible)
                .slice()
                .sort((a, b) => {
                  const diff = getSidebarOrder(a) - getSidebarOrder(b);
                  if (diff !== 0) return diff;
                  return (a.name || '').localeCompare(b.name || '');
                });

              const hasChildren = itemChildren.length > 0;
              const isExpanded = !!dropdowns[item.id];

              return (
                <li
                  className={`mob-sidebar-cat-item${isExpanded ? ' is-expanded' : ''}`}
                  key={item.id || index}
                >
                  {hasChildren ? (
                    <>
                      <button
                        type="button"
                        className="mob-sidebar-cat-row"
                        onClick={() => toggleDropdown(item.id)}
                        aria-expanded={isExpanded}
                      >
                        <span className="mob-sidebar-cat-left">
                          {renderCatThumb(item, 'l1')}
                          <span className="d-flex flex-column text-start" style={{ minWidth: 0 }}>
                            <span className="mob-sidebar-cat-title">{item.mobile?.sidebar_title || item.mobile_sidebar_title || item.mobile?.title || item.name}</span>
                            {item.mobile_menu_desc && item.mobile_menu_desc_status !== 'hide' && (
                              <span className="text-muted text-truncate" style={{ fontSize: '11px', lineHeight: 1.2 }}>{item.mobile_menu_desc}</span>
                            )}
                          </span>
                        </span>
                        <span className="mob-sidebar-cat-toggle-icon" aria-hidden="true">
                          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                            <path d="M2.5 8H13.5" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" />
                            <path
                              className="mob-sidebar-plus-vertical"
                              d="M8 2.5V13.5"
                              stroke="currentColor"
                              strokeWidth="1.5"
                              strokeLinecap="round"
                            />
                          </svg>
                        </span>
                      </button>

                      <div
                        className={`mob-sidebar-collapse${isExpanded ? ' mob-sidebar-collapse-open' : ''}`}
                        aria-hidden={!isExpanded}
                      >
                        <div className="mob-sidebar-collapse-inner">
                          <ul className="mob-sidebar-sub-list">
                            {itemChildren.map((sub, sIdx) => {
                              const subChildren = getArray(sub.children || sub.subcategories)
                                .filter(isSidebarVisible)
                                .slice()
                                .sort((a, b) => {
                                  const diff = getSidebarOrder(a) - getSidebarOrder(b);
                                  if (diff !== 0) return diff;
                                  return (a.name || '').localeCompare(b.name || '');
                                });
                              const hasSubChildren = subChildren.length > 0;
                              const subKey = `${item.id}-${sub.id || sIdx}`;
                              const isSubExpanded = !!dropdowns[subKey];

                              return (
                                <li
                                  className={`mob-sidebar-sub-item${isSubExpanded ? ' is-sub-expanded' : ''}`}
                                  key={sub.id || sIdx}
                                >
                                  {hasSubChildren ? (
                                    <>
                                      <button
                                        type="button"
                                        className="mob-sidebar-sub-row"
                                        onClick={() => toggleDropdown(subKey)}
                                        aria-expanded={isSubExpanded}
                                      >
                                        <span className="mob-sidebar-sub-left">
                                          {renderCatThumb(sub, 'l2')}
                                          <span className="mob-sidebar-sub-title">{sub.name}</span>
                                        </span>
                                        <span className="mob-sidebar-subcat-toggle-icon" aria-hidden="true">
                                          <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
                                            <path d="M3.5 6L8 10.5L12.5 6" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
                                          </svg>
                                        </span>
                                      </button>

                                      <div
                                        className={`mob-sidebar-collapse${isSubExpanded ? ' mob-sidebar-collapse-open' : ''}`}
                                        aria-hidden={!isSubExpanded}
                                      >
                                        <div className="mob-sidebar-collapse-inner">
                                          <ul className="mob-sidebar-subsub-list">
                                            {subChildren.map((subSub, ssIdx) => (
                                              <li key={subSub.id || ssIdx}>
                                                <Link
                                                  to={`/${subSub.slug || subSub.id}`}
                                                  className="mob-sidebar-subsub-link"
                                                  onClick={closeOffcanvas}
                                                >
                                                  {renderCatThumb(subSub, 'l3')}
                                                  <span className="mob-sidebar-subsub-title">{subSub.name}</span>
                                                </Link>
                                              </li>
                                            ))}
                                            <li>
                                              <Link
                                                to={`/${sub.slug || sub.id}`}
                                                className="mob-sidebar-subsub-link mob-sidebar-view-all-link"
                                                onClick={closeOffcanvas}
                                              >
                                                {viewAllLabel(sub.name)}
                                                <svg width="12" height="12" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                                  <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" />
                                                </svg>
                                              </Link>
                                            </li>
                                          </ul>
                                        </div>
                                      </div>
                                    </>
                                  ) : (
                                    <Link
                                      to={`/${sub.slug || sub.id}`}
                                      className="mob-sidebar-sub-link"
                                      onClick={closeOffcanvas}
                                    >
                                      <span className="mob-sidebar-sub-left">
                                        {renderCatThumb(sub, 'l2')}
                                        <span className="mob-sidebar-sub-title">{sub.name}</span>
                                      </span>
                                    </Link>
                                  )}
                                </li>
                              );
                            })}
                            <li className="mob-sidebar-sub-item">
                              <Link
                                to={`/${item.slug || item.id}`}
                                className="mob-sidebar-sub-link mob-sidebar-view-all-link"
                                onClick={closeOffcanvas}
                              >
                                {viewAllLabel(item.name)}
                                <svg width="12" height="12" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                  <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" />
                                </svg>
                              </Link>
                            </li>
                          </ul>
                        </div>
                      </div>
                    </>
                  ) : (
                    <Link
                      to={`/${item.slug || item.id}`}
                      className="mob-sidebar-cat-row"
                      onClick={closeOffcanvas}
                    >
                      <span className="mob-sidebar-cat-left">
                        {renderCatThumb(item, 'l1')}
                        <span className="mob-sidebar-cat-title">{item.name}</span>
                      </span>
                      <span className="mob-sidebar-cat-toggle-icon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
                          <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
                        </svg>
                      </span>
                    </Link>
                  )}
                </li>
              );
            })}

            {safeCategories.length > 12 && (
              <li className="px-4 py-2">
                <button
                  type="button"
                  className="btn btn-sm btn-link fw-semibold text-decoration-none p-0"
                  style={{ color: '#0b53a1' }}
                  onClick={() => setShowAllCategories(!showAllCategories)}
                >
                  {showAllCategories ? "Show Less" : "+ More Categories"}
                </button>
              </li>
            )}
          </ul>

          {/* 3. Bottom Light-Blue Block (Account & Support Services - now inside scrollable body) */}
          <div className="mob-sidebar-bottom-nav">
            <ul className="mob-sidebar-nav-list">
              <li className="mob-sidebar-nav-item">
                <Link
                  to={accountPath}
                  className="mob-sidebar-nav-link"
                  onClick={(e) => { closeOffcanvas(); goToAccount(e); }}
                >
                  <span className="mob-sidebar-nav-icon">
                    <RiUser3Line />
                  </span>
                  <span>My Account</span>
                </Link>
              </li>

              <li className="mob-sidebar-nav-item">
                <Link
                  to="/orders"
                  className="mob-sidebar-nav-link"
                  onClick={closeOffcanvas}
                >
                  <span className="mob-sidebar-nav-icon">
                    <RiShoppingBag3Line />
                  </span>
                  <span>Order History</span>
                </Link>
              </li>

              <li className="mob-sidebar-nav-item">
                <Link
                  to="/printmont-coin"
                  className="mob-sidebar-nav-link"
                  onClick={closeOffcanvas}
                >
                  <span className="mob-sidebar-nav-icon">
                    <RiWallet3Line />
                  </span>
                  <span>My Wallet</span>
                </Link>
              </li>

              <li className="mob-sidebar-nav-item">
                <Link
                  to="/help-center"
                  className="mob-sidebar-nav-link"
                  onClick={closeOffcanvas}
                >
                  <span className="mob-sidebar-nav-icon">
                    <RiCustomerService2Line />
                  </span>
                  <span>Help Center</span>
                </Link>
              </li>

              <li className="mob-sidebar-nav-item">
                <Link
                  to="/franchise"
                  className="mob-sidebar-nav-link"
                  onClick={closeOffcanvas}
                >
                  <span className="mob-sidebar-nav-icon">
                    <RiBuilding4Line />
                  </span>
                  <span>Franchise Enquire</span>
                </Link>
              </li>

              <li className="mob-sidebar-nav-item">
                <Link
                  to="/become-a-seller"
                  className="mob-sidebar-nav-link"
                  onClick={closeOffcanvas}
                >
                  <span className="mob-sidebar-nav-icon">
                    <RiStore3Line />
                  </span>
                  <span>Become A Seller</span>
                </Link>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </>
  );
};

export default MobileHeader;
