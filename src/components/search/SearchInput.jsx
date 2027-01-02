import React, { useState, useEffect } from 'react';
import { IoSearch } from 'react-icons/io5';
import { AiOutlineClose } from 'react-icons/ai';

const FLIPKART_SEARCH_PLACEHOLDERS = [
  'Search for Customized T-Shirts, Hoodies & Polos...',
  'Search for Photo Mugs, Magic Mugs & Drinkware...',
  'Search for Corporate Joining Kits & Gift Combos...',
  'Search for Personalized Photo Frames & Canvas...',
  'Search for Visiting Cards, Diaries & Engraved Pens...',
  'Search for Stickers, Labels, Badges & Signages...'
];

const MOBILE_SEARCH_PLACEHOLDERS = [
  'Search T-Shirts, Hoodies & Polos...',
  'Search Mugs & Drinkware...',
  'Search Corporate Gifts & Combos...',
  'Search Photo Frames & Canvas...',
  'Search Diaries & Engraved Pens...',
  'Search Stickers, Badges & Signages...'
];

const SearchInput = ({
  query,
  onChange,
  onClear,
  onKeyDown,
  onFocus,
  isLoading,
  placeholder,
  inputRef,
  searchSettings
}) => {
  const [currentPlaceholderIdx, setCurrentPlaceholderIdx] = useState(0);
  const [animatedPlaceholder, setAnimatedPlaceholder] = useState('');
  const [isPlaceholderFocused, setIsPlaceholderFocused] = useState(false);
  const [isDeletingPlaceholder, setIsDeletingPlaceholder] = useState(false);
  const [isMobile, setIsMobile] = useState(() => window.matchMedia('(max-width: 767px)').matches);

  const searchMode = searchSettings?.search_mode === 'static' ? 'static' : 'rotating';
  const staticPlaceholder = (searchSettings?.static_placeholder || '').trim();
  const configuredPlaceholders = Array.isArray(searchSettings?.placeholders) && searchSettings.placeholders.length > 0
    ? searchSettings.placeholders.filter((p) => typeof p === 'string' && p.trim())
    : null;
  const activePhraseList = configuredPlaceholders && configuredPlaceholders.length > 0
    ? configuredPlaceholders
    : (isMobile ? MOBILE_SEARCH_PLACEHOLDERS : FLIPKART_SEARCH_PLACEHOLDERS);
  const rotationHoldMs = Math.max(800, Math.min(10000, Math.round((Number(searchSettings?.rotation_interval) || 3.2) * 1000) - 1000));
  const showClearBtn = searchSettings?.show_clear_btn !== false;

  useEffect(() => {
    const mediaQuery = window.matchMedia('(max-width: 767px)');
    const updateViewport = () => setIsMobile(mediaQuery.matches);
    mediaQuery.addEventListener('change', updateViewport);
    return () => mediaQuery.removeEventListener('change', updateViewport);
  }, []);

  useEffect(() => {
    if (placeholder || query || isPlaceholderFocused || searchMode === 'static') return undefined;

    const safeIdx = currentPlaceholderIdx % activePhraseList.length;
    const phrase = activePhraseList[safeIdx];
    let timer;
    if (!isDeletingPlaceholder && animatedPlaceholder.length < phrase.length) {
      timer = setTimeout(() => setAnimatedPlaceholder(phrase.slice(0, animatedPlaceholder.length + 1)), 55);
    } else if (!isDeletingPlaceholder) {
      timer = setTimeout(() => setIsDeletingPlaceholder(true), rotationHoldMs);
    } else if (animatedPlaceholder.length > 0) {
      timer = setTimeout(() => setAnimatedPlaceholder(phrase.slice(0, animatedPlaceholder.length - 1)), 30);
    } else {
      timer = setTimeout(() => {
        setCurrentPlaceholderIdx((prev) => (prev + 1) % activePhraseList.length);
        setIsDeletingPlaceholder(false);
      }, 300);
    }

    return () => clearTimeout(timer);
  }, [activePhraseList, animatedPlaceholder, currentPlaceholderIdx, isDeletingPlaceholder, isPlaceholderFocused, placeholder, query, rotationHoldMs, searchMode]);

  const activePlaceholder = placeholder
    || (searchMode === 'static' ? (staticPlaceholder || activePhraseList[0]) : (animatedPlaceholder || activePhraseList[0]));

  return (
    <div className="d-flex align-items-center w-100 pm-search-input-box position-relative">
      {/* Input Field */}
      <input
        ref={inputRef}
        type="text"
        className="form-control border-0 bg-transparent ps-3 pe-1 py-1 flex-grow-1 pm-search-input-field"
        value={query}
        onChange={onChange}
        onKeyDown={onKeyDown}
        onFocus={onFocus}
        onBlur={() => setIsPlaceholderFocused(false)}
        onFocusCapture={() => setIsPlaceholderFocused(true)}
        placeholder={activePlaceholder}
        aria-label="Search products, brands and personalized gifts"
        autoComplete="off"
        spellCheck="false"
      />

      {/* Middle Action: Loading Spinner OR Clear Button */}
      {isLoading ? (
        <div className="me-2 d-flex align-items-center flex-shrink-0">
          <div 
            className="spinner-border spinner-border-sm text-primary" 
            role="status" 
            style={{ width: '1.1rem', height: '1.1rem', borderWidth: '2px' }}
          >
            <span className="visually-hidden">Loading...</span>
          </div>
        </div>
      ) : (query && showClearBtn) ? (
        <button
          type="button"
          className="pm-search-clear-btn me-1"
          onClick={onClear}
          title="Clear Search"
          aria-label="Clear Search Input"
        >
          <AiOutlineClose size={15} />
        </button>
      ) : null}

      {/* Right Search Button (Flipkart / Amazon Signature CTA) */}
      <button
        type="submit"
        className="pm-search-submit-btn flex-shrink-0"
        title="Search Printmont"
        aria-label="Search"
      >
        <IoSearch size={18} />
      </button>
    </div>
  );
};

export default React.memo(SearchInput);
