import { useState, useEffect, useMemo, useCallback } from "react";
import { useSearchParams, useNavigate, useParams } from "react-router-dom";
import { API_ENDPOINTS } from "../../config/apiEndpoints";

const DEFAULT_LIMIT = 40;

const STANDARD_FILTER_KEYS = new Set([
  "brand",
  "size",
  "color",
  "fabric",
  "material",
  "type",
  "pattern",
  "shape",
  "gender",
  "fit",
  "occasion",
  "discount",
]);

function matchesDynamicValues(product, filterKey, selectedValues = []) {
  if (!selectedValues.length) return true;
  const fv = product.filter_values || {};
  const prodVals = Array.isArray(fv[filterKey]) ? fv[filterKey] : [];
  if (prodVals.length > 0) {
    return prodVals.some((pv) =>
      selectedValues.some((sv) => sv.toLowerCase() === String(pv).toLowerCase())
    );
  }
  return false;
}

export function matchesProductFilters(product, filters, priceBounds = {}) {
  const {
    category = "",
    brands = [],
    sizes = [],
    colors = [],
    fabrics = [],
    types = [],
    patterns = [],
    genders = [],
    fits = [],
    occasions = [],
    dynamicFilters = {},
    priceMin,
    priceMax,
    minDiscount = 0,
    excludeOutOfStock = false,
    assuredOnly = false,
    minRating = 0,
  } = filters || {};

  const { hasMinPrice = false, hasMaxPrice = false } = priceBounds;
  const fv = product.filter_values || {};

  // Category (only applied when not already locked by categoryScope)
  if (category) {
    const catLower = category.toLowerCase();
    const matches =
      (product.category && product.category.toLowerCase().includes(catLower)) ||
      (product.subCategory && product.subCategory.toLowerCase().includes(catLower)) ||
      (product.subSubCategory && product.subSubCategory.toLowerCase().includes(catLower)) ||
      (product.leafCategory && product.leafCategory.toLowerCase().includes(catLower));
    if (!matches) return false;
  }

  // Multi-select attributes (prefer DB filter_values arrays, fallback to normalized product field)
  const checkMulti = (selected, keyList, fallbackArr) => {
    if (!selected.length) return true;
    const pool = [];
    for (const k of keyList) {
      if (Array.isArray(fv[k]) && fv[k].length > 0) pool.push(...fv[k]);
    }
    const candidates = pool.length > 0 ? pool : fallbackArr;
    return candidates.some((v) =>
      selected.some((sv) => sv.toLowerCase() === String(v || "").toLowerCase())
    );
  };

  if (!checkMulti(brands, ["brand"], [product.brand])) return false;
  if (!checkMulti(sizes, ["size"], product.sizes || [])) return false;
  if (!checkMulti(colors, ["color"], product.colors || [])) return false;
  if (!checkMulti(fabrics, ["material", "fabric"], [product.fabric])) return false;
  if (!checkMulti(types, ["type"], [product.type])) return false;
  if (!checkMulti(patterns, ["pattern", "shape"], [product.pattern])) return false;
  if (!checkMulti(genders, ["gender"], [product.gender])) return false;
  if (!checkMulti(fits, ["fit"], [product.fit])) return false;
  if (!checkMulti(occasions, ["occasion"], [product.occasion])) return false;

  // Dynamic Filter Master groups (e.g., collar, pack_of, sleeves, or any custom admin group)
  for (const [dKey, dVals] of Object.entries(dynamicFilters || {})) {
    if (Array.isArray(dVals) && dVals.length > 0) {
      if (!matchesDynamicValues(product, dKey, dVals)) return false;
    }
  }

  // Price Range
  const effPrice = product.discountedPrice || product.price;
  if (hasMinPrice && priceMin !== undefined && effPrice < priceMin) return false;
  if (hasMaxPrice && priceMax !== undefined && effPrice > priceMax) return false;

  // Discount, Availability, Assured, Rating
  if (minDiscount > 0 && product.discountPercent < minDiscount) return false;
  if (excludeOutOfStock && !product.inStock) return false;
  if (assuredOnly && !product.isAssured) return false;
  if (minRating > 0 && product.rating < minRating) return false;

  return true;
}

