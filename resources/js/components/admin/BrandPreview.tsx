import type { CSSProperties } from 'react';
import { OrgLogo } from '@/components/common/OrgLogo';
import { brandVariables } from '@/lib/brandTheme';

/** Aperçu du kiosque aux couleurs saisies, sans modifier le thème de la page. */
export function BrandPreview({ name, logoUrl, color }: { name: string; logoUrl: string | null; color: string }) {
  const style = (brandVariables(color)?.light ?? {}) as CSSProperties;
  return (
    <div style={style} className="rounded-lg border border-border bg-white p-6 text-center text-slate-900" aria-label="Aperçu du kiosque">
      <OrgLogo name={name || 'Client'} logoUrl={logoUrl} className="mx-auto h-14 w-28 text-lg" />
      <p className="mt-3 font-display font-bold">{name || 'Nom du client'}</p>
      <p className="mt-1 text-xs text-slate-500">Comment s'est passée votre expérience ?</p>
      <div className="my-4 flex justify-center gap-3 text-3xl" aria-hidden>😍 🙂 😕 😡</div>
      <span className="inline-block rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Envoyer mon avis</span>
    </div>
  );
}
