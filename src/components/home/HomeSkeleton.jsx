import React from "react";

/**
 * BannerSkeleton — single shimmer bar matching banner aspect ratio.
 * @param {string} [aspectRatio='16 / 5'] — CSS aspect-ratio value.
 */
export function BannerSkeleton({ aspectRatio = "16 / 5" }) {
  return (
    <div
      className="shimmer-bg w-100"
      style={{
        aspectRatio,
        borderRadius: "8px",
      }}
    />
  );
}

/**
 * CarouselSkeleton — row of card-shaped shimmer boxes.
 * @param {number} [cards=5] — Number of card placeholders to show.
 * @param {boolean} [mobile=false] — If true, show fewer cards for mobile.
 */
export function CarouselSkeleton({ cards = 5, mobile = false }) {
  const count = mobile ? 2 : cards;
  return (
    <div style={{ padding: "12px 0" }}>
      {/* Title placeholder */}
      <div
        className="shimmer-bg"
        style={{
          height: "22px",
          width: "180px",
          borderRadius: "4px",
          margin: "0 12px 14px",
        }}
      />
      {/* Card row */}
      <div
        style={{
          display: "flex",
          gap: "12px",
          padding: "0 12px",
          overflow: "hidden",
        }}
      >
        {Array.from({ length: count }).map((_, i) => (
          <div
            key={i}
            style={{
              flex: `0 0 ${mobile ? "44%" : `${Math.floor(100 / count) - 2}%`}`,
              borderRadius: "8px",
              background: "#fff",
              border: "1px solid #e2e8f0",
              overflow: "hidden",
            }}
          >
            <div
              className="shimmer-bg"
              style={{ width: "100%", aspectRatio: "1 / 1" }}
            />
            <div style={{ padding: "10px" }}>
              <div
                className="shimmer-bg"
                style={{
                  height: "14px",
                  width: "75%",
                  borderRadius: "4px",
                  marginBottom: "8px",
                }}
              />
              <div
                className="shimmer-bg"
                style={{
                  height: "12px",
                  width: "50%",
                  borderRadius: "4px",
                }}
              />
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}

/**
 * GridSkeleton — multi-column shimmer grid.
 * @param {number} [columns=2] — Number of grid columns.
 * @param {number} [rows=2] — Number of grid rows.
 */
export function GridSkeleton({ columns = 2, rows = 2 }) {
  return (
    <div
      style={{
        display: "grid",
        gridTemplateColumns: `repeat(${columns}, 1fr)`,
        gap: "10px",
        padding: "8px 12px",
      }}
    >
      {Array.from({ length: columns * rows }).map((_, i) => (
        <div
          key={i}
          className="shimmer-bg"
          style={{
            aspectRatio: "1 / 1",
            borderRadius: "8px",
          }}
        />
      ))}
    </div>
  );
}

/**
 * MosaicSkeleton — mixed-height grid shimmer layout.
 */
export function MosaicSkeleton() {
  return (
    <div style={{ padding: "12px" }}>
      {/* Title placeholder */}
      <div
        className="shimmer-bg"
        style={{
          height: "22px",
          width: "200px",
          borderRadius: "4px",
          marginBottom: "14px",
        }}
      />
      <div
        style={{
          display: "grid",
          gridTemplateColumns: "1fr 1fr 1fr",
          gridTemplateRows: "auto auto",
          gap: "10px",
        }}
      >
        {/* Large left item */}
        <div
          className="shimmer-bg"
          style={{
            gridRow: "1 / 3",
            aspectRatio: "3 / 4",
            borderRadius: "8px",
          }}
        />
        {/* Top right items */}
        <div
          className="shimmer-bg"
          style={{ aspectRatio: "1 / 1", borderRadius: "8px" }}
        />
        <div
          className="shimmer-bg"
          style={{ aspectRatio: "1 / 1", borderRadius: "8px" }}
        />
        {/* Bottom right items */}
        <div
          className="shimmer-bg"
          style={{ aspectRatio: "1 / 1", borderRadius: "8px" }}
        />
        <div
          className="shimmer-bg"
          style={{ aspectRatio: "1 / 1", borderRadius: "8px" }}
        />
      </div>
    </div>
  );
}

/**
 * CategoryCircleSkeleton — row of circular shimmer placeholders.
 * @param {number} [count=8] — Number of circle placeholders.
 */
export function CategoryCircleSkeleton({ count = 8 }) {
  return (
    <div
      style={{
        display: "flex",
        gap: "12px",
        padding: "16px 12px",
        overflowX: "hidden",
        justifyContent: "center",
      }}
    >
      {Array.from({ length: count }).map((_, i) => (
        <div key={i} style={{ textAlign: "center", flex: "0 0 auto" }}>
          <div
            className="shimmer-bg"
            style={{
              width: "56px",
              height: "56px",
              borderRadius: "50%",
            }}
          />
          <div
            className="shimmer-bg"
            style={{
              width: "48px",
              height: "10px",
              borderRadius: "4px",
              margin: "6px auto 0",
            }}
          />
        </div>
      ))}
    </div>
  );
}

/**
 * ProductListSkeleton — 2-column grid of product card placeholders (mobile).
 * @param {number} [items=4] — Number of product cards.
 */
export function ProductListSkeleton({ items = 4, mobile = true }) {
  const count = mobile ? items : Math.max(items, 6);
  return (
    <div
      style={{
        display: "grid",
        gridTemplateColumns: mobile ? "1fr 1fr" : "repeat(6, minmax(0, 1fr))",
        gap: mobile ? "10px" : "8px",
        padding: mobile ? "8px 12px" : "8px 0",
      }}
    >
      {Array.from({ length: count }).map((_, i) => (
        <div
          key={i}
          style={{
            borderRadius: "8px",
            background: "#fff",
            border: "1px solid #e2e8f0",
            overflow: "hidden",
          }}
        >
          <div
            className="shimmer-bg"
            style={{ width: "100%", aspectRatio: "1 / 1" }}
          />
          <div style={{ padding: "8px" }}>
            <div
              className="shimmer-bg"
              style={{
                height: "12px",
                width: "80%",
                borderRadius: "4px",
                marginBottom: "6px",
              }}
            />
            <div
              className="shimmer-bg"
              style={{
                height: "10px",
                width: "50%",
                borderRadius: "4px",
              }}
            />
          </div>
        </div>
      ))}
    </div>
  );
}

/**
 * Returns the appropriate skeleton component based on section type.
 * Desktop heights are tuned to closely match real rendered sections
 * so LazySection hydration never causes vertical scroll jumps.
 * @param {string} sectionType — One of the layout section_type values.
 * @param {boolean} [isMobile=false] — Whether to use mobile variant.
 */
export function getSkeletonForType(sectionType, isMobile = false) {
  switch (sectionType) {
    case "slider":
      return isMobile ? (
        <BannerSkeleton aspectRatio="16 / 9" />
      ) : (
        <div className="shimmer-bg w-100" style={{ height: "270px", borderRadius: "8px" }} />
      );
    case "small_banner_carousel":
    case "small_banner_slider":
    case "small_height_carousel":
      return (
        <div
          className="shimmer-bg w-100"
          style={{ height: isMobile ? "90px" : "200px", borderRadius: "6px" }}
        />
      );
    case "one_and_half_carousel":
    case "peeking_slider":
      return (
        <div
          className="shimmer-bg w-100"
          style={{ height: isMobile ? "170px" : "260px", borderRadius: "8px" }}
        />
      );
    case "banner":
      return isMobile ? (
        <BannerSkeleton aspectRatio="16 / 7" />
      ) : (
        <div className="shimmer-bg w-100" style={{ height: "268px", borderRadius: "8px" }} />
      );
    case "product_carousel":
    case "custom_carousel":
      return isMobile ? (
        <CarouselSkeleton mobile={true} />
      ) : (
        <div style={{ padding: "8px 0" }}>
          <div className="shimmer-bg" style={{ height: "26px", width: "200px", borderRadius: "4px", marginBottom: "12px" }} />
          <div style={{ display: "grid", gridTemplateColumns: "repeat(5, minmax(0, 1fr))", gap: "8px" }}>
            {Array.from({ length: 5 }).map((_, i) => (
              <div key={i} style={{ borderRadius: "6px", background: "#fff", border: "1px solid #e2e8f0", overflow: "hidden" }}>
                <div className="shimmer-bg" style={{ width: "100%", height: "280px" }} />
                <div style={{ padding: "10px" }}>
                  <div className="shimmer-bg" style={{ height: "14px", width: "80%", borderRadius: "4px", marginBottom: "8px" }} />
                  <div className="shimmer-bg" style={{ height: "12px", width: "45%", borderRadius: "4px" }} />
                </div>
              </div>
            ))}
          </div>
        </div>
      );
    case "compact_grid":
    case "compact_category_grid":
      return isMobile ? (
        <GridSkeleton columns={2} rows={2} />
      ) : (
        <div style={{ padding: "8px 0" }}>
          <div className="shimmer-bg" style={{ height: "26px", width: "220px", borderRadius: "4px", marginBottom: "12px" }} />
          <div style={{ display: "grid", gridTemplateColumns: "repeat(4, minmax(0, 1fr))", gap: "8px" }}>
            {Array.from({ length: 4 }).map((_, i) => (
              <div key={i} className="shimmer-bg" style={{ height: "330px", borderRadius: "8px" }} />
            ))}
          </div>
        </div>
      );
    case "compact_product_grid":
      return isMobile ? (
        <GridSkeleton columns={2} rows={2} />
      ) : (
        <ProductListSkeleton items={12} mobile={false} />
      );
    case "mobile_list":
      return <ProductListSkeleton items={isMobile ? 4 : 6} mobile={isMobile} />;
    case "category_slide_row":
      return (
        <div
          className="shimmer-bg w-100"
          style={{ height: isMobile ? "115px" : "145px", borderRadius: "8px" }}
        />
      );
    case "category_mosaic":
      return <MosaicSkeleton />;
    case "featured_grid":
      return <GridSkeleton columns={isMobile ? 2 : 3} rows={2} />;
    case "category_home_section":
      return isMobile ? (
        <div style={{ padding: "10px" }}>
          <div className="shimmer-bg" style={{ height: "200px", borderRadius: "10px", marginBottom: "8px" }} />
          <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "8px" }}>
            {Array.from({ length: 6 }).map((_, i) => (
              <div key={i} className="shimmer-bg" style={{ height: "132px", borderRadius: "8px" }} />
            ))}
          </div>
        </div>
      ) : (
        <div style={{ padding: "12px" }}>
          <div className="shimmer-bg" style={{ height: "480px", borderRadius: "10px" }} />
        </div>
      );
    case "customer_reviews":
    case "reviews":
    case "customer_review_carousel":
      return <div className="shimmer-bg w-100" style={{ height: "260px", borderRadius: "8px" }} />;
    case "brand_directory":
      return <BannerSkeleton aspectRatio="16 / 3" />;
    case "gift_finder":
      return <div className="shimmer-bg w-100" style={{ height: "160px", borderRadius: "8px" }} />;
    case "bulk_widget":
    case "footer":
      return <BannerSkeleton aspectRatio="16 / 3" />;
    default:
      return <div className="shimmer-bg w-100" style={{ height: isMobile ? "160px" : "260px", borderRadius: "8px" }} />;
  }
}
