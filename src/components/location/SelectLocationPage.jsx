import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import toast from "react-hot-toast";
import {
  IoArrowBack,
  IoSearchOutline,
  IoCloseOutline,
  IoLocationOutline,
  IoCheckmarkCircle,
  IoChevronForward,
  IoLocateOutline,
  IoHomeOutline,
  IoBriefcaseOutline,
  IoAddOutline,
  IoAlertCircleOutline,
  IoNavigateOutline,
} from "react-icons/io5";
import { FaBolt, FaCity } from "react-icons/fa";
import { useLocationContext } from "../../context/LocationContext";
import { useAuth } from "../../context/AuthContext";
import { API_ENDPOINTS } from "../../config/apiEndpoints";
import "./SelectLocationPage.css";

const DETECTED_CACHE_KEY = "pm_detected_location_v1";

// Reference coordinates for distance-based sorting of popular Indian cities
const CITY_COORDS = {
  "delhi ncr": [28.6139, 77.209],
  delhi: [28.6139, 77.209],
  "new delhi": [28.6139, 77.209],
  noida: [28.5355, 77.391],
  "greater noida": [28.4744, 77.504],
  gurgaon: [28.4595, 77.0266],
  gurugram: [28.4595, 77.0266],
  faridabad: [28.4089, 77.3178],
  ghaziabad: [28.6692, 77.4538],
  mumbai: [19.076, 72.8777],
  "navi mumbai": [19.033, 73.0297],
  thane: [19.2183, 72.9781],
  bengaluru: [12.9716, 77.5946],
  bangalore: [12.9716, 77.5946],
  hyderabad: [17.385, 78.4867],
  secunderabad: [17.4399, 78.4983],
  pune: [18.5204, 73.8567],
  chennai: [13.0827, 80.2707],
  kolkata: [22.5726, 88.3639],
  ahmedabad: [23.0225, 72.5714],
  surat: [21.1702, 72.8311],
  jaipur: [26.9124, 75.7873],
  chandigarh: [30.7333, 76.7794],
  lucknow: [26.8467, 80.9462],
  indore: [22.7196, 75.8577],
  bhopal: [23.2599, 77.4126],
  kanpur: [26.4499, 80.3319],
  patna: [25.5941, 85.1376],
  nagpur: [21.1458, 79.0882],
  vadodara: [22.3072, 73.1812],
  coimbatore: [11.0168, 76.9558],
  kochi: [9.9312, 76.2673],
};

const CITY_ALIASES = {
  "new delhi": "delhi ncr",
  delhi: "delhi ncr",
  "national capital territory of delhi": "delhi ncr",
  "delhi ncr": "delhi ncr",
  bangalore: "bengaluru",
  "bangalore urban": "bengaluru",
  bengaluru: "bengaluru",
  gurugram: "gurgaon",
  gurgaon: "gurgaon",
  bombay: "mumbai",
  "mumbai suburban": "mumbai",
  mumbai: "mumbai",
  calcutta: "kolkata",
  kolkata: "kolkata",
  madras: "chennai",
  chennai: "chennai",
  "gautam buddha nagar": "noida",
  noida: "noida",
};

const normalizeText = (val = "") =>
  String(val).trim().toLowerCase().replace(/\s+/g, " ");

const canonicalCity = (cityName = "") => {
  const norm = normalizeText(cityName);
  return CITY_ALIASES[norm] || norm;
};

const citiesMatch = (a, b) => {
  if (!a || !b) return false;
  const ca = canonicalCity(a);
  const cb = canonicalCity(b);
  if (!ca || !cb) return false;
  return ca === cb || ca.includes(cb) || cb.includes(ca);
};

const getCoordsForCity = (cityName = "") => {
  const norm = normalizeText(cityName);
  if (CITY_COORDS[norm]) return CITY_COORDS[norm];
  const canon = canonicalCity(cityName);
  if (CITY_COORDS[canon]) return CITY_COORDS[canon];
  return null;
};

const haversineKm = (lat1, lon1, lat2, lon2) => {
  const toRad = (deg) => (deg * Math.PI) / 180;
  const R = 6371;
  const dLat = toRad(lat2 - lat1);
  const dLon = toRad(lon2 - lon1);
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
};

const readDetectedCache = () => {
  try {
    const raw = sessionStorage.getItem(DETECTED_CACHE_KEY);
    if (!raw) return null;
    const parsed = JSON.parse(raw);
    if (parsed && parsed.city_name) return parsed;
  } catch {
    // ignore storage errors
  }
  return null;
};

const writeDetectedCache = (loc) => {
  try {
    if (loc) sessionStorage.setItem(DETECTED_CACHE_KEY, JSON.stringify(loc));
  } catch {
    // ignore storage errors
  }
};

