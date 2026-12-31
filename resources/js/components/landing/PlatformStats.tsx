import { lazy, Suspense, useEffect, useRef, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { animate, useInView, useReducedMotion } from 'framer-motion';
import SmileyFace from '@/components/kiosk/SmileyFace';
import api from '@/lib/api';
import ClientCarousel, { type Showcase } from './ClientCarousel';
import type { Week } from './SatisfactionTrend';
import { SENTIMENTS, type Sentiment } from './sectors';

const SatisfactionTrend = lazy(() => import('./SatisfactionTrend'));

interface Stats {
  clients: number;
  places: number;
  reviews: number;
  satisfaction: number | null;
  sentiments: Record<Sentiment, number>;
  weeks: Week[];
  showcase: Showcase[];
  includes_demo: boolean;
}

const plural = (n: number, one: string, many: string) => (n > 1 ? many : one);

/** Compte jusqu'à la valeur, une fois, quand le chiffre devient visible. */
function Count({ value }: { value: number }) {
  const ref = useRef<HTMLSpanElement>(null);
  const visible = useInView(ref, { once: true });
  const still = useReducedMotion();
  const [shown, setShown] = useState(0);
  useEffect(() => {
    if (!visible || still) return;
    const run = animate(0, value, { duration: 0.9, ease: 'easeOut', onUpdate: (n) => setShown(Math.round(n)) });
    return () => run.stop();
  }, [visible, still, value]);
  return (
    <span ref={ref}>
      <span className="sr-only">{value.toLocaleString('fr-FR')}</span>
      <span aria-hidden>{(still ? value : shown).toLocaleString('fr-FR')}</span>
    </span>
  );
}

/** Chiffres lus en base. Rien ne s'affiche tant qu'aucun avis n'existe ou si le serveur ne répond pas. */
export default function PlatformStats() {
  const { data } = useQuery({
    queryKey: ['public-stats'],
    queryFn: async () => (await api.get<Stats>('/stats')).data,
    staleTime: 600_000,
    retry: false,
  });
  if (!data?.clients || !data.reviews) return null;

  const figures: [number, string, string][] = [
    [data.places, '', plural(data.places, 'lieu équipé', 'lieux équipés')],
    [data.reviews, '', plural(data.reviews, 'avis recueilli', 'avis recueillis')],
    [data.satisfaction ?? 0, ' %', 'de clients satisfaits'],
  ];

  return (
    <section aria-labelledby="chiffres" className="mx-auto w-full max-w-6xl px-3 pt-16 sm:px-5 lg:pt-24">
      <div className="liquid-glass liquid-glass--light rounded-[2rem] p-6 sm:p-10 lg:p-14">
        <div className="grid gap-12 lg:grid-cols-[1fr_1.35fr] lg:gap-16">
          <div className="flex flex-col justify-between gap-10">
            <h2 id="chiffres" className="font-display font-bold tracking-tight">
              <span className="block text-7xl leading-none tabular-nums text-primary lg:text-8xl"><Count value={data.clients} /></span>
              <span className="mt-3 block max-w-[14ch] text-3xl leading-tight sm:text-4xl">{plural(data.clients, 'entreprise nous fait confiance', 'entreprises nous font confiance')}</span>
            </h2>
            <dl className="grid grid-cols-3 gap-4 border-t border-border pt-6">
              {figures.map(([value, unit, label]) => (
                <div key={label} className="flex flex-col-reverse justify-end">
                  <dt className="mt-1 text-sm leading-snug text-foreground/75">{label}</dt>
                  <dd className="whitespace-nowrap font-display text-2xl font-bold tabular-nums sm:text-3xl"><Count value={value} />{unit}</dd>
                </div>
              ))}
            </dl>
          </div>

          {data.weeks.length > 1 && (
            <figure className="min-w-0">
              <figcaption className="font-display text-lg font-semibold">Clients satisfaits, semaine par semaine</figcaption>
              <div className="mt-4 h-64 lg:h-72"><Suspense fallback={null}><SatisfactionTrend weeks={data.weeks} /></Suspense></div>
            </figure>
          )}
        </div>

        <figure className="mt-14">
          <figcaption className="font-display text-lg font-semibold">Ce que répondent les clients</figcaption>
          <div aria-hidden className="mt-4 flex h-4 gap-0.5 overflow-hidden rounded">
            {SENTIMENTS.map(({ key, color }) => data.sentiments[key] > 0 && <span key={key} style={{ flexGrow: data.sentiments[key], backgroundColor: color }} />)}
          </div>
          <ul className="mt-5 grid grid-cols-2 gap-5 lg:grid-cols-4">
            {SENTIMENTS.map(({ key, label }) => (
              <li key={key} className="flex items-center gap-3">
                <SmileyFace sentiment={key} size={40} className="shrink-0" />
                <span className="text-sm leading-tight">
                  <strong className="block font-display text-xl font-bold tabular-nums">{Math.round((data.sentiments[key] / data.reviews) * 100)} %</strong>
                  {label}
                </span>
              </li>
            ))}
          </ul>
        </figure>

        {data.showcase.length > 0 && <ClientCarousel clients={data.showcase} />}

        {data.includes_demo && <p className="mt-10 text-sm text-foreground/70">Ces chiffres comprennent des données de démonstration.</p>}
      </div>
    </section>
  );
}
