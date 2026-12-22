import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { FaStar, FaGift, FaSearch } from 'react-icons/fa';
import { API_ENDPOINTS } from '../../../config/apiEndpoints';
import './GiftFinderSection.css';
import GiftFinderDropdown from './GiftFinderDropdown';

const DEFAULT_OCCASIONS = [
  { id: 'corporate', label: 'Corporate & Business', query: 'Corporate' },
  { id: 'birthday', label: 'Birthday Celebration', query: 'Birthday' },
  { id: 'anniversary', label: 'Anniversary & Milestones', query: 'Anniversary' },
  { id: 'festival', label: 'Festivals & Diwali', query: 'Festive' },
  { id: 'employee', label: 'Employee Joining Kit', query: 'Executive' },
  { id: 'farewell', label: 'Farewell & Appreciation', query: 'Gifts' }
];

const DEFAULT_GIFT_TYPES = [
  { id: 'apparel', label: 'Custom Apparel & T-Shirts', category_id: '47', query: 'Shirt' },
  { id: 'tech', label: 'Tech & Smart Gadgets', category_id: '84', query: 'Tech' },
  { id: 'drinkware', label: 'Drinkware & Flasks', category_id: '31', query: 'Mug' },
  { id: 'eco', label: 'Eco-Friendly & Plants', category_id: '115', query: 'Eco' },
  { id: 'personalized', label: 'Personalized Gifts', category_id: '1', query: 'Personalized' },
  { id: 'hampers', label: 'Corporate Gift Hampers', category_id: '17', query: 'Gift Kit' }
];

