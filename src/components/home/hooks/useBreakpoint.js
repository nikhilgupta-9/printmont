import { useState, useEffect } from "react";

/**
 * Hook to track the current bootstrap breakpoint.
 * Returns 'sm', 'md', 'lg', or 'xl'.
 */
function getBreakpoint() {
  if (typeof window === "undefined") return "xl";
  const width = window.innerWidth;
  if (width >= 1200) return "xl";
  if (width >= 992) return "lg";
  if (width >= 768) return "md";
  return "sm";
}

export default function useBreakpoint() {
  const [breakpoint, setBreakpoint] = useState(getBreakpoint);

  useEffect(() => {
    const handleResize = () => setBreakpoint(getBreakpoint());
    handleResize();
    window.addEventListener("resize", handleResize);

    return () => {
      window.removeEventListener("resize", handleResize);
    };
  }, []);

  return breakpoint;
}
