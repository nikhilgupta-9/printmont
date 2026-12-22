import React, { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
// Bootstrap's own stylesheet must load before index.css: it declares
// :root{--bs-primary:#0d6efd;...}, and since that selector has the same
// specificity as our own :root override, whichever rule is parsed LAST
// wins. Loaded in this order, our brand-blue override in index.css is
// the one that sticks across every Bootstrap component and utility class.
import 'bootstrap/dist/css/bootstrap.min.css';
import './index.css'
import './components/home/home.css'
import './utils/fetchInterceptor.js'
import App from './App.jsx'
import ErrorBoundary from './components/common/ErrorBoundary'
import 'bootstrap/dist/js/bootstrap.bundle.min';

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <ErrorBoundary>
      <App />
    </ErrorBoundary>
  </StrictMode>,
)

