import { useEffect, useRef, useState } from 'react';
import { BellRing } from 'lucide-react';
import SmileyFace from '@/components/kiosk/SmileyFace';
import { SENTIMENTS, isPositive, type Sector, type Sentiment } from './sectors';

interface Review { sentiment: Sentiment; reason: string }

/** Borne à essayer : l'avis donné à gauche apparaît aussitôt côté responsable. Rien n'est envoyé au serveur. */
export default function KioskDemo({ sector }: { sector: Sector }) {
  const [reviews, setReviews] = useState<Review[]>([]);
  const [choice, setChoice] = useState<Sentiment | null>(null);
  const [done, setDone] = useState(false);
  const title = useRef<HTMLParagraphElement>(null);
  const touched = useRef(false);

  // Les boutons changent à chaque étape : le clavier et les lecteurs d'écran suivent la question.
  useEffect(() => {
    if (touched.current) title.current?.focus({ preventScroll: true });
  }, [choice, done]);

  const pick = (sentiment: Sentiment) => {
    touched.current = true;
    setChoice(sentiment);
  };
  const finish = (reason: string) => {
    setReviews((list) => [{ sentiment: choice!, reason }, ...list]);
    setDone(true);
  };
  const restart = () => {
    setChoice(null);
    setDone(false);
  };

  const counts = SENTIMENTS.map(({ key }, i) => sector.counts[i] + reviews.filter((r) => r.sentiment === key).length);
  const total = counts.reduce((sum, n) => sum + n, 0);
  const satisfaction = Math.round(((counts[0] + counts[1]) / total) * 100);
  const alert = reviews.length >= 3 && reviews.slice(0, 3).every((r) => !isPositive(r.sentiment));

  return (
    <div className="grid overflow-hidden rounded-2xl bg-card text-card-foreground shadow-2xl shadow-black/25 lg:grid-cols-[1.35fr_1fr]">
      <section aria-label="Borne à essayer" className="flex min-h-[21rem] flex-col p-5 sm:p-8">
        <p className="text-sm text-foreground/70">{sector.place}, borne du client</p>
        <div className="flex flex-1 flex-col justify-center py-5 text-center">
          <p ref={title} tabIndex={-1} className="text-balance font-display text-xl font-semibold outline-none sm:text-2xl">
            {done ? 'Merci pour votre avis.' : choice ? (isPositive(choice) ? "Qu'avez-vous apprécié ?" : "Qu'est-ce qui n'a pas été ?") : sector.question}
          </p>

          {!choice && (
            <div className="mt-7 grid grid-cols-4 gap-2 sm:gap-4">
              {SENTIMENTS.map(({ key, label }) => (
                <button key={key} type="button" onClick={() => pick(key)}
                  className="group flex flex-col items-center gap-2 rounded-xl px-1 py-3 transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                  <SmileyFace sentiment={key} className="h-auto w-full max-w-[5.5rem] transition-transform duration-200 group-hover:scale-105 group-active:scale-95 motion-reduce:transform-none" />
                  <span className="text-xs leading-tight sm:text-sm">{label}</span>
                </button>
              ))}
            </div>
          )}

          {choice && !done && (
            <div className="mt-7 flex flex-wrap justify-center gap-3">
              {(isPositive(choice) ? sector.positive : sector.negative).map((reason) => (
                <button key={reason} type="button" onClick={() => finish(reason)}
                  className="min-h-11 rounded-full border-2 border-border px-5 text-sm font-medium transition-colors hover:border-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                  {reason}
                </button>
              ))}
            </div>
          )}

          {done && (
            <button type="button" onClick={restart}
              className="mx-auto mt-6 min-h-11 rounded-md border border-input px-5 text-sm font-medium transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
              Donner un autre avis
            </button>
          )}
        </div>
        <p className="text-center text-sm text-foreground/70">Essayez : touchez un visage.</p>
      </section>

      <section aria-label="Tableau de bord du responsable" className="flex flex-col border-t border-border bg-muted/60 p-5 sm:p-8 lg:border-l lg:border-t-0">
        <p className="text-sm text-foreground/70">Écran du responsable</p>
        <p className="mt-4 flex items-baseline justify-between gap-4">
          <span className="font-display text-lg font-semibold">Clients satisfaits</span>
          <span className="font-display text-3xl font-bold tabular-nums">{satisfaction}%</span>
        </p>
        <ul className="mt-4 space-y-2.5">
          {SENTIMENTS.map(({ key, label, color }, i) => (
            <li key={key} className="grid grid-cols-[6.5rem_1fr_1.5rem] items-center gap-3 text-sm">
              <span>{label}</span>
              <span className="h-2.5 overflow-hidden rounded-full bg-border">
                <span className="block h-full rounded-full transition-[width] duration-500 motion-reduce:transition-none" style={{ width: `${(counts[i] / total) * 100}%`, backgroundColor: color }} />
              </span>
              <span className="text-right tabular-nums">{counts[i]}</span>
            </li>
          ))}
        </ul>

        <div aria-live="polite" className="mt-6 min-h-[5.5rem] border-t border-border pt-4 text-sm">
          {alert ? (
            <p className="flex gap-3 font-medium text-destructive">
              <BellRing className="mt-0.5 h-4 w-4 shrink-0" aria-hidden />
              Trois avis négatifs de suite : le responsable reçoit une alerte.
            </p>
          ) : reviews[0] ? (
            <p className="flex items-center gap-3">
              <SmileyFace sentiment={reviews[0].sentiment} size={36} className="shrink-0" />
              <span><strong className="font-semibold">{reviews[0].reason}</strong><br />Avis reçu à l'instant</span>
            </p>
          ) : (
            <p className="text-foreground/70">Votre avis apparaîtra ici dès que vous l'aurez donné.</p>
          )}
        </div>
        <p className="mt-auto pt-4 text-xs text-foreground/70">Chiffres fictifs. Votre essai n'est pas enregistré.</p>
      </section>
    </div>
  );
}
