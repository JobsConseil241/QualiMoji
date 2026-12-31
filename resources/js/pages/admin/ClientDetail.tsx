import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowLeft, Loader2, LogIn } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import {
  AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent,
  AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { BrandPreview } from '@/components/admin/BrandPreview';
import { CopyLink } from '@/components/admin/CopyLink';
import { useToast } from '@/hooks/use-toast';
import { formatDate } from '@/pages/admin/Clients';
import {
  clearDemo, enterClient, errorMessage, fetchClient, refreshDemo, setClientActive, updateClient, uploadClientLogo,
  type ClientDetail as Detail,
} from '@/services/adminService';

const FIELDS = [
  ['name', 'Nom'],
  ['slug', 'Identifiant'],
  ['primary_color', 'Couleur'],
  ['branch_label_singular', "Un lieu s'appelle"],
  ['branch_label_plural', 'Au pluriel'],
] as const;

export default function ClientDetail() {
  const { id = '' } = useParams();
  const { toast } = useToast();
  const queryClient = useQueryClient();
  const { data: client, error, isLoading } = useQuery({ queryKey: ['admin', 'client', id], queryFn: () => fetchClient(id), staleTime: 0 });
  const [form, setForm] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState<string | null>(null);
  const [confirm, setConfirm] = useState<'suspend' | 'clear' | null>(null);

  useEffect(() => {
    if (client) setForm(Object.fromEntries(FIELDS.map(([key]) => [key, client[key] ?? ''])));
  }, [client]);

  const run = async (key: string, action: () => Promise<Detail | void>, success?: string) => {
    setBusy(key);
    try {
      const updated = await action();
      if (updated) queryClient.setQueryData(['admin', 'client', id], updated);
      queryClient.invalidateQueries({ queryKey: ['admin', 'clients'] });
      if (success) toast({ title: success });
    } catch (e) {
      toast({ title: 'Action impossible', description: errorMessage(e), variant: 'destructive' });
    } finally {
      setBusy(null);
    }
  };

  if (isLoading) return <Loader2 className="mx-auto my-16 h-6 w-6 animate-spin text-muted-foreground" />;
  if (error || !client) return <p className="py-16 text-center text-sm text-muted-foreground">Client introuvable. <Link to="/admin" className="underline">Revenir à la liste</Link></p>;

  return (
    <div className="space-y-6">
      <div>
        <Link to="/admin" className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"><ArrowLeft className="h-3.5 w-3.5" /> Clients</Link>
        <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
          <h1 className="flex items-center gap-3 font-display text-2xl font-bold tracking-tight">
            {client.name}
            {!client.is_active && <Badge variant="outline" className="border-warning/50 text-warning">Suspendu</Badge>}
          </h1>
          <Button className="gap-1.5" disabled={busy !== null} onClick={() => run('enter', () => enterClient(client.id))}>
            <LogIn className="h-4 w-4" /> Ouvrir l'espace
          </Button>
        </div>
        <p className="mt-1 text-sm text-muted-foreground">
          {client.branches_count} lieu(x), {client.users_count} utilisateur(s), {client.feedbacks_count.toLocaleString('fr-FR')} avis. Dernier avis : {formatDate(client.last_feedback_at)}.
        </p>
      </div>

      <div className="grid items-start gap-6 lg:grid-cols-[1fr_300px]">
        <div className="space-y-6">
          <Card>
            <CardHeader><CardTitle className="font-display text-base">Identité</CardTitle></CardHeader>
            <CardContent>
              <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); run('save', () => updateClient(client.id, form), 'Client enregistré'); }}>
                <div className="grid gap-4 sm:grid-cols-2">
                  {FIELDS.map(([key, label]) => (
                    <div key={key} className="space-y-1.5">
                      <Label htmlFor={key}>{label}</Label>
                      <div className="flex gap-2">
                        {key === 'primary_color' && (
                          <input type="color" aria-label="Choisir la couleur" value={/^#[0-9a-f]{6}$/i.test(form[key] ?? '') ? form[key] : '#000000'} onChange={(e) => setForm((p) => ({ ...p, [key]: e.target.value }))} className="h-10 w-12 cursor-pointer rounded-md border border-input bg-background p-1" />
                        )}
                        <Input id={key} value={form[key] ?? ''} required onChange={(e) => setForm((p) => ({ ...p, [key]: e.target.value }))} />
                      </div>
                    </div>
                  ))}
                  <div className="space-y-1.5">
                    <Label htmlFor="logo">Changer le logo</Label>
                    <Input id="logo" type="file" accept="image/png,image/jpeg,image/webp" disabled={busy !== null}
                      onChange={(e) => { const file = e.target.files?.[0]; if (file) run('logo', () => uploadClientLogo(client.id, file), 'Logo enregistré'); }} />
                  </div>
                </div>
                <Button type="submit" disabled={busy !== null}>{busy === 'save' ? 'Enregistrement' : 'Enregistrer'}</Button>
              </form>
            </CardContent>
          </Card>

          <Card>
            <CardHeader><CardTitle className="font-display text-base">Liens à présenter</CardTitle></CardHeader>
            <CardContent className="divide-y divide-border">
              <CopyLink label="Page de connexion" path={`/c/${client.slug}`} />
              {client.branches.map((branch) => <CopyLink key={branch.id} label={`Kiosque : ${branch.name}`} path={`/kiosk/${branch.id}`} />)}
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="font-display text-base">Données de démo</CardTitle>
              <CardDescription>
                {client.last_demo_feedback_at
                  ? `Dernier avis fictif : ${formatDate(client.last_demo_feedback_at)}. Actualisez avant une présentation pour des chiffres à jour.`
                  : 'Aucun avis fictif dans cet espace.'}
              </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-wrap gap-2">
              <Button variant="outline" disabled={busy !== null} onClick={() => run('demo', () => refreshDemo(client.id), 'Démo actualisée')}>
                {busy === 'demo' && <Loader2 className="mr-2 h-4 w-4 animate-spin" />}Actualiser la démo
              </Button>
              {client.last_demo_feedback_at && <Button variant="ghost" disabled={busy !== null} onClick={() => setConfirm('clear')}>Effacer la démo</Button>}
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="font-display text-base">Page d'accueil publique</CardTitle>
              <CardDescription>Montre le logo de ce client à tous les visiteurs. À activer avec son accord.</CardDescription>
            </CardHeader>
            <CardContent className="flex items-center gap-3">
              <Switch id="vitrine" checked={client.show_on_landing} disabled={busy !== null || !client.logo_url}
                onCheckedChange={(show) => run('vitrine', () => updateClient(client.id, { show_on_landing: show }), show ? 'Logo affiché sur la page d\'accueil' : 'Logo retiré de la page d\'accueil')} />
              <Label htmlFor="vitrine">{client.logo_url ? 'Afficher le logo dans le carrousel' : "Ajoutez d'abord un logo"}</Label>
            </CardContent>
          </Card>

          <Card>
            <CardHeader><CardTitle className="font-display text-base">Administrateurs</CardTitle></CardHeader>
            <CardContent className="space-y-2 text-sm">
              {client.admins.length === 0 && <p className="text-muted-foreground">Aucun administrateur. Ouvrez l'espace pour en ajouter un.</p>}
              {client.admins.map((admin) => (
                <p key={admin.id} className="flex flex-wrap justify-between gap-x-4">
                  <span>{admin.name} <span className="text-muted-foreground">{admin.email}</span></span>
                  <span className="text-muted-foreground">{admin.last_sign_in_at ? `Connexion : ${formatDate(admin.last_sign_in_at)}` : 'Jamais connecté'}</span>
                </p>
              ))}
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="font-display text-base">Accès</CardTitle>
              <CardDescription>
                {client.is_active ? 'Suspendre bloque les connexions et les kiosques. Les données sont conservées.' : 'Les connexions et les kiosques de ce client sont bloqués.'}
              </CardDescription>
            </CardHeader>
            <CardContent>
              {client.is_active
                ? <Button variant="outline" className="text-destructive" disabled={busy !== null} onClick={() => setConfirm('suspend')}>Suspendre ce client</Button>
                : <Button disabled={busy !== null} onClick={() => run('active', () => setClientActive(client.id, true), 'Client réactivé')}>Réactiver ce client</Button>}
            </CardContent>
          </Card>
        </div>
        <div className="lg:sticky lg:top-20"><BrandPreview name={form.name ?? ''} logoUrl={client.logo_url} color={form.primary_color ?? ''} /></div>
      </div>

      <AlertDialog open={confirm !== null} onOpenChange={(open) => !open && setConfirm(null)}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>{confirm === 'suspend' ? `Suspendre ${client.name} ?` : 'Effacer les données de démo ?'}</AlertDialogTitle>
            <AlertDialogDescription>
              {confirm === 'suspend'
                ? 'Ses utilisateurs seront déconnectés et ses kiosques indisponibles, jusqu\'à la réactivation.'
                : 'Seuls les avis et alertes fictifs sont effacés. Les vrais avis sont conservés.'}
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Annuler</AlertDialogCancel>
            <AlertDialogAction onClick={() => (confirm === 'suspend'
              ? run('active', () => setClientActive(client.id, false), 'Client suspendu')
              : run('clear', () => clearDemo(client.id), 'Démo effacée'))}>
              {confirm === 'suspend' ? 'Suspendre' : 'Effacer la démo'}
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  );
}