const FALLBACK_POPULAR_CITIES = [
  { id: 1, city_name: "Delhi NCR", state_name: "Delhi", pincode: "110001", is_same_day: 1, is_next_day: 1, standard_delivery_days: "Same Day / 1-2 Days" },
  { id: 2, city_name: "Mumbai", state_name: "Maharashtra", pincode: "400001", is_same_day: 1, is_next_day: 1, standard_delivery_days: "Same Day / 1-2 Days" },
  { id: 3, city_name: "Bengaluru", state_name: "Karnataka", pincode: "560001", is_same_day: 1, is_next_day: 1, standard_delivery_days: "Same Day / 1-2 Days" },
  { id: 4, city_name: "Hyderabad", state_name: "Telangana", pincode: "500001", is_same_day: 1, is_next_day: 1, standard_delivery_days: "Same Day / 1-2 Days" },
  { id: 5, city_name: "Pune", state_name: "Maharashtra", pincode: "411001", is_same_day: 1, is_next_day: 1, standard_delivery_days: "1-2 Days" },
  { id: 6, city_name: "Chennai", state_name: "Tamil Nadu", pincode: "600001", is_same_day: 1, is_next_day: 1, standard_delivery_days: "1-2 Days" },
  { id: 7, city_name: "Kolkata", state_name: "West Bengal", pincode: "700001", is_same_day: 1, is_next_day: 1, standard_delivery_days: "1-2 Days" },
  { id: 8, city_name: "Ahmedabad", state_name: "Gujarat", pincode: "380001", is_same_day: 1, is_next_day: 1, standard_delivery_days: "1-2 Days" },
  { id: 9, city_name: "Jaipur", state_name: "Rajasthan", pincode: "302001", is_same_day: 0, is_next_day: 1, standard_delivery_days: "2-3 Days" },
  { id: 10, city_name: "Chandigarh", state_name: "Punjab", pincode: "160017", is_same_day: 0, is_next_day: 1, standard_delivery_days: "2-3 Days" },
  { id: 11, city_name: "Lucknow", state_name: "Uttar Pradesh", pincode: "226001", is_same_day: 0, is_next_day: 1, standard_delivery_days: "2-3 Days" },
  { id: 12, city_name: "Noida", state_name: "Uttar Pradesh", pincode: "201301", is_same_day: 1, is_next_day: 1, standard_delivery_days: "Same Day / 1-2 Days" },
];

