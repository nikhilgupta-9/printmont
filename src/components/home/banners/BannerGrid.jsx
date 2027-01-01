import React from "react";
import useHomeBanners from "../hooks/useHomeBanners";
import BannerImage from "./BannerImage";
import normalizeBanner from "../utils/normalizeBanner";

/**
 * Renders a set of banners in a CSS grid with layout gaps.
 * @param {string} [apiUrl] The API endpoint to fetch banners from.
 * @param {Array} [banners] Static banner list if you want to bypass API fetching.
 * @param {number} [columns=2] Number of columns on desktop.
 * @param {number} [mobileColumns=1] Number of columns on mobile.
 */
export default function BannerGrid({
  apiUrl,
  sectionKey,
  banners: propBanners,
  columns = 2,
  mobileColumns = 1,
  aspectRatio
}) {
  const hasPropBanners = Array.isArray(propBanners) && propBanners.length > 0;
  const effectiveApiUrl = !hasPropBanners && apiUrl && sectionKey ? `${apiUrl}?section=${sectionKey}` : (!hasPropBanners ? apiUrl : null);
  const { banners: fetchedBanners, loading, error } = useHomeBanners(effectiveApiUrl, sectionKey);

  const rawBanners = hasPropBanners ? propBanners : (fetchedBanners || []);
  const banners = rawBanners.map(b => normalizeBanner(b)).filter(Boolean);

  if (loading && !hasPropBanners) {
    const skeletonCount = columns;
    return (
      <section className="home-banner-section">
        <div className="home-banner-grid" data-columns={columns} data-mobile-columns={mobileColumns}>
          {Array.from({ length: skeletonCount }).map((_, i) => (
            <div key={i} className="shimmer-bg skeleton-banner-hero w-100" style={aspectRatio ? { aspectRatio } : { height: columns === 1 ? "268px" : "240px" }} />
          ))}
        </div>
      </section>
    );
  }

  if (error && !hasPropBanners) {
    return <div className="text-center p-3 text-danger">Error loading banners: {error}</div>;
  }

  if (banners.length === 0) {
    return null;
  }

  return (
    <section className="home-banner-section">
      <div className="home-banner-grid" data-columns={columns} data-mobile-columns={mobileColumns}>
        {banners.map((banner, index) => (
          <BannerImage
            key={index}
            large={banner.large}
            small={banner.small}
            target={banner.target}
            alt={banner.alt}
            aspectRatio={aspectRatio}
          />
        ))}
      </div>
    </section>
  );
}
