import { useEffect, useState } from 'react';
import { Plus, Trash2, Loader2, Save, LayoutGrid } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { useToast } from '@/hooks/use-toast';
import { getZoneIcon, ZONE_ICON_NAMES, ZONE_ICON_MAP } from '@/lib/zoneIcons';
import { cn } from '@/lib/utils';
import api from '@/lib/api';

interface ZoneRow {
  id?: string;
  key: string;
  label: string;
  icon: string | null;
  negative_options: string[];
  positive_options: string[];
  allow_free_text: boolean;
  is_active: boolean;
}

function IconPicker({ value, onSelect }: { value: string | null; onSelect: (name: string) => void }) {
  const Current = getZoneIcon(value);
  return (
    <Popover>
      <PopoverTrigger asChild>
        <Button variant="outline" size="icon" className="shrink-0" aria-label="Choisir une icône">
          <Current className="h-5 w-5 text-primary" />
        </Button>
      </PopoverTrigger>
      <PopoverContent className="w-64 p-2">
        <div className="grid grid-cols-6 gap-1">
          {ZONE_ICON_NAMES.map((name) => {
            const Icon = ZONE_ICON_MAP[name];
            return (
              <button
                key={name}
                type="button"
                title={name}
                onClick={() => onSelect(name)}
                className={cn(
                  'flex h-9 w-9 items-center justify-center rounded-md hover:bg-accent',
                  value === name && 'bg-primary/10 ring-1 ring-primary'
                )}
              >
                <Icon className="h-5 w-5" />
              </button>
            );
          })}
        </div>
      </PopoverContent>
    </Popover>
  );
}

function slugify(label: string): string {
  const base = label
    .toLowerCase()
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/[^a-z0-9]+/g, '_')
    .replace(/^_+|_+$/g, '');
  return base || `zone_${crypto.randomUUID().slice(0, 6)}`;
}

const linesToArray = (text: string): string[] =>
  text.split('\n').map((l) => l.trim()).filter((l) => l.length > 0);

