/** Chemin de connexion à retrouver après une déconnexion ou une session expirée. */
const LOGIN_PATH = 'login-path';
const NOTICE = 'auth-notice';

export const rememberLoginPath = (path: string) => localStorage.setItem(LOGIN_PATH, path);
export const loginPath = () => localStorage.getItem(LOGIN_PATH) || '/login';

export const setAuthNotice = (message: string) => sessionStorage.setItem(NOTICE, message);
export function takeAuthNotice(): string | null {
  const message = sessionStorage.getItem(NOTICE);
  sessionStorage.removeItem(NOTICE);
  return message;
}

export function isPublicPath(path: string): boolean {
  return path === '/' || ['/login', '/reset-password', '/c/', '/kiosk'].some((prefix) => path.startsWith(prefix));
}
