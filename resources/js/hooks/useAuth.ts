import { useCallback, useEffect, useState } from 'react';
import { useAuthStore, type AuthUser } from '@/stores/authStore';
import api, { getCsrfCookie } from '@/lib/api';
import { loginPath, rememberLoginPath } from '@/lib/session';

export function useAuth() {
    const { user, isAuthenticated, setUser, clearAuth } = useAuthStore();
    const [isLoading, setIsLoading] = useState(true);

    const checkAuth = useCallback(async () => {
        try {
            const { data } = await api.get('/auth/me');
            setUser(data.user);
        } catch {
            clearAuth();
        } finally {
            setIsLoading(false);
        }
    }, [setUser, clearAuth]);

    useEffect(() => {
        checkAuth();
    }, [checkAuth]);

    const login = async (email: string, password: string, remember = false): Promise<AuthUser> => {
        await getCsrfCookie();
        const { data } = await api.post('/auth/login', { email, password, remember });
        const slug = data.user.organization?.slug;
        rememberLoginPath(data.user.role !== 'super_admin' && slug ? `/c/${slug}` : '/login');
        setUser(data.user);
        return data.user;
    };

    /** Rechargement complet : rien du compte précédent ne reste en mémoire. */
    const logout = async () => {
        try {
            await api.post('/auth/logout');
        } catch {
            // session déjà expirée
        }
        clearAuth();
        window.location.assign(loginPath());
    };

    const resetPassword = async (email: string) => {
        await getCsrfCookie();
        await api.post('/auth/forgot-password', { email });
    };

    return { user, isAuthenticated, isLoading, login, logout, resetPassword, checkAuth };
}
