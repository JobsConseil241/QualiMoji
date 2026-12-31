import { useCallback, useEffect, useState } from 'react';
import useEmblaCarousel from 'embla-carousel-react';
import { useReducedMotion } from 'framer-motion';
import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';
import { OrgLogo } from '@/components/common/OrgLogo';

export interface Showcase { name: string; logo_url: string }

const control = 'flex h-11 w-11 items-center justify-center rounded-full border border-foreground/15 bg-card/70 transition-colors hover:bg-card focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

/** Logos des clients. Défile seul s'ils ne tiennent pas tous à l'écran ; sinon ils restent fixes. */
export default function ClientCarousel({ clients }: { clients: Showcase[] }) {
  const [ref, embla] = useEmblaCarousel({ align: 'start', loop: true, containScroll: 'trimSnaps' });
  const still = useReducedMotion();
  const [scrollable, setScrollable] = useState(false);
  const [playing, setPlaying] = useState(true);
  const [held, setHeld] = useState(false);

  const measure = useCallback(() => {
    if (!embla) return;
    const width = embla.slideNodes().reduce((sum, node) => sum + node.offsetWidth, 0);
    setScrollable(width > embla.rootNode().clientWidth + 1);
  }, [embla]);

  useEffect(() => {
    if (!embla) return;
    measure();
    embla.on('resize', measure);
    return () => { embla.off('resize', measure); };
  }, [embla, measure]);

  useEffect(() => { embla?.reInit({ active: scrollable }); }, [embla, scrollable]);

  useEffect(() => {
    if (!embla || !scrollable || !playing || held || still) return;
    const timer = window.setInterval(() => embla.scrollNext(), 3200);
    return () => window.clearInterval(timer);
  }, [embla, scrollable, playing, held, still]);

  const move = (forward: boolean) => {
    setPlaying(false);
    if (forward) embla?.scrollNext();
    else embla?.scrollPrev();
  };

  return (
    <section aria-roledescription="carrousel" aria-label="Entreprises clientes" className="mt-12 border-t border-border pt-8"
      onMouseEnter={() => setHeld(true)} onMouseLeave={() => setHeld(false)} onFocus={() => setHeld(true)} onBlur={() => setHeld(false)}>
      <div className="flex min-h-11 items-center justify-between gap-4">
        <h3 className="font-display text-lg font-semibold">Ils utilisent QualiMoji</h3>
        {scrollable && (
          <div className="flex gap-2">
            {!still && (
              <button type="button" className={control} onClick={() => setPlaying(!playing)} aria-label={playing ? 'Arrêter le défilement' : 'Relancer le défilement'}>
                {playing ? <Pause className="h-4 w-4" /> : <Play className="h-4 w-4" />}
              </button>
            )}
            <button type="button" className={control} onClick={() => move(false)} aria-label="Logos précédents"><ChevronLeft className="h-5 w-5" /></button>
            <button type="button" className={control} onClick={() => move(true)} aria-label="Logos suivants"><ChevronRight className="h-5 w-5" /></button>
          </div>
        )}
      </div>
      <div ref={ref} className="mt-4 overflow-hidden">
        <ul className="flex">
          {clients.map((client) => (
            <li key={client.name} className="min-w-0 shrink-0 grow-0 basis-1/2 pr-4 sm:basis-1/3 lg:basis-1/4">
              <OrgLogo name={client.name} logoUrl={client.logo_url} className="h-28 rounded-2xl p-5 ring-1 ring-inset ring-foreground/10" />
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