export default function ZoneConfigEditor() {
  const { toast } = useToast();
  const [zones, setZones] = useState<ZoneRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    (async () => {
      try {
        const { data } = await api.get('/settings/zone-configs');
        const rows: ZoneRow[] = (data.zones ?? []).map((z: any) => ({
          id: z.id,
          key: z.key,
          label: z.label,
          icon: z.icon ?? null,
          negative_options: Array.isArray(z.negative_options) ? z.negative_options : [],
          positive_options: Array.isArray(z.positive_options) ? z.positive_options : [],
          allow_free_text: z.allow_free_text ?? true,
          is_active: z.is_active ?? true,
        }));
        setZones(rows);
      } catch {
        toast({ title: 'Erreur', description: 'Impossible de charger les espaces.', variant: 'destructive' });
      } finally {
        setLoading(false);
      }
    })();
  }, [toast]);

  const update = (idx: number, patch: Partial<ZoneRow>) => {
    setZones((prev) => prev.map((z, i) => (i === idx ? { ...z, ...patch } : z)));
  };

  const addZone = () => {
    setZones((prev) => [
      ...prev,
      { key: '', label: '', icon: null, negative_options: [], positive_options: [], allow_free_text: true, is_active: true },
    ]);
  };

  const removeZone = (idx: number) => {
    setZones((prev) => prev.filter((_, i) => i !== idx));
  };

  const save = async () => {
    const configs = zones.map((z, i) => ({
      key: z.key || slugify(z.label),
      label: z.label,
      icon: z.icon,
      negative_options: z.negative_options,
      positive_options: z.positive_options,
      allow_free_text: z.allow_free_text,
      is_active: z.is_active,
      sort_order: i,
    }));

    if (configs.some((c) => !c.label.trim())) {
      toast({ title: 'Champs manquants', description: 'Chaque espace doit avoir un nom.', variant: 'destructive' });
      return;
    }

    setSaving(true);
    try {
      const { data } = await api.post('/settings/zone-configs', { branch_id: null, configs });
      const rows: ZoneRow[] = (data.zones ?? []).map((z: any) => ({
        id: z.id,
        key: z.key,
        label: z.label,
        negative_options: Array.isArray(z.negative_options) ? z.negative_options : [],
        positive_options: Array.isArray(z.positive_options) ? z.positive_options : [],
        allow_free_text: z.allow_free_text ?? true,
        is_active: z.is_active ?? true,
      }));
      setZones(rows);
      toast({ title: 'Enregistré', description: `${rows.length} espace(s) mis à jour.` });
    } catch {
      toast({ title: 'Erreur', description: "L'enregistrement a échoué.", variant: 'destructive' });
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center py-16 text-muted-foreground">
        <Loader2 className="h-5 w-5 animate-spin mr-2" /> Chargement…
      </div>
    );
  }

  return (
    <div className="space-y-4">
      <div className="rounded-lg border border-border bg-muted/40 p-4 text-sm text-muted-foreground">
        <p className="flex items-center gap-2 font-medium text-foreground">
          <LayoutGrid className="h-4 w-4 text-primary" /> Espaces évalués sur le kiosque
        </p>
        <p className="mt-1">
          Ces espaces apparaissent à l'étape « Quel espace concerne votre avis ? ». Pour chaque espace, les
          <span className="font-medium"> irritants</span> s'affichent quand l'avis est négatif, les
          <span className="font-medium"> points forts</span> quand l'avis est positif. Une réponse par ligne.
        </p>
      </div>

      {zones.map((z, idx) => (
        <Card key={z.id ?? `new-${idx}`}>
          <CardContent className="p-4 space-y-3">
            <div className="flex items-center gap-2">
              <span className="text-xs font-semibold text-muted-foreground w-6">{idx + 1}</span>
              <IconPicker value={z.icon} onSelect={(name) => update(idx, { icon: name })} />
              <Input
                value={z.label}
                onChange={(e) => update(idx, { label: e.target.value })}
                placeholder="Nom de l'espace (ex. Sûreté)"
                className="flex-1"
                maxLength={120}
              />
              <label className="flex items-center gap-2 text-xs whitespace-nowrap">
                <Switch checked={z.is_active} onCheckedChange={(v) => update(idx, { is_active: v })} />
                Active
              </label>
              <Button
                variant="ghost"
                size="icon"
                className="text-destructive"
                onClick={() => removeZone(idx)}
                aria-label="Supprimer l'espace"
              >
                <Trash2 className="h-4 w-4" />
              </Button>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-3 pl-8">
              <div className="space-y-1.5">
                <Label className="text-xs">Irritants (avis négatif)</Label>
                <Textarea
                  value={z.negative_options.join('\n')}
                  onChange={(e) => update(idx, { negative_options: linesToArray(e.target.value) })}
                  placeholder={'Attente trop longue\nFile mal organisée\n…'}
                  rows={5}
                  className="text-sm"
                />
              </div>
              <div className="space-y-1.5">
                <Label className="text-xs">Points forts (avis positif)</Label>
                <Textarea
                  value={z.positive_options.join('\n')}
                  onChange={(e) => update(idx, { positive_options: linesToArray(e.target.value) })}
                  placeholder={'Passage rapide\nAgents courtois\n…'}
                  rows={5}
                  className="text-sm"
                />
              </div>
            </div>

            <label className="flex items-center gap-2 text-xs pl-8">
              <Switch checked={z.allow_free_text} onCheckedChange={(v) => update(idx, { allow_free_text: v })} />
              Autoriser un commentaire libre
            </label>
          </CardContent>
        </Card>
      ))}

      <Button variant="outline" className="w-full border-dashed gap-1.5" onClick={addZone}>
        <Plus className="h-4 w-4" /> Ajouter un espace
      </Button>

      <div className="flex justify-end">
        <Button onClick={save} disabled={saving} className="gap-1.5">
          {saving ? <Loader2 className="h-4 w-4 animate-spin" /> : <Save className="h-4 w-4" />}
          Enregistrer les espaces
        </Button>
      </div>
    </div>
  );
}
