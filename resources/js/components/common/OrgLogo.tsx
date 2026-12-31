import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';

interface Props {
  name: string;
  logoUrl?: string | null;
  className?: string;
}

/** Logo du client sur fond blanc, ou ses initiales s'il n'en a pas. */
export function OrgLogo({ name, logoUrl, className }: Props) {
  const [failed, setFailed] = useState(false);
  useEffect(() => setFailed(false), [logoUrl]);

  if (logoUrl && !failed) {
    return (
      <span className={cn('flex items-center justify-center rounded-lg bg-white p-1 shrink-0', className)}>
        <img src={logoUrl} alt={name} className="max-h-full max-w-full object-contain" onError={() => setFailed(true)} />
      </span>
    );
  }

  const initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map((word) => word[0]).join('').toUpperCase() || 'Q';
  return (
    <span aria-hidden className={cn('flex items-center justify-center rounded-lg bg-primary font-display font-bold text-primary-foreground shrink-0', className)}>
      {initials}
    </span>
  );
}
