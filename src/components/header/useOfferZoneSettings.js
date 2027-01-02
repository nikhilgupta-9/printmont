import { useEffect, useState } from 'react';
import { API_ENDPOINTS } from '../../config/apiEndpoints';

// Module-level cache so every consumer (desktop mega menu + mobile sidebar)
// shares one fetch per page load instead of duplicating the request.
let cachedSettings = null;
let fetchPromise = null;

const DEFAULT_SETTINGS = {
  enabled: false,
  label: 'Offer Zone',
  icon: 'tag',
  link: '/allproducts?discount=1',
};

const fetchOfferZoneSettings = () => {
  if (cachedSettings) return Promise.resolve(cachedSettings);
  if (!fetchPromise) {
    fetchPromise = fetch(API_ENDPOINTS.OFFER_ZONE_MENU)
      .then((res) => res.json())
      .then((json) => {
        cachedSettings = json && json.success && json.data
          ? { ...DEFAULT_SETTINGS, ...json.data }
          : DEFAULT_SETTINGS;
        return cachedSettings;
      })
      .catch(() => {
        cachedSettings = DEFAULT_SETTINGS;
        return cachedSettings;
      });
  }
  return fetchPromise;
};

// Admin-controlled "Offer Zone" mega-menu entry: enabled flag, label, icon key, target link.
export default function useOfferZoneSettings() {
  const [settings, setSettings] = useState(cachedSettings || DEFAULT_SETTINGS);

  useEffect(() => {
    let isMounted = true;
    fetchOfferZoneSettings().then((data) => {
      if (isMounted) setSettings(data);
    });
    return () => {
      isMounted = false;
    };
  }, []);

  return settings;
}
