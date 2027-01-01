import React from 'react'
import Categories from './category-list/Categories.jsx'
import { SectionRenderer } from '../home'
import useHomeLayout from '../home/hooks/useHomeLayout'
import useBreakpoint from '../home/hooks/useBreakpoint'
import MobHome from './MobHome.jsx'
import { ROOT_URL } from '../../config/apiEndpoints'

const Home = () => {
  const baseURL = ROOT_URL;
  const breakpoint = useBreakpoint();
  const isMobileViewport = breakpoint === 'sm';
  const isTabletViewport = breakpoint === 'md';

  // Desktop & Tablet load `?target=desktop` (synced with Mobile's 63 active sections as baseline),
  // so edits in `home-layout-manager.php?tab=desktop` reflect live on Desktop & Tablet.
  // Mobile (< 768px) stays 100% untouched on `<MobHome />` (`?target=mobile`).
  const { sections, loading } = useHomeLayout('desktop', baseURL, 60000, { alwaysActive: true });

  if (isMobileViewport) {
    return <MobHome />;
  }

  return (
    <div className={`home-desktop-shell custom-bg w-100 ${isTabletViewport ? 'is-tablet' : 'is-desktop'}`}>
      <Categories
        space="0px"
        bg="white"
        isSticky={!isTabletViewport}
        limit={isTabletViewport ? 8 : 10}
      />

      <div className="home-desktop-content mx-auto home-desktop-wrapper">
        <div className="relative w-100 home-layout-gap">
          {loading ? (
            <div className="w-100 d-flex flex-column gap-2 py-2">
              <div className="shimmer-bg w-100" style={{ height: "300px", borderRadius: "8px" }} />
              <div style={{ display: "grid", gridTemplateColumns: "repeat(4, minmax(0, 1fr))", gap: "8px" }}>
                <div className="shimmer-bg" style={{ height: "260px", borderRadius: "8px" }} />
                <div className="shimmer-bg" style={{ height: "260px", borderRadius: "8px" }} />
                <div className="shimmer-bg" style={{ height: "260px", borderRadius: "8px" }} />
                <div className="shimmer-bg" style={{ height: "260px", borderRadius: "8px" }} />
              </div>
              <div className="shimmer-bg w-100" style={{ height: "200px", borderRadius: "8px" }} />
            </div>
          ) : sections && sections.length > 0 ? (
            (() => {
              const isGroupedMosaic = (sec) =>
                sec &&
                sec.section_type === 'category_mosaic' &&
                !String(sec.section_key || '').includes('flat') &&
                !String(sec.section_key || '').includes('womens_clothing');

              const isFeaturedGrid = (sec) =>
                sec && sec.section_type === 'featured_grid';

              const blocks = [];
              let i = 0;
              while (i < sections.length) {
                if (isGroupedMosaic(sections[i]) || isFeaturedGrid(sections[i])) {
                  const matcher = isGroupedMosaic(sections[i]) ? isGroupedMosaic : isFeaturedGrid;
                  const rowClass = isFeaturedGrid(sections[i]) ? 'pm-featured-trio-row' : 'pm-mosaic-trio-row';
                  const keyPrefix = isFeaturedGrid(sections[i]) ? 'fg-row' : 'mosaic-row';
                  const group = [];
                  while (i < sections.length && matcher(sections[i]) && group.length < 3) {
                    group.push({ section: sections[i], index: i });
                    i++;
                  }
                  if (group.length >= 2) {
                    blocks.push(
                      <div
                        className={`${rowClass} w-100`}
                        data-count={group.length}
                        key={`${keyPrefix}-${group[0].section.id || group[0].index}`}
                      >
                        {group.map(({ section, index }) => (
                          <div className="pm-mosaic-trio-item" key={section.id || index}>
                            <SectionRenderer
                              section={section}
                              baseURL={baseURL}
                              lazyLoad={index >= 8}
                              isMobile={false}
                            />
                          </div>
                        ))}
                      </div>
                    );
                    continue;
                  }
                  const { section, index } = group[0];
                  blocks.push(
                    <SectionRenderer
                      key={section.id || index}
                      section={section}
                      baseURL={baseURL}
                      lazyLoad={index >= 8}
                      isMobile={false}
                    />
                  );
                  continue;
                }
                const section = sections[i];
                const index = i;
                blocks.push(
                  <SectionRenderer
                    key={section.id || index}
                    section={section}
                    baseURL={baseURL}
                    lazyLoad={index >= 8}
                    isMobile={false}
                  />
                );
                i++;
              }
              return blocks;
            })()
          ) : (
            <MobHome />
          )}
        </div>
      </div>
    </div>
  )
}

export default Home;
