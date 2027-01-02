import React from "react";
import "./PersonalizedGifts.css";

const PersonalizedGifts = () => {
  const gifts = [
    {
      id: 1,
      title: "Gifts for Him",
      img: "https://images.unsplash.com/photo-1549465220-1a8b9238cd48?auto=format&fit=crop&w=800&q=80",
      bgClass: "bg-light-blue",
      shapeClass: "shape-leaf-right",
    },
    {
      id: 2,
      title: "Gifts for Her",
      img: "https://images.unsplash.com/photo-1513885535751-8b9238bd345a?auto=format&fit=crop&w=800&q=80",
      bgClass: "bg-light-pink",
      shapeClass: "shape-leaf-right",
    },
    {
      id: 3,
      title: "Gifts for Kids",
      img: "https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=800&q=80",
      bgClass: "bg-light-yellow",
      shapeClass: "shape-leaf-right",
    },
  ];

  return (
    <div className="container-fluid py-2">
      <div className="mx-auto" style={{ maxWidth: "1400px" }}>
        {/* Header */}
        <div className="mb-3">
          <h3 className="pg-heading fw-bold mb-1">
            Personalized Gifts for All!
          </h3>
          <p className="pg-sub mb-0">
            Thoughtful personalized gifts for boyfriend, girlfriend, kids &amp; others!
          </p>
        </div>

        {/* Grid */}
        <div className="row g-2">
          {gifts.map((gift) => (
            <div key={gift.id} className="col-12 col-md-4">
              <div
                className={`pg-card-wrapper h-100 ${gift.bgClass} ${gift.shapeClass} d-flex flex-column`}
              >
                <div className={`pg-img-container ${gift.shapeClass}`}>
                  <img
                    src={gift.img}
                    alt={gift.title}
                    className="pg-img w-100 h-100 object-fit-cover"
                    onError={(e) => {
                      e.target.onerror = null;
                      e.target.src = '/default-img.jpg';
                    }}
                  />
                </div>
                <div className="pg-title-container text-center mt-2 mb-1">
                  <h5 className="fw-bold m-0" style={{ color: "var(--pm-text-dark, #1e293b)", fontSize: "16px" }}>{gift.title}</h5>
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};

export default PersonalizedGifts;
