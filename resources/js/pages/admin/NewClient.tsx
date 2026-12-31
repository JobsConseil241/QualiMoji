import { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowLeft, Loader2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { BrandPreview } from '@/components/admin/BrandPreview';
import { CopyLink } from '@/components/admin/CopyLink';
import { cn } from '@/lib/utils';
import { createClient, enterClient, errorMessage, fetchClients, type ClientDetail } from '@/services/adminService';

const slugify = (text: string) =>
  text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

const EMPTY = {
  name: '', slug: '', primary_color: '#1B4F72', template: 'bank',
  branch_label_singular: 'Agence', branch_label_plural: 'Agences', admin_name: '', admin_email: '',
};

export default function NewClient() {
  const queryClient = useQueryClient();
  const { data } = useQuery({ queryKey: ['admin', 'clients'], queryFn: fetchClients });
  const [form, setForm] = useState(EMPTY);
  const [slugTouched, setSlugTouched] = useState(false);
  const [withDemo, setWithDemo] = useState(true);
  const [logo, setLogo] = useState<File | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [failure, setFailure] = useState('');
  const [saving, setSaving] = useState(false);
  const [created, setCreated] = useState<{ client: ClientDetail; admin: { email: string; password: string } } | null>(null);

  const logoPreview = useMemo(() => (logo ? URL.createObjectURL(logo) : null), [logo]);
  useEffect(() => () => { if (logoPreview) URL.revokeObjectURL(logoPreview); }, [logoPreview]);

  const slug = slugTouched ? form.slug : slugify(form.name);
  const set = (field: keyof typeof EMPTY) => (event: React.ChangeEvent<HTMLInputElement>) =>
    setForm((previous) => ({ ...previous, [field]: event.target.value }));

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setSaving(true);
    setErrors({});
    setFailure('');
    const body = new FormData();
    Object.entries({ ...form, slug, with_demo: withDemo ? '1' : '0' }).forEach(([key, value]) => body.append(key, value));
    if (logo) body.append('logo', logo);
    try {
      setCreated(await createClient(body));
      queryClient.invalidateQueries({ queryKey: ['admin'] });
      window.scrollTo(0, 0);
    } catch (e: any) {
      setErrors(e?.response?.data?.errors ?? {});
      setFailure(errorMessage(e));
    } finally {
      setSaving(false);
    }
  };

  const field = (name: keyof typeof EMPTY, label: string, props: React.ComponentProps<typeof Input> = {}, help?: string) => (
    <div className="space-y-1.5">
      <Label htmlFor={name}>{label}</Label>
      <Input id={name} value={form[name]} onChange={set(name)} required aria-invalid={!!errors[name]} {...props} />
      {errors[name] ? <p className="text-xs text-destructive">{errors[name][0]}</p> : help && <p className="text-xs text-muted-foreground">{help}</p>}
    </div>
  );

  if (created) {
    const { client, admin } = created;
    return (
      <div className="mx-auto max-w-xl space-y-6">
        <div>
          <h1 className="font-display text-2xl font-bold tracking-tight">L'espace {client.name} est prêt</h1>
          <p className="mt-1 text-sm text-muted-foreground">Copiez le mot de passe maintenant : il ne sera plus affiché.</p>
        </div>
        <Card>
          <CardContent className="divide-y divide-border p-4">
            <CopyLink label="E-mail de l'administrateur" value={admin.email} />
            <CopyLink label="Mot de passe temporaire" value={admin.password} />
            <CopyLink label="Page de connexion" path={`/c/${client.slug}`} />
            {client.branches[0] && <CopyLink label={`Kiosque : ${client.branches[0].name}`} path={`/kiosk/${client.branches[0].id}`} />}
          </CardContent>
        </Card>
        <div className="flex flex-wrap gap-2">
          <Button onClick={() => enterClient(client.id)}>Ouvrir l'espace</Button>
          <Button variant="outline" asChild><Link to={`/admin/clients/${client.id}`}>Voir la fiche</Link></Button>
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div>
        <Link to="/admin" className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"><ArrowLeft className="h-3.5 w-3.5" /> Clients</Link>
        <h1 className="mt-2 font-display text-2xl font-bold tracking-tight">Nouveau client</h1>
      </div>

      <form onSubmit={submit} className="grid items-start gap-6 lg:grid-cols-[1fr_300px]">
        <div className="space-y-6">
          <Card>
            <CardHeader><CardTitle className="font-display text-base">Identité</CardTitle></CardHeader>
            <CardContent className="grid gap-4 sm:grid-cols-2">
              {field('name', 'Nom', { autoFocus: true })}
              {field('slug', 'Identifiant', {
                value: slug,
                onChange: (event) => { setSlugTouched(true); setForm((p) => ({ ...p, slug: slugify(event.target.value) })); },
              }, `Page de connexion : /c/${slug || '...'}`)}
              <div className="space-y-1.5">
                <Label htmlFor="logo">Logo (facultatif)</Label>
                <Input id="logo" type="file" accept="image/png,image/jpeg,image/webp" onChange={(e) => setLogo(e.target.files?.[0] ?? null)} />
                {errors.logo ? <p className="text-xs text-destructive">{errors.logo[0]}</p> : <p className="text-xs text-muted-foreground">PNG, JPG ou WebP, 2 Mo maximum.</p>}
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="primary_color">Couleur</Label>
                <div className="flex gap-2">
                  <input type="color" aria-label="Choisir la couleur" value={/^#[0-9a-f]{6}$/i.test(form.primary_color) ? form.primary_color : '#000000'} onChange={set('primary_color')} className="h-10 w-12 cursor-pointer rounded-md border border-input bg-background p-1" />
                  <Input id="primary_color" value={form.primary_color} onChange={set('primary_color')} required />
                </div>
                {errors.primary_color && <p className="text-xs text-destructive">{errors.primary_color[0]}</p>}
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader><CardTitle className="font-display text-base">Modèle de départ</CardTitle></CardHeader>
            <CardContent className="space-y-5">
              <div role="radiogroup" aria-label="Modèle de départ" className="grid gap-3 sm:grid-cols-3">
                {data?.templates.map((template) => (
                  <label key={template.key} className={cn('cursor-pointer rounded-lg border p-3 text-sm transition-colors focus-within:ring-2 focus-within:ring-ring', form.template === template.key ? 'border-primary bg-primary/5' : 'border-border hover:bg-muted/50')}>
                    <input
                      type="radio" name="template" className="sr-only" checked={form.template === template.key}
                      onChange={() => setForm((p) => ({ ...p, template: template.key, branch_label_singular: template.branch_labels[0], branch_label_plural: template.branch_labels[1] }))}
                    />
                    <span className="font-medium">{template.label}</span>
                    <span className="mt-1 block text-xs text-muted-foreground">{template.description}</span>
                  </label>
                ))}
              </div>
              <div className="grid gap-4 sm:grid-cols-2">
                {field('branch_label_singular', 'Un lieu s\'appelle')}
                {field('branch_label_plural', 'Au pluriel')}
              </div>
              <div className="flex items-start justify-between gap-4">
                <div>
                  <Label htmlFor="with_demo">Remplir avec des avis fictifs</Label>
                  <p className="text-xs text-muted-foreground">90 jours d'avis pour présenter des tableaux de bord vivants. Effaçables à tout moment.</p>
                </div>
                <Switch id="with_demo" checked={withDemo} onCheckedChange={setWithDemo} />
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader><CardTitle className="font-display text-base">Premier administrateur</CardTitle></CardHeader>
            <CardContent className="grid gap-4 sm:grid-cols-2">
              {field('admin_name', 'Nom complet')}
              {field('admin_email', 'E-mail', { type: 'email' }, 'Aucun e-mail n\'est envoyé : le mot de passe s\'affiche à l\'écran suivant.')}
            </CardContent>
          </Card>

          {failure && <p role="alert" className="text-sm text-destructive">{failure}</p>}
          <Button type="submit" disabled={saving}>
            {saving && <Loader2 className="mr-2 h-4 w-4 animate-spin" />}
            {saving ? 'Création en cours' : 'Créer le client'}
          </Button>
        </div>
        <div className="lg:sticky lg:top-20"><BrandPreview name={form.name} logoUrl={logoPreview} color={form.primary_color} /></div>
      </form>
    </div>
  );
}
