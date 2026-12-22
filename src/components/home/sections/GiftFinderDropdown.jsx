import React, { useEffect, useRef, useState } from 'react';
import { FaChevronDown } from 'react-icons/fa';

export default function GiftFinderDropdown({ options, value, onChange, placeholder, className = '' }) {
  const [isOpen, setIsOpen] = useState(false);
  const rootRef = useRef(null);
  const selected = options.find((option) => (option.id || option.label) === value);

  useEffect(() => {
    const handlePointerDown = (event) => {
      if (rootRef.current && !rootRef.current.contains(event.target)) setIsOpen(false);
    };
    document.addEventListener('pointerdown', handlePointerDown);
    return () => document.removeEventListener('pointerdown', handlePointerDown);
  }, []);

  const selectOption = (option) => {
    onChange(option ? (option.id || option.label) : '');
    setIsOpen(false);
  };

  return (
    <div className={`gift-finder-dropdown${isOpen ? ' is-open' : ''} ${className}`} ref={rootRef}>
      <button
        type="button"
        className="gift-finder-dropdown-trigger"
        aria-haspopup="listbox"
        aria-expanded={isOpen}
        onClick={() => setIsOpen((open) => !open)}
        onKeyDown={(event) => {
          if (event.key === 'Escape') setIsOpen(false);
          if (event.key === 'ArrowDown') {
            event.preventDefault();
            setIsOpen(true);
          }
        }}
      >
        <span className={selected ? '' : 'gift-finder-dropdown-placeholder'}>
          {selected?.label || placeholder}
        </span>
        <FaChevronDown className="gift-finder-dropdown-chevron" aria-hidden="true" />
      </button>
      {isOpen && (
        <div className="gift-finder-dropdown-menu" role="listbox">
          <button
            type="button"
            role="option"
            aria-selected={!selected}
            className={`gift-finder-dropdown-option${!selected ? ' is-selected' : ''}`}
            onClick={() => selectOption(null)}
          >
            {placeholder}
          </button>
          {options.map((option) => {
            const optionValue = option.id || option.label;
            const isSelected = optionValue === value;
            return (
              <button
                type="button"
                role="option"
                aria-selected={isSelected}
                className={`gift-finder-dropdown-option${isSelected ? ' is-selected' : ''}`}
                key={optionValue}
                onClick={() => selectOption(option)}
              >
                {option.label}
              </button>
            );
          })}
        </div>
      )}
    </div>
  );
}
