import { useLayoutEffect } from 'react';

/** Clé distincte de l'ancienne `theme`, où le réglage de l'ordinateur était enregistré sans choix de la personne. */
const KEY = 'theme-choisi';

/** Le mode clair est la règle ; le sombre demande un clic. */
export const prefersDark = () => localStorage.getItem(KEY) === 'dark';

export const applyTheme = (dark: boolean) => document.documentElement.classList.toggle('dark', dark);

export function chooseTheme(dark: boolean) {
  localStorage.setItem(KEY, dark ? 'dark' : 'light');
  applyTheme(dark);
}

/** Garde une page publique en clair, puis rend son thème au reste de l'application. */
export function useLightPage() {
  useLayoutEffect(() => {
    applyTheme(false);
    return () => { applyTheme(prefersDark()); };
  }, []);
}
