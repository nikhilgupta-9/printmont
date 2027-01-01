import React, { useEffect, useId, useMemo, useRef, useState } from "react";
import { IoArrowBack, IoClose } from "react-icons/io5";
import { FiSearch } from "react-icons/fi";
import Slider from "rc-slider";
import "rc-slider/assets/index.css";
import { matchesProductFilters } from "./useProductFilters";
import "./MobileFilterModal.css";

const INITIAL_VISIBLE_COUNT = 10;

const DISCOUNT_OPTIONS = [
  { label: "50% or more", value: 50 },
  { label: "40% or more", value: 40 },
  { label: "30% or more", value: 30 },
  { label: "20% or more", value: 20 },
  { label: "10% or more", value: 10 },
];

const RATING_OPTIONS = [
  { label: "4★ & above", value: 4 },
  { label: "3★ & above", value: 3 },
  { label: "2★ & above", value: 2 },
  { label: "1★ & above", value: 1 },
];

const COLOR_SWATCHES = {
  black: "#111827",
  white: "#ffffff",
  grey: "#6b7280",
  gray: "#6b7280",
  red: "#dc2626",
  blue: "#2563eb",
  "navy blue": "#1e3a8a",
  navy: "#1e3a8a",
  green: "#16a34a",
  yellow: "#eab308",
  pink: "#ec4899",
  orange: "#ea580c",
  purple: "#7c3aed",
  brown: "#78350f",
  beige: "#d6c5a3",
  maroon: "#7f1d1d",
};

const normalizeOptionList = (items, fallback = []) => {
  const source = Array.isArray(items) && items.length > 0 ? items : fallback;
  return source
    .map((item) => {
      if (typeof item === "string") return { name: item, count: undefined };
      return { name: item.name || "", count: item.count };
    })
    .filter((item) => item.name);
};

const STANDARD_KEY_TO_STATE = {
  brand: "brands",
  color: "colors",
  material: "fabrics",
  fabric: "fabrics",
  pattern: "patterns",
  shape: "patterns",
  fit: "fits",
  size: "sizes",
  gender: "genders",
  occasion: "occasions",
  type: "types",
};

const createDraftState = ({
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
}) => {
  const dynCopy = {};
  Object.entries(selectedDynamicFilters || {}).forEach(([k, arr]) => {
    if (Array.isArray(arr) && arr.length > 0) dynCopy[k] = [...arr];
  });
  return {
    category: selectedCategory || "",
    brands: [...(selectedBrands || [])],
    sizes: [...(selectedSizes || [])],
    colors: [...(selectedColors || [])],
    fabrics: [...(selectedFabrics || [])],
    types: [...(selectedTypes || [])],
    patterns: [...(selectedPatterns || [])],
    genders: [...(selectedGenders || [])],
    fits: [...(selectedFits || [])],
    occasions: [...(selectedOccasions || [])],
    dynamicFilters: dynCopy,
    priceMin,
    priceMax,
    minDiscount: minDiscount || 0,
    excludeOutOfStock: Boolean(excludeOutOfStock),
    assuredOnly: Boolean(assuredOnly),
    minRating: minRating || 0,
  };
};