const GiftFinderSection = () => {
  const navigate = useNavigate();

  const [occasion, setOccasion] = useState('');
  const [giftType, setGiftType] = useState('');

  const [settings, setSettings] = useState({
    enabled: true,
    title: 'Find Gift for your Business and Loved Ones',
    subtitle: 'Curated custom gifts and corporate merchandise delivered across India',
    occasions: DEFAULT_OCCASIONS,
    gift_types: DEFAULT_GIFT_TYPES
  });

  useEffect(() => {
    let isMounted = true;
    const fetchFinderData = async () => {
      try {
        const res = await fetch(API_ENDPOINTS.GIFT_FINDER);
        if (!res.ok) return;
        const data = await res.json();
        if (isMounted && data && data.success && data.data) {
          setSettings(prev => ({
            ...prev,
            enabled: data.data.enabled !== undefined ? data.data.enabled : true,
            title: data.data.title || prev.title,
            subtitle: data.data.subtitle || prev.subtitle,
            occasions: Array.isArray(data.data.occasions) && data.data.occasions.length > 0 ? data.data.occasions : prev.occasions,
            gift_types: Array.isArray(data.data.gift_types) && data.data.gift_types.length > 0 ? data.data.gift_types : prev.gift_types
          }));
        }
      } catch (err) {
        // Fallback gracefully to default settings
      }
    };

    fetchFinderData();
    return () => { isMounted = false; };
  }, []);

  if (!settings.enabled) {
    return null;
  }

  const handleFindGift = (e) => {
    if (e && e.preventDefault) e.preventDefault();

    // Determine query and filter params
    const selectedOccObj = settings.occasions.find(o => o.id === occasion || o.label === occasion);
    const selectedGtObj = settings.gift_types.find(g => g.id === giftType || g.label === giftType);

    const queryParts = [];
    if (selectedOccObj && selectedOccObj.query) {
      queryParts.push(selectedOccObj.query);
    } else if (occasion) {
      queryParts.push(occasion);
    }

    if (selectedGtObj && selectedGtObj.query) {
      queryParts.push(selectedGtObj.query);
    } else if (giftType) {
      queryParts.push(giftType);
    }

    const searchQuery = queryParts.join(' ').trim();
    const searchParams = new URLSearchParams();

    if (searchQuery) {
      searchParams.set('q', searchQuery);
    }

    if (selectedGtObj && selectedGtObj.category_id) {
      searchParams.set('category', selectedGtObj.category_id);
    }

    if (selectedOccObj) {
      searchParams.set('occasion', selectedOccObj.label);
    }

    const queryString = searchParams.toString();
    const targetUrl = queryString ? `/allproducts?${queryString}` : '/allproducts';
    navigate(targetUrl);
  };

  return (
    <section className='gift-finder-section w-100'>
      {/* Desktop Version */}
      <div className="gift-finder-desktop d-none d-md-block w-100">

        <div className="gift-finder-heading text-center">
          <h4 className='fw-bold mb-1'>
            {settings.title}
          </h4>
          {settings.subtitle && (
            <p className="text-muted small mb-0">{settings.subtitle}</p>
          )}
        </div>

        <div className="d-flex justify-content-center my-0">
          <div className="gift-finder-panel bg-white rounded-4 shadow-sm border">
            <form onSubmit={handleFindGift} className="gift-finder-form">
              
              {/* Badge Header */}
              <div className="gift-finder-brand d-flex align-items-center gap-2 px-2">
                <div className="p-2 rounded-3 bg-primary bg-opacity-10 text-primary">
                  <FaGift size={22} />
                </div>
                <div>
                  <div className="fw-bold text-dark" style={{ fontSize: '0.95rem', lineHeight: '1.2' }}>GIFT FINDER</div>
                  <div className="text-muted" style={{ fontSize: '0.75rem' }}>Personal &amp; Bulk</div>
                </div>
              </div>

              {/* 1. Occasion Selector */}
              <div className="gift-finder-control position-relative">
                <div className="d-flex align-items-center bg-white rounded-3 px-3 py-2 border">
                  <FaStar className="text-warning me-2" size={16} />
                  <GiftFinderDropdown
                    options={settings.occasions}
                    value={occasion}
                    onChange={setOccasion}
                    placeholder="Select Occasion (All)"
                  />
                </div>
              </div>

              {/* 2. Gift Type Selector */}
              <div className="gift-finder-control position-relative">
                <div className="d-flex align-items-center bg-white rounded-3 px-3 py-2 border">
                  <FaGift className="text-primary me-2" size={16} />
                  <GiftFinderDropdown
                    options={settings.gift_types}
                    value={giftType}
                    onChange={setGiftType}
                    placeholder="Select Gift Category (All)"
                  />
                </div>
              </div>

              {/* 3. Action Button */}
              <div className="gift-finder-submit-wrap">
                <button
                  type="submit"
                  className="btn btn-primary gift-finder-submit fw-bold px-4 py-2 rounded-3 d-flex align-items-center justify-content-center gap-2 shadow-sm"
                >
                  <FaSearch size={14} />
                  <span>FIND GIFTS</span>
                </button>
              </div>

            </form>
          </div>
        </div>
      </div>

      {/* Mobile Version */}
      <div className="gift-finder-mobile d-block d-md-none bg-white rounded-3 shadow-sm border">
        <div className="gift-finder-heading text-center">
          <p className="fw-bold mb-1">
            {settings.title}
          </p>
          {settings.subtitle && (
            <p className="gift-finder-subtitle text-muted">
              {settings.subtitle}
            </p>
          )}
        </div>

        <form onSubmit={handleFindGift}>
          <div className="row g-2 mb-3">
            {/* Occasion Dropdown */}
            <div className="col-6">
              <div className="d-flex align-items-center border rounded p-2 h-100">
                <FaStar className="text-warning me-2 flex-shrink-0" size={16} />
                <GiftFinderDropdown
                  options={settings.occasions}
                  value={occasion}
                  onChange={setOccasion}
                  placeholder="Occasion"
                  className="gift-finder-dropdown-mobile"
                />
              </div>
            </div>
            
            {/* Gift Type Dropdown */}
            <div className="col-6">
              <div className="d-flex align-items-center border rounded p-2 h-100">
                <FaGift className="text-primary me-2 flex-shrink-0" size={16} />
                <GiftFinderDropdown
                  options={settings.gift_types}
                  value={giftType}
                  onChange={setGiftType}
                  placeholder="Gift Types"
                  className="gift-finder-dropdown-mobile"
                />
              </div>
            </div>
          </div>

          <button 
            type="submit"
            className="btn btn-primary gift-finder-submit gift-finder-mobile-submit w-100 text-white fw-bold py-2 shadow-sm d-flex align-items-center justify-content-center gap-2"
          >
            <FaSearch size={14} />
            <span>FIND GIFTS</span>
          </button>
        </form>
      </div>
    </section>
  );
};

export default GiftFinderSection;
