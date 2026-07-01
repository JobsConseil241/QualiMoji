import { createRoot } from 'react-dom/client';
import App from './App';
import '../css/app.css';

// Dark mode désactivé — GSEZ est en thème clair uniquement.
document.documentElement.classList.remove('dark');
localStorage.setItem('theme', 'light');

createRoot(document.getElementById('root')!).render(<App />);
