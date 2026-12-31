import axios from 'axios';
import { useAuthStore } from '@/stores/authStore';
import { isPublicPath, loginPath, setAuthNotice } from '@/lib/session';

const api = axios.create({
    baseURL: '/api',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
    withCredentials: true,
    withXSRFToken: true,
});

// Fallback: inject CSRF token from Blade meta tag
api.interceptors.request.use((config) => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (token) {
        config.headers['X-CSRF-TOKEN'] = token;
    }
    // Le serveur refuse la requête si le superadmin a changé d'espace dans un autre onglet.
    const tenant = useAuthStore.getState().user?.organization?.id;
    if (tenant && !/^\/?(auth|admin|kiosk|branding)\b/.test(config.url ?? '')) {
        config.headers['X-Tenant'] = tenant;
    }
    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        const { status, data } = error.response ?? {};
        if (!isPublicPath(window.location.pathname)) {
            if (status === 401) {
                window.location.href = loginPath();
            } else if (status === 403 && data?.code === 'access_suspended') {
                setAuthNotice(data.message);
                window.location.href = loginPath();
            } else if (status === 409 && data?.code === 'no_tenant') {
                // Le superadmin est sorti de l'espace dans un autre onglet.
                window.location.href = '/admin';
            }
        }
        return Promise.reject(error);
    }
);

export async function getCsrfCookie() {
    await axios.get('/sanctum/csrf-cookie', { withCredentials: true });
}

export default api;
