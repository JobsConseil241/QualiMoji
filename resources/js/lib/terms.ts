import { useAuthStore } from '@/stores/authStore';

/**
 * Mot choisi par le client pour ses lieux d'accueil (agence, site, magasin...).
 * Les phrases qui l'emploient évitent les articles : le genre du mot est inconnu.
 * La page est rechargée à chaque changement de compte ou d'espace, la valeur est donc stable.
 */
export function terms() {
  const organization = useAuthStore.getState().user?.organization;
  const One = organization?.branch_label_singular || 'Agence';
  const Many = organization?.branch_label_plural || 'Agences';
  return { One, Many, one: One.toLowerCase(), many: Many.toLowerCase() };
}

export function countBranches(count: number): string {
  const { one, many } = terms();
  return `${count} ${count > 1 ? many : one}`;
}

export function roleName(role: string): string {
  const names: Record<string, string> = {
    super_admin: 'Superadmin',
    admin: 'Administration',
    owner: 'Administration',
    quality_director: 'Direction qualité',
    zone_director: 'Direction de zone',
    branch_director: `Direction (${terms().one})`,
    it_admin: 'Administration informatique',
    viewer: 'Lecture seule',
  };
  return names[role] ?? role;
}
