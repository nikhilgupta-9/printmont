import React, { useEffect, useRef, useState } from "react";
import { Link, useLocation } from "react-router-dom";
import { HiOutlineHome, HiHome } from "react-icons/hi2";
import { BiCategory, BiSolidCategory } from "react-icons/bi";
import { BsBoxSeam, BsBoxSeamFill } from "react-icons/bs";
import { FaRegUserCircle, FaUserCircle } from "react-icons/fa";
import useOfferZoneSettings from "./useOfferZoneSettings";
import OfferZoneIcon from "./OfferZoneIcon";
import "./MobileBottomNav.css";

const BASE_NAV_ITEMS = [
  { to: "/", label: "Home", Icon: HiOutlineHome, ActiveIcon: HiHome, match: (p) => p === "/" },
  { to: "/categories", label: "Categories", Icon: BiCategory, ActiveIcon: BiSolidCategory, match: (p) => p.startsWith("/categories") || p.startsWith("/category") },
  { to: "/bulk-order", label: "Bulk Order", Icon: BsBoxSeam, ActiveIcon: BsBoxSeamFill, match: (p) => p.startsWith("/bulk-order") || p.startsWith("/bulk-orders") },
  { to: "/my-account", label: "Account", Icon: FaRegUserCircle, ActiveIcon: FaUserCircle, match: (p) => p.startsWith("/my-account") || p.startsWith("/account") },
];

const HIDDEN_ON = ["/login", "/signup", "/register", "/forgot-password", "/select-location", "/product/"];

const SCROLL_HIDE_ON = (pathname) =>
  pathname === "/" ||
  pathname.startsWith("/allproducts") ||
  pathname.startsWith("/products") ||
  pathname.startsWith("/category") ||
  pathname.startsWith("/categories");

const SCROLL_HIDE_BODY_CLASS = "pm-scroll-hide-bottom-nav";
const SCROLL_THRESHOLD = 8;

// Flipkart-style bottom tab bar, phones/tablets only (<992px) — hidden on desktop via CSS.
const MobileBottomNav = () => {
  const location = useLocation();
  const offerZone = useOfferZoneSettings();
  const [hidden, setHidden] = useState(false);
  const lastScrollY = useRef(0);

  useEffect(() => {
    setHidden(false);
    lastScrollY.current = window.scrollY;

    const handleScroll = () => {
      const scrollHideEnabled =
        SCROLL_HIDE_ON(location.pathname) ||
        document.body.classList.contains(SCROLL_HIDE_BODY_CLASS);

      if (!scrollHideEnabled) {
        setHidden(false);
        lastScrollY.current = window.scrollY;
        return;
      }

      const currentY = window.scrollY;
      const delta = currentY - lastScrollY.current;

      if (Math.abs(delta) < SCROLL_THRESHOLD) return;

      if (currentY <= 0) {
        setHidden(false);
      } else if (delta > 0) {
        setHidden(true);
      } else {
        setHidden(false);
      }

      lastScrollY.current = currentY;
    };

    window.addEventListener("scroll", handleScroll, { passive: true });
    return () => window.removeEventListener("scroll", handleScroll);
  }, [location.pathname]);

  // Insert the admin-controlled Offer Zone tab right after Home when enabled.
  const navItems = offerZone.enabled
    ? [
        ...BASE_NAV_ITEMS.slice(0, 1),
        {
          to: offerZone.link,
          label: offerZone.label,
          Icon: (props) => <OfferZoneIcon icon={offerZone.icon} {...props} />,
          ActiveIcon: (props) => <OfferZoneIcon icon={offerZone.icon} {...props} />,
          match: (p) => p.startsWith("/allproducts") && location.search.includes("discount"),
          isOfferZone: true,
        },
        ...BASE_NAV_ITEMS.slice(1),
      ]
    : BASE_NAV_ITEMS;

  // Auth flows have their own fixed Login/Continue bar at the bottom —
  // stacking the site-wide tab bar under it ate real screen space and
  // forced a scrollbar on content that would otherwise fit.
  if (HIDDEN_ON.some((path) => location.pathname.startsWith(path))) {
    return null;
  }

  return (
    <>
      <div className="mobile-bottom-nav-spacer d-lg-none" aria-hidden="true" />
      <nav
        className={`mobile-bottom-nav d-lg-none ${hidden ? "mobile-bottom-nav--hidden" : ""}`}
        aria-label="Primary"
      >
        {navItems.map((item) => {
          const isActive = item.match(location.pathname);
          const ItemIcon = isActive ? item.ActiveIcon : item.Icon;
          return (
            <Link
              key={item.to}
              to={item.to}
              className={`mobile-bottom-nav-link ${isActive ? "is-active" : ""}`}
            >
              <span className="mobile-bottom-nav-icon">
                <ItemIcon size={22} />
              </span>
              <span className="mobile-bottom-nav-label">{item.label}</span>
            </Link>
          );
        })}
      </nav>
    </>
  );
};

export default MobileBottomNav;
