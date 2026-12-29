import React from 'react'
import Categories from './category-list/Categories.jsx'
import FooterContentBlocks from '../contentBlocks/FooterContentBlocks.jsx'
import {
  ResponsiveHeroCarousel,
  SmallBannerCarousel,
  MobileHeroSlider,
  BannerGrid,
  ResponsiveBannerSet,
  MultiColumnBannerCarousel,
  ProductCarousel,
  CategoryProductMosaic,
  FeaturedProductGrid,
  CustomerReviewCarousel,
  GiftFinderSection,
  BulkOrderWidget,
  CategoryHomeSection,
  SectionRenderer,
  LazySection,
  BannerSkeleton,
  CarouselSkeleton,
  GridSkeleton,
  MosaicSkeleton,
} from '../home'
import {
  bestsellerProducts,
  columns,
  gridsectionfirst,
  gridsectionsecond,
  bannerImages,
  sectiontwoimg,
  bannerTwoDesktop,
  threeimgcarousel,
  fourimgcarousel,
  sampleItems,
  imageColumn,
} from '../../../data/data'
import useHomeLayout from '../home/hooks/useHomeLayout'
import MobHome from './MobHome.jsx'
import { BASE_URL, ROOT_URL } from '../../config/apiEndpoints'

const Home = () => {
  const baseURL = BASE_URL;
  const { sections, loading } = useHomeLayout('desktop', baseURL);


  return (
    <>
      {/* Desktop Home */}
      <div className='d-none d-lg-block custom-bg w-100'>
        <Categories space={"0px"} bg='white' isSticky={true} limit={12} />

        <div className='home-desktop-content mx-auto home-desktop-wrapper'>
          <div className='relative w-100 home-layout-gap mt-1'>
            {loading ? (
              <div className="container-fluid m-0 p-0 text-center py-5">
                <div className="shimmer-bg skeleton-banner-hero w-100" />
              </div>
            ) : sections && sections.length > 0 ? (
              sections.map((section, index) => (
                <SectionRenderer
                  key={section.id || index}
                  section={section}
                  baseURL={baseURL}
                  lazyLoad={index >= 3}
                  isMobile={false}
                />
              ))
            ) : (
              <>
                 {/* === ABOVE THE FOLD — Eager Load (no LazySection) === */}
                 <ResponsiveHeroCarousel apiUrl={`${baseURL}api/banner_api.php`} basePath={`${baseURL}uploads/banners/`} />
                 <SmallBannerCarousel apiUrl={`${baseURL}api/banner_api.php?section=small_banner_slider`} isMobile={false} />
                 <BannerGrid apiUrl={`${baseURL}api/banner_api.php`} sectionKey="home_above_fold" columns={4} mobileColumns={2} />

                 {/* === BELOW THE FOLD — Lazy Loaded === */}
                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 4" />}>
                   <MultiColumnBannerCarousel apiUrl={`${baseURL}api/banner_api.php`} columns={3} sectionKey="home_mid_section_1" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 4" />}>
                   <MultiColumnBannerCarousel apiUrl={`${baseURL}api/banner_api.php`} columns={4} sectionKey="home_mid_section_2" />
                 </LazySection>

                 <LazySection skeleton={<CarouselSkeleton />}>
                   <ProductCarousel apiUrl={`${baseURL}api/products/products.php?action=bestseller`} title="Our Bestsellers" badgeText="Customizable" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 6" />}>
                   <BannerGrid apiUrl={`${baseURL}api/banner_api.php`} sectionKey="home_mid_section_3" columns={1} mobileColumns={1} />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 5" />}>
                   <GiftFinderSection />
                 </LazySection>

                 <LazySection skeleton={<CarouselSkeleton />}>
                   <ProductCarousel apiUrl={`${baseURL}api/products/products.php?action=top_selection`} title="Top Selection" badgeText="Customizable" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 4" />}>
                   <BannerGrid apiUrl={`${baseURL}api/banner_api.php?section=banner_api6`} columns={3} mobileColumns={1} />
                 </LazySection>

                 <LazySection skeleton={<CarouselSkeleton />}>
                   <ProductCarousel apiUrl={`${baseURL}api/products/products.php?action=discount_for_you`} title="Discount For You" badgeText="Customizable" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 5" />}>
                   <ResponsiveBannerSet apiUrl={`${baseURL}api/banner_api.php?section=banner_api7`} />
                 </LazySection>

                 <LazySection skeleton={<CarouselSkeleton />}>
                   <ProductCarousel apiUrl={`${baseURL}api/products/products.php?action=top_rated`} title="Top Rated" badgeText="Customizable" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 5" />}>
                   <ResponsiveBannerSet apiUrl={`${baseURL}api/banner_api.php?section=banner_api8`} />
                 </LazySection>

                 <LazySection skeleton={<CarouselSkeleton />}>
                   <ProductCarousel apiUrl={`${baseURL}api/products/products.php?action=top_deal`} title="Top Deals and Categories" badgeText="Customizable" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 5" />}>
                   <ResponsiveBannerSet apiUrl={`${baseURL}api/banner_api.php?section=banner_api9`} />
                 </LazySection>

                 <LazySection skeleton={<CarouselSkeleton />}>
                   <ProductCarousel apiUrl={`${baseURL}api/products/products.php?action=top_selection`} title="Women's Outfits" />
                 </LazySection>

                 <LazySection skeleton={<MosaicSkeleton />}>
                   <CategoryProductMosaic
                     apiUrl={`${baseURL}api/products/products.php?action=grouped_categories`}
                     columns={columns}
                     variant="grouped"
                   />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 4" />}>
                   <BannerGrid apiUrl={`${baseURL}api/banner_api.php?section=banner_api11`} columns={3} mobileColumns={1} />
                 </LazySection>

                 <LazySection skeleton={<MosaicSkeleton />}>
                   <CategoryProductMosaic columns={columns} variant="grouped" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 5" />}>
                   <ResponsiveBannerSet apiUrl={`${baseURL}api/banner_api.php?section=banner_api14`} />
                 </LazySection>

                 <LazySection skeleton={<GridSkeleton columns={3} rows={2} />}>
                   <FeaturedProductGrid data={gridsectionfirst} />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 4" />}>
                   <BannerGrid apiUrl={`${baseURL}api/banner_api.php?section=banner_api13`} columns={3} mobileColumns={1} />
                 </LazySection>

                 <LazySection skeleton={<GridSkeleton columns={3} rows={2} />}>
                   <FeaturedProductGrid data={gridsectionsecond} />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 6" />}>
                   <BannerGrid apiUrl={`${baseURL}api/banner_api.php?section=banner_api15`} columns={1} mobileColumns={1} />
                 </LazySection>

                 <LazySection skeleton={<MosaicSkeleton />}>
                   <CategoryProductMosaic title="Men's" apiUrl={`${baseURL}api/products/products.php?action=top_rated`} imageColumn={imageColumn} columns={columns} variant="flat" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 6" />}>
                   <BannerGrid apiUrl={`${baseURL}api/banner_api.php?section=banner_api16`} columns={1} mobileColumns={1} />
                 </LazySection>

                 <LazySection skeleton={<MosaicSkeleton />}>
                   <CategoryProductMosaic title="Women's" apiUrl={`${baseURL}api/products/products.php?action=top_deal`} imageColumn={imageColumn} columns={columns} variant="flat" />
                 </LazySection>

                 <LazySection skeleton={<CarouselSkeleton />}>
                   <ProductCarousel apiUrl={`${baseURL}api/products/products.php?action=discount_for_you`} title="Recently Viewed" />
                 </LazySection>

                 <LazySection skeleton={<CarouselSkeleton />}>
                   <CustomerReviewCarousel />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 3" />}>
                   <FooterContentBlocks pageKey="home" />
                 </LazySection>

                 <LazySection skeleton={<BannerSkeleton aspectRatio="16 / 3" />}>
                   <BulkOrderWidget />
                 </LazySection>

              </>
            )}
          </div>
        </div>
      </div>
      <div className='d-block d-lg-none'>
        <MobHome />
      </div>
    </>
  )
}

export default Home;
