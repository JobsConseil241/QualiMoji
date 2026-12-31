import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { motion, useReducedMotion } from 'framer-motion';
import { Menu, X } from 'lucide-react';
import { JobsLogo } from '@/components/common/JobsLogo';
import { cn } from '@/lib/utils';

const LINKS = [
  ['essai', 'Essayer'],
  ['parcours', 'Fonctionnement'],
  ['equipes', 'Vos équipes'],
  ['demonstration', 'Démonstration'],
] as const;

const focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current';

/** Visage de la borne, réduit à son sourire. */
function Mark() {
  return (
    <svg viewBox="0 0 32 32" className="h-8 w-8" aria-hidden>
      <circle cx="16" cy="16" r="14.5" fill="none" stroke="currentColor" strokeWidth="3" />
      <path d="M9 18.5Q16 26 23 18.5" fill="none" stroke="currentColor" strokeWidth="3" strokeLinecap="round" />
      <circle cx="11.5" cy="12.5" r="1.9" fill="currentColor" /><circle cx="20.5" cy="12.5" r="1.9" fill="currentColor" />
    </svg>
  );
}

/** Barre de verre flottante : claire sur le haut de page coloré, sombre de texte sur le reste. */
export default function SiteHeader({ target, connected }: { target: string; connected: boolean }) {
  const [onHero, setOnHero] = useState(true);
  const [active, setActive] = useState<string | null>(null);
  const [open, setOpen] = useState(false);
  const still = useReducedMotion();

  useEffect(() => {
    const update = () => {
      const hero = document.getElementById('accueil');
      setOnHero(!hero || hero.getBoundingClientRect().bottom > 52);
      const line = window.innerHeight * 0.4;
      const current = LINKS.filter(([id]) => (document.getElementById(id)?.getBoundingClientRect().top ?? Infinity) <= line).pop();
      const atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
      setActive(window.scrollY > 40 && current ? (atEnd ? 'demonstration' : current[0]) : null);
    };
    update();
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    return () => {
      window.removeEventListener('scroll', update);
      window.removeEventListener('resize', update);
    };
  }, []);

  useEffect(() => {
    if (!open) return;
    const close = (event: KeyboardEvent) => event.key === 'Escape' && setOpen(false);
    window.addEventListener('keydown', close);
    return () => window.removeEventListener('keydown', close);
  }, [open]);

  return (
    <header className="fixed inset-x-0 top-3 z-50 px-3 sm:top-4 sm:px-5">
      <div className={cn('liquid-glass mx-auto max-w-6xl rounded-[1.75rem] transition-colors duration-300', onHero ? cn('text-white', open ? 'bg-slate-900/60' : 'bg-slate-900/20') : 'liquid-glass--light text-foreground')}>
        <div className="flex h-14 items-center justify-between gap-4 pl-4 pr-2">
          <a href="#accueil" className={cn('flex items-center gap-2.5 rounded-full pr-2', focus)}>
            <Mark />
            <span className="font-display text-lg font-bold tracking-tight">QualiMoji</span>
            <span aria-hidden className="ml-1 hidden h-6 w-px bg-current opacity-30 sm:block" />
            <JobsLogo className="hidden h-8 w-auto sm:block" />
          </a>

          <nav aria-label="Navigation principale" className="hidden items-center md:flex">
            {LINKS.map(([id, label]) => (
              <a key={id} href={`#${id}`} aria-current={active === id ? 'location' : undefined}
                className={cn('relative rounded-full px-4 py-2 text-sm font-medium', focus)}>
                {active === id && (
                  <motion.span layoutId="nav-active" aria-hidden className={cn('absolute inset-0 rounded-full', onHero ? 'bg-white/20' : 'bg-foreground/10')}
                    transition={still ? { duration: 0 } : { type: 'spring', stiffness: 420, damping: 36 }} />
                )}
                <span className="relative">{label}</span>
              </a>
            ))}
          </nav>

          <div className="flex items-center gap-1">
            <Link to={target} className={cn('inline-flex h-10 items-center whitespace-nowrap rounded-full px-4 text-sm font-semibold sm:px-5 transition-colors', focus,
              onHero ? 'bg-white text-slate-900 hover:bg-white/90' : 'bg-foreground text-background hover:bg-foreground/85')}>
              {connected ? 'Mon espace' : 'Se connecter'}
            </Link>
            <button type="button" aria-expanded={open} aria-controls="menu-mobile" aria-label={open ? 'Fermer le menu' : 'Ouvrir le menu'} onClick={() => setOpen(!open)}
              className={cn('flex h-10 w-10 items-center justify-center rounded-full md:hidden', focus)}>
              {open ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
            </button>
          </div>
        </div>
        {open && (
          <nav id="menu-mobile" aria-label="Menu" className="border-t border-white/20 p-2 md:hidden">
            {LINKS.map(([id, label]) => (
              <a key={id} href={`#${id}`} onClick={() => setOpen(false)} className={cn('flex min-h-11 items-center rounded-2xl px-4 font-medium', focus)}>{label}</a>
            ))}
          </nav>
        )}
      </div>
    </header>
  );
}
