import { useState, useEffect, useRef, useCallback } from "react";
import { API_ENDPOINTS, BASE_URL } from "../../../config/apiEndpoints";

/**
 * Hook to fetch the home page layout sections.
 * Automatically synchronizes with backend updates in real-time via:
 * 1. Window focus & tab visibility change (instant sync when switching back from Admin tab)
 * 2. Background polling (auto-syncs changes without page reload)
 *
 * @param {string} target 'desktop' | 'mobile'
 * @param {string} [baseURL] The base URL of the API.
 * @param {number} [pollingIntervalMs=60000] Polling interval in ms for auto-refresh (default: 60000ms).
 * @param {object} [options] Optional config ({ alwaysActive: boolean }).
 */
export default function useHomeLayout(target, baseURL, pollingIntervalMs = 60000, options = {}) {
  const alwaysActive = Boolean(options?.alwaysActive);
  const cacheKey = `pm_home_layout_${target || "default"}`;
  const cachedLayoutRef = useRef(null);
  if (cachedLayoutRef.current === null) {
    try {
      const cached = JSON.parse(localStorage.getItem(cacheKey) || "null");
      cachedLayoutRef.current = Array.isArray(cached) ? cached : [];
    } catch {
      cachedLayoutRef.current = [];
    }
  }
  const initialSections = cachedLayoutRef.current;
  const hasCachedLayoutRef = useRef(initialSections.length > 0);
  const [sections, setSections] = useState(initialSections);
  const [loading, setLoading] = useState(initialSections.length === 0);
  const [error, setError] = useState(null);
  const lastFetchedDataRef = useRef(JSON.stringify(initialSections));
  const isTargetActive = useCallback(() => {
    if (typeof window === "undefined" || !target) return false;
    if (alwaysActive) return true;
    const isDesktop = window.matchMedia("(min-width: 992px)").matches;
    return target === "desktop" ? isDesktop : !isDesktop;
  }, [target, alwaysActive]);

  const fetchLayout = useCallback(async (isInitial = false) => {
    if (!target) {
      if (isInitial) setLoading(false);
      return;
    }

    try {
      if (isInitial && !hasCachedLayoutRef.current) {
        setLoading(true);
      }

      const endpoint = API_ENDPOINTS.HOME_LAYOUT 
        ? API_ENDPOINTS.HOME_LAYOUT(target)
        : `${BASE_URL}/home-layout-api.php?target=${target}`;

      const response = await fetch(
        `${endpoint}&_t=${Date.now()}`,
        { cache: "no-store" }
      );

      if (!response.ok) {
        throw new Error(`HTTP Error! Status: ${response.status}`);
      }

      const data = await response.json();

      if (data && data.success && Array.isArray(data.data)) {
        const serialized = JSON.stringify(data.data);
        if (serialized !== lastFetchedDataRef.current) {
          lastFetchedDataRef.current = serialized;
          setSections(data.data);
          try {
            localStorage.setItem(cacheKey, serialized);
          } catch {
            // Keep rendering when browser storage is full or unavailable.
          }
        }
        hasCachedLayoutRef.current = data.data.length > 0;
        setError(null);
      } else {
        throw new Error(data.error || "Failed to load layout configurations.");
      }
    } catch (err) {
      if (isInitial && !hasCachedLayoutRef.current) {
        setError(err.message);
      }
    } finally {
      // Always end the initial load: on success hasCachedLayoutRef is already true here.
      if (isInitial) {
        setLoading(false);
      }
    }
  }, [target, baseURL, cacheKey]);

  useEffect(() => {
    // Load only the layout for the active viewport; the other responsive tree is hidden.
    let wasActive = isTargetActive();
    if (wasActive) fetchLayout(true);

    // Background polling is intentionally relaxed; focus/visibility still refresh promptly.
    let intervalId = null;
    if (pollingIntervalMs > 0) {
      intervalId = setInterval(() => {
        if (wasActive && document.visibilityState === "visible") {
          fetchLayout(false);
        }
      }, pollingIntervalMs);
    }

    const handleFocus = () => {
      if (isTargetActive()) fetchLayout(false);
    };

    const handleVisibilityChange = () => {
      if (document.visibilityState === "visible" && isTargetActive()) {
        fetchLayout(false);
      }
    };

    const handleResize = () => {
      const isActive = isTargetActive();
      if (isActive && !wasActive) fetchLayout(true);
      wasActive = isActive;
    };

    window.addEventListener("focus", handleFocus);
    window.addEventListener("resize", handleResize);
    document.addEventListener("visibilitychange", handleVisibilityChange);

    return () => {
      if (intervalId) clearInterval(intervalId);
      window.removeEventListener("focus", handleFocus);
      window.removeEventListener("resize", handleResize);
      document.removeEventListener("visibilitychange", handleVisibilityChange);
    };
  }, [fetchLayout, pollingIntervalMs, isTargetActive]);

  return { sections, loading, error, refetch: () => fetchLayout(false) };
}


