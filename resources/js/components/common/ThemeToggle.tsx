import { useState } from 'react';
import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { chooseTheme, prefersDark } from '@/lib/theme';

export function ThemeToggle() {
  const [dark, setDark] = useState(prefersDark);
  const toggle = () => { chooseTheme(!dark); setDark(!dark); };

  return (
    <Tooltip>
      <TooltipTrigger asChild>
        <Button
          variant="ghost"
          size="icon"
          className="h-8 w-8"
          onClick={toggle}
          aria-label={dark ? 'Activer le mode clair' : 'Activer le mode sombre'}
        >
          {dark ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
        </Button>
      </TooltipTrigger>
      <TooltipContent>{dark ? 'Mode clair' : 'Mode sombre'}</TooltipContent>
    </Tooltip>
  );
}
