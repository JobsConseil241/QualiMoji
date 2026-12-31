import { useEffect } from 'react';
import { Link } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { applyBrand } from '@/lib/brandTheme';
import { useAuthStore } from '@/stores/authStore';

const STEPS = [
  ['Recueillir', "Le client touche un visage, précise ce qui a compté et repart. Sur une tablette à l'accueil ou depuis son téléphone, avec un QR code."],
  ['Comprendre', 'Les avis alimentent un tableau de bord par lieu et par période : satisfaction, motifs récurrents, évolution.'],
  ['Agir', 'Une alerte part dès que les avis négatifs se multiplient. Le responsable du lieu la traite et garde une trace.'],
];

const FACES = [
  ['😍', 'Très satisfait'],
  ['🙂', 'Satisfait'],
  ['😕', 'Insatisfait'],
  ['😡', 'Très insatisfait'],
];

export default function Landing() {
  const user = useAuthStore((state) => state.user);
  const target = user?.home ?? '/login';

  useEffect(() => {
    applyBrand(null);
    document.title = 'QualiMoji | Gestion de la satisfaction client';
  }, []);

  return (
    <div className="flex min-h-screen flex-col bg-background text-foreground">
      <header className="mx-auto flex w-full max-w-6xl items-center justify-between px-5 py-5">
        <span className="font-display text-lg font-bold tracking-tight">QualiMoji</span>
        <Button asChild variant="ghost"><Link to={target}>{user ? 'Mon espace' : 'Se connecter'}</Link></Button>
      </header>

      <main className="flex-1">
        <section className="mx-auto grid w-full max-w-6xl items-center gap-12 px-5 py-14 lg:grid-cols-[1.1fr_1fr] lg:py-24">
          <div>
            <h1 className="text-balance font-display text-4xl font-bold leading-[1.1] tracking-tight sm:text-5xl">
              Mesurez la satisfaction de vos clients, sur place et en temps réel.
            </h1>
            <p className="mt-5 max-w-[52ch] text-lg text-muted-foreground">
              QualiMoji recueille l'avis de vos visiteurs en quelques secondes et montre à vos équipes ce qu'il faut améliorer, lieu par lieu.
            </p>
            <Button asChild size="lg" className="mt-8"><Link to={target}>Accéder à mon espace</Link></Button>
          </div>

          <figure className="rounded-2xl border border-border bg-card p-6 sm:p-8">
            <figcaption className="text-center font-display text-lg font-semibold">Comment s'est passée votre visite ?</figcaption>
            <ul className="mt-6 grid grid-cols-4 gap-2 sm:gap-3">
              {FACES.map(([emoji, label]) => (
                <li key={label} className="text-center">
                  <span className="flex aspect-square items-center justify-center rounded-xl bg-muted text-3xl sm:text-4xl" aria-hidden>{emoji}</span>
                  <span className="mt-2 block text-xs text-muted-foreground">{label}</span>
                </li>
              ))}
            </ul>
          </figure>
        </section>

        <section className="border-t border-border bg-card">
          <ol className="mx-auto grid w-full max-w-6xl gap-10 px-5 py-14 md:grid-cols-3">
            {STEPS.map(([title, text]) => (
              <li key={title}>
                <h2 className="font-display text-xl font-semibold">{title}</h2>
                <p className="mt-2 max-w-[42ch] text-muted-foreground">{text}</p>
              </li>
            ))}
          </ol>
        </section>
      </main>

      <footer className="border-t border-border">
        <p className="mx-auto w-full max-w-6xl px-5 py-6 text-sm text-muted-foreground">Une solution JOBS Conseil</p>
      </footer>
    </div>
  );
}
