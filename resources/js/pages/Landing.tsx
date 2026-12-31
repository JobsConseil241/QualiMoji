import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { motion, useReducedMotion } from 'framer-motion';
import { JobsLogo } from '@/components/common/JobsLogo';
import KioskDemo from '@/components/landing/KioskDemo';
import PlatformStats from '@/components/landing/PlatformStats';
import SiteHeader from '@/components/landing/SiteHeader';
import { SECTORS } from '@/components/landing/sectors';
import { applyBrand } from '@/lib/brandTheme';
import { cn } from '@/lib/utils';
import { useAuthStore } from '@/stores/authStore';
import { useLightPage } from '@/lib/theme';

const CONTACT = 'infos@jobs-conseil.com';
const DEMO = `mailto:${CONTACT}?subject=${encodeURIComponent('Demande de démonstration QualiMoji')}&body=${encodeURIComponent('Bonjour,\r\n\r\nJe souhaite une démonstration de QualiMoji.\r\n\r\nEntreprise :\r\nNombre de lieux :\r\nTéléphone :\r\n')}`;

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
  useLightPage();
  const user = useAuthStore((state) => state.user);
  const target = user?.home ?? '/login';
  const [sector, setSector] = useState(SECTORS[0]);

  const still = useReducedMotion();

  useEffect(() => {
    applyBrand(null);
    document.title = 'QualiMoji | Gestion de la satisfaction client';
  }, []);

  return (
    <div className="min-h-screen bg-background text-foreground">
      <SiteHeader target={target} connected={!!user} />
      <div id="accueil" className="relative isolate overflow-hidden text-white transition-colors duration-500 motion-reduce:transition-none" style={{ backgroundColor: sector.color }}>
        {/* Lumière et grand sourire derrière le verre : c'est ce qu'il déforme et laisse voir. */}
        <div aria-hidden className="absolute inset-0 -z-10" style={{ backgroundImage: `radial-gradient(50rem 34rem at 88% 14%, ${sector.glow}80, transparent 70%), radial-gradient(44rem 32rem at 4% 96%, ${sector.glow}59, transparent 70%)` }} />
        <svg aria-hidden viewBox="0 0 100 100" className="absolute -right-28 top-6 -z-10 w-[44rem] max-w-none text-white/[0.13]">
          <circle cx="50" cy="50" r="46" fill="none" stroke="currentColor" strokeWidth="5" />
          <ellipse cx="35" cy="38" rx="4.5" ry="6" fill="currentColor" /><ellipse cx="65" cy="38" rx="4.5" ry="6" fill="currentColor" />
          <path d="M25 60Q50 86 75 60" fill="none" stroke="currentColor" strokeWidth="5" strokeLinecap="round" />
        </svg>
        <main className="mx-auto w-full max-w-6xl px-3 pb-16 pt-28 sm:px-5 lg:pb-20">
          <h1 className="max-w-[34ch] text-balance font-display text-4xl font-bold leading-[1.1] tracking-tight sm:text-5xl">
            Sachez ce que vos clients pensent avant qu'ils ne repartent.
          </h1>
          <div className="mt-5 flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between lg:gap-12">
          <p className="max-w-[52ch] text-lg leading-relaxed text-white/85">
            QualiMoji recueille leur avis sur place, en quelques secondes, et alerte vos équipes quand un lieu décroche.
          </p>

          <fieldset className="shrink-0">
            <legend className="text-sm text-white/85">Voir un exemple par secteur</legend>
            <div className="liquid-glass mt-3 inline-flex rounded-full p-1">
              {SECTORS.map((item) => (
                <button key={item.key} type="button" aria-pressed={item.key === sector.key} onClick={() => setSector(item)}
                  className={cn('relative min-h-11 rounded-full px-5 text-sm font-medium transition-colors focus-visible:ring-white focus-visible:ring-offset-slate-900', focus, item.key === sector.key && 'text-slate-900')}>
                  {item.key === sector.key && (
                    <motion.span layoutId="secteur" aria-hidden className="absolute inset-0 rounded-full bg-white shadow-sm"
                      transition={still ? { duration: 0 } : { type: 'spring', stiffness: 420, damping: 36 }} />
                  )}
                  <span className="relative">{item.label}</span>
                </button>
              ))}
            </div>
          </fieldset>
          </div>

          <div id="essai" className="mt-7 scroll-mt-24"><KioskDemo key={sector.key} sector={sector} /></div>
        </main>
      </div>

      <div style={{ backgroundImage: `radial-gradient(60rem 40rem at 100% 8%, ${sector.glow}38, transparent 70%), radial-gradient(60rem 44rem at 0% 45%, ${sector.glow}2b, transparent 70%), radial-gradient(60rem 40rem at 90% 85%, ${sector.glow}38, transparent 70%)` }}>
      <PlatformStats />

      <section id="parcours" className="mx-auto grid w-full max-w-6xl scroll-mt-20 gap-10 px-5 py-20 lg:grid-cols-[1fr_1.6fr] lg:gap-16 lg:py-28">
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

      <section id="equipes" className="mx-auto w-full max-w-6xl scroll-mt-24 px-3 sm:px-5">
        <div className="liquid-glass liquid-glass--light rounded-[2rem] p-6 sm:p-10 lg:p-14">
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

      <section id="demonstration" className="mx-auto flex w-full max-w-6xl scroll-mt-20 flex-col items-start justify-between gap-8 px-5 py-20 md:flex-row md:items-center">
        <div>
          <h2 className="font-display text-3xl font-bold tracking-tight">Un espace à votre image</h2>
          <p className="mt-3 max-w-[56ch] leading-relaxed text-foreground/75">
            JOBS Conseil prépare votre espace avec votre logo, vos couleurs, vos lieux et vos questions. Vos données restent séparées de celles des autres entreprises.
          </p>
          <p className="mt-3 text-foreground/75">Écrivez-nous à <a href={`mailto:${CONTACT}`} className={cn('rounded font-medium text-primary underline underline-offset-4 focus-visible:ring-ring', focus)}>{CONTACT}</a></p>
        </div>
        <div className="flex w-full shrink-0 flex-col gap-3 sm:w-auto">
          <a href={DEMO} className={cn('inline-flex min-h-12 items-center justify-center rounded-full bg-primary px-7 font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-ring', focus)}>
            Demander une démonstration
          </a>
          <Link to={target} className={cn('inline-flex min-h-12 items-center justify-center rounded-full border border-foreground/20 px-7 font-medium transition-colors hover:bg-foreground/5 focus-visible:ring-ring', focus)}>
            Accéder à mon espace
          </Link>
        </div>
      </section>

      </div>
      <footer className="border-t border-border">
        <div className="mx-auto flex w-full max-w-6xl items-center gap-4 px-5 py-8">
          <JobsLogo className="h-14 w-auto shrink-0 text-[#171652] dark:text-foreground" />
          <p className="text-sm leading-relaxed text-foreground/70"><strong className="font-display text-base font-semibold text-foreground">JOBS Conseil</strong><br />Éditeur de QualiMoji, la gestion de la satisfaction client</p>
        </div>
      </footer>
    </div>
  );
}
