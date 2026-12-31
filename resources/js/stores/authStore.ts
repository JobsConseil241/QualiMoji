import { create } from 'zustand';
import { persist } from 'zustand/middleware';

export interface TenantOrganization {
    id: string;
    name: string;
    slug: string;
    logo_url: string | null;
    primary_color: string | null;
    branch_label_singular: string;
    branch_label_plural: string;
}

export interface Permissions {
    manage_organization: boolean;
    edit_org_questionnaire: boolean;
    treat_feedback: boolean;
}

export interface AuthUser {
    id: string;
    email: string;
    name: string;
    full_name?: string;
    role: string;
    avatar_url?: string;
    organization_id?: string;
    /** Entreprise affichée : celle du compte, ou celle où un superadmin est entré. */
    organization: TenantOrganization | null;
    permissions: Permissions;
    entered_tenant: boolean;
    /** Écran d'arrivée après la connexion. */
    home: string;
    branches?: any[];
    is_active: boolean;
}

interface AuthState {
    user: AuthUser | null;
    isAuthenticated: boolean;
    setUser: (user: AuthUser | null) => void;
    clearAuth: () => void;
}

export const useAuthStore = create<AuthState>()(
    persist(
        (set) => ({
            user: null,
            isAuthenticated: false,
            setUser: (user) => set({ user, isAuthenticated: !!user }),
            clearAuth: () => set({ user: null, isAuthenticated: false }),
        }),
        {
            name: 'auth-storage',
            // Un compte mémorisé avant la marque blanche n'a ni droits ni accueil : on l'oublie.
            version: 1,
            migrate: () => ({ user: null, isAuthenticated: false }) as any,
        }
    )
);
