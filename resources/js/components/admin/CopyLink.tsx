import { useState } from 'react';
import { Check, Copy, ExternalLink } from 'lucide-react';
import { Button } from '@/components/ui/button';

/** Valeur à copier, ouvrable dans un nouvel onglet s'il s'agit d'un lien interne. */
export function CopyLink({ label, value, path }: { label: string; value?: string; path?: string }) {
  const [copied, setCopied] = useState(false);
  const text = value ?? `${window.location.origin}${path}`;

  const copy = async () => {
    await navigator.clipboard.writeText(text);
    setCopied(true);
    setTimeout(() => setCopied(false), 1500);
  };

  return (
    <div className="flex items-center justify-between gap-3 py-2">
      <div className="min-w-0">
        <p className="text-sm font-medium">{label}</p>
        <p className="truncate font-mono text-xs text-muted-foreground" title={text}>{text}</p>
      </div>
      <div className="flex shrink-0 gap-1">
        <Button type="button" size="icon" variant="ghost" className="h-8 w-8" onClick={copy} aria-label={`Copier : ${label}`}>
          {copied ? <Check className="h-4 w-4 text-success" /> : <Copy className="h-4 w-4" />}
        </Button>
        {path && (
          <Button asChild size="icon" variant="ghost" className="h-8 w-8">
            <a href={path} target="_blank" rel="noreferrer" aria-label={`Ouvrir : ${label}`}><ExternalLink className="h-4 w-4" /></a>
          </Button>
        )}
      </div>
    </div>
  );
}
