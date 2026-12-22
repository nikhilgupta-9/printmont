import React from "react";
import { Link, useLocation } from "react-router-dom";
import { HiOutlineHome, HiHome } from "react-icons/hi2";
import { BiCategory, BiSolidCategory } from "react-icons/bi";
import { BsCart3, BsCartFill } from "react-icons/bs";
import { FaRegUserCircle, FaUserCircle } from "react-icons/fa";
import { useCheckout } from "../../context/CheckoutContext";
import "./MobileBottomNav.css";

const NAV_ITEMS = [
  { to: "/", label: "Home", Icon: HiOutlineHome, ActiveIcon: HiHome, match: (p) => p === "/" },
  { to: "/category", label: "Categories", Icon: BiCategory, ActiveIcon: BiSolidCategory, match: (p) => p.startsWith("/category") },
  { to: "/cart", label: "Cart", Icon: BsCart3, ActiveIcon: BsCartFill, match: (p) => p.startsWith("/cart"), showBadge: true },
  { to: "/my-account", label: "Account", Icon: FaRegUserCircle, ActiveIcon: FaUserCircle, match: (p) => p.startsWith("/my-account") || p.startsWith("/account") },
];

const HIDDEN_ON = ["/login", "/signup", "/register", "/forgot-password"];

// Flipkart-style bottom tab bar, phones/tablets only (<992px) — hidden on desktop via CSS.
const MobileBottomNav = () => {
  const location = useLocation();
  const checkoutContext = useCheckout();
  const cartItems = checkoutContext?.cartItems || [];
  const cartCount = cartItems.reduce((sum, item) => sum + (item.quantity || 1), 0);

  // Auth flows have their own fixed Login/Continue bar at the bottom —
  // stacking the site-wide tab bar under it ate real screen space and
  // forced a scrollbar on content that would otherwise fit.
  if (HIDDEN_ON.some((path) => location.pathname.startsWith(path))) {
    return null;
  }

  return (
    <>
      <div className="mobile-bottom-nav-spacer d-lg-none" aria-hidden="true" />
      <nav className="mobile-bottom-nav d-lg-none" aria-label="Primary">
        {NAV_ITEMS.map((item) => {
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
                {item.showBadge && cartCount > 0 && (
                  <span className="mobile-bottom-nav-badge">{cartCount}</span>
                )}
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
