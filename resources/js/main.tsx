import { createRoot } from 'react-dom/client';
import App from './app';
import '../css/app.css';
import { applyTheme, prefersDark } from './lib/theme';

// Initialize theme from localStorage before render to prevent flash
applyTheme(prefersDark());

createRoot(document.getElementById('root')!).render(<App />);