export default function useProductFilters(categoryScope = null) {
  const [searchParams, setSearchParams] = useSearchParams();
  const navigate = useNavigate();
  const { collectionSlug = "" } = useParams();
  const normalizedSlug = collectionSlug.toLowerCase().trim();
  const scopeId = categoryScope?.id != null ? String(categoryScope.id) : "";
  const scopeName = categoryScope?.name || "";

  const [rawProducts, setRawProducts] = useState([]);
  const [apiFilterGroups, setApiFilterGroups] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Known SEO collection slug mappings for `/products/:collectionSlug`
  const SLUG_TO_COLLECTION = {
    bestseller: "bestseller",
    bestsellers: "bestseller",
    "our-bestseller": "bestseller",
    "our-bestsellers": "bestseller",
    "top-rated": "top_rated",
    toprated: "top_rated",
    "top-deal": "top_deal",
    "top-deals": "top_deal",
    deals: "top_deal",
    "top-selection": "top_selection",
    discount: "discount",
    discounts: "discount",
    "discount-for-you": "discount",
    "special-offer": "discount",
    "special-offers": "discount",
    "flash-sale": "discount",
    "end-of-season-sale": "discount",
    featured: "featured",
    "new-arrival": "new_arrivals",
    "new-arrivals": "new_arrivals",
    newest: "new_arrivals",
    popular: "popular",
    popularity: "popular",
    "recently-viewed": "popular",
  };
  const slugMappedAction = normalizedSlug ? (SLUG_TO_COLLECTION[normalizedSlug] || "") : "";
  const slugFallbackQuery = normalizedSlug && !slugMappedAction
    ? normalizedSlug.replace(/-/g, " ")
    : "";

  // URL state sync
  const currentPage = parseInt(searchParams.get("page") || "1", 10);
  const defaultSortForSlug = slugMappedAction === "new_arrivals"
    ? "Newest First"
    : (slugMappedAction === "popular" || slugMappedAction === "top_selection" ? "Popularity" : "Relevance");
  const currentSort = searchParams.get("sort") || defaultSortForSlug;
  const searchQuery = searchParams.get("q") || searchParams.get("search") || searchParams.get("query") || slugFallbackQuery;

  // Collection / Section Flags from URL or SEO slug
  const collectionFilter = (
    searchParams.get("filter") ||
    searchParams.get("collection") ||
    searchParams.get("action") ||
    slugMappedAction ||
    ""
  ).toLowerCase().trim();
  const isBestsellerFilter = searchParams.get("bestseller") === "1" || searchParams.get("bestseller") === "true" || collectionFilter === "bestseller" || collectionFilter === "bestsellers" || collectionFilter === "our_bestseller" || collectionFilter === "our_bestsellers";
  const isTopRatedFilter = searchParams.get("top_rated") === "1" || searchParams.get("top_rated") === "true" || collectionFilter === "top_rated" || collectionFilter === "toprated";
  const isTopDealFilter = searchParams.get("top_deal") === "1" || searchParams.get("top_deal") === "true" || collectionFilter === "top_deal" || collectionFilter === "deals" || collectionFilter === "top_deals";
  const isFeaturedFilter = searchParams.get("featured") === "1" || searchParams.get("featured") === "true" || collectionFilter === "featured";
  const isDiscountFilter = searchParams.get("discount") === "1" || collectionFilter === "discount" || collectionFilter === "special_offer" || collectionFilter === "special_offers" || collectionFilter === "flash_sale";
  const isTopSelectionFilter = collectionFilter === "top_selection";

  // Filter selections from URL or state
  const selectedCategory = scopeName || searchParams.get("category") || "";
  const selectedSubCategory = searchParams.get("sub_category") || "";
  const selectedSubSubCategory = searchParams.get("sub_sub_category") || "";

  const selectedBrands = useMemo(() => (searchParams.get("brand") ? searchParams.get("brand").split(",") : []), [searchParams]);
  const selectedSizes = useMemo(() => (searchParams.get("size") ? searchParams.get("size").split(",") : []), [searchParams]);
  const selectedColors = useMemo(() => (searchParams.get("color") ? searchParams.get("color").split(",") : []), [searchParams]);
  const selectedFabrics = useMemo(() => (searchParams.get("fabric") ? searchParams.get("fabric").split(",") : (searchParams.get("material") ? searchParams.get("material").split(",") : [])), [searchParams]);
  const selectedTypes = useMemo(() => (searchParams.get("type") ? searchParams.get("type").split(",") : []), [searchParams]);
  const selectedPatterns = useMemo(() => (searchParams.get("pattern") ? searchParams.get("pattern").split(",") : (searchParams.get("shape") ? searchParams.get("shape").split(",") : [])), [searchParams]);
  const selectedGenders = useMemo(() => (searchParams.get("gender") ? searchParams.get("gender").split(",") : []), [searchParams]);
  const selectedFits = useMemo(() => (searchParams.get("fit") ? searchParams.get("fit").split(",") : []), [searchParams]);
  const selectedOccasions = useMemo(() => (searchParams.get("occasion") ? searchParams.get("occasion").split(",") : []), [searchParams]);

  // Dynamic Filter Master groups (everything except standard/discount keys)
  const dynamicFilterGroups = useMemo(
    () => (apiFilterGroups || []).filter((g) => g.filter_key && g.filter_key !== "discount"),
    [apiFilterGroups]
  );

  const selectedDynamicFilters = useMemo(() => {
    const out = {};
    dynamicFilterGroups.forEach((g) => {
      const k = g.filter_key;
      if (STANDARD_FILTER_KEYS.has(k)) return;
      const raw = searchParams.get(k);
      if (raw) {
        out[k] = raw.split(",").filter(Boolean);
      }
    });
    return out;
  }, [dynamicFilterGroups, searchParams]);

  const minPriceParam = searchParams.get("minPrice");
  const maxPriceParam = searchParams.get("maxPrice");
  const minDiscountParam = searchParams.get("minDiscount");
  const excludeOutOfStock = searchParams.get("inStock") === "true";
  const assuredOnly = searchParams.get("assured") === "true";
  const minRatingParam = searchParams.get("minRating");
  const minRating = minRatingParam ? parseFloat(minRatingParam) : 0;

  // Fetch initial product dataset
  useEffect(() => {
    let isMounted = true;
    const fetchProducts = async () => {
      try {
        setLoading(true);
        const res = await fetch(API_ENDPOINTS.PRODUCTS);
        if (!res.ok) throw new Error(`HTTP Error: ${res.status}`);
        const data = await res.json();

        if (!isMounted) return;

        if (data && Array.isArray(data.filters)) {
          setApiFilterGroups(data.filters);
        }

        const list = data && data.success && Array.isArray(data.data)
          ? data.data
          : Array.isArray(data)
            ? data
            : data && Array.isArray(data.products)
              ? data.products
              : [];

        const formatted = list.map((p) => {
          let images = ["https://placehold.co/400x550/f5f5f5/888888?text=Printmont"];
          if (Array.isArray(p.images) && p.images.length > 0) {
            images = p.images.map((img) => (typeof img === "string" ? img : (img.image_url || img.url))).filter(Boolean);
          } else if (p.primary_image) {
            images = [p.primary_image];
          } else if (p.thumbnail) {
            images = [p.thumbnail];
          } else if (p.thumbnail_image) {
            images = [p.thumbnail_image];
          } else if (p.img) {
            images = [p.img];
          }

          // Exact price computations
          const rawSelling = parseFloat(p.selling_price || p.offer_price || p.discount_price || p.price) || 0;
          let rawMrp = parseFloat(p.mrp || p.regular_price || p.original_price) || 0;
          
          if (rawMrp <= rawSelling || rawMrp === 0) {
            rawMrp = rawSelling > 0 ? Math.round(rawSelling * 1.5) : 2999;
          }
          const sellingPrice = rawSelling > 0 ? rawSelling : 1499;
          const mrp = rawMrp;
          const discountPercent = p.discount_percent || p.discount_pct || (mrp > sellingPrice ? Math.round(((mrp - sellingPrice) / mrp) * 100) : 50);

          // Sizes
          let sizes = [];
          if (Array.isArray(p.sizes)) {
            sizes = p.sizes;
          } else if (typeof p.sizes === "string" && p.sizes.trim()) {
            try {
              sizes = JSON.parse(p.sizes);
            } catch {
              sizes = p.sizes.split(",").map((s) => s.trim()).filter(Boolean);
            }
          }
          if (!sizes.length && p.size_attributes) {
            try {
              const parsed = typeof p.size_attributes === "string" ? JSON.parse(p.size_attributes) : p.size_attributes;
              if (Array.isArray(parsed)) sizes = parsed.map((s) => s.size || s.name || s).filter(Boolean);
            } catch (e) { }
          }
          if (!sizes.length) {
            sizes = ["S", "M", "L", "XL", "XXL"];
          }

          // Colors
          let colors = [];
          if (Array.isArray(p.colors)) {
            colors = p.colors.map(c => typeof c === "string" ? c : (c.name || "")).filter(Boolean);
          } else if (typeof p.colors === "string" && p.colors.trim()) {
            try {
              const parsed = JSON.parse(p.colors);
              colors = parsed.map(c => typeof c === "string" ? c : (c.name || "")).filter(Boolean);
            } catch {
              colors = p.colors.split(",").map((c) => c.trim()).filter(Boolean);
            }
          } else if (p.color) {
            colors = p.color.split(",").map((c) => c.trim()).filter(Boolean);
          }
          if (!colors.length) {
            colors = ["Navy Blue", "Black", "White", "Grey"];
          }

          // Fabric / Material
          const fabric = p.material || p.fabric || (p.id % 2 === 0 ? "Cotton" : "Polyester Blend");

          // Type
          const type = p.type || (p.name && p.name.includes("Shirt") ? "T-Shirt" : "Casual Wear");

          // Pattern
          const pattern = p.shape || p.pattern || (p.id % 2 === 0 ? "Solid" : "Graphic Print");

          // Gender
          let gender = (p.gender || "Men").trim();
          if (gender === "male") gender = "Men";
          if (gender === "female") gender = "Women";
          if (gender === "unisex") gender = "Unisex";

          // Fit
          const fit = p.fit || (p.id % 2 === 0 ? "Regular Fit" : "Slim Fit");

          // Occasion
          const occasion = p.occasion || "Casual";

          const minQty = parseInt(p.min_quantity || p.minimum_quantity || p.minQty, 10) || 10;

          // Rating
          const pIdNum = parseInt(p.id, 10) || 1;
          const rating = 4.2 + (pIdNum % 8) * 0.1;
          const ratingCount = 80 + (pIdNum % 40) * 12;

          const catName = p.category_name || p.main_category_name || "";
          const subCatName = p.sub_category_name || "";
          const subSubCatName = p.sub_sub_category_name || "";
          const dbFilterValues = (p.filter_values && typeof p.filter_values === "object" && !Array.isArray(p.filter_values))
            ? p.filter_values
            : {};

          const finalBrand = (Array.isArray(dbFilterValues.brand) && dbFilterValues.brand[0])
            ? dbFilterValues.brand[0]
            : ((p.brand && !p.brand.includes("Deprecated")) ? p.brand : "Printmont");
          const finalColors = (Array.isArray(dbFilterValues.color) && dbFilterValues.color.length > 0)
            ? dbFilterValues.color
            : colors;
          const finalSizes = (Array.isArray(dbFilterValues.size) && dbFilterValues.size.length > 0)
            ? dbFilterValues.size
            : sizes;
          const finalFabric = (Array.isArray(dbFilterValues.material) && dbFilterValues.material[0])
            ? dbFilterValues.material[0]
            : fabric;
          const finalType = (Array.isArray(dbFilterValues.type) && dbFilterValues.type[0])
            ? dbFilterValues.type[0]
            : type;
          const finalPattern = (Array.isArray(dbFilterValues.pattern) && dbFilterValues.pattern[0])
            ? dbFilterValues.pattern[0]
            : pattern;
          const finalGender = (Array.isArray(dbFilterValues.gender) && dbFilterValues.gender[0])
            ? dbFilterValues.gender[0]
            : gender;
          const finalFit = (Array.isArray(dbFilterValues.fit) && dbFilterValues.fit[0])
            ? dbFilterValues.fit[0]
            : fit;
          const finalOccasion = (Array.isArray(dbFilterValues.occasion) && dbFilterValues.occasion[0])
            ? dbFilterValues.occasion[0]
            : occasion;

          return {
            id: p.id || Math.random().toString(),
            name: p.name || p.title || "Product",
            title: p.name || p.title || "Product",
            brand: finalBrand,
            category: catName,
            categoryId: p.category_id || p.main_category_id || "",
            subCategory: subCatName,
            subCategoryId: p.sub_category_id || "",
            subSubCategory: subSubCatName,
            subSubCategoryId: p.sub_sub_category_id || "",
            leafCategory: subSubCatName || subCatName || catName,
            fabric: finalFabric,
            type: finalType,
            pattern: finalPattern,
            gender: finalGender,
            fit: finalFit,
            occasion: finalOccasion,
            filter_values: dbFilterValues,
            filter_value_ids: Array.isArray(p.filter_value_ids) ? p.filter_value_ids : [],
            giftType: p.gift_type || "",
            images,
            price: sellingPrice,
            discountedPrice: sellingPrice,
            selling_price: sellingPrice,
            offer_price: sellingPrice,
            discount_price: sellingPrice,
            originalPrice: mrp,
            regular_price: mrp,
            mrp: mrp,
            discountPercent: discountPercent,
            discount_percent: discountPercent,
            sizes: finalSizes,
            colors: finalColors,
            min_quantity: minQty,
            customization_label: p.customization_label || "CUSTOMIZABLE",
            inStock: p.out_of_stock_status !== "out_of_stock" && (p.stock_quantity === undefined || p.stock_quantity > 0),
            ourBestseller: !!p.our_bestseller || !!p.is_bestseller,
            topRated: !!p.top_rated,
            topDeal: !!p.top_deal,
            featured: !!p.featured || !!p.is_featured,
            isAssured: p.is_assured !== undefined ? Boolean(p.is_assured) : (p.assured !== undefined ? Boolean(p.assured) : true),
            rating: rating,
            ratingCount: ratingCount,
            slug: p.slug || p.product_slug || ""
          };
        });

        setRawProducts(formatted);
        setError(null);
      } catch (err) {
        if (isMounted) setError(err.message || "Failed to load products");
      } finally {
        if (isMounted) setLoading(false);
      }
    };

    fetchProducts();
    return () => {
      isMounted = false;
    };
  }, []);

  // Dynamic Facets calculation
  const facets = useMemo(() => {
    if (!rawProducts.length) {
      return {
        categories: [],
        brands: [],
        sizes: [],
        fabrics: [],
        colors: [],
        types: [],
        patterns: [],
        genders: [],
        fits: [],
        occasions: [],
        minPrice: 0,
        maxPrice: 5000,
      };
    }

    const categoryMap = {};
    const brandMap = {};
    const fabricMap = {};
    const colorMap = {};
    const typeMap = {};
    const patternMap = {};
    const genderMap = {};
    const fitMap = {};
    const occasionMap = {};
    const sizeSet = new Set();
    let minP = Infinity;
    let maxP = 0;

    rawProducts.forEach((p) => {
      if (p.category) categoryMap[p.category] = (categoryMap[p.category] || 0) + 1;
      if (p.brand) brandMap[p.brand] = (brandMap[p.brand] || 0) + 1;
      if (p.fabric) fabricMap[p.fabric] = (fabricMap[p.fabric] || 0) + 1;
      if (p.type) typeMap[p.type] = (typeMap[p.type] || 0) + 1;
      if (p.pattern) patternMap[p.pattern] = (patternMap[p.pattern] || 0) + 1;
      if (p.gender) genderMap[p.gender] = (genderMap[p.gender] || 0) + 1;
      if (p.fit) fitMap[p.fit] = (fitMap[p.fit] || 0) + 1;
      if (p.occasion) occasionMap[p.occasion] = (occasionMap[p.occasion] || 0) + 1;

      (p.colors || []).forEach(c => {
        if (c) colorMap[c] = (colorMap[c] || 0) + 1;
      });
      (p.sizes || []).forEach(s => sizeSet.add(s));

      const effPrice = p.discountedPrice || p.price;
      if (effPrice < minP) minP = effPrice;
      if (effPrice > maxP) maxP = effPrice;
    });

    return {
      categories: Object.entries(categoryMap).map(([name, count]) => ({ name, count })),
      brands: Object.entries(brandMap).map(([name, count]) => ({ name, count })),
      fabrics: Object.entries(fabricMap).map(([name, count]) => ({ name, count })),
      colors: Object.entries(colorMap).map(([name, count]) => ({ name, count })),
      types: Object.entries(typeMap).map(([name, count]) => ({ name, count })),
      patterns: Object.entries(patternMap).map(([name, count]) => ({ name, count })),
      genders: Object.entries(genderMap).map(([name, count]) => ({ name, count })),
      fits: Object.entries(fitMap).map(([name, count]) => ({ name, count })),
      occasions: Object.entries(occasionMap).map(([name, count]) => ({ name, count })),
      sizes: Array.from(sizeSet).filter(Boolean),
      minPrice: Math.floor(minP === Infinity ? 0 : minP),
      maxPrice: Math.ceil(maxP || 5000)
    };
  }, [rawProducts]);

  const priceMin = minPriceParam !== null ? parseFloat(minPriceParam) : facets.minPrice;
  const priceMax = maxPriceParam !== null ? parseFloat(maxPriceParam) : facets.maxPrice;
  const minDiscount = minDiscountParam !== null ? parseInt(minDiscountParam, 10) : 0;

  // Base Products (page-level flags + category scope + search query only)
  // Exposed so the mobile filter modal can compute live matching product counts for draft selections.
  const baseProducts = useMemo(() => {
    return rawProducts.filter((product) => {
      if (isBestsellerFilter && !product.ourBestseller) return false;
      if (isTopRatedFilter && !product.topRated) return false;
      if (isTopDealFilter && !product.topDeal && product.discountPercent <= 0) return false;
      if (isFeaturedFilter && !product.featured) return false;
      if (isDiscountFilter && product.discountPercent <= 0) return false;

      if (scopeId) {
        const idMatch = [product.categoryId, product.subCategoryId, product.subSubCategoryId]
          .some((cid) => cid !== "" && cid != null && String(cid) === scopeId);
        const nameMatch = scopeName && [product.category, product.subCategory, product.subSubCategory]
          .some((n) => n && n.toLowerCase() === scopeName.toLowerCase());
        if (!idMatch && !nameMatch) return false;
      }

      if (searchQuery.trim()) {
        const q = searchQuery.toLowerCase();
        const fullText = `${product.title} ${product.brand} ${product.category} ${product.subCategory} ${product.fabric} ${product.type}`.toLowerCase();
        if (!fullText.includes(q)) return false;
      }

      return true;
    });
  }, [
    rawProducts,
    isBestsellerFilter,
    isTopRatedFilter,
    isTopDealFilter,
    isFeaturedFilter,
    isDiscountFilter,
    scopeId,
    scopeName,
    searchQuery,
  ]);

  // Filter Products
  const filteredProducts = useMemo(() => {
    return baseProducts.filter((product) =>
      matchesProductFilters(
        product,
        {
          category: scopeId ? "" : selectedCategory,
          brands: selectedBrands,
          sizes: selectedSizes,
          colors: selectedColors,
          fabrics: selectedFabrics,
          types: selectedTypes,
          patterns: selectedPatterns,
          genders: selectedGenders,
          fits: selectedFits,
          occasions: selectedOccasions,
          dynamicFilters: selectedDynamicFilters,
          priceMin,
          priceMax,
          minDiscount,
          excludeOutOfStock,
          assuredOnly,
          minRating,
        },
        {
          hasMinPrice: minPriceParam !== null,
          hasMaxPrice: maxPriceParam !== null,
        }
      )
    );
  }, [
    baseProducts,
    scopeId,
    selectedCategory,
    selectedBrands,
    selectedSizes,
    selectedColors,
    selectedFabrics,
    selectedTypes,
    selectedPatterns,
    selectedGenders,
    selectedFits,
    selectedOccasions,
    selectedDynamicFilters,
    priceMin,
    priceMax,
    minDiscount,
    excludeOutOfStock,
    assuredOnly,
    minRating,
    minPriceParam,
    maxPriceParam,
  ]);

  // Sorting
  const sortedProducts = useMemo(() => {
    const list = [...filteredProducts];
    switch (currentSort) {
      case "Price -- Low to High":
        return list.sort((a, b) => (a.discountedPrice || a.price) - (b.discountedPrice || b.price));
      case "Price -- High to Low":
        return list.sort((a, b) => (b.discountedPrice || b.price) - (a.discountedPrice || a.price));
      case "Newest First":
        return list.sort((a, b) => b.id - a.id);
      case "Popularity":
        return list.sort((a, b) => b.rating - a.rating || b.discountPercent - a.discountPercent);
      case "Relevance":
      default:
        return list;
    }
  }, [filteredProducts, currentSort]);

  // Pagination
  const totalItems = sortedProducts.length;
  const totalPages = Math.ceil(totalItems / DEFAULT_LIMIT) || 1;
  const pageIndex = Math.min(Math.max(1, currentPage), totalPages);

  const paginatedProducts = useMemo(() => {
    const start = (pageIndex - 1) * DEFAULT_LIMIT;
    return sortedProducts.slice(start, start + DEFAULT_LIMIT);
  }, [sortedProducts, pageIndex]);

  // Update URL search params helper
  const updateUrlParams = useCallback(
    (updater) => {
      setSearchParams((prevParams) => {
        const nextParams = new URLSearchParams(prevParams);
        updater(nextParams);
        return nextParams;
      });
    },
    [setSearchParams]
  );

  const setCategoryFilter = useCallback((cat) => {
    if (scopeId || normalizedSlug) {
      navigate(cat ? `/category/${String(cat).toLowerCase().trim().replace(/['’]+/g, "").replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)+/g, "")}` : "/products");
      return;
    }
    updateUrlParams((params) => {
      if (cat) params.set("category", cat);
      else params.delete("category");
      params.set("page", "1");
    });
  }, [updateUrlParams, scopeId, normalizedSlug, navigate]);

  const toggleArrayFilter = useCallback((key, value) => {
    updateUrlParams((params) => {
      const current = params.get(key) ? params.get(key).split(",") : [];
      const next = current.includes(value)
        ? current.filter((item) => item !== value)
        : [...current, value];
      if (next.length) params.set(key, next.join(","));
      else params.delete(key);
      params.set("page", "1");
    });
  }, [updateUrlParams]);

  const toggleBrandFilter = useCallback((b) => toggleArrayFilter("brand", b), [toggleArrayFilter]);
  const toggleSizeFilter = useCallback((s) => toggleArrayFilter("size", s), [toggleArrayFilter]);
  const toggleColorFilter = useCallback((c) => toggleArrayFilter("color", c), [toggleArrayFilter]);
  const toggleFabricFilter = useCallback((f) => toggleArrayFilter("fabric", f), [toggleArrayFilter]);
  const toggleTypeFilter = useCallback((t) => toggleArrayFilter("type", t), [toggleArrayFilter]);
  const togglePatternFilter = useCallback((p) => toggleArrayFilter("pattern", p), [toggleArrayFilter]);
  const toggleGenderFilter = useCallback((g) => toggleArrayFilter("gender", g), [toggleArrayFilter]);
  const toggleFitFilter = useCallback((fit) => toggleArrayFilter("fit", fit), [toggleArrayFilter]);
  const toggleOccasionFilter = useCallback((o) => toggleArrayFilter("occasion", o), [toggleArrayFilter]);
  const toggleDynamicFilter = useCallback((key, val) => toggleArrayFilter(key, val), [toggleArrayFilter]);

  const setPriceRangeFilter = useCallback((min, max) => {
    updateUrlParams((params) => {
      if (min !== undefined && min !== facets.minPrice) params.set("minPrice", min.toString());
      else params.delete("minPrice");
      if (max !== undefined && max !== facets.maxPrice) params.set("maxPrice", max.toString());
      else params.delete("maxPrice");
      params.set("page", "1");
    });
  }, [updateUrlParams, facets]);

  const setMinDiscountFilter = useCallback((discount) => {
    updateUrlParams((params) => {
      if (discount > 0) params.set("minDiscount", discount.toString());
      else params.delete("minDiscount");
      params.set("page", "1");
    });
  }, [updateUrlParams]);

  const toggleInStockFilter = useCallback(() => {
    updateUrlParams((params) => {
      if (params.get("inStock") === "true") params.delete("inStock");
      else params.set("inStock", "true");
      params.set("page", "1");
    });
  }, [updateUrlParams]);

  const toggleAssuredFilter = useCallback(() => {
    updateUrlParams((params) => {
      if (params.get("assured") === "true") params.delete("assured");
      else params.set("assured", "true");
      params.set("page", "1");
    });
  }, [updateUrlParams]);

  const setMinRatingFilter = useCallback((rating) => {
    updateUrlParams((params) => {
      if (rating > 0) params.set("minRating", rating.toString());
      else params.delete("minRating");
      params.set("page", "1");
    });
  }, [updateUrlParams]);

  const setSortOption = useCallback((sort) => {
    updateUrlParams((params) => {
      params.set("sort", sort);
      params.set("page", "1");
    });
  }, [updateUrlParams]);

  const setPageNumber = useCallback((page) => {
    updateUrlParams((params) => {
      params.set("page", page.toString());
    });
  }, [updateUrlParams]);

  const applyFilters = useCallback((draft = {}) => {
    updateUrlParams((params) => {
      const setArrayParam = (key, values) => {
        if (Array.isArray(values) && values.length > 0) params.set(key, values.join(","));
        else params.delete(key);
      };

      if (!scopeId && !normalizedSlug) {
        if (draft.category) params.set("category", draft.category);
        else params.delete("category");
      }

      setArrayParam("brand", draft.brands);
      setArrayParam("size", draft.sizes);
      setArrayParam("color", draft.colors);
      setArrayParam("fabric", draft.fabrics);
      params.delete("material");
      setArrayParam("type", draft.types);
      setArrayParam("pattern", draft.patterns);
      params.delete("shape");
      setArrayParam("gender", draft.genders);
      setArrayParam("fit", draft.fits);
      setArrayParam("occasion", draft.occasions);

      // Dynamic Filter Master groups
      const knownDynamicKeys = new Set(
        dynamicFilterGroups
          .map((g) => g.filter_key)
          .filter((k) => !STANDARD_FILTER_KEYS.has(k))
      );
      knownDynamicKeys.forEach((k) => {
        setArrayParam(k, draft.dynamicFilters?.[k]);
      });

      if (draft.priceMin !== undefined && draft.priceMin > facets.minPrice) {
        params.set("minPrice", String(draft.priceMin));
      } else {
        params.delete("minPrice");
      }

      if (draft.priceMax !== undefined && draft.priceMax < facets.maxPrice) {
        params.set("maxPrice", String(draft.priceMax));
      } else {
        params.delete("maxPrice");
      }

      if (draft.minDiscount > 0) params.set("minDiscount", String(draft.minDiscount));
      else params.delete("minDiscount");

      if (draft.excludeOutOfStock) params.set("inStock", "true");
      else params.delete("inStock");

      if (draft.assuredOnly) params.set("assured", "true");
      else params.delete("assured");

      if (draft.minRating > 0) params.set("minRating", String(draft.minRating));
      else params.delete("minRating");

      params.set("page", "1");
    });
  }, [updateUrlParams, facets.minPrice, facets.maxPrice, scopeId, normalizedSlug, dynamicFilterGroups]);

  const clearCollectionFilter = useCallback(() => {
    if (normalizedSlug) {
      navigate("/products");
      return;
    }
    updateUrlParams((params) => {
      params.delete("filter");
      params.delete("collection");
      params.delete("action");
      params.delete("bestseller");
      params.delete("top_rated");
      params.delete("top_deal");
      params.delete("featured");
      params.delete("discount");
      params.set("page", "1");
    });
  }, [updateUrlParams, normalizedSlug, navigate]);

  const clearAllFilters = useCallback(() => {
    if (normalizedSlug) {
      navigate("/products");
      return;
    }
    setSearchParams((prevParams) => {
      const nextParams = new URLSearchParams();
      if (prevParams.get("q")) nextParams.set("q", prevParams.get("q"));
      if (prevParams.get("sort")) nextParams.set("sort", prevParams.get("sort"));
      return nextParams;
    });
  }, [setSearchParams, normalizedSlug, navigate]);

  const displayTitle = useMemo(() => {
    if (searchQuery) {
      return slugFallbackQuery
        ? slugFallbackQuery.replace(/\b\w/g, (c) => c.toUpperCase())
        : `"${searchQuery}"`;
    }
    if (selectedCategory && isBestsellerFilter) return `${selectedCategory} - Best Sellers`;
    if (selectedCategory && isTopRatedFilter) return `${selectedCategory} - Top Rated`;
    if (selectedCategory && isTopDealFilter) return `${selectedCategory} - Top Deals`;
    if (isBestsellerFilter) return "Best Sellers";
    if (isTopRatedFilter) return "Top Rated Products";
    if (isTopDealFilter) return "Top Deals";
    if (isTopSelectionFilter) return "Top Selection";
    if (isDiscountFilter) return "Special Offers";
    if (isFeaturedFilter) return "Featured Products";
    if (slugMappedAction === "new_arrivals") return "New Arrivals";
    if (slugMappedAction === "popular") return "Popular Products";
    if (selectedCategory) return selectedCategory;
    return "All Products";
  }, [searchQuery, slugFallbackQuery, isBestsellerFilter, isTopRatedFilter, isTopDealFilter, isTopSelectionFilter, isDiscountFilter, isFeaturedFilter, slugMappedAction, selectedCategory]);

  return {
    products: paginatedProducts,
    allProducts: sortedProducts,
    baseProducts,
    totalProductsCount: totalItems,
    totalPages,
    currentPage: pageIndex,
    loading,
    error,
    facets,
    dynamicFilterGroups,
    selectedDynamicFilters,
    displayTitle,
    isBestsellerFilter,
    isTopRatedFilter,
    isTopDealFilter,
    isFeaturedFilter,
    isDiscountFilter,
    selectedCategory,
    selectedSubCategory,
    selectedSubSubCategory,
    selectedBrands,
    selectedSizes,
    selectedColors,
    selectedFabrics,
    selectedTypes,
    selectedPatterns,
    selectedGenders,
    selectedFits,
    selectedOccasions,
    priceMin,
    priceMax,
    minDiscount,
    excludeOutOfStock,
    assuredOnly,
    minRating,
    currentSort,
    searchQuery,
    setCategoryFilter,
    toggleBrandFilter,
    toggleSizeFilter,
    toggleColorFilter,
    toggleFabricFilter,
    toggleTypeFilter,
    togglePatternFilter,
    toggleGenderFilter,
    toggleFitFilter,
    toggleOccasionFilter,
    toggleDynamicFilter,
    setPriceRangeFilter,
    setMinDiscountFilter,
    toggleInStockFilter,
    toggleAssuredFilter,
    setMinRatingFilter,
    setSortOption,
    setPageNumber,
    applyFilters,
    clearCollectionFilter,
    clearAllFilters
  };
}
