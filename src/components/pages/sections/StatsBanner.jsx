import React from "react";

const StatsBanner = () => {
  return (
    <div
      className="container-fluid"
      style={{
        backgroundColor: "var(--pm-bg-tint-blue, #f1f8fc)",
        padding: "16px 12px",
        borderRadius: "8px",
      }}
    >
      <div
        className="mx-auto d-flex flex-column flex-md-row justify-content-between align-items-center text-center text-md-start"
        style={{
          maxWidth: "1400px",
          border: "1px solid var(--pm-secondary, #0b53a1)",
          borderRadius: "8px",
          padding: "20px 28px",
          color: "var(--pm-secondary, #0b53a1)",
          backgroundColor: "#ffffff",
        }}
      >
        <div className="mb-3 mb-md-0 pe-md-4" style={{ flex: 1 }}>
          <h4 className="fw-bold m-0" style={{ lineHeight: "1.3", color: "var(--pm-text-dark, #1e293b)" }}>
            Numbers Backing Up Our<br />Proposition
          </h4>
        </div>

        <div className="mb-3 mb-md-0 px-md-4 text-center" style={{ flex: 1 }}>
          <h4 className="fw-bold m-0" style={{ color: "var(--pm-secondary, #0b53a1)" }}>1 Million+</h4>
          <small style={{ color: "var(--pm-text-muted, #64748b)" }}>Customers Served</small>
        </div>

        <div className="mb-3 mb-md-0 px-md-4 text-center" style={{ flex: 1 }}>
          <h4 className="fw-bold m-0" style={{ color: "var(--pm-secondary, #0b53a1)" }}>20,000+</h4>
          <small style={{ color: "var(--pm-text-muted, #64748b)" }}>Printing &amp; Gifting Products</small>
        </div>

        <div className="px-md-4 text-center" style={{ flex: 1 }}>
          <h4 className="fw-bold m-0" style={{ color: "var(--pm-secondary, #0b53a1)" }}>7 Years</h4>
          <small style={{ color: "var(--pm-text-muted, #64748b)" }}>of Service Excellence</small>
        </div>
      </div>
    </div>
  );
};

export default StatsBanner;