const MobileFilterModal = ({
  show,
  onHide,
  onApply,
  facets = {},
  filterGroups = [],
  baseProducts = [],
  hasCategoryScope = false,
  selectedCategory = "",
  selectedBrands = [],
  selectedSizes = [],
  selectedColors = [],
  selectedFabrics = [],
  selectedTypes = [],
  selectedPatterns = [],
  selectedGenders = [],
  selectedFits = [],
  selectedOccasions = [],
  selectedDynamicFilters = {},
  priceMin = 0,
  priceMax = 5000,
  minDiscount = 0,
  excludeOutOfStock = false,
  assuredOnly = false,
  minRating = 0,
}) => {
  const dialogRef = useRef(null);
  const titleId = useId();
  const baseTabId = useId();

  const facetMinPrice = facets.minPrice ?? 0;
  const facetMaxPrice = facets.maxPrice ?? 5000;

  const [activeTab, setActiveTab] = useState("brand");
  const [searchTerms, setSearchTerms] = useState({});
  const [expandedTabs, setExpandedTabs] = useState({});
  const [draft, setDraft] = useState(() =>
    createDraftState({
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
    })
  );

  // Build option lists (prefer real DB Filter Master groups, fallback to facets)
  const dbGroupsByKey = useMemo(() => {
    const map = {};
    (filterGroups || []).forEach((g) => {
      if (g && g.filter_key && Array.isArray(g.values)) {
        map[g.filter_key] = g;
      }
    });
    return map;
  }, [filterGroups]);

  const optionLists = useMemo(() => {
    const fromDbOrFacet = (dbKey, facetItems, fallback = []) => {
      const dbGroup = dbGroupsByKey[dbKey];
      if (dbGroup && Array.isArray(dbGroup.values) && dbGroup.values.length > 0) {
        return dbGroup.values.map((v) => ({
          name: v.name || v.value_name || "",
          data: v.data || v.value_data || null,
          count: v.product_count,
        })).filter((v) => v.name);
      }
      return normalizeOptionList(facetItems, fallback);
    };

    const lists = {
      brand: fromDbOrFacet("brand", facets.brands, [{ name: "Printmont", count: 120 }]),
      color: fromDbOrFacet("color", facets.colors, [{ name: "Black", count: 54 }, { name: "Navy Blue", count: 48 }]),
      fabric: fromDbOrFacet("material", facets.fabrics, [{ name: "Cotton", count: 42 }]),
      pattern: fromDbOrFacet("pattern", facets.patterns, [{ name: "Solid", count: 70 }]),
      fit: fromDbOrFacet("fit", facets.fits, [{ name: "Regular Fit", count: 85 }]),
      size: fromDbOrFacet("size", facets.sizes, ["S", "M", "L", "XL", "XXL", "Free Size"]),
      gender: fromDbOrFacet("gender", facets.genders, [{ name: "Men", count: 110 }]),
      occasion: fromDbOrFacet("occasion", facets.occasions, [{ name: "Casual", count: 95 }]),
      type: fromDbOrFacet("type", facets.types, [{ name: "T-Shirt", count: 65 }]),
      category: normalizeOptionList(facets.categories, []),
    };

    // Add every extra dynamic DB filter group (collar, pack_of, sleeves, custom groups...)
    (filterGroups || []).forEach((g) => {
      if (!g.filter_key || STANDARD_KEY_TO_STATE[g.filter_key] || g.filter_key === "discount") return;
      lists[`dyn:${g.filter_key}`] = (g.values || [])
        .map((v) => ({
          name: v.name || v.value_name || "",
          data: v.data || v.value_data || null,
          count: v.product_count,
        }))
        .filter((v) => v.name);
    });

    return lists;
  }, [facets, filterGroups, dbGroupsByKey]);

  // Sync draft state every time the modal opens
  useEffect(() => {
    if (!show) return;
    setDraft(
      createDraftState({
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
        priceMin: priceMin ?? facetMinPrice,
        priceMax: priceMax ?? facetMaxPrice,
        minDiscount,
        excludeOutOfStock,
        assuredOnly,
        minRating,
      })
    );
    setSearchTerms({});
    setExpandedTabs({});
    const initialTab =
      optionLists.brand.length > 1
        ? "brand"
        : !hasCategoryScope && optionLists.category.length > 1
          ? "category"
          : "color";
    setActiveTab(initialTab);
  }, [
    show,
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
    facetMinPrice,
    facetMaxPrice,
    hasCategoryScope,
    optionLists.brand.length,
    optionLists.category.length,
  ]);

  // Manage native <dialog> top-layer modal open/close lifecycle
  useEffect(() => {
    const dialog = dialogRef.current;
    if (!dialog) return;

    if (show && !dialog.open) {
      dialog.showModal();
    } else if (!show && dialog.open) {
      dialog.close();
    }
  }, [show]);

  // Price filter bounds & quick presets
  const isPriceFiltered = draft.priceMin > facetMinPrice || draft.priceMax < facetMaxPrice;

  const priceBuckets = useMemo(() => {
    const raw = [
      { min: facetMinPrice, max: 500, prefix: "Under" },
      { min: 500, max: 1000 },
      { min: 1000, max: 2000 },
      { min: 2000, max: 5000 },
      { min: 5000, max: facetMaxPrice, suffix: "Above" },
    ];
    return raw
      .filter((b) => b.max > facetMinPrice && b.min < facetMaxPrice)
      .map((b) => {
        const clampedMin = Math.max(facetMinPrice, b.min);
        const clampedMax = Math.min(facetMaxPrice, b.max);
        let label = `₹${clampedMin.toLocaleString()} – ₹${clampedMax.toLocaleString()}`;
        if (b.prefix === "Under") {
          label = `Under ₹${clampedMax.toLocaleString()}`;
        } else if (b.suffix === "Above" || clampedMax === facetMaxPrice) {
          label = `Above ₹${clampedMin.toLocaleString()}`;
        }
        return { label, min: clampedMin, max: clampedMax };
      });
  }, [facetMinPrice, facetMaxPrice]);

  // Tab definitions matching screenshot order + any extra Filter Master groups from DB
  const tabs = useMemo(() => {
    const list = [
      { id: "brand", label: "Brand", count: draft.brands.length, stateKey: "brands", searchable: true },
      { id: "color", label: "Color", count: draft.colors.length, stateKey: "colors", searchable: true },
      { id: "fabric", label: "Fabric", count: draft.fabrics.length, stateKey: "fabrics", searchable: true },
      { id: "pattern", label: "Pattern", count: draft.patterns.length, stateKey: "patterns", searchable: false },
      { id: "fit", label: "Fit", count: draft.fits.length, stateKey: "fits", searchable: false },
      { id: "size", label: "Size", count: draft.sizes.length, stateKey: "sizes", searchable: false },
      { id: "gender", label: "Gender", count: draft.genders.length, stateKey: "genders", searchable: false },
      { id: "occasion", label: "Occasion", count: draft.occasions.length, stateKey: "occasions", searchable: false },
    ];

    // Insert dynamic DB Filter Master groups (Collar, Pack of, Sleeves, custom groups...)
    (filterGroups || []).forEach((g) => {
      if (!g.filter_key || STANDARD_KEY_TO_STATE[g.filter_key] || g.filter_key === "discount") return;
      if (!Array.isArray(g.values) || g.values.length === 0) return;
      const selCount = (draft.dynamicFilters?.[g.filter_key] || []).length;
      list.push({
        id: `dyn:${g.filter_key}`,
        dynamicKey: g.filter_key,
        label: g.filter_name || g.filter_key,
        count: selCount,
        searchable: g.values.length > 6,
      });
    });

    list.push({ id: "type", label: "Type", count: draft.types.length, stateKey: "types", searchable: false });

    if (!hasCategoryScope && optionLists.category.length > 0) {
      list.push({
        id: "category",
        label: "Category",
        count: draft.category ? 1 : 0,
        searchable: true,
      });
    }
    list.push(
      { id: "price", label: "Price", count: isPriceFiltered ? 1 : 0 },
      { id: "ratings", label: "Customer Ratings", count: draft.minRating > 0 ? 1 : 0 },
      { id: "discount", label: "Discount", count: draft.minDiscount > 0 ? 1 : 0 },
      {
        id: "assured",
        label: "PM-Assured",
        count: (draft.assuredOnly ? 1 : 0) + (draft.excludeOutOfStock ? 1 : 0),
      }
    );
    return list;
  }, [draft, filterGroups, hasCategoryScope, isPriceFiltered, optionLists.category.length]);

  const activeTabConfig = tabs.find((t) => t.id === activeTab) || tabs[0];

  // Live matching product count for current draft filters
  const draftCount = useMemo(() => {
    return baseProducts.filter((product) =>
      matchesProductFilters(
        product,
        {
          ...draft,
          category: hasCategoryScope ? "" : draft.category,
        },
        {
          hasMinPrice: draft.priceMin > facetMinPrice,
          hasMaxPrice: draft.priceMax < facetMaxPrice,
        }
      )
    ).length;
  }, [baseProducts, draft, hasCategoryScope, facetMinPrice, facetMaxPrice]);

  const hasAnyDynamicFilter = Object.values(draft.dynamicFilters || {}).some(
    (arr) => Array.isArray(arr) && arr.length > 0
  );

  const hasAnyDraftFilter =
    (!hasCategoryScope && Boolean(draft.category)) ||
    draft.brands.length > 0 ||
    draft.sizes.length > 0 ||
    draft.colors.length > 0 ||
    draft.fabrics.length > 0 ||
    draft.types.length > 0 ||
    draft.patterns.length > 0 ||
    draft.genders.length > 0 ||
    draft.fits.length > 0 ||
    draft.occasions.length > 0 ||
    hasAnyDynamicFilter ||
    isPriceFiltered ||
    draft.minDiscount > 0 ||
    draft.minRating > 0 ||
    draft.assuredOnly ||
    draft.excludeOutOfStock;

  const toggleMultiValue = (stateKey, value) => {
    setDraft((prev) => {
      const current = prev[stateKey] || [];
      const exists = current.includes(value);
      return {
        ...prev,
        [stateKey]: exists ? current.filter((v) => v !== value) : [...current, value],
      };
    });
  };

  const toggleDynamicValue = (dynamicKey, value) => {
    setDraft((prev) => {
      const prevDyn = prev.dynamicFilters || {};
      const current = prevDyn[dynamicKey] || [];
      const exists = current.includes(value);
      const next = exists ? current.filter((v) => v !== value) : [...current, value];
      return {
        ...prev,
        dynamicFilters: { ...prevDyn, [dynamicKey]: next },
      };
    });
  };

  const handleClearDraft = () => {
    setDraft({
      category: hasCategoryScope ? selectedCategory : "",
      brands: [],
      sizes: [],
      colors: [],
      fabrics: [],
      types: [],
      patterns: [],
      genders: [],
      fits: [],
      occasions: [],
      dynamicFilters: {},
      priceMin: facetMinPrice,
      priceMax: facetMaxPrice,
      minDiscount: 0,
      excludeOutOfStock: false,
      assuredOnly: false,
      minRating: 0,
    });
  };

  const handleApply = () => {
    if (onApply) onApply(draft);
    if (onHide) onHide();
  };

  const handleTabKeyDown = (e, idx) => {
    let nextIdx = -1;
    if (e.key === "ArrowDown") nextIdx = (idx + 1) % tabs.length;
    else if (e.key === "ArrowUp") nextIdx = (idx - 1 + tabs.length) % tabs.length;
    else if (e.key === "Home") nextIdx = 0;
    else if (e.key === "End") nextIdx = tabs.length - 1;

    if (nextIdx >= 0) {
      e.preventDefault();
      const nextTab = tabs[nextIdx];
      setActiveTab(nextTab.id);
      const nextBtn = document.getElementById(`${baseTabId}-tab-${nextTab.id}`);
      if (nextBtn) nextBtn.focus();
    }
  };

  const handleDialogClose = () => {
    if (show && onHide) onHide();
  };

  // Price dropdown option lists
  const minSelectOptions = useMemo(() => {
    const steps = [facetMinPrice, 250, 500, 750, 1000, 1500, 2000, 3000].filter(
      (v, i, arr) => v >= facetMinPrice && v < facetMaxPrice && arr.indexOf(v) === i
    );
    if (!steps.includes(draft.priceMin) && draft.priceMin >= facetMinPrice && draft.priceMin <= facetMaxPrice) {
      steps.push(draft.priceMin);
    }
    return steps.sort((a, b) => a - b);
  }, [facetMinPrice, facetMaxPrice, draft.priceMin]);

  const maxSelectOptions = useMemo(() => {
    const steps = [500, 1000, 1500, 2000, 3000, 5000, facetMaxPrice].filter(
      (v, i, arr) => v > facetMinPrice && v <= facetMaxPrice && arr.indexOf(v) === i
    );
    if (!steps.includes(draft.priceMax) && draft.priceMax >= facetMinPrice && draft.priceMax <= facetMaxPrice) {
      steps.push(draft.priceMax);
    }
    return steps.sort((a, b) => a - b);
  }, [facetMinPrice, facetMaxPrice, draft.priceMax]);

  const renderCheckboxListPanel = (tab) => {
    const allOptions = optionLists[tab.id] || [];
    const currentQuery = (searchTerms[tab.id] || "").trim();
    const showSearch = tab.searchable || allOptions.length > 6;

    const filteredOptions = currentQuery
      ? allOptions.filter((opt) =>
          opt.name.toLowerCase().includes(currentQuery.toLowerCase())
        )
      : allOptions;

    const isExpanded = Boolean(expandedTabs[tab.id]) || Boolean(currentQuery);
    const visibleOptions = isExpanded
      ? filteredOptions
      : filteredOptions.slice(0, INITIAL_VISIBLE_COUNT);
    const hasMore = !currentQuery && filteredOptions.length > INITIAL_VISIBLE_COUNT;

    const isCategoryTab = tab.id === "category";
    const isColorTab = tab.id === "color";
    const isDynamicTab = Boolean(tab.dynamicKey);
    const selectedArr = isCategoryTab
      ? []
      : isDynamicTab
        ? draft.dynamicFilters?.[tab.dynamicKey] || []
        : draft[tab.stateKey] || [];

    return (
      <>
        {showSearch && (
          <div className="pm-mf-search-wrap">
            <FiSearch size={16} className="pm-mf-search-icon" aria-hidden="true" />
            <input
              type="search"
              className="pm-mf-search-input"
              placeholder={`Search ${tab.label}`}
              aria-label={`Search ${tab.label}`}
              value={searchTerms[tab.id] || ""}
              onChange={(e) =>
                setSearchTerms((prev) => ({ ...prev, [tab.id]: e.target.value }))
              }
            />
            {currentQuery && (
              <button
                type="button"
                className="pm-mf-search-clear"
                aria-label={`Clear ${tab.label} search`}
                onClick={() =>
                  setSearchTerms((prev) => ({ ...prev, [tab.id]: "" }))
                }
              >
                <IoClose size={16} />
              </button>
            )}
          </div>
        )}

        {!currentQuery && filteredOptions.length > 0 && (
          <p className="pm-mf-section-label">Popular Filters</p>
        )}

        <div className="pm-mf-list">
          {isCategoryTab && !currentQuery && (
            <label
              className={`pm-mf-option ${!draft.category ? "is-selected" : ""}`}
            >
              <input
                type="checkbox"
                className="pm-mf-checkbox"
                checked={!draft.category}
                onChange={() => setDraft((prev) => ({ ...prev, category: "" }))}
              />
              <span className="pm-mf-option-text">
                <span className="pm-mf-option-label">All Categories</span>
              </span>
            </label>
          )}

          {visibleOptions.length === 0 ? (
            <div className="pm-mf-empty">No matching {tab.label.toLowerCase()} found</div>
          ) : (
            visibleOptions.map((opt) => {
              const isChecked = isCategoryTab
                ? draft.category.toLowerCase() === opt.name.toLowerCase()
                : selectedArr.includes(opt.name);

              const swatchColor = isColorTab
                ? (opt.data && /^#[0-9a-fA-F]{3,6}$/.test(opt.data)
                    ? opt.data
                    : COLOR_SWATCHES[opt.name.toLowerCase()])
                : null;

              return (
                <label
                  key={opt.name}
                  className={`pm-mf-option ${isChecked ? "is-selected" : ""}`}
                >
                  <input
                    type="checkbox"
                    className="pm-mf-checkbox"
                    checked={isChecked}
                    onChange={() => {
                      if (isCategoryTab) {
                        setDraft((prev) => ({
                          ...prev,
                          category: isChecked ? "" : opt.name,
                        }));
                      } else if (isDynamicTab) {
                        toggleDynamicValue(tab.dynamicKey, opt.name);
                      } else {
                        toggleMultiValue(tab.stateKey, opt.name);
                      }
                    }}
                  />
                  {swatchColor && (
                    <span
                      className="pm-mf-color-swatch"
                      style={{ backgroundColor: swatchColor }}
                      aria-hidden="true"
                    />
                  )}
                  <span className="pm-mf-option-text">
                    <span className="pm-mf-option-label">{opt.name}</span>
                  </span>
                </label>
              );
            })
          )}
        </div>

        {hasMore && (
          <button
            type="button"
            className="pm-mf-view-more"
            onClick={() =>
              setExpandedTabs((prev) => ({ ...prev, [tab.id]: !prev[tab.id] }))
            }
          >
            {isExpanded ? "View Less" : "View More"}
          </button>
        )}
      </>
    );
  };

  const renderPanelContent = () => {
    if (!activeTabConfig) return null;

    if (activeTabConfig.id === "price") {
      const sliderMin = Math.min(draft.priceMin ?? facetMinPrice, draft.priceMax ?? facetMaxPrice);
      const sliderMax = Math.max(draft.priceMin ?? facetMinPrice, draft.priceMax ?? facetMaxPrice);
      return (
        <div>
          <p className="pm-mf-section-label">Price Range</p>
          <div className="pm-mf-price-slider-wrap">
            <Slider
              range
              min={facetMinPrice}
              max={facetMaxPrice > facetMinPrice ? facetMaxPrice : facetMinPrice + 100}
              value={[sliderMin, sliderMax]}
              onChange={([nextMin, nextMax]) =>
                setDraft((prev) => ({ ...prev, priceMin: nextMin, priceMax: nextMax }))
              }
              pushable
              trackStyle={[{ backgroundColor: "#0b53a1", height: 4 }]}
              handleStyle={[
                { borderColor: "#0b53a1", backgroundColor: "#ffffff", width: 18, height: 18, marginTop: -7 },
                { borderColor: "#0b53a1", backgroundColor: "#ffffff", width: 18, height: 18, marginTop: -7 },
              ]}
              railStyle={{ backgroundColor: "#e2e8f0", height: 4 }}
            />
          </div>

          <div className="pm-mf-price-values">
            <select
              className="pm-mf-price-select"
              aria-label="Minimum price"
              value={draft.priceMin}
              onChange={(e) => {
                const val = Number(e.target.value);
                setDraft((prev) => ({
                  ...prev,
                  priceMin: Math.min(val, prev.priceMax),
                }));
              }}
            >
              {minSelectOptions.map((v) => (
                <option key={v} value={v}>
                  {v === facetMinPrice ? "Min" : `₹${v.toLocaleString()}`}
                </option>
              ))}
            </select>
            <span className="pm-mf-price-to">to</span>
            <select
              className="pm-mf-price-select"
              aria-label="Maximum price"
              value={draft.priceMax}
              onChange={(e) => {
                const val = Number(e.target.value);
                setDraft((prev) => ({
                  ...prev,
                  priceMax: Math.max(val, prev.priceMin),
                }));
              }}
            >
              {maxSelectOptions.map((v) => (
                <option key={v} value={v}>
                  ₹{v.toLocaleString()}
                  {v >= facetMaxPrice ? "+" : ""}
                </option>
              ))}
            </select>
          </div>

          {priceBuckets.length > 0 && (
            <div className="pm-mf-price-buckets">
              <p className="pm-mf-section-label">Popular Price Ranges</p>
              <div className="pm-mf-list">
                {priceBuckets.map((bucket) => {
                  const isSelected =
                    draft.priceMin === bucket.min && draft.priceMax === bucket.max;
                  return (
                    <label
                      key={bucket.label}
                      className={`pm-mf-option ${isSelected ? "is-selected" : ""}`}
                    >
                      <input
                        type="checkbox"
                        className="pm-mf-checkbox"
                        checked={isSelected}
                        onChange={() =>
                          setDraft((prev) => ({
                            ...prev,
                            priceMin: isSelected ? facetMinPrice : bucket.min,
                            priceMax: isSelected ? facetMaxPrice : bucket.max,
                          }))
                        }
                      />
                      <span className="pm-mf-option-text">
                        <span className="pm-mf-option-label">{bucket.label}</span>
                      </span>
                    </label>
                  );
                })}
              </div>
            </div>
          )}
        </div>
      );
    }

    if (activeTabConfig.id === "ratings") {
      return (
        <>
          <p className="pm-mf-section-label">Customer Ratings</p>
          <div className="pm-mf-list">
            {RATING_OPTIONS.map((opt) => {
              const isChecked = draft.minRating === opt.value;
              return (
                <label
                  key={opt.value}
                  className={`pm-mf-option ${isChecked ? "is-selected" : ""}`}
                >
                  <input
                    type="checkbox"
                    className="pm-mf-checkbox"
                    checked={isChecked}
                    onChange={() =>
                      setDraft((prev) => ({
                        ...prev,
                        minRating: isChecked ? 0 : opt.value,
                      }))
                    }
                  />
                  <span className="pm-mf-option-text">
                    <span className="pm-mf-option-label">{opt.label}</span>
                  </span>
                </label>
              );
            })}
          </div>
        </>
      );
    }

    if (activeTabConfig.id === "discount") {
      return (
        <>
          <p className="pm-mf-section-label">Discount</p>
          <div className="pm-mf-list">
            {DISCOUNT_OPTIONS.map((opt) => {
              const isChecked = draft.minDiscount === opt.value;
              return (
                <label
                  key={opt.value}
                  className={`pm-mf-option ${isChecked ? "is-selected" : ""}`}
                >
                  <input
                    type="checkbox"
                    className="pm-mf-checkbox"
                    checked={isChecked}
                    onChange={() =>
                      setDraft((prev) => ({
                        ...prev,
                        minDiscount: isChecked ? 0 : opt.value,
                      }))
                    }
                  />
                  <span className="pm-mf-option-text">
                    <span className="pm-mf-option-label">{opt.label}</span>
                  </span>
                </label>
              );
            })}
          </div>
        </>
      );
    }

    if (activeTabConfig.id === "assured") {
      return (
        <>
          <p className="pm-mf-section-label">Assurance & Availability</p>
          <div className="pm-mf-list">
            <label
              className={`pm-mf-option ${draft.assuredOnly ? "is-selected" : ""}`}
            >
              <input
                type="checkbox"
                className="pm-mf-checkbox"
                checked={draft.assuredOnly}
                onChange={() =>
                  setDraft((prev) => ({ ...prev, assuredOnly: !prev.assuredOnly }))
                }
              />
              <span className="pm-mf-option-text">
                <span className="pm-mf-option-label">PM-Assured</span>
                <span className="pm-mf-option-sub">
                  Verified quality & trusted Printmont fulfillment
                </span>
              </span>
            </label>

            <label
              className={`pm-mf-option ${draft.excludeOutOfStock ? "is-selected" : ""}`}
            >
              <input
                type="checkbox"
                className="pm-mf-checkbox"
                checked={draft.excludeOutOfStock}
                onChange={() =>
                  setDraft((prev) => ({
                    ...prev,
                    excludeOutOfStock: !prev.excludeOutOfStock,
                  }))
                }
              />
              <span className="pm-mf-option-text">
                <span className="pm-mf-option-label">In Stock Only</span>
                <span className="pm-mf-option-sub">Exclude out of stock products</span>
              </span>
            </label>
          </div>
        </>
      );
    }

    return renderCheckboxListPanel(activeTabConfig);
  };

  return (
    <dialog
      ref={dialogRef}
      className="pm-mf-dialog"
      aria-labelledby={titleId}
      onClose={handleDialogClose}
    >
      {/* Top Header Bar */}
      <header className="pm-mf-header">
        <div className="pm-mf-header-left">
          <button
            type="button"
            className="pm-mf-back-btn"
            aria-label="Close filters"
            onClick={onHide}
            autoFocus
          >
            <IoArrowBack size={21} aria-hidden="true" />
          </button>
          <h1 id={titleId} className="pm-mf-title">
            Filters
          </h1>
        </div>

        <button
          type="button"
          className="pm-mf-clear-btn"
          disabled={!hasAnyDraftFilter}
          onClick={handleClearDraft}
        >
          Clear Filters
        </button>
      </header>

      {/* Main Split-Pane Content */}
      <div className="pm-mf-body">
        <div
          className="pm-mf-sidebar"
          role="tablist"
          aria-orientation="vertical"
          aria-label="Filter categories"
        >
          {tabs.map((tab, idx) => {
            const isActive = tab.id === activeTabConfig.id;
            return (
              <button
                key={tab.id}
                id={`${baseTabId}-tab-${tab.id}`}
                type="button"
                role="tab"
                aria-selected={isActive}
                aria-controls={`${baseTabId}-panel`}
                tabIndex={isActive ? 0 : -1}
                className={`pm-mf-tab ${isActive ? "is-active" : ""}`}
                onClick={() => setActiveTab(tab.id)}
                onKeyDown={(e) => handleTabKeyDown(e, idx)}
              >
                <span className="pm-mf-tab-label">{tab.label}</span>
                {tab.count > 0 && (
                  <span className="pm-mf-tab-count" aria-label={`${tab.count} selected`}>
                    {tab.count}
                  </span>
                )}
              </button>
            );
          })}
        </div>

        <div
          id={`${baseTabId}-panel`}
          role="tabpanel"
          aria-labelledby={`${baseTabId}-tab-${activeTabConfig.id}`}
          className="pm-mf-panel"
        >
          {renderPanelContent()}
        </div>
      </div>

      {/* Sticky Bottom Apply Bar */}
      <footer className="pm-mf-footer">
        <div className="pm-mf-count-wrap" aria-live="polite">
          <span className="pm-mf-count-num">{draftCount.toLocaleString()}</span>
          <span className="pm-mf-count-text">
            {draftCount === 1 ? "product found" : "products found"}
          </span>
        </div>

        <button
          type="button"
          className="pm-mf-apply-btn"
          onClick={handleApply}
        >
          Apply
        </button>
      </footer>
    </dialog>
  );
};

export default MobileFilterModal;
