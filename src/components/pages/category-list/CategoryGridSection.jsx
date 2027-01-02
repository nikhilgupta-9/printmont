import React, { useState, useEffect } from "react";
import { Link } from "react-router-dom";
import { categoriesData as staticCategoriesData } from "../../../../data/categoriesdata";
import { API_ENDPOINTS, resolveImageUrl, getChildCategoriesUrl } from "../../../config/apiEndpoints";
import "./CategoryGrid.css";

const CategoryGridSection = ({ categorySlug }) => {
  // Falls back to the static list until the live fetch resolves (or if it fails),
  // so the section is never empty.
  const [categoriesData, setCategoriesData] = useState(staticCategoriesData);

  useEffect(() => {
    const fetchSubcategories = async () => {
      try {
        // With a slug (e.g. /category/eco-friendly-gifts), scope the grid to
        // that category's own children — resolve slug -> id first, since the
        // subcategories endpoint filters by parent_id, not slug. Without one
        // (generic /category page), fall back to the flat sitewide list.
        let childrenUrl = API_ENDPOINTS.SUBCATEGORIES(null);
        if (categorySlug) {
          const catRes = await fetch(API_ENDPOINTS.CATEGORY_BY_SLUG(categorySlug));
          const catData = await catRes.json();
          if (catData?.success && catData.data?.id) {
            const resolvedUrl = getChildCategoriesUrl(catData.data.id, catData.data.level);
            // A leaf category (level 3) has no children endpoint to call — bail out
            // to the static fallback rather than rendering the flat sitewide list.
            if (!resolvedUrl) return;
            childrenUrl = resolvedUrl;
          }
        }

        const response = await fetch(childrenUrl);
        const data = await response.json();
        if (!data || !data.success || !Array.isArray(data.data)) throw new Error('Invalid subcategories response');

        const normalized = data.data.map((cat) => ({
          id: cat.id,
          name: cat.name,
          url: `/${cat.slug}`,
          img: resolveImageUrl(cat.image || cat.images?.image || cat.images?.desktop || cat.desktop_menu?.image || '')
        }));

        if (normalized.length > 0) setCategoriesData(normalized);
      } catch (error) {
        console.error("Error fetching subcategories, using static fallback:", error);
      }
    };
    fetchSubcategories();
  }, [categorySlug]);

  return (
    <div className="container-fluid category-grid-section py-2 bg-white">
      <div className="row justify-content-center g-2 g-md-3 mx-auto" style={{ maxWidth: '1400px' }}>
        {categoriesData.map((cat, idx) => (
          <div key={idx} className="col-4 col-md-3 col-lg-2 d-flex flex-column align-items-center text-center">
            <Link to={cat.url || "#"} className="text-decoration-none text-dark w-100 cg-card d-flex flex-column align-items-center">
              <div className="cg-image-wrapper mb-2">
                {/* The category image */}
                <img 
                  src={cat.img || '/default-img.jpg'} 
                  alt={cat.name} 
                  className="cg-image" 
                  onError={(e) => {
                    e.target.onerror = null;
                    e.target.src = '/default-img.jpg';
                  }}
                />
              </div>
              <span className="cg-title text-truncate w-100 px-1">{cat.name}</span>
            </Link>
          </div>
        ))}
      </div>
    </div>
  );
};

export default CategoryGridSection;
