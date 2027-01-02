import React, { useEffect, useState, lazy } from "react";
import { Navigate, useParams } from "react-router-dom";
import { API_ENDPOINTS } from "../../../config/apiEndpoints";
import { useAuth } from "../../../context/AuthContext";

const CategoryPage = lazy(() => import("./CategoryPage"));
const ProductDetails = lazy(() => import("../../products/ProductDetails"));

// In-memory cache: slug -> boolean (true if active category, false if not)
const categorySlugCache = new Map();

/**
 * Clean redirect from legacy `/category/:id` URLs to root `/:id` (no `/category/` prefix).
 */
export function CategorySlugRedirect() {
  const { id } = useParams();
  if (!id) return <Navigate to="/categories" replace />;
  return <Navigate to={`/${id}`} replace />;
}

/**
 * Resolves root-level `/:slug` URLs without `/category/` in the path.
 * Active category slugs (e.g. `/bulk-printing-service`) render <CategoryPage />,
 * matching logged-in username redirects to `/:username/profile`,
 * and other slugs fall back to <ProductDetails /> (which renders 404 if not found).
 */
export default function RootSlugResolver() {
  const { slug } = useParams();
  const { user } = useAuth();
  const normalizedSlug = String(slug || "").trim();

  const [kind, setKind] = useState(() => {
    if (!normalizedSlug) return "product";
    if (categorySlugCache.has(normalizedSlug)) {
      return categorySlugCache.get(normalizedSlug) ? "category" : "product";
    }
    return "loading";
  });

  useEffect(() => {
    if (!normalizedSlug) {
      setKind("product");
      return;
    }

    if (categorySlugCache.has(normalizedSlug)) {
      setKind(categorySlugCache.get(normalizedSlug) ? "category" : "product");
      return;
    }

    let cancelled = false;
    setKind("loading");

    fetch(API_ENDPOINTS.CATEGORY_BY_SLUG(normalizedSlug))
      .then((res) => (res.ok ? res.json() : null))
      .then((data) => {
        const isCategory = Boolean(data?.success && data?.data?.id);
        categorySlugCache.set(normalizedSlug, isCategory);
        if (!cancelled) {
          setKind(isCategory ? "category" : "product");
        }
      })
      .catch(() => {
        if (!cancelled) {
          setKind("product");
        }
      });

    return () => {
      cancelled = true;
    };
  }, [normalizedSlug]);

  if (kind === "loading") {
    return <div style={{ minHeight: "60vh" }} />;
  }

  if (kind === "category") {
    return <CategoryPage slugOverride={normalizedSlug} />;
  }

  const userSlug = user
    ? String(user.username || user.name || "")
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, "-")
        .replace(/(^-|-$)+/g, "")
    : "";
  if (userSlug && normalizedSlug.toLowerCase() === userSlug) {
    return <Navigate to={`/${normalizedSlug}/profile`} replace />;
  }

  return <ProductDetails />;
}