const SelectLocationPage = () => {
  const navigate = useNavigate();
  const routeLocation = useLocation();
  const { user } = useAuth();
  const {
    location: currentLocation,
    selectLocation,
    popularCities,
    isLoadingPopular,
    searchLocations,
    checkPincode,
  } = useLocationContext();

  const [query, setQuery] = useState("");
  const [searchResults, setSearchResults] = useState([]);
  const [isSearching, setIsSearching] = useState(false);
  const [isCheckingPin, setIsCheckingPin] = useState(false);
  const [pinResult, setPinResult] = useState(null);
  const [pinError, setPinError] = useState("");
  const [isDetectingGPS, setIsDetectingGPS] = useState(false);
  const [isAutoDetecting, setIsAutoDetecting] = useState(false);
  const [detectedLocation, setDetectedLocation] = useState(() => readDetectedCache());
  const [gpsError, setGpsError] = useState("");
  const [detectionFailed, setDetectionFailed] = useState(false);
  const [savedAddresses, setSavedAddresses] = useState([]);
  const [isLoadingAddresses, setIsLoadingAddresses] = useState(false);

  const inputRef = useRef(null);
  const trimmedQuery = query.trim();
  const isSixDigitPin = /^\d{6}$/.test(trimmedQuery);
  const rawCitiesList =
    Array.isArray(popularCities) && popularCities.length > 0
      ? popularCities
      : FALLBACK_POPULAR_CITIES;

  // Reference city used to rank Popular Delivery Cities (auto-detected takes priority over unset default)
  const focusLocation = useMemo(() => {
    if (detectedLocation?.city_name) return detectedLocation;
    if (currentLocation?.is_set && currentLocation?.city_name) return currentLocation;
    return null;
  }, [detectedLocation, currentLocation]);

  // Rank Popular Delivery Cities, restricted to the detected/selected city's own state
  const rankedCities = useMemo(() => {
    if (!focusLocation) {
      return rawCitiesList.map((city) => ({ ...city, _tag: null, _distKm: null }));
    }

    const focusLat = Number(focusLocation.latitude);
    const focusLng = Number(focusLocation.longitude);
    const fallbackCoords = getCoordsForCity(focusLocation.city_name);
    const originCoords =
      Number.isFinite(focusLat) && Number.isFinite(focusLng) && (focusLat !== 0 || focusLng !== 0)
        ? [focusLat, focusLng]
        : fallbackCoords;
    const focusState = normalizeText(focusLocation.state_name);

    let hasExactMatch = false;
    const scored = rawCitiesList
      // Keep only cities within the same state as the detected/selected location.
      // Without a known state (e.g. "Delhi NCR" spans Delhi/NCR districts), keep the full list.
      .filter((city) => {
        if (!focusState) return true;
        const exact = citiesMatch(city.city_name, focusLocation.city_name);
        if (exact) return true;
        const cityState = normalizeText(city.state_name);
        if (!cityState) return false;
        return cityState === focusState || cityState.includes(focusState) || focusState.includes(cityState);
      })
      .map((city, idx) => {
        const exact = citiesMatch(city.city_name, focusLocation.city_name);
        if (exact) hasExactMatch = true;

        const cityCoords = getCoordsForCity(city.city_name);
        const distKm =
          originCoords && cityCoords
            ? Math.round(haversineKm(originCoords[0], originCoords[1], cityCoords[0], cityCoords[1]))
            : null;

        const priority = exact ? 0 : 1;
        const tag = exact ? "Your City" : "Same State";

        return { ...city, _priority: priority, _distKm: distKm, _tag: tag, _origIdx: idx };
      });

    scored.sort((a, b) => {
      if (a._priority !== b._priority) return a._priority - b._priority;
      if (a._distKm !== null && b._distKm !== null && a._distKm !== b._distKm) {
        return a._distKm - b._distKm;
      }
      return a._origIdx - b._origIdx;
    });

    // If the user's detected city is not in the popular-cities list, prepend it as a selectable card
    if (!hasExactMatch && focusLocation.city_name) {
      scored.unshift({
        id: `detected-${canonicalCity(focusLocation.city_name)}`,
        city_name: focusLocation.city_name,
        state_name: focusLocation.state_name || "",
        pincode: focusLocation.pincode || "",
        is_same_day: focusLocation.is_same_day ? 1 : 0,
        is_next_day: focusLocation.is_next_day ? 1 : 0,
        standard_delivery_days: focusLocation.standard_delivery_days || "2-4 Days",
        _priority: 0,
        _distKm: 0,
        _tag: "Your City",
        _isDetectedCustom: true,
      });
    }

    // Same-state filter matched nothing (state name didn't line up with any popular city's
    // state) — fall back to the unfiltered list rather than showing an empty grid.
    if (scored.length === 0) {
      return rawCitiesList.map((city, idx) => ({ ...city, _tag: null, _distKm: null, _origIdx: idx }));
    }

    return scored;
  }, [rawCitiesList, focusLocation]);

  const enrichAndStoreDetected = useCallback(
    async (rawDetected) => {
      let deliveryMeta = {
        is_same_day: 0,
        is_next_day: 1,
        standard_delivery_days: "1-2 Days",
        delivery_by_label: "",
      };
      const cleanPin = String(rawDetected.pincode || "").replace(/\D/g, "").slice(0, 6);
      if (/^[1-9]\d{5}$/.test(cleanPin)) {
        const pinCheck = await checkPincode(cleanPin);
        if (pinCheck?.success && pinCheck.deliverable !== false) {
          deliveryMeta = {
            is_same_day: pinCheck.is_same_day ? 1 : 0,
            is_next_day: pinCheck.is_next_day ? 1 : 0,
            standard_delivery_days: pinCheck.standard_delivery_days || "1-2 Days",
            delivery_by_label: pinCheck.delivery_by_label || "",
          };
        }
      }

      const fullDetected = {
        city_name: rawDetected.city_name,
        state_name: rawDetected.state_name || "",
        pincode: cleanPin,
        latitude: rawDetected.latitude ?? null,
        longitude: rawDetected.longitude ?? null,
        source: rawDetected.source || "ip",
        ...deliveryMeta,
      };
      setDetectedLocation(fullDetected);
      writeDetectedCache(fullDetected);
      return fullDetected;
    },
    [checkPincode]
  );

  // Reverse-geocode GPS coordinates to a city/state/pincode.
  // nominatim.openstreetmap.org does not send Access-Control-Allow-Origin, so
  // browser fetches to it are blocked by CORS; BigDataCloud's client endpoint
  // is built for browser use and allows cross-origin requests.
  const reverseGeocode = useCallback(async (latitude, longitude) => {
    const res = await fetch(
      `https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${latitude}&longitude=${longitude}&localityLanguage=en`
    );
    const data = await res.json();
    const city = data?.city || data?.locality || "";
    return {
      city,
      state: data?.principalSubdivision || "",
      postcode: data?.postcode || "",
    };
  }, []);

  // Silent IP geolocation fallback (no permission popup required)
  const detectByIP = useCallback(async () => {
    try {
      const res = await fetch("https://ipwho.is/");
      const data = await res.json();
      if (data && data.success !== false && data.city) {
        return {
          city_name: data.city,
          state_name: data.region || "",
          pincode: data.postal || "",
          latitude: data.latitude ?? null,
          longitude: data.longitude ?? null,
          source: "ip",
        };
      }
    } catch {
      // fall through to backup provider
    }
    try {
      const res2 = await fetch("https://get.geojs.io/v1/ip/geo.json");
      const data2 = await res2.json();
      if (data2 && data2.city) {
        return {
          city_name: data2.city,
          state_name: data2.region || "",
          pincode: "",
          latitude: data2.latitude ? Number(data2.latitude) : null,
          longitude: data2.longitude ? Number(data2.longitude) : null,
          source: "ip",
        };
      }
    } catch {
      // ignore if offline / blocked
    }
    return null;
  }, []);

  // Automatically catch the user's current city on page open (GPS if already granted, else IP)
  useEffect(() => {
    let cancelled = false;
    if (detectedLocation?.city_name) return;

    const autoDetect = async () => {
      setIsAutoDetecting(true);
      try {
        // 1. If geolocation permission is already granted, use exact GPS silently
        let gpsResolved = false;
        if (navigator.permissions?.query && navigator.geolocation) {
          try {
            const perm = await navigator.permissions.query({ name: "geolocation" });
            if (perm.state === "granted") {
              const pos = await new Promise((resolve, reject) =>
                navigator.geolocation.getCurrentPosition(resolve, reject, {
                  timeout: 6000,
                  maximumAge: 300000,
                })
              );
              const { latitude, longitude } = pos.coords;
              const geo = await reverseGeocode(latitude, longitude);
              if (geo.city && !cancelled) {
                await enrichAndStoreDetected({
                  city_name: geo.city,
                  state_name: geo.state,
                  pincode: geo.postcode,
                  latitude,
                  longitude,
                  source: "gps",
                });
                gpsResolved = true;
              }
            }
          } catch {
            // gracefully fall back to IP detection
          }
        }

        // 2. Zero-permission IP detection so Popular Delivery Cities adapt automatically
        if (!gpsResolved && !cancelled) {
          const ipLoc = await detectByIP();
          if (ipLoc && !cancelled) {
            await enrichAndStoreDetected(ipLoc);
          } else if (!cancelled) {
            // Both GPS and IP detection failed — surface this instead of silently
            // falling back to the Delhi NCR default so the user isn't misled.
            setDetectionFailed(true);
          }
        }
      } finally {
        if (!cancelled) setIsAutoDetecting(false);
      }
    };

    autoDetect();
    return () => {
      cancelled = true;
    };
  }, [detectedLocation?.city_name, detectByIP, enrichAndStoreDetected, reverseGeocode]);

  // Return path after choosing a location
  const goBackToOrigin = () => {
    const origin = routeLocation.state?.from;
    if (origin && origin !== "/select-location") {
      navigate(origin, { replace: true });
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

  // Commit selection, toast feedback, and navigate back cleanly
  const applyLocation = (locData) => {
    if (!locData) return;
    selectLocation(locData);
    const label = locData.pincode
      ? `${locData.city_name}, ${locData.pincode}`
      : locData.city_name;
    toast.success(`Delivering to ${label}`);
    goBackToOrigin();
  };

  // Auto-focus search input on desktop/tablet
  useEffect(() => {
    if (window.innerWidth >= 768 && inputRef.current) {
      inputRef.current.focus();
    }
  }, []);

  // Load logged-in user's saved delivery addresses (Flipkart-style)
  useEffect(() => {
    const token = localStorage.getItem("token") || sessionStorage.getItem("token");
    if (!token) {
      setSavedAddresses([]);
      return;
    }
    let isMounted = true;
    const loadAddresses = async () => {
      setIsLoadingAddresses(true);
      try {
        const res = await fetch(API_ENDPOINTS.GET_ADDRESSES, {
          headers: { Authorization: `Bearer ${token}` },
        });
        const json = await res.json();
        const list = Array.isArray(json?.addresses)
          ? json.addresses
          : Array.isArray(json?.data)
          ? json.data
          : [];
        if (isMounted && json?.success) {
          setSavedAddresses(list);
        }
      } catch (err) {
        console.warn("Could not fetch saved addresses:", err);
      } finally {
        if (isMounted) setIsLoadingAddresses(false);
      }
    };
    loadAddresses();
    return () => {
      isMounted = false;
    };
  }, [user]);

  // Live debounced city/pincode search
  useEffect(() => {
    setPinError("");
    if (!trimmedQuery) {
      setSearchResults([]);
      setPinResult(null);
      setIsSearching(false);
      return;
    }

    if (isSixDigitPin) {
      setSearchResults([]);
      setIsSearching(false);
      return;
    }

    setPinResult(null);
    const timer = setTimeout(async () => {
      setIsSearching(true);
      const results = await searchLocations(trimmedQuery);
      setSearchResults(results);
      setIsSearching(false);
    }, 240);

    return () => clearTimeout(timer);
  }, [trimmedQuery, isSixDigitPin, searchLocations]);

  // Explicit pincode check (Flipkart Check button / Enter key)
  const handleCheckPincode = async (e) => {
    if (e) e.preventDefault();
    if (!/^\d{6}$/.test(trimmedQuery)) {
      setPinError("Please enter a valid 6-digit pincode.");
      setPinResult(null);
      return;
    }
    setIsCheckingPin(true);
    setPinError("");
    setPinResult(null);
    try {
      const res = await checkPincode(trimmedQuery);
      if (res && res.success) {
        setPinResult(res);
        if (res.deliverable === false) {
          setPinError(res.message || "Delivery is currently unavailable for this pincode.");
        }
      } else {
        setPinError(res?.message || "Could not verify this pincode. Please try another.");
      }
    } catch {
      setPinError("Unable to check pincode right now. Please try again.");
    } finally {
      setIsCheckingPin(false);
    }
  };

  // Handle GPS location detection (updates cache + re-ranks cities + selects location)
  const handleDetectGPS = () => {
    if (!navigator.geolocation) {
      setGpsError("Geolocation is not supported on this device/browser.");
      return;
    }
    setIsDetectingGPS(true);
    setGpsError("");
    setDetectionFailed(false);

    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        const { latitude, longitude } = pos.coords;
        try {
          const geo = await reverseGeocode(latitude, longitude);
          const detectedCity = geo.city || "Current Location";
          const detectedState = geo.state || "";
          const detectedPincode = (geo.postcode || "").replace(/\D/g, "").slice(0, 6);

          const fullDetected = await enrichAndStoreDetected({
            city_name: detectedCity,
            state_name: detectedState,
            pincode: detectedPincode,
            latitude,
            longitude,
            source: "gps",
          });

          applyLocation(fullDetected);
        } catch {
          setGpsError("Could not detect city details. Please enter your pincode or pick a city.");
        } finally {
          setIsDetectingGPS(false);
        }
      },
      () => {
        setIsDetectingGPS(false);
        setGpsError("Location access denied or unavailable. Enter a pincode or select a city.");
      },
      { timeout: 10000, enableHighAccuracy: true }
    );
  };

  const handleSelectSavedAddress = (addr) => {
    applyLocation({
      city_name: addr.city || addr.state || "Delivery Address",
      state_name: addr.state || "",
      pincode: addr.pincode || "",
      is_same_day: 0,
      is_next_day: 1,
      standard_delivery_days: "1-3 Days",
    });
  };

  const isAddrActive = (addr) =>
    currentLocation?.is_set &&
    currentLocation.pincode &&
    addr.pincode &&
    String(currentLocation.pincode) === String(addr.pincode);

  return (
    <div className="slp-page">
      {/* Dedicated Mobile & Tablet Top App Bar (Desktop uses HeaderManager) */}
      <header className="slp-topbar d-lg-none">
        <button
          type="button"
          className="slp-back-btn"
          onClick={goBackToOrigin}
          aria-label="Go back"
        >
          <IoArrowBack size={22} />
        </button>
        <div className="slp-topbar-text">
          <h1 className="slp-topbar-title">Select Delivery Location</h1>
          {currentLocation?.is_set && (
            <span className="slp-topbar-sub">
              Current: {currentLocation.city_name}
              {currentLocation.pincode ? ` - ${currentLocation.pincode}` : ""}
            </span>
          )}
        </div>
      </header>

      <div className="slp-container">
        {/* Desktop Breadcrumb & Heading */}
        <div className="slp-desktop-head d-none d-lg-flex">
          <div>
            <nav className="slp-breadcrumb" aria-label="Breadcrumb">
              <Link to="/">Home</Link>
              <IoChevronForward size={12} />
              <span>Select Delivery Location</span>
            </nav>
            <h1 className="slp-desktop-title">Select Delivery Location</h1>
            <p className="slp-desktop-subtitle">
              Choose a saved address, enter a 6-digit pincode, or pick your city for accurate delivery dates &amp; offers.
            </p>
          </div>
          {currentLocation?.is_set && (
            <div className="slp-current-pill">
              <IoLocationOutline size={18} />
              <div>
                <div className="slp-current-pill-label">Delivering to</div>
                <div className="slp-current-pill-val">
                  {currentLocation.city_name}
                  {currentLocation.pincode ? `, ${currentLocation.pincode}` : ""}
                </div>
              </div>
            </div>
          )}
        </div>

        {/* Responsive 2-Column Flipkart Layout on Desktop, Stacked on Mobile/Tablet */}
        <div className="slp-layout">
          {/* LEFT COLUMN: Pincode Search + GPS + Saved Addresses */}
          <div className="slp-col slp-col--primary">
            {/* 1. Pincode & City Search Card */}
            <section className="slp-card">
              <h2 className="slp-card-title">Enter pincode or search city</h2>
              <form className="slp-search-form" onSubmit={handleCheckPincode}>
                <div className="slp-search-box">
                  <IoSearchOutline size={19} className="slp-search-icon" />
                  <input
                    ref={inputRef}
                    type="text"
                    inputMode="search"
                    className="slp-search-input"
                    placeholder="Enter pincode or city name"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    aria-label="Enter pincode or city name"
                  />
                  {query && (
                    <button
                      type="button"
                      className="slp-clear-btn"
                      onClick={() => {
                        setQuery("");
                        setPinResult(null);
                        setPinError("");
                        setSearchResults([]);
                        if (inputRef.current) inputRef.current.focus();
                      }}
                      aria-label="Clear search"
                    >
                      <IoCloseOutline size={18} />
                    </button>
                  )}
                </div>
                <button
                  type="submit"
                  className={`slp-check-btn${isSixDigitPin ? " is-ready" : ""}`}
                  disabled={isCheckingPin || !isSixDigitPin}
                >
                  {isCheckingPin ? "Checking..." : "Check"}
                </button>
              </form>

              {/* Inline Pincode Verification Result */}
              {pinResult && pinResult.deliverable !== false && (
                <div className="slp-pin-result is-success">
                  <div className="slp-pin-result-info">
                    <IoCheckmarkCircle size={20} className="slp-pin-ok-icon" />
                    <div>
                      <div className="slp-pin-city">
                        {pinResult.city_name}
                        {pinResult.state_name ? `, ${pinResult.state_name}` : ""} — {pinResult.pincode}
                      </div>
                      <div className="slp-pin-meta">
                        {pinResult.delivery_by_label ? (
                          <>Delivery by <strong>{pinResult.delivery_by_label}</strong></>
                        ) : (
                          pinResult.standard_delivery_days || "Standard Delivery Available"
                        )}
                        {pinResult.is_same_day && (
                          <span className="slp-sameday-chip">
                            <FaBolt size={9} /> Same Day
                          </span>
                        )}
                      </div>
                    </div>
                  </div>
                  <button
                    type="button"
                    className="slp-deliver-btn"
                    onClick={() =>
                      applyLocation({
                        city_name: pinResult.city_name,
                        state_name: pinResult.state_name,
                        pincode: pinResult.pincode,
                        is_same_day: pinResult.is_same_day ? 1 : 0,
                        is_next_day: pinResult.is_next_day ? 1 : 0,
                        standard_delivery_days: pinResult.standard_delivery_days || "1-2 Days",
                      })
                    }
                  >
                    Deliver Here
                  </button>
                </div>
              )}

              {pinError && (
                <div className="slp-inline-alert">
                  <IoAlertCircleOutline size={16} />
                  <span>{pinError}</span>
                </div>
              )}

              {/* Live City Search Suggestions */}
              {isSearching && (
                <div className="slp-search-loading">
                  <span className="spinner-border spinner-border-sm text-primary" role="status" />
                  <span>Searching cities...</span>
                </div>
              )}

              {!isSearching && searchResults.length > 0 && (
                <ul className="slp-results-list" role="listbox" aria-label="Matching locations">
                  {searchResults.map((res, idx) => (
                    <li key={`${res.id || res.city_name}-${idx}`}>
                      <button
                        type="button"
                        className="slp-result-row"
                        onClick={() => applyLocation(res)}
                      >
                        <div className="slp-result-left">
                          <IoLocationOutline size={18} className="slp-result-pin" />
                          <div>
                            <div className="slp-result-name">
                              {res.city_name}
                              {res.pincode ? ` (${res.pincode})` : ""}
                            </div>
                            <div className="slp-result-sub">
                              {res.state_name}
                              {res.standard_delivery_days ? ` • ${res.standard_delivery_days}` : ""}
                            </div>
                          </div>
                        </div>
                        {res.is_same_day ? (
                          <span className="slp-sameday-chip">
                            <FaBolt size={9} /> Same Day
                          </span>
                        ) : (
                          <IoChevronForward size={15} className="slp-chevron" />
                        )}
                      </button>
                    </li>
                  ))}
                </ul>
              )}

              {!isSearching &&
                trimmedQuery.length >= 2 &&
                !isSixDigitPin &&
                searchResults.length === 0 &&
                !pinResult && (
                  <p className="slp-empty-hint">
                    No matching city found. Try entering a 6-digit pincode instead.
                  </p>
                )}

              {/* Divider + GPS Auto-Detect */}
              <div className="slp-divider" />

              <button
                type="button"
                className="slp-gps-row"
                onClick={handleDetectGPS}
                disabled={isDetectingGPS}
              >
                <span className="slp-gps-icon-wrap" aria-hidden="true">
                  <IoLocateOutline size={20} />
                </span>
                <span className="slp-gps-text">
                  <span className="slp-gps-title">
                    {isDetectingGPS ? "Detecting your location..." : "Use my current location"}
                  </span>
                  <span className="slp-gps-sub">Auto-detect city &amp; pincode via GPS</span>
                </span>
                {isDetectingGPS ? (
                  <span className="spinner-border spinner-border-sm text-primary" role="status" />
                ) : (
                  <IoChevronForward size={17} className="slp-chevron" />
                )}
              </button>

              {gpsError && (
                <div className="slp-inline-alert mt-2">
                  <IoAlertCircleOutline size={16} />
                  <span>{gpsError}</span>
                </div>
              )}

              {detectionFailed && !detectedLocation && (
                <div className="slp-inline-alert mt-2">
                  <IoAlertCircleOutline size={16} />
                  <span>
                    Couldn't auto-detect your city. Showing a default location below —
                    please enter your pincode or pick your city for accurate delivery dates.
                  </span>
                </div>
              )}

              {/* Auto-detected city card */}
              {(isAutoDetecting || detectedLocation) && (
                <div className="slp-detected-card">
                  {isAutoDetecting && !detectedLocation ? (
                    <div className="slp-detected-loading">
                      <span className="spinner-border spinner-border-sm text-primary" role="status" />
                      <span>Detecting your current city automatically...</span>
                    </div>
                  ) : detectedLocation ? (
                    <>
                      <div className="slp-detected-info">
                        <span className="slp-detected-icon" aria-hidden="true">
                          <IoNavigateOutline size={17} />
                        </span>
                        <div className="slp-detected-text">
                          <div className="slp-detected-eyebrow">
                            {detectedLocation.source === "gps"
                              ? "Detected via GPS"
                              : "Auto-detected near you"}
                          </div>
                          <div className="slp-detected-city">
                            {detectedLocation.city_name}
                            {detectedLocation.pincode ? ` (${detectedLocation.pincode})` : ""}
                          </div>
                          <div className="slp-detected-meta">
                            {[detectedLocation.state_name, detectedLocation.delivery_by_label ? `Delivery by ${detectedLocation.delivery_by_label}` : detectedLocation.standard_delivery_days]
                              .filter(Boolean)
                              .join(" • ")}
                            {detectedLocation.is_same_day ? (
                              <span className="slp-sameday-chip">
                                <FaBolt size={9} /> Same Day
                              </span>
                            ) : null}
                          </div>
                        </div>
                      </div>
                      <button
                        type="button"
                        className="slp-deliver-btn"
                        onClick={() => applyLocation(detectedLocation)}
                      >
                        Deliver Here
                      </button>
                    </>
                  ) : null}
                </div>
              )}
            </section>

            {/* 2. Saved Delivery Addresses Card (Flipkart-style) */}
            <section className="slp-card">
              <div className="slp-card-head">
                <h2 className="slp-card-title mb-0">Saved Addresses</h2>
                {user && (
                  <Link to="/manage-address" className="slp-manage-link">
                    <IoAddOutline size={15} /> Add New
                  </Link>
                )}
              </div>

              {!user ? (
                <div className="slp-login-prompt">
                  <p className="slp-login-prompt-text">
                    Log in to view your saved addresses and select one in a single tap.
                  </p>
                  <Link to="/login?redirect=/select-location" className="slp-login-btn">
                    Log In
                  </Link>
                </div>
              ) : isLoadingAddresses ? (
                <div className="slp-search-loading">
                  <span className="spinner-border spinner-border-sm text-primary" role="status" />
                  <span>Loading saved addresses...</span>
                </div>
              ) : savedAddresses.length === 0 ? (
                <div className="slp-login-prompt">
                  <p className="slp-login-prompt-text">
                    No saved addresses yet. Add an address for faster checkout.
                  </p>
                  <Link to="/manage-address" className="slp-login-btn">
                    Add Address
                  </Link>
                </div>
              ) : (
                <div className="slp-addr-list">
                  {savedAddresses.map((addr, idx) => {
                    const active = isAddrActive(addr);
                    const addrType = (addr.type || addr.address_type || "Home").toString();
                    const isWork = /work|office/i.test(addrType);
                    const fullLine = [addr.house_no, addr.address, addr.locality || addr.road_area]
                      .filter(Boolean)
                      .join(", ");

                    return (
                      <button
                        type="button"
                        key={addr.id || idx}
                        className={`slp-addr-item${active ? " is-active" : ""}`}
                        onClick={() => handleSelectSavedAddress(addr)}
                      >
                        <span className={`slp-radio${active ? " is-checked" : ""}`} aria-hidden="true" />
                        <div className="slp-addr-body">
                          <div className="slp-addr-top">
                            <span className="slp-addr-name">{addr.name || "Saved Address"}</span>
                            <span className="slp-addr-tag">
                              {isWork ? <IoBriefcaseOutline size={11} /> : <IoHomeOutline size={11} />}
                              {addrType}
                            </span>
                            {(addr.is_default == 1 || addr.is_default === "1") && (
                              <span className="slp-addr-default">DEFAULT</span>
                            )}
                          </div>
                          {fullLine && <div className="slp-addr-line">{fullLine}</div>}
                          <div className="slp-addr-city">
                            {[addr.city, addr.state].filter(Boolean).join(", ")}
                            {addr.pincode ? ` - ${addr.pincode}` : ""}
                          </div>
                        </div>
                      </button>
                    );
                  })}
                </div>
              )}
            </section>
          </div>

          {/* RIGHT COLUMN: Popular Delivery Cities Grid (sorted by detected/selected city) */}
          <div className="slp-col slp-col--cities">
            <section className="slp-card">
              <div className="slp-card-head">
                <div className="slp-cities-head-text">
                  <h2 className="slp-card-title mb-0">
                    {focusLocation?.state_name
                      ? `Popular Cities in ${focusLocation.state_name}`
                      : focusLocation?.city_name
                      ? `Popular Cities near ${focusLocation.city_name}`
                      : "Popular Delivery Cities"}
                  </h2>
                  {focusLocation?.city_name && (
                    <span className="slp-cities-sub">
                      {focusLocation.state_name
                        ? `Showing delivery hubs within ${focusLocation.state_name} only`
                        : "Showing your city & nearest delivery hubs first"}
                    </span>
                  )}
                </div>
                <span className="slp-city-count">{rankedCities.length} cities</span>
              </div>

              {isLoadingPopular && popularCities.length === 0 ? (
                <div className="slp-cities-grid">
                  {Array.from({ length: 9 }).map((_, i) => (
                    <div className="slp-city-skel" key={i} />
                  ))}
                </div>
              ) : (
                <div className="slp-cities-grid">
                  {rankedCities.map((city) => {
                    const isActive =
                      currentLocation?.is_set &&
                      citiesMatch(currentLocation.city_name, city.city_name);
                    const isYourCity = city._tag === "Your City";
                    return (
                      <button
                        type="button"
                        key={city.id || city.city_name}
                        className={`slp-city-tile${isActive ? " is-active" : ""}${isYourCity && !isActive ? " is-detected" : ""}${city._tag ? " has-tag" : ""}`}
                        onClick={() => applyLocation(city)}
                      >
                        {isActive && (
                          <IoCheckmarkCircle className="slp-city-check" size={16} aria-hidden="true" />
                        )}
                        {city._tag && (
                          <span
                            className={`slp-city-tag${
                              isYourCity ? " is-your-city" : " is-nearby"
                            }`}
                          >
                            {city._tag}
                          </span>
                        )}
                        <span className="slp-city-icon" aria-hidden="true">
                          <FaCity size={17} />
                        </span>
                        <span className="slp-city-name">{city.city_name}</span>
                        {city.pincode && (
                          <span className="slp-city-pin">{city.pincode}</span>
                        )}
                        {city.is_same_day ? (
                          <span className="slp-city-badge">
                            <FaBolt size={8} /> Same Day
                          </span>
                        ) : (
                          <span className="slp-city-eta">
                            {city.standard_delivery_days || "2-3 Days"}
                          </span>
                        )}
                      </button>
                    );
                  })}
                </div>
              )}
            </section>
          </div>
        </div>
      </div>
    </div>
  );
};

export default SelectLocationPage;
