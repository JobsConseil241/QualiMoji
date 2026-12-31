import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import KioskDemo from '@/components/landing/KioskDemo';
import PlatformStats from '@/components/landing/PlatformStats';
import { SECTORS } from '@/components/landing/sectors';
import { applyBrand } from '@/lib/brandTheme';
import { cn } from '@/lib/utils';
import { useAuthStore } from '@/stores/authStore';

const STEPS = [
  ['Le client donne son avis', "Il touche un visage et choisit un motif, sur une tablette à l'accueil ou sur son téléphone avec un QR code. Si le réseau coupe, la borne garde les avis et les envoie plus tard."],
  ['Vos équipes voient ce qui se passe', 'Chaque lieu a sa fiche : taux de satisfaction, motifs qui reviennent, évolution dans le temps. Les rapports se téléchargent en Excel ou en PDF.'],
  ['Le bon responsable agit', "Quand les avis négatifs s'accumulent, une alerte est créée pour le lieu concerné. Le responsable la traite et l'historique reste consultable."],
];

const ROLES = [
  ['Direction qualité', 'Tous les lieux', "Compare les lieux, fixe les objectifs et suit les résultats de l'entreprise."],
  ['Directeur de zone', 'Les lieux de sa zone', 'Repère les lieux en difficulté et suit leurs alertes.'],
  ['Responsable de lieu', 'Son lieu', "Lit les avis de ses clients et traite les alertes."],
];

const focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';

export default function Landing() {
  const user = useAuthStore((state) => state.user);
  const target = user?.home ?? '/login';
  const [sector, setSector] = useState(SECTORS[0]);

  useEffect(() => {
    applyBrand(null);
    document.title = 'QualiMoji | Gestion de la satisfaction client';
  }, []);

  return (
    <div className="min-h-screen bg-background text-foreground">
      <div className="text-white transition-colors duration-500 motion-reduce:transition-none" style={{ backgroundColor: sector.color }}>
        <header className="mx-auto flex w-full max-w-6xl items-center justify-between gap-6 px-5 py-5">
          <span className="font-display text-xl font-bold tracking-tight">QualiMoji</span>
          <nav aria-label="Navigation principale" className="flex items-center gap-7 text-sm font-medium">
            <a href="#parcours" className={cn('hidden rounded-sm underline-offset-4 hover:underline focus-visible:ring-white focus-visible:ring-offset-slate-900 sm:block', focus)}>Fonctionnement</a>
            <a href="#equipes" className={cn('hidden rounded-sm underline-offset-4 hover:underline focus-visible:ring-white focus-visible:ring-offset-slate-900 sm:block', focus)}>Vos équipes</a>
            <Link to={target} className={cn('inline-flex min-h-11 items-center rounded-md border border-white/50 px-4 transition-colors hover:bg-white/10 focus-visible:ring-white focus-visible:ring-offset-slate-900', focus)}>
              {user ? 'Mon espace' : 'Se connecter'}
            </Link>
          </nav>
        </header>

        <main className="mx-auto w-full max-w-6xl px-5 pb-16 pt-8 lg:pb-20">
          <h1 className="max-w-[34ch] text-balance font-display text-4xl font-bold leading-[1.1] tracking-tight sm:text-5xl">
            Sachez ce que vos clients pensent avant qu'ils ne repartent.
          </h1>
          <div className="mt-5 flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between lg:gap-12">
          <p className="max-w-[52ch] text-lg leading-relaxed text-white/85">
            QualiMoji recueille leur avis sur place, en quelques secondes, et alerte vos équipes quand un lieu décroche.
          </p>

          <fieldset className="shrink-0">
            <legend className="text-sm text-white/85">Voir un exemple par secteur</legend>
            <div className="mt-3 flex flex-wrap gap-2">
              {SECTORS.map((item) => (
                <button key={item.key} type="button" aria-pressed={item.key === sector.key} onClick={() => setSector(item)}
                  className={cn('min-h-11 rounded-md px-5 text-sm font-medium transition-colors focus-visible:ring-white focus-visible:ring-offset-slate-900', focus,
                    item.key === sector.key ? 'bg-white text-slate-900' : 'bg-white/10 text-white hover:bg-white/20')}>
                  {item.label}
                </button>
              ))}
            </div>
          </fieldset>
          </div>

          <div className="mt-7"><KioskDemo key={sector.key} sector={sector} /></div>
        </main>
      </div>

      <PlatformStats />

      <section id="parcours" className="mx-auto grid w-full max-w-6xl scroll-mt-6 gap-10 px-5 py-20 lg:grid-cols-[1fr_1.6fr] lg:gap-16 lg:py-28">
        <h2 className="max-w-[16ch] text-balance font-display text-3xl font-bold leading-tight tracking-tight sm:text-4xl">De l'avis du client à la correction</h2>
        <ol className="space-y-10">
          {STEPS.map(([title, text], i) => (
            <li key={title} className="grid grid-cols-[2.5rem_1fr] gap-x-4">
              <span className="font-display text-2xl font-bold text-primary" aria-hidden>{i + 1}</span>
              <div>
                <h3 className="font-display text-xl font-semibold">{title}</h3>
                <p className="mt-2 max-w-[60ch] leading-relaxed text-foreground/75">{text}</p>
              </div>
            </li>
          ))}
        </ol>
      </section>

      <section id="equipes" className="scroll-mt-6 border-y border-border bg-card">
        <div className="mx-auto w-full max-w-6xl px-5 py-20 lg:py-24">
          <h2 className="max-w-[24ch] text-balance font-display text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Chacun voit les lieux dont il est responsable</h2>
          <dl className="mt-10 divide-y divide-border">
            {ROLES.map(([role, scope, task]) => (
              <div key={role} className="grid gap-1 py-5 md:grid-cols-[1fr_1fr_2fr] md:gap-8">
                <dt className="font-display text-lg font-semibold">{role}</dt>
                <dd className="font-medium text-primary">{scope}</dd>
                <dd className="max-w-[60ch] text-foreground/75">{task}</dd>
              </div>
            ))}
          </dl>
        </div>
      </section>

      <section className="mx-auto flex w-full max-w-6xl flex-col items-start justify-between gap-8 px-5 py-20 md:flex-row md:items-center">
        <div>
          <h2 className="font-display text-3xl font-bold tracking-tight">Un espace à votre image</h2>
          <p className="mt-3 max-w-[56ch] leading-relaxed text-foreground/75">
            JOBS Conseil prépare votre espace avec votre logo, vos couleurs, vos lieux et vos questions. Vos données restent séparées de celles des autres entreprises.
          </p>
        </div>
        <Link to={target} className={cn('inline-flex min-h-12 shrink-0 items-center rounded-md bg-primary px-7 font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-ring', focus)}>
          Accéder à mon espace
        </Link>
      </section>

      <footer className="border-t border-border">
        <p className="mx-auto w-full max-w-6xl px-5 py-6 text-sm text-foreground/70">QualiMoji, une solution JOBS Conseil</p>
      </footer>
    </div>
  );
}
